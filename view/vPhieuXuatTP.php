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
            <nav class="flex items-center gap-1" aria-label="Phân trang <?= htmlspecialchars($unitLabel) ?>">
                <?php if ($curPg <= 1): ?>
                    <button type="button" disabled
                        class="px-2.5 py-1 rounded-md border border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed">
                        Trang trước
                    </button>
                <?php else: ?>
                    <a href="<?= htmlspecialchars($buildPageUrl([$pageParamName => $curPg - 1]), ENT_QUOTES, 'UTF-8') ?>"
                        class="px-2.5 py-1 rounded-md border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-medium transition">
                        Trang trước
                    </a>
                <?php endif; ?>

                <?php
                $pagesToShow = [];
                if ($totPgs <= 7) {
                    for ($i = 1; $i <= $totPgs; $i++) $pagesToShow[] = $i;
                } else {
                    $pagesToShow[] = 1;
                    if ($curPg > 3) $pagesToShow[] = '...';
                    $start = max(2, $curPg - 1);
                    $end = min($totPgs - 1, $curPg + 1);
                    for ($i = $start; $i <= $end; $i++) $pagesToShow[] = $i;
                    if ($curPg < $totPgs - 2) $pagesToShow[] = '...';
                    $pagesToShow[] = $totPgs;
                }

                foreach ($pagesToShow as $item):
                    if ($item === '...'): ?>
                        <span class="px-2 py-1 text-slate-400">...</span>
                    <?php elseif ((int)$item === $curPg): ?>
                        <span aria-current="page"
                            class="px-2.5 py-1 rounded-md border border-slate-800 bg-slate-800 text-white font-semibold">
                            <?= (int)$item ?>
                        </span>
                    <?php else: ?>
                        <a href="<?= htmlspecialchars($buildPageUrl([$pageParamName => (int)$item]), ENT_QUOTES, 'UTF-8') ?>"
                            class="px-2.5 py-1 rounded-md border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-medium transition">
                            <?= (int)$item ?>
                        </a>
                    <?php endif;
                endforeach;
                ?>

                <?php if ($curPg >= $totPgs): ?>
                    <button type="button" disabled
                        class="px-2.5 py-1 rounded-md border border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed">
                        Trang tiếp theo
                    </button>
                <?php else: ?>
                    <a href="<?= htmlspecialchars($buildPageUrl([$pageParamName => $curPg + 1]), ENT_QUOTES, 'UTF-8') ?>"
                        class="px-2.5 py-1 rounded-md border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-medium transition">
                        Trang tiếp theo
                    </a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    </div>
    <?php
};
?>
<div class="max-w-7xl mx-auto space-y-5 pb-6">

    <!-- HEADER TRANG -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900 flex items-center gap-2.5">
                <i class="fa-solid fa-truck-moving text-amber-600"></i>
                <span>Lập phiếu xuất thành phẩm</span>
            </h1>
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
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-3.5 border-b border-slate-200 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-3 bg-slate-50/60">
            <div class="flex items-center gap-2.5">
                <h2 class="text-sm sm:text-base font-bold text-slate-900 uppercase tracking-tight">
                    DANH SÁCH LỆNH ĐIỀU PHỐI XUẤT KHO
                </h2>
            </div>

            <!-- KHU VỰC BỘ LỌC -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full lg:w-auto">
                <select id="filterMaKho" onchange="applyFilterLenh()"
                    class="py-1.5 px-3 text-xs bg-white border border-slate-300 rounded-lg text-slate-700 font-medium focus:outline-none focus:ring-1 focus:ring-slate-400">
                    <option value="">Tất cả kho được phân công</option>
                    <?php foreach (($danhSachKhoPhanCong ?? []) as $kho): ?>
                        <option value="<?= htmlspecialchars($kho['maKho']) ?>" <?= ($maKhoFilter ?? '') === $kho['maKho'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($kho['tenKho']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select id="filterTrangThai" onchange="applyFilterLenh()"
                    class="py-1.5 px-3 text-xs bg-white border border-slate-300 rounded-lg text-slate-700 font-medium focus:outline-none focus:ring-1 focus:ring-slate-400">
                    <option value="CHO_XUAT" <?= ($trangThaiFilter ?? 'CHO_XUAT') === 'CHO_XUAT' ? 'selected' : '' ?>>Trạng thái: Chờ xuất</option>
                    <option value="DA_HOAN_TAT" <?= ($trangThaiFilter ?? '') === 'DA_HOAN_TAT' ? 'selected' : '' ?>>Trạng thái: Đã hoàn tất</option>
                    <option value="ALL" <?= ($trangThaiFilter ?? '') === 'ALL' ? 'selected' : '' ?>>Tất cả trạng thái</option>
                </select>

                <div class="relative w-full sm:w-64">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" id="searchKeyword" value="<?= htmlspecialchars($keyword ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        onkeydown="if(event.key === 'Enter') applyFilterLenh()"
                        placeholder="Tìm mã lệnh, lô, vị trí, đơn vị..."
                        class="w-full pl-8 pr-7 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-slate-400">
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
            <table class="w-full text-left border-collapse erp-table text-xs table-fixed">
                <thead>
                    <tr class="bg-slate-100/80 text-slate-700 uppercase font-semibold text-[11px] tracking-wider border-b border-slate-200 whitespace-nowrap">
                        <th class="py-3 px-4 w-[17%]">Mã lệnh</th>
                        <th class="py-3 px-3 w-[13%]">Ngày ĐP</th>
                        <th class="py-3 px-3 w-[18%]">Kho xuất</th>
                        <th class="py-3 px-3 w-[20%]">Đơn vị nhận</th>
                        <th class="py-3 px-3 w-[10%] text-right">Tổng SL</th>
                        <th class="py-3 px-3 w-[11%] text-center">Trạng thái</th>
                        <th class="py-3 px-4 w-[11%] text-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($danhSachLenh)): ?>
                        <tr>
                            <td colspan="7" class="py-10 text-center">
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
                            $isChoXuat = in_array($row['trangThai'], ['Chờ xuất', 'Chờ xuất kho']);
                            $detailUrl = $buildPageUrl(['action' => 'detail', 'lenh' => $row['maLenh']]);
                        ?>
                            <tr class="hover:bg-slate-50/80 transition-colors">
                                <td class="py-3 px-4 font-mono font-semibold text-slate-900 truncate" title="<?= htmlspecialchars($row['maLenh']) ?>">
                                    <?= htmlspecialchars($row['maLenh']) ?>
                                </td>
                                <td class="py-3 px-3 text-slate-600 whitespace-nowrap">
                                    <?= !empty($row['ngayDieuPhoi']) ? date('d/m/Y H:i', strtotime($row['ngayDieuPhoi'])) : 'N/A' ?>
                                </td>
                                <td class="py-3 px-3 text-slate-800 truncate" title="<?= htmlspecialchars($row['tenKho']) ?>">
                                    <?= htmlspecialchars($row['tenKho']) ?>
                                </td>
                                <td class="py-3 px-3 text-slate-800 truncate" title="<?= htmlspecialchars($row['donViYeuCau']) ?>">
                                    <?= htmlspecialchars($row['donViYeuCau']) ?>
                                </td>
                                <td class="py-3 px-3 text-right font-semibold text-slate-900 whitespace-nowrap">
                                    <?= number_format((float)$row['tongSoLuongPhanBo'], 0) ?>
                                </td>
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    <?php if ($isChoXuat): ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-amber-50 text-amber-800 border border-amber-200">
                                            Chờ xuất
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Đã hoàn tất
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>"
                                        class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-semibold transition <?= $isChoXuat ? 'bg-amber-50 hover:bg-amber-600 text-amber-800 hover:text-white border border-amber-200' : 'bg-white hover:bg-slate-100 text-slate-700 border border-slate-300' ?>">
                                        <?= $isChoXuat ? 'Xuất kho' : 'Chi tiết' ?>
                                    </a>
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
