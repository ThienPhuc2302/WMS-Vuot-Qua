<?php
$user = $_SESSION['user'] ?? null;
if (!$user) {
    return;
}

$rawRole = $user['maVaiTro'] ?? ($user['vaiTro'] ?? '');
$roleMap = [
    'VT01'         => 'Admin',        'Admin'         => 'Admin',        'Quản trị viên' => 'Admin',
    'VT02'         => 'QuanLyKho',    'QuanLyKho'     => 'QuanLyKho',    'Quản lý kho'   => 'QuanLyKho',
    'VT03'         => 'NhanVienKho',  'NhanVienKho'   => 'NhanVienKho',  'Thủ kho'       => 'NhanVienKho', 'Nhân viên kho' => 'NhanVienKho',
    'VT04'         => 'KiemKe',       'KiemKe'        => 'KiemKe',       'Nhóm kiểm kê'  => 'KiemKe',      'Nhân viên kiểm kê' => 'KiemKe',
    'VT05'         => 'QC',           'QC'            => 'QC',           'Bộ phận QC'    => 'QC',          'KCS/QC' => 'QC', 'KCS' => 'QC',
    'VT06'         => 'BanGiamDoc',   'BanGiamDoc'    => 'BanGiamDoc',   'Ban giám đốc'  => 'BanGiamDoc'
];
$role = $roleMap[$rawRole] ?? '';
$currentPage = $page ?? ($_GET['page'] ?? 'vPhieuNhapTP');

// Danh sách chức năng chuẩn theo đặc tả 6 vai trò dự án (Gom nhóm nghiệp vụ cho QLK & BGĐ)
$roleMenus = [
    // 1. Quản trị viên (2 chức năng - giữ phẳng)
    'Admin' => [
        ['id' => 'vTaiKhoan',            'title' => 'Quản lý tài khoản',               'icon' => 'fa-solid fa-user-gear'],
        ['id' => 'vVaiTro',              'title' => 'Quản lý vai trò & quyền',        'icon' => 'fa-solid fa-shield-halved']
    ],
    // 2. Quản lý kho (13 chức năng - gom nhóm nghiệp vụ)
    'QuanLyKho' => [
        ['id' => 'vPhieuYeuCauNhapXuat', 'title' => 'Tiếp nhận & QL phiếu yêu cầu',  'icon' => 'fa-solid fa-file-lines'],
        [
            'isGroup' => true,
            'groupId' => 'grp_qlk_nl',
            'title'   => 'Quản lý Nguyên liệu',
            'icon'    => 'fa-solid fa-wheat-awn',
            'items'   => [
                ['id' => 'vNguyenLieu',     'title' => 'Danh mục nguyên liệu',       'icon' => 'fa-solid fa-list-ul'],
                ['id' => 'vDieuPhoiNhapNL', 'title' => 'Điều phối nhập nguyên liệu', 'icon' => 'fa-solid fa-diagram-project'],
                ['id' => 'vDieuPhoiXuatNL', 'title' => 'Điều phối xuất NVL FEFO',    'icon' => 'fa-solid fa-box-open']
            ]
        ],
        [
            'isGroup' => true,
            'groupId' => 'grp_qlk_tp',
            'title'   => 'Quản lý Thành phẩm',
            'icon'    => 'fa-solid fa-cookie-bite',
            'items'   => [
                ['id' => 'vThanhPham',      'title' => 'Danh mục thành phẩm',        'icon' => 'fa-solid fa-tags'],
                ['id' => 'vDieuPhoiNhapTP', 'title' => 'Điều phối nhập thành phẩm',  'icon' => 'fa-solid fa-route'],
                ['id' => 'vDieuPhoiXuatTP', 'title' => 'Điều phối xuất thành phẩm',  'icon' => 'fa-solid fa-truck-fast']
            ]
        ],
        [
            'isGroup' => true,
            'groupId' => 'grp_qlk_khobai',
            'title'   => 'Kho bãi & Xử lý sự cố',
            'icon'    => 'fa-solid fa-warehouse',
            'items'   => [
                ['id' => 'vKho',            'title' => 'Quản lý danh sách kho',      'icon' => 'fa-solid fa-building'],
                ['id' => 'vViTriKho',       'title' => 'Quản lý vị trí hàng hóa',    'icon' => 'fa-solid fa-table-cells'],
                ['id' => 'vXuLyChenhLech',  'title' => 'Xử lý chênh lệch kiểm kê',   'icon' => 'fa-solid fa-scale-unbalanced'],
                ['id' => 'vDeNghiTieuHuy',  'title' => 'Xử lý hàng hư hỏng/tiêu hủy','icon' => 'fa-solid fa-trash-can']
            ]
        ],
        [
            'isGroup' => true,
            'groupId' => 'grp_qlk_baocao',
            'title'   => 'Báo cáo & Thống kê',
            'icon'    => 'fa-solid fa-chart-line',
            'items'   => [
                ['id' => 'vBaoCaoNhapXuat', 'title' => 'Báo cáo thống kê nhập/xuất', 'icon' => 'fa-solid fa-chart-column'],
                ['id' => 'vTonKho',         'title' => 'Xem báo cáo tồn kho',        'icon' => 'fa-solid fa-boxes-stacked']
            ]
        ]
    ],
    // 3. Nhân viên kho (Thủ kho) (5 chức năng - giữ phẳng)
    'NhanVienKho' => [
        ['id' => 'vPhieuNhapNL',         'title' => 'Lập phiếu nhập nguyên liệu',      'icon' => 'fa-solid fa-dolly'],
        ['id' => 'vPhieuXuatNL',         'title' => 'Lập phiếu xuất nguyên liệu',      'icon' => 'fa-solid fa-truck-ramp-box'],
        ['id' => 'vPhieuNhapTP',         'title' => 'Lập phiếu nhập thành phẩm',       'icon' => 'fa-solid fa-box-archive'],
        ['id' => 'vPhieuXuatTP',         'title' => 'Lập phiếu xuất thành phẩm',       'icon' => 'fa-solid fa-truck-moving'],
        ['id' => 'vPhieuXuatTieuHuy',    'title' => 'Lập phiếu xuất kho tiêu hủy',     'icon' => 'fa-solid fa-file-circle-xmark']
    ],
    // 4. Bộ phận QC (2 chức năng - giữ phẳng)
    'QC' => [
        ['id' => 'vKiemDinhNL',          'title' => 'Kiểm định nguyên liệu',           'icon' => 'fa-solid fa-clipboard-check'],
        ['id' => 'vKiemDinhTP',          'title' => 'Kiểm định thành phẩm',            'icon' => 'fa-solid fa-vial-circle-check']
    ],
    // 5. Nhóm kiểm kê (1 chức năng - giữ phẳng)
    'KiemKe' => [
        ['id' => 'vBienBanKiemKe',       'title' => 'Lập biên bản kiểm kê',            'icon' => 'fa-solid fa-list-check']
    ],
    // 6. Ban giám đốc (6 chức năng - gom 2 nhóm)
    'BanGiamDoc' => [
        [
            'isGroup' => true,
            'groupId' => 'grp_bgd_duyet',
            'title'   => 'Phê duyệt & Kiểm kê',
            'icon'    => 'fa-solid fa-stamp',
            'items'   => [
                ['id' => 'vPhieuPheDuyet',      'title' => 'Phê duyệt kiểm kê & tiêu hủy', 'icon' => 'fa-solid fa-check-double'],
                ['id' => 'vDotKiemKe',          'title' => 'Ban hành kế hoạch kiểm kê',    'icon' => 'fa-solid fa-calendar-check'],
                ['id' => 'vPheDuyetXuatBoSung', 'title' => 'Phê duyệt xuất bổ sung',       'icon' => 'fa-solid fa-file-circle-check']
            ]
        ],
        [
            'isGroup' => true,
            'groupId' => 'grp_bgd_baocao',
            'title'   => 'Báo cáo & Thống kê',
            'icon'    => 'fa-solid fa-chart-pie',
            'items'   => [
                ['id' => 'vBaoCaoNhapXuat',     'title' => 'Báo cáo thống kê nhập/xuất',   'icon' => 'fa-solid fa-chart-line'],
                ['id' => 'vTonKho',             'title' => 'Xem báo cáo tồn kho',          'icon' => 'fa-solid fa-boxes-stacked'],
                ['id' => 'vBaoCaoThongKeTP',    'title' => 'Báo cáo thống kê thành phẩm',  'icon' => 'fa-solid fa-chart-area']
            ]
        ]
    ]
];

$displayList = $roleMenus[$role] ?? [];
?>
<aside id="leftSidebar" class="w-80 bg-white border-r border-stone-200 shadow-sm shrink-0 transition-all duration-300 ease-in-out overflow-y-auto overflow-x-hidden">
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
                                class="w-full text-left px-3 py-2 rounded-r-lg transition-all flex items-center gap-2.5 text-[13px] whitespace-nowrap <?= $subClasses ?>">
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
