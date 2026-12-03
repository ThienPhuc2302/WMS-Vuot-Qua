<?php
/**
 * =========================================================================
 * MODEL: mBaoCaoThongKeTP
 * Chức năng: Báo cáo thống kê tổng hợp toàn nhà máy (Dashboard Ban Giám Đốc)
 *            - KPI Điều hành: DIO, Tỷ lệ tồn an toàn HSD, QC Pass Rate, Hao hụt & Rủi ro
 *            - Xu hướng Nhập - Xuất liên tục & Dự báo 7 ngày (Hồi quy tuyến tính)
 *            - Áp lực sức chứa kho & dự báo chạm ngưỡng 90%
 *            - Phân tầng tuổi tồn kho FEFO (v_NguyenLieuTonKhoCanHan + v_ThanhPhamTonKhoCanHan)
 *            - Pareto rủi ro & Ma trận kiểm soát tồn kho (4 vùng quản trị)
 * Use Case: UC 3.4 - Xem báo cáo thống kê
 * Phụ trách: Ban giám đốc (Role: VT06 / BanGiamDoc)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class mBaoCaoThongKeTP
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = Database::getInstance()->getConnection();
    }

    /**
     * Lấy toàn bộ danh sách kho để đổ bộ lọc & tính áp lực sức chứa.
     */
    public function getDSKho(): array
    {
        $sql = "
            SELECT
                k.maKho,
                k.tenKho,
                k.loaiKho,
                k.dieuKienBaoQuan,
                k.sucChuaToiDa,
                k.sucChuaHienTai,
                k.trangThai,
                COALESCE(SUM(tk.slTon), 0) AS tongSlTonThucTe,
                COUNT(DISTINCT CASE WHEN tk.slTon > 0 THEN tk.maTonKho END) AS soViTriDangChua
            FROM kho k
            LEFT JOIN vitrikho vt ON vt.maKho = k.maKho
            LEFT JOIN tonkho tk ON tk.maViTri = vt.maViTri AND tk.slTon > 0
            GROUP BY
                k.maKho, k.tenKho, k.loaiKho, k.dieuKienBaoQuan,
                k.sucChuaToiDa, k.sucChuaHienTai, k.trangThai
            ORDER BY
                FIELD(k.trangThai, 'Hoạt động', 'Bảo trì', 'Tạm đóng'),
                FIELD(k.loaiKho, 'Kho NVL', 'Kho Thành phẩm', 'Kho Hàng lỗi'),
                k.maKho ASC
        ";
        return $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Tổng tồn kho hiện tại theo phạm vi kho (Snapshot từ bảng tonkho).
     */
    private function getTongTonHienTai(string $maKho): float
    {
        $hasKho = ($maKho !== 'ALL' && $maKho !== '');
        $sql = "
            SELECT COALESCE(SUM(tk.slTon), 0) AS tongTon
            FROM tonkho tk
            JOIN vitrikho vt ON tk.maViTri = vt.maViTri
            WHERE tk.slTon > 0
            " . ($hasKho ? " AND vt.maKho = :maKho " : "") . "
        ";
        $stmt = $this->conn->prepare($sql);
        if ($hasKho) {
            $stmt->bindValue(':maKho', $maKho);
        }
        $stmt->execute();
        return (float)$stmt->fetchColumn();
    }

    /**
     * Tổng hợp Nhập - Xuất trong một khoảng thời gian [tuNgay, denNgay].
     */
    private function getTongHopNhapXuatPeriod(string $maKho, string $tuNgay, string $denNgay): array
    {
        $hasKho = ($maKho !== 'ALL' && $maKho !== '');

        $sqlNhap = "
            SELECT
                COUNT(*) AS soPhieuNhap,
                COALESCE(SUM(pnk.slThucNhap), 0) AS tongNhap
            FROM phieunhapkho pnk
            JOIN lenhdieuphoinhap ldpn ON pnk.maLenhDieuPhoi = ldpn.maLenhDieuPhoi
            WHERE pnk.trangThai = 'Hoàn tất'
              AND DATE(pnk.ngayNhapThucTe) BETWEEN :tuNgay AND :denNgay
              " . ($hasKho ? " AND ldpn.maKhoTiepNhan = :maKho " : "") . "
        ";
        $stmtNhap = $this->conn->prepare($sqlNhap);
        $stmtNhap->bindValue(':tuNgay', $tuNgay);
        $stmtNhap->bindValue(':denNgay', $denNgay);
        if ($hasKho) {
            $stmtNhap->bindValue(':maKho', $maKho);
        }
        $stmtNhap->execute();
        $nhapRow = $stmtNhap->fetch(PDO::FETCH_ASSOC);

        $sqlXuat = "
            SELECT
                COUNT(*) AS soPhieuXuat,
                COALESCE(SUM(pxk.tongSoLuong), 0) AS tongXuat
            FROM phieuxuatkho pxk
            WHERE pxk.trangThai = 'Hoàn tất'
              AND DATE(pxk.ngayXuat) BETWEEN :tuNgay AND :denNgay
              " . ($hasKho ? " AND pxk.maKho = :maKho " : "") . "
        ";
        $stmtXuat = $this->conn->prepare($sqlXuat);
        $stmtXuat->bindValue(':tuNgay', $tuNgay);
        $stmtXuat->bindValue(':denNgay', $denNgay);
        if ($hasKho) {
            $stmtXuat->bindValue(':maKho', $maKho);
        }
        $stmtXuat->execute();
        $xuatRow = $stmtXuat->fetch(PDO::FETCH_ASSOC);

        return [
            'soPhieuNhap' => (int)($nhapRow['soPhieuNhap'] ?? 0),
            'tongNhap'    => (float)($nhapRow['tongNhap'] ?? 0),
            'soPhieuXuat' => (int)($xuatRow['soPhieuXuat'] ?? 0),
            'tongXuat'    => (float)($xuatRow['tongXuat'] ?? 0),
        ];
    }

    /**
     * Dữ liệu Nhập - Xuất theo ngày (tách Nguyên liệu / Thành phẩm) và điền đủ ngày trống.
     */
    private function buildTrendAndForecast(string $maKho, string $tuNgay, string $denNgay, int $soNgayKy): array
    {
        $hasKho = ($maKho !== 'ALL' && $maKho !== '');

        $sqlNhap = "
            SELECT
                DATE(pnk.ngayNhapThucTe) AS ngay,
                COUNT(DISTINCT pnk.maPNK) AS soPhieuNhap,
                COALESCE(SUM(pnk.slThucNhap), 0) AS tongNhap,
                COALESCE(SUM(CASE WHEN ldpn.maLoNL IS NOT NULL THEN pnk.slThucNhap ELSE 0 END), 0) AS nhapNL,
                COALESCE(SUM(CASE WHEN ldpn.maLoTP IS NOT NULL THEN pnk.slThucNhap ELSE 0 END), 0) AS nhapTP
            FROM phieunhapkho pnk
            JOIN lenhdieuphoinhap ldpn ON pnk.maLenhDieuPhoi = ldpn.maLenhDieuPhoi
            WHERE pnk.trangThai = 'Hoàn tất'
              AND DATE(pnk.ngayNhapThucTe) BETWEEN :tuNgay AND :denNgay
              " . ($hasKho ? " AND ldpn.maKhoTiepNhan = :maKho " : "") . "
            GROUP BY DATE(pnk.ngayNhapThucTe)
            ORDER BY ngay ASC
        ";
        $stmtNhap = $this->conn->prepare($sqlNhap);
        $stmtNhap->bindValue(':tuNgay', $tuNgay);
        $stmtNhap->bindValue(':denNgay', $denNgay);
        if ($hasKho) {
            $stmtNhap->bindValue(':maKho', $maKho);
        }
        $stmtNhap->execute();
        $nhapByDate = [];
        foreach ($stmtNhap->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $nhapByDate[$r['ngay']] = $r;
        }

        $sqlXuat = "
            SELECT
                DATE(pxk.ngayXuat) AS ngay,
                COUNT(DISTINCT pxk.maPXK) AS soPhieuXuat,
                COALESCE(SUM(CASE WHEN ct.maChiTiet IS NOT NULL THEN ct.soLuongThucXuat ELSE pxk.tongSoLuong END), 0) AS tongXuat,
                COALESCE(SUM(CASE WHEN ct.maLoNL IS NOT NULL THEN ct.soLuongThucXuat ELSE 0 END), 0) AS xuatNL,
                COALESCE(SUM(CASE WHEN ct.maLoTP IS NOT NULL THEN ct.soLuongThucXuat ELSE 0 END), 0) AS xuatTP
            FROM phieuxuatkho pxk
            LEFT JOIN chitietphieuxuat ct ON pxk.maPXK = ct.maPXK
            WHERE pxk.trangThai = 'Hoàn tất'
              AND DATE(pxk.ngayXuat) BETWEEN :tuNgay AND :denNgay
              " . ($hasKho ? " AND pxk.maKho = :maKho " : "") . "
            GROUP BY DATE(pxk.ngayXuat)
            ORDER BY ngay ASC
        ";
        $stmtXuat = $this->conn->prepare($sqlXuat);
        $stmtXuat->bindValue(':tuNgay', $tuNgay);
        $stmtXuat->bindValue(':denNgay', $denNgay);
        if ($hasKho) {
            $stmtXuat->bindValue(':maKho', $maKho);
        }
        $stmtXuat->execute();
        $xuatByDate = [];
        foreach ($stmtXuat->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $xuatByDate[$r['ngay']] = $r;
        }

        $series = [];
        $nhapVals = [];
        $xuatVals = [];
        $sumNhap = 0.0;
        $sumXuat = 0.0;

        $cursor = new DateTimeImmutable($tuNgay);
        $endDate = new DateTimeImmutable($denNgay);
        while ($cursor <= $endDate) {
            $ngay = $cursor->format('Y-m-d');
            $n = $nhapByDate[$ngay] ?? null;
            $x = $xuatByDate[$ngay] ?? null;

            $tongNhap = $n ? (float)$n['tongNhap'] : 0.0;
            $tongXuat = $x ? (float)$x['tongXuat'] : 0.0;
            $nhapNL   = $n ? (float)$n['nhapNL'] : 0.0;
            $nhapTP   = $n ? (float)$n['nhapTP'] : 0.0;
            $xuatNL   = $x ? (float)$x['xuatNL'] : 0.0;
            $xuatTP   = $x ? (float)$x['xuatTP'] : 0.0;

            $series[] = [
                'ngay'        => $ngay,
                'tongNhap'    => round($tongNhap, 2),
                'tongXuat'    => round($tongXuat, 2),
                'nhapNL'      => round($nhapNL, 2),
                'xuatNL'      => round($xuatNL, 2),
                'nhapTP'      => round($nhapTP, 2),
                'xuatTP'      => round($xuatTP, 2),
                'canCanRong'  => round($tongNhap - $tongXuat, 2),
                'soPhieuNhap' => $n ? (int)$n['soPhieuNhap'] : 0,
                'soPhieuXuat' => $x ? (int)$x['soPhieuXuat'] : 0,
            ];

            $nhapVals[] = $tongNhap;
            $xuatVals[] = $tongXuat;
            $sumNhap += $tongNhap;
            $sumXuat += $tongXuat;

            $cursor = $cursor->modify('+1 day');
        }

        // Hồi quy tuyến tính đơn giản (Least Squares) dự báo 7 ngày kế tiếp
        $predNhap = $this->linearForecastNext($nhapVals, 7);
        $predXuat = $this->linearForecastNext($xuatVals, 7);

        $duBao7Ngay = [];
        for ($i = 0; $i < 7; $i++) {
            $forecastDate = $endDate->modify('+' . ($i + 1) . ' days')->format('Y-m-d');
            $dNhap = round(max(0.0, $predNhap[$i]), 2);
            $dXuat = round(max(0.0, $predXuat[$i]), 2);
            $duBao7Ngay[] = [
                'ngay'            => $forecastDate,
                'duBaoNhap'       => $dNhap,
                'duBaoXuat'       => $dXuat,
                'duBaoCanCanRong' => round($dNhap - $dXuat, 2),
            ];
        }

        return [
            'series'     => $series,
            'duBao7Ngay' => $duBao7Ngay,
            'avgNhap'    => $soNgayKy > 0 ? round($sumNhap / $soNgayKy, 2) : 0.0,
            'avgXuat'    => $soNgayKy > 0 ? round($sumXuat / $soNgayKy, 2) : 0.0,
        ];
    }

    /**
     * Hồi quy tuyến tính đơn giản (OLS) dự báo $steps điểm tiếp theo.
     *
     * @param float[] $values
     * @return float[]
     */
    private function linearForecastNext(array $values, int $steps): array
    {
        $n = count($values);
        if ($n === 0) {
            return array_fill(0, $steps, 0.0);
        }
        if ($n === 1) {
            return array_fill(0, $steps, max(0.0, (float)$values[0]));
        }

        $meanX = ($n - 1) / 2.0;
        $meanY = array_sum($values) / $n;

        $sxx = 0.0;
        $sxy = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $dx = $i - $meanX;
            $sxx += $dx * $dx;
            $sxy += $dx * ((float)$values[$i] - $meanY);
        }

        $slope = $sxx > 0.0 ? ($sxy / $sxx) : 0.0;
        $intercept = $meanY - $slope * $meanX;

        $out = [];
        for ($k = 1; $k <= $steps; $k++) {
            $x = ($n - 1) + $k;
            $out[] = max(0.0, $intercept + $slope * $x);
        }
        return $out;
    }

    /**
     * Lấy toàn bộ lô tồn kho kèm cảnh báo HSD từ 2 Views chuẩn FEFO.
     * Luôn phân loại nhomHSD ('quaHan'|'khanCap14'|'canHan30'|'anToan').
     */
    private function getLoTonKhoTheoHSD(string $maKho, string $mucHSD): array
    {
        $hasKho = ($maKho !== 'ALL' && $maKho !== '');

        $hsdWhere = '';
        if ($mucHSD === 'CAN_HAN_30') {
            $hsdWhere = ' AND t.soNgayConLai <= 30 ';
        } elseif ($mucHSD === 'KHAN_CAP') {
            $hsdWhere = ' AND t.soNgayConLai < 15 ';
        } elseif ($mucHSD === 'CAN_HAN_15_30') {
            $hsdWhere = ' AND t.soNgayConLai >= 15 AND t.soNgayConLai <= 30 ';
        }

        $sql = "
            SELECT
                t.*,
                k.maKho,
                k.loaiKho,
                CASE
                    WHEN t.soNgayConLai <= 0 THEN 'quaHan'
                    WHEN t.soNgayConLai <= 14 THEN 'khanCap14'
                    WHEN t.soNgayConLai <= 30 THEN 'canHan30'
                    ELSE 'anToan'
                END AS nhomHSD
            FROM (
                SELECT
                    'Nguyên liệu' AS loaiHang,
                    nlv.maLoNL AS maLo,
                    nlv.maNL AS maMatHang,
                    nlv.tenNL AS tenMatHang,
                    nl.donViTinh,
                    nlv.tenKho,
                    nlv.maViTri,
                    nlv.slTon,
                    nlv.ngaySanXuat,
                    nlv.hanSuDung,
                    nlv.soNgayConLai,
                    CASE
                        WHEN nlv.soNgayConLai <= 0 THEN 'Quá hạn'
                        ELSE nlv.mucDoCanhBao
                    END AS mucDoCanhBao
                FROM v_NguyenLieuTonKhoCanHan nlv
                JOIN nguyenlieu nl ON nlv.maNL = nl.maNL

                UNION ALL

                SELECT
                    'Thành phẩm' AS loaiHang,
                    tpv.maLoTP AS maLo,
                    tpv.maTP AS maMatHang,
                    tpv.tenTP AS tenMatHang,
                    tp.donViTinh,
                    tpv.tenKho,
                    tpv.maViTri,
                    tpv.slTon,
                    tpv.ngaySanXuat,
                    tpv.hanSuDung,
                    tpv.soNgayConLai,
                    CASE
                        WHEN tpv.soNgayConLai <= 0 THEN 'Quá hạn'
                        ELSE tpv.mucDoCanhBao
                    END AS mucDoCanhBao
                FROM v_ThanhPhamTonKhoCanHan tpv
                JOIN thanhpham tp ON tpv.maTP = tp.maTP
            ) t
            JOIN vitrikho vt ON t.maViTri = vt.maViTri
            JOIN kho k ON vt.maKho = k.maKho
            WHERE 1=1
            " . ($hasKho ? " AND k.maKho = :maKho " : "") . "
            {$hsdWhere}
            ORDER BY t.soNgayConLai ASC, t.slTon DESC, t.maLo ASC
        ";

        $stmt = $this->conn->prepare($sql);
        if ($hasKho) {
            $stmt->bindValue(':maKho', $maKho);
        }
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Tính `shelfLifeHealth` KPI và `fefoAging` 4 phân tầng cho Nguyên liệu & Thành phẩm.
     */
    private function buildShelfLifeAndFefo(array $allLots): array
    {
        $createBlock = static function (): array {
            return [
                'quaHan'    => ['sl' => 0.0, 'pct' => 0.0, 'soLo' => 0],
                'khanCap14' => ['sl' => 0.0, 'pct' => 0.0, 'soLo' => 0],
                'canHan30'  => ['sl' => 0.0, 'pct' => 0.0, 'soLo' => 0],
                'anToan'    => ['sl' => 0.0, 'pct' => 0.0, 'soLo' => 0],
                'tongSL'    => 0.0,
            ];
        };

        $fefo = [
            'NguyenLieu' => $createBlock(),
            'ThanhPham'  => $createBlock(),
        ];

        $lotSets = [
            'NguyenLieu' => ['quaHan' => [], 'khanCap14' => [], 'canHan30' => [], 'anToan' => []],
            'ThanhPham'  => ['quaHan' => [], 'khanCap14' => [], 'canHan30' => [], 'anToan' => []],
        ];
        $kpiLotsCanHan = [];
        $kpiLotsKhanCap = [];
        $kpiLotsQuaHan = [];

        $slAnToan = 0.0;
        $slRuiRo = 0.0;
        $tongSlTon = 0.0;

        foreach ($allLots as $row) {
            $sl = (float)$row['slTon'];
            $days = (int)$row['soNgayConLai'];
            $nhom = (string)$row['nhomHSD'];
            $loaiKey = ($row['loaiHang'] === 'Nguyên liệu') ? 'NguyenLieu' : 'ThanhPham';
            $lotUniqueKey = $loaiKey . '|' . $row['maLo'];

            $tongSlTon += $sl;
            $fefo[$loaiKey][$nhom]['sl'] += $sl;
            $fefo[$loaiKey]['tongSL'] += $sl;
            $lotSets[$loaiKey][$nhom][$lotUniqueKey] = true;

            if ($days > 30) {
                $slAnToan += $sl;
            } else {
                $slRuiRo += $sl;
                $kpiLotsCanHan[$lotUniqueKey] = true;
                if ($days <= 0) {
                    $kpiLotsQuaHan[$lotUniqueKey] = true;
                    $kpiLotsKhanCap[$lotUniqueKey] = true;
                } elseif ($days < 15) {
                    $kpiLotsKhanCap[$lotUniqueKey] = true;
                }
            }
        }

        foreach (['NguyenLieu', 'ThanhPham'] as $loaiKey) {
            $total = $fefo[$loaiKey]['tongSL'];
            $fefo[$loaiKey]['tongSL'] = round($total, 2);
            foreach (['quaHan', 'khanCap14', 'canHan30', 'anToan'] as $bucket) {
                $sl = $fefo[$loaiKey][$bucket]['sl'];
                $fefo[$loaiKey][$bucket]['sl'] = round($sl, 2);
                $fefo[$loaiKey][$bucket]['pct'] = $total > 0 ? round(($sl / $total) * 100, 1) : 0.0;
                $fefo[$loaiKey][$bucket]['soLo'] = count($lotSets[$loaiKey][$bucket]);
            }
        }

        $safePercent = $tongSlTon > 0 ? round(($slAnToan / $tongSlTon) * 100, 1) : 0.0;
        $riskPercent = $tongSlTon > 0 ? round(($slRuiRo / $tongSlTon) * 100, 1) : 0.0;

        return [
            'shelfLifeHealth' => [
                'safePercent'   => $safePercent,
                'riskPercent'   => $riskPercent,
                'tongSlTon'     => round($tongSlTon, 2),
                'slAnToan'      => round($slAnToan, 2),
                'slRuiRo'       => round($slRuiRo, 2),
                'soLoCanHan'    => count($kpiLotsCanHan),
                'soLoKhanCap'   => count($kpiLotsKhanCap),
                'soLoQuaHan'    => count($kpiLotsQuaHan),
                'nlSafePercent' => $fefo['NguyenLieu']['anToan']['pct'],
                'tpSafePercent' => $fefo['ThanhPham']['anToan']['pct'],
            ],
            'fefoAging' => $fefo,
        ];
    }

    /**
     * Truy vấn tỷ lệ QC đạt chuẩn từ `bienbankiemdinh` (trangThaiBienBan = 'Đã xác nhận').
     */
    private function queryQcPeriod(string $maKho, string $tuNgay, string $denNgay): array
    {
        $hasKho = ($maKho !== 'ALL' && $maKho !== '');

        $khoCondition = $hasKho ? "
            AND (
                EXISTS (
                    SELECT 1 FROM lenhdieuphoinhap ldpn
                    WHERE ((bb.maLoNL IS NOT NULL AND ldpn.maLoNL = bb.maLoNL)
                        OR (bb.maLoTP IS NOT NULL AND ldpn.maLoTP = bb.maLoTP))
                      AND ldpn.maKhoTiepNhan = :maKho1
                )
                OR EXISTS (
                    SELECT 1 FROM tonkho tk
                    JOIN vitrikho vt ON tk.maViTri = vt.maViTri
                    WHERE ((bb.maLoNL IS NOT NULL AND tk.maLoNL = bb.maLoNL)
                        OR (bb.maLoTP IS NOT NULL AND tk.maLoTP = bb.maLoTP))
                      AND vt.maKho = :maKho2
                )
            )
        " : '';

        $sql = "
            SELECT
                COUNT(*) AS totalLots,
                SUM(CASE WHEN bb.ketQuaTongThe = 'Đạt' THEN 1 ELSE 0 END) AS passedLots,
                SUM(CASE WHEN bb.loaiKiemDinh = 'Nguyên liệu' THEN 1 ELSE 0 END) AS nccTotal,
                SUM(CASE WHEN bb.loaiKiemDinh = 'Nguyên liệu' AND bb.ketQuaTongThe = 'Đạt' THEN 1 ELSE 0 END) AS nccPassed,
                SUM(CASE WHEN bb.loaiKiemDinh = 'Thành phẩm' THEN 1 ELSE 0 END) AS sxTotal,
                SUM(CASE WHEN bb.loaiKiemDinh = 'Thành phẩm' AND bb.ketQuaTongThe = 'Đạt' THEN 1 ELSE 0 END) AS sxPassed
            FROM bienbankiemdinh bb
            WHERE bb.trangThaiBienBan = 'Đã xác nhận'
              AND DATE(bb.ngayKiemDinh) BETWEEN :tuNgay AND :denNgay
              {$khoCondition}
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':tuNgay', $tuNgay);
        $stmt->bindValue(':denNgay', $denNgay);
        if ($hasKho) {
            $stmt->bindValue(':maKho1', $maKho);
            $stmt->bindValue(':maKho2', $maKho);
        }
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $totalLots = (int)($row['totalLots'] ?? 0);
        $passedLots = (int)($row['passedLots'] ?? 0);
        $nccTotal = (int)($row['nccTotal'] ?? 0);
        $nccPassed = (int)($row['nccPassed'] ?? 0);
        $sxTotal = (int)($row['sxTotal'] ?? 0);
        $sxPassed = (int)($row['sxPassed'] ?? 0);

        return [
            'totalLots'   => $totalLots,
            'passedLots'  => $passedLots,
            'passRate'    => $totalLots > 0 ? round(($passedLots / $totalLots) * 100, 1) : null,
            'nccTotal'    => $nccTotal,
            'nccPassRate' => $nccTotal > 0 ? round(($nccPassed / $nccTotal) * 100, 1) : null,
            'sxTotal'     => $sxTotal,
            'sxPassRate'  => $sxTotal > 0 ? round(($sxPassed / $sxTotal) * 100, 1) : null,
        ];
    }

    /**
     * Xây dựng `qcPassRate` KPI có hỗ trợ lọc theo kho hoặc tổng thể kèm ghi chú rõ ràng.
     */
    private function buildQcPassRate(
        string $maKho,
        string $tenKhoDangChon,
        string $tuNgay,
        string $denNgay,
        string $prevTuNgay,
        string $prevDenNgay,
        bool $comparePrev
    ): array {
        $effectiveKho = $maKho;
        $cur = $this->queryQcPeriod($effectiveKho, $tuNgay, $denNgay);
        $note = ($maKho === 'ALL') ? 'Toàn nhà máy' : ('Lọc theo lô tại ' . $tenKhoDangChon);

        if ($maKho !== 'ALL' && $cur['totalLots'] === 0) {
            $factoryCur = $this->queryQcPeriod('ALL', $tuNgay, $denNgay);
            if ($factoryCur['totalLots'] > 0) {
                $cur = $factoryCur;
                $effectiveKho = 'ALL';
                $note = 'Biên bản QC chưa gắn kho ' . $maKho . ' — hiển thị tổng thể toàn nhà máy';
            }
        }

        $prevPassRate = null;
        $deltaPercent = null;
        if ($comparePrev) {
            $prev = $this->queryQcPeriod($effectiveKho, $prevTuNgay, $prevDenNgay);
            $prevPassRate = $prev['passRate'];
            if ($cur['passRate'] !== null && $prevPassRate !== null) {
                $deltaPercent = round($cur['passRate'] - $prevPassRate, 1);
            }
        }

        return [
            'passRate'     => $cur['passRate'],
            'prevPassRate' => $prevPassRate,
            'deltaPercent' => $deltaPercent,
            'totalLots'    => $cur['totalLots'],
            'passedLots'   => $cur['passedLots'],
            'nccPassRate'  => $cur['nccPassRate'],
            'nccTotal'     => $cur['nccTotal'],
            'sxPassRate'   => $cur['sxPassRate'],
            'sxTotal'      => $cur['sxTotal'],
            'note'         => $note,
        ];
    }

    /**
     * Tổng hợp tổn thất & dữ liệu Pareto rủi ro cho 1 kỳ [tuNgay, denNgay].
     */
    private function queryRiskAggregates(string $maKho, string $tuNgay, string $denNgay): array
    {
        $hasKho = ($maKho !== 'ALL' && $maKho !== '');

        // 1. Hàng hỏng (bienbanxulyhanghong + chitietxulyhanghong)
        if ($hasKho) {
            $sqlHong = "
                SELECT
                    DATE(bb.ngayLap) AS ngay,
                    bb.trangThai,
                    COUNT(DISTINCT bb.maBienBan) AS soHoSo,
                    COALESCE(SUM(ct.soLuongHong), 0) AS tongSL
                FROM bienbanxulyhanghong bb
                JOIN chitietxulyhanghong ct ON bb.maBienBan = ct.maBienBan
                JOIN vitrikho vt ON ct.maViTri = vt.maViTri
                WHERE bb.trangThai IN ('Chờ duyệt', 'Đã duyệt')
                  AND vt.maKho = :maKho
                  AND DATE(bb.ngayLap) BETWEEN :tuNgay AND :denNgay
                GROUP BY DATE(bb.ngayLap), bb.trangThai
            ";
        } else {
            $sqlHong = "
                SELECT
                    DATE(bb.ngayLap) AS ngay,
                    bb.trangThai,
                    COUNT(*) AS soHoSo,
                    COALESCE(SUM(bb.soLuongXuLy), 0) AS tongSL
                FROM bienbanxulyhanghong bb
                WHERE bb.trangThai IN ('Chờ duyệt', 'Đã duyệt')
                  AND DATE(bb.ngayLap) BETWEEN :tuNgay AND :denNgay
                GROUP BY DATE(bb.ngayLap), bb.trangThai
            ";
        }
        $stmtHong = $this->conn->prepare($sqlHong);
        $stmtHong->bindValue(':tuNgay', $tuNgay);
        $stmtHong->bindValue(':denNgay', $denNgay);
        if ($hasKho) {
            $stmtHong->bindValue(':maKho', $maKho);
        }
        $stmtHong->execute();
        $hongRows = $stmtHong->fetchAll(PDO::FETCH_ASSOC);

        // 2. Đề nghị tiêu hủy (denghitieuhuy)
        $sqlTieuHuy = "
            SELECT
                DATE(dn.ngayDeNghi) AS ngay,
                dn.trangThai,
                COUNT(*) AS soHoSo,
                COALESCE(SUM(dn.soLuong), 0) AS tongSL
            FROM denghitieuhuy dn
            JOIN tonkho tk ON dn.maTonKho = tk.maTonKho
            JOIN vitrikho vt ON tk.maViTri = vt.maViTri
            WHERE dn.trangThai IN ('Chờ duyệt', 'Đã duyệt', 'Đã tiêu hủy')
              AND DATE(dn.ngayDeNghi) BETWEEN :tuNgay AND :denNgay
              " . ($hasKho ? " AND vt.maKho = :maKho " : "") . "
            GROUP BY DATE(dn.ngayDeNghi), dn.trangThai
        ";
        $stmtTH = $this->conn->prepare($sqlTieuHuy);
        $stmtTH->bindValue(':tuNgay', $tuNgay);
        $stmtTH->bindValue(':denNgay', $denNgay);
        if ($hasKho) {
            $stmtTH->bindValue(':maKho', $maKho);
        }
        $stmtTH->execute();
        $thRows = $stmtTH->fetchAll(PDO::FETCH_ASSOC);

        // 3. Chênh lệch kiểm kê (bienbanxulychenhlech + chitietxulychenhlech)
        $sqlChenhLech = "
            SELECT
                DATE(xl.ngayXuLy) AS ngay,
                xl.trangThai,
                COUNT(DISTINCT xl.maBienBanXuLy) AS soHoSo,
                COALESCE(SUM(ABS(ct.soLuongChenhLech)), 0) AS tongAbsSL,
                COALESCE(SUM(CASE WHEN ct.soLuongChenhLech < 0 THEN ABS(ct.soLuongChenhLech) ELSE 0 END), 0) AS tongLechAm
            FROM bienbanxulychenhlech xl
            JOIN chitietxulychenhlech ct ON xl.maBienBanXuLy = ct.maBienBanXuLy
            JOIN tonkho tk ON ct.maTonKho = tk.maTonKho
            JOIN vitrikho vt ON tk.maViTri = vt.maViTri
            WHERE xl.trangThai IN ('Chờ duyệt', 'Đã duyệt')
              AND DATE(xl.ngayXuLy) BETWEEN :tuNgay AND :denNgay
              " . ($hasKho ? " AND vt.maKho = :maKho " : "") . "
            GROUP BY DATE(xl.ngayXuLy), xl.trangThai
        ";
        $stmtCL = $this->conn->prepare($sqlChenhLech);
        $stmtCL->bindValue(':tuNgay', $tuNgay);
        $stmtCL->bindValue(':denNgay', $denNgay);
        if ($hasKho) {
            $stmtCL->bindValue(':maKho', $maKho);
        }
        $stmtCL->execute();
        $clRows = $stmtCL->fetchAll(PDO::FETCH_ASSOC);

        // 4. Xuất bổ sung (yeucauxuatbosung)
        $sqlBoSung = "
            SELECT
                ycbs.trangThai,
                COUNT(*) AS soHoSo,
                COALESCE(SUM(ycbs.soLuongXuatBoSung), 0) AS tongSL
            FROM yeucauxuatbosung ycbs
            LEFT JOIN phieuxuatkho pxk ON ycbs.maPXKGoc = pxk.maPXK
            WHERE ycbs.trangThai IN ('Chờ duyệt', 'Đã duyệt')
              AND ycbs.ngayYeuCau BETWEEN :tuNgay AND :denNgay
              " . ($hasKho ? " AND pxk.maKho = :maKho " : "") . "
            GROUP BY ycbs.trangThai
        ";
        $stmtBS = $this->conn->prepare($sqlBoSung);
        $stmtBS->bindValue(':tuNgay', $tuNgay);
        $stmtBS->bindValue(':denNgay', $denNgay);
        if ($hasKho) {
            $stmtBS->bindValue(':maKho', $maKho);
        }
        $stmtBS->execute();
        $bsRows = $stmtBS->fetchAll(PDO::FETCH_ASSOC);

        $dailyLoss = [];
        $slHong = 0.0;
        $hongDa = 0.0;
        $hongCho = 0.0;
        $hongHoSo = 0;
        foreach ($hongRows as $r) {
            $val = (float)$r['tongSL'];
            $slHong += $val;
            $hongHoSo += (int)$r['soHoSo'];
            if ($r['trangThai'] === 'Chờ duyệt') {
                $hongCho += $val;
            } else {
                $hongDa += $val;
            }
            $dailyLoss[$r['ngay']] = ($dailyLoss[$r['ngay']] ?? 0.0) + $val;
        }

        $slTieuHuy = 0.0;
        $thDa = 0.0;
        $thCho = 0.0;
        $thHoSo = 0;
        foreach ($thRows as $r) {
            $val = (float)$r['tongSL'];
            $slTieuHuy += $val;
            $thHoSo += (int)$r['soHoSo'];
            if ($r['trangThai'] === 'Chờ duyệt') {
                $thCho += $val;
            } else {
                $thDa += $val;
            }
            $dailyLoss[$r['ngay']] = ($dailyLoss[$r['ngay']] ?? 0.0) + $val;
        }

        $slLechAmKiemKe = 0.0;
        $clDa = 0.0;
        $clCho = 0.0;
        $clHoSo = 0;
        foreach ($clRows as $r) {
            $absVal = (float)$r['tongAbsSL'];
            $lechAm = (float)$r['tongLechAm'];
            $slLechAmKiemKe += $lechAm;
            $clHoSo += (int)$r['soHoSo'];
            if ($r['trangThai'] === 'Chờ duyệt') {
                $clCho += $absVal;
            } else {
                $clDa += $absVal;
            }
            $dailyLoss[$r['ngay']] = ($dailyLoss[$r['ngay']] ?? 0.0) + $lechAm;
        }

        $bsDa = 0.0;
        $bsCho = 0.0;
        $bsHoSo = 0;
        foreach ($bsRows as $r) {
            $val = (float)$r['tongSL'];
            $bsHoSo += (int)$r['soHoSo'];
            if ($r['trangThai'] === 'Chờ duyệt') {
                $bsCho += $val;
            } else {
                $bsDa += $val;
            }
        }

        $pareto = [
            [
                'nhom'     => 'Hàng hỏng',
                'key'      => 'Hàng hỏng',
                'slDaXuLy' => round($hongDa, 2),
                'slChoXuLy'=> round($hongCho, 2),
                'tongSL'   => round($hongDa + $hongCho, 2),
                'soHoSo'   => $hongHoSo,
            ],
            [
                'nhom'     => 'Tiêu hủy',
                'key'      => 'Tiêu hủy',
                'slDaXuLy' => round($thDa, 2),
                'slChoXuLy'=> round($thCho, 2),
                'tongSL'   => round($thDa + $thCho, 2),
                'soHoSo'   => $thHoSo,
            ],
            [
                'nhom'     => 'Chênh lệch kiểm kê',
                'key'      => 'Chênh lệch kiểm kê',
                'slDaXuLy' => round($clDa, 2),
                'slChoXuLy'=> round($clCho, 2),
                'tongSL'   => round($clDa + $clCho, 2),
                'soHoSo'   => $clHoSo,
            ],
            [
                'nhom'     => 'Xuất bổ sung',
                'key'      => 'Xuất bổ sung',
                'slDaXuLy' => round($bsDa, 2),
                'slChoXuLy'=> round($bsCho, 2),
                'tongSL'   => round($bsDa + $bsCho, 2),
                'soHoSo'   => $bsHoSo,
            ],
        ];

        usort($pareto, static function (array $a, array $b): int {
            $cmp = $b['tongSL'] <=> $a['tongSL'];
            return $cmp !== 0 ? $cmp : ($b['soHoSo'] <=> $a['soHoSo']);
        });

        $tongTonThat = $slHong + $slTieuHuy + $slLechAmKiemKe;

        return [
            'slHong'          => round($slHong, 2),
            'slTieuHuy'       => round($slTieuHuy, 2),
            'slLechAmKiemKe'  => round($slLechAmKiemKe, 2),
            'tongTonThat'     => round($tongTonThat, 2),
            'dailyLoss'       => $dailyLoss,
            'riskPareto'      => $pareto,
        ];
    }

    /**
     * Tính áp lực sức chứa & dự báo chạm ngưỡng 90% cho từng kho.
     */
    private function buildWarehousePressure(array $dsKho, string $tuNgay, string $denNgay, int $soNgayKy): array
    {
        $sqlNhapKho = "
            SELECT
                ldpn.maKhoTiepNhan AS maKho,
                COALESCE(SUM(pnk.slThucNhap), 0) AS tongNhap
            FROM phieunhapkho pnk
            JOIN lenhdieuphoinhap ldpn ON pnk.maLenhDieuPhoi = ldpn.maLenhDieuPhoi
            WHERE pnk.trangThai = 'Hoàn tất'
              AND DATE(pnk.ngayNhapThucTe) BETWEEN :tuNgay AND :denNgay
            GROUP BY ldpn.maKhoTiepNhan
        ";
        $stmtN = $this->conn->prepare($sqlNhapKho);
        $stmtN->bindValue(':tuNgay', $tuNgay);
        $stmtN->bindValue(':denNgay', $denNgay);
        $stmtN->execute();
        $nhapMap = [];
        foreach ($stmtN->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $nhapMap[$r['maKho']] = (float)$r['tongNhap'];
        }

        $sqlXuatKho = "
            SELECT
                pxk.maKho,
                COALESCE(SUM(pxk.tongSoLuong), 0) AS tongXuat
            FROM phieuxuatkho pxk
            WHERE pxk.trangThai = 'Hoàn tất'
              AND DATE(pxk.ngayXuat) BETWEEN :tuNgay AND :denNgay
            GROUP BY pxk.maKho
        ";
        $stmtX = $this->conn->prepare($sqlXuatKho);
        $stmtX->bindValue(':tuNgay', $tuNgay);
        $stmtX->bindValue(':denNgay', $denNgay);
        $stmtX->execute();
        $xuatMap = [];
        foreach ($stmtX->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $xuatMap[$r['maKho']] = (float)$r['tongXuat'];
        }

        $result = [];
        foreach ($dsKho as $k) {
            $maKho = (string)$k['maKho'];
            $cur = (float)$k['sucChuaHienTai'];
            $max = (float)$k['sucChuaToiDa'];
            $tyLeLapDay = $max > 0 ? round(($cur / $max) * 100, 1) : 0.0;

            $nhapTBNgay = $soNgayKy > 0 ? round(($nhapMap[$maKho] ?? 0.0) / $soNgayKy, 2) : 0.0;
            $xuatTBNgay = $soNgayKy > 0 ? round(($xuatMap[$maKho] ?? 0.0) / $soNgayKy, 2) : 0.0;
            $tocDoTangRongNgay = round($nhapTBNgay - $xuatTBNgay, 2);

            $duBaoSoNgayCham90 = null;
            if ($tocDoTangRongNgay > 0.0 && $tyLeLapDay < 90.0 && $max > 0.0) {
                $target90 = 0.90 * $max;
                $remaining = $target90 - $cur;
                $duBaoSoNgayCham90 = $remaining > 0 ? (int)ceil($remaining / $tocDoTangRongNgay) : 0;
            }

            if ($tyLeLapDay >= 85.0) {
                $trangThaiDuBao = 'Quá tải (>=85%)';
            } elseif ($tocDoTangRongNgay > 0.0) {
                $trangThaiDuBao = 'Tăng nhanh';
            } elseif ($tocDoTangRongNgay < 0.0) {
                $trangThaiDuBao = 'Đang giải phóng';
            } else {
                $trangThaiDuBao = 'Ổn định';
            }

            $result[] = [
                'maKho'             => $maKho,
                'tenKho'            => (string)$k['tenKho'],
                'loaiKho'           => (string)$k['loaiKho'],
                'trangThai'         => (string)$k['trangThai'],
                'sucChuaHienTai'    => $cur,
                'sucChuaToiDa'      => $max,
                'tyLeLapDay'        => $tyLeLapDay,
                'nhapTBNgay'        => $nhapTBNgay,
                'xuatTBNgay'        => $xuatTBNgay,
                'tocDoTangRongNgay' => $tocDoTangRongNgay,
                'duBaoSoNgayCham90' => $duBaoSoNgayCham90,
                'trangThaiDuBao'    => $trangThaiDuBao,
            ];
        }

        return $result;
    }

    /**
     * Ma trận kiểm soát tồn kho (Tồn thực tế vs Định mức Min vs Tốc độ xuất kỳ).
     */
    private function buildInventoryMatrix(string $maKho, ?array $selectedKhoInfo, string $tuNgay, string $denNgay, int $soNgayKy): array
    {
        $hasKho = ($maKho !== 'ALL' && $maKho !== '');

        $sql = "
            SELECT * FROM (
                SELECT
                    nl.maNL AS ma,
                    nl.tenNL AS ten,
                    'Nguyên liệu' AS loai,
                    nl.donViTinh,
                    nl.loaiKhoBaoQuan AS dkBaoQuan,
                    CAST(nl.dinhMucToiThieu AS DECIMAL(12,2)) AS dinhMucMin,
                    COALESCE((
                        SELECT SUM(tk.slTon)
                        FROM tonkho tk
                        JOIN longuyenlieu lonl ON tk.maLoNL = lonl.maLoNL
                        JOIN vitrikho vt ON tk.maViTri = vt.maViTri
                        WHERE lonl.maNL = nl.maNL
                          AND tk.slTon > 0
                          " . ($hasKho ? " AND vt.maKho = :khoTonNL " : "") . "
                    ), 0) AS tonHienTai,
                    COALESCE((
                        SELECT SUM(ctpx.soLuongThucXuat)
                        FROM chitietphieuxuat ctpx
                        JOIN phieuxuatkho pxk ON ctpx.maPXK = pxk.maPXK
                        JOIN longuyenlieu lonl ON ctpx.maLoNL = lonl.maLoNL
                        WHERE lonl.maNL = nl.maNL
                          AND pxk.trangThai = 'Hoàn tất'
                          AND DATE(pxk.ngayXuat) BETWEEN :tuNL AND :denNL
                          " . ($hasKho ? " AND pxk.maKho = :khoXuatNL " : "") . "
                    ), 0) AS tongXuatKy
                FROM nguyenlieu nl
                WHERE nl.trangThai = 'Hoạt động'

                UNION ALL

                SELECT
                    tp.maTP AS ma,
                    tp.tenTP AS ten,
                    'Thành phẩm' AS loai,
                    tp.donViTinh,
                    'Thường' AS dkBaoQuan,
                    CAST(tp.soLuongToiThieu AS DECIMAL(12,2)) AS dinhMucMin,
                    COALESCE((
                        SELECT SUM(tk.slTon)
                        FROM tonkho tk
                        JOIN lothanhpham lotp ON tk.maLoTP = lotp.maLoTP
                        JOIN vitrikho vt ON tk.maViTri = vt.maViTri
                        WHERE lotp.maTP = tp.maTP
                          AND tk.slTon > 0
                          " . ($hasKho ? " AND vt.maKho = :khoTonTP " : "") . "
                    ), 0) AS tonHienTai,
                    COALESCE((
                        SELECT SUM(ctpx.soLuongThucXuat)
                        FROM chitietphieuxuat ctpx
                        JOIN phieuxuatkho pxk ON ctpx.maPXK = pxk.maPXK
                        JOIN lothanhpham lotp ON ctpx.maLoTP = lotp.maLoTP
                        WHERE lotp.maTP = tp.maTP
                          AND pxk.trangThai = 'Hoàn tất'
                          AND DATE(pxk.ngayXuat) BETWEEN :tuTP AND :denTP
                          " . ($hasKho ? " AND pxk.maKho = :khoXuatTP " : "") . "
                    ), 0) AS tongXuatKy
                FROM thanhpham tp
                WHERE tp.trangThai = 'Hoạt động'
            ) mat
            ORDER BY mat.loai ASC, mat.ma ASC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':tuNL', $tuNgay);
        $stmt->bindValue(':denNL', $denNgay);
        $stmt->bindValue(':tuTP', $tuNgay);
        $stmt->bindValue(':denTP', $denNgay);
        if ($hasKho) {
            $stmt->bindValue(':khoTonNL', $maKho);
            $stmt->bindValue(':khoXuatNL', $maKho);
            $stmt->bindValue(':khoTonTP', $maKho);
            $stmt->bindValue(':khoXuatTP', $maKho);
        }
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $loaiKho = $selectedKhoInfo['loaiKho'] ?? '';
        $dkKho = $selectedKhoInfo['dieuKienBaoQuan'] ?? '';

        $matrix = [];
        foreach ($rows as $r) {
            $ton = (float)$r['tonHienTai'];
            $xuatKy = (float)$r['tongXuatKy'];
            $min = (float)$r['dinhMucMin'];

            // Khi lọc theo 1 kho cụ thể, chỉ giữ các mặt hàng thuộc loại kho / điều kiện bảo quản hoặc đang có phát sinh tại kho đó
            if ($hasKho && $selectedKhoInfo !== null) {
                $isRelevant = ($ton > 0.0 || $xuatKy > 0.0);
                if (!$isRelevant) {
                    if ($loaiKho === 'Kho NVL' && $r['loai'] === 'Nguyên liệu' && $r['dkBaoQuan'] === $dkKho) {
                        $isRelevant = true;
                    } elseif ($loaiKho === 'Kho Thành phẩm' && $r['loai'] === 'Thành phẩm') {
                        $isRelevant = true;
                    }
                }
                if (!$isRelevant) {
                    continue;
                }
            }

            $xuatTBNgay = $soNgayKy > 0 ? round($xuatKy / $soNgayKy, 2) : 0.0;
            $rawXuatTB = $soNgayKy > 0 ? ($xuatKy / $soNgayKy) : 0.0;
            $heSoAnToan = $min > 0.0 ? round($ton / $min, 2) : 0.0;
            $soNgayDuKienHet = $rawXuatTB > 0.0 ? round($ton / $rawXuatTB, 1) : null;

            if (($min > 0.0 && $ton < $min) || ($soNgayDuKienHet !== null && $soNgayDuKienHet < 14.0)) {
                $vung = 'Nguy cơ đứt hàng';
            } elseif ($xuatKy > 0.0 && ($soNgayDuKienHet === null || $soNgayDuKienHet <= 180.0)) {
                $vung = 'Chủ lực khỏe';
            } elseif ($ton > 0.0 && (($xuatKy == 0.0 && ($min == 0.0 || $heSoAnToan >= 2.0)) || ($soNgayDuKienHet !== null && $soNgayDuKienHet > 180.0 && $heSoAnToan >= 3.0))) {
                $vung = 'Ứ đọng vốn';
            } else {
                $vung = 'Biến động thấp';
            }

            $matrix[] = [
                'ma'              => (string)$r['ma'],
                'ten'             => (string)$r['ten'],
                'loai'            => (string)$r['loai'],
                'donViTinh'       => (string)$r['donViTinh'],
                'tonHienTai'      => round($ton, 2),
                'dinhMucMin'      => round($min, 2),
                'tongXuatKy'      => round($xuatKy, 2),
                'xuatTBNgay'      => $xuatTBNgay,
                'heSoAnToan'      => $heSoAnToan,
                'soNgayDuKienHet' => $soNgayDuKienHet,
                'vungQuanTri'     => $vung,
            ];
        }

        return $matrix;
    }

    /**
     * Danh sách chi tiết các sự cố, chênh lệch, hàng hỏng, tiêu hủy & xuất bổ sung trong kỳ.
     */
    public function getThongKeRuiRoChenhLech(string $maKho, string $tuNgay, string $denNgay): array
    {
        $hasKho = ($maKho !== 'ALL' && $maKho !== '');

        $sql = "
            SELECT * FROM (
                SELECT
                    'Hao hụt nhập kho' AS nhomSuCo,
                    'Chênh lệch kiểm kê' AS riskGroup,
                    pnk.maPNK AS maChungTu,
                    pnk.ngayNhapThucTe AS ngayGhiNhan,
                    k.tenKho,
                    (SELECT GROUP_CONCAT(ct.maViTri ORDER BY ct.maChiTiet SEPARATOR ', ') FROM chitietphieunhap ct WHERE ct.maPNK = pnk.maPNK) AS viTri,
                    pnk.soLuongChenhLech AS soLuongAnhHuong,
                    COALESCE(nl.donViTinh, tp.donViTinh, '') AS donViTinh,
                    COALESCE(pnk.lyDoChenhLech, pnk.ghiChu, 'Chênh lệch thực nhập') AS noiDung,
                    nv.hoTen AS nguoiLap,
                    pnk.trangThai
                FROM phieunhapkho pnk
                JOIN lenhdieuphoinhap ldpn ON pnk.maLenhDieuPhoi = ldpn.maLenhDieuPhoi
                LEFT JOIN longuyenlieu lonl ON ldpn.maLoNL = lonl.maLoNL
                LEFT JOIN nguyenlieu nl ON lonl.maNL = nl.maNL
                LEFT JOIN lothanhpham lotp ON ldpn.maLoTP = lotp.maLoTP
                LEFT JOIN thanhpham tp ON lotp.maTP = tp.maTP
                JOIN kho k ON ldpn.maKhoTiepNhan = k.maKho
                JOIN nhanvien nv ON pnk.nguoiLap = nv.maNV
                WHERE pnk.trangThai = 'Hoàn tất'
                  AND pnk.soLuongChenhLech > 0
                  AND DATE(pnk.ngayNhapThucTe) BETWEEN :tu1 AND :den1
                  " . ($hasKho ? " AND k.maKho = :kho1 " : "") . "

                UNION ALL

                SELECT
                    'Thiếu hàng khi xuất' AS nhomSuCo,
                    'Xuất bổ sung' AS riskGroup,
                    bb.maBienBan AS maChungTu,
                    bb.ngayLap AS ngayGhiNhan,
                    k.tenKho,
                    pxk.maPXK AS viTri,
                    bb.soLuongThieu AS soLuongAnhHuong,
                    COALESCE(MAX(COALESCE(nl.donViTinh, tp.donViTinh)), '') AS donViTinh,
                    bb.lyDoThieu AS noiDung,
                    nv.hoTen AS nguoiLap,
                    'Đã ghi nhận' AS trangThai
                FROM bienbanthieuhang bb
                JOIN phieuxuatkho pxk ON bb.maPXK = pxk.maPXK
                JOIN kho k ON pxk.maKho = k.maKho
                JOIN nhanvien nv ON bb.nguoiLap = nv.maNV
                LEFT JOIN chitietphieuxuat ctpx ON pxk.maPXK = ctpx.maPXK
                LEFT JOIN longuyenlieu lonl ON ctpx.maLoNL = lonl.maLoNL
                LEFT JOIN nguyenlieu nl ON lonl.maNL = nl.maNL
                LEFT JOIN lothanhpham lotp ON ctpx.maLoTP = lotp.maLoTP
                LEFT JOIN thanhpham tp ON lotp.maTP = tp.maTP
                WHERE DATE(bb.ngayLap) BETWEEN :tu2 AND :den2
                  " . ($hasKho ? " AND k.maKho = :kho2 " : "") . "
                GROUP BY bb.maBienBan, bb.ngayLap, k.tenKho, pxk.maPXK, bb.soLuongThieu, bb.lyDoThieu, nv.hoTen

                UNION ALL

                SELECT
                    'Xử lý hàng hỏng' AS nhomSuCo,
                    'Hàng hỏng' AS riskGroup,
                    bb.maBienBan AS maChungTu,
                    bb.ngayLap AS ngayGhiNhan,
                    COALESCE(GROUP_CONCAT(DISTINCT k.tenKho SEPARATOR ', '), '--') AS tenKho,
                    COALESCE(GROUP_CONCAT(DISTINCT ct.maViTri SEPARATOR ', '), '--') AS viTri,
                    " . ($hasKho ? " COALESCE(SUM(ct.soLuongHong), 0) " : " bb.soLuongXuLy ") . " AS soLuongAnhHuong,
                    COALESCE(GROUP_CONCAT(DISTINCT COALESCE(nl.donViTinh, tp.donViTinh) SEPARATOR '/'), '') AS donViTinh,
                    bb.lyDo AS noiDung,
                    nv.hoTen AS nguoiLap,
                    bb.trangThai
                FROM bienbanxulyhanghong bb
                JOIN nhanvien nv ON bb.nguoiLap = nv.maNV
                LEFT JOIN chitietxulyhanghong ct ON bb.maBienBan = ct.maBienBan
                LEFT JOIN longuyenlieu lonl ON ct.maLoNL = lonl.maLoNL
                LEFT JOIN nguyenlieu nl ON lonl.maNL = nl.maNL
                LEFT JOIN lothanhpham lotp ON ct.maLoTP = lotp.maLoTP
                LEFT JOIN thanhpham tp ON lotp.maTP = tp.maTP
                LEFT JOIN vitrikho vt ON ct.maViTri = vt.maViTri
                LEFT JOIN kho k ON vt.maKho = k.maKho
                WHERE DATE(bb.ngayLap) BETWEEN :tu3 AND :den3
                  " . ($hasKho ? " AND vt.maKho = :kho3 " : "") . "
                GROUP BY bb.maBienBan, bb.ngayLap, bb.soLuongXuLy, bb.lyDo, nv.hoTen, bb.trangThai

                UNION ALL

                SELECT
                    'Đề nghị tiêu hủy' AS nhomSuCo,
                    'Tiêu hủy' AS riskGroup,
                    dn.maDeNghi AS maChungTu,
                    dn.ngayDeNghi AS ngayGhiNhan,
                    k.tenKho,
                    tk.maViTri AS viTri,
                    dn.soLuong AS soLuongAnhHuong,
                    COALESCE(nl.donViTinh, tp.donViTinh, '') AS donViTinh,
                    dn.lyDo AS noiDung,
                    nv.hoTen AS nguoiLap,
                    dn.trangThai
                FROM denghitieuhuy dn
                JOIN tonkho tk ON dn.maTonKho = tk.maTonKho
                LEFT JOIN longuyenlieu lonl ON tk.maLoNL = lonl.maLoNL
                LEFT JOIN nguyenlieu nl ON lonl.maNL = nl.maNL
                LEFT JOIN lothanhpham lotp ON tk.maLoTP = lotp.maLoTP
                LEFT JOIN thanhpham tp ON lotp.maTP = tp.maTP
                JOIN vitrikho vt ON tk.maViTri = vt.maViTri
                JOIN kho k ON vt.maKho = k.maKho
                JOIN nhanvien nv ON dn.nguoiDeNghi = nv.maNV
                WHERE dn.trangThai <> 'Nháp'
                  AND DATE(dn.ngayDeNghi) BETWEEN :tu4 AND :den4
                  " . ($hasKho ? " AND k.maKho = :kho4 " : "") . "

                UNION ALL

                SELECT
                    'Chênh lệch kiểm kê' AS nhomSuCo,
                    'Chênh lệch kiểm kê' AS riskGroup,
                    xl.maBienBanXuLy AS maChungTu,
                    xl.ngayXuLy AS ngayGhiNhan,
                    COALESCE(GROUP_CONCAT(DISTINCT k.tenKho SEPARATOR ', '), '--') AS tenKho,
                    COALESCE(GROUP_CONCAT(DISTINCT tk.maViTri SEPARATOR ', '), '--') AS viTri,
                    COALESCE(SUM(ct.soLuongChenhLech), 0) AS soLuongAnhHuong,
                    COALESCE(GROUP_CONCAT(DISTINCT COALESCE(nl.donViTinh, tp.donViTinh) SEPARATOR '/'), '') AS donViTinh,
                    xl.nguyenNhan AS noiDung,
                    nv.hoTen AS nguoiLap,
                    xl.trangThai
                FROM bienbanxulychenhlech xl
                JOIN nhanvien nv ON xl.nguoiLap = nv.maNV
                LEFT JOIN chitietxulychenhlech ct ON xl.maBienBanXuLy = ct.maBienBanXuLy
                LEFT JOIN tonkho tk ON ct.maTonKho = tk.maTonKho
                LEFT JOIN longuyenlieu lonl ON tk.maLoNL = lonl.maLoNL
                LEFT JOIN nguyenlieu nl ON lonl.maNL = nl.maNL
                LEFT JOIN lothanhpham lotp ON tk.maLoTP = lotp.maLoTP
                LEFT JOIN thanhpham tp ON lotp.maTP = tp.maTP
                LEFT JOIN vitrikho vt ON tk.maViTri = vt.maViTri
                LEFT JOIN kho k ON vt.maKho = k.maKho
                WHERE xl.trangThai <> 'Nháp'
                  AND DATE(xl.ngayXuLy) BETWEEN :tu5 AND :den5
                  " . ($hasKho ? " AND vt.maKho = :kho5 " : "") . "
                GROUP BY xl.maBienBanXuLy, xl.ngayXuLy, xl.nguyenNhan, nv.hoTen, xl.trangThai

                UNION ALL

                SELECT
                    'Xuất bổ sung' AS nhomSuCo,
                    'Xuất bổ sung' AS riskGroup,
                    ycbs.maYeuCau AS maChungTu,
                    CAST(ycbs.ngayYeuCau AS DATETIME) AS ngayGhiNhan,
                    COALESCE(k.tenKho, 'Chưa gắn kho') AS tenKho,
                    COALESCE(ycbs.maPXKGoc, '--') AS viTri,
                    ycbs.soLuongXuatBoSung AS soLuongAnhHuong,
                    COALESCE(MAX(COALESCE(nl.donViTinh, tp.donViTinh)), '') AS donViTinh,
                    ycbs.lyDoYeuCau AS noiDung,
                    nv.hoTen AS nguoiLap,
                    ycbs.trangThai
                FROM yeucauxuatbosung ycbs
                JOIN nhanvien nv ON ycbs.nguoiYeuCau = nv.maNV
                LEFT JOIN phieuxuatkho pxk ON ycbs.maPXKGoc = pxk.maPXK
                LEFT JOIN kho k ON pxk.maKho = k.maKho
                LEFT JOIN chitietphieuxuat ctpx ON pxk.maPXK = ctpx.maPXK
                LEFT JOIN longuyenlieu lonl ON ctpx.maLoNL = lonl.maLoNL
                LEFT JOIN nguyenlieu nl ON lonl.maNL = nl.maNL
                LEFT JOIN lothanhpham lotp ON ctpx.maLoTP = lotp.maLoTP
                LEFT JOIN thanhpham tp ON lotp.maTP = tp.maTP
                WHERE ycbs.ngayYeuCau BETWEEN :tu6 AND :den6
                  " . ($hasKho ? " AND pxk.maKho = :kho6 " : "") . "
                GROUP BY ycbs.maYeuCau, ycbs.ngayYeuCau, k.tenKho, ycbs.maPXKGoc, ycbs.soLuongXuatBoSung, ycbs.lyDoYeuCau, nv.hoTen, ycbs.trangThai
            ) ruiro
            ORDER BY ngayGhiNhan DESC, maChungTu DESC
        ";

        $stmt = $this->conn->prepare($sql);
        for ($i = 1; $i <= 6; $i++) {
            $stmt->bindValue(":tu{$i}", $tuNgay);
            $stmt->bindValue(":den{$i}", $denNgay);
            if ($hasKho) {
                $stmt->bindValue(":kho{$i}", $maKho);
            }
        }
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['soLuongAnhHuong'] = (float)$row['soLuongAnhHuong'];
            $row['isProcessed'] = ($row['trangThai'] !== 'Chờ duyệt');
        }
        unset($row);

        return $rows;
    }

    /**
     * Sinh 3 câu nhận định điều hành ngắn gọn dựa trên dữ liệu thực tế.
     *
     * @return string[]
     */
    private function buildSmartNarrative(
        array $dio,
        array $warehousePressure,
        array $inventoryMatrix,
        array $shelfLifeHealth,
        bool $comparePrev
    ): array {
        // Câu 1: Xu hướng xuất & DIO
        if ($dio['value'] !== null) {
            $dioStr = number_format($dio['value'], 1, ',', '.');
            $xuatStr = number_format($dio['tongXuatKy'], 0, ',', '.');
            $xuatTBStr = number_format($dio['xuatTBNgay'], 1, ',', '.');
            $trendNote = '';
            if ($comparePrev && $dio['deltaDays'] !== null) {
                if ($dio['deltaDays'] > 0) {
                    $trendNote = ' (tăng ' . number_format($dio['deltaDays'], 1, ',', '.') . ' ngày so với kỳ trước)';
                } elseif ($dio['deltaDays'] < 0) {
                    $trendNote = ' (giảm ' . number_format(abs($dio['deltaDays']), 1, ',', '.') . ' ngày so với kỳ trước)';
                } else {
                    $trendNote = ' (đi ngang so với kỳ trước)';
                }
            }
            $sentence1 = "Tổng xuất kho đạt {$xuatStr} đơn vị (TB {$xuatTBStr}/ngày), tương ứng vòng quay tồn kho DIO {$dioStr} ngày{$trendNote}.";
        } else {
            $tonStr = number_format($dio['tongTonHienTai'], 0, ',', '.');
            $sentence1 = "Trong kỳ chưa phát sinh phiếu xuất hoàn tất (xuất TB 0/ngày); tồn kho hiện tại ở mức {$tonStr} đơn vị, chưa xác định DIO.";
        }

        // Câu 2: Áp lực sức chứa kho cao nhất (>= 75% hoặc ổn định)
        $topKho = null;
        foreach ($warehousePressure as $wp) {
            if ($wp['trangThai'] !== 'Hoạt động' && $topKho !== null) {
                continue;
            }
            if ($topKho === null || $wp['tyLeLapDay'] > $topKho['tyLeLapDay']) {
                $topKho = $wp;
            }
        }
        if ($topKho !== null && $topKho['tyLeLapDay'] >= 75.0) {
            $pctStr = number_format($topKho['tyLeLapDay'], 1, ',', '.');
            if ($topKho['tyLeLapDay'] >= 85.0) {
                $sentence2 = "{$topKho['tenKho']} đang chịu áp lực sức chứa cao nhất ở mức {$pctStr}% (>= 85%), cần ưu tiên giải phóng hoặc điều phối sang kho dự phòng.";
            } elseif ($topKho['duBaoSoNgayCham90'] !== null) {
                $sentence2 = "{$topKho['tenKho']} đạt {$pctStr}% sức chứa với tốc độ tăng ròng dương, dự kiến chạm ngưỡng 90% sau khoảng {$topKho['duBaoSoNgayCham90']} ngày.";
            } else {
                $sentence2 = "{$topKho['tenKho']} đang có tỷ lệ lấp đầy cao nhất ở mức {$pctStr}% (>= 75%), cần theo dõi sát lưu lượng nhập.";
            }
        } elseif ($topKho !== null) {
            $pctStr = number_format($topKho['tyLeLapDay'], 1, ',', '.');
            $sentence2 = "Áp lực sức chứa toàn hệ thống đang ổn định; kho sử dụng cao nhất là {$topKho['tenKho']} ở mức {$pctStr}%.";
        } else {
            $sentence2 = "Chưa ghi nhận dữ liệu sức chứa kho khả dụng trong hệ thống.";
        }

        // Câu 3: Mặt hàng dưới định mức Min & lô <= 30 ngày cần FEFO
        $underMinCount = 0;
        foreach ($inventoryMatrix as $item) {
            if ($item['dinhMucMin'] > 0 && $item['tonHienTai'] < $item['dinhMucMin']) {
                $underMinCount++;
            }
        }
        $soLoCanHan = (int)$shelfLifeHealth['soLoCanHan'];
        $soLoKhanCap = (int)$shelfLifeHealth['soLoKhanCap'];
        $sentence3 = "Có {$underMinCount} mặt hàng đang dưới định mức tồn tối thiểu và {$soLoCanHan} lô tồn kho còn hạn <= 30 ngày (gồm {$soLoKhanCap} lô khẩn cấp < 15 ngày) cần ưu tiên xuất FEFO.";

        return [$sentence1, $sentence2, $sentence3];
    }

    /**
     * Tổng hợp trọn bộ dữ liệu Dashboard cho Ban Giám Đốc.
     */
    public function layDuLieuBaoCao(
        string $maKho,
        string $tuNgay,
        string $denNgay,
        string $mucHSD = 'ALL',
        bool $comparePrev = true
    ): array {
        $d1 = new DateTimeImmutable($tuNgay);
        $d2 = new DateTimeImmutable($denNgay);
        $soNgayKy = max(1, (int)$d1->diff($d2)->days + 1);

        $prevDen = $d1->modify('-1 day');
        $prevTu = $prevDen->modify('-' . ($soNgayKy - 1) . ' days');
        $prevTuNgay = $prevTu->format('Y-m-d');
        $prevDenNgay = $prevDen->format('Y-m-d');

        $dsKho = $this->getDSKho();
        $selectedKhoInfo = null;
        $tenKhoDangChon = 'Tất cả các kho';
        if ($maKho !== 'ALL' && $maKho !== '') {
            foreach ($dsKho as $k) {
                if ((string)$k['maKho'] === $maKho) {
                    $selectedKhoInfo = $k;
                    $tenKhoDangChon = (string)$k['tenKho'];
                    break;
                }
            }
            if ($selectedKhoInfo === null) {
                $tenKhoDangChon = $maKho;
            }
        } else {
            $maKho = 'ALL';
        }

        // 1. Trend & 7-day Forecast
        $trendForecast = $this->buildTrendAndForecast($maKho, $tuNgay, $denNgay, $soNgayKy);

        // 2. DIO & Nhập/Xuất KPI
        $tongTonHienTai = $this->getTongTonHienTai($maKho);
        $curNX = $this->getTongHopNhapXuatPeriod($maKho, $tuNgay, $denNgay);
        $rawXuatTBNgay = $curNX['tongXuat'] / $soNgayKy;
        $dioValue = $rawXuatTBNgay > 0.0 ? round($tongTonHienTai / $rawXuatTBNgay, 1) : null;

        $prevDioValue = null;
        $dioDeltaDays = null;
        $dioDeltaPercent = null;
        $prevXuatTBNgay = 0.0;
        $xuatDeltaPercent = null;
        $prevNX = ['tongNhap' => 0.0, 'tongXuat' => 0.0];

        if ($comparePrev) {
            $prevNX = $this->getTongHopNhapXuatPeriod($maKho, $prevTuNgay, $prevDenNgay);
            $rawPrevXuatTB = $prevNX['tongXuat'] / $soNgayKy;
            $prevXuatTBNgay = round($rawPrevXuatTB, 2);
            $prevDioValue = $rawPrevXuatTB > 0.0 ? round($tongTonHienTai / $rawPrevXuatTB, 1) : null;

            if ($dioValue !== null && $prevDioValue !== null) {
                $dioDeltaDays = round($dioValue - $prevDioValue, 1);
                if ($prevDioValue > 0.0) {
                    $dioDeltaPercent = round((($dioValue - $prevDioValue) / $prevDioValue) * 100, 1);
                }
            }
            if ($prevNX['tongXuat'] > 0.0) {
                $xuatDeltaPercent = round((($curNX['tongXuat'] - $prevNX['tongXuat']) / $prevNX['tongXuat']) * 100, 1);
            }
        }

        $dioSparkline = array_map(
            static fn(array $pt): float => (float)$pt['tongXuat'],
            $trendForecast['series']
        );

        $dioKpi = [
            'value'            => $dioValue,
            'prevValue'        => $prevDioValue,
            'deltaDays'        => $dioDeltaDays,
            'deltaPercent'     => $dioDeltaPercent,
            'tongTonHienTai'   => round($tongTonHienTai, 2),
            'xuatTBNgay'       => round($rawXuatTBNgay, 2),
            'prevXuatTBNgay'   => $prevXuatTBNgay,
            'xuatDeltaPercent' => $xuatDeltaPercent,
            'tongXuatKy'       => round($curNX['tongXuat'], 2),
            'tongNhapKy'       => round($curNX['tongNhap'], 2),
            'sparkline'        => $dioSparkline,
        ];

        // 3. Shelf Life Health & FEFO Aging (luôn quét toàn bộ lô đang tồn để tính KPI & phân tầng chuẩn)
        $allLots = $this->getLoTonKhoTheoHSD($maKho, 'ALL');
        $shelfFefo = $this->buildShelfLifeAndFefo($allLots);
        $dsLoCanHan = ($mucHSD === 'ALL')
            ? $allLots
            : $this->getLoTonKhoTheoHSD($maKho, $mucHSD);

        // 4. QC Pass Rate
        $qcPassRate = $this->buildQcPassRate(
            $maKho,
            $tenKhoDangChon,
            $tuNgay,
            $denNgay,
            $prevTuNgay,
            $prevDenNgay,
            $comparePrev
        );

        // 5. Shrinkage Rate & Risk Pareto
        $curRisk = $this->queryRiskAggregates($maKho, $tuNgay, $denNgay);
        $tongLuuLuong = round($curNX['tongNhap'] + $curNX['tongXuat'], 2);
        $shrinkRate = $tongLuuLuong > 0.0
            ? round(($curRisk['tongTonThat'] / $tongLuuLuong) * 100, 2)
            : 0.0;

        $prevShrinkRate = null;
        $shrinkDeltaPercent = null;
        if ($comparePrev) {
            $prevRisk = $this->queryRiskAggregates($maKho, $prevTuNgay, $prevDenNgay);
            $prevLuuLuong = $prevNX['tongNhap'] + $prevNX['tongXuat'];
            if ($prevLuuLuong > 0.0) {
                $prevShrinkRate = round(($prevRisk['tongTonThat'] / $prevLuuLuong) * 100, 2);
                $shrinkDeltaPercent = round($shrinkRate - $prevShrinkRate, 2);
            }
        }

        $shrinkSparkline = [];
        foreach ($trendForecast['series'] as $pt) {
            $shrinkSparkline[] = round((float)($curRisk['dailyLoss'][$pt['ngay']] ?? 0.0), 2);
        }

        $threshold = 1.5;
        $shrinkageKpi = [
            'rate'            => $shrinkRate,
            'prevRate'        => $prevShrinkRate,
            'deltaPercent'    => $shrinkDeltaPercent,
            'threshold'       => $threshold,
            'isOverThreshold' => ($shrinkRate > $threshold),
            'slHong'          => $curRisk['slHong'],
            'slTieuHuy'       => $curRisk['slTieuHuy'],
            'slLechAmKiemKe'  => $curRisk['slLechAmKiemKe'],
            'tongTonThat'     => $curRisk['tongTonThat'],
            'tongLuuLuong'    => $tongLuuLuong,
            'sparkline'       => $shrinkSparkline,
        ];

        // 6. Warehouse Pressure & Inventory Matrix
        $warehousePressure = $this->buildWarehousePressure($dsKho, $tuNgay, $denNgay, $soNgayKy);
        $inventoryMatrix = $this->buildInventoryMatrix($maKho, $selectedKhoInfo, $tuNgay, $denNgay, $soNgayKy);

        // 7. Detailed Risk List
        $dsRuiRoChenhLech = $this->getThongKeRuiRoChenhLech($maKho, $tuNgay, $denNgay);

        // 8. Smart Narrative
        $smartNarrative = $this->buildSmartNarrative(
            $dioKpi,
            $warehousePressure,
            $inventoryMatrix,
            $shelfFefo['shelfLifeHealth'],
            $comparePrev
        );

        return [
            'filters' => [
                'maKho'          => $maKho,
                'tenKhoDangChon' => $tenKhoDangChon,
                'tuNgay'         => $tuNgay,
                'denNgay'        => $denNgay,
                'prevTuNgay'     => $prevTuNgay,
                'prevDenNgay'    => $prevDenNgay,
                'soNgayKy'       => $soNgayKy,
                'mucHSD'         => $mucHSD,
                'comparePrev'    => $comparePrev,
            ],
            'dsKho'             => $dsKho,
            'smartNarrative'    => $smartNarrative,
            'kpis' => [
                'dio'             => $dioKpi,
                'shelfLifeHealth' => $shelfFefo['shelfLifeHealth'],
                'qcPassRate'      => $qcPassRate,
                'shrinkageRate'   => $shrinkageKpi,
            ],
            'trendForecast'     => $trendForecast,
            'warehousePressure' => $warehousePressure,
            'fefoAging'         => $shelfFefo['fefoAging'],
            'riskPareto'        => $curRisk['riskPareto'],
            'inventoryMatrix'   => $inventoryMatrix,
            'dsLoCanHan'        => $dsLoCanHan,
            'dsRuiRoChenhLech'  => $dsRuiRoChenhLech,
        ];
    }
}
