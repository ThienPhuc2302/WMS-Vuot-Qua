<?php
/**
 * =========================================================================
 * VIEW: vDieuPhoiXuatTP.php
 * Chức năng: Danh sách phiếu yêu cầu xuất thành phẩm (UC 4.1)
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Kiến trúc: Chuẩn BiscuitWMS MVC Layout
 * =========================================================================
 */
// Biến được Controller cDieuPhoiXuatTP::index() truyền sang:
// $danhSachPhieu: Danh sách phiếu yêu cầu của trang hiện tại
// $keyword, $trangThaiFilter: Bộ lọc tìm kiếm hiện tại
// $currentPage, $limit, $totalRecords, $totalPages, $fromRecord, $toRecord: Thông tin phân trang

$totalRecords = (int)($totalRecords ?? count($danhSachPhieu ?? []));
$currentPage = (int)($currentPage ?? 1);
$limit = (int)($limit ?? 10);
$totalPages = (int)($totalPages ?? 1);
$fromRecord = (int)($fromRecord ?? 0);
$toRecord = (int)($toRecord ?? 0);

$buildListUrl = function ($targetPage, $targetLimit = null) use ($keyword, $trangThaiFilter, $limit) {
    $params = ['page' => 'vDieuPhoiXuatTP'];
    if (!empty($keyword)) {
        $params['keyword'] = $keyword;
    }
    if (!empty($trangThaiFilter)) {
        $params['trangThai'] = $trangThaiFilter;
    }
    $useLimit = $targetLimit !== null ? (int)$targetLimit : $limit;
    if ($useLimit !== 10) {
        $params['limit'] = $useLimit;
    }
    if ((int)$targetPage > 1) {
        $params['pg'] = (int)$targetPage;
    }
    return 'index.php?' . http_build_query($params);
};

$buildDetailUrl = function ($maPYC) use ($keyword, $trangThaiFilter, $currentPage, $limit) {
    $params = [
        'page'   => 'vDieuPhoiXuatTP',
        'action' => 'detail',
        'pyc'    => $maPYC,
    ];
    if (!empty($keyword)) {
        $params['keyword'] = $keyword;
    }
    if (!empty($trangThaiFilter)) {
        $params['trangThai'] = $trangThaiFilter;
    }
    if ($currentPage > 1) {
        $params['pg'] = $currentPage;
    }
    if ($limit !== 10) {
        $params['limit'] = $limit;
    }
    return 'index.php?' . http_build_query($params);
};
?>
<div class="max-w-7xl mx-auto space-y-5 pb-6">
    <!-- Tiêu đề trang -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
                <span>Quản lý Thành phẩm</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <span class="font-semibold text-slate-800">Điều phối xuất thành phẩm</span>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">
                Điều phối xuất thành phẩm
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Quản lý danh sách phiếu yêu cầu xuất thành phẩm và điều phối lô xuất theo nguyên tắc FEFO
            </p>
        </div>
        <div class="flex items-center gap-2 self-start sm:self-auto">
            <button type="button" onclick="window.location.reload()" 
                class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold flex items-center gap-1.5 shadow-sm transition cursor-pointer">
                <i class="fa-solid fa-rotate text-slate-400"></i>
                <span>Làm mới</span>
            </button>
        </div>
    </div>

    <!-- DANH SÁCH PHIẾU YÊU CẦU XUẤT THÀNH PHẨM -->
    <?php
    $isTabIssued = ($trangThaiFilter ?? 'Chờ điều phối') === 'Đã điều phối';
    $countChoDieuPhoi = (int)($countChoDieuPhoi ?? 0);
    $countDaDieuPhoi = (int)($countDaDieuPhoi ?? 0);
    $buildTabUrl = function ($tabStatus) use ($keyword, $limit) {
        $params = ['page' => 'vDieuPhoiXuatTP', 'trangThai' => $tabStatus];
        if (!empty($keyword)) $params['keyword'] = $keyword;
        if ($limit !== 10) $params['limit'] = $limit;
        return 'index.php?' . http_build_query($params);
    };
    ?>
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 pt-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50/40">
            <div class="flex items-center gap-1 -mb-px" role="tablist">
                <a href="<?= htmlspecialchars($buildTabUrl('Chờ điều phối'), ENT_QUOTES, 'UTF-8') ?>" role="tab" aria-selected="<?= !$isTabIssued ? 'true' : 'false' ?>"
                    class="px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 <?= !$isTabIssued ? 'border-amber-600 text-amber-700' : 'border-transparent text-slate-500 hover:text-slate-800' ?> flex items-center gap-2 transition cursor-pointer focus:outline-none">
                    <i class="fa-solid fa-list-check text-sm"></i>
                    <span>Phiếu yêu cầu chờ điều phối</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?= !$isTabIssued ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700' ?> tabular-nums"><?= $countChoDieuPhoi ?></span>
                </a>
                <a href="<?= htmlspecialchars($buildTabUrl('Đã điều phối'), ENT_QUOTES, 'UTF-8') ?>" role="tab" aria-selected="<?= $isTabIssued ? 'true' : 'false' ?>"
                    class="px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 <?= $isTabIssued ? 'border-amber-600 text-amber-700' : 'border-transparent text-slate-500 hover:text-slate-800' ?> flex items-center gap-2 transition cursor-pointer focus:outline-none">
                    <i class="fa-solid fa-clock-rotate-left text-sm"></i>
                    <span>Lệnh điều phối đã ban hành</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?= $isTabIssued ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700' ?> tabular-nums"><?= $countDaDieuPhoi ?></span>
                </a>
            </div>
            
            <!-- Thanh tìm kiếm & lọc trạng thái giống Điều phối nhập NL -->
            <div class="flex flex-wrap items-center gap-2.5 pb-2.5 w-full sm:w-auto">
                <input type="hidden" id="filterTrangThai" value="<?= htmlspecialchars($trangThaiFilter ?? 'Chờ điều phối', ENT_QUOTES, 'UTF-8') ?>">
                <?php if (!$isTabIssued): ?>
                <select id="filterTrangThaiPending" onchange="document.getElementById('filterTrangThai').value=this.value; filterPYC();" aria-label="Lọc trạng thái phiếu"
                    class="px-3 py-2 text-xs font-medium border border-slate-200 rounded-lg bg-white text-slate-700 focus:outline-none focus:border-amber-500">
                    <option value="Chờ điều phối" <?= ($trangThaiFilter ?? 'Chờ điều phối') === 'Chờ điều phối' ? 'selected' : '' ?>>Cần điều phối</option>
                    <option value="Đã điều phối" <?= ($trangThaiFilter ?? '') === 'Đã điều phối' ? 'selected' : '' ?>>Đã điều phối</option>
                </select>
                <?php else: ?>
                <select id="dpxTpIssuedStatusFilter" onchange="filterIssuedOrdersTP()" aria-label="Lọc trạng thái lệnh"
                    class="px-3 py-2 text-xs font-medium border border-slate-200 rounded-lg bg-white text-slate-700 focus:outline-none focus:border-amber-500">
                    <option value="ALL" selected>Tất cả trạng thái lệnh</option>
                    <option value="Chờ xuất kho">Chờ xuất kho</option>
                    <option value="Hoàn tất xuất kho">Hoàn tất xuất kho</option>
                    <option value="Hoàn tất xuất kho (Thiếu hàng)">Hoàn tất xuất kho (Thiếu hàng)</option>
                    <option value="Đã hủy">Đã hủy</option>
                </select>
                <?php endif; ?>
                <div class="relative w-full sm:w-72">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" id="searchKeyword" value="<?= htmlspecialchars($keyword ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        onkeyup="if(event.key === 'Enter') filterPYC()"
                        placeholder="Tìm mã PYC, khách hàng, mặt hàng..." 
                        class="w-full pl-8 pr-8 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:border-amber-500">
                    <?php if (!empty($keyword)): ?>
                        <button type="button" onclick="document.getElementById('searchKeyword').value=''; filterPYC();" class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer" title="Xóa từ khóa">
                            <i class="fa-solid fa-xmark text-xs"></i>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <?php if ($isTabIssued):
            $danhSachLenhDaBanHanh = isset($danhSachLenhDaBanHanh) && is_array($danhSachLenhDaBanHanh) ? $danhSachLenhDaBanHanh : [];
            $tpOrdDots = [
                'Chờ xuất kho' => 'bg-amber-500',
                'Hoàn tất xuất kho' => 'bg-emerald-500',
                'Hoàn tất xuất kho (Thiếu hàng)' => 'bg-rose-500',
                'Đã hủy' => 'bg-slate-400',
            ];
        ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse erp-table">
                <thead>
                    <tr>
                        <th class="py-3.5 pl-5 pr-3">Mã lệnh ĐP</th>
                        <th class="py-3.5 px-3">Mã phiếu YC</th>
                        <th class="py-3.5 px-3">Thành phẩm xuất</th>
                        <th class="py-3.5 px-3">Kho xuất</th>
                        <th class="py-3.5 px-3 text-right">SL phân bổ</th>
                        <th class="py-3.5 px-3">Thời gian ĐP</th>
                        <th class="py-3.5 pl-3 pr-5">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100" id="issuedOrdersBodyTP">
                    <?php if (empty($danhSachLenhDaBanHanh)): ?>
                        <tr>
                            <td colspan="7" class="px-5 py-10 text-center text-slate-400">
                                <i class="fa-solid fa-box-open text-2xl mb-2 block text-slate-300"></i>
                                <span>Chưa có lệnh điều phối xuất thành phẩm nào được ban hành.</span>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($danhSachLenhDaBanHanh as $ord):
                            $ordSt = (string)($ord['trangThai'] ?? 'Chờ xuất kho');
                            $ordDot = $tpOrdDots[$ordSt] ?? 'bg-slate-400';
                            $ordUrl = $buildDetailUrl($ord['maPhieuYeuCau']);
                        ?>
                            <tr class="tp-issued-row group cursor-pointer transition-colors hover:bg-amber-50"
                                onclick="window.location.href='<?= htmlspecialchars($ordUrl, ENT_QUOTES, 'UTF-8') ?>'"
                                onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();window.location.href='<?= htmlspecialchars($ordUrl, ENT_QUOTES, 'UTF-8') ?>';}"
                                tabindex="0"
                                data-status="<?= htmlspecialchars($ordSt, ENT_QUOTES, 'UTF-8') ?>">
                                <td class="py-3.5 pl-5 pr-3 font-semibold text-slate-900 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <span class="w-1.5 h-4 rounded-sm bg-transparent transition-colors group-hover:bg-amber-600"></span>
                                        <span><?= htmlspecialchars((string)($ord['maLenh'] ?? '')) ?></span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-3 font-mono text-xs text-slate-700 whitespace-nowrap"><?= htmlspecialchars((string)($ord['maPhieuYeuCau'] ?? '')) ?></td>
                                <td class="py-3.5 px-3 text-slate-700 max-w-[190px]">
                                    <div class="truncate font-medium text-slate-800" title="<?= htmlspecialchars($ord['danhSachMatHang'] ?? '') ?>"><?= htmlspecialchars($ord['danhSachMatHang'] ?: '—') ?></div>
                                    <div class="text-[11px] text-slate-500"><?= (int)($ord['soDongPhanBo'] ?? 0) ?> dòng lô/kệ</div>
                                </td>
                                <td class="py-3.5 px-3 text-slate-700 whitespace-nowrap">
                                    <div class="font-medium text-slate-800"><?= htmlspecialchars((string)($ord['tenKho'] ?? '')) ?></div>
                                    <div class="text-[11px] text-slate-500 mt-0.5"><i class="fa-regular fa-user text-slate-400 mr-1"></i><?= htmlspecialchars($ord['nguoiPhuTrachKho'] ?: 'Chưa phân công') ?></div>
                                </td>
                                <td class="py-3.5 px-3 text-right font-semibold text-slate-900 whitespace-nowrap tabular-nums"><?= number_format((float)$ord['tongPhanBo'], 0, ',', '.') ?></td>
                                <td class="py-3.5 px-3 text-slate-600 whitespace-nowrap"><?= date('d/m/Y H:i', strtotime($ord['ngayDieuPhoi'])) ?></td>
                                <td class="py-3.5 pl-3 pr-5 whitespace-nowrap">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="inline-flex items-center gap-2 text-xs font-medium text-slate-800">
                                            <span class="w-2.5 h-2.5 rounded-full <?= $ordDot ?> shrink-0"></span>
                                            <?= htmlspecialchars($ordSt) ?>
                                        </span>
                                        <i class="fa-solid fa-chevron-right text-xs text-slate-300 group-hover:text-amber-600 transition" title="Xem chi tiết lệnh"></i>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="px-6 py-3.5 border-t border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-600">
            <span id="tpIssuedPageInfo"></span>
            <nav id="tpIssuedPageControls" class="flex items-center gap-1" aria-label="Phân trang lệnh điều phối"></nav>
        </div>
        <script>
        (() => {
            const rows = [...document.querySelectorAll('.tp-issued-row')];
            const pageSize = 10;
            let currentPage = 1;
            let filtered = rows;

            function renderIssuedPage() {
                const total = filtered.length;
                const totalPages = Math.max(1, Math.ceil(total / pageSize));
                if (currentPage > totalPages) currentPage = totalPages;
                const start = (currentPage - 1) * pageSize;
                const end = Math.min(start + pageSize, total);

                rows.forEach(r => r.classList.add('hidden'));
                filtered.slice(start, end).forEach(r => r.classList.remove('hidden'));

                const infoEl = document.getElementById('tpIssuedPageInfo');
                if (infoEl) {
                    infoEl.innerHTML = total > 0
                        ? `Đang hiển thị <strong class="text-slate-900">${start + 1}–${end}</strong> trên tổng <strong class="text-slate-900">${total}</strong> lệnh`
                        : 'Không có lệnh điều phối nào';
                }
                const ctrlEl = document.getElementById('tpIssuedPageControls');
                if (ctrlEl) {
                    if (total === 0) { ctrlEl.innerHTML = ''; return; }
                    renderWmsPagination(ctrlEl, currentPage, totalPages, (pg) => {
                        currentPage = pg;
                        renderIssuedPage();
                    });
                }
            }

            window.filterIssuedOrdersTP = function () {
                const st = document.getElementById('dpxTpIssuedStatusFilter')?.value || 'ALL';
                const kw = (document.getElementById('searchKeyword')?.value || '').trim().toLowerCase();
                filtered = rows.filter(r => {
                    const matchSt = st === 'ALL' || r.dataset.status === st;
                    const matchKw = !kw || r.textContent.toLowerCase().includes(kw);
                    return matchSt && matchKw;
                });
                currentPage = 1;
                renderIssuedPage();
            };

            document.getElementById('searchKeyword')?.addEventListener('input', window.filterIssuedOrdersTP);
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', renderIssuedPage);
            } else {
                renderIssuedPage();
            }
        })();
        </script>
        <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse erp-table">
                <thead>
                    <tr>
                        <th class="py-3.5 px-5">Mã phiếu YC</th>
                        <th class="py-3.5 px-4">Đơn vị yêu cầu</th>
                        <th class="py-3.5 px-4">Thành phẩm</th>
                        <th class="py-3.5 px-4 text-right">Số lượng</th>
                        <th class="py-3.5 px-4">Ngày yêu cầu</th>
                        <th class="py-3.5 px-5">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100" id="pycTableBody">
                    <?php if (empty($danhSachPhieu)): ?>
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-400">
                                <i class="fa-solid fa-box-open text-2xl mb-2 block text-slate-300"></i>
                                <span>Hiện không có phiếu yêu cầu xuất nào phù hợp điều kiện lọc.</span>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($danhSachPhieu as $p): 
                            $isChoDieuPhoi = in_array($p['trangThai'], ['Chờ điều phối', 'Chờ xử lý']);
                            $detailUrl = $buildDetailUrl($p['maPhieuYeuCau']);
                            $dotClass = $isChoDieuPhoi ? 'bg-amber-500' : 'bg-emerald-500';
                            $statusLabel = $isChoDieuPhoi ? 'Chờ điều phối' : 'Đã điều phối';
                        ?>
                            <tr class="group cursor-pointer transition-colors hover:bg-amber-50 pyc-row"
                                onclick="window.location.href='<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>'"
                                onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();window.location.href='<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>';}"
                                tabindex="0"
                                data-pyc="<?= htmlspecialchars((string)($p['maPhieuYeuCau'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                <td class="py-3.5 px-5 font-semibold text-slate-900 whitespace-nowrap">
                                    <div class="flex items-center gap-2.5">
                                        <span class="w-1.5 h-4 rounded-sm bg-transparent transition-colors group-hover:bg-amber-600"></span>
                                        <span><?= htmlspecialchars((string)($p['maPhieuYeuCau'] ?? '')) ?></span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 text-slate-800 font-medium max-w-[240px]">
                                    <div class="truncate" title="<?= htmlspecialchars((string)($p['donViYeuCau'] ?? '')) ?>">
                                        <?= htmlspecialchars((string)($p['donViYeuCau'] ?? '')) ?>
                                    </div>
                                </td>
                                <?php
                                $rawItems = trim((string)($p['danhSachMatHang'] ?? ''));
                                $itemParts = $rawItems !== '' ? array_filter(array_map('trim', explode(';', $rawItems))) : [];
                                $parsedItems = [];
                                foreach ($itemParts as $part) {
                                    if (preg_match('/^(.*)\s+\(([^()]+)\)\s*$/u', $part, $m)) {
                                        $parsedItems[] = ['name' => trim($m[1]), 'qty' => trim($m[2])];
                                    } else {
                                        $parsedItems[] = ['name' => $part, 'qty' => ''];
                                    }
                                }
                                ?>
                                <td class="py-3.5 px-4 text-slate-700 min-w-52">
                                    <?php if (empty($parsedItems)): ?>
                                        <span class="text-slate-400">Chưa có thành phẩm</span>
                                    <?php else: ?>
                                        <div class="space-y-0.5">
                                            <?php foreach ($parsedItems as $pi): ?>
                                                <div><?= htmlspecialchars((string)($pi['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4 text-right whitespace-nowrap tabular-nums">
                                    <?php if (empty($parsedItems)): ?>
                                        <span class="text-slate-400">—</span>
                                    <?php else: ?>
                                        <div class="space-y-0.5">
                                            <?php foreach ($parsedItems as $pi):
                                                $qParts = explode(' ', $pi['qty'], 2);
                                                $qNum = $qParts[0] ?? '';
                                                $qUnit = $qParts[1] ?? '';
                                            ?>
                                                <div class="font-semibold text-slate-900">
                                                    <?= htmlspecialchars($qNum, ENT_QUOTES, 'UTF-8') ?>
                                                    <?php if ($qUnit !== ''): ?>
                                                        <span class="inline-block w-10 text-left font-normal text-slate-500"><?= htmlspecialchars($qUnit, ENT_QUOTES, 'UTF-8') ?></span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">
                                    <?= date('d/m/Y', strtotime($p['ngayYeuCau'])) ?>
                                </td>
                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="inline-flex items-center gap-2 text-xs font-medium text-slate-800">
                                            <span class="w-2.5 h-2.5 rounded-full <?= $dotClass ?> shrink-0"></span>
                                            <?= htmlspecialchars($statusLabel) ?>
                                        </span>
                                        <i class="fa-solid fa-chevron-right text-xs text-slate-300 group-hover:text-amber-600 transition" title="Điều phối"></i>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Thanh phân trang -->
        <?php endif; ?>
        <div class="px-6 py-3.5 border-t border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-600 <?= $isTabIssued ? 'hidden' : '' ?>">
            <div class="flex flex-wrap items-center gap-3">
                <span>
                    <?php if ($totalRecords > 0): ?>
                        Đang hiển thị <strong class="text-slate-900"><?= $fromRecord ?>–<?= $toRecord ?></strong> trên tổng <strong class="text-slate-900"><?= $totalRecords ?></strong> phiếu
                    <?php else: ?>
                        Không có phiếu yêu cầu nào
                    <?php endif; ?>
                </span>

                <div class="flex items-center gap-1.5">
                    <label for="pageSizeSelect" class="text-slate-500">Hiển thị:</label>
                    <select id="pageSizeSelect" onchange="changePageSize(this.value)"
                        class="py-1 px-2 text-xs bg-white border border-slate-300 rounded-md text-slate-700 focus:outline-none focus:ring-1 focus:ring-slate-400">
                        <option value="10" <?= $limit === 10 ? 'selected' : '' ?>>10</option>
                        <option value="20" <?= $limit === 20 ? 'selected' : '' ?>>20</option>
                        <option value="50" <?= $limit === 50 ? 'selected' : '' ?>>50</option>
                    </select>
                </div>
            </div>

            <?php if ($totalRecords > 0): ?>
                <?php renderWmsPaginationLinks($currentPage, $totalPages, $buildListUrl, 'Phân trang danh sách phiếu yêu cầu'); ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
// Lọc phiếu yêu cầu theo từ khóa và trạng thái (luôn quay về trang 1)
function filterPYC() {
    const kw = document.getElementById('searchKeyword') ? document.getElementById('searchKeyword').value.trim() : '';
    const tt = document.getElementById('filterTrangThai') ? document.getElementById('filterTrangThai').value.trim() : '';
    const limitEl = document.getElementById('pageSizeSelect');
    const limit = limitEl ? parseInt(limitEl.value, 10) : 10;

    let url = 'index.php?page=vDieuPhoiXuatTP';
    const params = [];
    if (kw) params.push('keyword=' + encodeURIComponent(kw));
    if (tt) params.push('trangThai=' + encodeURIComponent(tt));
    if (limit && limit !== 10) params.push('limit=' + encodeURIComponent(limit));

    if (params.length > 0) {
        url += '&' + params.join('&');
    }
    window.location.href = url;
}

// Thay đổi số bản ghi mỗi trang (quay về trang 1 và giữ bộ lọc)
function changePageSize(newLimit) {
    const kw = document.getElementById('searchKeyword') ? document.getElementById('searchKeyword').value.trim() : '';
    const tt = document.getElementById('filterTrangThai') ? document.getElementById('filterTrangThai').value.trim() : '';
    const limit = parseInt(newLimit, 10) || 10;

    let url = 'index.php?page=vDieuPhoiXuatTP';
    const params = [];
    if (kw) params.push('keyword=' + encodeURIComponent(kw));
    if (tt) params.push('trangThai=' + encodeURIComponent(tt));
    if (limit !== 10) params.push('limit=' + encodeURIComponent(limit));

    if (params.length > 0) {
        url += '&' + params.join('&');
    }
    window.location.href = url;
}
</script>
