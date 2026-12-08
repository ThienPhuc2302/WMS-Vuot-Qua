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
                $whereScope = ' AND ctdp.maKhoTiepNhan = :vt03Kho';
                $params[':vt03Kho'] = $scope['maKho'];
            }

            $sql = "
                SELECT 
                    ctdp.maChiTiet AS maChiTietLenh,
                    l.maLenhDieuPhoi,
                    l.maPhieuYeuCau,
                    'TP' AS loaiHang,
                    ctdp.maLoTP AS maLo,
                    ctdp.maLoTP,
                    ctdp.maKhoTiepNhan,
                    ctdp.soLuongPhanBo,
                    l.ngayDieuPhoi,
                    l.nguoiDieuPhoi,
                    l.lyDoGiaiTrinh,
                    ctdp.trangThai,
                    l.trangThai AS trangThaiLenh,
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
                    ctdp.ghiChuNhap AS ghiChuNhapKho,
                    COALESCE(ctdp.slThucNhap, pnk.slThucNhap) AS slThucNhap,
                    ctdp.soLuongChenhLech,
                    ctdp.lyDoChenhLech AS lyDoChenhLech
                FROM chitietdieuphoinhap ctdp
                INNER JOIN lenhdieuphoinhap l ON ctdp.maLenhDieuPhoi = l.maLenhDieuPhoi
                INNER JOIN lothanhpham lotp ON ctdp.maLoTP = lotp.maLoTP
                INNER JOIN thanhpham tp ON lotp.maTP = tp.maTP
                LEFT JOIN kehoachsanxuat kh ON lotp.maKeHoach = kh.maKeHoach
                LEFT JOIN kho k ON ctdp.maKhoTiepNhan = k.maKho
                LEFT JOIN nhanvien nv ON l.nguoiDieuPhoi = nv.maNV
                LEFT JOIN phieunhapkho pnk ON ctdp.maPNK = pnk.maPNK AND pnk.trangThai = 'Hoàn tất'
                WHERE ctdp.maLoTP IS NOT NULL{$whereScope}
                ORDER BY 
                    CASE 
                        WHEN ctdp.trangThai = 'Chờ nhập kho' THEN 0 
                        WHEN ctdp.trangThai LIKE 'Chờ%' THEN 1 
                        ELSE 2 
                    END ASC,
                    l.ngayDieuPhoi DESC,
                    l.maLenhDieuPhoi DESC,
                    ctdp.maChiTiet ASC
            ";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Nạp chi tiết các ô kệ đã lưu từ bảng chitietphieunhap theo từng maChiTietLenh
            $ctLenhIds = [];
            foreach ($orders as $o) {
                if (!empty($o['maPNK']) && !empty($o['maChiTietLenh'])) {
                    $ctLenhIds[] = $o['maChiTietLenh'];
                }
            }
            $ctLenhIds = array_values(array_unique($ctLenhIds));

            $chiTietMap = [];
            if (!empty($ctLenhIds)) {
                $placeholders = implode(',', array_fill(0, count($ctLenhIds), '?'));
                $stmtCT = $this->conn->prepare("
                    SELECT maChiTietLenh, maViTri, soLuongNhap
                    FROM chitietphieunhap
                    WHERE maChiTietLenh IN ($placeholders)
                    ORDER BY maChiTiet ASC
                ");
                $stmtCT->execute($ctLenhIds);
                foreach ($stmtCT->fetchAll(PDO::FETCH_ASSOC) as $ct) {
                    $chiTietMap[$ct['maChiTietLenh']][] = [
                        'maViTri'     => $ct['maViTri'],
                        'soLuongNhap' => (float)$ct['soLuongNhap']
                    ];
                }
            }

            foreach ($orders as &$o) {
                $o['chiTietKe'] = (!empty($o['maChiTietLenh']) && isset($chiTietMap[$o['maChiTietLenh']]))
                    ? $chiTietMap[$o['maChiTietLenh']]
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

    private function generateNextMaPNK(): string {
        $datePrefix = date('Ymd');
        $stmtMaxPNK = $this->conn->prepare("
            SELECT maPNK FROM phieunhapkho
            WHERE maPNK LIKE :pattern
            ORDER BY LENGTH(maPNK) DESC, maPNK DESC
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
        return 'PNK_TP_' . $datePrefix . '_' . str_pad((string)$nextSeq, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Xử lý lưu 1 dòng chi tiết điều phối nhập thành phẩm (dùng chung cho cả lưu đơn & lưu batch trong 1 transaction)
     */
    private function processSingleDetailTP($maChiTietLenh, $maLenhDieuPhoi, $phanBoKe, $maNV, $ghiChu, $slThucNhap, $lyDoChenhLech, $sharedMaPNK = null) {
        if (!is_array($phanBoKe) || count($phanBoKe) === 0) {
            throw new Exception('Vui lòng chọn ít nhất 1 vị trí kệ và nhập số lượng phân bổ!');
        }

        // 1. Khóa và kiểm tra dòng chi tiết điều phối + lệnh cha
        if (!empty($maChiTietLenh)) {
            $stmtCheck = $this->conn->prepare("
                SELECT ctdp.maChiTiet AS maChiTietLenh, ctdp.maLenhDieuPhoi, ctdp.maLoTP, ctdp.maKhoTiepNhan,
                       ctdp.soLuongPhanBo, ctdp.trangThai, l.maPhieuYeuCau, l.lyDoGiaiTrinh,
                       lotp.maTP, lotp.soLuongTon AS slTonLo
                FROM chitietdieuphoinhap ctdp
                INNER JOIN lenhdieuphoinhap l ON ctdp.maLenhDieuPhoi = l.maLenhDieuPhoi
                INNER JOIN lothanhpham lotp ON ctdp.maLoTP = lotp.maLoTP
                WHERE ctdp.maChiTiet = :maCT
                LIMIT 1
                FOR UPDATE
            ");
            $stmtCheck->execute([':maCT' => $maChiTietLenh]);
        } else {
            $stmtCheck = $this->conn->prepare("
                SELECT ctdp.maChiTiet AS maChiTietLenh, ctdp.maLenhDieuPhoi, ctdp.maLoTP, ctdp.maKhoTiepNhan,
                       ctdp.soLuongPhanBo, ctdp.trangThai, l.maPhieuYeuCau, l.lyDoGiaiTrinh,
                       lotp.maTP, lotp.soLuongTon AS slTonLo
                FROM chitietdieuphoinhap ctdp
                INNER JOIN lenhdieuphoinhap l ON ctdp.maLenhDieuPhoi = l.maLenhDieuPhoi
                INNER JOIN lothanhpham lotp ON ctdp.maLoTP = lotp.maLoTP
                WHERE ctdp.maLenhDieuPhoi = :maLenh AND ctdp.trangThai = 'Chờ nhập kho'
                ORDER BY ctdp.maChiTiet ASC
                LIMIT 1
                FOR UPDATE
            ");
            $stmtCheck->execute([':maLenh' => $maLenhDieuPhoi]);
        }
        $lenh = $stmtCheck->fetch(PDO::FETCH_ASSOC);

        if (!$lenh) {
            throw new Exception('Không tìm thấy chi tiết lệnh điều phối tiếp nhận trong CSDL!');
        }

        $maLenhDieuPhoi = $lenh['maLenhDieuPhoi'];
        $maChiTietLenh  = $lenh['maChiTietLenh'];

        $scope = $this->resolveVt03WarehouseScope();
        if ($scope['scoped'] && ($scope['maKho'] === null || $lenh['maKhoTiepNhan'] !== $scope['maKho'])) {
            throw new Exception("Từ chối truy cập: Lô '{$lenh['maLoTP']}' không thuộc kho được phân công cho bạn!");
        }

        $trangThaiHopLe = ['Chờ nhập kho', 'Chờ tiếp nhận'];
        if (!in_array($lenh['trangThai'], $trangThaiHopLe, true)) {
            throw new Exception("Lô '{$lenh['maLoTP']}' không ở trạng thái chờ nhập kho (Trạng thái hiện tại: '{$lenh['trangThai']}')!");
        }

        $stmtCheckPNK = $this->conn->prepare("SELECT ctdp.maPNK FROM chitietdieuphoinhap ctdp INNER JOIN phieunhapkho pnk ON ctdp.maPNK = pnk.maPNK WHERE ctdp.maChiTiet = :maCT AND pnk.trangThai = 'Hoàn tất' LIMIT 1");
        $stmtCheckPNK->execute([':maCT' => $maChiTietLenh]);
        if ($stmtCheckPNK->fetch()) {
            throw new Exception("Lô '{$lenh['maLoTP']}' thuộc lệnh '{$maLenhDieuPhoi}' đã tồn tại Phiếu nhập kho!");
        }

        if ($slThucNhap === null || $slThucNhap === '') {
            throw new Exception("Lô '{$lenh['maLoTP']}': Số lượng thực nhận không được để trống!");
        }

        $slThuc = round((float)$slThucNhap, 2);
        $slPhanBo = round((float)$lenh['soLuongPhanBo'], 2);

        if ($slThuc <= 0) {
            throw new Exception("Lô '{$lenh['maLoTP']}': Số lượng thực nhận phải lớn hơn 0!");
        }
        if ($slPhanBo > 0 && $slThuc > $slPhanBo + 0.001) {
            throw new Exception("Lô '{$lenh['maLoTP']}': Số lượng thực nhận không được vượt quá số lượng phân bổ!");
        }

        $soLuongChenhLech = round(max(0, $slPhanBo - $slThuc), 2);
        if ($soLuongChenhLech > 0 && empty(trim((string)$lyDoChenhLech))) {
            throw new Exception("Lô '{$lenh['maLoTP']}': Số lượng thực nhận nhỏ hơn điều phối. Bắt buộc phải nhập lý do chênh lệch/hao hụt!");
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
                throw new Exception("Lô '{$lenh['maLoTP']}': Danh sách phân bổ kệ chứa vị trí rỗng hoặc số lượng <= 0!");
            }
            if (isset($seenShelves[$maVT])) {
                throw new Exception("Lô '{$lenh['maLoTP']}': Vị trí kệ {$maVT} bị trùng lặp!");
            }
            $seenShelves[$maVT] = true;

            $stmtLockVT->execute([':maVT' => $maVT]);
            $viTri = $stmtLockVT->fetch(PDO::FETCH_ASSOC);
            if (!$viTri) {
                throw new Exception("Vị trí kệ {$maVT} không tồn tại trong hệ thống!");
            }
            if (!empty($lenh['maKhoTiepNhan']) && !empty($viTri['maKho']) && $viTri['maKho'] !== $lenh['maKhoTiepNhan']) {
                throw new Exception("Lỗi sai kho: Lệnh chỉ định kho '{$lenh['maKhoTiepNhan']}', nhưng kệ '{$maVT}' thuộc kho '{$viTri['maKho']}'!");
            }
            if (!empty($viTri['trangThaiChuaHang']) && $viTri['trangThaiChuaHang'] !== 'Khả dụng') {
                throw new Exception("Vị trí kệ {$maVT} đang ở trạng thái '{$viTri['trangThaiChuaHang']}', không thể lưu hàng!");
            }
            if ($viTri['trangThaiSuDung'] === 'Đầy') {
                throw new Exception("Vị trí kệ {$maVT} đã đầy! Vui lòng chọn kệ còn sức chứa trống.");
            }

            $stmtTonKe->execute([':maVT' => $maVT]);
            $slDangChua = (float)$stmtTonKe->fetchColumn();
            $sucChuaToiDa = (float)($viTri['sucChuaKhaDung'] ?? 0);
            $sucChuaConTrong = max(0, $sucChuaToiDa - $slDangChua);

            if ($sucChuaToiDa > 0 && $slKe > $sucChuaConTrong + 0.001) {
                throw new Exception("Vượt sức chứa kệ {$maVT}: Còn trống " . number_format($sucChuaConTrong, 0, ',', '.') . ", không đủ xếp " . number_format($slKe, 0, ',', '.') . "!");
            }

            $tongPhanBoKe = round($tongPhanBoKe + $slKe, 2);
            $validatedAllocations[] = [
                'maViTri'      => $maVT,
                'soLuongNhap'  => $slKe,
                'slDangChua'   => $slDangChua,
                'sucChuaToiDa' => $sucChuaToiDa
            ];
        }

        if (abs($tongPhanBoKe - $slThuc) > 0.001) {
            throw new Exception("Lô '{$lenh['maLoTP']}': Tổng số lượng phân bổ lên các kệ (" . number_format($tongPhanBoKe, 0, ',', '.') . ") phải bằng đúng Số lượng thực nhận (" . number_format($slThuc, 0, ',', '.') . ")!");
        }

        // 4. Sinh mã Phiếu Nhập Kho (nếu lưu đơn lẻ) hoặc dùng chung mã PNK của batch
        $datePrefix = date('Ymd');
        $maPNK = $sharedMaPNK;
        if ($maPNK === null) {
            $maPNK = $this->generateNextMaPNK();
            // 5. INSERT bảng cha phieunhapkho (1 chứng từ duy nhất)
            $stmtInsertPNK = $this->conn->prepare("
                INSERT INTO phieunhapkho
                (maPNK, maLenhDieuPhoi, maKho, ngayNhapThucTe, nguoiLap, slThucNhap, soLuongChenhLech, lyDoChenhLech, ghiChu, trangThai)
                VALUES
                (:maPNK, :maLenh, :maKho, NOW(), :nguoiLap, :slThucNhap, :soLuongChenhLech, :lyDoChenhLech, :ghiChu, 'Hoàn tất')
            ");
            $stmtInsertPNK->execute([
                ':maPNK'            => $maPNK,
                ':maLenh'           => $maLenhDieuPhoi,
                ':maKho'            => !empty($lenh['maKhoTiepNhan']) ? $lenh['maKhoTiepNhan'] : null,
                ':nguoiLap'         => $maNV,
                ':slThucNhap'       => $slThuc,
                ':soLuongChenhLech' => $soLuongChenhLech,
                ':lyDoChenhLech'    => !empty(trim((string)$lyDoChenhLech)) ? trim((string)$lyDoChenhLech) : null,
                ':ghiChu'           => !empty(trim((string)$ghiChu)) ? trim((string)$ghiChu) : null
            ]);
        }

        // 6. Sinh STT cho bảng con chitietphieunhap
        $stmtMaxCT = $this->conn->prepare("
            SELECT COALESCE(MAX(CAST(SUBSTRING(maChiTiet, 6) AS UNSIGNED)), 0)
            FROM chitietphieunhap
            WHERE maChiTiet REGEXP '^CTPN_[0-9]+$'
            FOR UPDATE
        ");
        $stmtMaxCT->execute();
        $nextCtSeq = (int)$stmtMaxCT->fetchColumn();

        $stmtInsertCT = $this->conn->prepare("
            INSERT INTO chitietphieunhap (maChiTiet, maPNK, maChiTietLenh, maViTri, soLuongNhap)
            VALUES (:maCT, :maPNK, :maCTLenh, :maVT, :slNhap)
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

        foreach ($validatedAllocations as $alloc) {
            $nextCtSeq++;
            $maChiTiet = 'CTPN_' . str_pad((string)$nextCtSeq, 5, '0', STR_PAD_LEFT);
            $maVT = $alloc['maViTri'];
            $slKe = $alloc['soLuongNhap'];

            $stmtInsertCT->execute([
                ':maCT'     => $maChiTiet,
                ':maPNK'    => $maPNK,
                ':maCTLenh' => $maChiTietLenh,
                ':maVT'     => $maVT,
                ':slNhap'   => $slKe
            ]);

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

        // 8. Cập nhật trạng thái + kết quả thực nhập cho dòng chi tiết -> 'Đã nhập kho' và đồng bộ trạng thái lệnh cha
        $this->conn->prepare("
            UPDATE chitietdieuphoinhap
            SET trangThai = 'Đã nhập kho',
                maPNK = :maPNK,
                slThucNhap = :slThuc,
                soLuongChenhLech = :slLech,
                lyDoChenhLech = :lyDo,
                ghiChuNhap = :ghiChu
            WHERE maChiTiet = :maCT
        ")->execute([
            ':maPNK'  => $maPNK,
            ':slThuc' => $slThuc,
            ':slLech' => $soLuongChenhLech,
            ':lyDo'   => !empty(trim((string)$lyDoChenhLech)) ? trim((string)$lyDoChenhLech) : null,
            ':ghiChu' => !empty(trim((string)$ghiChu)) ? trim((string)$ghiChu) : null,
            ':maCT'   => $maChiTietLenh
        ]);

        $stmtRemainCT = $this->conn->prepare("
            SELECT COUNT(*) FROM chitietdieuphoinhap
            WHERE maLenhDieuPhoi = :maLenh AND trangThai = 'Chờ nhập kho'
        ");
        $stmtRemainCT->execute([':maLenh' => $maLenhDieuPhoi]);
        $trangThaiLenhMoi = ((int)$stmtRemainCT->fetchColumn() === 0) ? 'Đã nhập kho' : 'Đang nhập kho';
        $this->conn->prepare("
            UPDATE lenhdieuphoinhap SET trangThai = :tt WHERE maLenhDieuPhoi = :maLenh
        ")->execute([':tt' => $trangThaiLenhMoi, ':maLenh' => $maLenhDieuPhoi]);

        // 9. Đồng bộ tồn kho trên lothanhpham, thanhpham và sucChuaHienTai trên kho
        $stmtRemainLo = $this->conn->prepare("
            SELECT COUNT(*) FROM chitietdieuphoinhap
            WHERE maLoTP = :maLo AND trangThai = 'Chờ nhập kho'
        ");
        $stmtRemainLo->execute([':maLo' => $lenh['maLoTP']]);
        if ((int)$stmtRemainLo->fetchColumn() === 0) {
            $this->conn->prepare("
                UPDATE lothanhpham SET soLuongTon = soLuongTon + :sl, trangThai = 'Đã lưu kho' WHERE maLoTP = :maLo
            ")->execute([':sl' => $slThuc, ':maLo' => $lenh['maLoTP']]);
        } else {
            $this->conn->prepare("
                UPDATE lothanhpham SET soLuongTon = soLuongTon + :sl WHERE maLoTP = :maLo
            ")->execute([':sl' => $slThuc, ':maLo' => $lenh['maLoTP']]);
        }

        $this->conn->prepare("
            UPDATE thanhpham SET soLuongTon = soLuongTon + :sl WHERE maTP = :maTP
        ")->execute([':sl' => $slThuc, ':maTP' => $lenh['maTP']]);

        if (!empty($lenh['maKhoTiepNhan'])) {
            $this->conn->prepare("
                UPDATE kho SET sucChuaHienTai = sucChuaHienTai + :sl WHERE maKho = :maKho
            ")->execute([':sl' => $slThuc, ':maKho' => $lenh['maKhoTiepNhan']]);
        }

        // 10. Nếu tất cả chi tiết điều phối & chi tiết yêu cầu của PYCN đã xong -> cập nhật PYCN sang 'Hoàn tất'
        if (!empty($lenh['maPhieuYeuCau'])) {
            $stmtRemain = $this->conn->prepare("
                SELECT
                    (SELECT COUNT(*) FROM chitietdieuphoinhap ct
                     INNER JOIN lenhdieuphoinhap l ON ct.maLenhDieuPhoi = l.maLenhDieuPhoi
                     WHERE l.maPhieuYeuCau = :pycn1 AND ct.trangThai = 'Chờ nhập kho') +
                    (SELECT COUNT(*) FROM chitietyeucaunhap WHERE maPhieuYeuCau = :pycn2 AND trangThai = 'Chờ xử lý') AS conLai
            ");
            $stmtRemain->execute([':pycn1' => $lenh['maPhieuYeuCau'], ':pycn2' => $lenh['maPhieuYeuCau']]);
            if ((int)$stmtRemain->fetchColumn() === 0) {
                $this->conn->prepare("
                    UPDATE phieuyeucaunhap SET trangThai = 'Hoàn tất' WHERE maPhieuYeuCau = :pycn
                ")->execute([':pycn' => $lenh['maPhieuYeuCau']]);
            }
        }

        return [
            'maChiTietLenh'    => $maChiTietLenh,
            'maKhoTiepNhan'    => $lenh['maKhoTiepNhan'] ?? null,
            'maLoTP'           => $lenh['maLoTP'],
            'maPNK'            => $maPNK,
            'slThucNhap'       => $slThuc,
            'soLuongChenhLech' => $soLuongChenhLech,
            'lyDoChenhLech'    => !empty(trim((string)$lyDoChenhLech)) ? trim((string)$lyDoChenhLech) : null,
            'ghiChu'           => !empty(trim((string)$ghiChu)) ? trim((string)$ghiChu) : null,
            'chiTietKe'        => $savedDetails,
            'updatedShelves'   => $updatedShelves
        ];
    }

    /**
     * Lưu Phiếu Nhập Kho Thành Phẩm hỗ trợ phân bổ ĐA KỆ (Transaction toàn vẹn)
     */
    public function luuPhieuNhapKho($maLenhDieuPhoi, $phanBoKe, $maNV, $ghiChu = '', $slThucNhap = null, $lyDoChenhLech = null, $maChiTietLenh = '') {
        if (empty($maNV)) {
            return ['success' => false, 'message' => 'Phiên làm việc đã hết hạn. Vui lòng đăng nhập lại!'];
        }
        try {
            $this->conn->beginTransaction();
            $res = $this->processSingleDetailTP($maChiTietLenh, $maLenhDieuPhoi, $phanBoKe, $maNV, $ghiChu, $slThucNhap, $lyDoChenhLech);
            $this->conn->commit();

            return [
                'success'        => true,
                'message'        => 'Lập phiếu nhập kho thành phẩm thành công! Đã phân bổ lên ' . count($res['chiTietKe']) . ' vị trí kệ.',
                'maPNK'          => $res['maPNK'],
                'maChiTietLenh'  => $res['maChiTietLenh'],
                'chiTietKe'      => $res['chiTietKe'],
                'updatedShelves' => $res['updatedShelves']
            ];
        } catch (Exception $e) {
            if ($this->conn && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log("Lỗi luuPhieuNhapKho: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * Lưu đồng loạt nhiều lô thành phẩm thuộc cùng 1 Lệnh điều phối (Batch 1 nút xác nhận - 1 Transaction)
     */
    public function luuPhieuNhapKhoBatch($maLenhDieuPhoi, array $items, $maNV) {
        if (empty($maNV)) {
            return ['success' => false, 'message' => 'Phiên làm việc đã hết hạn. Vui lòng đăng nhập lại!'];
        }
        if (empty($items)) {
            return ['success' => false, 'message' => 'Danh sách lô thành phẩm cần nhập không được để trống!'];
        }
        try {
            $this->conn->beginTransaction();

            // Sinh DUY NHẤT 1 mã Phiếu Nhập Kho cho toàn bộ các lô trong cùng 1 lần nhập vào kho
            $sharedMaPNK = $this->generateNextMaPNK();
            $this->conn->prepare("
                INSERT INTO phieunhapkho
                (maPNK, maLenhDieuPhoi, maKho, ngayNhapThucTe, nguoiLap, slThucNhap, soLuongChenhLech, lyDoChenhLech, ghiChu, trangThai)
                VALUES
                (:maPNK, :maLenh, NULL, NOW(), :nguoiLap, 0, 0, NULL, NULL, 'Hoàn tất')
            ")->execute([
                ':maPNK'    => $sharedMaPNK,
                ':maLenh'   => $maLenhDieuPhoi,
                ':nguoiLap' => $maNV
            ]);

            $results = [];
            $shelfMap = [];
            $tongThuc = 0.0;
            $tongLech = 0.0;
            $maKhoChung = null;
            $lyDoList = [];
            $ghiChuList = [];

            foreach ($items as $it) {
                $res = $this->processSingleDetailTP(
                    trim((string)($it['maChiTietLenh'] ?? '')),
                    $maLenhDieuPhoi,
                    $it['phanBoKe'] ?? [],
                    $maNV,
                    trim((string)($it['ghiChu'] ?? '')),
                    $it['slThucNhap'] ?? null,
                    trim((string)($it['lyDoChenhLech'] ?? '')),
                    $sharedMaPNK
                );
                $results[] = $res;
                $tongThuc = round($tongThuc + (float)$res['slThucNhap'], 2);
                $tongLech = round($tongLech + (float)$res['soLuongChenhLech'], 2);
                if ($maKhoChung === null && !empty($res['maKhoTiepNhan'])) {
                    $maKhoChung = $res['maKhoTiepNhan'];
                }
                if (!empty($res['lyDoChenhLech'])) {
                    $lyDoList[] = $res['maLoTP'] . ': ' . $res['lyDoChenhLech'];
                }
                if (!empty($res['ghiChu'])) {
                    $ghiChuList[] = $res['maLoTP'] . ': ' . $res['ghiChu'];
                }
                foreach ($res['updatedShelves'] as $sh) {
                    $shelfMap[$sh['maViTri']] = $sh;
                }
            }

            $this->conn->prepare("
                UPDATE phieunhapkho
                SET maKho = :maKho,
                    slThucNhap = :slThuc,
                    soLuongChenhLech = :slLech,
                    lyDoChenhLech = :lyDo,
                    ghiChu = :ghiChu
                WHERE maPNK = :maPNK
            ")->execute([
                ':maKho'  => $maKhoChung,
                ':slThuc' => $tongThuc,
                ':slLech' => $tongLech,
                ':lyDo'   => !empty($lyDoList) ? mb_substr(implode('; ', $lyDoList), 0, 255) : null,
                ':ghiChu' => !empty($ghiChuList) ? mb_substr(implode('; ', $ghiChuList), 0, 500) : null,
                ':maPNK'  => $sharedMaPNK
            ]);

            $this->conn->commit();

            return [
                'success'        => true,
                'message'        => 'Đã lập thành công phiếu nhập kho ' . $sharedMaPNK . ' (' . count($results) . ' lô thành phẩm)!',
                'maPNK'          => $sharedMaPNK,
                'dsMaPNK'        => [$sharedMaPNK],
                'results'        => $results,
                'updatedShelves' => array_values($shelfMap)
            ];
        } catch (Exception $e) {
            if ($this->conn && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            error_log("Lỗi luuPhieuNhapKhoBatch: " . $e->getMessage());
            return [
                'success' => false,
                'message' => $e->getMessage()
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
                $whereScope = ' AND ctdp.maKhoTiepNhan = :vt03Kho';
                $params[':vt03Kho'] = $scope['maKho'];
            }

            $sql = "
                SELECT 
                    pnk.*,
                    ctdp.maChiTiet AS maChiTietLenh,
                    ctdp.soLuongPhanBo,
                    COALESCE(ctdp.slThucNhap, pnk.slThucNhap) AS loSlThucNhap,
                    ctdp.soLuongChenhLech AS loChenhLech,
                    ctdp.lyDoChenhLech AS loLyDoChenhLech,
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
                INNER JOIN chitietdieuphoinhap ctdp ON ctdp.maPNK = pnk.maPNK
                INNER JOIN lenhdieuphoinhap l ON ctdp.maLenhDieuPhoi = l.maLenhDieuPhoi
                INNER JOIN lothanhpham lotp ON ctdp.maLoTP = lotp.maLoTP
                INNER JOIN thanhpham tp ON lotp.maTP = tp.maTP
                LEFT JOIN kehoachsanxuat kh ON lotp.maKeHoach = kh.maKeHoach
                LEFT JOIN kho k ON ctdp.maKhoTiepNhan = k.maKho
                LEFT JOIN nhanvien nv ON pnk.nguoiLap = nv.maNV
                WHERE pnk.maPNK = :maPNK{$whereScope}
                ORDER BY ctdp.maChiTiet ASC
            ";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $lotRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($lotRows)) {
                return null;
            }

            $stmtCT = $this->conn->prepare("
                SELECT ct.maChiTiet, ct.maChiTietLenh, ct.maViTri, ct.soLuongNhap, v.day, v.ke, v.tang
                FROM chitietphieunhap ct
                LEFT JOIN vitrikho v ON ct.maViTri = v.maViTri
                WHERE ct.maPNK = :maPNK
                ORDER BY ct.maChiTiet ASC
            ");
            $stmtCT->execute([':maPNK' => $maPNK]);
            $allShelves = $stmtCT->fetchAll(PDO::FETCH_ASSOC);

            $shelvesByCt = [];
            foreach ($allShelves as $sh) {
                $key = $sh['maChiTietLenh'] ?: '__all__';
                $shelvesByCt[$key][] = $sh;
            }

            $danhSachLo = [];
            foreach ($lotRows as $row) {
                $ctId = $row['maChiTietLenh'];
                $row['slThucNhap'] = (float)$row['loSlThucNhap'];
                $row['soLuongChenhLech'] = (float)$row['loChenhLech'];
                $row['lyDoChenhLech'] = $row['loLyDoChenhLech'];
                $row['chiTietKe'] = $shelvesByCt[$ctId] ?? (count($lotRows) === 1 ? $allShelves : []);
                $danhSachLo[] = $row;
            }

            $data = $danhSachLo[0];
            $data['danhSachLo'] = $danhSachLo;
            $data['chiTietKe'] = $allShelves;

            return $data;
        } catch (PDOException $e) {
            $msg = "Lỗi truy vấn chi tiết phiếu nhập kho: " . $e->getMessage();
            error_log($msg);
            throw new Exception($msg);
        }
    }
}
