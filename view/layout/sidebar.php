<?php
$user = $_SESSION['user'] ?? null;
if (!$user) {
    return;
}

$maVaiTro    = $user['maVaiTro'] ?? '';
$currentPage = $page ?? ($_GET['page'] ?? '');
$perms       = $_SESSION['permissions'] ?? PermissionHelper::getRolePermissions($maVaiTro);
$displayList = PermissionHelper::getSidebarMenu($maVaiTro, $perms);

// Lọc menu Sidebar cho VT03 theo loaiKho phụ trách
if ($maVaiTro === 'VT03' && !empty($user['loaiKho'])) {
    $loaiKho = trim((string)$user['loaiKho']);
    $hiddenIds = [];
    if ($loaiKho === 'Kho NVL') {
        $hiddenIds = ['vPhieuNhapTP', 'vPhieuXuatTP'];
    } elseif ($loaiKho === 'Kho Thành phẩm') {
        $hiddenIds = ['vPhieuNhapNL', 'vPhieuXuatNL'];
    } elseif ($loaiKho === 'Kho Hàng lỗi') {
        $hiddenIds = ['vPhieuXuatNL', 'vPhieuXuatTP'];
    }
    if (!empty($hiddenIds)) {
        $filteredList = [];
        foreach ($displayList as $fn) {
            if (!empty($fn['isGroup'])) {
                $fn['items'] = array_values(array_filter($fn['items'] ?? [], function ($sub) use ($hiddenIds) {
                    return !in_array($sub['id'] ?? '', $hiddenIds, true);
                }));
                if (!empty($fn['items'])) {
                    $filteredList[] = $fn;
                }
            } else {
                if (!in_array($fn['id'] ?? '', $hiddenIds, true)) {
                    $filteredList[] = $fn;
                }
            }
        }
        $displayList = $filteredList;
    }
}

// Đặt mục "Thông tin kho phụ trách" lên vị trí đầu tiên trên Sidebar cho VT03
if ($maVaiTro === 'VT03') {
    $hasThongTinKho = false;
    foreach ($displayList as $fn) {
        if (($fn['id'] ?? '') === 'vThongTinKho') {
            $hasThongTinKho = true;
            break;
        }
    }
    if (!$hasThongTinKho) {
        array_unshift($displayList, [
            'id'    => 'vThongTinKho',
            'title' => 'Thông tin kho phụ trách',
            'icon'  => 'fa-solid fa-warehouse'
        ]);
    }
}
?>
<aside id="leftSidebar" class="fixed inset-y-0 left-0 z-40 w-[280px] sm:w-80 max-w-[85vw] -translate-x-full lg:translate-x-0 lg:static lg:z-auto bg-white border-r border-stone-200 shadow-xl lg:shadow-sm shrink-0 transition-all duration-300 ease-in-out overflow-y-auto overflow-x-hidden">
    <div class="flex lg:hidden items-center justify-between px-4 py-3.5 bg-[#28150c] text-white border-b border-[#422415]">
        <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-8 h-8 rounded-lg bg-gradient-to-br from-amber-500 to-amber-700 flex items-center justify-center text-white shrink-0">
                <i class="fa-solid fa-boxes-stacked text-xs text-amber-100"></i>
            </div>
            <span class="font-bold text-sm tracking-tight truncate">BiscuitWMS Menu</span>
        </div>
        <button type="button" onclick="closeMobileSidebar()" aria-label="Đóng menu"
            class="w-8 h-8 rounded-lg flex items-center justify-center text-amber-200/80 hover:text-white hover:bg-[#3d2113] transition cursor-pointer">
            <i class="fa-solid fa-xmark text-base"></i>
        </button>
    </div>
    <nav id="sidebarMenu" class="py-5 pr-3 pl-2 space-y-1.5">
        <?php foreach ($displayList as $fn): ?>
            <?php if (!empty($fn['isGroup'])): ?>
                <?php
                    $isGroupActive = false;
                    foreach ($fn['items'] as $sub) {
                        if ($sub['id'] === $currentPage) {
                            $isGroupActive = true;
                            break;
                        }
                    }
                    $grpBtnClasses = $isGroupActive
                        ? 'bg-amber-50/70 text-amber-900 font-semibold'
                        : 'text-stone-700 hover:bg-stone-50 font-semibold';
                    $grpIconClasses = $isGroupActive
                        ? 'bg-amber-600 text-white shadow-sm'
                        : 'bg-stone-100 text-stone-500 group-hover:bg-amber-100 group-hover:text-amber-700';
                ?>
                <div class="sidebar-group">
                    <button type="button"
                        onclick="toggleSidebarGroup('<?= $fn['groupId'] ?>')"
                        class="group w-full text-left px-3 py-2.5 rounded-xl transition-all flex items-center justify-between gap-2.5 text-sm <?= $grpBtnClasses ?>">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-8 h-8 rounded-lg <?= $grpIconClasses ?> flex items-center justify-center shrink-0 transition-colors">
                                <i class="<?= $fn['icon'] ?> text-sm"></i>
                            </div>
                            <span class="truncate tracking-wide"><?= $fn['title'] ?></span>
                        </div>
                        <i id="chevron_<?= $fn['groupId'] ?>" class="fa-solid fa-chevron-down text-xs text-stone-400 transition-transform duration-200 <?= $isGroupActive ? 'rotate-180' : '' ?>"></i>
                    </button>
                    <div id="<?= $fn['groupId'] ?>" class="mt-1 ml-4 pl-3 border-l-2 border-stone-200 space-y-1 <?= $isGroupActive ? '' : 'hidden' ?>">
                        <?php foreach ($fn['items'] as $sub):
                            $isActive = ($sub['id'] === $currentPage);
                            $subClasses = $isActive
                                ? 'bg-amber-50 text-amber-800 font-semibold border-l-2 border-amber-600 -ml-[14px] pl-[12px]'
                                : 'text-stone-600 hover:bg-stone-50 hover:text-stone-900 font-medium';
                        ?>
                            <a href="index.php?page=<?= $sub['id'] ?>"
                                class="w-full text-left px-3 py-2 rounded-r-lg transition-colors flex items-center gap-2.5 text-[13px] whitespace-nowrap <?= $subClasses ?>">
                                <i class="<?= $sub['icon'] ?> w-4 text-center text-xs <?= $isActive ? 'text-amber-700' : 'text-stone-400' ?>"></i>
                                <span class="truncate"><?= $sub['title'] ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php else:
                $isActive = ($fn['id'] === $currentPage);
                $activeClasses = $isActive
                    ? 'bg-amber-50 text-amber-900 font-semibold border-l-4 border-amber-600'
                    : 'text-stone-600 hover:bg-stone-50 hover:text-stone-900 font-medium border-l-4 border-transparent';
                $iconClasses = $isActive
                    ? 'bg-amber-600 text-white shadow-sm'
                    : 'bg-stone-100 text-stone-500 group-hover:bg-amber-100 group-hover:text-amber-700';
            ?>
                <a href="index.php?page=<?= $fn['id'] ?>"
                    class="group w-full text-left px-3.5 py-2.5 rounded-r-xl transition-all flex items-center gap-3 text-sm whitespace-nowrap <?= $activeClasses ?>">
                    <div class="w-8 h-8 rounded-lg <?= $iconClasses ?> flex items-center justify-center shrink-0 transition-colors">
                        <i class="<?= $fn['icon'] ?> text-sm"></i>
                    </div>
                    <span class="truncate tracking-wide"><?= $fn['title'] ?></span>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>
</aside>
<script>
function toggleSidebarGroup(groupId) {
    const el = document.getElementById(groupId);
    const chev = document.getElementById('chevron_' + groupId);
    if (!el) return;
    el.classList.toggle('hidden');
    if (chev) chev.classList.toggle('rotate-180');
}
</script>
