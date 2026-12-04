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
            <h1 class="text-xl font-bold text-slate-900 flex items-center gap-2.5">
                <i class="fa-solid fa-boxes-packing text-amber-600"></i>
                <span>Điều phối xuất thành phẩm</span>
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
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-3.5 border-b border-slate-200 flex flex-col md:flex-row items-start md:items-center justify-between gap-3 bg-slate-50/60">
            <div class="flex items-center gap-2.5">
                <h2 class="text-sm sm:text-base font-bold text-slate-900 uppercase tracking-tight">
                    DANH SÁCH PHIẾU YÊU CẦU XUẤT THÀNH PHẨM
                </h2>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-200/80 text-slate-700">
                    <?= $totalRecords ?> phiếu
                </span>
            </div>
            
            <!-- Bộ lọc & Thanh tìm kiếm -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full md:w-auto">
                <!-- Lọc trạng thái -->
                <select id="filterTrangThai" onchange="filterPYC()" 
                    class="py-1.5 px-3 text-xs bg-white border border-slate-300 rounded-lg text-slate-700 font-medium focus:outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400">
                    <option value="">Tất cả trạng thái</option>
                    <option value="Chờ điều phối" <?= ($trangThaiFilter ?? '') === 'Chờ điều phối' ? 'selected' : '' ?>>Chờ điều phối</option>
                    <option value="Đã điều phối" <?= ($trangThaiFilter ?? '') === 'Đã điều phối' ? 'selected' : '' ?>>Đã điều phối</option>
                </select>

                <!-- Thanh tìm kiếm -->
                <div class="relative w-full sm:w-72">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" id="searchKeyword" value="<?= htmlspecialchars($keyword ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        onkeyup="if(event.key === 'Enter') filterPYC()"
                        placeholder="Tìm mã PYC, khách hàng, mặt hàng..." 
                        class="w-full pl-8 pr-8 py-1.5 text-xs bg-white border border-slate-300 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-slate-400 focus:border-slate-400">
                    <?php if (!empty($keyword)): ?>
                        <button type="button" onclick="document.getElementById('searchKeyword').value=''; filterPYC();" class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer" title="Xóa từ khóa">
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
                        <th class="py-3 px-4">Mã phiếu</th>
                        <th class="py-3 px-3">Ngày YC</th>
                        <th class="py-3 px-3">Khách hàng / Đơn vị</th>
                        <th class="py-3 px-3">Thành phẩm</th>
                        <th class="py-3 px-3 text-right">Tổng SL</th>
                        <th class="py-3 px-3 text-center">Trạng thái</th>
                        <th class="py-3 px-4 text-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100" id="pycTableBody">
                    <?php if (empty($danhSachPhieu)): ?>
                        <tr>
                            <td colspan="7" class="py-10 text-center text-slate-500">
                                <i class="fa-solid fa-box-open text-2xl mb-2 block text-slate-300"></i>
                                <span>Hiện không có phiếu yêu cầu xuất nào phù hợp điều kiện lọc.</span>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($danhSachPhieu as $p): 
                            $isChoDieuPhoi = in_array($p['trangThai'], ['Chờ điều phối', 'Chờ xử lý']);
                            $detailUrl = $buildDetailUrl($p['maPhieuYeuCau']);
                        ?>
                            <tr class="hover:bg-slate-50/80 transition-colors pyc-row"
                                data-pyc="<?= htmlspecialchars($p['maPhieuYeuCau'], ENT_QUOTES, 'UTF-8') ?>">
                                <td class="py-3 px-4 font-mono font-semibold text-slate-900 whitespace-nowrap">
                                    <?= htmlspecialchars($p['maPhieuYeuCau']) ?>
                                </td>
                                <td class="py-3 px-3 text-slate-600 whitespace-nowrap">
                                    <?= date('d/m/Y', strtotime($p['ngayYeuCau'])) ?>
                                </td>
                                <td class="py-3 px-3 text-slate-800 max-w-[200px]">
                                    <div class="font-medium text-slate-900 truncate" title="<?= htmlspecialchars($p['donViYeuCau']) ?>">
                                        <?= htmlspecialchars($p['donViYeuCau']) ?>
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-slate-700 max-w-[260px]">
                                    <div class="truncate" title="<?= htmlspecialchars($p['danhSachMatHang'] ?? '') ?>">
                                        <?= htmlspecialchars($p['danhSachMatHang'] ?? '') ?>
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-right font-semibold text-slate-900 whitespace-nowrap">
                                    <?= number_format($p['tongSoLuong'], 0) ?>
                                    <span class="text-[11px] font-normal text-slate-500">sp</span>
                                </td>
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    <?php if ($isChoDieuPhoi): ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-amber-50 text-amber-800 border border-amber-200">
                                            Chờ điều phối
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            Đã điều phối
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-3 px-4 text-center whitespace-nowrap">
                                    <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>"
                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md text-xs font-medium bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 transition">
                                        <span>Xem & Phân bổ</span>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Thanh phân trang -->
        <div class="px-6 py-3.5 border-t border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-600">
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
                <nav class="flex items-center gap-1" aria-label="Phân trang danh sách phiếu yêu cầu">
                    <!-- Trang trước -->
                    <?php if ($currentPage <= 1): ?>
                        <button type="button" disabled
                            class="px-2.5 py-1 rounded-md border border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed">
                            Trang trước
                        </button>
                    <?php else: ?>
                        <a href="<?= htmlspecialchars($buildListUrl($currentPage - 1), ENT_QUOTES, 'UTF-8') ?>"
                            class="px-2.5 py-1 rounded-md border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-medium transition">
                            Trang trước
                        </a>
                    <?php endif; ?>

                    <!-- Các số trang -->
                    <?php
                    $pagesToShow = [];
                    if ($totalPages <= 7) {
                        for ($i = 1; $i <= $totalPages; $i++) {
                            $pagesToShow[] = $i;
                        }
                    } else {
                        $pagesToShow[] = 1;
                        if ($currentPage > 3) {
                            $pagesToShow[] = '...';
                        }
                        $start = max(2, $currentPage - 1);
                        $end = min($totalPages - 1, $currentPage + 1);
                        for ($i = $start; $i <= $end; $i++) {
                            $pagesToShow[] = $i;
                        }
                        if ($currentPage < $totalPages - 2) {
                            $pagesToShow[] = '...';
                        }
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
                            <a href="<?= htmlspecialchars($buildListUrl((int)$item), ENT_QUOTES, 'UTF-8') ?>"
                                class="px-2.5 py-1 rounded-md border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-medium transition">
                                <?= (int)$item ?>
                            </a>
                        <?php endif;
                    endforeach;
                    ?>

                    <!-- Trang tiếp theo -->
                    <?php if ($currentPage >= $totalPages): ?>
                        <button type="button" disabled
                            class="px-2.5 py-1 rounded-md border border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed">
                            Trang tiếp theo
                        </button>
                    <?php else: ?>
                        <a href="<?= htmlspecialchars($buildListUrl($currentPage + 1), ENT_QUOTES, 'UTF-8') ?>"
                            class="px-2.5 py-1 rounded-md border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-medium transition">
                            Trang tiếp theo
                        </a>
                    <?php endif; ?>
                </nav>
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
