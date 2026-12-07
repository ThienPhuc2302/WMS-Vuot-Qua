<?php
/**
 * =========================================================================
 * VIEW: vKiemDinhTP.php
 * Chức năng: Lập biên bản kiểm định thành phẩm & Xem lại lịch sử kiểm định
 * Luồng 2 trang:
 *   - Trang 1 (không có ?maLo=...): Danh sách phiếu YC + Danh sách lô thuộc phiếu
 *   - Trang 2 (có ?maLo=...): Mục 1 (Tiêu chí), Mục 2 (Thông tin lô), Mục 3 (Kết luận)
 * =========================================================================
 */
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

$hienThiNgay = static function ($value) {
    if (!$value) {
        return '—';
    }
    return date('d/m/Y', strtotime($value));
};

$hienThiNgayGio = static function ($value) {
    if (!$value) {
        return '—';
    }
    return date('d/m/Y H:i', strtotime($value));
};

$tinhTrangHienThi = static function (int $current, int $total, int $maxVisible = 4): array {
    if ($total <= $maxVisible) {
        return ['start' => 1, 'end' => $total];
    }
    $start = ($current < $maxVisible)
        ? 1
        : max(1, min($current - 1, $total - $maxVisible + 1));
    $end = min($total, $start + $maxVisible - 1);
    return ['start' => $start, 'end' => $end];
};

// Xác định đang ở Trang 1 (Danh sách) hay Trang 2 (Chi tiết lô kiểm định)
$isTrangChiTiet = isset($_GET['maLo']) && trim((string)$_GET['maLo']) !== '' && !empty($loDangChon);

// Phân loại 2 Tab: Phiếu chờ kiểm định | Lịch sử đã kiểm định
$danhSachPhieuChoKD = [];
$danhSachPhieuLichSu = [];
foreach ($danhSachPhieu as $phItem) {
    if ((int)($phItem['soLoChoKD'] ?? 0) > 0) {
        $danhSachPhieuChoKD[] = $phItem;
    } else {
        $danhSachPhieuLichSu[] = $phItem;
    }
}
$countPhieuChoKD = count($danhSachPhieuChoKD);
$countPhieuLichSu = count($danhSachPhieuLichSu);

if (isset($_GET['tab']) && in_array($_GET['tab'], ['pending', 'history'], true)) {
    $activeQcTab = $_GET['tab'];
} elseif (!empty($phieuDangChon)) {
    $activeQcTab = ((int)($phieuDangChon['soLoChoKD'] ?? 0) > 0) ? 'pending' : 'history';
} else {
    $activeQcTab = 'pending';
}

$trangThaiLoc = isset($_GET['status']) && is_string($_GET['status']) ? trim($_GET['status']) : '';
$danhSachPhieuTab = ($activeQcTab === 'history') ? $danhSachPhieuLichSu : $danhSachPhieuChoKD;

if ($trangThaiLoc !== '') {
    $danhSachPhieuTab = array_values(array_filter($danhSachPhieuTab, function ($ph) use ($trangThaiLoc) {
        $soLoCho = (int)($ph['soLoChoKD'] ?? 0);
        $isPending = ($soLoCho > 0);
        if ($trangThaiLoc === 'pending') return $isPending;
        if ($trangThaiLoc === 'inspected') return !$isPending;
        return true;
    }));
}

// Phân trang danh sách phiếu yêu cầu nhập thành phẩm (10 dòng / trang)
$pageSizePhieu = 10;
$currentPagePhieu = isset($_GET['p']) ? max(1, (int)$_GET['p']) : 1;
$totalPhieu = count($danhSachPhieuTab);
$totalPagesPhieu = max(1, (int)ceil($totalPhieu / $pageSizePhieu));

if (!empty($phieuDangChon) && !isset($_GET['p'])) {
    foreach ($danhSachPhieuTab as $idx => $item) {
        if ($item['maPhieuYeuCau'] === $phieuDangChon['maPhieuYeuCau']) {
            $currentPagePhieu = (int)floor($idx / $pageSizePhieu) + 1;
            break;
        }
    }
}
if ($currentPagePhieu > $totalPagesPhieu) {
    $currentPagePhieu = $totalPagesPhieu;
}

$startIndexPhieu = ($currentPagePhieu - 1) * $pageSizePhieu;
$danhSachPhieuTrang = array_slice($danhSachPhieuTab, $startIndexPhieu, $pageSizePhieu);

// Phân trang cho danh sách lô thành phẩm của phiếu đang chọn (5 lô / trang)
$pageSizeLo = 5;
$currentPageLo = isset($_GET['pl']) ? max(1, (int)$_GET['pl']) : 1;
$totalLo = isset($danhSachLoCuaPhieu) ? count($danhSachLoCuaPhieu) : 0;
$totalPagesLo = max(1, (int)ceil($totalLo / $pageSizeLo));

if (!empty($loDangChon) && !isset($_GET['pl'])) {
    foreach ($danhSachLoCuaPhieu as $idxLo => $itemLo) {
        if ($itemLo['maLoTP'] === $loDangChon['maLoTP']) {
            $currentPageLo = (int)floor($idxLo / $pageSizeLo) + 1;
            break;
        }
    }
}
if ($currentPageLo > $totalPagesLo) {
    $currentPageLo = $totalPagesLo;
}
$startIndexLo = ($currentPageLo - 1) * $pageSizeLo;
$danhSachLoTrang = isset($danhSachLoCuaPhieu) ? array_slice($danhSachLoCuaPhieu, $startIndexLo, $pageSizeLo) : [];

// URL quay lại Trang 1 (giữ đúng phiếu, từ khóa và số trang đang xem)
$urlQuayLaiDanhSach = 'index.php?' . http_build_query([
    'page' => 'vKiemDinhTP',
    'tab' => $activeQcTab,
    'q' => $tuKhoa,
    'maPhieu' => $phieuDangChon['maPhieuYeuCau'] ?? '',
    'p' => $currentPagePhieu,
    'pl' => $currentPageLo
]);

// Xác định trạng thái lô đang chọn (Đang chờ kiểm định hay Đã kiểm định - Xem lịch sử)
$loDangChoKD = !empty($loDangChon)
    && in_array($loDangChon['trangThaiKiemDinh'], ['Chờ kiểm định', 'Chờ kiểm định QC'], true);
$daKiemDinhLo = !empty($loDangChon) && !$loDangChoKD;
$chiTietLichSu = $lichSuBienBan['chiTiet'] ?? [];

$tenNguoiKiemDinh = $daKiemDinhLo && !empty($lichSuBienBan['tenNguoiKiemDinh'])
    ? $lichSuBienBan['tenNguoiKiemDinh']
    : ($_SESSION['user']['hoTen'] ?? ($_SESSION['user']['maNV'] ?? 'Nhân viên QC'));
?>

<!-- Container chứa các thanh Toast thông báo nổi thu gọn ở góc trên bên phải -->
<div id="toastContainer" class="fixed top-5 right-5 z-50 flex flex-col items-end gap-2 pointer-events-none transition-all duration-300"></div>

<div class="max-w-[1440px] mx-auto space-y-5 pb-6">

    <?php if (!$isTrangChiTiet): ?>
        <!-- =================================================================
             TRANG 1: DANH SÁCH PHIẾU YÊU CẦU & DANH SÁCH LÔ THÀNH PHẨM
        ================================================================== -->
        <div>
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
                <span>Kiểm định chất lượng</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <span class="font-semibold text-slate-800">Kiểm định thành phẩm</span>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">
                Lập biên bản kiểm định thành phẩm
            </h1>

            <p class="text-sm text-slate-500 mt-1">
                Kiểm tra chất lượng các lô thành phẩm thuộc phiếu yêu cầu nhập kho từ xưởng sản xuất hoặc xem lại lịch sử đã kiểm định
            </p>
        </div>

        <!-- BƯỚC 1: DANH SÁCH PHIẾU YÊU CẦU NHẬP THÀNH PHẨM -->
        <?php
        $urlTabPending = 'index.php?' . http_build_query(['page' => 'vKiemDinhTP', 'tab' => 'pending', 'q' => $tuKhoa]);
        $urlTabHistory = 'index.php?' . http_build_query(['page' => 'vKiemDinhTP', 'tab' => 'history', 'q' => $tuKhoa]);
        ?>
        <section class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 pt-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50/40">
                <div class="flex items-center gap-1 -mb-px" role="tablist">
                    <a href="<?= $e($urlTabPending) ?>" onclick="event.preventDefault(); wmsSwapMainPartial(this.href);" role="tab" aria-selected="<?= $activeQcTab === 'pending' ? 'true' : 'false' ?>"
                        class="px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 <?= $activeQcTab === 'pending' ? 'border-amber-600 text-amber-700' : 'border-transparent text-slate-500 hover:text-slate-800' ?> flex items-center gap-2 transition cursor-pointer focus:outline-none">
                        <i class="fa-solid fa-list-check text-sm"></i>
                        <span>Phiếu chờ kiểm định</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?= $activeQcTab === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700' ?> tabular-nums"><?= $countPhieuChoKD ?></span>
                    </a>
                    <a href="<?= $e($urlTabHistory) ?>" onclick="event.preventDefault(); wmsSwapMainPartial(this.href);" role="tab" aria-selected="<?= $activeQcTab === 'history' ? 'true' : 'false' ?>"
                        class="px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 <?= $activeQcTab === 'history' ? 'border-amber-600 text-amber-700' : 'border-transparent text-slate-500 hover:text-slate-800' ?> flex items-center gap-2 transition cursor-pointer focus:outline-none">
                        <i class="fa-solid fa-clock-rotate-left text-sm"></i>
                        <span>Lịch sử đã kiểm định</span>
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold <?= $activeQcTab === 'history' ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700' ?> tabular-nums"><?= $countPhieuLichSu ?></span>
                    </a>
                </div>

                <form method="get" action="index.php" class="flex flex-wrap sm:flex-nowrap items-center gap-2 pb-2.5 w-full sm:w-auto">
                    <input type="hidden" name="page" value="vKiemDinhTP">
                    <input type="hidden" name="tab" value="<?= $e($activeQcTab) ?>">

                    <select
                        name="status"
                        onchange="this.form.submit()"
                        class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-700 focus:outline-none focus:border-amber-500 cursor-pointer"
                        title="Lọc theo trạng thái phiếu"
                    >
                        <option value="" <?= $trangThaiLoc === '' ? 'selected' : '' ?>>Tất cả trạng thái</option>
                        <?php if ($activeQcTab === 'pending'): ?>
                            <option value="pending" <?= $trangThaiLoc === 'pending' ? 'selected' : '' ?>>Chờ kiểm định</option>
                        <?php else: ?>
                            <option value="inspected" <?= $trangThaiLoc === 'inspected' ? 'selected' : '' ?>>Đã kiểm định</option>
                        <?php endif; ?>
                    </select>

                    <input
                        type="text"
                        name="q"
                        value="<?= $e($tuKhoa) ?>"
                        placeholder="Tìm mã phiếu, kế hoạch SX, lô, thành phẩm..."
                        class="w-full sm:w-72 px-3 py-2 text-xs
                               bg-white border border-slate-200
                               rounded-lg focus:outline-none focus:border-amber-500"
                    >

                    <button
                        type="submit"
                        class="px-3.5 py-2 rounded-lg bg-amber-600 hover:bg-amber-700
                               text-white text-xs font-semibold transition-all shadow-sm cursor-pointer"
                    >
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse erp-table">
                    <thead>
                        <tr class="bg-slate-50 text-slate-700 text-xs uppercase font-semibold border-b border-slate-200">
                            <th class="py-3.5 px-5">Mã phiếu YC</th>
                            <th class="py-3.5 px-4">Kế hoạch SX</th>
                            <th class="py-3.5 px-4">Xưởng sản xuất</th>
                            <th class="py-3.5 px-4">Người yêu cầu</th>
                            <th class="py-3.5 px-4">Ngày yêu cầu</th>
                            <th class="py-3.5 px-5">Tiến độ phiếu</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-slate-100 text-xs">
                        <?php foreach ($danhSachPhieuTrang as $phieu): ?>
                            <?php
                            $dangChon = $phieu['maPhieuYeuCau'] === ($phieuDangChon['maPhieuYeuCau'] ?? '');
                            $urlChonPhieu = 'index.php?' . http_build_query([
                                'page' => 'vKiemDinhTP',
                                'tab' => $activeQcTab,
                                'q' => $tuKhoa,
                                'maPhieu' => $phieu['maPhieuYeuCau'],
                                'p' => $currentPagePhieu
                            ]) . '#qc-lo-section';

                            $soLoChoKD = (int)($phieu['soLoChoKD'] ?? 0);

                            if ($soLoChoKD > 0) {
                                $nhanTrangThaiPhieu = 'Chờ kiểm định';
                                $mauTextPhieu = 'text-amber-600';
                                $mauDotPhieu = 'bg-amber-500';
                            } else {
                                $nhanTrangThaiPhieu = 'Đã kiểm định';
                                $mauTextPhieu = 'text-emerald-600';
                                $mauDotPhieu = 'bg-emerald-500';
                            }
                            ?>

                            <tr
                                id="qc-phieu-row-<?= $e($phieu['maPhieuYeuCau']) ?>"
                                onclick="wmsSwapMainPartial('<?= $e($urlChonPhieu) ?>', '#qc-lo-section')"
                                class="<?= $dangChon
                                    ? 'bg-amber-100/50 border-l-4 border-amber-500 font-semibold'
                                    : 'hover:bg-slate-50 cursor-pointer' ?> transition-colors"
                            >
                                <td class="py-3 px-5 font-bold text-slate-900 whitespace-nowrap">
                                    <?= $e($phieu['maPhieuYeuCau']) ?>
                                </td>

                                <td class="py-3 px-4 font-medium text-slate-800 whitespace-nowrap">
                                    <?= $e($phieu['maKeHoachSX'] ?? '—') ?>
                                </td>

                                <td class="py-3 px-4 text-slate-700">
                                    <?= $e($phieu['tenXuong'] ?? '—') ?>
                                </td>

                                <td class="py-3 px-4 text-slate-600">
                                    <?= $e($phieu['tenNguoiYeuCau'] ?? ($phieu['nguoiYeuCau'] ?? '—')) ?>
                                </td>

                                <td class="py-3 px-4 text-slate-600 whitespace-nowrap">
                                    <?= $e($hienThiNgay($phieu['ngayYeuCau'] ?? null)) ?>
                                </td>

                                <td class="py-3 px-5 whitespace-nowrap">
                                    <span class="qc-phieu-status inline-flex items-center gap-1.5 text-xs font-semibold <?= $mauTextPhieu ?>">
                                        <span class="w-2 h-2 rounded-full <?= $mauDotPhieu ?> shrink-0"></span><?= $e($nhanTrangThaiPhieu) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                        <?php if (empty($danhSachPhieuTrang)): ?>
                            <tr>
                                <td colspan="6" class="py-8 px-5 text-center text-sm text-slate-500">
                                    <?= $tuKhoa !== '' ? 'Không tìm thấy yêu cầu phù hợp.' : 'Không có phiếu yêu cầu nhập thành phẩm nào.' ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Phân trang phiếu -->
            <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 text-xs text-slate-600 flex flex-wrap items-center justify-between gap-3">
                <div>
                    Hiển thị <strong><?= count($danhSachPhieuTrang) ?></strong> / <strong><?= $totalPhieu ?></strong> phiếu yêu cầu
                </div>

                <?php if ($totalPhieu > 0): ?>
                    <div class="flex items-center gap-1.5">
                        <?php
                        $urlPrev = 'index.php?' . http_build_query([
                            'page' => 'vKiemDinhTP',
                            'tab' => $activeQcTab,
                            'q' => $tuKhoa,
                            'maPhieu' => $phieuDangChon['maPhieuYeuCau'] ?? '',
                            'p' => max(1, $currentPagePhieu - 1)
                        ]);
                        $urlNext = 'index.php?' . http_build_query([
                            'page' => 'vKiemDinhTP',
                            'tab' => $activeQcTab,
                            'q' => $tuKhoa,
                            'maPhieu' => $phieuDangChon['maPhieuYeuCau'] ?? '',
                            'p' => min($totalPagesPhieu, $currentPagePhieu + 1)
                        ]);
                        ?>

                        <a href="<?= $e($urlPrev) ?>"
                            class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 bg-white hover:bg-slate-100 text-xs font-medium <?= ($currentPagePhieu === 1) ? 'opacity-50 pointer-events-none' : '' ?>">
                            <i class="fa-solid fa-chevron-left mr-1"></i>Trước
                        </a>

                        <?php
                        $rangePhieu = $tinhTrangHienThi($currentPagePhieu, $totalPagesPhieu);
                        if ($rangePhieu['start'] > 1):
                        ?>
                            <span class="px-1.5 text-slate-400 font-semibold select-none">...</span>
                        <?php endif; ?>

                        <?php for ($i = $rangePhieu['start']; $i <= $rangePhieu['end']; $i++): ?>
                            <?php
                            $urlPage = 'index.php?' . http_build_query([
                                'page' => 'vKiemDinhTP',
                                'tab' => $activeQcTab,
                                'q' => $tuKhoa,
                                'maPhieu' => $phieuDangChon['maPhieuYeuCau'] ?? '',
                                'p' => $i
                            ]);
                            ?>
                            <?php if ($i === $currentPagePhieu): ?>
                                <span class="w-8 h-8 rounded-lg text-xs font-semibold flex items-center justify-center bg-amber-600 text-white shadow-sm">
                                    <?= $i ?>
                                </span>
                            <?php else: ?>
                                <a href="<?= $e($urlPage) ?>"
                                    class="w-8 h-8 rounded-lg text-xs font-semibold flex items-center justify-center border border-slate-300 text-slate-700 bg-white hover:bg-slate-100">
                                    <?= $i ?>
                                </a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($rangePhieu['end'] < $totalPagesPhieu): ?>
                            <span class="px-1.5 text-slate-400 font-semibold select-none">...</span>
                        <?php endif; ?>

                        <a href="<?= $e($urlNext) ?>"
                            class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 bg-white hover:bg-slate-100 text-xs font-medium <?= ($currentPagePhieu === $totalPagesPhieu) ? 'opacity-50 pointer-events-none' : '' ?>">
                            Sau<i class="fa-solid fa-chevron-right ml-1"></i>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <?php if ($phieuDangChon): ?>
            <!-- BƯỚC 2: DANH SÁCH LÔ THÀNH PHẨM CỦA PHIẾU (BẤM VÀO ĐỂ MỞ TRANG 2) -->
            <section id="qc-lo-section" class="scroll-mt-4 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 bg-slate-50/70">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-bold text-slate-900 flex items-center gap-2">
                            <i class="fa-solid fa-boxes-stacked text-amber-600"></i>
                            <span>Danh sách lô thành phẩm thuộc phiếu <?= $e($phieuDangChon['maPhieuYeuCau']) ?></span>
                        </h2>

                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600">
                            <span><strong>Kế hoạch SX:</strong> <?= $e($phieuDangChon['maKeHoachSX'] ?? '—') ?></span>
                            <span>•</span>
                            <span><strong>Xưởng:</strong> <?= $e($phieuDangChon['tenXuong'] ?? '—') ?></span>
                            <span>•</span>
                            <span><strong>Ngày giao dự kiến:</strong> <?= $e($hienThiNgay($phieuDangChon['ngayGiaoDuKien'] ?? null)) ?></span>
                        </div>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">
                        Chạm vào lô <strong>Chờ kiểm định</strong> để lập biên bản mới, hoặc chạm vào lô <strong>Đạt / Không đạt</strong> để xem lại lịch sử biên bản đã xác nhận.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse erp-table">
                        <thead>
                            <tr class="bg-slate-50 text-slate-700 text-xs uppercase font-semibold border-b border-slate-200">
                                <th class="py-3 px-5">Mã lô TP</th>
                                <th class="py-3 px-4">Tên thành phẩm</th>
                                <th class="py-3 px-4">Quy cách</th>
                                <th class="py-3 px-4 text-right">SL yêu cầu nhập</th>
                                <th class="py-3 px-4">Ngày SX</th>
                                <th class="py-3 px-4">Hạn sử dụng</th>
                                <th class="py-3 px-5 text-right">Tình trạng kiểm định</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100 text-xs">
                            <?php foreach ($danhSachLoTrang as $lo): ?>
                                <?php
                                $choKiemDinh = in_array($lo['trangThaiKiemDinh'], ['Chờ kiểm định', 'Chờ kiểm định QC'], true);

                                $urlChonLo = 'index.php?' . http_build_query([
                                    'page' => 'vKiemDinhTP',
                                    'q' => $tuKhoa,
                                    'maPhieu' => $phieuDangChon['maPhieuYeuCau'],
                                    'maLo' => $lo['maLoTP'],
                                    'p' => $currentPagePhieu,
                                    'pl' => $currentPageLo
                                ]);
                                ?>

                                <tr
                                    id="qc-lotp-row-<?= $e($lo['maLoTP']) ?>"
                                    onclick="location.href='<?= $e($urlChonLo) ?>'"
                                    class="hover:bg-amber-50/70 cursor-pointer transition-colors group"
                                >
                                    <td class="py-3.5 px-5 font-bold text-slate-900 whitespace-nowrap border-l-4 <?= $choKiemDinh ? 'border-amber-500' : ($lo['trangThaiKiemDinh'] === 'Đạt' ? 'border-emerald-500' : 'border-rose-500') ?>">
                                        <?= $e($lo['maLoTP']) ?>
                                    </td>

                                    <td class="py-3.5 px-4 font-semibold text-slate-900">
                                        <?= $e($lo['tenTP']) ?>
                                    </td>

                                    <td class="py-3.5 px-4 text-slate-600">
                                        <?= $e($lo['quyCachDongGoi'] ?? '—') ?>
                                    </td>

                                    <td class="py-3.5 px-4 text-right font-semibold whitespace-nowrap text-slate-800">
                                        <?= number_format((float)$lo['soLuongYeuCau'], 2, ',', '.') ?>
                                        <?= $e($lo['donViTinh']) ?>
                                    </td>

                                    <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">
                                        <?= $e($hienThiNgay($lo['ngaySanXuat'])) ?>
                                    </td>

                                    <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">
                                        <?= $e($hienThiNgay($lo['hanSuDung'])) ?>
                                    </td>

                                    <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                        <?php if ($choKiemDinh): ?>
                                            <span class="qc-lotp-badge inline-flex items-center gap-1.5 text-xs font-semibold text-amber-600">
                                                <span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>Chờ kiểm định
                                                <i class="fa-solid fa-chevron-right text-[10px] text-slate-400 ml-1 group-hover:translate-x-0.5 transition-transform"></i>
                                            </span>
                                        <?php elseif ($lo['trangThaiKiemDinh'] === 'Đạt'): ?>
                                            <span class="qc-lotp-badge inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600">
                                                <span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>Đạt
                                                <i class="fa-solid fa-chevron-right text-[10px] text-slate-400 ml-1 group-hover:translate-x-0.5 transition-transform"></i>
                                            </span>
                                        <?php else: ?>
                                            <span class="qc-lotp-badge inline-flex items-center gap-1.5 text-xs font-semibold text-rose-600">
                                                <span class="w-2 h-2 rounded-full bg-rose-500 shrink-0"></span><?= $e($lo['trangThaiKiemDinh']) ?>
                                                <i class="fa-solid fa-chevron-right text-[10px] text-slate-400 ml-1 group-hover:translate-x-0.5 transition-transform"></i>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <?php if (empty($danhSachLoTrang)): ?>
                                <tr>
                                    <td colspan="7" class="py-6 px-5 text-center text-sm text-slate-500">
                                        Không có lô thành phẩm nào trong phiếu này.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Phân trang cho danh sách lô -->
                <?php if ($totalLo > 0): ?>
                    <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 text-xs text-slate-600 flex flex-wrap items-center justify-between gap-3">
                        <span>Hiển thị <strong><?= count($danhSachLoTrang) ?></strong> / <strong><?= $totalLo ?></strong> lô (Trang <strong><?= $currentPageLo ?></strong> / <strong><?= $totalPagesLo ?></strong>)</span>
                        <div class="flex items-center gap-1.5">
                            <?php
                            $urlPrevLo = 'index.php?' . http_build_query([
                                'page' => 'vKiemDinhTP',
                                'q' => $tuKhoa,
                                'maPhieu' => $phieuDangChon['maPhieuYeuCau'],
                                'p' => $currentPagePhieu,
                                'pl' => max(1, $currentPageLo - 1)
                            ]);
                            $urlNextLo = 'index.php?' . http_build_query([
                                'page' => 'vKiemDinhTP',
                                'q' => $tuKhoa,
                                'maPhieu' => $phieuDangChon['maPhieuYeuCau'],
                                'p' => $currentPagePhieu,
                                'pl' => min($totalPagesLo, $currentPageLo + 1)
                            ]);
                            ?>
                            <a href="<?= $e($urlPrevLo) ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 bg-white hover:bg-slate-100 text-xs font-medium <?= ($currentPageLo === 1) ? 'opacity-50 pointer-events-none' : '' ?>"><i class="fa-solid fa-chevron-left mr-1"></i>Trước</a>
                            <?php
                            $rangeLo = $tinhTrangHienThi($currentPageLo, $totalPagesLo);
                            if ($rangeLo['start'] > 1):
                            ?>
                                <span class="px-1.5 text-slate-400 font-semibold select-none">...</span>
                            <?php endif; ?>
                            <?php for ($j = $rangeLo['start']; $j <= $rangeLo['end']; $j++): ?>
                                <?php
                                $urlPageLo = 'index.php?' . http_build_query([
                                    'page' => 'vKiemDinhTP',
                                    'q' => $tuKhoa,
                                    'maPhieu' => $phieuDangChon['maPhieuYeuCau'],
                                    'p' => $currentPagePhieu,
                                    'pl' => $j
                                ]);
                                ?>
                                <a href="<?= $e($urlPageLo) ?>" class="w-8 h-8 rounded-lg flex items-center justify-center border text-xs font-semibold <?= ($j === $currentPageLo) ? 'bg-amber-600 text-white border-amber-600 shadow-sm' : 'border-slate-300 bg-white hover:bg-slate-100 text-slate-700' ?>"><?= $j ?></a>
                            <?php endfor; ?>
                            <?php if ($rangeLo['end'] < $totalPagesLo): ?>
                                <span class="px-1.5 text-slate-400 font-semibold select-none">...</span>
                            <?php endif; ?>
                            <a href="<?= $e($urlNextLo) ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 bg-white hover:bg-slate-100 text-xs font-medium <?= ($currentPageLo === $totalPagesLo) ? 'opacity-50 pointer-events-none' : '' ?>">Sau<i class="fa-solid fa-chevron-right ml-1"></i></a>
                        </div>
                    </div>
                <?php endif; ?>
            </section>
        <?php else: ?>
            <div class="bg-white border border-slate-200 rounded-xl p-8 text-center text-sm text-slate-500 shadow-sm">
                <i class="fa-solid fa-clipboard-list text-3xl text-slate-300 mb-2 block"></i>
                Hiện không có phiếu yêu cầu nhập thành phẩm nào.
            </div>
        <?php endif; ?>

    <?php else: ?>
        <!-- =================================================================
             TRANG 2: CHI TIẾT KIỂM ĐỊNH LÔ THÀNH PHẨM (MỤC 1, MỤC 2, MỤC 3)
        ================================================================== -->
        <div class="space-y-2">
            <!-- Breadcrumb -->
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs text-slate-500 mb-1.5">
                <span>Kiểm định chất lượng</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <a href="<?= $e($urlQuayLaiDanhSach) ?>" class="hover:text-amber-700 font-medium transition-colors">
                    Kiểm định thành phẩm
                </a>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <a href="<?= $e($urlQuayLaiDanhSach) ?>" class="hover:text-amber-700 font-medium transition-colors">
                    <?= $e($phieuDangChon['maPhieuYeuCau'] ?? '') ?>
                </a>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <span class="font-semibold text-slate-800"><?= $e($loDangChon['maLoTP']) ?></span>
            </nav>

            <!-- Tiêu đề + Nút quay lại danh sách -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-bold text-slate-900 mt-1">
                        <?= $daKiemDinhLo ? 'Chi tiết biên bản kiểm định thành phẩm' : 'Lập biên bản kiểm định thành phẩm' ?>
                    </h1>
                    <p class="text-sm text-slate-500 mt-0.5">
                        Đánh giá các tiêu chí kỹ thuật và xác nhận kết quả kiểm định cho lô <strong><?= $e($loDangChon['maLoTP']) ?></strong>
                    </p>
                </div>

                <a
                    href="<?= $e($urlQuayLaiDanhSach) ?>"
                    class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs sm:text-sm font-semibold text-slate-700 shadow-xs transition-all shrink-0"
                >
                    <i class="fa-solid fa-arrow-left text-slate-500"></i>
                    <span>Quay lại danh sách</span>
                </a>
            </div>
        </div>

        <!-- FORM ĐÁNH GIÁ TIÊU CHÍ & KẾT LUẬN LÔ THÀNH PHẨM (MỤC 1, 2, 3) -->
        <form
            id="qcFormTP"
            method="post"
            action="index.php?page=vKiemDinhTP&amp;action=save"
            data-readonly="<?= $daKiemDinhLo ? '1' : '0' ?>"
            class="space-y-5"
        >
            <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token'] ?? '') ?>">
            <input type="hidden" name="maPhieuYeuCau" value="<?= $e($phieuDangChon['maPhieuYeuCau']) ?>">
            <input type="hidden" name="maLoTP" value="<?= $e($loDangChon['maLoTP']) ?>">

            <!-- MỤC 1: DANH SÁCH TIÊU CHÍ KIỂM ĐỊNH THÀNH PHẨM -->
            <section class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
                    <div>
                        <h2 class="font-bold text-slate-900 flex items-center gap-2">
                            <i class="fa-solid fa-list-check text-amber-600"></i>
                            <span>
                                1. <?= $daKiemDinhLo ? 'Lịch sử tiêu chí kiểm định:' : 'Tiêu chí kiểm định thành phẩm:' ?>
                                <?= $e($loDangChon['tenTP']) ?> (<?= $e($loDangChon['maLoTP']) ?>)
                            </span>
                        </h2>
                        <p class="text-xs text-slate-500 mt-1">
                            <?php if ($daKiemDinhLo): ?>
                                Biên bản đã được xác nhận lúc <strong><?= $e($hienThiNgayGio($lichSuBienBan['ngayKiemDinh'] ?? null)) ?></strong> bởi <strong><?= $e($tenNguoiKiemDinh) ?></strong> (Chỉ xem, không thể chỉnh sửa).
                            <?php else: ?>
                                Các tiêu chí có dấu <span class="text-rose-600 font-bold">*</span> là tiêu chí bắt buộc kiểm tra. Vui lòng chọn Đạt / Không đạt cho từng tiêu chí.
                            <?php endif; ?>
                        </p>
                    </div>

                    <?php if ($daKiemDinhLo && !empty($lichSuBienBan['maBienBan'])): ?>
                        <span class="px-3 py-1 rounded-full text-xs font-bold <?= ($lichSuBienBan['ketQuaTongThe'] ?? '') === 'Đạt' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700' ?>">
                            Mã BB: <?= $e($lichSuBienBan['maBienBan']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <?php if (empty($danhSachTieuChi)): ?>
                    <div class="p-5 text-sm text-rose-700 bg-rose-50">
                        Chưa khai báo tiêu chí kiểm định cho thành phẩm này trong CSDL.
                    </div>
                <?php else: ?>
                    <div class="w-full">
                        <table class="w-full table-fixed text-left border-collapse erp-table">
                            <thead>
                                <tr class="bg-slate-50 text-slate-700 text-xs uppercase font-semibold border-b border-slate-200">
                                    <th class="py-3 px-4 w-24 text-center whitespace-nowrap">Áp dụng</th>
                                    <th class="py-3 px-4 w-[28%]">Tên tiêu chí</th>
                                    <th class="py-3 px-4">Quy chuẩn kỹ thuật</th>
                                    <th class="py-3 px-4 w-40 whitespace-nowrap">Đánh giá</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-slate-100 text-xs">
                                <?php foreach ($danhSachTieuChi as $tc): ?>
                                    <?php
                                    $maTC = $e($tc['maTieuChi']);
                                    $batBuoc = (int)$tc['batBuoc'] === 1;
                                    $ctLichSu = $chiTietLichSu[$tc['maTieuChi']] ?? null;
                                    $duocChonLichSu = !$daKiemDinhLo || $ctLichSu !== null || $batBuoc;
                                    $giaTriDanhGia = $ctLichSu !== null ? (string)$ctLichSu['danhGia'] : '';
                                    ?>

                                    <tr
                                        class="qc-tieu-chi-row transition-colors <?= $duocChonLichSu ? 'bg-amber-50/20' : 'row-disabled opacity-60' ?>"
                                        data-matc="<?= $maTC ?>"
                                        data-batbuoc="<?= $batBuoc ? '1' : '0' ?>"
                                    >
                                        <td class="py-3 px-4 whitespace-nowrap text-center align-middle">
                                            <label class="inline-flex items-center justify-center <?= ($batBuoc || $daKiemDinhLo) ? 'cursor-not-allowed' : 'cursor-pointer' ?> select-none">
                                                <input
                                                    type="checkbox"
                                                    class="qc-chon-tieu-chi accent-amber-600 w-4 h-4"
                                                    <?= $duocChonLichSu ? 'checked' : '' ?>
                                                    <?= $batBuoc ? 'data-locked="1"' : '' ?>
                                                    <?= $daKiemDinhLo ? 'disabled' : '' ?>
                                                >
                                            </label>
                                        </td>

                                        <td class="py-3 px-4 font-semibold text-slate-900 ten-tieu-chi break-words align-middle" style="white-space: normal;">
                                            <?= $e($tc['tenTieuChi']) ?>
                                            <?php if ($batBuoc): ?>
                                                <span class="text-rose-600 font-bold ml-0.5" title="Tiêu chí bắt buộc">*</span>
                                            <?php else: ?>
                                                <span class="ml-1.5 px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 text-[10px] font-normal">Tùy chọn</span>
                                            <?php endif; ?>
                                        </td>

                                        <td class="py-3 px-4 text-slate-600 font-medium quy-chuan-tc break-words align-middle" style="white-space: normal;">
                                            <?= $e($tc['quyChuan']) ?>
                                        </td>

                                        <td class="py-3 px-4 whitespace-nowrap align-middle">
                                            <select
                                                name="danhGia[<?= $maTC ?>]"
                                                <?= ($daKiemDinhLo || !$duocChonLichSu) ? 'disabled' : '' ?>
                                                class="w-full px-2.5 py-1.5 border border-slate-300
                                                       rounded-lg bg-white text-xs font-semibold text-slate-800
                                                       focus:outline-none focus:border-slate-400 focus:ring-1 focus:ring-slate-300
                                                       disabled:bg-slate-100 disabled:text-slate-600 qc-danhgia-select <?= $daKiemDinhLo ? 'cursor-not-allowed' : 'cursor-pointer' ?>"
                                            >
                                                <option value="">-- Đánh giá --</option>
                                                <option value="1" <?= $giaTriDanhGia === '1' ? 'selected' : '' ?>>Đạt</option>
                                                <option value="0" <?= $giaTriDanhGia === '0' ? 'selected' : '' ?>>Không đạt</option>
                                            </select>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div id="qcTieuChiPaginationTP" class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 text-xs text-slate-600 flex flex-wrap items-center justify-between gap-3"></div>
                <?php endif; ?>
            </section>

            <!-- MỤC 2 & MỤC 3: THÔNG TIN LÔ THÀNH PHẨM & KẾT LUẬN KIỂM ĐỊNH -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">

                <!-- MỤC 2: Thông tin lô thành phẩm -->
                <section class="lg:col-span-7 bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-col">
                    <div class="border-b border-slate-100 pb-3">
                        <h2 class="font-bold text-slate-900 flex items-center gap-2">
                            <i class="fa-solid fa-circle-info text-amber-600"></i>
                            <span>2. Thông tin lô thành phẩm</span>
                        </h2>
                    </div>

                    <dl class="flex-1 grid grid-cols-2 sm:grid-cols-3 gap-x-5 gap-y-6 py-6 content-between text-sm">
                        <div class="min-w-0">
                            <dt class="text-xs text-slate-500 uppercase font-semibold">Mã lô TP</dt>
                            <dd class="mt-1 font-bold text-slate-900 break-all">
                                <?= $e($loDangChon['maLoTP']) ?>
                            </dd>
                        </div>

                        <div class="min-w-0 sm:col-span-2">
                            <dt class="text-xs text-slate-500 uppercase font-semibold">Tên thành phẩm</dt>
                            <dd class="mt-1 font-bold text-slate-900 break-words">
                                <?= $e($loDangChon['tenTP']) ?>
                            </dd>
                        </div>

                        <div class="min-w-0">
                            <dt class="text-xs text-slate-500 uppercase font-semibold">SL yêu cầu nhập</dt>
                            <dd class="mt-1 font-bold text-slate-900">
                                <?= number_format((float)$loDangChon['soLuongYeuCau'], 2, ',', '.') ?>
                                <?= $e($loDangChon['donViTinh']) ?>
                            </dd>
                        </div>

                        <div class="min-w-0">
                            <dt class="text-xs text-slate-500 uppercase font-semibold">Ngày sản xuất</dt>
                            <dd class="mt-1 font-medium text-slate-800">
                                <?= $e($hienThiNgay($loDangChon['ngaySanXuat'])) ?>
                            </dd>
                        </div>

                        <div class="min-w-0">
                            <dt class="text-xs text-slate-500 uppercase font-semibold">Hạn sử dụng</dt>
                            <dd class="mt-1 font-medium text-slate-800">
                                <?= $e($hienThiNgay($loDangChon['hanSuDung'])) ?>
                            </dd>
                        </div>

                        <div class="min-w-0">
                            <dt class="text-xs text-slate-500 uppercase font-semibold">Phiếu yêu cầu</dt>
                            <dd class="mt-1 font-medium text-slate-800 break-all">
                                <?= $e($phieuDangChon['maPhieuYeuCau']) ?>
                            </dd>
                        </div>

                        <div class="min-w-0 sm:col-span-2">
                            <dt class="text-xs text-slate-500 uppercase font-semibold">Quy cách đóng gói</dt>
                            <dd class="mt-1 font-medium text-slate-800 break-words">
                                <?= $e($loDangChon['quyCachDongGoi'] ?? '—') ?>
                            </dd>
                        </div>
                    </dl>
                </section>

                <!-- MỤC 3: Kết luận kiểm định & Nút Lưu / In biên bản -->
                <section class="lg:col-span-5 bg-white rounded-xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between space-y-4">
                    <div>
                        <h2 class="font-bold text-slate-900 border-b border-slate-100 pb-3 flex items-center gap-2">
                            <i class="fa-solid fa-clipboard-check text-slate-700"></i>
                            <span>3. Kết luận kiểm định</span>
                        </h2>

                        <?php
                        $kqHienTai = $daKiemDinhLo
                            ? ($lichSuBienBan['ketQuaTongThe'] ?? $loDangChon['trangThaiKiemDinh'])
                            : '';
                        $kqHienThiText = '';
                        $kqHienThiClass = 'w-full px-3 py-2 border border-slate-300 rounded-lg bg-slate-100 text-sm font-bold text-slate-500 cursor-not-allowed select-none focus:outline-none';
                        if ($kqHienTai === 'Đạt') {
                            $kqHienThiText = 'Đạt';
                            $kqHienThiClass = 'w-full px-3 py-2 border border-emerald-300 rounded-lg bg-emerald-50 text-sm font-bold text-emerald-700 cursor-not-allowed select-none focus:outline-none';
                        } elseif ($kqHienTai === 'Không đạt') {
                            $kqHienThiText = 'Không đạt';
                            $kqHienThiClass = 'w-full px-3 py-2 border border-rose-300 rounded-lg bg-rose-50 text-sm font-bold text-rose-700 cursor-not-allowed select-none focus:outline-none';
                        }
                        $lyDoHienTai = $daKiemDinhLo ? ($lichSuBienBan['lyDoKhongDat'] ?? '') : '';
                        $ghiChuHienTai = $daKiemDinhLo ? ($lichSuBienBan['ghiChu'] ?? '') : '';
                        ?>

                        <div class="mt-4 space-y-3.5">
                            <div>
                                <label for="qcKetQuaHienThiTP" class="block text-xs uppercase font-bold text-slate-700 mb-1">
                                    Kết quả tổng thể
                                    <span class="text-slate-400 font-normal normal-case">(Tự động theo đánh giá tiêu chí)</span>
                                </label>

                                <input type="hidden" id="qcKetQuaTongTheTP" name="ketQuaTongThe" value="<?= $e($kqHienTai) ?>">

                                <input
                                    type="text"
                                    id="qcKetQuaHienThiTP"
                                    readonly
                                    value="<?= $e($kqHienThiText) ?>"
                                    placeholder="Chờ đánh giá đầy đủ các tiêu chí..."
                                    class="<?= $kqHienThiClass ?>"
                                >
                            </div>

                            <div id="qcLyDoWrapTP" class="<?= $kqHienTai === 'Không đạt' ? '' : 'hidden' ?>">
                                <label for="qcLyDoKhongDatTP" class="block text-xs uppercase font-bold text-slate-700 mb-1">
                                    Lý do không đạt
                                    <span class="text-red-500">*</span>
                                </label>

                                <textarea
                                    id="qcLyDoKhongDatTP"
                                    name="lyDoKhongDat"
                                    maxlength="500"
                                    rows="2"
                                    <?= $daKiemDinhLo ? 'disabled' : '' ?>
                                    placeholder="Nhập lý do không đạt..."
                                    class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white text-slate-800
                                           disabled:bg-slate-100 disabled:text-slate-600
                                           focus:outline-none focus:border-slate-400 focus:ring-1 focus:ring-slate-300"
                                ><?= $e($lyDoHienTai) ?></textarea>
                            </div>

                            <div>
                                <label for="qcGhiChuTP" class="block text-xs uppercase font-bold text-slate-700 mb-1">
                                    Ghi chú biên bản
                                </label>

                                <textarea
                                    id="qcGhiChuTP"
                                    name="ghiChu"
                                    maxlength="500"
                                    rows="2"
                                    <?= $daKiemDinhLo ? 'disabled' : '' ?>
                                    placeholder="<?= $daKiemDinhLo ? 'Không có ghi chú' : 'Ghi chú thêm nếu có...' ?>"
                                    class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white text-slate-800
                                           disabled:bg-slate-100 disabled:text-slate-600
                                           focus:outline-none focus:border-slate-400 focus:ring-1 focus:ring-slate-300"
                                ><?= $e($ghiChuHienTai) ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Thanh nút hành động -->
                    <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-end gap-2">
                        <a
                            href="<?= $e($urlQuayLaiDanhSach) ?>"
                            class="w-full sm:w-auto px-4 py-2.5 rounded-lg border border-slate-300
                                   bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-semibold
                                   flex items-center justify-center gap-2 transition-all"
                        >
                            <span>Danh sách</span>
                        </a>

                        <button
                            id="qcBtnInTP"
                            type="button"
                            class="<?= $daKiemDinhLo ? '' : 'hidden' ?> w-full sm:w-auto px-4 py-2.5 rounded-lg border border-slate-300
                                   bg-white hover:bg-slate-50 text-slate-700 text-xs sm:text-sm font-semibold
                                   flex items-center justify-center gap-2 shadow-sm cursor-pointer transition-all"
                        >
                            <i class="fa-solid fa-print text-slate-600"></i>
                            <span>In biên bản</span>
                        </button>

                        <?php if ($daKiemDinhLo): ?>
                            <button
                                id="qcBtnLuuTP"
                                type="button"
                                disabled
                                class="w-full sm:w-auto px-5 py-2.5 rounded-lg bg-emerald-600 text-white text-xs sm:text-sm font-semibold flex items-center justify-center gap-2 shadow-sm cursor-not-allowed"
                            >
                                <i class="fa-solid fa-check-double"></i>
                                <span>Đã xác nhận: <?= $e($lichSuBienBan['maBienBan'] ?? 'Hoàn tất') ?></span>
                            </button>
                        <?php else: ?>
                            <button
                                id="qcBtnLuuTP"
                                type="submit"
                                class="w-full sm:w-auto px-5 py-2.5 rounded-lg bg-amber-600 hover:bg-amber-700 active:bg-amber-800
                                       text-white text-xs sm:text-sm font-semibold flex items-center justify-center gap-2 shadow-sm cursor-pointer transition-all
                                       disabled:opacity-60 disabled:cursor-not-allowed"
                            >
                                <i class="fa-solid fa-floppy-disk"></i>
                                <span>Xác nhận &amp; lưu biên bản</span>
                            </button>
                        <?php endif; ?>
                    </div>
                </section>
            </div>
        </form>
    <?php endif; ?>
</div>

<!-- MODAL XEM TRƯỚC MẪU IN A4 BIÊN BẢN KIỂM ĐỊNH THÀNH PHẨM -->
<div id="qcPrintModalTP" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl max-w-3xl w-full max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between bg-slate-50">
            <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                <i class="fa-solid fa-file-pdf text-rose-600"></i>
                <span>Xem trước mẫu in A4 - Biên bản kiểm định thành phẩm</span>
            </h3>
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    onclick="window.print()"
                    class="px-3.5 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold cursor-pointer"
                >
                    <i class="fa-solid fa-print mr-1"></i>In / Xuất PDF
                </button>
                <button
                    type="button"
                    id="qcClosePrintModal"
                    class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer"
                >
                    Đóng
                </button>
            </div>
        </div>

        <div id="qcPrintAreaTP" class="p-8 overflow-y-auto text-slate-900 text-xs leading-relaxed space-y-4">
            <!-- Nội dung biên bản A4 sẽ được đổ bằng JS -->
        </div>
    </div>
</div>

<style>
@media print {
    body * {
        visibility: hidden;
    }
    #qcPrintModalTP,
    #qcPrintAreaTP,
    #qcPrintAreaTP * {
        visibility: visible;
    }
    #qcPrintModalTP {
        position: fixed;
        inset: 0;
        background: #fff !important;
        padding: 0 !important;
    }
    #qcPrintAreaTP {
        overflow: visible !important;
        padding: 15mm !important;
    }
}
</style>

<script>
// Hàm hiển thị thanh thông báo Toast thu gọn ở góc trên bên phải
function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = 'pointer-events-auto flex items-center gap-3 px-4 py-3 rounded-xl shadow-xl bg-slate-900 text-white text-xs sm:text-sm font-medium border border-slate-700/60 translate-y-[-10px] opacity-0 transition-all duration-300 w-auto max-w-md';

    let iconHtml = '';
    if (type === 'success') {
        iconHtml = '<div class="w-5 h-5 rounded-full bg-emerald-500 flex items-center justify-center shrink-0 text-white text-xs"><i class="fa-solid fa-check"></i></div>';
    } else if (type === 'error') {
        iconHtml = '<div class="w-5 h-5 rounded-full bg-rose-500 flex items-center justify-center shrink-0 text-white text-xs"><i class="fa-solid fa-xmark"></i></div>';
    } else {
        iconHtml = '<div class="w-5 h-5 rounded-full bg-amber-500 flex items-center justify-center shrink-0 text-white text-xs"><i class="fa-solid fa-info"></i></div>';
    }

    toast.innerHTML = `
        ${iconHtml}
        <div class="flex-1 leading-snug">${message}</div>
        <button type="button" class="text-slate-400 hover:text-white p-1 transition-colors cursor-pointer" onclick="this.parentElement.remove()">
            <i class="fa-solid fa-xmark text-xs"></i>
        </button>
    `;

    container.appendChild(toast);

    requestAnimationFrame(() => {
        toast.classList.remove('translate-y-[-10px]', 'opacity-0');
    });

    setTimeout(() => {
        toast.classList.add('translate-y-[-10px]', 'opacity-0');
        setTimeout(() => toast.remove(), 300);
    }, 4000);
}

(() => {
    const form = document.getElementById('qcFormTP');
    if (!form) {
        return;
    }

    const isReadOnlyMode = form.dataset.readonly === '1';
    const ketQuaTongThe = document.getElementById('qcKetQuaTongTheTP');
    const ketQuaHienThi = document.getElementById('qcKetQuaHienThiTP');
    const lyDoWrap = document.getElementById('qcLyDoWrapTP');
    const lyDoInput = document.getElementById('qcLyDoKhongDatTP');
    const ghiChuInput = document.getElementById('qcGhiChuTP');
    const btnLuu = document.getElementById('qcBtnLuuTP');
    const btnIn = document.getElementById('qcBtnInTP');

    const printModal = document.getElementById('qcPrintModalTP');
    const printArea = document.getElementById('qcPrintAreaTP');
    const closePrintModal = document.getElementById('qcClosePrintModal');

    let dangLuu = false;
    let daLuu = isReadOnlyMode;
    let maBienBanDaLuu = <?= json_encode($lichSuBienBan['maBienBan'] ?? '', JSON_UNESCAPED_UNICODE) ?>;

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function capNhatLyDo() {
        const khongDat = ketQuaTongThe.value === 'Không đạt';
        lyDoWrap.classList.toggle('hidden', !khongDat);
        lyDoInput.required = khongDat;
        if (!khongDat) {
            lyDoInput.value = '';
        }
    }

    function capNhatDanhGiaTuDong() {
        if (isReadOnlyMode) return;

        const checkedRows = form.querySelectorAll('.qc-tieu-chi-row:not(.row-disabled)');

        if (checkedRows.length === 0) {
            ketQuaTongThe.value = '';
            ketQuaHienThi.value = '';
            ketQuaHienThi.className = 'w-full px-3 py-2 border border-slate-300 rounded-lg bg-slate-100 text-sm font-bold text-slate-500 cursor-not-allowed select-none focus:outline-none';
            capNhatLyDo();
            return;
        }

        let coKhongDat = false;
        let tatCaDaDanhGia = true;

        checkedRows.forEach((row) => {
            const selectDG = row.querySelector('.qc-danhgia-select');
            if (!selectDG || selectDG.value === '') {
                tatCaDaDanhGia = false;
            } else if (selectDG.value === '0') {
                coKhongDat = true;
            }
        });

        if (coKhongDat) {
            ketQuaTongThe.value = 'Không đạt';
            ketQuaHienThi.value = 'Không đạt';
            ketQuaHienThi.className = 'w-full px-3 py-2 border border-rose-300 rounded-lg bg-rose-50 text-sm font-bold text-rose-700 cursor-not-allowed select-none focus:outline-none';
            capNhatLyDo();
        } else if (tatCaDaDanhGia) {
            ketQuaTongThe.value = 'Đạt';
            ketQuaHienThi.value = 'Đạt';
            ketQuaHienThi.className = 'w-full px-3 py-2 border border-emerald-300 rounded-lg bg-emerald-50 text-sm font-bold text-emerald-700 cursor-not-allowed select-none focus:outline-none';
            capNhatLyDo();
        } else {
            ketQuaTongThe.value = '';
            ketQuaHienThi.value = '';
            ketQuaHienThi.className = 'w-full px-3 py-2 border border-slate-300 rounded-lg bg-slate-100 text-sm font-bold text-slate-500 cursor-not-allowed select-none focus:outline-none';
            capNhatLyDo();
        }
    }

    const tcRows = Array.from(form.querySelectorAll('.qc-tieu-chi-row'));
    const tcPagination = document.getElementById('qcTieuChiPaginationTP');
    const tcPageSize = 5;
    let tcCurrentPage = 1;

    function renderTieuChiPage(page) {
        if (!tcPagination || tcRows.length === 0) return;
        const totalItems = tcRows.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / tcPageSize));
        tcCurrentPage = Math.min(Math.max(1, page), totalPages);
        const start = (tcCurrentPage - 1) * tcPageSize;
        const end = start + tcPageSize;

        let visibleCount = 0;
        tcRows.forEach((row, idx) => {
            const show = idx >= start && idx < end;
            row.classList.toggle('hidden', !show);
            if (show) visibleCount++;
        });

        const maxVisible = 4;
        let startPage = 1;
        let endPage = totalPages;
        if (totalPages > maxVisible) {
            startPage = tcCurrentPage < maxVisible
                ? 1
                : Math.max(1, Math.min(tcCurrentPage - 1, totalPages - maxVisible + 1));
            endPage = Math.min(totalPages, startPage + maxVisible - 1);
        }

        let pagesHtml = '';
        if (startPage > 1) {
            pagesHtml += '<span class="px-1.5 text-slate-400 font-semibold select-none">...</span>';
        }
        for (let i = startPage; i <= endPage; i++) {
            const activeCls = i === tcCurrentPage
                ? 'bg-amber-600 text-white border-amber-600 shadow-sm'
                : 'border-slate-300 bg-white hover:bg-slate-100 text-slate-700';
            pagesHtml += `<button type="button" data-tc-page="${i}" class="qc-tc-page-btn w-8 h-8 rounded-lg flex items-center justify-center border text-xs font-semibold cursor-pointer ${activeCls}">${i}</button>`;
        }
        if (endPage < totalPages) {
            pagesHtml += '<span class="px-1.5 text-slate-400 font-semibold select-none">...</span>';
        }

        tcPagination.innerHTML = `
            <span>Hiển thị <strong>${visibleCount}</strong> / <strong>${totalItems}</strong> tiêu chí (Trang <strong>${tcCurrentPage}</strong> / <strong>${totalPages}</strong>)</span>
            <div class="flex items-center gap-1.5">
                <button type="button" data-tc-page="${Math.max(1, tcCurrentPage - 1)}" class="qc-tc-page-btn px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 bg-white hover:bg-slate-100 text-xs font-medium cursor-pointer ${tcCurrentPage === 1 ? 'opacity-50 pointer-events-none' : ''}">
                    <i class="fa-solid fa-chevron-left mr-1"></i>Trước
                </button>
                ${pagesHtml}
                <button type="button" data-tc-page="${Math.min(totalPages, tcCurrentPage + 1)}" class="qc-tc-page-btn px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 bg-white hover:bg-slate-100 text-xs font-medium cursor-pointer ${tcCurrentPage === totalPages ? 'opacity-50 pointer-events-none' : ''}">
                    Sau<i class="fa-solid fa-chevron-right ml-1"></i>
                </button>
            </div>
        `;

        tcPagination.querySelectorAll('.qc-tc-page-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                renderTieuChiPage(parseInt(btn.dataset.tcPage, 10));
            });
        });
    }

    renderTieuChiPage(1);

    if (!isReadOnlyMode) {
        form.querySelectorAll('.qc-danhgia-select').forEach((select) => {
            select.addEventListener('change', capNhatDanhGiaTuDong);
        });

        form.querySelectorAll('.qc-chon-tieu-chi').forEach((checkbox) => {
            checkbox.addEventListener('change', () => {
                if (checkbox.dataset.locked === '1' && !checkbox.checked) {
                    checkbox.checked = true;
                    showToast('Đây là tiêu chí bắt buộc, không thể bỏ chọn!', 'error');
                    return;
                }

                const row = checkbox.closest('.qc-tieu-chi-row');
                if (!row) return;

                const isChecked = checkbox.checked;
                row.classList.toggle('row-disabled', !isChecked);
                row.classList.toggle('opacity-60', !isChecked);
                row.classList.toggle('bg-amber-50/20', isChecked);

                row.querySelectorAll('select[name]').forEach((control) => {
                    control.disabled = !isChecked;
                });

                capNhatDanhGiaTuDong();
            });
        });
    }

    function dungMauInA4() {
        const rowsHtml = [];
        let stt = 1;

        form.querySelectorAll('.qc-tieu-chi-row:not(.row-disabled)').forEach((row) => {
            const maTC = row.dataset.matc || '';
            const tenTC = row.querySelector('.ten-tieu-chi')?.textContent.replace('*', '').replace('Tùy chọn', '').trim() || '';
            const quyChuan = row.querySelector('.quy-chuan-tc')?.textContent.trim() || '';
            const dgVal = row.querySelector('.qc-danhgia-select')?.value || '';
            const dgText = dgVal === '1' ? 'Đạt' : (dgVal === '0' ? 'Không đạt' : '—');

            rowsHtml.push(`
                <tr>
                    <td class="border border-slate-400 px-2 py-1.5 text-center">${stt++}</td>
                    <td class="border border-slate-400 px-2 py-1.5 font-semibold">${escapeHtml(maTC)}</td>
                    <td class="border border-slate-400 px-2 py-1.5">${escapeHtml(tenTC)}</td>
                    <td class="border border-slate-400 px-2 py-1.5">${escapeHtml(quyChuan)}</td>
                    <td class="border border-slate-400 px-2 py-1.5 text-center font-bold">${dgText}</td>
                </tr>
            `);
        });

        const ngayLichSu = <?= json_encode(!empty($lichSuBienBan['ngayKiemDinh']) ? date('d/m/Y H:i', strtotime($lichSuBienBan['ngayKiemDinh'])) : '') ?>;
        const now = new Date();
        const ngayIn = ngayLichSu || (now.toLocaleDateString('vi-VN') + ' ' + now.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' }));

        printArea.innerHTML = `
            <div class="text-center border-b border-slate-300 pb-3">
                <p class="uppercase font-bold text-sm">CÔNG TY SẢN XUẤT BÁNH KẸO - HỆ THỐNG QUẢN LÝ KHO (WMS)</p>
                <h2 class="text-lg font-bold uppercase mt-1">BIÊN BẢN KIỂM ĐỊNH CHẤT LƯỢNG THÀNH PHẨM</h2>
                <p class="text-xs text-slate-600 mt-0.5">${maBienBanDaLuu ? `Mã biên bản: <strong>${escapeHtml(maBienBanDaLuu)}</strong> • ` : ''}Thời gian lập: ${escapeHtml(ngayIn)}</p>
            </div>

            <div class="grid grid-cols-2 gap-2 text-xs pt-1">
                <div><strong>Phiếu yêu cầu nhập:</strong> <?= $e($phieuDangChon['maPhieuYeuCau'] ?? '') ?></div>
                <div><strong>Kế hoạch sản xuất:</strong> <?= $e($phieuDangChon['maKeHoachSX'] ?? '—') ?></div>
                <div><strong>Mã lô thành phẩm:</strong> <?= $e($loDangChon['maLoTP'] ?? '') ?></div>
                <div><strong>Xưởng sản xuất:</strong> <?= $e($phieuDangChon['tenXuong'] ?? '—') ?></div>
                <div class="col-span-2"><strong>Tên thành phẩm:</strong> <?= $e($loDangChon['tenTP'] ?? '') ?></div>
                <div><strong>Số lượng yêu cầu:</strong> <?= number_format((float)($loDangChon['soLuongYeuCau'] ?? 0), 2, ',', '.') ?> <?= $e($loDangChon['donViTinh'] ?? '') ?></div>
                <div><strong>NSX / HSD:</strong> <?= $e($hienThiNgay($loDangChon['ngaySanXuat'] ?? null)) ?> - <?= $e($hienThiNgay($loDangChon['hanSuDung'] ?? null)) ?></div>
            </div>

            <table class="w-full border-collapse border border-slate-400 text-xs mt-2">
                <thead>
                    <tr class="bg-slate-100">
                        <th class="border border-slate-400 px-2 py-1.5 w-10">STT</th>
                        <th class="border border-slate-400 px-2 py-1.5 w-24">Mã TC</th>
                        <th class="border border-slate-400 px-2 py-1.5">Tên tiêu chí</th>
                        <th class="border border-slate-400 px-2 py-1.5">Quy chuẩn</th>
                        <th class="border border-slate-400 px-2 py-1.5 w-24">Đánh giá</th>
                    </tr>
                </thead>
                <tbody>${rowsHtml.join('')}</tbody>
            </table>

            <div class="space-y-1 pt-2 text-xs">
                <p><strong>Kết luận tổng thể:</strong> <span class="uppercase font-bold">${escapeHtml(ketQuaTongThe.value)}</span></p>
                ${ketQuaTongThe.value === 'Không đạt' ? `<p><strong>Lý do không đạt:</strong> ${escapeHtml(lyDoInput.value)}</p>` : ''}
                <p><strong>Ghi chú:</strong> ${escapeHtml(ghiChuInput.value.trim() || 'Không có')}</p>
            </div>

            <div class="grid grid-cols-2 gap-8 pt-8 text-center text-xs">
                <div>
                    <p class="font-bold uppercase">Đại diện xưởng sản xuất</p>
                    <p class="italic text-slate-500">(Ký, ghi rõ họ tên)</p>
                    <div class="h-16"></div>
                </div>
                <div>
                    <p class="font-bold uppercase">Nhân viên kiểm định (QC)</p>
                    <p class="italic text-slate-500">(Ký, ghi rõ họ tên)</p>
                    <div class="h-16"></div>
                    <p class="font-semibold"><?= $e($tenNguoiKiemDinh) ?></p>
                </div>
            </div>
        `;
    }

    if (btnIn && printModal && closePrintModal) {
        btnIn.addEventListener('click', () => {
            dungMauInA4();
            printModal.classList.remove('hidden');
        });
        closePrintModal.addEventListener('click', () => {
            printModal.classList.add('hidden');
        });
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        if (isReadOnlyMode || dangLuu || daLuu) {
            return;
        }

        const checkedCheckboxes = form.querySelectorAll('.qc-chon-tieu-chi:checked');
        if (checkedCheckboxes.length === 0) {
            showToast('Vui lòng chọn ít nhất một tiêu chí kiểm định!', 'error');
            return;
        }

        for (const cb of checkedCheckboxes) {
            const row = cb.closest('.qc-tieu-chi-row');
            if (!row) continue;

            const selectDG = row.querySelector('.qc-danhgia-select');
            const tenTC = row.querySelector('.ten-tieu-chi')?.textContent.replace('*', '').replace('Tùy chọn', '').trim() || 'tiêu chí';

            if (!selectDG.value) {
                showToast('Vui lòng chọn Đánh giá (Đạt hoặc Không đạt) cho tiêu chí: ' + tenTC + '!', 'error');
                selectDG.focus();
                return;
            }
        }

        capNhatDanhGiaTuDong();

        if (!ketQuaTongThe.value) {
            showToast('Vui lòng hoàn tất đánh giá tất cả tiêu chí để hệ thống tổng hợp kết quả!', 'error');
            return;
        }

        if (ketQuaTongThe.value === 'Không đạt' && !lyDoInput.value.trim()) {
            showToast('Vui lòng nhập Lý do không đạt khi lô thành phẩm không đạt chuẩn!', 'error');
            lyDoInput.focus();
            return;
        }

        const formData = new FormData(form);
        formData.set(
            'csrf_token',
            window.csrfToken || form.querySelector('input[name="csrf_token"]').value
        );

        const okConfirm = await wmsConfirm(
            'Bạn có chắc chắn muốn xác nhận và lưu biên bản kiểm định thành phẩm này không?',
            'Xác nhận lưu biên bản kiểm định',
            { okText: 'Xác nhận & lưu', variant: 'emerald' }
        );
        if (!okConfirm) return;

        dangLuu = true;
        btnLuu.disabled = true;
        btnLuu.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Đang lưu biên bản...';

        try {
            const response = await fetch('index.php?page=vKiemDinhTP&action=save', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('application/json')) {
                throw new Error('Máy chủ không trả kết quả JSON. Vui lòng kiểm tra lại phiên đăng nhập.');
            }

            const data = await response.json();

            if (!response.ok || !data.success) {
                throw new Error(data.message || 'Không thể lưu biên bản kiểm định.');
            }

            daLuu = true;
            if (data.maBienBan) {
                maBienBanDaLuu = data.maBienBan;
            }

            form.querySelectorAll('input, select, textarea, button').forEach((control) => {
                if (!control.classList.contains('qc-tc-page-btn')) {
                    control.disabled = true;
                }
            });

            btnLuu.innerHTML = '<i class="fa-solid fa-check-double mr-1"></i> Đã xác nhận' + (data.maBienBan ? ': ' + data.maBienBan : ' kiểm định');
            btnLuu.className = 'w-full sm:w-auto px-5 py-2.5 rounded-lg bg-emerald-600 text-white text-xs sm:text-sm font-semibold shadow-sm cursor-not-allowed';

            if (btnIn) {
                btnIn.disabled = false;
                btnIn.classList.remove('hidden');
            }

            showToast('Lập biên bản kiểm định thành phẩm thành công' + (data.maBienBan ? ' (' + data.maBienBan + ')' : '') + '!', 'success');
        } catch (error) {
            showToast(error.message || 'Không thể kết nối máy chủ.', 'error');
        } finally {
            dangLuu = false;
            if (!daLuu) {
                btnLuu.disabled = false;
                btnLuu.innerHTML = '<i class="fa-solid fa-floppy-disk mr-1"></i> Xác nhận & lưu biên bản';
            }
        }
    });
})();
</script>