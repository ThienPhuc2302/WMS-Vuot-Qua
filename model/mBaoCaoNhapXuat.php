<?php
/**
 * =========================================================================
 * MODEL: mBaoCaoNhapXuat
 * Chức năng: Báo cáo thống kê Nhập - Xuất thực tế (CN006)
 * Use Case: UC 2.1 - Xem báo cáo thống kê nhập/xuất
 * Vai trò: Quản lý kho (VT02) & Ban giám đốc (VT06)
 * Nguyên tắc: 100% Real MySQL Data - Chỉ đọc phieunhapkho & phieuxuatkho
 *             (Đã tách phần Tồn kho sang CN026 - mTonKho)
 * =========================================================================
 */

class mBaoCaoNhapXuat
{
    private PDO $conn;

    public function __construct()
    {
        $this->conn = Database::getInstance()->getConnection();
    }

    /**
     * Lấy danh sách kho trong nhà máy để hiển thị bộ lọc.
     */
    public function getDanhSachKho(): array
    {
        $sql = "
            SELECT maKho, tenKho, loaiKho, dieuKienBaoQuan, trangThai
            FROM kho
            ORDER BY FIELD(loaiKho, 'Kho NVL', 'Kho Thành phẩm', 'Kho Hàng lỗi'), maKho ASC
        ";
        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Tổng hợp dữ liệu Báo cáo thống kê Nhập / Xuất (thuần lưu lượng Nhập - Xuất).
     *
     * @throws InvalidArgumentException Khi khoảng ngày không hợp lệ hoặc vượt quá 365 ngày.
     */
    public function getBaoCaoNhapXuat(array $filters): array
    {
        $tuNgay       = (string)($filters['tuNgay'] ?? '');
        $denNgay      = (string)($filters['denNgay'] ?? '');
        $maKho        = trim((string)($filters['maKho'] ?? 'ALL'));
        $loaiGiaoDich = strtoupper(trim((string)($filters['loaiGiaoDich'] ?? 'ALL')));
        $loaiMatHang  = strtoupper(trim((string)($filters['loaiMatHang'] ?? 'ALL')));
        $keyword      = trim((string)($filters['keyword'] ?? ''));

        if ($maKho === '') {
            $maKho = 'ALL';
        }
        if (!in_array($loaiGiaoDich, ['ALL', 'NHAP', 'XUAT'], true)) {
            $loaiGiaoDich = 'ALL';
        }
        if (!in_array($loaiMatHang, ['ALL', 'NL', 'TP'], true)) {
            $loaiMatHang = 'ALL';
        }
        // Validate ngày theo UC 2.1 (4.1 & 4.2)
        $fromDt = DateTimeImmutable::createFromFormat('!Y-m-d', $tuNgay);
        $toDt   = DateTimeImmutable::createFromFormat('!Y-m-d', $denNgay);
        if (!$fromDt || $fromDt->format('Y-m-d') !== $tuNgay || !$toDt || $toDt->format('Y-m-d') !== $denNgay) {
            throw new InvalidArgumentException('Định dạng ngày không hợp lệ (yêu cầu YYYY-MM-DD).');
        }
        if ($fromDt > $toDt) {
            throw new InvalidArgumentException('Ngày bắt đầu không được lớn hơn ngày kết thúc.');
        }

        $soNgayKy = (int)$fromDt->diff($toDt)->days + 1;
        if ($soNgayKy > 365) {
            throw new InvalidArgumentException('Khoảng thời gian tra cứu tối đa là 1 năm (365 ngày). Hiện đang chọn ' . $soNgayKy . ' ngày.');
        }

        // Kỳ trước liền kề để so sánh tăng/giảm (% PoP)
        $prevToDt   = $fromDt->modify('-1 day');
        $prevFromDt = $prevToDt->modify('-' . ($soNgayKy - 1) . ' days');
        $prevTuNgay  = $prevFromDt->format('Y-m-d');
        $prevDenNgay = $prevToDt->format('Y-m-d');

        $dsKho = $this->getDanhSachKho();
        $khoNameMap = [];
        foreach ($dsKho as $k) {
            $khoNameMap[$k['maKho']] = $k['tenKho'];
        }
        $tenKhoDangChon = ($maKho === 'ALL') ? 'Toàn nhà máy' : ($khoNameMap[$maKho] ?? $maKho);

        // 1. Danh mục chuẩn hóa Nguyên liệu & Thành phẩm
        $itemMeta = $this->getItemMetadata($loaiMatHang);

        // 2. Chỉ số Nhập/Xuất trong kỳ & kỳ trước (100% từ phieunhapkho & phieuxuatkho Hoàn tất)
        $curImp  = $this->getImportMetricsInRange($tuNgay, $denNgay, $maKho, $loaiMatHang);
        $curExp  = $this->getExportMetricsInRange($tuNgay, $denNgay, $maKho, $loaiMatHang);
        $prevImp = $this->getImportMetricsInRange($prevTuNgay, $prevDenNgay, $maKho, $loaiMatHang);
        $prevExp = $this->getExportMetricsInRange($prevTuNgay, $prevDenNgay, $maKho, $loaiMatHang);

        $showNhap = ($loaiGiaoDich !== 'XUAT');
        $showXuat = ($loaiGiaoDich !== 'NHAP');

        $tongNhapKy          = $showNhap ? round((float)$curImp['totals']['tongNhap'], 2) : 0.0;
        $tongPhanBoNhapKy    = $showNhap ? round((float)$curImp['totals']['tongPhanBo'], 2) : 0.0;
        $tongChenhLechNhapKy = $showNhap ? round((float)$curImp['totals']['tongChenhLech'], 2) : 0.0;
        $soLuotNhapKy        = $showNhap ? (int)$curImp['totals']['soLuot'] : 0;

        $tongXuatKy         = $showXuat ? round((float)$curExp['totals']['tongXuat'], 2) : 0.0;
        $tongDuKienXuatKy   = $showXuat ? round((float)$curExp['totals']['tongDuKien'], 2) : 0.0;
        $tongThieuXuatKy    = $showXuat ? round((float)$curExp['totals']['tongThieu'], 2) : 0.0;
        $soLuotXuatKy       = $showXuat ? (int)$curExp['totals']['soLuot'] : 0;
        $soPhieuXuatThieuKy = $showXuat ? (int)$curExp['totals']['soPhieuThieu'] : 0;

        $prevTongNhap = $showNhap ? round((float)$prevImp['totals']['tongNhap'], 2) : 0.0;
        $prevTongXuat = $showXuat ? round((float)$prevExp['totals']['tongXuat'], 2) : 0.0;
        $prevTongLuot = ($showNhap ? (int)$prevImp['totals']['soLuot'] : 0) + ($showXuat ? (int)$prevExp['totals']['soLuot'] : 0);

        $tongSoLuotGD         = $soLuotNhapKy + $soLuotXuatKy;
        $tongChenhLechHeThong = round($tongChenhLechNhapKy + $tongThieuXuatKy, 2);
        $tyLeHoanThanhNhap    = ($tongPhanBoNhapKy > 0) ? round(($tongNhapKy / $tongPhanBoNhapKy) * 100, 1) : null;
        $tyLeHoanThanhXuat    = ($tongDuKienXuatKy > 0) ? round(($tongXuatKy / $tongDuKienXuatKy) * 100, 1) : null;

        // 3. Gom nhóm Nhập / Xuất theo từng Mặt hàng & Đơn vị tính
        $activeKeys = array_unique(array_merge(
            array_keys($curImp['byItem']),
            array_keys($curExp['byItem'])
        ));

        $summaryRows   = [];
        $unitSubtotals = [];
        $topMover      = null;
        $keywordLower  = $keyword !== '' ? mb_strtolower($keyword, 'UTF-8') : '';

        foreach ($activeKeys as $itemKey) {
            if (!isset($itemMeta[$itemKey])) {
                continue;
            }
            $meta = $itemMeta[$itemKey];
            $impRow = $curImp['byItem'][$itemKey] ?? ['tongNhap' => 0.0, 'tongPhanBo' => 0.0, 'tongChenhLech' => 0.0, 'soLuot' => 0];
            $expRow = $curExp['byItem'][$itemKey] ?? ['tongXuat' => 0.0, 'tongDuKien' => 0.0, 'tongThieu' => 0.0, 'soLuot' => 0];

            $tongNhapItem   = $showNhap ? round((float)$impRow['tongNhap'], 2) : 0.0;
            $tongPhanBoItem = $showNhap ? round((float)$impRow['tongPhanBo'], 2) : 0.0;
            $lechNhapItem   = $showNhap ? round((float)$impRow['tongChenhLech'], 2) : 0.0;
            $luotNhapItem   = $showNhap ? (int)$impRow['soLuot'] : 0;

            $tongXuatItem   = $showXuat ? round((float)$expRow['tongXuat'], 2) : 0.0;
            $tongDuKienItem = $showXuat ? round((float)$expRow['tongDuKien'], 2) : 0.0;
            $thieuXuatItem  = $showXuat ? round((float)$expRow['tongThieu'], 2) : 0.0;
            $luotXuatItem   = $showXuat ? (int)$expRow['soLuot'] : 0;

            if ($loaiGiaoDich === 'NHAP' && $tongNhapItem <= 0) {
                continue;
            }
            if ($loaiGiaoDich === 'XUAT' && $tongXuatItem <= 0) {
                continue;
            }
            if ($tongNhapItem <= 0 && $tongXuatItem <= 0) {
                continue;
            }

            if ($keywordLower !== '') {
                $haystack = mb_strtolower(
                    $meta['maMatHang'] . ' ' . $meta['tenMatHang'] . ' ' . $meta['nhomHang'] . ' ' . $meta['donViTinh'],
                    'UTF-8'
                );
                if (mb_strpos($haystack, $keywordLower) === false) {
                    continue;
                }
            }

            $soLuotItem    = $luotNhapItem + $luotXuatItem;
            $luuChuyen     = round($tongNhapItem + $tongXuatItem, 2);
            $chenhLechRong = round($tongNhapItem - $tongXuatItem, 2);
            $tyLeDatNhap   = ($tongPhanBoItem > 0) ? round(($tongNhapItem / $tongPhanBoItem) * 100, 1) : null;
            $tyLeDatXuat   = ($tongDuKienItem > 0) ? round(($tongXuatItem / $tongDuKienItem) * 100, 1) : null;

            $row = [
                'itemKey'         => $itemKey,
                'loaiCode'        => $meta['loaiCode'],
                'loaiMatHang'     => $meta['loaiMatHang'],
                'maMatHang'       => $meta['maMatHang'],
                'tenMatHang'      => $meta['tenMatHang'],
                'nhomHang'        => $meta['nhomHang'],
                'donViTinh'       => $meta['donViTinh'],
                'tongPhanBoNhap'  => $tongPhanBoItem,
                'tongNhap'        => $tongNhapItem,
                'chenhLechNhap'   => $lechNhapItem,
                'tyLeDatNhap'     => $tyLeDatNhap,
                'soLuotNhap'      => $luotNhapItem,
                'tongDuKienXuat'  => $tongDuKienItem,
                'tongXuat'        => $tongXuatItem,
                'thieuXuat'       => $thieuXuatItem,
                'tyLeDatXuat'     => $tyLeDatXuat,
                'soLuotXuat'      => $luotXuatItem,
                'soLuotGiaoDich'  => $soLuotItem,
                'tongLuuChuyen'   => $luuChuyen,
                'chenhLechRong'   => $chenhLechRong,
            ];

            $summaryRows[] = $row;

            $dvt = $meta['donViTinh'];
            if (!isset($unitSubtotals[$dvt])) {
                $unitSubtotals[$dvt] = [
                    'donViTinh'     => $dvt,
                    'soMatHang'     => 0,
                    'tongNhap'      => 0.0,
                    'tongXuat'      => 0.0,
                    'chenhLechRong' => 0.0,
                    'tongLuuChuyen' => 0.0,
                ];
            }
            $unitSubtotals[$dvt]['soMatHang']++;
            $unitSubtotals[$dvt]['tongNhap']      = round($unitSubtotals[$dvt]['tongNhap'] + $tongNhapItem, 2);
            $unitSubtotals[$dvt]['tongXuat']      = round($unitSubtotals[$dvt]['tongXuat'] + $tongXuatItem, 2);
            $unitSubtotals[$dvt]['chenhLechRong'] = round($unitSubtotals[$dvt]['chenhLechRong'] + $chenhLechRong, 2);
            $unitSubtotals[$dvt]['tongLuuChuyen'] = round($unitSubtotals[$dvt]['tongLuuChuyen'] + $luuChuyen, 2);

            if ($luuChuyen > 0 && ($topMover === null || $luuChuyen > $topMover['tongLuuChuyen'])) {
                $topMover = $row;
            }
        }

        usort($summaryRows, static function (array $a, array $b): int {
            $cmp = $b['tongLuuChuyen'] <=> $a['tongLuuChuyen'];
            return ($cmp !== 0) ? $cmp : strcmp($a['maMatHang'], $b['maMatHang']);
        });

        // 4. Chuỗi xu hướng Nhập - Xuất theo ngày
        $trendSeries = $this->buildTrendSeries(
            $fromDt,
            $toDt,
            $curImp['byDay'],
            $curExp['byDay'],
            $showNhap,
            $showXuat
        );

        // 5. Phân rã Nhập - Xuất theo từng Kho
        $warehouseSeries = $this->buildWarehouseBreakdown(
            $dsKho,
            $curImp['byWarehouse'],
            $curExp['byWarehouse'],
            $maKho,
            $showNhap,
            $showXuat
        );

        // 6. Top 5 mặt hàng luân chuyển cao nhất
        $topMoversChart = array_slice($summaryRows, 0, 5);

        // 7. Nhật ký chứng từ & Đối soát chênh lệch (Nhập / Xuất)
        $detailDocs   = $this->getDocumentLedger($tuNgay, $denNgay, $maKho, $loaiGiaoDich, $loaiMatHang, $keyword);
        $varianceRows = $this->getVarianceRecords($tuNgay, $denNgay, $maKho, $loaiGiaoDich, $loaiMatHang, $keyword);
        $prevVarianceRows = $this->getVarianceRecords($prevTuNgay, $prevDenNgay, $maKho, $loaiGiaoDich, $loaiMatHang, $keyword);

        $allDocsCur  = $detailDocs;
        $allDocsPrev = $this->getDocumentLedger($prevTuNgay, $prevDenNgay, $maKho, $loaiGiaoDich, $loaiMatHang, $keyword);
        $splitByType = $this->buildSplitByType($allDocsCur, $allDocsPrev);

        $prevActiveItemCount = 0;
        $prevActiveKeys = array_unique(array_merge(
            array_keys($showNhap ? $prevImp['byItem'] : []),
            array_keys($showXuat ? $prevExp['byItem'] : [])
        ));
        foreach ($prevActiveKeys as $itemKey) {
            if (!isset($itemMeta[$itemKey])) {
                continue;
            }
            $impRow = $showNhap ? ($prevImp['byItem'][$itemKey] ?? []) : [];
            $expRow = $showXuat ? ($prevExp['byItem'][$itemKey] ?? []) : [];
            if ((float)($impRow['tongNhap'] ?? 0) <= 0 && (float)($expRow['tongXuat'] ?? 0) <= 0) {
                continue;
            }
            if ($keywordLower !== '') {
                $meta = $itemMeta[$itemKey];
                $haystack = mb_strtolower(
                    $meta['maMatHang'] . ' ' . $meta['tenMatHang'] . ' ' . $meta['nhomHang'] . ' ' . $meta['donViTinh'],
                    'UTF-8'
                );
                if (mb_strpos($haystack, $keywordLower) === false) {
                    continue;
                }
            }
            $prevActiveItemCount++;
        }

        $docCounts = ['NHAP' => [], 'XUAT' => []];
        foreach ($detailDocs as $doc) {
            $direction = (string)($doc['huong'] ?? '');
            $documentId = (string)($doc['maChungTu'] ?? '');
            if (isset($docCounts[$direction]) && $documentId !== '') {
                $docCounts[$direction][$documentId] = true;
            }
        }
        $soPhieuNhapKy = count($docCounts['NHAP']);
        $soPhieuXuatKy = count($docCounts['XUAT']);
        $soSuCoChenhLech = count($varianceRows);
        $prevSoPhieuNhap = $showNhap ? (int)($prevImp['totals']['soPhieu'] ?? 0) : 0;
        $prevSoPhieuXuat = $showXuat ? (int)($prevExp['totals']['soPhieu'] ?? 0) : 0;
        $canCompareDocumentCounts = ($keyword === '');

        $topMoverShare = null;
        $tongLuuChuyenKy = $tongNhapKy + $tongXuatKy;
        if ($topMover !== null && $tongLuuChuyenKy > 0) {
            $topMoverShare = round(($topMover['tongLuuChuyen'] / $tongLuuChuyenKy) * 100, 1);
        }

        return [
            'filters' => [
                'tuNgay'         => $tuNgay,
                'denNgay'        => $denNgay,
                'maKho'          => $maKho,
                'tenKhoDangChon' => $tenKhoDangChon,
                'loaiGiaoDich'   => $loaiGiaoDich,
                'loaiMatHang'    => $loaiMatHang,
                'keyword'        => $keyword,
                'soNgayKy'       => $soNgayKy,
                'prevTuNgay'     => $prevTuNgay,
                'prevDenNgay'    => $prevDenNgay,
            ],
            'dsKho' => $dsKho,
            'kpis'  => [
                'tongNhap' => [
                    'value'        => $tongNhapKy,
                    'soLuot'       => $soLuotNhapKy,
                    'tongPhanBo'   => $tongPhanBoNhapKy,
                    'chenhLech'    => $tongChenhLechNhapKy,
                    'tyLeDat'      => $tyLeHoanThanhNhap,
                    'prevValue'    => $prevTongNhap,
                    'deltaPercent' => $this->calcDeltaPercent($tongNhapKy, $prevTongNhap),
                ],
                'tongXuat' => [
                    'value'        => $tongXuatKy,
                    'soLuot'       => $soLuotXuatKy,
                    'tongDuKien'   => $tongDuKienXuatKy,
                    'thieuHang'    => $tongThieuXuatKy,
                    'soPhieuThieu' => $soPhieuXuatThieuKy,
                    'tyLeDat'      => $tyLeHoanThanhXuat,
                    'prevValue'    => $prevTongXuat,
                    'deltaPercent' => $this->calcDeltaPercent($tongXuatKy, $prevTongXuat),
                ],
                'giaoDich' => [
                    'tongLuot'        => $tongSoLuotGD,
                    'soLuotNhap'      => $soLuotNhapKy,
                    'soLuotXuat'      => $soLuotXuatKy,
                    'soPhieuNhap'     => $soPhieuNhapKy,
                    'soPhieuXuat'     => $soPhieuXuatKy,
                    'prevSoPhieuNhap' => $prevSoPhieuNhap,
                    'prevSoPhieuXuat' => $prevSoPhieuXuat,
                    'deltaSoPhieuNhapPercent' => $canCompareDocumentCounts
                        ? $this->calcDeltaPercent((float)$soPhieuNhapKy, (float)$prevSoPhieuNhap)
                        : null,
                    'deltaSoPhieuXuatPercent' => $canCompareDocumentCounts
                        ? $this->calcDeltaPercent((float)$soPhieuXuatKy, (float)$prevSoPhieuXuat)
                        : null,
                    'soMatHang'       => count($summaryRows),
                    'prevSoMatHang'   => $prevActiveItemCount,
                    'deltaSoMatHangPercent' => $keyword === ''
                        ? $this->calcDeltaPercent((float)count($summaryRows), (float)$prevActiveItemCount)
                        : null,
                    'soSuCo'          => $soSuCoChenhLech,
                    'prevSoSuCo'      => count($prevVarianceRows),
                    'deltaSoSuCoPercent' => $this->calcDeltaPercent((float)$soSuCoChenhLech, (float)count($prevVarianceRows)),
                    'prevLuot'        => $prevTongLuot,
                    'deltaPercent'    => $this->calcDeltaPercent((float)$tongSoLuotGD, (float)$prevTongLuot),
                    'tongChenhLech'   => $tongChenhLechHeThong,
                    'soDongChungTu'   => count($detailDocs),
                    'soSuCoChenhLech' => count($varianceRows),
                ],
                'topMatHang' => $topMover ? [
                    'maMatHang'     => $topMover['maMatHang'],
                    'tenMatHang'    => $topMover['tenMatHang'],
                    'loaiMatHang'   => $topMover['loaiMatHang'],
                    'donViTinh'     => $topMover['donViTinh'],
                    'tongNhap'      => $topMover['tongNhap'],
                    'tongXuat'      => $topMover['tongXuat'],
                    'tongLuuChuyen' => $topMover['tongLuuChuyen'],
                    'soLuot'        => $topMover['soLuotGiaoDich'],
                    'tyTrongPct'    => $topMoverShare,
                ] : null,
            ],
            'charts' => [
                'trend'       => $trendSeries,
                'byWarehouse' => $warehouseSeries,
                'topMovers'   => $topMoversChart,
            ],
            'summaryRows'   => $summaryRows,
            'unitSubtotals' => array_values($unitSubtotals),
            'detailDocs'    => $detailDocs,
            'varianceRows'  => $varianceRows,
            'splitByType'   => $splitByType,
        ];
    }

    /**
     * Tổng hợp số liệu tách riêng Nguyên liệu (NL) & Thành phẩm (TP) cho 2 thẻ Split và 2 biểu đồ đối chiếu.
     */
    private function buildSplitByType(array $curDocs, array $prevDocs): array
    {
        $calcSide = static function (array $docs): array {
            $out = [];
            foreach (['NL', 'TP'] as $code) {
                $out[$code] = [
                    'docIn' => [], 'docOut' => [],
                    'lineIn' => 0, 'lineOut' => 0,
                    'varIn' => 0, 'varOut' => 0,
                    'units' => [], 'itemDocs' => [],
                ];
            }
            foreach ($docs as $d) {
                $code = ($d['loaiCode'] ?? '') === 'TP' ? 'TP' : 'NL';
                $huong = $d['huong'] ?? '';
                $id = (string)($d['maChungTu'] ?? '');
                $dvt = (string)($d['donViTinh'] ?? 'ĐVT');
                $itemKey = (string)($d['itemKey'] ?? ($code . ':' . ($d['maMatHang'] ?? '')));
                $thucTe = (float)($d['soLuongThucTe'] ?? 0);
                $keHoach = (float)($d['soLuongKeHoach'] ?? 0);
                $lech = (float)($d['chenhLech'] ?? 0);

                if (!isset($out[$code]['units'][$dvt])) {
                    $out[$code]['units'][$dvt] = ['dvt' => $dvt, 'in' => 0.0, 'out' => 0.0];
                }
                if ($id !== '' && $itemKey !== '') {
                    if (!isset($out[$code]['itemDocs'][$itemKey])) {
                        $out[$code]['itemDocs'][$itemKey] = [
                            'ten' => (string)($d['tenMatHang'] ?? $itemKey),
                            'donViTinh' => $dvt,
                            'in' => 0.0,
                            'out' => 0.0,
                            'docs' => [],
                        ];
                    }
                    $out[$code]['itemDocs'][$itemKey]['docs'][$id] = true;
                }

                if ($huong === 'NHAP') {
                    if ($id !== '') {
                        $out[$code]['docIn'][$id] = true;
                    }
                    $out[$code]['lineIn']++;
                    if ($lech > 0) {
                        $out[$code]['varIn']++;
                    }
                    $out[$code]['units'][$dvt]['in'] += $thucTe;
                    if (isset($out[$code]['itemDocs'][$itemKey])) {
                        $out[$code]['itemDocs'][$itemKey]['in'] += $thucTe;
                    }
                } elseif ($huong === 'XUAT') {
                    if ($id !== '') {
                        $out[$code]['docOut'][$id] = true;
                    }
                    $out[$code]['lineOut']++;
                    if ($thucTe < $keHoach) {
                        $out[$code]['varOut']++;
                    }
                    $out[$code]['units'][$dvt]['out'] += $thucTe;
                    if (isset($out[$code]['itemDocs'][$itemKey])) {
                        $out[$code]['itemDocs'][$itemKey]['out'] += $thucTe;
                    }
                }
            }
            return $out;
        };

        $cur = $calcSide($curDocs);
        $prev = $calcSide($prevDocs);
        $result = [];

        foreach (['NL', 'TP'] as $code) {
            $c = $cur[$code];
            $p = $prev[$code];
            $topItem = null;
            foreach ($c['itemDocs'] as $key => $info) {
                $cnt = count($info['docs']);
                if ($topItem === null || $cnt > $topItem['soPhieu']) {
                    $topItem = [
                        'itemKey' => $key,
                        'tenMatHang' => $info['ten'],
                        'soPhieu' => $cnt,
                        'donViTinh' => $info['donViTinh'],
                        'tongNhap' => round($info['in'], 2),
                        'tongXuat' => round($info['out'], 2),
                    ];
                }
            }
            $units = array_values(array_map(static function (array $u): array {
                $u['in'] = round($u['in'], 2);
                $u['out'] = round($u['out'], 2);
                return $u;
            }, $c['units']));

            $result[$code] = [
                'docIn'       => count($c['docIn']),
                'docOut'      => count($c['docOut']),
                'nVar'        => $c['varIn'] + $c['varOut'],
                'lineIn'      => $c['lineIn'],
                'lineOut'     => $c['lineOut'],
                'varIn'       => $c['varIn'],
                'varOut'      => $c['varOut'],
                'prevDocIn'   => count($p['docIn']),
                'prevDocOut'  => count($p['docOut']),
                'prevNVar'    => $p['varIn'] + $p['varOut'],
                'prevLineIn'  => $p['lineIn'],
                'prevLineOut' => $p['lineOut'],
                'prevVarIn'   => $p['varIn'],
                'prevVarOut'  => $p['varOut'],
                'okRateIn'    => $c['lineIn'] > 0 ? round((($c['lineIn'] - $c['varIn']) / $c['lineIn']) * 100, 1) : null,
                'okRateOut'   => $c['lineOut'] > 0 ? round((($c['lineOut'] - $c['varOut']) / $c['lineOut']) * 100, 1) : null,
                'units'       => $units,
                'topItem'     => $topItem,
            ];
        }

        return $result;
    }

    private function getItemMetadata(string $loaiMatHang): array
    {
        $items = [];

        if ($loaiMatHang === 'ALL' || $loaiMatHang === 'NL') {
            $sqlNL = "SELECT maNL, tenNL, donViTinh, loaiKhoBaoQuan FROM nguyenlieu";
            foreach ($this->conn->query($sqlNL)->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $items['NL:' . $r['maNL']] = [
                    'loaiCode'    => 'NL',
                    'loaiMatHang' => 'Nguyên liệu',
                    'maMatHang'   => $r['maNL'],
                    'tenMatHang'  => $r['tenNL'],
                    'nhomHang'    => $r['loaiKhoBaoQuan'],
                    'donViTinh'   => $r['donViTinh'],
                ];
            }
        }

        if ($loaiMatHang === 'ALL' || $loaiMatHang === 'TP') {
            $sqlTP = "
                SELECT tp.maTP, tp.tenTP, tp.donViTinh, COALESCE(ntp.tenNhom, 'Thành phẩm') AS tenNhom
                FROM thanhpham tp
                LEFT JOIN nhomthanhpham ntp ON tp.maNhom = ntp.maNhom
            ";
            foreach ($this->conn->query($sqlTP)->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $items['TP:' . $r['maTP']] = [
                    'loaiCode'    => 'TP',
                    'loaiMatHang' => 'Thành phẩm',
                    'maMatHang'   => $r['maTP'],
                    'tenMatHang'  => $r['tenTP'],
                    'nhomHang'    => $r['tenNhom'],
                    'donViTinh'   => $r['donViTinh'],
                ];
            }
        }

        return $items;
    }

    private function getImportMetricsInRange(string $tuNgay, string $denNgay, string $maKho, string $loaiMatHang): array
    {
        $where = [
            "pnk.trangThai = 'Hoàn tất'",
            'pnk.ngayNhapThucTe >= ?',
            'pnk.ngayNhapThucTe <= ?',
        ];
        $params = [$tuNgay . ' 00:00:00', $denNgay . ' 23:59:59'];

        if ($maKho !== 'ALL') {
            $where[] = 'ld.maKhoTiepNhan = ?';
            $params[] = $maKho;
        }
        if ($loaiMatHang === 'NL') {
            $where[] = 'ld.maLoNL IS NOT NULL';
        } elseif ($loaiMatHang === 'TP') {
            $where[] = 'ld.maLoTP IS NOT NULL';
        }

        $sql = "
            SELECT
                pnk.maPNK,
                DATE(pnk.ngayNhapThucTe) AS ngayGD,
                ld.maKhoTiepNhan AS maKho,
                CASE WHEN ld.maLoNL IS NOT NULL THEN CONCAT('NL:', lnl.maNL) ELSE CONCAT('TP:', ltp.maTP) END AS itemKey,
                ld.soLuongPhanBo,
                COALESCE(ld.slThucNhap, pnk.slThucNhap) AS slThucNhap,
                ld.soLuongChenhLech
            FROM phieunhapkho pnk
            JOIN chitietdieuphoinhap ld ON ld.maPNK = pnk.maPNK
            LEFT JOIN longuyenlieu lnl ON ld.maLoNL = lnl.maLoNL
            LEFT JOIN lothanhpham ltp ON ld.maLoTP = ltp.maLoTP
            WHERE " . implode(' AND ', $where) . "
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $byItem = [];
        $byDay = [];
        $byWarehouse = [];
        $seenDocuments = [];
        $totals = ['tongNhap' => 0.0, 'tongPhanBo' => 0.0, 'tongChenhLech' => 0.0, 'soLuot' => 0, 'soPhieu' => 0];

        foreach ($rows as $r) {
            $maPNK = (string)$r['maPNK'];
            $itemKey = (string)$r['itemKey'];
            $ngay    = (string)$r['ngayGD'];
            $kho     = (string)$r['maKho'];
            $slNhap  = (float)$r['slThucNhap'];
            $slPB    = (float)$r['soLuongPhanBo'];
            $slLech  = (float)$r['soLuongChenhLech'];

            $totals['tongNhap']      += $slNhap;
            $totals['tongPhanBo']    += $slPB;
            $totals['tongChenhLech'] += $slLech;
            $totals['soLuot']++;
            if (!isset($seenDocuments[$maPNK])) {
                $seenDocuments[$maPNK] = true;
                $totals['soPhieu']++;
            }

            if (!isset($byItem[$itemKey])) {
                $byItem[$itemKey] = ['tongNhap' => 0.0, 'tongPhanBo' => 0.0, 'tongChenhLech' => 0.0, 'soLuot' => 0];
            }
            $byItem[$itemKey]['tongNhap']      += $slNhap;
            $byItem[$itemKey]['tongPhanBo']    += $slPB;
            $byItem[$itemKey]['tongChenhLech'] += $slLech;
            $byItem[$itemKey]['soLuot']++;

            if (!isset($byDay[$ngay])) {
                $byDay[$ngay] = ['qty' => 0.0, 'count' => 0];
            }
            $byDay[$ngay]['qty'] += $slNhap;
            $byDay[$ngay]['count']++;

            if (!isset($byWarehouse[$kho])) {
                $byWarehouse[$kho] = ['qty' => 0.0, 'count' => 0];
            }
            $byWarehouse[$kho]['qty'] += $slNhap;
            $byWarehouse[$kho]['count']++;
        }

        return [
            'totals'      => $totals,
            'byItem'      => $byItem,
            'byDay'       => $byDay,
            'byWarehouse' => $byWarehouse,
        ];
    }

    private function getExportMetricsInRange(string $tuNgay, string $denNgay, string $maKho, string $loaiMatHang): array
    {
        $where = [
            "pxk.trangThai = 'Hoàn tất'",
            'pxk.ngayXuat >= ?',
            'pxk.ngayXuat <= ?',
        ];
        $params = [$tuNgay . ' 00:00:00', $denNgay . ' 23:59:59'];

        if ($maKho !== 'ALL') {
            $where[] = 'pxk.maKho = ?';
            $params[] = $maKho;
        }
        if ($loaiMatHang === 'NL') {
            $where[] = 'ctpx.maLoNL IS NOT NULL';
        } elseif ($loaiMatHang === 'TP') {
            $where[] = 'ctpx.maLoTP IS NOT NULL';
        }

        $sql = "
            SELECT
                pxk.maPXK,
                DATE(pxk.ngayXuat) AS ngayGD,
                pxk.maKho,
                ld.trangThai AS trangThaiLenh,
                CASE WHEN ctpx.maLoNL IS NOT NULL THEN CONCAT('NL:', lnl.maNL) ELSE CONCAT('TP:', ltp.maTP) END AS itemKey,
                ctpx.soLuongDuKien,
                ctpx.soLuongThucXuat
            FROM phieuxuatkho pxk
            JOIN chitietphieuxuat ctpx ON pxk.maPXK = ctpx.maPXK
            JOIN lenhdieuphoixuat ld ON pxk.maLenh = ld.maLenh
            LEFT JOIN longuyenlieu lnl ON ctpx.maLoNL = lnl.maLoNL
            LEFT JOIN lothanhpham ltp ON ctpx.maLoTP = ltp.maLoTP
            WHERE " . implode(' AND ', $where) . "
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $byItem = [];
        $byDay = [];
        $byWarehouse = [];
        $seenDocsTotal = [];
        $seenDocsShort = [];
        $seenDocsItem = [];
        $seenDocsDay = [];
        $seenDocsKho = [];

        $totals = ['tongXuat' => 0.0, 'tongDuKien' => 0.0, 'tongThieu' => 0.0, 'soLuot' => 0, 'soPhieu' => 0, 'soPhieuThieu' => 0];

        foreach ($rows as $r) {
            $maPXK    = (string)$r['maPXK'];
            $itemKey  = (string)$r['itemKey'];
            $ngay     = (string)$r['ngayGD'];
            $kho      = (string)$r['maKho'];
            $duKien   = (float)$r['soLuongDuKien'];
            $thucXuat = (float)$r['soLuongThucXuat'];
            $thieu    = max(0.0, $duKien - $thucXuat);

            $totals['tongXuat']   += $thucXuat;
            $totals['tongDuKien'] += $duKien;
            $totals['tongThieu']  += $thieu;

            if (!isset($seenDocsTotal[$maPXK])) {
                $seenDocsTotal[$maPXK] = true;
                $totals['soLuot']++;
                $totals['soPhieu']++;
            }
            if (($thieu > 0 || str_contains((string)$r['trangThaiLenh'], 'Thiếu hàng')) && !isset($seenDocsShort[$maPXK])) {
                $seenDocsShort[$maPXK] = true;
                $totals['soPhieuThieu']++;
            }

            if (!isset($byItem[$itemKey])) {
                $byItem[$itemKey] = ['tongXuat' => 0.0, 'tongDuKien' => 0.0, 'tongThieu' => 0.0, 'soLuot' => 0];
            }
            $byItem[$itemKey]['tongXuat']   += $thucXuat;
            $byItem[$itemKey]['tongDuKien'] += $duKien;
            $byItem[$itemKey]['tongThieu']  += $thieu;
            if (!isset($seenDocsItem[$itemKey][$maPXK])) {
                $seenDocsItem[$itemKey][$maPXK] = true;
                $byItem[$itemKey]['soLuot']++;
            }

            if (!isset($byDay[$ngay])) {
                $byDay[$ngay] = ['qty' => 0.0, 'count' => 0];
            }
            $byDay[$ngay]['qty'] += $thucXuat;
            if (!isset($seenDocsDay[$ngay][$maPXK])) {
                $seenDocsDay[$ngay][$maPXK] = true;
                $byDay[$ngay]['count']++;
            }

            if (!isset($byWarehouse[$kho])) {
                $byWarehouse[$kho] = ['qty' => 0.0, 'count' => 0];
            }
            $byWarehouse[$kho]['qty'] += $thucXuat;
            if (!isset($seenDocsKho[$kho][$maPXK])) {
                $seenDocsKho[$kho][$maPXK] = true;
                $byWarehouse[$kho]['count']++;
            }
        }

        return [
            'totals'      => $totals,
            'byItem'      => $byItem,
            'byDay'       => $byDay,
            'byWarehouse' => $byWarehouse,
        ];
    }

    private function buildTrendSeries(
        DateTimeImmutable $fromDt,
        DateTimeImmutable $toDt,
        array $impByDay,
        array $expByDay,
        bool $showNhap,
        bool $showXuat
    ): array {
        $buckets = [];

        $cursor = $fromDt;
        while ($cursor <= $toDt) {
            $dayKey = $cursor->format('Y-m-d');

            $buckets[$dayKey] = [
                'key'    => $dayKey,
                'label'  => $cursor->format('d/m'),
                'nhap'   => 0.0,
                'xuat'   => 0.0,
                'rong'   => 0.0,
                'soLuot' => 0,
            ];

            if ($showNhap && isset($impByDay[$dayKey])) {
                $buckets[$dayKey]['nhap']   = (float)$impByDay[$dayKey]['qty'];
                $buckets[$dayKey]['soLuot'] += (int)$impByDay[$dayKey]['count'];
            }
            if ($showXuat && isset($expByDay[$dayKey])) {
                $buckets[$dayKey]['xuat']   = (float)$expByDay[$dayKey]['qty'];
                $buckets[$dayKey]['soLuot'] += (int)$expByDay[$dayKey]['count'];
            }

            $cursor = $cursor->modify('+1 day');
        }

        foreach ($buckets as &$b) {
            $b['nhap'] = round($b['nhap'], 2);
            $b['xuat'] = round($b['xuat'], 2);
            $b['rong'] = round($b['nhap'] - $b['xuat'], 2);
        }
        unset($b);

        return [
            'granularity' => 'day',
            'items'       => array_values($buckets),
        ];
    }

    private function buildWarehouseBreakdown(
        array $dsKho,
        array $impByKho,
        array $expByKho,
        string $selectedKho,
        bool $showNhap,
        bool $showXuat
    ): array {
        $result = [];
        foreach ($dsKho as $k) {
            $maKho = $k['maKho'];
            if ($selectedKho !== 'ALL' && $maKho !== $selectedKho) {
                continue;
            }
            $nhap = $showNhap ? round((float)($impByKho[$maKho]['qty'] ?? 0.0), 2) : 0.0;
            $xuat = $showXuat ? round((float)($expByKho[$maKho]['qty'] ?? 0.0), 2) : 0.0;
            $luot = ($showNhap ? (int)($impByKho[$maKho]['count'] ?? 0) : 0)
                  + ($showXuat ? (int)($expByKho[$maKho]['count'] ?? 0) : 0);

            if ($nhap > 0 || $xuat > 0 || $selectedKho === $maKho) {
                $result[] = [
                    'maKho'   => $maKho,
                    'tenKho'  => $k['tenKho'],
                    'loaiKho' => $k['loaiKho'],
                    'nhap'    => $nhap,
                    'xuat'    => $xuat,
                    'soLuot'  => $luot,
                ];
            }
        }
        return $result;
    }

    private function getDocumentLedger(
        string $tuNgay,
        string $denNgay,
        string $maKho,
        string $loaiGiaoDich,
        string $loaiMatHang,
        string $keyword
    ): array {
        $docs = [];
        $fromTs = $tuNgay . ' 00:00:00';
        $toTs   = $denNgay . ' 23:59:59';
        $kwLower = $keyword !== '' ? mb_strtolower($keyword, 'UTF-8') : '';

        if ($loaiGiaoDich !== 'XUAT') {
            $wImp = ["pnk.trangThai = 'Hoàn tất'", 'pnk.ngayNhapThucTe >= ?', 'pnk.ngayNhapThucTe <= ?'];
            $pImp = [$fromTs, $toTs];
            if ($maKho !== 'ALL') {
                $wImp[] = 'ld.maKhoTiepNhan = ?';
                $pImp[] = $maKho;
            }
            if ($loaiMatHang === 'NL') {
                $wImp[] = 'ld.maLoNL IS NOT NULL';
            } elseif ($loaiMatHang === 'TP') {
                $wImp[] = 'ld.maLoTP IS NOT NULL';
            }

            $sqlImp = "
                SELECT
                    pnk.maPNK AS maChungTu,
                    pnk.ngayNhapThucTe AS ngayGiaoDich,
                    ld.maLenhDieuPhoi AS maLenh,
                    CASE WHEN ld.maLoNL IS NOT NULL THEN 'Nhập nguyên liệu' ELSE 'Nhập thành phẩm' END AS loaiChungTu,
                    'NHAP' AS huong,
                    CASE WHEN ld.maLoNL IS NOT NULL THEN 'NL' ELSE 'TP' END AS loaiCode,
                    k.maKho,
                    k.tenKho,
                    CASE
                        WHEN ld.maLoNL IS NOT NULL THEN COALESCE(ncc.tenNCC, pyc.maChungTuGoc, 'Nhà cung cấp')
                        WHEN khsx.maKeHoach IS NOT NULL THEN CONCAT(khsx.maPhanXuong, ' (', khsx.maKeHoach, ')')
                        ELSE COALESCE(pyc.maChungTuGoc, 'Phân xưởng sản xuất')
                    END AS doiTac,
                    pyc.maChungTuGoc,
                    COALESCE(nl.maNL, tp.maTP) AS maMatHang,
                    COALESCE(nl.tenNL, tp.tenTP) AS tenMatHang,
                    COALESCE(nl.donViTinh, tp.donViTinh) AS donViTinh,
                    COALESCE(ld.maLoNL, ld.maLoTP) AS maLo,
                    COALESCE(ct.viTriSummary, 'Chưa ghi nhận kệ') AS viTriKe,
                    ld.soLuongPhanBo AS soLuongKeHoach,
                    COALESCE(ld.slThucNhap, pnk.slThucNhap) AS soLuongThucTe,
                    ld.soLuongChenhLech AS chenhLech,
                    COALESCE(ld.lyDoChenhLech, pnk.lyDoChenhLech) AS lyDoChenhLech,
                    COALESCE(ld.ghiChuNhap, pnk.ghiChu) AS ghiChu,
                    nv.hoTen AS nguoiLap
                FROM phieunhapkho pnk
                JOIN chitietdieuphoinhap ld ON ld.maPNK = pnk.maPNK
                JOIN lenhdieuphoinhap ldh ON ld.maLenhDieuPhoi = ldh.maLenhDieuPhoi
                JOIN phieuyeucaunhap pyc ON ldh.maPhieuYeuCau = pyc.maPhieuYeuCau
                JOIN kho k ON ld.maKhoTiepNhan = k.maKho
                JOIN nhanvien nv ON pnk.nguoiLap = nv.maNV
                LEFT JOIN nhacungcap ncc ON pyc.maNCC = ncc.maNCC
                LEFT JOIN kehoachsanxuat khsx ON pyc.maKeHoach = khsx.maKeHoach
                LEFT JOIN longuyenlieu lnl ON ld.maLoNL = lnl.maLoNL
                LEFT JOIN nguyenlieu nl ON lnl.maNL = nl.maNL
                LEFT JOIN lothanhpham ltp ON ld.maLoTP = ltp.maLoTP
                LEFT JOIN thanhpham tp ON ltp.maTP = tp.maTP
                LEFT JOIN (
                    SELECT
                        maChiTietLenh,
                        GROUP_CONCAT(
                            CONCAT(maViTri, ' (', REPLACE(FORMAT(soLuongNhap, 2), '.00', ''), ')')
                            ORDER BY maViTri SEPARATOR ', '
                        ) AS viTriSummary
                    FROM chitietphieunhap
                    GROUP BY maChiTietLenh
                ) ct ON ld.maChiTiet = ct.maChiTietLenh
                WHERE " . implode(' AND ', $wImp) . "
            ";

            $stImp = $this->conn->prepare($sqlImp);
            $stImp->execute($pImp);
            foreach ($stImp->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $r['soLuongKeHoach'] = (float)$r['soLuongKeHoach'];
                $r['soLuongThucTe']  = (float)$r['soLuongThucTe'];
                $r['chenhLech']      = (float)$r['chenhLech'];
                $r['itemKey']        = $r['loaiCode'] . ':' . $r['maMatHang'];
                if ($this->matchKeyword($r, $kwLower)) {
                    $docs[] = $r;
                }
            }
        }

        if ($loaiGiaoDich !== 'NHAP') {
            $wExp = ["pxk.trangThai = 'Hoàn tất'", 'pxk.ngayXuat >= ?', 'pxk.ngayXuat <= ?'];
            $pExp = [$fromTs, $toTs];
            if ($maKho !== 'ALL') {
                $wExp[] = 'pxk.maKho = ?';
                $pExp[] = $maKho;
            }
            if ($loaiMatHang === 'NL') {
                $wExp[] = 'ctpx.maLoNL IS NOT NULL';
            } elseif ($loaiMatHang === 'TP') {
                $wExp[] = 'ctpx.maLoTP IS NOT NULL';
            }

            $sqlExp = "
                SELECT
                    pxk.maPXK AS maChungTu,
                    pxk.ngayXuat AS ngayGiaoDich,
                    pxk.maLenh,
                    CASE WHEN ctpx.maLoNL IS NOT NULL THEN 'Xuất nguyên liệu' ELSE 'Xuất thành phẩm' END AS loaiChungTu,
                    'XUAT' AS huong,
                    CASE WHEN ctpx.maLoNL IS NOT NULL THEN 'NL' ELSE 'TP' END AS loaiCode,
                    k.maKho,
                    k.tenKho,
                    pxk.donViNhan AS doiTac,
                    pyc.maPhieuYeuCau AS maChungTuGoc,
                    COALESCE(nl.maNL, tp.maTP) AS maMatHang,
                    COALESCE(nl.tenNL, tp.tenTP) AS tenMatHang,
                    COALESCE(nl.donViTinh, tp.donViTinh) AS donViTinh,
                    COALESCE(ctpx.maLoNL, ctpx.maLoTP) AS maLo,
                    ctpx.maViTri AS viTriKe,
                    ctpx.soLuongDuKien AS soLuongKeHoach,
                    ctpx.soLuongThucXuat AS soLuongThucTe,
                    (ctpx.soLuongDuKien - ctpx.soLuongThucXuat) AS chenhLech,
                    COALESCE(ctpx.lyDoChenhLech, pxk.lyDoChenhLech) AS lyDoChenhLech,
                    ld.trangThai AS ghiChu,
                    nv.hoTen AS nguoiLap
                FROM phieuxuatkho pxk
                JOIN chitietphieuxuat ctpx ON pxk.maPXK = ctpx.maPXK
                JOIN lenhdieuphoixuat ld ON pxk.maLenh = ld.maLenh
                JOIN phieuyeucauxuat pyc ON ld.maPhieuYeuCau = pyc.maPhieuYeuCau
                JOIN kho k ON pxk.maKho = k.maKho
                JOIN nhanvien nv ON pxk.nguoiLap = nv.maNV
                LEFT JOIN longuyenlieu lnl ON ctpx.maLoNL = lnl.maLoNL
                LEFT JOIN nguyenlieu nl ON lnl.maNL = nl.maNL
                LEFT JOIN lothanhpham ltp ON ctpx.maLoTP = ltp.maLoTP
                LEFT JOIN thanhpham tp ON ltp.maTP = tp.maTP
                WHERE " . implode(' AND ', $wExp) . "
            ";

            $stExp = $this->conn->prepare($sqlExp);
            $stExp->execute($pExp);
            foreach ($stExp->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $r['soLuongKeHoach'] = (float)$r['soLuongKeHoach'];
                $r['soLuongThucTe']  = (float)$r['soLuongThucTe'];
                $r['chenhLech']      = max(0.0, (float)$r['chenhLech']);
                $r['itemKey']        = $r['loaiCode'] . ':' . $r['maMatHang'];
                if ($this->matchKeyword($r, $kwLower)) {
                    $docs[] = $r;
                }
            }
        }

        usort($docs, static function (array $a, array $b): int {
            $cmp = strcmp((string)$b['ngayGiaoDich'], (string)$a['ngayGiaoDich']);
            return ($cmp !== 0) ? $cmp : strcmp((string)$b['maChungTu'], (string)$a['maChungTu']);
        });

        return $docs;
    }

    private function getVarianceRecords(
        string $tuNgay,
        string $denNgay,
        string $maKho,
        string $loaiGiaoDich,
        string $loaiMatHang,
        string $keyword
    ): array {
        $rows = [];
        $fromTs = $tuNgay . ' 00:00:00';
        $toTs   = $denNgay . ' 23:59:59';
        $kwLower = $keyword !== '' ? mb_strtolower($keyword, 'UTF-8') : '';

        if ($loaiGiaoDich !== 'XUAT') {
            $wImp = [
                "pnk.trangThai = 'Hoàn tất'",
                'pnk.soLuongChenhLech > 0',
                'pnk.ngayNhapThucTe >= ?',
                'pnk.ngayNhapThucTe <= ?',
            ];
            $pImp = [$fromTs, $toTs];
            if ($maKho !== 'ALL') {
                $wImp[] = 'ld.maKhoTiepNhan = ?';
                $pImp[] = $maKho;
            }
            if ($loaiMatHang === 'NL') {
                $wImp[] = 'ld.maLoNL IS NOT NULL';
            } elseif ($loaiMatHang === 'TP') {
                $wImp[] = 'ld.maLoTP IS NOT NULL';
            }

            $sqlImpVar = "
                SELECT
                    'Chênh lệch nhập kho' AS loaiSuCo,
                    'NHAP' AS huong,
                    CASE WHEN ld.maLoNL IS NOT NULL THEN 'NL' ELSE 'TP' END AS loaiCode,
                    pnk.maPNK AS maChungTu,
                    pnk.ngayNhapThucTe AS ngayGhiNhan,
                    k.tenKho,
                    COALESCE(nl.maNL, tp.maTP) AS maMatHang,
                    COALESCE(nl.tenNL, tp.tenTP) AS tenMatHang,
                    COALESCE(nl.donViTinh, tp.donViTinh) AS donViTinh,
                    COALESCE(ld.maLoNL, ld.maLoTP) AS maLo,
                    ld.soLuongPhanBo AS soLuongKeHoach,
                    COALESCE(ld.slThucNhap, pnk.slThucNhap) AS soLuongThucTe,
                    ld.soLuongChenhLech AS soLuongChenhLech,
                    COALESCE(ld.lyDoChenhLech, ld.ghiChuNhap, pnk.lyDoChenhLech, pnk.ghiChu, 'Không rõ lý do') AS lyDo,
                    NULL AS maBienBanLienQuan,
                    nv.hoTen AS nguoiLap
                FROM phieunhapkho pnk
                JOIN chitietdieuphoinhap ld ON ld.maPNK = pnk.maPNK
                JOIN kho k ON ld.maKhoTiepNhan = k.maKho
                JOIN nhanvien nv ON pnk.nguoiLap = nv.maNV
                LEFT JOIN longuyenlieu lnl ON ld.maLoNL = lnl.maLoNL
                LEFT JOIN nguyenlieu nl ON lnl.maNL = nl.maNL
                LEFT JOIN lothanhpham ltp ON ld.maLoTP = ltp.maLoTP
                LEFT JOIN thanhpham tp ON ltp.maTP = tp.maTP
                WHERE " . implode(' AND ', $wImp) . "
            ";
            $st = $this->conn->prepare($sqlImpVar);
            $st->execute($pImp);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $r['soLuongKeHoach']   = (float)$r['soLuongKeHoach'];
                $r['soLuongThucTe']    = (float)$r['soLuongThucTe'];
                $r['soLuongChenhLech'] = (float)$r['soLuongChenhLech'];
                $r['tyLeChenhLechPct'] = $r['soLuongKeHoach'] > 0
                    ? round(($r['soLuongChenhLech'] / $r['soLuongKeHoach']) * 100, 2)
                    : 0.0;
                if ($kwLower === '' || mb_strpos(mb_strtolower($r['maChungTu'] . ' ' . $r['maMatHang'] . ' ' . $r['tenMatHang'] . ' ' . $r['lyDo'], 'UTF-8'), $kwLower) !== false) {
                    $rows[] = $r;
                }
            }
        }

        if ($loaiGiaoDich !== 'NHAP') {
            $wExp = [
                "pxk.trangThai = 'Hoàn tất'",
                'ctpx.soLuongThucXuat < ctpx.soLuongDuKien',
                'pxk.ngayXuat >= ?',
                'pxk.ngayXuat <= ?',
            ];
            $pExp = [$fromTs, $toTs];
            if ($maKho !== 'ALL') {
                $wExp[] = 'pxk.maKho = ?';
                $pExp[] = $maKho;
            }
            if ($loaiMatHang === 'NL') {
                $wExp[] = 'ctpx.maLoNL IS NOT NULL';
            } elseif ($loaiMatHang === 'TP') {
                $wExp[] = 'ctpx.maLoTP IS NOT NULL';
            }

            $sqlExpVar = "
                SELECT
                    'Xuất thiếu thực tế' AS loaiSuCo,
                    'XUAT' AS huong,
                    CASE WHEN ctpx.maLoNL IS NOT NULL THEN 'NL' ELSE 'TP' END AS loaiCode,
                    pxk.maPXK AS maChungTu,
                    pxk.ngayXuat AS ngayGhiNhan,
                    k.tenKho,
                    COALESCE(nl.maNL, tp.maTP) AS maMatHang,
                    COALESCE(nl.tenNL, tp.tenTP) AS tenMatHang,
                    COALESCE(nl.donViTinh, tp.donViTinh) AS donViTinh,
                    COALESCE(ctpx.maLoNL, ctpx.maLoTP) AS maLo,
                    ctpx.soLuongDuKien AS soLuongKeHoach,
                    ctpx.soLuongThucXuat AS soLuongThucTe,
                    (ctpx.soLuongDuKien - ctpx.soLuongThucXuat) AS soLuongChenhLech,
                    COALESCE(ctpx.lyDoChenhLech, pxk.lyDoChenhLech, bbth.lyDoThieu, 'Không đủ hàng thực xuất') AS lyDo,
                    bbth.maBienBan AS maBienBanLienQuan,
                    nv.hoTen AS nguoiLap
                FROM phieuxuatkho pxk
                JOIN chitietphieuxuat ctpx ON pxk.maPXK = ctpx.maPXK
                JOIN kho k ON pxk.maKho = k.maKho
                JOIN nhanvien nv ON pxk.nguoiLap = nv.maNV
                LEFT JOIN (
                    SELECT
                        maPXK,
                        GROUP_CONCAT(DISTINCT maBienBan ORDER BY maBienBan SEPARATOR ', ') AS maBienBan,
                        GROUP_CONCAT(DISTINCT NULLIF(TRIM(lyDoThieu), '') SEPARATOR '; ') AS lyDoThieu
                    FROM bienbanthieuhang
                    GROUP BY maPXK
                ) bbth ON pxk.maPXK = bbth.maPXK
                LEFT JOIN longuyenlieu lnl ON ctpx.maLoNL = lnl.maLoNL
                LEFT JOIN nguyenlieu nl ON lnl.maNL = nl.maNL
                LEFT JOIN lothanhpham ltp ON ctpx.maLoTP = ltp.maLoTP
                LEFT JOIN thanhpham tp ON ltp.maTP = tp.maTP
                WHERE " . implode(' AND ', $wExp) . "
            ";
            $st = $this->conn->prepare($sqlExpVar);
            $st->execute($pExp);
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $r['soLuongKeHoach']   = (float)$r['soLuongKeHoach'];
                $r['soLuongThucTe']    = (float)$r['soLuongThucTe'];
                $r['soLuongChenhLech'] = round((float)$r['soLuongChenhLech'], 2);
                $r['tyLeChenhLechPct'] = $r['soLuongKeHoach'] > 0
                    ? round(($r['soLuongChenhLech'] / $r['soLuongKeHoach']) * 100, 2)
                    : 0.0;
                if ($kwLower === '' || mb_strpos(mb_strtolower($r['maChungTu'] . ' ' . $r['maMatHang'] . ' ' . $r['tenMatHang'] . ' ' . $r['lyDo'], 'UTF-8'), $kwLower) !== false) {
                    $rows[] = $r;
                }
            }
        }

        usort($rows, static fn($a, $b) => strcmp((string)$b['ngayGhiNhan'], (string)$a['ngayGhiNhan']));
        return $rows;
    }

    private function matchKeyword(array $row, string $kwLower): bool
    {
        if ($kwLower === '') {
            return true;
        }
        $haystack = mb_strtolower(
            ($row['maChungTu'] ?? '') . ' ' .
            ($row['maLenh'] ?? '') . ' ' .
            ($row['maMatHang'] ?? '') . ' ' .
            ($row['tenMatHang'] ?? '') . ' ' .
            ($row['maLo'] ?? '') . ' ' .
            ($row['doiTac'] ?? '') . ' ' .
            ($row['viTriKe'] ?? '') . ' ' .
            ($row['nguoiLap'] ?? ''),
            'UTF-8'
        );
        return mb_strpos($haystack, $kwLower) !== false;
    }

    private function calcDeltaPercent(float $current, float $previous): ?float
    {
        if ($previous <= 0) {
            return null;
        }
        return round((($current - $previous) / $previous) * 100, 1);
    }
}