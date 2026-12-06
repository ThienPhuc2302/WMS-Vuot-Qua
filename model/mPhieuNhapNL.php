<?php
/**
 * =========================================================================
 * MODEL: mPhieuNhapNL
 * Chức năng: Lập phiếu nhập nguyên liệu (Hỗ trợ lưu đa kệ & cách ly hàng lỗi)
 * Use Case: UC 1.4 - Lập phiếu nhập nguyên liệu
 * Phụ trách: Nhân viên kho (Role: VT03)
 * =========================================================================
 */
class mPhieuNhapNL {
    private $conn;

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
        if (!$this->conn) {
            throw new Exception("Lỗi kết nối cơ sở dữ liệu hệ thống.");
        }
        $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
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
     * Lấy danh sách Lệnh điều phối nhập nguyên liệu kèm chi tiết kệ đã nhập (nếu hoàn tất)
     */
    public function getDanhSachLenhDieuPhoi($tuKhoa = '', $maKhoFilter = '') {
        $scope = $this->resolveVt03WarehouseScope();
        if ($scope['scoped'] && $scope['maKho'] === null) {
            return [];
        }
        if ($scope['scoped'] && $maKhoFilter !== '' && $maKhoFilter !== $scope['maKho']) {
            return [];
        }

        $sql = "
            SELECT 
                ldp.maLenhDieuPhoi,
                ldp.maPhieuYeuCau,
                ldp.maLoNL,
                ldp.maKhoTiepNhan,
                k.tenKho,
                k.loaiKho,
                k.dieuKienBaoQuan,
                ldp.soLuongPhanBo,
                ldp.ngayDieuPhoi,
                ldp.lyDoGiaiTrinh,
                ldp.trangThai,
                lnl.maNL,
                lnl.ngaySanXuat,
                lnl.hanSuDung,
                lnl.soLuongLo,
                lnl.trangThaiKiemDinh,
                nl.tenNL,
                nl.donViTinh,
                nl.loaiKhoBaoQuan,
                nl.nhietDoTieuChuan,
                nl.doAmTieuChuan,
                ncc.tenNCC,
                nv.hoTen AS tenNguoiDieuPhoi,
                pnk.maPNK,
                pnk.ngayNhapThucTe,
                pnk.slThucNhap,
                pnk.soLuongChenhLech,
                pnk.lyDoChenhLech,
                pnk.ghiChu AS ghiChuNhapKho,
                (
                    SELECT ctycn.quyCachDongGoi
                    FROM chitietyeucaunhap ctycn
                    WHERE ctycn.maPhieuYeuCau = ldp.maPhieuYeuCau
                      AND (ctycn.maLo = ldp.maLoNL OR ctycn.maNL = lnl.maNL)
                    LIMIT 1
                ) AS quyCachDongGoi
            FROM lenhdieuphoinhap ldp
            INNER JOIN longuyenlieu lnl ON ldp.maLoNL = lnl.maLoNL
            INNER JOIN nguyenlieu nl ON lnl.maNL = nl.maNL
            INNER JOIN kho k ON ldp.maKhoTiepNhan = k.maKho
            LEFT JOIN nhacungcap ncc ON lnl.maNCC = ncc.maNCC
            LEFT JOIN nhanvien nv ON ldp.nguoiDieuPhoi = nv.maNV
            LEFT JOIN phieunhapkho pnk ON pnk.maLenhDieuPhoi = ldp.maLenhDieuPhoi AND pnk.trangThai = 'Hoàn tất'
            WHERE ldp.maLoNL IS NOT NULL
              AND ldp.trangThai IN ('Chờ nhập kho', 'Đã nhập kho')
        ";
        $params = [];

        if ($tuKhoa !== '') {
            $kw = '%' . trim($tuKhoa) . '%';
            $sql .= " AND (ldp.maLenhDieuPhoi LIKE :kw1 OR ldp.maLoNL LIKE :kw2 OR nl.maNL LIKE :kw3 OR nl.tenNL LIKE :kw4)";
            $params[':kw1'] = $kw;
            $params[':kw2'] = $kw;
            $params[':kw3'] = $kw;
            $params[':kw4'] = $kw;
        }

        if ($scope['scoped']) {
            $sql .= " AND ldp.maKhoTiepNhan = :vt03Kho";
            $params[':vt03Kho'] = $scope['maKho'];
        }

        if ($maKhoFilter !== '') {
            $sql .= " AND ldp.maKhoTiepNhan = :maKho";
            $params[':maKho'] = $maKhoFilter;
        }

        $sql .= "
            ORDER BY 
                CASE WHEN ldp.trangThai = 'Chờ nhập kho' THEN 0 ELSE 1 END ASC,
                ldp.ngayDieuPhoi ASC,
                ldp.maLenhDieuPhoi ASC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Nạp danh sách kệ đã lưu từ chitietphieunhap cho các phiếu đã hoàn tất
        $pnkCodes = [];
        foreach ($rows as $r) {
            if (!empty($r['maPNK'])) {
                $pnkCodes[] = $r['maPNK'];
            }
        }

        $allocByPnk = [];
        if (!empty($pnkCodes)) {
            $placeholders = implode(',', array_fill(0, count($pnkCodes), '?'));
            $stmtCT = $this->conn->prepare("
                SELECT maPNK, maViTri, soLuongNhap
                FROM chitietphieunhap
                WHERE maPNK IN ({$placeholders})
                ORDER BY maViTri ASC
            ");
            $stmtCT->execute($pnkCodes);
            foreach ($stmtCT->fetchAll(PDO::FETCH_ASSOC) as $ct) {
                $allocByPnk[$ct['maPNK']][] = [
                    'maViTri'     => $ct['maViTri'],
                    'soLuongNhap' => (float)$ct['soLuongNhap']
                ];
            }
        }

        foreach ($rows as &$row) {
            $row['chiTietKe'] = !empty($row['maPNK']) ? ($allocByPnk[$row['maPNK']] ?? []) : [];
        }
        unset($row);

        return $rows;
    }

    /**
     * Lấy danh sách ô kệ thuộc Kho NVL và Kho Hàng lỗi (để phục vụ cả lệnh điều phối hàng không đạt QC)
     */
    public function getViTriKhoKhaDung() {
        $scope = $this->resolveVt03WarehouseScope();
        if ($scope['scoped'] && $scope['maKho'] === null) {
            return [];
        }

        $params = [];
        $whereScope = '';
        if ($scope['scoped']) {
            $whereScope = " AND vt.maKho = :vt03Kho";
            $params[':vt03Kho'] = $scope['maKho'];
        }

        $sql = "
            SELECT 
                vt.maViTri,
                vt.maKho,
                k.tenKho,
                k.loaiKho,
                vt.day,
                vt.ke,
                vt.tang,
                vt.sucChuaKhaDung,
                vt.trangThaiSuDung,
                vt.trangThaiChuaHang,
                COALESCE(SUM(tk.slTon), 0) AS slDangChua,
                GREATEST(0, vt.sucChuaKhaDung - COALESCE(SUM(tk.slTon), 0)) AS sucChuaConTrong
            FROM vitrikho vt
            INNER JOIN kho k ON vt.maKho = k.maKho
            LEFT JOIN tonkho tk ON tk.maViTri = vt.maViTri
            WHERE k.loaiKho IN ('Kho NVL', 'Kho Hàng lỗi')
              AND k.trangThai = 'Hoạt động'{$whereScope}
            GROUP BY 
                vt.maViTri, vt.maKho, k.tenKho, k.loaiKho, vt.day, vt.ke, vt.tang,
                vt.sucChuaKhaDung, vt.trangThaiSuDung, vt.trangThaiChuaHang
            ORDER BY 
                (vt.trangThaiChuaHang = 'Khả dụng' AND vt.trangThaiSuDung <> 'Đầy') DESC,
                (vt.trangThaiSuDung = 'Trống') DESC,
                vt.maKho ASC,
                vt.maViTri ASC
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Lấy chi tiết 1 Phiếu nhập kho nguyên liệu phục vụ xem / in phiếu
     */
    public function getChiTietPhieuNhap($maPNK) {
        if ($maPNK === '') {
            throw new Exception("Thiếu mã phiếu nhập kho cần tra cứu.");
        }

        $scope = $this->resolveVt03WarehouseScope();
        if ($scope['scoped'] && $scope['maKho'] === null) {
            return null;
        }

        $params = [':maPNK' => $maPNK];
        $whereScope = '';
        if ($scope['scoped']) {
            $whereScope = " AND ldp.maKhoTiepNhan = :vt03Kho";
            $params[':vt03Kho'] = $scope['maKho'];
        }

        $sql = "
            SELECT 
                pnk.maPNK,
                pnk.maLenhDieuPhoi,
                pnk.ngayNhapThucTe,
                pnk.slThucNhap,
                pnk.soLuongChenhLech,
                pnk.lyDoChenhLech,
                pnk.ghiChu,
                pnk.trangThai,
                ldp.maPhieuYeuCau,
                ldp.maLoNL,
                ldp.soLuongPhanBo,
                k.maKho,
                k.tenKho,
                k.diaChi AS diaChiKho,
                lnl.ngaySanXuat,
                lnl.hanSuDung,
                nl.maNL,
                nl.tenNL,
                nl.donViTinh,
                ncc.tenNCC,
                nvLap.hoTen AS tenNguoiLap,
                nvDP.hoTen AS tenNguoiDieuPhoi
            FROM phieunhapkho pnk
            INNER JOIN lenhdieuphoinhap ldp ON pnk.maLenhDieuPhoi = ldp.maLenhDieuPhoi
            INNER JOIN longuyenlieu lnl ON ldp.maLoNL = lnl.maLoNL
            INNER JOIN nguyenlieu nl ON lnl.maNL = nl.maNL
            INNER JOIN kho k ON ldp.maKhoTiepNhan = k.maKho
            LEFT JOIN nhacungcap ncc ON lnl.maNCC = ncc.maNCC
            LEFT JOIN nhanvien nvLap ON pnk.nguoiLap = nvLap.maNV
            LEFT JOIN nhanvien nvDP ON ldp.nguoiDieuPhoi = nvDP.maNV
            WHERE pnk.maPNK = :maPNK
              AND ldp.maLoNL IS NOT NULL{$whereScope}
            LIMIT 1
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $header = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$header) {
            return null;
        }

        $stmtCT = $this->conn->prepare("
            SELECT ctpn.maChiTiet, ctpn.maViTri, ctpn.soLuongNhap, vt.day, vt.ke, vt.tang
            FROM chitietphieunhap ctpn
            LEFT JOIN vitrikho vt ON ctpn.maViTri = vt.maViTri
            WHERE ctpn.maPNK = :maPNK
            ORDER BY ctpn.maViTri ASC
        ");
        $stmtCT->execute([':maPNK' => $maPNK]);
        $header['chiTietKe'] = $stmtCT->fetchAll(PDO::FETCH_ASSOC);

        return $header;
    }

    private function generateNextCode($table, $column, $prefix, $padLength = 3) {
        $sql = "SELECT {$column} FROM {$table} WHERE {$column} LIKE :pfx ORDER BY LENGTH({$column}) DESC, {$column} DESC LIMIT 1 FOR UPDATE";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':pfx' => $prefix . '%']);
        $last = $stmt->fetchColumn();
        $seq = 1;
        if ($last && preg_match('/_(\d+)$/', $last, $m)) {
            $seq = (int)$m[1] + 1;
        }
        return $prefix . str_pad((string)$seq, $padLength, '0', STR_PAD_LEFT);
    }

    private function upsertTonKhoNL($maLoNL, $maViTri, $soLuongCong, $soLuongTamGiu = 0.0, $trangThai = 'Khả dụng') {
        $stmtFind = $this->conn->prepare("
            SELECT maTonKho FROM tonkho
            WHERE maLoNL = :maLoNL AND maViTri = :maViTri
            LIMIT 1 FOR UPDATE
        ");
        $stmtFind->execute([
            ':maLoNL'  => $maLoNL,
            ':maViTri' => $maViTri
        ]);
        $existingId = $stmtFind->fetchColumn();

        if ($existingId) {
            $stmtUpd = $this->conn->prepare("
                UPDATE tonkho
                SET slTon = slTon + :sl,
                    soLuongTamGiu = soLuongTamGiu + :tamGiu,
                    trangThai = :trangThai,
                    ngayCapNhat = NOW()
                WHERE maTonKho = :id
            ");
            $stmtUpd->execute([
                ':sl'        => $soLuongCong,
                ':tamGiu'    => $soLuongTamGiu,
                ':trangThai' => $trangThai,
                ':id'        => $existingId
            ]);
            return $existingId;
        }

        $prefixTK = 'TK_' . date('Ymd') . '_';
        $maTonKho = $this->generateNextCode('tonkho', 'maTonKho', $prefixTK, 3);
        $stmtIns = $this->conn->prepare("
            INSERT INTO tonkho (maTonKho, maLoNL, maLoTP, maViTri, slTon, soLuongTamGiu, ngayCapNhat, trangThai)
            VALUES (:maTK, :maLoNL, NULL, :maViTri, :sl, :tamGiu, NOW(), :trangThai)
        ");
        $stmtIns->execute([
            ':maTK'      => $maTonKho,
            ':maLoNL'    => $maLoNL,
            ':maViTri'   => $maViTri,
            ':sl'        => $soLuongCong,
            ':tamGiu'    => $soLuongTamGiu,
            ':trangThai' => $trangThai
        ]);
        return $maTonKho;
    }

    private function capNhatTrangThaiViTri($maViTri, $sucChuaToiDaKe) {
        $stmtSum = $this->conn->prepare("SELECT COALESCE(SUM(slTon), 0) FROM tonkho WHERE maViTri = :maViTri");
        $stmtSum->execute([':maViTri' => $maViTri]);
        $tongDangChua = (float)$stmtSum->fetchColumn();
        $maxCap = (float)$sucChuaToiDaKe;

        if ($tongDangChua <= 0) {
            $tt = 'Trống';
        } elseif ($tongDangChua >= $maxCap) {
            $tt = 'Đầy';
        } else {
            $tt = 'Đang chứa';
        }

        $stmtUpd = $this->conn->prepare("UPDATE vitrikho SET trangThaiSuDung = :tt WHERE maViTri = :maViTri");
        $stmtUpd->execute([
            ':tt'      => $tt,
            ':maViTri' => $maViTri
        ]);

        return [
            'maViTri'         => $maViTri,
            'slDangChua'      => $tongDangChua,
            'sucChuaConTrong' => max(0, round($maxCap - $tongDangChua, 2)),
            'trangThai'       => $tt
        ];
    }

    /**
     * Xác nhận lập Phiếu nhập nguyên liệu (Đa kệ) & cập nhật tồn kho thời gian thực (UC 1.4)
     */
    public function luuPhieuNhapKho($maLenh, array $phanBoKe, $slThucNhap, $slHongCachLy, $lyDoChenhLech, $ghiChu, $nguoiLap) {
        if ($nguoiLap === '') {
            throw new Exception("Phiên đăng nhập không hợp lệ. Vui lòng đăng nhập lại.");
        }
        if ($maLenh === '') {
            throw new Exception("Vui lòng chọn lệnh điều phối nhập nguyên liệu.");
        }

        $slThucNhap    = round((float)$slThucNhap, 2);
        $slHongCachLy  = round((float)$slHongCachLy, 2);
        $lyDoChenhLech = trim((string)$lyDoChenhLech);
        $ghiChu        = trim((string)$ghiChu);

        if ($slThucNhap < 0 || $slHongCachLy < 0) {
            throw new Exception("Số lượng thực nhập và số lượng hàng hỏng không được âm.");
        }
        if ($slThucNhap <= 0 && $slHongCachLy <= 0) {
            throw new Exception("Tổng số lượng tiếp nhận thực tế phải lớn hơn 0.");
        }

        // Hỗ trợ cả key 'soLuongNhap' (chuẩn vPhieuNhapTP) lẫn 'soLuong'
        $keHopLe = [];
        foreach ($phanBoKe as $item) {
            $vtCode = strtoupper(trim((string)($item['maViTri'] ?? '')));
            $rawQty = $item['soLuongNhap'] ?? ($item['soLuong'] ?? 0);
            $qty    = round((float)$rawQty, 2);

            if ($vtCode === '' && $qty <= 0) {
                continue;
            }
            if ($vtCode === '') {
                throw new Exception("Tồn tại dòng phân bổ chưa chọn mã vị trí ô kệ.");
            }
            if ($qty <= 0) {
                throw new Exception("Số lượng xếp vào vị trí '{$vtCode}' phải lớn hơn 0.");
            }
            $keHopLe[$vtCode] = round(($keHopLe[$vtCode] ?? 0.0) + $qty, 2);
        }

        if ($slThucNhap > 0 && empty($keHopLe)) {
            throw new Exception("Vui lòng chọn ít nhất một vị trí ô kệ lưu trữ cho số lượng nguyên liệu đạt chuẩn.");
        }

        $tongPhanBoTrenKe = round(array_sum($keHopLe), 2);
        if (abs($tongPhanBoTrenKe - $slThucNhap) > 0.01) {
            throw new Exception(
                "Tổng số lượng phân bổ lên các ô kệ (" . number_format($tongPhanBoTrenKe, 2) . ") " .
                "không khớp với số lượng thực nhập đạt chuẩn (" . number_format($slThucNhap, 2) . ")."
            );
        }

        try {
            $this->conn->beginTransaction();

            // 1. Khóa Lệnh điều phối nhập
            $stmtLenh = $this->conn->prepare("
                SELECT ldp.*, lnl.maNL, nl.tenNL, nl.donViTinh, k.tenKho, k.loaiKho, k.trangThai AS trangThaiKho
                FROM lenhdieuphoinhap ldp
                INNER JOIN longuyenlieu lnl ON ldp.maLoNL = lnl.maLoNL
                INNER JOIN nguyenlieu nl ON lnl.maNL = nl.maNL
                INNER JOIN kho k ON ldp.maKhoTiepNhan = k.maKho
                WHERE ldp.maLenhDieuPhoi = :maLenh
                FOR UPDATE
            ");
            $stmtLenh->execute([':maLenh' => $maLenh]);
            $lenh = $stmtLenh->fetch(PDO::FETCH_ASSOC);

            if (!$lenh || empty($lenh['maLoNL'])) {
                throw new Exception("Không tìm thấy lệnh điều phối nhập nguyên liệu '{$maLenh}'.");
            }
            $scope = $this->resolveVt03WarehouseScope();
            if ($scope['scoped'] && ($scope['maKho'] === null || $lenh['maKhoTiepNhan'] !== $scope['maKho'])) {
                throw new Exception("Từ chối truy cập: Lệnh '{$maLenh}' thuộc '{$lenh['tenKho']}', không thuộc kho được phân công cho bạn.");
            }
            if (($lenh['trangThaiKho'] ?? '') !== 'Hoạt động') {
                throw new Exception("Kho tiếp nhận '{$lenh['tenKho']}' đang ở trạng thái '{$lenh['trangThaiKho']}', không thể lập phiếu nhập.");
            }
            if ($lenh['trangThai'] !== 'Chờ nhập kho') {
                throw new Exception("Lệnh '{$maLenh}' đã được xử lý trước đó (Trạng thái: {$lenh['trangThai']}).");
            }
            $isKhoLoiTarget = (($lenh['loaiKho'] ?? '') === 'Kho Hàng lỗi');
            if ($isKhoLoiTarget && $slHongCachLy > 0) {
                throw new Exception("Lệnh điều phối đã chỉ định thẳng vào {$lenh['tenKho']} ({$lenh['maKhoTiepNhan']}), không cần nhập riêng số lượng hàng hỏng tách cách ly.");
            }

            $soLuongPhanBo = round((float)$lenh['soLuongPhanBo'], 2);
            $tongTiepNhan  = round($slThucNhap + $slHongCachLy, 2);

            if ($tongTiepNhan > $soLuongPhanBo + 0.001) {
                throw new Exception(
                    "Tổng số lượng thực nhập đạt (" . number_format($slThucNhap, 2) . ") + hàng hỏng (" . number_format($slHongCachLy, 2) . ") " .
                    "vượt quá số lượng phân bổ trên lệnh (" . number_format($soLuongPhanBo, 2) . " {$lenh['donViTinh']})."
                );
            }

            $soLuongChenhLech = round($soLuongPhanBo - $slThucNhap, 2);
            if ($soLuongChenhLech > 0 && $lyDoChenhLech === '') {
                throw new Exception(
                    "Phát hiện chênh lệch " . number_format($soLuongChenhLech, 2) . " {$lenh['donViTinh']} so với lệnh điều phối. " .
                    "Vui lòng nhập rõ Lý do chênh lệch / tình trạng hư hỏng."
                );
            }

            // 2. Khóa và kiểm tra từng vị trí ô kệ được chọn (tránh GROUP BY / SUM chung với FOR UPDATE trong MySQL 8.0)
            $thongTinKe   = [];
            $stmtVT       = $this->conn->prepare("SELECT * FROM vitrikho WHERE maViTri = :maViTri FOR UPDATE");
            $stmtDangChua = $this->conn->prepare("SELECT slTon FROM tonkho WHERE maViTri = :maViTri FOR UPDATE");

            foreach ($keHopLe as $maViTri => $soLuongXepKe) {
                $stmtVT->execute([':maViTri' => $maViTri]);
                $vt = $stmtVT->fetch(PDO::FETCH_ASSOC);

                if (!$vt) {
                    throw new Exception("Mã vị trí ô kệ '{$maViTri}' không tồn tại trong hệ thống.");
                }
                if ($vt['maKho'] !== $lenh['maKhoTiepNhan']) {
                    throw new Exception(
                        "Vị trí '{$maViTri}' thuộc kho '{$vt['maKho']}', không khớp với kho tiếp nhận '{$lenh['maKhoTiepNhan']}' trên lệnh điều phối."
                    );
                }
                if ($vt['trangThaiChuaHang'] !== 'Khả dụng') {
                    throw new Exception("Vị trí '{$maViTri}' hiện đang ở trạng thái '{$vt['trangThaiChuaHang']}', không thể xếp hàng.");
                }
                if ($vt['trangThaiSuDung'] === 'Đầy') {
                    throw new Exception("Vị trí '{$maViTri}' đã Đầy. Vui lòng chọn ô kệ khác.");
                }

                $stmtDangChua->execute([':maViTri' => $maViTri]);
                $dangChua     = round(array_sum(array_map('floatval', $stmtDangChua->fetchAll(PDO::FETCH_COLUMN))), 2);
                $sucChuaTrong = round((float)$vt['sucChuaKhaDung'] - $dangChua, 2);

                if ($soLuongXepKe > $sucChuaTrong + 0.001) {
                    throw new Exception(
                        "Vị trí '{$maViTri}' chỉ còn trống " . number_format($sucChuaTrong, 2) . " {$lenh['donViTinh']}, " .
                        "không đủ chứa " . number_format($soLuongXepKe, 2) . " {$lenh['donViTinh']}."
                    );
                }

                $thongTinKe[$maViTri] = $vt;
            }

            // 3. Sinh mã Phiếu nhập kho & lưu bảng phieunhapkho (chuẩn không có cột maViTri)
            $prefixPNK = 'PNK_' . date('Ymd') . '_';
            $maPNK     = $this->generateNextCode('phieunhapkho', 'maPNK', $prefixPNK, 3);

            $ghiChuDayDu = $ghiChu;
            if ($slHongCachLy > 0) {
                $noteHong    = "[Cách ly {$slHongCachLy} {$lenh['donViTinh']} hàng hỏng tại Kho Hàng Lỗi]";
                $ghiChuDayDu = $ghiChuDayDu !== '' ? ($ghiChuDayDu . ' ' . $noteHong) : $noteHong;
            }

            $stmtInsPNK = $this->conn->prepare("
                INSERT INTO phieunhapkho (
                    maPNK, maLenhDieuPhoi, ngayNhapThucTe, nguoiLap,
                    slThucNhap, soLuongChenhLech, lyDoChenhLech, ghiChu, trangThai
                ) VALUES (
                    :maPNK, :maLenh, NOW(), :nguoiLap,
                    :slThucNhap, :chenhLech, :lyDoCL, :ghiChu, 'Hoàn tất'
                )
            ");
            $stmtInsPNK->execute([
                ':maPNK'      => $maPNK,
                ':maLenh'     => $maLenh,
                ':nguoiLap'   => $nguoiLap,
                ':slThucNhap' => $slThucNhap,
                ':chenhLech'  => $soLuongChenhLech,
                ':lyDoCL'     => $soLuongChenhLech > 0 ? mb_substr($lyDoChenhLech, 0, 255, 'UTF-8') : null,
                ':ghiChu'     => $ghiChuDayDu !== '' ? mb_substr($ghiChuDayDu, 0, 500, 'UTF-8') : null
            ]);

            // 4. Lưu từng dòng chi tiết phân bổ kệ vào chitietphieunhap + cập nhật tonkho & vitrikho
            $prefixCTPN  = 'CTPN_' . date('Ymd') . '_';
            $stmtInsCTPN = $this->conn->prepare("
                INSERT INTO chitietphieunhap (maChiTiet, maPNK, maViTri, soLuongNhap)
                VALUES (:maChiTiet, :maPNK, :maViTri, :soLuongNhap)
            ");

            $updatedShelves = [];
            $chiTietKeOut   = [];

            foreach ($keHopLe as $maViTri => $soLuongXepKe) {
                $maChiTiet = $this->generateNextCode('chitietphieunhap', 'maChiTiet', $prefixCTPN, 3);
                $stmtInsCTPN->execute([
                    ':maChiTiet'   => $maChiTiet,
                    ':maPNK'       => $maPNK,
                    ':maViTri'     => $maViTri,
                    ':soLuongNhap' => $soLuongXepKe
                ]);

                // Nếu lệnh điều phối thẳng vào Kho Hàng lỗi -> khóa tồn 'Chờ hủy'
                $this->upsertTonKhoNL(
                    $lenh['maLoNL'],
                    $maViTri,
                    $soLuongXepKe,
                    $isKhoLoiTarget ? $soLuongXepKe : 0.0,
                    $isKhoLoiTarget ? 'Chờ hủy' : 'Khả dụng'
                );

                $updatedShelves[] = $this->capNhatTrangThaiViTri($maViTri, $thongTinKe[$maViTri]['sucChuaKhaDung']);
                $chiTietKeOut[]   = [
                    'maViTri'     => $maViTri,
                    'soLuongNhap' => $soLuongXepKe
                ];
            }

            // 5. Nếu phát hiện hàng hỏng khi nhập kho thường -> Tách cách ly động sang Kho Hàng lỗi đang hoạt động
            $viTriCachLy = null;
            if ($slHongCachLy > 0) {
                $stmtVTLoiList = $this->conn->prepare("
                    SELECT vt.maViTri, vt.maKho, vt.sucChuaKhaDung, k.tenKho, k.sucChuaToiDa, k.sucChuaHienTai
                    FROM vitrikho vt
                    INNER JOIN kho k ON vt.maKho = k.maKho
                    WHERE k.loaiKho = 'Kho Hàng lỗi'
                      AND k.trangThai = 'Hoạt động'
                      AND vt.trangThaiChuaHang = 'Khả dụng'
                      AND vt.trangThaiSuDung <> 'Đầy'
                    ORDER BY (vt.trangThaiSuDung = 'Trống') DESC, vt.maKho ASC, vt.maViTri ASC
                    FOR UPDATE
                ");
                $stmtVTLoiList->execute();
                $vtLoiCandidates = $stmtVTLoiList->fetchAll(PDO::FETCH_ASSOC);

                $vtLoi = null;
                foreach ($vtLoiCandidates as $cand) {
                    $stmtDangChua->execute([':maViTri' => $cand['maViTri']]);
                    $dangChuaLoi = round(array_sum(array_map('floatval', $stmtDangChua->fetchAll(PDO::FETCH_COLUMN))), 2);
                    $trongLoi    = round((float)$cand['sucChuaKhaDung'] - $dangChuaLoi, 2);
                    $trongKhoLoi = round((float)$cand['sucChuaToiDa'] - (float)$cand['sucChuaHienTai'], 2);
                    if ($trongLoi + 0.001 >= $slHongCachLy && $trongKhoLoi + 0.001 >= $slHongCachLy) {
                        $vtLoi = $cand;
                        break;
                    }
                }

                if (!$vtLoi) {
                    throw new Exception("Các Kho Hàng lỗi đang hoạt động không còn đủ vị trí trống để cách ly {$slHongCachLy} {$lenh['donViTinh']} hàng hỏng.");
                }

                $viTriCachLy = $vtLoi['maViTri'];
                $maKhoCachLy = $vtLoi['maKho'];
                $this->upsertTonKhoNL($lenh['maLoNL'], $viTriCachLy, $slHongCachLy, $slHongCachLy, 'Chờ hủy');
                $updatedShelves[] = $this->capNhatTrangThaiViTri($viTriCachLy, $vtLoi['sucChuaKhaDung']);

                $stmtKhoLoi = $this->conn->prepare("UPDATE kho SET sucChuaHienTai = sucChuaHienTai + :sl WHERE maKho = :maKhoLoi");
                $stmtKhoLoi->execute([
                    ':sl'       => $slHongCachLy,
                    ':maKhoLoi' => $maKhoCachLy
                ]);
            }

            // Cộng tăng sức chứa hiện tại của kho tiếp nhận bằng đúng số lượng thực nhập (khớp mPhieuNhapTP)
            if ($slThucNhap > 0 && !empty($lenh['maKhoTiepNhan'])) {
                $stmtAdjKho = $this->conn->prepare("
                    UPDATE kho
                    SET sucChuaHienTai = sucChuaHienTai + :sl
                    WHERE maKho = :maKho
                ");
                $stmtAdjKho->execute([
                    ':sl'    => $slThucNhap,
                    ':maKho' => $lenh['maKhoTiepNhan']
                ]);
            }

            // 6. Cập nhật trạng thái Lệnh điều phối nhập
            $stmtUpdLenh = $this->conn->prepare("UPDATE lenhdieuphoinhap SET trangThai = 'Đã nhập kho' WHERE maLenhDieuPhoi = :maLenh");
            $stmtUpdLenh->execute([':maLenh' => $maLenh]);

            // 7. Cộng tăng tồn kho trên Lô nguyên liệu (tổng vật lý thực tế = đạt chuẩn + hỏng cách ly) & Danh mục nguyên liệu
            $tongVatLyNhap = round($slThucNhap + $slHongCachLy, 2);

            $stmtChkLenhLo = $this->conn->prepare("
                SELECT COUNT(*) FROM lenhdieuphoinhap
                WHERE maLoNL = :maLoNL AND trangThai = 'Chờ nhập kho'
            ");
            $stmtChkLenhLo->execute([':maLoNL' => $lenh['maLoNL']]);
            $conLenhChoNhap = (int)$stmtChkLenhLo->fetchColumn();

            if ($conLenhChoNhap === 0) {
                $trangThaiLoMoi = ($slThucNhap > 0 && !$isKhoLoiTarget) ? 'Đã lưu kho' : 'Khóa';
                $stmtUpdLo = $this->conn->prepare("
                    UPDATE longuyenlieu
                    SET soLuongTon = soLuongTon + :sl,
                        trangThai = :ttLo
                    WHERE maLoNL = :maLoNL
                ");
                $stmtUpdLo->execute([
                    ':sl'     => $tongVatLyNhap,
                    ':ttLo'   => $trangThaiLoMoi,
                    ':maLoNL' => $lenh['maLoNL']
                ]);
            } else {
                $stmtUpdLo = $this->conn->prepare("
                    UPDATE longuyenlieu
                    SET soLuongTon = soLuongTon + :sl
                    WHERE maLoNL = :maLoNL
                ");
                $stmtUpdLo->execute([
                    ':sl'     => $tongVatLyNhap,
                    ':maLoNL' => $lenh['maLoNL']
                ]);
            }

            if ($slThucNhap > 0 && !$isKhoLoiTarget) {
                $stmtUpdNL = $this->conn->prepare("
                    UPDATE nguyenlieu
                    SET soLuongTon = soLuongTon + :sl
                    WHERE maNL = :maNL
                ");
                $stmtUpdNL->execute([
                    ':sl'   => $slThucNhap,
                    ':maNL' => $lenh['maNL']
                ]);
            }

            // 8. Cập nhật trạng thái Phiếu yêu cầu nhập (nếu tất cả lệnh thuộc phiếu đều đã xong)
            if (!empty($lenh['maPhieuYeuCau'])) {
                $stmtChkPYC = $this->conn->prepare("
                    SELECT COUNT(*) FROM lenhdieuphoinhap
                    WHERE maPhieuYeuCau = :maPYC AND trangThai = 'Chờ nhập kho'
                ");
                $stmtChkPYC->execute([':maPYC' => $lenh['maPhieuYeuCau']]);
                if ((int)$stmtChkPYC->fetchColumn() === 0) {
                    $stmtUpdPYC = $this->conn->prepare("UPDATE phieuyeucaunhap SET trangThai = 'Hoàn tất' WHERE maPhieuYeuCau = :maPYC");
                    $stmtUpdPYC->execute([':maPYC' => $lenh['maPhieuYeuCau']]);
                }
            }

            $this->conn->commit();

            return [
                'success'          => true,
                'message'          => "Lập phiếu nhập kho nguyên liệu {$maPNK} thành công!",
                'maPNK'            => $maPNK,
                'slThucNhap'       => $slThucNhap,
                'soLuongChenhLech' => $soLuongChenhLech,
                'donViTinh'        => $lenh['donViTinh'],
                'chiTietKe'        => $chiTietKeOut,
                'updatedShelves'   => $updatedShelves,
                'viTriCachLy'      => $viTriCachLy,
                'slHong'           => $slHongCachLy
            ];
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }
}