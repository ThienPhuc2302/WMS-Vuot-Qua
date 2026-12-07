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
$activeSection = ($_GET['section'] ?? '') === 'history' || $pgHist > 1 || $trangThaiHist !== '' || $kwHist !== '' ? 'history' : 'stock';

$buildPageUrl = function (array $overrides = []) use (
    $activeTab, $keyword, $maKhoFilter, $pgStock, $limitStock,
    $trangThaiHist, $kwHist, $pgHist, $limitHist, $activeSection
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
        'section'       => $activeSection,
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
            <?php renderWmsPaginationLinks($currentPage, $totalPages, fn($pg) => $buildPageUrl([$pageParamName => $pg]), 'Phân trang ' . $unitLabel); ?>
        <?php endif; ?>
    </div>
    <?php
};
?>
<div class="max-w-7xl mx-auto space-y-5 pb-6">

    <!-- HEADER TRANG & TAB CHUYỂN ĐỔI -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
                <span>Kho bãi &amp; Xử lý sự cố</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <span class="font-semibold text-slate-800">Xử lý hàng hư hỏng/tiêu hủy</span>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">
                Xử lý hàng hư hỏng / tiêu hủy
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Khóa chất lượng số lượng hàng hư hỏng tại từng lô – vị trí và lập đề nghị trình Ban giám đốc phê duyệt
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

    <!-- =================================================================== -->
    <!-- BẢNG GỘP 2 TAB: LÔ TỒN CẦN LẬP ĐỀ XUẤT & ĐỀ NGHỊ ĐÃ LẬP             -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 pt-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50/40">
            <div class="flex items-center gap-1 -mb-px" role="tablist">
                <button type="button" id="thTabStock" data-section="stock" role="tab" aria-selected="<?= $activeSection === 'stock' ? 'true' : 'false' ?>"
                    onclick="switchSectionTab('stock')"
                    class="th-sec-tab px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 <?= $activeSection === 'stock' ? 'border-amber-600 text-amber-700' : 'border-transparent text-slate-500 hover:text-slate-800' ?> flex items-center gap-2 transition cursor-pointer focus:outline-none">
                    <i class="fa-solid fa-boxes-stacked text-sm"></i>
                    <span>Lô tồn cần lập đề xuất</span>
                    <span id="thBadgeStock" class="px-2 py-0.5 rounded-full text-[11px] font-bold <?= $activeSection === 'stock' ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700' ?> tabular-nums"><?= $totalStock ?></span>
                </button>
                <button type="button" id="thTabHistory" data-section="history" role="tab" aria-selected="<?= $activeSection === 'history' ? 'true' : 'false' ?>"
                    onclick="switchSectionTab('history')"
                    class="th-sec-tab px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 <?= $activeSection === 'history' ? 'border-amber-600 text-amber-700' : 'border-transparent text-slate-500 hover:text-slate-800' ?> flex items-center gap-2 transition cursor-pointer focus:outline-none">
                    <i class="fa-solid fa-clipboard-list text-sm"></i>
                    <span>Đề nghị &amp; Biên bản đã lập</span>
                    <span id="thBadgeHistory" class="px-2 py-0.5 rounded-full text-[11px] font-bold <?= $activeSection === 'history' ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700' ?> tabular-nums"><?= $totalHist ?></span>
                </button>
            </div>

            <div class="flex flex-wrap items-center gap-2 pb-2.5 w-full lg:w-auto justify-end">
                <!-- Segmented pill Thành phẩm | Nguyên liệu -->
                <div class="inline-flex items-center gap-0.5 bg-white p-0.5 rounded-full border border-slate-200 text-xs shrink-0">
                    <button type="button" onclick="switchTab('TP')"
                        class="px-2.5 py-1 rounded-full font-semibold whitespace-nowrap transition cursor-pointer flex items-center gap-1 <?= $isTabTP ? 'bg-amber-600 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900' ?>">
                        <i class="fa-solid fa-cookie-bite text-[10px]"></i>
                        <span>Thành phẩm</span>
                    </button>
                    <button type="button" onclick="switchTab('NL')"
                        class="px-2.5 py-1 rounded-full font-semibold whitespace-nowrap transition cursor-pointer flex items-center gap-1 <?= !$isTabTP ? 'bg-amber-600 text-white shadow-2xs' : 'text-slate-600 hover:text-slate-900' ?>">
                        <i class="fa-solid fa-wheat-awn text-[10px]"></i>
                        <span>Nguyên liệu</span>
                    </button>
                </div>

                <!-- Bộ lọc Tab 1: Kho & Tìm kiếm -->
                <div id="thStockFilters" class="<?= $activeSection === 'stock' ? 'flex' : 'hidden' ?> flex-wrap items-center gap-2">
                    <select id="filterMaKho" onchange="applyStockFilter()"
                        class="py-1.5 px-2.5 text-xs bg-white border border-slate-200 rounded-lg text-slate-700 font-medium focus:outline-none focus:border-amber-500">
                        <option value="">Tất cả kho <?= htmlspecialchars(mb_strtolower($tenLoaiTab, 'UTF-8')) ?></option>
                        <?php foreach (($danhSachKho ?? []) as $kho): ?>
                            <option value="<?= htmlspecialchars((string)($kho['maKho'] ?? '')) ?>" <?= ($maKhoFilter ?? '') === $kho['maKho'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars((string)($kho['tenKho'] ?? '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <div class="relative w-full sm:w-52">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-2.5 pointer-events-none text-slate-400">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </span>
                        <input type="text" id="searchKeyword" value="<?= htmlspecialchars($keyword ?? '', ENT_QUOTES, 'UTF-8') ?>"
                            onkeydown="if(event.key === 'Enter') applyStockFilter()"
                            placeholder="Tìm mã lô, tên hàng, vị trí..."
                            class="w-full pl-8 pr-7 py-1.5 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:border-amber-500">
                        <?php if (!empty($keyword)): ?>
                            <button type="button" onclick="document.getElementById('searchKeyword').value=''; applyStockFilter();"
                                class="absolute inset-y-0 right-0 pr-2 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer" title="Xóa từ khóa">
                                <i class="fa-solid fa-xmark text-xs"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Bộ lọc Tab 2: Trạng thái & Tìm kiếm -->
                <div id="thHistoryFilters" class="<?= $activeSection === 'history' ? 'flex' : 'hidden' ?> flex-wrap items-center gap-2">
                    <select id="filterTrangThaiHist" onchange="applyHistoryFilter()"
                        class="py-1.5 px-2.5 text-xs bg-white border border-slate-200 rounded-lg text-slate-700 font-medium focus:outline-none focus:border-amber-500">
                        <option value="">Tất cả trạng thái</option>
                        <?php foreach ($danhSachTrangThai as $tt): ?>
                            <option value="<?= htmlspecialchars($tt) ?>" <?= $trangThaiHist === $tt ? 'selected' : '' ?>>
                                <?= htmlspecialchars($tt) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <div class="relative w-full sm:w-52">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-2.5 pointer-events-none text-slate-400">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </span>
                        <input type="text" id="searchKeywordHist" value="<?= htmlspecialchars($kwHist, ENT_QUOTES, 'UTF-8') ?>"
                            onkeydown="if(event.key === 'Enter') applyHistoryFilter()"
                            placeholder="Tìm mã đề nghị, lô, lý do..."
                            class="w-full pl-8 pr-7 py-1.5 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:border-amber-500">
                        <?php if ($kwHist !== ''): ?>
                            <button type="button" onclick="document.getElementById('searchKeywordHist').value=''; applyHistoryFilter();"
                                class="absolute inset-y-0 right-0 pr-2 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer" title="Xóa từ khóa">
                                <i class="fa-solid fa-xmark text-xs"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 1: LÔ TỒN CẦN LẬP ĐỀ XUẤT -->
        <div id="thPanelStock" class="<?= $activeSection === 'stock' ? '' : 'hidden' ?>">

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse erp-table text-xs">
                <thead>
                    <tr class="bg-slate-100/80 text-slate-700 uppercase font-semibold text-[11px] tracking-wider border-b border-slate-200 whitespace-nowrap">
                        <th class="py-3 px-4">Mã lô</th>
                        <th class="py-3 px-3">Tên hàng hóa</th>
                        <th class="py-3 px-3">Kho</th>
                        <th class="py-3 px-2.5">Vị trí</th>
                        <th class="py-3 px-2.5 text-center">Tồn</th>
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
                                    <?= htmlspecialchars((string)($row['maLo'] ?? '')) ?>
                                </td>
                                <td class="py-2.5 px-3 font-medium text-slate-900 max-w-[200px]" title="<?= htmlspecialchars((string)($row['tenMatHang'] ?? '')) ?> (Mã: <?= htmlspecialchars((string)($row['maMatHang'] ?? '')) ?>)">
                                    <div class="truncate"><?= htmlspecialchars((string)($row['tenMatHang'] ?? '')) ?></div>
                                </td>
                                <td class="py-2.5 px-3 text-slate-700 max-w-[160px]" title="<?= htmlspecialchars((string)($row['tenKho'] ?? '')) ?>">
                                    <div class="truncate"><?= htmlspecialchars((string)($row['tenKho'] ?? '')) ?></div>
                                </td>
                                <td class="py-2.5 px-2.5 text-slate-700 font-mono whitespace-nowrap" title="<?= htmlspecialchars((string)($row['viTriHienThi'] ?? '')) ?>">
                                    <?= htmlspecialchars((string)($row['maViTri'] ?? '')) ?>
                                </td>
                                <td class="py-2.5 px-2.5 text-right font-semibold text-slate-900 whitespace-nowrap tabular-nums">
                                    <?= number_format($row['slTonThucTe'], 0) ?> <span class="inline-block w-11 text-left font-normal text-slate-500"><?= htmlspecialchars($dvt) ?></span>
                                </td>
                                <td class="py-2.5 px-2.5 text-right text-slate-600 whitespace-nowrap tabular-nums">
                                    <?= number_format($row['slDaGiuXuat'], 0) ?>
                                </td>
                                <td class="py-2.5 px-2.5 text-right whitespace-nowrap tabular-nums <?= $row['slDaKhoaChatLuong'] > 0 ? 'font-semibold text-amber-700' : 'text-slate-500' ?>">
                                    <?= number_format($row['slDaKhoaChatLuong'], 0) ?>
                                </td>
                                <td class="py-2.5 px-2.5 text-right font-semibold whitespace-nowrap tabular-nums <?= $canPropose ? 'text-slate-900' : 'text-slate-400' ?>">
                                    <?= number_format($row['slKhaDung'], 0) ?> <span class="inline-block w-11 text-left font-normal text-slate-500"><?= htmlspecialchars($dvt) ?></span>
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

        <!-- TAB 2: ĐỀ NGHỊ & BIÊN BẢN ĐÃ LẬP -->
        <div id="thPanelHistory" class="<?= $activeSection === 'history' ? '' : 'hidden' ?>">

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
                                            <span><?= htmlspecialchars((string)($dn['maDeNghi'] ?? '')) ?></span>
                                            <i class="fa-solid fa-pen-to-square text-[11px]" title="Chỉnh sửa & gửi lại"></i>
                                        </a>
                                    <?php else: ?>
                                        <?= htmlspecialchars((string)($dn['maDeNghi'] ?? '')) ?>
                                    <?php endif; ?>
                                </td>
                                <td class="py-2.5 px-3 font-mono whitespace-nowrap <?= !empty($dn['maBienBan']) ? 'text-slate-700' : 'text-slate-400 font-sans italic' ?>">
                                    <?= htmlspecialchars(!empty($dn['maBienBan']) ? $dn['maBienBan'] : 'Chưa có') ?>
                                </td>
                                <td class="py-2.5 px-3 font-mono font-medium text-slate-900 whitespace-nowrap">
                                    <?= htmlspecialchars((string)($dn['maLo'] ?? '')) ?>
                                </td>
                                <td class="py-2.5 px-2.5 text-right font-semibold text-slate-900 whitespace-nowrap">
                                    <?= number_format((float)$dn['soLuong'], 0) ?>
                                </td>
                                <td class="py-2.5 px-3 text-slate-700 max-w-[280px]" title="<?= htmlspecialchars($dn['lyDo'] ?? '') ?>">
                                    <div class="truncate"><?= htmlspecialchars($dn['lyDo'] ?? '') ?></div>
                                    <?php if ($isRejected && !empty($dn['lyDoTuChoi'])): ?>
                                        <div class="truncate text-[11px] text-rose-600 mt-0.5" title="Lý do từ chối: <?= htmlspecialchars((string)($dn['lyDoTuChoi'] ?? '')) ?>">
                                            <i class="fa-solid fa-circle-exclamation mr-1"></i>Từ chối: <?= htmlspecialchars((string)($dn['lyDoTuChoi'] ?? '')) ?>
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
                                        <?= $isRejected && !empty($dn['lyDoTuChoi']) ? 'title="Lý do từ chối: ' . htmlspecialchars((string)($dn['lyDoTuChoi'] ?? ''), ENT_QUOTES, 'UTF-8') . '"' : '' ?>>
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
</div>

<!-- ==================== JAVASCRIPT XỬ LÝ DANH SÁCH & PHÂN TRANG UC 4.4 ==================== -->
<script>
const currentActiveTab = '<?= $isTabTP ? 'TP' : 'NL' ?>';
let currentSectionTab = '<?= $activeSection ?>';

function switchSectionTab(sec) {
    currentSectionTab = sec === 'history' ? 'history' : 'stock';
    const isStock = currentSectionTab === 'stock';
    const panelS = document.getElementById('thPanelStock');
    const panelH = document.getElementById('thPanelHistory');
    const filterS = document.getElementById('thStockFilters');
    const filterH = document.getElementById('thHistoryFilters');
    const btnS = document.getElementById('thTabStock');
    const btnH = document.getElementById('thTabHistory');
    const badgeS = document.getElementById('thBadgeStock');
    const badgeH = document.getElementById('thBadgeHistory');
    const activeCls = 'th-sec-tab px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-amber-600 text-amber-700 flex items-center gap-2 transition cursor-pointer focus:outline-none';
    const inactiveCls = 'th-sec-tab px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-2 transition cursor-pointer focus:outline-none';
    if (panelS) {
        if (isStock) triggerViewTransition(panelS, false);
        else panelS.classList.add('hidden');
    }
    if (panelH) {
        if (!isStock) triggerViewTransition(panelH, false);
        else panelH.classList.add('hidden');
    }
    if (filterS) { filterS.classList.toggle('hidden', !isStock); filterS.classList.toggle('flex', isStock); }
    if (filterH) { filterH.classList.toggle('hidden', isStock); filterH.classList.toggle('flex', !isStock); }
    if (btnS) { btnS.className = isStock ? activeCls : inactiveCls; btnS.setAttribute('aria-selected', isStock ? 'true' : 'false'); }
    if (btnH) { btnH.className = !isStock ? activeCls : inactiveCls; btnH.setAttribute('aria-selected', !isStock ? 'true' : 'false'); }
    if (badgeS) badgeS.className = 'px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums ' + (isStock ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700');
    if (badgeH) badgeH.className = 'px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums ' + (!isStock ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700');
}

function buildUc44Url(overrides = {}) {
    const state = {
        tab: currentActiveTab,
        section: currentSectionTab,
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
    if (state.section && state.section !== 'stock') params.push('section=' + encodeURIComponent(state.section));
    return 'index.php?' + params.join('&');
}

function switchTab(tabCode) {
    window.location.href = 'index.php?page=vDeNghiTieuHuy&tab=' + encodeURIComponent(tabCode);
}

function applyStockFilter() {
    window.location.href = buildPageUrlWrapper({ pgStock: 1, section: 'stock' });
}

function changeStockPageSize(newLimit) {
    window.location.href = buildPageUrlWrapper({ limitStock: parseInt(newLimit, 10) || 10, pgStock: 1, section: 'stock' });
}

function applyHistoryFilter() {
    window.location.href = buildPageUrlWrapper({ pgHist: 1, section: 'history' });
}

function changeHistPageSize(newLimit) {
    window.location.href = buildPageUrlWrapper({ limitHist: parseInt(newLimit, 10) || 10, pgHist: 1, section: 'history' });
}

function buildPageUrlWrapper(overrides) {
    return buildUc44Url(overrides);
}
</script>
