<?php
/**
 * =========================================================================
 * MODEL: mTonKho
 * Chức năng: Xem báo cáo tồn kho (CN026)
 * Use Case: UC 2.2 - Xem báo cáo tồn kho
 * Vai trò: Quản lý kho (VT02) & Ban giám đốc (VT06)
 * Nguyên tắc: 100% Real MySQL Data - Chỉ đọc (Read-only), Prepared Statements
 * =========================================================================
 */

class mTonKho
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = Database::getInstance()->getConnection();
    }

    /**
     * Lấy danh sách toàn bộ kho trong nhà máy kèm sức chứa.
     */
    public function getDanhSachKho(): array
    {
        $sql = "
            SELECT maKho, tenKho, loaiKho, dieuKienBaoQuan, diaChi, sucChuaToiDa, sucChuaHienTai, trangThai
            FROM kho
            ORDER BY FIELD(loaiKho, 'Kho NVL', 'Kho Thành phẩm', 'Kho Hàng lỗi'), maKho ASC
        ";
        return $this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Tổng hợp toàn bộ dữ liệu Báo cáo Tồn kho (CN026).
     */
    public function getBaoCaoTonKho(array $filters): array
    {
        $maKho         = trim((string)($filters['maKho'] ?? 'ALL'));
        $loaiMatHang   = strtoupper(trim((string)($filters['loaiMatHang'] ?? 'ALL')));
        $trangThaiHSD  = strtoupper(trim((string)($filters['trangThaiHSD'] ?? 'ALL')));
        $chiDuoiDM     = !empty($filters['chiDuoiDinhMuc']);
        $trangThaiTon  = strtoupper(trim((string)($filters['trangThaiTon'] ?? 'ALL')));
        $keyword       = trim((string)($filters['keyword'] ?? ''));

        if ($maKho === '') {
            $maKho = 'ALL';
        }
        if (!in_array($loaiMatHang, ['ALL', 'NL', 'TP'], true)) {
            $loaiMatHang = 'ALL';
        }
        if (!in_array($trangThaiHSD, ['ALL', 'QUA_HAN', 'KHAN_CAP', 'CAN_HAN', 'AN_TOAN'], true)) {
            $trangThaiHSD = 'ALL';
        }
        if (!in_array($trangThaiTon, ['ALL', 'KHA_DUNG', 'DANG_GIU', 'CHO_HUY'], true)) {
            $trangThaiTon = 'ALL';
        }

        $dsKho = $this->getDanhSachKho();
        $khoMap = [];
        foreach ($dsKho as $k) {
            $khoMap[$k['maKho']] = $k;
        }
        $tenKhoDangChon = ($maKho === 'ALL') ? 'Toàn nhà máy' : ($khoMap[$maKho]['tenKho'] ?? $maKho);

        // 1. Lấy toàn bộ tồn kho theo Lô & Vị trí kệ (từ v_NguyenLieuTonKhoCanHan & v_ThanhPhamTonKhoCanHan + tonkho/vitrikho)
        // Bước này lấy toàn bộ tập tồn thuộc phạm vi Kho & Đối tượng để tính chính xác tổng tồn cấp Mặt hàng vs Định mức tối thiểu
        $allLotsInScope = $this->getLotInventoryInScope($maKho, $loaiMatHang);

        // 2. Tổng hợp cấp Mặt hàng để so sánh với định mức tối thiểu (UC 2.2: cảnh báo định mức ở cấp mặt hàng)
        $itemTotals = [];
        foreach ($allLotsInScope as $lot) {
            $itemKey = $lot['itemKey'];
            if (!isset($itemTotals[$itemKey])) {
                $itemTotals[$itemKey] = [
                    'itemKey'         => $itemKey,
                    'loaiCode'        => $lot['loaiCode'],
                    'loaiMatHang'     => $lot['loaiMatHang'],
                    'maMatHang'       => $lot['maMatHang'],
                    'tenMatHang'      => $lot['tenMatHang'],
                    'nhomHang'        => $lot['nhomHang'],
                    'donViTinh'       => $lot['donViTinh'],
                    'dinhMucToiThieu' => $lot['dinhMucToiThieu'],
                    'tongTon'         => 0.0,
                    'tongTamGiu'      => 0.0,
                    'tongKhaDung'     => 0.0,
                    'soLo'            => 0,
                    'soLoCanhBaoHSD'  => 0,
                    'minDaysLeft'     => null,
                    'hsdSomNhat'      => null,
                    'danhSachKho'     => [],
                ];
            }
            $itemTotals[$itemKey]['tongTon']     += $lot['slTon'];
            $itemTotals[$itemKey]['tongTamGiu']  += $lot['soLuongTamGiu'];
            $itemTotals[$itemKey]['tongKhaDung'] += $lot['slKhaDung'];
            $itemTotals[$itemKey]['soLo']++;
            if ($lot['soNgayConLai'] <= 30) {
                $itemTotals[$itemKey]['soLoCanhBaoHSD']++;
            }
            if ($itemTotals[$itemKey]['minDaysLeft'] === null || $lot['soNgayConLai'] < $itemTotals[$itemKey]['minDaysLeft']) {
                $itemTotals[$itemKey]['minDaysLeft'] = $lot['soNgayConLai'];
                $itemTotals[$itemKey]['hsdSomNhat']  = $lot['hanSuDung'];
            }
            $itemTotals[$itemKey]['danhSachKho'][$lot['tenKho']] = true;
        }

        // Bổ sung các mặt hàng đang hoạt động có định mức tối thiểu > 0 nhưng tồn = 0 (nếu phù hợp bộ lọc)
        $activeCatalog = $this->getActiveItemsWithMinThreshold($loaiMatHang);
        foreach ($activeCatalog as $itemKey => $meta) {
            if (!isset($itemTotals[$itemKey])) {
                $itemTotals[$itemKey] = [
                    'itemKey'         => $itemKey,
                    'loaiCode'        => $meta['loaiCode'],
                    'loaiMatHang'     => $meta['loaiMatHang'],
                    'maMatHang'       => $meta['maMatHang'],
                    'tenMatHang'      => $meta['tenMatHang'],
                    'nhomHang'        => $meta['nhomHang'],
                    'donViTinh'       => $meta['donViTinh'],
                    'dinhMucToiThieu' => $meta['dinhMucToiThieu'],
                    'tongTon'         => 0.0,
                    'tongTamGiu'      => 0.0,
                    'tongKhaDung'     => 0.0,
                    'soLo'            => 0,
                    'soLoCanhBaoHSD'  => 0,
                    'minDaysLeft'     => null,
                    'hsdSomNhat'      => null,
                    'danhSachKho'     => [],
                ];
            }
        }

        // Xác định cờ dưới định mức ở cấp mặt hàng
        $duoiDinhMucMap = [];
        foreach ($itemTotals as $itemKey => &$it) {
            $it['tongTon']     = round($it['tongTon'], 2);
            $it['tongTamGiu']  = round($it['tongTamGiu'], 2);
            $it['tongKhaDung'] = round($it['tongKhaDung'], 2);
            $it['danhSachKhoText'] = !empty($it['danhSachKho']) ? implode(', ', array_keys($it['danhSachKho'])) : 'Chưa có tồn kho';
            unset($it['danhSachKho']);

            $minDM = (float)$it['dinhMucToiThieu'];
            $isBelowMin = ($minDM > 0 && $it['tongKhaDung'] < $minDM);
            $it['duoiDinhMuc'] = $isBelowMin;
            $it['chenhLechDinhMuc'] = round($it['tongKhaDung'] - $minDM, 2);
            $it['tyLeDinhMucPct'] = ($minDM > 0) ? round(($it['tongKhaDung'] / $minDM) * 100, 1) : null;
            $duoiDinhMucMap[$itemKey] = $isBelowMin;
        }
        unset($it);

        // 3. Áp dụng các bộ lọc chi tiết trên danh sách Lô & Vị trí kệ
        $kwLower = $keyword !== '' ? mb_strtolower($keyword, 'UTF-8') : '';
        $filteredLots = [];

        $kpiTonVatLy  = 0.0;
        $kpiTamGiu    = 0.0;
        $kpiKhaDung   = 0.0;
        $hsdCounts    = ['QUA_HAN' => 0, 'KHAN_CAP' => 0, 'CAN_HAN' => 0, 'AN_TOAN' => 0];
        $hsdVolumes   = ['QUA_HAN' => 0.0, 'KHAN_CAP' => 0.0, 'CAN_HAN' => 0.0, 'AN_TOAN' => 0.0];
        $unitSummary  = [];
        $khoAgg       = [];
        $uniqueLots   = [];
        $belowMinSet  = [];

        foreach ($allLotsInScope as $lot) {
            $isBelowMin = $duoiDinhMucMap[$lot['itemKey']] ?? false;
            $days = (int)$lot['soNgayConLai'];

            // Lọc Trạng thái HSD
            if ($trangThaiHSD === 'QUA_HAN' && $days > 0) {
                continue;
            }
            if ($trangThaiHSD === 'KHAN_CAP' && !($days > 0 && $days < 15)) {
                continue;
            }
            if ($trangThaiHSD === 'CAN_HAN' && !($days >= 15 && $days <= 30)) {
                continue;
            }
            if ($trangThaiHSD === 'AN_TOAN' && $days <= 30) {
                continue;
            }

            // Lọc Trạng thái tồn kho (Khả dụng / Đang giữ / Chờ hủy)
            if ($trangThaiTon === 'KHA_DUNG' && $lot['trangThaiTonKho'] !== 'Khả dụng') {
                continue;
            }
            if ($trangThaiTon === 'DANG_GIU' && $lot['trangThaiTonKho'] !== 'Đang giữ') {
                continue;
            }
            if ($trangThaiTon === 'CHO_HUY' && $lot['trangThaiTonKho'] !== 'Chờ hủy') {
                continue;
            }

            // Lọc Dưới định mức
            if ($chiDuoiDM && !$isBelowMin) {
                continue;
            }

            // Lọc Từ khóa (mã lô, mã mặt hàng, tên mặt hàng, vị trí, kho, NCC)
            if ($kwLower !== '') {
                $haystack = mb_strtolower(
                    $lot['maLo'] . ' ' . $lot['maMatHang'] . ' ' . $lot['tenMatHang'] . ' ' .
                    $lot['maViTri'] . ' ' . $lot['tenKho'] . ' ' . $lot['nguonGoc'],
                    'UTF-8'
                );
                if (mb_strpos($haystack, $kwLower) === false) {
                    continue;
                }
            }

            // Quy tắc tô màu UC 2.2:
            // ĐỎ: Lô quá hạn (days <= 0) HOẶC Mặt hàng dưới định mức tối thiểu
            // VÀNG: Lô cận hạn (0 < days <= 30)
            // TRẮNG: Lô bình thường (days > 30)
            $rowHighlight = 'NORMAL';
            if ($days <= 0 || $isBelowMin) {
                $rowHighlight = 'RED';
            } elseif ($days <= 30) {
                $rowHighlight = 'YELLOW';
            }

            $lot['duoiDinhMuc']  = $isBelowMin;
            $lot['rowHighlight'] = $rowHighlight;
            $filteredLots[] = $lot;

            // Cộng dồn KPI & Biểu đồ theo tập đã lọc
            $kpiTonVatLy += $lot['slTon'];
            $kpiTamGiu   += $lot['soLuongTamGiu'];
            $kpiKhaDung  += $lot['slKhaDung'];
            $uniqueLots[$lot['maLo']] = true;
            if ($isBelowMin) {
                $belowMinSet[$lot['itemKey']] = true;
            }

            if ($days <= 0) {
                $hsdCounts['QUA_HAN']++;
                $hsdVolumes['QUA_HAN'] += $lot['slTon'];
            } elseif ($days < 15) {
                $hsdCounts['KHAN_CAP']++;
                $hsdVolumes['KHAN_CAP'] += $lot['slTon'];
            } elseif ($days <= 30) {
                $hsdCounts['CAN_HAN']++;
                $hsdVolumes['CAN_HAN'] += $lot['slTon'];
            } else {
                $hsdCounts['AN_TOAN']++;
                $hsdVolumes['AN_TOAN'] += $lot['slTon'];
            }

            $dvt = $lot['donViTinh'];
            if (!isset($unitSummary[$dvt])) {
                $unitSummary[$dvt] = [
                    'donViTinh' => $dvt,
                    'soDongKe'  => 0,
                    'slTon'     => 0.0,
                    'tamGiu'    => 0.0,
                    'khaDung'   => 0.0,
                ];
            }
            $unitSummary[$dvt]['soDongKe']++;
            $unitSummary[$dvt]['slTon']   = round($unitSummary[$dvt]['slTon'] + $lot['slTon'], 2);
            $unitSummary[$dvt]['tamGiu']  = round($unitSummary[$dvt]['tamGiu'] + $lot['soLuongTamGiu'], 2);
            $unitSummary[$dvt]['khaDung'] = round($unitSummary[$dvt]['khaDung'] + $lot['slKhaDung'], 2);

            $mk = $lot['maKho'];
            if (!isset($khoAgg[$mk])) {
                $khoAgg[$mk] = ['khaDung' => 0.0, 'tamGiu' => 0.0, 'ton' => 0.0];
            }
            $khoAgg[$mk]['khaDung'] += $lot['slKhaDung'];
            $khoAgg[$mk]['tamGiu']  += $lot['soLuongTamGiu'];
            $khoAgg[$mk]['ton']     += $lot['slTon'];
        }

        // Lọc bảng Tổng hợp theo Mặt hàng & Định mức
        $filteredItemKeys = [];
        foreach ($filteredLots as $lot) {
            $filteredItemKeys[$lot['itemKey']] = true;
        }

        $itemSummaryRows = [];
        foreach ($itemTotals as $it) {
            if ($chiDuoiDM && !$it['duoiDinhMuc']) {
                continue;
            }
            if ($kwLower !== '') {
                $hay = mb_strtolower($it['maMatHang'] . ' ' . $it['tenMatHang'] . ' ' . $it['nhomHang'] . ' ' . $it['danhSachKhoText'], 'UTF-8');
                if (mb_strpos($hay, $kwLower) === false) {
                    continue;
                }
            }
            if ($trangThaiHSD === 'ALL' && $trangThaiTon === 'ALL') {
                if ($kwLower === '' || $it['soLo'] > 0 || $it['duoiDinhMuc']) {
                    $itemSummaryRows[] = $it;
                }
            } else {
                if (isset($filteredItemKeys[$it['itemKey']])) {
                    $itemSummaryRows[] = $it;
                }
            }
        }

        usort($itemSummaryRows, static function (array $a, array $b): int {
            if ($a['duoiDinhMuc'] !== $b['duoiDinhMuc']) {
                return $a['duoiDinhMuc'] ? -1 : 1;
            }
            $cmpTon = $b['tongTon'] <=> $a['tongTon'];
            return ($cmpTon !== 0) ? $cmpTon : strcmp($a['maMatHang'], $b['maMatHang']);
        });

        // 4. Dữ liệu sức chứa & vị trí kệ từ View v_TinhTrangSucChuaKeKho (lọc theo phạm vi kho)
        $shelfRows = $this->getShelfCapacityRows($maKho, '');

        // Tính công suất kho từ bảng kho & v_TinhTrangSucChuaKeKho
        $tongSucChuaToiDa = 0;
        $tongSucChuaHienTai = 0;
        $warehouseChart = [];
        foreach ($dsKho as $k) {
            if ($maKho !== 'ALL' && $k['maKho'] !== $maKho) {
                continue;
            }
            $maxCap = (int)$k['sucChuaToiDa'];
            $curCap = (int)$k['sucChuaHienTai'];
            $tongSucChuaToiDa += $maxCap;
            $tongSucChuaHienTai += $curCap;

            $agg = $khoAgg[$k['maKho']] ?? ['khaDung' => 0.0, 'tamGiu' => 0.0, 'ton' => 0.0];
            $warehouseChart[] = [
                'maKho'          => $k['maKho'],
                'tenKho'         => $k['tenKho'],
                'loaiKho'        => $k['loaiKho'],
                'khaDung'        => round($agg['khaDung'], 2),
                'tamGiu'         => round($agg['tamGiu'], 2),
                'sucChuaHienTai' => $curCap,
                'sucChuaToiDa'   => $maxCap,
                'tyLeLapDay'     => $maxCap > 0 ? round(($curCap / $maxCap) * 100, 1) : 0.0,
            ];
        }

        $totalShelfCount = count($shelfRows);
        $occupiedShelfCount = 0;
        $fullShelfCount = 0;
        foreach ($shelfRows as $s) {
            if ($s['trangThaiSuDung'] !== 'Trống') {
                $occupiedShelfCount++;
            }
            if ($s['trangThaiSuDung'] === 'Đầy') {
                $fullShelfCount++;
            }
        }

        $tongLoFiltered = count($filteredLots);
        $soLoAnToan = $hsdCounts['AN_TOAN'];
        $tyLeAnToanHSD = $tongLoFiltered > 0 ? round(($soLoAnToan / $tongLoFiltered) * 100, 1) : 0.0;
        $tyLeKhaDung = $kpiTonVatLy > 0 ? round(($kpiKhaDung / $kpiTonVatLy) * 100, 1) : 0.0;
        $tyLeLapDayKho = $tongSucChuaToiDa > 0 ? round(($tongSucChuaHienTai / $tongSucChuaToiDa) * 100, 1) : 0.0;

        $totalBelowMinItems = count(array_filter($itemSummaryRows, static fn($it) => $it['duoiDinhMuc']));

        return [
            'filters' => [
                'maKho'          => $maKho,
                'tenKhoDangChon' => $tenKhoDangChon,
                'loaiMatHang'    => $loaiMatHang,
                'trangThaiHSD'   => $trangThaiHSD,
                'trangThaiTon'   => $trangThaiTon,
                'chiDuoiDinhMuc' => $chiDuoiDM,
                'keyword'        => $keyword,
            ],
            'dsKho' => $dsKho,
            'kpis'  => [
                'tonKho' => [
                    'tongVatLy'   => round($kpiTonVatLy, 2),
                    'tongTamGiu'  => round($kpiTamGiu, 2),
                    'tongKhaDung' => round($kpiKhaDung, 2),
                    'tyLeKhaDung' => $tyLeKhaDung,
                    'soDongKe'    => $tongLoFiltered,
                    'soLoDuyNhat' => count($uniqueLots),
                ],
                'sucKhoeHSD' => [
                    'tyLeAnToan' => $tyLeAnToanHSD,
                    'quaHan'     => $hsdCounts['QUA_HAN'],
                    'khanCap'    => $hsdCounts['KHAN_CAP'],
                    'canHan'     => $hsdCounts['CAN_HAN'],
                    'anToan'     => $hsdCounts['AN_TOAN'],
                ],
                'dinhMuc' => [
                    'soMatHangDuoiDM' => $totalBelowMinItems,
                    'tongMatHang'     => count($itemSummaryRows),
                    'soDongAnhHuong'  => count($belowMinSet),
                ],
                'congSuatKho' => [
                    'tyLeLapDay'    => $tyLeLapDayKho,
                    'sucChuaHienTai' => $tongSucChuaHienTai,
                    'sucChuaToiDa'  => $tongSucChuaToiDa,
                    'tongKe'        => $totalShelfCount,
                    'keDangDung'    => $occupiedShelfCount,
                    'keDay'         => $fullShelfCount,
                ],
            ],
            'charts' => [
                'hsdHealth' => [
                    ['name' => 'Quá hạn (≤ 0N)',    'count' => $hsdCounts['QUA_HAN'],  'qty' => round($hsdVolumes['QUA_HAN'], 2)],
                    ['name' => 'Khẩn cấp (< 15N)',  'count' => $hsdCounts['KHAN_CAP'], 'qty' => round($hsdVolumes['KHAN_CAP'], 2)],
                    ['name' => 'Cận hạn (15–30N)',  'count' => $hsdCounts['CAN_HAN'],  'qty' => round($hsdVolumes['CAN_HAN'], 2)],
                    ['name' => 'An toàn (> 30N)',   'count' => $hsdCounts['AN_TOAN'],  'qty' => round($hsdVolumes['AN_TOAN'], 2)],
                ],
                'byWarehouse' => $warehouseChart,
            ],
            'unitSummary'     => array_values($unitSummary),
            'detailLots'      => $filteredLots,
            'itemSummaryRows' => $itemSummaryRows,
            'shelfRows'       => $shelfRows,
        ];
    }

    /**
     * Đọc tồn kho thực tế từ View v_NguyenLieuTonKhoCanHan & v_ThanhPhamTonKhoCanHan
     * kết hợp với tonkho (tạm giữ, trạng thái), vitrikho (dãy/kệ/tầng), nguyenlieu/thanhpham (định mức).
     */
    private function getLotInventoryInScope(string $maKho, string $loaiMatHang): array
    {
        $rows = [];

        if ($loaiMatHang === 'ALL' || $loaiMatHang === 'NL') {
            $wNL = ['1=1'];
            $pNL = [];
            if ($maKho !== 'ALL') {
                $wNL[] = 'vt.maKho = ?';
                $pNL[] = $maKho;
            }

            $sqlNL = "
                SELECT
                    'NL' AS loaiCode,
                    'Nguyên liệu' AS loaiMatHang,
                    v.maLoNL AS maLo,
                    v.maNL AS maMatHang,
                    v.tenNL AS tenMatHang,
                    nl.loaiKhoBaoQuan AS nhomHang,
                    nl.donViTinh,
                    nl.dinhMucToiThieu,
                    k.maKho,
                    v.tenKho,
                    v.maViTri,
                    vt.day AS dayKe,
                    vt.ke AS oKe,
                    vt.tang AS tangKe,
                    vt.sucChuaKhaDung,
                    v.slTon,
                    tk.soLuongTamGiu,
                    GREATEST(0, v.slTon - tk.soLuongTamGiu) AS slKhaDung,
                    tk.trangThai AS trangThaiTonKho,
                    tk.ngayCapNhat,
                    v.ngaySanXuat,
                    v.hanSuDung,
                    v.soNgayConLai,
                    v.mucDoCanhBao,
                    COALESCE(ncc.tenNCC, 'Không rõ NCC') AS nguonGoc
                FROM v_NguyenLieuTonKhoCanHan v
                JOIN tonkho tk ON v.maLoNL = tk.maLoNL AND v.maViTri = tk.maViTri
                JOIN vitrikho vt ON v.maViTri = vt.maViTri
                JOIN kho k ON vt.maKho = k.maKho
                JOIN nguyenlieu nl ON v.maNL = nl.maNL
                LEFT JOIN longuyenlieu lnl ON v.maLoNL = lnl.maLoNL
                LEFT JOIN nhacungcap ncc ON lnl.maNCC = ncc.maNCC
                WHERE " . implode(' AND ', $wNL) . "
            ";

            $stNL = $this->conn->prepare($sqlNL);
            $stNL->execute($pNL);
            foreach ($stNL->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $r['itemKey']         = 'NL:' . $r['maMatHang'];
                $r['slTon']           = (float)$r['slTon'];
                $r['soLuongTamGiu']   = (float)$r['soLuongTamGiu'];
                $r['slKhaDung']       = (float)$r['slKhaDung'];
                $r['dinhMucToiThieu'] = (float)$r['dinhMucToiThieu'];
                $r['soNgayConLai']    = (int)$r['soNgayConLai'];
                $r['sucChuaKhaDung']  = (int)$r['sucChuaKhaDung'];
                $r['viTriDayDu']      = "{$r['tenKho']} ({$r['dayKe']} - {$r['oKe']} - {$r['tangKe']})";
                $rows[] = $r;
            }
        }

        if ($loaiMatHang === 'ALL' || $loaiMatHang === 'TP') {
            $wTP = ['1=1'];
            $pTP = [];
            if ($maKho !== 'ALL') {
                $wTP[] = 'vt.maKho = ?';
                $pTP[] = $maKho;
            }

            $sqlTP = "
                SELECT
                    'TP' AS loaiCode,
                    'Thành phẩm' AS loaiMatHang,
                    v.maLoTP AS maLo,
                    v.maTP AS maMatHang,
                    v.tenTP AS tenMatHang,
                    COALESCE(ntp.tenNhom, 'Thành phẩm') AS nhomHang,
                    tp.donViTinh,
                    tp.soLuongToiThieu AS dinhMucToiThieu,
                    k.maKho,
                    v.tenKho,
                    v.maViTri,
                    vt.day AS dayKe,
                    vt.ke AS oKe,
                    vt.tang AS tangKe,
                    vt.sucChuaKhaDung,
                    v.slTon,
                    tk.soLuongTamGiu,
                    GREATEST(0, v.slTon - tk.soLuongTamGiu) AS slKhaDung,
                    tk.trangThai AS trangThaiTonKho,
                    tk.ngayCapNhat,
                    v.ngaySanXuat,
                    v.hanSuDung,
                    v.soNgayConLai,
                    v.mucDoCanhBao,
                    COALESCE(khsx.maPhanXuong, 'Sản xuất nội bộ') AS nguonGoc
                FROM v_ThanhPhamTonKhoCanHan v
                JOIN tonkho tk ON v.maLoTP = tk.maLoTP AND v.maViTri = tk.maViTri
                JOIN vitrikho vt ON v.maViTri = vt.maViTri
                JOIN kho k ON vt.maKho = k.maKho
                JOIN thanhpham tp ON v.maTP = tp.maTP
                LEFT JOIN nhomthanhpham ntp ON tp.maNhom = ntp.maNhom
                LEFT JOIN lothanhpham ltp ON v.maLoTP = ltp.maLoTP
                LEFT JOIN kehoachsanxuat khsx ON ltp.maKeHoach = khsx.maKeHoach
                WHERE " . implode(' AND ', $wTP) . "
            ";

            $stTP = $this->conn->prepare($sqlTP);
            $stTP->execute($pTP);
            foreach ($stTP->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $r['itemKey']         = 'TP:' . $r['maMatHang'];
                $r['slTon']           = (float)$r['slTon'];
                $r['soLuongTamGiu']   = (float)$r['soLuongTamGiu'];
                $r['slKhaDung']       = (float)$r['slKhaDung'];
                $r['dinhMucToiThieu'] = (float)$r['dinhMucToiThieu'];
                $r['soNgayConLai']    = (int)$r['soNgayConLai'];
                $r['sucChuaKhaDung']  = (int)$r['sucChuaKhaDung'];
                $r['viTriDayDu']      = "{$r['tenKho']} ({$r['dayKe']} - {$r['oKe']} - {$r['tangKe']})";
                $rows[] = $r;
            }
        }

        // Sắp xếp FEFO: lô sắp hết hạn nhất lên trên
        usort($rows, static function (array $a, array $b): int {
            $cmp = $a['soNgayConLai'] <=> $b['soNgayConLai'];
            if ($cmp !== 0) {
                return $cmp;
            }
            return strcmp($a['maLo'], $b['maLo']);
        });

        return $rows;
    }

    /**
     * Lấy danh mục mặt hàng đang hoạt động có định mức tối thiểu > 0 để phát hiện hàng hết tồn (= 0).
     */
    private function getActiveItemsWithMinThreshold(string $loaiMatHang): array
    {
        $items = [];
        if ($loaiMatHang === 'ALL' || $loaiMatHang === 'NL') {
            $sql = "SELECT maNL, tenNL, donViTinh, loaiKhoBaoQuan, dinhMucToiThieu FROM nguyenlieu WHERE trangThai = 'Hoạt động' AND dinhMucToiThieu > 0";
            foreach ($this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $items['NL:' . $r['maNL']] = [
                    'loaiCode'        => 'NL',
                    'loaiMatHang'     => 'Nguyên liệu',
                    'maMatHang'       => $r['maNL'],
                    'tenMatHang'      => $r['tenNL'],
                    'nhomHang'        => $r['loaiKhoBaoQuan'],
                    'donViTinh'       => $r['donViTinh'],
                    'dinhMucToiThieu' => (float)$r['dinhMucToiThieu'],
                ];
            }
        }
        if ($loaiMatHang === 'ALL' || $loaiMatHang === 'TP') {
            $sql = "
                SELECT tp.maTP, tp.tenTP, tp.donViTinh, COALESCE(ntp.tenNhom, 'Thành phẩm') AS tenNhom, tp.soLuongToiThieu
                FROM thanhpham tp
                LEFT JOIN nhomthanhpham ntp ON tp.maNhom = ntp.maNhom
                WHERE tp.trangThai = 'Hoạt động' AND tp.soLuongToiThieu > 0
            ";
            foreach ($this->conn->query($sql)->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $items['TP:' . $r['maTP']] = [
                    'loaiCode'        => 'TP',
                    'loaiMatHang'     => 'Thành phẩm',
                    'maMatHang'       => $r['maTP'],
                    'tenMatHang'      => $r['tenTP'],
                    'nhomHang'        => $r['tenNhom'],
                    'donViTinh'       => $r['donViTinh'],
                    'dinhMucToiThieu' => (float)$r['soLuongToiThieu'],
                ];
            }
        }
        return $items;
    }

    /**
     * Đọc tình trạng sức chứa từng ô kệ trực tiếp từ View v_TinhTrangSucChuaKeKho.
     */
    private function getShelfCapacityRows(string $maKho, string $keyword): array
    {
        $where = ['1=1'];
        $params = [];
        if ($maKho !== 'ALL') {
            $where[] = 'maKho = ?';
            $params[] = $maKho;
        }
        if ($keyword !== '') {
            $where[] = '(maViTri LIKE ? OR tenKho LIKE ? OR day LIKE ?)';
            $like = '%' . $keyword . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql = "
            SELECT maKho, tenKho, maViTri, day, ke, tang, sucChuaKhaDung, soLoDangChua, tongSoLuongTon, trangThaiSuDung, trangThaiChuaHang
            FROM v_TinhTrangSucChuaKeKho
            WHERE " . implode(' AND ', $where) . "
            ORDER BY maKho ASC, day ASC, ke ASC, tang ASC
        ";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$r) {
            $cap = (int)$r['sucChuaKhaDung'];
            $ton = (float)$r['tongSoLuongTon'];
            $r['sucChuaKhaDung'] = $cap;
            $r['soLoDangChua']   = (int)$r['soLoDangChua'];
            $r['tongSoLuongTon'] = $ton;
            $r['tyLeSuDungPct']  = $cap > 0 ? min(100.0, round(($ton / $cap) * 100, 1)) : 0.0;
        }
        unset($r);

        return $rows;
    }
}