<?php
/**
 * =========================================================================
 * MODEL: mKho
 * Chức năng: Quản lý danh sách kho
 * Use Case: UC 5.1 - Quản lý danh sách kho
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 5 (thi gk/DacTa_Module5.docx)
 * CSDL: quanlykho_vuotqua (Bảng: kho, vitrikho, tonkho, lenhdieuphoinhap, lenhdieuphoixuat, bienbankiemke, denghitieuhuy)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class mKho {
    private $conn;

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
        if (!$this->conn) {
            throw new Exception("LỖI KẾT NỐI CSDL: Không thể kết nối tới cơ sở dữ liệu MySQL quanlykho_vuotqua!");
        }
    }

    /**
     * Bảng ánh xạ Loại kho -> Tiền tố Mã kho (khớp dữ liệu chuẩn quanlykho.sql)
     */
    public static function getMaKhoPrefixMap() {
        return [
            'Kho NVL'        => 'KHO_NVL_',
            'Kho Thành phẩm' => 'KHO_TP_',
            'Kho Hàng lỗi'   => 'KHO_LOI_'
        ];
    }

    /**
     * Tự động sinh Mã kho kế tiếp dựa theo Loại kho & các kho hiện có trong CSDL
     */
    public function generateNextMaKho($loaiKho) {
        $loaiKho = trim((string)$loaiKho);
        $prefixMap = self::getMaKhoPrefixMap();
        if (!array_key_exists($loaiKho, $prefixMap)) {
            throw new Exception("Loại kho '{$loaiKho}' không hợp lệ để sinh mã kho!");
        }

        $prefix = $prefixMap[$loaiKho];
        $startPos = strlen($prefix) + 1;
        $regex = '^' . $prefix . '[0-9]+$';

        $stmt = $this->conn->prepare("
            SELECT MAX(CAST(SUBSTRING(maKho, {$startPos}) AS UNSIGNED))
            FROM kho
            WHERE maKho REGEXP :regex
        ");
        $stmt->execute([':regex' => $regex]);
        $maxNum = (int)$stmt->fetchColumn();

        $nextNum = $maxNum + 1;
        $candidate = $prefix . str_pad((string)$nextNum, 2, '0', STR_PAD_LEFT);
        while ($this->getKhoTheoMa($candidate) !== null) {
            $nextNum++;
            $candidate = $prefix . str_pad((string)$nextNum, 2, '0', STR_PAD_LEFT);
        }

        return $candidate;
    }

    /**
     * Bảng ánh xạ Loại kho -> Điều kiện bảo quản hợp lệ (khớp chk_kho_loai & chk_kho_dk trong quanlykho.sql)
     */
    public static function getAllowedStorageConditionsMap() {
        return [
            'Kho NVL'        => ['Kho khô', 'Kho mát', 'Kho lạnh', 'Thường'],
            'Kho Thành phẩm' => ['Thường', 'Kho khô', 'Kho mát'],
            'Kho Hàng lỗi'   => ['Thường']
        ];
    }

    /**
     * Lấy danh sách nhân viên có vai trò Nhân viên kho (VT03) từ CSDL kèm kho đang phụ trách (nếu có)
     */
    public function getDanhSachQuanLyKho() {
        $sql = "
            SELECT nv.maNV, nv.hoTen, k.maKho AS assignedMaKho, k.tenKho AS assignedTenKho
            FROM nhanvien nv
            LEFT JOIN taikhoan tk ON nv.maNV = tk.maNV
            LEFT JOIN kho k ON k.nguoiQuanLy = nv.maNV
            WHERE (tk.maVaiTro = 'VT03' OR (tk.maVaiTro IS NULL AND nv.vaiTro = 'VT03'))
              AND (tk.trangThai IS NULL OR tk.trangThai = 'Hoạt động')
            ORDER BY nv.hoTen ASC
        ";
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lấy toàn bộ danh sách kho thực tế từ CSDL kèm thông tin tồn kho & vị trí kệ
     */
    public function getDanhSachKho($filters = []) {
        $sql = "
            SELECT
                k.maKho,
                k.tenKho,
                k.loaiKho,
                k.dieuKienBaoQuan,
                k.diaChi,
                k.nguoiQuanLy,
                ql.hoTen AS tenNguoiQuanLy,
                k.sucChuaToiDa,
                k.sucChuaHienTai,
                k.trangThai,
                (SELECT COUNT(*) FROM vitrikho v WHERE v.maKho = k.maKho) AS shelfCount,
                (SELECT COUNT(*) FROM vitrikho v WHERE v.maKho = k.maKho AND v.trangThaiSuDung = 'Trống' AND v.trangThaiChuaHang = 'Khả dụng') AS emptyShelfCount,
                (SELECT COALESCE(SUM(tk.slTon), 0)
                 FROM tonkho tk
                 INNER JOIN vitrikho v ON tk.maViTri = v.maViTri
                 WHERE v.maKho = k.maKho AND tk.slTon > 0) AS activeStockTotal
            FROM kho k
            LEFT JOIN nhanvien ql ON k.nguoiQuanLy = ql.maNV
            WHERE 1=1
        ";
        $params = [];

        if (!empty($filters['loaiKho']) && $filters['loaiKho'] !== 'ALL') {
            $sql .= " AND k.loaiKho = :loaiKho";
            $params[':loaiKho'] = trim((string)$filters['loaiKho']);
        }

        if (!empty($filters['trangThai']) && $filters['trangThai'] !== 'ALL') {
            $sql .= " AND k.trangThai = :trangThai";
            $params[':trangThai'] = trim((string)$filters['trangThai']);
        }

        if (!empty($filters['keyword'])) {
            $kw = '%' . mb_strtolower(trim((string)$filters['keyword']), 'UTF-8') . '%';
            $sql .= " AND (
                LOWER(k.maKho) LIKE :kw1
                OR LOWER(k.tenKho) LIKE :kw2
                OR LOWER(k.loaiKho) LIKE :kw3
                OR LOWER(k.dieuKienBaoQuan) LIKE :kw4
                OR LOWER(COALESCE(k.diaChi, '')) LIKE :kw5
            )";
            $params[':kw1'] = $kw;
            $params[':kw2'] = $kw;
            $params[':kw3'] = $kw;
            $params[':kw4'] = $kw;
            $params[':kw5'] = $kw;
        }

        $sql .= " ORDER BY (k.trangThai != 'Hoạt động') ASC, k.maKho ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['sucChuaToiDa']     = (int)$row['sucChuaToiDa'];
            $row['sucChuaHienTai']   = (int)$row['sucChuaHienTai'];
            $row['shelfCount']       = (int)$row['shelfCount'];
            $row['emptyShelfCount']  = (int)$row['emptyShelfCount'];
            $row['activeStockTotal'] = (float)$row['activeStockTotal'];
            $row['hasStoredGoods']   = ($row['sucChuaHienTai'] > 0 || $row['activeStockTotal'] > 0);
        }
        unset($row);

        return $rows;
    }

    /**
     * Lấy chi tiết 1 kho theo mã kho
     */
    public function getKhoTheoMa($maKho) {
        $maKho = strtoupper(trim((string)$maKho));
        if ($maKho === '') {
            return null;
        }

        $sql = "
            SELECT
                k.maKho,
                k.tenKho,
                k.loaiKho,
                k.dieuKienBaoQuan,
                k.diaChi,
                k.nguoiQuanLy,
                ql.hoTen AS tenNguoiQuanLy,
                k.sucChuaToiDa,
                k.sucChuaHienTai,
                k.trangThai,
                (SELECT COUNT(*) FROM vitrikho v WHERE v.maKho = k.maKho) AS shelfCount,
                (SELECT COUNT(*) FROM vitrikho v WHERE v.maKho = k.maKho AND v.trangThaiSuDung = 'Trống' AND v.trangThaiChuaHang = 'Khả dụng') AS emptyShelfCount,
                (SELECT COALESCE(SUM(tk.slTon), 0)
                 FROM tonkho tk
                 INNER JOIN vitrikho v ON tk.maViTri = v.maViTri
                 WHERE v.maKho = k.maKho AND tk.slTon > 0) AS activeStockTotal
            FROM kho k
            LEFT JOIN nhanvien ql ON k.nguoiQuanLy = ql.maNV
            WHERE k.maKho = :maKho
            LIMIT 1
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':maKho' => $maKho]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $row['sucChuaToiDa']     = (int)$row['sucChuaToiDa'];
        $row['sucChuaHienTai']   = (int)$row['sucChuaHienTai'];
        $row['shelfCount']       = (int)$row['shelfCount'];
        $row['emptyShelfCount']  = (int)$row['emptyShelfCount'];
        $row['activeStockTotal'] = (float)$row['activeStockTotal'];
        $row['hasStoredGoods']   = ($row['sucChuaHienTai'] > 0 || $row['activeStockTotal'] > 0);

        return $row;
    }

    /**
     * Lấy danh sách lô hàng đang lưu trữ thực tế trong kho (slTon > 0), sắp xếp theo FEFO
     */
    public function getLoHangTrongKho($maKho) {
        $maKho = strtoupper(trim((string)$maKho));
        if ($maKho === '') {
            return [];
        }

        $sql = "
            SELECT
                COALESCE(tk.maLoNL, tk.maLoTP) AS maLo,
                CASE WHEN tk.maLoNL IS NOT NULL THEN 'Nguyên liệu' ELSE 'Thành phẩm' END AS loaiHang,
                COALESCE(nl.maNL, tp.maTP) AS maMatHang,
                COALESCE(nl.tenNL, tp.tenTP) AS tenMatHang,
                COALESCE(nl.donViTinh, tp.donViTinh) AS donViTinh,
                vt.maViTri,
                vt.day,
                vt.ke,
                vt.tang,
                COALESCE(lonl.ngaySanXuat, lotp.ngaySanXuat) AS ngaySanXuat,
                COALESCE(lonl.hanSuDung, lotp.hanSuDung) AS hanSuDung,
                DATEDIFF(COALESCE(lonl.hanSuDung, lotp.hanSuDung), CURDATE()) AS soNgayConLai,
                tk.slTon,
                tk.soLuongTamGiu,
                tk.trangThai AS trangThaiTon
            FROM tonkho tk
            INNER JOIN vitrikho vt ON tk.maViTri = vt.maViTri
            LEFT JOIN longuyenlieu lonl ON tk.maLoNL = lonl.maLoNL
            LEFT JOIN nguyenlieu nl ON lonl.maNL = nl.maNL
            LEFT JOIN lothanhpham lotp ON tk.maLoTP = lotp.maLoTP
            LEFT JOIN thanhpham tp ON lotp.maTP = tp.maTP
            WHERE vt.maKho = :maKho
              AND tk.slTon > 0
            ORDER BY hanSuDung ASC, maLo ASC, vt.maViTri ASC
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':maKho' => $maKho]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$r) {
            $r['slTon'] = (float)$r['slTon'];
            $r['soLuongTamGiu'] = (float)$r['soLuongTamGiu'];
            $r['soNgayConLai'] = $r['soNgayConLai'] !== null ? (int)$r['soNgayConLai'] : null;
        }
        unset($r);

        return $rows;
    }

    /**
     * Kiểm tra tên kho đã tồn tại trong CSDL chưa (loại trừ mã kho đang sửa nếu có)
     */
    public function checkTenKhoExists($tenKho, $excludeMaKho = null) {
        $sql = "SELECT COUNT(*) FROM kho WHERE LOWER(tenKho) = LOWER(:tenKho)";
        $params = [':tenKho' => trim((string)$tenKho)];
        if (!empty($excludeMaKho)) {
            $sql .= " AND maKho != :excludeMaKho";
            $params[':excludeMaKho'] = strtoupper(trim((string)$excludeMaKho));
        }
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return ((int)$stmt->fetchColumn()) > 0;
    }

    /**
     * Chuẩn hóa và kiểm tra dữ liệu đầu vào cho Thêm mới / Cập nhật kho
     */
    private function validateKhoData(array $data, $excludeMaKho = '') {
        $maKho = strtoupper(trim((string)($data['maKho'] ?? '')));
        $tenKho = trim((string)($data['tenKho'] ?? ''));
        $loaiKho = trim((string)($data['loaiKho'] ?? ''));
        $dieuKienBaoQuan = trim((string)($data['dieuKienBaoQuan'] ?? ''));
        $diaChi = trim((string)($data['diaChi'] ?? ''));
        $nguoiQuanLy = trim((string)($data['nguoiQuanLy'] ?? ''));
        $sucChuaRaw = $data['sucChuaToiDa'] ?? '';

        if ($maKho === '' || $tenKho === '' || $loaiKho === '' || $dieuKienBaoQuan === '' || $nguoiQuanLy === '' || $sucChuaRaw === '') {
            throw new Exception("Vui lòng nhập đầy đủ thông tin bắt buộc (Mã kho, Tên kho, Loại kho, Điều kiện bảo quản, Người phụ trách kho, Sức chứa tối đa).");
        }

        $stmtQL = $this->conn->prepare("
            SELECT nv.hoTen
            FROM nhanvien nv
            LEFT JOIN taikhoan tk ON nv.maNV = tk.maNV
            WHERE nv.maNV = :maNV
              AND (tk.maVaiTro = 'VT03' OR (tk.maVaiTro IS NULL AND nv.vaiTro = 'VT03'))
            LIMIT 1
        ");
        $stmtQL->execute([':maNV' => $nguoiQuanLy]);
        $tenNguoiPhuTrach = $stmtQL->fetchColumn();
        if (!$tenNguoiPhuTrach) {
            throw new Exception("Người phụ trách kho '{$nguoiQuanLy}' không hợp lệ hoặc không thuộc vai trò Nhân viên kho (VT03)!");
        }

        // Ràng buộc 1 nhân viên kho chỉ phụ trách 1 kho
        $stmtDup = $this->conn->prepare("
            SELECT maKho, tenKho
            FROM kho
            WHERE nguoiQuanLy = :maNV
              AND (:excludeMaKho = '' OR maKho <> :excludeMaKho2)
            LIMIT 1
        ");
        $stmtDup->execute([
            ':maNV' => $nguoiQuanLy,
            ':excludeMaKho' => $excludeMaKho,
            ':excludeMaKho2' => $excludeMaKho
        ]);
        $otherKho = $stmtDup->fetch(PDO::FETCH_ASSOC);
        if ($otherKho) {
            throw new Exception("Nhân viên '{$tenNguoiPhuTrach}' ({$nguoiQuanLy}) hiện đang phụ trách '{$otherKho['tenKho']}' ({$otherKho['maKho']}). Mỗi nhân viên kho chỉ được phụ trách 1 kho!");
        }

        if (!preg_match('/^[A-Z0-9_-]{2,20}$/', $maKho)) {
            throw new Exception("Mã kho '{$maKho}' không hợp lệ! Chỉ dùng chữ in hoa không dấu, số, dấu gạch dưới (_) hoặc gạch ngang (-) với độ dài 2–20 ký tự.");
        }

        if (mb_strlen($tenKho, 'UTF-8') > 100) {
            throw new Exception("Tên kho không được vượt quá 100 ký tự.");
        }

        if (mb_strlen($diaChi, 'UTF-8') > 200) {
            throw new Exception("Địa chỉ kho không được vượt quá 200 ký tự.");
        }

        $storageMap = self::getAllowedStorageConditionsMap();
        if (!array_key_exists($loaiKho, $storageMap)) {
            throw new Exception("Loại kho '{$loaiKho}' không hợp lệ! Chỉ chấp nhận: " . implode(', ', array_keys($storageMap)) . ".");
        }

        if (!in_array($dieuKienBaoQuan, $storageMap[$loaiKho], true)) {
            throw new Exception("Điều kiện bảo quản '{$dieuKienBaoQuan}' không phù hợp với '{$loaiKho}'! Các giá trị hợp lệ: " . implode(', ', $storageMap[$loaiKho]) . ".");
        }

        if (filter_var($sucChuaRaw, FILTER_VALIDATE_INT) === false || (int)$sucChuaRaw <= 0) {
            throw new Exception("Sức chứa tối đa không được âm và phải là số nguyên dương lớn hơn 0.");
        }

        return [
            'maKho'           => $maKho,
            'tenKho'          => $tenKho,
            'loaiKho'         => $loaiKho,
            'dieuKienBaoQuan' => $dieuKienBaoQuan,
            'diaChi'          => ($diaChi !== '' ? $diaChi : null),
            'nguoiQuanLy'     => $nguoiQuanLy,
            'sucChuaToiDa'    => (int)$sucChuaRaw
        ];
    }

    /**
     * Thêm kho mới vào CSDL (UC 5.1 - Subflow Thêm kho)
     * Mã kho luôn được hệ thống tự động sinh tăng dần theo Loại kho (không cho phép tự nhập)
     */
    public function themKho($data) {
        $data = (array)$data;
        $loaiKho = trim((string)($data['loaiKho'] ?? ''));
        if ($loaiKho === '') {
            throw new Exception("Vui lòng chọn Loại kho để hệ thống tự động tạo Mã kho!");
        }

        // Luôn tự sinh mã kho ở phía server dựa theo Loại kho và các kho hiện có
        $data['maKho'] = $this->generateNextMaKho($loaiKho);

        $clean = $this->validateKhoData($data);

        if ($this->checkTenKhoExists($clean['tenKho'])) {
            throw new Exception("Tên kho '{$clean['tenKho']}' đã tồn tại trong hệ thống!");
        }

        $sql = "
            INSERT INTO kho (
                maKho, tenKho, loaiKho, dieuKienBaoQuan, diaChi, nguoiQuanLy,
                sucChuaToiDa, sucChuaHienTai, trangThai
            ) VALUES (
                :maKho, :tenKho, :loaiKho, :dieuKienBaoQuan, :diaChi, :nguoiQuanLy,
                :sucChuaToiDa, 0, 'Hoạt động'
            )
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':maKho'           => $clean['maKho'],
            ':tenKho'          => $clean['tenKho'],
            ':loaiKho'         => $clean['loaiKho'],
            ':dieuKienBaoQuan' => $clean['dieuKienBaoQuan'],
            ':diaChi'          => $clean['diaChi'],
            ':nguoiQuanLy'     => $clean['nguoiQuanLy'],
            ':sucChuaToiDa'    => $clean['sucChuaToiDa']
        ]);

        // Đồng bộ kho phụ trách vào nhanvien.maKho
        $this->conn->prepare("UPDATE nhanvien SET maKho = :maKho WHERE maNV = :maNV")
            ->execute([':maKho' => $clean['maKho'], ':maNV' => $clean['nguoiQuanLy']]);

        return [
            'success' => true,
            'message' => "Thêm kho mới '{$clean['tenKho']}' ({$clean['maKho']}) thành công!",
            'maKho'   => $clean['maKho']
        ];
    }

    /**
     * Cập nhật thông tin kho (UC 5.1 - Subflow Cập nhật thông tin kho)
     * - Mã kho khóa cố định, không cho sửa
     * - Sức chứa tối đa mới >= sức chứa hiện tại
     * - Nếu kho đang chứa hàng: khóa Loại kho và Điều kiện bảo quản
     */
    public function capNhatKho($data) {
        $maKho = strtoupper(trim((string)($data['maKho'] ?? '')));
        if ($maKho === '') {
            throw new Exception("Thiếu mã kho cần cập nhật!");
        }

        $current = $this->getKhoTheoMa($maKho);
        if (!$current) {
            throw new Exception("Không tìm thấy kho '{$maKho}' trong hệ thống!");
        }

        // Nếu kho đang chứa hàng, client có thể disable select nên không gửi lên -> giữ giá trị hiện tại để kiểm tra nhất quán
        if ($current['hasStoredGoods']) {
            if (!isset($data['loaiKho']) || trim((string)$data['loaiKho']) === '') {
                $data['loaiKho'] = $current['loaiKho'];
            }
            if (!isset($data['dieuKienBaoQuan']) || trim((string)$data['dieuKienBaoQuan']) === '') {
                $data['dieuKienBaoQuan'] = $current['dieuKienBaoQuan'];
            }
        }

        $clean = $this->validateKhoData((array)$data, $maKho);

        if ($this->checkTenKhoExists($clean['tenKho'], $maKho)) {
            throw new Exception("Tên kho '{$clean['tenKho']}' đã được sử dụng bởi kho khác!");
        }

        $sucChuaHienTai = (int)$current['sucChuaHienTai'];
        if ($clean['sucChuaToiDa'] < $sucChuaHienTai) {
            throw new Exception(
                "Sức chứa tối đa mới (" . number_format($clean['sucChuaToiDa'], 0, ',', '.') .
                ") không được nhỏ hơn sức chứa đang lưu trữ thực tế (" . number_format($sucChuaHienTai, 0, ',', '.') . ")."
            );
        }

        if ($current['hasStoredGoods']) {
            if ($clean['loaiKho'] !== $current['loaiKho'] || $clean['dieuKienBaoQuan'] !== $current['dieuKienBaoQuan']) {
                throw new Exception("Kho đang chứa hàng, không cho phép đổi Loại kho hoặc Điều kiện bảo quản mâu thuẫn với hàng đang lưu trữ.");
            }
        }

        $sql = "
            UPDATE kho
            SET tenKho = :tenKho,
                loaiKho = :loaiKho,
                dieuKienBaoQuan = :dieuKienBaoQuan,
                diaChi = :diaChi,
                nguoiQuanLy = :nguoiQuanLy,
                sucChuaToiDa = :sucChuaToiDa
            WHERE maKho = :maKho
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            ':tenKho'          => $clean['tenKho'],
            ':loaiKho'         => $clean['loaiKho'],
            ':dieuKienBaoQuan' => $clean['dieuKienBaoQuan'],
            ':diaChi'          => $clean['diaChi'],
            ':nguoiQuanLy'     => $clean['nguoiQuanLy'],
            ':sucChuaToiDa'    => $clean['sucChuaToiDa'],
            ':maKho'           => $maKho
        ]);

        // Đồng bộ kho phụ trách vào nhanvien.maKho
        $oldNQL = trim((string)($current['nguoiQuanLy'] ?? ''));
        if ($oldNQL !== '' && $oldNQL !== $clean['nguoiQuanLy']) {
            $this->conn->prepare("UPDATE nhanvien SET maKho = NULL WHERE maNV = :oldMaNV AND maKho = :maKho")
                ->execute([':oldMaNV' => $oldNQL, ':maKho' => $maKho]);
        }
        $this->conn->prepare("UPDATE nhanvien SET maKho = :maKho WHERE maNV = :maNV")
            ->execute([':maKho' => $maKho, ':maNV' => $clean['nguoiQuanLy']]);

        return [
            'success' => true,
            'message' => "Cập nhật thông tin kho '{$clean['tenKho']}' ({$maKho}) thành công!",
            'maKho'   => $maKho
        ];
    }

    /**
     * Kiểm tra điều kiện vô hiệu hóa kho (UC 5.1)
     * 1. Tổng tồn kho tại tất cả vị trí trong kho = 0 (slTon = 0, soLuongTamGiu = 0, sucChuaHienTai = 0)
     * 2. Không có lệnh điều phối nhập/xuất, biên bản kiểm kê, hoặc đề nghị tiêu hủy đang mở
     */
    public function checkCanDisableKho($maKho) {
        $kho = $this->getKhoTheoMa($maKho);
        if (!$kho) {
            throw new Exception("Không tìm thấy kho '{$maKho}' trong hệ thống!");
        }

        if ($kho['trangThai'] === 'Ngừng hoạt động') {
            throw new Exception("Kho '{$kho['tenKho']}' ({$maKho}) hiện đã ở trạng thái Ngừng hoạt động.");
        }

        if ($kho['hasStoredGoods']) {
            throw new Exception("Không thể vô hiệu hóa kho '{$kho['tenKho']}' do kho vẫn còn hàng tồn kho.");
        }

        // Kiểm tra tồn tạm giữ trên các vị trí kệ thuộc kho
        $stmtTamGiu = $this->conn->prepare("
            SELECT COALESCE(SUM(tk.soLuongTamGiu), 0)
            FROM tonkho tk
            INNER JOIN vitrikho v ON tk.maViTri = v.maViTri
            WHERE v.maKho = :maKho
        ");
        $stmtTamGiu->execute([':maKho' => $maKho]);
        if ((float)$stmtTamGiu->fetchColumn() > 0) {
            throw new Exception("Không thể vô hiệu hóa kho '{$kho['tenKho']}' do vẫn còn số lượng hàng đang tạm giữ trên kệ.");
        }

        // Kiểm tra lệnh điều phối nhập đang chờ nhập kho
        $stmtLdpn = $this->conn->prepare("
            SELECT COUNT(*)
            FROM chitietdieuphoinhap
            WHERE maKhoTiepNhan = :maKho AND trangThai = 'Chờ nhập kho'
        ");
        $stmtLdpn->execute([':maKho' => $maKho]);
        if ((int)$stmtLdpn->fetchColumn() > 0) {
            throw new Exception("Không thể vô hiệu hóa kho '{$kho['tenKho']}' do còn lệnh điều phối nhập kho chưa hoàn tất.");
        }

        // Kiểm tra lệnh điều phối xuất đang chờ xuất kho
        $stmtLdpx = $this->conn->prepare("
            SELECT COUNT(*)
            FROM lenhdieuphoixuat
            WHERE maKho = :maKho AND trangThai = 'Chờ xuất kho'
        ");
        $stmtLdpx->execute([':maKho' => $maKho]);
        if ((int)$stmtLdpx->fetchColumn() > 0) {
            throw new Exception("Không thể vô hiệu hóa kho '{$kho['tenKho']}' do còn lệnh điều phối xuất kho chưa hoàn tất.");
        }

        // Kiểm tra biên bản kiểm kê chưa duyệt tại kho
        $stmtBbkk = $this->conn->prepare("
            SELECT COUNT(*)
            FROM bienbankiemke
            WHERE maKho = :maKho AND trangThai IN ('Đang đếm', 'Chờ duyệt')
        ");
        $stmtBbkk->execute([':maKho' => $maKho]);
        if ((int)$stmtBbkk->fetchColumn() > 0) {
            throw new Exception("Không thể vô hiệu hóa kho '{$kho['tenKho']}' do còn biên bản kiểm kê chưa hoàn tất/phê duyệt.");
        }

        // Kiểm tra đề nghị tiêu hủy đang mở gắn với vị trí trong kho
        $stmtDth = $this->conn->prepare("
            SELECT COUNT(*)
            FROM denghitieuhuy dth
            INNER JOIN tonkho tk ON dth.maTonKho = tk.maTonKho
            INNER JOIN vitrikho v ON tk.maViTri = v.maViTri
            WHERE v.maKho = :maKho AND dth.trangThai IN ('Nháp', 'Chờ duyệt', 'Đã duyệt')
        ");
        $stmtDth->execute([':maKho' => $maKho]);
        if ((int)$stmtDth->fetchColumn() > 0) {
            throw new Exception("Không thể vô hiệu hóa kho '{$kho['tenKho']}' do còn đề nghị tiêu hủy chưa hoàn tất.");
        }

        return true;
    }

    /**
     * Vô hiệu hóa kho -> chuyển trạng thái sang 'Ngừng hoạt động' (khớp chk_kho_tt trong quanlykho.sql)
     */
    public function voHieuHoaKho($maKho) {
        $maKho = strtoupper(trim((string)$maKho));
        if ($maKho === '') {
            throw new Exception("Thiếu mã kho cần vô hiệu hóa.");
        }

        $this->checkCanDisableKho($maKho);

        $stmt = $this->conn->prepare("
            UPDATE kho
            SET trangThai = 'Ngừng hoạt động'
            WHERE maKho = :maKho
        ");
        $stmt->execute([':maKho' => $maKho]);

        return [
            'success'   => true,
            'message'   => "Vô hiệu hóa kho '{$maKho}' thành công (Trạng thái: Ngừng hoạt động).",
            'maKho'     => $maKho,
            'trangThai' => 'Ngừng hoạt động'
        ];
    }

    /**
     * Kích hoạt lại kho -> chuyển trạng thái về 'Hoạt động'
     */
    public function kichHoatLaiKho($maKho) {
        $maKho = strtoupper(trim((string)$maKho));
        if ($maKho === '') {
            throw new Exception("Thiếu mã kho cần kích hoạt lại.");
        }

        $kho = $this->getKhoTheoMa($maKho);
        if (!$kho) {
            throw new Exception("Không tìm thấy kho '{$maKho}' trong hệ thống!");
        }

        $stmt = $this->conn->prepare("
            UPDATE kho
            SET trangThai = 'Hoạt động'
            WHERE maKho = :maKho
        ");
        $stmt->execute([':maKho' => $maKho]);

        return [
            'success'   => true,
            'message'   => "Đã kích hoạt lại kho '{$kho['tenKho']}' ({$maKho}) sang trạng thái Hoạt động.",
            'maKho'     => $maKho,
            'trangThai' => 'Hoạt động'
        ];
    }
}
