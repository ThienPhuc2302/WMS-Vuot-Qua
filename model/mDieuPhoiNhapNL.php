<?php
class mDieuPhoiNhapNL {
    private $conn;

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
        if (!$this->conn) {
            throw new Exception("Lỗi kết nối CSDL.");
        }
        $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    }

    private function getTableColumns($tableName) {
        return $this->conn->query("SHOW COLUMNS FROM `{$tableName}`")->fetchAll(PDO::FETCH_COLUMN);
    }

    private function resolveColumn($tableName, array $candidates, $fallback = null) {
        $cols = $this->getTableColumns($tableName);
        foreach ($candidates as $col) {
            if (in_array($col, $cols, true)) {
                return $col;
            }
        }
        return $fallback;
    }

    /**
     * Lấy danh sách Phiếu yêu cầu nhập nguyên liệu (kèm mảng dsLo)
     */
    public function getDanhSachPhieuChoDieuPhoi() {
        $colCtItem = $this->resolveColumn('chitietyeucaunhap', ['maNL', 'maMatHang'], 'maNL');
        $colCtLo   = $this->resolveColumn('chitietyeucaunhap', ['maLo', 'maLoNL'], 'maLo');
        $ldpCols   = $this->getTableColumns('lenhdieuphoinhap');
        $colLdpLo  = in_array('maLoNL', $ldpCols, true) ? 'maLoNL' : 'maLo';

        $sql = "
            SELECT 
                lnl.maLoNL,
                lnl.maNL,
                nl.tenNL,
                nl.donViTinh,
                nl.loaiKhoBaoQuan,
                nl.nhietDoTieuChuan,
                nl.doAmTieuChuan,
                lnl.maNCC,
                ncc.tenNCC,
                lnl.ngaySanXuat,
                lnl.hanSuDung,
                lnl.soLuongLo,
                lnl.trangThaiKiemDinh,
                lnl.trangThai AS trangThaiLo,
                COALESCE(ct.maPhieuYeuCau, ctFallback.maPhieuYeuCau) AS maPhieuYeuCau,
                COALESCE(ct.soLuongYeuCau, ctFallback.soLuongYeuCau, lnl.soLuongLo) AS soLuongYeuCau,
                COALESCE(ct.quyCachDongGoi, ctFallback.quyCachDongGoi) AS quyCachDongGoi,
                COALESCE(pycn.maChungTuGoc, pycnFb.maChungTuGoc) AS maChungTuGoc,
                COALESCE(pycn.ngayYeuCau, pycnFb.ngayYeuCau) AS ngayYeuCau,
                COALESCE(pycn.ngayGiaoDuKien, pycnFb.ngayGiaoDuKien) AS ngayGiaoDuKien,
                COALESCE(pycn.nguoiYeuCau, pycnFb.nguoiYeuCau) AS nguoiYeuCau,
                COALESCE(pycn.loaiYeuCau, pycnFb.loaiYeuCau) AS loaiYeuCau,
                COALESCE(pycn.trangThai, pycnFb.trangThai) AS trangThaiPhieu,
                (
                    SELECT MAX(bb.maBienBan)
                    FROM bienbankiemdinh bb
                    WHERE bb.maLoNL = lnl.maLoNL
                ) AS maBienBan
            FROM longuyenlieu lnl
            INNER JOIN nguyenlieu nl ON lnl.maNL = nl.maNL
            LEFT JOIN nhacungcap ncc ON lnl.maNCC = ncc.maNCC
            LEFT JOIN chitietyeucaunhap ct 
                ON ct.{$colCtLo} = lnl.maLoNL AND ct.{$colCtItem} = lnl.maNL
            LEFT JOIN phieuyeucaunhap pycn 
                ON ct.maPhieuYeuCau = pycn.maPhieuYeuCau
            LEFT JOIN chitietyeucaunhap ctFallback 
                ON ct.maChiTiet IS NULL 
               AND lnl.trangThai = 'Chờ điều phối'
               AND ctFallback.maChiTiet = (
                   SELECT c2.maChiTiet
                   FROM chitietyeucaunhap c2
                   INNER JOIN phieuyeucaunhap p2 ON c2.maPhieuYeuCau = p2.maPhieuYeuCau
                   WHERE c2.{$colCtItem} = lnl.maNL
                     AND (c2.{$colCtLo} IS NULL OR c2.{$colCtLo} = '')
                     AND (p2.maNCC = lnl.maNCC OR p2.maNCC IS NULL)
                     AND p2.trangThai <> 'Đã hủy'
                   ORDER BY p2.ngayYeuCau DESC, c2.maChiTiet ASC
                   LIMIT 1
               )
            LEFT JOIN phieuyeucaunhap pycnFb 
                ON ctFallback.maPhieuYeuCau = pycnFb.maPhieuYeuCau
            WHERE (
                    lnl.trangThai IN ('Chờ điều phối', 'Chờ nhập kho', 'Đã lưu kho', 'Hoàn tất nhập kho')
                    OR (lnl.trangThai = 'Khóa' AND lnl.trangThaiKiemDinh = 'Không đạt')
                  )
              AND COALESCE(pycn.trangThai, pycnFb.trangThai, '') <> 'Đã hủy'
            ORDER BY 
                (lnl.trangThai IN ('Chờ điều phối', 'Khóa') AND lnl.trangThaiKiemDinh IN ('Đạt', 'Không đạt')) DESC,
                COALESCE(pycn.ngayYeuCau, pycnFb.ngayYeuCau, lnl.ngaySanXuat) DESC,
                lnl.hanSuDung ASC,
                lnl.maLoNL ASC
        ";
        $rows = $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);

        $sqlLdp = "
            SELECT 
                ldp.maLenhDieuPhoi,
                ctdp.maChiTiet AS maChiTietLenh,
                ldp.maPhieuYeuCau,
                ctdp.maLoNL,
                ctdp.maKhoTiepNhan,
                k.tenKho,
                (SELECT GROUP_CONCAT(DISTINCT nv_k.hoTen ORDER BY nv_k.hoTen SEPARATOR ', ') FROM nhanvien nv_k WHERE nv_k.maKho = k.maKho) AS nguoiPhuTrachKho,
                ctdp.soLuongPhanBo,
                ldp.lyDoGiaiTrinh,
                ctdp.trangThai
            FROM chitietdieuphoinhap ctdp
            INNER JOIN lenhdieuphoinhap ldp ON ctdp.maLenhDieuPhoi = ldp.maLenhDieuPhoi
            LEFT JOIN kho k ON ctdp.maKhoTiepNhan = k.maKho
            WHERE ctdp.maLoNL IS NOT NULL
              AND ctdp.trangThai <> 'Đã hủy'
              AND ldp.trangThai <> 'Đã hủy'
            ORDER BY ldp.maLenhDieuPhoi ASC, ctdp.maChiTiet ASC
        ";
        $ldpByPhieuLo = [];
        $ldpByLo = [];
        foreach ($this->conn->query($sqlLdp)->fetchAll(PDO::FETCH_ASSOC) as $ldp) {
            $ldpByPhieuLo[$ldp['maPhieuYeuCau']][$ldp['maLoNL']][] = $ldp;
            $ldpByLo[$ldp['maLoNL']][] = $ldp;
        }

        $grouped = [];
        foreach ($rows as $r) {
            $maPhieu = !empty($r['maPhieuYeuCau']) ? $r['maPhieuYeuCau'] : ('PYC-' . $r['maLoNL']);

            $chungTuGoc = !empty($r['maChungTuGoc'])
                ? $r['maChungTuGoc']
                : (!empty($r['maBienBan']) ? $r['maBienBan'] : ('CT-' . $r['maLoNL']));
            $ngayYeuCau = !empty($r['ngayYeuCau']) ? $r['ngayYeuCau'] : ($r['ngaySanXuat'] ?? date('Y-m-d'));
            $ngayGiaoDK = !empty($r['ngayGiaoDuKien']) ? $r['ngayGiaoDuKien'] : $ngayYeuCau;

            $isChoDieuPhoi = ($r['trangThaiLo'] === 'Chờ điều phối' || ($r['trangThaiLo'] === 'Khóa' && $r['trangThaiKiemDinh'] === 'Không đạt'));
            $defaultStatus = $isChoDieuPhoi
                ? ($r['trangThaiKiemDinh'] === 'Không đạt' ? 'Đã kiểm định - Không đạt' : 'Đã kiểm định - Đạt')
                : 'Đã điều phối';

            if (!isset($grouped[$maPhieu])) {
                $grouped[$maPhieu] = [
                    'maPhieuYeuCau'   => $maPhieu,
                    'isVirtualPhieu'  => empty($r['maPhieuYeuCau']),
                    'maChungTuGoc'    => $chungTuGoc,
                    'tenNCC'          => $r['tenNCC'] ?? 'Không xác định',
                    'ngayYeuCau'      => $ngayYeuCau,
                    'ngayGiaoDuKien'  => $ngayGiaoDK,
                    'nguoiYeuCau'     => $r['nguoiYeuCau'] ?? 'Bộ phận Mua hàng / QC',
                    'loaiYeuCau'      => $r['loaiYeuCau'] ?? 'Nhập mới từ NCC',
                    'trangThai'       => $r['trangThaiPhieu'] ?? $defaultStatus,
                    'lyDoGiaiTrinh'   => '',
                    'tongSoLo'        => 0,
                    'soLoDaKiemDinh'  => 0,
                    'soLoChoDieuPhoi' => 0,
                    'dsLo'            => []
                ];
            }

            $phanBoSaved = !empty($r['maPhieuYeuCau'])
                ? ($ldpByPhieuLo[$r['maPhieuYeuCau']][$r['maLoNL']] ?? [])
                : ($ldpByLo[$r['maLoNL']] ?? []);
            if (!empty($phanBoSaved)) {
                foreach ($phanBoSaved as $pb) {
                    if ($grouped[$maPhieu]['lyDoGiaiTrinh'] === '' && !empty($pb['lyDoGiaiTrinh'])) {
                        $grouped[$maPhieu]['lyDoGiaiTrinh'] = $pb['lyDoGiaiTrinh'];
                    }
                }
            }

            $grouped[$maPhieu]['tongSoLo']++;
            if (in_array($r['trangThaiKiemDinh'], ['Đạt', 'Không đạt'], true)) {
                $grouped[$maPhieu]['soLoDaKiemDinh']++;
            }
            if ($isChoDieuPhoi && in_array($r['trangThaiKiemDinh'], ['Đạt', 'Không đạt'], true)) {
                $grouped[$maPhieu]['soLoChoDieuPhoi']++;
            }

            $grouped[$maPhieu]['dsLo'][] = [
                'maLoNL'            => $r['maLoNL'],
                'maNL'              => $r['maNL'],
                'tenNL'             => $r['tenNL'],
                'donViTinh'         => $r['donViTinh'],
                'loaiKhoBaoQuan'    => $r['loaiKhoBaoQuan'],
                'nhietDoTieuChuan'  => $r['nhietDoTieuChuan'],
                'doAmTieuChuan'     => $r['doAmTieuChuan'],
                'tenNCC'            => $r['tenNCC'] ?? '-',
                'ngaySanXuat'       => $r['ngaySanXuat'],
                'hanSuDung'         => $r['hanSuDung'],
                'soLuongLo'         => (float)$r['soLuongLo'],
                'soLuongYeuCau'     => (float)$r['soLuongYeuCau'],
                'quyCachDongGoi'    => $r['quyCachDongGoi'] ?? '',
                'trangThaiKiemDinh' => $r['trangThaiKiemDinh'],
                'trangThai'         => $r['trangThaiLo'],
                'maBienBan'         => $r['maBienBan'] ?? '',
                'phanBoSaved'       => $phanBoSaved
            ];
        }

        $result = [];
        foreach ($grouped as $phieu) {
            if ($phieu['soLoChoDieuPhoi'] > 0) {
                if (in_array($phieu['trangThai'], ['Chờ xác nhận', 'Chờ kiểm định'], true)) {
                    $hasFail = false;
                    foreach ($phieu['dsLo'] as $lo) {
                        if ($lo['trangThaiKiemDinh'] === 'Không đạt') {
                            $hasFail = true;
                            break;
                        }
                    }
                    $phieu['trangThai'] = $hasFail ? 'Đã kiểm định - Không đạt' : 'Đã kiểm định - Đạt';
                } elseif (in_array($phieu['trangThai'], ['Đã điều phối', 'Hoàn tất'], true)) {
                    $phieu['trangThai'] = 'Đang điều phối';
                }
                $result[] = $phieu;
            } elseif (!empty($phieu['dsLo'])) {
                $hasDispatched = false;
                foreach ($phieu['dsLo'] as $lo) {
                    if (!empty($lo['phanBoSaved']) || in_array($lo['trangThai'], ['Chờ nhập kho', 'Đã lưu kho', 'Hoàn tất nhập kho'], true)) {
                        $hasDispatched = true;
                        break;
                    }
                }
                if ($hasDispatched) {
                    $phieu['trangThai'] = 'Đã điều phối';
                    $result[] = $phieu;
                }
            }
        }

        return $result;
    }

    /**
     * Kiểm tra kho có tương thích điều kiện bảo quản nguyên liệu không
     */
    public function isKhoTuongThich(array $kho, $loaiKhoBaoQuan, $qcStatus = 'Đạt') {
        if (($kho['trangThai'] ?? '') !== 'Hoạt động') {
            return false;
        }
        if ($qcStatus === 'Không đạt') {
            return ($kho['loaiKho'] ?? '') === 'Kho Hàng lỗi';
        }
        if (($kho['loaiKho'] ?? '') !== 'Kho NVL') {
            return false;
        }

        $dk = mb_strtolower((string)($kho['dieuKienBaoQuan'] ?? ''), 'UTF-8');
        $yc = mb_strtolower(trim((string)$loaiKhoBaoQuan), 'UTF-8');

        if ($yc === 'kho khô') {
            return mb_strpos($dk, 'khô') !== false;
        }
        if ($yc === 'kho lạnh') {
            return mb_strpos($dk, 'lạnh') !== false;
        }
        if ($yc === 'kho mát') {
            return mb_strpos($dk, 'mát') !== false;
        }
        return false;
    }

    /**
     * Lấy danh sách Kho tiếp nhận đang hoạt động ('Kho NVL' & 'Kho Hàng lỗi')
     * Kèm sức chứa còn trống dự kiến = sucChuaToiDa - sucChuaHienTai - SUM(lenhdieuphoinhap.soLuongPhanBo WHERE trangThai = 'Chờ nhập kho')
     */
    public function getDanhSachKhoHoatDong() {
        $sql = "
            SELECT 
                k.maKho,
                k.tenKho,
                k.loaiKho,
                k.dieuKienBaoQuan,
                k.diaChi,
                k.sucChuaToiDa,
                k.sucChuaHienTai,
                COALESCE(pending.slChoNhap, 0) AS sucChuaChoNhap,
                GREATEST(0, k.sucChuaToiDa - k.sucChuaHienTai - COALESCE(pending.slChoNhap, 0)) AS sucChuaConLai,
                (SELECT GROUP_CONCAT(DISTINCT nv_k.hoTen ORDER BY nv_k.hoTen SEPARATOR ', ') FROM nhanvien nv_k WHERE nv_k.maKho = k.maKho) AS nguoiPhuTrachKho,
                k.trangThai
            FROM kho k
            LEFT JOIN (
                SELECT maKhoTiepNhan, COALESCE(SUM(soLuongPhanBo), 0) AS slChoNhap
                FROM chitietdieuphoinhap
                WHERE trangThai = 'Chờ nhập kho'
                GROUP BY maKhoTiepNhan
            ) pending ON pending.maKhoTiepNhan = k.maKho
            WHERE k.trangThai = 'Hoạt động'
              AND k.loaiKho IN ('Kho NVL', 'Kho Hàng lỗi')
            ORDER BY FIELD(k.loaiKho, 'Kho NVL', 'Kho Hàng lỗi'), k.maKho ASC
        ";
        $rows = $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['sucChuaToiDa']   = (int)$row['sucChuaToiDa'];
            $row['sucChuaHienTai'] = (int)$row['sucChuaHienTai'];
            $row['sucChuaChoNhap'] = (float)$row['sucChuaChoNhap'];
            $row['sucChuaConLai']  = (float)$row['sucChuaConLai'];
        }
        unset($row);
        return $rows;
    }

    /**
     * Lấy toàn bộ danh sách Lệnh điều phối nhập nguyên liệu để phục vụ Tab 2 + Phân trang
     */
    public function getDanhSachLenhDieuPhoiNL() {
        $sql = "
            SELECT 
                ldp.maLenhDieuPhoi,
                ctdp.maChiTiet AS maChiTietLenh,
                ldp.maPhieuYeuCau,
                ctdp.maLoNL,
                nl.maNL,
                nl.tenNL,
                nl.donViTinh,
                ctdp.maKhoTiepNhan,
                k.tenKho,
                (SELECT GROUP_CONCAT(DISTINCT nv_k.hoTen ORDER BY nv_k.hoTen SEPARATOR ', ') FROM nhanvien nv_k WHERE nv_k.maKho = k.maKho) AS nguoiPhuTrachKho,
                ctdp.soLuongPhanBo,
                ldp.ngayDieuPhoi,
                nv.hoTen AS tenNguoiDieuPhoi,
                ldp.lyDoGiaiTrinh,
                ctdp.trangThai,
                ldp.trangThai AS trangThaiLenh
            FROM chitietdieuphoinhap ctdp
            INNER JOIN lenhdieuphoinhap ldp ON ctdp.maLenhDieuPhoi = ldp.maLenhDieuPhoi
            INNER JOIN longuyenlieu lnl ON ctdp.maLoNL = lnl.maLoNL
            INNER JOIN nguyenlieu nl ON lnl.maNL = nl.maNL
            LEFT JOIN kho k ON ctdp.maKhoTiepNhan = k.maKho
            LEFT JOIN nhanvien nv ON ldp.nguoiDieuPhoi = nv.maNV
            WHERE ctdp.maLoNL IS NOT NULL
            ORDER BY ldp.ngayDieuPhoi DESC, ldp.maLenhDieuPhoi DESC, ctdp.maChiTiet ASC
        ";
        return $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Sinh mã tự tăng an toàn theo số nguyên lớn nhất + kiểm tra trùng PK trong transaction
     */
    private function generateUniqueSequentialCode($table, $pkColumn, $prefix, $padLength = 3) {
        $regex = '^' . preg_quote($prefix, '/') . '[0-9]+$';
        $stmtMax = $this->conn->prepare("
            SELECT COALESCE(MAX(CAST(SUBSTRING({$pkColumn}, :startPos) AS UNSIGNED)), 0)
            FROM {$table}
            WHERE {$pkColumn} REGEXP :regex
            FOR UPDATE
        ");
        $stmtMax->execute([
            ':startPos' => strlen($prefix) + 1,
            ':regex'    => $regex
        ]);
        $seq = (int)$stmtMax->fetchColumn() + 1;

        $stmtCheck = $this->conn->prepare("SELECT 1 FROM {$table} WHERE {$pkColumn} = :code LIMIT 1 FOR UPDATE");
        while (true) {
            $candidate = $prefix . str_pad((string)$seq, $padLength, '0', STR_PAD_LEFT);
            $stmtCheck->execute([':code' => $candidate]);
            if ($stmtCheck->fetchColumn() === false) {
                return $candidate;
            }
            $seq++;
        }
    }

    /**
     * Tìm hoặc tạo Phiếu yêu cầu nhập cho lô nguyên liệu (chống trùng khóa chính PYCN_...)
     */
    private function resolveOrCreatePhieuYeuCauNhap(array $lo, $nguoiDieuPhoi) {
        $colCtItem = $this->resolveColumn('chitietyeucaunhap', ['maNL', 'maMatHang'], 'maNL');
        $colCtLo   = $this->resolveColumn('chitietyeucaunhap', ['maLo', 'maLoNL'], 'maLo');

        $stmtPYC = $this->conn->prepare("
            SELECT maPhieuYeuCau FROM chitietyeucaunhap
            WHERE {$colCtLo} = :maLoNL AND {$colCtItem} = :maNL
            LIMIT 1
            FOR UPDATE
        ");
        $stmtPYC->execute([':maLoNL' => $lo['maLoNL'], ':maNL' => $lo['maNL']]);
        $existingPYC = $stmtPYC->fetchColumn();
        if ($existingPYC !== false && $existingPYC !== '') {
            return $existingPYC;
        }

        $stmtUnassigned = $this->conn->prepare("
            SELECT c.maChiTiet, c.maPhieuYeuCau
            FROM chitietyeucaunhap c
            INNER JOIN phieuyeucaunhap p ON c.maPhieuYeuCau = p.maPhieuYeuCau
            WHERE c.{$colCtItem} = :maNL
              AND (c.{$colCtLo} IS NULL OR c.{$colCtLo} = '')
              AND (p.maNCC = :maNCC OR p.maNCC IS NULL OR :maNCC2 IS NULL)
              AND p.trangThai <> 'Đã hủy'
            ORDER BY p.ngayYeuCau DESC, c.maChiTiet ASC
            LIMIT 1
            FOR UPDATE
        ");
        $maNCC = !empty($lo['maNCC']) ? $lo['maNCC'] : null;
        $stmtUnassigned->execute([
            ':maNL'   => $lo['maNL'],
            ':maNCC'  => $maNCC,
            ':maNCC2' => $maNCC
        ]);
        $unassignedRow = $stmtUnassigned->fetch(PDO::FETCH_ASSOC);
        if ($unassignedRow && !empty($unassignedRow['maPhieuYeuCau'])) {
            $stmtBindLo = $this->conn->prepare("
                UPDATE chitietyeucaunhap
                SET {$colCtLo} = :maLoNL, trangThai = 'Đã điều phối'
                WHERE maChiTiet = :maChiTiet
            ");
            $stmtBindLo->execute([
                ':maLoNL'    => $lo['maLoNL'],
                ':maChiTiet' => $unassignedRow['maChiTiet']
            ]);
            return $unassignedRow['maPhieuYeuCau'];
        }

        $stmtTenQLK = $this->conn->prepare("SELECT hoTen FROM nhanvien WHERE maNV = :maNV LIMIT 1");
        $stmtTenQLK->execute([':maNV' => $nguoiDieuPhoi]);
        $tenNguoiYC = $stmtTenQLK->fetchColumn() ?: $nguoiDieuPhoi;

        $today = date('Ymd');
        $maPYC = $this->generateUniqueSequentialCode('phieuyeucaunhap', 'maPhieuYeuCau', "PYCN_{$today}_", 3);

        $stmtInsPYC = $this->conn->prepare("
            INSERT INTO phieuyeucaunhap (
                maPhieuYeuCau, ngayYeuCau, ngayGiaoDuKien, nguoiYeuCau,
                loaiYeuCau, maNCC, maKeHoach, maChungTuGoc, trangThai
            ) VALUES (
                :maPYC, CURDATE(), CURDATE(), :nguoiYC,
                'Nhập mới từ NCC', :maNCC, NULL, :chungTu, 'Đã điều phối'
            )
        ");
        $stmtInsPYC->execute([
            ':maPYC'   => $maPYC,
            ':nguoiYC' => $tenNguoiYC,
            ':maNCC'   => $maNCC,
            ':chungTu' => 'CT-' . $lo['maLoNL']
        ]);

        $maCT = $this->generateUniqueSequentialCode('chitietyeucaunhap', 'maChiTiet', 'CTYCN', 6);

        $stmtInsCT = $this->conn->prepare("
            INSERT INTO chitietyeucaunhap (
                maChiTiet, maPhieuYeuCau, {$colCtItem}, soLuongYeuCau, donViTinh, {$colCtLo}, trangThai
            ) VALUES (
                :maCT, :maPYC, :maNL, :sl, :dvt, :maLo, 'Đã điều phối'
            )
        ");
        $stmtInsCT->execute([
            ':maCT'  => $maCT,
            ':maPYC' => $maPYC,
            ':maNL'  => $lo['maNL'],
            ':sl'    => $lo['soLuongLo'],
            ':dvt'   => $lo['donViTinh'],
            ':maLo'  => $lo['maLoNL']
        ]);

        return $maPYC;
    }

    /**
     * Xác nhận lưu Lệnh điều phối nhập nguyên liệu
     */
    public function luuDieuPhoiNhapNL(array $dsPhanBoTheoLo, $nguoiDieuPhoi, $lyDoGiaiTrinh = '') {
        if ($nguoiDieuPhoi === '') {
            throw new Exception("Phiên đăng nhập không hợp lệ, không xác định được Quản lý kho.");
        }
        if (empty($dsPhanBoTheoLo)) {
            throw new Exception("Không có lô nguyên liệu nào được chọn để điều phối.");
        }

        $colCtLo = $this->resolveColumn('chitietyeucaunhap', ['maLo', 'maLoNL'], 'maLo');

        try {
            $this->conn->beginTransaction();

            $today = date('Ymd');
            $prefix = "LDPN_NL_{$today}_";

            $stmtInsertHeader = $this->conn->prepare("
                INSERT INTO lenhdieuphoinhap (
                    maLenhDieuPhoi, maPhieuYeuCau, ngayDieuPhoi, nguoiDieuPhoi, lyDoGiaiTrinh, trangThai
                ) VALUES (
                    :maLenh, :maPYC, NOW(), :nguoiDP, :giaiTrinh, 'Chờ nhập kho'
                )
            ");
            $stmtInsertDetail = $this->conn->prepare("
                INSERT INTO chitietdieuphoinhap (
                    maChiTiet, maLenhDieuPhoi, maLoNL, maLoTP, maKhoTiepNhan, soLuongPhanBo, trangThai
                ) VALUES (
                    :maChiTiet, :maLenh, :maLoNL, NULL, :maKho, :soLuong, 'Chờ nhập kho'
                )
            ");

            $stmtLo = $this->conn->prepare("
                SELECT lnl.*, nl.tenNL, nl.donViTinh, nl.loaiKhoBaoQuan
                FROM longuyenlieu lnl
                INNER JOIN nguyenlieu nl ON lnl.maNL = nl.maNL
                WHERE lnl.maLoNL = :maLoNL
                FOR UPDATE
            ");
            $stmtKho = $this->conn->prepare("SELECT * FROM kho WHERE maKho = :maKho FOR UPDATE");
            $stmtPendingKho = $this->conn->prepare("
                SELECT COALESCE(SUM(soLuongPhanBo), 0)
                FROM chitietdieuphoinhap
                WHERE maKhoTiepNhan = :maKho
                  AND trangThai = 'Chờ nhập kho'
                FOR UPDATE
            ");
            $stmtUpdLo  = $this->conn->prepare("UPDATE longuyenlieu SET trangThai = 'Chờ nhập kho' WHERE maLoNL = :maLoNL");
            $stmtUpdCT  = $this->conn->prepare("UPDATE chitietyeucaunhap SET trangThai = 'Đã điều phối' WHERE {$colCtLo} = :maLoNL");

            $headerByPYC = [];

            $tongCongDonKho = [];
            $khoCache = [];
            $createdCodes = [];
            $touchedPYC = [];
            $seenLots = [];

            foreach ($dsPhanBoTheoLo as $lotItem) {
                $maLoNL = trim((string)($lotItem['maLoNL'] ?? ''));
                $allocs = $lotItem['allocations'] ?? [];
                if ($maLoNL === '' || !is_array($allocs) || empty($allocs)) {
                    throw new Exception("Dữ liệu phân bổ lô nguyên liệu không hợp lệ.");
                }
                if (isset($seenLots[$maLoNL])) {
                    throw new Exception("Lô '{$maLoNL}' bị gửi trùng lặp trong cùng một yêu cầu điều phối.");
                }
                $seenLots[$maLoNL] = true;

                $stmtLo->execute([':maLoNL' => $maLoNL]);
                $lo = $stmtLo->fetch(PDO::FETCH_ASSOC);
                if (!$lo) {
                    throw new Exception("Không tìm thấy lô nguyên liệu '{$maLoNL}'.");
                }
                if (!in_array($lo['trangThaiKiemDinh'], ['Đạt', 'Không đạt'], true)) {
                    throw new Exception("Lô '{$maLoNL}' chưa có kết quả kiểm định QC, không thể điều phối.");
                }
                $isReadyForDispatch = ($lo['trangThai'] === 'Chờ điều phối' || ($lo['trangThai'] === 'Khóa' && $lo['trangThaiKiemDinh'] === 'Không đạt'));
                if (!$isReadyForDispatch) {
                    throw new Exception("Lô '{$maLoNL}' đang ở trạng thái '{$lo['trangThai']}', không thể điều phối lại.");
                }

                $stmtChkPhieu = $this->conn->prepare("
                    SELECT p.maPhieuYeuCau, p.trangThai
                    FROM chitietyeucaunhap c
                    INNER JOIN phieuyeucaunhap p ON c.maPhieuYeuCau = p.maPhieuYeuCau
                    WHERE c.{$colCtLo} = :maLoNL
                    LIMIT 1
                ");
                $stmtChkPhieu->execute([':maLoNL' => $maLoNL]);
                $phieuLienKet = $stmtChkPhieu->fetch(PDO::FETCH_ASSOC);
                if ($phieuLienKet && $phieuLienKet['trangThai'] === 'Đã hủy') {
                    throw new Exception("Phiếu yêu cầu nhập '{$phieuLienKet['maPhieuYeuCau']}' đã bị hủy, không thể điều phối.");
                }

                $soLuongLo = round((float)$lo['soLuongLo'], 2);
                $gomTheoKho = [];
                $tongPhanBoLo = 0.0;

                foreach ($allocs as $a) {
                    $maKho = trim((string)($a['maKhoTiepNhan'] ?? ''));
                    $rawQty = $a['soLuongPhanBo'] ?? null;

                    if ($maKho === '' || !is_numeric($rawQty)) {
                        throw new Exception("Vui lòng chọn đầy đủ kho tiếp nhận và nhập số lượng phân bổ hợp lệ cho lô '{$maLoNL}'.");
                    }

                    $sl = round((float)$rawQty, 2);

                    if ($sl <= 0) {
                        throw new Exception("Lô '{$maLoNL}': Số lượng phân bổ phải lớn hơn 0 (không được nhập số âm hoặc bằng 0).");
                    }

                    if ($sl > $soLuongLo + 0.001) {
                        throw new Exception(
                            "Lô '{$maLoNL}': Số lượng phân bổ (" . number_format($sl, 2, ',', '.') . " {$lo['donViTinh']}) " .
                            "không được vượt quá tổng số lượng của lô (" . number_format($soLuongLo, 2, ',', '.') . " {$lo['donViTinh']})."
                        );
                    }

                    if (isset($gomTheoKho[$maKho])) {
                        throw new Exception("Lô '{$maLoNL}' không được chọn trùng cùng một kho '{$maKho}' trên nhiều dòng tách.");
                    }
                    $gomTheoKho[$maKho] = $sl;
                    $tongPhanBoLo = round($tongPhanBoLo + $sl, 2);
                }

                if ($tongPhanBoLo > $soLuongLo + 0.001) {
                    throw new Exception(
                        "Lô '{$maLoNL}': Tổng lượng phân bổ (" . number_format($tongPhanBoLo, 2, ',', '.') . " {$lo['donViTinh']}) " .
                        "vượt quá tổng số lượng của lô (" . number_format($soLuongLo, 2, ',', '.') . " {$lo['donViTinh']})."
                    );
                }
                if (abs($tongPhanBoLo - $soLuongLo) > 0.001) {
                    throw new Exception(
                        "Lô '{$maLoNL}': Tổng lượng phân bổ (" . number_format($tongPhanBoLo, 2, ',', '.') . " {$lo['donViTinh']}) " .
                        "không khớp số lượng lô (" . number_format($soLuongLo, 2, ',', '.') . " {$lo['donViTinh']})."
                    );
                }

                foreach ($gomTheoKho as $maKho => $sl) {
                    if (!isset($khoCache[$maKho])) {
                        $stmtKho->execute([':maKho' => $maKho]);
                        $khoRow = $stmtKho->fetch(PDO::FETCH_ASSOC);
                        if (!$khoRow) {
                            throw new Exception("Kho tiếp nhận '{$maKho}' không tồn tại.");
                        }
                        $stmtPendingKho->execute([':maKho' => $maKho]);
                        $khoRow['slChoNhap'] = (float)$stmtPendingKho->fetchColumn();
                        $khoCache[$maKho] = $khoRow;
                    }
                    $kho = $khoCache[$maKho];

                    if (!$this->isKhoTuongThich($kho, $lo['loaiKhoBaoQuan'], $lo['trangThaiKiemDinh'])) {
                        if ($lo['trangThaiKiemDinh'] === 'Không đạt') {
                            throw new Exception("Lô '{$maLoNL}' không đạt chuẩn QC bắt buộc phải điều phối về Kho Hàng lỗi.");
                        }
                        throw new Exception(
                            "Kho được chọn ({$kho['tenKho']} - {$kho['dieuKienBaoQuan']}) không phù hợp với điều kiện bảo quản bắt buộc " .
                            "({$lo['loaiKhoBaoQuan']}) của nguyên liệu {$lo['tenNL']}."
                        );
                    }

                    $daCapTrongPhien = $tongCongDonKho[$maKho] ?? 0.0;
                    $slChoNhap = (float)($kho['slChoNhap'] ?? 0.0);
                    $sucChuaConLai = (float)$kho['sucChuaToiDa'] - (float)$kho['sucChuaHienTai'] - $slChoNhap - $daCapTrongPhien;
                    if ($sucChuaConLai + 0.001 < $sl) {
                        throw new Exception(
                            "Sức chứa còn lại của {$kho['tenKho']} (" . number_format(max(0, $sucChuaConLai), 2, ',', '.') . ") " .
                            "không đủ cho số lượng " . number_format($sl, 2, ',', '.') . ". Vui lòng chọn kho khác hoặc tách lượng nhập."
                        );
                    }
                    $tongCongDonKho[$maKho] = round($daCapTrongPhien + $sl, 2);
                }

                $isTachKho = count($gomTheoKho) > 1;
                $isChuyenKhoLoi = ($lo['trangThaiKiemDinh'] === 'Không đạt');
                if (!$isChuyenKhoLoi) {
                    foreach (array_keys($gomTheoKho) as $mk) {
                        if (($khoCache[$mk]['loaiKho'] ?? '') === 'Kho Hàng lỗi') {
                            $isChuyenKhoLoi = true;
                            break;
                        }
                    }
                }
                if (($isTachKho || $isChuyenKhoLoi) && trim((string)$lyDoGiaiTrinh) === '') {
                    $lyDoBatBuoc = $isTachKho
                        ? "tách lô '{$maLoNL}' ra nhiều kho"
                        : "chuyển lô '{$maLoNL}' về Kho Hàng Lỗi";
                    throw new Exception("Bắt buộc nhập Lý do giải trình khi {$lyDoBatBuoc}.");
                }

                $maPYC = $this->resolveOrCreatePhieuYeuCauNhap($lo, $nguoiDieuPhoi);
                $touchedPYC[$maPYC] = true;

                // 1 Phiếu yêu cầu nhập (đa lô / đa kho) dùng chung 1 Mã Lệnh Điều Phối duy nhất
                if (!isset($headerByPYC[$maPYC])) {
                    $maLenh = $this->generateUniqueSequentialCode('lenhdieuphoinhap', 'maLenhDieuPhoi', $prefix, 3);
                    $noteParts = [];
                    if ($isTachKho) {
                        $noteParts[] = "Tách kho nhập";
                    }
                    if ($lyDoGiaiTrinh !== '') {
                        $noteParts[] = $lyDoGiaiTrinh;
                    }
                    $noiDungGiaiTrinh = !empty($noteParts)
                        ? mb_substr(implode(' | ', $noteParts), 0, 255, 'UTF-8')
                        : null;

                    $stmtInsertHeader->execute([
                        ':maLenh'    => $maLenh,
                        ':maPYC'     => $maPYC,
                        ':nguoiDP'   => $nguoiDieuPhoi,
                        ':giaiTrinh' => $noiDungGiaiTrinh
                    ]);
                    $headerByPYC[$maPYC] = $maLenh;
                    $createdCodes[] = $maLenh;
                }
                $maLenh = $headerByPYC[$maPYC];

                foreach ($gomTheoKho as $maKho => $sl) {
                    $maChiTietLenh = $this->generateUniqueSequentialCode('chitietdieuphoinhap', 'maChiTiet', 'CTDPN_', 5);
                    $stmtInsertDetail->execute([
                        ':maChiTiet' => $maChiTietLenh,
                        ':maLenh'    => $maLenh,
                        ':maLoNL'    => $maLoNL,
                        ':maKho'     => $maKho,
                        ':soLuong'   => $sl
                    ]);
                }

                $stmtUpdLo->execute([':maLoNL' => $maLoNL]);
                $stmtUpdCT->execute([':maLoNL' => $maLoNL]);
            }

            $stmtChkConLai = $this->conn->prepare("
                SELECT COUNT(*) FROM chitietyeucaunhap
                WHERE maPhieuYeuCau = :maPYC AND trangThai <> 'Đã điều phối'
            ");
            $stmtUpdPYC = $this->conn->prepare("
                UPDATE phieuyeucaunhap SET trangThai = :tt
                WHERE maPhieuYeuCau = :maPYC AND trangThai NOT IN ('Hoàn tất', 'Đã hủy')
            ");
            $trangThaiPhieuSauLuu = 'Đã điều phối';
            foreach (array_keys($touchedPYC) as $maPYC) {
                $stmtChkConLai->execute([':maPYC' => $maPYC]);
                $conLai = (int)$stmtChkConLai->fetchColumn();
                $trangThaiPhieuSauLuu = ($conLai === 0) ? 'Đã điều phối' : 'Đang điều phối';
                $stmtUpdPYC->execute([':tt' => $trangThaiPhieuSauLuu, ':maPYC' => $maPYC]);
            }

            $this->conn->commit();
            return [
                'dsMaLenh'       => $createdCodes,
                'trangThaiPhieu' => $trangThaiPhieuSauLuu
            ];
        } catch (Exception $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }
}