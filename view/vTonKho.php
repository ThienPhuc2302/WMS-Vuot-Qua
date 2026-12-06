<?php
/**
 * =========================================================================
 * VIEW: vTonKho.php
 * Chức năng: Xem báo cáo tồn kho chi tiết & Cảnh báo FEFO (CN026)
 * Use Case: UC 2.2 - Xem báo cáo tồn kho
 * Kiến trúc: Pure MVC BiscuitWMS - 100% Real MySQL Data
 * =========================================================================
 */

$reportData = isset($reportData) && is_array($reportData) ? $reportData : [];
$filters    = $reportData['filters'] ?? [];
$dsKho      = $reportData['dsKho'] ?? [];
$perms      = $_SESSION['permissions'] ?? [];
$canViewNX  = !empty($perms['CN006']['xem']);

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
    --seq1: #cce3fd;
    --seq2: #84b9f3;
    --seq3: #338ced;
    --seq4: #1b64be;
    --seq5: #0e3d7e;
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
.bwms-dash h1 { text-wrap: balance; }
.bwms-dash h2, .bwms-dash h3, .bwms-dash h4 { margin: 0; text-wrap: balance; }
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
.bwms-f label, .bwms-f .lbl {
    font-size: 11px;
    font-weight: 600;
    color: var(--text-3);
    letter-spacing: .04em;
    text-transform: uppercase;
}
.bwms-f select, .bwms-f input[type="search"] {
    height: 34px;
    border: 1px solid var(--line-2);
    border-radius: 8px;
    background: var(--surface);
    padding: 0 10px;
    font-size: 13px;
    min-width: 0;
    width: 100%;
}
.bwms-f input[type="search"] { max-width: 100%; }
.bwms-seg {
    display: inline-flex;
    border: 1px solid var(--line-2);
    border-radius: 8px;
    overflow: hidden;
    height: 34px;
}
.bwms-seg button {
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
.bwms-seg button[aria-pressed="true"] { background: var(--in-soft); color: var(--in); }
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
.bwms-kpi .v small { font-size: 14px; font-weight: 500; color: var(--text-3); margin-left: 4px; letter-spacing: 0; }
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
.bwms-delta.up-bad { background: var(--crit-soft); color: var(--crit-text); }
.bwms-delta.down-good { background: var(--good-soft); color: var(--good-text); }
.bwms-dot {
    display: inline-block;
    width: 9px;
    height: 9px;
    border-radius: 50%;
    margin-right: 6px;
    vertical-align: baseline;
}

/* panels */
.bwms-grid2 {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}
@media (max-width: 920px) { .bwms-grid2 { grid-template-columns: minmax(0, 1fr); } }
.bwms-panel {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 16px;
    box-shadow: var(--shadow);
    min-width: 0;
}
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
.bwms-legend {
    display: flex;
    gap: 14px;
    font-size: 12.5px;
    color: var(--text-2);
    flex-wrap: wrap;
}
.bwms-empty { padding: 36px 8px; text-align: center; color: var(--text-3); font-size: 13px; }

/* hsd + capacity + dinh muc bullets */
.bwms-stack {
    display: flex;
    height: 14px;
    border-radius: 7px;
    overflow: hidden;
    gap: 2px;
    margin: 4px 0 8px;
    background: var(--surface-2);
}
.bwms-stack i { display: block; height: 100%; }
.bwms-hsdrow {
    display: grid;
    grid-template-columns: 155px 1fr 90px;
    gap: 10px;
    align-items: center;
    padding: 6px 0;
    font-size: 13px;
}
.bwms-hsdrow .tr {
    height: 10px;
    background: var(--surface-2);
    border-radius: 5px;
    overflow: hidden;
}
.bwms-hsdrow .tr i { display: block; height: 100%; border-radius: 0 5px 5px 0; }
.bwms-hsdrow .q { text-align: right; color: var(--text-2); font-size: 12.5px; }

.bwms-cap {
    display: grid;
    grid-template-columns: minmax(120px, 190px) 1fr 74px;
    gap: 10px;
    align-items: center;
    padding: 6px 0;
    font-size: 13px;
}
.bwms-cap .nm { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.bwms-track {
    position: relative;
    height: 12px;
    background: var(--surface-2);
    border-radius: 6px;
}
.bwms-track .fill {
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    border-radius: 6px 0 0 6px;
    min-width: 2px;
}
.bwms-track .mark {
    position: absolute;
    top: -4px;
    bottom: -4px;
    width: 2px;
    background: var(--text);
    opacity: .55;
}
.bwms-cap .p { text-align: right; font-weight: 600; }
.bwms-dmbox { max-height: 380px; overflow: auto; padding-right: 6px; }
@media (max-width: 560px) {
    .bwms-hsdrow { grid-template-columns: 115px 1fr 70px; }
    .bwms-cap { grid-template-columns: 105px 1fr 60px; }
}

/* shelf map */
.bwms-maps {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
    gap: 12px;
}
.bwms-kmap {
    border: 1px solid var(--line);
    border-radius: 10px;
    padding: 10px 12px;
    min-width: 0;
}
.bwms-kmap h4 { margin: 0 0 2px; font-size: 13px; font-weight: 700; }
.bwms-kmap .sub { font-size: 11.5px; color: var(--text-3); margin-bottom: 8px; }
.bwms-rowd { display: flex; align-items: center; gap: 8px; margin-top: 5px; }
.bwms-rowd .dn { width: 26px; font-size: 11px; color: var(--text-3); font-weight: 600; }
.bwms-cells { display: flex; flex-wrap: wrap; gap: 3px; }
.bwms-cell {
    width: 17px;
    height: 17px;
    border-radius: 4px;
    border: 1px solid var(--line);
    background: var(--surface-2);
    display: inline-block;
    cursor: default;
}
.bwms-cell.s1 { background: var(--seq1); border-color: transparent; }
.bwms-cell.s2 { background: var(--seq2); border-color: transparent; }
.bwms-cell.s3 { background: var(--seq3); border-color: transparent; }
.bwms-cell.s4 { background: var(--seq4); border-color: transparent; }
.bwms-cell.s5 { background: var(--seq5); border-color: transparent; }
.bwms-cell.lock {
    background: repeating-linear-gradient(45deg, var(--line-2) 0 2px, var(--surface) 2px 5px);
    border-color: var(--line-2);
}
.bwms-cell:hover { outline: 2px solid var(--text); outline-offset: 1px; }
.bwms-ramp {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    color: var(--text-2);
    flex-wrap: wrap;
}
.bwms-ramp .bwms-cell { width: 14px; height: 14px; }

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
.bwms-tbl tr.red td { background: var(--crit-soft); }
.bwms-tbl tr.yel td { background: var(--warn-soft); }
.bwms-tbl td.r, .bwms-tbl th.r { text-align: right; }
.bwms-tbl td.nw { white-space: nowrap; }
.bwms-mut { color: var(--text-3); font-size: 12px; }
.bwms-detail-chart { width: 100%; min-height: 260px; }
.bwms-unit-chart + .bwms-unit-chart { margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--line); }
.bwms-unit-chart h4 { margin: 0 0 6px; font-size: 13px; font-weight: 700; }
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
.bwms-modal-head { display: flex; justify-content: space-between; gap: 16px; padding: 16px 18px 12px; border-bottom: 1px solid var(--line); }
.bwms-modal-head h2 { font-size: 17px; font-weight: 700; }
.bwms-modal-head p { margin: 3px 0 0; color: var(--text-3); font-size: 12.5px; }
.bwms-modal-close { width: 34px; height: 34px; border: 1px solid var(--line-2); border-radius: 8px; background: var(--surface); color: var(--text-2); cursor: pointer; }
.bwms-modal-content { overflow: auto; max-height: calc(82vh - 76px); padding: 14px 18px 18px; }
.bwms-modal-content .bwms-tw { max-height: none; }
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
.bwms-pill.crit { background: var(--crit-soft); color: var(--crit-text); }
.bwms-pill.warn { background: var(--warn-soft); color: var(--warn-text); }
.bwms-pill.good { background: var(--good-soft); color: var(--good-text); }
.bwms-pill.neu { background: var(--surface-2); color: var(--text-2); }

/* floating tooltip */
#bwmsTip {
    position: fixed;
    z-index: 70;
    pointer-events: none;
    background: #ffffff;
    color: #16202c;
    border: 1px solid #cfd7e1;
    border-radius: 8px;
    padding: 8px 10px;
    font-family: 'Be Vietnam Pro', system-ui, sans-serif;
    font-size: 12.5px;
    line-height: 1.45;
    max-width: 280px;
    box-shadow: 0 6px 20px rgba(0, 0, 0, .18);
    display: none;
}
#bwmsTip b { font-weight: 600; }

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
    body > header, #leftSidebar, #sidebarBackdrop, footer, #printModal, #toastContainer,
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
    #tkDash > :not(.bwms-print-only) { display: none !important; }
    #tkDash > .bwms-print-only { display: block !important; }
    #bwmsTip { display: none !important; }
    .bwms-print-only { display: block !important; }
    .bwms-tw, .bwms-dmbox { max-height: none !important; overflow: visible !important; border: none !important; }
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

<div id="tkDash" class="bwms-dash">

    <!-- HEADER IN ẤN A4 -->
    <div class="bwms-print-only" style="border-bottom: 2px solid #16202c; padding-bottom: 10px; margin-bottom: 10px;">
        <div style="display:flex; justify-content:space-between; align-items:flex-start;">
            <div>
                <strong style="font-size:12px;">CÔNG TY CỔ PHẦN BÁNH QUY VƯỢT QUA</strong><br>
                <span style="font-size:11px;">Nhà máy sản xuất bánh quy — Bộ phận Quản lý Kho vận (BiscuitWMS)</span>
            </div>
            <div style="text-align:right; font-size:11px;">
                <strong>BÁO CÁO TỒN KHO &amp; CẢNH BÁO FEFO</strong><br>
                Thời điểm in: <span id="tkPrintAt"></span>
            </div>
        </div>
        <div style="text-align:center; margin-top:8px;">
            <h1 style="margin:0; font-size:16px; text-transform:uppercase;">BÁO CÁO TỒN KHO CHI TIẾT</h1>
            <p id="tkPrintConditions" style="font-size:11px; margin:4px 0 0;"></p>
        </div>
    </div>

    <!-- HEADER -->
    <header class="bwms-no-print flex flex-wrap items-end justify-between gap-4">
        <div>
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
                <span>Báo cáo &amp; Thống kê</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <span class="font-semibold text-slate-800">Xem báo cáo tồn kho</span>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Báo cáo tồn kho</h1>
            <p class="mt-1 text-xs text-slate-500">Nắm nhanh lượng hàng khả dụng, cảnh báo định mức, sức chứa kệ và các lô ưu tiên FEFO.</p>
        </div>
        <div class="flex gap-2">
            <button type="button" id="tkPrint" class="rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-medium text-slate-700 transition-colors hover:bg-slate-50 sm:text-sm">
                <i class="fa-solid fa-print mr-1.5 text-slate-500"></i>In báo cáo
            </button>
            <button type="button" id="tkExport" style="color:#ffffff" class="rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold !text-white shadow-sm transition-colors hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-300 sm:text-sm cursor-pointer">
                <i class="fa-solid fa-file-excel mr-1.5 !text-white"></i>Xuất Excel
            </button>
        </div>
    </header>

    <!-- FILTERS -->
    <form class="bwms-filters bwms-no-print" id="tkForm" onsubmit="return false">
        <div class="bwms-f wide">
            <label for="tkKho">Kho</label>
            <select id="tkKho" name="maKho">
                <option value="ALL" <?= ($filters['maKho'] ?? 'ALL') === 'ALL' ? 'selected' : '' ?>>Toàn nhà máy</option>
                <?php foreach ($dsKho as $kho): ?>
                    <option value="<?= $e($kho['maKho'] ?? '') ?>" <?= ($filters['maKho'] ?? 'ALL') === ($kho['maKho'] ?? '') ? 'selected' : '' ?>>
                        <?= $e(($kho['tenKho'] ?? '') . ' (' . ($kho['loaiKho'] ?? '') . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="bwms-f">
            <label for="tkHsd">Hạn sử dụng</label>
            <select id="tkHsd" name="trangThaiHSD">
                <option value="ALL" <?= ($filters['trangThaiHSD'] ?? 'ALL') === 'ALL' ? 'selected' : '' ?>>Tất cả</option>
                <option value="QUA_HAN" <?= ($filters['trangThaiHSD'] ?? 'ALL') === 'QUA_HAN' ? 'selected' : '' ?>>Quá hạn (&le; 0 ngày)</option>
                <option value="KHAN_CAP" <?= ($filters['trangThaiHSD'] ?? 'ALL') === 'KHAN_CAP' ? 'selected' : '' ?>>Khẩn cấp (&lt; 15 ngày)</option>
                <option value="CAN_HAN" <?= ($filters['trangThaiHSD'] ?? 'ALL') === 'CAN_HAN' ? 'selected' : '' ?>>Cận hạn (15–30 ngày)</option>
                <option value="AN_TOAN" <?= ($filters['trangThaiHSD'] ?? 'ALL') === 'AN_TOAN' ? 'selected' : '' ?>>An toàn (&gt; 30 ngày)</option>
            </select>
        </div>

        <div class="bwms-f">
            <label for="tkTt">Trạng thái tồn</label>
            <select id="tkTt" name="trangThaiTon">
                <option value="ALL" <?= ($filters['trangThaiTon'] ?? 'ALL') === 'ALL' ? 'selected' : '' ?>>Tất cả</option>
                <option value="KHA_DUNG" <?= ($filters['trangThaiTon'] ?? 'ALL') === 'KHA_DUNG' ? 'selected' : '' ?>>Khả dụng</option>
                <option value="DANG_GIU" <?= ($filters['trangThaiTon'] ?? 'ALL') === 'DANG_GIU' ? 'selected' : '' ?>>Đang giữ</option>
                <option value="CHO_HUY" <?= ($filters['trangThaiTon'] ?? 'ALL') === 'CHO_HUY' ? 'selected' : '' ?>>Chờ hủy</option>
            </select>
        </div>

        <div class="bwms-f wide">
            <label for="tkKw">Tìm lô / mặt hàng / vị trí</label>
            <input type="search" id="tkKw" name="keyword" value="<?= $e($filters['keyword'] ?? '') ?>" placeholder="Mã lô, tên hàng, ô kệ...">
        </div>

        <label class="bwms-chk">
            <input type="checkbox" id="tkDm" name="chiDuoiDinhMuc" value="1" <?= !empty($filters['chiDuoiDinhMuc']) ? 'checked' : '' ?>> Chỉ dưới định mức
        </label>

        <button type="button" class="bwms-btn" id="tkReset">Đặt lại</button>
        <div class="bwms-err" id="tkErr" role="alert"></div>
    </form>

    <!-- NARRATIVE -->
    <div class="bwms-story">
        <h2 class="flex items-center gap-1.5"><i class="fa-solid fa-circle-exclamation text-amber-600"></i><span>Điểm cần chú ý hôm nay</span></h2>
        <ul id="tkStory"></ul>
    </div>

    <!-- KPIS -->
    <div class="bwms-kpis" id="tkKpis"></div>

    <!-- SỨC KHỎE HSD & CÔNG SUẤT TỪNG KHO -->
    <div class="bwms-grid2">
        <div class="bwms-panel">
            <div class="bwms-ph">
                <div>
                    <h3>Sức khỏe hạn sử dụng</h3>
                    <p>Số lô-vị trí theo mức cảnh báo FEFO</p>
                </div>
            </div>
            <div id="tkHsdBox"></div>
        </div>
        <div class="bwms-panel">
            <div class="bwms-ph">
                <div>
                    <h3>Công suất từng kho</h3>
                    <p>Sức chứa hiện tại / tối đa · vạch đen là ngưỡng 90%</p>
                </div>
            </div>
            <div id="tkCap"></div>
        </div>
    </div>

    <!-- TỒN KHẢ DỤNG SO VỚI ĐỊNH MỨC TỐI THIỂU -->
    <div class="bwms-panel">
        <div class="bwms-ph">
            <div>
                <h3>Tồn khả dụng so với định mức tối thiểu</h3>
                <p>Vạch đen là 100% định mức. Mặt hàng dưới định mức cần lập yêu cầu nhập</p>
            </div>
            <div class="bwms-legend">
                <span><i class="bwms-dot" style="background:var(--crit)"></i>Dưới định mức</span>
                <span><i class="bwms-dot" style="background:var(--in)"></i>Đủ định mức</span>
            </div>
        </div>
        <div id="tkDmBox" class="bwms-dmbox"></div>
    </div>

    <!-- BẢN ĐỒ Ô KỆ -->
    <div class="bwms-panel">
        <div class="bwms-ph">
            <div>
                <h3>Bản đồ ô kệ</h3>
                <p>Mỗi ô là một vị trí kệ, tô theo mức sử dụng (tồn / sức chứa)</p>
            </div>
            <div class="bwms-ramp">
                <span>Trống</span>
                <span class="bwms-cell"></span>
                <span class="bwms-cell s1"></span>
                <span class="bwms-cell s2"></span>
                <span class="bwms-cell s3"></span>
                <span class="bwms-cell s4"></span>
                <span class="bwms-cell s5"></span>
                <span>Đầy</span>
                <span class="bwms-cell lock"></span>
                <span>Khóa / Bảo trì</span>
            </div>
        </div>
        <div class="bwms-maps" id="tkMaps"></div>
    </div>

    <!-- PHÂN TÍCH CHI TIẾT TỒN KHO -->
    <div class="bwms-panel">
        <div class="bwms-ph">
            <div>
                <h3>Phân tích chi tiết tồn kho</h3>
                <p id="tkTblS"></p>
            </div>
            <div class="bwms-subtabs bwms-no-print" id="tkSub">
                <button type="button" aria-pressed="true" data-t="lot">Theo lô</button>
                <button type="button" aria-pressed="false" data-t="item">Theo mặt hàng</button>
            </div>
        </div>
        <div class="bwms-units" id="tkUnits"></div>
        <div id="tkDetailChart"></div>
    </div>

    <div class="bwms-print-only" id="tkPrintList">
        <h2 id="tkPrintListTitle" style="font-size:14px; margin:0 0 8px;"></h2>
        <div id="tkPrintListTable"></div>
    </div>

    <dialog class="bwms-modal" id="tkChartModal" aria-labelledby="tkChartModalTitle">
        <div class="bwms-modal-head">
            <div>
                <h2 id="tkChartModalTitle">Chi tiết tồn kho</h2>
                <p id="tkChartModalSubtitle"></p>
            </div>
            <button type="button" class="bwms-modal-close" id="tkChartModalClose" aria-label="Đóng">×</button>
        </div>
        <div class="bwms-modal-content" id="tkChartModalContent"></div>
    </dialog>

    <!-- CHỮ KÝ KHI IN -->
    <div class="bwms-print-only" style="margin-top:24px;">
        <div style="text-align:right; font-style:italic; font-size:11px; margin-bottom:8px;" id="tkPrintSignatureDate"></div>
        <div style="display:grid; grid-template-columns:repeat(3,1fr); text-align:center; font-size:11px;">
            <div><strong>Người lập báo cáo</strong><br><em>(Ký, họ tên)</em><div style="height:55px;"></div></div>
            <div><strong>Thủ kho</strong><br><em>(Ký, họ tên)</em><div style="height:55px;"></div></div>
            <div><strong>Quản lý kho / Ban GĐ</strong><br><em>(Ký, đóng dấu)</em><div style="height:55px;"></div></div>
        </div>
    </div>
</div>

<div id="bwmsTip"></div>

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
    const kShort = (name) => String(name || '')
        .replace('Kho Nguyên Liệu', 'NVL')
        .replace('Kho Thành Phẩm', 'TP')
        .replace('Kho Hàng Lỗi & Cách Ly', 'Hàng lỗi');

    const CAT = {
        QUA_HAN: ['Quá hạn', 'crit', 'var(--crit)'],
        KHAN_CAP: ['Khẩn cấp', 'warn', 'var(--serious)'],
        CAN_HAN: ['Cận hạn', 'warn', 'var(--warn)'],
        AN_TOAN: ['An toàn', 'good', 'var(--good)']
    };
    const CATTXT = {
        QUA_HAN: 'Quá hạn (≤ 0 ngày)',
        KHAN_CAP: 'Khẩn cấp (< 15 ngày)',
        CAN_HAN: 'Cận hạn (15–30 ngày)',
        AN_TOAN: 'An toàn (> 30 ngày)'
    };
    const ICON = { QUA_HAN: '✕', KHAN_CAP: '!', CAN_HAN: '!', AN_TOAN: '✓' };

    const state = {
        report: initialReport,
        sub: 'lot',
        fetchTimer: null,
        abortCtrl: null,
        charts: []
    };

    // Floating Tooltip
    const tip = $('bwmsTip');
    document.addEventListener('mousemove', (e) => {
        const t = e.target.closest('#tkDash [data-tip]');
        if (!t) {
            tip.style.display = 'none';
            return;
        }
        tip.innerHTML = t.dataset.tip;
        tip.style.display = 'block';
        const w = tip.offsetWidth;
        const h = tip.offsetHeight;
        tip.style.left = Math.min(e.clientX + 14, window.innerWidth - w - 8) + 'px';
        tip.style.top = Math.min(e.clientY + 14, window.innerHeight - h - 8) + 'px';
    });
    document.addEventListener('mouseleave', () => { tip.style.display = 'none'; });

    function currentFilterParams() {
        return {
            maKho: $('tkKho').value || 'ALL',
            trangThaiHSD: $('tkHsd').value || 'ALL',
            trangThaiTon: $('tkTt').value || 'ALL',
            keyword: $('tkKw').value.trim(),
            chiDuoiDinhMuc: $('tkDm').checked ? '1' : '0'
        };
    }

    function catOf(days) {
        const d = Number(days);
        if (d <= 0) return 'QUA_HAN';
        if (d < 15) return 'KHAN_CAP';
        if (d <= 30) return 'CAN_HAN';
        return 'AN_TOAN';
    }

    function colorVar(name) {
        return getComputedStyle($('tkDash')).getPropertyValue(name).trim();
    }

    function disposeDetailCharts() {
        state.charts.forEach((chart) => {
            if (!chart.isDisposed()) chart.dispose();
        });
        state.charts = [];
    }

    function showDetailChartEmpty(message) {
        disposeDetailCharts();
        $('tkDetailChart').innerHTML = `<div class="bwms-empty">${esc(message)}</div>`;
    }

    function createDetailChart(element, options, onClick) {
        const chart = window.echarts.init(element);
        chart.setOption(options);
        chart.on('click', (params) => {
            if (params.componentType === 'series' && params.seriesType === 'bar' && params.dataIndex !== undefined) {
                onClick(params);
            }
        });
        state.charts.push(chart);
    }

    function stockTableHtml(rows, mode) {
        if (mode === 'lot') {
            return `<div class="bwms-tw"><table class="bwms-tbl">
                <thead><tr><th>Lô</th><th>Mặt hàng</th><th>Kho · vị trí</th><th class="r">Tồn</th><th class="r">Đang giữ</th><th class="r">Khả dụng</th><th>HSD</th><th>Cảnh báo</th><th>Trạng thái</th></tr></thead>
                <tbody>${rows.map((l) => {
                    const days = Number(l.soNgayConLai);
                    const cKey = catOf(days);
                    const c = CAT[cKey];
                    const hl = l.rowHighlight === 'RED' ? 'red' : l.rowHighlight === 'YELLOW' ? 'yel' : '';
                    return `<tr class="${hl}">
                        <td class="nw"><b>${esc(l.maLo)}</b></td>
                        <td><b>${esc(l.tenMatHang)}</b><br><span class="bwms-mut">${esc(l.maMatHang)}${l.duoiDinhMuc ? ' · dưới định mức' : ''}</span></td>
                        <td>${esc(kShort(l.tenKho))}<br><span class="bwms-mut">${esc(l.maViTri)}</span></td>
                        <td class="r num">${fmt(l.slTon)}</td>
                        <td class="r num">${fmt(l.soLuongTamGiu)}</td>
                        <td class="r num"><b>${fmt(l.slKhaDung)}</b></td>
                        <td class="nw">${dmy(l.hanSuDung)}<br><span class="bwms-mut">${days <= 0 ? 'đã quá ' + Math.abs(days) + ' ngày' : 'còn ' + days + ' ngày'}</span></td>
                        <td><span class="bwms-pill ${c[1]}">${ICON[cKey]} ${c[0]}</span></td>
                        <td>${esc(l.trangThaiTonKho)}</td>
                    </tr>`;
                }).join('')}</tbody>
            </table></div>`;
        }

        return `<div class="bwms-tw"><table class="bwms-tbl">
            <thead><tr><th>Mặt hàng</th><th>Loại</th><th>Kho</th><th class="r">Số lô</th><th class="r">Tồn</th><th class="r">Khả dụng</th><th class="r">Định mức</th><th class="r">% định mức</th><th>HSD sớm nhất</th></tr></thead>
            <tbody>${rows.map((i) => `
                <tr class="${i.duoiDinhMuc ? 'red' : ''}">
                    <td><b>${esc(i.tenMatHang)}</b><br><span class="bwms-mut">${esc(i.maMatHang)} · ${esc(i.donViTinh)}</span></td>
                    <td>${esc(i.loaiMatHang)}</td>
                    <td>${esc(i.danhSachKhoText || 'Chưa có tồn')}</td>
                    <td class="r num">${i.soLo}</td>
                    <td class="r num">${fmt(i.tongTon)}</td>
                    <td class="r num"><b>${fmt(i.tongKhaDung)}</b></td>
                    <td class="r num">${i.dinhMucToiThieu ? fmt(i.dinhMucToiThieu) : '—'}</td>
                    <td class="r num">${i.tyLeDinhMucPct === null || i.tyLeDinhMucPct === undefined ? '—' : (i.duoiDinhMuc ? '▼ ' : '') + fmt(i.tyLeDinhMucPct, 0) + '%'}</td>
                    <td class="nw">${i.minDaysLeft === null || i.minDaysLeft === undefined ? '—' : (i.minDaysLeft <= 0 ? 'quá hạn ' + Math.abs(i.minDaysLeft) + ' ngày' : 'còn ' + i.minDaysLeft + ' ngày')}</td>
                </tr>`).join('')}</tbody>
        </table></div>`;
    }

    function openStockDetail(title, subtitle, rows, mode) {
        $('tkChartModalTitle').textContent = title;
        $('tkChartModalSubtitle').textContent = subtitle;
        $('tkChartModalContent').innerHTML = rows.length
            ? stockTableHtml(rows, mode)
            : '<div class="bwms-empty">Không có dữ liệu phù hợp.</div>';
        const dialog = $('tkChartModal');
        if (!dialog.open) dialog.showModal();
    }

    function renderDetailCharts(lots, items) {
        disposeDetailCharts();
        const container = $('tkDetailChart');
        const rows = state.sub === 'lot'
            ? [...lots].sort((a, b) => Number(a.soNgayConLai) - Number(b.soNgayConLai))
            : items;
        const mode = state.sub === 'lot' ? 'lot' : 'item';
        $('tkPrintListTitle').textContent = state.sub === 'lot' ? 'Danh sách tồn kho theo lô' : 'Danh sách tồn kho theo mặt hàng';
        $('tkPrintListTable').innerHTML = rows.length
            ? stockTableHtml(rows, mode)
            : '<div class="bwms-empty">Không có dữ liệu phù hợp bộ lọc.</div>';
        if (typeof window.echarts === 'undefined') {
            showDetailChartEmpty('Không tải được thư viện biểu đồ. Vui lòng tải lại trang.');
            return;
        }

        if (state.sub === 'lot') {
            $('tkTblS').textContent = `${rows.length} lô · Sắp xếp theo FEFO · Nhấp thanh để mở chi tiết`;
            if (!rows.length) {
                showDetailChartEmpty('Không có lô phù hợp bộ lọc.');
                return;
            }
            const chartId = 'tkLotChart';
            const zoomEnd = Math.min(100, (12 / rows.length) * 100);
            container.innerHTML = `<div class="bwms-detail-chart" id="${chartId}" style="height:${Math.max(300, Math.min(620, rows.length * 34 + 70))}px"></div>`;
            const chartEl = $(chartId);
            const axisText = colorVar('--text-2');
            const axisLine = colorVar('--line');
            const tt = {
                backgroundColor: colorVar('--surface'),
                borderColor: colorVar('--line-2'),
                textStyle: { color: colorVar('--text'), fontFamily: colorVar('--font'), fontSize: 12.5 }
            };
            createDetailChart(chartEl, {
                grid: { left: 8, right: rows.length > 12 ? 76 : 28, top: 12, bottom: 30, containLabel: true },
                tooltip: {
                    trigger: 'item', ...tt,
                    formatter: (p) => {
                        const row = rows[p.dataIndex];
                        const days = Number(row.soNgayConLai);
                        return `<b>${esc(row.tenMatHang)}</b> · ${esc(row.maLo)}<br>` +
                            `${CAT[catOf(days)][0]} · ${days <= 0 ? 'quá ' + Math.abs(days) + ' ngày' : 'còn ' + days + ' ngày'}<br>` +
                            `HSD: ${dmy(row.hanSuDung)}<br>${esc(kShort(row.tenKho))} · ${esc(row.maViTri)}<br>` +
                            `Khả dụng: <b>${fmt(row.slKhaDung)} ${esc(row.donViTinh)}</b>`;
                    }
                },
                xAxis: {
                    type: 'value', name: 'Số ngày đến HSD', nameLocation: 'middle', nameGap: 26,
                    axisLabel: { color: axisText }, splitLine: { lineStyle: { color: axisLine } }
                },
                yAxis: {
                    type: 'category', inverse: true, data: rows.map((r) => `${r.maLo} · ${r.tenMatHang}`),
                    axisLabel: { color: axisText, width: 220, overflow: 'truncate' }, axisTick: { show: false }
                },
                dataZoom: rows.length > 12 ? [
                    { type: 'inside', yAxisIndex: 0, start: 0, end: zoomEnd },
                    { type: 'slider', yAxisIndex: 0, width: 12, right: 8, start: 0, end: zoomEnd }
                ] : [],
                series: [{
                    type: 'bar', barMaxWidth: 18,
                    data: rows.map((r) => {
                        const key = catOf(r.soNgayConLai);
                        return { value: Number(r.soNgayConLai), itemStyle: { color: colorVar(CAT[key][2].replace('var(', '').replace(')', '')), borderRadius: [0, 4, 4, 0] } };
                    }),
                    markLine: {
                        silent: true, symbol: 'none',
                        lineStyle: { color: axisText, type: 'dashed' },
                        data: [{ xAxis: 0, name: 'Quá hạn' }, { xAxis: 15, name: 'Khẩn cấp' }, { xAxis: 30, name: 'Cận hạn' }]
                    }
                }]
            }, (p) => {
                const row = rows[p.dataIndex];
                openStockDetail(`Lô ${row.maLo}`, `${row.tenMatHang} · ${row.tenKho} · ${row.maViTri}`, [row], 'lot');
            });
            return;
        }

        $('tkTblS').textContent = `${items.length} mặt hàng · Lượng tồn tách theo đơn vị · Nhấp thanh để mở chi tiết`;
        if (!items.length) {
            showDetailChartEmpty('Không có mặt hàng phù hợp bộ lọc.');
            return;
        }
        const groups = new Map();
        items.forEach((item) => {
            const unit = item.donViTinh || 'Không rõ ĐVT';
            if (!groups.has(unit)) groups.set(unit, []);
            groups.get(unit).push(item);
        });
        container.innerHTML = [...groups.entries()].map(([unit, rows], index) => `
            <section class="bwms-unit-chart">
                <h4>Đơn vị: ${esc(unit)} · ${rows.length} mặt hàng</h4>
                <div class="bwms-detail-chart" id="tkItemChart${index}" style="height:${Math.max(260, Math.min(560, rows.length * 34 + 80))}px"></div>
            </section>`).join('');

        [...groups.entries()].forEach(([unit, groupRows], index) => {
            const rows = [...groupRows].sort((a, b) => Number(b.tongKhaDung || 0) - Number(a.tongKhaDung || 0));
            const axisText = colorVar('--text-2');
            const axisLine = colorVar('--line');
            const zoomEnd = Math.min(100, (12 / rows.length) * 100);
            createDetailChart($(`tkItemChart${index}`), {
                grid: { left: 8, right: rows.length > 12 ? 74 : 32, top: 34, bottom: 24, containLabel: true },
                legend: { top: 0, right: 8, data: ['Đang giữ', 'Khả dụng'], textStyle: { color: axisText } },
                tooltip: {
                    trigger: 'axis', axisPointer: { type: 'shadow' }, ...{
                        backgroundColor: colorVar('--surface'),
                        borderColor: colorVar('--line-2'),
                        textStyle: { color: colorVar('--text'), fontFamily: colorVar('--font'), fontSize: 12.5 }
                    },
                    formatter: (params) => {
                        const item = rows[params[0].dataIndex];
                        return `<b>${esc(item.tenMatHang)}</b> (${esc(item.maMatHang)})<br>` +
                            `Đang giữ: ${fmt(item.tongTamGiu)} ${esc(unit)}<br>` +
                            `Khả dụng: ${fmt(item.tongKhaDung)} ${esc(unit)}<br>` +
                            `Tồn tổng: <b>${fmt(item.tongTon)} ${esc(unit)}</b><br>` +
                            `Định mức: ${item.dinhMucToiThieu ? fmt(item.dinhMucToiThieu) + ' ' + esc(unit) : 'Chưa thiết lập'}`;
                    }
                },
                xAxis: { type: 'value', min: 0, axisLabel: { color: axisText }, splitLine: { lineStyle: { color: axisLine } } },
                yAxis: {
                    type: 'category', inverse: true, data: rows.map((r) => r.tenMatHang),
                    axisLabel: { color: axisText, width: 210, overflow: 'truncate' }, axisTick: { show: false }
                },
                dataZoom: rows.length > 12 ? [
                    { type: 'inside', yAxisIndex: 0, start: 0, end: zoomEnd },
                    { type: 'slider', yAxisIndex: 0, width: 12, right: 8, start: 0, end: zoomEnd }
                ] : [],
                series: [
                    { name: 'Đang giữ', type: 'bar', stack: 'ton', data: rows.map((r) => Number(r.tongTamGiu || 0)), itemStyle: { color: colorVar('--warn'), borderRadius: [0, 0, 0, 0] }, barMaxWidth: 20 },
                    { name: 'Khả dụng', type: 'bar', stack: 'ton', data: rows.map((r) => Number(r.tongKhaDung || 0)), itemStyle: { color: colorVar('--good'), borderRadius: [0, 4, 4, 0] }, barMaxWidth: 20 }
                ]
            }, (p) => {
                const item = rows[p.dataIndex];
                openStockDetail(`Mặt hàng · ${item.tenMatHang}`, `${item.maMatHang} · ${item.danhSachKhoText || 'Chưa có tồn'}`, [item], 'item');
            });
        });
    }

    function render(report) {
        state.report = report || {};
        const f = report.filters || {};
        const kpis = report.kpis || {};
        const tkKpi = kpis.tonKho || {};
        const hsdKpi = kpis.sucKhoeHSD || {};
        const csKpi = kpis.congSuatKho || {};

        const lots = report.detailLots || [];
        const items = report.itemSummaryRows || [];
        const shelves = report.shelfRows || [];
        const units = report.unitSummary || [];
        const dsKhoAll = report.dsKho || [];
        const dsK = dsKhoAll.filter((k) => (f.maKho || 'ALL') === 'ALL' || k.maKho === f.maKho);

        // Count & volume per HSD bucket
        const cnt = { QUA_HAN: 0, KHAN_CAP: 0, CAN_HAN: 0, AN_TOAN: 0 };
        const qty = { QUA_HAN: 0, KHAN_CAP: 0, CAN_HAN: 0, AN_TOAN: 0 };
        lots.forEach((l) => {
            const c = catOf(l.soNgayConLai);
            cnt[c]++;
            qty[c] += Number(l.slTon || 0);
        });

        const belowItems = items.filter((i) => i.duoiDinhMuc);
        const minItems = items.filter((i) => Number(i.dinhMucToiThieu || 0) > 0);
        const risky = cnt.QUA_HAN + cnt.KHAN_CAP;
        const khoSetSize = new Set(lots.map((l) => l.maKho)).size;
        const occ = shelves.filter((s) => s.trangThaiSuDung !== 'Trống').length;
        const full = shelves.filter((s) => s.trangThaiSuDung === 'Đầy').length;

        // KPIs
        $('tkKpis').innerHTML = [
            [
                'Lô đang tồn',
                fmt(tkKpi.soLoDuyNhat, 0),
                `${fmt(lots.length, 0)} dòng lô-vị trí trên ${khoSetSize} kho`,
                `<span class="bwms-delta">${fmt(tkKpi.tongTamGiu || 0)} đang giữ cho lệnh xuất</span>`,
                'var(--in)'
            ],
            [
                'Lô an toàn HSD',
                fmt(hsdKpi.tyLeAnToan || 0, 0) + '<small>%</small>',
                `${cnt.AN_TOAN}/${lots.length} dòng còn hạn trên 30 ngày`,
                risky ? `<span class="bwms-delta up-bad">${risky} dòng quá hạn / khẩn cấp</span>`
                      : '<span class="bwms-delta down-good">Không có lô quá hạn hay khẩn cấp</span>',
                'var(--good)'
            ],
            [
                'Mặt hàng dưới định mức',
                fmt(belowItems.length, 0),
                `trên ${minItems.length} mặt hàng có định mức`,
                belowItems.length ? '<span class="bwms-delta up-bad">Cần lập yêu cầu nhập</span>'
                                  : '<span class="bwms-delta down-good">Đủ định mức</span>',
                'var(--crit)'
            ],
            [
                'Công suất kho',
                fmt(csKpi.tyLeLapDay || 0, 1) + '<small>%</small>',
                `${fmt(csKpi.sucChuaHienTai || 0, 0)} / ${fmt(csKpi.sucChuaToiDa || 0, 0)} sức chứa`,
                `<span class="bwms-delta">${occ}/${shelves.length} ô kệ có hàng · ${full} ô đầy</span>`,
                'var(--out)'
            ]
        ].map((k) => `
            <div class="bwms-kpi">
                <span class="k"><i class="bwms-dot" style="background:${k[4]}"></i>${k[0]}</span>
                <span class="v num">${k[1]}</span>
                <span class="s">${k[2]}</span>
                ${k[3]}
            </div>`).join('');

        // Story
        const expLots = lots.filter((l) => Number(l.soNgayConLai) <= 0);
        const nearLots = lots.filter((l) => Number(l.soNgayConLai) > 0 && Number(l.soNgayConLai) <= 30);
        const story = [];
        story.push(expLots.length
            ? `<b>${expLots.length} lô quá hạn</b> vẫn còn tồn trên kệ: ${expLots.slice(0, 3).map((l) => `${esc(l.tenMatHang)} (${esc(l.maLo)}, ${fmt(l.slTon)})`).join('; ')}${expLots.length > 3 ? '…' : ''}. Cần lập đề nghị tiêu hủy.`
            : 'Không có lô quá hạn còn tồn.');
        if (nearLots.length) {
            story.push(`<b>${nearLots.length} lô</b> sắp hết hạn trong 30 ngày, sớm nhất là <b>${esc(nearLots[0].tenMatHang)}</b> (còn ${nearLots[0].soNgayConLai} ngày).`);
        }
        if (belowItems.length) {
            const worstBelow = [...belowItems].sort((a, b) => (a.tyLeDinhMucPct || 0) - (b.tyLeDinhMucPct || 0));
            story.push(`<b>${belowItems.length} mặt hàng dưới định mức</b>: ${worstBelow.slice(0, 3).map((i) => `${esc(i.tenMatHang)} (${fmt(i.tongKhaDung)}/${fmt(i.dinhMucToiThieu)} ${esc(i.donViTinh)})`).join('; ')}${belowItems.length > 3 ? '…' : ''}.`);
        }
        const hotKho = dsK.filter((k) => Number(k.sucChuaToiDa) > 0)
            .sort((a, b) => (b.sucChuaHienTai / b.sucChuaToiDa) - (a.sucChuaHienTai / a.sucChuaToiDa))[0];
        if (hotKho && dsK.length > 1) {
            const hp = (Number(hotKho.sucChuaHienTai) / Number(hotKho.sucChuaToiDa)) * 100;
            story.push(`Kho lấp đầy cao nhất: <b>${esc(hotKho.tenKho)}</b> ${fmt(hp, 0)}% sức chứa${hp >= 90 ? ' (vượt ngưỡng 90%)' : ', chưa chạm ngưỡng 90%'}.`);
        }
        $('tkStory').innerHTML = story.map((x) => `<li>${x}</li>`).join('');

        // HSD Health Box (Biểu đồ tròn Donut FEFO cỡ lớn + lưới 2x2 cân đối chiều cao card)
        const tot = lots.length;
        const r = 82;
        const circ = 2 * Math.PI * r;
        let offset = 0;
        const cats = ['QUA_HAN', 'KHAN_CAP', 'CAN_HAN', 'AN_TOAN'];
        const slices = tot > 0
            ? cats.map((c) => {
                const val = cnt[c] || 0;
                if (!val) return '';
                const pct = (val / tot) * 100;
                const dash = (val / tot) * circ;
                const seg = `<circle cx="110" cy="110" r="${r}" fill="transparent" stroke="${CAT[c][2]}" stroke-width="32" stroke-dasharray="${dash.toFixed(2)} ${circ.toFixed(2)}" stroke-dashoffset="${(-offset).toFixed(2)}" data-tip="<b>${CATTXT[c]}</b><br>${val} dòng (${fmt(pct, 1)}%)<br>${fmt(qty[c])} đơn vị tồn" style="cursor:pointer;transition:opacity .15s" onmouseover="this.style.opacity=0.82" onmouseout="this.style.opacity=1" />`;
                offset += dash;
                return seg;
            }).join('')
            : `<circle cx="110" cy="110" r="${r}" fill="transparent" stroke="#e2e8f0" stroke-width="32" />`;

        $('tkHsdBox').innerHTML = `
            <div class="flex flex-col items-center justify-between gap-5 py-3">
                <div class="relative shrink-0" style="width:220px;height:220px;">
                    <svg viewBox="0 0 220 220" class="w-full h-full -rotate-90">
                        <circle cx="110" cy="110" r="${r}" fill="transparent" stroke="#f1f5f9" stroke-width="32" />
                        ${slices}
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                        <span class="text-3xl font-extrabold text-slate-900 num leading-none">${tot}</span>
                        <span class="text-xs font-medium text-slate-500 mt-1">lô - vị trí</span>
                    </div>
                </div>
                <div class="w-full grid grid-cols-2 gap-2.5">
                    ${cats.map((c) => {
                        const val = cnt[c] || 0;
                        const pct = tot > 0 ? (val / tot) * 100 : 0;
                        return `<div class="rounded-xl border border-slate-200/80 bg-slate-50/50 px-3.5 py-2.5 hover:bg-white hover:border-slate-300 transition" data-tip="<b>${CATTXT[c]}</b><br>${val} dòng lô-vị trí (${fmt(pct, 1)}%)<br>${fmt(qty[c])} đơn vị tồn">
                            <div class="flex items-center justify-between gap-1.5">
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700">
                                    <i class="bwms-dot" style="background:${CAT[c][2]}"></i>
                                    <span>${CAT[c][0]}</span>
                                </span>
                                <span class="bwms-pill ${CAT[c][1]}" style="padding:0 6px">${ICON[c]}</span>
                            </div>
                            <div class="mt-1.5 flex items-baseline justify-between">
                                <span class="text-base font-bold text-slate-900 num">${val} <span class="text-[11px] font-normal text-slate-500">dòng</span></span>
                                <span class="text-xs font-semibold num" style="color:${CAT[c][2]}">${fmt(pct, 0)}%</span>
                            </div>
                        </div>`;
                    }).join('')}
                </div>
            </div>`;

        // Warehouse Capacity Box
        $('tkCap').innerHTML = dsK.map((k) => {
            const max = Number(k.sucChuaToiDa || 0);
            const cur = Number(k.sucChuaHienTai || 0);
            const p = max > 0 ? (cur / max) * 100 : 0;
            const col = p >= 90 ? 'var(--crit)' : p >= 75 ? 'var(--warn)' : 'var(--in)';
            const off = k.trangThai !== 'Hoạt động';
            return `<div class="bwms-cap" data-tip="<b>${esc(k.tenKho)}</b><br>${fmt(cur, 0)} / ${fmt(max, 0)} (${fmt(p, 1)}%)<br>${esc(k.loaiKho)} · ${esc(k.dieuKienBaoQuan)} · ${esc(k.trangThai)}">
                <span class="nm">${esc(k.tenKho)}${off ? ' <span class="bwms-pill neu" style="padding:0 6px">Ngừng</span>' : ''}</span>
                <div class="bwms-track"><div class="fill" style="width:${Math.min(p, 100)}%;background:${col}"></div><div class="mark" style="left:90%"></div></div>
                <span class="p num">${fmt(p, 1)}%</span>
            </div>`;
        }).join('');

        // Định mức tối thiểu bullet bars
        const dmList = [...minItems].sort((a, b) => (b.duoiDinhMuc - a.duoiDinhMuc) || ((a.tyLeDinhMucPct || 0) - (b.tyLeDinhMucPct || 0)));
        const scale = 200;
        $('tkDmBox').innerHTML = dmList.length
            ? dmList.map((i) => {
                const r = Number(i.dinhMucToiThieu) > 0 ? (Number(i.tongKhaDung) / Number(i.dinhMucToiThieu)) * 100 : 0;
                const w = (Math.min(r, scale) / scale) * 100;
                return `<div class="bwms-cap" style="grid-template-columns:minmax(130px,230px) 1fr 150px" data-tip="<b>${esc(i.tenMatHang)}</b> (${esc(i.maMatHang)})<br>Khả dụng ${fmt(i.tongKhaDung)} ${esc(i.donViTinh)}<br>Định mức tối thiểu ${fmt(i.dinhMucToiThieu)}<br>${fmt(r, 0)}% định mức">
                    <span class="nm">${esc(i.tenMatHang)}</span>
                    <div class="bwms-track"><div class="fill" style="width:${w}%;background:${i.duoiDinhMuc ? 'var(--crit)' : 'var(--in)'}"></div><div class="mark" style="left:${(100 / scale) * 100}%"></div></div>
                    <span class="p num" style="font-weight:500;color:${i.duoiDinhMuc ? 'var(--crit-text)' : 'var(--text-2)'}">${i.duoiDinhMuc ? '▼ ' : ''}${fmt(i.tongKhaDung, 0)} / ${fmt(i.dinhMucToiThieu, 0)} ${esc(i.donViTinh)}</span>
                </div>`;
            }).join('') + '<p class="bwms-mut" style="font-size:12px;margin:6px 0 0">Thanh dài tối đa 200% định mức. Mặt hàng không có định mức không hiển thị.</p>'
            : '<div class="bwms-empty">Không có mặt hàng nào có định mức phù hợp.</div>';

        // Shelf Map
        const byK = {};
        shelves.forEach((s) => {
            if (!byK[s.maKho]) byK[s.maKho] = { tenKho: s.tenKho, days: {} };
            if (!byK[s.maKho].days[s.day]) byK[s.maKho].days[s.day] = [];
            byK[s.maKho].days[s.day].push(s);
        });
        $('tkMaps').innerHTML = Object.keys(byK).length
            ? Object.values(byK).map((khoObj) => {
                const allCells = Object.values(khoObj.days).flat();
                const used = allCells.filter((s) => s.trangThaiSuDung !== 'Trống').length;
                return `<div class="bwms-kmap">
                    <h4>${esc(khoObj.tenKho)}</h4>
                    <div class="sub">${used}/${allCells.length} ô có hàng</div>
                    ${Object.entries(khoObj.days).map(([dayName, cells]) => `
                        <div class="bwms-rowd">
                            <span class="dn">${esc(dayName)}</span>
                            <div class="bwms-cells">
                                ${cells.map((c) => {
                                    const locked = c.trangThaiChuaHang !== 'Khả dụng';
                                    const p = c.sucChuaKhaDung > 0 ? Math.min(1, c.tongSoLuongTon / c.sucChuaKhaDung) : 0;
                                    const cls = locked ? 'lock' : c.tongSoLuongTon <= 0 ? '' : p <= 0.2 ? 's1' : p <= 0.4 ? 's2' : p <= 0.6 ? 's3' : p <= 0.8 ? 's4' : 's5';
                                    return `<span class="bwms-cell ${cls}" data-tip="<b>${esc(c.maViTri)}</b><br>${locked ? 'Ô ' + esc(c.trangThaiChuaHang).toLowerCase() : `${fmt(c.tongSoLuongTon)} / ${fmt(c.sucChuaKhaDung)} (${fmt(p * 100, 0)}%)`}<br>${c.soLoDangChua} lô · ${esc(c.trangThaiSuDung)}"></span>`;
                                }).join('')}
                            </div>
                        </div>`).join('')}
                </div>`;
            }).join('')
            : '<div class="bwms-empty" style="grid-column:1/-1">Không có vị trí kệ phù hợp bộ lọc.</div>';

        // Units & interactive detail charts
        $('tkSub').querySelectorAll('button').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.t === state.sub)));
        $('tkUnits').innerHTML = units.map((u) => `
            <span class="bwms-unit"><b>${esc(u.donViTinh)}</b> · ${u.soDongKe} dòng · tồn <b class="num">${fmt(u.slTon)}</b> · giữ <b class="num">${fmt(u.tamGiu)}</b> · khả dụng <b class="num">${fmt(u.khaDung)}</b></span>
        `).join('');
        renderDetailCharts(lots, items);
        $('tkExport').disabled = lots.length === 0 && items.length === 0;
        $('tkPrintConditions').textContent = `Kho: ${f.tenKhoDangChon || 'Toàn nhà máy'} · HSD: ${f.trangThaiHSD || 'ALL'} · Trạng thái: ${f.trangThaiTon || 'ALL'}${f.chiDuoiDinhMuc ? ' · Chỉ dưới định mức' : ''}`;
    }

    async function fetchAndRender() {
        const params = currentFilterParams();
        const err = $('tkErr');
        err.classList.remove('show');
        if (state.abortCtrl) state.abortCtrl.abort();
        state.abortCtrl = new AbortController();

        try {
            const qs = new URLSearchParams(params).toString();
            const res = await fetch(`index.php?page=vTonKho&action=filter&${qs}`, {
                headers: { Accept: 'application/json' },
                signal: state.abortCtrl.signal
            });
            const json = await res.json();
            if (!res.ok || !json.success) throw new Error(json.message || 'Không thể tải báo cáo tồn kho.');
            render(json.data);
        } catch (ex) {
            if (ex.name === 'AbortError') return;
            err.textContent = ex.message || 'Lỗi kết nối khi tải báo cáo tồn kho.';
            err.classList.add('show');
        }
    }

    // Event bindings
    ['tkKho', 'tkHsd', 'tkTt', 'tkDm'].forEach((id) => $(id).addEventListener('change', fetchAndRender));

    $('tkKw').addEventListener('input', () => {
        clearTimeout(state.fetchTimer);
        state.fetchTimer = setTimeout(fetchAndRender, 260);
    });

    $('tkReset').addEventListener('click', () => {
        $('tkKho').value = 'ALL';
        $('tkHsd').value = 'ALL';
        $('tkTt').value = 'ALL';
        $('tkKw').value = '';
        $('tkDm').checked = false;
        fetchAndRender();
    });

    document.querySelectorAll('#tkSub button').forEach((b) => b.addEventListener('click', () => {
        state.sub = b.dataset.t;
        render(state.report);
    }));

    $('tkChartModalClose').addEventListener('click', () => $('tkChartModal').close());
    $('tkChartModal').addEventListener('click', (event) => {
        if (event.target === $('tkChartModal')) $('tkChartModal').close();
    });
    window.addEventListener('resize', () => state.charts.forEach((chart) => chart.resize()));

    $('tkExport').addEventListener('click', () => {
        const qs = new URLSearchParams(currentFilterParams()).toString();
        window.location.href = `index.php?page=vTonKho&action=exportExcel&${qs}`;
    });

    $('tkPrint').addEventListener('click', () => {
        const now = new Date();
        $('tkPrintAt').textContent = now.toLocaleString('vi-VN');
        $('tkPrintSignatureDate').textContent = `Ngày ${now.getDate()} tháng ${now.getMonth() + 1} năm ${now.getFullYear()}`;
        window.print();
    });

    render(initialReport);
})();
</script>
