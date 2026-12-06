<?php
/**
 * =========================================================================
 * VIEW: vBienBanKiemKe.php
 * Chức năng: Lập biên bản kiểm kê
 * Use Case: UC 5.2 - Lập biên bản kiểm kê
 * Phụ trách: Nhóm kiểm kê (Role: VT04 / KiemKe)
 * Tài liệu: Module 5 (thi gk/DacTa_Module5.docx)
 * Kiến trúc: Chuẩn BiscuitWMS MVC Layout (Đồng bộ chuẩn Master-Detail Module 3)
 * =========================================================================
 */
$currentLoai = $_GET['loai'] ?? 'NL';
$currentLoai = strtoupper((string)$currentLoai) === 'TP' ? 'TP' : 'NL';

$selectedMaDotParam = trim((string)($_GET['madot'] ?? ''));
$isDetailView = ($selectedMaDotParam !== '');

$danhSachDot = isset($danhSachDot) && is_array($danhSachDot) ? $danhSachDot : [];
$currentDot  = isset($currentDot) && is_array($currentDot) ? $currentDot : [];
$itemsFromDB = isset($kiemKeItems) && is_array($kiemKeItems) ? $kiemKeItems : [];

$maDotHienTai     = (string)($currentDot['maDotKiemKe'] ?? $selectedMaDotParam);
$tenDotHienTai    = (string)($currentDot['tenDotKiemKe'] ?? '');
$maKhoHienTai     = (string)($currentDot['maKho'] ?? '');
$tenKhoHienTai    = (string)($currentDot['tenKho'] ?? '');
$maBienBanHienTai = (string)($currentDot['maBienBan'] ?? '');
$ngayBatDauDot    = (string)($currentDot['ngayBatDau'] ?? '');
$ngayKetThucDot   = (string)($currentDot['ngayKetThuc'] ?? '');
$trangThaiDot     = trim((string)($currentDot['trangThai'] ?? ''));
$trangThaiBB      = trim((string)($currentDot['trangThaiBienBan'] ?? ''));
$vaiTroTrongNhom  = trim((string)($currentDot['vaiTroTrongNhom'] ?? ''));
$isTruongNhom     = ($vaiTroTrongNhom === 'Trưởng nhóm');

$thanhPhanBanKK   = isset($thanhPhanBanKK) && is_array($thanhPhanBanKK) ? $thanhPhanBanKK : ['truongNhom' => null, 'thanhVien' => [], 'thuKho' => null];
$truongNhomName   = trim((string)($thanhPhanBanKK['truongNhom']['hoTen'] ?? ''));
$thanhVienNames   = array_values(array_filter(array_map(fn($tv) => trim((string)($tv['hoTen'] ?? '')), $thanhPhanBanKK['thanhVien'] ?? [])));
$thuKhoName       = trim((string)($thanhPhanBanKK['thuKho']['hoTen'] ?? ''));

$isCompleted = ($maBienBanHienTai !== '')
    ? (
        strcasecmp($trangThaiDot, 'Hủy') === 0
        || strcasecmp($trangThaiBB, 'Đã duyệt') === 0
        || strcasecmp($trangThaiBB, 'Chờ duyệt') === 0
    )
    : (
        stripos($trangThaiDot, 'Hoàn tất') !== false
        || strcasecmp($trangThaiDot, 'Hủy') === 0
        || strcasecmp($trangThaiBB, 'Đã duyệt') === 0
        || strcasecmp($trangThaiBB, 'Chờ duyệt') === 0
    );
$isReadOnly = ($isCompleted || !$isTruongNhom);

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
        header, aside, #leftSidebar, #sidebarBackdrop, footer, #toastContainer, #hoanTatModal, #printModal, #printableArea {
            display: none !important;
        }
        #printBienBanArea {
            display: block !important;
            width: 100% !important;
            color: #0f172a !important;
            font-size: 10.5px !important;
            line-height: 1.3 !important;
        }
        #printBienBanArea table {
            width: 100% !important;
            border-collapse: collapse !important;
            page-break-inside: auto;
        }
        #printBienBanArea thead {
            display: table-header-group;
        }
        #printBienBanArea tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        #printBienBanArea th,
        #printBienBanArea td {
            padding: 3.5px 6px !important;
            border: 1px solid #cbd5e1 !important;
            font-size: 10.5px !important;
            line-height: 1.25 !important;
            vertical-align: middle !important;
        }
        #printBienBanArea th {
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
                <span>Kiểm kê &amp; QC</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <?php if ($isDetailView): ?>
                    <a href="index.php?page=vBienBanKiemKe&loai=<?= $currentLoai ?>" class="hover:text-amberbrand-600 font-medium transition">
                        Lập biên bản kiểm kê
                    </a>
                    <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                    <span class="font-semibold text-slate-800"><?= htmlspecialchars($maDotHienTai, ENT_QUOTES, 'UTF-8') ?></span>
                <?php else: ?>
                    <span class="font-semibold text-slate-800">Lập biên bản kiểm kê</span>
                <?php endif; ?>
            </nav>

            <h1 class="text-2xl font-bold text-slate-900 mt-1">
                <?= $isDetailView && $tenDotHienTai !== '' ? htmlspecialchars($tenDotHienTai, ENT_QUOTES, 'UTF-8') : 'Lập biên bản kiểm kê kho' ?>
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                <?= $isDetailView
                    ? 'Kiểm đếm thực tế số lượng tốt/hỏng theo từng lô và vị trí kệ, tự động đối chiếu chênh lệch sổ sách'
                    : 'Chọn danh mục Nguyên liệu hoặc Thành phẩm và đợt kiểm kê được phân công để thực hiện kiểm đếm thực địa' ?>
            </p>
        </div>

        <!-- Segment Tab: Kiểm kê nguyên liệu / Kiểm kê thành phẩm -->
        <div class="flex items-center gap-1.5 bg-white p-1 rounded-xl border border-slate-200 shadow-sm text-xs no-print shrink-0 self-start sm:self-auto">
            <a href="index.php?page=vBienBanKiemKe&loai=NL"
                class="px-3.5 py-2 rounded-lg font-semibold whitespace-nowrap transition-all inline-flex items-center gap-1.5 <?= ($currentLoai === 'NL') ? 'bg-amberbrand-500 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' ?>">
                <i class="fa-solid fa-wheat-awn"></i>
                <span>Kiểm kê nguyên liệu</span>
            </a>
            <a href="index.php?page=vBienBanKiemKe&loai=TP"
                class="px-3.5 py-2 rounded-lg font-semibold whitespace-nowrap transition-all inline-flex items-center gap-1.5 <?= ($currentLoai === 'TP') ? 'bg-amberbrand-500 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' ?>">
                <i class="fa-solid fa-cookie-bite"></i>
                <span>Kiểm kê thành phẩm</span>
            </a>
        </div>
    </div>

    <?php if (!$isDetailView): ?>
    <!-- ==================== MÀN HÌNH 1: DANH SÁCH ĐỢT KIỂM KÊ ĐƯỢC PHÂN CÔNG ==================== -->
    <section id="kkDotListSection" class="bg-white rounded-xl border border-slate-200/90 shadow-sm overflow-hidden">
        <div class="px-6 pt-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50/40">
            <div class="flex items-center gap-1 -mb-px" role="tablist">
                <button type="button" id="dotTabActive" data-tab="Đang kiểm kê" role="tab" aria-selected="true"
                    onclick="switchDotTab('Đang kiểm kê')"
                    class="dot-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-amber-600 text-amber-700 flex items-center gap-2 transition cursor-pointer focus:outline-none">
                    <i class="fa-solid fa-list-check text-sm"></i>
                    <span>Đợt đang kiểm kê</span>
                    <span id="dotTabCountActive" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 tabular-nums">0</span>
                </button>
                <button type="button" id="dotTabDone" data-tab="Hoàn tất" role="tab" aria-selected="false"
                    onclick="switchDotTab('Hoàn tất')"
                    class="dot-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-2 transition cursor-pointer focus:outline-none">
                    <i class="fa-solid fa-clock-rotate-left text-sm"></i>
                    <span>Biên bản đã hoàn tất</span>
                    <span id="dotTabCountDone" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-200/80 text-slate-700 tabular-nums">0</span>
                </button>
            </div>

            <!-- Tìm kiếm -->
            <div class="flex items-center gap-2.5 pb-2.5 w-full sm:w-auto">
                <div class="relative flex-1 sm:w-64">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                    <input type="text" id="dotSearchInput" oninput="onDotFilterChange()"
                        placeholder="Tìm mã đợt, tên đợt, kho..."
                        class="w-full pl-8 pr-3 py-2 text-xs border border-slate-200 rounded-lg bg-white focus:outline-none focus:border-amber-500">
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse erp-table">
                <thead>
                    <tr>
                        <th id="thDotCol1" class="py-3 pl-4 pr-2 whitespace-nowrap">Mã đợt kiểm kê</th>
                        <th class="py-3 px-2">Tên đợt kiểm kê</th>
                        <th class="py-3 px-2">Kho thực hiện</th>
                        <th class="py-3 px-2 whitespace-nowrap">Vai trò</th>
                        <th class="py-3 px-2 whitespace-nowrap">Thời gian thực hiện</th>
                        <th class="py-3 pl-2 pr-4 whitespace-nowrap">Trạng thái</th>
                    </tr>
                </thead>
                <tbody id="dotTableBody" class="divide-y divide-slate-100">
                    <!-- Render bằng JS -->
                </tbody>
            </table>
        </div>

        <div class="px-6 py-3.5 bg-white border-t border-slate-100 flex flex-wrap items-center justify-between gap-3 rounded-b-xl">
            <div id="dotPaginationInfo" class="text-xs text-slate-500">
                Đang tải danh sách đợt kiểm kê...
            </div>
            <div id="dotPaginationControls" class="flex items-center gap-1.5">
                <!-- Render bằng JS -->
            </div>
        </div>
    </section>

    <?php else: ?>
    <!-- ==================== MÀN HÌNH 2: TÁC NGHIỆP KIỂM KÊ CHI TIẾT ĐỢT ==================== -->
    <?php if (empty($currentDot)): ?>
        <div class="bg-white rounded-xl border border-slate-200 p-10 text-center space-y-3 shadow-sm">
            <i class="fa-regular fa-folder-open text-3xl text-slate-300 block"></i>
            <h2 class="text-base font-bold text-slate-800">Không tìm thấy thông tin đợt kiểm kê</h2>
            <p class="text-xs text-slate-500">Đợt kiểm kê không tồn tại hoặc không thuộc danh mục bạn vừa chọn.</p>
            <div class="pt-2">
                <a href="index.php?page=vBienBanKiemKe&loai=<?= $currentLoai ?>"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-amberbrand-500 hover:bg-amberbrand-600 text-white text-xs font-semibold transition">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Quay lại danh sách đợt</span>
                </a>
            </div>
        </div>
    <?php else: ?>
        <!-- Khung thông tin tổng hợp 2 cột chuẩn Module 3 (7/12 Trái + 5/12 Phải) -->
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
            <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-100">
                <!-- Trái (7/12): Thông tin đợt kiểm kê & Kho thực hiện -->
                <div class="lg:col-span-7 p-6">
                    <h2 class="text-sm font-bold text-slate-800 flex items-center gap-2 mb-4">
                        <i class="fa-regular fa-file-lines text-amber-600"></i>
                        Thông tin đợt kiểm kê &amp; Kho lưu trữ
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-3.5 text-sm">
                        <div class="pb-3 border-b border-slate-100">
                            <span class="text-xs font-medium text-slate-500 block">Mã đợt kiểm kê</span>
                            <span class="text-sm font-bold text-slate-900 mt-0.5 block"><?= htmlspecialchars($maDotHienTai, ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="pb-3 border-b border-slate-100">
                            <span class="text-xs font-medium text-slate-500 block">Mã biên bản kiểm kê</span>
                            <span id="metaMaBienBan" class="text-sm font-semibold text-slate-800 mt-0.5 block">
                                <?= $maBienBanHienTai !== '' ? htmlspecialchars($maBienBanHienTai, ENT_QUOTES, 'UTF-8') : '<span class="text-slate-400 font-normal italic">Tự tạo khi xác nhận lô</span>' ?>
                            </span>
                        </div>
                        <div class="pb-3 border-b border-slate-100">
                            <span class="text-xs font-medium text-slate-500 block">Kho kiểm kê</span>
                            <span class="text-sm font-semibold text-slate-800 mt-0.5 block">
                                <?= htmlspecialchars($tenKhoHienTai !== '' ? $tenKhoHienTai : 'Kho', ENT_QUOTES, 'UTF-8') ?>
                                <?php if ($maKhoHienTai !== ''): ?>
                                    <span class="text-xs font-normal text-slate-500">(<?= htmlspecialchars($maKhoHienTai, ENT_QUOTES, 'UTF-8') ?>)</span>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="pb-3 border-b border-slate-100">
                            <span class="text-xs font-medium text-slate-500 block">Thời gian thực hiện</span>
                            <span class="text-sm font-medium text-slate-800 mt-0.5 block tabular-nums">
                                <?= htmlspecialchars($formatDateVN($ngayBatDauDot), ENT_QUOTES, 'UTF-8') ?> – <?= htmlspecialchars($formatDateVN($ngayKetThucDot), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                        <div class="pt-0.5">
                            <span class="text-xs font-medium text-slate-500 block">Loại hàng kiểm kê</span>
                            <span class="text-sm font-semibold text-slate-800 mt-0.5 block">
                                <?= $currentLoai === 'TP' ? 'Thành phẩm (Bánh quy)' : 'Nguyên vật liệu' ?>
                            </span>
                        </div>
                        <div class="pt-0.5">
                            <span class="text-xs font-medium text-slate-500 block">Trạng thái xử lý</span>
                            <div class="mt-1 inline-flex items-center gap-2 text-xs font-semibold <?= $isCompleted ? 'text-emerald-700' : 'text-amber-700' ?>">
                                <span class="w-2.5 h-2.5 rounded-full <?= $isCompleted ? 'bg-emerald-500' : 'bg-amber-500' ?> shrink-0"></span>
                                <span><?= $isCompleted ? 'Hoàn tất' : 'Đang kiểm kê' ?></span>
                                <?php if ($isCompleted): ?>
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-[10px] text-emerald-700">
                                        <i class="fa-solid fa-lock"></i> Đã khóa sổ
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="sm:col-span-2 pt-3 border-t border-slate-100">
                            <span class="text-xs font-medium text-slate-500 block mb-1.5">Thành phần Ban kiểm kê</span>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs">
                                <div class="p-2 rounded-lg bg-slate-50 border border-slate-200/70">
                                    <span class="text-[11px] text-slate-500 block">Trưởng nhóm</span>
                                    <span class="font-semibold text-slate-800"><?= $truongNhomName !== '' ? htmlspecialchars($truongNhomName, ENT_QUOTES, 'UTF-8') : '—' ?></span>
                                </div>
                                <div class="p-2 rounded-lg bg-slate-50 border border-slate-200/70">
                                    <span class="text-[11px] text-slate-500 block">Thành viên</span>
                                    <span class="font-medium text-slate-800"><?= !empty($thanhVienNames) ? htmlspecialchars(implode(', ', $thanhVienNames), ENT_QUOTES, 'UTF-8') : '—' ?></span>
                                </div>
                                <div class="p-2 rounded-lg bg-slate-50 border border-slate-200/70">
                                    <span class="text-[11px] text-slate-500 block">Thủ kho chứng kiến</span>
                                    <span class="font-medium text-slate-800"><?= $thuKhoName !== '' ? htmlspecialchars($thuKhoName, ENT_QUOTES, 'UTF-8') : 'Chưa phân công' ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Phải (5/12): Tiến độ kiểm đếm & Tổng hợp đối soát -->
                <div class="lg:col-span-5 p-6 bg-slate-50/30 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-4 gap-2">
                            <h2 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                                <i class="fa-solid fa-chart-pie text-amber-600"></i>
                                Tiến độ &amp; Đối soát
                            </h2>
                            <span id="progressSummaryBadge" class="text-xs font-bold text-slate-800 tabular-nums">
                                Đang tính...
                            </span>
                        </div>

                        <!-- Thanh tiến độ -->
                        <div class="p-4 rounded-xl bg-amber-50/70 border border-amber-200/70 mb-4">
                            <div class="flex items-center justify-between text-xs mb-2">
                                <span class="font-medium text-slate-600">Tỷ lệ hoàn thành kiểm đếm lô</span>
                                <span id="progressPercentText" class="font-bold text-amber-800 tabular-nums">0%</span>
                            </div>
                            <div class="w-full h-2.5 bg-white rounded-full overflow-hidden border border-amber-200/60">
                                <div id="progressBar" class="h-full bg-amber-500 rounded-full transition-all duration-300" style="width: 0%"></div>
                            </div>
                        </div>

                        <!-- 3 ô tổng hợp đối soát -->
                        <div class="grid grid-cols-3 gap-2.5">
                            <div class="p-3 rounded-lg bg-white border border-slate-200/80">
                                <span class="text-[11px] font-medium text-slate-500 block">Khớp sổ sách</span>
                                <span id="statMatchCount" class="text-base font-bold text-emerald-600 mt-0.5 block tabular-nums">0</span>
                            </div>
                            <div class="p-3 rounded-lg bg-white border border-slate-200/80">
                                <span class="text-[11px] font-medium text-slate-500 block">Có chênh lệch</span>
                                <span id="statDiffCount" class="text-base font-bold text-rose-600 mt-0.5 block tabular-nums">0</span>
                            </div>
                            <div class="p-3 rounded-lg bg-white border border-slate-200/80">
                                <span class="text-[11px] font-medium text-slate-500 block">Chờ kiểm đếm</span>
                                <span id="statPendingCount" class="text-base font-bold text-slate-700 mt-0.5 block tabular-nums">0</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!$isTruongNhom): ?>
            <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 flex items-center gap-2.5 no-print">
                <i class="fa-regular fa-eye text-slate-500 text-sm shrink-0"></i>
                <span>Bạn đang tham gia đợt kiểm kê với vai trò <strong>Thành viên</strong> — chỉ được <strong>Xem</strong> và <strong>In biên bản</strong> để đối chiếu thực địa. Quyền nhập số liệu và chốt biên bản thuộc về <strong>Trưởng nhóm</strong>.</span>
            </div>
        <?php endif; ?>

        <!-- Bảng danh sách lô hàng kiểm kê thực tế -->
        <div class="bg-white rounded-xl border border-slate-200/90 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <i class="fa-solid fa-boxes-stacked text-amber-600 text-base"></i>
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wide">DANH SÁCH LÔ HÀNG KIỂM KÊ THỰC TẾ</h2>
                </div>

                <!-- Popover Bộ lọc & Tìm kiếm lô -->
                <div class="flex items-center gap-2.5 w-full sm:w-auto no-print">
                    <div class="relative" id="lotFilterWrapper">
                        <button type="button" id="btnToggleLotFilter" onclick="toggleLotFilterPopover(event)"
                            class="px-3.5 py-2 text-xs font-semibold border border-slate-200 rounded-lg bg-white hover:bg-slate-50 text-slate-700 inline-flex items-center gap-2 transition cursor-pointer whitespace-nowrap">
                            <i class="fa-solid fa-sliders text-[11px]"></i>
                            <span id="btnToggleLotFilterLabel">Bộ lọc</span>
                            <i class="fa-solid fa-chevron-down text-[10px] text-slate-400"></i>
                        </button>

                        <div id="lotFilterPopover" class="hidden absolute right-0 mt-2 w-64 bg-white rounded-xl border border-slate-200 shadow-xl p-4 z-30 space-y-3.5">
                            <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                                <span class="text-xs font-bold text-slate-800 uppercase tracking-wide">Lọc lô kiểm kê</span>
                                <button type="button" onclick="resetLotFilters()" class="text-xs font-semibold text-amberbrand-600 hover:text-amberbrand-700 cursor-pointer">Đặt lại</button>
                            </div>
                            <div>
                                <label for="filterLotStatus" class="block text-xs font-medium text-slate-600 mb-1">Trạng thái đối soát</label>
                                <select id="filterLotStatus" onchange="onLotFilterChange()"
                                    class="w-full px-3 py-2 text-xs font-medium border border-slate-200 rounded-lg bg-slate-50/70 focus:bg-white text-slate-700 focus:outline-none focus:border-amberbrand-500">
                                    <option value="ALL">Tất cả lô hàng</option>
                                    <option value="PENDING">Chờ kiểm đếm</option>
                                    <option value="CONFIRMED">Đã xác nhận</option>
                                    <option value="DIFF">Có chênh lệch</option>
                                    <option value="MATCH">Khớp sổ sách</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="relative flex-1 sm:w-64">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                        <input type="text" id="lotSearchInput" oninput="onLotFilterChange()"
                            placeholder="Tìm mã lô, tên hàng, vị trí kệ..."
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
                            <th class="py-3 px-2">Vị trí kệ</th>
                            <th class="py-3 px-2 text-right whitespace-nowrap">Tồn sổ sách</th>
                            <th class="py-3 px-2 text-right whitespace-nowrap">SL tốt</th>
                            <th class="py-3 px-2 text-right whitespace-nowrap">SL hỏng</th>
                            <th class="py-3 px-2 text-right whitespace-nowrap">Tổng thực tế</th>
                            <th class="py-3 px-2 text-right whitespace-nowrap">Chênh lệch</th>
                            <th class="py-3 pl-2 pr-4 text-center whitespace-nowrap no-print">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100" id="kiemKeTableBody">
                        <!-- Render bằng JS -->
                    </tbody>
                </table>
            </div>

            <!-- Thanh phân trang & nút hành động -->
            <div class="px-6 py-3.5 bg-slate-50/80 border-t border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3">
                    <div id="lotPaginationInfo" class="text-xs text-slate-500">
                        Đang tải danh sách lô hàng...
                    </div>
                    <div id="lotPaginationControls" class="flex items-center gap-1.5 no-print"></div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 ml-auto no-print">
                    <a href="index.php?page=vBienBanKiemKe&loai=<?= $currentLoai ?>"
                        class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition">
                        <i class="fa-solid fa-arrow-left text-slate-500"></i>
                        <span>Quay lại</span>
                    </a>

                    <button type="button" onclick="printBienBan()"
                        class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer transition">
                        <i class="fa-solid fa-print text-slate-500"></i>
                        <span>In biên bản</span>
                    </button>

                    <?php if ($isTruongNhom): ?>
                    <button type="button" id="btnOpenHoanTatModal" onclick="openHoanTatModal()" <?= $isCompleted ? 'disabled' : '' ?>
                        class="px-4 py-2 rounded-lg text-xs font-semibold inline-flex items-center gap-1.5 transition <?= $isCompleted ? 'bg-slate-200 text-slate-500 cursor-not-allowed' : 'bg-amberbrand-500 hover:bg-amberbrand-600 text-white shadow-sm cursor-pointer' ?>">
                        <i class="fa-solid fa-file-circle-check"></i>
                        <span><?= $isCompleted ? 'Đã hoàn tất kiểm kê' : 'Hoàn tất đợt kiểm kê' ?></span>
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<!-- ==================== KHUNG IN CHUYÊN DỤNG (CHỈ HIỆN KHI IN A4, IN ĐỦ TOÀN BỘ LÔ) ==================== -->
<div id="printBienBanArea" class="hidden"></div>

<!-- ==================== MODAL XÁC NHẬN HOÀN TẤT ĐỢT KIỂM KÊ (CHUẨN MODULE 3) ==================== -->
<div id="hoanTatModal" class="fixed inset-0 bg-slate-900/50 z-50 hidden flex items-center justify-center p-4 no-print">
    <div class="bg-white rounded-xl shadow-xl border border-slate-200 max-w-md w-full overflow-hidden">
        <div class="px-6 py-4 bg-espresso-900 text-white flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-amberbrand-500 flex items-center justify-center text-white">
                    <i class="fa-solid fa-file-circle-check text-sm"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold">Xác nhận hoàn tất kiểm kê</h3>
                    <p class="text-[11px] text-amber-300">Đợt: <?= htmlspecialchars($maDotHienTai, ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>
            <button type="button" onclick="closeHoanTatModal()" class="text-white/70 hover:text-white cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <div class="p-6 space-y-4 text-xs text-slate-600">
            <p class="text-sm font-medium text-slate-800 leading-relaxed">
                Bạn có chắc chắn muốn chốt hoàn tất toàn bộ biên bản kiểm kê cho đợt <strong class="text-slate-900"><?= htmlspecialchars($maDotHienTai, ENT_QUOTES, 'UTF-8') ?></strong>?
            </p>

            <div class="grid grid-cols-3 gap-2.5 text-center">
                <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                    <span class="text-[11px] text-slate-500 block">Tổng số lô</span>
                    <span id="modalSummaryTotal" class="text-sm font-bold text-slate-900 tabular-nums">0</span>
                </div>
                <div class="p-2.5 rounded-lg bg-emerald-50/70 border border-emerald-200">
                    <span class="text-[11px] text-emerald-700 block">Khớp 100%</span>
                    <span id="modalSummaryMatch" class="text-sm font-bold text-emerald-700 tabular-nums">0</span>
                </div>
                <div class="p-2.5 rounded-lg bg-rose-50/70 border border-rose-200">
                    <span class="text-[11px] text-rose-700 block">Chênh lệch</span>
                    <span id="modalSummaryDiff" class="text-sm font-bold text-rose-700 tabular-nums">0</span>
                </div>
            </div>

            <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 leading-relaxed flex items-start gap-2">
                <i class="fa-solid fa-circle-info text-amber-600 mt-0.5 shrink-0"></i>
                <span>Sau khi chốt hoàn tất, toàn bộ số liệu kiểm đếm sẽ được lưu chính thức và khóa sổ để Quản lý kho xử lý chênh lệch.</span>
            </div>
        </div>

        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex justify-end gap-2.5">
            <button type="button" onclick="closeHoanTatModal()"
                class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer">
                Hủy bỏ
            </button>
            <button type="button" id="btnConfirmHoanTat" onclick="confirmHoanTatBienBan()"
                class="px-4 py-2 rounded-lg bg-amberbrand-500 hover:bg-amberbrand-600 text-white text-xs font-semibold cursor-pointer inline-flex items-center gap-1.5 shadow-sm">
                <i class="fa-solid fa-check"></i>
                <span>Xác nhận chốt biên bản</span>
            </button>
        </div>
    </div>
</div>

<!-- ==================== JAVASCRIPT XỬ LÝ GIAO DIỆN (100% CSDL REAL MYSQL) ==================== -->
<script>
    const isDetailView = <?= $isDetailView ? 'true' : 'false' ?>;
    const currentLoai  = <?= json_encode($currentLoai, JSON_UNESCAPED_UNICODE) ?>;
    const rawDots      = <?= json_encode($danhSachDot, JSON_UNESCAPED_UNICODE) ?>;
    const rawItems     = <?= json_encode($itemsFromDB, JSON_UNESCAPED_UNICODE) ?>;
    const isCompleted  = <?= $isCompleted ? 'true' : 'false' ?>;
    const isTruongNhom = <?= $isTruongNhom ? 'true' : 'false' ?>;
    const isReadOnly   = <?= $isReadOnly ? 'true' : 'false' ?>;
    const maDotHienTai = <?= json_encode($maDotHienTai, JSON_UNESCAPED_UNICODE) ?>;
    const maKhoHienTai = <?= json_encode($maKhoHienTai, JSON_UNESCAPED_UNICODE) ?>;
    const printMetaInfo = <?= json_encode([
        'maDot'       => $maDotHienTai,
        'tenDot'      => $tenDotHienTai,
        'maBienBan'   => $maBienBanHienTai,
        'maKho'       => $maKhoHienTai,
        'tenKho'      => $tenKhoHienTai,
        'ngayBatDau'  => $formatDateVN($ngayBatDauDot),
        'ngayKetThuc' => $formatDateVN($ngayKetThucDot),
        'loaiHang'    => $currentLoai === 'TP' ? 'Thành phẩm (Bánh quy)' : 'Nguyên vật liệu',
        'trangThai'   => $isCompleted ? 'Hoàn tất' : 'Đang kiểm kê',
        'truongNhom'  => $truongNhomName,
        'thanhVien'   => implode(', ', $thanhVienNames),
        'thuKho'      => $thuKhoName
    ], JSON_UNESCAPED_UNICODE) ?>;

    let dotCurrentPage = 1;
    const dotPageSize = 10;
    let lotCurrentPage = 1;
    const lotPageSize = 8;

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

    function formatShelfLocation(item) {
        const day = item.day ? String(item.day).trim() : '';
        const ke  = item.ke ? String(item.ke).trim() : '';
        const tang = item.tang ? String(item.tang).trim() : '';
        if (day && ke && tang) {
            return `Dãy ${day} • Kệ ${ke.padStart(2, '0')} • Tầng ${tang}`;
        }
        return item.maViTri || '—';
    }

    function normalizeDotStatus(trangThai) {
        const st = String(trangThai || '').trim();
        if (st.toLowerCase() === 'hủy' || st.toLowerCase() === 'đã hủy') {
            return 'Hủy';
        }
        if (st.toLowerCase().includes('hoàn tất') || st.toLowerCase().includes('hoàn thành') || st === 'Đã duyệt') {
            return 'Hoàn tất';
        }
        return 'Đang kiểm kê';
    }

    function renderDotStatusDot(trangThai) {
        const norm = normalizeDotStatus(trangThai);
        if (norm === 'Hoàn tất') {
            return `
                <span class="inline-flex items-center gap-2 text-xs text-emerald-700 font-semibold whitespace-nowrap">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
                    <span>Hoàn tất</span>
                </span>
            `;
        }
        return `
            <span class="inline-flex items-center gap-2 text-xs text-amber-700 font-semibold whitespace-nowrap">
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0"></span>
                <span>Đang kiểm kê</span>
            </span>
        `;
    }

    // ==================== 2. MÀN HÌNH 1: DANH SÁCH ĐỢT KIỂM KÊ ====================
    function toggleDotFilterPopover(e) {
        if (e) e.stopPropagation();
        document.getElementById('dotFilterPopover')?.classList.toggle('hidden');
    }

    function resetDotFilters() {
        const fs = document.getElementById('filterDotStatus');
        if (fs) fs.value = 'ALL';
        onDotFilterChange();
    }

    function onDotFilterChange() {
        dotCurrentPage = 1;
        const btn = document.getElementById('btnToggleDotFilter');
        const lbl = document.getElementById('btnToggleDotFilterLabel');
        const st = document.getElementById('filterDotStatus')?.value || 'ALL';
        if (btn && lbl) {
            if (st !== 'ALL') {
                lbl.textContent = 'Bộ lọc (1)';
                btn.className = 'px-3.5 py-2 text-xs font-semibold border border-amber-500 rounded-lg bg-amber-50 text-amber-800 inline-flex items-center gap-2 transition cursor-pointer whitespace-nowrap';
            } else {
                lbl.textContent = 'Bộ lọc';
                btn.className = 'px-3.5 py-2 text-xs font-semibold border border-slate-200 rounded-lg bg-white hover:bg-slate-50 text-slate-700 inline-flex items-center gap-2 transition cursor-pointer whitespace-nowrap';
            }
        }
        renderDotListTable();
    }

    function goToDotPage(p) {
        dotCurrentPage = Math.max(1, p);
        renderDotListTable();
    }

    let activeDotTab = 'Đang kiểm kê';

    function switchDotTab(tabName) {
        activeDotTab = tabName === 'Hoàn tất' ? 'Hoàn tất' : 'Đang kiểm kê';
        dotCurrentPage = 1;
        const btnA = document.getElementById('dotTabActive');
        const btnD = document.getElementById('dotTabDone');
        const badgeA = document.getElementById('dotTabCountActive');
        const badgeD = document.getElementById('dotTabCountDone');
        const activeCls = 'dot-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-amber-600 text-amber-700 flex items-center gap-2 transition cursor-pointer focus:outline-none';
        const inactiveCls = 'dot-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-2 transition cursor-pointer focus:outline-none';
        const isA = activeDotTab === 'Đang kiểm kê';
        if (btnA) {
            btnA.className = isA ? activeCls : inactiveCls;
            btnA.setAttribute('aria-selected', isA ? 'true' : 'false');
        }
        if (btnD) {
            btnD.className = !isA ? activeCls : inactiveCls;
            btnD.setAttribute('aria-selected', !isA ? 'true' : 'false');
        }
        if (badgeA) badgeA.className = 'px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums ' + (isA ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700');
        if (badgeD) badgeD.className = 'px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums ' + (!isA ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700');
        renderDotListTable();
    }

    function renderDotListTable() {
        const tbody = document.getElementById('dotTableBody');
        const infoEl = document.getElementById('dotPaginationInfo');
        const ctrlEl = document.getElementById('dotPaginationControls');
        const thCol1 = document.getElementById('thDotCol1');
        if (thCol1) thCol1.textContent = (activeDotTab !== 'Đang kiểm kê') ? 'Mã biên bản / Mã đợt' : 'Mã đợt kiểm kê';
        if (!tbody) return;

        const visibleDots = (rawDots || []).filter(d => normalizeDotStatus(d.trangThai) !== 'Hủy');
        const activeCount = visibleDots.filter(d => normalizeDotStatus(d.trangThai) === 'Đang kiểm kê').length;
        const doneCount = visibleDots.length - activeCount;
        const badgeA = document.getElementById('dotTabCountActive');
        const badgeD = document.getElementById('dotTabCountDone');
        if (badgeA) badgeA.textContent = String(activeCount);
        if (badgeD) badgeD.textContent = String(doneCount);

        if (visibleDots.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="py-10 text-center text-slate-500 text-sm">
                        <i class="fa-regular fa-folder-open text-2xl text-slate-300 block mb-2"></i>
                        Không có đợt kiểm kê được phân công.
                    </td>
                </tr>
            `;
            if (infoEl) infoEl.textContent = 'Hiển thị 0–0 trên tổng số 0 đợt kiểm kê';
            if (ctrlEl) ctrlEl.innerHTML = '';
            return;
        }

        const kw = normalizeSearchText(document.getElementById('dotSearchInput')?.value || '');

        const filtered = visibleDots.filter(d => {
            const normStatus = normalizeDotStatus(d.trangThai);
            if (normStatus !== activeDotTab) return false;
            if (kw !== '') {
                const hay = normalizeSearchText([
                    d.maDotKiemKe || '',
                    d.tenDotKiemKe || '',
                    d.maKho || '',
                    d.tenKho || '',
                    normStatus
                ].join(' '));
                if (!hay.includes(kw)) return false;
            }
            return true;
        });

        const totalItems = filtered.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / dotPageSize));
        if (dotCurrentPage > totalPages) dotCurrentPage = totalPages;

        const startIdx = (dotCurrentPage - 1) * dotPageSize;
        const pageItems = filtered.slice(startIdx, startIdx + dotPageSize);

        if (pageItems.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="py-10 text-center text-slate-500 text-sm">
                        <i class="fa-regular fa-folder-open text-2xl text-slate-300 block mb-2"></i>
                        Không tìm thấy đợt kiểm kê phù hợp với điều kiện lọc.
                    </td>
                </tr>
            `;
        } else {
            tbody.innerHTML = pageItems.map(d => {
                const url = `index.php?page=vBienBanKiemKe&loai=${encodeURIComponent(currentLoai)}&madot=${encodeURIComponent(d.maDotKiemKe || '')}&makho=${encodeURIComponent(d.maKho || '')}`;
                const roleBadge = (d.vaiTroTrongNhom === 'Trưởng nhóm')
                    ? '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-800 border border-amber-200 whitespace-nowrap">Trưởng nhóm</span>'
                    : '<span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-slate-100 text-slate-600 border border-slate-200 whitespace-nowrap">Thành viên (Chỉ xem)</span>';
                return `
                    <tr data-url="${escapeHtml(url)}"
                        class="dot-list-row group cursor-pointer transition hover:bg-slate-50">
                        <td class="py-3.5 pl-4 pr-2 font-semibold text-slate-900 whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <span class="w-1 h-4 rounded-sm bg-transparent group-hover:bg-amberbrand-500 transition"></span>
                                ${activeDotTab !== 'Đang kiểm kê' && d.maBienBan
                                    ? `<div>
                                           <div class="font-semibold text-slate-900">${escapeHtml(d.maBienBan)}</div>
                                           <div class="text-[11px] font-mono text-slate-400 mt-0.5">${escapeHtml(d.maDotKiemKe)}</div>
                                       </div>`
                                    : `<span>${escapeHtml(d.maDotKiemKe)}</span>`}
                            </div>
                        </td>
                        <td class="py-3.5 px-2 font-medium text-slate-900 whitespace-normal">${escapeHtml(d.tenDotKiemKe)}</td>
                        <td class="py-3.5 px-2 text-slate-700 whitespace-normal">
                            <div class="font-medium text-slate-800">${escapeHtml(d.tenKho || '—')}</div>
                            <div class="text-[11px] text-slate-500">${escapeHtml(d.maKho || '')}</div>
                        </td>
                        <td class="py-3.5 px-2 whitespace-nowrap">${roleBadge}</td>
                        <td class="py-3.5 px-2 text-slate-600 whitespace-nowrap tabular-nums">
                            ${formatDateVN(d.ngayBatDau)} – ${formatDateVN(d.ngayKetThuc)}
                        </td>
                        <td class="py-3.5 pl-2 pr-4 whitespace-nowrap">
                            <div class="flex items-center justify-between gap-2">
                                ${renderDotStatusDot(d.trangThai)}
                                <i class="fa-solid fa-chevron-right text-xs text-slate-300 group-hover:text-amberbrand-600 transition"></i>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');

            tbody.querySelectorAll('.dot-list-row').forEach(tr => {
                tr.addEventListener('click', function() {
                    const targetUrl = this.getAttribute('data-url');
                    if (targetUrl) location.href = targetUrl;
                });
            });
        }

        const fromNum = totalItems === 0 ? 0 : startIdx + 1;
        const toNum = Math.min(startIdx + dotPageSize, totalItems);
        if (infoEl) infoEl.textContent = `Hiển thị ${fromNum}–${toNum} trên tổng số ${totalItems} đợt kiểm kê`;

        if (ctrlEl) {
            let html = `
                <button type="button" onclick="goToDotPage(${dotCurrentPage - 1})" ${dotCurrentPage === 1 ? 'disabled' : ''}
                    class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium flex items-center gap-1 ${dotCurrentPage === 1 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-600 hover:bg-slate-50 cursor-pointer'}">
                    <i class="fa-solid fa-chevron-left text-[10px]"></i><span>Trước</span>
                </button>
            `;
            for (let p = 1; p <= totalPages; p++) {
                const cls = p === dotCurrentPage
                    ? 'bg-amberbrand-500 text-white border-amberbrand-500 font-bold shadow-2xs'
                    : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50 font-medium';
                html += `<button type="button" onclick="goToDotPage(${p})" class="w-8 h-8 rounded-lg border text-xs transition cursor-pointer ${cls}">${p}</button>`;
            }
            html += `
                <button type="button" onclick="goToDotPage(${dotCurrentPage + 1})" ${dotCurrentPage === totalPages ? 'disabled' : ''}
                    class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium flex items-center gap-1 ${dotCurrentPage === totalPages ? 'text-slate-300 cursor-not-allowed' : 'text-slate-600 hover:bg-slate-50 cursor-pointer'}">
                    <span>Sau</span><i class="fa-solid fa-chevron-right text-[10px]"></i>
                </button>
            `;
            ctrlEl.innerHTML = html;
        }
    }

    // ==================== 3. MÀN HÌNH 2: TÁC NGHIỆP KIỂM KÊ TỪNG LÔ ====================
    const inventoryData = (Array.isArray(rawItems) ? rawItems : []).map(item => {
        const ton = Number(item.tonSoSach) || 0;
        const daKiem = Number(item.daKiem) === 1;
        const slTot = daKiem ? (Number(item.soLuongTotThucTe) || 0) : null;
        const slHong = daKiem ? (Number(item.soLuongHongThucTe) || 0) : 0;

        return {
            maTonKho: item.maTonKho || '',
            maLo: item.maLo || '',
            maViTri: item.maViTri || '',
            maHang: item.maHang || '',
            tenHang: item.tenHang || '',
            donViTinh: item.donViTinh || '',
            tenKho: item.tenKho || item.maKho || '',
            viTriLabel: formatShelfLocation(item),
            tonSoSach: ton,
            slTot: slTot,
            slHong: slHong,
            daKiem: daKiem,
            tinhTrang: item.tinhTrang || ''
        };
    });

    function computeLotDiff(item) {
        const hasTot = (item.slTot !== null && item.slTot !== '' && !isNaN(Number(item.slTot)));
        if (!hasTot && !item.daKiem) {
            return { counted: false, total: null, diff: null };
        }
        const tot = hasTot ? Number(item.slTot) : 0;
        const hong = (item.slHong !== null && item.slHong !== '' && !isNaN(Number(item.slHong))) ? Number(item.slHong) : 0;
        const total = Math.round((tot + hong) * 100) / 100;
        const diff = Math.round((total - item.tonSoSach) * 100) / 100;
        return { counted: true, total, diff };
    }

    function updateProgressAndStats() {
        const totalLots = inventoryData.length;
        const completedLots = inventoryData.filter(i => i.daKiem).length;
        const percent = totalLots > 0 ? Math.round((completedLots / totalLots) * 100) : 0;

        let matchCount = 0;
        let diffCount = 0;
        let pendingCount = 0;

        inventoryData.forEach(item => {
            const res = computeLotDiff(item);
            if (!res.counted) {
                pendingCount++;
            } else if (Math.abs(res.diff) < 0.001) {
                matchCount++;
            } else {
                diffCount++;
            }
        });

        const badge = document.getElementById('progressSummaryBadge');
        const pctEl = document.getElementById('progressPercentText');
        const barEl = document.getElementById('progressBar');
        const mEl = document.getElementById('statMatchCount');
        const dEl = document.getElementById('statDiffCount');
        const pEl = document.getElementById('statPendingCount');

        if (badge) badge.textContent = `${completedLots} / ${totalLots} lô đã lưu`;
        if (pctEl) pctEl.textContent = `${percent}%`;
        if (barEl) {
            barEl.style.width = `${percent}%`;
            barEl.className = `h-full rounded-full transition-all duration-300 ${percent === 100 && totalLots > 0 ? 'bg-emerald-500' : 'bg-amber-500'}`;
        }
        if (mEl) mEl.textContent = String(matchCount);
        if (dEl) dEl.textContent = String(diffCount);
        if (pEl) pEl.textContent = String(pendingCount);
    }

    function toggleLotFilterPopover(e) {
        if (e) e.stopPropagation();
        document.getElementById('lotFilterPopover')?.classList.toggle('hidden');
    }

    function resetLotFilters() {
        const fs = document.getElementById('filterLotStatus');
        if (fs) fs.value = 'ALL';
        onLotFilterChange();
    }

    function onLotFilterChange() {
        lotCurrentPage = 1;
        const btn = document.getElementById('btnToggleLotFilter');
        const lbl = document.getElementById('btnToggleLotFilterLabel');
        const st = document.getElementById('filterLotStatus')?.value || 'ALL';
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

    function getFilteredLots() {
        const kw = normalizeSearchText(document.getElementById('lotSearchInput')?.value || '');
        const stFilter = document.getElementById('filterLotStatus')?.value || 'ALL';

        return inventoryData.filter(item => {
            const res = computeLotDiff(item);
            if (stFilter === 'PENDING' && item.daKiem) return false;
            if (stFilter === 'CONFIRMED' && !item.daKiem) return false;
            if (stFilter === 'DIFF' && (!res.counted || Math.abs(res.diff) < 0.001)) return false;
            if (stFilter === 'MATCH' && (!res.counted || Math.abs(res.diff) >= 0.001)) return false;

            if (kw !== '') {
                const hay = normalizeSearchText([
                    item.maLo,
                    item.maHang,
                    item.tenHang,
                    item.maViTri,
                    item.viTriLabel,
                    item.tenKho
                ].join(' '));
                if (!hay.includes(kw)) return false;
            }
            return true;
        });
    }

    function renderDiffAndTotalCells(item) {
        const res = computeLotDiff(item);
        const dvt = escapeHtml(item.donViTinh);
        if (!res.counted) {
            return {
                totalHtml: '<span class="text-slate-400 font-normal italic">—</span>',
                diffHtml: '<span class="inline-flex items-center gap-1.5 text-xs text-amber-600 font-medium"><i class="fa-regular fa-clock"></i> Chờ kiểm</span>'
            };
        }

        const totalHtml = `<span class="font-bold text-slate-900 tabular-nums">${res.total.toLocaleString('vi-VN')} ${dvt}</span>`;
        let diffHtml = '';
        if (Math.abs(res.diff) < 0.001) {
            diffHtml = '<span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600"><span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>0 (Khớp)</span>';
        } else if (res.diff > 0) {
            diffHtml = `<span class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-600"><span class="w-2 h-2 rounded-full bg-blue-500 shrink-0"></span>+${res.diff.toLocaleString('vi-VN')} (Thừa)</span>`;
        } else {
            diffHtml = `<span class="inline-flex items-center gap-1.5 text-xs font-semibold text-rose-600"><span class="w-2 h-2 rounded-full bg-rose-500 shrink-0"></span>${res.diff.toLocaleString('vi-VN')} (Thiếu)</span>`;
        }
        return { totalHtml, diffHtml };
    }

    function renderLotTable() {
        const tbody = document.getElementById('kiemKeTableBody');
        const infoEl = document.getElementById('lotPaginationInfo');
        const ctrlEl = document.getElementById('lotPaginationControls');
        if (!tbody) return;

        if (inventoryData.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="9" class="py-10 text-center text-slate-500 text-sm">
                        <i class="fa-regular fa-folder-open text-2xl text-slate-300 block mb-2"></i>
                        Đợt kiểm kê không có lô hàng.
                    </td>
                </tr>
            `;
            if (infoEl) infoEl.textContent = 'Hiển thị 0–0 trên tổng số 0 lô hàng';
            if (ctrlEl) ctrlEl.innerHTML = '';
            updateProgressAndStats();
            return;
        }

        const filtered = getFilteredLots();
        const totalItems = filtered.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / lotPageSize));
        if (lotCurrentPage > totalPages) lotCurrentPage = totalPages;

        const startIdx = (lotCurrentPage - 1) * lotPageSize;
        const pageItems = filtered.slice(startIdx, startIdx + lotPageSize);

        if (pageItems.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="9" class="py-10 text-center text-slate-500 text-sm">
                        <i class="fa-regular fa-folder-open text-2xl text-slate-300 block mb-2"></i>
                        Không tìm thấy lô hàng kiểm kê nào phù hợp.
                    </td>
                </tr>
            `;
        } else {
            tbody.innerHTML = pageItems.map(item => {
                const hasEnteredTot = (item.slTot !== null && item.slTot !== '' && !isNaN(Number(item.slTot)));
                const cells = renderDiffAndTotalCells(item);
                const disabledAttr = isReadOnly ? 'disabled' : '';
                const inputCls = isReadOnly
                    ? 'bg-slate-100 text-slate-500 cursor-not-allowed'
                    : 'bg-white text-slate-900 focus:border-amberbrand-500';
                const dvt = escapeHtml(item.donViTinh);

                return `
                    <tr class="transition ${item.daKiem ? 'bg-amberbrand-50/40' : 'hover:bg-slate-50'}">
                        <td class="py-3 pl-4 pr-2 font-semibold text-slate-900 whitespace-nowrap">
                            ${escapeHtml(item.maLo)}
                            <div class="print-only text-[10px] text-slate-500 font-normal">${item.daKiem ? 'Đã kiểm' : 'Chưa kiểm'}</div>
                        </td>
                        <td class="py-3 px-2 whitespace-normal min-w-[140px]">
                            <div class="font-medium text-slate-900 leading-snug">${escapeHtml(item.tenHang)}</div>
                            <div class="text-[11px] text-slate-400">${escapeHtml(item.maHang)}</div>
                        </td>
                        <td class="py-3 px-2 whitespace-normal min-w-[150px]">
                            <div class="font-medium text-slate-800 leading-snug">${escapeHtml(item.viTriLabel)}</div>
                            <div class="text-[11px] text-slate-500">${escapeHtml(item.tenKho)}</div>
                        </td>
                        <td class="py-3 px-2 text-right font-semibold text-slate-800 whitespace-nowrap tabular-nums">
                            ${item.tonSoSach.toLocaleString('vi-VN')} ${dvt}
                        </td>
                        <td class="py-3 px-2 text-right whitespace-nowrap">
                            <input type="number" min="0" step="any"
                                value="${hasEnteredTot ? escapeHtml(item.slTot) : ''}"
                                placeholder="Nhập SL..."
                                data-maton="${escapeHtml(item.maTonKho)}" data-type="tot" ${disabledAttr}
                                class="w-20 text-right px-2 py-1 border border-slate-300 rounded-lg ${inputCls} font-semibold text-xs focus:outline-none kk-qty-input">
                        </td>
                        <td class="py-3 px-2 text-right whitespace-nowrap">
                            <input type="number" min="0" step="any"
                                value="${(item.slHong !== null && item.slHong !== '') ? escapeHtml(item.slHong) : 0}"
                                placeholder="0"
                                data-maton="${escapeHtml(item.maTonKho)}" data-type="hong" ${disabledAttr}
                                class="w-16 text-right px-2 py-1 border border-slate-300 rounded-lg ${inputCls} ${Number(item.slHong) > 0 ? 'text-rose-600 font-bold' : ''} text-xs focus:outline-none kk-qty-input">
                        </td>
                        <td class="py-3 px-2 text-right whitespace-nowrap kk-total-cell">${cells.totalHtml}</td>
                        <td class="py-3 px-2 text-right whitespace-nowrap kk-diff-cell">${cells.diffHtml}</td>
                        <td class="py-3 pl-2 pr-4 text-center no-print whitespace-nowrap">
                            ${isCompleted ? `
                                <span class="inline-flex items-center gap-1 text-xs text-emerald-700 font-semibold">
                                    <i class="fa-solid fa-lock"></i> Đã chốt
                                </span>
                            ` : (!isTruongNhom ? `
                                <span class="inline-flex items-center gap-1 text-xs text-slate-400 italic">
                                    <i class="fa-regular fa-eye"></i> Chỉ xem
                                </span>
                            ` : `
                                <button type="button" data-maton="${escapeHtml(item.maTonKho)}"
                                    class="btn-xac-nhan-lo px-2.5 py-1.5 rounded-lg ${item.daKiem ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-amberbrand-500 hover:bg-amberbrand-600'} text-white text-xs font-semibold shadow-2xs inline-flex items-center gap-1.5 cursor-pointer transition">
                                    <i class="fa-solid ${item.daKiem ? 'fa-check-double' : 'fa-check'}"></i>
                                    <span>${item.daKiem ? 'Cập nhật' : 'Xác nhận'}</span>
                                </button>
                            `)}
                        </td>
                    </tr>
                `;
            }).join('');
        }

        const fromNum = totalItems === 0 ? 0 : startIdx + 1;
        const toNum = Math.min(startIdx + lotPageSize, totalItems);
        if (infoEl) infoEl.textContent = `Hiển thị ${fromNum}–${toNum} trên tổng số ${totalItems} lô hàng`;

        if (ctrlEl) {
            if (totalPages <= 1) {
                ctrlEl.innerHTML = '';
            } else {
                let html = `
                    <button type="button" onclick="goToLotPage(${lotCurrentPage - 1})" ${lotCurrentPage === 1 ? 'disabled' : ''}
                        class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium flex items-center gap-1 ${lotCurrentPage === 1 ? 'text-slate-300 cursor-not-allowed' : 'bg-white text-slate-600 hover:bg-slate-50 cursor-pointer'}">
                        <i class="fa-solid fa-chevron-left text-[10px]"></i><span>Trước</span>
                    </button>
                `;
                for (let p = 1; p <= totalPages; p++) {
                    const cls = p === lotCurrentPage
                        ? 'bg-amberbrand-500 text-white border-amberbrand-500 font-bold shadow-2xs'
                        : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50 font-medium';
                    html += `<button type="button" onclick="goToLotPage(${p})" class="w-8 h-8 rounded-lg border text-xs transition cursor-pointer ${cls}">${p}</button>`;
                }
                html += `
                    <button type="button" onclick="goToLotPage(${lotCurrentPage + 1})" ${lotCurrentPage === totalPages ? 'disabled' : ''}
                        class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium flex items-center gap-1 ${lotCurrentPage === totalPages ? 'text-slate-300 cursor-not-allowed' : 'bg-white text-slate-600 hover:bg-slate-50 cursor-pointer'}">
                        <span>Sau</span><i class="fa-solid fa-chevron-right text-[10px]"></i>
                    </button>
                `;
                ctrlEl.innerHTML = html;
            }
        }

        updateProgressAndStats();
        if (!isCompleted) {
            attachLotInputEvents();
            attachLotConfirmEvents();
        }
    }

    function attachLotInputEvents() {
        document.querySelectorAll('.kk-qty-input').forEach(input => {
            // Chặn nhập số âm hoặc ký tự khoa học (-, +, e, E)
            input.addEventListener('keydown', e => {
                if (['-', '+', 'e', 'E'].includes(e.key)) {
                    e.preventDefault();
                }
            });

            input.addEventListener('input', function() {
                // Giữ lại số và tối đa 1 dấu chấm thập phân (cho phép số thập phân với đơn vị kg/lít/mét theo UC 5.2)
                let cleaned = this.value.replace(/[^0-9.]/g, '');
                const parts = cleaned.split('.');
                if (parts.length > 2) {
                    cleaned = parts[0] + '.' + parts.slice(1).join('');
                }
                if (this.value !== cleaned) {
                    this.value = cleaned;
                }

                const maTon = this.getAttribute('data-maton');
                const type = this.getAttribute('data-type');
                const item = inventoryData.find(el => el.maTonKho === maTon);
                if (!item) return;

                const rawVal = cleaned.trim();
                if (type === 'tot') {
                    if (rawVal === '') {
                        item.slTot = null;
                    } else {
                        const v = parseFloat(rawVal);
                        item.slTot = (isNaN(v) || v < 0) ? 0 : v;
                    }
                } else if (type === 'hong') {
                    if (rawVal === '') {
                        item.slHong = 0;
                    } else {
                        const v = parseFloat(rawVal);
                        item.slHong = (isNaN(v) || v < 0) ? 0 : v;
                    }
                    this.classList.toggle('text-rose-600', Number(item.slHong) > 0);
                    this.classList.toggle('font-bold', Number(item.slHong) > 0);
                }

                const tr = this.closest('tr');
                if (tr) {
                    const cells = renderDiffAndTotalCells(item);
                    const totalCell = tr.querySelector('.kk-total-cell');
                    const diffCell = tr.querySelector('.kk-diff-cell');
                    if (totalCell) totalCell.innerHTML = cells.totalHtml;
                    if (diffCell) diffCell.innerHTML = cells.diffHtml;
                }
                updateProgressAndStats();
            });
        });
    }

    function attachLotConfirmEvents() {
        document.querySelectorAll('.btn-xac-nhan-lo').forEach(btn => {
            btn.addEventListener('click', async function() {
                const maTon = this.getAttribute('data-maton');
                const item = inventoryData.find(el => el.maTonKho === maTon);
                if (!item) return;

                if (item.slTot === null || item.slTot === '' || isNaN(Number(item.slTot)) || Number(item.slTot) < 0) {
                    if (typeof showToast === 'function') {
                        showToast(`Vui lòng nhập Số lượng tốt thực tế hợp lệ (≥ 0) cho lô ${item.maLo}!`, 'error');
                    }
                    return;
                }

                const slHong = (item.slHong !== null && item.slHong !== '' && !isNaN(Number(item.slHong))) ? Number(item.slHong) : 0;
                if (slHong < 0) {
                    if (typeof showToast === 'function') {
                        showToast(`Số lượng hỏng của lô ${item.maLo} không được âm!`, 'error');
                    }
                    return;
                }

                const origHTML = this.innerHTML;
                this.disabled = true;
                this.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Đang lưu...</span>';

                const body = new URLSearchParams();
                body.append('action', 'xacNhanLo');
                body.append('maDotKiemKe', maDotHienTai);
                body.append('maKho', maKhoHienTai);
                body.append('maLo', item.maLo);
                body.append('maViTri', item.maViTri);
                body.append('slTot', String(item.slTot));
                body.append('slHong', String(slHong));
                body.append('csrf_token', window.csrfToken || '');

                try {
                    const response = await fetch('index.php?page=vBienBanKiemKe&action=xacNhanLo', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: body.toString()
                    });
                    const res = await response.json();

                    if (res.success) {
                        item.daKiem = true;
                        if (res.maBienBan) {
                            const bbEl = document.getElementById('metaMaBienBan');
                            if (bbEl) bbEl.textContent = res.maBienBan;
                        }
                        if (typeof showToast === 'function') {
                            showToast(res.message || `Đã xác nhận kiểm đếm lô ${item.maLo}!`, 'success');
                        }
                        renderLotTable();
                    } else {
                        if (typeof showToast === 'function') {
                            showToast(res.message || 'Không thể lưu số liệu lô hàng!', 'error');
                        }
                        this.disabled = false;
                        this.innerHTML = origHTML;
                    }
                } catch (err) {
                    if (typeof showToast === 'function') {
                        showToast('Lỗi kết nối máy chủ khi lưu lô hàng: ' + err.message, 'error');
                    }
                    this.disabled = false;
                    this.innerHTML = origHTML;
                }
            });
        });
    }

    // ==================== 4. MODAL HOÀN TẤT ĐỢT KIỂM KÊ ====================
    function openHoanTatModal() {
        if (isCompleted) return;
        if (inventoryData.length === 0) {
            if (typeof showToast === 'function') showToast('Đợt kiểm kê không có lô hàng nào để hoàn tất!', 'error');
            return;
        }

        const uncounted = inventoryData.filter(i => i.slTot === null || i.slTot === '' || isNaN(Number(i.slTot)));
        if (uncounted.length > 0) {
            if (typeof showToast === 'function') {
                showToast(`Không thể hoàn tất! Còn ${uncounted.length} lô chưa nhập số lượng tốt thực tế.`, 'error');
            }
            return;
        }

        let matchCount = 0;
        let diffCount = 0;
        inventoryData.forEach(item => {
            const res = computeLotDiff(item);
            if (res.counted && Math.abs(res.diff) < 0.001) matchCount++;
            else diffCount++;
        });

        document.getElementById('modalSummaryTotal').textContent = String(inventoryData.length);
        document.getElementById('modalSummaryMatch').textContent = String(matchCount);
        document.getElementById('modalSummaryDiff').textContent = String(diffCount);
        document.getElementById('hoanTatModal').classList.remove('hidden');
    }

    function closeHoanTatModal() {
        document.getElementById('hoanTatModal')?.classList.add('hidden');
    }

    async function confirmHoanTatBienBan() {
        const btn = document.getElementById('btnConfirmHoanTat');
        const origHTML = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Đang chốt biên bản...</span>';

        const body = new URLSearchParams();
        body.append('action', 'hoanTat');
        body.append('maDotKiemKe', maDotHienTai);
        body.append('maKho', maKhoHienTai);
        body.append('items', JSON.stringify(inventoryData));
        body.append('csrf_token', window.csrfToken || '');

        try {
            const response = await fetch('index.php?page=vBienBanKiemKe&action=hoanTat', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString()
            });
            const res = await response.json();

            if (res.success) {
                closeHoanTatModal();
                if (typeof showToast === 'function') {
                    showToast(res.message || 'Đã chốt hoàn tất biên bản kiểm kê!', 'success');
                }
                setTimeout(() => location.reload(), 750);
            } else {
                if (typeof showToast === 'function') {
                    showToast(res.message || 'Không thể chốt biên bản kiểm kê!', 'error');
                }
                btn.disabled = false;
                btn.innerHTML = origHTML;
            }
        } catch (err) {
            if (typeof showToast === 'function') {
                showToast('Lỗi kết nối máy chủ khi chốt biên bản: ' + err.message, 'error');
            }
            btn.disabled = false;
            btn.innerHTML = origHTML;
        }
    }

    // ==================== 4B. IN BIÊN BẢN (IN ĐỦ TOÀN BỘ LÔ HÀNG, GỌN NỘI DUNG CHÍNH) ====================
    function printBienBan() {
        const printEl = document.getElementById('printBienBanArea');
        if (!printEl) return;

        const maBienBanText = (document.getElementById('metaMaBienBan')?.textContent || printMetaInfo.maBienBan || 'Chưa phát sinh').trim();

        let matchCount = 0;
        let diffCount = 0;
        let pendingCount = 0;

        const sortedPrintItems = [...inventoryData].sort((a, b) =>
            String(a.maViTri || '').localeCompare(String(b.maViTri || ''), 'vi')
        );
        const rowsHtml = sortedPrintItems.map((item, idx) => {
            const res = computeLotDiff(item);
            const dvt = escapeHtml(item.donViTinh || '');
            const hasTot = (item.slTot !== null && item.slTot !== '' && !isNaN(Number(item.slTot)));
            const slTotText = hasTot ? Number(item.slTot).toLocaleString('vi-VN') : '—';
            const slHongVal = (item.slHong !== null && item.slHong !== '' && !isNaN(Number(item.slHong))) ? Number(item.slHong) : 0;
            const slHongText = hasTot || item.daKiem ? slHongVal.toLocaleString('vi-VN') : '—';
            const totalText = res.counted ? `${res.total.toLocaleString('vi-VN')} ${dvt}` : '—';

            let diffText = 'Chờ kiểm';
            if (!res.counted) {
                pendingCount++;
            } else if (Math.abs(res.diff) < 0.001) {
                matchCount++;
                diffText = '0 (Khớp)';
            } else if (res.diff > 0) {
                diffCount++;
                diffText = `+${res.diff.toLocaleString('vi-VN')} (Thừa)`;
            } else {
                diffCount++;
                diffText = `${res.diff.toLocaleString('vi-VN')} (Thiếu)`;
            }

            if (!isCompleted) {
                return `
                    <tr>
                        <td style="text-align:center;">${idx + 1}</td>
                        <td style="font-weight:600; white-space:nowrap;">${escapeHtml(item.maLo)}</td>
                        <td>
                            <div style="font-weight:600;">${escapeHtml(item.tenHang)}</div>
                            <div style="font-size:10px; color:#64748b;">${escapeHtml(item.maHang)}</div>
                        </td>
                        <td>
                            <div>${escapeHtml(item.viTriLabel)}</div>
                            <div style="font-size:10px; color:#64748b;">${escapeHtml(item.tenKho)}</div>
                        </td>
                        <td style="text-align:right; font-weight:600; white-space:nowrap;">${item.tonSoSach.toLocaleString('vi-VN')} ${dvt}</td>
                        <td style="min-width:60px;"></td>
                        <td style="min-width:60px;"></td>
                        <td style="min-width:75px;"></td>
                        <td style="min-width:75px;"></td>
                    </tr>
                `;
            }

            return `
                <tr>
                    <td style="text-align:center;">${idx + 1}</td>
                    <td style="font-weight:600; white-space:nowrap;">${escapeHtml(item.maLo)}</td>
                    <td>
                        <div style="font-weight:600;">${escapeHtml(item.tenHang)}</div>
                        <div style="font-size:10px; color:#64748b;">${escapeHtml(item.maHang)}</div>
                    </td>
                    <td>
                        <div>${escapeHtml(item.viTriLabel)}</div>
                        <div style="font-size:10px; color:#64748b;">${escapeHtml(item.tenKho)}</div>
                    </td>
                    <td style="text-align:right; font-weight:600; white-space:nowrap;">${item.tonSoSach.toLocaleString('vi-VN')} ${dvt}</td>
                    <td style="text-align:right; white-space:nowrap;">${slTotText}</td>
                    <td style="text-align:right; white-space:nowrap;">${slHongText}</td>
                    <td style="text-align:right; font-weight:700; white-space:nowrap;">${totalText}</td>
                    <td style="text-align:right; font-weight:600; white-space:nowrap;">${escapeHtml(diffText)}</td>
                </tr>
            `;
        }).join('');

        const summaryHtml = isCompleted
            ? `<strong>Tổng hợp (${inventoryData.length} lô):</strong> Khớp ${matchCount} • Chênh lệch ${diffCount} • Chờ kiểm ${pendingCount}`
            : `<strong>Tổng số lô cần kiểm đếm:</strong> ${inventoryData.length} lô`;

        printEl.innerHTML = `
            <div style="margin-bottom:8px; border-bottom:1.5px solid #0f172a; padding-bottom:6px; display:flex; justify-content:space-between; align-items:flex-end;">
                <div>
                    <div style="font-size:15px; font-weight:800; text-transform:uppercase;">BIÊN BẢN KIỂM KÊ KHO</div>
                    <div style="font-size:11.5px; font-weight:600; color:#334155; margin-top:1px;">${escapeHtml(printMetaInfo.tenDot || printMetaInfo.maDot)}</div>
                </div>
                <div style="text-align:right; font-size:10.5px; color:#475569;">
                    <div>Mã đợt: <strong>${escapeHtml(printMetaInfo.maDot)}</strong> • Mã BB: <strong>${escapeHtml(maBienBanText)}</strong></div>
                    <div>Trạng thái: <strong>${escapeHtml(printMetaInfo.trangThai)}</strong></div>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:4px 20px; margin-bottom:8px; font-size:10.5px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:6px; padding:6px 10px;">
                <div><strong>Kho kiểm kê:</strong> ${escapeHtml(printMetaInfo.tenKho)} (${escapeHtml(printMetaInfo.maKho)})</div>
                <div><strong>Thời gian thực hiện:</strong> ${escapeHtml(printMetaInfo.ngayBatDau)} – ${escapeHtml(printMetaInfo.ngayKetThuc)}</div>
                <div><strong>Loại hàng kiểm kê:</strong> ${escapeHtml(printMetaInfo.loaiHang)}</div>
                <div>${summaryHtml}</div>
                <div><strong>Trưởng nhóm:</strong> ${escapeHtml(printMetaInfo.truongNhom || '—')}</div>
                <div><strong>Thành viên:</strong> ${escapeHtml(printMetaInfo.thanhVien || '—')}</div>
                <div><strong>Thủ kho chứng kiến:</strong> ${escapeHtml(printMetaInfo.thuKho || '—')}</div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th style="text-align:center; width:34px;">STT</th>
                        <th>Mã lô</th>
                        <th>Tên hàng hóa</th>
                        <th>Vị trí kệ</th>
                        <th style="text-align:right;">Tồn sổ sách</th>
                        <th style="text-align:right;">SL tốt</th>
                        <th style="text-align:right;">SL hỏng</th>
                        <th style="text-align:right;">Tổng thực tế</th>
                        <th style="text-align:right;">Chênh lệch</th>
                    </tr>
                </thead>
                <tbody>
                    ${rowsHtml || '<tr><td colspan="9" style="text-align:center; padding:10px;">Không có lô hàng kiểm kê.</td></tr>'}
                </tbody>
            </table>

            <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:20px; margin-top:12px; text-align:center; font-size:10.5px; break-inside:avoid;">
                <div>
                    <div style="font-weight:700;">Nhóm kiểm kê</div>
                    <div style="color:#64748b; font-size:9.5px;">(Ký, ghi rõ họ tên)</div>
                    <div style="height:34px;"></div>
                </div>
                <div>
                    <div style="font-weight:700;">Thủ kho</div>
                    <div style="color:#64748b; font-size:9.5px;">(Ký, ghi rõ họ tên)</div>
                    <div style="height:34px;"></div>
                </div>
                <div>
                    <div style="font-weight:700;">Quản lý kho</div>
                    <div style="color:#64748b; font-size:9.5px;">(Ký, ghi rõ họ tên)</div>
                    <div style="height:34px;"></div>
                </div>
            </div>
        `;

        window.print();
    }

    // ==================== 5. KHỞI CHẠY GIAO DIỆN ====================
    function initBienBanKiemKeView() {
        if (isDetailView) {
            renderLotTable();
        } else {
            renderDotListTable();
        }

        document.addEventListener('click', function(e) {
            const dotWrap = document.getElementById('dotFilterWrapper');
            const dotPop = document.getElementById('dotFilterPopover');
            if (dotPop && !dotPop.classList.contains('hidden') && dotWrap && !dotWrap.contains(e.target)) {
                dotPop.classList.add('hidden');
            }

            const lotWrap = document.getElementById('lotFilterWrapper');
            const lotPop = document.getElementById('lotFilterPopover');
            if (lotPop && !lotPop.classList.contains('hidden') && lotWrap && !lotWrap.contains(e.target)) {
                lotPop.classList.add('hidden');
            }
        });

        document.getElementById('hoanTatModal')?.addEventListener('click', function(e) {
            if (e.target === this) closeHoanTatModal();
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initBienBanKiemKeView);
    } else {
        initBienBanKiemKeView();
    }
</script>
