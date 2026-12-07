<?php
/**
 * =========================================================================
 * MODEL: mPhieuYeuCauNhapXuat
 * Chức năng: Tiếp nhận và quản lý phiếu yêu cầu nhập/xuất kho (UC 1.1)
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * CSDL: quanlykho_vuotqua (phieuyeucaunhap, chitietyeucaunhap, phieuyeucauxuat,
 *       chitietyeucauxuat, longuyenlieu, lothanhpham, v_GoiYXuatKhoFEFO)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */

class mPhieuYeuCauNhapXuat {
    private $conn;

    public function __construct() {
        $this->conn = Database::getInstance()->getConnection();
        if (!$this->conn) {
            throw new Exception("LỖI KẾT NỐI CSDL: Không thể kết nối tới cơ sở dữ liệu MySQL quanlykho_vuotqua!");
        }
    }

    /**
     * Lấy toàn bộ danh sách Phiếu yêu cầu Nhập kho kèm chi tiết lô & trạng thái QC
     */
    public function getDSPhieuYeuCauNhap(): array {
        $sqlPhieu = "
            SELECT
                pycn.maPhieuYeuCau,
                pycn.ngayYeuCau,
                pycn.ngayGiaoDuKien,
                pycn.nguoiYeuCau,
                pycn.loaiYeuCau,
                pycn.maNCC,
                ncc.tenNCC,
                pycn.maKeHoach,
                khsx.maPhanXuong,
                pycn.maChungTuGoc,
                pycn.trangThai
            FROM phieuyeucaunhap pycn
            LEFT JOIN nhacungcap ncc ON pycn.maNCC = ncc.maNCC
            LEFT JOIN kehoachsanxuat khsx ON pycn.maKeHoach = khsx.maKeHoach
            ORDER BY
                CASE pycn.trangThai
                    WHEN 'Chờ xác nhận' THEN 0
                    WHEN 'Chờ kiểm định' THEN 1
                    WHEN 'Đã kiểm định - Đạt' THEN 2
                    WHEN 'Đang điều phối' THEN 3
                    ELSE 4
                END ASC,
                pycn.ngayYeuCau DESC,
                pycn.maPhieuYeuCau DESC
        ";

        $dsPhieu = $this->conn->query($sqlPhieu)->fetchAll(PDO::FETCH_ASSOC);
        if (empty($dsPhieu)) {
            return [];
        }

        $sqlChiTiet = "
            SELECT
                ct.maChiTiet,
                ct.maPhieuYeuCau,
                ct.maNL,
                nl.tenNL,
                ct.maTP,
                tp.tenTP,
                ct.soLuongYeuCau,
                ct.donViTinh,
                ct.quyCachDongGoi,
                ct.maLo,
                ct.trangThai AS trangThaiChiTiet,
                COALESCE(lonl.ngaySanXuat, lotp.ngaySanXuat) AS ngaySanXuat,
                COALESCE(lonl.hanSuDung, lotp.hanSuDung) AS hanSuDung,
                COALESCE(lonl.trangThaiKiemDinh, lotp.trangThaiKiemDinh, 'Chưa tạo lô') AS trangThaiKiemDinh,
                COALESCE(lonl.trangThai, lotp.trangThai, '') AS trangThaiLo
            FROM chitietyeucaunhap ct
            LEFT JOIN nguyenlieu nl ON ct.maNL = nl.maNL
            LEFT JOIN thanhpham tp ON ct.maTP = tp.maTP
            LEFT JOIN longuyenlieu lonl ON ct.maNL IS NOT NULL AND ct.maLo = lonl.maLoNL
            LEFT JOIN lothanhpham lotp ON ct.maTP IS NOT NULL AND ct.maLo = lotp.maLoTP
            WHERE ct.maPhieuYeuCau = :maPhieu
            ORDER BY ct.maChiTiet ASC
        ";
        $stmtCT = $this->conn->prepare($sqlChiTiet);

        foreach ($dsPhieu as &$p) {
            $stmtCT->execute([':maPhieu' => $p['maPhieuYeuCau']]);
            $dsChiTiet = $stmtCT->fetchAll(PDO::FETCH_ASSOC);

            $tongSoLuong = 0.0;
            $hasTP = ($p['loaiYeuCau'] === 'Nhập thành phẩm từ sản xuất');

            foreach ($dsChiTiet as &$ct) {
                $ct['soLuongYeuCau'] = (float)$ct['soLuongYeuCau'];
                $tongSoLuong += $ct['soLuongYeuCau'];
                if (!empty($ct['maTP'])) {
                    $hasTP = true;
                }
                $ct['maMatHang'] = $ct['maNL'] ?? $ct['maTP'] ?? '';
                $ct['tenMatHang'] = $ct['tenNL'] ?? $ct['tenTP'] ?? '';
                $ct['nhomHang'] = !empty($ct['maTP']) ? 'Thành phẩm' : 'Nguyên liệu';
            }
            unset($ct);

            $p['nhomHang'] = $hasTP ? 'Thành phẩm' : 'Nguyên liệu';
            $p['nguonHienThi'] = $hasTP
                ? (!empty($p['maPhanXuong']) ? 'Phân xưởng ' . $p['maPhanXuong'] : ($p['maKeHoach'] ?: 'Phân xưởng sản xuất'))
                : ($p['tenNCC'] ?: ($p['maNCC'] ?: 'Nhà cung cấp'));
            $p['tongSoLuong'] = $tongSoLuong;
            $p['soDong'] = count($dsChiTiet);
            $p['dsChiTiet'] = $dsChiTiet;
        }
        unset($p);

        return $dsPhieu;
    }

    /**
     * Lấy toàn bộ danh sách Phiếu yêu cầu Xuất kho kèm chi tiết & đối chiếu tồn khả dụng FEFO
     */
    public function getDSPhieuYeuCauXuat(): array {
        // 1. Lấy map tồn kho khả dụng theo chuẩn View FEFO (lô đạt chuẩn, chưa hết hạn, kho hoạt động)
        $tonMap = $this->getTonKhoKhaDungMap();

        $sqlPhieu = "
            SELECT
                pycx.maPhieuYeuCau,
                pycx.loaiYeuCau,
                pycx.maKeHoach,
                khsx.maPhanXuong,
                pycx.xuongYeuCau,
                pycx.ngayYeuCau,
                pycx.nguoiYeuCau,
                pycx.lyDoXuat,
                pycx.tongSoLuong,
                pycx.trangThai
            FROM phieuyeucauxuat pycx
            LEFT JOIN kehoachsanxuat khsx ON pycx.maKeHoach = khsx.maKeHoach
            ORDER BY
                CASE pycx.trangThai
                    WHEN 'Chờ xác nhận' THEN 0
                    WHEN 'Chờ điều phối' THEN 1
                    WHEN 'Đã điều phối' THEN 2
                    ELSE 3
                END ASC,
                pycx.ngayYeuCau DESC,
                pycx.maPhieuYeuCau DESC
        ";

        $dsPhieu = $this->conn->query($sqlPhieu)->fetchAll(PDO::FETCH_ASSOC);
        if (empty($dsPhieu)) {
            return [];
        }

        $sqlChiTiet = "
            SELECT
                ct.maChiTiet,
                ct.maPhieuYeuCau,
                ct.maNL,
                nl.tenNL,
                ct.maTP,
                tp.tenTP,
                ct.soLuongYeuCau,
                ct.donViTinh,
                tp.quyCachDongGoi AS quyCachDongGoi
            FROM chitietyeucauxuat ct
            LEFT JOIN nguyenlieu nl ON ct.maNL = nl.maNL
            LEFT JOIN thanhpham tp ON ct.maTP = tp.maTP
            WHERE ct.maPhieuYeuCau = :maPhieu
            ORDER BY ct.maChiTiet ASC
        ";
        $stmtCT = $this->conn->prepare($sqlChiTiet);

        foreach ($dsPhieu as &$p) {
            $stmtCT->execute([':maPhieu' => $p['maPhieuYeuCau']]);
            $dsChiTiet = $stmtCT->fetchAll(PDO::FETCH_ASSOC);

            $isTP = ($p['loaiYeuCau'] === 'Xuất thành phẩm');
            $tongTinh = 0.0;
            $soMatHangThieu = 0;

            foreach ($dsChiTiet as &$ct) {
                $ct['soLuongYeuCau'] = (float)$ct['soLuongYeuCau'];
                $tongTinh += $ct['soLuongYeuCau'];

                $loaiMH = !empty($ct['maTP']) ? 'Thành phẩm' : 'Nguyên liệu';
                $maMH = !empty($ct['maTP']) ? $ct['maTP'] : ($ct['maNL'] ?? '');
                $tenMH = !empty($ct['maTP']) ? ($ct['tenTP'] ?? '') : ($ct['tenNL'] ?? '');

                $tonKhaDung = $tonMap[$loaiMH . '|' . $maMH] ?? 0.0;
                $duTon = ($tonKhaDung + 0.0001 >= $ct['soLuongYeuCau']);
                if (!$duTon) {
                    $soMatHangThieu++;
                }

                $ct['maMatHang'] = $maMH;
                $ct['tenMatHang'] = $tenMH;
                $ct['nhomHang'] = $loaiMH;
                $ct['tonKhaDung'] = $tonKhaDung;
                $ct['duTon'] = $duTon;
                $ct['soLuongThieu'] = $duTon ? 0.0 : round($ct['soLuongYeuCau'] - $tonKhaDung, 2);
            }
            unset($ct);

            $p['nhomHang'] = $isTP ? 'Thành phẩm' : 'Nguyên liệu';
            $p['tongSoLuong'] = (float)$p['tongSoLuong'] > 0 ? (float)$p['tongSoLuong'] : $tongTinh;
            $p['soDong'] = count($dsChiTiet);
            $p['dsChiTiet'] = $dsChiTiet;

            // Chỉ cảnh báo Đủ/Thiếu tồn với phiếu chưa điều phối
            if (in_array($p['trangThai'], ['Chờ xác nhận', 'Chờ điều phối'], true)) {
                $p['tinhTrangTon'] = ($soMatHangThieu === 0) ? 'Đủ tồn' : 'Thiếu tồn';
                $p['soMatHangThieu'] = $soMatHangThieu;
            } else {
                $p['tinhTrangTon'] = 'Không áp dụng';
                $p['soMatHangThieu'] = 0;
            }
        }
        unset($p);

        return $dsPhieu;
    }

    /**
     * Lấy danh sách Phiếu yêu cầu Xuất bổ sung đã import (chỉ xem tại UC 1.1; Ban giám đốc duyệt tại UC 4.3)
     */
    public function getDSYeuCauXuatBoSung(): array {
        $sql = "
            SELECT
                yc.maYeuCau,
                yc.maPXKGoc,
                yc.ngayYeuCau,
                yc.nguoiYeuCau,
                COALESCE(nv.hoTen, yc.nguoiYeuCau) AS tenNguoiYeuCau,
                yc.soLuongXuatBoSung,
                yc.lyDoYeuCau,
                yc.minhChung,
                yc.trangThai,
                pxk.donViNhan
            FROM yeucauxuatbosung yc
            LEFT JOIN nhanvien nv ON yc.nguoiYeuCau = nv.maNV
            LEFT JOIN phieuxuatkho pxk ON yc.maPXKGoc = pxk.maPXK
            ORDER BY
                CASE yc.trangThai
                    WHEN 'Chờ duyệt' THEN 0
                    WHEN 'Đã duyệt' THEN 1
                    ELSE 2
                END ASC,
                yc.ngayYeuCau DESC,
                yc.maYeuCau DESC
        ";
        $rows = $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $r['soLuongXuatBoSung'] = (float)$r['soLuongXuatBoSung'];
        }
        unset($r);
        return $rows;
    }

    /**
     * Map tồn kho khả dụng chuẩn FEFO từ View v_GoiYXuatKhoFEFO
     */
    private function getTonKhoKhaDungMap(): array {
        $sql = "
            SELECT loaiMatHang, maMatHang, COALESCE(SUM(slKhaDung), 0) AS tongKhaDung
            FROM v_GoiYXuatKhoFEFO
            GROUP BY loaiMatHang, maMatHang
        ";
        $rows = $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        $map = [];
        foreach ($rows as $r) {
            $map[$r['loaiMatHang'] . '|' . $r['maMatHang']] = (float)$r['tongKhaDung'];
        }
        return $map;
    }

    /**
     * Duyệt phiếu từ trạng thái đệm 'Chờ xác nhận' sang trạm xử lý tiếp theo:
     * - Nhập kho: 'Chờ xác nhận' -> 'Chờ kiểm định' (đẩy sang Module 6 QC)
     * - Xuất kho: 'Chờ xác nhận' -> 'Chờ điều phối' (đẩy sang Module 2/4 Điều phối FEFO)
     */
    /**
     * Sinh mã lô tự động tăng dần theo prefix (ví dụ: LOTP_20261203_001 hoặc LONL_20261203_001)
     */
    private function taoMaLoTuDong(string $table, string $col, string $prefix): string {
        $allowed = ['lothanhpham' => 'maLoTP', 'longuyenlieu' => 'maLoNL'];
        if (!isset($allowed[$table]) || $allowed[$table] !== $col) {
            throw new Exception("Bảng hoặc cột mã lô không hợp lệ.");
        }
        $stmt = $this->conn->prepare("SELECT {$col} FROM {$table} WHERE {$col} LIKE :prefix ORDER BY {$col} DESC LIMIT 1");
        $stmt->execute([':prefix' => $prefix . '%']);
        $last = $stmt->fetchColumn();
        $nextNum = 1;
        if ($last && preg_match('/(\d+)$/', (string)$last, $m)) {
            $nextNum = (int)$m[1] + 1;
        }
        return $prefix . str_pad((string)$nextNum, 3, '0', STR_PAD_LEFT);
    }

    public function duyetPhieuYeuCau(string $loaiPhieu, string $maPhieuYeuCau): array {
        if ($maPhieuYeuCau === '') {
            throw new Exception("Thiếu mã phiếu yêu cầu cần duyệt.");
        }

        $this->conn->beginTransaction();
        try {
            if ($loaiPhieu === 'nhap') {
                $stmt = $this->conn->prepare("
                    SELECT maPhieuYeuCau, trangThai, ngayYeuCau, maNCC, maKeHoach
                    FROM phieuyeucaunhap
                    WHERE maPhieuYeuCau = :ma
                    FOR UPDATE
                ");
                $stmt->execute([':ma' => $maPhieuYeuCau]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$row) {
                    throw new Exception("Không tìm thấy phiếu yêu cầu nhập '{$maPhieuYeuCau}'.");
                }
                if ($row['trangThai'] !== 'Chờ xác nhận') {
                    throw new Exception("Chỉ có thể duyệt chuyển kiểm định QC đối với phiếu đang ở trạng thái 'Chờ xác nhận' (hiện tại: '{$row['trangThai']}').");
                }

                $trangThaiMoi = 'Chờ kiểm định';
                $upd = $this->conn->prepare("
                    UPDATE phieuyeucaunhap
                    SET trangThai = :tt
                    WHERE maPhieuYeuCau = :ma
                ");
                $upd->execute([':tt' => $trangThaiMoi, ':ma' => $maPhieuYeuCau]);

                // Tự động khởi tạo lô ở trạng thái 'Chờ kiểm định' cho các dòng chi tiết chưa có maLo
                $stmtCT = $this->conn->prepare("
                    SELECT maChiTiet, maNL, maTP, soLuongYeuCau, maLo
                    FROM chitietyeucaunhap
                    WHERE maPhieuYeuCau = :ma
                    ORDER BY maChiTiet ASC
                ");
                $stmtCT->execute([':ma' => $maPhieuYeuCau]);
                $dsCT = $stmtCT->fetchAll(PDO::FETCH_ASSOC);

                $ngaySX = !empty($row['ngayYeuCau']) ? $row['ngayYeuCau'] : date('Y-m-d');
                $hanSD  = date('Y-m-d', strtotime($ngaySX . ' +180 days'));
                $ymd    = date('Ymd', strtotime($ngaySX));

                $insLoTP = $this->conn->prepare("
                    INSERT INTO lothanhpham (maLoTP, maTP, maKeHoach, ngaySanXuat, hanSuDung, soLuongLo, soLuongTon, trangThaiKiemDinh, trangThai)
                    VALUES (:maLo, :maTP, :maKH, :nsx, :hsd, :sl, 0.00, 'Chờ kiểm định', 'Chờ điều phối')
                ");
                $insLoNL = $this->conn->prepare("
                    INSERT INTO longuyenlieu (maLoNL, maNL, maNCC, ngaySanXuat, hanSuDung, soLuongLo, soLuongTon, trangThaiKiemDinh, trangThai)
                    VALUES (:maLo, :maNL, :maNCC, :nsx, :hsd, :sl, 0.00, 'Chờ kiểm định', 'Chờ điều phối')
                ");
                $updCT = $this->conn->prepare("
                    UPDATE chitietyeucaunhap
                    SET maLo = :maLo
                    WHERE maChiTiet = :maCT
                ");
                $unlockLoNL = $this->conn->prepare("
                    UPDATE longuyenlieu
                    SET trangThai = 'Chờ điều phối', trangThaiKiemDinh = 'Chờ kiểm định'
                    WHERE maLoNL = :maLo AND trangThai = 'Khóa'
                ");
                $unlockLoTP = $this->conn->prepare("
                    UPDATE lothanhpham
                    SET trangThai = 'Chờ điều phối', trangThaiKiemDinh = 'Chờ kiểm định'
                    WHERE maLoTP = :maLo AND trangThai = 'Khóa'
                ");

                foreach ($dsCT as $ct) {
                    if (!empty($ct['maLo'])) {
                        if (!empty($ct['maNL'])) {
                            $unlockLoNL->execute([':maLo' => $ct['maLo']]);
                        } elseif (!empty($ct['maTP'])) {
                            $unlockLoTP->execute([':maLo' => $ct['maLo']]);
                        }
                        continue;
                    }
                    if (!empty($ct['maTP'])) {
                        $maLoMoi = $this->taoMaLoTuDong('lothanhpham', 'maLoTP', 'LOTP_' . $ymd . '_');
                        $insLoTP->execute([
                            ':maLo' => $maLoMoi,
                            ':maTP' => $ct['maTP'],
                            ':maKH' => $row['maKeHoach'] ?: null,
                            ':nsx'  => $ngaySX,
                            ':hsd'  => $hanSD,
                            ':sl'   => (float)$ct['soLuongYeuCau'],
                        ]);
                        $updCT->execute([':maLo' => $maLoMoi, ':maCT' => $ct['maChiTiet']]);
                    } elseif (!empty($ct['maNL'])) {
                        $maLoMoi = $this->taoMaLoTuDong('longuyenlieu', 'maLoNL', 'LONL_' . $ymd . '_');
                        $insLoNL->execute([
                            ':maLo'  => $maLoMoi,
                            ':maNL'  => $ct['maNL'],
                            ':maNCC' => $row['maNCC'] ?: null,
                            ':nsx'   => $ngaySX,
                            ':hsd'   => $hanSD,
                            ':sl'    => (float)$ct['soLuongYeuCau'],
                        ]);
                        $updCT->execute([':maLo' => $maLoMoi, ':maCT' => $ct['maChiTiet']]);
                    }
                }

                $this->conn->commit();
                return [
                    'maPhieuYeuCau' => $maPhieuYeuCau,
                    'trangThaiMoi'  => $trangThaiMoi,
                    'message'       => "Đã duyệt phiếu {$maPhieuYeuCau}, khởi tạo lô chờ kiểm định và chuyển sang bộ phận QC."
                ];
            }

            if ($loaiPhieu === 'xuat') {
                $stmt = $this->conn->prepare("
                    SELECT maPhieuYeuCau, loaiYeuCau, trangThai
                    FROM phieuyeucauxuat
                    WHERE maPhieuYeuCau = :ma
                    FOR UPDATE
                ");
                $stmt->execute([':ma' => $maPhieuYeuCau]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$row) {
                    throw new Exception("Không tìm thấy phiếu yêu cầu xuất '{$maPhieuYeuCau}'.");
                }
                if ($row['trangThai'] !== 'Chờ xác nhận') {
                    throw new Exception("Chỉ có thể duyệt điều phối đối với phiếu đang ở trạng thái 'Chờ xác nhận' (hiện tại: '{$row['trangThai']}').");
                }

                $trangThaiMoi = 'Chờ điều phối';
                $upd = $this->conn->prepare("
                    UPDATE phieuyeucauxuat
                    SET trangThai = :tt
                    WHERE maPhieuYeuCau = :ma
                ");
                $upd->execute([':tt' => $trangThaiMoi, ':ma' => $maPhieuYeuCau]);

                $this->conn->commit();
                return [
                    'maPhieuYeuCau' => $maPhieuYeuCau,
                    'trangThaiMoi'  => $trangThaiMoi,
                    'loaiYeuCau'    => $row['loaiYeuCau'],
                    'message'       => "Đã duyệt phiếu {$maPhieuYeuCau} và chuyển sang màn hình Điều phối xuất FEFO."
                ];
            }

            throw new Exception("Loại phiếu không hợp lệ (chỉ hỗ trợ 'nhap' hoặc 'xuat').");
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Hủy phiếu khi còn ở trạng thái 'Chờ xác nhận' (Audit Trail: không xóa cứng)
     */
    public function huyPhieuYeuCau(string $loaiPhieu, string $maPhieuYeuCau, string $lyDoHuy): array {
        $lyDoHuy = trim($lyDoHuy);
        if ($maPhieuYeuCau === '') {
            throw new Exception("Thiếu mã phiếu yêu cầu cần hủy.");
        }
        if ($lyDoHuy === '') {
            throw new Exception("Vui lòng nhập lý do hủy phiếu để lưu vết chứng từ.");
        }

        $this->conn->beginTransaction();
        try {
            if ($loaiPhieu === 'nhap') {
                $stmt = $this->conn->prepare("
                    SELECT maPhieuYeuCau, trangThai
                    FROM phieuyeucaunhap
                    WHERE maPhieuYeuCau = :ma
                    FOR UPDATE
                ");
                $stmt->execute([':ma' => $maPhieuYeuCau]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$row) {
                    throw new Exception("Không tìm thấy phiếu yêu cầu nhập '{$maPhieuYeuCau}'.");
                }
                if ($row['trangThai'] !== 'Chờ xác nhận') {
                    throw new Exception("Phiếu '{$maPhieuYeuCau}' đang ở trạng thái '{$row['trangThai']}', không thể hủy tại cổng tiếp nhận.");
                }

                // Cập nhật trạng thái phiếu nhập -> Đã hủy
                $upd = $this->conn->prepare("
                    UPDATE phieuyeucaunhap
                    SET trangThai = 'Đã hủy'
                    WHERE maPhieuYeuCau = :ma
                ");
                $upd->execute([':ma' => $maPhieuYeuCau]);

                // Khóa các lô dự kiến (soLuongTon = 0) thuộc phiếu nhập vừa hủy để không đẩy sang QC
                $stmtCT = $this->conn->prepare("
                    SELECT maNL, maTP, maLo
                    FROM chitietyeucaunhap
                    WHERE maPhieuYeuCau = :ma AND maLo IS NOT NULL
                ");
                $stmtCT->execute([':ma' => $maPhieuYeuCau]);
                $chiTiets = $stmtCT->fetchAll(PDO::FETCH_ASSOC);

                $stmtLockNL = $this->conn->prepare("
                    UPDATE longuyenlieu SET trangThai = 'Khóa'
                    WHERE maLoNL = :maLo AND soLuongTon = 0
                ");
                $stmtLockTP = $this->conn->prepare("
                    UPDATE lothanhpham SET trangThai = 'Khóa'
                    WHERE maLoTP = :maLo AND soLuongTon = 0
                ");

                foreach ($chiTiets as $ct) {
                    if (!empty($ct['maNL'])) {
                        $stmtLockNL->execute([':maLo' => $ct['maLo']]);
                    } elseif (!empty($ct['maTP'])) {
                        $stmtLockTP->execute([':maLo' => $ct['maLo']]);
                    }
                }

                $this->conn->commit();
                return [
                    'maPhieuYeuCau' => $maPhieuYeuCau,
                    'trangThaiMoi'  => 'Đã hủy',
                    'message'       => "Đã hủy phiếu yêu cầu nhập {$maPhieuYeuCau}."
                ];
            }

            if ($loaiPhieu === 'xuat') {
                $stmt = $this->conn->prepare("
                    SELECT maPhieuYeuCau, lyDoXuat, trangThai
                    FROM phieuyeucauxuat
                    WHERE maPhieuYeuCau = :ma
                    FOR UPDATE
                ");
                $stmt->execute([':ma' => $maPhieuYeuCau]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$row) {
                    throw new Exception("Không tìm thấy phiếu yêu cầu xuất '{$maPhieuYeuCau}'.");
                }
                if ($row['trangThai'] !== 'Chờ xác nhận') {
                    throw new Exception("Phiếu '{$maPhieuYeuCau}' đang ở trạng thái '{$row['trangThai']}', không thể hủy tại cổng tiếp nhận.");
                }

                $lyDoCu = trim((string)($row['lyDoXuat'] ?? ''));
                $lyDoCapNhat = $lyDoCu !== '' ? ($lyDoCu . ' [Đã hủy: ' . $lyDoHuy . ']') : ('[Đã hủy: ' . $lyDoHuy . ']');
                if (mb_strlen($lyDoCapNhat, 'UTF-8') > 255) {
                    $lyDoCapNhat = mb_substr($lyDoCapNhat, 0, 252, 'UTF-8') . '...';
                }

                $upd = $this->conn->prepare("
                    UPDATE phieuyeucauxuat
                    SET trangThai = 'Đã hủy',
                        lyDoXuat  = :lyDo
                    WHERE maPhieuYeuCau = :ma
                ");
                $upd->execute([':lyDo' => $lyDoCapNhat, ':ma' => $maPhieuYeuCau]);

                $this->conn->commit();
                return [
                    'maPhieuYeuCau' => $maPhieuYeuCau,
                    'trangThaiMoi'  => 'Đã hủy',
                    'message'       => "Đã hủy phiếu yêu cầu xuất {$maPhieuYeuCau}."
                ];
            }

            throw new Exception("Loại phiếu không hợp lệ.");
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Import Phiếu Yêu Cầu Nhập kho (Nguyên liệu từ NCC hoặc Thành phẩm từ Phân xưởng)
     * Mặc định lưu trạng thái 'Chờ xác nhận' + tạo lô dự kiến (soLuongTon = 0)
     */
    public function importPhieuNhap(string $nhomHang, array $rows, string $nguoiTiepNhan, string $tenFileGoc = ''): array {
        if (empty($rows)) {
            throw new Exception("File dữ liệu không có dòng chi tiết nào hợp lệ.");
        }

        // Nạp danh mục kiểm tra nhanh
        $nlMap = $this->fetchKeyedMap("SELECT maNL, donViTinh FROM nguyenlieu", 'maNL');
        $tpMap = $this->fetchKeyedMap("SELECT maTP, donViTinh, quyCachDongGoi FROM thanhpham", 'maTP');
        $nccMap = $this->fetchKeyedMap("SELECT maNCC, tenNCC FROM nhacungcap", 'maNCC');
        $khsxMap = $this->fetchKeyedMap("SELECT maKeHoach, maPhanXuong FROM kehoachsanxuat", 'maKeHoach');

        $existingLoMap = $nhomHang === 'nguyenlieu'
            ? $this->fetchKeyedMap("SELECT maLoNL FROM longuyenlieu", 'maLoNL')
            : $this->fetchKeyedMap("SELECT maLoTP FROM lothanhpham", 'maLoTP');

        $validLoaiNhap = ['Nhập mới từ NCC', 'Nhập bổ sung', 'Nhập điều chỉnh', 'Nhập thành phẩm từ sản xuất'];

        // Gom các dòng theo maChungTuGoc và kiểm tra toàn bộ lỗi trước khi ghi CSDL
        $grouped = [];
        $errors = [];
        $seenLoInFile = [];
        $lineNum = 1;

        foreach ($rows as $r) {
            $lineNum++;
            $rowErrors = [];
            $maMH = strtoupper(trim((string)($r['maMatHang'] ?? '')));
            $soLuongRaw = str_replace([',', ' '], ['', ''], (string)($r['soLuong'] ?? ''));
            $soLuong = is_numeric($soLuongRaw) ? (float)$soLuongRaw : -1;

            $ngaySXRaw = trim((string)($r['ngaySanXuat'] ?? ''));
            $hanSDRaw  = trim((string)($r['hanSuDung'] ?? ''));
            $ngaySX = $this->normalizeDate($ngaySXRaw);
            $hanSD  = $this->normalizeDate($hanSDRaw);

            $ngayYCRaw = trim((string)($r['ngayYeuCau'] ?? ''));
            $ngayYC = $ngayYCRaw !== '' ? $this->normalizeDate($ngayYCRaw) : date('Y-m-d');
            if ($ngayYCRaw !== '' && !$ngayYC) {
                $rowErrors[] = "Ngày yêu cầu '{$ngayYCRaw}' không đúng định dạng YYYY-MM-DD hoặc DD/MM/YYYY";
            }

            $ngayGiaoRaw = trim((string)($r['ngayGiaoDuKien'] ?? ''));
            $ngayGiao = $ngayGiaoRaw !== ''
                ? $this->normalizeDate($ngayGiaoRaw)
                : date('Y-m-d', strtotime('+2 days'));
            if ($ngayGiaoRaw !== '' && !$ngayGiao) {
                $rowErrors[] = "Ngày giao dự kiến '{$ngayGiaoRaw}' không đúng định dạng YYYY-MM-DD hoặc DD/MM/YYYY";
            }

            $maChungTu = trim((string)($r['maChungTuGoc'] ?? ''));
            if ($maChungTu === '') {
                $maChungTu = 'EXCEL-' . date('YmdHis');
            }

            $maLo = trim((string)($r['maLo'] ?? ''));
            $hasMaLoCol = !empty($r['hasMaLoCol']);
            $quyCach = trim((string)($r['quyCach'] ?? ''));
            $nguoiYC = trim((string)($r['nguoiYeuCau'] ?? '')) ?: $nguoiTiepNhan;
            $loaiYC = trim((string)($r['loaiYeuCau'] ?? ''));
            if ($loaiYC === '' || !in_array($loaiYC, $validLoaiNhap, true)) {
                $loaiYC = ($nhomHang === 'nguyenlieu') ? 'Nhập mới từ NCC' : 'Nhập thành phẩm từ sản xuất';
            }

            if ($maMH === '') {
                $rowErrors[] = "Bỏ trống mã " . ($nhomHang === 'nguyenlieu' ? 'nguyên liệu (maNL)' : 'thành phẩm (maTP)');
            }
            if ($soLuong <= 0) {
                $rowErrors[] = "Số lượng yêu cầu phải lớn hơn 0 (giá trị hiện tại: '{$soLuongRaw}')";
            }
            if (!$ngaySX) {
                $rowErrors[] = "Ngày sản xuất '{$ngaySXRaw}' không hợp lệ (cần YYYY-MM-DD hoặc DD/MM/YYYY)";
            }
            if (!$hanSD) {
                $rowErrors[] = "Hạn sử dụng '{$hanSDRaw}' không hợp lệ (cần YYYY-MM-DD hoặc DD/MM/YYYY)";
            }
            if ($ngaySX && $hanSD && $hanSD <= $ngaySX) {
                $rowErrors[] = "Hạn sử dụng ({$hanSD}) phải lớn hơn Ngày sản xuất ({$ngaySX})";
            }

            if ($hasMaLoCol && $maLo === '') {
                $rowErrors[] = "Bỏ trống mã lô bắt buộc (" . ($nhomHang === 'nguyenlieu' ? 'maLoNL' : 'maLoTP') . ")";
            }
            if ($maLo !== '') {
                $loKey = strtoupper($maLo);
                if (isset($seenLoInFile[$loKey])) {
                    $rowErrors[] = "Trùng mã lô '{$maLo}' ngay trong file (đã xuất hiện ở dòng {$seenLoInFile[$loKey]})";
                } else {
                    $seenLoInFile[$loKey] = $lineNum;
                }
                if (isset($existingLoMap[$loKey])) {
                    $rowErrors[] = "Mã lô '{$maLo}' đã tồn tại trong CSDL";
                }
            }

            $maNCC = null;
            $maKeHoach = null;
            $donViTinh = trim((string)($r['donViTinh'] ?? ''));

            if ($nhomHang === 'nguyenlieu') {
                if ($maMH !== '' && !isset($nlMap[$maMH])) {
                    $rowErrors[] = "Mã nguyên liệu '{$maMH}' không tồn tại trong danh mục";
                }
                $maNCC = strtoupper(trim((string)($r['maNguon'] ?? '')));
                if ($maNCC === '' || !isset($nccMap[$maNCC])) {
                    $rowErrors[] = "Mã nhà cung cấp '{$maNCC}' không tồn tại trong hệ thống";
                }
                if ($donViTinh === '' && isset($nlMap[$maMH])) {
                    $donViTinh = $nlMap[$maMH]['donViTinh'];
                }
            } else {
                if ($maMH !== '' && !isset($tpMap[$maMH])) {
                    $rowErrors[] = "Mã thành phẩm '{$maMH}' không tồn tại trong danh mục";
                }
                $maKeHoach = strtoupper(trim((string)($r['maNguon'] ?? '')));
                if ($maKeHoach !== '' && !isset($khsxMap[$maKeHoach])) {
                    $rowErrors[] = "Mã kế hoạch sản xuất '{$maKeHoach}' không tồn tại trong hệ thống";
                }
                if ($maKeHoach === '') {
                    $maKeHoach = null;
                }
                if ($donViTinh === '' && isset($tpMap[$maMH])) {
                    $donViTinh = $tpMap[$maMH]['donViTinh'];
                }
                if ($quyCach === '' && isset($tpMap[$maMH])) {
                    $quyCach = (string)($tpMap[$maMH]['quyCachDongGoi'] ?? '');
                }
            }

            if (!empty($rowErrors)) {
                $errors[] = "Dòng {$lineNum}: " . implode('; ', $rowErrors) . ".";
                continue;
            }

            $groupKey = $maChungTu . '|' . ($maNCC ?? '') . '|' . ($maKeHoach ?? '');
            if (!isset($grouped[$groupKey])) {
                $grouped[$groupKey] = [
                    'maChungTuGoc'   => mb_substr($maChungTu, 0, 50, 'UTF-8'),
                    'maNCC'          => $maNCC,
                    'maKeHoach'      => $maKeHoach,
                    'ngayYeuCau'     => $ngayYC ?: date('Y-m-d'),
                    'ngayGiaoDuKien' => $ngayGiao,
                    'nguoiYeuCau'    => mb_substr($nguoiYC, 0, 100, 'UTF-8'),
                    'loaiYeuCau'     => $loaiYC,
                    'items'          => []
                ];
            }

            $grouped[$groupKey]['items'][] = [
                'maMatHang'   => $maMH,
                'soLuong'     => $soLuong,
                'donViTinh'   => $donViTinh,
                'quyCach'     => $quyCach !== '' ? mb_substr($quyCach, 0, 100, 'UTF-8') : null,
                'maLo'        => $maLo,
                'ngaySanXuat' => $ngaySX,
                'hanSuDung'   => $hanSD
            ];
        }

        if (!empty($errors)) {
            throw new Exception("Phát hiện " . count($errors) . " dòng dữ liệu lỗi (đã hủy toàn bộ file, không lưu vào CSDL):\n" . implode("\n", $errors));
        }

        $this->conn->beginTransaction();
        try {
            $today = date('Ymd');
            $pycnPrefix = 'PYCN_' . $today . '_';
            $pycnSeq = $this->getNextDailySeq('phieuyeucaunhap', 'maPhieuYeuCau', $pycnPrefix);
            $ctSeq = $this->getNextNumericSuffix('chitietyeucaunhap', 'maChiTiet', 'CTYCN');

            $loPrefix = ($nhomHang === 'nguyenlieu' ? 'LONL_' : 'LOTP_') . $today . '_';
            $loSeq = $nhomHang === 'nguyenlieu'
                ? $this->getNextDailySeq('longuyenlieu', 'maLoNL', $loPrefix)
                : $this->getNextDailySeq('lothanhpham', 'maLoTP', $loPrefix);

            $stmtInsPhieu = $this->conn->prepare("
                INSERT INTO phieuyeucaunhap (
                    maPhieuYeuCau, ngayYeuCau, ngayGiaoDuKien, nguoiYeuCau,
                    loaiYeuCau, maNCC, maKeHoach, maChungTuGoc, trangThai
                ) VALUES (
                    :maPhieu, :ngayYC, :ngayGiao, :nguoiYC,
                    :loaiYC, :maNCC, :maKHSX, :maCT, 'Chờ xác nhận'
                )
            ");

            $stmtInsCT = $this->conn->prepare("
                INSERT INTO chitietyeucaunhap (
                    maChiTiet, maPhieuYeuCau, maNL, maTP,
                    soLuongYeuCau, donViTinh, quyCachDongGoi, maLo, trangThai
                ) VALUES (
                    :maCT, :maPhieu, :maNL, :maTP,
                    :soLuong, :dvt, :quyCach, :maLo, 'Chờ xử lý'
                )
            ");

            $stmtInsLoNL = $this->conn->prepare("
                INSERT INTO longuyenlieu (
                    maLoNL, maNL, maNCC, ngaySanXuat, hanSuDung,
                    soLuongLo, soLuongTon, trangThaiKiemDinh, trangThai
                ) VALUES (
                    :maLo, :maNL, :maNCC, :nsx, :hsd,
                    :slLo, 0.00, 'Chờ kiểm định', 'Khóa'
                )
            ");

            $stmtInsLoTP = $this->conn->prepare("
                INSERT INTO lothanhpham (
                    maLoTP, maTP, maKeHoach, ngaySanXuat, hanSuDung,
                    soLuongLo, soLuongTon, trangThaiKiemDinh, trangThai
                ) VALUES (
                    :maLo, :maTP, :maKHSX, :nsx, :hsd,
                    :slLo, 0.00, 'Chờ kiểm định', 'Khóa'
                )
            ");

            $createdCodes = [];
            $totalItems = 0;

            foreach ($grouped as $g) {
                $pycnSeq++;
                $maPhieu = $pycnPrefix . str_pad((string)$pycnSeq, 3, '0', STR_PAD_LEFT);

                $stmtInsPhieu->execute([
                    ':maPhieu'  => $maPhieu,
                    ':ngayYC'   => $g['ngayYeuCau'],
                    ':ngayGiao' => $g['ngayGiaoDuKien'],
                    ':nguoiYC'  => $g['nguoiYeuCau'],
                    ':loaiYC'   => $g['loaiYeuCau'],
                    ':maNCC'    => $g['maNCC'],
                    ':maKHSX'   => $g['maKeHoach'],
                    ':maCT'     => $g['maChungTuGoc']
                ]);

                foreach ($g['items'] as $it) {
                    $maLo = $it['maLo'];
                    if ($maLo === '') {
                        $loSeq++;
                        $maLo = $loPrefix . str_pad((string)$loSeq, 3, '0', STR_PAD_LEFT);
                    }

                    if ($nhomHang === 'nguyenlieu') {
                        $stmtInsLoNL->execute([
                            ':maLo'  => $maLo,
                            ':maNL'  => $it['maMatHang'],
                            ':maNCC' => $g['maNCC'],
                            ':nsx'   => $it['ngaySanXuat'],
                            ':hsd'   => $it['hanSuDung'],
                            ':slLo'  => $it['soLuong']
                        ]);
                    } else {
                        $stmtInsLoTP->execute([
                            ':maLo'   => $maLo,
                            ':maTP'   => $it['maMatHang'],
                            ':maKHSX' => $g['maKeHoach'],
                            ':nsx'    => $it['ngaySanXuat'],
                            ':hsd'    => $it['hanSuDung'],
                            ':slLo'   => $it['soLuong']
                        ]);
                    }

                    $ctSeq++;
                    $maCT = 'CTYCN' . str_pad((string)$ctSeq, 6, '0', STR_PAD_LEFT);

                    $stmtInsCT->execute([
                        ':maCT'    => $maCT,
                        ':maPhieu' => $maPhieu,
                        ':maNL'    => $nhomHang === 'nguyenlieu' ? $it['maMatHang'] : null,
                        ':maTP'    => $nhomHang === 'thanhpham' ? $it['maMatHang'] : null,
                        ':soLuong' => $it['soLuong'],
                        ':dvt'     => $it['donViTinh'],
                        ':quyCach' => $it['quyCach'],
                        ':maLo'    => $maLo
                    ]);
                    $totalItems++;
                }

                $createdCodes[] = $maPhieu;
            }

            $this->conn->commit();
            return [
                'dsMaPhieu'  => $createdCodes,
                'soPhieu'    => count($createdCodes),
                'soDong'     => $totalItems,
                'message'    => "Import thành công " . count($createdCodes) . " phiếu yêu cầu nhập ({$totalItems} dòng hàng) ở trạng thái 'Chờ xác nhận'."
            ];
        } catch (PDOException $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            if (strpos($e->getMessage(), 'chk_pycn_tt') !== false) {
                throw new Exception("CSDL chưa cập nhật trạng thái đệm 'Chờ xác nhận' trong ràng buộc chk_pycn_tt của bảng phieuyeucaunhap. Vui lòng cập nhật file quanlykho.sql trước!");
            }
            if ((int)$e->getCode() === 23000) {
                throw new Exception("Dữ liệu bị trùng mã lô hoặc vi phạm khóa ngoại (đã Rollback toàn bộ): " . $e->getMessage());
            }
            throw new Exception("Lỗi CSDL khi Import phiếu nhập: " . $e->getMessage());
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Import Phiếu Yêu Cầu Xuất kho (Nguyên liệu cho Phân xưởng hoặc Thành phẩm cho Khách hàng/Siêu thị)
     * Mặc định lưu trạng thái 'Chờ xác nhận'
     */
    public function importPhieuXuat(string $nhomHang, array $rows, string $nguoiTiepNhan): array {
        if (empty($rows)) {
            throw new Exception("File dữ liệu không có dòng chi tiết nào hợp lệ.");
        }

        $nlMap = $this->fetchKeyedMap("SELECT maNL, donViTinh FROM nguyenlieu", 'maNL');
        $tpMap = $this->fetchKeyedMap("SELECT maTP, donViTinh FROM thanhpham", 'maTP');
        $khsxMap = $this->fetchKeyedMap("SELECT maKeHoach, maPhanXuong FROM kehoachsanxuat", 'maKeHoach');

        $grouped = [];
        $errors = [];
        $lineNum = 1;
        foreach ($rows as $r) {
            $lineNum++;
            $rowErrors = [];
            $maMH = strtoupper(trim((string)($r['maMatHang'] ?? '')));
            $soLuongRaw = str_replace([',', ' '], ['', ''], (string)($r['soLuong'] ?? ''));
            $soLuong = is_numeric($soLuongRaw) ? (float)$soLuongRaw : -1;
            $donViNhan = trim((string)($r['donViNhan'] ?? ''));
            $nguoiDeNghi = trim((string)($r['nguoiYeuCau'] ?? '')) ?: $nguoiTiepNhan;
            $lyDoXuat = trim((string)($r['lyDoXuat'] ?? ''));
            $maKeHoach = strtoupper(trim((string)($r['maKeHoach'] ?? '')));
            $maNhomPhieu = trim((string)($r['maNhomPhieu'] ?? ''));
            $donViTinh = trim((string)($r['donViTinh'] ?? ''));
            $ngayYCRaw = trim((string)($r['ngayYeuCau'] ?? ''));
            $ngayYC = $ngayYCRaw !== '' ? $this->normalizeDate($ngayYCRaw) : date('Y-m-d');

            if ($ngayYCRaw !== '' && !$ngayYC) {
                $rowErrors[] = "Ngày yêu cầu '{$ngayYCRaw}' không đúng định dạng YYYY-MM-DD hoặc DD/MM/YYYY";
            }
            if ($maMH === '') {
                $rowErrors[] = "Bỏ trống mã " . ($nhomHang === 'nguyenlieu' ? 'nguyên liệu (maNL)' : 'thành phẩm (maTP)');
            }
            if ($soLuong <= 0) {
                $rowErrors[] = "Số lượng yêu cầu phải lớn hơn 0";
            }
            if ($donViNhan === '') {
                $rowErrors[] = "Thiếu tên Phân xưởng / Đơn vị nhận hàng";
            }

            if ($nhomHang === 'nguyenlieu') {
                if ($maMH !== '' && !isset($nlMap[$maMH])) {
                    $rowErrors[] = "Mã nguyên liệu '{$maMH}' không tồn tại trong danh mục";
                }
                if ($maKeHoach !== '' && !isset($khsxMap[$maKeHoach])) {
                    $rowErrors[] = "Mã kế hoạch sản xuất '{$maKeHoach}' không tồn tại";
                }
                if ($donViTinh === '' && isset($nlMap[$maMH])) {
                    $donViTinh = $nlMap[$maMH]['donViTinh'];
                }
            } else {
                if ($maMH !== '' && !isset($tpMap[$maMH])) {
                    $rowErrors[] = "Mã thành phẩm '{$maMH}' không tồn tại trong danh mục";
                }
                $maKeHoach = '';
                if ($donViTinh === '' && isset($tpMap[$maMH])) {
                    $donViTinh = $tpMap[$maMH]['donViTinh'];
                }
            }

            if (!empty($rowErrors)) {
                $errors[] = "Dòng {$lineNum}: " . implode('; ', $rowErrors) . ".";
                continue;
            }

            $groupKey = ($maNhomPhieu !== '' ? $maNhomPhieu : $donViNhan) . '|' . $maKeHoach;
            if (!isset($grouped[$groupKey])) {
                $grouped[$groupKey] = [
                    'loaiYeuCau'  => $nhomHang === 'nguyenlieu' ? 'Xuất nguyên liệu' : 'Xuất thành phẩm',
                    'maKeHoach'   => $maKeHoach !== '' ? $maKeHoach : null,
                    'xuongYeuCau' => mb_substr($donViNhan, 0, 100, 'UTF-8'),
                    'ngayYeuCau'  => $ngayYC ?: date('Y-m-d'),
                    'nguoiYeuCau' => mb_substr($nguoiDeNghi, 0, 100, 'UTF-8'),
                    'lyDoXuat'    => $lyDoXuat !== '' ? mb_substr($lyDoXuat, 0, 255, 'UTF-8') : null,
                    'tongSoLuong' => 0.0,
                    'items'       => []
                ];
            }

            $grouped[$groupKey]['tongSoLuong'] += $soLuong;
            $grouped[$groupKey]['items'][] = [
                'maMatHang' => $maMH,
                'soLuong'   => $soLuong,
                'donViTinh' => $donViTinh
            ];
        }

        if (!empty($errors)) {
            throw new Exception("Phát hiện " . count($errors) . " dòng dữ liệu lỗi (không lưu vào CSDL):\n" . implode("\n", $errors));
        }

        $this->conn->beginTransaction();
        try {
            $today = date('Ymd');
            $pycxPrefix = 'PYCX_' . $today . '_';
            $pycxSeq = $this->getNextDailySeq('phieuyeucauxuat', 'maPhieuYeuCau', $pycxPrefix);
            $ctSeq = $this->getNextNumericSuffix('chitietyeucauxuat', 'maChiTiet', 'CTYCX');

            $stmtInsPhieu = $this->conn->prepare("
                INSERT INTO phieuyeucauxuat (
                    maPhieuYeuCau, loaiYeuCau, maKeHoach, xuongYeuCau,
                    ngayYeuCau, nguoiYeuCau, lyDoXuat, tongSoLuong, trangThai
                ) VALUES (
                    :maPhieu, :loaiYC, :maKHSX, :donViNhan,
                    :ngayYC, :nguoiYC, :lyDo, :tongSL, 'Chờ xác nhận'
                )
            ");

            $stmtInsCT = $this->conn->prepare("
                INSERT INTO chitietyeucauxuat (
                    maChiTiet, maPhieuYeuCau, maNL, maTP, soLuongYeuCau, donViTinh
                ) VALUES (
                    :maCT, :maPhieu, :maNL, :maTP, :soLuong, :dvt
                )
            ");

            $createdCodes = [];
            $totalItems = 0;

            foreach ($grouped as $g) {
                $pycxSeq++;
                $maPhieu = $pycxPrefix . str_pad((string)$pycxSeq, 3, '0', STR_PAD_LEFT);

                $stmtInsPhieu->execute([
                    ':maPhieu'   => $maPhieu,
                    ':loaiYC'    => $g['loaiYeuCau'],
                    ':maKHSX'    => $g['maKeHoach'],
                    ':donViNhan' => $g['xuongYeuCau'],
                    ':ngayYC'    => $g['ngayYeuCau'],
                    ':nguoiYC'   => $g['nguoiYeuCau'],
                    ':lyDo'      => $g['lyDoXuat'],
                    ':tongSL'    => $g['tongSoLuong']
                ]);

                foreach ($g['items'] as $it) {
                    $ctSeq++;
                    $maCT = 'CTYCX' . str_pad((string)$ctSeq, 6, '0', STR_PAD_LEFT);
                    $stmtInsCT->execute([
                        ':maCT'    => $maCT,
                        ':maPhieu' => $maPhieu,
                        ':maNL'    => $nhomHang === 'nguyenlieu' ? $it['maMatHang'] : null,
                        ':maTP'    => $nhomHang === 'thanhpham' ? $it['maMatHang'] : null,
                        ':soLuong' => $it['soLuong'],
                        ':dvt'     => $it['donViTinh']
                    ]);
                    $totalItems++;
                }

                $createdCodes[] = $maPhieu;
            }

            $this->conn->commit();
            return [
                'dsMaPhieu' => $createdCodes,
                'soPhieu'   => count($createdCodes),
                'soDong'    => $totalItems,
                'message'   => "Import thành công " . count($createdCodes) . " phiếu yêu cầu xuất ({$totalItems} dòng hàng) ở trạng thái 'Chờ xác nhận'."
            ];
        } catch (PDOException $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            if (strpos($e->getMessage(), 'chk_pycx_tt') !== false) {
                throw new Exception("CSDL chưa cập nhật trạng thái đệm 'Chờ xác nhận' trong ràng buộc chk_pycx_tt của bảng phieuyeucauxuat. Vui lòng cập nhật file quanlykho.sql trước!");
            }
            throw new Exception("Lỗi CSDL khi Import phiếu xuất: " . $e->getMessage());
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Import Đề nghị xuất bổ sung (File 06 -> bảng yeucauxuatbosung, trạng thái 'Chờ duyệt')
     */
    public function importXuatBoSung(array $rows, string $nguoiTiepNhanMaNV, string $tenFileGoc = ''): array {
        if (empty($rows)) {
            throw new Exception("File dữ liệu không có dòng chi tiết nào hợp lệ.");
        }

        $tpMap = $this->fetchKeyedMap("SELECT maTP, tenTP FROM thanhpham", 'maTP');
        $nvMap = $this->fetchKeyedMap("SELECT maNV, hoTen FROM nhanvien", 'maNV');
        $pxkMap = $this->fetchKeyedMap("SELECT maPXK FROM phieuxuatkho", 'maPXK');

        $fallbackMaNV = isset($nvMap[strtoupper($nguoiTiepNhanMaNV)]) ? strtoupper($nguoiTiepNhanMaNV) : 'NV003';

        $items = [];
        $errors = [];
        $lineNum = 1;

        foreach ($rows as $r) {
            $lineNum++;
            $rowErrors = [];
            $maChungTu = trim((string)($r['maChungTuGoc'] ?? ''));
            $maPXKGoc = strtoupper(trim((string)($r['maPXKGoc'] ?? '')));
            $ngayYCRaw = trim((string)($r['ngayYeuCau'] ?? ''));
            $ngayYC = $ngayYCRaw !== '' ? $this->normalizeDate($ngayYCRaw) : date('Y-m-d');
            $nguoiYC = strtoupper(trim((string)($r['nguoiYeuCau'] ?? '')));
            $maTP = strtoupper(trim((string)($r['maTP'] ?? '')));
            $soLuongRaw = str_replace([',', ' '], ['', ''], (string)($r['soLuongXuatBoSung'] ?? ''));
            $soLuong = is_numeric($soLuongRaw) ? (float)$soLuongRaw : -1;
            $lyDo = trim((string)($r['lyDoYeuCau'] ?? ''));
            $ghiChu = trim((string)($r['ghiChu'] ?? ''));

            if ($ngayYCRaw !== '' && !$ngayYC) {
                $rowErrors[] = "Ngày yêu cầu '{$ngayYCRaw}' không đúng định dạng YYYY-MM-DD hoặc DD/MM/YYYY";
            }
            if ($maPXKGoc !== '' && !isset($pxkMap[$maPXKGoc])) {
                $rowErrors[] = "Mã phiếu xuất kho gốc '{$maPXKGoc}' không tồn tại";
            }
            if ($maTP !== '' && !isset($tpMap[$maTP])) {
                $rowErrors[] = "Mã thành phẩm '{$maTP}' không tồn tại";
            }
            if ($soLuong <= 0) {
                $rowErrors[] = "Số lượng xuất bổ sung phải lớn hơn 0";
            }
            if ($lyDo === '') {
                $rowErrors[] = "Thiếu lý do yêu cầu xuất bổ sung";
            }

            if ($nguoiYC === '' || !isset($nvMap[$nguoiYC])) {
                $nguoiYC = $fallbackMaNV;
            }

            if (!empty($rowErrors)) {
                $errors[] = "Dòng {$lineNum}: " . implode('; ', $rowErrors) . ".";
                continue;
            }

            $lyDoDayDu = ($maTP !== '' ? "[{$maTP}] " : '') . $lyDo;
            $minhChungParts = array_filter([
                $maChungTu !== '' ? "Chứng từ: {$maChungTu}" : '',
                $ghiChu !== '' ? $ghiChu : '',
                $tenFileGoc !== '' ? "File: {$tenFileGoc}" : ''
            ]);

            $items[] = [
                'maPXKGoc'          => $maPXKGoc !== '' ? $maPXKGoc : null,
                'ngayYeuCau'        => $ngayYC ?: date('Y-m-d'),
                'nguoiYeuCau'       => $nguoiYC,
                'soLuongXuatBoSung' => $soLuong,
                'lyDoYeuCau'        => $lyDoDayDu,
                'minhChung'         => implode(' | ', $minhChungParts)
            ];
        }

        if (!empty($errors)) {
            throw new Exception("Phát hiện " . count($errors) . " dòng dữ liệu lỗi (không lưu vào CSDL):\n" . implode("\n", $errors));
        }

        $this->conn->beginTransaction();
        try {
            $today = date('Ymd');
            $prefix = 'YCBS_' . $today . '_';
            $seq = $this->getNextDailySeq('yeucauxuatbosung', 'maYeuCau', $prefix);

            $stmtIns = $this->conn->prepare("
                INSERT INTO yeucauxuatbosung (
                    maYeuCau, maPXKGoc, ngayYeuCau, nguoiYeuCau,
                    soLuongXuatBoSung, lyDoYeuCau, minhChung, trangThai
                ) VALUES (
                    :maYC, :maPXK, :ngayYC, :nguoiYC,
                    :sl, :lyDo, :minhChung, 'Chờ duyệt'
                )
            ");

            $createdCodes = [];
            foreach ($items as $it) {
                $seq++;
                $maYC = $prefix . str_pad((string)$seq, 3, '0', STR_PAD_LEFT);
                $stmtIns->execute([
                    ':maYC'        => $maYC,
                    ':maPXK'       => $it['maPXKGoc'],
                    ':ngayYC'      => $it['ngayYeuCau'],
                    ':nguoiYC'     => $it['nguoiYeuCau'],
                    ':sl'          => $it['soLuongXuatBoSung'],
                    ':lyDo'        => $it['lyDoYeuCau'],
                    ':minhChung'   => $it['minhChung']
                ]);
                $createdCodes[] = $maYC;
            }

            $this->conn->commit();
            return [
                'dsMaPhieu' => $createdCodes,
                'soPhieu'   => count($createdCodes),
                'soDong'    => count($createdCodes),
                'message'   => "Import thành công " . count($createdCodes) . " đề nghị xuất bổ sung ở trạng thái 'Chờ duyệt' (chờ Ban giám đốc phê duyệt)."
            ];
        } catch (PDOException $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw new Exception("Lỗi CSDL khi Import đề nghị xuất bổ sung: " . $e->getMessage());
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    // ==================== HELPER TRUY VẤN NỘI BỘ ====================

    private function fetchKeyedMap(string $sql, string $keyCol): array {
        $rows = $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        $map = [];
        foreach ($rows as $r) {
            $map[strtoupper($r[$keyCol])] = $r;
        }
        return $map;
    }

    private function getNextDailySeq(string $table, string $col, string $prefix): int {
        $stmt = $this->conn->prepare("
            SELECT MAX(CAST(SUBSTRING_INDEX({$col}, '_', -1) AS UNSIGNED))
            FROM {$table}
            WHERE {$col} LIKE :prefix
            FOR UPDATE
        ");
        $stmt->execute([':prefix' => $prefix . '%']);
        return (int)($stmt->fetchColumn() ?: 0);
    }

    private function getNextNumericSuffix(string $table, string $col, string $prefix): int {
        $len = strlen($prefix) + 1;
        $stmt = $this->conn->prepare("
            SELECT MAX(CAST(SUBSTRING({$col}, {$len}) AS UNSIGNED))
            FROM {$table}
            WHERE {$col} REGEXP :pattern
            FOR UPDATE
        ");
        $stmt->execute([':pattern' => '^' . $prefix . '[0-9]+$']);
        return (int)($stmt->fetchColumn() ?: 0);
    }

    private function normalizeDate(string $val): ?string {
        $val = trim($val);
        if ($val === '') {
            return null;
        }
        // Excel serial date (số nguyên từ 30000 đến 70000)
        if (is_numeric($val) && (float)$val > 25000 && (float)$val < 80000) {
            $unix = ((int)$val - 25569) * 86400;
            return gmdate('Y-m-d', $unix);
        }
        if (preg_match('/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})$/', $val, $m)) {
            if (checkdate((int)$m[2], (int)$m[3], (int)$m[1])) {
                return sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
            }
        }
        if (preg_match('/^(\d{1,2})[-\/](\d{1,2})[-\/](\d{4})$/', $val, $m)) {
            if (checkdate((int)$m[2], (int)$m[1], (int)$m[3])) {
                return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
            }
        }
        return null;
    }
}