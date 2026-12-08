<?php
/**
 * =========================================================================
 * HELPER PHÂN TRANG DÙNG CHUNG TOÀN HỆ THỐNG (BiscuitWMS)
 * Chuẩn giao diện: < Trước | 1 (bg-amber-600) | 2 | ... | Sau >
 * =========================================================================
 */
if (!function_exists('renderWmsPaginationLinks')) {
    /**
     * @param int      $currentPage Trang hiện tại (>= 1)
     * @param int      $totalPages  Tổng số trang (>= 1)
     * @param callable $buildUrlFn  Hàm nhận (int $page): string URL
     * @param string   $ariaLabel   Nhãn aria-label cho <nav>
     */
    function renderWmsPaginationLinks(int $currentPage, int $totalPages, callable $buildUrlFn, string $ariaLabel = 'Phân trang'): void
    {
        $currentPage = max(1, $currentPage);
        $totalPages  = max(1, $totalPages);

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
            $end   = min($totalPages - 1, $currentPage + 1);
            for ($i = $start; $i <= $end; $i++) {
                $pagesToShow[] = $i;
            }
            if ($currentPage < $totalPages - 2) {
                $pagesToShow[] = '...';
            }
            $pagesToShow[] = $totalPages;
        }
        ?>
        <nav class="flex flex-wrap items-center justify-center sm:justify-end gap-1.5 text-xs" aria-label="<?= htmlspecialchars($ariaLabel, ENT_QUOTES, 'UTF-8') ?>">
            <?php if ($currentPage <= 1): ?>
                <button type="button" disabled
                    class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-300 cursor-not-allowed inline-flex items-center gap-1">
                    <i class="fa-solid fa-chevron-left text-[10px]"></i>Trước
                </button>
            <?php else: ?>
                <a href="<?= htmlspecialchars((string)$buildUrlFn($currentPage - 1), ENT_QUOTES, 'UTF-8') ?>"
                    class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-medium transition inline-flex items-center gap-1">
                    <i class="fa-solid fa-chevron-left text-[10px]"></i>Trước
                </a>
            <?php endif; ?>

            <?php foreach ($pagesToShow as $item): ?>
                <?php if ($item === '...'): ?>
                    <span class="px-1.5 text-slate-400 font-semibold select-none">...</span>
                <?php elseif ((int)$item === $currentPage): ?>
                    <span aria-current="page"
                        class="w-8 h-8 rounded-lg inline-flex items-center justify-center bg-amber-600 text-white font-semibold shadow-sm">
                        <?= (int)$item ?>
                    </span>
                <?php else: ?>
                    <a href="<?= htmlspecialchars((string)$buildUrlFn((int)$item), ENT_QUOTES, 'UTF-8') ?>"
                        class="w-8 h-8 rounded-lg inline-flex items-center justify-center border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-medium transition">
                        <?= (int)$item ?>
                    </a>
                <?php endif; ?>
            <?php endforeach; ?>

            <?php if ($currentPage >= $totalPages): ?>
                <button type="button" disabled
                    class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-300 cursor-not-allowed inline-flex items-center gap-1">
                    Sau<i class="fa-solid fa-chevron-right text-[10px]"></i>
                </button>
            <?php else: ?>
                <a href="<?= htmlspecialchars((string)$buildUrlFn($currentPage + 1), ENT_QUOTES, 'UTF-8') ?>"
                    class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-medium transition inline-flex items-center gap-1">
                    Sau<i class="fa-solid fa-chevron-right text-[10px]"></i>
                </a>
            <?php endif; ?>
        </nav>
        <?php
    }
}
