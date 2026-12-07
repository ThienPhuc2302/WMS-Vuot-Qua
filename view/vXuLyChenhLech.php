<?php
/**
 * =========================================================================
 * VIEW: vXuLyChenhLech.php
 * Chức năng: Xử lý chênh lệch sau kiểm kê
 * Use Case: UC 5.3 - Xử lý chênh lệch sau kiểm kê
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 5 (thi gk/DacTa_Module5.docx)
 * Kiến trúc: Chuẩn BiscuitWMS MVC Layout (Đồng bộ chuẩn Master-Detail Module 3)
 * =========================================================================
 */
$currentLoai = $_GET['loai'] ?? 'NL';
$currentLoai = strtoupper((string)$currentLoai) === 'TP' ? 'TP' : 'NL';

$selectedMaBBParam = trim((string)($_GET['mabb'] ?? ''));
$isDetailView = ($selectedMaBBParam !== '');

$danhSachBienBan     = isset($danhSachBienBan) && is_array($danhSachBienBan) ? $danhSachBienBan : [];
$currentBienBan      = isset($currentBienBan) && is_array($currentBienBan) ? $currentBienBan : [];
$danhSachLoChenhLech = isset($danhSachLoChenhLech) && is_array($danhSachLoChenhLech) ? $danhSachLoChenhLech : [];
$chiTietChenhLech    = isset($chiTietChenhLech) && is_array($chiTietChenhLech) ? $chiTietChenhLech : [];

$maBienBanHienTai = (string)($currentBienBan['maBienBan'] ?? $selectedMaBBParam);
$maDotBB          = (string)($currentBienBan['maDotKiemKe'] ?? '');
$tenDotBB         = (string)($currentBienBan['tenDotKiemKe'] ?? '');
$maKhoBB          = (string)($currentBienBan['maKho'] ?? '');
$tenKhoBB         = (string)($currentBienBan['tenKho'] ?? '');
$maBBXuLy         = (string)($currentBienBan['maBienBanXuLy'] ?? '');
$trangThaiBB      = trim((string)($currentBienBan['trangThai'] ?? ''));
$trangThaiXuLyBB  = trim((string)($currentBienBan['trangThaiXuLy'] ?? ''));
$lyDoTuChoiBB     = trim((string)($currentBienBan['lyDoTuChoi'] ?? ''));
$ngayKiemKeBB     = (string)($currentBienBan['ngayKiemKe'] ?? '');

$maLoChon = trim((string)($_GET['malo'] ?? ($danhSachLoChenhLech[0]['maLo'] ?? '')));

$thanhPhanBanKK = isset($thanhPhanBanKK) && is_array($thanhPhanBanKK) ? $thanhPhanBanKK : ['truongNhom' => null, 'thanhVien' => [], 'thuKho' => null];
$truongNhomName = trim((string)($thanhPhanBanKK['truongNhom']['hoTen'] ?? ''));
$thanhVienNames = array_values(array_filter(array_map(fn($tv) => trim((string)($tv['hoTen'] ?? '')), $thanhPhanBanKK['thanhVien'] ?? [])));
$thuKhoName     = trim((string)($thanhPhanBanKK['thuKho']['hoTen'] ?? ''));
$tongThanhVien  = ($truongNhomName !== '' ? 1 : 0) + count($thanhVienNames) + ($thuKhoName !== '' ? 1 : 0);

$formatDateVN = function ($dateStr) {
    $d = trim((string)$dateStr);
    if ($d === '') return '—';
    $parts = explode('-', substr($d, 0, 10));
    return count($parts) === 3 ? "{$parts[2]}/{$parts[1]}/{$parts[0]}" : $d;
};
?>
<style>
    /* Styling bảng chuẩn ERP của BiscuitWMS (tối ưu vừa khung không mất cột) */
    .erp-table th {
        background-color: #f8fafc;
        color: #64748b;
        font-weight: 600;
        font-size: 0.75rem;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .erp-table td {
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.8125rem;
        color: #1e293b;
        white-space: normal;
        vertical-align: middle;
    }
    .erp-table td.whitespace-nowrap {
        white-space: nowrap;
    }
    .erp-table tbody tr:hover td {
        background-color: #fdf8f3;
    }
    /* Custom brand theme colors */
    .bg-amberbrand-50 { background-color: #fdf8f3; }
    .bg-amberbrand-100 { background-color: #faeedc; }
    .bg-amberbrand-500 { background-color: #d97706; }
    .bg-amberbrand-600 { background-color: #c26505; }
    .hover\:bg-amberbrand-600:hover { background-color: #c26505; }
    .text-amberbrand-500 { color: #d97706; }
    .text-amberbrand-600 { color: #c26505; }
    .text-amberbrand-700 { color: #92400e; }
    .border-amberbrand-500 { border-color: #d97706; }
    .focus\:border-amberbrand-500:focus { border-color: #d97706; }
    .bg-espresso-900 { background-color: #2b180c; }

    @media print {
        @page { size: A4 landscape; margin: 8mm; }
        html, body, #mainWorkspace, .overflow-hidden, .overflow-y-auto {
            height: auto !important;
            overflow: visible !important;
            display: block !important;
            background: #ffffff !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        header, aside, #leftSidebar, #sidebarBackdrop, footer, #toastContainer, #confirmSaveModal, #printModal, #printableArea {
            display: none !important;
        }
        #printXuLyArea {
            display: block !important;
            width: 100% !important;
            color: #0f172a !important;
            font-size: 10.5px !important;
            line-height: 1.3 !important;
        }
        #printXuLyArea table {
            width: 100% !important;
            border-collapse: collapse !important;
            page-break-inside: auto;
        }
        #printXuLyArea thead {
            display: table-header-group;
        }
        #printXuLyArea tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        #printXuLyArea th,
        #printXuLyArea td {
            padding: 3.5px 6px !important;
            border: 1px solid #cbd5e1 !important;
            font-size: 10.5px !important;
            line-height: 1.25 !important;
            vertical-align: middle !important;
        }
        #printXuLyArea th {
            background-color: #f8fafc !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
</style>

<div id="printableArea" class="max-w-7xl mx-auto space-y-5 pb-6">

    <!-- ==================== TIÊU ĐỀ, BREADCRUMB & TAB DANH MỤC ==================== -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1.5 no-print">
                <span>Kho bãi &amp; Xử lý sự cố</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <?php if ($isDetailView): ?>
                    <a href="index.php?page=vXuLyChenhLech&loai=<?= $currentLoai ?>" class="hover:text-amberbrand-600 font-medium transition">
                        Xử lý chênh lệch sau kiểm kê
                    </a>
                    <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                    <span class="font-semibold text-slate-800"><?= htmlspecialchars($maBienBanHienTai, ENT_QUOTES, 'UTF-8') ?></span>
                <?php else: ?>
                    <span class="font-semibold text-slate-800">Xử lý chênh lệch sau kiểm kê</span>
                <?php endif; ?>
            </nav>

            <h1 class="text-2xl font-bold text-slate-900 mt-1">
                <?= $isDetailView && $maBienBanHienTai !== '' ? 'Xử lý chênh lệch: ' . htmlspecialchars($maBienBanHienTai, ENT_QUOTES, 'UTF-8') : 'Xử lý chênh lệch sau kiểm kê' ?>
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                <?= $isDetailView
                    ? 'Xác định nguyên nhân, đề xuất phương án xử lý thừa/thiếu hoặc hàng hỏng và gửi Ban Giám đốc phê duyệt'
                    : 'Chọn danh mục Nguyên liệu hoặc Thành phẩm và biên bản kiểm kê có phát sinh chênh lệch để lập hồ sơ xử lý' ?>
            </p>
        </div>

        <!-- Segment Tab: Xử lý chênh lệch NL / TP -->
        <div class="flex items-center gap-1.5 bg-white p-1 rounded-xl border border-slate-200 shadow-sm text-xs no-print shrink-0 self-start sm:self-auto">
            <a href="index.php?page=vXuLyChenhLech&loai=NL"
                class="px-3.5 py-2 rounded-lg font-semibold whitespace-nowrap transition-all inline-flex items-center gap-1.5 <?= ($currentLoai === 'NL') ? 'bg-amberbrand-500 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' ?>">
                <i class="fa-solid fa-wheat-awn"></i>
                <span>Xử lý chênh lệch nguyên liệu</span>
            </a>
            <a href="index.php?page=vXuLyChenhLech&loai=TP"
                class="px-3.5 py-2 rounded-lg font-semibold whitespace-nowrap transition-all inline-flex items-center gap-1.5 <?= ($currentLoai === 'TP') ? 'bg-amberbrand-500 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' ?>">
                <i class="fa-solid fa-cookie-bite"></i>
                <span>Xử lý chênh lệch thành phẩm</span>
            </a>
        </div>
    </div>

    <?php if (!$isDetailView): ?>
    <!-- ==================== MÀN HÌNH 1: DANH SÁCH BIÊN BẢN KIỂM KÊ CHÊNH LỆCH ==================== -->
    <section id="xlListViewSection" class="bg-white rounded-xl border border-slate-200/90 shadow-sm overflow-hidden">
        <div class="px-6 pt-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50/40">
            <div class="flex items-center gap-1 -mb-px" role="tablist">
                <button type="button" id="bbTabPending" data-tab="pending" role="tab" aria-selected="true"
                    onclick="switchBbTab('pending')"
                    class="bb-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-amber-600 text-amber-700 flex items-center gap-2 transition cursor-pointer focus:outline-none">
                    <i class="fa-solid fa-scale-unbalanced text-sm"></i>
                    <span>Biên bản chờ xử lý</span>
                    <span id="bbTabCountPending" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 tabular-nums">0</span>
                </button>
                <button type="button" id="bbTabSubmitted" data-tab="submitted" role="tab" aria-selected="false"
                    onclick="switchBbTab('submitted')"
                    class="bb-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-2 transition cursor-pointer focus:outline-none">
                    <i class="fa-solid fa-clock-rotate-left text-sm"></i>
                    <span>Hồ sơ đã trình / đã duyệt</span>
                    <span id="bbTabCountSubmitted" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-200/80 text-slate-700 tabular-nums">0</span>
                </button>
            </div>

            <!-- Tìm kiếm & Bộ lọc trạng thái -->
            <div class="flex flex-wrap sm:flex-nowrap items-center gap-2.5 pb-2.5 w-full sm:w-auto">
                <select id="filterBbStatus" onchange="onBbFilterChange()"
                    class="px-3 py-2 text-xs border border-slate-200 rounded-lg bg-white text-slate-700 focus:outline-none focus:border-amber-500 cursor-pointer"
                    title="Lọc theo trạng thái xử lý">
                    <option value="ALL">Tất cả trạng thái</option>
                    <option value="Chưa xử lý">Chưa xử lý</option>
                    <option value="Đang xử lý">Đang xử lý</option>
                    <option value="Từ chối">Từ chối</option>
                </select>
                <div class="relative flex-1 sm:w-64">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                    <input type="text" id="bbSearchInput" oninput="onBbFilterChange()"
                        placeholder="Tìm mã BB, đợt kiểm kê, kho..."
                        class="w-full pl-8 pr-3 py-2 text-xs border border-slate-200 rounded-lg bg-white focus:outline-none focus:border-amber-500">
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse erp-table">
                <thead>
                    <tr>
                        <th class="py-3 pl-4 pr-2 whitespace-nowrap">Mã biên bản</th>
                        <th class="py-3 px-2">Đợt kiểm kê</th>
                        <th class="py-3 px-2">Kho kiểm kê</th>
                        <th class="py-3 px-2 whitespace-nowrap">Ngày kiểm kê</th>
                        <th class="py-3 px-2 text-right whitespace-nowrap">Số lô lệch</th>
                        <th class="py-3 pl-2 pr-4 whitespace-nowrap">Trạng thái xử lý</th>
                    </tr>
                </thead>
                <tbody id="bbTableBody" class="divide-y divide-slate-100">
                    <!-- Render bằng JS -->
                </tbody>
            </table>
        </div>

        <div class="px-6 py-3.5 bg-white border-t border-slate-100 flex flex-wrap items-center justify-between gap-3 rounded-b-xl">
            <div id="bbPaginationInfo" class="text-xs text-slate-500">
                Đang tải danh sách biên bản...
            </div>
            <div id="bbPaginationControls" class="flex items-center gap-1.5">
                <!-- Render bằng JS -->
            </div>
        </div>
    </section>

    <?php else: ?>
    <!-- ==================== MÀN HÌNH 2: CHI TIẾT BIÊN BẢN & XỬ LÝ CHÊNH LỆCH ==================== -->
    <?php if (empty($currentBienBan)): ?>
        <div class="bg-white rounded-xl border border-slate-200 p-10 text-center space-y-3 shadow-sm">
            <i class="fa-regular fa-folder-open text-3xl text-slate-300 block"></i>
            <h2 class="text-base font-bold text-slate-800">Không tìm thấy biên bản kiểm kê</h2>
            <p class="text-xs text-slate-500">Biên bản không tồn tại hoặc không có chênh lệch thuộc danh mục đã chọn.</p>
            <div class="pt-2">
                <a href="index.php?page=vXuLyChenhLech&loai=<?= $currentLoai ?>"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-amberbrand-500 hover:bg-amberbrand-600 text-white text-xs font-semibold transition">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Quay lại danh sách biên bản</span>
                </a>
            </div>
        </div>
    <?php else: ?>

        <!-- Khung tóm tắt 2 cột chuẩn Module 3 (7/12 Trái + 5/12 Phải) -->
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
            <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-100">
                <!-- Trái (7/12): Thông tin biên bản kiểm kê & Kho -->
                <div class="lg:col-span-7 p-6">
                    <h2 class="text-sm font-bold text-slate-800 flex items-center gap-2 mb-4">
                        <i class="fa-regular fa-file-lines text-amber-600"></i>
                        Thông tin biên bản kiểm kê &amp; Kho lưu trữ
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-3.5 text-sm">
                        <div class="pb-3 border-b border-slate-100">
                            <span class="text-xs font-medium text-slate-500 block">Mã biên bản kiểm kê</span>
                            <span class="text-sm font-bold text-slate-900 mt-0.5 block"><?= htmlspecialchars($maBienBanHienTai, ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="pb-3 border-b border-slate-100">
                            <span class="text-xs font-medium text-slate-500 block">Mã biên bản xử lý</span>
                            <span class="text-sm font-semibold text-slate-800 mt-0.5 block">
                                <?= $maBBXuLy !== '' ? htmlspecialchars($maBBXuLy, ENT_QUOTES, 'UTF-8') : '<span class="text-slate-400 font-normal italic">Tạo mới khi lưu</span>' ?>
                            </span>
                        </div>
                        <div class="pb-3 border-b border-slate-100">
                            <span class="text-xs font-medium text-slate-500 block">Đợt kiểm kê</span>
                            <span class="text-sm font-medium text-slate-800 mt-0.5 block">
                                <?= htmlspecialchars($tenDotBB !== '' ? $tenDotBB : $maDotBB, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                        <div class="pb-3 border-b border-slate-100">
                            <span class="text-xs font-medium text-slate-500 block">Kho kiểm kê</span>
                            <span class="text-sm font-semibold text-slate-800 mt-0.5 block">
                                <?= htmlspecialchars($tenKhoBB, ENT_QUOTES, 'UTF-8') ?>
                                <?php if ($maKhoBB !== ''): ?>
                                    <span class="text-xs font-normal text-slate-500">(<?= htmlspecialchars($maKhoBB, ENT_QUOTES, 'UTF-8') ?>)</span>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="pt-0.5">
                            <span class="text-xs font-medium text-slate-500 block">Ngày kiểm kê</span>
                            <span class="text-sm font-medium text-slate-800 mt-0.5 block tabular-nums">
                                <?= htmlspecialchars($formatDateVN($ngayKiemKeBB), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                        <div class="pt-0.5">
                            <span class="text-xs font-medium text-slate-500 block">Trạng thái hồ sơ xử lý</span>
                            <div id="headerXuLyStatusBadge" class="mt-1"></div>
                        </div>
                        <?php if ($trangThaiXuLyBB === 'Từ chối'): ?>
                            <div class="sm:col-span-2 mt-1 p-3 rounded-lg bg-rose-50/80 border border-rose-200 text-xs text-rose-800 flex items-start gap-2">
                                <i class="fa-solid fa-circle-exclamation text-rose-500 mt-0.5 shrink-0"></i>
                                <div>
                                    <span class="font-bold">Lý do Ban Giám đốc từ chối:</span>
                                    <span><?= htmlspecialchars($lyDoTuChoiBB !== '' ? $lyDoTuChoiBB : 'Không có ghi chú lý do.', ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Phải (5/12): Thành phần Ban kiểm kê -->
                <div class="lg:col-span-5 p-6 bg-slate-50/30 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-4 gap-2">
                            <h2 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                                <i class="fa-solid fa-users text-amber-600"></i>
                                Thành phần Ban kiểm kê
                            </h2>
                            <span class="text-xs font-semibold text-slate-500 tabular-nums"><?= $tongThanhVien ?> thành viên</span>
                        </div>

                        <div class="space-y-2.5 text-xs">
                            <div class="p-3 rounded-lg bg-white border border-slate-200/80 flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-amber-100 text-amber-800 font-bold text-xs flex items-center justify-center shrink-0">
                                    <?= htmlspecialchars($truongNhomName !== '' ? mb_substr($truongNhomName, 0, 2) : 'TN', ENT_QUOTES, 'UTF-8') ?>
                                </div>
                                <div class="min-w-0">
                                    <span class="text-[11px] font-medium text-slate-500 block">Trưởng nhóm</span>
                                    <span class="text-sm font-bold text-slate-900 block truncate"><?= $truongNhomName !== '' ? htmlspecialchars($truongNhomName, ENT_QUOTES, 'UTF-8') : '—' ?></span>
                                </div>
                            </div>

                            <div class="p-3 rounded-lg bg-white border border-slate-200/80 flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center shrink-0">
                                    <i class="fa-solid fa-user-group text-[11px]"></i>
                                </div>
                                <div class="min-w-0">
                                    <span class="text-[11px] font-medium text-slate-500 block">Thành viên</span>
                                    <span class="text-sm font-semibold text-slate-800 block"><?= !empty($thanhVienNames) ? htmlspecialchars(implode(', ', $thanhVienNames), ENT_QUOTES, 'UTF-8') : '—' ?></span>
                                </div>
                            </div>

                            <div class="p-3 rounded-lg bg-white border border-slate-200/80 flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-emerald-100 text-emerald-800 font-bold text-xs flex items-center justify-center shrink-0">
                                    <?= htmlspecialchars($thuKhoName !== '' ? mb_substr($thuKhoName, 0, 2) : 'TK', ENT_QUOTES, 'UTF-8') ?>
                                </div>
                                <div class="min-w-0">
                                    <span class="text-[11px] font-medium text-slate-500 block">Thủ kho chứng kiến</span>
                                    <span class="text-sm font-semibold text-slate-800 block truncate"><?= $thuKhoName !== '' ? htmlspecialchars($thuKhoName, ENT_QUOTES, 'UTF-8') : 'Chưa phân công' ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bảng 1: Danh sách các mã lô phát sinh chênh lệch -->
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <i class="fa-solid fa-layer-group text-amber-600 text-base"></i>
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wide">DANH SÁCH MÃ LÔ PHÁT SINH CHÊNH LỆCH</h2>
                </div>

                <div class="flex items-center gap-2.5 w-full sm:w-auto no-print">
                    <div class="relative" id="lotFilterWrapper">
                        <button type="button" id="btnToggleLotFilter" onclick="toggleLotFilterPopover(event)"
                            class="px-3.5 py-2 text-xs font-semibold border border-slate-200 rounded-lg bg-white hover:bg-slate-50 text-slate-700 inline-flex items-center gap-2 transition cursor-pointer whitespace-nowrap">
                            <i class="fa-solid fa-sliders text-[11px]"></i>
                            <span id="btnToggleLotFilterLabel">Bộ lọc</span>
                            <i class="fa-solid fa-chevron-down text-[10px] text-slate-400"></i>
                        </button>

                        <div id="lotFilterPopover" class="hidden absolute right-0 mt-2 w-60 bg-white rounded-xl border border-slate-200 shadow-xl p-4 z-30 space-y-3">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                <span class="text-xs font-bold text-slate-800 uppercase tracking-wide">Lọc lô chênh lệch</span>
                                <button type="button" onclick="resetLotFilters()" class="text-xs font-semibold text-amberbrand-600 hover:text-amberbrand-700 cursor-pointer">Đặt lại</button>
                            </div>
                            <select id="lotFilterStatus" onchange="onLotFilterChange()"
                                class="w-full px-3 py-2 text-xs font-medium border border-slate-200 rounded-lg bg-slate-50/70 focus:bg-white text-slate-700 focus:outline-none focus:border-amberbrand-500">
                                <option value="ALL">Tất cả lô</option>
                                <option value="UNPROCESSED">Chưa xử lý</option>
                                <option value="PROCESSED">Đã xử lý</option>
                            </select>
                        </div>
                    </div>

                    <div class="relative flex-1 sm:w-60">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                        <input type="text" id="lotSearchInput" oninput="onLotFilterChange()"
                            placeholder="Tìm mã lô, tên hàng, vị trí..."
                            class="w-full pl-8 pr-3 py-2 text-xs border border-slate-200 rounded-lg bg-slate-50/70 focus:bg-white focus:outline-none focus:border-amberbrand-500">
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse erp-table">
                    <thead>
                        <tr>
                            <th class="py-3 pl-4 pr-2 whitespace-nowrap">Mã lô</th>
                            <th class="py-3 px-2">Tên hàng hóa</th>
                            <th class="py-3 px-2">Vị trí lưu trữ</th>
                            <th class="py-3 px-2 text-right whitespace-nowrap">Tổng chênh lệch</th>
                            <th class="py-3 pl-2 pr-4 whitespace-nowrap">Trạng thái xử lý</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100" id="lotTableBody"></tbody>
                </table>
            </div>

            <div class="px-6 py-3 bg-white border-t border-slate-100 flex flex-wrap items-center justify-between gap-3 no-print">
                <div id="lotPaginationInfo" class="text-xs text-slate-500"></div>
                <div id="lotPaginationControls" class="flex items-center gap-1.5"></div>
            </div>
        </div>

        <!-- Bảng 2: Chi tiết chênh lệch theo vị trí & Nhập nguyên nhân / phương án xử lý -->
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <i class="fa-solid fa-sliders text-amber-600 text-base"></i>
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wide">
                        CHI TIẾT CHÊNH LỆCH &amp; PHƯƠNG ÁN XỬ LÝ
                        <span id="detailTitleLot" class="text-amberbrand-600 ml-1"><?= $maLoChon !== '' ? '(' . htmlspecialchars($maLoChon, ENT_QUOTES, 'UTF-8') . ')' : '' ?></span>
                    </h2>
                </div>
                <span class="text-xs text-slate-500 no-print">
                    Dòng đã gửi duyệt sẽ khóa chỉnh sửa để tránh trùng lặp hồ sơ
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse erp-table">
                    <thead>
                        <tr>
                            <th class="py-3 pl-4 pr-2 whitespace-nowrap">Vị trí / Lô</th>
                            <th class="py-3 px-2">Tên hàng</th>
                            <th class="py-3 px-2 text-right whitespace-nowrap">Sổ sách</th>
                            <th class="py-3 px-2 text-right whitespace-nowrap">Thực tế</th>
                            <th class="py-3 px-2 text-right whitespace-nowrap">Chênh lệch</th>
                            <th class="py-3 px-2 whitespace-nowrap">Nguyên nhân <span class="text-red-500">*</span></th>
                            <th class="py-3 px-2 whitespace-nowrap">Phương án xử lý <span class="text-red-500">*</span></th>
                            <th class="py-3 px-2 whitespace-nowrap">Giải trình <span class="text-red-500">*</span></th>
                            <th class="py-3 pl-2 pr-4 whitespace-nowrap">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100" id="detailTableBody"></tbody>
                </table>
            </div>

            <div class="px-6 py-3.5 bg-slate-50/80 border-t border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
                <div id="saveHintText" class="text-xs text-slate-500">
                    Hồ sơ sau khi lưu sẽ chuyển sang trạng thái <strong class="text-amber-700">Chờ duyệt</strong> để Ban Giám đốc xem xét.
                </div>

                <div class="flex flex-wrap items-center gap-2.5 ml-auto no-print">
                    <a href="index.php?page=vXuLyChenhLech&loai=<?= $currentLoai ?>"
                        class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition">
                        <i class="fa-solid fa-arrow-left text-slate-500"></i>
                        <span>Quay lại</span>
                    </a>

                    <button type="button" onclick="printXuLyChenhLech()"
                        class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition">
                        <i class="fa-solid fa-print text-slate-500"></i>
                        <span>In biên bản</span>
                    </button>

                    <button type="button" id="btnHuyXuLy"
                        class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition">
                        <i class="fa-solid fa-rotate-left text-slate-500"></i>
                        <span>Hủy</span>
                    </button>

                    <button type="button" id="btnLuuXuLy"
                        class="px-4 py-2 rounded-lg bg-amberbrand-500 hover:bg-amberbrand-600 text-white text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition shadow-sm">
                        <i class="fa-solid fa-paper-plane"></i>
                        <span>Xác nhận lưu biên bản xử lý</span>
                    </button>
                </div>
            </div>
        </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<!-- ==================== KHUNG IN A4 CHUYÊN DỤNG ==================== -->
<div id="printXuLyArea" class="hidden"></div>

<!-- ==================== MODAL XÁC NHẬN LƯU BIÊN BẢN XỬ LÝ (CHUẨN MODULE 3) ==================== -->
<div id="confirmSaveModal" class="fixed inset-0 bg-slate-900/50 z-50 hidden flex items-center justify-center p-4 no-print">
    <div class="bg-white rounded-xl shadow-xl border border-slate-200 max-w-md w-full overflow-hidden">
        <div class="px-6 py-4 bg-espresso-900 text-white flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-amberbrand-500 flex items-center justify-center text-white">
                    <i class="fa-solid fa-file-shield text-sm"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold">Xác nhận lưu biên bản xử lý</h3>
                    <p class="text-[11px] text-amber-300">Biên bản: <span id="modalMaBienBan"></span></p>
                </div>
            </div>
            <button type="button" id="btnCloseConfirmModal" class="text-white/70 hover:text-white cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <div class="p-6 space-y-3.5 text-xs text-slate-600 leading-relaxed">
            <p class="text-sm text-slate-800">
                Hồ sơ xử lý chênh lệch cho lô <strong id="modalMaLo" class="text-slate-900"></strong> sẽ được lưu và chuyển sang trạng thái
                <strong class="text-amber-700">Chờ duyệt</strong> để Ban Giám đốc phê duyệt.
            </p>
            <div class="bg-slate-50 rounded-lg p-3 border border-slate-200 flex items-center justify-between">
                <span class="text-slate-500">Số dòng chênh lệch gửi duyệt:</span>
                <strong id="modalSoDong" class="text-slate-900 text-sm"></strong>
            </div>
            <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 flex items-start gap-2">
                <i class="fa-solid fa-circle-info text-amber-600 mt-0.5 shrink-0"></i>
                <span>Sau khi lưu, các dòng chênh lệch này sẽ khóa chỉnh sửa cho đến khi có quyết định phê duyệt từ Ban Giám đốc.</span>
            </div>
        </div>

        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex justify-end gap-2.5">
            <button type="button" id="btnCancelConfirmModal"
                class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer">
                Hủy bỏ
            </button>
            <button type="button" id="btnConfirmSaveSubmit"
                class="px-4 py-2 rounded-lg bg-amberbrand-500 hover:bg-amberbrand-600 text-white text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer shadow-sm">
                <i class="fa-solid fa-check"></i>
                <span>Đồng ý lưu</span>
            </button>
        </div>
    </div>
</div>

<!-- ==================== JAVASCRIPT XỬ LÝ GIAO DIỆN (100% CSDL REAL MYSQL) ==================== -->
<script>
    const isDetailView     = <?= $isDetailView ? 'true' : 'false' ?>;
    const currentLoai      = <?= json_encode($currentLoai, JSON_UNESCAPED_UNICODE) ?>;
    const maBienBanHienTai = <?= json_encode($maBienBanHienTai, JSON_UNESCAPED_UNICODE) ?>;
    const rawBienBans      = <?= json_encode($danhSachBienBan, JSON_UNESCAPED_UNICODE) ?>;
    const rawLots          = <?= json_encode($danhSachLoChenhLech, JSON_UNESCAPED_UNICODE) ?>;
    const rawDetails       = <?= json_encode($chiTietChenhLech, JSON_UNESCAPED_UNICODE) ?>;
    const printMetaInfo    = <?= json_encode([
        'maBienBan'  => $maBienBanHienTai,
        'maBBXuLy'   => $maBBXuLy,
        'maDot'      => $maDotBB,
        'tenDot'     => $tenDotBB,
        'maKho'      => $maKhoBB,
        'tenKho'     => $tenKhoBB,
        'ngayKiemKe' => $formatDateVN($ngayKiemKeBB),
        'loaiHang'   => $currentLoai === 'TP' ? 'Thành phẩm (Bánh quy)' : 'Nguyên vật liệu',
        'trangThai'  => $trangThaiXuLyBB !== '' ? $trangThaiXuLyBB : 'Chưa xử lý'
    ], JSON_UNESCAPED_UNICODE) ?>;

    let selectedLotCode = <?= json_encode($maLoChon, JSON_UNESCAPED_UNICODE) ?>;
    let bbCurrentPage   = 1;
    const bbPageSize    = 10;
    let lotCurrentPage  = 1;
    const lotPageSize   = 6;
    let pendingSaveRows = null;

    const NGUYEN_NHAN_OPTIONS = [
        'Thất lạc do nhân viên làm mất',
        'Nhập sai số lượng khi ghi nhận',
        'Hư hỏng do bảo quản / ẩm mốc / va đập',
        'Lệch đơn vị quy đổi hoặc phiếu xuất/nhập chưa cập nhật',
        'Nguyên nhân khác'
    ];

    const PHUONG_AN_OPTIONS = [
        'Điều chỉnh tăng/giảm tồn kho sổ sách',
        'Lập đề nghị tiêu hủy',
        'Chuyển kho lỗi'
    ];

    // ==================== 1. TIỆN ÍCH CHỐNG XSS & ĐỊNH DẠNG ====================
    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function normalizeSearchText(str) {
        return String(str || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function formatDateVN(dateStr) {
        if (!dateStr) return '—';
        const parts = String(dateStr).slice(0, 10).split('-');
        return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : escapeHtml(dateStr);
    }

    function formatChenhLechDot(val, dvt) {
        const num = Number(val) || 0;
        const suffix = dvt ? ` ${escapeHtml(dvt)}` : '';
        if (num > 0) {
            return `<span class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-600 whitespace-nowrap"><span class="w-2 h-2 rounded-full bg-blue-500 shrink-0"></span>+${num.toLocaleString('vi-VN')}${suffix} (Thừa)</span>`;
        }
        if (num < 0) {
            return `<span class="inline-flex items-center gap-1.5 text-xs font-semibold text-rose-600 whitespace-nowrap"><span class="w-2 h-2 rounded-full bg-rose-500 shrink-0"></span>${num.toLocaleString('vi-VN')}${suffix} (Thiếu)</span>`;
        }
        return `<span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600 whitespace-nowrap"><span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>0${suffix}</span>`;
    }

    function resolveBienBanDisplayStatus(bb) {
        const total = Number(bb.soLoChenhLech || 0);
        const done  = Number(bb.soLoDaXuLy || 0);
        const rawSt = String(bb.trangThaiXuLy || '').trim();

        if (rawSt === 'Từ chối') {
            return { key: 'Từ chối', label: 'Từ chối (Cần xử lý lại)', sub: `${done}/${total} lô` };
        }
        if (done === 0 || !bb.maBienBanXuLy) {
            return { key: 'Chưa xử lý', label: 'Chưa xử lý', sub: `0/${total} lô đã xử lý` };
        }
        if (done < total) {
            return { key: 'Chưa xử lý', label: `Đang xử lý (${done}/${total} lô)`, sub: `Còn ${total - done} lô chưa lập phương án` };
        }
        if (rawSt === 'Đã duyệt') {
            return { key: 'Đã duyệt', label: 'Đã duyệt', sub: `${done}/${total} lô hoàn tất` };
        }
        return { key: 'Chờ duyệt', label: 'Đã xử lý • Chờ duyệt', sub: `${done}/${total} lô đã gửi BGD` };
    }

    function renderXuLyStatusDot(status, labelOverride = '') {
        const st = String(status || '').trim() || 'Chưa xử lý';
        const displayLabel = labelOverride || st;
        let dotCls = 'bg-amber-500';
        let txtCls = 'text-amber-700 font-semibold';
        if (st === 'Đã duyệt') {
            dotCls = 'bg-emerald-500';
            txtCls = 'text-emerald-700 font-semibold';
        } else if (st === 'Chờ duyệt') {
            dotCls = 'bg-sky-500';
            txtCls = 'text-sky-700 font-semibold';
        } else if (st === 'Từ chối') {
            dotCls = 'bg-rose-500';
            txtCls = 'text-rose-600 font-semibold';
        }
        return `
            <span class="inline-flex items-center gap-2 text-xs ${txtCls} whitespace-nowrap">
                <span class="w-2.5 h-2.5 rounded-full ${dotCls} shrink-0"></span>
                <span>${escapeHtml(displayLabel)}</span>
            </span>
        `;
    }

    // ==================== 2. MÀN HÌNH 1: DANH SÁCH BIÊN BẢN CHÊNH LỆCH ====================
    function toggleBbFilterPopover(e) {
        if (e) e.stopPropagation();
        document.getElementById('bbFilterPopover')?.classList.toggle('hidden');
    }

    function resetBbFilters() {
        const fs = document.getElementById('filterBbStatus');
        if (fs) fs.value = 'ALL';
        onBbFilterChange();
    }

    function onBbFilterChange() {
        bbCurrentPage = 1;
        const btn = document.getElementById('btnToggleBbFilter');
        const lbl = document.getElementById('btnToggleBbFilterLabel');
        const st = document.getElementById('filterBbStatus')?.value || 'ALL';
        if (btn && lbl) {
            if (st !== 'ALL') {
                lbl.textContent = 'Bộ lọc (1)';
                btn.className = 'px-3.5 py-2 text-xs font-semibold border border-amber-500 rounded-lg bg-amber-50 text-amber-800 inline-flex items-center gap-2 transition cursor-pointer whitespace-nowrap';
            } else {
                lbl.textContent = 'Bộ lọc';
                btn.className = 'px-3.5 py-2 text-xs font-semibold border border-slate-200 rounded-lg bg-white hover:bg-slate-50 text-slate-700 inline-flex items-center gap-2 transition cursor-pointer whitespace-nowrap';
            }
        }
        renderBbListTable();
    }

    function goToBbPage(p) {
        bbCurrentPage = Math.max(1, p);
        renderBbListTable();
    }

    let activeBbTab = 'pending';

    function switchBbTab(tabName) {
        activeBbTab = tabName === 'submitted' ? 'submitted' : 'pending';
        bbCurrentPage = 1;
        const btnP = document.getElementById('bbTabPending');
        const btnS = document.getElementById('bbTabSubmitted');
        const badgeP = document.getElementById('bbTabCountPending');
        const badgeS = document.getElementById('bbTabCountSubmitted');
        const activeCls = 'bb-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-amber-600 text-amber-700 flex items-center gap-2 transition cursor-pointer focus:outline-none';
        const inactiveCls = 'bb-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-2 transition cursor-pointer focus:outline-none';
        const isP = activeBbTab === 'pending';
        if (btnP) {
            btnP.className = isP ? activeCls : inactiveCls;
            btnP.setAttribute('aria-selected', isP ? 'true' : 'false');
        }
        if (btnS) {
            btnS.className = !isP ? activeCls : inactiveCls;
            btnS.setAttribute('aria-selected', !isP ? 'true' : 'false');
        }
        if (badgeP) badgeP.className = 'px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums ' + (isP ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700');
        if (badgeS) badgeS.className = 'px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums ' + (!isP ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700');
        const fs = document.getElementById('filterBbStatus');
        if (fs) {
            fs.innerHTML = isP
                ? '<option value="ALL">Tất cả trạng thái</option><option value="Chưa xử lý">Chưa xử lý</option><option value="Đang xử lý">Đang xử lý</option><option value="Từ chối">Từ chối</option>'
                : '<option value="ALL">Tất cả trạng thái</option><option value="Chờ duyệt">Đã xử lý • Chờ duyệt</option><option value="Đã duyệt">Đã duyệt</option>';
            fs.value = 'ALL';
        }
        renderBbListTable();
    }

    function renderBbListTable() {
        const tbody = document.getElementById('bbTableBody');
        const infoEl = document.getElementById('bbPaginationInfo');
        const ctrlEl = document.getElementById('bbPaginationControls');
        if (!tbody) return;

        const allBbs = Array.isArray(rawBienBans) ? rawBienBans : [];
        const pendingCount = allBbs.filter(bb => {
            const k = resolveBienBanDisplayStatus(bb).key;
            return k === 'Chưa xử lý' || k === 'Từ chối';
        }).length;
        const submittedCount = allBbs.length - pendingCount;
        const badgeP = document.getElementById('bbTabCountPending');
        const badgeS = document.getElementById('bbTabCountSubmitted');
        if (badgeP) badgeP.textContent = String(pendingCount);
        if (badgeS) badgeS.textContent = String(submittedCount);

        if (allBbs.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="py-10 text-center text-slate-500 text-sm">
                        <i class="fa-regular fa-folder-open text-2xl text-slate-300 block mb-2"></i>
                        Không có biên bản kiểm kê chênh lệch cần xử lý.
                    </td>
                </tr>
            `;
            if (infoEl) infoEl.textContent = 'Hiển thị 0–0 trên tổng số 0 biên bản';
            if (ctrlEl) ctrlEl.innerHTML = '';
            return;
        }

        const kw = normalizeSearchText(document.getElementById('bbSearchInput')?.value || '');
        const stFilter = document.getElementById('filterBbStatus')?.value || 'ALL';

        const filtered = allBbs.filter(bb => {
            const stInfo = resolveBienBanDisplayStatus(bb);
            const isPending = (stInfo.key === 'Chưa xử lý' || stInfo.key === 'Từ chối');
            if (activeBbTab === 'pending' && !isPending) return false;
            if (activeBbTab === 'submitted' && isPending) return false;
            if (stFilter !== 'ALL') {
                if (stFilter === 'Đang xử lý') {
                    if (!(stInfo.key === 'Chưa xử lý' && stInfo.label.startsWith('Đang xử lý'))) return false;
                } else if (stFilter === 'Chưa xử lý') {
                    if (!(stInfo.key === 'Chưa xử lý' && stInfo.label === 'Chưa xử lý')) return false;
                } else if (stInfo.key !== stFilter) {
                    return false;
                }
            }
            if (kw !== '') {
                const hay = normalizeSearchText([
                    bb.maBienBan || '',
                    bb.maDotKiemKe || '',
                    bb.tenDotKiemKe || '',
                    bb.maKho || '',
                    bb.tenKho || '',
                    stInfo.label
                ].join(' '));
                if (!hay.includes(kw)) return false;
            }
            return true;
        });

        const totalItems = filtered.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / bbPageSize));
        if (bbCurrentPage > totalPages) bbCurrentPage = totalPages;

        const startIdx = (bbCurrentPage - 1) * bbPageSize;
        const pageItems = filtered.slice(startIdx, startIdx + bbPageSize);

        if (pageItems.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="py-10 text-center text-slate-500 text-sm">
                        <i class="fa-regular fa-folder-open text-2xl text-slate-300 block mb-2"></i>
                        Không tìm thấy biên bản phù hợp với điều kiện lọc.
                    </td>
                </tr>
            `;
        } else {
            tbody.innerHTML = pageItems.map(bb => {
                const url = `index.php?page=vXuLyChenhLech&loai=${encodeURIComponent(currentLoai)}&mabb=${encodeURIComponent(bb.maBienBan || '')}`;
                const stInfo = resolveBienBanDisplayStatus(bb);
                return `
                    <tr data-url="${escapeHtml(url)}" class="bb-list-row group cursor-pointer transition hover:bg-slate-50">
                        <td class="py-3.5 pl-4 pr-2 font-semibold text-slate-900 whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <span class="w-1 h-4 rounded-sm bg-transparent group-hover:bg-amberbrand-500 transition"></span>
                                <span>${escapeHtml(bb.maBienBan)}</span>
                            </div>
                        </td>
                        <td class="py-3.5 px-2 whitespace-normal">
                            <div class="font-medium text-slate-900">${escapeHtml(bb.tenDotKiemKe || bb.maDotKiemKe)}</div>
                            <div class="text-[11px] text-slate-400">${escapeHtml(bb.maDotKiemKe || '')}</div>
                        </td>
                        <td class="py-3.5 px-2 whitespace-normal">
                            <div class="font-medium text-slate-800">${escapeHtml(bb.tenKho || '—')}</div>
                            <div class="text-[11px] text-slate-500">${escapeHtml(bb.maKho || '')}</div>
                        </td>
                        <td class="py-3.5 px-2 text-slate-600 whitespace-nowrap tabular-nums">${formatDateVN(bb.ngayKiemKe)}</td>
                        <td class="py-3.5 px-2 text-right font-bold text-rose-600 whitespace-nowrap tabular-nums">${Number(bb.soLoChenhLech || 0)} lô</td>
                        <td class="py-3.5 pl-2 pr-4 whitespace-nowrap">
                            <div class="flex items-center justify-between gap-2">
                                <div>
                                    ${renderXuLyStatusDot(stInfo.key, stInfo.label)}
                                    <div class="text-[11px] text-slate-400 pl-4.5 mt-0.5">${escapeHtml(stInfo.sub)}</div>
                                </div>
                                <i class="fa-solid fa-chevron-right text-xs text-slate-300 group-hover:text-amberbrand-600 transition"></i>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');

            tbody.querySelectorAll('.bb-list-row').forEach(tr => {
                tr.addEventListener('click', function() {
                    const targetUrl = this.getAttribute('data-url');
                    if (targetUrl) location.href = targetUrl;
                });
            });
        }

        const fromNum = totalItems === 0 ? 0 : startIdx + 1;
        const toNum = Math.min(startIdx + bbPageSize, totalItems);
        if (infoEl) infoEl.textContent = `Hiển thị ${fromNum}–${toNum} trên tổng số ${totalItems} biên bản`;

        if (ctrlEl) {
            if (typeof renderWmsPagination === 'function') {
                renderWmsPagination(ctrlEl, bbCurrentPage, totalPages, (p) => goToBbPage(p));
            } else {
                document.addEventListener('DOMContentLoaded', () => {
                    if (typeof renderWmsPagination === 'function') {
                        renderWmsPagination(ctrlEl, bbCurrentPage, totalPages, (p) => goToBbPage(p));
                    }
                }, { once: true });
            }
        }
    }

    // ==================== 3. MÀN HÌNH 2: CHI TIẾT XỬ LÝ CHÊNH LỆCH ====================
    function mapDetailsFromRaw(src) {
        return (src || []).map((row, idx) => ({
            key: row.maChiTiet || ('row_' + idx),
            maChiTiet: row.maChiTiet || '',
            maBienBan: row.maBienBan || maBienBanHienTai,
            maLo: row.maLo || '',
            maViTri: row.maViTri || '',
            maTonKho: row.maTonKho || '',
            tenHang: row.tenHang || '',
            donViTinh: row.donViTinh || '',
            soLuongTheoSoSach: Number(row.soLuongTheoSoSach) || 0,
            soLuongThucTe: (row.soLuongThucTe !== undefined && row.soLuongThucTe !== null)
                ? Number(row.soLuongThucTe)
                : ((Number(row.soLuongTotThucTe) || 0) + (Number(row.soLuongHongThucTe) || 0)),
            slTot: (row.soLuongTotThucTe !== undefined && row.soLuongTotThucTe !== null) ? Number(row.soLuongTotThucTe) : (Number(row.soLuongThucTe) || 0),
            slHong: (row.soLuongHongThucTe !== undefined && row.soLuongHongThucTe !== null) ? Number(row.soLuongHongThucTe) : 0,
            soLuongChenhLech: Number(row.soLuongChenhLech) || 0,
            daXuLy: Number(row.daXuLy) === 1 ? 1 : 0,
            trangThaiXuLy: row.trangThaiXuLy || '',
            nguyenNhan: row.nguyenNhan || '',
            phuongAn: row.phuongAn || '',
            giaiTrinh: row.giaiTrinh || ''
        }));
    }

    let detailState = mapDetailsFromRaw(rawDetails);

    function updateProgressAndHeaderStatus() {
        const totalLots = rawLots.length;
        const processedLots = rawLots.filter(l => Number(l.daXuLy) === 1).length;
        const unprocessedLots = Math.max(0, totalLots - processedLots);
        const pct = totalLots > 0 ? Math.round((processedLots / totalLots) * 100) : 0;

        const txtEl = document.getElementById('xlProgressText');
        const pctEl = document.getElementById('xlProgressPercent');
        const barEl = document.getElementById('xlProgressBar');
        const uEl   = document.getElementById('statUnprocessedCount');
        const pEl   = document.getElementById('statProcessedCount');
        const dEl   = document.getElementById('statDetailTotalCount');
        const hdrSt = document.getElementById('headerXuLyStatusBadge');

        if (txtEl) txtEl.textContent = `${processedLots} / ${totalLots} lô đã xử lý`;
        if (pctEl) pctEl.textContent = `${pct}%`;
        if (barEl) {
            barEl.style.width = `${pct}%`;
            barEl.className = `h-full rounded-full transition-all duration-300 ${pct === 100 && totalLots > 0 ? 'bg-emerald-500' : 'bg-amber-500'}`;
        }
        if (uEl) uEl.textContent = String(unprocessedLots);
        if (pEl) pEl.textContent = String(processedLots);
        if (dEl) dEl.textContent = String(detailState.length);
        if (hdrSt) hdrSt.innerHTML = renderXuLyStatusDot(printMetaInfo.trangThai);
    }

    function toggleLotFilterPopover(e) {
        if (e) e.stopPropagation();
        document.getElementById('lotFilterPopover')?.classList.toggle('hidden');
    }

    function resetLotFilters() {
        const fs = document.getElementById('lotFilterStatus');
        if (fs) fs.value = 'ALL';
        onLotFilterChange();
    }

    function onLotFilterChange() {
        lotCurrentPage = 1;
        const btn = document.getElementById('btnToggleLotFilter');
        const lbl = document.getElementById('btnToggleLotFilterLabel');
        const st = document.getElementById('lotFilterStatus')?.value || 'ALL';
        if (btn && lbl) {
            if (st !== 'ALL') {
                lbl.textContent = 'Bộ lọc (1)';
                btn.className = 'px-3.5 py-2 text-xs font-semibold border border-amber-500 rounded-lg bg-amber-50 text-amber-800 inline-flex items-center gap-2 transition cursor-pointer whitespace-nowrap';
            } else {
                lbl.textContent = 'Bộ lọc';
                btn.className = 'px-3.5 py-2 text-xs font-semibold border border-slate-200 rounded-lg bg-white hover:bg-slate-50 text-slate-700 inline-flex items-center gap-2 transition cursor-pointer whitespace-nowrap';
            }
        }
        renderLotTable();
    }

    function goToLotPage(p) {
        lotCurrentPage = Math.max(1, p);
        renderLotTable();
    }

    function syncActiveLotControls() {
        const detailTitle = document.getElementById('detailTitleLot');
        const btnLuu      = document.getElementById('btnLuuXuLy');
        const hintText    = document.getElementById('saveHintText');

        if (detailTitle) detailTitle.textContent = selectedLotCode ? `(${selectedLotCode})` : '';

        const currentRows = detailState.filter(r => !selectedLotCode || r.maLo === selectedLotCode);
        const hasEditable = currentRows.some(r => r.daXuLy !== 1);

        if (btnLuu) {
            if (!hasEditable || currentRows.length === 0) {
                btnLuu.disabled = true;
                btnLuu.classList.add('opacity-50', 'cursor-not-allowed');
                btnLuu.classList.remove('hover:bg-amberbrand-600', 'cursor-pointer');
            } else {
                btnLuu.disabled = false;
                btnLuu.classList.remove('opacity-50', 'cursor-not-allowed');
                btnLuu.classList.add('hover:bg-amberbrand-600', 'cursor-pointer');
            }
        }

        if (hintText) {
            if (currentRows.length > 0 && !hasEditable) {
                hintText.innerHTML = '<span class="text-emerald-700 font-semibold"><i class="fa-solid fa-lock mr-1"></i>Lô này đã xử lý và khóa chỉnh sửa.</span>';
            } else {
                hintText.innerHTML = 'Hồ sơ sau khi lưu sẽ chuyển sang trạng thái <strong class="text-amber-700">Chờ duyệt</strong> để Ban Giám đốc xem xét.';
            }
        }
    }

    function renderLotTable() {
        const tbody  = document.getElementById('lotTableBody');
        const infoEl = document.getElementById('lotPaginationInfo');
        const ctrlEl = document.getElementById('lotPaginationControls');
        if (!tbody) return;

        updateProgressAndHeaderStatus();

        if (!rawLots || rawLots.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5" class="py-10 text-center text-slate-500 text-sm">
                        <i class="fa-regular fa-folder-open text-2xl text-slate-300 block mb-2"></i>
                        Biên bản kiểm kê không có lô hàng chênh lệch.
                    </td>
                </tr>
            `;
            if (infoEl) infoEl.textContent = 'Hiển thị 0–0 trên tổng số 0 lô';
            if (ctrlEl) ctrlEl.innerHTML = '';
            return;
        }

        const kw = normalizeSearchText(document.getElementById('lotSearchInput')?.value || '');
        const stFilter = document.getElementById('lotFilterStatus')?.value || 'ALL';

        const filtered = rawLots.filter(l => {
            const isProc = Number(l.daXuLy) === 1;
            if (stFilter === 'UNPROCESSED' && isProc) return false;
            if (stFilter === 'PROCESSED' && !isProc) return false;

            if (kw !== '') {
                const hay = normalizeSearchText([l.maLo || '', l.tenHang || '', l.viTri || l.maViTri || ''].join(' '));
                if (!hay.includes(kw)) return false;
            }
            return true;
        });

        const totalItems = filtered.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / lotPageSize));
        if (lotCurrentPage > totalPages) lotCurrentPage = totalPages;

        const startIdx = (lotCurrentPage - 1) * lotPageSize;
        const pageItems = filtered.slice(startIdx, startIdx + lotPageSize);

        if (pageItems.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5" class="py-8 text-center text-slate-500 text-sm">
                        Không có lô hàng chênh lệch phù hợp bộ lọc.
                    </td>
                </tr>
            `;
        } else {
            tbody.innerHTML = pageItems.map(lot => {
                const maLo = lot.maLo || '';
                const isSelected = (maLo === selectedLotCode);
                const isProc = Number(lot.daXuLy) === 1;
                const cl = Number(lot.tongChenhLech !== undefined ? lot.tongChenhLech : lot.soLuongChenhLech) || 0;
                const stText = isProc ? (lot.trangThaiXuLy || 'Đã xử lý') : 'Chưa xử lý';

                return `
                    <tr data-malo="${escapeHtml(maLo)}"
                        class="lot-select-row group cursor-pointer transition ${isSelected ? 'bg-amberbrand-50/90 font-medium' : 'hover:bg-slate-50'}">
                        <td class="py-3 pl-4 pr-2 font-semibold text-slate-900 whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <span class="w-1.5 h-4 rounded-sm ${isSelected ? 'bg-amberbrand-500' : 'bg-transparent'}"></span>
                                <span>${escapeHtml(maLo)}</span>
                            </div>
                        </td>
                        <td class="py-3 px-2 font-medium text-slate-900 whitespace-normal">${escapeHtml(lot.tenHang || '')}</td>
                        <td class="py-3 px-2 text-slate-600 whitespace-normal">${escapeHtml(lot.viTri || lot.maViTri || '—')}</td>
                        <td class="py-3 px-2 text-right whitespace-nowrap">${formatChenhLechDot(cl, lot.donViTinh || '')}</td>
                        <td class="py-3 pl-2 pr-4 whitespace-nowrap">
                            <div class="flex items-center justify-between gap-2">
                                ${renderXuLyStatusDot(stText)}
                                <i class="fa-solid fa-chevron-right text-xs ${isSelected ? 'text-amberbrand-600' : 'text-slate-300 group-hover:text-amberbrand-600'} transition"></i>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');

            tbody.querySelectorAll('.lot-select-row').forEach(tr => {
                tr.addEventListener('click', function() {
                    selectedLotCode = this.getAttribute('data-malo') || '';
                    renderLotTable();
                    renderDetailTable();
                });
            });
        }

        const fromNum = totalItems === 0 ? 0 : startIdx + 1;
        const toNum = Math.min(startIdx + lotPageSize, totalItems);
        if (infoEl) infoEl.textContent = `Hiển thị ${fromNum}–${toNum} trên tổng số ${totalItems} lô`;

        if (ctrlEl) {
            if (totalPages <= 1) {
                ctrlEl.innerHTML = '';
            } else {
                let html = `
                    <button type="button" onclick="goToLotPage(${lotCurrentPage - 1})" ${lotCurrentPage === 1 ? 'disabled' : ''}
                        class="px-2.5 py-1 rounded-lg border border-slate-200 text-xs font-medium ${lotCurrentPage === 1 ? 'text-slate-300 cursor-not-allowed' : 'bg-white text-slate-600 hover:bg-slate-50 cursor-pointer'}">Trước</button>
                `;
                for (let p = 1; p <= totalPages; p++) {
                    const cls = p === lotCurrentPage
                        ? 'bg-amberbrand-500 text-white border-amberbrand-500 font-bold'
                        : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50 font-medium';
                    html += `<button type="button" onclick="goToLotPage(${p})" class="w-7 h-7 rounded-lg border text-xs transition cursor-pointer ${cls}">${p}</button>`;
                }
                html += `
                    <button type="button" onclick="goToLotPage(${lotCurrentPage + 1})" ${lotCurrentPage === totalPages ? 'disabled' : ''}
                        class="px-2.5 py-1 rounded-lg border border-slate-200 text-xs font-medium ${lotCurrentPage === totalPages ? 'text-slate-300 cursor-not-allowed' : 'bg-white text-slate-600 hover:bg-slate-50 cursor-pointer'}">Sau</button>
                `;
                ctrlEl.innerHTML = html;
            }
        }
    }

    function renderDetailTable() {
        const tbody = document.getElementById('detailTableBody');
        if (!tbody) return;

        syncActiveLotControls();

        const rows = detailState.filter(r => !selectedLotCode || r.maLo === selectedLotCode);

        if (rows.length === 0) {
            const emptyMsg = selectedLotCode
                ? `Lô ${currentLoai === 'TP' ? 'thành phẩm ' : 'nguyên liệu '}${escapeHtml(selectedLotCode)} không có chi tiết chênh lệch cần xử lý.`
                : 'Biên bản kiểm kê không có lô hàng chênh lệch.';
            tbody.innerHTML = `<tr><td colspan="9" class="py-10 text-center text-slate-500 text-sm">${emptyMsg}</td></tr>`;
            return;
        }

        tbody.innerHTML = rows.map(row => {
            const locked = (row.daXuLy === 1);
            const disabledAttr = locked ? 'disabled' : '';
            const lockedClass = locked ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : 'bg-white text-slate-800 focus:border-amberbrand-500';
            const dvt = escapeHtml(row.donViTinh);
            const stText = locked ? (row.trangThaiXuLy || 'Đã xử lý') : 'Chưa xử lý';

            let reasonOpts = '<option value="">-- Chọn nguyên nhân --</option>';
            let reasonFound = false;
            NGUYEN_NHAN_OPTIONS.forEach(opt => {
                const sel = (row.nguyenNhan === opt) ? 'selected' : '';
                if (sel) reasonFound = true;
                reasonOpts += `<option value="${escapeHtml(opt)}" ${sel}>${escapeHtml(opt)}</option>`;
            });
            if (row.nguyenNhan && !reasonFound) {
                reasonOpts += `<option value="${escapeHtml(row.nguyenNhan)}" selected>${escapeHtml(row.nguyenNhan)}</option>`;
            }

            let planOpts = '<option value="">-- Chọn phương án --</option>';
            let planFound = false;
            PHUONG_AN_OPTIONS.forEach(opt => {
                const sel = (row.phuongAn === opt) ? 'selected' : '';
                if (sel) planFound = true;
                planOpts += `<option value="${escapeHtml(opt)}" ${sel}>${escapeHtml(opt)}</option>`;
            });
            if (row.phuongAn && !planFound) {
                planOpts += `<option value="${escapeHtml(row.phuongAn)}" selected>${escapeHtml(row.phuongAn)}</option>`;
            }

            return `
                <tr class="align-middle ${locked ? 'bg-slate-50/70' : 'hover:bg-slate-50/70'}">
                    <td class="py-3 pl-4 pr-2 whitespace-nowrap">
                        <div class="font-semibold text-slate-900">${escapeHtml(row.maViTri || '—')}</div>
                        <div class="text-[11px] text-slate-500">${escapeHtml(row.maLo)}</div>
                    </td>
                    <td class="py-3 px-2 font-medium text-slate-900 whitespace-normal min-w-[130px]">${escapeHtml(row.tenHang)}</td>
                    <td class="py-3 px-2 text-right font-semibold text-slate-800 whitespace-nowrap tabular-nums">${row.soLuongTheoSoSach.toLocaleString('vi-VN')} ${dvt}</td>
                    <td class="py-3 px-2 text-right font-bold text-slate-900 whitespace-nowrap tabular-nums">${(row.slTot + row.slHong).toLocaleString('vi-VN')} ${dvt}</td>
                    <td class="py-3 px-2 text-right whitespace-nowrap">${formatChenhLechDot(row.soLuongChenhLech, row.donViTinh)}</td>
                    <td class="py-3 px-2">
                        <select data-key="${escapeHtml(row.key)}" ${disabledAttr}
                            class="xl-reason w-36 text-xs border border-slate-300 rounded-lg px-2 py-1.5 ${lockedClass} focus:outline-none">
                            ${reasonOpts}
                        </select>
                    </td>
                    <td class="py-3 px-2">
                        <select data-key="${escapeHtml(row.key)}" ${disabledAttr}
                            class="xl-plan w-40 text-xs border border-slate-300 rounded-lg px-2 py-1.5 ${lockedClass} focus:outline-none">
                            ${planOpts}
                        </select>
                    </td>
                    <td class="py-3 px-2">
                        <input type="text" data-key="${escapeHtml(row.key)}" ${disabledAttr}
                            value="${escapeHtml(row.giaiTrinh)}" placeholder="Nhập giải trình..."
                            class="xl-note w-36 text-xs border border-slate-300 rounded-lg px-2.5 py-1.5 ${lockedClass} focus:outline-none">
                    </td>
                    <td class="py-3 pl-2 pr-4 whitespace-nowrap">
                        ${renderXuLyStatusDot(stText)}
                    </td>
                </tr>
            `;
        }).join('');

        tbody.querySelectorAll('.xl-reason').forEach(el => {
            el.addEventListener('change', function() {
                const k = this.getAttribute('data-key');
                const item = detailState.find(x => x.key === k);
                if (item && item.daXuLy !== 1) item.nguyenNhan = this.value;
            });
        });

        tbody.querySelectorAll('.xl-plan').forEach(el => {
            el.addEventListener('change', function() {
                const k = this.getAttribute('data-key');
                const item = detailState.find(x => x.key === k);
                if (item && item.daXuLy !== 1) item.phuongAn = this.value;
            });
        });

        tbody.querySelectorAll('.xl-note').forEach(el => {
            el.addEventListener('input', function() {
                const k = this.getAttribute('data-key');
                const item = detailState.find(x => x.key === k);
                if (item && item.daXuLy !== 1) item.giaiTrinh = this.value;
            });
        });
    }

    // ==================== 4. MODAL XÁC NHẬN LƯU & GỬI DUYỆT ====================
    function openConfirmModal(rows) {
        pendingSaveRows = rows;
        document.getElementById('modalMaBienBan').textContent = maBienBanHienTai || '—';
        document.getElementById('modalMaLo').textContent = selectedLotCode || 'Tất cả lô chưa xử lý';
        document.getElementById('modalSoDong').textContent = `${rows.length} dòng`;
        document.getElementById('confirmSaveModal')?.classList.remove('hidden');
    }

    function closeConfirmModal() {
        document.getElementById('confirmSaveModal')?.classList.add('hidden');
        pendingSaveRows = null;
    }

    // ==================== 5. IN BIÊN BẢN XỬ LÝ CHÊNH LỆCH (A4 LANDSCAPE SẠCH) ====================
    function printXuLyChenhLech() {
        const printEl = document.getElementById('printXuLyArea');
        if (!printEl) return;

        const rowsHtml = detailState.map((row, idx) => {
            const dvt = escapeHtml(row.donViTinh || '');
            const diffNum = Number(row.soLuongChenhLech) || 0;
            const diffText = diffNum > 0
                ? `+${diffNum.toLocaleString('vi-VN')} ${dvt} (Thừa)`
                : `${diffNum.toLocaleString('vi-VN')} ${dvt} (Thiếu)`;
            const stText = row.daXuLy === 1 ? (row.trangThaiXuLy || 'Đã xử lý') : 'Chưa xử lý';

            return `
                <tr>
                    <td style="text-align:center;">${idx + 1}</td>
                    <td style="font-weight:600; white-space:nowrap;">${escapeHtml(row.maLo)}</td>
                    <td style="white-space:nowrap;">${escapeHtml(row.maViTri || '—')}</td>
                    <td style="font-weight:600;">${escapeHtml(row.tenHang)}</td>
                    <td style="text-align:right; white-space:nowrap;">${row.soLuongTheoSoSach.toLocaleString('vi-VN')} ${dvt}</td>
                    <td style="text-align:right; white-space:nowrap;">${(row.slTot + row.slHong).toLocaleString('vi-VN')} ${dvt}</td>
                    <td style="text-align:right; font-weight:600; white-space:nowrap;">${diffText}</td>
                    <td>${escapeHtml(row.nguyenNhan || '—')}</td>
                    <td>${escapeHtml(row.phuongAn || '—')}</td>
                    <td>${escapeHtml(row.giaiTrinh || '—')}</td>
                    <td style="white-space:nowrap;">${escapeHtml(stText)}</td>
                </tr>
            `;
        }).join('');

        printEl.innerHTML = `
            <div style="margin-bottom:8px; border-bottom:1.5px solid #0f172a; padding-bottom:6px; display:flex; justify-content:space-between; align-items:flex-end;">
                <div>
                    <div style="font-size:15px; font-weight:800; text-transform:uppercase;">BIÊN BẢN XỬ LÝ CHÊNH LỆCH SAU KIỂM KÊ</div>
                    <div style="font-size:11.5px; font-weight:600; color:#334155; margin-top:1px;">${escapeHtml(printMetaInfo.tenDot || printMetaInfo.maDot)}</div>
                </div>
                <div style="text-align:right; font-size:10.5px; color:#475569;">
                    <div>BB Kiểm kê: <strong>${escapeHtml(printMetaInfo.maBienBan)}</strong> • BB Xử lý: <strong>${escapeHtml(printMetaInfo.maBBXuLy || 'Chưa phát sinh')}</strong></div>
                    <div>Trạng thái: <strong>${escapeHtml(printMetaInfo.trangThai)}</strong></div>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:4px 20px; margin-bottom:8px; font-size:10.5px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:6px; padding:6px 10px;">
                <div><strong>Kho kiểm kê:</strong> ${escapeHtml(printMetaInfo.tenKho)} (${escapeHtml(printMetaInfo.maKho)})</div>
                <div><strong>Ngày kiểm kê:</strong> ${escapeHtml(printMetaInfo.ngayKiemKe)}</div>
                <div><strong>Loại hàng hóa:</strong> ${escapeHtml(printMetaInfo.loaiHang)}</div>
                <div><strong>Tổng số dòng chênh lệch:</strong> ${detailState.length} dòng</div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th style="text-align:center; width:32px;">STT</th>
                        <th>Mã lô</th>
                        <th>Vị trí</th>
                        <th>Tên hàng</th>
                        <th style="text-align:right;">Sổ sách</th>
                        <th style="text-align:right;">Thực tế</th>
                        <th style="text-align:right;">Chênh lệch</th>
                        <th>Nguyên nhân</th>
                        <th>Phương án xử lý</th>
                        <th>Giải trình</th>
                        <th>Trạng thái</th>
                    </tr>
                </thead>
                <tbody>
                    ${rowsHtml || '<tr><td colspan="11" style="text-align:center; padding:10px;">Không có chi tiết chênh lệch.</td></tr>'}
                </tbody>
            </table>

            <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:20px; margin-top:12px; text-align:center; font-size:10.5px; break-inside:avoid;">
                <div>
                    <div style="font-weight:700;">Quản lý kho (Người lập)</div>
                    <div style="color:#64748b; font-size:9.5px;">(Ký, ghi rõ họ tên)</div>
                    <div style="height:34px;"></div>
                </div>
                <div>
                    <div style="font-weight:700;">Nhóm kiểm kê</div>
                    <div style="color:#64748b; font-size:9.5px;">(Ký, ghi rõ họ tên)</div>
                    <div style="height:34px;"></div>
                </div>
                <div>
                    <div style="font-weight:700;">Ban Giám đốc phê duyệt</div>
                    <div style="color:#64748b; font-size:9.5px;">(Ký, ghi rõ họ tên)</div>
                    <div style="height:34px;"></div>
                </div>
            </div>
        `;

        window.print();
    }

    // ==================== 6. KHỞI CHẠY GIAO DIỆN ====================
    function initXuLyChenhLechView() {
        if (isDetailView) {
            renderLotTable();
            renderDetailTable();
        } else {
            renderBbListTable();
        }

        document.addEventListener('click', function(e) {
            const bbWrap = document.getElementById('bbFilterWrapper');
            const bbPop  = document.getElementById('bbFilterPopover');
            if (bbPop && !bbPop.classList.contains('hidden') && bbWrap && !bbWrap.contains(e.target)) {
                bbPop.classList.add('hidden');
            }

            const lotWrap = document.getElementById('lotFilterWrapper');
            const lotPop  = document.getElementById('lotFilterPopover');
            if (lotPop && !lotPop.classList.contains('hidden') && lotWrap && !lotWrap.contains(e.target)) {
                lotPop.classList.add('hidden');
            }
        });

        document.getElementById('btnCloseConfirmModal')?.addEventListener('click', closeConfirmModal);
        document.getElementById('btnCancelConfirmModal')?.addEventListener('click', closeConfirmModal);
        document.getElementById('confirmSaveModal')?.addEventListener('click', function(e) {
            if (e.target === this) closeConfirmModal();
        });

        document.getElementById('btnHuyXuLy')?.addEventListener('click', function() {
            detailState = mapDetailsFromRaw(rawDetails);
            renderDetailTable();
            if (typeof showToast === 'function') {
                showToast('Đã hủy thay đổi và khôi phục trạng thái hiện tại.', 'info');
            }
        });

        document.getElementById('btnLuuXuLy')?.addEventListener('click', function() {
            if (!maBienBanHienTai || detailState.length === 0) {
                if (typeof showToast === 'function') showToast('Không có biên bản kiểm kê chênh lệch cần xử lý', 'error');
                return;
            }

            const targetRows = detailState.filter(r => (!selectedLotCode || r.maLo === selectedLotCode) && r.daXuLy !== 1);
            if (targetRows.length === 0) {
                if (typeof showToast === 'function') showToast('Các dòng chênh lệch của lô này đã được xử lý rồi!', 'info');
                return;
            }

            for (let i = 0; i < targetRows.length; i++) {
                const r = targetRows[i];
                if (!r.nguyenNhan || !r.phuongAn || !r.giaiTrinh || r.giaiTrinh.trim() === '') {
                    if (typeof showToast === 'function') {
                        showToast(`Vui lòng chọn đầy đủ nguyên nhân, phương án xử lý và nhập giải trình cho lô ${r.maLo} (vị trí ${r.maViTri || '—'}).`, 'error');
                    }
                    return;
                }
            }

            openConfirmModal(targetRows);
        });

        document.getElementById('btnConfirmSaveSubmit')?.addEventListener('click', async function() {
            if (!pendingSaveRows || pendingSaveRows.length === 0) {
                closeConfirmModal();
                return;
            }

            const rowsToSave = pendingSaveRows.slice();
            const btnLuu = document.getElementById('btnLuuXuLy');
            const origBtnLuu = btnLuu ? btnLuu.innerHTML : '';
            const origConfirm = this.innerHTML;

            this.disabled = true;
            this.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Đang lưu...</span>';
            if (btnLuu) {
                btnLuu.disabled = true;
                btnLuu.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Đang lưu...</span>';
            }

            const body = new URLSearchParams();
            body.append('action', 'luuXuLy');
            body.append('loaiHang', currentLoai);
            body.append('maBienBan', maBienBanHienTai);
            body.append('maLo', selectedLotCode || '');
            body.append('items', JSON.stringify(rowsToSave));
            body.append('csrf_token', window.csrfToken || '');

            try {
                const response = await fetch('index.php?page=vXuLyChenhLech&action=luuXuLy', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body.toString()
                });
                const res = await response.json();
                closeConfirmModal();

                if (res.success) {
                    if (typeof showToast === 'function') {
                        showToast(res.message || 'Xử lý chênh lệch thành công, đã gửi chờ Ban Giám đốc phê duyệt', 'success');
                    }
                    setTimeout(() => location.reload(), 700);
                } else {
                    if (typeof showToast === 'function') {
                        showToast(res.message || 'Không thể lưu biên bản xử lý chênh lệch!', 'error');
                    }
                    this.disabled = false;
                    this.innerHTML = origConfirm;
                    if (btnLuu) {
                        btnLuu.disabled = false;
                        btnLuu.innerHTML = origBtnLuu;
                    }
                }
            } catch (err) {
                closeConfirmModal();
                if (typeof showToast === 'function') {
                    showToast('Lỗi kết nối máy chủ: ' + err.message, 'error');
                }
                this.disabled = false;
                this.innerHTML = origConfirm;
                if (btnLuu) {
                    btnLuu.disabled = false;
                    btnLuu.innerHTML = origBtnLuu;
                }
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initXuLyChenhLechView);
    } else {
        initXuLyChenhLechView();
    }
</script>
