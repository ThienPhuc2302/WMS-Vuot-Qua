<?php
/**
 * =========================================================================
 * VIEW: vPhieuXuatTP.php
 * Chức năng: Danh sách lệnh điều phối & Lịch sử phiếu xuất thành phẩm (UC 4.2)
 * Phụ trách: Nhân viên kho (Role: VT03 / NhanVienKho)
 * Kiến trúc: Chuẩn BiscuitWMS MVC Layout
 * =========================================================================
 */
$totalRecords = (int)($totalRecords ?? count($danhSachLenh ?? []));
$currentPage = (int)($currentPage ?? 1);
$limit = (int)($limit ?? 10);
$totalPages = (int)($totalPages ?? 1);
$fromRecord = (int)($fromRecord ?? 0);
$toRecord = (int)($toRecord ?? 0);

$buildPageUrl = function (array $overrides = []) use (
    $trangThaiFilter, $maKhoFilter, $keyword, $currentPage, $limit
) {
    $state = [
        'action'    => '',
        'lenh'      => '',
        'trangThai' => $trangThaiFilter ?? 'CHO_XUAT',
        'maKho'     => $maKhoFilter ?? '',
        'keyword'   => $keyword ?? '',
        'pg'        => $currentPage,
        'limit'     => $limit,
    ];
    foreach ($overrides as $k => $v) {
        $state[$k] = $v;
    }

    $params = ['page' => 'vPhieuXuatTP'];
    if ($state['action'] !== '') $params['action'] = $state['action'];
    if ($state['lenh'] !== '') $params['lenh'] = $state['lenh'];
    if ($state['trangThai'] !== '' && $state['trangThai'] !== 'CHO_XUAT') $params['trangThai'] = $state['trangThai'];
    if ($state['maKho'] !== '') $params['maKho'] = $state['maKho'];
    if ($state['keyword'] !== '') $params['keyword'] = $state['keyword'];
    if ((int)$state['pg'] > 1) $params['pg'] = (int)$state['pg'];
    if ((int)$state['limit'] !== 10) $params['limit'] = (int)$state['limit'];

    return 'index.php?' . http_build_query($params);
};

$renderPagination = function (
    $totalRecs, $curPg, $totPgs, $fromRec, $toRec, $limVal,
    $unitLabel, $pageParamName, $limitSelectId, $onLimitChangeFn
) use ($buildPageUrl) {
    ?>
    <div class="px-6 py-3.5 border-t border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-600">
        <div class="flex flex-wrap items-center gap-3">
            <span>
                <?php if ($totalRecs > 0): ?>
                    Đang hiển thị <strong class="text-slate-900"><?= $fromRec ?>–<?= $toRec ?></strong> trên tổng <strong class="text-slate-900"><?= $totalRecs ?></strong> <?= htmlspecialchars($unitLabel) ?>
                <?php else: ?>
                    Không có <?= htmlspecialchars($unitLabel) ?> nào
                <?php endif; ?>
            </span>

            <div class="flex items-center gap-1.5">
                <label for="<?= htmlspecialchars($limitSelectId) ?>" class="text-slate-500">Hiển thị:</label>
                <select id="<?= htmlspecialchars($limitSelectId) ?>" onchange="<?= htmlspecialchars($onLimitChangeFn) ?>(this.value)"
                    class="py-1 px-2 text-xs bg-white border border-slate-300 rounded-md text-slate-700 focus:outline-none focus:ring-1 focus:ring-slate-400">
                    <option value="10" <?= $limVal === 10 ? 'selected' : '' ?>>10</option>
                    <option value="20" <?= $limVal === 20 ? 'selected' : '' ?>>20</option>
                    <option value="50" <?= $limVal === 50 ? 'selected' : '' ?>>50</option>
                </select>
            </div>
        </div>

        <?php if ($totalRecs > 0): ?>
            <?php renderWmsPaginationLinks($curPg, $totPgs, fn($pg) => $buildPageUrl([$pageParamName => $pg]), 'Phân trang ' . $unitLabel); ?>
        <?php endif; ?>
    </div>
    <?php
};
?>
<div class="max-w-7xl mx-auto space-y-5 pb-6">

    <!-- HEADER TRANG -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
                <span>Quản lý Thành phẩm</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <span class="font-semibold text-slate-800">Lập phiếu xuất thành phẩm</span>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Lập phiếu xuất thành phẩm</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Thực hiện xuất kho thành phẩm theo lệnh điều phối thuộc kho được phân công
            </p>
        </div>

        <div class="flex items-center gap-2.5 self-start sm:self-auto">
            <button type="button" onclick="window.location.reload()"
                class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold flex items-center gap-1.5 shadow-sm transition cursor-pointer">
                <i class="fa-solid fa-rotate text-slate-400"></i>
                <span>Làm mới</span>
            </button>
        </div>
    </div>

    <!-- KHỐI 1: DANH SÁCH LỆNH ĐIỀU PHỐI XUẤT KHO -->
    <?php
    $isTabDone = ($trangThaiFilter ?? 'CHO_XUAT') === 'DA_HOAN_TAT';
    $countChoXuat = (int)($countChoXuat ?? 0);
    $countDaHoanTat = (int)($countDaHoanTat ?? 0);
    $buildTabUrlTP = function ($tabStatus) use ($keyword, $maKhoFilter, $limit) {
        $params = ['page' => 'vPhieuXuatTP', 'trangThai' => $tabStatus];
        if (!empty($keyword)) $params['keyword'] = $keyword;
        if (!empty($maKhoFilter)) $params['maKho'] = $maKhoFilter;
        if ($limit !== 10) $params['limit'] = $limit;
        return 'index.php?' . http_build_query($params);
    };
    ?>
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 pt-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50/40">
            <div class="flex items-center gap-1 -mb-px" role="tablist">
                <a href="<?= htmlspecialchars($buildTabUrlTP('CHO_XUAT'), ENT_QUOTES, 'UTF-8') ?>" role="tab" aria-selected="<?= !$isTabDone ? 'true' : 'false' ?>"
                    class="px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 <?= !$isTabDone ? 'border-amber-600 text-amber-700' : 'border-transparent text-slate-500 hover:text-slate-800' ?> flex items-center gap-2 transition cursor-pointer focus:outline-none">
                    <i class="fa-solid fa-list-check text-sm"></i>
                    <span>Lệnh chờ xuất kho</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?= !$isTabDone ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700' ?> tabular-nums"><?= $countChoXuat ?></span>
                </a>
                <a href="<?= htmlspecialchars($buildTabUrlTP('DA_HOAN_TAT'), ENT_QUOTES, 'UTF-8') ?>" role="tab" aria-selected="<?= $isTabDone ? 'true' : 'false' ?>"
                    class="px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 <?= $isTabDone ? 'border-amber-600 text-amber-700' : 'border-transparent text-slate-500 hover:text-slate-800' ?> flex items-center gap-2 transition cursor-pointer focus:outline-none">
                    <i class="fa-solid fa-clock-rotate-left text-sm"></i>
                    <span>Phiếu xuất đã lập</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?= $isTabDone ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700' ?> tabular-nums"><?= $countDaHoanTat ?></span>
                </a>
            </div>

            <!-- KHU VỰC BỘ LỌC -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 pb-2.5 w-full lg:w-auto">
                <input type="hidden" id="filterTrangThai" value="<?= htmlspecialchars($trangThaiFilter ?? 'CHO_XUAT', ENT_QUOTES, 'UTF-8') ?>">
                <select id="filterMaKho" onchange="applyFilterLenh()"
                    class="py-2 px-3 text-xs bg-white border border-slate-200 rounded-lg text-slate-700 font-medium focus:outline-none focus:border-amber-500">
                    <option value="">Tất cả kho được phân công</option>
                    <?php foreach (($danhSachKhoPhanCong ?? []) as $kho): ?>
                        <option value="<?= htmlspecialchars((string)($kho['maKho'] ?? '')) ?>" <?= ($maKhoFilter ?? '') === $kho['maKho'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string)($kho['tenKho'] ?? '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <div class="relative w-full sm:w-64">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" id="searchKeyword" value="<?= htmlspecialchars($keyword ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        onkeydown="if(event.key === 'Enter') applyFilterLenh()"
                        placeholder="Tìm mã lệnh, lô, vị trí, đơn vị..."
                        class="w-full pl-8 pr-7 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:border-amber-500">
                    <?php if (!empty($keyword)): ?>
                        <button type="button" onclick="document.getElementById('searchKeyword').value=''; applyFilterLenh();"
                            class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer" title="Xóa từ khóa">
                            <i class="fa-solid fa-xmark text-xs"></i>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse erp-table">
                <thead>
                    <tr>
                        <th class="py-3.5 px-6"><?= $isTabDone ? 'Mã phiếu xuất / Mã lệnh ĐP' : 'Mã lệnh' ?></th>
                        <th class="py-3.5 px-4"><?= $isTabDone ? 'Ngày xuất' : 'Ngày ĐP' ?></th>
                        <th class="py-3.5 px-4">Kho xuất</th>
                        <th class="py-3.5 px-4">Đơn vị nhận</th>
                        <th class="py-3.5 px-4 text-right">Tổng SL</th>
                        <th class="py-3.5 px-6">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($danhSachLenh)): ?>
                        <tr>
                            <td colspan="6" class="py-10 text-center">
                                <div class="max-w-md mx-auto space-y-2">
                                    <i class="fa-solid fa-box-open text-2xl text-slate-300 block"></i>
                                    <p class="text-sm font-bold text-slate-800">Hiện không có lệnh xuất kho nào cần xử lý</p>
                                    <?php if (($trangThaiFilter ?? 'CHO_XUAT') === 'CHO_XUAT'): ?>
                                        <div>
                                            <button type="button" onclick="document.getElementById('filterTrangThai').value='ALL'; applyFilterLenh();"
                                                class="text-xs text-amber-700 hover:text-amber-800 font-semibold underline cursor-pointer">
                                                Xem các lệnh đã hoàn tất
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($danhSachLenh as $row):
                            $daXuatKhoNay = !empty($row['maPXK']);
                            $isChoXuat = in_array($row['trangThai'], ['Chờ xuất', 'Chờ xuất kho']) && !$daXuatKhoNay;
                            $isChoKhoKhac = $daXuatKhoNay && in_array($row['trangThai'], ['Chờ xuất', 'Chờ xuất kho']);
                            $detailUrl = $buildPageUrl(['action' => 'detail', 'lenh' => $row['maLenh']]);
                        ?>
                            <tr onclick="window.location.href='<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>'"
                                class="group hover:bg-amber-50/40 cursor-pointer transition-colors">
                                <td class="py-3.5 px-6 font-mono whitespace-nowrap" title="<?= htmlspecialchars($isTabDone && !empty($row['maPXK']) ? $row['maPXK'] : $row['maLenh']) ?>">
                                    <?php if ($isTabDone && !empty($row['maPXK'])): ?>
                                        <div class="font-semibold text-slate-900"><?= htmlspecialchars((string)($row['maPXK'] ?? '')) ?></div>
                                        <div class="text-[11px] text-slate-400 mt-0.5"><?= htmlspecialchars((string)($row['maLenh'] ?? '')) ?></div>
                                    <?php else: ?>
                                        <span class="font-semibold text-slate-900"><?= htmlspecialchars((string)($row['maLenh'] ?? '')) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">
                                    <?php
                                        $ngayHienThi = ($isTabDone && !empty($row['ngayXuatThucTe'])) ? $row['ngayXuatThucTe'] : ($row['ngayDieuPhoi'] ?? '');
                                        echo !empty($ngayHienThi) ? date('d/m/Y H:i', strtotime($ngayHienThi)) : 'N/A';
                                    ?>
                                </td>
                                <td class="py-3.5 px-4 text-slate-800" title="<?= htmlspecialchars((string)($row['tenKho'] ?? '')) ?>">
                                    <?= htmlspecialchars((string)($row['tenKho'] ?? '')) ?>
                                </td>
                                <td class="py-3.5 px-4 text-slate-800" title="<?= htmlspecialchars((string)($row['donViYeuCau'] ?? '')) ?>">
                                    <?= htmlspecialchars((string)($row['donViYeuCau'] ?? '')) ?>
                                </td>
                                <td class="py-3.5 px-4 text-right font-semibold text-slate-900 whitespace-nowrap">
                                    <?= number_format((float)$row['tongSoLuongPhanBo'], 0) ?>
                                </td>
                                <td class="py-3.5 px-6 whitespace-nowrap">
                                    <div class="flex items-center justify-between gap-2">
                                        <?php if ($isChoXuat): ?>
                                            <span class="inline-flex items-center gap-1.5 font-semibold text-amber-700">
                                                <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                                Chờ xuất kho
                                            </span>
                                        <?php elseif ($isChoKhoKhac): ?>
                                            <span class="inline-flex items-center gap-1.5 font-semibold text-sky-700">
                                                <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                                                Đã xuất (Chờ kho khác)
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1.5 font-semibold text-emerald-700">
                                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                                Đã hoàn tất
                                            </span>
                                        <?php endif; ?>
                                        <i class="fa-solid fa-chevron-right text-xs text-slate-300 group-hover:text-amber-600 transition"></i>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php $renderPagination($totalRecords, $currentPage, $totalPages, $fromRecord, $toRecord, $limit, 'lệnh', 'pg', 'pageSizeSelect', 'changePageSize'); ?>
    </div>
</div>

<script>
function buildUc42Url(overrides = {}) {
    const state = {
        keyword: document.getElementById('searchKeyword') ? document.getElementById('searchKeyword').value.trim() : '',
        trangThai: document.getElementById('filterTrangThai') ? document.getElementById('filterTrangThai').value.trim() : 'CHO_XUAT',
        maKho: document.getElementById('filterMaKho') ? document.getElementById('filterMaKho').value.trim() : '',
        pg: <?= (int)$currentPage ?>,
        limit: document.getElementById('pageSizeSelect') ? (parseInt(document.getElementById('pageSizeSelect').value, 10) || 10) : 10,
        ...overrides
    };

    const params = ['page=vPhieuXuatTP'];
    if (state.trangThai && state.trangThai !== 'CHO_XUAT') params.push('trangThai=' + encodeURIComponent(state.trangThai));
    if (state.maKho) params.push('maKho=' + encodeURIComponent(state.maKho));
    if (state.keyword) params.push('keyword=' + encodeURIComponent(state.keyword));
    if (state.pg > 1) params.push('pg=' + encodeURIComponent(state.pg));
    if (state.limit !== 10) params.push('limit=' + encodeURIComponent(state.limit));
    return 'index.php?' + params.join('&');
}

function applyFilterLenh() {
    window.location.href = buildUc42Url({ pg: 1 });
}

function changePageSize(newLimit) {
    window.location.href = buildUc42Url({ limit: parseInt(newLimit, 10) || 10, pg: 1 });
}
</script>
