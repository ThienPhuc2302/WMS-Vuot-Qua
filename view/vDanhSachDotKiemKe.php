<?php
/**
 * =========================================================================
 * VIEW: vDanhSachDotKiemKe.php
 * Chức năng: Danh sách kế hoạch đợt kiểm kê đã ban hành
 * Use Case: UC 4.5 - Ban hành kế hoạch đợt kiểm kê
 * Phụ trách: Ban giám đốc (Role: VT06 / BanGiamDoc)
 * Kiến trúc: Chuẩn BiscuitWMS MVC Layout
 * =========================================================================
 */
$backUrl = 'index.php?page=vDotKiemKe';
$totalRecords = (int)($totalRecords ?? count($danhSachDotKiemKe ?? []));
$currentPage = (int)($currentPage ?? 1);
$limit = (int)($limit ?? 5);
$totalPages = (int)($totalPages ?? 1);
$fromRecord = (int)($fromRecord ?? 0);
$toRecord = (int)($toRecord ?? 0);

$buildListUrl = function ($targetPage, $targetLimit = null) use ($limit) {
    $params = ['page' => 'vDotKiemKe', 'action' => 'danhSach'];
    $useLimit = $targetLimit !== null ? (int)$targetLimit : $limit;
    if ($useLimit !== 5) {
        $params['limit'] = $useLimit;
    }
    if ((int)$targetPage > 1) {
        $params['pg'] = (int)$targetPage;
    }
    return 'index.php?' . http_build_query($params);
};
?>
<div class="max-w-7xl mx-auto space-y-5 pb-6">

    <!-- HEADER TRANG -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-start sm:items-center gap-3">
            <a href="<?= $backUrl ?>"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-xs transition shrink-0">
                <i class="fa-solid fa-arrow-left text-slate-500"></i>
                <span>Trở lại</span>
            </a>
            <div>
                <h1 class="text-xl font-bold text-slate-900 flex items-center gap-2.5">
                    <i class="fa-solid fa-list-check text-amber-600"></i>
                    <span>Danh sách kế hoạch đợt kiểm kê</span>
                </h1>
                <p class="text-sm text-slate-500 mt-0.5">
                    Theo dõi các đợt kiểm kê đã ban hành, phạm vi kho, thời gian thực hiện và nhóm kiểm kê được phân công
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2.5 self-start sm:self-auto shrink-0">
            <button type="button" onclick="window.location.href='index.php?page=vDotKiemKe&action=danhSach'"
                class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold flex items-center gap-1.5 shadow-xs transition cursor-pointer whitespace-nowrap">
                <i class="fa-solid fa-rotate text-slate-500"></i>
                <span>Làm mới</span>
            </button>
        </div>
    </div>

    <!-- DANH SÁCH ĐỢT KIỂM KÊ ĐÃ BAN HÀNH -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-3.5 border-b border-slate-200 flex items-center justify-between bg-slate-50/60">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-list-check text-amber-600 text-base"></i>
                <h2 class="text-base font-bold text-slate-900 uppercase tracking-tight">
                    DANH SÁCH KẾ HOẠCH ĐỢT KIỂM KÊ
                </h2>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] table-fixed text-left border-collapse text-xs sm:text-[13px]">
                <colgroup>
                    <col class="w-[15%]">
                    <col class="w-[23%]">
                    <col class="w-[15%]">
                    <col class="w-[12%]">
                    <col class="w-[24%]">
                    <col class="w-[11%]">
                </colgroup>
                <thead>
                    <tr class="bg-slate-100/80 border-b border-slate-200 text-slate-600 uppercase font-semibold text-[11px] tracking-wider">
                        <th class="py-3.5 pl-6 pr-4 align-middle">Mã đợt kiểm kê</th>
                        <th class="py-3.5 px-4 align-middle">Tên đợt kiểm kê</th>
                        <th class="py-3.5 px-4 align-middle">Kho kiểm kê</th>
                        <th class="py-3.5 px-4 align-middle">Thời gian</th>
                        <th class="py-3.5 px-4 align-middle">Người kiểm kê phân công</th>
                        <th class="py-3.5 pl-4 pr-6 text-center align-middle">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($danhSachDotKiemKe)): ?>
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400 text-sm">
                                Chưa có đợt kiểm kê nào được ban hành trong hệ thống.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($danhSachDotKiemKe as $dot):
                            $tt = trim((string)($dot['trangThai'] ?? ''));
                            if ($tt === 'Đang diễn ra') {
                                $badgeClass = 'bg-amber-50 text-amber-800 border-amber-200';
                                $dotColor = 'bg-amber-500';
                            } elseif ($tt === 'Mới tạo') {
                                $badgeClass = 'bg-sky-50 text-sky-700 border-sky-200';
                                $dotColor = 'bg-sky-500';
                            } elseif ($tt === 'Hoàn tất') {
                                $badgeClass = 'bg-emerald-50 text-emerald-700 border-emerald-200';
                                $dotColor = 'bg-emerald-500';
                            } elseif ($tt === 'Hủy') {
                                $badgeClass = 'bg-rose-50 text-rose-700 border-rose-200';
                                $dotColor = 'bg-rose-500';
                            } else {
                                $badgeClass = 'bg-slate-100 text-slate-700 border-slate-200';
                                $dotColor = 'bg-slate-400';
                            }
                        ?>
                            <tr class="transition-colors hover:bg-slate-50/80">
                                <td class="py-4 pl-6 pr-4 font-mono font-semibold text-slate-900 text-xs break-words align-top">
                                    <?= htmlspecialchars($dot['maDotKiemKe']) ?>
                                </td>
                                <td class="py-4 px-4 font-medium text-slate-900 leading-relaxed break-words align-top">
                                    <?= htmlspecialchars($dot['tenDotKiemKe']) ?>
                                </td>
                                <td class="py-4 px-4 text-slate-700 leading-relaxed break-words align-top">
                                    <?= htmlspecialchars($dot['tenKho'] ?? $dot['maKho']) ?>
                                </td>
                                <td class="py-4 px-4 text-slate-700 text-xs leading-relaxed align-top">
                                    <div class="font-medium text-slate-800 whitespace-nowrap"><?= date('d/m/Y', strtotime($dot['ngayBatDau'])) ?></div>
                                    <?php if (!empty($dot['ngayKetThuc'])): ?>
                                        <div class="text-slate-500 whitespace-nowrap mt-0.5">→ <?= date('d/m/Y', strtotime($dot['ngayKetThuc'])) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-4 text-slate-800 align-top">
                                    <?php if (!empty($dot['phanCong'])): ?>
                                        <div class="flex flex-col gap-1.5">
                                            <?php foreach ($dot['phanCong'] as $pc):
                                                $isLeader = ($pc['vaiTroTrongNhom'] === 'Trưởng nhóm');
                                            ?>
                                                <div class="grid grid-cols-[84px_minmax(0,1fr)_auto] items-baseline gap-x-2 text-xs leading-snug">
                                                    <span class="<?= $isLeader ? 'font-semibold text-amber-700' : 'text-slate-400' ?>">
                                                        <?= $isLeader ? 'Trưởng nhóm' : 'Thành viên' ?>
                                                    </span>
                                                    <span class="truncate <?= $isLeader ? 'font-semibold text-slate-900' : 'font-medium text-slate-700' ?>" title="<?= htmlspecialchars($pc['hoTen']) ?>">
                                                        <?= htmlspecialchars($pc['hoTen']) ?>
                                                    </span>
                                                    <span class="text-slate-400 font-mono text-[11px] text-right"><?= htmlspecialchars($pc['maNV']) ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <?= !empty($dot['tenNguoiKiemKe']) ? htmlspecialchars($dot['tenNguoiKiemKe']) : '<span class="text-slate-400 italic">Chưa phân công</span>' ?>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 pl-4 pr-6 text-center align-top">
                                    <span class="inline-flex items-center justify-center gap-1.5 px-2.5 py-1 rounded-full border text-[11px] font-medium whitespace-nowrap <?= $badgeClass ?>">
                                        <span class="w-1.5 h-1.5 rounded-full shrink-0 <?= $dotColor ?>"></span>
                                        <span><?= htmlspecialchars($tt) ?></span>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- PHÂN TRANG DANH SÁCH KẾ HOẠCH ĐỢT KIỂM KÊ -->
        <div class="px-6 py-3.5 border-t border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-600">
            <div class="flex flex-wrap items-center gap-3">
                <span>
                    <?php if ($totalRecords > 0): ?>
                        Đang hiển thị <strong class="text-slate-900"><?= $fromRecord ?>–<?= $toRecord ?></strong> trên tổng <strong class="text-slate-900"><?= $totalRecords ?></strong> đợt kiểm kê
                    <?php else: ?>
                        Không có đợt kiểm kê nào
                    <?php endif; ?>
                </span>

                <div class="flex items-center gap-1.5">
                    <label for="pageSizeSelect" class="text-slate-500">Hiển thị:</label>
                    <select id="pageSizeSelect" onchange="changeDotPageSize(this.value)"
                        class="py-1 px-2 text-xs bg-white border border-slate-300 rounded-md text-slate-700 focus:outline-none focus:ring-1 focus:ring-amber-500">
                        <option value="5" <?= $limit === 5 ? 'selected' : '' ?>>5</option>
                        <option value="10" <?= $limit === 10 ? 'selected' : '' ?>>10</option>
                        <option value="20" <?= $limit === 20 ? 'selected' : '' ?>>20</option>
                        <option value="50" <?= $limit === 50 ? 'selected' : '' ?>>50</option>
                    </select>
                </div>
            </div>

            <?php if ($totalRecords > 0): ?>
                <nav class="flex items-center gap-1" aria-label="Phân trang đợt kiểm kê">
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
                            <a href="<?= htmlspecialchars($buildListUrl((int)$item), ENT_QUOTES, 'UTF-8') ?>"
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
function changeDotPageSize(newLimit) {
    const lim = parseInt(newLimit, 10) || 5;
    let url = 'index.php?page=vDotKiemKe&action=danhSach';
    if (lim !== 5) {
        url += '&limit=' + encodeURIComponent(lim);
    }
    window.location.href = url;
}
</script>
