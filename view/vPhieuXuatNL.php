<?php
/**
 * =========================================================================
 * VIEW: vPhieuXuatNL.php
 * Chức năng: Lập phiếu xuất nguyên liệu (Xuất đủ & Xuất thiếu + Biên bản thiếu hàng)
 * Use Case: CN007 - Lập phiếu xuất nguyên liệu
 * Phụ trách: Nhân viên kho (Role: VT03 / NhanVienKho)
 * Kiến trúc: Chuẩn BiscuitWMS MVC Layout (Đồng bộ giao diện vPhieuNhapNL)
 * =========================================================================
 */
$e = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$fmt = static fn($v) => number_format((float)$v, 2, ',', '.');
$stateLabel = static fn($state) => $state === 'Hoàn tất xuất kho (Thiếu hàng)'
    ? 'Hoàn tất (Thiếu hàng)'
    : $state;

$daXuatKhoNay = !empty($chiTiet['daXuatKhoNay']);
$isPending = isset($chiTiet['trangThai']) && $chiTiet['trangThai'] === 'Chờ xuất kho' && !$daXuatKhoNay;
$isDaHoanTat = isset($chiTiet) && !$isPending;
$trangThaiChiTietHienThi = $daXuatKhoNay && (($chiTiet['trangThai'] ?? '') === 'Chờ xuất kho')
    ? 'Đã xuất phần kho này (Chờ kho khác)'
    : ($chiTiet['trangThai'] ?? '');
$linePlan = 0.0;
$lineActual = 0.0;
$hasInsufficientStock = false;
foreach ($dsChiTietKiet as $line) {
    $linePlan += (float)$line['soLuongDuKien'];
    $lineActual += $isPending
        ? (float)$line['soLuongDuKien']
        : (float)($line['soLuongThucXuat'] ?? 0);
    if ($isPending && ((float)$line['slTon'] + 0.00001 < (float)$line['soLuongDuKien'])) {
        $hasInsufficientStock = true;
    }
}

$cmdStates = ['Chờ xuất kho'];
$receiptStates = ['Hoàn tất', 'Hoàn tất xuất kho (Thiếu hàng)'];
$isDetailView = isset($maLenhChon) && $maLenhChon !== '';
$listUrl = 'index.php?' . http_build_query([
    'page' => 'vPhieuXuatNL',
    'search' => $search,
    'status' => $status,
    'receiptStatus' => $receiptStatus,
]);

$maPhieuHienThi = '';
if (!empty($chiTiet['maLenh'])) {
    if (!empty($chiTiet['maPXKKhoNay'])) {
        $maPhieuHienThi = $chiTiet['maPXKKhoNay'];
    } else {
        foreach ($dsPhieuDaLap as $pxRow) {
            if ($pxRow['maLenh'] === $chiTiet['maLenh'] && $pxRow['trangThaiPhieu'] === 'Hoàn tất') {
                $maPhieuHienThi = $pxRow['maPXK'];
                break;
            }
        }
    }
    if ($maPhieuHienThi === '') {
        $maPhieuHienThi = 'PXK-NL-' . date('ym') . '-' . str_pad(substr($chiTiet['maLenh'], -3), 3, '0', STR_PAD_LEFT);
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

    .erp-table tbody tr.order-row td,
    .erp-table tbody tr.receipt-row td {
        transition: background-color 150ms ease;
    }
</style>

<div class="max-w-7xl mx-auto space-y-5 pb-4">
    <!-- ==================== TIÊU ĐỀ TRANG ==================== -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <nav aria-label="Breadcrumb" class="mb-1.5 flex items-center gap-2 text-xs text-slate-500">
                <span>Quản lý Nguyên liệu</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <?php if ($isDetailView): ?>
                <a href="<?= $e($listUrl) ?>" class="font-medium transition hover:text-amber-600">Lập phiếu xuất nguyên liệu</a>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <span class="font-semibold text-slate-800" aria-current="page"><?= $e($maLenhChon) ?></span>
                <?php else: ?>
                <span class="font-semibold text-slate-800" aria-current="page">Lập phiếu xuất nguyên liệu</span>
                <?php endif; ?>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Lập phiếu xuất nguyên liệu</h1>
            <p class="mt-1 text-sm text-slate-500">Kiểm tra số lượng đã lấy tại kệ và xác nhận phiếu xuất nguyên liệu.</p>
        </div>
        <?php if ($isDetailView): ?>
        <a href="<?= $e($listUrl) ?>"
            class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50">
            <i class="fa-solid fa-arrow-left text-slate-500"></i>
            <span>Trở lại</span>
        </a>
        <?php endif; ?>
    </div>

    <div id="issueFlashData" class="hidden"
        data-message="<?= $e($thongBao['message'] ?? '') ?>"
        data-type="<?= $e(isset($thongBao['type']) ? ($thongBao['type'] === 'success' ? 'success' : 'error') : '') ?>">
    </div>

    <!-- ==================== DANH SÁCH GỘP 2 TAB: LỆNH CHỜ XUẤT KHO & PHIẾU XUẤT ĐÃ LẬP ==================== -->
    <div id="exportUnifiedSection"
        class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden <?= $isDetailView ? 'hidden' : '' ?>">
        <div class="px-6 pt-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50/40">
            <div class="flex items-center gap-1 -mb-px" role="tablist">
                <button type="button" id="pxNlTabOrders" data-tab="orders" role="tab" aria-selected="true"
                    class="pxnl-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-amber-600 text-amber-700 flex items-center gap-2 transition cursor-pointer focus:outline-none">
                    <i class="fa-solid fa-list-check text-sm"></i>
                    <span>Lệnh chờ xuất kho</span>
                    <span id="pxNlBadgeOrders" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 tabular-nums"><?= count($dsDieuPhoiXuat) ?></span>
                </button>
                <button type="button" id="pxNlTabReceipts" data-tab="receipts" role="tab" aria-selected="false"
                    class="pxnl-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-2 transition cursor-pointer focus:outline-none">
                    <i class="fa-solid fa-receipt text-sm"></i>
                    <span>Phiếu xuất đã lập</span>
                    <span id="pxNlBadgeReceipts" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-200/80 text-slate-700 tabular-nums"><?= count($dsPhieuDaLap) ?></span>
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 pb-2.5 w-full sm:w-auto">
                <form id="issueSearchForm" method="GET" class="flex flex-wrap items-center gap-2.5 w-full sm:w-auto">
                    <input type="hidden" name="page" value="vPhieuXuatNL">
                    <select id="issueStatusFilter" name="status"
                        class="px-3 py-2 text-xs font-medium border border-slate-200 rounded-lg bg-white text-slate-700 focus:outline-none focus:border-amber-500">
                        <?php foreach (array_merge(['Tất cả'], $cmdStates) as $s): ?>
                        <option value="<?= $e($s) ?>" <?= $status === $s ? 'selected' : '' ?>>
                            <?= $s === 'Tất cả' ? 'Tất cả trạng thái' : $e($stateLabel($s)) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <select id="receiptStatusFilter" name="receiptStatus"
                        class="hidden px-3 py-2 text-xs font-medium border border-slate-200 rounded-lg bg-white text-slate-700 focus:outline-none focus:border-amber-500">
                        <?php foreach (array_merge(['Tất cả'], $receiptStates) as $s): ?>
                        <option value="<?= $e($s) ?>" <?= $receiptStatus === $s ? 'selected' : '' ?>>
                            <?= $s === 'Tất cả' ? 'Tất cả trạng thái' : $e($stateLabel($s)) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="relative flex-1 sm:w-64">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                        <input id="issueSearchInput" type="text" name="search" value="<?= $e($search) ?>"
                            placeholder="Tìm mã lệnh, phiếu, kho, nguyên liệu..."
                            class="w-full pl-8 pr-3 py-2 text-xs border border-slate-200 rounded-lg bg-white text-slate-800 placeholder-slate-400 focus:outline-none focus:border-amber-500">
                    </div>
                </form>
            </div>
        </div>

        <div id="ordersTabPanel">

        <div class="overflow-x-auto">
            <table class="w-full table-fixed text-left border-collapse erp-table">
                <colgroup>
                    <col style="width: 27%">
                    <col style="width: 23%">
                    <col style="width: 18%">
                    <col style="width: 12%">
                    <col style="width: 20%">
                </colgroup>
                <thead>
                    <tr>
                        <th class="py-3.5 px-6">Mã lệnh ĐP / Phiếu yêu cầu</th>
                        <th class="py-3.5 px-4">Đơn vị nhận</th>
                        <th class="py-3.5 px-4">Thời gian điều phối</th>
                        <th class="py-3.5 px-4 text-right">Tổng phân bổ</th>
                        <th class="py-3.5 px-6">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (!empty($dsDieuPhoiXuat)): ?>
                    <?php foreach ($dsDieuPhoiXuat as $r):
                            $url = 'index.php?page=vPhieuXuatNL&maLenh=' . rawurlencode($r['maLenh']) . '&search=' . rawurlencode($search) . '&status=' . rawurlencode($status) . '&receiptStatus=' . rawurlencode($receiptStatus);
                            $rowStatus = $r['trangThai'] === 'Hoàn tất xuất kho (Thiếu hàng)'
                                ? 'Hoàn tất xuất kho (Thiếu hàng)'
                                : $r['trangThai'];
                            $dotClass = $r['trangThai'] === 'Chờ xuất kho'
                                ? 'bg-amber-500'
                                : (str_contains($r['trangThai'], 'Thiếu')
                                    ? 'bg-rose-500'
                                    : ($r['trangThai'] === 'Đã hủy' ? 'bg-slate-400' : 'bg-emerald-500'));
                        ?>
                    <tr data-href="<?= $e($url) ?>" data-status="<?= $e($rowStatus) ?>"
                        data-search="<?= $e(implode(' ', [$r['maLenh'], $r['maPhieuYeuCau'], $r['tenKhoHienThi'], $r['donViYeuCau'], $r['cacNguyenLieu'] ?? ''])) ?>"
                        tabindex="0"
                        class="order-row group cursor-pointer transition-colors hover:bg-amber-50">
                        <td class="py-3.5 px-6 font-semibold text-slate-900 whitespace-nowrap">
                            <div class="flex items-center gap-2.5">
                                <span class="h-4 w-1.5 rounded-sm bg-transparent transition-colors group-hover:bg-amber-600"></span>
                                <div>
                                    <div><?= $e($r['maLenh']) ?></div>
                                    <div class="mt-1 text-xs font-normal text-slate-500"><?= $e($r['maPhieuYeuCau']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-slate-800"><?= $e($r['donViYeuCau']) ?></td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <div class="text-slate-800"><?= $e(date('d/m/Y', strtotime($r['ngayDieuPhoi']))) ?></div>
                            <div class="mt-1 text-xs text-slate-500"><?= $e(date('H:i', strtotime($r['ngayDieuPhoi']))) ?></div>
                        </td>
                        <td class="py-3.5 px-4 text-right font-semibold whitespace-nowrap"><?= $fmt($r['tongPhanBo']) ?>
                        </td>
                        <td class="py-3.5 px-6 whitespace-nowrap">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-2 text-sm font-medium text-slate-800 whitespace-nowrap">
                                    <span class="w-2.5 h-2.5 rounded-full <?= $dotClass ?> shrink-0"></span>
                                    <?= $e($stateLabel($r['trangThai'])) ?>
                                </span>
                                <i class="fa-solid fa-chevron-right text-xs text-slate-300 transition group-hover:text-amber-600"
                                    title="Lập phiếu xuất"></i>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    <tr id="ordersNoResultsRow" class="<?= !empty($dsDieuPhoiXuat) ? 'hidden' : '' ?>">
                        <td colspan="5" class="py-6 px-6 text-center text-slate-500">Chưa tìm thấy lệnh điều phối xuất
                            nguyên liệu nào.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div
            class="flex items-center justify-between border-t border-slate-200 bg-slate-50 px-6 py-2.5 text-xs text-slate-500">
            <span id="ordersCount"></span>
            <div id="ordersPaginationControls" class="flex items-center gap-1.5"></div>
        </div>
    </div>

    <!-- ==================== TAB 2: LỊCH SỬ PHIẾU XUẤT NGUYÊN LIỆU ĐÃ LẬP ==================== -->
    <div id="receiptsTabPanel" class="hidden">
        <div class="overflow-x-auto">
            <table class="w-full table-fixed text-left border-collapse erp-table">
                <thead>
                    <tr>
                        <th class="w-[27%] py-3.5 px-6">Mã phiếu xuất / Mã lệnh ĐP</th>
                        <th class="w-[28%] py-3.5 px-4">Đơn vị nhận</th>
                        <th class="w-[15%] py-3.5 px-4">Ngày giờ xuất</th>
                        <th class="w-[12%] py-3.5 px-4 text-right">Thực xuất</th>
                        <th class="w-[18%] py-3.5 px-6">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (!empty($dsPhieuDaLap)): ?>
                    <?php foreach ($dsPhieuDaLap as $r):
                            $url = 'index.php?page=vPhieuXuatNL&maLenh=' . rawurlencode($r['maLenh']) . '&search=' . rawurlencode($search) . '&status=' . rawurlencode($status) . '&receiptStatus=' . rawurlencode($receiptStatus);
                            $phieuThieu = (float)($r['soLuongThieu'] ?? 0) > 0.00001;
                            $rowStatus = $r['trangThaiPhieu'] === 'Đã hủy'
                                ? 'Đã hủy'
                                : ($phieuThieu
                                    ? 'Hoàn tất xuất kho (Thiếu hàng)'
                                    : $r['trangThaiPhieu']);
                        ?>
                    <tr data-href="<?= $e($url) ?>" data-status="<?= $e($rowStatus) ?>"
                        data-search="<?= $e(implode(' ', [$r['cacKhoNguon'] ?? '', $r['tenKho'] ?? ''])) ?>" tabindex="0"
                        class="receipt-row group cursor-pointer transition-colors hover:bg-amber-50">
                        <td class="py-3.5 px-6 font-semibold text-slate-900 whitespace-nowrap">
                            <div class="flex items-center gap-2.5">
                                <span class="h-4 w-1.5 rounded-sm bg-transparent transition-colors group-hover:bg-amber-600"></span>
                                <div>
                                    <div><?= $e($r['maPXK']) ?></div>
                                    <div class="mt-1 text-xs font-normal text-slate-500"><?= $e($r['maLenh']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="py-3.5 px-4">
                            <div class="text-slate-800 font-medium"><?= $e($r['donViNhan']) ?></div>
                        </td>
                        <td class="py-3.5 px-4 whitespace-nowrap">
                            <div class="text-slate-800"><?= $e(date('d/m/Y', strtotime($r['ngayXuat']))) ?></div>
                            <div class="mt-1 text-xs text-slate-500"><?= $e(date('H:i', strtotime($r['ngayXuat']))) ?></div>
                        </td>
                        <td class="py-3.5 px-4 text-right font-semibold whitespace-nowrap">
                            <?= $fmt($r['tongSoLuong']) ?></td>
                        <td class="py-3.5 px-6 whitespace-nowrap">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-2 text-sm font-medium text-slate-800 whitespace-nowrap">
                                    <span class="w-2.5 h-2.5 rounded-full <?= $phieuThieu ? 'bg-rose-500' : ($r['trangThaiPhieu'] === 'Hoàn tất' ? 'bg-emerald-500' : 'bg-slate-400') ?> shrink-0"></span>
                                    <?= $e($phieuThieu ? 'Hoàn tất (Thiếu hàng)' : $r['trangThaiPhieu']) ?>
                                </span>
                                <i class="fa-solid fa-chevron-right text-xs text-slate-300 transition group-hover:text-amber-600"
                                    title="Xem phiếu xuất"></i>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                    <tr id="receiptsNoResultsRow" class="<?= !empty($dsPhieuDaLap) ? 'hidden' : '' ?>">
                        <td colspan="5" class="py-6 px-6 text-center text-slate-500">Chưa có phiếu xuất nguyên liệu nào
                            phù hợp.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div
            class="flex items-center justify-between border-t border-slate-200 bg-slate-50 px-6 py-2.5 text-xs text-slate-500">
            <span id="receiptsCount"></span>
            <div id="receiptsPaginationControls" class="flex items-center gap-1.5"></div>
        </div>
    </div>
</div>

    <div id="issueDetailView" class="<?= $isDetailView ? 'space-y-5 view-transition-in' : 'hidden space-y-5' ?>">
    <?php if ($chiTiet): ?>
    <form id="issueForm" method="POST" action="index.php?page=vPhieuXuatNL" novalidate
        class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
        <input type="hidden" name="csrf_token" value="<?= $e(CsrfHelper::getToken()) ?>">
        <input type="hidden" name="action" value="luuPhieuXuat">
        <input type="hidden" name="maLenh" value="<?= $e($chiTiet['maLenh']) ?>">
        <input type="hidden" name="search" value="<?= $e($search) ?>">
        <input type="hidden" name="status" value="<?= $e($status) ?>">
        <input type="hidden" name="receiptStatus" value="<?= $e($receiptStatus) ?>">

        <!-- Cột Trái: Chi Tiết Phiếu Xuất Nguyên Liệu -->
        <div id="issue-details"
            class="lg:col-span-5 bg-white rounded-xl border border-slate-200 p-6 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-3.5 gap-2">
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-file-invoice text-amber-600 text-lg"></i>
                        <h3 class="text-base font-bold text-slate-900 whitespace-nowrap">Chi Tiết Phiếu Xuất Nguyên Liệu
                        </h3>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-x-5 gap-y-4 text-sm pt-3.5">
                    <div>
                        <span class="text-slate-500 block text-xs whitespace-nowrap">Mã phiếu xuất</span>
                        <strong class="text-slate-900 mt-1 block whitespace-nowrap"><?= $e($maPhieuHienThi) ?></strong>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-xs whitespace-nowrap">Mã lệnh điều phối</span>
                        <strong
                            class="text-slate-900 mt-1 block whitespace-nowrap"><?= $e($chiTiet['maLenh']) ?></strong>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-xs whitespace-nowrap">Phiếu yêu cầu gốc</span>
                        <strong
                            class="text-slate-900 mt-1 block whitespace-nowrap"><?= $e($chiTiet['maPhieuYeuCau']) ?></strong>
                    </div>
                    <div class="col-span-2">
                        <span class="text-slate-500 block text-xs whitespace-nowrap">Đơn vị nhận hàng</span>
                        <strong class="text-slate-900 mt-1 block"><?= $e($chiTiet['donViYeuCau']) ?></strong>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-xs whitespace-nowrap">Kho xuất nguồn</span>
                        <strong
                            class="text-slate-900 mt-1 block"><?= $e(($chiTiet['cacKhoNguon'] ?? '') ?: $chiTiet['tenKho']) ?></strong>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-xs whitespace-nowrap">Ngày điều phối</span>
                        <strong
                            class="text-slate-900 mt-1 block whitespace-nowrap"><?= $e(date('d/m/Y', strtotime($chiTiet['ngayDieuPhoi']))) ?></strong>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-xs whitespace-nowrap">Thời gian điều phối</span>
                        <strong
                            class="text-slate-900 mt-1 block whitespace-nowrap"><?= $e(date('H:i', strtotime($chiTiet['ngayDieuPhoi']))) ?></strong>
                    </div>
                    <div>
                        <span class="text-slate-500 block text-xs whitespace-nowrap">Người điều phối</span>
                        <strong
                            class="text-slate-900 mt-1 block whitespace-nowrap"><?= $e($chiTiet['tenNguoiDieuPhoi'] ?? 'N/A') ?></strong>
                    </div>
                    <div class="min-w-0">
                        <span class="text-slate-500 block text-xs whitespace-nowrap">Trạng thái lệnh</span>
                        <div class="mt-1 flex min-w-0 items-start gap-2">
                            <span
                                class="mt-1 w-2.5 h-2.5 rounded-full <?= $isPending ? 'bg-amber-500' : (str_contains($chiTiet['trangThai'], 'Thiếu') ? 'bg-rose-500' : 'bg-emerald-500') ?> shrink-0"></span>
                            <span class="min-w-0 break-words text-sm font-medium leading-5 text-slate-800">
                                <?= $e($stateLabel($trangThaiChiTietHienThi)) ?>
                            </span>
                        </div>
                    </div>
                    <div>
                        <label class="block text-slate-600 mb-1.5 text-xs whitespace-nowrap">Tổng dự kiến (Phân
                            bổ)</label>
                        <input type="text" disabled value="<?= $fmt($linePlan) ?>"
                            class="w-full px-3.5 py-2.5 border border-slate-200 rounded-lg bg-slate-50 text-slate-700 font-semibold text-sm">
                    </div>
                    <div>
                        <label class="block text-slate-700 font-medium mb-1.5 text-xs whitespace-nowrap">Tổng thực xuất
                            (*)</label>
                        <div id="totalActualBox"
                            class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg <?= $isDaHoanTat ? 'bg-slate-100 text-slate-600' : 'bg-white text-slate-900' ?> font-bold text-sm">
                            <span id="totalActual"><?= $fmt($isPending ? $linePlan : $lineActual) ?></span>
                        </div>
                    </div>
                    <div class="col-span-2">
                        <label class="block text-slate-600 mb-1.5 text-xs whitespace-nowrap">Lý do xuất kho</label>
                        <input type="text" disabled
                            value="<?= $e($chiTiet['lyDoXuat'] ?: 'Xuất nguyên liệu theo lệnh điều phối') ?>"
                            class="w-full px-3.5 py-2.5 border border-slate-200 rounded-lg bg-slate-50 text-slate-700 text-sm">
                    </div>
                </div>
            </div>
        </div>

        <!-- Cột Phải: Kiểm đếm Lô & Vị trí xuất kho -->
        <div
            class="lg:col-span-7 bg-white rounded-xl border border-slate-200 p-6 shadow-sm flex flex-col justify-between">
            <div class="flex-1 flex flex-col min-h-0">
                <div class="border-b border-slate-100 pb-3 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-table-cells text-amber-600 text-base"></i>
                        <h3 class="text-base font-bold text-slate-900">Danh sách lô &amp; vị trí lấy hàng thực xuất</h3>
                    </div>
                    <span id="shortageBadge"
                        class="hidden inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800">
                        <i class="fa-solid fa-triangle-exclamation text-amber-600"></i>
                        <span>Thiếu: <span id="totalShortage">0,00</span></span>
                    </span>
                </div>

                <?php if ($hasInsufficientStock): ?>
                <div
                    class="mt-3 rounded-lg border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-800 flex items-start gap-2.5">
                    <i class="fa-solid fa-triangle-exclamation text-rose-600 text-sm mt-0.5 shrink-0"></i>
                    <div>
                        <strong class="font-bold block">Tồn thực tế tại kệ không đủ cho một số dòng phân bổ!</strong>
                        <span>Điều chỉnh <strong>Thực xuất ≤ Tồn tại kệ</strong> và nhập <strong>Lý do chênh
                                lệch</strong> để lập phiếu xuất thiếu.</span>
                    </div>
                </div>
                <?php endif; ?>

                <datalist id="shortageReasonsList">
                    <option value="Thiếu hàng tại vị trí lưu kho"></option>
                    <option value="Hàng hư hỏng hoặc rách bao bì"></option>
                    <option value="Chênh lệch khi kiểm đếm thực tế"></option>
                    <option value="Nguyên liệu không đạt chất lượng"></option>
                </datalist>

                <div class="space-y-3 py-3 flex-1 overflow-y-auto max-h-[380px]">
                    <?php if (!empty($dsChiTietKiet)): ?>
                    <?php foreach ($dsChiTietKiet as $i => $line):
                                $plan = (float)$line['soLuongDuKien'];
                                $stock = (float)$line['slTon'];
                                $actual = $isPending ? $plan : (float)($line['soLuongThucXuat'] ?? 0);
                                $short = !$isPending && ($actual + 0.00001 < $plan);
                                $rowInsufficient = $isPending && ($stock + 0.00001 < $plan);
                            ?>
                    <div
                        class="p-3.5 rounded-lg border <?= $rowInsufficient ? 'border-rose-300 bg-rose-50/40' : 'border-slate-200 bg-slate-50/40' ?> space-y-2.5">
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-bold text-slate-900">
                                    <?= $e($line['tenNL']) ?>
                                    <span
                                        class="ml-1.5 text-xs font-mono font-semibold text-amber-800 bg-amber-50 border border-amber-200 px-1.5 py-0.5 rounded"><?= $e($line['maLo']) ?></span>
                                </div>
                                <div class="text-xs text-slate-600 mt-1">
                                    <?= $e($line['tenKho']) ?> • Dãy <?= $e($line['day']) ?> • Kệ <?= $e($line['ke']) ?>
                                    • Tầng <?= $e($line['tang']) ?>
                                    | HSD: <strong><?= $e(date('d/m/Y', strtotime($line['hanSuDung']))) ?></strong>
                                </div>
                                <?php if ($rowInsufficient): ?>
                                <div class="text-xs font-semibold text-rose-600 mt-1 flex items-center gap-1">
                                    <i class="fa-solid fa-triangle-exclamation"></i>
                                    <span>Tồn tại kệ: <?= $fmt($stock) ?> <?= $e($line['donViTinh']) ?> — Không đủ so
                                        với phân bổ <?= $fmt($plan) ?> <?= $e($line['donViTinh']) ?></span>
                                </div>
                                <?php else: ?>
                                <div class="text-xs text-slate-500 mt-1">
                                    Tồn tại kệ: <strong class="text-slate-700"><?= $fmt($stock) ?>
                                        <?= $e($line['donViTinh']) ?></strong>
                                    | Dự kiến phân bổ: <strong class="text-slate-900"><?= $fmt($plan) ?>
                                        <?= $e($line['donViTinh']) ?></strong>
                                </div>
                                <?php endif; ?>
                            </div>

                            <div class="sm:w-40 shrink-0">
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Thực xuất
                                    (<?= $e($line['donViTinh']) ?>)</label>
                                <?php if ($isPending): ?>
                                <input
                                    class="qty-input w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-center font-bold text-sm text-slate-900 focus:border-amber-500 focus:ring-1 focus:ring-amber-500 focus:outline-none"
                                    type="number" min="0" max="<?= $e(min($plan, $stock)) ?>" step="0.01"
                                    value="<?= number_format($plan, 2, '.', '') ?>"
                                    name="soLuongThucXuat[<?= $e($line['maChiTiet']) ?>]" data-plan="<?= $e($plan) ?>"
                                    data-stock="<?= $e($stock) ?>" data-unit="<?= $e($line['donViTinh']) ?>"
                                    data-reason="reason-<?= $i ?>">
                                <div class="rowError hidden mt-1 text-[11px] font-medium text-rose-600"></div>
                                <?php else: ?>
                                <input type="text" disabled value="<?= $fmt($actual) ?> <?= $e($line['donViTinh']) ?>"
                                    class="w-full rounded-lg border border-slate-200 bg-slate-100 px-3 py-2 text-center font-bold text-sm <?= $short ? 'text-amber-700' : 'text-emerald-700' ?> cursor-not-allowed">
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if ($isPending): ?>
                        <div id="reason-<?= $i ?>" class="shortage-reason hidden pt-1">
                            <input type="text" list="shortageReasonsList" maxlength="500"
                                name="lyDoDong[<?= $e($line['maChiTiet']) ?>]"
                                placeholder="Bắt buộc chọn hoặc nhập lý do chênh lệch khi xuất thiếu..."
                                class="reason-input w-full rounded-lg border border-amber-300 bg-amber-50/70 px-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:border-amber-500 focus:ring-1 focus:ring-amber-500 focus:outline-none">
                            <p class="reasonError hidden mt-1 text-[11px] font-medium text-rose-600">Bắt buộc nhập lý do
                                khi thực xuất nhỏ hơn phân bổ.</p>
                        </div>
                        <?php elseif ($short): ?>
                        <div class="pt-1 text-xs font-medium text-amber-800 flex items-center gap-1.5">
                            <i class="fa-solid fa-triangle-exclamation text-amber-600"></i>
                            <span>Lý do thiếu: <?= $e($line['lyDoDong'] ?: 'Đã ghi nhận thiếu hàng') ?></span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <div class="p-4 text-center text-xs text-slate-500 border border-dashed rounded-lg">
                        Lệnh điều phối chưa có dòng chi tiết lô &amp; vị trí nào.
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Nút thao tác giống hệt vPhieuNhapNL -->
            <div class="pt-4 border-t border-slate-200 flex items-center justify-end gap-3 mt-2">
                <button type="button" onclick="window.print()"
                    class="px-4 py-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium flex items-center gap-2 whitespace-nowrap cursor-pointer">
                    <i class="fa-solid fa-print"></i>
                    <span>In phiếu</span>
                </button>

                <?php if ($isDaHoanTat): ?>
                <button type="button" disabled
                    class="px-5 py-2.5 rounded-lg text-sm font-semibold flex items-center gap-2 whitespace-nowrap bg-slate-300 text-slate-600 cursor-not-allowed shadow-none">
                    <i class="fa-solid fa-lock"></i>
                    <span><?= $e($stateLabel($chiTiet['trangThai'])) ?></span>
                </button>
                <?php else: ?>
                <button id="openIssueModal" type="button"
                    class="px-5 py-2.5 rounded-lg text-sm font-semibold flex items-center gap-2 whitespace-nowrap bg-amber-600 hover:bg-amber-700 text-white shadow-sm cursor-pointer">
                    <i class="fa-solid fa-check"></i>
                    <span>Lập phiếu</span>
                </button>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <?php if ($isPending && !empty($dsChiTietKiet)): ?>
    <!-- Modal xác nhận xuất kho -->
    <div id="issueConfirmModal" role="dialog" aria-modal="true" aria-labelledby="issueModalTitle"
        class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
        <div class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
            <div class="flex items-start gap-3.5 border-b border-slate-100 px-6 py-5">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-600">
                    <i class="fa-solid fa-file-export text-lg"></i>
                </div>
                <div class="flex-1">
                    <h3 id="issueModalTitle" class="text-base font-bold text-slate-900">Xác nhận lập phiếu xuất nguyên
                        liệu</h3>
                    <p class="mt-1 text-sm text-slate-600">
                        Lưu phiếu xuất kho cho lệnh <span
                            class="font-semibold text-slate-900"><?= $e($chiTiet['maLenh']) ?></span> và trừ tồn thực tế
                        trên kệ?
                    </p>
                </div>
                <button type="button" data-close-issue-modal aria-label="Đóng hộp thoại"
                    class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-600">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
            <div class="space-y-2 bg-slate-50 px-6 py-4 text-sm">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-slate-500">Đơn vị nhận</span>
                    <span class="text-right font-medium text-slate-800"><?= $e($chiTiet['donViYeuCau']) ?></span>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-slate-500">Tổng dự kiến phân bổ</span>
                    <span class="font-semibold text-slate-900"><?= $fmt($linePlan) ?></span>
                </div>
                <div class="flex items-center justify-between gap-3">
                    <span class="text-slate-500">Tổng thực xuất</span>
                    <span id="modalTotalActual" class="font-bold text-emerald-700"><?= $fmt($linePlan) ?></span>
                </div>
                <div id="modalShortageRow"
                    class="hidden rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900">
                    <i class="fa-solid fa-triangle-exclamation text-amber-600 mr-1.5"></i>
                    Xuất thiếu <strong id="modalTotalShortage">0,00</strong>: hệ thống sẽ tự động lập <strong>Biên bản
                        thiếu hàng</strong> và cập nhật lệnh sang <em>Hoàn tất (Thiếu hàng)</em>.
                </div>
            </div>
            <div class="flex items-center justify-end gap-2.5 border-t border-slate-100 bg-white px-6 py-4">
                <button type="button" data-close-issue-modal
                    class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-50">
                    Hủy
                </button>
                <button id="confirmIssueSubmit" type="button"
                    class="inline-flex items-center gap-2 rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-amber-700">
                    <i class="fa-solid fa-check"></i><span>Xác nhận</span>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <?php elseif ($isDetailView): ?>
    <div class="flex items-center gap-3 rounded-xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-800">
        <i class="fa-solid fa-circle-exclamation text-rose-600"></i>
        <span>Không tìm thấy lệnh điều phối <strong><?= $e($maLenhChon) ?></strong>.</span>
        <a href="<?= $e($listUrl) ?>" class="ml-auto shrink-0 font-semibold text-rose-900 hover:underline">Quay lại danh sách</a>
    </div>
    <?php endif; ?>
</div>
</div>

<script>
const setupPagedRows = (selector, prefix, emptyRowId, searchInput) => {
    const rows = [...document.querySelectorAll(selector)];
    const emptyRow = document.getElementById(emptyRowId);
    const size = 10;
    let page = 1;
    let filteredRows = rows;

    const totalPages = () => Math.max(1, Math.ceil(filteredRows.length / size));
    const render = () => {
        const total = totalPages();
        page = Math.min(page, total);
        rows.forEach(row => row.classList.add('hidden'));
        const start = (page - 1) * size;
        filteredRows.slice(start, start + size).forEach(row => row.classList.remove('hidden'));
        if (emptyRow) emptyRow.classList.toggle('hidden', filteredRows.length > 0);
        const fromNum = filteredRows.length === 0 ? 0 : start + 1;
        const toNum = Math.min(filteredRows.length, start + size);
        const unitLabel = prefix === 'receipts' ? 'phiếu' : 'lệnh';
        document.getElementById(prefix + 'Count').textContent = `Hiển thị ${fromNum}–${toNum} trên tổng số ${filteredRows.length} ${unitLabel}`;
        if (typeof window.renderWmsPagination === 'function') {
            window.renderWmsPagination(document.getElementById(prefix + 'PaginationControls'), page, total, (p) => {
                page = p;
                render();
            });
        }
    };

    rows.forEach(r => {
        const go = () => {
            const url = new URL(r.dataset.href, window.location.href);
            if (searchInput) url.searchParams.set('search', searchInput.value.trim());
            const orderStatus = document.getElementById('issueStatusFilter');
            const receiptStatus = document.getElementById('receiptStatusFilter');
            if (orderStatus) url.searchParams.set('status', orderStatus.value);
            if (receiptStatus) url.searchParams.set('receiptStatus', receiptStatus.value);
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

    return {
        filter(query, status) {
            const normalized = query.trim().toLocaleLowerCase();
            filteredRows = rows.filter(row => {
                const searchableText = `${row.dataset.search || ''} ${row.textContent}`.toLocaleLowerCase();
                const matchesSearch = !normalized || searchableText.includes(normalized);
                const matchesStatus = !status || status === 'Tất cả' || row.dataset.status === status;
                return matchesSearch && matchesStatus;
            });
            page = 1;
            render();
        }
    };
};

(() => {
    const searchForm = document.getElementById('issueSearchForm');
    const searchInput = document.getElementById('issueSearchInput');
    const orderStatusInput = document.getElementById('issueStatusFilter');
    const receiptStatusInput = document.getElementById('receiptStatusFilter');
    const ordersTabPanel = document.getElementById('ordersTabPanel');
    const receiptsTabPanel = document.getElementById('receiptsTabPanel');
    const btnOrders = document.getElementById('pxNlTabOrders');
    const btnReceipts = document.getElementById('pxNlTabReceipts');
    const badgeOrders = document.getElementById('pxNlBadgeOrders');
    const badgeReceipts = document.getElementById('pxNlBadgeReceipts');
    const orderPager = setupPagedRows('.order-row', 'orders', 'ordersNoResultsRow', searchInput);
    const receiptPager = setupPagedRows('.receipt-row', 'receipts', 'receiptsNoResultsRow', searchInput);

    const switchExportTab = (tab) => {
        const isOrders = tab === 'orders';
        const activeCls = 'pxnl-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-amber-600 text-amber-700 flex items-center gap-2 transition cursor-pointer focus:outline-none';
        const inactiveCls = 'pxnl-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-2 transition cursor-pointer focus:outline-none';
        if (ordersTabPanel) {
            if (isOrders) triggerViewTransition(ordersTabPanel, false);
            else ordersTabPanel.classList.add('hidden');
        }
        if (receiptsTabPanel) {
            if (!isOrders) triggerViewTransition(receiptsTabPanel, false);
            else receiptsTabPanel.classList.add('hidden');
        }
        if (orderStatusInput) orderStatusInput.classList.toggle('hidden', !isOrders);
        if (receiptStatusInput) receiptStatusInput.classList.toggle('hidden', isOrders);
        if (btnOrders) {
            btnOrders.className = isOrders ? activeCls : inactiveCls;
            btnOrders.setAttribute('aria-selected', isOrders ? 'true' : 'false');
        }
        if (btnReceipts) {
            btnReceipts.className = !isOrders ? activeCls : inactiveCls;
            btnReceipts.setAttribute('aria-selected', !isOrders ? 'true' : 'false');
        }
        if (badgeOrders) badgeOrders.className = 'px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums ' + (isOrders ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700');
        if (badgeReceipts) badgeReceipts.className = 'px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums ' + (!isOrders ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700');
    };
    document.querySelectorAll('.pxnl-tab-btn').forEach(btn => {
        btn.addEventListener('click', () => switchExportTab(btn.dataset.tab || 'orders'));
    });
    const filter = () => {
        const query = searchInput ? searchInput.value : '';
        const orderStatus = orderStatusInput ? orderStatusInput.value : 'Tất cả';
        const receiptStatus = receiptStatusInput ? receiptStatusInput.value : 'Tất cả';
        document.querySelectorAll('input[type="hidden"][name="search"]').forEach(input => {
            input.value = query;
        });
        document.querySelectorAll('input[type="hidden"][name="status"]').forEach(input => {
            input.value = orderStatus;
        });
        document.querySelectorAll('input[type="hidden"][name="receiptStatus"]').forEach(input => {
            input.value = receiptStatus;
        });
        orderPager.filter(query, orderStatus);
        receiptPager.filter(query, receiptStatus);

        const url = new URL(window.location.href);
        url.searchParams.set('search', query.trim());
        url.searchParams.set('status', orderStatus);
        url.searchParams.set('receiptStatus', receiptStatus);
        window.history.replaceState(null, '', url.toString());
    };

    if (searchInput) searchInput.addEventListener('input', filter);
    if (orderStatusInput) orderStatusInput.addEventListener('change', filter);
    if (receiptStatusInput) receiptStatusInput.addEventListener('change', filter);
    if (searchForm) {
        searchForm.addEventListener('submit', event => {
            event.preventDefault();
            filter();
        });
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', filter);
    } else {
        filter();
    }
})();

(() => {
    const inputs = [...document.querySelectorAll('.qty-input')];
    const form = document.getElementById('issueForm');
    const openBtn = document.getElementById('openIssueModal');
    const modal = document.getElementById('issueConfirmModal');
    const confirmBtn = document.getElementById('confirmIssueSubmit');
    if (!inputs.length || !form || !openBtn || !modal || !confirmBtn) return;
    document.body.appendChild(modal);

    const fmtNum = n => n.toLocaleString('vi-VN', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });

    const inspect = x => {
        const raw = x.value.trim();
        const val = parseFloat(raw);
        const plan = parseFloat(x.dataset.plan) || 0;
        const stock = parseFloat(x.dataset.stock) || 0;
        const empty = raw === '' || Number.isNaN(val);
        const negative = !empty && val < 0;
        const overPlan = !empty && val > plan + 0.00001;
        const overStock = !empty && val > stock + 0.00001;
        return {
            raw,
            val,
            plan,
            stock,
            empty,
            negative,
            overPlan,
            overStock,
            invalid: empty || negative || overPlan || overStock
        };
    };

    const validateRow = (x, showReasonErr = false) => {
        const {
            val,
            plan,
            stock,
            empty,
            negative,
            overPlan,
            overStock,
            invalid
        } = inspect(x);
        const short = !invalid && val < plan - 0.00001;

        const reasonBox = document.getElementById(x.dataset.reason);
        const reasonInput = reasonBox?.querySelector('.reason-input');
        const reasonErr = reasonBox?.querySelector('.reasonError');

        reasonBox?.classList.toggle('hidden', !short);

        if (reasonInput) {
            reasonInput.required = short;
            const missingReason = short && reasonInput.value.trim() === '';
            if (reasonErr) reasonErr.classList.toggle('hidden', !(showReasonErr && missingReason));
            reasonInput.classList.toggle('border-rose-400', showReasonErr && missingReason);
        }

        const error = x.parentElement.querySelector('.rowError');
        if (error) {
            if (negative) {
                error.textContent = 'Số lượng thực xuất không được âm.';
                error.classList.remove('hidden');
            } else if (overPlan) {
                error.textContent = 'Không được vượt lượng phân bổ.';
                error.classList.remove('hidden');
            } else if (overStock) {
                error.textContent = 'Không đủ tồn tại kệ (còn ' + fmtNum(stock) + ' ' + (x.dataset.unit || '') +
                    ').';
                error.classList.remove('hidden');
            } else if (empty) {
                error.textContent = 'Vui lòng nhập số lượng thực xuất.';
                error.classList.remove('hidden');
            } else {
                error.textContent = '';
                error.classList.add('hidden');
            }
        }
        x.classList.toggle('border-rose-400', invalid);
        x.classList.toggle('border-slate-300', !invalid);
    };

    const renderSummary = () => {
        let totalPlan = 0,
            totalActual = 0,
            hasInvalid = false;
        inputs.forEach(x => {
            const st = inspect(x);
            totalPlan += st.plan;
            if (st.invalid) hasInvalid = true;
            else totalActual += st.val;
        });
        const totalShort = Math.max(0, totalPlan - totalActual);

        const totalActualEl = document.getElementById('totalActual');
        if (totalActualEl) totalActualEl.textContent = fmtNum(totalActual);

        const totalShortEl = document.getElementById('totalShortage');
        if (totalShortEl) totalShortEl.textContent = fmtNum(totalShort);

        const shortageBadge = document.getElementById('shortageBadge');
        if (shortageBadge) shortageBadge.classList.toggle('hidden', hasInvalid || totalShort <= 0.00001);

        openBtn.disabled = hasInvalid;
        openBtn.classList.toggle('opacity-50', hasInvalid);
        openBtn.classList.toggle('cursor-not-allowed', hasInvalid);

        return {
            totalActual,
            totalShort,
            hasInvalid
        };
    };

    inputs.forEach(x => {
        x.addEventListener('input', () => {
            validateRow(x, false);
            renderSummary();
        });
        const reasonInput = document.getElementById(x.dataset.reason)?.querySelector('.reason-input');
        reasonInput?.addEventListener('input', () => validateRow(x, false));
    });

    let submitting = false;
    const closeModal = () => {
        if (submitting) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        openBtn.focus();
    };

    openBtn.addEventListener('click', () => {
        inputs.forEach(x => validateRow(x, true));
        const summary = renderSummary();
        if (summary.hasInvalid) return;

        const missingReasonInput = inputs.map(x => {
            const st = inspect(x);
            if (st.val < st.plan - 0.00001) {
                const inp = document.getElementById(x.dataset.reason)?.querySelector(
                    '.reason-input');
                if (inp && inp.value.trim() === '') return inp;
            }
            return null;
        }).find(Boolean);

        if (missingReasonInput) {
            missingReasonInput.focus();
            if (typeof showToast === 'function') {
                showToast('Vui lòng nhập lý do chênh lệch cho các dòng xuất thiếu.', 'error');
            }
            return;
        }

        const modalActual = document.getElementById('modalTotalActual');
        const modalShortRow = document.getElementById('modalShortageRow');
        const modalShortVal = document.getElementById('modalTotalShortage');
        if (modalActual) {
            modalActual.textContent = fmtNum(summary.totalActual);
            modalActual.className = 'font-bold ' + (summary.totalShort > 0.00001 ? 'text-amber-700' :
                'text-emerald-700');
        }
        if (modalShortRow && modalShortVal) {
            modalShortVal.textContent = fmtNum(summary.totalShort);
            modalShortRow.classList.toggle('hidden', summary.totalShort <= 0.00001);
        }

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        confirmBtn.focus();
    });

    modal.querySelectorAll('[data-close-issue-modal]').forEach(btn => btn.addEventListener('click', closeModal));
    modal.addEventListener('click', e => {
        if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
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

    inputs.forEach(x => validateRow(x, false));
    renderSummary();
})();

(() => {
    const flashEl = document.getElementById('issueFlashData');
    const message = flashEl ? (flashEl.dataset.message || '') : '';
    const type = flashEl ? (flashEl.dataset.type || '') : '';
    if (!message) return;

    document.addEventListener('DOMContentLoaded', () => {
        if (typeof showToast === 'function') showToast(message, type || 'success');
    });
})();
</script>