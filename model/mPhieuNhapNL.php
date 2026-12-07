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
                ctdp.maChiTiet AS maChiTietLenh,
                ldp.maLenhDieuPhoi,
                ldp.maPhieuYeuCau,
                ctdp.maLoNL,
                ctdp.maKhoTiepNhan,
                k.tenKho,
                k.loaiKho,
                k.dieuKienBaoQuan,
                ctdp.soLuongPhanBo,
                ldp.ngayDieuPhoi,
                ldp.lyDoGiaiTrinh,
                ctdp.trangThai,
                ldp.trangThai AS trangThaiLenh,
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
                COALESCE(ctdp.slThucNhap, pnk.slThucNhap) AS slThucNhap,
                ctdp.soLuongChenhLech,
                ctdp.lyDoChenhLech AS lyDoChenhLech,
                ctdp.ghiChuNhap AS ghiChuNhapKho,
                (
                    SELECT ctycn.quyCachDongGoi
                    FROM chitietyeucaunhap ctycn
                    WHERE ctycn.maPhieuYeuCau = ldp.maPhieuYeuCau
                      AND (ctycn.maLo = ctdp.maLoNL OR ctycn.maNL = lnl.maNL)
                    LIMIT 1
                ) AS quyCachDongGoi
            FROM chitietdieuphoinhap ctdp
            INNER JOIN lenhdieuphoinhap ldp ON ctdp.maLenhDieuPhoi = ldp.maLenhDieuPhoi
            INNER JOIN longuyenlieu lnl ON ctdp.maLoNL = lnl.maLoNL
            INNER JOIN nguyenlieu nl ON lnl.maNL = nl.maNL
            INNER JOIN kho k ON ctdp.maKhoTiepNhan = k.maKho
            LEFT JOIN nhacungcap ncc ON lnl.maNCC = ncc.maNCC
            LEFT JOIN nhanvien nv ON ldp.nguoiDieuPhoi = nv.maNV
            LEFT JOIN phieunhapkho pnk ON ctdp.maPNK = pnk.maPNK AND pnk.trangThai = 'Hoàn tất'
            WHERE ctdp.maLoNL IS NOT NULL
              AND ctdp.trangThai IN ('Chờ nhập kho', 'Đã nhập kho')
        ";
        $params = [];

        if ($tuKhoa !== '') {
            $kw = '%' . trim($tuKhoa) . '%';
            $sql .= " AND (ldp.maLenhDieuPhoi LIKE :kw1 OR ctdp.maLoNL LIKE :kw2 OR nl.maNL LIKE :kw3 OR nl.tenNL LIKE :kw4 OR ldp.maPhieuYeuCau LIKE :kw5)";
            $params[':kw1'] = $kw;
            $params[':kw2'] = $kw;
            $params[':kw3'] = $kw;
            $params[':kw4'] = $kw;
            $params[':kw5'] = $kw;
        }

        if ($scope['scoped']) {
            $sql .= " AND ctdp.maKhoTiepNhan = :vt03Kho";
            $params[':vt03Kho'] = $scope['maKho'];
        }

        if ($maKhoFilter !== '') {
            $sql .= " AND ctdp.maKhoTiepNhan = :maKho";
            $params[':maKho'] = $maKhoFilter;
        }

        $sql .= "
            ORDER BY 
                CASE WHEN ctdp.trangThai = 'Chờ nhập kho' THEN 0 ELSE 1 END ASC,
                ldp.ngayDieuPhoi DESC,
                ldp.maLenhDieuPhoi DESC,
                ctdp.maChiTiet ASC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Nạp danh sách kệ đã lưu từ chitietphieunhap theo từng maChiTietLenh
        $ctLenhCodes = [];
        foreach ($rows as $r) {
            if (!empty($r['maPNK']) && !empty($r['maChiTietLenh'])) {
                $ctLenhCodes[] = $r['maChiTietLenh'];
            }
        }
        $ctLenhCodes = array_values(array_unique($ctLenhCodes));

        $allocByCtLenh = [];
        if (!empty($ctLenhCodes)) {
            $placeholders = implode(',', array_fill(0, count($ctLenhCodes), '?'));
            $stmtCT = $this->conn->prepare("
                SELECT maChiTietLenh, maViTri, soLuongNhap
                FROM chitietphieunhap
                WHERE maChiTietLenh IN ({$placeholders})
                ORDER BY maViTri ASC
            ");
            $stmtCT->execute($ctLenhCodes);
            foreach ($stmtCT->fetchAll(PDO::FETCH_ASSOC) as $ct) {
                $allocByCtLenh[$ct['maChiTietLenh']][] = [
                    'maViTri'     => $ct['maViTri'],
                    'soLuongNhap' => (float)$ct['soLuongNhap']
                ];
            }
        }

        foreach ($rows as &$row) {
            $row['chiTietKe'] = !empty($row['maChiTietLenh']) ? ($allocByCtLenh[$row['maChiTietLenh']] ?? []) : [];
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
            $whereScope = " AND ctdp.maKhoTiepNhan = :vt03Kho";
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
                ctdp.maLoNL,
                ctdp.maChiTiet AS maChiTietLenh,
                ctdp.soLuongPhanBo,
                COALESCE(ctdp.slThucNhap, pnk.slThucNhap) AS loSlThucNhap,
                ctdp.soLuongChenhLech AS loChenhLech,
                ctdp.lyDoChenhLech AS loLyDoChenhLech,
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
            INNER JOIN chitietdieuphoinhap ctdp ON ctdp.maPNK = pnk.maPNK
            INNER JOIN lenhdieuphoinhap ldp ON ctdp.maLenhDieuPhoi = ldp.maLenhDieuPhoi
            INNER JOIN longuyenlieu lnl ON ctdp.maLoNL = lnl.maLoNL
            INNER JOIN nguyenlieu nl ON lnl.maNL = nl.maNL
            INNER JOIN kho k ON ctdp.maKhoTiepNhan = k.maKho
            LEFT JOIN nhacungcap ncc ON lnl.maNCC = ncc.maNCC
            LEFT JOIN nhanvien nvLap ON pnk.nguoiLap = nvLap.maNV
            LEFT JOIN nhanvien nvDP ON ldp.nguoiDieuPhoi = nvDP.maNV
            WHERE pnk.maPNK = :maPNK
              AND ctdp.maLoNL IS NOT NULL{$whereScope}
            ORDER BY ctdp.maChiTiet ASC
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $lotRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (empty($lotRows)) {
            return null;
        }

        $stmtCT = $this->conn->prepare("
            SELECT ctpn.maChiTiet, ctpn.maChiTietLenh, ctpn.maViTri, ctpn.soLuongNhap, vt.day, vt.ke, vt.tang
            FROM chitietphieunhap ctpn
            LEFT JOIN vitrikho vt ON ctpn.maViTri = vt.maViTri
            WHERE ctpn.maPNK = :maPNK
            ORDER BY ctpn.maViTri ASC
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

        $header = $danhSachLo[0];
        $header['danhSachLo'] = $danhSachLo;
        $header['chiTietKe'] = $allShelves;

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
     * Xử lý lưu 1 dòng chi tiết điều phối nhập NL (dùng chung cho cả lưu đơn & lưu batch trong 1 transaction)
     */
    private function processSingleDetailNL($maChiTietLenh, $maLenh, array $phanBoKe, $slThucNhap, $slHongCachLy, $lyDoChenhLech, $ghiChu, $nguoiLap, $sharedMaPNK = null) {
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

        // 1. Khóa chi tiết lệnh điều phối nhập
        if (!empty($maChiTietLenh)) {
            $stmtLenh = $this->conn->prepare("
                SELECT ctdp.maChiTiet AS maChiTietLenh, ctdp.maLenhDieuPhoi, ctdp.maLoNL, ctdp.maKhoTiepNhan,
                       ctdp.soLuongPhanBo, ctdp.trangThai, ldp.maPhieuYeuCau, ldp.lyDoGiaiTrinh,
                       lnl.maNL, nl.tenNL, nl.donViTinh, k.tenKho, k.loaiKho, k.trangThai AS trangThaiKho
                FROM chitietdieuphoinhap ctdp
                INNER JOIN lenhdieuphoinhap ldp ON ctdp.maLenhDieuPhoi = ldp.maLenhDieuPhoi
                INNER JOIN longuyenlieu lnl ON ctdp.maLoNL = lnl.maLoNL
                INNER JOIN nguyenlieu nl ON lnl.maNL = nl.maNL
                INNER JOIN kho k ON ctdp.maKhoTiepNhan = k.maKho
                WHERE ctdp.maChiTiet = :maCT
                LIMIT 1
                FOR UPDATE
            ");
            $stmtLenh->execute([':maCT' => $maChiTietLenh]);
        } else {
            $stmtLenh = $this->conn->prepare("
                SELECT ctdp.maChiTiet AS maChiTietLenh, ctdp.maLenhDieuPhoi, ctdp.maLoNL, ctdp.maKhoTiepNhan,
                       ctdp.soLuongPhanBo, ctdp.trangThai, ldp.maPhieuYeuCau, ldp.lyDoGiaiTrinh,
                       lnl.maNL, nl.tenNL, nl.donViTinh, k.tenKho, k.loaiKho, k.trangThai AS trangThaiKho
                FROM chitietdieuphoinhap ctdp
                INNER JOIN lenhdieuphoinhap ldp ON ctdp.maLenhDieuPhoi = ldp.maLenhDieuPhoi
                INNER JOIN longuyenlieu lnl ON ctdp.maLoNL = lnl.maLoNL
                INNER JOIN nguyenlieu nl ON lnl.maNL = nl.maNL
                INNER JOIN kho k ON ctdp.maKhoTiepNhan = k.maKho
                WHERE ctdp.maLenhDieuPhoi = :maLenh AND ctdp.trangThai = 'Chờ nhập kho'
                ORDER BY ctdp.maChiTiet ASC
                LIMIT 1
                FOR UPDATE
            ");
            $stmtLenh->execute([':maLenh' => $maLenh]);
        }
        $lenh = $stmtLenh->fetch(PDO::FETCH_ASSOC);

        if (!$lenh || empty($lenh['maLoNL'])) {
            throw new Exception("Không tìm thấy chi tiết lệnh điều phối nhập nguyên liệu '{$maLenh}'.");
        }
        $maLenh        = $lenh['maLenhDieuPhoi'];
        $maChiTietLenh = $lenh['maChiTietLenh'];

        $scope = $this->resolveVt03WarehouseScope();
        if ($scope['scoped'] && ($scope['maKho'] === null || $lenh['maKhoTiepNhan'] !== $scope['maKho'])) {
            throw new Exception("Từ chối truy cập: Lô '{$lenh['maLoNL']}' thuộc '{$lenh['tenKho']}', không thuộc kho được phân công cho bạn.");
        }
        if (($lenh['trangThaiKho'] ?? '') !== 'Hoạt động') {
            throw new Exception("Kho tiếp nhận '{$lenh['tenKho']}' đang ở trạng thái '{$lenh['trangThaiKho']}', không thể lập phiếu nhập.");
        }
        if ($lenh['trangThai'] !== 'Chờ nhập kho') {
            throw new Exception("Lô '{$lenh['maLoNL']}' đã được xử lý trước đó (Trạng thái: {$lenh['trangThai']}).");
        }
        $isKhoLoiTarget = (($lenh['loaiKho'] ?? '') === 'Kho Hàng lỗi');
        if ($isKhoLoiTarget && $slHongCachLy > 0) {
            throw new Exception("Lệnh điều phối đã chỉ định thẳng vào {$lenh['tenKho']} ({$lenh['maKhoTiepNhan']}), không cần nhập riêng số lượng hàng hỏng tách cách ly.");
        }

        $soLuongPhanBo = round((float)$lenh['soLuongPhanBo'], 2);
        $tongTiepNhan  = round($slThucNhap + $slHongCachLy, 2);

        if ($tongTiepNhan > $soLuongPhanBo + 0.001) {
            throw new Exception(
                "Lô '{$lenh['maLoNL']}': Tổng thực nhập (" . number_format($slThucNhap, 2) . ") + hàng hỏng (" . number_format($slHongCachLy, 2) . ") " .
                "vượt quá số lượng phân bổ (" . number_format($soLuongPhanBo, 2) . " {$lenh['donViTinh']})."
            );
        }

        $soLuongChenhLech = round($soLuongPhanBo - $slThucNhap, 2);
        if ($soLuongChenhLech > 0 && $lyDoChenhLech === '') {
            throw new Exception(
                "Lô '{$lenh['maLoNL']}': Phát hiện chênh lệch " . number_format($soLuongChenhLech, 2) . " {$lenh['donViTinh']} so với lệnh điều phối. " .
                "Vui lòng nhập rõ Lý do chênh lệch / tình trạng hư hỏng."
            );
        }

        // 2. Khóa và kiểm tra từng vị trí ô kệ được chọn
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
                throw new Exception("Vị trí '{$maViTri}' thuộc kho '{$vt['maKho']}', không khớp với kho tiếp nhận '{$lenh['maKhoTiepNhan']}'.");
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

        // 3. Sinh mã Phiếu nhập kho (nếu lưu đơn) hoặc dùng chung mã PNK của batch
        $ghiChuDayDu = $ghiChu;
        if ($slHongCachLy > 0) {
            $noteHong    = "[Cách ly {$slHongCachLy} {$lenh['donViTinh']} hàng hỏng tại Kho Hàng Lỗi]";
            $ghiChuDayDu = $ghiChuDayDu !== '' ? ($ghiChuDayDu . ' ' . $noteHong) : $noteHong;
        }

        $maPNK = $sharedMaPNK;
        if ($maPNK === null) {
            $prefixPNK = 'PNK_' . date('Ymd') . '_';
            $maPNK     = $this->generateNextCode('phieunhapkho', 'maPNK', $prefixPNK, 3);

            $stmtInsPNK = $this->conn->prepare("
                INSERT INTO phieunhapkho (
                    maPNK, maLenhDieuPhoi, maKho, ngayNhapThucTe, nguoiLap,
                    slThucNhap, soLuongChenhLech, lyDoChenhLech, ghiChu, trangThai
                ) VALUES (
                    :maPNK, :maLenh, :maKho, NOW(), :nguoiLap,
                    :slThucNhap, :chenhLech, :lyDoCL, :ghiChu, 'Hoàn tất'
                )
            ");
            $stmtInsPNK->execute([
                ':maPNK'      => $maPNK,
                ':maLenh'     => $maLenh,
                ':maKho'      => !empty($lenh['maKhoTiepNhan']) ? $lenh['maKhoTiepNhan'] : null,
                ':nguoiLap'   => $nguoiLap,
                ':slThucNhap' => $slThucNhap,
                ':chenhLech'  => $soLuongChenhLech,
                ':lyDoCL'     => $soLuongChenhLech > 0 ? mb_substr($lyDoChenhLech, 0, 255, 'UTF-8') : null,
                ':ghiChu'     => $ghiChuDayDu !== '' ? mb_substr($ghiChuDayDu, 0, 500, 'UTF-8') : null
            ]);
        }

        // 4. Lưu từng dòng chi tiết phân bổ kệ vào chitietphieunhap + cập nhật tonkho & vitrikho
        $prefixCTPN  = 'CTPN_' . date('Ymd') . '_';
        $stmtInsCTPN = $this->conn->prepare("
            INSERT INTO chitietphieunhap (maChiTiet, maPNK, maChiTietLenh, maViTri, soLuongNhap)
            VALUES (:maChiTiet, :maPNK, :maCTLenh, :maViTri, :soLuongNhap)
        ");

        $updatedShelves = [];
        $chiTietKeOut   = [];

        foreach ($keHopLe as $maViTri => $soLuongXepKe) {
            $maChiTiet = $this->generateNextCode('chitietphieunhap', 'maChiTiet', $prefixCTPN, 3);
            $stmtInsCTPN->execute([
                ':maChiTiet'   => $maChiTiet,
                ':maPNK'       => $maPNK,
                ':maCTLenh'    => $maChiTietLenh,
                ':maViTri'     => $maViTri,
                ':soLuongNhap' => $soLuongXepKe
            ]);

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

        // 5. Tách cách ly hàng hỏng sang Kho Hàng lỗi nếu có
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

        if ($slThucNhap > 0 && !empty($lenh['maKhoTiepNhan'])) {
            $this->conn->prepare("
                UPDATE kho SET sucChuaHienTai = sucChuaHienTai + :sl WHERE maKho = :maKho
            ")->execute([
                ':sl'    => $slThucNhap,
                ':maKho' => $lenh['maKhoTiepNhan']
            ]);
        }

        // 6. Cập nhật trạng thái + kết quả thực nhập cho dòng chi tiết điều phối -> 'Đã nhập kho' và đồng bộ trạng thái lệnh cha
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
            ':slThuc' => $slThucNhap,
            ':slLech' => $soLuongChenhLech,
            ':lyDo'   => $soLuongChenhLech > 0 ? mb_substr($lyDoChenhLech, 0, 255, 'UTF-8') : null,
            ':ghiChu' => $ghiChuDayDu !== '' ? mb_substr($ghiChuDayDu, 0, 500, 'UTF-8') : null,
            ':maCT'   => $maChiTietLenh
        ]);

        $stmtRemainCT = $this->conn->prepare("
            SELECT COUNT(*) FROM chitietdieuphoinhap
            WHERE maLenhDieuPhoi = :maLenh AND trangThai = 'Chờ nhập kho'
        ");
        $stmtRemainCT->execute([':maLenh' => $maLenh]);
        $trangThaiLenhMoi = ((int)$stmtRemainCT->fetchColumn() === 0) ? 'Đã nhập kho' : 'Đang nhập kho';
        $this->conn->prepare("UPDATE lenhdieuphoinhap SET trangThai = :tt WHERE maLenhDieuPhoi = :maLenh")
            ->execute([':tt' => $trangThaiLenhMoi, ':maLenh' => $maLenh]);

        // 7. Cộng tăng tồn kho trên Lô nguyên liệu & Danh mục nguyên liệu
        $tongVatLyNhap = round($slThucNhap + $slHongCachLy, 2);
        $stmtChkLenhLo = $this->conn->prepare("
            SELECT COUNT(*) FROM chitietdieuphoinhap
            WHERE maLoNL = :maLoNL AND trangThai = 'Chờ nhập kho'
        ");
        $stmtChkLenhLo->execute([':maLoNL' => $lenh['maLoNL']]);
        $conLenhChoNhap = (int)$stmtChkLenhLo->fetchColumn();

        if ($conLenhChoNhap === 0) {
            $trangThaiLoMoi = ($slThucNhap > 0 && !$isKhoLoiTarget) ? 'Đã lưu kho' : 'Khóa';
            $this->conn->prepare("
                UPDATE longuyenlieu SET soLuongTon = soLuongTon + :sl, trangThai = :ttLo WHERE maLoNL = :maLoNL
            ")->execute([
                ':sl'     => $tongVatLyNhap,
                ':ttLo'   => $trangThaiLoMoi,
                ':maLoNL' => $lenh['maLoNL']
            ]);
        } else {
            $this->conn->prepare("
                UPDATE longuyenlieu SET soLuongTon = soLuongTon + :sl WHERE maLoNL = :maLoNL
            ")->execute([
                ':sl'     => $tongVatLyNhap,
                ':maLoNL' => $lenh['maLoNL']
            ]);
        }

        if ($slThucNhap > 0 && !$isKhoLoiTarget) {
            $this->conn->prepare("
                UPDATE nguyenlieu SET soLuongTon = soLuongTon + :sl WHERE maNL = :maNL
            ")->execute([
                ':sl'   => $slThucNhap,
                ':maNL' => $lenh['maNL']
            ]);
        }

        // 8. Cập nhật trạng thái Phiếu yêu cầu nhập
        if (!empty($lenh['maPhieuYeuCau'])) {
            $stmtChkPYC = $this->conn->prepare("
                SELECT COUNT(*) FROM chitietdieuphoinhap ct
                INNER JOIN lenhdieuphoinhap l ON ct.maLenhDieuPhoi = l.maLenhDieuPhoi
                WHERE l.maPhieuYeuCau = :maPYC AND ct.trangThai = 'Chờ nhập kho'
            ");
            $stmtChkPYC->execute([':maPYC' => $lenh['maPhieuYeuCau']]);
            if ((int)$stmtChkPYC->fetchColumn() === 0) {
                $this->conn->prepare("UPDATE phieuyeucaunhap SET trangThai = 'Hoàn tất' WHERE maPhieuYeuCau = :maPYC")
                    ->execute([':maPYC' => $lenh['maPhieuYeuCau']]);
            }
        }

        return [
            'maChiTietLenh'    => $maChiTietLenh,
            'maKhoTiepNhan'    => $lenh['maKhoTiepNhan'] ?? null,
            'maLoNL'           => $lenh['maLoNL'],
            'maPNK'            => $maPNK,
            'slThucNhap'       => $slThucNhap,
            'soLuongChenhLech' => $soLuongChenhLech,
            'lyDoChenhLech'    => $soLuongChenhLech > 0 ? mb_substr($lyDoChenhLech, 0, 255, 'UTF-8') : null,
            'ghiChu'           => $ghiChuDayDu !== '' ? mb_substr($ghiChuDayDu, 0, 500, 'UTF-8') : null,
            'donViTinh'        => $lenh['donViTinh'],
            'chiTietKe'        => $chiTietKeOut,
            'updatedShelves'   => $updatedShelves,
            'viTriCachLy'      => $viTriCachLy,
            'slHong'           => $slHongCachLy
        ];
    }

    /**
     * Xác nhận lập Phiếu nhập nguyên liệu (Đa kệ) & cập nhật tồn kho thời gian thực (UC 1.4)
     */
    public function luuPhieuNhapKho($maLenh, array $phanBoKe, $slThucNhap, $slHongCachLy, $lyDoChenhLech, $ghiChu, $nguoiLap, $maChiTietLenh = '') {
        if ($nguoiLap === '') {
            throw new Exception("Phiên đăng nhập không hợp lệ. Vui lòng đăng nhập lại.");
        }
        if ($maLenh === '' && $maChiTietLenh === '') {
            throw new Exception("Vui lòng chọn lệnh điều phối nhập nguyên liệu.");
        }

        try {
            $this->conn->beginTransaction();
            $res = $this->processSingleDetailNL($maChiTietLenh, $maLenh, $phanBoKe, $slThucNhap, $slHongCachLy, $lyDoChenhLech, $ghiChu, $nguoiLap);
            $this->conn->commit();

            return array_merge([
                'success' => true,
                'message' => "Lập phiếu nhập kho nguyên liệu {$res['maPNK']} thành công!"
            ], $res);
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Lưu đồng loạt nhiều lô nguyên liệu thuộc cùng 1 Lệnh điều phối (Batch 1 nút xác nhận - 1 Transaction)
     */
    public function luuPhieuNhapKhoBatch($maLenh, array $items, $nguoiLap) {
        if ($nguoiLap === '') {
            throw new Exception("Phiên đăng nhập không hợp lệ. Vui lòng đăng nhập lại.");
        }
        if (empty($items)) {
            throw new Exception("Danh sách lô nguyên liệu cần nhập không được để trống.");
        }

        try {
            $this->conn->beginTransaction();

            // Sinh DUY NHẤT 1 mã Phiếu Nhập Kho cho toàn bộ các lô trong cùng 1 lần nhập vào kho
            $prefixPNK   = 'PNK_' . date('Ymd') . '_';
            $sharedMaPNK = $this->generateNextCode('phieunhapkho', 'maPNK', $prefixPNK, 3);
            $this->conn->prepare("
                INSERT INTO phieunhapkho (
                    maPNK, maLenhDieuPhoi, maKho, ngayNhapThucTe, nguoiLap,
                    slThucNhap, soLuongChenhLech, lyDoChenhLech, ghiChu, trangThai
                ) VALUES (
                    :maPNK, :maLenh, NULL, NOW(), :nguoiLap,
                    0, 0, NULL, NULL, 'Hoàn tất'
                )
            ")->execute([
                ':maPNK'    => $sharedMaPNK,
                ':maLenh'   => $maLenh,
                ':nguoiLap' => $nguoiLap
            ]);

            $results = [];
            $shelfMap = [];
            $tongThuc = 0.0;
            $tongLech = 0.0;
            $maKhoChung = null;
            $lyDoList = [];
            $ghiChuList = [];

            foreach ($items as $it) {
                $res = $this->processSingleDetailNL(
                    trim((string)($it['maChiTietLenh'] ?? '')),
                    $maLenh,
                    $it['phanBoKe'] ?? [],
                    $it['slThucNhap'] ?? 0,
                    $it['slHongCachLy'] ?? 0,
                    $it['lyDoChenhLech'] ?? '',
                    $it['ghiChu'] ?? '',
                    $nguoiLap,
                    $sharedMaPNK
                );
                $results[] = $res;
                $tongThuc = round($tongThuc + (float)$res['slThucNhap'], 2);
                $tongLech = round($tongLech + (float)$res['soLuongChenhLech'], 2);
                if ($maKhoChung === null && !empty($res['maKhoTiepNhan'])) {
                    $maKhoChung = $res['maKhoTiepNhan'];
                }
                if (!empty($res['lyDoChenhLech'])) {
                    $lyDoList[] = $res['maLoNL'] . ': ' . $res['lyDoChenhLech'];
                }
                if (!empty($res['ghiChu'])) {
                    $ghiChuList[] = $res['maLoNL'] . ': ' . $res['ghiChu'];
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
                ':lyDo'   => !empty($lyDoList) ? mb_substr(implode('; ', $lyDoList), 0, 255, 'UTF-8') : null,
                ':ghiChu' => !empty($ghiChuList) ? mb_substr(implode('; ', $ghiChuList), 0, 500, 'UTF-8') : null,
                ':maPNK'  => $sharedMaPNK
            ]);

            $this->conn->commit();

            return [
                'success'        => true,
                'message'        => 'Đã lập thành công phiếu nhập kho ' . $sharedMaPNK . ' (' . count($results) . ' lô nguyên liệu)!',
                'maPNK'          => $sharedMaPNK,
                'dsMaPNK'        => [$sharedMaPNK],
                'results'        => $results,
                'updatedShelves' => array_values($shelfMap)
            ];
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }
}