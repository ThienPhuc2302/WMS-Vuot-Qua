<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$user = $_SESSION['user'] ?? null;
if (!$user) {
    header("Location: index.php?page=trangchu&error=unauthorized");
    exit();
}

// Bổ sung tenKho / loaiKho vào session nếu phiên đăng nhập cũ chưa có
if (!empty($user['maKho']) && (empty($user['tenKho']) || empty($user['loaiKho']))) {
    $dbConn = Database::getInstance()->getConnection();
    $stmtKho = $dbConn->prepare("SELECT tenKho, loaiKho, dieuKienBaoQuan FROM kho WHERE maKho = :maKho LIMIT 1");
    $stmtKho->execute([':maKho' => $user['maKho']]);
    if ($khoRow = $stmtKho->fetch(PDO::FETCH_ASSOC)) {
        $user['tenKho'] = $khoRow['tenKho'];
        $user['loaiKho'] = $khoRow['loaiKho'];
        $user['dieuKienBaoQuan'] = $khoRow['dieuKienBaoQuan'];
        $_SESSION['user'] = $user;
    }
}

$currentPage = $page ?? ($_GET['page'] ?? 'vDieuPhoiXuatTP');
$displayRole = $user['vaiTro'] ?? 'Nhân viên';
require_once __DIR__ . '/pagination.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BiscuitWMS - Hệ Thống Quản Lý Kho</title>
    <!-- CSRF Token & Kho dữ liệu WMS toàn cục cho toàn bộ hệ thống BiscuitWMS -->
    <meta name="csrf-token" content="<?= htmlspecialchars(CsrfHelper::getToken(), ENT_QUOTES, 'UTF-8') ?>">
    <script>
        window.csrfToken = <?= json_encode(CsrfHelper::getToken()) ?>;
        window.wmsData = window.wmsData || {};

        // 1. Tự động chèn csrf_token vào TẤT CẢ thẻ <form method="POST"> khi bấm Submit
        document.addEventListener('submit', function (e) {
            const form = e.target;
            if (form && String(form.method).toUpperCase() === 'POST') {
                if (!form.querySelector('input[name="csrf_token"]')) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'csrf_token';
                    input.value = window.csrfToken;
                    form.appendChild(input);
                }
            }
        });

        // 2. Tự động gắn credentials, X-Requested-With & X-CSRF-TOKEN cho TẤT CẢ lệnh fetch() nội bộ
        const _origFetch = window.fetch.bind(window);
        window.fetch = function (url, options) {
            const opts = Object.assign({}, options || {});
            const urlStr = typeof url === 'string' ? url : (url && url.url ? url.url : '');
            const isSameOrigin = !/^https?:\/\//i.test(urlStr) || urlStr.startsWith(window.location.origin);
            if (isSameOrigin) {
                if (!opts.credentials) {
                    opts.credentials = 'same-origin';
                }
                const headers = new Headers(opts.headers || {});
                if (!headers.has('X-Requested-With')) {
                    headers.set('X-Requested-With', 'XMLHttpRequest');
                }
                const method = (opts.method || 'GET').toUpperCase();
                if (method === 'POST' && !headers.has('X-CSRF-TOKEN') && window.csrfToken) {
                    headers.set('X-CSRF-TOKEN', window.csrfToken);
                }
                opts.headers = headers;
            }
            return _origFetch(url, opts);
        };
    </script>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <!-- Google Fonts: Inter -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#fffbeb',
                            100: '#fef3c7',
                            200: '#fde68a',
                            300: '#fcd34d',
                            400: '#fbbf24',
                            500: '#f59e0b',
                            600: '#d97706',
                            700: '#b45309',
                            800: '#1c1917',
                            900: '#0c0a09',
                        },
                        stone: {
                            50: '#fafaf9',
                            100: '#f5f5f4',
                            200: '#e7e5e4',
                            300: '#d6d3d1',
                            400: '#a8a29e',
                            500: '#78716c',
                            600: '#57534e',
                            700: '#44403c',
                            800: '#292524',
                            900: '#1c1917',
                            950: '#0c0a09',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        html, body {
            max-width: 100%;
        }
        body {
            font-family: 'Inter', sans-serif;
            background-color: #fafaf9;
            color: #1c1917;
        }
        .overflow-x-auto {
            -webkit-overflow-scrolling: touch;
        }
        /* Chuẩn hóa Responsive toàn cục (chỉ áp dụng @media screen, không ảnh hưởng @media print) */
        @media screen and (max-width: 1023px) {
            .fixed.inset-0 > div {
                max-width: calc(100vw - 1.5rem);
                max-height: 90vh;
            }
        }
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #f5f5f4;
        }
        ::-webkit-scrollbar-thumb {
            background: #d6d3d1;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #a8a29e;
        }
        .sidebar-transition {
            transition: margin-left 0.35s cubic-bezier(0.4, 0, 0.2, 1), width 0.35s cubic-bezier(0.4, 0, 0.2, 1), transform 0.35s cubic-bezier(0.4, 0, 0.2, 1);
            will-change: margin-left, transform;
        }
        .erp-table th {
            background-color: #f5f5f4;
            color: #44403c;
            font-weight: 600;
            font-size: 0.875rem;
            border-bottom: 1px solid #e7e5e4;
            white-space: nowrap;
        }
        .erp-table td {
            border-bottom: 1px solid #f5f5f4;
            font-size: 0.875rem;
            color: #1c1917;
            white-space: nowrap;
        }
        .erp-table tbody tr:hover td {
            background-color: #fafaf9;
        }
        /* Khóa cứng Critical App Shell CSS ngay trong <head> để Header, Chuông, Sidebar & Footer đứng im tuyệt đối từ frame đầu tiên (trước khi Tailwind Play CDN kịp chạy) */
        html, body {
            height: 100vh;
            margin: 0;
            overflow: hidden;
        }
        body {
            display: flex;
            flex-direction: column;
        }
        .hidden {
            display: none;
        }
        body > header {
            height: 64px;
            background-color: #28150c;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            padding: 0 1.5rem;
            border-bottom: 1px solid #422415;
            flex-shrink: 0;
            box-sizing: border-box;
            z-index: 30;
        }
        body > header > div {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        #wmsNotifWrap {
            position: relative;
            flex-shrink: 0;
        }
        #wmsNotifBtn {
            position: relative;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 0.5rem;
            background: transparent;
            border: 0;
            color: rgba(253, 230, 138, 0.85);
        }
        #wmsNotifBadge {
            position: absolute;
            top: -2px;
            right: -2px;
            min-width: 18px;
            height: 18px;
            padding: 0 4px;
            border-radius: 9999px;
            background-color: #f43f5e;
            color: #ffffff;
            font-size: 10px;
            font-weight: 700;
            line-height: 16px;
            text-align: center;
            border: 1px solid #28150c;
            font-variant-numeric: tabular-nums;
            box-sizing: border-box;
        }
        #wmsNotifBadge.hidden,
        #wmsNotifPanel.hidden {
            display: none !important;
        }
        #wmsProfileBtn {
            display: flex;
            align-items: center;
            gap: 0.625rem;
            background: transparent;
            border: 0;
        }
        #wmsUserBadge {
            width: 36px;
            height: 36px;
            border-radius: 9999px;
            background-color: #d97706;
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 700;
            flex-shrink: 0;
        }
        #wmsBodyWrapper {
            flex: 1 1 0%;
            display: flex;
            overflow: hidden;
            position: relative;
            min-height: 0;
        }
        @media (min-width: 1024px) {
            #leftSidebar {
                width: 20rem;
                flex-shrink: 0;
                position: static;
            }
        }
        #wmsMainColumn {
            flex: 1 1 0%;
            display: flex;
            flex-direction: column;
            min-width: 0;
            min-height: 0;
            overflow: hidden;
            background-color: #f5f5f4;
        }
        #mainWorkspace {
            flex: 1 1 0%;
            overflow-y: auto;
            overflow-x: hidden;
            min-height: 0;
        }
        #wmsMainColumn > footer {
            min-height: 48px;
            height: 48px;
            flex-shrink: 0;
            background-color: #ffffff;
            border-top: 1px solid #e7e5e4;
            padding: 0 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.75rem;
            color: #78716c;
            box-sizing: border-box;
        }
        /* Hiệu ứng chuyển cảnh mượt chuẩn ERP (180ms) dùng chung toàn hệ thống */
        @keyframes viewFadeSlideIn {
            from {
                opacity: 0;
                transform: translateY(6px);
            }
            to {
                opacity: 1;
                transform: none;
            }
        }
        .view-transition-in {
            animation: viewFadeSlideIn 0.18s cubic-bezier(0.16, 1, 0.3, 1);
        }
        /* Hiệu ứng mở Modal mượt chuẩn ERP (Backdrop fade-in + Dialog zoom-slide-in) dùng chung toàn hệ thống */
        @keyframes modalBackdropIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }
        @keyframes modalDialogIn {
            from {
                opacity: 0;
                transform: translateY(10px) scale(0.97);
            }
            to {
                opacity: 1;
                transform: none;
            }
        }
        div.fixed.inset-0.items-center.justify-center:not(.hidden):not(#bcDrillDrawer) {
            animation: modalBackdropIn 0.16s ease-out;
        }
        div.fixed.inset-0.items-center.justify-center:not(.hidden):not(#bcDrillDrawer) > div {
            animation: modalDialogIn 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }
        /* Hiệu ứng trượt mượt cho thông báo Toast góc màn hình */
        #toastContainer > div {
            animation: viewFadeSlideIn 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @media (prefers-reduced-motion: reduce) {
            .view-transition-in,
            div.fixed.inset-0.items-center.justify-center:not(.hidden):not(#bcDrillDrawer),
            div.fixed.inset-0.items-center.justify-center:not(.hidden):not(#bcDrillDrawer) > div {
                animation: none !important;
            }
        }
        @media print {
            .view-transition-in,
            div.fixed.inset-0.items-center.justify-center:not(.hidden):not(#bcDrillDrawer),
            div.fixed.inset-0.items-center.justify-center:not(.hidden):not(#bcDrillDrawer) > div {
                animation: none !important;
            }
        }
    </style>
    <script src="assets/js/main.js?v=<?= @filemtime(__DIR__ . '/../../assets/js/main.js') ?: '1' ?>"></script>
    <script src="assets/js/notifications.js?v=<?= @filemtime(__DIR__ . '/../../assets/js/notifications.js') ?: '1' ?>" defer></script>
    <script src="assets/js/profile.js?v=<?= @filemtime(__DIR__ . '/../../assets/js/profile.js') ?: '1' ?>" defer></script>
</head>
<body class="h-screen flex flex-col overflow-hidden">

    <!-- ==================== HEADER (NÂU BÁNH QUY ĐỒNG BỘ VỚI TRANG CHỦ) ==================== -->
    <header class="h-16 bg-[#28150c] text-white flex items-center justify-between gap-2 px-3 sm:px-5 lg:px-6 border-b border-[#422415] shrink-0 z-30 shadow-md">
        <div class="flex items-center gap-2 sm:gap-4 min-w-0">
            <button id="btnToggleSidebar" onclick="toggleSidebar()" title="Đóng/Mở menu" aria-label="Đóng/Mở menu"
                class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl flex items-center justify-center text-amber-200/90 hover:text-white hover:bg-[#3d2113] active:scale-90 focus:outline-none transition-all duration-200 shrink-0 cursor-pointer">
                <i id="sidebarToggleIcon" class="fa-solid fa-bars text-base sm:text-lg transition-transform duration-300"></i>
            </button>
            
            <a href="index.php?page=trangchu" class="flex items-center gap-2 sm:gap-3 group min-w-0" title="Về Trang Chủ">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-gradient-to-br from-amber-500 to-amber-700 flex items-center justify-center text-white shadow-md shadow-amber-600/20 border border-amber-400/40 shrink-0">
                    <i class="fa-solid fa-boxes-stacked text-sm sm:text-base text-amber-100"></i>
                </div>
                <div class="min-w-0">
                    <span class="block font-extrabold text-[13px] sm:text-base lg:text-lg tracking-tight text-white group-hover:text-amber-400 transition-colors truncate">HỆ THỐNG QUẢN LÝ KHO</span>
                    <div class="hidden sm:block text-[10px] text-amber-400 font-semibold tracking-wider uppercase -mt-0.5 truncate">BiscuitWMS • Enterprise</div>
                </div>
            </a>
        </div>

        <div class="flex items-center gap-1.5 sm:gap-3 lg:gap-4 shrink-0">
            <!-- Nút Đăng Xuất -->
            <a href="logout.php" 
                class="inline-flex items-center justify-center gap-2 px-2.5 sm:px-4 py-2 rounded-xl bg-[#3d2113] hover:bg-[#522b17] text-amber-100 hover:text-white text-sm font-semibold border border-[#5d341f] hover:border-amber-500/50 shadow-sm transition active:scale-95 cursor-pointer shrink-0"
                title="Đăng xuất khỏi ca trực và về trang chủ">
                <i class="fa-solid fa-arrow-right-from-bracket text-amber-400 text-sm"></i>
                <span class="hidden sm:inline">Đăng xuất</span>
            </a>

            <!-- Chuông thông báo thời gian thực (Notification Center) -->
            <div id="wmsNotifWrap" class="relative shrink-0"
                data-endpoint="index.php?page=notifications"
                data-ma-nv="<?= htmlspecialchars((string)($user['maNV'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                <button id="wmsNotifBtn" type="button" title="Thông báo" aria-haspopup="true" aria-expanded="false" aria-controls="wmsNotifPanel"
                    class="w-9 h-9 rounded-lg flex items-center justify-center text-amber-200/80 hover:text-white hover:bg-[#3d2113] transition relative shrink-0 cursor-pointer focus:outline-none">
                    <i class="fa-regular fa-bell text-base"></i>
                    <span id="wmsNotifBadge" class="hidden absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] font-bold leading-[18px] text-center border border-[#28150c] tabular-nums"></span>
                </button>

                <div id="wmsNotifPanel" role="dialog" aria-label="Thông báo"
                    class="hidden fixed right-3 left-3 top-[68px] sm:absolute sm:left-auto sm:right-0 sm:top-full sm:mt-2 w-[calc(100vw-1.5rem)] sm:w-[390px] max-w-[400px] bg-white text-slate-800 rounded-xl border border-slate-200 shadow-xl z-50 overflow-hidden text-left">
                    <div class="px-4 py-3 border-b border-slate-200 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <h3 class="text-sm font-bold text-slate-900">Thông báo</h3>
                            <span id="wmsNotifTotalBadge" class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[11px] font-bold tabular-nums">0</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button id="wmsNotifRefresh" type="button" title="Làm mới"
                                class="w-7 h-7 rounded-lg flex items-center justify-center text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition cursor-pointer focus:outline-none">
                                <i class="fa-solid fa-rotate text-xs"></i>
                            </button>
                            <button id="wmsNotifMarkAll" type="button"
                                class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-[11px] font-semibold text-slate-700 transition cursor-pointer focus:outline-none">
                                Đánh dấu đã xem
                            </button>
                        </div>
                    </div>
                    <div class="px-4 py-2 border-b border-slate-100 flex items-center gap-1.5 flex-wrap">
                        <button type="button" data-notif-filter="all" data-label="Tất cả">Tất cả</button>
                        <button type="button" data-notif-filter="task" data-label="Cần xử lý">Cần xử lý</button>
                        <button type="button" data-notif-filter="alert" data-label="Cảnh báo">Cảnh báo</button>
                    </div>
                    <div id="wmsNotifList" class="max-h-[60vh] sm:max-h-[400px] overflow-y-auto divide-y divide-slate-100">
                        <div class="px-5 py-8 text-center text-xs text-slate-400">Đang tải thông báo...</div>
                    </div>
                    <div id="wmsNotifFooter" class="px-4 py-2 border-t border-slate-200 bg-slate-50 text-[11px] text-slate-500">Đang tải...</div>
                </div>
            </div>
            <script>
                (function () {
                    try {
                        var wrap = document.getElementById('wmsNotifWrap');
                        var badge = document.getElementById('wmsNotifBadge');
                        if (!wrap || !badge) return;
                        var maNV = wrap.getAttribute('data-ma-nv') || 'anonymous';
                        var cached = parseInt(window.sessionStorage.getItem('wms_notif_badge_' + maNV) || '0', 10);
                        if (cached > 0) {
                            badge.textContent = cached > 99 ? '99+' : String(cached);
                            badge.classList.remove('hidden');
                        }
                    } catch (e) {}
                })();
            </script>

            <!-- Khung thông tin nhân viên ca trực (Bấm mở Modal Hồ sơ cá nhân & Đổi mật khẩu) -->
            <div class="pl-1.5 sm:pl-3 lg:pl-4 border-l border-[#422415] shrink-0">
                <button id="wmsProfileBtn" type="button" title="Xem hồ sơ cá nhân & Đổi mật khẩu"
                    aria-haspopup="dialog" aria-controls="wmsProfileModal"
                    class="flex items-center gap-2 sm:gap-2.5 hover:bg-[#3d2113] rounded-xl px-1.5 sm:px-2.5 py-1.5 transition cursor-pointer focus:outline-none">
                    <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-amber-600 text-white flex items-center justify-center text-xs font-bold shadow-inner shrink-0" id="wmsUserBadge">
                        <?= htmlspecialchars(mb_substr($user['hoTen'] ?? 'QL', 0, 2), ENT_QUOTES, 'UTF-8') ?>
                    </div>
                    <div class="hidden md:block text-left min-w-0 max-w-[140px] lg:max-w-[180px]">
                        <div id="headerActorRole" class="text-xs font-bold text-white truncate" title="Vai trò ca trực"><?= htmlspecialchars($displayRole) ?></div>
                        <div id="headerWarehouseScope" class="text-[11px] text-emerald-400 font-medium truncate" title="Họ tên nhân viên">
                            <?= htmlspecialchars($user['hoTen'] ?? 'Đang trong ca trực') ?>
                        </div>
                    </div>
                </button>
            </div>
        </div>
    </header>

    <!-- ==================== BODY WRAPPER ==================== -->
    <div id="wmsBodyWrapper" class="flex-1 flex overflow-hidden relative">

        <!-- Lớp phủ mờ trên Mobile/Tablet (< lg) -->
        <div id="sidebarBackdrop" onclick="closeMobileSidebar()" 
            class="fixed inset-0 bg-stone-900/50 backdrop-blur-[1px] z-30 hidden lg:hidden transition-opacity duration-300"></div>

        <!-- ==================== LEFT SIDEBAR ==================== -->
        <?php include __DIR__ . '/sidebar.php'; ?>

        <!-- ==================== MAIN CONTENT + FOOTER ==================== -->
        <div id="wmsMainColumn" class="flex-1 flex flex-col min-w-0 overflow-hidden bg-stone-100">
            <main id="mainWorkspace" class="flex-1 overflow-y-auto overflow-x-hidden px-3 pt-4 pb-3 sm:px-5 sm:pt-5 md:px-6 md:pt-6 md:pb-3">
                <div id="mainWorkspaceContent" class="view-transition-in">
