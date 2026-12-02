<?php
/**
 * =========================================================================
 * VIEW: vBaoCaoThongKeTP.php
 * Chức năng: Báo cáo điều hành chuỗi cung ứng & kho vận (Executive BI Dashboard)
 * Use Case: UC 3.4 - Xem báo cáo thống kê
 * Phụ trách: Ban giám đốc (Role: VT06 / BanGiamDoc)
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

$jsonReportData = json_encode(
    $reportData,
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);
?>

<style>
    .bc-table th {
        background-color: #f8fafc;
        color: #475569;
        font-weight: 600;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        padding: 0.65rem 0.875rem;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
        position: sticky;
        top: 0;
        z-index: 10;
    }
    .bc-table td {
        padding: 0.65rem 0.875rem;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.8125rem;
        color: #0f172a;
        vertical-align: middle;
    }
    .bc-table tbody tr:hover td {
        background-color: #f8fafc;
    }
    .print-only {
        display: none;
    }
    @media print {
        @page {
            size: A4 landscape;
            margin: 8mm 10mm;
        }
        html, body {
            height: auto !important;
            overflow: visible !important;
            background: #ffffff !important;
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
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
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
            border-color: #cbd5e1 !important;
            break-inside: avoid;
            page-break-inside: avoid;
        }
    }
</style>

<div id="bcPrintableArea" class="max-w-[1440px] mx-auto bg-transparent border-0 shadow-none space-y-4 pb-2">

    <!-- ==================== PRINT-ONLY HEADER (A4 LANDSCAPE) ==================== -->
    <div class="print-only border-b-2 border-slate-800 pb-2.5 mb-3">
        <div class="flex items-start justify-between gap-4">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-600">
                    CÔNG TY BÁNH QUY VƯỢT QUA &mdash; BISCUITWMS
                </div>
                <h1 class="text-lg font-bold text-slate-900 mt-0.5">
                    BÁO CÁO ĐIỀU HÀNH CHUỖI CUNG ỨNG &amp; KHO VẬN
                </h1>
            </div>
            <div class="text-right text-[11px] text-slate-600 leading-relaxed">
                <div>Người xem báo cáo: <strong class="text-slate-900"><?= htmlspecialchars((string)($currentUser['hoTen'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong></div>
                <div id="bcPrintMeta" class="mt-0.5"></div>
            </div>
        </div>
    </div>

    <!-- ==================== HEADER TRANG & HÀNH ĐỘNG ==================== -->
    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1 no-print">
                <span>Báo cáo &amp; Thống kê</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <span class="text-slate-800 font-semibold">Báo cáo thống kê</span>
            </nav>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                Báo cáo điều hành chuỗi cung ứng &amp; kho vận
            </h1>
        </div>

        <div class="flex items-center gap-2 no-print">
            <button type="button" id="bcBtnPrint"
                class="px-3.5 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-medium inline-flex items-center gap-2 transition-colors cursor-pointer">
                <i class="fa-solid fa-print text-slate-500"></i>
                <span>In A4</span>
            </button>
            <button type="button" id="bcBtnExportExcel"
                class="px-3.5 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs sm:text-sm font-semibold inline-flex items-center gap-2 transition-colors cursor-pointer">
                <i class="fa-solid fa-file-excel"></i>
                <span>Xuất Excel</span>
            </button>
        </div>
    </header>

    <!-- ==================== SLICER BAR (GỌN 1 HÀNG) ==================== -->
    <section class="bg-white rounded-xl border border-slate-200 px-3.5 py-2.5 no-print">
        <form id="bcFilterForm" class="flex flex-wrap xl:flex-nowrap justify-between items-center gap-2.5">
            <!-- Cụm 1: Kho -->
            <div class="flex items-center gap-1.5 w-full sm:w-auto">
                <label for="bcFilterKho" class="text-xs font-medium text-slate-500 whitespace-nowrap shrink-0">Kho:</label>
                <select id="bcFilterKho" name="maKho"
                    class="w-full sm:w-[190px] xl:w-[205px] px-2.5 py-1.5 text-xs border border-slate-200 rounded-lg bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600">
                    <option value="ALL" <?= (($filters['maKho'] ?? 'ALL') === 'ALL') ? 'selected' : '' ?>>Toàn nhà máy</option>
                    <?php foreach ($dsKho as $kho):
                        $maKhoOption   = (string)($kho['maKho'] ?? '');
                        $tenKhoOption  = (string)($kho['tenKho'] ?? '');
                        $loaiKhoOption = (string)($kho['loaiKho'] ?? '');
                        $ttOption      = (string)($kho['trangThai'] ?? '');
                        $suffix        = ($ttOption !== '' && $ttOption !== 'Hoạt động') ? " [{$ttOption}]" : '';
                        $selected      = (($filters['maKho'] ?? 'ALL') === $maKhoOption) ? 'selected' : '';
                    ?>
                        <option value="<?= htmlspecialchars($maKhoOption, ENT_QUOTES, 'UTF-8') ?>" <?= $selected ?>>
                            <?= htmlspecialchars("{$tenKhoOption} ({$loaiKhoOption}){$suffix}", ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="h-5 w-px bg-slate-200 hidden xl:block shrink-0" aria-hidden="true"></div>

            <!-- Cụm 2: Kỳ báo cáo -->
            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                <span class="text-xs font-medium text-slate-500 whitespace-nowrap shrink-0">Kỳ:</span>
                <div class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 p-0.5 shrink-0" role="group" aria-label="Chọn nhanh kỳ báo cáo">
                    <button type="button" data-days="7"
                        class="bc-quick-range px-2 py-1 rounded-md text-xs font-medium text-slate-600 hover:text-slate-900 hover:bg-white transition-colors cursor-pointer">7N</button>
                    <button type="button" data-days="30"
                        class="bc-quick-range px-2 py-1 rounded-md text-xs font-medium text-slate-600 hover:text-slate-900 hover:bg-white transition-colors cursor-pointer">30N</button>
                    <button type="button" data-days="90"
                        class="bc-quick-range px-2 py-1 rounded-md text-xs font-medium text-slate-600 hover:text-slate-900 hover:bg-white transition-colors cursor-pointer">90N</button>
                </div>

                <div class="flex items-center gap-1 shrink-0">
                    <label for="bcTuNgay" class="sr-only">Từ ngày</label>
                    <input type="date" id="bcTuNgay" name="tuNgay"
                        value="<?= htmlspecialchars((string)($filters['tuNgay'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        class="w-[122px] px-2 py-1.5 text-xs border border-slate-200 rounded-lg bg-white text-slate-800 tabular-nums focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600">
                    <span class="text-slate-400 text-xs">&ndash;</span>
                    <label for="bcDenNgay" class="sr-only">Đến ngày</label>
                    <input type="date" id="bcDenNgay" name="denNgay"
                        value="<?= htmlspecialchars((string)($filters['denNgay'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                        class="w-[122px] px-2 py-1.5 text-xs border border-slate-200 rounded-lg bg-white text-slate-800 tabular-nums focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600">
                </div>
            </div>

            <div class="h-5 w-px bg-slate-200 hidden xl:block shrink-0" aria-hidden="true"></div>

            <!-- Cụm 3: So sánh kỳ trước, Đặt lại & Xem báo cáo -->
            <div class="flex items-center gap-2 shrink-0">
                <label for="bcComparePrev" class="inline-flex items-center gap-1.5 text-xs text-slate-600 select-none cursor-pointer whitespace-nowrap shrink-0">
                    <input type="checkbox" id="bcComparePrev" checked
                        class="w-3.5 h-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500/30 cursor-pointer">
                    <span>So sánh kỳ trước</span>
                </label>

                <button type="button" id="bcBtnReset"
                    class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 hover:text-slate-900 text-xs font-medium inline-flex items-center gap-1 transition-colors cursor-pointer whitespace-nowrap shrink-0">
                    <i class="fa-solid fa-rotate-left text-[11px]"></i>
                    <span>Đặt lại</span>
                </button>

                <button type="submit" id="bcBtnSubmit"
                    class="px-3 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer whitespace-nowrap shrink-0">
                    <i class="fa-solid fa-filter text-[11px]"></i>
                    <span>Xem báo cáo</span>
                </button>
            </div>
        </form>

        <!-- Thông báo lỗi ngày (ẩn mặc định) -->
        <div id="bcDateError"
            class="hidden mt-2.5 px-3 py-2 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 text-xs font-medium flex items-center gap-2">
            <i class="fa-solid fa-circle-exclamation shrink-0"></i>
            <span id="bcDateErrorText"></span>
        </div>
    </section>

    <!-- ==================== SMART NARRATIVE ==================== -->
    <section class="bg-slate-50/90 border border-slate-200 rounded-xl px-4 py-3 bc-card">
        <div class="flex items-start gap-3">
            <div class="w-7 h-7 rounded-lg bg-amber-100/80 text-amber-600 flex items-center justify-center shrink-0 mt-0.5">
                <i class="fa-regular fa-lightbulb text-sm"></i>
            </div>
            <div class="min-w-0 flex-1">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-600">
                    Nhận định điều hành tự động
                </div>
                <ul id="bcSmartNarrativeList" class="mt-1 space-y-1 text-xs sm:text-[13px] text-slate-700 leading-relaxed">
                    <li class="text-slate-400 italic">Đang tổng hợp nhận định từ dữ liệu thực tế...</li>
                </ul>
            </div>
        </div>
    </section>

    <!-- ==================== TẦNG 1: 4 THẺ KPI CHIẾN LƯỢC & DỰ BÁO ==================== -->
    <section id="bcKpiGrid" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <!-- Thẻ 1: SỐ NGÀY CUNG ỨNG (DIO) -->
        <article class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col justify-between bc-card">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 truncate min-w-0">SỐ NGÀY CUNG ỨNG (DIO)</span>
                    <span id="bcKpiDioBadge" class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 whitespace-nowrap shrink-0">&mdash;</span>
                </div>
                <div id="bcKpiDioVal" class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">&mdash;</div>
                <div id="bcKpiDioSub" class="mt-1 text-xs text-slate-500 truncate">Đang tính toán...</div>
            </div>
            <div id="bcSparkDio" class="h-10 w-full mt-2"></div>
        </article>

        <!-- Thẻ 2: TỶ LỆ TỒN AN TOÀN HSD -->
        <article class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col justify-between bc-card">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">TỶ LỆ TỒN AN TOÀN HSD</span>
                    <span id="bcKpiHsdBadge" class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 whitespace-nowrap shrink-0">&mdash;</span>
                </div>
                <div id="bcKpiHsdVal" class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">&mdash;</div>
                <div id="bcKpiHsdSub" class="mt-1 text-xs text-slate-500 whitespace-nowrap truncate">Đang tính toán...</div>
            </div>
            <div class="mt-3 pt-1">
                <div class="h-2.5 w-full rounded-full bg-slate-100 overflow-hidden flex">
                    <div id="bcHsdBarSafe" class="h-full bg-teal-600 transition-all duration-300" style="width: 0%"></div>
                    <div id="bcHsdBarRisk" class="h-full bg-rose-600 transition-all duration-300" style="width: 0%"></div>
                </div>
                <div class="flex items-center justify-between text-[10px] text-slate-500 mt-1.5">
                    <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-teal-600"></span>An toàn</span>
                    <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-rose-600"></span>Cận / Quá hạn</span>
                </div>
            </div>
        </article>

        <!-- Thẻ 3: TỶ LỆ ĐẠT QC -->
        <article class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col justify-between bc-card">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">TỶ LỆ ĐẠT QC</span>
                    <span id="bcKpiQcBadge" class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 whitespace-nowrap shrink-0">&mdash;</span>
                </div>
                <div id="bcKpiQcVal" class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">&mdash;</div>
                <div id="bcKpiQcSub" class="mt-1 text-xs text-slate-500 truncate">Đang tính toán...</div>
            </div>
            <div id="bcSparkQc" class="h-10 w-full mt-2"></div>
        </article>

        <!-- Thẻ 4: TỶ LỆ HAO HỤT -->
        <article class="bg-white rounded-xl border border-slate-200 p-4 flex flex-col justify-between bc-card">
            <div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 whitespace-nowrap">TỶ LỆ HAO HỤT</span>
                    <span id="bcKpiShrinkBadge" class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 whitespace-nowrap shrink-0">&mdash;</span>
                </div>
                <div id="bcKpiShrinkVal" class="mt-2 text-2xl font-bold text-slate-900 tabular-nums">&mdash;</div>
                <div id="bcKpiShrinkSub" class="mt-1 text-xs text-slate-500 truncate">Đang tính toán...</div>
            </div>
            <div id="bcSparkShrink" class="h-10 w-full mt-2"></div>
        </article>
    </section>

    <!-- ==================== TẦNG 2: 2 BIỂU ĐỒ CHỦ LỰC ==================== -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Trái (7 cột): Cảnh báo Tồn kho so với Định mức Tối thiểu -->
        <article class="lg:col-span-7 bg-white rounded-xl border border-slate-200 p-4 sm:p-5 flex flex-col justify-between bc-card">
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Cảnh báo Tồn kho so với Định mức Tối thiểu</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">Tỷ lệ tồn thực tế so với ngưỡng an toàn Min của từng mặt hàng</p>
                    </div>
                    <div class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 p-0.5 no-print" role="group" aria-label="Chế độ xem định mức tồn">
                        <button type="button" data-mode="risk"
                            class="bc-stock-min-mode px-2.5 py-1 rounded-md text-xs font-semibold bg-indigo-600 text-white shadow-sm transition-colors cursor-pointer">Nguy cơ đứt hàng</button>
                        <button type="button" data-mode="over"
                            class="bc-stock-min-mode px-2.5 py-1 rounded-md text-xs font-medium text-slate-600 hover:text-slate-900 transition-colors cursor-pointer">Tồn dư cao nhất</button>
                    </div>
                </div>
                <div class="w-full h-[340px] mt-2 overflow-y-auto pr-0.5">
                    <table class="w-full text-left border-collapse">
                        <thead class="sticky top-0 z-10 bg-slate-50/95 backdrop-blur-sm border-b border-slate-200">
                            <tr class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                <th class="py-2 px-2.5">Mặt hàng</th>
                                <th class="py-2 px-2.5 w-[160px]">Tồn / Định mức</th>
                                <th id="bcStockMinColDiff" class="py-2 px-2.5 text-right whitespace-nowrap">Chênh lệch</th>
                                <th class="py-2 px-2.5 text-right whitespace-nowrap">Mức độ</th>
                            </tr>
                        </thead>
                        <tbody id="bcStockMinTableBody" class="divide-y divide-slate-100 text-xs">
                            <tr>
                                <td colspan="4" class="py-10 text-center text-slate-400">Đang tải dữ liệu định mức...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div id="bcStockMinFooter" class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500"></div>
        </article>

        <!-- Phải (5 cột): Áp lực Sức chứa & Dự báo ngày chạm trần -->
        <article class="lg:col-span-5 bg-white rounded-xl border border-slate-200 p-4 sm:p-5 flex flex-col justify-between bc-card">
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Áp lực Sức chứa &amp; Dự báo ngày chạm trần</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">Click vào kho để lọc chéo</p>
                    </div>
                </div>
                <div id="bcChartWarehouse" class="w-full h-[340px] mt-2"></div>
            </div>
            <div id="bcWarehouseFooter" class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500"></div>
        </article>
    </section>

    <!-- ==================== TẦNG 3: PHÂN BỔ HẠN SỬ DỤNG & NGUỒN RỦI RO (6 - 6) ==================== -->
    <section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <!-- Cột 1 (6 cột): Phân bổ hạn sử dụng -->
        <article class="lg:col-span-6 bg-white rounded-xl border border-slate-200 p-4 sm:p-5 bc-card">
            <div class="pb-2.5 border-b border-slate-100">
                <h2 class="text-sm font-bold text-slate-900">Phân bổ hạn sử dụng</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Click lát cắt để xem lô chi tiết</p>
            </div>
            <div id="bcChartFefo" class="w-full h-[300px] mt-2"></div>
        </article>

        <!-- Cột 2 (6 cột): Tương quan Nguồn rủi ro (Pareto) -->
        <article class="lg:col-span-6 bg-white rounded-xl border border-slate-200 p-4 sm:p-5 bc-card">
            <div class="pb-2.5 border-b border-slate-100">
                <h2 class="text-sm font-bold text-slate-900">Tương quan Nguồn rủi ro (Pareto)</h2>
                <p class="text-[11px] text-slate-500 mt-0.5">Click thanh để xem hồ sơ</p>
            </div>
            <div id="bcChartRisk" class="w-full h-[300px] mt-2"></div>
        </article>
    </section>

    <!-- ==================== TẦNG 4: ĐỘNG LỰC NHẬP – XUẤT & DỰ BÁO 7 NGÀY (FULL-WIDTH) ==================== -->
    <section class="w-full">
        <article class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 flex flex-col justify-between bc-card">
            <div>
                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Động lực Nhập &ndash; Xuất &amp; Dự báo 7 ngày tới</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">Nhịp lưu chuyển thực tế kết hợp đường dự báo xu hướng</p>
                    </div>
                    <div class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-50 p-0.5 no-print" role="group" aria-label="Chế độ hiển thị dòng chảy">
                        <button type="button" data-mode="all"
                            class="bc-trend-mode px-2.5 py-1 rounded-md text-xs font-semibold bg-indigo-600 text-white shadow-sm transition-colors cursor-pointer">Tất cả</button>
                        <button type="button" data-mode="nl"
                            class="bc-trend-mode px-2.5 py-1 rounded-md text-xs font-medium text-slate-600 hover:text-slate-900 transition-colors cursor-pointer">Nguyên liệu</button>
                        <button type="button" data-mode="tp"
                            class="bc-trend-mode px-2.5 py-1 rounded-md text-xs font-medium text-slate-600 hover:text-slate-900 transition-colors cursor-pointer">Thành phẩm</button>
                    </div>
                </div>
                <div id="bcChartTrend" class="w-full h-[360px] mt-2"></div>
            </div>
            <div id="bcTrendFooter" class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500"></div>
        </article>
    </section>

</div>

<!-- ==================== CENTER DRILL-DOWN MODAL (NO PRINT) ==================== -->
<div id="bcDrillDrawer" class="fixed inset-0 z-50 hidden no-print flex items-center justify-center p-4" aria-hidden="true">
    <div id="bcDrawerBackdrop" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px] opacity-0 transition-opacity duration-200"></div>

    <div id="bcDrawerPanel"
        class="relative z-10 max-w-5xl w-[92vw] max-h-[85vh] bg-white rounded-2xl shadow-2xl border border-slate-200 flex flex-col overflow-hidden transform scale-95 opacity-0 transition-all duration-200 ease-out"
        role="dialog" aria-modal="true" aria-labelledby="bcDrawerTitle">

        <!-- Header Drawer -->
        <div class="px-5 py-4 border-b border-slate-200 flex items-start justify-between gap-3 bg-slate-50/70 shrink-0">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h2 id="bcDrawerTitle" class="text-base font-bold text-slate-900 truncate">Chi tiết dữ liệu</h2>
                    <span id="bcDrawerFilterBadge"
                        class="hidden inline-flex items-center px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-[11px] font-medium"></span>
                </div>
                <p id="bcDrawerSubtitle" class="text-xs text-slate-500 mt-0.5"></p>
            </div>
            <button type="button" id="bcDrawerClose"
                class="w-8 h-8 rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-500 hover:text-slate-900 flex items-center justify-center transition-colors cursor-pointer shrink-0"
                title="Đóng bảng chi tiết" aria-label="Đóng bảng chi tiết">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <!-- Toolbar Drawer -->
        <div class="px-5 py-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2.5 bg-white shrink-0">
            <div class="relative flex-1 min-w-[200px]">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                <input type="text" id="bcDrawerSearch" placeholder="Tìm mã lô, mặt hàng, chứng từ..."
                    class="w-full pl-8 pr-3 py-1.5 text-xs sm:text-sm border border-slate-200 rounded-lg bg-slate-50/70 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-600">
            </div>
            <button type="button" id="bcDrawerExportBtn"
                class="px-3.5 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold inline-flex items-center gap-1.5 transition-colors cursor-pointer shrink-0">
                <i class="fa-solid fa-file-excel"></i>
                <span>Xuất Excel</span>
            </button>
        </div>

        <!-- Body Drawer -->
        <div class="flex-1 overflow-auto bg-white">
            <table class="w-full text-left border-collapse bc-table">
                <thead id="bcDrawerTableHead"></thead>
                <tbody id="bcDrawerTableBody"></tbody>
            </table>
        </div>

        <!-- Footer Drawer -->
        <div class="px-5 py-3 border-t border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-2 shrink-0">
            <div id="bcDrawerSummary" class="text-xs text-slate-500"></div>
            <div id="bcDrawerPagination" class="flex items-center gap-1"></div>
        </div>
    </div>
</div>

<script>
    window.BC_INITIAL_DATA = <?= $jsonReportData ?>;
</script>
<script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>
<script src="assets/js/baocao_bi.js?v=<?= time() ?>"></script>
