<?php
/**
 * =========================================================================
 * MODEL: mDotKiemKe
 * Use Case: UC 4.5 - Ban hành kế hoạch đợt kiểm kê
 * Actor chính: Ban giám đốc (Role: VT07 / BanGiamDoc)
 * Bảng sử dụng: dotkiemke, bienbankiemke, chitietkiemke, kho, vitrikho,
 *               tonkho, taikhoan, nhanvien, lothanhpham, thanhpham,
 *               longuyenlieu, nguyenlieu
 * =========================================================================
 */
class mDotKiemKe {
    private $conn;

    public function __construct() {
        // Tự động nhận kết nối MySQL Singleton từ Database.php
        $this->conn = Database::getInstance()->getConnection();
    }

    /**
     * Lấy danh sách Kho đang ở trạng thái 'Hoạt động' thuộc phạm vi kiểm kê
     * Chỉ gồm Kho nguyên liệu và Kho thành phẩm (hoặc lọc theo loại kho)
     */
    public function getDanhSachKhoHoatDong($phamViLoai = '') {
        try {
            $params = [];
            $where = ["trangThai = 'Hoạt động'"];

            if ($phamViLoai === 'NL') {
                $where[] = "loaiKho = 'Kho NVL'";
            } elseif ($phamViLoai === 'TP') {
                $where[] = "loaiKho = 'Kho Thành phẩm'";
            } else {
                $where[] = "loaiKho IN ('Kho NVL', 'Kho Thành phẩm')";
            }

            $whereSql = implode(' AND ', $where);
            $sql = "
                SELECT maKho, tenKho, loaiKho, diaChi, sucChuaToiDa, sucChuaHienTai, trangThai
                FROM kho
                WHERE {$whereSql}
                ORDER BY loaiKho ASC, maKho ASC
            ";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Lỗi mDotKiemKe::getDanhSachKhoHoatDong: " . $e->getMessage());
            throw new Exception("Lỗi khi tải danh sách kho hoạt động.");
        }
    }

    /**
     * Lấy danh sách tài khoản Nhóm kiểm kê khả dụng (maVaiTro = 'VT04', trạng thái 'Hoạt động')
     */
    public function getDanhSachThanhVienKiemKe() {
        try {
            $sql = "
                SELECT 
                    tk.maTaiKhoan,
                    tk.maNV,
                    nv.hoTen,
                    tk.tenDangNhap,
                    tk.maVaiTro,
                    nv.email,
                    nv.soDienThoai,
                    tk.trangThai
                FROM taikhoan tk
                INNER JOIN nhanvien nv ON tk.maNV = nv.maNV
                WHERE tk.maVaiTro = 'VT04'
                  AND tk.trangThai = 'Hoạt động'
                ORDER BY tk.maTaiKhoan ASC
            ";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Lỗi mDotKiemKe::getDanhSachThanhVienKiemKe: " . $e->getMessage());
            throw new Exception("Lỗi khi tải danh sách thành viên Nhóm kiểm kê.");
        }
    }

    /**
     * Tự động sinh gợi ý Mã đợt kiểm kê theo quy tắc KK_YYYY_Qx hoặc KK_YYYYMM
     * Kèm hậu tố mã kho nếu cần để tránh trùng khi có nhiều kho trong cùng kỳ
     */
    public function taoMaDotKiemKeDeXuat($quyTac = 'THANG', $maKho = '', $ngayBatDau = null) {
        $ts = !empty($ngayBatDau) ? strtotime($ngayBatDau) : time();
        if ($ts === false) {
            $ts = time();
        }
        $year = date('Y', $ts);
        $month = (int)date('n', $ts);
        $quarter = (int)ceil($month / 3);

        if ($quyTac === 'QUY') {
            $base = "KK_{$year}_Q{$quarter}";
        } else {
            $base = "KK_{$year}" . str_pad((string)$month, 2, '0', STR_PAD_LEFT);
        }

        $shortKho = '';
        if (!empty($maKho)) {
            $shortKho = '_' . str_replace('KHO_', '', strtoupper(trim($maKho)));
        }

        $candidate = substr($base . $shortKho, 0, 30);

        // Kiểm tra xem mã đã tồn tại trong CSDL chưa, nếu trùng thì thêm số thứ tự
        $stmtCheck = $this->conn->prepare("SELECT COUNT(*) FROM dotkiemke WHERE maDotKiemKe = :ma");
        $stmtCheck->execute([':ma' => $candidate]);
        if ((int)$stmtCheck->fetchColumn() === 0) {
            return $candidate;
        }

        for ($i = 2; $i <= 99; $i++) {
            $suffix = '_' . str_pad((string)$i, 2, '0', STR_PAD_LEFT);
            $nextCandidate = substr($base . $shortKho, 0, 30 - strlen($suffix)) . $suffix;
            $stmtCheck->execute([':ma' => $nextCandidate]);
            if ((int)$stmtCheck->fetchColumn() === 0) {
                return $nextCandidate;
            }
        }

        return substr($base . '_' . date('His'), 0, 30);
    }

    /**
     * Lấy danh sách các Đợt kiểm kê đã ban hành kèm thông tin Kho, Biên bản & Nhân viên kiểm kê chính
     */
    public function getDanhSachDotKiemKe() {
        try {
            $sql = "
                SELECT 
                    d.maDotKiemKe,
                    d.tenDotKiemKe,
                    d.ngayBatDau,
                    d.ngayKetThuc,
                    bb.maKho,
                    d.trangThai,
                    k.tenKho,
                    k.loaiKho,
                    bb.maBienBan,
                    CASE 
                        WHEN k.loaiKho = 'Kho NVL' THEN 'Kiểm kê nguyên liệu'
                        WHEN k.loaiKho = 'Kho Thành phẩm' THEN 'Kiểm kê thành phẩm'
                        ELSE 'Kiểm kê kho'
                    END AS loaiKiemKe,
                    bb.nguoiKiemKe,
                    nv.hoTen AS tenNguoiKiemKe,
                    (SELECT COUNT(*) FROM chitietkiemke ct WHERE ct.maBienBan = bb.maBienBan) AS soDongSnapshot,
                    (SELECT COALESCE(SUM(ct.soLuongTheoSoSach), 0) FROM chitietkiemke ct WHERE ct.maBienBan = bb.maBienBan) AS tongSoLuongChot
                FROM dotkiemke d
                LEFT JOIN bienbankiemke bb ON bb.maDotKiemKe = d.maDotKiemKe
                LEFT JOIN kho k ON bb.maKho = k.maKho
                LEFT JOIN nhanvien nv ON bb.nguoiKiemKe = nv.maNV
                ORDER BY d.ngayBatDau DESC, d.maDotKiemKe DESC
            ";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Lỗi mDotKiemKe::getDanhSachDotKiemKe: " . $e->getMessage());
            throw new Exception("Lỗi khi tải danh sách đợt kiểm kê.");
        }
    }

    /**
     * Lấy chi tiết Snapshot tồn kho sổ sách đã chốt tại thời điểm ban hành của một đợt kiểm kê
     */
    public function getChiTietSnapshotDotKiemKe($maDotKiemKe) {
        try {
            $sqlDot = "
                SELECT 
                    d.*,
                    bb.maKho,
                    k.tenKho,
                    k.loaiKho,
                    bb.maBienBan,
                    CASE 
                        WHEN k.loaiKho = 'Kho NVL' THEN 'Kiểm kê nguyên liệu'
                        WHEN k.loaiKho = 'Kho Thành phẩm' THEN 'Kiểm kê thành phẩm'
                        ELSE 'Kiểm kê kho'
                    END AS loaiKiemKe,
                    bb.ngayKiemKe,
                    bb.nguoiKiemKe,
                    nv.hoTen AS tenNguoiKiemKe
                FROM dotkiemke d
                LEFT JOIN bienbankiemke bb ON bb.maDotKiemKe = d.maDotKiemKe
                LEFT JOIN kho k ON bb.maKho = k.maKho
                LEFT JOIN nhanvien nv ON bb.nguoiKiemKe = nv.maNV
                WHERE d.maDotKiemKe = :maDot
                LIMIT 1
            ";
            $stmtDot = $this->conn->prepare($sqlDot);
            $stmtDot->execute([':maDot' => $maDotKiemKe]);
            $dot = $stmtDot->fetch(PDO::FETCH_ASSOC);

            if (!$dot) {
                return null;
            }

            $snapshot = [];
            if (!empty($dot['maBienBan'])) {
                $sqlSnap = "
                    SELECT 
                        ct.maChiTiet,
                        ct.maBienBan,
                        COALESCE(ct.maLoTP, ct.maLoNL) AS maLo,
                        ct.maViTri,
                        ct.soLuongTheoSoSach,
                        ct.soLuongThucTe AS soLuongTotThucTe,
                        0 AS soLuongHongThucTe,
                        ct.soLuongChenhLech,
                        ct.tinhTrang,
                        COALESCE(tp.tenTP, nl.tenNL, ct.maLoTP, ct.maLoNL) AS tenMatHang,
                        COALESCE(tp.donViTinh, nl.donViTinh, '') AS donViTinh
                    FROM chitietkiemke ct
                    LEFT JOIN lothanhpham lotp ON ct.maLoTP = lotp.maLoTP
                    LEFT JOIN thanhpham tp ON lotp.maTP = tp.maTP
                    LEFT JOIN longuyenlieu lonl ON ct.maLoNL = lonl.maLoNL
                    LEFT JOIN nguyenlieu nl ON lonl.maNL = nl.maNL
                    WHERE ct.maBienBan = :maBienBan
                    ORDER BY ct.maViTri ASC, maLo ASC
                ";
                $stmtSnap = $this->conn->prepare($sqlSnap);
                $stmtSnap->execute([':maBienBan' => $dot['maBienBan']]);
                $snapshot = $stmtSnap->fetchAll(PDO::FETCH_ASSOC);
            }

            $dot['snapshot'] = $snapshot;
            return $dot;
        } catch (PDOException $e) {
            error_log("Lỗi mDotKiemKe::getChiTietSnapshotDotKiemKe: " . $e->getMessage());
            throw new Exception("Lỗi khi tải chi tiết snapshot đợt kiểm kê.");
        }
    }

    /**
     * BAN HÀNH KẾ HOẠCH ĐỢT KIỂM KÊ (TRANSACTION TOÀN VẸN CSDL)
     * Thực hiện đồng bộ trong 1 Transaction:
     * 1. Validate toàn bộ đầu vào (tên đợt, mã đợt, kho hoạt động, tài khoản VT05 hợp lệ, ngày bắt đầu/kết thúc).
     * 2. Khóa kiểm tra trùng maDotKiemKe trong bảng dotkiemke (FOR UPDATE).
     * 3. Lưu bản ghi đợt kiểm kê vào bảng `dotkiemke` (trangThai = 'Đang thực hiện').
     * 4. Tạo bản ghi biên bản kiểm kê khởi tạo trong `bienbankiemke` liên kết (tenDotKiemKe, maKho, nguoiKiemKe).
     * 5. Chốt số liệu tồn kho sổ sách (`tonkho.slTon`) của đúng kho đã chọn vào `chitietkiemke.soLuongTheoSoSach`.
     * 6. Commit Transaction. Rollback toàn bộ nếu có bất kỳ lỗi nào.
     */
    public function banHanhKeHoachKiemKe($maDotKiemKe, $tenDotKiemKe, $maKho, $ngayBatDau, $ngayKetThuc, $maTaiKhoanKiemKe, $nguoiBanHanh = '') {
        $maDot = strtoupper(trim((string)$maDotKiemKe));
        $tenDot = trim((string)$tenDotKiemKe);
        $maKhoClean = trim((string)$maKho);
        $ngayBD = trim((string)$ngayBatDau);
        $ngayKT = trim((string)$ngayKetThuc);
        $maTK = trim((string)$maTaiKhoanKiemKe);
        $nguoiBH = trim((string)$nguoiBanHanh);

        if ($nguoiBH === '') {
            return [
                'success'   => false,
                'errorCode' => 'UNAUTHORIZED',
                'message'   => 'Phiên làm việc đã hết hạn. Vui lòng đăng nhập lại!'
            ];
        }

        // 1. Validate dữ liệu bắt buộc (Mục 6)
        if ($tenDot === '') {
            return [
                'success'   => false,
                'errorCode' => 'EMPTY_NAME',
                'field'     => 'tenDotKiemKe',
                'message'   => 'Tên đợt kiểm kê không được để trống!'
            ];
        }
        if (mb_strlen($tenDot, 'UTF-8') > 100) {
            return [
                'success'   => false,
                'errorCode' => 'NAME_TOO_LONG',
                'field'     => 'tenDotKiemKe',
                'message'   => 'Tên đợt kiểm kê không được vượt quá 100 ký tự!'
            ];
        }
        if ($maDot === '' || !preg_match('/^[A-Z0-9_-]{3,30}$/', $maDot)) {
            return [
                'success'   => false,
                'errorCode' => 'INVALID_CODE',
                'field'     => 'maDotKiemKe',
                'message'   => 'Mã đợt kiểm kê không hợp lệ (Chỉ gồm chữ cái, số, dấu _ hoặc -, độ dài 3-30 ký tự)!'
            ];
        }
        if ($maKhoClean === '') {
            return [
                'success'   => false,
                'errorCode' => 'EMPTY_WAREHOUSE',
                'field'     => 'maKho',
                'message'   => 'Vui lòng chọn kho thuộc phạm vi kiểm kê!'
            ];
        }
        if ($maTK === '') {
            return [
                'success'   => false,
                'errorCode' => 'EMPTY_MEMBER',
                'field'     => 'maTaiKhoan',
                'message'   => 'Vui lòng chọn thành viên Nhóm kiểm kê để phân công!'
            ];
        }
        $dtBD = DateTime::createFromFormat('Y-m-d', $ngayBD);
        if ($ngayBD === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngayBD) || !$dtBD || $dtBD->format('Y-m-d') !== $ngayBD) {
            return [
                'success'   => false,
                'errorCode' => 'INVALID_START_DATE',
                'field'     => 'ngayBatDau',
                'message'   => 'Ngày bắt đầu kiểm kê không hợp lệ!'
            ];
        }
        if ($ngayKT !== '') {
            $dtKT = DateTime::createFromFormat('Y-m-d', $ngayKT);
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $ngayKT) || !$dtKT || $dtKT->format('Y-m-d') !== $ngayKT) {
                return [
                    'success'   => false,
                    'errorCode' => 'INVALID_END_DATE',
                    'field'     => 'ngayKetThuc',
                    'message'   => 'Ngày kết thúc kiểm kê không hợp lệ!'
                ];
            }
            if ($ngayKT < $ngayBD) {
                return [
                    'success'   => false,
                    'errorCode' => 'END_BEFORE_START',
                    'field'     => 'ngayKetThuc',
                    'message'   => 'Ngày kết thúc không được nhỏ hơn ngày bắt đầu!'
                ];
            }
        }

        try {
            $this->conn->beginTransaction();

            // 2. Kiểm tra Kho tồn tại và đang ở trạng thái 'Hoạt động'
            $stmtKho = $this->conn->prepare("
                SELECT maKho, tenKho, loaiKho, trangThai 
                FROM kho 
                WHERE maKho = :maKho 
                LIMIT 1
            ");
            $stmtKho->execute([':maKho' => $maKhoClean]);
            $kho = $stmtKho->fetch(PDO::FETCH_ASSOC);

            if (!$kho) {
                $this->conn->rollBack();
                return [
                    'success'   => false,
                    'errorCode' => 'WAREHOUSE_NOT_FOUND',
                    'field'     => 'maKho',
                    'message'   => "Kho '{$maKhoClean}' không tồn tại trong hệ thống!"
                ];
            }
            if ($kho['trangThai'] !== 'Hoạt động') {
                $this->conn->rollBack();
                return [
                    'success'   => false,
                    'errorCode' => 'WAREHOUSE_INACTIVE',
                    'field'     => 'maKho',
                    'message'   => "Kho '{$kho['tenKho']}' hiện đang ở trạng thái '{$kho['trangThai']}', không thể ban hành kiểm kê!"
                ];
            }
            if (!in_array($kho['loaiKho'], ['Kho NVL', 'Kho Thành phẩm'], true)) {
                $this->conn->rollBack();
                return [
                    'success'   => false,
                    'errorCode' => 'WAREHOUSE_INVALID_TYPE',
                    'field'     => 'maKho',
                    'message'   => "Kho '{$kho['tenKho']}' không thuộc phạm vi Kho nguyên liệu hoặc Kho thành phẩm!"
                ];
            }

            // 3. Kiểm tra tài khoản Nhóm kiểm kê tồn tại, đúng vai trò VT04 và đang Hoạt động
            $stmtTK = $this->conn->prepare("
                SELECT tk.maTaiKhoan, tk.maNV, nv.hoTen, tk.maVaiTro, tk.trangThai AS ttTK
                FROM taikhoan tk
                INNER JOIN nhanvien nv ON tk.maNV = nv.maNV
                WHERE tk.maTaiKhoan = :maTK
                LIMIT 1
            ");
            $stmtTK->execute([':maTK' => $maTK]);
            $tkInfo = $stmtTK->fetch(PDO::FETCH_ASSOC);

            if (!$tkInfo || $tkInfo['maVaiTro'] !== 'VT04' || $tkInfo['ttTK'] !== 'Hoạt động') {
                $this->conn->rollBack();
                return [
                    'success'   => false,
                    'errorCode' => 'INVALID_MEMBER',
                    'field'     => 'maTaiKhoan',
                    'message'   => 'Tài khoản được chọn không hợp lệ hoặc không thuộc Nhóm kiểm kê đang hoạt động!'
                ];
            }

            // 4. Kiểm tra trùng Mã đợt kiểm kê với khóa FOR UPDATE
            $stmtDup = $this->conn->prepare("SELECT maDotKiemKe FROM dotkiemke WHERE maDotKiemKe = :maDot LIMIT 1 FOR UPDATE");
            $stmtDup->execute([':maDot' => $maDot]);
            if ($stmtDup->fetchColumn()) {
                $this->conn->rollBack();
                return [
                    'success'   => false,
                    'errorCode' => 'DUPLICATE_CODE',
                    'field'     => 'maDotKiemKe',
                    'message'   => "Mã đợt kiểm kê '{$maDot}' đã tồn tại trong hệ thống. Vui lòng điều chỉnh hoặc tạo mã khác!"
                ];
            }

            // 5. Lưu bản ghi Đợt kiểm kê vào bảng `dotkiemke` (trạng thái 'Đang diễn ra')
            $sqlInsertDot = "
                INSERT INTO dotkiemke (
                    maDotKiemKe, tenDotKiemKe, ngayBatDau, ngayKetThuc, nguoiBanHanh, trangThai
                ) VALUES (
                    :maDot, :tenDot, :ngayBD, :ngayKT, :nguoiBH, 'Đang diễn ra'
                )
            ";
            $stmtInsertDot = $this->conn->prepare($sqlInsertDot);
            $stmtInsertDot->execute([
                ':maDot'   => $maDot,
                ':tenDot'  => $tenDot,
                ':ngayBD'  => $ngayBD,
                ':ngayKT'  => ($ngayKT !== '') ? $ngayKT : null,
                ':nguoiBH' => $nguoiBH
            ]);

            // 6. Sinh mã Biên bản kiểm kê khởi tạo: BBKK_YYYYMMDD_XXX
            $today = date('Ymd');
            $prefixBB = "BBKK_{$today}_";
            $stmtMaxBB = $this->conn->prepare("
                SELECT maBienBan 
                FROM bienbankiemke 
                WHERE maBienBan LIKE :pfx 
                ORDER BY maBienBan DESC 
                LIMIT 1 
                FOR UPDATE
            ");
            $stmtMaxBB->execute([':pfx' => $prefixBB . '%']);
            $lastBB = $stmtMaxBB->fetchColumn();

            $seqBB = 1;
            if ($lastBB && preg_match('/_(\d+)$/', $lastBB, $mBB)) {
                $seqBB = (int)$mBB[1] + 1;
            }
            $maBienBan = $prefixBB . str_pad((string)$seqBB, 3, '0', STR_PAD_LEFT);

            // Lưu Biên bản kiểm kê khởi tạo vào bảng `bienbankiemke`
            $sqlInsertBB = "
                INSERT INTO bienbankiemke (
                    maBienBan, maDotKiemKe, maKho, ngayKiemKe, nguoiKiemKe, trangThai
                ) VALUES (
                    :maBienBan, :maDot, :maKho, :ngayKiemKe, :nguoiKiemKe, 'Đang đếm'
                )
            ";
            $stmtInsertBB = $this->conn->prepare($sqlInsertBB);
            $stmtInsertBB->execute([
                ':maBienBan'   => $maBienBan,
                ':maDot'       => $maDot,
                ':maKho'       => $maKhoClean,
                ':ngayKiemKe'  => $ngayBD,
                ':nguoiKiemKe' => $tkInfo['maNV']
            ]);

            // 7. Chốt số liệu tồn kho sổ sách tại thời điểm ban hành vào bảng `chitietkiemke`
            $isKhoNL = ($kho['loaiKho'] === 'Kho NVL');
            $loCondition = $isKhoNL ? 'tk.maLoNL IS NOT NULL' : 'tk.maLoTP IS NOT NULL';
            $sqlGetTon = "
                SELECT tk.maTonKho, tk.maLoNL, tk.maLoTP, tk.maViTri, tk.slTon
                FROM tonkho tk
                INNER JOIN vitrikho vk ON tk.maViTri = vk.maViTri
                WHERE vk.maKho = :maKho
                  AND {$loCondition}
                  AND tk.slTon > 0
                ORDER BY tk.maViTri ASC, tk.maTonKho ASC
                FOR UPDATE
            ";
            $stmtGetTon = $this->conn->prepare($sqlGetTon);
            $stmtGetTon->execute([':maKho' => $maKhoClean]);
            $tonRows = $stmtGetTon->fetchAll(PDO::FETCH_ASSOC);

            // Sinh mã Chi tiết kiểm kê duy nhất: CTKK_YYYYMMDD_XXXX
            $prefixCT = "CTKK_{$today}_";
            $stmtMaxCT = $this->conn->prepare("
                SELECT maChiTiet 
                FROM chitietkiemke 
                WHERE maChiTiet LIKE :pfx 
                ORDER BY maChiTiet DESC 
                LIMIT 1 
                FOR UPDATE
            ");
            $stmtMaxCT->execute([':pfx' => $prefixCT . '%']);
            $lastCT = $stmtMaxCT->fetchColumn();

            $seqCT = 1;
            if ($lastCT && preg_match('/_(\d+)$/', $lastCT, $mCT)) {
                $seqCT = (int)$mCT[1] + 1;
            }

            $sqlInsertCT = "
                INSERT INTO chitietkiemke (
                    maChiTiet, maBienBan, maLoNL, maLoTP, maViTri, soLuongTheoSoSach, soLuongThucTe, soLuongChenhLech, tinhTrang
                ) VALUES (
                    :maChiTiet, :maBienBan, :maLoNL, :maLoTP, :maViTri, :soLuongSoSach, 0.00, 0.00, 'Chốt sổ sách ban hành'
                )
            ";
            $stmtInsertCT = $this->conn->prepare($sqlInsertCT);

            $soDongSnapshot = 0;
            foreach ($tonRows as $tr) {
                $maChiTiet = $prefixCT . str_pad((string)$seqCT++, 4, '0', STR_PAD_LEFT);
                $stmtInsertCT->execute([
                    ':maChiTiet'     => $maChiTiet,
                    ':maBienBan'     => $maBienBan,
                    ':maLoNL'        => $tr['maLoNL'],
                    ':maLoTP'        => $tr['maLoTP'],
                    ':maViTri'       => $tr['maViTri'],
                    ':soLuongSoSach' => (float)$tr['slTon']
                ]);
                $soDongSnapshot++;
            }

            // 8. Commit Transaction
            $this->conn->commit();

            return [
                'success'        => true,
                'maDotKiemKe'    => $maDot,
                'maBienBan'      => $maBienBan,
                'soDongSnapshot' => $soDongSnapshot,
                'nguoiPhanCong'  => $tkInfo['hoTen'],
                'message'        => "Ban hành kế hoạch đợt kiểm kê thành công! Đã lưu đợt {$maDot}, chốt {$soDongSnapshot} dòng tồn kho sổ sách vào biên bản {$maBienBan} và phân công cho {$tkInfo['hoTen']}."
            ];
        } catch (Exception $e) {
            if ($this->conn && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log("Lỗi mDotKiemKe::banHanhKeHoachKiemKe: " . $e->getMessage());
            return [
                'success'   => false,
                'errorCode' => 'DB_TRANSACTION_ERROR',
                'message'   => 'Không thể ban hành kế hoạch đợt kiểm kê do lỗi hệ thống!'
            ];
        }
    }
}
