<?php
/**
 * =========================================================================
 * VIEW: vBaoCaoThongKeTP.php
 * Chức năng: Báo cáo thống kê tổng hợp toàn nhà máy (Dashboard Ban Giám Đốc)
 * Use Case: UC 3.4 - Xem báo cáo thống kê
 * Phụ trách: Ban giám đốc (Role: VT06 / BanGiamDoc)
 * Tài liệu: Module 3 (05_Usecase/module 3 test case usecase fix.md)
 * Kiến trúc: Pure MVC BiscuitWMS - 100% Real MySQL Data
 * =========================================================================
 *
 * @var array      $reportData  Dữ liệu báo cáo ban đầu từ cBaoCaoThongKeTP::index()
 * @var array|null $currentUser Thông tin Ban Giám Đốc từ $_SESSION['user']
 */

$reportData  = isset($reportData) && is_array($reportData) ? $reportData : [];
$filters     = $reportData['filters'] ?? ['maKho' => 'ALL', 'tuNgay' => '', 'denNgay' => '', 'mucHSD' => 'CAN_HAN_30'];
$dsKho       = $reportData['dsKho'] ?? [];
$currentUser = isset($currentUser) && is_array($currentUser) ? $currentUser : [];

$jsonReportData = json_encode($reportData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?>

<style>
    .bc-table th {
        background-color: #f8fafc;
        color: #64748b;
        font-weight: 600;
        font-size: 0.78rem;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .bc-table td {
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.84rem;
        color: #1e293b;
    }
    .print-only {
        display: none;
    }
    @media print {
        @page {
            size: A4 landscape;
            margin: 10mm;
        }
        body * {
            visibility: hidden;
        }
        #bcPrintableArea, #bcPrintableArea * {
            visibility: visible;
        }
        #bcPrintableArea {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            margin: 0;
            padding: 0;
            background: #ffffff !important;
        }
        .no-print {
            display: none !important;
        }
        .print-only {
            display: block !important;
        }
        section, .bc-card {
            box-shadow: none !important;
            break-inside: avoid;
        }
    }
</style>

<div id="bcPrintableArea" class="max-w-7xl mx-auto space-y-5 pb-10">

    <!-- ==================== TIÊU ĐỀ IN A4 (CHỈ HIỆN KHI IN) ==================== -->
    <div class="print-only border-b-2 border-slate-800 pb-3 mb-4">
        <div class="flex items-start justify-between">
            <div>
                <div class="text-xs font-bold uppercase tracking-wider text-slate-600">CÔNG TY BÁNH QUY VƯỢT QUA — BISCUITWMS</div>
                <h1 class="text-xl font-bold text-slate-900 mt-0.5">BÁO CÁO THỐNG KÊ TỔNG HỢP TOÀN NHÀ MÁY</h1>
            </div>
            <div class="text-right text-xs text-slate-600">
                <div>Người lập xem: <strong><?= htmlspecialchars((string)($currentUser['hoTen'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong></div>
                <div id="bcPrintMeta" class="mt-0.5"></div>
            </div>
        </div>
    </div>

    <!-- ==================== HEADER TRANG & NÚT HÀNH ĐỘNG ==================== -->
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1.5 no-print">
                <span>Báo cáo &amp; Thống kê</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <span class="text-slate-800 font-semibold">Báo cáo thống kê</span>
            </nav>
            <h1 class="text-xl font-bold text-slate-900 tracking-tight">Báo cáo thống kê</h1>
            <p class="text-sm text-slate-500 mt-1">
                Tổng quan vận hành toàn nhà máy: Tồn kho nguyên liệu &amp; thành phẩm, nhịp nhập xuất, cảnh báo cận hạn FEFO và hồ sơ rủi ro
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 no-print">
            <button type="button" id="bcBtnPrint"
                class="px-4 py-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium inline-flex items-center gap-2 shadow-sm transition-colors cursor-pointer">
                <i class="fa-solid fa-print text-slate-500"></i>
                <span>In báo cáo A4</span>
            </button>
            <button type="button" id="bcBtnExportExcel"
                class="px-4 py-2.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold inline-flex items-center gap-2 shadow-sm transition-colors cursor-pointer">
                <i class="fa-solid fa-file-excel"></i>
                <span>Xuất file Excel</span>
            </button>
        </div>
    </div>

    <!-- ==================== BỘ LỌC ĐIỀU KIỆN (SEQUENCE 3.4.3) ==================== -->
    <section class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 shadow-sm no-print">
        <form id="bcFilterForm" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5 items-end">
            <div class="lg:col-span-6">
                <label for="bcFilterKho" class="block text-xs font-medium text-slate-600 mb-1.5">Phạm vi kho</label>
                <select id="bcFilterKho" name="maKho"
                    class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500">
                    <option value="ALL">Tất cả các kho (Toàn nhà máy)</option>
                    <?php foreach ($dsKho as $kho):
                        $maKhoOption = (string)($kho['maKho'] ?? '');
                        $tenKhoOption = (string)($kho['tenKho'] ?? '');
                        $loaiKhoOption = (string)($kho['loaiKho'] ?? '');
                        $ttOption = (string)($kho['trangThai'] ?? '');
                        $suffix = ($ttOption !== 'Hoạt động') ? " [{$ttOption}]" : '';
                        $selected = (($filters['maKho'] ?? 'ALL') === $maKhoOption) ? 'selected' : '';
                    ?>
                        <option value="<?= htmlspecialchars($maKhoOption, ENT_QUOTES, 'UTF-8') ?>" <?= $selected ?>>
                            <?= htmlspecialchars("{$tenKhoOption} ({$loaiKhoOption}){$suffix}", ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="bcTuNgay" class="block text-xs font-medium text-slate-600 mb-1.5">
                    Từ ngày <span class="text-red-500">*</span>
                </label>
                <input type="date" id="bcTuNgay" name="tuNgay"
                    value="<?= htmlspecialchars((string)($filters['tuNgay'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500">
            </div>

            <div class="lg:col-span-2">
                <label for="bcDenNgay" class="block text-xs font-medium text-slate-600 mb-1.5">
                    Đến ngày <span class="text-red-500">*</span>
                </label>
                <input type="date" id="bcDenNgay" name="denNgay"
                    value="<?= htmlspecialchars((string)($filters['denNgay'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                    class="w-full px-3 py-2 text-sm border border-slate-200 rounded-lg bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500/30 focus:border-amber-500">
            </div>

            <div class="lg:col-span-2">
                <button type="submit" id="bcBtnSubmit"
                    class="w-full px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold inline-flex items-center justify-center gap-2 shadow-sm transition-colors cursor-pointer">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    <span>Xem báo cáo</span>
                </button>
            </div>
        </form>

        <!-- Chọn nhanh kỳ + Thông báo ngoại lệ 7.1 -->
        <div class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5 text-xs">
                <span class="text-slate-400 mr-1">Kỳ nhanh:</span>
                <button type="button" data-days="30" class="bc-quick-range px-2.5 py-1 rounded-md border border-slate-200 bg-slate-50 hover:bg-amber-50 hover:border-amber-300 text-slate-600 hover:text-amber-700 transition-colors cursor-pointer">30 ngày gần nhất</button>
                <button type="button" data-days="90" class="bc-quick-range px-2.5 py-1 rounded-md border border-slate-200 bg-slate-50 hover:bg-amber-50 hover:border-amber-300 text-slate-600 hover:text-amber-700 transition-colors cursor-pointer">90 ngày (Toàn quý)</button>
            </div>
            <div id="bcPeriodSummary" class="text-xs text-slate-500"></div>
        </div>

        <div id="bcDateError" class="hidden mt-3 px-3.5 py-2.5 rounded-lg border border-red-200 bg-red-50 text-red-700 text-xs font-medium flex items-center gap-2">
            <i class="fa-solid fa-circle-exclamation shrink-0"></i>
            <span id="bcDateErrorText"></span>
        </div>
    </section>

    <!-- ==================== HÀNG 4 THẺ KPI TỔNG QUAN ==================== -->
    <section id="bcKpiGrid" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <!-- Rendered from real MySQL data -->
    </section>

    <!-- ==================== KHU VỰC 2 BIỂU ĐỒ SONG SONG ==================== -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Biểu đồ 1: Tỷ lệ lấp đầy & Sức chứa các kho -->
        <div class="lg:col-span-6 bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between bc-card">
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-warehouse text-amber-600"></i>
                        <h2 class="text-sm font-bold text-slate-900">Tỷ lệ lấp đầy các kho</h2>
                    </div>
                    <div class="flex items-center gap-3 text-[11px] text-slate-500">
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-amber-500"></span>Kho NVL</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-emerald-500"></span>Kho Thành phẩm</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-red-500"></span>Kho Hàng lỗi</span>
                    </div>
                </div>
                <div id="bcWarehouseBars" class="mt-4 space-y-3.5"></div>
            </div>
            <div id="bcWarehouseFooter" class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500"></div>
        </div>

        <!-- Biểu đồ 2: Xu hướng Nhập - Xuất tổng hợp -->
        <div class="lg:col-span-6 bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between bc-card">
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-chart-column text-amber-600"></i>
                        <h2 class="text-sm font-bold text-slate-900">Xu hướng Nhập – Xuất tổng hợp</h2>
                    </div>
                    <div class="flex items-center gap-3 text-[11px] text-slate-500">
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-amber-500"></span>Nhập kho</span>
                        <span class="inline-flex items-center gap-1"><span class="w-2.5 h-2.5 rounded-sm bg-sky-600"></span>Xuất kho</span>
                    </div>
                </div>
                <div id="bcTrendChartBox" class="mt-4 relative"></div>
            </div>
            <div id="bcTrendFooter" class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500"></div>
        </div>
    </section>

    <!-- ==================== BẢNG CẢNH BÁO & GIÁM SÁT RỦI RO (2 TAB) ==================== -->
    <section class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden bc-card">
        <div class="px-5 pt-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-1.5" role="tablist">
                <button type="button" id="bcTabBtnFefo" data-tab="fefo"
                    class="bc-tab-btn px-4 py-2.5 text-xs sm:text-sm font-semibold border-b-2 border-amber-600 text-amber-700 bg-amber-50/50 rounded-t-lg transition-colors cursor-pointer inline-flex items-center gap-2">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    <span>Lô hàng cận hạn / quá hạn</span>
                </button>
                <button type="button" id="bcTabBtnRisk" data-tab="risk"
                    class="bc-tab-btn px-4 py-2.5 text-xs sm:text-sm font-semibold border-b-2 border-transparent text-slate-500 hover:text-slate-800 rounded-t-lg transition-colors cursor-pointer inline-flex items-center gap-2">
                    <i class="fa-solid fa-shield-halved"></i>
                    <span>Chênh lệch, hàng hỏng &amp; tiêu hủy</span>
                </button>
            </div>

            <div class="pb-3 sm:pb-2 w-full sm:w-64 no-print">
                <div class="relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                    <input type="text" id="bcTableSearch" placeholder="Tìm mã lô, mặt hàng, chứng từ..."
                        class="w-full pl-8 pr-3 py-1.5 text-xs border border-slate-200 rounded-lg bg-slate-50/70 focus:bg-white focus:outline-none focus:border-amber-500">
                </div>
            </div>
        </div>

        <!-- Tóm tắt mức độ của Tab đang chọn -->
        <div id="bcTabSummaryBar" class="px-5 py-3 bg-slate-50/70 border-b border-slate-100 flex flex-wrap items-center gap-2.5 text-xs"></div>

        <!-- Panel Tab 1: Cận hạn FEFO -->
        <div id="bcTabPanelFefo">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse bc-table">
                    <thead>
                        <tr>
                            <th class="py-3 px-4">Phân loại</th>
                            <th class="py-3 px-4">Mã lô</th>
                            <th class="py-3 px-4">Mặt hàng</th>
                            <th class="py-3 px-4">Kho / Vị trí kệ</th>
                            <th class="py-3 px-4 text-right">SL tồn</th>
                            <th class="py-3 px-4">Hạn sử dụng</th>
                            <th class="py-3 px-4 text-center">Còn lại</th>
                            <th class="py-3 px-4">Mức cảnh báo</th>
                        </tr>
                    </thead>
                    <tbody id="bcFefoTableBody"></tbody>
                </table>
            </div>
        </div>

        <!-- Panel Tab 2: Chênh lệch, hàng hỏng & tiêu hủy -->
        <div id="bcTabPanelRisk" class="hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse bc-table">
                    <thead>
                        <tr>
                            <th class="py-3 px-4">Phân loại sự cố</th>
                            <th class="py-3 px-4">Mã chứng từ</th>
                            <th class="py-3 px-4">Ngày ghi nhận</th>
                            <th class="py-3 px-4">Kho / Vị trí</th>
                            <th class="py-3 px-4 text-right">SL ảnh hưởng</th>
                            <th class="py-3 px-4">Nội dung / Lý do</th>
                            <th class="py-3 px-4">Người lập</th>
                            <th class="py-3 px-4">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody id="bcRiskTableBody"></tbody>
                </table>
            </div>
        </div>

        <!-- Phân trang -->
        <div class="px-5 py-3 bg-white border-t border-slate-100 flex flex-wrap items-center justify-between gap-3 no-print">
            <div id="bcPaginationInfo" class="text-xs text-slate-500"></div>
            <div id="bcPaginationControls" class="flex items-center gap-1.5"></div>
        </div>
    </section>

</div>

<script>
(function () {
    let reportState = <?= $jsonReportData ?: '{}' ?>;
    let activeTab = 'fefo';
    let activeHsdFilter = 'ALL';
    let activeRiskFilter = 'ALL';
    let activeQuickRange = '30';
    let searchTerm = '';
    let currentPage = 1;
    const PAGE_SIZE = 8;

    function escapeHtml(val) {
        return String(val ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function fmtNum(val) {
        const n = Number(val || 0);
        if (Number.isNaN(n)) return '0';
        return n.toLocaleString('vi-VN');
    }

    function fmtDateVN(dateStr) {
        if (!dateStr) return '--';
        const clean = String(dateStr).slice(0, 10);
        const parts = clean.split('-');
        if (parts.length !== 3) return escapeHtml(dateStr);
        return `${parts[2]}/${parts[1]}/${parts[0]}`;
    }

    function fmtDateTimeVN(dtStr) {
        if (!dtStr) return '--';
        const datePart = fmtDateVN(dtStr);
        const timePart = String(dtStr).length >= 16 ? String(dtStr).slice(11, 16) : '';
        return timePart ? `${datePart} ${timePart}` : datePart;
    }

    function updatePeriodMeta() {
        const f = reportState.filters || {};
        const khoSelect = document.getElementById('bcFilterKho');
        const khoLabel = khoSelect && khoSelect.selectedIndex >= 0
            ? khoSelect.options[khoSelect.selectedIndex].text
            : 'Tất cả các kho';
        const metaText = `Phạm vi: ${khoLabel} | Kỳ: ${fmtDateVN(f.tuNgay)} – ${fmtDateVN(f.denNgay)}`;
        const summaryEl = document.getElementById('bcPeriodSummary');
        const printMetaEl = document.getElementById('bcPrintMeta');
        if (summaryEl) summaryEl.textContent = metaText;
        if (printMetaEl) printMetaEl.textContent = metaText;
    }

    function renderKPIs() {
        const ton = reportState.tonKhoKPI || {};
        const nx  = reportState.nhapXuatKPI || {};
        const ch  = reportState.canHanKPI || {};
        const cd  = reportState.choDuyetKPI || {};
        const cdDetail = cd.chiTiet || {};

        const hasEmergency = Number(ch.soLoKhanCap || 0) > 0;
        const fillPct      = Math.min(100, Math.max(0, Number(ton.tyLeLapDay || 0)));
        const clCount      = Number(cdDetail['Xử lý chênh lệch'] || 0);
        const thCount      = Number(cdDetail['Đề nghị tiêu hủy'] || 0);
        const hhCount      = Number(cdDetail['Xử lý hàng hỏng'] || 0);
        const bsCount      = Number(cdDetail['Xuất bổ sung'] || 0);
        const khacCount    = hhCount + bsCount;

        const grid = document.getElementById('bcKpiGrid');
        if (!grid) return;

        grid.innerHTML = `
            <div class="flex flex-col justify-between bg-white rounded-xl border border-slate-200 p-5 shadow-xs hover:border-amber-300 transition bc-card">
                <div>
                    <div class="flex items-center justify-between gap-2 min-h-[36px]">
                        <span class="text-sm font-bold text-slate-900">Tổng tồn kho hiện tại</span>
                        <div class="w-9 h-9 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-boxes-stacked text-sm"></i>
                        </div>
                    </div>
                    <div class="mt-3 flex items-baseline gap-1.5">
                        <span class="text-2xl font-bold leading-none text-slate-900 tabular-nums">${fmtNum(ton.tongTonKho)}</span>
                        <span class="text-sm font-medium text-slate-500">đơn vị</span>
                    </div>
                    <div class="mt-2.5">
                        <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-amber-500 rounded-full" style="width: ${fillPct}%"></div>
                        </div>
                        <div class="text-xs text-slate-500 mt-1.5">${ton.tyLeLapDay || 0}% sức chứa kho</div>
                    </div>
                </div>
                <div class="pt-3 mt-3 border-t border-slate-100 text-xs text-slate-500 flex items-center justify-between gap-2 whitespace-nowrap">
                    <span title="Nguyên liệu: ${ton.soLoNL || 0} lô">Nguyên liệu: <strong class="text-slate-700">${fmtNum(ton.tonNguyenLieu)}</strong></span>
                    <span title="Thành phẩm: ${ton.soLoTP || 0} lô">Thành phẩm: <strong class="text-slate-700">${fmtNum(ton.tonThanhPham)}</strong></span>
                </div>
            </div>

            <div class="flex flex-col justify-between bg-white rounded-xl border border-slate-200 p-5 shadow-xs hover:border-amber-300 transition bc-card">
                <div>
                    <div class="flex items-center justify-between gap-2 min-h-[36px]">
                        <span class="text-sm font-bold text-slate-900">Nhập &amp; Xuất trong kỳ</span>
                        <div class="w-9 h-9 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-right-left text-sm"></i>
                        </div>
                    </div>
                    <div class="mt-3 grid grid-cols-2 divide-x divide-slate-200">
                        <div class="pr-3">
                            <div class="text-2xl font-bold leading-none text-emerald-600 tabular-nums whitespace-nowrap">↑ ${fmtNum(nx.tongNhap)}</div>
                            <div class="text-xs font-medium text-slate-500 mt-1.5">Nhập kho</div>
                        </div>
                        <div class="pl-4">
                            <div class="text-2xl font-bold leading-none text-blue-600 tabular-nums whitespace-nowrap">↓ ${fmtNum(nx.tongXuat)}</div>
                            <div class="text-xs font-medium text-slate-500 mt-1.5">Xuất kho</div>
                        </div>
                    </div>
                </div>
                <div class="pt-3 mt-3 border-t border-slate-100 text-xs text-slate-500 flex items-center justify-between gap-1.5 whitespace-nowrap">
                    <span><strong class="text-slate-700">${nx.soPhieuNhap || 0}</strong> nhập</span>
                    <span><strong class="text-slate-700">${nx.soPhieuXuat || 0}</strong> xuất</span>
                    ${Number(nx.tongChenhLechNhap || 0) > 0 ? `<span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 font-medium">Lệch: ${fmtNum(nx.tongChenhLechNhap)}</span>` : ''}
                </div>
            </div>

            <div class="flex flex-col justify-between bg-white rounded-xl border border-slate-200 ${hasEmergency ? 'border-l-4 border-l-red-500' : ''} p-5 shadow-xs hover:border-amber-300 transition bc-card">
                <div>
                    <div class="flex items-center justify-between gap-2 min-h-[36px]">
                        <span class="text-sm font-bold text-slate-900">Cảnh báo HSD (≤ 30 ngày)</span>
                        <div class="w-9 h-9 rounded-lg bg-red-50 text-red-600 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-triangle-exclamation text-sm"></i>
                        </div>
                    </div>
                    <div class="mt-3 flex items-center justify-between gap-2">
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-2xl font-bold leading-none text-slate-900 tabular-nums">${fmtNum(ch.tongLoCanHan)}</span>
                            <span class="text-sm font-medium text-slate-500">lô</span>
                        </div>
                        ${hasEmergency ? `<span class="px-2.5 py-0.5 rounded-full bg-red-50 text-red-700 text-xs font-semibold whitespace-nowrap">${ch.soLoKhanCap || 0} khẩn cấp (&lt;15n)</span>` : ''}
                    </div>
                </div>
                <div class="pt-3 mt-3 border-t border-slate-100 text-xs text-slate-500 flex items-center justify-between gap-2 whitespace-nowrap">
                    <span>Nguyên liệu: <strong class="text-slate-700">${ch.soLoNL || 0} lô</strong></span>
                    <span>Thành phẩm: <strong class="text-slate-700">${ch.soLoTP || 0} lô</strong></span>
                </div>
            </div>

            <div class="flex flex-col justify-between bg-white rounded-xl border border-slate-200 p-5 shadow-xs hover:border-amber-300 transition bc-card">
                <div>
                    <div class="flex items-center justify-between gap-2 min-h-[36px]">
                        <span class="text-sm font-bold text-slate-900">Hồ sơ chờ Giám đốc duyệt</span>
                        <div class="w-9 h-9 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                            <i class="fa-solid fa-stamp text-sm"></i>
                        </div>
                    </div>
                    <div class="mt-3 flex items-baseline gap-1.5">
                        <span class="text-2xl font-bold leading-none text-slate-900 tabular-nums">${fmtNum(cd.tongChoDuyet)}</span>
                        <span class="text-sm font-medium text-slate-500">hồ sơ chờ duyệt</span>
                    </div>
                </div>
                <div class="pt-3 mt-3 border-t border-slate-100 text-xs text-slate-500 flex items-center justify-between gap-1.5 whitespace-nowrap">
                    <span title="Xử lý chênh lệch: ${clCount} | Đề nghị tiêu hủy: ${thCount} | Xử lý hàng hỏng: ${hhCount} | Xuất bổ sung: ${bsCount}">
                        Lệch: <strong class="text-slate-700">${clCount}</strong> • Hủy: <strong class="text-slate-700">${thCount}</strong> • Khác: <strong class="text-slate-700">${khacCount}</strong>
                    </span>
                    <a href="index.php?page=vPhieuPheDuyet" class="font-semibold text-amber-600 hover:text-amber-700 hover:underline shrink-0 no-print">
                        Duyệt →
                    </a>
                </div>
            </div>
        `;
    }

    function renderWarehouseChart() {
        const container = document.getElementById('bcWarehouseBars');
        const footer = document.getElementById('bcWarehouseFooter');
        if (!container || !footer) return;

        const selectedKho = (reportState.filters && reportState.filters.maKho) || 'ALL';
        const allWarehouses = Array.isArray(reportState.dsKho) ? reportState.dsKho : [];
        const list = selectedKho === 'ALL'
            ? allWarehouses
            : allWarehouses.filter(k => k.maKho === selectedKho);

        if (list.length === 0) {
            container.innerHTML = `<div class="py-10 text-center text-xs text-slate-400">Không tìm thấy thông tin kho phù hợp.</div>`;
            footer.innerHTML = '';
            return;
        }

        let totalCur = 0;
        let totalMax = 0;

        container.innerHTML = list.map(k => {
            const cur = Number(k.sucChuaHienTai || 0);
            const max = Number(k.sucChuaToiDa || 0);
            const pct = max > 0 ? Math.min(100, Math.round((cur / max) * 1000) / 10) : 0;
            const isActive = k.trangThai === 'Hoạt động';
            if (isActive || selectedKho !== 'ALL') {
                totalCur += cur;
                totalMax += max;
            }

            let barColor = 'bg-amber-500';
            if (k.loaiKho === 'Kho Thành phẩm') {
                barColor = 'bg-emerald-500';
            } else if (k.loaiKho === 'Kho Hàng lỗi') {
                barColor = 'bg-red-500';
            }
            if (!isActive) {
                barColor = 'bg-slate-400';
            }

            return `
                <div class="${isActive ? '' : 'opacity-65'}">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs mb-1">
                        <div class="flex items-center gap-1.5 min-w-0">
                            <span class="font-semibold text-slate-800 truncate">${escapeHtml(k.tenKho)}</span>
                            <span class="text-xs font-normal text-slate-500 shrink-0">(${escapeHtml(k.maKho)})</span>
                            ${!isActive ? `<span class="text-[11px] text-slate-500 shrink-0">• ${escapeHtml(k.trangThai)}</span>` : ''}
                        </div>
                        <div class="text-slate-600 whitespace-nowrap">
                            <strong class="text-slate-900">${fmtNum(cur)}</strong> / ${fmtNum(max)}
                            <span class="ml-1 font-bold ${pct >= 85 ? 'text-red-600' : 'text-slate-700'}">(${pct}%)</span>
                        </div>
                    </div>
                    <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full ${barColor} rounded-full transition-all duration-300" style="width: ${pct}%"></div>
                    </div>
                </div>
            `;
        }).join('');

        const totalPct = totalMax > 0 ? Math.round((totalCur / totalMax) * 1000) / 10 : 0;
        const remain = Math.max(0, totalMax - totalCur);
        footer.innerHTML = `
            <span>Đang sử dụng: <strong class="text-slate-800">${fmtNum(totalCur)}</strong> / ${fmtNum(totalMax)} (${totalPct}%)</span>
            <span>Sức chứa còn trống: <strong class="text-emerald-700">${fmtNum(remain)}</strong></span>
        `;
    }

    function renderTrendChart() {
        const container = document.getElementById('bcTrendChartBox');
        const footer = document.getElementById('bcTrendFooter');
        if (!container || !footer) return;

        const rows = Array.isArray(reportState.xuHuongNhapXuat) ? reportState.xuHuongNhapXuat : [];
        const nx = reportState.nhapXuatKPI || {};

        if (rows.length === 0) {
            container.innerHTML = `
                <div class="py-12 px-4 text-center rounded-lg border border-dashed border-slate-200 bg-slate-50/60">
                    <i class="fa-regular fa-chart-bar text-3xl text-slate-300 mb-2 block"></i>
                    <div class="text-sm font-semibold text-slate-600">Không có dữ liệu trong khoảng thời gian đã chọn</div>
                    <p class="text-xs text-slate-400 mt-1">Thử mở rộng kỳ báo cáo (ví dụ: 90 ngày) hoặc chọn "Tất cả các kho".</p>
                </div>
            `;
            footer.innerHTML = `<span>Tổng nhập kỳ: <strong>0</strong></span><span>Tổng xuất kỳ: <strong>0</strong></span>`;
            return;
        }

        const W = 560;
        const H = 330;
        const padL = 48;
        const padR = 16;
        const padT = 18;
        const padB = 34;
        const plotW = W - padL - padR;
        const plotH = H - padT - padB;

        const yTicks = 4;
        const rawMax = Math.max(
            10,
            ...rows.map(r => Math.max(Number(r.tongNhap || 0), Number(r.tongXuat || 0)))
        );
        const rawStep = rawMax / yTicks;
        const mag = Math.pow(10, Math.floor(Math.log10(rawStep)));
        const norm = rawStep / mag;
        let niceNorm = 10;
        if (norm <= 1) niceNorm = 1;
        else if (norm <= 1.5) niceNorm = 1.5;
        else if (norm <= 2) niceNorm = 2;
        else if (norm <= 2.5) niceNorm = 2.5;
        else if (norm <= 5) niceNorm = 5;
        else if (norm <= 7.5) niceNorm = 7.5;
        const step = niceNorm * mag;
        const maxVal = step * yTicks;

        const slotW = plotW / rows.length;
        const barW = Math.max(6, Math.min(20, slotW * 0.34));

        let gridSvg = '';
        for (let i = 0; i <= yTicks; i++) {
            const y = padT + (plotH * i) / yTicks;
            const val = Math.round(maxVal * (1 - i / yTicks));
            gridSvg += `
                <line x1="${padL}" y1="${y}" x2="${W - padR}" y2="${y}" stroke="#f1f5f9" stroke-width="1"/>
                <text x="${padL - 6}" y="${y + 3}" text-anchor="end" fill="#94a3b8" font-size="10">${fmtNum(val)}</text>
            `;
        }

        let barsSvg = '';
        rows.forEach((r, idx) => {
            const nhap = Number(r.tongNhap || 0);
            const xuat = Number(r.tongXuat || 0);
            const cx = padL + slotW * idx + slotW / 2;
            const hNhap = (nhap / maxVal) * plotH;
            const hXuat = (xuat / maxVal) * plotH;
            const yNhap = padT + plotH - hNhap;
            const yXuat = padT + plotH - hXuat;
            const shortDate = fmtDateVN(r.ngay).slice(0, 5);
            const showLabel = rows.length <= 12 || idx % Math.ceil(rows.length / 10) === 0 || idx === rows.length - 1;

            barsSvg += `
                <g class="bc-bar-group cursor-pointer" data-idx="${idx}">
                    <rect x="${cx - barW - 1.5}" y="${yNhap}" width="${barW}" height="${Math.max(0, hNhap)}" rx="3" fill="#f59e0b">
                        <title>${fmtDateVN(r.ngay)} • Nhập: ${fmtNum(nhap)} (${r.soPhieuNhap} phiếu)</title>
                    </rect>
                    <rect x="${cx + 1.5}" y="${yXuat}" width="${barW}" height="${Math.max(0, hXuat)}" rx="3" fill="#0284c7">
                        <title>${fmtDateVN(r.ngay)} • Xuất: ${fmtNum(xuat)} (${r.soPhieuXuat} phiếu)</title>
                    </rect>
                    ${showLabel ? `<text x="${cx}" y="${H - 14}" text-anchor="middle" fill="#64748b" font-size="10">${shortDate}</text>` : ''}
                </g>
            `;
        });

        container.innerHTML = `
            <svg viewBox="0 0 ${W} ${H}" class="w-full h-auto overflow-visible select-none">
                ${gridSvg}
                <line x1="${padL}" y1="${padT + plotH}" x2="${W - padR}" y2="${padT + plotH}" stroke="#e2e8f0" stroke-width="1"/>
                ${barsSvg}
            </svg>
        `;

        footer.innerHTML = `
            <span>Tổng thực nhập: <strong class="text-amber-700">${fmtNum(nx.tongNhap)}</strong> (${nx.soPhieuNhap || 0} phiếu)</span>
            <span>Tổng thực xuất: <strong class="text-sky-700">${fmtNum(nx.tongXuat)}</strong> (${nx.soPhieuXuat || 0} phiếu)</span>
        `;
    }

    function getFilteredRows() {
        const q = searchTerm.trim().toLowerCase();
        if (activeTab === 'fefo') {
            let list = Array.isArray(reportState.dsLoCanHan) ? reportState.dsLoCanHan : [];
            if (activeHsdFilter === 'CAN_HAN_30') {
                list = list.filter(r => Number(r.soNgayConLai) <= 30);
            } else if (activeHsdFilter === 'QUA_HAN') {
                list = list.filter(r => Number(r.soNgayConLai) <= 0);
            } else if (activeHsdFilter === 'KHAN_CAP') {
                list = list.filter(r => Number(r.soNgayConLai) > 0 && Number(r.soNgayConLai) < 15);
            } else if (activeHsdFilter === 'CAN_HAN_15_30') {
                list = list.filter(r => Number(r.soNgayConLai) >= 15 && Number(r.soNgayConLai) <= 30);
            } else if (activeHsdFilter === 'AN_TOAN') {
                list = list.filter(r => Number(r.soNgayConLai) > 30);
            }
            if (!q) return list;
            return list.filter(r =>
                String(r.maLo || '').toLowerCase().includes(q) ||
                String(r.tenMatHang || '').toLowerCase().includes(q) ||
                String(r.tenKho || '').toLowerCase().includes(q) ||
                String(r.maViTri || '').toLowerCase().includes(q) ||
                String(r.loaiHang || '').toLowerCase().includes(q)
            );
        }
        let list = Array.isArray(reportState.dsRuiRoChenhLech) ? reportState.dsRuiRoChenhLech : [];
        if (activeRiskFilter !== 'ALL') {
            list = list.filter(r => (r.nhomSuCo || '') === activeRiskFilter);
        }
        if (!q) return list;
        return list.filter(r =>
            String(r.maChungTu || '').toLowerCase().includes(q) ||
            String(r.nhomSuCo || '').toLowerCase().includes(q) ||
            String(r.tenKho || '').toLowerCase().includes(q) ||
            String(r.noiDung || '').toLowerCase().includes(q) ||
            String(r.nguoiLap || '').toLowerCase().includes(q)
        );
    }

    function renderTabSummary() {
        const bar = document.getElementById('bcTabSummaryBar');
        if (!bar) return;

        const fefoList = Array.isArray(reportState.dsLoCanHan) ? reportState.dsLoCanHan : [];
        const riskList = Array.isArray(reportState.dsRuiRoChenhLech) ? reportState.dsRuiRoChenhLech : [];

        if (activeTab === 'fefo') {
            let expired = 0, urgent = 0, near = 0, safe = 0;
            fefoList.forEach(r => {
                const d = Number(r.soNgayConLai);
                if (d <= 0) expired++;
                else if (d < 15) urgent++;
                else if (d <= 30) near++;
                else safe++;
            });

            const hsdChips = [
                { key: 'QUA_HAN',       label: `Quá hạn (≤0n): ${expired}` },
                { key: 'KHAN_CAP',      label: `Khẩn cấp (1–14n): ${urgent}` },
                { key: 'CAN_HAN_15_30', label: `Cận hạn (15–30n): ${near}` },
                { key: 'AN_TOAN',       label: `An toàn (>30n): ${safe}` },
                { key: 'ALL',           label: `Tất cả: ${fefoList.length}` },
            ];

            bar.innerHTML = `
                <span class="font-medium text-slate-600">Lọc hạn sử dụng:</span>
                ${hsdChips.map(c => {
                    const isAct = activeHsdFilter === c.key;
                    const cls = isAct
                        ? 'bg-amber-600 border-amber-600 text-white font-semibold'
                        : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-100';
                    return `<button type="button" data-hsd="${c.key}" class="bc-hsd-chip px-2.5 py-1 rounded-md border text-xs transition-colors cursor-pointer ${cls}">${c.label}</button>`;
                }).join('')}
            `;

            bar.querySelectorAll('.bc-hsd-chip').forEach(btn => {
                btn.addEventListener('click', () => {
                    activeHsdFilter = btn.getAttribute('data-hsd') || 'CAN_HAN_30';
                    currentPage = 1;
                    renderActiveTable();
                });
            });
        } else {
            const counts = {};
            let totalQty = 0;
            riskList.forEach(r => {
                const k = r.nhomSuCo || 'Khác';
                counts[k] = (counts[k] || 0) + 1;
                totalQty += Number(r.soLuongAnhHuong || 0);
            });

            const riskEntries = [['ALL', riskList.length], ...Object.entries(counts)];
            const chips = riskEntries.map(([k, v]) => {
                const isAct = activeRiskFilter === k;
                const cls = isAct
                    ? 'bg-amber-600 border-amber-600 text-white font-semibold'
                    : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-100';
                const label = k === 'ALL' ? `Tất cả (${v})` : `${escapeHtml(k)} (${v})`;
                return `<button type="button" data-risk="${escapeHtml(k)}" class="bc-risk-chip px-2.5 py-1 rounded-md border text-xs transition-colors cursor-pointer ${cls}">${label}</button>`;
            }).join('');

            bar.innerHTML = `
                <span class="font-medium text-slate-600">Lọc nhóm sự cố:</span>
                ${chips}
            `;

            bar.querySelectorAll('.bc-risk-chip').forEach(btn => {
                btn.addEventListener('click', () => {
                    activeRiskFilter = btn.getAttribute('data-risk') || 'ALL';
                    currentPage = 1;
                    renderActiveTable();
                });
            });
        }
    }

    function renderActiveTable() {
        renderTabSummary();

        const rows = getFilteredRows();
        const total = rows.length;
        const totalPages = Math.max(1, Math.ceil(total / PAGE_SIZE));
        if (currentPage > totalPages) currentPage = totalPages;

        const start = (currentPage - 1) * PAGE_SIZE;
        const pageRows = rows.slice(start, start + PAGE_SIZE);

        if (activeTab === 'fefo') {
            const tbody = document.getElementById('bcFefoTableBody');
            if (pageRows.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="8" class="py-10 text-center text-sm text-slate-400">
                            <i class="fa-regular fa-circle-check text-2xl text-emerald-400 block mb-2"></i>
                            Không có lô hàng nào thuộc ngưỡng cảnh báo này.
                        </td>
                    </tr>
                `;
            } else {
                tbody.innerHTML = pageRows.map(lo => {
                    const days = Number(lo.soNgayConLai);
                    const daysText = days <= 0 ? `Quá hạn ${Math.abs(days)} ngày` : `Còn ${days} ngày`;

                    let dotClass = 'bg-emerald-500';
                    let statusLabel = 'An toàn';
                    if (days <= 0) {
                        dotClass = 'bg-red-600';
                        statusLabel = 'Quá hạn';
                    } else if (days < 15) {
                        dotClass = 'bg-orange-500';
                        statusLabel = 'Khẩn cấp';
                    } else if (days <= 30) {
                        dotClass = 'bg-amber-400';
                        statusLabel = 'Cận hạn';
                    }

                    const statusHtml = `
                        <span class="inline-flex items-center gap-2 text-xs font-medium text-slate-800 whitespace-nowrap">
                            <span class="w-2 h-2 rounded-full ${dotClass} shrink-0"></span>
                            <span>${statusLabel}</span>
                        </span>
                    `;

                    const typeText = lo.loaiHang === 'Nguyên liệu'
                        ? '<span class="text-xs font-semibold text-amber-700">Nguyên liệu</span>'
                        : '<span class="text-xs font-semibold text-indigo-700">Thành phẩm</span>';

                    return `
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-4 whitespace-nowrap">${typeText}</td>
                            <td class="py-3 px-4 font-semibold text-slate-900 whitespace-nowrap">${escapeHtml(lo.maLo)}</td>
                            <td class="py-3 px-4">
                                <div class="font-medium text-slate-800">${escapeHtml(lo.tenMatHang)}</div>
                                <div class="text-[11px] text-slate-400">${escapeHtml(lo.maMatHang)}</div>
                            </td>
                            <td class="py-3 px-4">
                                <div class="text-slate-800">${escapeHtml(lo.tenKho)}</div>
                                <div class="text-[11px] text-slate-500">Kệ: <strong>${escapeHtml(lo.maViTri)}</strong></div>
                            </td>
                            <td class="py-3 px-4 text-right font-semibold text-slate-900 whitespace-nowrap">
                                ${fmtNum(lo.slTon)} <span class="text-xs font-normal text-slate-500">${escapeHtml(lo.donViTinh || '')}</span>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap text-slate-700">${fmtDateVN(lo.hanSuDung)}</td>
                            <td class="py-3 px-4 text-center whitespace-nowrap font-semibold text-slate-800">${daysText}</td>
                            <td class="py-3 px-4 whitespace-nowrap">${statusHtml}</td>
                        </tr>
                    `;
                }).join('');
            }
        } else {
            const tbody = document.getElementById('bcRiskTableBody');
            if (pageRows.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="8" class="py-10 text-center text-sm text-slate-400">
                            <i class="fa-regular fa-folder-open text-2xl text-slate-300 block mb-2"></i>
                            Không ghi nhận sự cố chênh lệch, hàng hỏng hoặc tiêu hủy trong kỳ đã chọn.
                        </td>
                    </tr>
                `;
            } else {
                tbody.innerHTML = pageRows.map(rr => {
                    const tt = rr.trangThai || '--';
                    let dotColor = 'bg-slate-400';
                    if (tt === 'Chờ duyệt') dotColor = 'bg-amber-500';
                    else if (tt === 'Đã duyệt' || tt === 'Hoàn tất' || tt === 'Đã tiêu hủy' || tt === 'Đã ghi nhận') dotColor = 'bg-emerald-500';
                    else if (tt === 'Từ chối') dotColor = 'bg-red-500';

                    const slVal = Number(rr.soLuongAnhHuong || 0);
                    const dvt = rr.donViTinh ? ` <span class="text-xs font-normal text-slate-500">${escapeHtml(rr.donViTinh)}</span>` : '';
                    let slHtml = `<span class="font-semibold text-slate-900">${fmtNum(slVal)}</span>${dvt}`;
                    if (rr.nhomSuCo === 'Chênh lệch kiểm kê') {
                        if (slVal > 0) {
                            slHtml = `<span class="font-semibold text-emerald-600">+${fmtNum(slVal)}</span>${dvt}`;
                        } else if (slVal < 0) {
                            slHtml = `<span class="font-semibold text-red-600">${fmtNum(slVal)}</span>${dvt}`;
                        }
                    }

                    return `
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-3 px-4 whitespace-nowrap font-medium text-slate-800">${escapeHtml(rr.nhomSuCo)}</td>
                            <td class="py-3 px-4 font-semibold text-slate-900 whitespace-nowrap">${escapeHtml(rr.maChungTu)}</td>
                            <td class="py-3 px-4 whitespace-nowrap text-slate-600">${fmtDateTimeVN(rr.ngayGhiNhan)}</td>
                            <td class="py-3 px-4">
                                <div class="text-slate-800">${escapeHtml(rr.tenKho)}</div>
                                <div class="text-[11px] text-slate-400">${escapeHtml(rr.viTri)}</div>
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap">${slHtml}</td>
                            <td class="py-3 px-4 max-w-xs"><div class="line-clamp-2 text-xs text-slate-700" title="${escapeHtml(rr.noiDung)}">${escapeHtml(rr.noiDung)}</div></td>
                            <td class="py-3 px-4 whitespace-nowrap text-slate-700">${escapeHtml(rr.nguoiLap)}</td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-800">
                                    <span class="w-2 h-2 rounded-full ${dotColor}"></span>
                                    <span>${escapeHtml(tt)}</span>
                                </span>
                            </td>
                        </tr>
                    `;
                }).join('');
            }
        }

        renderPagination(total, totalPages, start);
    }

    function renderPagination(total, totalPages, start) {
        const infoEl = document.getElementById('bcPaginationInfo');
        const ctrlEl = document.getElementById('bcPaginationControls');
        if (!infoEl || !ctrlEl) return;

        if (total === 0) {
            infoEl.textContent = 'Không có bản ghi phù hợp';
            ctrlEl.innerHTML = '';
            return;
        }

        const end = Math.min(total, start + PAGE_SIZE);
        infoEl.textContent = `Hiển thị ${start + 1}–${end} trên tổng số ${total} bản ghi`;

        let btns = `
            <button type="button" data-page="${currentPage - 1}" ${currentPage === 1 ? 'disabled' : ''}
                class="px-2.5 py-1 text-xs rounded-md border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 disabled:opacity-40 cursor-pointer">
                &lt; Trước
            </button>
        `;
        for (let p = 1; p <= totalPages; p++) {
            const activeCls = p === currentPage
                ? 'bg-amber-600 border-amber-600 text-white font-semibold'
                : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50';
            btns += `<button type="button" data-page="${p}" class="px-2.5 py-1 text-xs rounded-md border ${activeCls} cursor-pointer">${p}</button>`;
        }
        btns += `
            <button type="button" data-page="${currentPage + 1}" ${currentPage === totalPages ? 'disabled' : ''}
                class="px-2.5 py-1 text-xs rounded-md border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 disabled:opacity-40 cursor-pointer">
                Sau &gt;
            </button>
        `;
        ctrlEl.innerHTML = btns;

        ctrlEl.querySelectorAll('button[data-page]').forEach(btn => {
            btn.addEventListener('click', () => {
                const p = Number(btn.getAttribute('data-page'));
                if (p >= 1 && p <= totalPages && p !== currentPage) {
                    currentPage = p;
                    renderActiveTable();
                }
            });
        });
    }

    function switchTab(tabName) {
        activeTab = tabName;
        currentPage = 1;

        const btnFefo = document.getElementById('bcTabBtnFefo');
        const btnRisk = document.getElementById('bcTabBtnRisk');
        const panelFefo = document.getElementById('bcTabPanelFefo');
        const panelRisk = document.getElementById('bcTabPanelRisk');

        const activeClasses = ['border-amber-600', 'text-amber-700', 'bg-amber-50/50'];
        const idleClasses   = ['border-transparent', 'text-slate-500'];

        if (tabName === 'fefo') {
            btnFefo.classList.add(...activeClasses);
            btnFefo.classList.remove(...idleClasses);
            btnRisk.classList.remove(...activeClasses);
            btnRisk.classList.add(...idleClasses);
            panelFefo.classList.remove('hidden');
            panelRisk.classList.add('hidden');
        } else {
            btnRisk.classList.add(...activeClasses);
            btnRisk.classList.remove(...idleClasses);
            btnFefo.classList.remove(...activeClasses);
            btnFefo.classList.add(...idleClasses);
            panelRisk.classList.remove('hidden');
            panelFefo.classList.add('hidden');
        }
        renderActiveTable();
    }

    function validateDates() {
        const tuInput  = document.getElementById('bcTuNgay');
        const denInput = document.getElementById('bcDenNgay');
        const errBox   = document.getElementById('bcDateError');
        const errText  = document.getElementById('bcDateErrorText');

        const tu  = tuInput.value;
        const den = denInput.value;

        tuInput.classList.remove('border-red-500', 'bg-red-50');
        denInput.classList.remove('border-red-500', 'bg-red-50');
        errBox.classList.add('hidden');

        if (!tu || !den) {
            tuInput.classList.add('border-red-500', 'bg-red-50');
            denInput.classList.add('border-red-500', 'bg-red-50');
            errText.textContent = 'Vui lòng chọn đầy đủ Từ ngày và Đến ngày.';
            errBox.classList.remove('hidden');
            return false;
        }
        if (tu > den) {
            tuInput.classList.add('border-red-500', 'bg-red-50');
            denInput.classList.add('border-red-500', 'bg-red-50');
            errText.textContent = 'Ngày bắt đầu không được lớn hơn ngày kết thúc.';
            errBox.classList.remove('hidden');
            return false;
        }
        return true;
    }

    function updateQuickRangeButtons() {
        const activeCls = ['bg-amber-600', 'border-amber-600', 'text-white', 'font-semibold'];
        const idleCls   = ['bg-slate-50', 'border-slate-200', 'text-slate-600', 'hover:bg-amber-50', 'hover:border-amber-300', 'hover:text-amber-700'];

        document.querySelectorAll('.bc-quick-range').forEach(btn => {
            const days = btn.getAttribute('data-days');
            if (activeQuickRange !== null && days === activeQuickRange) {
                btn.classList.remove(...idleCls);
                btn.classList.add(...activeCls);
            } else {
                btn.classList.remove(...activeCls);
                btn.classList.add(...idleCls);
            }
        });
    }

    async function fetchReportData() {
        if (!validateDates()) return;

        const maKho  = document.getElementById('bcFilterKho').value;
        const tuNgay = document.getElementById('bcTuNgay').value;
        const denNgay = document.getElementById('bcDenNgay').value;
        const btnSubmit = document.getElementById('bcBtnSubmit');

        btnSubmit.disabled = true;
        btnSubmit.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-xs"></i><span>Đang tải...</span>';

        try {
            const params = new URLSearchParams({
                page: 'vBaoCaoThongKeTP',
                action: 'filter',
                maKho,
                tuNgay,
                denNgay,
                mucHSD: 'ALL'
            });
            const res = await fetch(`index.php?${params.toString()}`, {
                headers: { 'Accept': 'application/json' }
            });
            const json = await res.json();
            if (!res.ok || !json.success) {
                const errBox = document.getElementById('bcDateError');
                const errText = document.getElementById('bcDateErrorText');
                errText.textContent = json.message || 'Không thể tải dữ liệu báo cáo.';
                errBox.classList.remove('hidden');
                return;
            }
            reportState = json.data;
            currentPage = 1;
            renderAll();
        } catch (err) {
            const errBox = document.getElementById('bcDateError');
            const errText = document.getElementById('bcDateErrorText');
            errText.textContent = 'Lỗi kết nối máy chủ: ' + err.message;
            errBox.classList.remove('hidden');
        } finally {
            btnSubmit.disabled = false;
            btnSubmit.innerHTML = '<i class="fa-solid fa-magnifying-glass text-xs"></i><span>Xem báo cáo</span>';
        }
    }

    function renderAll() {
        updateQuickRangeButtons();
        updatePeriodMeta();
        renderKPIs();
        renderWarehouseChart();
        renderTrendChart();
        renderActiveTable();
    }

    document.addEventListener('DOMContentLoaded', () => {
        renderAll();

        document.getElementById('bcTuNgay').addEventListener('change', () => {
            activeQuickRange = null;
            updateQuickRangeButtons();
        });
        document.getElementById('bcDenNgay').addEventListener('change', () => {
            activeQuickRange = null;
            updateQuickRangeButtons();
        });

        document.getElementById('bcFilterForm').addEventListener('submit', e => {
            e.preventDefault();
            fetchReportData();
        });

        document.querySelectorAll('.bc-tab-btn').forEach(btn => {
            btn.addEventListener('click', () => switchTab(btn.getAttribute('data-tab')));
        });

        document.getElementById('bcTableSearch').addEventListener('input', e => {
            searchTerm = e.target.value || '';
            currentPage = 1;
            renderActiveTable();
        });

        document.querySelectorAll('.bc-quick-range').forEach(btn => {
            btn.addEventListener('click', () => {
                const daysStr = btn.getAttribute('data-days') || '30';
                const days = Number(daysStr);
                activeQuickRange = daysStr;
                updateQuickRangeButtons();

                const end = new Date();
                const start = new Date();
                start.setDate(end.getDate() - (days - 1));
                const toIso = d => d.toISOString().slice(0, 10);
                document.getElementById('bcTuNgay').value = toIso(start);
                document.getElementById('bcDenNgay').value = toIso(end);
                fetchReportData();
            });
        });

        document.getElementById('bcBtnPrint').addEventListener('click', () => {
            window.print();
        });

        document.getElementById('bcBtnExportExcel').addEventListener('click', () => {
            if (!validateDates()) return;
            const exportHsd = (activeHsdFilter === 'CAN_HAN_30' || activeHsdFilter === 'KHAN_CAP' || activeHsdFilter === 'CAN_HAN_15_30')
                ? activeHsdFilter
                : 'ALL';
            const params = new URLSearchParams({
                page: 'vBaoCaoThongKeTP',
                action: 'exportExcel',
                maKho: document.getElementById('bcFilterKho').value,
                tuNgay: document.getElementById('bcTuNgay').value,
                denNgay: document.getElementById('bcDenNgay').value,
                mucHSD: exportHsd
            });
            window.location.href = `index.php?${params.toString()}`;
        });
    });
})();
</script>
