<?php
/**
- =========================================================================
- VIEW: vViTriKho.php
- Chức năng: Quản lý vị trí hàng hóa (Thêm vị trí, Cập nhật trạng thái, Tra cứu)
- Use Case: UC 6.3 - Quản lý vị trí hàng hóa
- Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
- Tài liệu: Module 6 (thi gk/Module6_ThemUC.docx)
- Kiến trúc: Chuẩn BiscuitWMS MVC Layout
- =========================================================================
 */
$e = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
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

$pageSizeTraCuu = 6;
$totalKetQuaTraCuu = isset($ketQuaTraCuu) && is_array($ketQuaTraCuu) ? count($ketQuaTraCuu) : 0;
$totalPagesTraCuu = max(1, (int)ceil($totalKetQuaTraCuu / $pageSizeTraCuu));
$currentPageTraCuu = isset($_GET['ptc']) ? max(1, (int)$_GET['ptc']) : 1;
if ($currentPageTraCuu > $totalPagesTraCuu) {
    $currentPageTraCuu = $totalPagesTraCuu;
}
$ketQuaTraCuuTrang = $totalKetQuaTraCuu > 0
    ? array_slice($ketQuaTraCuu, ($currentPageTraCuu - 1) * $pageSizeTraCuu, $pageSizeTraCuu)
    : [];
?>

<!-- Container Toast thông báo nổi ở góc trên bên phải -->
<div id="toastContainer" class="fixed top-5 right-5 z-50 flex flex-col items-end gap-2 pointer-events-none transition-all duration-300"></div>

<div class="w-full">
    <div class="max-w-[1440px] mx-auto space-y-5 pb-6">

        <!-- HEADER: TIÊU ĐỀ VÀ 3 NÚT TAB -->
        <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
            <div>
                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
                    <span>Kho bãi &amp; Xử lý sự cố</span>
                    <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                    <span class="font-semibold text-slate-800">Quản lý vị trí hàng hóa</span>
                </nav>
                <h1 class="text-2xl font-bold text-slate-900 mt-1">Quản lý vị trí hàng hóa</h1>
            </div>

            <div class="flex items-center gap-1.5 flex-nowrap shrink-0 overflow-x-auto pb-1 xl:pb-0">
                <a
                    href="index.php?page=vViTriKho&amp;tab=tra_cuu"
                    class="px-3.5 py-2 rounded-full text-xs font-semibold flex items-center gap-1.5 transition-all whitespace-nowrap
                           <?= $tab === 'tra_cuu' ? 'bg-amber-600 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' ?>"
                >
                    <i class="fa-solid fa-magnifying-glass-location"></i>
                    <span>1. Tra cứu vị trí</span>
                </a>

                <a
                    href="index.php?page=vViTriKho&amp;tab=them_vi_tri"
                    class="px-3.5 py-2 rounded-full text-xs font-semibold flex items-center gap-1.5 transition-all whitespace-nowrap
                           <?= $tab === 'them_vi_tri' ? 'bg-amber-600 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' ?>"
                >
                    <i class="fa-solid fa-plus-circle"></i>
                    <span>2. Thêm vị trí mới</span>
                </a>

                <a
                    href="index.php?page=vViTriKho&amp;tab=cap_nhat"
                    class="px-3.5 py-2 rounded-full text-xs font-semibold flex items-center gap-1.5 transition-all whitespace-nowrap
                           <?= $tab === 'cap_nhat' ? 'bg-amber-600 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' ?>"
                >
                    <i class="fa-solid fa-sliders"></i>
                    <span>3. Cập nhật trạng thái</span>
                </a>
            </div>
        </div>

        <!-- SUBFLOW 1: TRA CỨU VỊ TRÍ -->
        <?php if ($tab === 'tra_cuu'): ?>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">

                <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                    <h2 class="font-bold text-slate-900 uppercase tracking-wide flex items-center gap-2 text-sm">
                        <i class="fa-solid fa-list-ul text-amber-600"></i>
                        <span>DANH SÁCH VỊ TRÍ LƯU TRỮ HÀNG HÓA</span>
                    </h2>

                    <!-- THANH FILTER VÀ TÌM KIẾM -->
                    <form method="get" action="index.php" class="flex flex-wrap items-center justify-end gap-2">
                        <input type="hidden" name="page" value="vViTriKho">
                        <input type="hidden" name="tab" value="tra_cuu">
                        <details class="relative">
                            <summary class="list-none flex items-center gap-2 px-3.5 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-200 rounded-xl cursor-pointer hover:bg-slate-50">
                                <i class="fa-solid fa-sliders text-slate-500"></i> Bộ lọc <i class="fa-solid fa-chevron-down text-[10px] text-slate-400"></i>
                            </summary>
                            <div class="absolute right-0 top-full z-30 mt-2 w-80 max-w-[calc(100vw-2rem)] p-4 bg-white border border-slate-200 rounded-2xl shadow-xl">
                                <div class="flex items-center justify-between mb-3">
                                    <h3 class="text-xs font-bold uppercase tracking-wide text-slate-800">Bộ lọc vị trí</h3>
                                    <a href="index.php?page=vViTriKho&amp;tab=tra_cuu" class="text-xs font-semibold text-amber-700 hover:text-amber-800">Đặt lại</a>
                                </div>
                                <div class="space-y-3">
                                    <label class="block text-xs font-medium text-slate-600">Kho lưu trữ
                                        <select name="filter_kho" class="mt-1.5 w-full px-3 py-2.5 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none focus:border-amber-500">
                                            <option value="">Tất cả kho</option>
                                            <?php foreach ($dsKhoPhanBo as $kho): ?>
                                                <option value="<?= $e($kho['maKho']) ?>" <?= $filterKhoTC === $kho['maKho'] ? 'selected' : '' ?>><?= $e($kho['maKho']) ?> - <?= $e($kho['tenKho']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </label>
                                    <label class="block text-xs font-medium text-slate-600">Trạng thái
                                        <select name="filter_trangthai" class="mt-1.5 w-full px-3 py-2.5 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none focus:border-amber-500">
                                            <option value="">Tất cả trạng thái</option>
                                            <option value="Khả dụng" <?= $filterTrangThaiTC === 'Khả dụng' ? 'selected' : '' ?>>Khả dụng</option>
                                            <option value="Khóa" <?= $filterTrangThaiTC === 'Khóa' ? 'selected' : '' ?>>Khóa</option>
                                            <option value="Bảo trì" <?= $filterTrangThaiTC === 'Bảo trì' ? 'selected' : '' ?>>Bảo trì</option>
                                        </select>
                                    </label>
                                    <div class="grid grid-cols-3 gap-2">
                                        <label class="text-xs font-medium text-slate-600">Dãy<input type="text" name="filter_day" value="<?= $e($filterDayTC) ?>" placeholder="Ví dụ A1" class="mt-1.5 w-full px-3 py-2.5 text-xs border border-slate-200 rounded-xl focus:outline-none focus:border-amber-500"></label>
                                        <label class="text-xs font-medium text-slate-600">Kệ<input type="text" name="filter_ke" value="<?= $e($filterKeTC) ?>" placeholder="Ví dụ K01" class="mt-1.5 w-full px-3 py-2.5 text-xs border border-slate-200 rounded-xl focus:outline-none focus:border-amber-500"></label>
                                        <label class="text-xs font-medium text-slate-600">Tầng<input type="text" name="filter_tang" value="<?= $e($filterTangTC) ?>" placeholder="Ví dụ T01" class="mt-1.5 w-full px-3 py-2.5 text-xs border border-slate-200 rounded-xl focus:outline-none focus:border-amber-500"></label>
                                    </div>
                                </div>
                            </div>
                        </details>
                        <div class="relative flex-1 sm:w-56 sm:flex-none">
                            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                            <input type="text" name="q" value="<?= $e($tuKhoaTraCuu ?? '') ?>" placeholder="Mã hàng, tên hàng, mã lô..." class="w-full pl-9 pr-3 py-2 text-xs bg-white border border-slate-200 rounded-xl focus:outline-none focus:border-amber-500">
                        </div>
                        <button type="submit" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-xl cursor-pointer transition-colors">Tìm kiếm</button>
                    </form>
                </div>

                <?php if (!empty($loiTraCuu)): ?>
                    <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-700 flex items-center gap-2">
                        <i class="fa-solid fa-circle-exclamation"></i>
                        <span><?= $e($loiTraCuu) ?></span>
                    </div>
                <?php endif; ?>

                <!-- BẢNG TRA CỨU -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse erp-table">
                        <thead>
                            <tr class="text-slate-500 text-xs font-semibold border-b border-slate-200">
                                <th class="py-3.5 px-4">Hàng hóa</th>
                                <th class="py-3.5 px-4">Lô &amp; HSD</th>
                                <th class="py-3.5 px-4">Vị trí lưu trữ</th>
                                <th class="py-3.5 px-4 text-right">Đã chứa / Tối đa</th>
                                <th class="py-3.5 px-4">Trạng thái</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-200/70 text-xs sm:text-sm">
                            <?php if (empty($daTimKiem)): ?>
                                <tr>
                                    <td colspan="5" class="py-12 px-4 text-center text-slate-400 text-xs">
                                        <i class="fa-solid fa-box-open text-3xl mb-2 block text-slate-300"></i>
                                        Sử dụng bộ lọc hoặc nhập từ khóa phía trên để tra cứu vị trí hàng hóa.
                                    </td>
                                </tr>
                            <?php elseif (empty($ketQuaTraCuu)): ?>
                                <tr>
                                    <td colspan="5" class="py-12 px-4 text-center text-rose-600 font-medium text-xs">
                                        <i class="fa-solid fa-circle-xmark text-3xl mb-2 block text-rose-400"></i>
                                        Không tìm thấy dữ liệu phù hợp với điều kiện lọc.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($ketQuaTraCuuTrang as $item):
                                    $itemJson = htmlspecialchars(json_encode($item, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                    $daysLeft = isset($item['soNgayConLai']) && $item['soNgayConLai'] !== null ? (int)$item['soNgayConLai'] : null;
                                    $hsdFmt = !empty($item['hanSuDung']) ? date('d/m/Y', strtotime($item['hanSuDung'])) : '--';
                                    $hsdCls = 'text-slate-500';
                                    if ($daysLeft !== null) {
                                        if ($daysLeft <= 0) $hsdCls = 'text-rose-600 font-semibold';
                                        elseif ($daysLeft <= 30) $hsdCls = 'text-amber-600 font-semibold';
                                    }
                                    $isErrorKho = (($item['loaiKho'] ?? '') === 'Kho Hàng lỗi');
                                    $ttTon = (string)($item['trangThaiTon'] ?? 'Khả dụng');
                                    $ttDot = 'bg-emerald-500';
                                    if ($ttTon === 'Đang giữ') $ttDot = 'bg-amber-500';
                                    elseif ($ttTon === 'Chờ hủy') $ttDot = 'bg-rose-500';
                                ?>
                                    <tr onclick="moModalChiTietTraCuu(JSON.parse(this.dataset.item))" data-item="<?= $itemJson ?>"
                                        class="hover:bg-amber-50/40 transition-colors cursor-pointer group">
                                        <td class="py-3.5 px-4">
                                            <div class="font-bold text-slate-900"><?= $e($item['tenHangHoa']) ?></div>
                                            <div class="text-[11px] text-slate-500 mt-0.5"><?= $e($item['maHangHoa']) ?> &middot; <?= $e($item['loaiHangHoa']) ?></div>
                                        </td>
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <div class="font-bold text-slate-800"><?= $e($item['maLo'] ?: '--') ?></div>
                                            <div class="text-[11px] <?= $hsdCls ?> mt-0.5">HSD: <?= $e($hsdFmt) ?></div>
                                        </td>
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <div class="font-bold text-amber-700"><?= $e($item['maViTri']) ?></div>
                                            <div class="text-[11px] text-slate-500 mt-0.5 flex items-center gap-1.5">
                                                <?php if ($isErrorKho): ?>
                                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500 shrink-0"></span>
                                                <?php endif; ?>
                                                <span><?= $e($item['tenKho']) ?></span>
                                            </div>
                                            <div class="text-[11px] text-slate-400 mt-0.5">
                                                <i class="fa-regular fa-user mr-1"></i><?= $e($item['nguoiPhuTrachKho'] ?: 'Chưa phân công') ?>
                                            </div>
                                        </td>
                                        <td class="py-3.5 px-4 text-right font-bold text-slate-900 whitespace-nowrap tabular-nums">
                                            <?= rtrim(rtrim(number_format((float)$item['soLuongTon'], 2, ',', '.'), '0'), ',') ?> / <?= number_format((float)$item['sucChuaKhaDung'], 0, ',', '.') ?>
                                            <span class="text-xs font-normal text-slate-500"><?= $e($item['donViTinh']) ?></span>
                                        </td>
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <div class="flex items-center justify-between gap-3">
                                                <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700">
                                                    <span class="w-2 h-2 rounded-full <?= $ttDot ?>"></span>
                                                    <span><?= $e($ttTon) ?></span>
                                                </span>
                                                <i class="fa-solid fa-chevron-right text-xs text-slate-400 transition-transform group-hover:translate-x-0.5 group-hover:text-amber-600"></i>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalKetQuaTraCuu > 0): ?>
                    <div class="pt-4 border-t border-slate-200 text-xs text-slate-600 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            Hiển thị <strong><?= count($ketQuaTraCuuTrang) ?></strong> / <strong><?= $totalKetQuaTraCuu ?></strong> kết quả (Trang <strong><?= $currentPageTraCuu ?></strong> / <strong><?= $totalPagesTraCuu ?></strong>)
                        </div>
                        <div class="flex items-center gap-1.5">
                            <?php
                            $urlPrevTC = 'index.php?' . http_build_query([
                                'page' => 'vViTriKho',
                                'tab' => 'tra_cuu',
                                'filter_kho' => $_GET['filter_kho'] ?? '',
                                'filter_trangthai' => $_GET['filter_trangthai'] ?? '',
                                    'filter_day' => $filterDayTC ?? '',
                                    'filter_ke' => $filterKeTC ?? '',
                                    'filter_tang' => $filterTangTC ?? '',
                                'q' => $tuKhoaTraCuu ?? '',
                                'ptc' => max(1, $currentPageTraCuu - 1)
                            ]);
                            $urlNextTC = 'index.php?' . http_build_query([
                                'page' => 'vViTriKho',
                                'tab' => 'tra_cuu',
                                'filter_kho' => $_GET['filter_kho'] ?? '',
                                'filter_trangthai' => $_GET['filter_trangthai'] ?? '',
                                    'filter_day' => $filterDayTC ?? '',
                                    'filter_ke' => $filterKeTC ?? '',
                                    'filter_tang' => $filterTangTC ?? '',
                                'q' => $tuKhoaTraCuu ?? '',
                                'ptc' => min($totalPagesTraCuu, $currentPageTraCuu + 1)
                            ]);
                            $rangeTC = $tinhTrangHienThi($currentPageTraCuu, $totalPagesTraCuu);
                            ?>
                            <a href="<?= $e($urlPrevTC) ?>"
                                class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-700 bg-white hover:bg-slate-50 text-xs font-medium <?= ($currentPageTraCuu === 1) ? 'opacity-50 pointer-events-none' : '' ?>">
                                <i class="fa-solid fa-chevron-left mr-1"></i>Trước
                            </a>
                            <?php if ($rangeTC['start'] > 1): ?>
                                <span class="px-1.5 text-slate-400 font-semibold select-none">...</span>
                            <?php endif; ?>
                            <?php for ($i = $rangeTC['start']; $i <= $rangeTC['end']; $i++): ?>
                                <?php
                                $urlTrangTC = 'index.php?' . http_build_query([
                                    'page' => 'vViTriKho',
                                    'tab' => 'tra_cuu',
                                    'filter_kho' => $_GET['filter_kho'] ?? '',
                                    'filter_trangthai' => $_GET['filter_trangthai'] ?? '',
                                    'filter_day' => $filterDayTC ?? '',
                                    'filter_ke' => $filterKeTC ?? '',
                                    'filter_tang' => $filterTangTC ?? '',
                                    'q' => $tuKhoaTraCuu ?? '',
                                    'ptc' => $i
                                ]);
                                ?>
                                <?php if ($i === $currentPageTraCuu): ?>
                                    <span class="w-8 h-8 rounded-lg text-xs font-semibold flex items-center justify-center bg-amber-600 text-white shadow-sm">
                                        <?= $i ?>
                                    </span>
                                <?php else: ?>
                                    <a href="<?= $e($urlTrangTC) ?>" class="w-8 h-8 rounded-lg text-xs font-semibold flex items-center justify-center border border-slate-200 bg-white hover:bg-slate-50 text-slate-700">
                                        <?= $i ?>
                                    </a>
                                <?php endif; ?>
                            <?php endfor; ?>
                            <?php if ($rangeTC['end'] < $totalPagesTraCuu): ?>
                                <span class="px-1.5 text-slate-400 font-semibold select-none">...</span>
                            <?php endif; ?>
                            <a href="<?= $e($urlNextTC) ?>"
                                class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-700 bg-white hover:bg-slate-50 text-xs font-medium <?= ($currentPageTraCuu === $totalPagesTraCuu) ? 'opacity-50 pointer-events-none' : '' ?>">
                                Sau<i class="fa-solid fa-chevron-right ml-1"></i>
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

        <!-- SUBFLOW 2: THÊM VỊ TRÍ MỚI -->
        <?php elseif ($tab === 'them_vi_tri'): ?>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 pt-2">

                <!-- CỘT TRÁI: DANH SÁCH KHO -->
                <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                    <h2 class="font-bold text-slate-900 uppercase tracking-wide flex items-center gap-2 text-sm mb-4">
                        <i class="fa-solid fa-warehouse text-amber-600"></i>
                        <span>DANH SÁCH KHO TRONG HỆ THỐNG</span>
                    </h2>

                    <div class="divide-y divide-slate-200/70 max-h-[480px] overflow-y-auto">
                        <?php if (empty($dsKhoPhanBo)): ?>
                            <div class="py-6 text-center text-slate-400 text-xs">Chưa có kho nào được thiết lập.</div>
                        <?php else: ?>
                            <?php foreach ($dsKhoPhanBo as $kho): ?>
                                <button type="button" onclick="chonKhoThemViTri('<?= $e($kho['maKho']) ?>')" <?= $kho['trangThai'] === 'Hoạt động' ? '' : 'disabled' ?> class="w-full py-3.5 px-3 text-left transition-colors flex items-center justify-between gap-3 <?= $kho['trangThai'] === 'Hoạt động' ? 'hover:bg-amber-50/50 cursor-pointer' : 'opacity-50 cursor-not-allowed' ?>">
                                    <div>
                                        <div class="font-bold text-sm text-slate-900"><?= $e($kho['maKho']) ?> - <?= $e($kho['tenKho']) ?></div>
                                        <div class="text-xs text-slate-500 mt-0.5">Loại kho: <?= $e($kho['loaiKho']) ?></div>
                                        <div class="text-xs text-slate-500 mt-1"><?= number_format((int)$kho['soViTriHienCo']) ?> vị trí · <?= number_format((int)$kho['soViTriTrong']) ?> trống</div>
                                    </div>
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold <?= $kho['trangThai'] === 'Hoạt động' ? 'text-emerald-600' : 'text-rose-600' ?> whitespace-nowrap">
                                        <span class="w-2 h-2 rounded-full <?= $kho['trangThai'] === 'Hoạt động' ? 'bg-emerald-500' : 'bg-rose-500' ?>"></span><?= $e($kho['trangThai']) ?>
                                    </span>
                                </button>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- CỘT PHẢI: FORM THÊM VỊ TRÍ -->
                <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                    <h2 class="font-bold text-slate-900 uppercase tracking-wide flex items-center gap-2 text-sm mb-4">
                        <i class="fa-solid fa-plus-circle text-amber-600"></i>
                        <span>KHAI BÁO VỊ TRÍ LƯU TRỮ MỚI</span>
                    </h2>

                    <form id="formThemViTri" class="space-y-4">
                        <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token'] ?? '') ?>">

                        <div>
                            <label for="addMaKho" class="block text-xs uppercase font-bold text-slate-700 mb-1.5">
                                Chọn Kho <span class="text-rose-600">*</span>
                            </label>
                            <select
                                id="addMaKho"
                                name="maKho"
                                required
                                class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-xs font-semibold bg-white text-slate-900 focus:outline-none focus:border-amber-500"
                            >
                                <option value="">-- Chọn kho lưu trữ --</option>
                                <?php foreach ($dsKhoPhanBo as $kho): ?>
                                    <option value="<?= $e($kho['maKho']) ?>" <?= $kho['trangThai'] === 'Hoạt động' ? '' : 'disabled' ?>>
                                        <?= $e($kho['maKho']) ?> - <?= $e($kho['tenKho']) ?> (<?= $e($kho['loaiKho']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label for="addDay" class="block text-xs uppercase font-bold text-slate-700 mb-1.5">Dãy <span class="text-rose-600">*</span></label>
                                <input type="text" id="addDay" name="day" required placeholder="VD: A1" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-xs bg-white focus:outline-none focus:border-amber-500">
                            </div>
                            <div>
                                <label for="addKe" class="block text-xs uppercase font-bold text-slate-700 mb-1.5">Kệ <span class="text-rose-600">*</span></label>
                                <input type="text" id="addKe" name="ke" required placeholder="VD: K01" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-xs bg-white focus:outline-none focus:border-amber-500">
                            </div>
                            <div>
                                <label for="addTang" class="block text-xs uppercase font-bold text-slate-700 mb-1.5">Tầng <span class="text-rose-600">*</span></label>
                                <input type="text" id="addTang" name="tang" required placeholder="VD: T01" class="w-full px-3.5 py-2.5 border border-slate-200 rounded-xl text-xs bg-white focus:outline-none focus:border-amber-500">
                            </div>
                        </div>

                        <div>
                            <label for="addSucChua" class="block text-xs uppercase font-bold text-slate-700 mb-1.5">
                                Sức chứa khả dụng tối đa <span class="text-rose-600">*</span>
                            </label>
                            <input type="number" step="0.01" min="1" id="addSucChua" name="sucChuaKhaDung" value="1000" required class="w-full sm:w-48 px-3.5 py-2.5 border border-slate-200 rounded-xl text-xs bg-white focus:outline-none focus:border-amber-500">

                        <div class="rounded-xl border border-amber-200 bg-amber-50/60 px-4 py-3">
                            <div class="text-[11px] uppercase font-bold tracking-wide text-amber-800">Mã vị trí tự sinh</div>
                            <div id="maViTriPreview" class="mt-1 font-mono text-base font-bold text-slate-900">Nhập dãy, kệ và tầng để xem trước</div>
                            <div class="mt-1 text-xs text-slate-600">Trạng thái mặc định: <span class="font-semibold text-slate-800">Trống · Khả dụng</span></div>
                        </div>
                        </div>

                        <div class="pt-3 flex items-center justify-end gap-2">
                            <button type="reset" class="px-4 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold cursor-pointer">
                                Nhập lại
                            </button>
                            <button type="submit" id="btnLuuViTri" class="px-5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold flex items-center gap-2 cursor-pointer">
                                <i class="fa-solid fa-floppy-disk"></i> Lưu vị trí
                            </button>
                        </div>

                        <div id="tomTatKhoThem" class="hidden rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-slate-700">
                                <i class="fa-solid fa-warehouse text-amber-600"></i> Tham chiếu kho đang chọn
                            </div>
                            <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                <div><span class="text-slate-500">Các dãy đang có:</span> <strong id="cacDayKhoThem" class="text-slate-800">—</strong></div>
                                <div><span class="text-slate-500">Tổng số vị trí:</span> <strong id="tongViTriKhoThem" class="text-slate-800">0</strong></div>
                            </div>
                            <div class="mt-3 text-xs text-slate-500">5 vị trí gần nhất theo mã</div>
                            <div id="viTriGanNhatKhoThem" class="mt-1.5 flex flex-wrap gap-1.5"></div>
                        </div>
                    </form>
                </div>
            </div>

        <!-- SUBFLOW 3: CẬP NHẬT TRẠNG THÁI -->
        <?php elseif ($tab === 'cap_nhat'): ?>
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">

                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <h2 class="font-bold text-slate-900 uppercase tracking-wide flex items-center gap-2 text-sm">
                        <i class="fa-solid fa-list-ul text-amber-600"></i>
                        <span>DANH SÁCH VỊ TRÍ &amp; CẬP NHẬT TRẠNG THÁI</span>
                    </h2>

                    <form method="get" action="index.php" class="flex flex-wrap items-center gap-2">
                        <input type="hidden" name="page" value="vViTriKho">
                        <input type="hidden" name="tab" value="cap_nhat">
                        <select
                            name="maKho"
                            class="px-3.5 py-2 text-xs bg-white border border-slate-200 rounded-xl font-medium text-slate-700 focus:outline-none focus:border-amber-500"
                        >
                            <option value="">Tất cả kho</option>
                            <?php foreach ($dsKhoPhanBo as $kho): ?>
                                <option value="<?= $e($kho['maKho']) ?>" <?= ($filterKho ?? '') === $kho['maKho'] ? 'selected' : '' ?>>
                                    <?= $e($kho['maKho']) ?> - <?= $e($kho['tenKho']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <input type="text" name="day" value="<?= $e($filterDay ?? '') ?>" placeholder="Dãy" aria-label="Lọc theo dãy" class="w-20 px-3 py-2 text-xs border border-slate-200 rounded-xl focus:outline-none focus:border-amber-500">
                        <input type="text" name="ke" value="<?= $e($filterKe ?? '') ?>" placeholder="Kệ" aria-label="Lọc theo kệ" class="w-20 px-3 py-2 text-xs border border-slate-200 rounded-xl focus:outline-none focus:border-amber-500">
                        <input type="text" name="tang" value="<?= $e($filterTang ?? '') ?>" placeholder="Tầng" aria-label="Lọc theo tầng" class="w-20 px-3 py-2 text-xs border border-slate-200 rounded-xl focus:outline-none focus:border-amber-500">
                        <button type="submit" class="px-3.5 py-2 text-xs rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-semibold">Lọc</button>
                    </form>
                </div>

                <!-- BẢNG CẬP NHẬT -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse erp-table">
                        <thead>
                            <tr class="text-slate-500 text-xs font-semibold border-b border-slate-200">
                                <th class="py-3.5 px-4">Mã vị trí</th>
                                <th class="py-3.5 px-4">Kho lưu trữ</th>
                                <th class="py-3.5 px-4">Dãy - Kệ - Tầng</th>
                                <th class="py-3.5 px-4">Tình trạng chứa</th>
                                <th class="py-3.5 px-4 text-right">Đã chứa / Sức chứa tối đa</th>
                                <th class="py-3.5 px-4">Trạng thái hoạt động</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-200/70 text-xs sm:text-sm">
                            <?php if (empty($dsViTri)): ?>
                                <tr>
                                    <td colspan="5" class="py-12 px-4 text-center text-slate-400 text-xs">
                                        Không tìm thấy dữ liệu vị trí nào trong hệ thống.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($dsViTri as $vt): ?>
                                    <tr onclick='moModalCapNhatViTri(<?= json_encode($vt, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)' class="hover:bg-amber-50/40 transition-colors cursor-pointer group">
                                        <td class="py-3.5 px-4 font-bold text-slate-900 whitespace-nowrap"><?= $e($vt['maViTri']) ?></td>
                                        <td class="py-3.5 px-4 text-slate-700">
                                            <div class="font-semibold text-slate-900"><?= $e($vt['maKho']) ?> - <?= $e($vt['tenKho']) ?></div>
                                            <div class="text-xs text-slate-400"><?= $e($vt['loaiKho']) ?></div>
                                        </td>
                                        <td class="py-3.5 px-4 font-semibold text-slate-800 whitespace-nowrap">
                                            Dãy <?= $e($vt['day']) ?> • Kệ <?= $e($vt['ke']) ?> • Tầng <?= $e($vt['tang']) ?>
                                        </td>
                                        <td class="py-3.5 px-4 whitespace-nowrap text-xs">
                                            <?php $coHang = ((float)$vt['tongTonHienTai'] > 0) || ($vt['trangThaiSuDung'] !== 'Trống'); ?>
                                            <span class="px-2.5 py-0.5 rounded-full font-semibold <?= $coHang ? 'text-amber-800' : 'text-slate-600' ?>">
                                                <?= $e($vt['trangThaiSuDung']) ?>
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4 text-right font-bold text-slate-900 whitespace-nowrap">
                                            <?= rtrim(rtrim(number_format((float)$vt['tongTonHienTai'], 2, ',', '.'), '0'), ',') ?> / <?= number_format((float)$vt['sucChuaKhaDung'], 0, ',', '.') ?>
                                        </td>
                                        <td class="py-3.5 px-4 whitespace-nowrap text-xs">
                                            <?php $khaDung = ($vt['trangThaiChuaHang'] === 'Khả dụng'); ?>
                                            <div class="inline-flex w-full items-center justify-between gap-3 font-semibold">
                                                <span class="inline-flex items-center gap-1.5 <?= $khaDung ? 'text-emerald-600' : 'text-rose-600' ?>">
                                                    <span class="w-2 h-2 rounded-full <?= $khaDung ? 'bg-emerald-500' : 'bg-rose-500' ?>"></span>
                                                    <?= $e($vt['trangThaiChuaHang']) ?>
                                                </span>
                                                <i class="fa-solid fa-chevron-right text-slate-400 transition-transform group-hover:translate-x-0.5 group-hover:text-amber-600"></i>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- THANH PHÂN TRANG -->
                <?php if (($tongSoViTri ?? 0) > 0): ?>
                    <?php
                    $currentPageCapNhat = (int)($viTriPage ?? 1);
                    $totalPagesCapNhat = max(1, (int)($tongSoTrang ?? 1));
                    $urlPrevCapNhat = 'index.php?' . http_build_query([
                        'page' => 'vViTriKho',
                        'tab' => 'cap_nhat',
                        'maKho' => $filterKho ?? '',
                        'day' => $filterDay ?? '',
                        'ke' => $filterKe ?? '',
                        'tang' => $filterTang ?? '',
                        'p' => max(1, $currentPageCapNhat - 1)
                    ]);
                    $urlNextCapNhat = 'index.php?' . http_build_query([
                        'page' => 'vViTriKho',
                        'tab' => 'cap_nhat',
                        'maKho' => $filterKho ?? '',
                        'day' => $filterDay ?? '',
                        'ke' => $filterKe ?? '',
                        'tang' => $filterTang ?? '',
                        'p' => min($totalPagesCapNhat, $currentPageCapNhat + 1)
                    ]);
                    $rangeCapNhat = $tinhTrangHienThi($currentPageCapNhat, $totalPagesCapNhat);
                    ?>
                    <div class="pt-4 border-t border-slate-200 text-xs text-slate-600 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            Hiển thị trang <strong><?= $currentPageCapNhat ?></strong> / <strong><?= $totalPagesCapNhat ?></strong> (Tổng số: <strong><?= $tongSoViTri ?? 0 ?></strong> vị trí)
                        </div>
                        <div class="flex items-center gap-1.5">
                            <a href="<?= $e($urlPrevCapNhat) ?>"
                                class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-700 bg-white hover:bg-slate-50 text-xs font-medium <?= ($currentPageCapNhat === 1) ? 'opacity-50 pointer-events-none' : '' ?>">
                                <i class="fa-solid fa-chevron-left mr-1"></i>Trước
                            </a>
                            <?php if ($rangeCapNhat['start'] > 1): ?>
                                <span class="px-1.5 text-slate-400 font-semibold select-none">...</span>
                            <?php endif; ?>
                            <?php for ($i = $rangeCapNhat['start']; $i <= $rangeCapNhat['end']; $i++): ?>
                                <?php
                                $urlTrang = 'index.php?' . http_build_query([
                                    'page' => 'vViTriKho',
                                    'tab' => 'cap_nhat',
                                    'maKho' => $filterKho ?? '',
                                    'day' => $filterDay ?? '',
                                    'ke' => $filterKe ?? '',
                                    'tang' => $filterTang ?? '',
                                    'p' => $i
                                ]);
                                ?>
                                <?php if ($i === $currentPageCapNhat): ?>
                                    <span class="w-8 h-8 rounded-lg text-xs font-semibold flex items-center justify-center bg-amber-600 text-white shadow-sm">
                                        <?= $i ?>
                                    </span>
                                <?php else: ?>
                                    <a href="<?= $e($urlTrang) ?>" class="w-8 h-8 rounded-lg text-xs font-semibold flex items-center justify-center border border-slate-200 bg-white hover:bg-slate-50 text-slate-700">
                                        <?= $i ?>
                                    </a>
                                <?php endif; ?>
                            <?php endfor; ?>
                            <?php if ($rangeCapNhat['end'] < $totalPagesCapNhat): ?>
                                <span class="px-1.5 text-slate-400 font-semibold select-none">...</span>
                            <?php endif; ?>
                            <a href="<?= $e($urlNextCapNhat) ?>"
                                class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-700 bg-white hover:bg-slate-50 text-xs font-medium <?= ($currentPageCapNhat === $totalPagesCapNhat) ? 'opacity-50 pointer-events-none' : '' ?>">
                                Sau<i class="fa-solid fa-chevron-right ml-1"></i>
                            </a>
                        </div>
                    </div>
                <?php endif; ?>

            </div>
        <?php endif; ?>

    </div>
</div>

<!-- MODAL XEM CHI TIẾT KẾT QUẢ TRA CỨU -->
<div id="modalChiTietTraCuu" onclick="if(event.target === this) dongModalChiTietTraCuu()" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-3xl w-full max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50 shrink-0">
            <h3 class="font-bold text-slate-900 text-base flex items-center gap-2">
                <i class="fa-solid fa-circle-info text-amber-600"></i>
                <span>Chi tiết vị trí &amp; hàng hóa lưu trữ</span>
            </h3>
            <button type="button" onclick="dongModalChiTietTraCuu()" class="text-slate-400 hover:text-slate-700 text-base cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="p-6 space-y-5 overflow-y-auto text-sm">
            <!-- Khối 1: Thông tin Lô hàng & Tồn kho -->
            <div class="p-5 rounded-xl bg-slate-50/70 border border-slate-200 space-y-3">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-2 border-b border-slate-200 pb-2">
                    <i class="fa-solid fa-box text-amber-600"></i>
                    <span>Thông tin Lô hàng &amp; Tồn kho</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3">
                    <div>
                        <span class="block text-xs text-slate-500">Mã &amp; Tên hàng</span>
                        <p id="detHangHoa" class="font-bold text-slate-900 mt-0.5">&mdash;</p>
                    </div>
                    <div>
                        <span class="block text-xs text-slate-500">Loại hàng</span>
                        <p id="detLoaiHangHoa" class="font-semibold text-slate-800 mt-0.5">&mdash;</p>
                    </div>
                    <div>
                        <span class="block text-xs text-slate-500">Mã lô</span>
                        <p id="detMaLo" class="font-mono font-bold text-slate-900 mt-0.5">&mdash;</p>
                    </div>
                    <div>
                        <span class="block text-xs text-slate-500">Ngày sản xuất (NSX)</span>
                        <p id="detNSX" class="font-medium text-slate-800 mt-0.5">&mdash;</p>
                    </div>
                    <div>
                        <span class="block text-xs text-slate-500">Hạn sử dụng (HSD)</span>
                        <p id="detHSD" class="font-semibold text-slate-800 mt-0.5">&mdash;</p>
                    </div>
                    <div>
                        <span class="block text-xs text-slate-500">Tồn vật lý</span>
                        <p id="detSoLuongTon" class="font-bold text-slate-900 mt-0.5">&mdash;</p>
                    </div>
                    <div>
                        <span class="block text-xs text-slate-500">Số lượng tạm giữ</span>
                        <p id="detTamGiu" class="font-semibold text-slate-700 mt-0.5">&mdash;</p>
                    </div>
                    <div>
                        <span class="block text-xs text-slate-500">Khả dụng thực tế</span>
                        <p id="detKhaDung" class="font-bold text-emerald-700 mt-0.5">&mdash;</p>
                    </div>
                    <div>
                        <span class="block text-xs text-slate-500">Trạng thái tồn kho</span>
                        <p id="detTrangThaiTon" class="font-semibold text-slate-800 mt-0.5">&mdash;</p>
                    </div>
                    <div>
                        <span class="block text-xs text-slate-500">Cập nhật gần nhất</span>
                        <p id="detNgayCapNhat" class="font-medium text-slate-700 mt-0.5">&mdash;</p>
                    </div>
                </div>
            </div>

            <!-- Khối 2: Thông tin Vị trí kệ & Kho -->
            <div class="p-5 rounded-xl bg-slate-50/70 border border-slate-200 space-y-3">
                <div class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-2 border-b border-slate-200 pb-2">
                    <i class="fa-solid fa-warehouse text-amber-600"></i>
                    <span>Thông tin Vị trí kệ &amp; Kho</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3">
                    <div>
                        <span class="block text-xs text-slate-500">Kho lưu trữ &amp; Điều kiện bảo quản</span>
                        <p id="detKho" class="font-semibold text-slate-900 mt-0.5">&mdash;</p>
                    </div>
                    <div>
                        <span class="block text-xs text-slate-500">Tọa độ vị trí</span>
                        <p id="detViTri" class="font-bold text-slate-900 mt-0.5">&mdash;</p>
                    </div>
                    <div>
                        <span class="block text-xs text-slate-500">Sức chứa kệ</span>
                        <p id="detSucChuaKe" class="font-bold text-slate-900 mt-0.5">&mdash;</p>
                    </div>
                    <div>
                        <span class="block text-xs text-slate-500">Sức chứa còn trống</span>
                        <p id="detConTrong" class="font-bold text-slate-900 mt-0.5">&mdash;</p>
                    </div>
                    <div>
                        <span class="block text-xs text-slate-500">Trạng thái sử dụng</span>
                        <p id="detTrangThaiSuDung" class="font-semibold text-slate-800 mt-0.5">&mdash;</p>
                    </div>
                    <div>
                        <span class="block text-xs text-slate-500">Tình trạng kệ</span>
                        <p id="detTinhTrangKe" class="font-semibold text-emerald-700 mt-0.5">&mdash;</p>
                    </div>
                </div>
            </div>

            <div class="pt-1 flex items-center justify-end">
                <button
                    type="button"
                    onclick="dongModalChiTietTraCuu()"
                    class="px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold cursor-pointer"
                >
                    Đóng
                </button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL CẬP NHẬT TRẠNG THÁI SỬ DỤNG VỊ TRÍ -->
<div id="modalCapNhatViTri" onclick="if(event.target === this) dongModalCapNhatViTri()" class="hidden fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-lg w-full shadow-2xl overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-slate-50">
            <h3 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                <i class="fa-solid fa-sliders text-amber-600"></i>
                <span>Cập nhật trạng thái sử dụng vị trí</span>
            </h3>
            <button type="button" onclick="dongModalCapNhatViTri()" class="text-slate-400 hover:text-slate-700 cursor-pointer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="formCapNhatViTri" class="p-6 space-y-4 text-xs">
            <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token'] ?? '') ?>">
            <input type="hidden" id="updMaViTri" name="maViTri" value="">

            <div class="grid grid-cols-2 gap-3 p-4 rounded-xl bg-slate-50 border border-slate-200">
                <div>
                    <span class="text-slate-500">Mã vị trí:</span>
                    <p id="infoMaViTri" class="font-bold text-slate-900 text-sm mt-0.5">—</p>
                </div>
                <div>
                    <span class="text-slate-500">Kho / Loại kho:</span>
                    <p id="infoKho" class="font-semibold text-slate-900 mt-0.5">—</p>
                </div>
                <div>
                    <span class="text-slate-500">Tọa độ (Dãy - Kệ - Tầng):</span>
                    <p id="infoToaDo" class="font-semibold text-slate-800 mt-0.5">—</p>
                </div>
                <div>
                    <span class="text-slate-500">Tình trạng chứa hàng:</span>
                    <p id="infoChuaHang" class="font-semibold text-amber-700 mt-0.5">—</p>
                </div>
            </div>

            <div>
                <label for="updTrangThaiMoi" class="block text-xs uppercase font-bold text-slate-700 mb-1.5">
                    Chọn trạng thái mới <span class="text-rose-600">*</span>
                </label>
                <select
                    id="updTrangThaiMoi"
                    name="trangThaiMoi"
                    class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl text-xs font-semibold bg-white text-slate-900 focus:outline-none focus:border-amber-500"
                >
                    <option value="Khả dụng">Khả dụng (Đang hoạt động)</option>
                    <option value="Khóa">Khóa (Không sử dụng)</option>
                    <option value="Bảo trì">Bảo trì (Hư hỏng)</option>
                </select>
                <p id="canhBaoCoHang" class="hidden mt-2 p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 font-medium">
                    <i class="fa-solid fa-triangle-exclamation mr-1"></i>
                    Lưu ý: Vị trí này đang chứa hàng. Nếu chuyển sang <strong>Khóa</strong> hoặc <strong>Bảo trì</strong>, hệ thống sẽ chặn nhập mới vào vị trí này.
                </p>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                <button
                    type="button"
                    onclick="dongModalCapNhatViTri()"
                    class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 font-semibold cursor-pointer"
                >
                    Hủy
                </button>
                <button
                    type="submit"
                    id="btnXacNhanCapNhat"
                    class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-semibold cursor-pointer"
                >
                    <i class="fa-solid fa-check mr-1"></i>Xác nhận cập nhật
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const toast = document.createElement('div');
    toast.className = 'pointer-events-auto flex items-center gap-3 px-4 py-3 rounded-xl shadow-xl bg-slate-900 text-white text-xs sm:text-sm font-medium transition-all duration-300';
    toast.innerHTML = `<div class="flex-1">${message}</div>`;
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 4000);
}

const duLieuKhoThemViTri = <?= json_encode(array_column($dsKhoPhanBo, null, 'maKho'), JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) ?>;

function capNhatMaViTriPreview() {
    const day = document.getElementById('addDay')?.value.trim().toUpperCase() || '';
    const ke = document.getElementById('addKe')?.value.trim().toUpperCase() || '';
    const tang = document.getElementById('addTang')?.value.trim().toUpperCase() || '';
    const preview = document.getElementById('maViTriPreview');
    if (preview) preview.textContent = day && ke && tang ? `${day}-${ke}-${tang}` : 'Nhập dãy, kệ và tầng để xem trước';
}

function capNhatTomTatKhoThem() {
    const maKho = document.getElementById('addMaKho')?.value || '';
    const kho = duLieuKhoThemViTri[maKho];
    const card = document.getElementById('tomTatKhoThem');
    if (!card) return;
    card.classList.toggle('hidden', !kho);
    if (!kho) return;
    const tomTat = kho.tomTatViTri || { cacDay: [], viTriGanNhat: [] };
    document.getElementById('cacDayKhoThem').textContent = tomTat.cacDay.length ? tomTat.cacDay.join(', ') : 'Chưa có dãy';
    document.getElementById('tongViTriKhoThem').textContent = Number(kho.soViTriHienCo || 0).toLocaleString('vi-VN');
    const ganNhat = document.getElementById('viTriGanNhatKhoThem');
    ganNhat.innerHTML = tomTat.viTriGanNhat.length
        ? tomTat.viTriGanNhat.map(ma => `<span class="px-2 py-1 rounded-lg bg-white border border-slate-200 font-mono text-slate-700">${escapeHtml(ma)}</span>`).join('')
        : '<span class="text-slate-400">Chưa có vị trí nào</span>';
}

function chonKhoThemViTri(maKho) {
    const select = document.getElementById('addMaKho');
    if (select) {
        const option = Array.from(select.options).find(item => item.value === maKho);
        if (!option || option.disabled) return;
        select.value = maKho;
        capNhatTomTatKhoThem();
        document.getElementById('addDay')?.focus();
    }
}
const formThemViTri = document.getElementById('formThemViTri');
if (formThemViTri) {
    document.getElementById('addMaKho')?.addEventListener('change', capNhatTomTatKhoThem);
    ['addDay', 'addKe', 'addTang'].forEach(id => {
        document.getElementById(id)?.addEventListener('input', capNhatMaViTriPreview);
    });
    formThemViTri.addEventListener('reset', () => setTimeout(() => {
        capNhatMaViTriPreview();
        capNhatTomTatKhoThem();
    }, 0));
    capNhatMaViTriPreview();
    capNhatTomTatKhoThem();

    formThemViTri.addEventListener('submit', async (e) => {
        e.preventDefault();
        const okConfirm = await wmsConfirm(
            'Bạn có chắc chắn muốn thêm vị trí lưu trữ mới này vào kho không?',
            'Xác nhận thêm vị trí kho',
            { okText: 'Xác nhận lưu', variant: 'amber' }
        );
        if (!okConfirm) return;

        const btn = document.getElementById('btnLuuViTri');
        btn.disabled = true;

        try {
            const res = await fetch('index.php?page=vViTriKho&action=add_location', {
                method: 'POST',
                body: new FormData(formThemViTri),
                credentials: 'same-origin'
            });

            const raw = await res.text();
            let data;

            try {
                data = JSON.parse(raw);
            } catch (parseError) {
                console.error('Phản hồi không phải JSON:', raw);
                throw new Error(
                    res.ok
                        ? 'Máy chủ trả về dữ liệu không hợp lệ.'
                        : 'Máy chủ gặp lỗi HTTP ' + res.status + '.'
                );
            }

            if (data.success) {
                showToast(data.message || 'Thêm vị trí thành công.', 'success');
                formThemViTri.reset();
            } else {
                showToast(data.message || 'Không thể thêm vị trí.', 'error');
            }
        } catch (err) {
            console.error(err);
            showToast(err.message || 'Không thể kết nối máy chủ khi lưu vị trí.', 'error');
        } finally {
            btn.disabled = false;
        }
    });
}

function escapeHtml(str) {
    return String(str ?? '').replace(/[&<>"']/g, (m) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    }[m]));
}

function fmtViTriDate(val, withTime) {
    if (!val) return '—';
    const s = String(val).trim();
    const p = s.slice(0, 10).split('-');
    if (p.length !== 3) return s;
    const d = `${p[2]}/${p[1]}/${p[0]}`;
    if (withTime && s.length >= 16) return `${d} ${s.slice(11, 16)}`;
    return d;
}

function moModalChiTietTraCuu(item) {
    const dvt = item.donViTinh || 'Đơn vị';
    const slTon = Number(item.soLuongTon || 0);
    const tamGiu = Number(item.soLuongTamGiu || 0);
    const khaDung = Math.max(0, slTon - tamGiu);
    const sucChuaMax = Number(item.sucChuaKhaDung || 0);
    const conTrong = Math.max(0, sucChuaMax - slTon);

    document.getElementById('detHangHoa').textContent = `${item.maHangHoa || ''} - ${item.tenHangHoa || ''}`;
    document.getElementById('detLoaiHangHoa').textContent = item.loaiHangHoa || '—';
    document.getElementById('detMaLo').textContent = item.maLo ? item.maLo : '—';
    document.getElementById('detNSX').textContent = fmtViTriDate(item.ngaySanXuat, false);

    const hsdText = fmtViTriDate(item.hanSuDung, false);
    const days = item.soNgayConLai !== null && item.soNgayConLai !== undefined ? Number(item.soNgayConLai) : null;
    const hsdEl = document.getElementById('detHSD');
    if (days !== null) {
        const note = days <= 0 ? `Quá hạn ${Math.abs(days)} ngày` : `Còn ${days} ngày`;
        hsdEl.innerHTML = `${escapeHtml(hsdText)} <span class="text-xs font-normal ${days <= 0 ? 'text-rose-600' : (days <= 30 ? 'text-amber-600' : 'text-slate-500')}">(${note})</span>`;
    } else {
        hsdEl.textContent = hsdText;
    }

    document.getElementById('detSoLuongTon').textContent = `${slTon.toLocaleString('vi-VN')} ${dvt}`;
    const tamGiuEl = document.getElementById('detTamGiu');
    tamGiuEl.textContent = `${tamGiu.toLocaleString('vi-VN')} ${dvt}`;
    tamGiuEl.className = tamGiu > 0 ? 'font-semibold text-amber-600 mt-0.5' : 'font-semibold text-slate-700 mt-0.5';
    document.getElementById('detKhaDung').textContent = `${khaDung.toLocaleString('vi-VN')} ${dvt}`;
    document.getElementById('detTrangThaiTon').textContent = item.trangThaiTon || 'Khả dụng';
    document.getElementById('detNgayCapNhat').textContent = fmtViTriDate(item.ngayCapNhat, true);

    const dk = item.dieuKienBaoQuan ? ` (${item.dieuKienBaoQuan})` : '';
    document.getElementById('detKho').textContent = `${item.maKho} - ${item.tenKho}${dk}`;
    document.getElementById('detViTri').innerHTML = `${escapeHtml(item.maViTri)} <span class="font-normal text-slate-500">(Dãy ${escapeHtml(item.day)} • Kệ ${escapeHtml(item.ke)} • Tầng ${escapeHtml(item.tang)})</span>`;
    document.getElementById('detSucChuaKe').textContent = `${slTon.toLocaleString('vi-VN')} / ${sucChuaMax.toLocaleString('vi-VN')} ${dvt}`;
    document.getElementById('detConTrong').textContent = `${conTrong.toLocaleString('vi-VN')} ${dvt}`;
    document.getElementById('detTrangThaiSuDung').textContent = item.trangThaiSuDung || '—';
    document.getElementById('detTinhTrangKe').textContent = item.trangThaiChuaHang || '—';

    document.getElementById('modalChiTietTraCuu').classList.remove('hidden');
}

function dongModalChiTietTraCuu() {
    document.getElementById('modalChiTietTraCuu').classList.add('hidden');
}

function moModalCapNhatViTri(vt) {
    document.getElementById('updMaViTri').value = vt.maViTri;
    document.getElementById('infoMaViTri').textContent = vt.maViTri;
    document.getElementById('infoKho').textContent = `${vt.maKho} - ${vt.tenKho} (${vt.loaiKho})`;
    document.getElementById('infoToaDo').textContent = `Dãy ${vt.day} - Kệ ${vt.ke} - Tầng ${vt.tang}`;
    document.getElementById('infoChuaHang').textContent = `${vt.trangThaiSuDung} (Tồn: ${vt.tongTonHienTai})`;
    document.getElementById('updTrangThaiMoi').value = vt.trangThaiChuaHang;

    const coHang = parseFloat(vt.tongTonHienTai) > 0 || vt.trangThaiSuDung !== 'Trống';
    document.getElementById('canhBaoCoHang').classList.toggle('hidden', !coHang);

    document.getElementById('modalCapNhatViTri').classList.remove('hidden');
}

function dongModalCapNhatViTri() {
    document.getElementById('modalCapNhatViTri').classList.add('hidden');
}

const formCapNhatViTri = document.getElementById('formCapNhatViTri');
if (formCapNhatViTri) {
    formCapNhatViTri.addEventListener('submit', async (e) => {
        e.preventDefault();
        const okConfirm = await wmsConfirm(
            'Bạn có chắc chắn muốn cập nhật trạng thái sử dụng của vị trí kho này không?',
            'Xác nhận cập nhật vị trí kho',
            { okText: 'Xác nhận cập nhật', variant: 'amber' }
        );
        if (!okConfirm) return;

        const btn = document.getElementById('btnXacNhanCapNhat');
        btn.disabled = true;

        try {
            const res = await fetch('index.php?page=vViTriKho&action=update_status', {
                method: 'POST',
                body: new FormData(formCapNhatViTri),
                credentials: 'same-origin'
            });
            const data = await res.json();

            if (data.success) {
                showToast(data.message, 'success');
                dongModalCapNhatViTri();
                setTimeout(() => location.reload(), 900);
            } else {
                showToast(data.message || 'Không thể cập nhật trạng thái.', 'error');
            }
        } catch (err) {
            showToast('Lỗi kết nối máy chủ khi cập nhật trạng thái.', 'error');
        } finally {
            btn.disabled = false;
        }
    });
}
</script>
