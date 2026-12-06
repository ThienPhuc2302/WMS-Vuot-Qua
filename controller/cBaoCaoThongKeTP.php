<?php
/**
 * =========================================================================
 * CONTROLLER: cBaoCaoThongKeTP
 * Chức năng: Báo cáo thống kê tổng hợp toàn nhà máy (Dashboard Ban Giám Đốc)
 * Use Case: UC 3.4 - Xem báo cáo thống kê
 * Phụ trách: Ban giám đốc (Role: VT06 / BanGiamDoc)
 * Tài liệu: Module 3 (05_Usecase/module 3 test case usecase fix.md)
 * Nguyên tắc: 100% Real MySQL Data - Zero Defensive Fallbacks
 * =========================================================================
 */
class cBaoCaoThongKeTP
{
    private mBaoCaoThongKeTP $model;

    public function __construct()
    {
        $this->model = new mBaoCaoThongKeTP();
    }

    /**
     * Kiểm tra quyền thao tác theo ma trận phân quyền RBAC từ CSDL (CN027)
     */
    private function checkPermission(string $requiredCap = 'xem'): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $user = $_SESSION['user'] ?? null;
        if (!$user || empty($user['maNV']) || empty($user['maVaiTro'])) {
            return false;
        }

        $perms = $_SESSION['permissions'] ?? PermissionHelper::getRolePermissions($user['maVaiTro']);
        $cnPerm = $perms['CN027'] ?? null;
        if (!$cnPerm || empty($cnPerm['xem'])) {
            return false;
        }

        if ($requiredCap === 'xem') {
            return true;
        }
        return !empty($cnPerm[$requiredCap]);
    }

    /**
     * Điều phối mặc định: hiển thị trang Dashboard Báo cáo thống kê.
     */
    public function index(): void
    {
        if (!$this->checkPermission('xem')) {
            header("Location: index.php?page=trangchu&error=forbidden");
            exit();
        }

        $filters = $this->resolveFilterParams($_GET);
        $reportData = $this->model->layDuLieuBaoCao(
            $filters['maKho'],
            $filters['tuNgay'],
            $filters['denNgay'],
            $filters['mucHSD'],
            $filters['comparePrev']
        );
        $currentUser = $_SESSION['user'] ?? null;

        include __DIR__ . '/../view/layout/header.php';
        include __DIR__ . '/../view/vBaoCaoThongKeTP.php';
        include __DIR__ . '/../view/layout/footer.php';
    }

    /**
     * AJAX JSON endpoint: Lọc lại toàn bộ dữ liệu báo cáo theo điều kiện.
     */
    public function filter(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'Lỗi phân quyền: Bạn không có quyền xem báo cáo thống kê tổng hợp (CN027)!',
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            $filters = $this->resolveFilterParams($_GET);
            if ($filters['tuNgay'] > $filters['denNgay']) {
                http_response_code(400);
                echo json_encode([
                    'success' => false,
                    'code'    => 'INVALID_DATE_RANGE',
                    'message' => 'Ngày bắt đầu không được lớn hơn ngày kết thúc.',
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            $data = $this->model->layDuLieuBaoCao(
                $filters['maKho'],
                $filters['tuNgay'],
                $filters['denNgay'],
                $filters['mucHSD'],
                $filters['comparePrev']
            );

            echo json_encode([
                'success' => true,
                'data'    => $data,
            ], JSON_UNESCAPED_UNICODE);
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Lỗi truy vấn dữ liệu báo cáo: ' . $e->getMessage(),
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Kết xuất báo cáo đa sheet chuẩn .xlsx (OOXML) tải xuống trực tiếp.
     */
    public function exportExcel(): void
    {
        if (!$this->checkPermission('xem')) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Lỗi phân quyền: Bạn không có quyền xuất báo cáo thống kê tổng hợp (CN027)!';
            return;
        }

        $filters = $this->resolveFilterParams($_GET);
        if ($filters['tuNgay'] > $filters['denNgay']) {
            http_response_code(400);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Ngày bắt đầu không được lớn hơn ngày kết thúc.';
            return;
        }

        $data = $this->model->layDuLieuBaoCao(
            $filters['maKho'],
            $filters['tuNgay'],
            $filters['denNgay'],
            $filters['mucHSD'],
            $filters['comparePrev']
        );

        $kpis = $data['kpis'];
        $dio  = $kpis['dio'];
        $hsd  = $kpis['shelfLifeHealth'];
        $qc   = $kpis['qcPassRate'];
        $shr  = $kpis['shrinkageRate'];
        $currentUserName = (string)($_SESSION['user']['hoTen'] ?? '');

        $rows = [];
        $c = static fn($val, int $s = 0): array => ['v' => $val, 's' => $s];

        // Khối Header công ty & thông tin báo cáo
        $rows[] = [$c('CÔNG TY CỔ PHẦN BÁNH QUY VƯỢT QUA', 2)];
        $rows[] = [$c('Nhà máy sản xuất bánh quy — Bộ phận Quản lý Kho vận', 0)];
        $rows[] = [$c('Địa chỉ: KCN Tân Bình, TP. Hồ Chí Minh', 0)];
        $rows[] = [];
        $rows[] = [$c('BÁO CÁO THỐNG KÊ TỔNG HỢP KHO VẬN', 1)];
        $rows[] = [$c('Phạm vi kho:', 2), $c($data['filters']['tenKhoDangChon'] . ' (' . $filters['maKho'] . ')', 0)];
        $rows[] = [$c('Kỳ báo cáo:', 2), $c(date('d/m/Y', strtotime($filters['tuNgay'])) . ' đến ' . date('d/m/Y', strtotime($filters['denNgay'])) . ' (' . $data['filters']['soNgayKy'] . ' ngày)', 0)];
        $rows[] = [$c('Ngày giờ xuất:', 2), $c(date('d/m/Y H:i'), 0)];
        $rows[] = [];

        // PHẦN I: CHỈ SỐ KPI TỔNG QUAN
        $rows[] = [$c('PHẦN I. CHỈ SỐ KPI TỔNG QUAN', 2)];
        $rows[] = [$c('STT', 3), $c('Nhóm chỉ tiêu', 3), $c('Chỉ số chi tiết', 3), $c('Giá trị', 3), $c('ĐVT / Ghi chú', 3)];
        $kpiItems = [
            [1, 'Tổng Nhập – Xuất trong kỳ', 'Tổng thực nhập trong kỳ', (float)$dio['tongNhapKy'], 'Đơn vị'],
            [2, 'Tổng Nhập – Xuất trong kỳ', 'Tổng thực xuất trong kỳ', (float)$dio['tongXuatKy'], 'Đơn vị'],
            [3, 'Tổng Nhập – Xuất trong kỳ', 'Tổng tồn kho hiện tại', (float)$dio['tongTonHienTai'], 'Đơn vị'],
            [4, 'Tổng Nhập – Xuất trong kỳ', 'Tốc độ xuất trung bình/ngày', (float)$dio['xuatTBNgay'], 'Đơn vị/ngày'],
            [5, 'Tỷ lệ tồn an toàn HSD', 'Tỷ lệ tồn kho an toàn (> 30 ngày)', (float)$hsd['safePercent'], '%'],
            [6, 'Tỷ lệ tồn an toàn HSD', 'Tồn kho an toàn (> 30 ngày)', (float)$hsd['slAnToan'], 'Đơn vị'],
            [7, 'Tỷ lệ tồn an toàn HSD', 'Tồn kho rủi ro (<= 30 ngày)', (float)$hsd['slRuiRo'], 'Đơn vị'],
            [8, 'Tỷ lệ tồn an toàn HSD', 'Số lô cận hạn / quá hạn (<= 30 ngày)', (int)$hsd['soLoCanHan'], 'Lô (gồm ' . (int)$hsd['soLoKhanCap'] . ' lô khẩn cấp < 15n)'],
            [9, 'Tỷ lệ đạt QC', 'Tỷ lệ QC đạt chuẩn', $qc['passRate'] !== null ? (float)$qc['passRate'] : 'Chưa có', '% (' . $qc['passedLots'] . '/' . $qc['totalLots'] . ' lô đạt)'],
            [10, 'Tỷ lệ đạt QC', 'Tỷ lệ đạt Nguyên liệu (NCC)', $qc['nccPassRate'] !== null ? (float)$qc['nccPassRate'] : 'Chưa có', '%'],
            [11, 'Tỷ lệ đạt QC', 'Tỷ lệ đạt Thành phẩm (SX)', $qc['sxPassRate'] !== null ? (float)$qc['sxPassRate'] : 'Chưa có', '%'],
            [12, 'Tỷ lệ hao hụt', 'Tỷ lệ hao hụt & tổn thất', (float)$shr['rate'], '% (Ngưỡng <= ' . $shr['threshold'] . '%)'],
            [13, 'Tỷ lệ hao hụt', 'Hàng hỏng / Đề nghị tiêu hủy / Lệch âm', (float)$shr['tongTonThat'], 'Hỏng: ' . $shr['slHong'] . ' | Hủy: ' . $shr['slTieuHuy'] . ' | Lệch âm: ' . $shr['slLechAmKiemKe']],
        ];
        foreach ($kpiItems as $item) {
            $valCell = is_float($item[3]) ? $c($item[3], 7) : (is_int($item[3]) ? $c($item[3], 6) : $c($item[3], 4));
            $rows[] = [$c($item[0], 5), $c($item[1], 4), $c($item[2], 4), $valCell, $c($item[4], 4)];
        }
        $rows[] = [];

        // PHẦN II: THỐNG KÊ NHẬP – XUẤT THEO THỜI GIAN
        $rows[] = [$c('PHẦN II. THỐNG KÊ NHẬP – XUẤT THEO THỜI GIAN', 2)];
        $rows[] = [$c('STT', 3), $c('Ngày', 3), $c('Nhập NL', 3), $c('Nhập TP', 3), $c('Tổng nhập', 3), $c('Xuất NL', 3), $c('Xuất TP', 3), $c('Tổng xuất', 3), $c('Phiếu nhập', 3), $c('Phiếu xuất', 3)];
        $trendSeries = $data['trendForecast']['series'] ?? [];
        $p2Start = count($rows) + 1;
        foreach ($trendSeries as $idx => $pt) {
            $rows[] = [
                $c($idx + 1, 5),
                $c(date('d/m/Y', strtotime($pt['ngay'])), 5),
                $c((float)$pt['nhapNL'], 6),
                $c((float)$pt['nhapTP'], 6),
                $c((float)$pt['tongNhap'], 6),
                $c((float)$pt['xuatNL'], 6),
                $c((float)$pt['xuatTP'], 6),
                $c((float)$pt['tongXuat'], 6),
                $c((int)$pt['soPhieuNhap'], 6),
                $c((int)$pt['soPhieuXuat'], 6),
            ];
        }
        $p2End = count($rows);
        if ($p2End >= $p2Start) {
            $rows[] = [
                $c('', 8),
                $c('TỔNG CỘNG', 8),
                $c("=SUM(C{$p2Start}:C{$p2End})", 9),
                $c("=SUM(D{$p2Start}:D{$p2End})", 9),
                $c("=SUM(E{$p2Start}:E{$p2End})", 9),
                $c("=SUM(F{$p2Start}:F{$p2End})", 9),
                $c("=SUM(G{$p2Start}:G{$p2End})", 9),
                $c("=SUM(H{$p2Start}:H{$p2End})", 9),
                $c("=SUM(I{$p2Start}:I{$p2End})", 9),
                $c("=SUM(J{$p2Start}:J{$p2End})", 9),
            ];
        }
        $rows[] = [];

        // PHẦN III: TÌNH TRẠNG SỬ DỤNG SỨC CHỨA CÁC KHO
        $rows[] = [$c('PHẦN III. TÌNH TRẠNG SỬ DỤNG SỨC CHỨA CÁC KHO', 2)];
        $rows[] = [$c('STT', 3), $c('Mã kho', 3), $c('Tên kho', 3), $c('Loại kho', 3), $c('Trạng thái', 3), $c('Sức chứa hiện tại', 3), $c('Sức chứa tối đa', 3), $c('Tỷ lệ lấp đầy (%)', 3)];
        $p3Start = count($rows) + 1;
        foreach ($data['warehousePressure'] as $idx => $wp) {
            $rows[] = [
                $c($idx + 1, 5),
                $c($wp['maKho'], 4),
                $c($wp['tenKho'], 4),
                $c($wp['loaiKho'], 4),
                $c($wp['trangThai'], 5),
                $c((float)$wp['sucChuaHienTai'], 6),
                $c((float)$wp['sucChuaToiDa'], 6),
                $c((float)$wp['tyLeLapDay'], 7),
            ];
        }
        $p3End = count($rows);
        if ($p3End >= $p3Start) {
            $rows[] = [
                $c('', 8),
                $c('', 8),
                $c('TỔNG CỘNG', 8),
                $c('', 8),
                $c('', 8),
                $c("=SUM(F{$p3Start}:F{$p3End})", 9),
                $c("=SUM(G{$p3Start}:G{$p3End})", 9),
                $c('', 8),
            ];
        }
        $rows[] = [];

        // PHẦN IV: TOP MẶT HÀNG XUẤT KHO NHIỀU NHẤT TRONG KỲ
        $rows[] = [$c('PHẦN IV. TOP MẶT HÀNG XUẤT KHO NHIỀU NHẤT TRONG KỲ', 2)];
        $rows[] = [$c('STT', 3), $c('Mã hàng', 3), $c('Tên mặt hàng', 3), $c('Nhóm hàng', 3), $c('ĐVT', 3), $c('SL đã xuất', 3), $c('Số phiếu xuất', 3), $c('Tồn hiện tại', 3)];
        $topItems = $data['topExportItems'] ?? [];
        if (empty($topItems)) {
            $rows[] = [$c(1, 5), $c('--', 4), $c('Chưa có phát sinh xuất kho hoàn tất trong kỳ', 4), $c('--', 4), $c('--', 5), $c(0, 6), $c(0, 6), $c(0, 6)];
        } else {
            foreach ($topItems as $idx => $it) {
                $rows[] = [
                    $c($idx + 1, 5),
                    $c($it['ma'], 4),
                    $c($it['ten'], 4),
                    $c($it['loai'], 4),
                    $c($it['donViTinh'], 5),
                    $c((float)$it['tongXuat'], 6),
                    $c((int)$it['soPhieu'], 6),
                    $c((float)$it['tonHienTai'], 6),
                ];
            }
        }
        $rows[] = [];

        // PHẦN V: DANH SÁCH LÔ HÀNG CẬN HẠN / QUÁ HẠN
        $rows[] = [$c('PHẦN V. DANH SÁCH LÔ HÀNG CẬN HẠN / QUÁ HẠN (<= 30 NGÀY)', 2)];
        $rows[] = [$c('STT', 3), $c('Loại hàng', 3), $c('Mã lô', 3), $c('Mã mặt hàng', 3), $c('Tên mặt hàng', 3), $c('ĐVT', 3), $c('Kho', 3), $c('Vị trí kệ', 3), $c('SL tồn', 3), $c('Ngày SX', 3), $c('Hạn sử dụng', 3), $c('Còn lại (ngày)', 3), $c('Mức cảnh báo', 3)];
        $p5Start = count($rows) + 1;
        $sttLo = 1;
        foreach ($data['dsLoCanHan'] as $lo) {
            if ($filters['mucHSD'] === 'ALL' && (int)$lo['soNgayConLai'] > 30) {
                continue;
            }
            $rows[] = [
                $c($sttLo++, 5),
                $c($lo['loaiHang'], 4),
                $c($lo['maLo'], 4),
                $c($lo['maMatHang'], 4),
                $c($lo['tenMatHang'], 4),
                $c($lo['donViTinh'], 5),
                $c($lo['tenKho'], 4),
                $c($lo['maViTri'], 5),
                $c((float)$lo['slTon'], 6),
                $c($lo['ngaySanXuat'] ? date('d/m/Y', strtotime($lo['ngaySanXuat'])) : '--', 5),
                $c($lo['hanSuDung'] ? date('d/m/Y', strtotime($lo['hanSuDung'])) : '--', 5),
                $c((int)$lo['soNgayConLai'], 6),
                $c($lo['mucDoCanhBao'], 4),
            ];
        }
        $p5End = count($rows);
        if ($p5End >= $p5Start) {
            $rows[] = [
                $c('', 8), $c('', 8), $c('', 8), $c('', 8),
                $c('TỔNG CỘNG', 8),
                $c('', 8), $c('', 8), $c('', 8),
                $c("=SUM(I{$p5Start}:I{$p5End})", 9),
                $c('', 8), $c('', 8), $c('', 8), $c('', 8),
            ];
        }
        $rows[] = [];

        // PHẦN VI: TỔNG HỢP HỒ SƠ SỰ CỐ & XỬ LÝ
        $rows[] = [$c('PHẦN VI. TỔNG HỢP HỒ SƠ SỰ CỐ & XỬ LÝ', 2)];
        $rows[] = [$c('STT', 3), $c('Nhóm sự cố', 3), $c('Mã chứng từ', 3), $c('Ngày ghi nhận', 3), $c('Kho', 3), $c('Vị trí / Tham chiếu', 3), $c('SL ảnh hưởng', 3), $c('ĐVT', 3), $c('Nội dung / Lý do', 3), $c('Người lập', 3), $c('Trạng thái', 3)];
        $p6Start = count($rows) + 1;
        foreach ($data['dsRuiRoChenhLech'] as $idx => $rr) {
            $rows[] = [
                $c($idx + 1, 5),
                $c($rr['nhomSuCo'], 4),
                $c($rr['maChungTu'], 4),
                $c($rr['ngayGhiNhan'] ? date('d/m/Y H:i', strtotime($rr['ngayGhiNhan'])) : '--', 5),
                $c($rr['tenKho'], 4),
                $c($rr['viTri'], 4),
                $c((float)$rr['soLuongAnhHuong'], 6),
                $c($rr['donViTinh'], 5),
                $c($rr['noiDung'], 4),
                $c($rr['nguoiLap'], 4),
                $c($rr['trangThai'], 5),
            ];
        }
        $p6End = count($rows);
        if ($p6End >= $p6Start) {
            $rows[] = [
                $c('', 8), $c('', 8), $c('', 8), $c('', 8), $c('', 8),
                $c('TỔNG CỘNG', 8),
                $c("=SUM(G{$p6Start}:G{$p6End})", 9),
                $c('', 8), $c('', 8), $c('', 8), $c('', 8),
            ];
        }
        $rows[] = [];
        $rows[] = [null, null, null, null, null, null, null, $c('Ngày ' . date('d') . ' tháng ' . date('m') . ' năm ' . date('Y'), 11)];
        $rows[] = [null, $c('Người lập biểu', 10), null, null, null, null, null, $c('Ban giám đốc', 10)];
        $rows[] = [null, $c('(Ký, họ tên)', 11), null, null, null, null, null, $c('(Ký, họ tên, đóng dấu)', 11)];
        $rows[] = [];
        $rows[] = [];
        $rows[] = [];
        $rows[] = [null, $c($currentUserName, 10)];

        $colWidths = [8, 22, 26, 22, 32, 16, 24, 18, 28, 18, 16, 15, 20];
        $xlsxBinary = $this->buildXlsxBinary([
            ['name' => 'BaoCaoThongKe', 'rows' => $rows, 'colWidths' => $colWidths],
        ]);

        $fileName = 'BaoCaoThongKe_' . str_replace('-', '', $filters['tuNgay']) . '_' . str_replace('-', '', $filters['denNgay']) . '.xlsx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Content-Length: ' . strlen($xlsxBinary));
        header('Cache-Control: max-age=0');
        echo $xlsxBinary;
    }

    /**
     * Chuẩn hóa tham số lọc từ GET (mặc định 30 ngày gần nhất, toàn bộ kho).
     */
    private function resolveFilterParams(array $input): array
    {
        $maKho       = trim((string)($input['maKho'] ?? 'ALL'));
        $tuNgay      = trim((string)($input['tuNgay'] ?? ''));
        $denNgay     = trim((string)($input['denNgay'] ?? ''));
        $mucHSD      = trim((string)($input['mucHSD'] ?? 'ALL'));
        $compareRaw  = $input['comparePrev'] ?? '1';
        $comparePrev = !in_array((string)$compareRaw, ['0', 'false', 'off'], true);

        if ($maKho === '') {
            $maKho = 'ALL';
        }
        if (!$this->isValidDate($denNgay)) {
            $denNgay = date('Y-m-d');
        }
        if (!$this->isValidDate($tuNgay)) {
            $tuNgay = date('Y-m-d', strtotime($denNgay . ' -29 days'));
        }
        if (!in_array($mucHSD, ['CAN_HAN_30', 'KHAN_CAP', 'CAN_HAN_15_30', 'ALL'], true)) {
            $mucHSD = 'ALL';
        }

        return [
            'maKho'       => $maKho,
            'tuNgay'      => $tuNgay,
            'denNgay'     => $denNgay,
            'mucHSD'      => $mucHSD,
            'comparePrev' => $comparePrev,
        ];
    }

    private function isValidDate(string $dateStr): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateStr)) {
            return false;
        }
        $parts = explode('-', $dateStr);
        return checkdate((int)$parts[1], (int)$parts[2], (int)$parts[0]);
    }

    /**
     * Tạo tệp .xlsx chuẩn OOXML hoàn chỉnh bằng Pure PHP (STORE ZIP, không phụ thuộc ZipArchive).
     */
    private function buildXlsxBinary(array $sheets): string
    {
        $files = [];
        $contentTypes = [
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>',
            '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">',
            '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>',
            '<Default Extension="xml" ContentType="application/xml"/>',
            '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>',
            '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>',
        ];

        $wbSheets = [];
        $wbRels = [];
        foreach ($sheets as $idx => $sheet) {
            $num = $idx + 1;
            $sheetName = htmlspecialchars($sheet['name'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $contentTypes[] = '<Override PartName="/xl/worksheets/sheet' . $num . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $wbSheets[] = '<sheet name="' . $sheetName . '" sheetId="' . $num . '" r:id="rId' . $num . '"/>';
            $wbRels[] = '<Relationship Id="rId' . $num . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $num . '.xml"/>';
            $files["xl/worksheets/sheet{$num}.xml"] = $this->buildWorksheetXml($sheet['rows'], $sheet['colWidths'] ?? []);
        }
        $stylesRelId = count($sheets) + 1;
        $wbRels[] = '<Relationship Id="rId' . $stylesRelId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';
        $contentTypes[] = '</Types>';

        $files['[Content_Types].xml'] = implode('', $contentTypes);
        $files['_rels/.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
        $files['xl/workbook.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . implode('', $wbSheets) . '</sheets>'
            . '</workbook>';
        $files['xl/_rels/workbook.xml.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . implode('', $wbRels)
            . '</Relationships>';
        $files['xl/styles.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="2">'
            . '<numFmt numFmtId="164" formatCode="#,##0"/>'
            . '<numFmt numFmtId="165" formatCode="#,##0.00"/>'
            . '</numFmts>'
            . '<fonts count="4">'
            . '<font><sz val="10"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="14"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
            . '<font><i/><sz val="10"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE2E8F0"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="3">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FF334155"/></left><right style="thin"><color rgb="FF334155"/></right><top style="thin"><color rgb="FF334155"/></top><bottom style="thin"><color rgb="FF334155"/></bottom><diagonal/></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="12">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="2" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="2" fillId="3" borderId="2" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';

        return $this->packZipStore($files);
    }

    private function buildWorksheetXml(array $rows, array $colWidths = []): string
    {
        $colsXml = '';
        if (!empty($colWidths)) {
            $colsXml = '<cols>';
            foreach ($colWidths as $idx => $width) {
                $colNum = $idx + 1;
                $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . (float)$width . '" customWidth="1"/>';
            }
            $colsXml .= '</cols>';
        }

        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . $colsXml
            . '<sheetData>';

        foreach ($rows as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $xml .= '<row r="' . $rowNum . '">';
            foreach ($row as $cIdx => $cell) {
                if ($cell === null) {
                    continue;
                }
                $val = is_array($cell) ? ($cell['v'] ?? '') : $cell;
                $sIdx = is_array($cell) ? (int)($cell['s'] ?? 0) : 0;
                $colRef = $this->colLetter($cIdx) . $rowNum;
                $styleAttr = $sIdx > 0 ? ' s="' . $sIdx . '"' : '';

                if (is_string($val) && str_starts_with($val, '=')) {
                    $formula = htmlspecialchars(substr($val, 1), ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $xml .= '<c r="' . $colRef . '"' . $styleAttr . '><f>' . $formula . '</f></c>';
                } elseif (is_int($val) || is_float($val)) {
                    $xml .= '<c r="' . $colRef . '"' . $styleAttr . '><v>' . $val . '</v></c>';
                } else {
                    $escaped = htmlspecialchars((string)$val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    $xml .= '<c r="' . $colRef . '" t="inlineStr"' . $styleAttr . '><is><t>' . $escaped . '</t></is></c>';
                }
            }
            $xml .= '</row>';
        }

        return $xml . '</sheetData></worksheet>';
    }

    private function colLetter(int $index): string
    {
        $letter = '';
        $n = $index + 1;
        while ($n > 0) {
            $rem = ($n - 1) % 26;
            $letter = chr(65 + $rem) . $letter;
            $n = intdiv($n - 1, 26);
        }
        return $letter;
    }

    private function packZipStore(array $files): string
    {
        $dataBlock = '';
        $centralDir = '';
        $offset = 0;

        foreach ($files as $name => $content) {
            $len = strlen($content);
            $crc = crc32($content);
            $nameLen = strlen($name);

            $localHeader = "\x50\x4b\x03\x04"
                . pack('v', 20)
                . pack('v', 0x0800)
                . pack('v', 0)
                . pack('v', 0)
                . pack('v', 0x5421)
                . pack('V', $crc)
                . pack('V', $len)
                . pack('V', $len)
                . pack('v', $nameLen)
                . pack('v', 0)
                . $name;

            $dataBlock .= $localHeader . $content;

            $centralHeader = "\x50\x4b\x01\x02"
                . pack('v', 20)
                . pack('v', 20)
                . pack('v', 0x0800)
                . pack('v', 0)
                . pack('v', 0)
                . pack('v', 0x5421)
                . pack('V', $crc)
                . pack('V', $len)
                . pack('V', $len)
                . pack('v', $nameLen)
                . pack('v', 0)
                . pack('v', 0)
                . pack('v', 0)
                . pack('v', 0)
                . pack('V', 0)
                . pack('V', $offset)
                . $name;

            $centralDir .= $centralHeader;
            $offset += strlen($localHeader) + $len;
        }

        $count = count($files);
        $eocd = "\x50\x4b\x05\x06"
            . pack('v', 0)
            . pack('v', 0)
            . pack('v', $count)
            . pack('v', $count)
            . pack('V', strlen($centralDir))
            . pack('V', $offset)
            . pack('v', 0);

        return $dataBlock . $centralDir . $eocd;
    }
}
