<?php
/**
 * =========================================================================
 * VIEW: vDieuPhoiXuatNL.php
 * Chức năng: Điều phối xuất nguyên liệu theo FEFO
 * Use Case: CN008 - Điều phối xuất nguyên liệu theo FEFO
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Kiến trúc: Chuẩn BiscuitWMS MVC Layout
 * =========================================================================
 */
/**
 * @var string     $search
 * @var string     $status
 * @var array      $danhSachYeuCau
 * @var string     $maPhieuYeuCau
 * @var array|null $yeuCauDangChon
 * @var array      $deXuatFefo
 * @var array      $lenhDieuPhoi
 * @var array|null $thongBao
 */
$search         = isset($search) ? (string)$search : '';
$status         = isset($status) ? (string)$status : 'Tất cả';
$danhSachYeuCau = isset($danhSachYeuCau) && is_array($danhSachYeuCau) ? $danhSachYeuCau : [];
$maPhieuYeuCau  = isset($maPhieuYeuCau) ? (string)$maPhieuYeuCau : '';
$yeuCauDangChon = isset($yeuCauDangChon) && is_array($yeuCauDangChon) ? $yeuCauDangChon : null;
$deXuatFefo     = isset($deXuatFefo) && is_array($deXuatFefo) ? $deXuatFefo : [];
$lenhDieuPhoi   = isset($lenhDieuPhoi) && is_array($lenhDieuPhoi) ? $lenhDieuPhoi : [];
$thongBao       = isset($thongBao) && is_array($thongBao) ? $thongBao : null;
$isDetailView   = $maPhieuYeuCau !== '';

$e = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$fmt = static fn($v) => number_format((float)$v, 2, ',', '.');
$listUrl = 'index.php?' . http_build_query([
    'page' => 'vDieuPhoiXuatNL',
    'search' => $search,
    'status' => $status,
]);

$states = ['Chờ điều phối', 'Đã điều phối', 'Hoàn tất', 'Xuất thiếu'];
$badgeColors = [
    'Chờ điều phối' => 'bg-amber-50 text-amber-800 border-amber-200',
    'Đã điều phối'  => 'bg-sky-50 text-sky-800 border-sky-200',
    'Hoàn tất'      => 'bg-emerald-50 text-emerald-800 border-emerald-200',
    'Xuất thiếu'    => 'bg-rose-50 text-rose-800 border-rose-200',
    'Đã hủy'        => 'bg-slate-100 text-slate-700 border-slate-200',
];
$dotColors = [
    'Chờ điều phối' => 'bg-amber-500',
    'Đã điều phối'  => 'bg-sky-500',
    'Hoàn tất'      => 'bg-emerald-500',
    'Xuất thiếu'    => 'bg-rose-500',
    'Đã hủy'        => 'bg-slate-400',
];
$dispatchBadgeColors = [
    'Chờ xuất kho'                    => 'bg-amber-50 text-amber-800 border-amber-200',
    'Hoàn tất xuất kho'                => 'bg-emerald-50 text-emerald-800 border-emerald-200',
    'Hoàn tất xuất kho (Thiếu hàng)'   => 'bg-rose-50 text-rose-800 border-rose-200',
    'Đã hủy'                           => 'bg-slate-100 text-slate-700 border-slate-200',
];
$dispatchDotColors = [
    'Chờ xuất kho'                    => 'bg-amber-500',
    'Hoàn tất xuất kho'                => 'bg-emerald-500',
    'Hoàn tất xuất kho (Thiếu hàng)'   => 'bg-rose-500',
    'Đã hủy'                           => 'bg-slate-400',
];
$detailStatus = (string)($yeuCauDangChon['trangThai'] ?? '');
if ($detailStatus === 'Hoàn tất') {
    foreach ($lenhDieuPhoi as $dispatch) {
        if (($dispatch['trangThai'] ?? '') === 'Hoàn tất xuất kho (Thiếu hàng)') {
            $detailStatus = 'Xuất thiếu';
            break;
        }
    }
}

$need = 0;
$available = 0;
$seen = [];
$canDispatch = !empty($yeuCauDangChon['chiTiet']) && ($yeuCauDangChon['trangThai'] ?? '') === 'Chờ điều phối';
foreach ($deXuatFefo as $d) {
    $need += (float)$d['soLuongYeuCau'];
    if (!isset($seen[$d['maMatHang']])) {
        $available += (float)$d['tongTonKhaDung'];
        $seen[$d['maMatHang']] = true;
    }
    if ($d['conThieu'] > 0.00001) {
        $canDispatch = false;
    }
}
?>
<style>
.erp-table th {
    background-color: #f8fafc;
    color: #64748b;
    font-weight: 600;
    font-size: 0.8125rem;
    border-bottom: 1px solid #e2e8f0;
    white-space: nowrap;
}

.erp-table td {
    border-bottom: 1px solid #f1f5f9;
    font-size: 0.875rem;
    color: #1e293b;
    white-space: nowrap;
}

.erp-table tbody tr:hover td {
    background-color: #fffbeb;
}

.erp-table tbody tr.dispatch-row td {
    transition: background-color 150ms ease;
}
</style>

<div class="max-w-7xl mx-auto space-y-5 pb-6">

    <!-- ==================== TIÊU ĐỀ TRANG ==================== -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
                <span>Quản lý Nguyên liệu</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <?php if ($isDetailView): ?>
                <a href="<?= $e($listUrl) ?>" class="hover:text-amber-600 font-medium transition">Điều phối xuất NVL FEFO</a>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <span class="font-semibold text-slate-800" aria-current="page"><?= $e($maPhieuYeuCau) ?></span>
                <?php else: ?>
                <span class="font-semibold text-slate-800" aria-current="page">Điều phối xuất NVL FEFO</span>
                <?php endif; ?>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Điều phối xuất nguyên liệu</h1>
            <p class="text-sm text-slate-500 mt-1">
                Ưu tiên xuất nguyên liệu gần hết hạn trước và kiểm tra số lượng còn có thể sử dụng.
            </p>
        </div>
        <?php if ($isDetailView): ?>
        <a href="<?= $e($listUrl) ?>"
            class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50">
            <i class="fa-solid fa-arrow-left text-slate-500"></i>
            <span>Trở lại</span>
        </a>
        <?php endif; ?>
    </div>

    <!-- ==================== KHỐI 1: DANH SÁCH PHIẾU YÊU CẦU ==================== -->
    <?php
    $danhSachLenhDaBanHanh = isset($danhSachLenhDaBanHanh) && is_array($danhSachLenhDaBanHanh) ? $danhSachLenhDaBanHanh : [];
    $pendingDispatchCount = 0;
    foreach ($danhSachYeuCau as $rItem) {
        $lbl = $rItem['trangThaiHienThi'] ?? $rItem['trangThai'];
        if ($lbl === 'Chờ điều phối') {
            $pendingDispatchCount++;
        }
    }
    $issuedDispatchCount = count($danhSachLenhDaBanHanh);
    $initialDispatchTab = ($status !== 'Tất cả' && $status !== 'Chờ điều phối') ? 'issued' : 'pending';
    ?>
    <section id="dispatchListSection"
        class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden <?= $isDetailView ? 'hidden' : '' ?>">
        <div class="px-6 pt-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50/40">
            <div class="flex items-center gap-1 -mb-px" role="tablist">
                <button type="button" id="dpxNlTabPending" data-tab="pending" role="tab" aria-selected="<?= $initialDispatchTab === 'pending' ? 'true' : 'false' ?>"
                    class="dpxnl-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 <?= $initialDispatchTab === 'pending' ? 'border-amber-600 text-amber-700' : 'border-transparent text-slate-500 hover:text-slate-800' ?> flex items-center gap-2 transition cursor-pointer focus:outline-none">
                    <i class="fa-solid fa-list-check text-sm"></i>
                    <span>Phiếu yêu cầu chờ điều phối</span>
                    <span id="dpxNlBadgePending" class="px-2 py-0.5 rounded-full text-[11px] font-bold <?= $initialDispatchTab === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700' ?> tabular-nums"><?= $pendingDispatchCount ?></span>
                </button>
                <button type="button" id="dpxNlTabIssued" data-tab="issued" role="tab" aria-selected="<?= $initialDispatchTab === 'issued' ? 'true' : 'false' ?>"
                    class="dpxnl-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 <?= $initialDispatchTab === 'issued' ? 'border-amber-600 text-amber-700' : 'border-transparent text-slate-500 hover:text-slate-800' ?> flex items-center gap-2 transition cursor-pointer focus:outline-none">
                    <i class="fa-solid fa-clock-rotate-left text-sm"></i>
                    <span>Lệnh điều phối đã ban hành</span>
                    <span id="dpxNlBadgeIssued" class="px-2 py-0.5 rounded-full text-[11px] font-bold <?= $initialDispatchTab === 'issued' ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700' ?> tabular-nums"><?= $issuedDispatchCount ?></span>
                </button>
            </div>

            <form id="dispatchSearchForm" method="get" class="flex flex-wrap items-center gap-2.5 pb-2.5 w-full sm:w-auto">
                <input type="hidden" name="page" value="vDieuPhoiXuatNL">
                <select id="dpxNlPendingStatusFilter" aria-label="Lọc trạng thái phiếu"
                    class="<?= $initialDispatchTab === 'pending' ? '' : 'hidden ' ?>px-3 py-2 text-xs font-medium border border-slate-200 rounded-lg bg-white text-slate-700 focus:outline-none focus:border-amber-500">
                    <option value="NEED_DISPATCH" selected>Cần điều phối</option>
                    <option value="Đã điều phối">Đã điều phối</option>
                    <option value="Hoàn tất">Hoàn tất</option>
                    <option value="Xuất thiếu">Xuất thiếu</option>
                    <option value="ALL">Tất cả trạng thái</option>
                </select>
                <select id="dpxNlIssuedStatusFilter" aria-label="Lọc trạng thái lệnh"
                    class="<?= $initialDispatchTab === 'issued' ? '' : 'hidden ' ?>px-3 py-2 text-xs font-medium border border-slate-200 rounded-lg bg-white text-slate-700 focus:outline-none focus:border-amber-500">
                    <option value="ALL">Tất cả trạng thái lệnh</option>
                    <option value="Chờ xuất kho">Chờ xuất kho</option>
                    <option value="Hoàn tất xuất kho">Hoàn tất xuất kho</option>
                    <option value="Hoàn tất xuất kho (Thiếu hàng)">Hoàn tất xuất kho (Thiếu hàng)</option>
                    <option value="Đã hủy">Đã hủy</option>
                </select>
                <div class="relative flex-1 sm:w-64">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                    <input id="dispatchSearchInput" type="text" name="search" value="<?= $e($search) ?>"
                        placeholder="Tìm mã phiếu, phân xưởng, nguyên liệu..."
                        class="w-full pl-8 pr-3 py-2 text-xs border border-slate-200 rounded-lg bg-white text-slate-800 placeholder-slate-400 focus:outline-none focus:border-amber-500">
                </div>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse erp-table">
                <thead id="dpxNlHeadPending" class="<?= $initialDispatchTab === 'pending' ? '' : 'hidden' ?>">
                    <tr>
                        <th class="py-3.5 px-5">Mã phiếu YC</th>
                        <th class="py-3.5 px-4">Đơn vị yêu cầu</th>
                        <th class="py-3.5 px-4">Nguyên liệu</th>
                        <th class="py-3.5 px-4 text-right">Số lượng</th>
                        <th class="py-3.5 px-4">Ngày yêu cầu</th>
                        <th class="py-3.5 px-5">Trạng thái</th>
                    </tr>
                </thead>
                <thead id="dpxNlHeadIssued" class="<?= $initialDispatchTab === 'issued' ? '' : 'hidden' ?>">
                    <tr>
                        <th class="py-3.5 px-5">Mã lệnh ĐP</th>
                        <th class="py-3.5 px-4">Mã phiếu YC</th>
                        <th class="py-3.5 px-4">Nguyên liệu xuất</th>
                        <th class="py-3.5 px-4">Kho xuất</th>
                        <th class="py-3.5 px-4 text-right">SL phân bổ</th>
                        <th class="py-3.5 px-4">Thời gian ĐP</th>
                        <th class="py-3.5 px-5">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($danhSachYeuCau as $r):
                        $url = 'index.php?page=vDieuPhoiXuatNL&maPhieuYeuCau=' . rawurlencode($r['maPhieuYeuCau']) . '&search=' . rawurlencode($search) . '&status=' . rawurlencode($status);
                        $statusLabel = $r['trangThaiHienThi'] ?? $r['trangThai'];
                        $dotClass = $dotColors[$statusLabel] ?? 'bg-slate-400';
                    ?>
                    <tr class="dispatch-row group cursor-pointer transition-colors hover:bg-amber-50"
                        data-tab="pending"
                        data-status="<?= $e($statusLabel) ?>"
                        data-href="<?= $e($url) ?>" tabindex="0">
                        <td class="py-3.5 px-5 font-semibold text-slate-900 whitespace-nowrap">
                            <div class="flex items-center gap-2.5">
                                <span
                                    class="w-1.5 h-4 rounded-sm bg-transparent transition-colors group-hover:bg-amber-600"></span>
                                <span><?= $e($r['maPhieuYeuCau']) ?></span>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-slate-800 font-medium"><?= $e($r['donViYeuCau']) ?></td>
                        <td class="py-3.5 px-4 min-w-52 text-slate-700">
                            <?php if (!$r['chiTiet']): ?>
                            <span class="text-slate-400">Chưa có nguyên liệu</span>
                            <?php else: ?>
                            <div class="space-y-0.5">
                                <?php foreach ($r['chiTiet'] as $d): ?>
                                <div><?= $e($d['tenMatHang']) ?></div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td class="py-3.5 px-4 text-right whitespace-nowrap tabular-nums">
                            <?php if (!$r['chiTiet']): ?>
                            <span class="text-slate-400">—</span>
                            <?php else: ?>
                            <div class="space-y-0.5">
                                <?php foreach ($r['chiTiet'] as $d): ?>
                                <div class="font-semibold text-slate-900"><?= $fmt($d['soLuongYeuCau']) ?> <span class="inline-block w-8 text-left font-normal text-slate-500"><?= $e($d['donViTinh']) ?></span></div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap text-slate-600">
                            <?= $e(date('d/m/Y', strtotime($r['ngayYeuCau']))) ?></td>
                        <td class="py-3.5 px-5 whitespace-nowrap">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-2 text-xs font-medium text-slate-800">
                                    <span class="w-2.5 h-2.5 rounded-full <?= $dotClass ?> shrink-0"></span>
                                    <?= $e($statusLabel) ?>
                                </span>
                                <i class="fa-solid fa-chevron-right text-xs text-slate-300 group-hover:text-amber-600 transition"
                                    title="Điều phối"></i>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                    <?php foreach ($danhSachLenhDaBanHanh as $ord):
                        $ordSt = (string)($ord['trangThai'] ?? 'Chờ xuất kho');
                        $ordDot = $dispatchDotColors[$ordSt] ?? 'bg-slate-400';
                        $ordUrl = 'index.php?page=vDieuPhoiXuatNL&maPhieuYeuCau=' . rawurlencode($ord['maPhieuYeuCau']) . '&search=' . rawurlencode($search) . '&status=' . rawurlencode($status);
                    ?>
                    <tr class="dispatch-row group cursor-pointer transition-colors hover:bg-amber-50"
                        data-tab="issued"
                        data-status="<?= $e($ordSt) ?>"
                        data-href="<?= $e($ordUrl) ?>" tabindex="0">
                        <td class="py-3.5 px-5 font-semibold text-slate-900 whitespace-nowrap">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-4 rounded-sm bg-transparent transition-colors group-hover:bg-amber-600"></span>
                                <span><?= $e($ord['maLenh']) ?></span>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 font-mono text-xs text-slate-700 whitespace-nowrap"><?= $e($ord['maPhieuYeuCau']) ?></td>
                        <td class="py-3.5 px-4 text-slate-700 max-w-[240px]">
                            <div class="truncate font-medium text-slate-800" title="<?= $e($ord['danhSachMatHang'] ?? '') ?>"><?= $e($ord['danhSachMatHang'] ?: '—') ?></div>
                            <div class="text-[11px] text-slate-500"><?= (int)($ord['soDongPhanBo'] ?? 0) ?> dòng lô/kệ</div>
                        </td>
                        <td class="py-3.5 px-4 text-slate-700 whitespace-nowrap">
                            <div class="font-medium text-slate-800"><?= $e($ord['tenKho']) ?></div>
                            <div class="text-[11px] text-slate-500 mt-0.5"><i class="fa-regular fa-user text-slate-400 mr-1"></i><?= $e($ord['nguoiPhuTrachKho'] ?: 'Chưa phân công') ?></div>
                        </td>
                        <td class="py-3.5 px-4 text-right font-semibold text-slate-900 whitespace-nowrap tabular-nums"><?= $fmt($ord['tongPhanBo']) ?></td>
                        <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap"><?= $e(date('d/m/Y H:i', strtotime($ord['ngayDieuPhoi']))) ?></td>
                        <td class="py-3.5 px-5 whitespace-nowrap">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-2 text-xs font-medium text-slate-800">
                                    <span class="w-2.5 h-2.5 rounded-full <?= $ordDot ?> shrink-0"></span>
                                    <?= $e($ordSt) ?>
                                </span>
                                <i class="fa-solid fa-chevron-right text-xs text-slate-300 group-hover:text-amber-600 transition" title="Xem chi tiết lệnh"></i>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                    <tr id="dispatchNoResultsRow" class="<?= ($danhSachYeuCau || $danhSachLenhDaBanHanh) ? 'hidden' : '' ?>">
                        <td colspan="7" class="px-5 py-10 text-center text-slate-400">
                            <i class="fa-solid fa-box-open text-2xl mb-2 block text-slate-300"></i>
                            <span>Không tìm thấy dữ liệu phù hợp.</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div
            class="flex items-center justify-between border-t border-slate-200 bg-slate-50/70 px-5 sm:px-6 py-3 text-xs text-slate-500">
            <span id="rowCount"></span>
            <div id="dpxNlPaginationControls" class="flex items-center gap-1.5"></div>
        </div>
    </section>

    <div id="dispatchDetailView" class="<?= $isDetailView ? 'space-y-5 view-transition-in' : 'hidden space-y-5' ?>">
        <!-- ==================== KHỐI 2: CHI TIẾT PHÂN BỔ FEFO ==================== -->
        <?php if ($maPhieuYeuCau !== '' && !$yeuCauDangChon): ?>
        <div
            class="rounded-xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-800 shadow-sm flex items-center gap-3">
            <i class="fa-solid fa-circle-exclamation text-rose-600 text-lg"></i>
            <span>Không tìm thấy phiếu yêu cầu <strong><?= $e($maPhieuYeuCau) ?></strong>.</span>
            <a href="<?= $e($listUrl) ?>" class="ml-auto shrink-0 font-semibold text-rose-900 hover:underline">Quay lại
                danh sách</a>
        </div>
        <?php elseif ($yeuCauDangChon): ?>

        <section id="dispatch-details" class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div
                class="px-5 sm:px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50/60">
                <div class="flex items-center gap-2.5">
                    <i class="fa-solid fa-boxes-stacked text-amber-600 text-base"></i>
                    <h2 class="text-sm sm:text-base font-bold text-slate-900 uppercase tracking-tight">
                        CHI TIẾT PHÂN BỔ NGUYÊN LIỆU
                    </h2>
                </div>
                <span
                    class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold <?= $badgeColors[$detailStatus] ?? 'bg-slate-100 text-slate-700 border-slate-200' ?>">
                    <span class="w-2 h-2 rounded-full <?= $dotColors[$detailStatus] ?? 'bg-slate-400' ?>"></span>
                    <?= $e($detailStatus) ?>
                </span>
            </div>

            <!-- Thông tin chung dạng lưới chuẩn BiscuitWMS -->
            <div
                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 px-5 sm:px-6 py-4 bg-slate-50/40 border-b border-slate-100 text-sm">
                <div>
                    <span class="text-xs text-slate-500 block">Mã phiếu yêu cầu</span>
                    <strong
                        class="font-mono text-slate-900 mt-0.5 block"><?= $e($yeuCauDangChon['maPhieuYeuCau']) ?></strong>
                </div>
                <div>
                    <span class="text-xs text-slate-500 block">Đơn vị yêu cầu</span>
                    <strong class="text-slate-900 mt-0.5 block"><?= $e($yeuCauDangChon['donViYeuCau']) ?></strong>
                </div>
                <div>
                    <span class="text-xs text-slate-500 block">Ngày yêu cầu / Người đề nghị</span>
                    <strong
                        class="text-slate-900 mt-0.5 block"><?= $e(date('d/m/Y', strtotime($yeuCauDangChon['ngayYeuCau']))) ?></strong>
                    <span class="text-xs text-slate-500"><?= $e($yeuCauDangChon['nguoiYeuCau'] ?? '') ?></span>
                </div>
                <div>
                    <span class="text-xs text-slate-500 block">Lý do xuất</span>
                    <strong
                        class="text-slate-800 font-medium mt-0.5 block"><?= $e($yeuCauDangChon['lyDoXuat'] ?: 'Cấp nguyên liệu theo yêu cầu') ?></strong>
                </div>
            </div>

            <?php if ($yeuCauDangChon['trangThai'] !== 'Chờ điều phối'): ?>
            <?php if (!$lenhDieuPhoi): ?>
            <div class="p-6 text-sm text-slate-500 text-center">Chưa có lệnh điều phối liên kết với phiếu này.</div>
            <?php else: ?>
            <?php foreach ($lenhDieuPhoi as $l): ?>
            <?php
            $dispatchStatus = (string)($l['trangThai'] ?? '');
            $dispatchBadgeColor = $dispatchBadgeColors[$dispatchStatus] ?? 'bg-slate-100 text-slate-700 border-slate-200';
            $dispatchDotColor = $dispatchDotColors[$dispatchStatus] ?? 'bg-slate-400';
            ?>
            <div class="border-b border-slate-200 last:border-b-0">
                <div
                    class="grid grid-cols-1 gap-4 border-b border-slate-100 bg-slate-50 px-5 py-4 text-sm sm:grid-cols-2 lg:grid-cols-4 sm:px-6">
                    <div class="space-y-1">
                        <span class="block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Mã lệnh
                            điều phối</span>
                        <strong class="font-mono text-sm font-bold text-slate-900"><?= $e($l['maLenh']) ?></strong>
                    </div>
                    <div class="space-y-1">
                        <span class="block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Kho điều
                            phối</span>
                        <span class="text-sm text-slate-700"><?= $e($l['tenKhoHienThi']) ?></span>
                    </div>
                    <div class="space-y-1">
                        <span class="block text-[11px] font-semibold uppercase tracking-wide text-slate-500">Thời gian
                            điều phối</span>
                        <span
                            class="text-sm text-slate-700"><?= $e(date('d/m/Y H:i', strtotime($l['ngayDieuPhoi']))) ?></span>
                    </div>
                    <span
                        class="inline-flex items-center gap-2 self-start rounded-full border px-3 py-1.5 text-xs font-semibold <?= $dispatchBadgeColor ?> sm:col-span-2 lg:col-span-1 lg:justify-self-end lg:self-center">
                        <span class="h-2 w-2 rounded-full <?= $dispatchDotColor ?>"></span>
                        <?= $e($dispatchStatus) ?>
                    </span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse erp-table text-xs">
                        <thead>
                            <tr
                                class="bg-slate-100/80 text-slate-700 uppercase font-semibold text-[11px] tracking-wider border-b border-slate-200">
                                <th class="px-5 py-2.5">Nguyên liệu / Lô</th>
                                <th class="px-4 py-2.5">Kho / Vị trí</th>
                                <th class="px-4 py-2.5">Hạn dùng</th>
                                <th class="px-5 py-2.5 text-right">Phân bổ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($l['chiTiet'] as $d): ?>
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-5 py-3">
                                    <strong class="text-slate-900"><?= $e($d['tenNL']) ?></strong>
                                    <div class="text-[11px] font-mono text-slate-500 mt-0.5"><?= $e($d['maLoNL']) ?>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-slate-700"><?= $e($d['tenKho']) ?> ·
                                    <?= $e($d['day'] . ' / ' . $d['ke'] . ' / ' . $d['tang']) ?></td>
                                <td class="px-4 py-3 text-slate-700 whitespace-nowrap">
                                    <?= $e(date('d/m/Y', strtotime($d['hanSuDung']))) ?></td>
                                <td class="px-5 py-3 text-right font-bold text-slate-900 whitespace-nowrap">
                                    <?= $fmt($d['soLuongPhanBo']) ?> <?= $e($d['donViTinh']) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>

            <?php elseif (!$yeuCauDangChon['chiTiet']): ?>
            <div class="m-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                Phiếu chưa có dòng nguyên liệu.
            </div>

            <?php else: ?>
            <!-- Chỉ số tóm tắt tồn khả dụng vs cần xuất -->
            <div
                class="flex flex-wrap items-center gap-3 border-b border-slate-200 px-5 sm:px-6 py-3.5 bg-white text-xs sm:text-sm">
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 flex items-center gap-2">
                    <span class="text-slate-500">Tổng tồn khả dụng:</span>
                    <strong class="text-emerald-700"><?= $fmt($available) ?></strong>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50 px-3.5 py-2 flex items-center gap-2">
                    <span class="text-slate-500">Tổng lượng cần xuất:</span>
                    <strong class="text-slate-900"><?= $fmt($need) ?></strong>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse erp-table text-xs">
                    <thead>
                        <tr
                            class="bg-slate-100/80 text-slate-700 uppercase font-semibold text-[11px] tracking-wider border-b border-slate-200">
                            <th class="px-5 py-3">Nguyên liệu</th>
                            <th class="px-4 py-3">Mã lô / Kho / Vị trí</th>
                            <th class="px-4 py-3">Hạn sử dụng</th>
                            <th class="px-4 py-3 text-right">Tồn khả dụng</th>
                            <th class="px-5 py-3 text-right">Đề xuất phân bổ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($deXuatFefo as $line): ?>
                        <?php if (!$line['phanBo']): ?>
                        <tr class="bg-rose-50/40">
                            <td class="px-5 py-3.5">
                                <strong class="text-slate-900"><?= $e($line['tenMatHang']) ?></strong>
                                <div class="text-[11px] text-slate-500 mt-0.5">Cần <?= $fmt($line['soLuongYeuCau']) ?>
                                    <?= $e($line['donViTinh']) ?></div>
                            </td>
                            <td colspan="3" class="px-4 py-3.5 text-rose-700 font-medium">
                                <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                                Không có lô đạt kiểm định, còn hạn và có tồn khả dụng.
                            </td>
                            <td class="px-5 py-3.5 text-right font-semibold text-rose-700">0
                                <?= $e($line['donViTinh']) ?>
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php foreach ($line['phanBo'] as $i => $p): ?>
                        <tr class="hover:bg-slate-50/70">
                            <?php if ($i === 0): ?>
                            <td rowspan="<?= count($line['phanBo']) ?>"
                                class="px-5 py-3.5 align-top border-r border-slate-100">
                                <strong class="text-slate-900"><?= $e($line['tenMatHang']) ?></strong>
                                <div class="text-[11px] text-slate-500 mt-0.5">Cần <?= $fmt($line['soLuongYeuCau']) ?>
                                    <?= $e($line['donViTinh']) ?></div>
                            </td>
                            <?php endif; ?>
                            <td class="px-4 py-3.5">
                                <strong class="font-mono text-slate-900"><?= $e($p['maLoNL']) ?></strong>
                                <div class="text-[11px] text-slate-500 mt-0.5"><?= $e($p['tenKho']) ?> ·
                                    <?= $e($p['viTri']) ?></div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap text-slate-700">
                                <?= $e(date('d/m/Y', strtotime($p['hanSuDung']))) ?></td>
                            <td class="px-4 py-3.5 text-right text-slate-700 whitespace-nowrap">
                                <?= $fmt($p['soLuongKhaDung']) ?> <?= $e($line['donViTinh']) ?></td>
                            <td class="px-5 py-3.5 text-right font-bold text-amber-900 whitespace-nowrap">
                                <?= $fmt($p['soLuongPhanBo']) ?> <?= $e($line['donViTinh']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if ($line['conThieu'] > 0): ?>
                        <tr class="bg-rose-50/70">
                            <td colspan="5" class="px-5 py-2 text-right font-semibold text-rose-700">
                                Thiếu <?= $fmt($line['conThieu']) ?> <?= $e($line['donViTinh']) ?> — chưa thể điều phối.
                            </td>
                        </tr>
                        <?php endif; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div
                class="flex flex-col gap-3 border-t border-slate-200 bg-slate-50 px-5 sm:px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                <p
                    class="text-sm font-medium flex items-center gap-2 <?= $canDispatch ? 'text-emerald-700' : 'text-rose-700' ?>">
                    <i class="fa-solid <?= $canDispatch ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
                    <span><?= $canDispatch ? 'Đủ nguyên liệu để đáp ứng toàn bộ phiếu yêu cầu.' : 'Số lượng nguyên liệu còn lại chưa đủ; hệ thống chưa thể tạo lệnh.' ?></span>
                </p>
                <form id="dispatchForm" method="post" action="index.php?page=vDieuPhoiXuatNL">
                    <input type="hidden" name="action" value="confirm">
                    <input type="hidden" name="maPhieuYeuCau" value="<?= $e($yeuCauDangChon['maPhieuYeuCau']) ?>">
                    <input type="hidden" name="search" value="<?= $e($search) ?>">
                    <input type="hidden" name="status" value="<?= $e($status) ?>">
                    <input type="hidden" name="csrf_token" value="<?= $e(CsrfHelper::getToken()) ?>">
                    <button id="openDispatchModal" type="button" <?= $canDispatch ? '' : 'disabled' ?>
                        class="inline-flex items-center gap-2 rounded-lg px-5 py-2.5 text-sm font-semibold shadow-sm transition <?= $canDispatch ? 'bg-amber-600 text-white hover:bg-amber-700 cursor-pointer' : 'cursor-not-allowed bg-slate-200 text-slate-400' ?>">
                        <i class="fa-solid fa-check"></i>
                        <span>Điều phối</span>
                    </button>
                </form>
            </div>

            <?php if ($canDispatch): ?>
            <div id="dispatchConfirmModal" role="dialog" aria-modal="true" aria-labelledby="dispatchModalTitle"
                class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
                <div id="dispatchModalCard"
                    class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
                    <div class="flex items-start gap-3.5 border-b border-slate-100 px-6 py-5">
                        <div
                            class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-600">
                            <i class="fa-solid fa-boxes-stacked text-lg"></i>
                        </div>
                        <div class="flex-1">
                            <h3 id="dispatchModalTitle" class="text-base font-bold text-slate-900">Xác nhận điều phối
                                xuất
                                nguyên liệu</h3>
                            <p class="mt-1 text-sm text-slate-600">
                                Tạo lệnh điều phối và giữ tồn cho phiếu <span
                                    class="font-semibold text-slate-900"><?= $e($yeuCauDangChon['maPhieuYeuCau']) ?></span>?
                            </p>
                        </div>
                        <button type="button" data-close-dispatch-modal aria-label="Đóng hộp thoại"
                            class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600">
                            <i class="fa-solid fa-xmark"></i>
                        </button>
                    </div>
                    <div class="space-y-2 bg-slate-50 px-6 py-4 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-slate-500">Đơn vị yêu cầu</span>
                            <span
                                class="text-right font-medium text-slate-800"><?= $e($yeuCauDangChon['donViYeuCau']) ?></span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-slate-500">Tổng lượng cần xuất</span>
                            <span class="font-semibold text-slate-900"><?= $fmt($need) ?></span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-slate-500">Tổng tồn khả dụng</span>
                            <span class="font-semibold text-emerald-700"><?= $fmt($available) ?></span>
                        </div>
                    </div>
                    <div class="flex items-center justify-end gap-2.5 border-t border-slate-100 bg-white px-6 py-4">
                        <button type="button" data-close-dispatch-modal
                            class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                            Hủy
                        </button>
                        <button id="confirmDispatchSubmit" type="button"
                            class="inline-flex items-center gap-2 rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-amber-700">
                            <i class="fa-solid fa-check"></i><span>Xác nhận</span>
                        </button>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </section>
        <?php endif; ?>
    </div>

</div>

<div id="dispatchFlashData" class="hidden" data-message="<?= $e($thongBao['message'] ?? '') ?>"
    data-type="<?= $e(isset($thongBao['type']) ? ($thongBao['type'] === 'success' ? 'success' : 'error') : '') ?>">
</div>

<script>
document.querySelectorAll('.dispatch-row').forEach(r => {
    const go = () => {
        const url = new URL(r.dataset.href, window.location.href);
        const searchInput = document.getElementById('dispatchSearchInput');
        if (searchInput) url.searchParams.set('search', searchInput.value.trim());
        location.href = url.toString();
    };
    r.onclick = go;
    r.onkeydown = e => {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            go();
        }
    };
});

(() => {
    const rows = [...document.querySelectorAll('.dispatch-row')],
        searchForm = document.getElementById('dispatchSearchForm'),
        searchInput = document.getElementById('dispatchSearchInput'),
        noResultsRow = document.getElementById('dispatchNoResultsRow'),
        tabBtns = [...document.querySelectorAll('.dpxnl-tab-btn')],
        size = 10;
    let activeTab = <?= json_encode($initialDispatchTab) ?>;
    let page = 1;
    let filteredRows = rows;
    const totalPages = () => Math.max(1, Math.ceil(filteredRows.length / size));
    const pendingStatusFilter = document.getElementById('dpxNlPendingStatusFilter');
    const issuedStatusFilter = document.getElementById('dpxNlIssuedStatusFilter');
    const headPending = document.getElementById('dpxNlHeadPending');
    const headIssued = document.getElementById('dpxNlHeadIssued');
    const updateTabUI = () => {
        const activeCls = 'dpxnl-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-amber-600 text-amber-700 flex items-center gap-2 transition cursor-pointer focus:outline-none';
        const inactiveCls = 'dpxnl-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-2 transition cursor-pointer focus:outline-none';
        const btnP = document.getElementById('dpxNlTabPending');
        const btnI = document.getElementById('dpxNlTabIssued');
        const badgeP = document.getElementById('dpxNlBadgePending');
        const badgeI = document.getElementById('dpxNlBadgeIssued');
        const isP = activeTab === 'pending';
        if (btnP && btnI) {
            btnP.className = isP ? activeCls : inactiveCls;
            btnP.setAttribute('aria-selected', isP ? 'true' : 'false');
            btnI.className = !isP ? activeCls : inactiveCls;
            btnI.setAttribute('aria-selected', !isP ? 'true' : 'false');
            if (badgeP) badgeP.className = 'px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums ' + (isP ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700');
            if (badgeI) badgeI.className = 'px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums ' + (!isP ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700');
        }
        if (pendingStatusFilter) pendingStatusFilter.classList.toggle('hidden', !isP);
        if (issuedStatusFilter) issuedStatusFilter.classList.toggle('hidden', isP);
        if (headPending) headPending.classList.toggle('hidden', !isP);
        if (headIssued) headIssued.classList.toggle('hidden', isP);
    };
    const render = () => {
        const total = totalPages();
        page = Math.min(page, total);
        rows.forEach(r => r.classList.add('hidden'));
        filteredRows.slice((page - 1) * size, page * size).forEach(r => r.classList.remove('hidden'));
        if (noResultsRow) noResultsRow.classList.toggle('hidden', filteredRows.length > 0);
        document.getElementById('rowCount').textContent = 'Hiển thị ' + filteredRows.length + (activeTab === 'issued' ? ' lệnh' : ' phiếu');
        if (typeof renderWmsPagination === 'function') {
            renderWmsPagination(document.getElementById('dpxNlPaginationControls'), page, total, (p) => {
                page = p;
                render();
            });
        }
    };
    const filterRows = () => {
        const query = searchInput ? searchInput.value.trim().toLocaleLowerCase() : '';
        const pVal = pendingStatusFilter ? pendingStatusFilter.value : 'NEED_DISPATCH';
        const iVal = issuedStatusFilter ? issuedStatusFilter.value : 'ALL';
        filteredRows = rows.filter(r => {
            if (r.dataset.tab !== activeTab) return false;
            if (activeTab === 'pending') {
                if (pVal === 'NEED_DISPATCH' && r.dataset.status !== 'Chờ điều phối') return false;
                if (pVal !== 'NEED_DISPATCH' && pVal !== 'ALL' && r.dataset.status !== pVal) return false;
            } else {
                if (iVal !== 'ALL' && r.dataset.status !== iVal) return false;
            }
            return !query || r.textContent.toLocaleLowerCase().includes(query);
        });
        page = 1;
        render();
    };
    if (pendingStatusFilter) pendingStatusFilter.addEventListener('change', filterRows);
    if (issuedStatusFilter) issuedStatusFilter.addEventListener('change', filterRows);
    tabBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            activeTab = btn.dataset.tab || 'pending';
            updateTabUI();
            filterRows();
        });
    });
    if (searchInput) searchInput.addEventListener('input', filterRows);
    if (searchForm) {
        searchForm.addEventListener('submit', event => {
            event.preventDefault();
            filterRows();
        });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', filterRows);
    } else {
        filterRows();
    }
})();

(() => {
    const modal = document.getElementById('dispatchConfirmModal'),
        openBtn = document.getElementById('openDispatchModal'),
        confirmBtn = document.getElementById('confirmDispatchSubmit'),
        form = document.getElementById('dispatchForm');
    if (!modal || !openBtn || !confirmBtn || !form) return;
    document.body.appendChild(modal);
    let submitting = false;
    const open = () => {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        confirmBtn.focus();
    };
    const close = () => {
        if (submitting) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        openBtn.focus();
    };
    openBtn.addEventListener('click', open);
    modal.querySelectorAll('[data-close-dispatch-modal]').forEach(btn => btn.addEventListener('click', close));
    modal.addEventListener('click', event => {
        if (event.target === modal) close();
    });
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) close();
    });
    confirmBtn.addEventListener('click', () => {
        if (submitting) return;
        submitting = true;
        confirmBtn.disabled = true;
        confirmBtn.classList.add('opacity-75', 'cursor-not-allowed');
        confirmBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Đang xử lý...</span>';
        if (typeof form.requestSubmit === 'function') form.requestSubmit();
        else form.submit();
    });
})();

(() => {
    const flashEl = document.getElementById('dispatchFlashData');
    const msg = flashEl ? (flashEl.dataset.message || '') : '';
    const type = flashEl ? (flashEl.dataset.type || '') : '';
    if (msg) {
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof showToast === 'function') {
                showToast(msg, type || 'success');
            }
        });
    }
})();
</script>