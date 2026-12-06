<?php
/**
 * =========================================================================
 * MODEL: mPhieuNhapTP
 * Chức năng: Lập phiếu nhập thành phẩm (Hỗ trợ phân bổ đa kệ - chitietphieunhap)
 * Use Case: UC 3.2 - Lập phiếu nhập thành phẩm
 * Phụ trách: Nhân viên kho (Role: VT03 / NhanVienKho)
 * =========================================================================
 */
class mPhieuNhapTP {
    private $conn;

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
    }

    /**
     * Xác định ràng buộc phạm vi kho cho Nhân viên kho (VT03).
     * VT01/VT02/VT06 không bị giới hạn kho; VT03 chỉ thao tác trong kho được phân công.
     */
    private function resolveVt03WarehouseScope(): array {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        $user = $_SESSION['user'] ?? null;
        if (!is_array($user)) {
            return ['scoped' => false, 'maKho' => null];
        }
        $maVaiTro = trim((string)($user['maVaiTro'] ?? ''));
        if ($maVaiTro !== 'VT03') {
            return ['scoped' => false, 'maKho' => null];
        }
        if (array_key_exists('maKho', $user)) {
            $maKho = $user['maKho'] !== null ? trim((string)$user['maKho']) : '';
            return ['scoped' => true, 'maKho' => ($maKho !== '' ? $maKho : null)];
        }
        $maNV = trim((string)($user['maNV'] ?? ''));
        if ($maNV !== '') {
            $stmt = $this->conn->prepare("SELECT maKho FROM nhanvien WHERE maNV = :maNV LIMIT 1");
            $stmt->execute([':maNV' => $maNV]);
            $dbKho = $stmt->fetchColumn();
            $maKho = ($dbKho !== false && $dbKho !== null) ? trim((string)$dbKho) : '';
            return ['scoped' => true, 'maKho' => ($maKho !== '' ? $maKho : null)];
        }
        return ['scoped' => true, 'maKho' => null];
    }

    /**
     * Lấy danh sách Lệnh điều phối tiếp nhận thành phẩm + chi tiết đa kệ đã nhập (nếu có)
     */
    public function getDanhSachLenhDieuPhoi() {
        try {
            $scope = $this->resolveVt03WarehouseScope();
            if ($scope['scoped'] && $scope['maKho'] === null) {
                return [];
            }

            $params = [];
            $whereScope = '';
            if ($scope['scoped']) {
                $whereScope = ' AND l.maKhoTiepNhan = :vt03Kho';
                $params[':vt03Kho'] = $scope['maKho'];
            }

            $sql = "
                SELECT 
                    l.maLenhDieuPhoi,
                    'TP' AS loaiHang,
                    l.maLoTP AS maLo,
                    l.maLoTP,
                    l.maKhoTiepNhan,
                    l.soLuongPhanBo,
                    l.ngayDieuPhoi,
                    l.nguoiDieuPhoi,
                    l.lyDoGiaiTrinh,
                    l.trangThai,
                    tp.maTP,
                    tp.tenTP,
                    tp.donViTinh,
                    tp.quyCachDongGoi,
                    COALESCE(kh.maPhanXuong, 'Phân xưởng sản xuất') AS phanXuong,
                    lotp.ngaySanXuat,
                    lotp.hanSuDung,
                    lotp.trangThaiKiemDinh,
                    k.tenKho,
                    COALESCE(nv.hoTen, l.nguoiDieuPhoi) AS tenNguoiDieuPhoi,
                    pnk.maPNK,
                    pnk.ngayNhapThucTe,
                    pnk.ghiChu AS ghiChuNhapKho,
                    pnk.slThucNhap,
                    pnk.soLuongChenhLech,
                    pnk.lyDoChenhLech
                FROM lenhdieuphoinhap l
                INNER JOIN lothanhpham lotp ON l.maLoTP = lotp.maLoTP
                INNER JOIN thanhpham tp ON lotp.maTP = tp.maTP
                LEFT JOIN kehoachsanxuat kh ON lotp.maKeHoach = kh.maKeHoach
                LEFT JOIN kho k ON l.maKhoTiepNhan = k.maKho
                LEFT JOIN nhanvien nv ON l.nguoiDieuPhoi = nv.maNV
                LEFT JOIN phieunhapkho pnk ON l.maLenhDieuPhoi = pnk.maLenhDieuPhoi
                WHERE l.maLoTP IS NOT NULL{$whereScope}
                ORDER BY 
                    CASE 
                        WHEN l.trangThai = 'Chờ nhập kho' THEN 0 
                        WHEN l.trangThai LIKE 'Chờ%' THEN 1 
                        ELSE 2 
                    END ASC,
                    l.maLenhDieuPhoi ASC
            ";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Nạp chi tiết các ô kệ đã lưu từ bảng chitietphieunhap cho các lệnh đã có phiếu nhập
            $pnkIds = [];
            foreach ($orders as $o) {
                if (!empty($o['maPNK'])) {
                    $pnkIds[] = $o['maPNK'];
                }
            }
            $pnkIds = array_values(array_unique($pnkIds));

            $chiTietMap = [];
            if (!empty($pnkIds)) {
                $placeholders = implode(',', array_fill(0, count($pnkIds), '?'));
                $stmtCT = $this->conn->prepare("
                    SELECT maPNK, maViTri, soLuongNhap
                    FROM chitietphieunhap
                    WHERE maPNK IN ($placeholders)
                    ORDER BY maChiTiet ASC
                ");
                $stmtCT->execute($pnkIds);
                foreach ($stmtCT->fetchAll(PDO::FETCH_ASSOC) as $ct) {
                    $chiTietMap[$ct['maPNK']][] = [
                        'maViTri'     => $ct['maViTri'],
                        'soLuongNhap' => (float)$ct['soLuongNhap']
                    ];
                }
            }

            foreach ($orders as &$o) {
                $o['chiTietKe'] = (!empty($o['maPNK']) && isset($chiTietMap[$o['maPNK']]))
                    ? $chiTietMap[$o['maPNK']]
                    : [];
            }
            unset($o);

            return $orders;
        } catch (PDOException $e) {
            $errMsg = "Lỗi truy vấn danh sách lệnh điều phối: " . $e->getMessage();
            error_log($errMsg);
            throw new Exception($errMsg);
        }
    }

    /**
     * Lấy danh sách vị trí kệ thuộc Kho Thành phẩm & Kho Hàng lỗi kèm sức chứa còn trống thực tế
     */
    public function getViTriKhoKhaDung($maKho = null) {
        try {
            $scope = $this->resolveVt03WarehouseScope();
            if ($scope['scoped']) {
                if ($scope['maKho'] === null) {
                    return [];
                }
                if (!empty($maKho) && $maKho !== $scope['maKho']) {
                    return [];
                }
                $maKho = $scope['maKho'];
            }

            $sql = "
                SELECT 
                    v.maViTri,
                    v.maKho,
                    k.tenKho,
                    k.loaiKho,
                    v.day,
                    v.ke,
                    v.tang,
                    v.sucChuaKhaDung,
                    COALESCE(SUM(tk.slTon), 0) AS slDangChua,
                    GREATEST(0, v.sucChuaKhaDung - COALESCE(SUM(tk.slTon), 0)) AS sucChuaConTrong,
                    v.trangThaiSuDung,
                    v.trangThaiChuaHang
                FROM vitrikho v
                INNER JOIN kho k ON v.maKho = k.maKho
                LEFT JOIN tonkho tk ON v.maViTri = tk.maViTri AND tk.slTon > 0
                WHERE k.loaiKho IN ('Kho Thành phẩm', 'Kho Hàng lỗi')
                  AND v.maViTri NOT LIKE '%/%'
            ";

            $params = [];
            if (!empty($maKho)) {
                $sql .= " AND v.maKho = :maKho";
                $params[':maKho'] = $maKho;
            }

            $sql .= "
                GROUP BY v.maViTri, v.maKho, k.tenKho, k.loaiKho, v.day, v.ke, v.tang,
                         v.sucChuaKhaDung, v.trangThaiSuDung, v.trangThaiChuaHang
                ORDER BY 
                    CASE 
                        WHEN v.trangThaiChuaHang = 'Khả dụng' AND (v.trangThaiSuDung = 'Trống' OR v.trangThaiSuDung = 'Còn trống') THEN 1
                        WHEN v.trangThaiChuaHang = 'Khả dụng' AND v.trangThaiSuDung = 'Đang chứa' AND (v.sucChuaKhaDung - COALESCE(SUM(tk.slTon), 0)) > 0 THEN 2
                        ELSE 3
                    END ASC,
                    v.maKho ASC, v.day ASC, v.ke ASC, v.tang ASC
            ";

            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            $errMsg = "Lỗi truy vấn vị trí kệ thành phẩm: " . $e->getMessage();
            error_log($errMsg);
            throw new Exception($errMsg);
        }
    }

    /**
     * Lưu Phiếu Nhập Kho Thành Phẩm hỗ trợ phân bổ ĐA KỆ (Transaction toàn vẹn)
     * @param array $phanBoKe Mảng các mục [['maViTri' => '...', 'soLuongNhap' => 1000], ...]
     */
    public function luuPhieuNhapKho($maLenhDieuPhoi, $phanBoKe, $maNV, $ghiChu = '', $slThucNhap = null, $lyDoChenhLech = null) {
        if (empty($maNV)) {
            return ['success' => false, 'message' => 'Phiên làm việc đã hết hạn. Vui lòng đăng nhập lại!'];
        }

        if (!is_array($phanBoKe) || count($phanBoKe) === 0) {
            return ['success' => false, 'message' => 'Vui lòng chọn ít nhất 1 vị trí kệ và nhập số lượng phân bổ!'];
        }

        try {
            $this->conn->beginTransaction();

            // 1. Khóa và kiểm tra Lệnh điều phối
            $stmtCheck = $this->conn->prepare("
                SELECT l.*, lotp.maTP, lotp.soLuongTon AS slTonLo
                FROM lenhdieuphoinhap l
                INNER JOIN lothanhpham lotp ON l.maLoTP = lotp.maLoTP
                WHERE l.maLenhDieuPhoi = :maLenh
                LIMIT 1
                FOR UPDATE
            ");
            $stmtCheck->execute([':maLenh' => $maLenhDieuPhoi]);
            $lenh = $stmtCheck->fetch(PDO::FETCH_ASSOC);

            if (!$lenh) {
                $this->conn->rollBack();
                return ['success' => false, 'message' => 'Không tìm thấy lệnh điều phối tiếp nhận trong CSDL!'];
            }

            $scope = $this->resolveVt03WarehouseScope();
            if ($scope['scoped'] && ($scope['maKho'] === null || $lenh['maKhoTiepNhan'] !== $scope['maKho'])) {
                $this->conn->rollBack();
                return ['success' => false, 'message' => "Từ chối truy cập: Lệnh điều phối '{$maLenhDieuPhoi}' không thuộc kho được phân công cho bạn!"];
            }

            $trangThaiHopLe = ['Chờ nhập kho', 'Chờ tiếp nhận'];
            if (!in_array($lenh['trangThai'], $trangThaiHopLe, true)) {
                $this->conn->rollBack();
                return [
                    'success' => false,
                    'message' => "Lệnh điều phối này không ở trạng thái chờ nhập kho (Trạng thái hiện tại: '{$lenh['trangThai']}')!"
                ];
            }

            // Chặn trùng lặp phiếu nhập trên cùng 1 lệnh điều phối
            $stmtCheckPNK = $this->conn->prepare("SELECT maPNK FROM phieunhapkho WHERE maLenhDieuPhoi = :maLenh LIMIT 1");
            $stmtCheckPNK->execute([':maLenh' => $maLenhDieuPhoi]);
            if ($stmtCheckPNK->fetch()) {
                $this->conn->rollBack();
                return ['success' => false, 'message' => 'Lệnh điều phối này đã tồn tại Phiếu nhập kho trong hệ thống!'];
            }

            // 2. Kiểm tra số lượng thực nhận & lý do chênh lệch
            if ($slThucNhap === null || $slThucNhap === '') {
                $this->conn->rollBack();
                return ['success' => false, 'message' => 'Số lượng thực nhận không được để trống!'];
            }

            $slThuc = round((float)$slThucNhap, 2);
            $slPhanBo = round((float)$lenh['soLuongPhanBo'], 2);

            if ($slThuc <= 0) {
                $this->conn->rollBack();
                return ['success' => false, 'message' => 'Số lượng thực nhận phải lớn hơn 0!'];
            }

            if ($slPhanBo > 0 && $slThuc > $slPhanBo + 0.001) {
                $this->conn->rollBack();
                return ['success' => false, 'message' => 'Số lượng thực nhận không được vượt quá số lượng phân bổ của lệnh điều phối!'];
            }

            $soLuongChenhLech = round(max(0, $slPhanBo - $slThuc), 2);
            if ($soLuongChenhLech > 0 && empty(trim((string)$lyDoChenhLech))) {
                $this->conn->rollBack();
                return ['success' => false, 'message' => 'Số lượng thực nhận nhỏ hơn điều phối. Bắt buộc phải nhập lý do chênh lệch/hao hụt!'];
            }

            // 3. Khóa và kiểm tra danh sách phân bổ ĐA KỆ
            $validatedAllocations = [];
            $seenShelves = [];
            $tongPhanBoKe = 0.0;

            $stmtLockVT = $this->conn->prepare("SELECT * FROM vitrikho WHERE maViTri = :maVT LIMIT 1 FOR UPDATE");
            $stmtTonKe  = $this->conn->prepare("SELECT COALESCE(SUM(slTon), 0) AS slDangChua FROM tonkho WHERE maViTri = :maVT FOR UPDATE");

            foreach ($phanBoKe as $item) {
                $maVT = trim((string)($item['maViTri'] ?? ''));
                $slKe = round((float)($item['soLuongNhap'] ?? 0), 2);

                if ($maVT === '' || $slKe <= 0) {
                    $this->conn->rollBack();
                    return ['success' => false, 'message' => 'Danh sách phân bổ kệ chứa vị trí rỗng hoặc số lượng không hợp lệ (phải > 0)!'];
                }

                if (isset($seenShelves[$maVT])) {
                    $this->conn->rollBack();
                    return ['success' => false, 'message' => "Vị trí kệ {$maVT} bị trùng lặp trong danh sách phân bổ!"];
                }
                $seenShelves[$maVT] = true;

                $stmtLockVT->execute([':maVT' => $maVT]);
                $viTri = $stmtLockVT->fetch(PDO::FETCH_ASSOC);
                if (!$viTri) {
                    $this->conn->rollBack();
                    return ['success' => false, 'message' => "Vị trí kệ {$maVT} không tồn tại trong hệ thống!"];
                }

                // Kiểm tra đúng kho tiếp nhận của lệnh
                if (!empty($lenh['maKhoTiepNhan']) && !empty($viTri['maKho']) && $viTri['maKho'] !== $lenh['maKhoTiepNhan']) {
                    $this->conn->rollBack();
                    return [
                        'success' => false,
                        'message' => "Lỗi sai kho: Lệnh chỉ định kho '{$lenh['maKhoTiepNhan']}', nhưng kệ '{$maVT}' thuộc kho '{$viTri['maKho']}'!"
                    ];
                }

                // Kiểm tra trạng thái khóa/bảo trì
                if (!empty($viTri['trangThaiChuaHang']) && $viTri['trangThaiChuaHang'] !== 'Khả dụng') {
                    $this->conn->rollBack();
                    return ['success' => false, 'message' => "Vị trí kệ {$maVT} đang ở trạng thái '{$viTri['trangThaiChuaHang']}', không thể lưu hàng!"];
                }

                if ($viTri['trangThaiSuDung'] === 'Đầy') {
                    $this->conn->rollBack();
                    return ['success' => false, 'message' => "Vị trí kệ {$maVT} đã đầy! Vui lòng chọn kệ còn sức chứa trống."];
                }

                // Đối chiếu sức chứa còn trống thực tế
                $stmtTonKe->execute([':maVT' => $maVT]);
                $slDangChua = (float)$stmtTonKe->fetchColumn();
                $sucChuaToiDa = (float)($viTri['sucChuaKhaDung'] ?? 0);
                $sucChuaConTrong = max(0, $sucChuaToiDa - $slDangChua);

                if ($sucChuaToiDa > 0 && $slKe > $sucChuaConTrong + 0.001) {
                    $this->conn->rollBack();
                    return [
                        'success' => false,
                        'message' => "Vượt sức chứa kệ {$maVT}: Sức chứa còn trống chỉ còn " . number_format($sucChuaConTrong, 0, ',', '.') . ", không đủ xếp " . number_format($slKe, 0, ',', '.') . "!"
                    ];
                }

                $tongPhanBoKe = round($tongPhanBoKe + $slKe, 2);
                $validatedAllocations[] = [
                    'maViTri'       => $maVT,
                    'soLuongNhap'   => $slKe,
                    'slDangChua'    => $slDangChua,
                    'sucChuaToiDa'  => $sucChuaToiDa
                ];
            }

            if (abs($tongPhanBoKe - $slThuc) > 0.001) {
                $this->conn->rollBack();
                return [
                    'success' => false,
                    'message' => "Tổng số lượng phân bổ lên các kệ (" . number_format($tongPhanBoKe, 0, ',', '.') . ") phải bằng đúng Số lượng thực nhận (" . number_format($slThuc, 0, ',', '.') . ")!"
                ];
            }

            // 4. Sinh mã Phiếu Nhập Kho (PNK_TP_YYYYMMDD_xxx)
            $datePrefix = date('Ymd');
            $stmtMaxPNK = $this->conn->prepare("
                SELECT maPNK FROM phieunhapkho
                WHERE maPNK LIKE :pattern
                ORDER BY maPNK DESC
                LIMIT 1
                FOR UPDATE
            ");
            $stmtMaxPNK->execute([':pattern' => "PNK_TP_{$datePrefix}_%"]);
            $lastPNK = $stmtMaxPNK->fetchColumn();
            $nextSeq = 1;
            if ($lastPNK) {
                $parts = explode('_', $lastPNK);
                $nextSeq = (int)end($parts) + 1;
            }
            $maPNK = 'PNK_TP_' . $datePrefix . '_' . str_pad((string)$nextSeq, 3, '0', STR_PAD_LEFT);

            // 5. INSERT bảng cha phieunhapkho (KHÔNG còn cột maViTri)
            $stmtInsertPNK = $this->conn->prepare("
                INSERT INTO phieunhapkho
                (maPNK, maLenhDieuPhoi, ngayNhapThucTe, nguoiLap, slThucNhap, soLuongChenhLech, lyDoChenhLech, ghiChu, trangThai)
                VALUES
                (:maPNK, :maLenh, NOW(), :nguoiLap, :slThucNhap, :soLuongChenhLech, :lyDoChenhLech, :ghiChu, 'Hoàn tất')
            ");
            $stmtInsertPNK->execute([
                ':maPNK'            => $maPNK,
                ':maLenh'           => $maLenhDieuPhoi,
                ':nguoiLap'         => $maNV,
                ':slThucNhap'       => $slThuc,
                ':soLuongChenhLech' => $soLuongChenhLech,
                ':lyDoChenhLech'    => !empty(trim((string)$lyDoChenhLech)) ? trim((string)$lyDoChenhLech) : null,
                ':ghiChu'           => !empty(trim((string)$ghiChu)) ? trim((string)$ghiChu) : null
            ]);

            // 6. Sinh STT cho bảng con chitietphieunhap (CTPN_xxxxx)
            $stmtMaxCT = $this->conn->prepare("
                SELECT COALESCE(MAX(CAST(SUBSTRING(maChiTiet, 6) AS UNSIGNED)), 0)
                FROM chitietphieunhap
                WHERE maChiTiet LIKE 'CTPN_%'
                FOR UPDATE
            ");
            $stmtMaxCT->execute();
            $nextCtSeq = (int)$stmtMaxCT->fetchColumn();

            $stmtInsertCT = $this->conn->prepare("
                INSERT INTO chitietphieunhap (maChiTiet, maPNK, maViTri, soLuongNhap)
                VALUES (:maCT, :maPNK, :maVT, :slNhap)
            ");
            $stmtCheckTK = $this->conn->prepare("
                SELECT maTonKho FROM tonkho
                WHERE maLoTP = :maLo AND maViTri = :maVT
                LIMIT 1 FOR UPDATE
            ");
            $stmtUpdateTK = $this->conn->prepare("
                UPDATE tonkho SET slTon = slTon + :sl, ngayCapNhat = NOW()
                WHERE maTonKho = :maTK
            ");
            $stmtInsertTK = $this->conn->prepare("
                INSERT INTO tonkho (maTonKho, maLoNL, maLoTP, maViTri, slTon, soLuongTamGiu, ngayCapNhat, trangThai)
                VALUES (:maTK, NULL, :maLo, :maVT, :sl, 0.00, NOW(), 'Khả dụng')
            ");
            $stmtUpdateVT = $this->conn->prepare("
                UPDATE vitrikho SET trangThaiSuDung = :tt WHERE maViTri = :maVT
            ");

            $savedDetails = [];
            $updatedShelves = [];

            // 7. Vòng lặp ghi nhận từng ô kệ vào chitietphieunhap + tonkho + vitrikho
            foreach ($validatedAllocations as $alloc) {
                $nextCtSeq++;
                $maChiTiet = 'CTPN_' . str_pad((string)$nextCtSeq, 5, '0', STR_PAD_LEFT);
                $maVT = $alloc['maViTri'];
                $slKe = $alloc['soLuongNhap'];

                // 7a. INSERT chitietphieunhap
                $stmtInsertCT->execute([
                    ':maCT'   => $maChiTiet,
                    ':maPNK'  => $maPNK,
                    ':maVT'   => $maVT,
                    ':slNhap' => $slKe
                ]);

                // 7b. Cộng/Tạo tồn kho theo lô & từng ô kệ
                $stmtCheckTK->execute([':maLo' => $lenh['maLoTP'], ':maVT' => $maVT]);
                $tonKho = $stmtCheckTK->fetch(PDO::FETCH_ASSOC);

                if ($tonKho) {
                    $stmtUpdateTK->execute([':sl' => $slKe, ':maTK' => $tonKho['maTonKho']]);
                } else {
                    $maTK = 'TK_' . $datePrefix . '_' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
                    $stmtInsertTK->execute([
                        ':maTK' => $maTK,
                        ':maLo' => $lenh['maLoTP'],
                        ':maVT' => $maVT,
                        ':sl'   => $slKe
                    ]);
                }

                // 7c. Cập nhật trạng thái kệ chính xác ('Đầy' nếu chạm mức sức chứa, ngược lại 'Đang chứa')
                $slMoiTrenKe = round($alloc['slDangChua'] + $slKe, 2);
                $sucChua = $alloc['sucChuaToiDa'];
                $trangThaiKeMoi = ($sucChua > 0 && $slMoiTrenKe >= $sucChua - 0.001) ? 'Đầy' : 'Đang chứa';
                $stmtUpdateVT->execute([':tt' => $trangThaiKeMoi, ':maVT' => $maVT]);

                $savedDetails[] = ['maViTri' => $maVT, 'soLuongNhap' => $slKe];
                $updatedShelves[] = [
                    'maViTri'         => $maVT,
                    'slDangChua'      => $slMoiTrenKe,
                    'sucChuaConTrong' => max(0, $sucChua - $slMoiTrenKe),
                    'trangThai'       => $trangThaiKeMoi
                ];
            }

            // 8. Cập nhật trạng thái lệnh điều phối -> 'Đã nhập kho'
            $this->conn->prepare("
                UPDATE lenhdieuphoinhap SET trangThai = 'Đã nhập kho' WHERE maLenhDieuPhoi = :maLenh
            ")->execute([':maLenh' => $maLenhDieuPhoi]);

            // 9. Đồng bộ tồn kho trên lothanhpham, thanhpham và sucChuaHienTai trên kho
            $this->conn->prepare("
                UPDATE lothanhpham
                SET soLuongTon = soLuongTon + :sl, trangThai = 'Đã lưu kho'
                WHERE maLoTP = :maLo
            ")->execute([':sl' => $slThuc, ':maLo' => $lenh['maLoTP']]);

            $this->conn->prepare("
                UPDATE thanhpham SET soLuongTon = soLuongTon + :sl WHERE maTP = :maTP
            ")->execute([':sl' => $slThuc, ':maTP' => $lenh['maTP']]);

            if (!empty($lenh['maKhoTiepNhan'])) {
                $this->conn->prepare("
                    UPDATE kho SET sucChuaHienTai = sucChuaHienTai + :sl WHERE maKho = :maKho
                ")->execute([':sl' => $slThuc, ':maKho' => $lenh['maKhoTiepNhan']]);
            }

            // 10. Nếu tất cả lệnh & chi tiết thuộc Phiếu yêu cầu nhập đã xong -> cập nhật PYCN sang 'Hoàn tất'
            if (!empty($lenh['maPhieuYeuCau'])) {
                $stmtRemain = $this->conn->prepare("
                    SELECT
                        (SELECT COUNT(*) FROM lenhdieuphoinhap WHERE maPhieuYeuCau = :pycn1 AND trangThai = 'Chờ nhập kho') +
                        (SELECT COUNT(*) FROM chitietyeucaunhap WHERE maPhieuYeuCau = :pycn2 AND trangThai = 'Chờ xử lý') AS conLai
                ");
                $stmtRemain->execute([':pycn1' => $lenh['maPhieuYeuCau'], ':pycn2' => $lenh['maPhieuYeuCau']]);
                if ((int)$stmtRemain->fetchColumn() === 0) {
                    $this->conn->prepare("
                        UPDATE phieuyeucaunhap SET trangThai = 'Hoàn tất' WHERE maPhieuYeuCau = :pycn
                    ")->execute([':pycn' => $lenh['maPhieuYeuCau']]);
                }
            }

            $this->conn->commit();

            return [
                'success'        => true,
                'message'        => 'Lập phiếu nhập kho thành phẩm thành công! Đã phân bổ lên ' . count($savedDetails) . ' vị trí kệ.',
                'maPNK'          => $maPNK,
                'chiTietKe'      => $savedDetails,
                'updatedShelves' => $updatedShelves
            ];

        } catch (Exception $e) {
            if ($this->conn && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log("Lỗi luuPhieuNhapKho: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Lỗi xử lý cơ sở dữ liệu: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Lấy chi tiết phiếu nhập đầy đủ kèm danh sách các kệ từ chitietphieunhap để xem/in phiếu
     */
    public function getChiTietPhieuNhap($maPNK) {
        try {
            $scope = $this->resolveVt03WarehouseScope();
            if ($scope['scoped'] && $scope['maKho'] === null) {
                return null;
            }

            $params = [':maPNK' => $maPNK];
            $whereScope = '';
            if ($scope['scoped']) {
                $whereScope = ' AND l.maKhoTiepNhan = :vt03Kho';
                $params[':vt03Kho'] = $scope['maKho'];
            }

            $sql = "
                SELECT 
                    pnk.*,
                    l.soLuongPhanBo,
                    l.lyDoGiaiTrinh,
                    lotp.maLoTP,
                    COALESCE(kh.maPhanXuong, 'Phân xưởng sản xuất') AS phanXuong,
                    lotp.ngaySanXuat,
                    lotp.hanSuDung,
                    tp.maTP,
                    tp.tenTP,
                    tp.donViTinh,
                    k.tenKho,
                    nv.hoTen AS tenNguoiLap
                FROM phieunhapkho pnk
                INNER JOIN lenhdieuphoinhap l ON pnk.maLenhDieuPhoi = l.maLenhDieuPhoi
                INNER JOIN lothanhpham lotp ON l.maLoTP = lotp.maLoTP
                INNER JOIN thanhpham tp ON lotp.maTP = tp.maTP
                LEFT JOIN kehoachsanxuat kh ON lotp.maKeHoach = kh.maKeHoach
                LEFT JOIN kho k ON l.maKhoTiepNhan = k.maKho
                LEFT JOIN nhanvien nv ON pnk.nguoiLap = nv.maNV
                WHERE pnk.maPNK = :maPNK{$whereScope}
                LIMIT 1
            ";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $data = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($data) {
                $stmtCT = $this->conn->prepare("
                    SELECT ct.maChiTiet, ct.maViTri, ct.soLuongNhap, v.day, v.ke, v.tang
                    FROM chitietphieunhap ct
                    LEFT JOIN vitrikho v ON ct.maViTri = v.maViTri
                    WHERE ct.maPNK = :maPNK
                    ORDER BY ct.maChiTiet ASC
                ");
                $stmtCT->execute([':maPNK' => $maPNK]);
                $data['chiTietKe'] = $stmtCT->fetchAll(PDO::FETCH_ASSOC);
            }

            return $data;
        } catch (PDOException $e) {
            $msg = "Lỗi truy vấn chi tiết phiếu nhập kho: " . $e->getMessage();
            error_log($msg);
            throw new Exception($msg);
        }
    }
}
