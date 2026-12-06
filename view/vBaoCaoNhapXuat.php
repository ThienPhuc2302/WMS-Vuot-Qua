<?php
/**
 * =========================================================================
 * VIEW: vBaoCaoNhapXuat.php
 * Chức năng: Báo cáo thống kê Nhập - Xuất thực tế (CN006)
 * Use Case: UC 2.1 - Xem báo cáo thống kê nhập/xuất
 * Kiến trúc: Pure MVC BiscuitWMS - 100% Real MySQL Data
 * =========================================================================
 */

$reportData   = isset($reportData) && is_array($reportData) ? $reportData : [];
$filters      = $reportData['filters'] ?? [];
$dsKho        = $reportData['dsKho'] ?? [];
$initialError = isset($initialError) ? (string)$initialError : '';
$perms        = $_SESSION['permissions'] ?? [];
$canViewTK    = !empty($perms['CN026']['xem']);

$jsonReportData = json_encode(
    $reportData,
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
);
$e = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>

<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&display=swap">
<style>
.bwms-dash {
    --bg: #f3f5f8;
    --surface: #ffffff;
    --surface-2: #f7f9fb;
    --line: #e3e8ee;
    --line-2: #cfd7e1;
    --text: #16202c;
    --text-2: #5a6878;
    --text-3: #7d8a99;
    --in: #257de0;
    --out: #f47230;
    --in-soft: #e6f0fc;
    --out-soft: #fdece3;
    --good: #0aac23;
    --good-text: #006c10;
    --warn: #fbb315;
    --warn-text: #8a5a00;
    --serious: #f18a59;
    --crit: #dc3c3d;
    --crit-text: #b32627;
    --crit-soft: #fdeceb;
    --warn-soft: #fff5da;
    --good-soft: #e5f6e8;
    --shadow: 0 1px 2px rgba(22, 32, 44, .05);
    --font: 'Be Vietnam Pro', 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;

    color: var(--text);
    font-family: var(--font);
    font-size: 14px;
    line-height: 1.5;
    max-width: 1320px;
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    gap: 16px;
    padding-bottom: 28px;
}
.bwms-dash * { box-sizing: border-box; }
.bwms-dash .num { font-variant-numeric: tabular-nums; }
.bwms-dash .bwms-print-only h1, .bwms-dash h2, .bwms-dash h3 { margin: 0; text-wrap: balance; }
.bwms-dash header h1 { text-wrap: balance; }
.bwms-dash button, .bwms-dash input, .bwms-dash select { font: inherit; color: inherit; }
.bwms-dash :focus-visible { outline: 2px solid var(--in); outline-offset: 2px; }

/* top bar */
.bwms-top {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 14px 16px;
    box-shadow: var(--shadow);
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
}
.bwms-brand { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
.bwms-crumb { font-size: 12px; color: var(--text-3); }
.bwms-brand h1 { font-size: 20px; font-weight: 700; letter-spacing: -.01em; color: var(--text); }
.bwms-top-right { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
.bwms-tabs {
    display: inline-flex;
    background: var(--surface-2);
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 3px;
    gap: 2px;
}
.bwms-tab {
    border: 0;
    background: transparent;
    padding: 7px 14px;
    border-radius: 7px;
    cursor: pointer;
    color: var(--text-2);
    font-weight: 600;
    font-size: 13px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
}
.bwms-tab:hover { color: var(--text); }
.bwms-tab.is-active { background: var(--text); color: #ffffff; }

/* filter */
.bwms-filters {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 12px 14px;
    display: flex;
    flex-wrap: wrap;
    gap: 10px 14px;
    align-items: flex-end;
    box-shadow: var(--shadow);
}
.bwms-f { display: flex; flex: 1 1 170px; flex-direction: column; gap: 4px; min-width: 0; }
.bwms-f.wide { flex: 0 1 400px; width: 400px; max-width: 100%; }
.bwms-f.period { flex-basis: 320px; }
.bwms-f.direction { flex-basis: 160px; }
.bwms-f label, .bwms-f .lbl {
    font-size: 11px;
    font-weight: 600;
    color: var(--text-3);
    letter-spacing: .04em;
    text-transform: uppercase;
}
.bwms-f select, .bwms-f input[type="date"], .bwms-f input[type="search"] {
    height: 34px;
    border: 1px solid var(--line-2);
    border-radius: 8px;
    background: var(--surface);
    padding: 0 10px;
    font-size: 13px;
    min-width: 0;
    width: 100%;
}
.bwms-f.wide select, .bwms-f.wide input[type="search"] { width: 100%; }
.bwms-f input[type="search"] { max-width: 100%; }
.bwms-seg {
    display: inline-flex;
    width: 100%;
    border: 1px solid var(--line-2);
    border-radius: 8px;
    overflow: hidden;
    height: 34px;
}
.bwms-seg button {
    flex: 1 1 auto;
    border: 0;
    background: var(--surface);
    padding: 0 12px;
    cursor: pointer;
    font-size: 12.5px;
    font-weight: 600;
    color: var(--text-2);
    border-right: 1px solid var(--line);
    white-space: nowrap;
}
.bwms-seg button:last-child { border-right: 0; }
.bwms-seg button[aria-pressed="true"] { background: var(--text); color: #ffffff; }
.bwms-chk {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-left: auto;
    height: 34px;
    font-size: 13px;
    color: var(--text-2);
    cursor: pointer;
}
.bwms-chk input[type="checkbox"] { accent-color: var(--text); }
@media (max-width: 700px) {
    .bwms-chk { margin-left: 0; }
}
.bwms-btn {
    height: 34px;
    border-radius: 8px;
    border: 1px solid var(--line-2);
    background: var(--surface);
    padding: 0 12px;
    cursor: pointer;
    font-size: 13px;
    font-weight: 600;
    color: var(--text-2);
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: background .15s;
}
.bwms-btn:hover { background: var(--surface-2); color: var(--text); }
.bwms-btn-primary {
    background: var(--in);
    border-color: var(--in);
    color: #ffffff;
}
.bwms-btn-primary:hover { background: #1b64be; border-color: #1b64be; color: #ffffff; }
.bwms-btn:disabled { opacity: .55; cursor: not-allowed; }
.bwms-err {
    display: none;
    width: 100%;
    color: var(--crit-text);
    background: var(--crit-soft);
    border-radius: 8px;
    padding: 8px 12px;
    font-size: 13px;
}
.bwms-err.show { display: block; }

/* narrative */
.bwms-story {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 12px 16px;
    box-shadow: var(--shadow);
}
.bwms-story h2 {
    font-size: 11px;
    letter-spacing: .06em;
    text-transform: uppercase;
    color: var(--text-3);
    margin-bottom: 6px;
    font-weight: 700;
}
.bwms-story ul {
    margin: 0;
    padding-left: 18px;
    display: flex;
    flex-direction: column;
    gap: 3px;
    font-size: 13.5px;
    list-style-type: disc;
}
.bwms-story li::marker { color: var(--line-2); }
.bwms-story b { font-weight: 600; }

/* kpis */
.bwms-kpis {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
    gap: 12px;
}
.bwms-kpi {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 14px 16px;
    display: flex;
    flex-direction: column;
    gap: 6px;
    box-shadow: var(--shadow);
    min-width: 0;
}
.bwms-kpi .k {
    font-size: 11.5px;
    font-weight: 600;
    color: var(--text-2);
    letter-spacing: .03em;
    text-transform: uppercase;
}
.bwms-kpi .v { font-size: 32px; font-weight: 700; letter-spacing: -.02em; line-height: 1.1; }
.bwms-kpi .s { font-size: 12.5px; color: var(--text-2); }
.bwms-delta {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 12px;
    font-weight: 600;
    padding: 2px 8px;
    border-radius: 999px;
    background: var(--surface-2);
    color: var(--text-2);
    align-self: flex-start;
}
.bwms-delta.increase { background: var(--good-soft); color: var(--good-text); }
.bwms-delta.decrease { background: var(--crit-soft); color: var(--crit-text); }
.bwms-delta.unchanged { background: var(--warn-soft); color: var(--warn-text); }
.bwms-lnums .bwms-delta { font-size: 11px; padding: 2px 7px; max-width: 100%; }
.bwms-dot {
    display: inline-block;
    width: 9px;
    height: 9px;
    border-radius: 50%;
    margin-right: 6px;
    vertical-align: baseline;
}

/* split cards (NL / TP) */
.bwms-split {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}
.bwms-lcard {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 16px;
    box-shadow: var(--shadow);
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 12px;
    transition: opacity .15s;
}
.bwms-lhead { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
.bwms-lhead h3 { font-size: 15px; font-weight: 700; }
.bwms-ltag {
    font-size: 11px;
    font-weight: 700;
    letter-spacing: .06em;
    padding: 3px 8px;
    border-radius: 6px;
    background: var(--text);
    color: #ffffff;
}
.bwms-lcard.tp .bwms-ltag {
    background: transparent;
    color: var(--text);
    border: 1.5px solid var(--text);
}
.bwms-lnums {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
}
.bwms-lnums div { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
.bwms-lnums .n { font-size: 26px; font-weight: 700; letter-spacing: -.02em; line-height: 1.15; }
.bwms-lnums .t { font-size: 11.5px; color: var(--text-2); }
.bwms-ltable { width: 100%; border-collapse: collapse; font-size: 12.5px; }
.bwms-ltable th {
    background: transparent;
    padding: 4px 0;
    font-size: 10.5px;
    color: var(--text-2);
    text-transform: uppercase;
    letter-spacing: .04em;
    border-bottom: 1px solid var(--line);
    text-align: left;
}
.bwms-ltable td { padding: 5px 0; border-top: 1px solid var(--line); }
.bwms-ltable tbody tr:first-child td { border-top: 0; }
.bwms-ltable th.r, .bwms-ltable td.r { text-align: right; }
.bwms-lfoot { font-size: 12.5px; color: var(--text-2); }
.bwms-lcard > .bwms-lfoot:last-child { margin-top: auto; }
.bwms-item-chart { width: 100%; height: 220px; }
.bwms-item-chart-caption { color: var(--text-2); font-size: 11px; }
.bwms-item-chart-wrap { position: relative; height: 220px; }
.bwms-item-chart-empty { position: absolute; inset: 0; display: grid; place-items: center; color: var(--text-2); font-size: 12px; }
.bwms-item-chart-empty[hidden] { display: none; }
.bwms-card-filters { margin-top: auto; }
/* panels & charts */
.bwms-grid2 {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}
@media (max-width: 920px) {
    .bwms-grid2, .bwms-split { grid-template-columns: minmax(0, 1fr); }
}
.bwms-panel {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 16px;
    box-shadow: var(--shadow);
    min-width: 0;
}
.bwms-panel.full { grid-column: 1 / -1; }
.bwms-ph {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: baseline;
    gap: 6px 12px;
    margin-bottom: 10px;
}
.bwms-ph h3 { font-size: 14.5px; font-weight: 700; }
.bwms-ph p { margin: 2px 0 0; font-size: 12px; color: var(--text-3); }
.bwms-ph-rate {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    align-items: start;
}
.bwms-ph-rate > div:first-child { min-width: 0; }
.bwms-ph-rate > .bwms-legend { justify-content: flex-end; white-space: nowrap; }
.bwms-legend {
    display: flex;
    gap: 14px;
    font-size: 12.5px;
    color: var(--text-2);
    flex-wrap: wrap;
}
@media (max-width: 560px) {
    .bwms-ph-rate { grid-template-columns: minmax(0, 1fr); }
    .bwms-ph-rate > .bwms-legend { justify-content: flex-start; }
}
.bwms-chart { width: 100%; height: 280px; }
.bwms-empty { padding: 36px 8px; text-align: center; color: var(--text-3); font-size: 13px; }

/* tables & subtabs */
.bwms-subtabs { display: flex; gap: 4px; flex-wrap: wrap; }
.bwms-subtabs button {
    border: 1px solid var(--line-2);
    background: var(--surface);
    border-radius: 8px;
    padding: 6px 12px;
    font-size: 12.5px;
    font-weight: 600;
    color: var(--text-2);
    cursor: pointer;
}
.bwms-subtabs button[aria-pressed="true"] {
    background: var(--text);
    color: #ffffff;
    border-color: var(--text);
}
.bwms-units { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 10px; }
.bwms-unit {
    background: var(--surface-2);
    border-radius: 8px;
    padding: 6px 10px;
    font-size: 12.5px;
    color: var(--text-2);
}
.bwms-unit b { color: var(--text); font-weight: 600; }
.bwms-tw { overflow: auto; max-height: 440px; border: 1px solid var(--line); border-radius: 10px; }
.bwms-tbl { border-collapse: collapse; width: 100%; font-size: 13px; }
.bwms-tbl th {
    position: sticky;
    top: 0;
    background: var(--surface-2);
    text-align: left;
    font-size: 11px;
    letter-spacing: .04em;
    text-transform: uppercase;
    color: var(--text-2);
    padding: 9px 12px;
    white-space: nowrap;
    border-bottom: 1px solid var(--line);
    z-index: 1;
}
.bwms-tbl td { padding: 9px 12px; border-top: 1px solid var(--line); vertical-align: top; }
.bwms-tbl tbody tr:first-child td { border-top: 0; }
.bwms-tbl tbody tr:hover td { background: var(--surface-2); }
.bwms-tbl td.r, .bwms-tbl th.r { text-align: right; }
.bwms-tbl td.nw { white-space: nowrap; }
.bwms-mut { color: var(--text-3); font-size: 12px; }
.bwms-chart-clickable { cursor: pointer; }
.bwms-modal {
    width: min(1100px, calc(100vw - 28px));
    max-width: 1100px;
    max-height: min(82vh, 900px);
    padding: 0;
    border: 1px solid var(--line-2);
    border-radius: 14px;
    background: var(--surface);
    color: var(--text);
    box-shadow: 0 24px 70px rgba(15, 23, 42, .24);
}
.bwms-modal::backdrop { background: rgba(15, 23, 42, .48); backdrop-filter: blur(2px); }
.bwms-modal-head {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 16px;
    padding: 16px 18px 12px;
    border-bottom: 1px solid var(--line);
}
.bwms-modal-head h2 { font-size: 17px; font-weight: 700; }
.bwms-modal-head p { margin: 3px 0 0; color: var(--text-3); font-size: 12.5px; }
.bwms-modal-close {
    display: inline-flex;
    width: 34px;
    height: 34px;
    flex: 0 0 auto;
    align-items: center;
    justify-content: center;
    border: 1px solid var(--line-2);
    border-radius: 8px;
    background: var(--surface);
    color: var(--text-2);
    cursor: pointer;
}
.bwms-modal-close:hover { background: var(--surface-2); color: var(--text); }
.bwms-modal-content { overflow: auto; max-height: calc(82vh - 76px); padding: 14px 18px 18px; }
.bwms-modal-content .bwms-tw { max-height: none; }
.bwms-modal-content .bwms-empty { padding: 30px 8px; }
.bwms-result-ok { color: var(--good-text); font-weight: 600; }
.bwms-result-bad { color: var(--crit-text); font-weight: 600; }
.bwms-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 2px 9px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 600;
    white-space: nowrap;
}
.bwms-pill.in { background: var(--in-soft); color: var(--in); }
.bwms-pill.out { background: var(--out-soft); color: var(--out); }

.bwms-print-only { display: none; }
@media print {
    @page { size: A4 landscape; margin: 10mm 12mm; }
    html, body {
        height: auto !important;
        overflow: visible !important;
        display: block !important;
        background: #ffffff !important;
        color: #000000 !important;
        font-family: "Times New Roman", Times, serif !important;
    }
    body > header, #leftSidebar, #sidebarBackdrop, footer, #printModal, #toastContainer, .bwms-modal,
    .bwms-no-print { display: none !important; }
    div:has(> #mainWorkspace),
    div:has(> div > #mainWorkspace),
    #mainWorkspace {
        display: block !important;
        height: auto !important;
        overflow: visible !important;
        padding: 0 !important;
        margin: 0 !important;
        background: #ffffff !important;
    }
    .bwms-dash { max-width: none !important; padding: 0 !important; }
    #nxDash > :not(.bwms-print-only) { display: none !important; }
    #nxDash > .bwms-print-only { display: block !important; }
    .bwms-print-only { display: block !important; }
    #nxPrintList .bwms-tw { max-height: none !important; overflow: visible !important; border: none !important; }
    .bwms-tw { max-height: none !important; overflow: visible !important; border: none !important; }
    .bwms-tbl th, .bwms-tbl td {
        position: static !important;
        border: 1px solid #334155 !important;
        padding: 4px 6px !important;
        font-size: 8.5pt !important;
        color: #000000 !important;
        background: #ffffff !important;
    }
    .bwms-tbl th {
        background: #f1f5f9 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}
</style>

<div id="nxDash" class="bwms-dash">

    <!-- HEADER IN ẤN A4 -->
    <div class="bwms-print-only" style="border-bottom: 2px solid #16202c; padding-bottom: 10px; margin-bottom: 10px;">
        <div style="display:flex; justify-content:space-between; align-items:flex-start;">
            <div>
                <strong style="font-size:12px;">CÔNG TY CỔ PHẦN BÁNH QUY VƯỢT QUA</strong><br>
                <span style="font-size:11px;">Nhà máy sản xuất bánh quy — Bộ phận Quản lý Kho vận (BiscuitWMS)</span>
            </div>
            <div style="text-align:right; font-size:11px;">
                <strong>BÁO CÁO THỐNG KÊ NHẬP - XUẤT</strong><br>
                Thời điểm in: <span id="nxPrintAt"></span>
            </div>
        </div>
        <div style="text-align:center; margin-top:8px;">
            <h1 style="font-size:16px; text-transform:uppercase;">BÁO CÁO THỐNG KÊ NHẬP - XUẤT KHO</h1>
            <p id="nxPrintConditions" style="font-size:11px; margin:4px 0 0;"></p>
        </div>
    </div>

    <!-- HEADER -->
    <header class="bwms-no-print flex flex-wrap items-end justify-between gap-4">
        <div>
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
                <span>Báo cáo &amp; Thống kê</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <span class="font-semibold text-slate-800">Báo cáo thống kê nhập/xuất</span>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Báo cáo thống kê Nhập - Xuất</h1>
            <p class="mt-1 text-xs text-slate-500">Tổng quan phiếu giao dịch, xu hướng vận hành và các sai lệch cần xử lý.</p>
        </div>
        <div class="flex gap-2">
            <button type="button" id="nxPrint" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50 sm:text-sm">
                <i class="fa-solid fa-print mr-1.5 text-slate-500"></i>In báo cáo
            </button>
            <button type="button" id="nxExport" style="color:#ffffff" class="rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold !text-white shadow-sm transition-colors hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300 sm:text-sm cursor-pointer">
                <i class="fa-solid fa-file-excel mr-1.5 !text-white"></i>Xuất Excel
            </button>
        </div>
    </header>

    <!-- FILTERS -->
    <form class="bwms-filters bwms-no-print" id="nxForm" onsubmit="return false">
        <div class="bwms-f wide">
            <label for="nxKho">Kho</label>
            <select id="nxKho" name="maKho">
                <option value="ALL" <?= ($filters['maKho'] ?? 'ALL') === 'ALL' ? 'selected' : '' ?>>Toàn nhà máy</option>
                <?php foreach ($dsKho as $kho): ?>
                    <option value="<?= $e($kho['maKho'] ?? '') ?>" <?= ($filters['maKho'] ?? 'ALL') === ($kho['maKho'] ?? '') ? 'selected' : '' ?>>
                        <?= $e(($kho['tenKho'] ?? '') . ' (' . ($kho['loaiKho'] ?? '') . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="bwms-f period">
            <span class="lbl">Kỳ nhanh</span>
            <div class="bwms-seg" id="nxQuick">
                <button type="button" data-d="30" aria-pressed="false">30 ngày</button>
                <button type="button" data-d="60" aria-pressed="true">60 ngày</button>
                <button type="button" data-d="90" aria-pressed="false">90 ngày</button>
                <button type="button" data-d="365" aria-pressed="false">1 năm</button>
            </div>
        </div>

        <div class="bwms-f">
            <label for="nxFrom">Từ ngày</label>
            <input type="date" id="nxFrom" name="tuNgay" value="<?= $e($filters['tuNgay'] ?? '') ?>">
        </div>

        <div class="bwms-f">
            <label for="nxTo">Đến ngày</label>
            <input type="date" id="nxTo" name="denNgay" value="<?= $e($filters['denNgay'] ?? '') ?>">
        </div>

        <div class="bwms-f direction">
            <label for="nxDir">Loại giao dịch</label>
            <select id="nxDir" name="loaiGiaoDich">
                <option value="ALL" <?= ($filters['loaiGiaoDich'] ?? 'ALL') === 'ALL' ? 'selected' : '' ?>>Nhập và xuất</option>
                <option value="NHAP" <?= ($filters['loaiGiaoDich'] ?? 'ALL') === 'NHAP' ? 'selected' : '' ?>>Chỉ nhập</option>
                <option value="XUAT" <?= ($filters['loaiGiaoDich'] ?? 'ALL') === 'XUAT' ? 'selected' : '' ?>>Chỉ xuất</option>
            </select>
        </div>

        <div class="bwms-f wide">
            <label for="nxKw">Tìm mặt hàng / chứng từ</label>
            <input type="search" id="nxKw" name="keyword" value="<?= $e($filters['keyword'] ?? '') ?>" placeholder="Mã, tên hàng, mã phiếu...">
        </div>

        <label class="bwms-chk">
            <input type="checkbox" id="nxCmp" checked> So sánh kỳ trước
        </label>

        <button type="button" class="bwms-btn" id="nxReset">Đặt lại</button>
        <div class="bwms-err <?= $initialError !== '' ? 'show' : '' ?>" id="nxErr" role="alert"><?= $e($initialError) ?></div>
    </form>

    <!-- NARRATIVE -->
    <div class="bwms-story">
        <h2 class="flex items-center gap-1.5"><i class="fa-regular fa-lightbulb text-amber-600 text-xs"></i><span>Tóm tắt nhanh trong kỳ</span></h2>
        <ul id="nxStory"></ul>
    </div>

    <!-- KPIS -->
    <div class="bwms-kpis" id="nxKpis"></div>

    <!-- SPLIT NL & TP -->
    <div class="bwms-split" id="nxSplit"></div>

    <!-- BIỂU ĐỒ XU HƯỚNG -->
    <div class="bwms-panel full">
        <div class="bwms-ph">
            <div>
                <h3 id="nxTrendT">Số phiếu nhập - xuất theo thời gian</h3>
                <p id="nxTrendS"></p>
            </div>
            <div class="bwms-legend">
                <span><i class="bwms-dot" style="background:var(--in)"></i>Phiếu nhập</span>
                <span><i class="bwms-dot" style="background:var(--out)"></i>Phiếu xuất</span>
            </div>
        </div>
        <div class="bwms-chart" id="cTrend"></div>
    </div>

    <!-- BIỂU ĐỒ KHO & TOP 5 -->
    <div class="bwms-grid2">
        <div class="bwms-panel">
            <div class="bwms-ph">
                <div>
                    <h3>Số phiếu theo kho</h3>
                    <p>Chứng từ hoàn tất trong kỳ · Nhấp cột để xem chi tiết</p>
                </div>
            </div>
            <div class="bwms-chart" id="cKho"></div>
        </div>
        <div class="bwms-panel">
            <div class="bwms-ph">
                <div>
                    <h3>Top 5 mặt hàng phát sinh nhiều</h3>
                    <p>Xếp theo số phiếu nhập + xuất · Rê chuột xem lượng theo ĐVT · Nhấp cột để xem chi tiết</p>
                </div>
            </div>
            <div class="bwms-chart" id="cTop"></div>
        </div>
    </div>

    <!-- BẢNG DỮ LIỆU CHI TIẾT -->
    <div class="bwms-panel">
        <div class="bwms-ph">
            <div>
                <h3>Bảng dữ liệu chi tiết</h3>
                <p id="nxTblS"></p>
            </div>
            <div class="bwms-subtabs bwms-no-print" id="nxSub">
                <button type="button" aria-pressed="true" data-t="sum">Theo mặt hàng</button>
                <button type="button" aria-pressed="false" data-t="var">Cần đối soát</button>
                <button type="button" aria-pressed="false" data-t="led">Nhật ký chứng từ</button>
            </div>
        </div>
        <div class="bwms-units" id="nxUnits"></div>
        <div class="bwms-tw"><table class="bwms-tbl" id="nxTbl"></table></div>
    </div>

    <div class="bwms-print-only" id="nxPrintList">
        <h2 id="nxPrintListTitle" style="font-size:14px; margin:0 0 8px;"></h2>
        <div id="nxPrintListTable"></div>
    </div>

    <dialog class="bwms-modal" id="nxChartModal" aria-labelledby="nxChartModalTitle">
        <div class="bwms-modal-head">
            <div>
                <h2 id="nxChartModalTitle">Chi tiết biểu đồ</h2>
                <p id="nxChartModalSubtitle"></p>
            </div>
            <button type="button" class="bwms-modal-close" id="nxChartModalClose" aria-label="Đóng">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        <div class="bwms-modal-content" id="nxChartModalContent"></div>
    </dialog>

    <!-- CHỮ KÝ KHI IN -->
    <div class="bwms-print-only" style="margin-top:24px;">
        <div style="text-align:right; font-style:italic; font-size:11px; margin-bottom:8px;" id="nxPrintSignDate"></div>
        <div style="display:grid; grid-template-columns:repeat(3,1fr); text-align:center; font-size:11px;">
            <div><strong>Người lập báo cáo</strong><br><em>(Ký, họ tên)</em><div style="height:55px;"></div></div>
            <div><strong>Thủ kho</strong><br><em>(Ký, họ tên)</em><div style="height:55px;"></div></div>
            <div><strong>Quản lý kho / Ban GĐ</strong><br><em>(Ký, đóng dấu)</em><div style="height:55px;"></div></div>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/echarts/5.5.0/echarts.min.js"></script>
<script>
(() => {
    'use strict';

    const initialReport = <?= $jsonReportData ?: '{}' ?>;
    const $ = (id) => document.getElementById(id);
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[c]));
    const fmt = (n, d = 2) => Number(n || 0).toLocaleString('vi-VN', { maximumFractionDigits: d });
    const dmy = (s) => {
        const p = String(s || '').slice(0, 10).split('-');
        return p.length === 3 ? `${p[2]}/${p[1]}/${p[0]}` : '—';
    };
    const dn = (s) => Date.UTC(+s.slice(0, 4), +s.slice(5, 7) - 1, +s.slice(8, 10)) / 864e5;
    const iso = (n) => new Date(n * 864e5).toISOString().slice(0, 10);
    const css = (v) => getComputedStyle($('nxDash')).getPropertyValue(v).trim();
    const kShort = (name) => String(name || '')
        .replace('Kho Nguyên Liệu', 'NVL')
        .replace('Kho Thành Phẩm', 'TP')
        .replace('Kho Hàng Lỗi & Cách Ly', 'Hàng lỗi');

    const state = {
        report: initialReport,
        sub: 'sum',
        charts: [],
        splitDirection: { NL: 'ALL', TP: 'ALL' },
        fetchTimer: null,
        abortCtrl: null
    };

    function currentFilterParams() {
        return {
            maKho: $('nxKho').value || 'ALL',
            tuNgay: $('nxFrom').value,
            denNgay: $('nxTo').value,
            loaiGiaoDich: $('nxDir').value || 'ALL',
            keyword: $('nxKw').value.trim()
        };
    }

    function setQuickRange(days) {
        const today = new Date();
        const localEnd = new Date(today.getTime() - today.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
        const from = iso(dn(localEnd) - days + 1);
        $('nxFrom').value = from;
        $('nxTo').value = localEnd;
        document.querySelectorAll('#nxQuick button').forEach((b) => {
            b.setAttribute('aria-pressed', String(+b.dataset.d === days));
        });
    }

    function syncQuickButtons() {
        const f = $('nxFrom').value;
        const t = $('nxTo').value;
        const span = (f && t && f <= t) ? (dn(t) - dn(f) + 1) : 0;
        document.querySelectorAll('#nxQuick button').forEach((b) => {
            b.setAttribute('aria-pressed', String(+b.dataset.d === span));
        });
    }

    function comparisonTone(cur, prev) {
        return cur > prev ? 'increase' : cur < prev ? 'decrease' : 'unchanged';
    }

    function deltaRateBadge(cur, prev, cmp) {
        if (!cmp) return '';
        if (cur === null) return '<span class="bwms-delta unchanged">Không có dòng kỳ này</span>';
        if (prev === null) return '<span class="bwms-delta unchanged">Không có dòng kỳ trước</span>';
        const change = cur - prev;
        const arrow = change > 0 ? '▲' : change < 0 ? '▼' : '■';
        const value = change > 0 ? `+${fmt(change, 1)}` : fmt(change, 1);
        return `<span class="bwms-delta ${comparisonTone(cur, prev)}">${arrow} ${value}%</span>`;
    }

    function deltaCountBadge(cur, prev, cmp, unit) {
        if (!cmp) return '';
        const change = cur - prev;
        const arrow = change > 0 ? '▲' : change < 0 ? '▼' : '■';
        const value = change > 0 ? `+${fmt(change, 0)}` : fmt(change, 0);
        return `<span class="bwms-delta ${comparisonTone(cur, prev)}">${arrow} ${value} ${unit}</span>`;
    }

    function mkChart(id, opt, onBarClick) {
        const el = $(id);
        if (!el || typeof window.echarts === 'undefined') return null;
        let c = window.echarts.getInstanceByDom(el);
        if (c) c.dispose();
        c = window.echarts.init(el);
        c.setOption(opt);
        if (typeof onBarClick === 'function') {
            el.classList.add('bwms-chart-clickable');
            c.on('click', (params) => {
                if (params.componentType === 'series' && params.seriesType === 'bar' && params.dataIndex !== undefined) {
                    onBarClick(params);
                }
            });
        } else {
            el.classList.remove('bwms-chart-clickable');
        }
        state.charts = state.charts.filter((x) => !x.isDisposed());
        state.charts.push(c);
        return c;
    }

    function baseOpt() {
        const text = css('--text-2');
        const line = css('--line');
        const surf = css('--surface');
        return {
            text, line, surf,
            tt: {
                backgroundColor: surf,
                borderColor: css('--line-2'),
                textStyle: { color: css('--text'), fontFamily: css('--font'), fontSize: 12.5 },
                extraCssText: 'box-shadow:0 6px 20px rgba(0,0,0,.18)'
            }
        };
    }

    function openChartModal(title, subtitle, rows) {
        const dialog = $('nxChartModal');
        $('nxChartModalTitle').textContent = title;
        $('nxChartModalSubtitle').textContent = subtitle;

        const table = rows.length ? `
            <div class="bwms-tw"><table class="bwms-tbl">
                <thead><tr><th>Chứng từ</th><th>Hướng</th><th>Thời điểm</th><th>Kho</th><th>Loại hàng</th><th>Mặt hàng / Lô</th><th>Đối tác</th><th class="r">Kế hoạch</th><th class="r">Thực tế</th><th>Người lập</th></tr></thead>
                <tbody>${rows.map((r) => {
                    const planned = Number(r.soLuongKeHoach || 0);
                    const actual = Number(r.soLuongThucTe || 0);
                    const direction = r.huong === 'NHAP' ? 'Nhập' : 'Xuất';
                    return `<tr>
                        <td class="nw"><b>${esc(r.maChungTu)}</b></td>
                        <td><span class="bwms-pill ${r.huong === 'NHAP' ? 'in' : 'out'}">${direction}</span></td>
                        <td class="nw">${dmy(r.ngayGiaoDich || r.ngayGhiNhan)} ${String(r.ngayGiaoDich || '').slice(11, 16)}</td>
                        <td>${esc(kShort(r.tenKho))}</td>
                        <td>${r.loaiCode === 'NL' ? 'Nguyên liệu' : 'Thành phẩm'}</td>
                        <td><b>${esc(r.tenMatHang)}</b><br><span class="bwms-mut">${esc(r.maMatHang || '')}${r.maLo ? ' · ' + esc(r.maLo) : ''}</span></td>
                        <td>${esc(r.doiTac || 'Nhà cung cấp / phân xưởng')}</td>
                        <td class="r num">${fmt(planned)} ${esc(r.donViTinh || '')}</td>
                        <td class="r num">${fmt(actual)} ${esc(r.donViTinh || '')}</td>
                        <td>${esc(r.nguoiLap || '')}</td>
                    </tr>`;
                }).join('')}</tbody>
            </table></div>` : '<div class="bwms-empty">Không có chứng từ chi tiết phù hợp.</div>';

        $('nxChartModalContent').innerHTML = table;
        if (!dialog.open) dialog.showModal();
    }

    function renderSplit(report) {
        const split = report.splitByType || {};
        const docs = report.detailDocs || [];
        const nl = split.NL || { docIn: 0, docOut: 0, nVar: 0, prevDocIn: 0, prevDocOut: 0, prevNVar: 0, okRateIn: null, okRateOut: null, units: [], topItem: null };
        const tp = split.TP || { docIn: 0, docOut: 0, nVar: 0, prevDocIn: 0, prevDocOut: 0, prevNVar: 0, okRateIn: null, okRateOut: null, units: [], topItem: null };
        const cmp = $('nxCmp').checked;
        const codes = ['NL', 'TP'];

        const META = {
            NL: ['Nguyên liệu', 'Nhập từ nhà cung cấp, xuất cho phân xưởng sản xuất', nl],
            TP: ['Thành phẩm', 'Nhập từ sản xuất, xuất cho siêu thị và khách hàng', tp]
        };
        const itemChartData = {};

        if (typeof window.echarts !== 'undefined') {
            codes.forEach((code) => {
                const chartElement = $(`nxItemChart${code}`);
                const chart = chartElement ? window.echarts.getInstanceByDom(chartElement) : null;
                if (chart) chart.dispose();
            });
        }

        $('nxSplit').innerHTML = codes.map((code) => {
            const [title, sub, s] = META[code];
            const itemMovements = new Map();
            docs.filter((d) => d.loaiCode === code).forEach((d) => {
                const itemKey = String(d.itemKey || `${code}:${d.maMatHang || d.tenMatHang || ''}`);
                if (!itemKey || itemKey === `${code}:`) return;
                if (!itemMovements.has(itemKey)) {
                    itemMovements.set(itemKey, {
                        name: d.tenMatHang || itemKey,
                        unit: d.donViTinh || '',
                        documentsAll: new Set(),
                        documentsIn: new Set(),
                        documentsOut: new Set(),
                        totalIn: 0,
                        totalOut: 0
                    });
                }
                const item = itemMovements.get(itemKey);
                const quantity = Number(d.soLuongThucTe || 0);
                if (d.maChungTu && (d.huong === 'NHAP' || d.huong === 'XUAT')) {
                    item.documentsAll.add(`${d.huong}:${d.maChungTu}`);
                }
                if (d.huong === 'NHAP') {
                    if (d.maChungTu) item.documentsIn.add(String(d.maChungTu));
                    item.totalIn += quantity;
                } else if (d.huong === 'XUAT') {
                    if (d.maChungTu) item.documentsOut.add(String(d.maChungTu));
                    item.totalOut += quantity;
                }
            });
            const movementItems = [...itemMovements.values()].map((item) => ({
                ...item,
                documentCountAll: item.documentsAll.size,
                documentCountIn: item.documentsIn.size,
                documentCountOut: item.documentsOut.size
            }));
            itemChartData[code] = {
                ALL: movementItems.filter((item) => item.documentCountAll > 0).map((item) => ({
                    name: item.name,
                    value: item.documentCountAll,
                    quantityIn: item.totalIn,
                    quantityOut: item.totalOut,
                    unit: item.unit
                })),
                NHAP: movementItems.filter((item) => item.documentCountIn > 0).map((item) => ({
                    name: item.name, value: item.documentCountIn, quantity: item.totalIn, unit: item.unit
                })),
                XUAT: movementItems.filter((item) => item.documentCountOut > 0).map((item) => ({
                    name: item.name, value: item.documentCountOut, quantity: item.totalOut, unit: item.unit
                }))
            };
            return `<section class="bwms-lcard ${code.toLowerCase()}" data-item-card="${code}">
                <div class="bwms-lhead">
                    <div>
                        <h3>${title}</h3>
                        <div class="bwms-lfoot">${sub}</div>
                    </div>
                    <span class="bwms-ltag">${code}</span>
                </div>
                <div class="bwms-lnums">
                    <div>
                        <span class="n num" style="color:var(--in)">${fmt(s.docIn, 0)}</span>
                        <span class="t">Phiếu nhập</span>
                        ${deltaCountBadge(s.docIn, s.prevDocIn, cmp, 'phiếu')}
                    </div>
                    <div>
                        <span class="n num" style="color:var(--out)">${fmt(s.docOut, 0)}</span>
                        <span class="t">Phiếu xuất</span>
                        ${deltaCountBadge(s.docOut, s.prevDocOut, cmp, 'phiếu')}
                    </div>
                    <div>
                        <span class="n num">${fmt(s.nVar, 0)}</span>
                        <span class="t">Dòng cần đối soát</span>
                        ${deltaCountBadge(s.nVar, s.prevNVar, cmp, 'dòng')}
                    </div>
                </div>
                <div class="bwms-item-chart-caption" id="nxItemChartCaption${code}">Tỷ trọng số phiếu phát sinh theo mặt hàng</div>
                <div class="bwms-item-chart-wrap">
                    <div class="bwms-item-chart" id="nxItemChart${code}" role="img" aria-label="Biểu đồ tròn số phiếu phát sinh theo mặt hàng ${title}"></div>
                    <div class="bwms-item-chart-empty" id="nxItemChartEmpty${code}" hidden>Không có giao dịch trong kỳ.</div>
                </div>
                <div class="bwms-seg bwms-card-filters" role="group" aria-label="Lọc ${title} theo chiều giao dịch">
                    <button type="button" data-item-direction="ALL" aria-pressed="false">
                        Tất cả
                    </button>
                    <button type="button" data-item-direction="NHAP" aria-pressed="false">
                        <i class="fa-solid fa-arrow-down-to-bracket" aria-hidden="true"></i> Nhập kho
                    </button>
                    <button type="button" data-item-direction="XUAT" aria-pressed="false">
                        Xuất kho
                    </button>
                </div>
            </section>`;
        }).join('');

        const B = baseOpt();
        codes.forEach((code) => {
            const card = document.querySelector(`[data-item-card="${code}"]`);
            const updateItemCard = (direction) => {
                state.splitDirection[code] = direction;
                const data = itemChartData[code][direction];
                const directionLabel = direction === 'NHAP' ? 'nhập' : direction === 'XUAT' ? 'xuất' : 'phát sinh';
                const chartElement = $(`nxItemChart${code}`);
                const emptyElement = $(`nxItemChartEmpty${code}`);
                const caption = $(`nxItemChartCaption${code}`);

                caption.textContent = `Tỷ trọng số phiếu ${directionLabel} theo mặt hàng`;
                card.querySelectorAll('[data-item-direction]').forEach((button) => {
                    const active = button.dataset.itemDirection === direction;
                    button.classList.toggle('is-active', active);
                    button.setAttribute('aria-pressed', String(active));
                });

                if (!data.length) {
                    const chart = typeof window.echarts !== 'undefined'
                        ? window.echarts.getInstanceByDom(chartElement)
                        : null;
                    if (chart) chart.clear();
                    chartElement.style.display = 'none';
                    emptyElement.hidden = false;
                    emptyElement.textContent = `Không có phiếu ${directionLabel} trong kỳ.`;
                    return;
                }

                chartElement.style.display = 'block';
                emptyElement.hidden = true;
                mkChart(`nxItemChart${code}`, {
                    color: [css('--in'), css('--out'), '#2aa876', '#9b72cf', '#e3b341', '#39a9b5', '#e06c75', '#7289da'],
                    tooltip: {
                        trigger: 'item',
                        ...B.tt,
                        formatter: (p) => {
                            const quantities = direction === 'ALL'
                                ? `Nhập ${fmt(p.data.quantityIn)} · Xuất ${fmt(p.data.quantityOut)}`
                                : `${direction === 'NHAP' ? 'Nhập' : 'Xuất'} ${fmt(p.data.quantity)}`;
                            return `${esc(p.name)}<br>${fmt(p.value, 0)} phiếu ${directionLabel} (${fmt(p.percent, 1)}%)<br>${quantities} ${esc(p.data.unit)}`;
                        }
                    },
                    legend: {
                        type: 'scroll',
                        orient: 'vertical',
                        right: 0,
                        top: 'middle',
                        bottom: 8,
                        width: '48%',
                        itemWidth: 10,
                        itemHeight: 10,
                        textStyle: { color: B.text, fontSize: 10 },
                        formatter: (name) => name.length > 20 ? `${name.slice(0, 17)}...` : name
                    },
                    series: [{
                        type: 'pie',
                        radius: '68%',
                        center: ['27%', '50%'],
                        data,
                        label: {
                            show: true,
                            position: 'inside',
                            color: '#fff',
                            fontSize: 10,
                            formatter: (p) => p.percent >= 8 ? `${Math.round(p.percent)}%` : ''
                        },
                        labelLine: { show: false },
                        emphasis: { scale: true, scaleSize: 6 }
                    }]
                });
            };

            card.querySelectorAll('[data-item-direction]').forEach((button) => {
                button.addEventListener('click', () => updateItemCard(button.dataset.itemDirection));
            });
            updateItemCard(state.splitDirection[code] || 'NHAP');
        });

    }

    function render(report) {
        state.report = report || {};
        const f = report.filters || {};
        const kpis = report.kpis || {};
        const gd = kpis.giaoDich || {};
        const docs = report.detailDocs || [];
        const vars = report.varianceRows || [];
        const sums = report.summaryRows || [];
        const units = report.unitSubtotals || [];
        const cmp = $('nxCmp').checked;

        const docIn = new Set(docs.filter((d) => d.huong === 'NHAP').map((d) => d.maChungTu)).size;
        const docOut = new Set(docs.filter((d) => d.huong === 'XUAT').map((d) => d.maChungTu)).size;
        const varIn = vars.filter((v) => v.huong === 'NHAP');
        const varOut = vars.filter((v) => v.huong === 'XUAT');
        const splitStats = Object.values(report.splitByType || {});
        const totalPlanLines = splitStats.reduce((total, item) =>
            total + Number(item.lineIn || 0) + Number(item.lineOut || 0), 0);
        const linesMetPlan = splitStats.reduce((total, item) =>
            total + Number(item.lineIn || 0) - Number(item.varIn || 0) +
            Number(item.lineOut || 0) - Number(item.varOut || 0), 0);
        const planRate = totalPlanLines > 0 ? (linesMetPlan / totalPlanLines) * 100 : null;
        const prevTotalPlanLines = splitStats.reduce((total, item) =>
            total + Number(item.prevLineIn || 0) + Number(item.prevLineOut || 0), 0);
        const prevLinesMetPlan = splitStats.reduce((total, item) =>
            total + Number(item.prevLineIn || 0) - Number(item.prevVarIn || 0) +
            Number(item.prevLineOut || 0) - Number(item.prevVarOut || 0), 0);
        const prevPlanRate = prevTotalPlanLines > 0 ? (prevLinesMetPlan / prevTotalPlanLines) * 100 : null;

        // KPIs
        const kp = [
            ['Phiếu nhập hoàn tất', docIn, 'Số chứng từ nhập riêng biệt trong kỳ', deltaCountBadge(docIn, Number(gd.prevSoPhieuNhap || 0), cmp && f.keyword === '', 'phiếu'), 'var(--in)'],
            ['Phiếu xuất hoàn tất', docOut, 'Số chứng từ xuất riêng biệt trong kỳ', deltaCountBadge(docOut, Number(gd.prevSoPhieuXuat || 0), cmp && f.keyword === '', 'phiếu'), 'var(--out)'],
            ['Dòng cần đối soát', vars.length, `${varIn.length} nhập lệch · ${varOut.length} xuất thiếu`, deltaCountBadge(vars.length, Number(gd.prevSoSuCo || 0), cmp, 'dòng'), 'var(--crit)'],
            ['Tỷ lệ đạt kế hoạch', planRate, 'Tỷ lệ dòng nhập/xuất đạt kế hoạch', deltaRateBadge(planRate, prevPlanRate, cmp), 'var(--good)', '%']
        ];
        $('nxKpis').innerHTML = kp.map((k) => `
            <div class="bwms-kpi">
                <span class="k"><i class="bwms-dot" style="background:${k[4]}"></i>${k[0]}</span>
                <span class="v num">${k[1] === null ? '—' : `${fmt(k[1], k[5] ? 1 : 0)}${k[5] || ''}`}</span>
                <span class="s">${k[2]}</span>
                ${k[3]}
            </div>`).join('');

        // Story
        const itemDocs = {};
        docs.forEach((d) => {
            if (!itemDocs[d.itemKey]) itemDocs[d.itemKey] = { ten: d.tenMatHang, docs: new Set() };
            itemDocs[d.itemKey].docs.add(d.maChungTu);
        });
        const topEntry = Object.values(itemDocs).sort((a, b) => b.docs.size - a.docs.size)[0];
        const worstVar = [...vars].sort((a, b) => Math.abs(b.tyLeChenhLechPct || 0) - Math.abs(a.tyLeChenhLechPct || 0))[0];
        const st = [];
        st.push(`Kỳ <b>${dmy(f.tuNgay)} – ${dmy(f.denNgay)}</b> (${f.soNgayKy || 0} ngày), <b>${esc(f.tenKhoDangChon || 'toàn nhà máy')}</b>: <b>${docIn}</b> phiếu nhập, <b>${docOut}</b> phiếu xuất.`);
        if (topEntry) st.push(`Mặt hàng phát sinh nhiều nhất: <b>${esc(topEntry.ten)}</b> (${topEntry.docs.size} phiếu).`);
        if (worstVar) {
            st.push(`Lệch lớn nhất: <b>${esc(worstVar.tenMatHang)}</b> ở phiếu ${worstVar.huong === 'NHAP' ? 'nhập' : 'xuất'} <b>${esc(worstVar.maChungTu)}</b>, lệch ${fmt(worstVar.soLuongChenhLech)} ${esc(worstVar.donViTinh)} (${fmt(Math.abs(worstVar.tyLeChenhLechPct || 0), 1)}% kế hoạch).`);
        } else {
            st.push('Không có dòng chênh lệch hay xuất thiếu trong kỳ.');
        }
        if (cmp && Number(gd.prevSoPhieuNhap || 0) + Number(gd.prevSoPhieuXuat || 0) === 0) {
            st.push('Kỳ trước chưa có giao dịch nên chưa so sánh được.');
        }
        $('nxStory').innerHTML = st.map((s) => `<li>${s}</li>`).join('');

        // Split NL/TP + 2 charts
        renderSplit(report);

        // Trend chart (auto weekly if > 45 days)
        const span = Number(f.soNgayKy || 0);
        const weekly = span > 45;
        const bk = (d) => weekly ? iso(Math.floor((dn(d) - 4) / 7) * 7 + 4) : d;
        const keys = [];
        const tMap = {};
        if (f.tuNgay && f.denNgay && f.tuNgay <= f.denNgay) {
            for (let d = dn(f.tuNgay); d <= dn(f.denNgay); d++) {
                const k = bk(iso(d));
                if (!(k in tMap)) {
                    tMap[k] = { in: new Set(), out: new Set() };
                    keys.push(k);
                }
            }
        }
        docs.forEach((r) => {
            const dStr = String(r.ngayGiaoDich || '').slice(0, 10);
            if (!dStr) return;
            const k = bk(dStr);
            if (!(k in tMap)) {
                tMap[k] = { in: new Set(), out: new Set() };
                keys.push(k);
            }
            if (r.huong === 'NHAP') tMap[k].in.add(r.maChungTu);
            else if (r.huong === 'XUAT') tMap[k].out.add(r.maChungTu);
        });
        const lbl = keys.map((k) => `${k.slice(8)}/${k.slice(5, 7)}`);
        $('nxTrendT').textContent = weekly ? 'Số phiếu nhập - xuất theo tuần' : 'Số phiếu nhập - xuất theo ngày';
        $('nxTrendS').textContent = weekly
            ? 'Mỗi cột là một tuần (bắt đầu thứ Hai); mỗi phiếu đếm một lần · Nhấp cột để xem chi tiết'
            : 'Mỗi phiếu đếm một lần trong ngày giao dịch · Nhấp cột để xem chi tiết';

        const B = baseOpt();
        const axis = { axisLine: { lineStyle: { color: B.line } }, axisLabel: { color: B.text, fontFamily: css('--font') }, axisTick: { show: false } };
        const barSeries = (name, color, data) => ({
            name, type: 'bar', data,
            itemStyle: { color, borderRadius: [4, 4, 0, 0] },
            barMaxWidth: 18, barGap: '12%', emphasis: { focus: 'series' }
        });
        const dir = f.loaiGiaoDich || 'ALL';

        mkChart('cTrend', {
            grid: { left: 36, right: 12, top: 12, bottom: 28 },
            tooltip: {
                trigger: 'axis', axisPointer: { type: 'shadow' }, ...B.tt,
                formatter: (ps) => {
                    const i = ps[0].dataIndex;
                    const k = keys[i];
                    const head = weekly ? `Tuần ${dmy(k)} – ${dmy(iso(dn(k) + 6))}` : dmy(k);
                    return `<b>${head}</b><br>` + ps.map((p) => `<span style="color:${p.color}">●</span> ${esc(p.seriesName)}: <b>${p.value}</b>`).join('<br>');
                }
            },
            xAxis: { type: 'category', data: lbl, ...axis, axisLabel: { ...axis.axisLabel, interval: 'auto', hideOverlap: true } },
            yAxis: { type: 'value', minInterval: 1, splitLine: { lineStyle: { color: B.line } }, axisLabel: { color: B.text } },
            series: [
                dir !== 'XUAT' && barSeries('Phiếu nhập', css('--in'), keys.map((k) => tMap[k].in.size)),
                dir !== 'NHAP' && barSeries('Phiếu xuất', css('--out'), keys.map((k) => tMap[k].out.size))
            ].filter(Boolean)
        }, (p) => {
            const key = keys[p.dataIndex];
            const huong = p.seriesName === 'Phiếu nhập' ? 'NHAP' : 'XUAT';
            const matches = docs.filter((d) => {
                const date = String(d.ngayGiaoDich || '').slice(0, 10);
                return d.huong === huong && date && bk(date) === key;
            });
            const period = weekly ? `Tuần ${dmy(key)} – ${dmy(iso(dn(key) + 6))}` : dmy(key);
            openChartModal(`${p.seriesName} · ${period}`, `${matches.length} dòng chứng từ trong khoảng thời gian này`, matches);
        });

        // Warehouse breakdown
        const whMap = {};
        docs.forEach((d) => {
            const k = d.maKho || d.tenKho;
            if (!whMap[k]) whMap[k] = { key: k, name: kShort(d.tenKho), in: new Set(), out: new Set() };
            if (d.huong === 'NHAP') whMap[k].in.add(d.maChungTu);
            else if (d.huong === 'XUAT') whMap[k].out.add(d.maChungTu);
        });
        const whList = Object.values(whMap).sort((a, b) => (b.in.size + b.out.size) - (a.in.size + a.out.size));

        mkChart('cKho', {
            grid: { left: 8, right: 28, top: 8, bottom: 8, containLabel: true },
            tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' }, ...B.tt },
            yAxis: { type: 'category', inverse: true, data: whList.map((w) => w.name), ...axis, axisLabel: { color: B.text, width: 130, overflow: 'truncate' } },
            xAxis: { type: 'value', minInterval: 1, splitLine: { lineStyle: { color: B.line } }, axisLabel: { color: B.text } },
            series: [
                dir !== 'XUAT' && { name: 'Phiếu nhập', type: 'bar', data: whList.map((w) => w.in.size), itemStyle: { color: css('--in'), borderRadius: [0, 4, 4, 0] }, barMaxWidth: 16, label: { show: true, position: 'right', color: B.text, formatter: (p) => p.value || '' } },
                dir !== 'NHAP' && { name: 'Phiếu xuất', type: 'bar', data: whList.map((w) => w.out.size), itemStyle: { color: css('--out'), borderRadius: [0, 4, 4, 0] }, barMaxWidth: 16, label: { show: true, position: 'right', color: B.text, formatter: (p) => p.value || '' } }
            ].filter(Boolean)
        }, (p) => {
            const warehouse = whList[p.dataIndex];
            const huong = p.seriesName === 'Phiếu nhập' ? 'NHAP' : 'XUAT';
            const matches = docs.filter((d) => (d.maKho || d.tenKho) === warehouse.key && d.huong === huong);
            openChartModal(`${p.seriesName} · ${warehouse.name}`, `${matches.length} dòng chứng từ tại kho này`, matches);
        });

        // Top 5 items
        const topMap = {};
        docs.forEach((d) => {
            if (!topMap[d.itemKey]) {
                topMap[d.itemKey] = {
                    ten: d.tenMatHang,
                    donViTinh: d.donViTinh,
                    in: new Set(),
                    out: new Set(),
                    tongNhap: 0,
                    tongXuat: 0
                };
            }
            if (d.huong === 'NHAP') {
                topMap[d.itemKey].in.add(d.maChungTu);
                topMap[d.itemKey].tongNhap += Number(d.soLuongThucTe || 0);
            } else if (d.huong === 'XUAT') {
                topMap[d.itemKey].out.add(d.maChungTu);
                topMap[d.itemKey].tongXuat += Number(d.soLuongThucTe || 0);
            }
        });
        const topN = Object.entries(topMap)
            .map(([key, t]) => ({
                key,
                ten: t.ten,
                donViTinh: t.donViTinh,
                in: t.in.size,
                out: t.out.size,
                tongNhap: t.tongNhap,
                tongXuat: t.tongXuat
            }))
            .sort((a, b) => (b.in + b.out) - (a.in + a.out) || a.ten.localeCompare(b.ten))
            .slice(0, 5);

        mkChart('cTop', {
            grid: { left: 8, right: 28, top: 8, bottom: 8, containLabel: true },
            tooltip: {
                trigger: 'axis', axisPointer: { type: 'shadow' }, ...B.tt,
                formatter: (params) => {
                    const item = topN[params[0].dataIndex];
                    const total = item.tongNhap + item.tongXuat;
                    return `<b>${esc(item.ten)}</b><br>` +
                        `<span style="color:${css('--in')}">●</span> Phiếu nhập: ${item.in} · ${fmt(item.tongNhap)} ${esc(item.donViTinh)}<br>` +
                        `<span style="color:${css('--out')}">●</span> Phiếu xuất: ${item.out} · ${fmt(item.tongXuat)} ${esc(item.donViTinh)}<br>` +
                        `<b>Tổng phát sinh: ${fmt(total)} ${esc(item.donViTinh)}</b>`;
                }
            },
            yAxis: { type: 'category', inverse: true, data: topN.map((t) => t.ten), ...axis, axisLabel: { color: B.text, width: 150, overflow: 'truncate' } },
            xAxis: { type: 'value', minInterval: 1, splitLine: { lineStyle: { color: B.line } }, axisLabel: { color: B.text } },
            series: [
                { name: 'Phiếu nhập', type: 'bar', stack: 't', data: topN.map((t) => t.in), itemStyle: { color: css('--in'), borderColor: B.surf, borderWidth: 2 }, barMaxWidth: 18 },
                {
                    name: 'Phiếu xuất', type: 'bar', stack: 't', data: topN.map((t) => t.out),
                    itemStyle: { color: css('--out'), borderColor: B.surf, borderWidth: 2, borderRadius: [0, 4, 4, 0] }, barMaxWidth: 18,
                    label: { show: true, position: 'right', color: B.text, formatter: (p) => { const t = topN[p.dataIndex]; return t.in + t.out; } }
                }
            ]
        }, (p) => {
            const item = topN[p.dataIndex];
            const huong = p.seriesName === 'Phiếu nhập' ? 'NHAP' : 'XUAT';
            const matches = docs.filter((d) => d.itemKey === item.key && d.huong === huong);
            openChartModal(`${p.seriesName} · ${item.ten}`, `${matches.length} dòng chứng từ của mặt hàng này`, matches);
        });

        const vrSorted = [...vars].sort((a, b) => Math.abs(b.tyLeChenhLechPct || 0) - Math.abs(a.tyLeChenhLechPct || 0));

        // Units & Detail table
        $('nxSub').querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.t === state.sub)));
        $('nxUnits').innerHTML = units.map((u) => `
            <span class="bwms-unit"><b>${esc(u.donViTinh)}</b> · ${u.soMatHang} mặt hàng · nhập <b class="num">${fmt(u.tongNhap)}</b> · xuất <b class="num">${fmt(u.tongXuat)}</b></span>
        `).join('');

        let html = '';
        let rowCount = 0;
        if (state.sub === 'sum') {
            rowCount = sums.length;
            html = `<thead><tr><th>Mặt hàng</th><th>Loại</th><th>ĐVT</th><th class="r">Phiếu nhập</th><th class="r">Lượng nhập</th><th class="r">Đạt KH nhập</th><th class="r">Phiếu xuất</th><th class="r">Lượng xuất</th><th class="r">Đạt KH xuất</th></tr></thead><tbody>` +
                sums.map((s) => `
                    <tr>
                        <td><b>${esc(s.tenMatHang)}</b><br><span class="bwms-mut">${esc(s.maMatHang)}</span></td>
                        <td>${esc(s.loaiMatHang)}</td>
                        <td>${esc(s.donViTinh)}</td>
                        <td class="r num">${s.soLuotNhap || '—'}</td>
                        <td class="r num">${s.tongNhap ? fmt(s.tongNhap) : '—'}</td>
                        <td class="r num">${s.tyLeDatNhap !== null && s.tyLeDatNhap !== undefined ? fmt(s.tyLeDatNhap, 1) + '%' : '—'}</td>
                        <td class="r num">${s.soLuotXuat || '—'}</td>
                        <td class="r num">${s.tongXuat ? fmt(s.tongXuat) : '—'}</td>
                        <td class="r num">${s.tyLeDatXuat !== null && s.tyLeDatXuat !== undefined ? fmt(s.tyLeDatXuat, 1) + '%' : '—'}</td>
                    </tr>`).join('') + '</tbody>';
        } else if (state.sub === 'var') {
            rowCount = vrSorted.length;
            html = `<thead><tr><th>Loại</th><th>Chứng từ</th><th>Ngày</th><th>Loại hàng</th><th>Mặt hàng / Lô</th><th class="r">Kế hoạch</th><th class="r">Thực tế</th><th class="r">Lệch</th><th class="r">%</th><th>Lý do</th></tr></thead><tbody>` +
                vrSorted.map((r) => `
                    <tr>
                        <td><span class="bwms-pill ${r.huong === 'NHAP' ? 'in' : 'out'}">${r.huong === 'NHAP' ? 'Nhập lệch' : 'Xuất thiếu'}</span></td>
                        <td class="nw">${esc(r.maChungTu)}${r.maBienBanLienQuan ? `<br><span class="bwms-mut">${esc(r.maBienBanLienQuan)}</span>` : ''}</td>
                        <td class="nw">${dmy(r.ngayGhiNhan)}</td>
                        <td>${r.loaiCode === 'NL' ? 'Nguyên liệu' : 'Thành phẩm'}</td>
                        <td><b>${esc(r.tenMatHang)}</b><br><span class="bwms-mut">${esc(r.maLo || '')}</span></td>
                        <td class="r num">${fmt(r.soLuongKeHoach)}</td>
                        <td class="r num">${fmt(r.soLuongThucTe)}</td>
                        <td class="r num"><b>${fmt(r.soLuongChenhLech)}</b></td>
                        <td class="r num">${fmt(Math.abs(r.tyLeChenhLechPct || 0), 1)}%</td>
                        <td>${esc(r.lyDo || 'Không rõ lý do')}</td>
                    </tr>`).join('') + '</tbody>';
        } else {
            rowCount = docs.length;
            html = `<thead><tr><th>Chứng từ</th><th>Hướng</th><th>Thời điểm</th><th>Kho</th><th>Loại hàng</th><th>Mặt hàng / Lô</th><th>Đối tác</th><th class="r">Kế hoạch</th><th class="r">Thực tế</th><th>Người lập</th></tr></thead><tbody>` +
                docs.map((r) => `
                    <tr>
                        <td class="nw"><b>${esc(r.maChungTu)}</b></td>
                        <td><span class="bwms-pill ${r.huong === 'NHAP' ? 'in' : 'out'}">${r.huong === 'NHAP' ? 'Nhập' : 'Xuất'}</span></td>
                        <td class="nw">${dmy(r.ngayGiaoDich)} ${String(r.ngayGiaoDich || '').slice(11, 16)}</td>
                        <td>${esc(kShort(r.tenKho))}</td>
                        <td>${r.loaiCode === 'NL' ? 'Nguyên liệu' : 'Thành phẩm'}</td>
                        <td><b>${esc(r.tenMatHang)}</b><br><span class="bwms-mut">${esc(r.maLo || '')}</span></td>
                        <td>${esc(r.doiTac || 'Nhà cung cấp / phân xưởng')}</td>
                        <td class="r num">${fmt(r.soLuongKeHoach)}</td>
                        <td class="r num">${fmt(r.soLuongThucTe)}</td>
                        <td>${esc(r.nguoiLap || '')}</td>
                    </tr>`).join('') + '</tbody>';
        }
        const tableBody = rowCount ? html : '<tbody><tr><td class="bwms-empty">Không có dữ liệu phù hợp bộ lọc.</td></tr></tbody>';
        $('nxTbl').innerHTML = tableBody;
        const printTitles = { sum: 'Danh sách theo mặt hàng', var: 'Danh sách cần đối soát', led: 'Nhật ký chứng từ' };
        $('nxPrintListTitle').textContent = printTitles[state.sub] || 'Danh sách chi tiết';
        $('nxPrintListTable').innerHTML = `<div class="bwms-tw"><table class="bwms-tbl">${tableBody}</table></div>`;
        $('nxTblS').textContent = `${rowCount} dòng · ${dmy(f.tuNgay)} – ${dmy(f.denNgay)}`;
        $('nxExport').disabled = sums.length === 0 && docs.length === 0;
        $('nxPrintConditions').textContent = `Kho: ${f.tenKhoDangChon || 'Toàn nhà máy'} · Kỳ: ${dmy(f.tuNgay)} – ${dmy(f.denNgay)}`;
    }

    async function fetchAndRender() {
        const params = currentFilterParams();
        const err = $('nxErr');
        err.classList.remove('show');
        if (!params.tuNgay || !params.denNgay) {
            err.textContent = 'Vui lòng chọn đủ Từ ngày và Đến ngày.';
            err.classList.add('show');
            return;
        }
        if (params.tuNgay > params.denNgay) {
            err.textContent = 'Ngày bắt đầu không được lớn hơn ngày kết thúc.';
            err.classList.add('show');
            return;
        }
        const span = dn(params.denNgay) - dn(params.tuNgay) + 1;
        if (span > 365) {
            err.textContent = `Khoảng thời gian tối đa 365 ngày. Hiện đang chọn ${span} ngày.`;
            err.classList.add('show');
            return;
        }
        if (state.abortCtrl) state.abortCtrl.abort();
        state.abortCtrl = new AbortController();

        try {
            const qs = new URLSearchParams(params).toString();
            const res = await fetch(`index.php?page=vBaoCaoNhapXuat&action=filter&${qs}`, {
                headers: { Accept: 'application/json' },
                signal: state.abortCtrl.signal
            });
            const json = await res.json();
            if (!res.ok || !json.success) throw new Error(json.message || 'Không thể tải dữ liệu báo cáo.');
            render(json.data);
        } catch (ex) {
            if (ex.name === 'AbortError') return;
            err.textContent = ex.message || 'Lỗi kết nối khi tải dữ liệu báo cáo.';
            err.classList.add('show');
        }
    }

    // Event bindings
    document.querySelectorAll('#nxQuick button').forEach((b) => b.addEventListener('click', () => {
        setQuickRange(+b.dataset.d);
        fetchAndRender();
    }));

    ['nxKho', 'nxDir', 'nxFrom', 'nxTo'].forEach((id) => $(id).addEventListener('change', () => {
        if (id === 'nxFrom' || id === 'nxTo') syncQuickButtons();
        fetchAndRender();
    }));

    $('nxCmp').addEventListener('change', () => render(state.report));

    $('nxKw').addEventListener('input', () => {
        clearTimeout(state.fetchTimer);
        state.fetchTimer = setTimeout(fetchAndRender, 260);
    });

    $('nxReset').addEventListener('click', () => {
        $('nxKho').value = 'ALL';
        $('nxDir').value = 'ALL';
        $('nxKw').value = '';
        $('nxCmp').checked = true;
        setQuickRange(60);
        fetchAndRender();
    });

    document.querySelectorAll('#nxSub button').forEach((b) => b.addEventListener('click', () => {
        state.sub = b.dataset.t;
        render(state.report);
    }));

    $('nxExport').addEventListener('click', () => {
        const qs = new URLSearchParams(currentFilterParams()).toString();
        window.location.href = `index.php?page=vBaoCaoNhapXuat&action=exportExcel&${qs}`;
    });

    $('nxPrint').addEventListener('click', () => {
        const now = new Date();
        $('nxPrintAt').textContent = now.toLocaleString('vi-VN');
        $('nxPrintSignDate').textContent = `Ngày ${now.getDate()} tháng ${now.getMonth() + 1} năm ${now.getFullYear()}`;
        window.print();
    });

    $('nxChartModalClose').addEventListener('click', () => $('nxChartModal').close());
    $('nxChartModal').addEventListener('click', (event) => {
        if (event.target === $('nxChartModal')) $('nxChartModal').close();
    });

    window.addEventListener('resize', () => state.charts.forEach((c) => !c.isDisposed() && c.resize()));

    syncQuickButtons();
    render(initialReport);
})();
</script>
