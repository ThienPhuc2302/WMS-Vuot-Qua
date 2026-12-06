<?php
/**
 * =========================================================================
 * VIEW: vDeNghiTieuHuy.php
 * Use Case: UC 4.4 - Xử lý hàng hư hỏng / tiêu hủy
 * Actor chính: Quản lý kho (Role: VT02 / QuanLyKho)
 * Giao diện chuẩn BiscuitWMS - Đồng bộ với UC 4.1
 * =========================================================================
 */
$isTabTP = (($activeTab ?? 'TP') === 'TP');
$tenLoaiTab = $isTabTP ? 'Thành phẩm' : 'Nguyên liệu';

$totalStock = (int)($totalStock ?? count($danhSachTonKho ?? []));
$pgStock = (int)($pgStock ?? 1);
$limitStock = (int)($limitStock ?? 10);
$totalPagesStock = (int)($totalPagesStock ?? 1);
$fromStock = (int)($fromStock ?? 0);
$toStock = (int)($toStock ?? 0);

$totalHist = (int)($totalHist ?? count($danhSachDeNghi ?? []));
$pgHist = (int)($pgHist ?? 1);
$limitHist = (int)($limitHist ?? 10);
$totalPagesHist = (int)($totalPagesHist ?? 1);
$fromHist = (int)($fromHist ?? 0);
$toHist = (int)($toHist ?? 0);

$trangThaiHist = $trangThaiHist ?? '';
$kwHist = $kwHist ?? '';
$danhSachTrangThai = $danhSachTrangThai ?? [];

$buildPageUrl = function (array $overrides = []) use (
    $activeTab, $keyword, $maKhoFilter, $pgStock, $limitStock,
    $trangThaiHist, $kwHist, $pgHist, $limitHist
) {
    $state = [
        'page'          => 'vDeNghiTieuHuy',
        'tab'           => $activeTab ?? 'TP',
        'keyword'       => $keyword ?? '',
        'maKho'         => $maKhoFilter ?? '',
        'pgStock'       => $pgStock,
        'limitStock'    => $limitStock,
        'trangThaiHist' => $trangThaiHist,
        'kwHist'        => $kwHist,
        'pgHist'        => $pgHist,
        'limitHist'     => $limitHist,
    ];
    foreach ($overrides as $k => $v) {
        $state[$k] = $v;
    }

    $params = ['page' => 'vDeNghiTieuHuy'];
    if (!empty($state['action'])) $params['action'] = $state['action'];
    if (!empty($state['tk'])) $params['tk'] = $state['tk'];
    if (!empty($state['dn'])) $params['dn'] = $state['dn'];
    $params['tab'] = $state['tab'];
    if ($state['keyword'] !== '') $params['keyword'] = $state['keyword'];
    if ($state['maKho'] !== '') $params['maKho'] = $state['maKho'];
    if ((int)$state['pgStock'] > 1) $params['pgStock'] = (int)$state['pgStock'];
    if ((int)$state['limitStock'] !== 10) $params['limitStock'] = (int)$state['limitStock'];
    if ($state['trangThaiHist'] !== '') $params['trangThaiHist'] = $state['trangThaiHist'];
    if ($state['kwHist'] !== '') $params['kwHist'] = $state['kwHist'];
    if ((int)$state['pgHist'] > 1) $params['pgHist'] = (int)$state['pgHist'];
    if ((int)$state['limitHist'] !== 10) $params['limitHist'] = (int)$state['limitHist'];

    return 'index.php?' . http_build_query($params);
};

$renderPagination = function (
    $totalRecords, $currentPage, $totalPages, $fromRecord, $toRecord, $limitValue,
    $unitLabel, $pageParamName, $limitSelectId, $onLimitChangeFn
) use ($buildPageUrl) {
    ?>
    <div class="px-6 py-3.5 border-t border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-600">
        <div class="flex flex-wrap items-center gap-3">
            <span>
                <?php if ($totalRecords > 0): ?>
                    Đang hiển thị <strong class="text-slate-900"><?= $fromRecord ?>–<?= $toRecord ?></strong> trên tổng <strong class="text-slate-900"><?= $totalRecords ?></strong> <?= htmlspecialchars($unitLabel) ?>
                <?php else: ?>
                    Không có <?= htmlspecialchars($unitLabel) ?> nào
                <?php endif; ?>
            </span>

            <div class="flex items-center gap-1.5">
                <label for="<?= htmlspecialchars($limitSelectId) ?>" class="text-slate-500">Hiển thị:</label>
                <select id="<?= htmlspecialchars($limitSelectId) ?>" onchange="<?= htmlspecialchars($onLimitChangeFn) ?>(this.value)"
                    class="py-1 px-2 text-xs bg-white border border-slate-300 rounded-md text-slate-700 focus:outline-none focus:ring-1 focus:ring-slate-400">
                    <option value="10" <?= $limitValue === 10 ? 'selected' : '' ?>>10</option>
                    <option value="20" <?= $limitValue === 20 ? 'selected' : '' ?>>20</option>
                    <option value="50" <?= $limitValue === 50 ? 'selected' : '' ?>>50</option>
                </select>
            </div>
        </div>

        <?php if ($totalRecords > 0): ?>
            <nav class="flex items-center gap-1" aria-label="Phân trang <?= htmlspecialchars($unitLabel) ?>">
                <?php if ($currentPage <= 1): ?>
                    <button type="button" disabled
                        class="px-2.5 py-1 rounded-md border border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed">
                        Trang trước
                    </button>
                <?php else: ?>
                    <a href="<?= htmlspecialchars($buildPageUrl([$pageParamName => $currentPage - 1]), ENT_QUOTES, 'UTF-8') ?>"
                        class="px-2.5 py-1 rounded-md border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-medium transition">
                        Trang trước
                    </a>
                <?php endif; ?>

                <?php
                $pagesToShow = [];
                if ($totalPages <= 7) {
                    for ($i = 1; $i <= $totalPages; $i++) $pagesToShow[] = $i;
                } else {
                    $pagesToShow[] = 1;
                    if ($currentPage > 3) $pagesToShow[] = '...';
                    $start = max(2, $currentPage - 1);
                    $end = min($totalPages - 1, $currentPage + 1);
                    for ($i = $start; $i <= $end; $i++) $pagesToShow[] = $i;
                    if ($currentPage < $totalPages - 2) $pagesToShow[] = '...';
                    $pagesToShow[] = $totalPages;
                }

                foreach ($pagesToShow as $item):
                    if ($item === '...'): ?>
                        <span class="px-2 py-1 text-slate-400">...</span>
                    <?php elseif ((int)$item === $currentPage): ?>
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

                <?php if ($currentPage >= $totalPages): ?>
                    <button type="button" disabled
                        class="px-2.5 py-1 rounded-md border border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed">
                        Trang tiếp theo
                    </button>
                <?php else: ?>
                    <a href="<?= htmlspecialchars($buildPageUrl([$pageParamName => $currentPage + 1]), ENT_QUOTES, 'UTF-8') ?>"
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

    <!-- HEADER TRANG & TAB CHUYỂN ĐỔI -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900 flex items-center gap-2.5">
                <i class="fa-solid fa-trash-can text-amber-600"></i>
                <span>Xử lý hàng hư hỏng / tiêu hủy</span>
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Khóa chất lượng số lượng hàng hư hỏng tại từng lô – vị trí và lập đề nghị trình Ban giám đốc phê duyệt
            </p>
        </div>

        <div class="flex items-center gap-2.5 self-start sm:self-auto">
            <div class="flex items-center gap-1 bg-white p-1 rounded-lg border border-slate-200 shadow-xs text-xs">
                <button type="button" onclick="switchTab('TP')"
                    class="px-3 py-1.5 rounded-md font-semibold whitespace-nowrap transition cursor-pointer flex items-center gap-1.5 <?= $isTabTP ? 'bg-amber-600 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">
                    <span>Thành phẩm</span>
                </button>
                <button type="button" onclick="switchTab('NL')"
                    class="px-3 py-1.5 rounded-md font-semibold whitespace-nowrap transition cursor-pointer flex items-center gap-1.5 <?= !$isTabTP ? 'bg-amber-600 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">
                    <span>Nguyên liệu</span>
                </button>
            </div>

            <button type="button" onclick="window.location.reload()"
                class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold flex items-center gap-1.5 shadow-sm transition cursor-pointer">
                <i class="fa-solid fa-rotate text-slate-400"></i>
                <span>Làm mới</span>
            </button>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- KHỐI 1: DANH SÁCH LÔ HÀNG ĐANG TỒN TRONG KHO                        -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-3.5 border-b border-slate-200 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-3 bg-slate-50/60">
            <div class="flex items-center gap-2.5">
                <h2 class="text-sm sm:text-base font-bold text-slate-900 uppercase tracking-tight">
                    DANH SÁCH LÔ <?= mb_strtoupper($tenLoaiTab, 'UTF-8') ?> ĐANG TỒN TRONG KHO
                </h2>
            </div>

            <!-- Bộ lọc Kho & Tìm kiếm -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full lg:w-auto">
                <select id="filterMaKho" onchange="applyStockFilter()"
                    class="py-1.5 px-3 text-xs bg-white border border-slate-300 rounded-lg text-slate-700 font-medium focus:outline-none focus:ring-1 focus:ring-slate-400">
                    <option value="">Tất cả kho <?= htmlspecialchars(mb_strtolower($tenLoaiTab, 'UTF-8')) ?></option>
                    <?php foreach (($danhSachKho ?? []) as $kho): ?>
                        <option value="<?= htmlspecialchars($kho['maKho']) ?>" <?= ($maKhoFilter ?? '') === $kho['maKho'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($kho['tenKho']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <div class="relative w-full sm:w-64">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" id="searchKeyword" value="<?= htmlspecialchars($keyword ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        onkeydown="if(event.key === 'Enter') applyStockFilter()"
                        placeholder="Tìm mã lô, tên hàng, vị trí..."
                        class="w-full pl-8 pr-7 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-slate-400">
                    <?php if (!empty($keyword)): ?>
                        <button type="button" onclick="document.getElementById('searchKeyword').value=''; applyStockFilter();"
                            class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer" title="Xóa từ khóa">
                            <i class="fa-solid fa-xmark text-xs"></i>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse erp-table text-xs">
                <thead>
                    <tr class="bg-slate-100/80 text-slate-700 uppercase font-semibold text-[11px] tracking-wider border-b border-slate-200 whitespace-nowrap">
                        <th class="py-3 px-4">Mã lô</th>
                        <th class="py-3 px-3">Tên hàng hóa</th>
                        <th class="py-3 px-3">Kho</th>
                        <th class="py-3 px-2.5">Vị trí</th>
                        <th class="py-3 px-2.5 text-right">Tồn</th>
                        <th class="py-3 px-2.5 text-right">Giữ xuất</th>
                        <th class="py-3 px-2.5 text-right">Khóa CL</th>
                        <th class="py-3 px-2.5 text-right">Khả dụng</th>
                        <th class="py-3 px-2.5">HSD</th>
                        <th class="py-3 px-4 text-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($danhSachTonKho)): ?>
                        <tr>
                            <td colspan="10" class="py-10 text-center text-slate-500">
                                <i class="fa-solid fa-box-open text-2xl text-slate-300 mb-2 block"></i>
                                <span>Hiện không có lô hàng nào tồn phù hợp điều kiện lọc.</span>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($danhSachTonKho as $row):
                            $canPropose = ($row['slKhaDung'] > 0);
                            $dvt = $row['donViTinh'] ?? '';
                            $createUrl = $buildPageUrl(['action' => 'create', 'tk' => $row['maTonKho']]);
                        ?>
                            <tr class="transition-colors hover:bg-slate-50/80">
                                <td class="py-2.5 px-4 font-mono font-semibold text-slate-900 whitespace-nowrap">
                                    <?= htmlspecialchars($row['maLo']) ?>
                                </td>
                                <td class="py-2.5 px-3 font-medium text-slate-900 max-w-[200px]" title="<?= htmlspecialchars($row['tenMatHang']) ?> (Mã: <?= htmlspecialchars($row['maMatHang']) ?>)">
                                    <div class="truncate"><?= htmlspecialchars($row['tenMatHang']) ?></div>
                                </td>
                                <td class="py-2.5 px-3 text-slate-700 max-w-[160px]" title="<?= htmlspecialchars($row['tenKho']) ?>">
                                    <div class="truncate"><?= htmlspecialchars($row['tenKho']) ?></div>
                                </td>
                                <td class="py-2.5 px-2.5 text-slate-700 font-mono whitespace-nowrap" title="<?= htmlspecialchars($row['viTriHienThi']) ?>">
                                    <?= htmlspecialchars($row['maViTri']) ?>
                                </td>
                                <td class="py-2.5 px-2.5 text-right font-semibold text-slate-900 whitespace-nowrap">
                                    <?= number_format($row['slTonThucTe'], 0) ?> <span class="font-normal text-slate-500"><?= htmlspecialchars($dvt) ?></span>
                                </td>
                                <td class="py-2.5 px-2.5 text-right text-slate-600 whitespace-nowrap">
                                    <?= number_format($row['slDaGiuXuat'], 0) ?>
                                </td>
                                <td class="py-2.5 px-2.5 text-right whitespace-nowrap <?= $row['slDaKhoaChatLuong'] > 0 ? 'font-semibold text-amber-700' : 'text-slate-500' ?>">
                                    <?= number_format($row['slDaKhoaChatLuong'], 0) ?>
                                </td>
                                <td class="py-2.5 px-2.5 text-right font-semibold whitespace-nowrap <?= $canPropose ? 'text-slate-900' : 'text-slate-400' ?>">
                                    <?= number_format($row['slKhaDung'], 0) ?> <span class="font-normal text-slate-500"><?= htmlspecialchars($dvt) ?></span>
                                </td>
                                <td class="py-2.5 px-2.5 text-slate-600 whitespace-nowrap">
                                    <?= !empty($row['hanSuDung']) ? date('d/m/Y', strtotime($row['hanSuDung'])) : 'N/A' ?>
                                </td>
                                <td class="py-2.5 px-4 text-center whitespace-nowrap">
                                    <?php if ($canPropose): ?>
                                        <a href="<?= htmlspecialchars($createUrl, ENT_QUOTES, 'UTF-8') ?>"
                                            class="inline-block px-3 py-1 rounded-md text-xs font-semibold transition bg-amber-50 hover:bg-amber-600 text-amber-800 hover:text-white border border-amber-200">
                                            Lập đề xuất
                                        </a>
                                    <?php else: ?>
                                        <span class="text-[11px] text-slate-400 italic">Đã khóa</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php $renderPagination($totalStock, $pgStock, $totalPagesStock, $fromStock, $toStock, $limitStock, 'vị trí', 'pgStock', 'pageSizeStock', 'changeStockPageSize'); ?>
    </div>

    <!-- =================================================================== -->
    <!-- KHỐI 2: LỊCH SỬ ĐỀ NGHỊ TIÊU HỦY & BIÊN BẢN XỬ LÝ HÀNG HỎNG         -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-3.5 border-b border-slate-200 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-3 bg-slate-50/60">
            <div class="flex items-center gap-2.5">
                <h3 class="text-sm sm:text-base font-bold text-slate-900 uppercase tracking-tight">
                    ĐỀ NGHỊ TIÊU HỦY & BIÊN BẢN XỬ LÝ HÀNG HỎNG ĐÃ LẬP (<?= mb_strtoupper($tenLoaiTab, 'UTF-8') ?>)
                </h3>
            </div>

            <!-- Bộ lọc trạng thái & Tìm kiếm lịch sử -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full lg:w-auto">
                <select id="filterTrangThaiHist" onchange="applyHistoryFilter()"
                    class="py-1.5 px-3 text-xs bg-white border border-slate-300 rounded-lg text-slate-700 font-medium focus:outline-none focus:ring-1 focus:ring-slate-400">
                    <option value="">Tất cả trạng thái</option>
                    <?php foreach ($danhSachTrangThai as $tt): ?>
                        <option value="<?= htmlspecialchars($tt) ?>" <?= $trangThaiHist === $tt ? 'selected' : '' ?>>
                            <?= htmlspecialchars($tt) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <div class="relative w-full sm:w-64">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" id="searchKeywordHist" value="<?= htmlspecialchars($kwHist, ENT_QUOTES, 'UTF-8') ?>"
                        onkeydown="if(event.key === 'Enter') applyHistoryFilter()"
                        placeholder="Tìm mã đề nghị, lô, lý do..."
                        class="w-full pl-8 pr-7 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-slate-400">
                    <?php if ($kwHist !== ''): ?>
                        <button type="button" onclick="document.getElementById('searchKeywordHist').value=''; applyHistoryFilter();"
                            class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer" title="Xóa từ khóa">
                            <i class="fa-solid fa-xmark text-xs"></i>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse erp-table text-xs">
                <thead>
                    <tr class="bg-slate-100/80 text-slate-700 uppercase font-semibold text-[11px] tracking-wider border-b border-slate-200 whitespace-nowrap">
                        <th class="py-3 px-4">Mã đề nghị</th>
                        <th class="py-3 px-3">Mã biên bản</th>
                        <th class="py-3 px-3">Mã lô</th>
                        <th class="py-3 px-2.5 text-right">SL</th>
                        <th class="py-3 px-3">Lý do xử lý</th>
                        <th class="py-3 px-3 text-center">Minh chứng</th>
                        <th class="py-3 px-3">Người đề nghị</th>
                        <th class="py-3 px-4 text-center">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($danhSachDeNghi)): ?>
                        <tr>
                            <td colspan="8" class="py-10 text-center text-slate-500 text-xs">
                                Không có đề nghị xử lý hàng hỏng nào phù hợp điều kiện lọc.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($danhSachDeNghi as $dn):
                            $tt = $dn['trangThai'] ?? '';
                            $isRejected = ($tt === 'Từ chối');
                            $editUrl = $isRejected ? $buildPageUrl(['action' => 'edit', 'dn' => $dn['maDeNghi']]) : '';
                            if ($tt === 'Chờ duyệt' || $tt === 'Chờ phê duyệt') {
                                $badgeClass = 'bg-amber-50 text-amber-800 border-amber-200';
                            } elseif ($tt === 'Đã duyệt' || $tt === 'Đã tiêu hủy') {
                                $badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                            } elseif ($isRejected) {
                                $badgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
                            } else {
                                $badgeClass = 'bg-slate-100 text-slate-700 border-slate-200';
                            }
                        ?>
                            <tr <?= $isRejected ? 'onclick="window.location.href=\'' . htmlspecialchars($editUrl, ENT_QUOTES, 'UTF-8') . '\'" title="Bấm để xem lý do từ chối và chỉnh sửa gửi lại"' : '' ?>
                                class="<?= $isRejected ? 'cursor-pointer hover:bg-rose-50/60' : 'hover:bg-slate-50/80' ?> transition-colors">
                                <td class="py-2.5 px-4 font-mono font-semibold whitespace-nowrap <?= $isRejected ? 'text-rose-700' : 'text-slate-900' ?>">
                                    <?php if ($isRejected): ?>
                                        <a href="<?= htmlspecialchars($editUrl, ENT_QUOTES, 'UTF-8') ?>"
                                            onclick="event.stopPropagation()"
                                            class="inline-flex items-center gap-1.5 text-rose-700 hover:text-rose-900 hover:underline">
                                            <span><?= htmlspecialchars($dn['maDeNghi']) ?></span>
                                            <i class="fa-solid fa-pen-to-square text-[11px]" title="Chỉnh sửa & gửi lại"></i>
                                        </a>
                                    <?php else: ?>
                                        <?= htmlspecialchars($dn['maDeNghi']) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="py-2.5 px-3 font-mono whitespace-nowrap <?= !empty($dn['maBienBan']) ? 'text-slate-700' : 'text-slate-400 font-sans italic' ?>">
                                    <?= htmlspecialchars(!empty($dn['maBienBan']) ? $dn['maBienBan'] : 'Chưa có') ?>
                                </td>
                                <td class="py-2.5 px-3 font-mono font-medium text-slate-900 whitespace-nowrap">
                                    <?= htmlspecialchars($dn['maLo']) ?>
                                </td>
                                <td class="py-2.5 px-2.5 text-right font-semibold text-slate-900 whitespace-nowrap">
                                    <?= number_format((float)$dn['soLuong'], 0) ?>
                                </td>
                                <td class="py-2.5 px-3 text-slate-700 max-w-[280px]" title="<?= htmlspecialchars($dn['lyDo'] ?? '') ?>">
                                    <div class="truncate"><?= htmlspecialchars($dn['lyDo'] ?? '') ?></div>
                                    <?php if ($isRejected && !empty($dn['lyDoTuChoi'])): ?>
                                        <div class="truncate text-[11px] text-rose-600 mt-0.5" title="Lý do từ chối: <?= htmlspecialchars($dn['lyDoTuChoi']) ?>">
                                            <i class="fa-solid fa-circle-exclamation mr-1"></i>Từ chối: <?= htmlspecialchars($dn['lyDoTuChoi']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                    <?php if (!empty($dn['minhChung'])): ?>
                                        <a href="index.php?page=vDeNghiTieuHuy&action=viewMinhChung&file=<?= urlencode(basename($dn['minhChung'])) ?>"
                                            target="_blank" rel="noopener"
                                            onclick="event.stopPropagation()"
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-[11px] font-medium transition">
                                            <i class="fa-regular fa-file-lines text-slate-500"></i>
                                            <span>Xem</span>
                                        </a>
                                    <?php else: ?>
                                        <span class="text-slate-400">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-2.5 px-3 text-slate-700 whitespace-nowrap">
                                    <?= htmlspecialchars($dn['nguoiDeNghi'] ?? '') ?>
                                </td>
                                <td class="py-2.5 px-4 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-medium border <?= $badgeClass ?>"
                                        <?= $isRejected && !empty($dn['lyDoTuChoi']) ? 'title="Lý do từ chối: ' . htmlspecialchars($dn['lyDoTuChoi'], ENT_QUOTES, 'UTF-8') . '"' : '' ?>>
                                        <span><?= htmlspecialchars($tt) ?></span>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php $renderPagination($totalHist, $pgHist, $totalPagesHist, $fromHist, $toHist, $limitHist, 'đề nghị', 'pgHist', 'pageSizeHist', 'changeHistPageSize'); ?>
    </div>
</div>

<!-- ==================== JAVASCRIPT XỬ LÝ DANH SÁCH & PHÂN TRANG UC 4.4 ==================== -->
<script>
const currentActiveTab = '<?= $isTabTP ? 'TP' : 'NL' ?>';

function buildUc44Url(overrides = {}) {
    const state = {
        tab: currentActiveTab,
        keyword: document.getElementById('searchKeyword') ? document.getElementById('searchKeyword').value.trim() : '',
        maKho: document.getElementById('filterMaKho') ? document.getElementById('filterMaKho').value.trim() : '',
        pgStock: <?= (int)$pgStock ?>,
        limitStock: document.getElementById('pageSizeStock') ? (parseInt(document.getElementById('pageSizeStock').value, 10) || 10) : 10,
        trangThaiHist: document.getElementById('filterTrangThaiHist') ? document.getElementById('filterTrangThaiHist').value.trim() : '',
        kwHist: document.getElementById('searchKeywordHist') ? document.getElementById('searchKeywordHist').value.trim() : '',
        pgHist: <?= (int)$pgHist ?>,
        limitHist: document.getElementById('pageSizeHist') ? (parseInt(document.getElementById('pageSizeHist').value, 10) || 10) : 10,
        ...overrides
    };

    const params = ['page=vDeNghiTieuHuy', 'tab=' + encodeURIComponent(state.tab)];
    if (state.keyword) params.push('keyword=' + encodeURIComponent(state.keyword));
    if (state.maKho) params.push('maKho=' + encodeURIComponent(state.maKho));
    if (state.pgStock > 1) params.push('pgStock=' + encodeURIComponent(state.pgStock));
    if (state.limitStock !== 10) params.push('limitStock=' + encodeURIComponent(state.limitStock));
    if (state.trangThaiHist) params.push('trangThaiHist=' + encodeURIComponent(state.trangThaiHist));
    if (state.kwHist) params.push('kwHist=' + encodeURIComponent(state.kwHist));
    if (state.pgHist > 1) params.push('pgHist=' + encodeURIComponent(state.pgHist));
    if (state.limitHist !== 10) params.push('limitHist=' + encodeURIComponent(state.limitHist));
    return 'index.php?' + params.join('&');
}

function switchTab(tabCode) {
    window.location.href = 'index.php?page=vDeNghiTieuHuy&tab=' + encodeURIComponent(tabCode);
}

function applyStockFilter() {
    window.location.href = buildPageUrlWrapper({ pgStock: 1 });
}

function changeStockPageSize(newLimit) {
    window.location.href = buildPageUrlWrapper({ limitStock: parseInt(newLimit, 10) || 10, pgStock: 1 });
}

function applyHistoryFilter() {
    window.location.href = buildPageUrlWrapper({ pgHist: 1 });
}

function changeHistPageSize(newLimit) {
    window.location.href = buildPageUrlWrapper({ limitHist: parseInt(newLimit, 10) || 10, pgHist: 1 });
}

function buildPageUrlWrapper(overrides) {
    return buildUc44Url(overrides);
}
</script>
