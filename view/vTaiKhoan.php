<?php
/**
 * =========================================================================
 * VIEW: vTaiKhoan.php (Pure MVC - Module 1 / UC 1.5)
 * Chức năng: Quản lý tài khoản người dùng
 * Phụ trách: Quản trị viên (Role: VT01 / Admin)
 * Biến đầu vào từ cTaiKhoan::index():
 * @var array  $dsTaiKhoan
 * @var array  $dsVaiTro
 * @var array  $dsKho
 * @var array  $dsNhanVienChuaCoTK
 * @var string $currentAdminMaTK
 * @var string $nextMaTaiKhoan
 * =========================================================================
 */

$dsTaiKhoan         = isset($dsTaiKhoan) && is_array($dsTaiKhoan) ? $dsTaiKhoan : [];
$dsVaiTro           = isset($dsVaiTro) && is_array($dsVaiTro) ? $dsVaiTro : [];
$dsKho              = isset($dsKho) && is_array($dsKho) ? $dsKho : [];
$dsNhanVienChuaCoTK = isset($dsNhanVienChuaCoTK) && is_array($dsNhanVienChuaCoTK) ? $dsNhanVienChuaCoTK : [];
$currentAdminMaTK   = isset($currentAdminMaTK) ? (string)$currentAdminMaTK : '';
$nextMaTaiKhoan     = isset($nextMaTaiKhoan) ? (string)$nextMaTaiKhoan : '';
?>

<div id="vTaiKhoanWrapper" class="max-w-7xl mx-auto space-y-5 pb-6">

    <!-- ==================== 1. TIÊU ĐỀ TRANG & NÚT THÊM MỚI ==================== -->
    <div class="flex flex-wrap items-start sm:items-center justify-between gap-4">
        <div>
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
                <span>Quản trị hệ thống</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <span class="font-semibold text-slate-800">Quản lý tài khoản người dùng</span>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Quản lý tài khoản người dùng</h1>
            <p class="text-sm text-slate-500 mt-1">
                Cấp phát tài khoản đăng nhập, phân công vai trò và kiểm soát trạng thái truy cập hệ thống
            </p>
        </div>

        <button type="button" id="btnOpenCreateAccount"
            class="px-4 py-2.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold flex items-center gap-2 shadow-sm transition cursor-pointer">
            <i class="fa-solid fa-plus text-xs"></i>
            <span>Thêm tài khoản mới</span>
        </button>
    </div>

    <!-- ==================== 2. BẢNG DANH SÁCH TÀI KHOẢN ==================== -->
    <section class="bg-white rounded-xl border border-slate-200/90 shadow-sm">
        <div class="px-5 sm:px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3 rounded-t-xl">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-users-gear text-amber-600 text-base"></i>
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wide">
                    DANH SÁCH TÀI KHOẢN HIỆN CÓ
                </h2>
            </div>

            <div class="flex items-center gap-2.5 w-full sm:w-auto">
                <!-- Nút Bộ lọc (Popover) -->
                <div class="relative" id="tkFilterWrapper">
                    <button type="button" id="btnToggleTkFilter"
                        class="px-3.5 py-2 text-xs font-semibold border border-slate-200 rounded-lg bg-white hover:bg-slate-50 text-slate-700 inline-flex items-center gap-2 transition cursor-pointer whitespace-nowrap">
                        <i class="fa-solid fa-sliders text-[11px]"></i>
                        <span id="btnToggleTkFilterLabel">Bộ lọc</span>
                        <i class="fa-solid fa-chevron-down text-[10px] text-slate-400"></i>
                    </button>

                    <div id="tkFilterPopover" class="hidden absolute right-0 mt-2 w-72 bg-white rounded-xl border border-slate-200 shadow-xl p-4 z-30 space-y-3.5">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                            <span class="text-xs font-bold text-slate-800 uppercase tracking-wide">Bộ lọc nâng cao</span>
                            <button type="button" id="btnResetTkFilter" class="text-xs font-semibold text-amber-600 hover:text-amber-700 cursor-pointer">Đặt lại</button>
                        </div>

                        <div>
                            <label for="filterRole" class="block text-xs font-medium text-slate-600 mb-1">Vai trò đảm nhiệm</label>
                            <select id="filterRole" aria-label="Lọc theo vai trò"
                                class="w-full px-3 py-2 text-xs font-medium border border-slate-200 rounded-lg bg-slate-50/70 focus:bg-white text-slate-700 focus:outline-none focus:border-amber-500">
                                <option value="ALL">Tất cả vai trò</option>
                            </select>
                        </div>

                        <div>
                            <label for="filterWarehouse" class="block text-xs font-medium text-slate-600 mb-1">Phạm vi kho công tác</label>
                            <select id="filterWarehouse" aria-label="Lọc theo phạm vi kho"
                                class="w-full px-3 py-2 text-xs font-medium border border-slate-200 rounded-lg bg-slate-50/70 focus:bg-white text-slate-700 focus:outline-none focus:border-amber-500">
                                <option value="ALL">Tất cả phạm vi kho</option>
                                <option value="GLOBAL">Toàn hệ thống</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="relative flex-1 sm:w-64">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                    <input type="text" id="searchAccountInput"
                        placeholder="Tìm mã TK, tên đăng nhập, họ tên..."
                        class="w-full pl-8 pr-3 py-2 text-xs border border-slate-200 rounded-lg bg-slate-50/60 focus:bg-white focus:outline-none focus:border-amber-500">
                </div>
            </div>
        </div>

        <div id="statusFilterTabs" class="px-5 sm:px-6 border-b border-slate-200/80 flex flex-wrap items-center gap-5 bg-white"></div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50/70 text-slate-500 text-xs font-semibold border-b border-slate-200/80">
                    <tr>
                        <th class="py-3.5 px-5 whitespace-nowrap">Mã TK</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Tên đăng nhập</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Họ và tên</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Vai trò</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Phạm vi kho</th>
                        <th class="py-3.5 px-4 whitespace-nowrap">Ngày cấp</th>
                        <th class="py-3.5 px-5 whitespace-nowrap">Trạng thái</th>
                    </tr>
                </thead>
                <tbody id="accountTableBody" class="divide-y divide-slate-100 text-sm text-slate-800"></tbody>
            </table>
        </div>

        <div class="px-5 sm:px-6 py-3.5 bg-white border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div id="accountPaginationInfo" class="text-xs text-slate-500"></div>
            <div id="accountPaginationControls" class="flex items-center gap-1.5"></div>
        </div>
    </section>
</div>

<!-- ==================== SLIDE-OVER DRAWER CHI TIẾT TÀI KHOẢN ==================== -->
<div id="tkDetailDrawerBackdrop" class="fixed inset-0 bg-slate-900/40 backdrop-blur-[1px] z-40 hidden transition-opacity"></div>
<aside id="tkDetailDrawer" class="fixed inset-y-0 right-0 z-40 w-full max-w-xl bg-white shadow-2xl border-l border-slate-200 transform translate-x-full transition-transform duration-200 ease-out flex flex-col">
    <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between bg-white">
        <div class="flex items-center gap-2.5 min-w-0">
            <div class="w-8 h-8 rounded-lg bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-600 shrink-0">
                <i class="fa-solid fa-id-card text-sm"></i>
            </div>
            <div class="min-w-0">
                <h3 id="tkDrawerTitle" class="text-sm font-bold text-slate-900 truncate">Chi tiết tài khoản</h3>
                <p id="tkDrawerSubtitle" class="text-xs text-slate-500 mt-0.5">--</p>
            </div>
        </div>
        <button type="button" id="btnCloseAccountDrawer" class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center cursor-pointer transition" title="Đóng (ESC)">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    <div id="accountDetailSection" class="flex-1 overflow-y-auto p-6 space-y-5 bg-slate-50/40"></div>
    <div id="tkDrawerFooter" class="px-6 py-4 border-t border-slate-200 bg-white flex items-center justify-end gap-2.5"></div>
</aside>

<!-- ==================== MODAL THÊM / CHỈNH SỬA TÀI KHOẢN ==================== -->
<div id="accountFormModal" class="fixed inset-0 bg-slate-900/50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl border border-slate-200 max-w-2xl w-full max-h-[92vh] flex flex-col overflow-hidden">
        <div class="px-6 py-4 bg-stone-900 text-white flex items-center justify-between shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-amber-600 flex items-center justify-center text-white">
                    <i id="modalIcon" class="fa-solid fa-user-plus text-sm"></i>
                </div>
                <div>
                    <h3 id="modalTitle" class="text-base font-bold">Thêm tài khoản mới</h3>
                    <p id="modalSubtitle" class="text-[11px] text-amber-300">
                        Tạo tài khoản đăng nhập và phân công vai trò làm việc cho nhân viên
                    </p>
                </div>
            </div>
            <button type="button" id="btnCloseAccountModalTop" class="text-white/70 hover:text-white cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form id="accountForm" novalidate class="p-6 space-y-4 text-sm overflow-y-auto">
            <div id="formErrorBox" class="hidden p-3.5 rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs flex items-start gap-2.5">
                <i class="fa-solid fa-circle-exclamation text-red-500 text-sm mt-0.5 shrink-0"></i>
                <div id="formErrorMessage" class="font-medium leading-relaxed"></div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div id="maTaiKhoanFieldGroup" class="hidden">
                    <label for="fieldMaTK" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Mã tài khoản <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="fieldMaTK" readonly
                        class="w-full px-3.5 py-2.5 border border-slate-200 rounded-lg bg-slate-100 text-slate-600 font-semibold text-sm uppercase cursor-not-allowed">
                </div>

                <div id="usernameFieldGroup" class="sm:col-span-2">
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="fieldTenDangNhap" class="block text-xs font-semibold text-slate-700">
                            Tên đăng nhập <span class="text-red-500">*</span>
                        </label>
                        <span id="usernameLockBadge" class="hidden text-[11px] font-medium text-slate-500">
                            <i class="fa-solid fa-lock mr-1"></i>Cố định
                        </span>
                    </div>
                    <input type="text" id="fieldTenDangNhap" placeholder="VD: nguyenvana" autocomplete="off"
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg bg-white text-slate-900 font-medium text-sm focus:outline-none focus:border-amber-500">
                </div>

                <div class="sm:col-span-2">
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="fieldMaNV" class="block text-xs font-semibold text-slate-700">
                            Nhân viên sử dụng <span class="text-red-500">*</span>
                        </label>
                        <span id="staffLockBadge" class="hidden text-[11px] font-medium text-slate-500">
                            <i class="fa-solid fa-lock mr-1"></i>Cố định
                        </span>
                    </div>
                    <select id="fieldMaNV"
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg bg-white text-slate-900 text-sm focus:outline-none focus:border-amber-500">
                    </select>
                    <p id="staffContactPreview" class="text-[11px] text-slate-500 mt-1.5 hidden"></p>
                </div>

                <div>
                    <label for="fieldMaVaiTro" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Vai trò <span class="text-red-500">*</span>
                    </label>
                    <select id="fieldMaVaiTro"
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg bg-white text-slate-900 text-sm focus:outline-none focus:border-amber-500">
                    </select>
                </div>

                <div>
                    <label for="fieldTrangThai" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Trạng thái tài khoản <span class="text-red-500">*</span>
                    </label>
                    <select id="fieldTrangThai"
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg bg-white text-slate-900 text-sm focus:outline-none focus:border-amber-500">
                        <option value="Hoạt động">Hoạt động</option>
                        <option value="Chờ kích hoạt">Chờ kích hoạt</option>
                        <option value="Khóa">Khóa</option>
                    </select>
                </div>

                <div>
                    <label for="fieldMatKhau" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        <span id="passwordFieldLabel">Mật khẩu</span>
                        <span id="passwordRequiredStar" class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="password" id="fieldMatKhau" placeholder="Tối thiểu 6 ký tự..." autocomplete="new-password"
                            class="w-full pl-3.5 pr-10 py-2.5 border border-slate-300 rounded-lg bg-white text-slate-900 text-sm focus:outline-none focus:border-amber-500">
                        <button type="button" data-toggle-pass="fieldMatKhau" data-eye="eyeIcon1"
                            class="tk-toggle-pass absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 cursor-pointer">
                            <i id="eyeIcon1" class="fa-regular fa-eye text-sm"></i>
                        </button>
                    </div>
                </div>

                <div>
                    <label for="fieldXacNhanMatKhau" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        <span id="confirmPassLabel">Nhập lại mật khẩu</span>
                        <span id="confirmPassStar" class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <input type="password" id="fieldXacNhanMatKhau" placeholder="Nhập lại mật khẩu..." autocomplete="new-password"
                            class="w-full pl-3.5 pr-10 py-2.5 border border-slate-300 rounded-lg bg-white text-slate-900 text-sm focus:outline-none focus:border-amber-500">
                        <button type="button" data-toggle-pass="fieldXacNhanMatKhau" data-eye="eyeIcon2"
                            class="tk-toggle-pass absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 cursor-pointer">
                            <i id="eyeIcon2" class="fa-regular fa-eye text-sm"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button type="button" id="btnCloseAccountModalCancel"
                    class="px-4 py-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium cursor-pointer">
                    Hủy bỏ
                </button>
                <button type="submit" id="btnSubmitAccount"
                    class="px-5 py-2.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold flex items-center gap-2 shadow-sm cursor-pointer disabled:bg-slate-300 disabled:cursor-not-allowed">
                    <i class="fa-solid fa-check"></i>
                    <span id="btnSubmitAccountLabel">Xác nhận lưu tài khoản</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== MODAL XÁC NHẬN KHÓA / MỞ KHÓA ==================== -->
<div id="lockConfirmModal" class="fixed inset-0 bg-slate-900/50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl border border-slate-200 max-w-md w-full overflow-hidden">
        <div class="p-6">
            <div class="flex items-start gap-3.5">
                <div id="lockModalIconWrap" class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <i id="lockModalIcon" class="fa-solid fa-user-lock text-base"></i>
                </div>
                <div>
                    <h3 id="lockModalTitle" class="text-base font-bold text-slate-900">Xác nhận khóa tài khoản</h3>
                    <p id="lockModalDesc" class="text-sm text-slate-600 mt-1.5 leading-relaxed"></p>
                </div>
            </div>
        </div>
        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex justify-end gap-2.5">
            <button type="button" id="btnCancelLockAction"
                class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer">
                Hủy thao tác
            </button>
            <button type="button" id="btnConfirmLockAction"
                class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold cursor-pointer disabled:bg-slate-300 disabled:cursor-not-allowed">
                Xác nhận khóa
            </button>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    // ==================== 1. DỮ LIỆU THẬT TỪ CONTROLLER ====================
    window.wmsData = Object.assign(window.wmsData || {}, {
        accounts: <?= json_encode($dsTaiKhoan, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
        roles: <?= json_encode($dsVaiTro, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
        warehouses: <?= json_encode($dsKho, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
        unassignedEmployees: <?= json_encode($dsNhanVienChuaCoTK, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
        currentAdminMaTK: <?= json_encode($currentAdminMaTK, JSON_UNESCAPED_UNICODE) ?>,
        nextMaTK: <?= json_encode($nextMaTaiKhoan, JSON_UNESCAPED_UNICODE) ?>
    });

    const ROLE_COLOR_MAP = {
        VT01: 'text-stone-800',
        VT02: 'text-amber-700',
        VT03: 'text-blue-700',
        VT04: 'text-indigo-700',
        VT05: 'text-emerald-700',
        VT06: 'text-rose-700'
    };

    const state = {
        currentPage: 1,
        pageSize: 10,
        activeStatus: 'ALL',
        selectedMaTK: window.wmsData.accounts.length > 0 ? window.wmsData.accounts[0].maTaiKhoan : null,
        editingMaTK: null,
        pendingLockTarget: null,
        isSubmitting: false
    };

    // ==================== 2. TIỆN ÍCH CHỐNG XSS & ĐỊNH DẠNG ====================
    function escapeHtml(val) {
        if (val === null || val === undefined) return '';
        return String(val)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatDateVN(dateStr) {
        if (!dateStr) return '--';
        const parts = String(dateStr).split(' ')[0].split('-');
        if (parts.length === 3) return `${parts[2]}/${parts[1]}/${parts[0]}`;
        return escapeHtml(dateStr);
    }

    function getRoleInfo(maVaiTro) {
        const found = window.wmsData.roles.find(r => r.maVaiTro === maVaiTro);
        return found || { maVaiTro, tenVaiTro: maVaiTro || '--', moTa: '' };
    }

    function getRoleColorClass(maVaiTro) {
        return ROLE_COLOR_MAP[maVaiTro] || 'text-slate-700';
    }

    function getKhoLabel(maKho, tenKho) {
        if (!maKho) return 'Toàn hệ thống';
        if (tenKho) return tenKho;
        const found = window.wmsData.warehouses.find(k => k.maKho === maKho);
        return found ? found.tenKho : maKho;
    }

    function renderAccountStatusDot(trangThai) {
        let dotCls = 'bg-emerald-500';
        if (trangThai === 'Khóa' || trangThai === 'Tạm ngừng đăng nhập') dotCls = 'bg-red-500';
        else if (trangThai === 'Chờ kích hoạt') dotCls = 'bg-amber-500';

        return `
            <span class="inline-flex items-center gap-2 text-xs font-medium text-slate-800 whitespace-nowrap">
                <span class="w-2.5 h-2.5 rounded-full ${dotCls} shrink-0"></span>
                <span>${escapeHtml(trangThai)}</span>
            </span>
        `;
    }

    function notify(message, type = 'success') {
        if (typeof window.showToast === 'function') {
            window.showToast(escapeHtml(message), type);
        }
    }

    // ==================== 3. KHỞI TẠO DROPDOWN ĐỘNG TỪ DB ====================
    function populateDynamicDropdowns() {
        const filterRole = document.getElementById('filterRole');
        const fieldRole  = document.getElementById('fieldMaVaiTro');
        const filterKho  = document.getElementById('filterWarehouse');

        window.wmsData.roles.forEach(vt => {
            const opt1 = document.createElement('option');
            opt1.value = vt.maVaiTro;
            opt1.textContent = vt.tenVaiTro;
            filterRole.appendChild(opt1);

            const opt2 = document.createElement('option');
            opt2.value = vt.maVaiTro;
            opt2.textContent = vt.tenVaiTro;
            fieldRole.appendChild(opt2);
        });

        window.wmsData.warehouses.forEach(kho => {
            const opt = document.createElement('option');
            opt.value = kho.maKho;
            opt.textContent = kho.tenKho;
            filterKho.appendChild(opt);
        });
    }

    // ==================== 4. LỌC & RENDER GIAO DIỆN ====================
    function getFilteredAccounts() {
        const kw        = (document.getElementById('searchAccountInput').value || '').trim().toLowerCase();
        const roleVal   = document.getElementById('filterRole').value;
        const statusVal = state.activeStatus;
        const khoVal    = document.getElementById('filterWarehouse').value;

        return window.wmsData.accounts.filter(tk => {
            const matchRole   = roleVal === 'ALL' || tk.maVaiTro === roleVal;
            const matchStatus = statusVal === 'ALL' || tk.trangThai === statusVal;
            const matchKho    = khoVal === 'ALL' || (khoVal === 'GLOBAL' ? !tk.maKho : tk.maKho === khoVal);
            const matchKw     = !kw ||
                String(tk.maTaiKhoan || '').toLowerCase().includes(kw) ||
                String(tk.tenDangNhap || '').toLowerCase().includes(kw) ||
                String(tk.hoTen || '').toLowerCase().includes(kw) ||
                String(tk.maNV || '').toLowerCase().includes(kw) ||
                String(tk.email || '').toLowerCase().includes(kw);

            return matchRole && matchStatus && matchKho && matchKw;
        });
    }

    function renderStatusFilterTabs() {
        const list = window.wmsData.accounts;
        const tabs = [
            { key: 'ALL',           label: 'Tất cả',        count: list.length },
            { key: 'Hoạt động',     label: 'Hoạt động',     count: list.filter(x => x.trangThai === 'Hoạt động').length },
            { key: 'Chờ kích hoạt', label: 'Chờ kích hoạt', count: list.filter(x => x.trangThai === 'Chờ kích hoạt').length },
            { key: 'Khóa',          label: 'Đang khóa',     count: list.filter(x => x.trangThai === 'Khóa').length }
        ];

        const wrap = document.getElementById('statusFilterTabs');
        wrap.innerHTML = tabs.map(t => {
            const isActive = t.key === state.activeStatus;
            const tabCls   = isActive
                ? 'border-amber-600 text-amber-700 font-semibold'
                : 'border-transparent text-slate-500 hover:text-slate-800 font-medium';
            return `
                <button type="button" data-status="${escapeHtml(t.key)}"
                    class="tk-status-tab py-2.5 border-b-2 text-xs inline-flex items-center gap-1.5 transition cursor-pointer ${tabCls}">
                    <span>${escapeHtml(t.label)}</span>
                    <span class="text-[11px] tabular-nums ${isActive ? 'text-amber-700 font-bold' : 'text-slate-400'}">(${t.count})</span>
                </button>
            `;
        }).join('');

        wrap.querySelectorAll('.tk-status-tab').forEach(btn => {
            btn.addEventListener('click', () => {
                state.activeStatus = btn.getAttribute('data-status');
                state.currentPage = 1;
                renderAll();
            });
        });
    }

    function renderAccountTable() {
        const filtered   = getFilteredAccounts();
        const total      = filtered.length;
        const totalPages = Math.max(1, Math.ceil(total / state.pageSize));
        if (state.currentPage > totalPages) state.currentPage = totalPages;

        const startIdx  = (state.currentPage - 1) * state.pageSize;
        const pageItems = filtered.slice(startIdx, startIdx + state.pageSize);
        const tbody     = document.getElementById('accountTableBody');

        if (pageItems.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="py-10 text-center text-sm text-slate-400">
                        <i class="fa-regular fa-user text-2xl text-slate-300 block mb-2"></i>
                        Không tìm thấy tài khoản người dùng nào phù hợp với điều kiện lọc.
                    </td>
                </tr>
            `;
        } else {
            tbody.innerHTML = pageItems.map(tk => {
                const isSelected = tk.maTaiKhoan === state.selectedMaTK;
                const isLocked   = tk.trangThai === 'Khóa';
                const khoLabel   = getKhoLabel(tk.maKho, tk.tenKho);

                return `
                    <tr data-matk="${escapeHtml(tk.maTaiKhoan)}"
                        class="tk-account-row cursor-pointer transition hover:bg-amber-50/40 ${isSelected ? 'bg-amber-50/40' : ''} ${isLocked ? 'opacity-75' : ''}">
                        <td class="py-4 px-5 font-bold text-slate-900 whitespace-nowrap">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1 h-4 rounded-full ${isSelected ? 'bg-amber-600' : 'bg-transparent'}"></span>
                                <span>${escapeHtml(tk.maTaiKhoan)}</span>
                            </div>
                        </td>
                        <td class="py-4 px-4 whitespace-nowrap">
                            <span class="font-semibold text-slate-900">${escapeHtml(tk.tenDangNhap)}</span>
                        </td>
                        <td class="py-4 px-4 whitespace-nowrap">
                            <div class="font-medium text-slate-900">${escapeHtml(tk.hoTen)}</div>
                            <div class="text-xs text-slate-400 mt-0.5">${escapeHtml(tk.maNV)}</div>
                        </td>
                        <td class="py-4 px-4 whitespace-nowrap">
                            <span class="text-xs font-semibold ${getRoleColorClass(tk.maVaiTro)}">${escapeHtml(tk.tenVaiTro)}</span>
                        </td>
                        <td class="py-4 px-4 whitespace-nowrap">
                            <div class="text-slate-800">${escapeHtml(khoLabel)}</div>
                            ${tk.maKho ? `<div class="text-xs text-slate-400 mt-0.5">${escapeHtml(tk.maKho)}</div>` : ''}
                        </td>
                        <td class="py-4 px-4 text-slate-600 whitespace-nowrap tabular-nums">
                            ${formatDateVN(tk.ngayTao)}
                        </td>
                        <td class="py-4 px-5 whitespace-nowrap">
                            ${renderAccountStatusDot(tk.trangThai)}
                        </td>
                    </tr>
                `;
            }).join('');

            tbody.querySelectorAll('.tk-account-row').forEach(tr => {
                tr.addEventListener('click', () => {
                    state.selectedMaTK = tr.getAttribute('data-matk');
                    renderAll();
                    openAccountDrawer();
                });
            });
        }

        const fromNum = total === 0 ? 0 : startIdx + 1;
        const toNum   = Math.min(startIdx + state.pageSize, total);
        document.getElementById('accountPaginationInfo').textContent =
            total === 0 ? 'Hiển thị 0 tài khoản' : `Hiển thị ${fromNum}–${toNum} trên tổng số ${total} tài khoản`;

        const controls = document.getElementById('accountPaginationControls');
        let html = `
            <button type="button" data-page="${state.currentPage - 1}" ${state.currentPage === 1 ? 'disabled' : ''}
                class="tk-page-btn px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium flex items-center gap-1 ${state.currentPage === 1 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-600 hover:bg-slate-50 cursor-pointer'}">
                <i class="fa-solid fa-chevron-left text-[10px]"></i><span>Trước</span>
            </button>
        `;
        for (let p = 1; p <= totalPages; p++) {
            const cls = p === state.currentPage
                ? 'bg-amber-600 text-white border-amber-600 font-bold'
                : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50 font-medium';
            html += `<button type="button" data-page="${p}" class="tk-page-btn w-8 h-8 rounded-lg border text-xs transition cursor-pointer ${cls}">${p}</button>`;
        }
        html += `
            <button type="button" data-page="${state.currentPage + 1}" ${state.currentPage === totalPages ? 'disabled' : ''}
                class="tk-page-btn px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium flex items-center gap-1 ${state.currentPage === totalPages ? 'text-slate-300 cursor-not-allowed' : 'text-slate-600 hover:bg-slate-50 cursor-pointer'}">
                <span>Sau</span><i class="fa-solid fa-chevron-right text-[10px]"></i>
            </button>
        `;
        controls.innerHTML = html;

        controls.querySelectorAll('.tk-page-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                if (btn.disabled) return;
                const p = Number(btn.getAttribute('data-page'));
                if (!Number.isNaN(p)) {
                    state.currentPage = p;
                    renderAccountTable();
                }
            });
        });
    }

    function openAccountDrawer() {
        const backdrop = document.getElementById('tkDetailDrawerBackdrop');
        const drawer = document.getElementById('tkDetailDrawer');
        if (backdrop) backdrop.classList.remove('hidden');
        if (drawer) drawer.classList.remove('translate-x-full');
    }

    function closeAccountDrawer() {
        const backdrop = document.getElementById('tkDetailDrawerBackdrop');
        const drawer = document.getElementById('tkDetailDrawer');
        if (drawer) drawer.classList.add('translate-x-full');
        if (backdrop) backdrop.classList.add('hidden');
    }

    function renderDetailSection() {
        const section = document.getElementById('accountDetailSection');
        const footer  = document.getElementById('tkDrawerFooter');
        const titleEl = document.getElementById('tkDrawerTitle');
        const subEl   = document.getElementById('tkDrawerSubtitle');
        const tk = window.wmsData.accounts.find(x => x.maTaiKhoan === state.selectedMaTK) || window.wmsData.accounts[0];
        if (!tk) {
            if (titleEl) titleEl.textContent = 'Chi tiết tài khoản';
            if (subEl) subEl.textContent = '--';
            section.innerHTML = `
                <div class="bg-white rounded-xl border border-slate-200 p-8 text-center text-sm text-slate-400">
                    Chưa có dữ liệu tài khoản để hiển thị chi tiết.
                </div>
            `;
            if (footer) footer.innerHTML = '';
            return;
        }

        if (titleEl) titleEl.textContent = tk.hoTen || tk.tenDangNhap;
        if (subEl) subEl.textContent = `Tài khoản: @${tk.tenDangNhap}`;

        const roleInfo    = getRoleInfo(tk.maVaiTro);
        const isActive    = tk.trangThai === 'Hoạt động';
        const isSelfAdmin = window.wmsData.currentAdminMaTK !== '' && tk.maTaiKhoan === window.wmsData.currentAdminMaTK;
        const khoLabel    = tk.maKho ? `${getKhoLabel(tk.maKho, tk.tenKho)} (${tk.maKho})` : 'Toàn nhà máy';

        const accessBadgeText = isActive
            ? 'Hoạt động (Cho phép đăng nhập)'
            : (tk.trangThai === 'Chờ kích hoạt' ? 'Chờ kích hoạt' : 'Đang khóa (Ngừng đăng nhập)');
        const accessDotCls = isActive ? 'bg-emerald-500' : (tk.trangThai === 'Chờ kích hoạt' ? 'bg-amber-500' : 'bg-red-500');

        section.innerHTML = `
            <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3.5 gap-2">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-id-card text-amber-600 text-sm"></i>
                        <h4 class="text-sm font-bold text-slate-900">Thông Tin Tài Khoản &amp; Nhân Sự</h4>
                    </div>
                    <span class="inline-flex items-center gap-2 text-xs font-medium text-slate-800">
                        <span class="w-2.5 h-2.5 rounded-full ${accessDotCls} shrink-0"></span>
                        <span>${escapeHtml(accessBadgeText)}</span>
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-3 text-sm">
                    <div class="border-b border-slate-100 pb-2.5">
                        <span class="text-xs font-medium text-slate-600 block">Họ và tên nhân viên</span>
                        <span class="text-sm font-bold text-slate-900 mt-1 block">${escapeHtml(tk.hoTen)}</span>
                    </div>
                    <div class="border-b border-slate-100 pb-2.5">
                        <span class="text-xs font-medium text-slate-600 block">Mã nhân viên</span>
                        <span class="text-sm font-medium text-slate-800 mt-1 block">${escapeHtml(tk.maNV)}</span>
                    </div>
                    <div class="border-b border-slate-100 pb-2.5">
                        <span class="text-xs font-medium text-slate-600 block">Tên đăng nhập</span>
                        <span class="text-sm font-bold text-slate-900 mt-1 inline-flex items-center gap-1.5">
                            <span>${escapeHtml(tk.tenDangNhap)}</span>
                            <i class="fa-solid fa-lock text-slate-400 text-xs" title="Tên đăng nhập cố định"></i>
                        </span>
                    </div>
                    <div class="border-b border-slate-100 pb-2.5">
                        <span class="text-xs font-medium text-slate-600 block">Mã tài khoản</span>
                        <span class="text-sm font-medium text-slate-800 mt-1 block">${escapeHtml(tk.maTaiKhoan)}</span>
                    </div>
                    <div class="border-b border-slate-100 pb-2.5">
                        <span class="text-xs font-medium text-slate-600 block">Số điện thoại</span>
                        <span class="text-sm font-medium text-slate-800 mt-1 block tabular-nums">${escapeHtml(tk.soDienThoai || '--')}</span>
                    </div>
                    <div class="border-b border-slate-100 pb-2.5">
                        <span class="text-xs font-medium text-slate-600 block">Email công việc</span>
                        <span class="text-sm font-medium text-slate-800 mt-1 block break-all">${escapeHtml(tk.email || '--')}</span>
                    </div>
                    <div class="pt-0.5">
                        <span class="text-xs font-medium text-slate-600 block">Ngày cấp tài khoản</span>
                        <span class="text-sm font-medium text-slate-800 mt-1 block tabular-nums">${formatDateVN(tk.ngayTao)}</span>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200/90 p-5 shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3.5 gap-2">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-user-shield text-amber-600 text-sm"></i>
                        <h4 class="text-sm font-bold text-slate-900">Vai Trò &amp; Phạm Vi Công Tác</h4>
                    </div>
                </div>

                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70 space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-medium text-slate-600">Vai trò đảm nhiệm</span>
                        <span class="text-sm font-bold ${getRoleColorClass(tk.maVaiTro)}">${escapeHtml(tk.tenVaiTro)}</span>
                    </div>
                    <p class="text-sm text-slate-900 leading-relaxed">
                        ${escapeHtml(tk.moTaVaiTro || roleInfo.moTa || '')}
                    </p>
                </div>

                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70 flex items-center justify-between gap-3">
                    <span class="text-xs font-medium text-slate-600">Phạm vi kho công tác</span>
                    <strong class="text-sm text-slate-900 text-right">${escapeHtml(khoLabel)}</strong>
                </div>

                <div class="text-xs flex items-center justify-end pt-1">
                    <a href="index.php?page=vVaiTro&amp;maVaiTro=${encodeURIComponent(tk.maVaiTro)}"
                        class="text-amber-700 hover:text-amber-800 font-semibold inline-flex items-center gap-1.5 transition">
                        <span>Xem chi tiết ma trận quyền</span>
                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </a>
                </div>
            </div>
        `;

        if (footer) {
            footer.innerHTML = `
                <button type="button" id="btnDetailEdit"
                    class="px-4 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold flex items-center gap-1.5 transition cursor-pointer">
                    <i class="fa-regular fa-pen-to-square"></i>
                    <span>Chỉnh sửa thông tin</span>
                </button>
                ${isActive ? `
                    <button type="button" id="btnDetailToggleLock" data-next="Khóa"
                        ${isSelfAdmin ? 'disabled title="Không thể tự khóa tài khoản đang đăng nhập"' : ''}
                        class="px-4 py-2 rounded-lg text-xs font-semibold flex items-center gap-1.5 shadow-sm transition ${isSelfAdmin ? 'bg-slate-200 text-slate-400 cursor-not-allowed' : 'bg-amber-600 hover:bg-amber-700 text-white cursor-pointer'}">
                        <i class="fa-solid fa-ban"></i>
                        <span>Khóa tài khoản</span>
                    </button>
                ` : `
                    <button type="button" id="btnDetailToggleLock" data-next="Hoạt động"
                        class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold flex items-center gap-1.5 shadow-sm transition cursor-pointer">
                        <i class="fa-solid fa-lock-open"></i>
                        <span>${tk.trangThai === 'Chờ kích hoạt' ? 'Kích hoạt tài khoản' : 'Mở khóa tài khoản'}</span>
                    </button>
                `}
            `;
        }

        document.getElementById('btnDetailEdit')?.addEventListener('click', () => openEditModal(tk.maTaiKhoan));
        const toggleBtn = document.getElementById('btnDetailToggleLock');
        if (toggleBtn && !toggleBtn.disabled) {
            toggleBtn.addEventListener('click', () => openLockModal(tk.maTaiKhoan, toggleBtn.getAttribute('data-next')));
        }
    }

    function renderAll() {
        renderStatusFilterTabs();
        renderAccountTable();
        renderDetailSection();
    }

    // ==================== 5. MODAL THÊM / SỬA & GỌI AJAX ====================
    function clearFormErrors() {
        document.getElementById('formErrorBox').classList.add('hidden');
        [
            'fieldTenDangNhap', 'fieldMaNV', 'fieldMaVaiTro',
            'fieldTrangThai', 'fieldMatKhau', 'fieldXacNhanMatKhau'
        ].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.classList.remove('border-red-500', 'bg-red-50/40');
        });
    }

    function showFormError(msg, fieldIds = []) {
        document.getElementById('formErrorMessage').textContent = msg;
        document.getElementById('formErrorBox').classList.remove('hidden');
        fieldIds.forEach(id => {
            const el = document.getElementById(id);
            if (el) el.classList.add('border-red-500', 'bg-red-50/40');
        });
    }

    function updateStaffContactPreview() {
        const maNV      = document.getElementById('fieldMaNV').value;
        const previewEl = document.getElementById('staffContactPreview');
        const fieldRole = document.getElementById('fieldMaVaiTro');

        if (!maNV) {
            previewEl.classList.add('hidden');
            previewEl.textContent = '';
            return;
        }

        if (state.editingMaTK === null) {
            const nv = window.wmsData.unassignedEmployees.find(x => x.maNV === maNV);
            if (nv) {
                const roleExists = window.wmsData.roles.some(r => r.maVaiTro === nv.vaiTro);
                if (nv.vaiTro && roleExists) {
                    fieldRole.value = nv.vaiTro;
                }
                previewEl.textContent = `SĐT: ${nv.soDienThoai || '--'} • Email: ${nv.email || '--'} • Kho: ${getKhoLabel(nv.maKho, nv.tenKho)}`;
                previewEl.classList.remove('hidden');
            }
        } else {
            const tk = window.wmsData.accounts.find(x => x.maTaiKhoan === state.editingMaTK);
            if (tk) {
                previewEl.textContent = `SĐT: ${tk.soDienThoai || '--'} • Email: ${tk.email || '--'} • Kho: ${getKhoLabel(tk.maKho, tk.tenKho)}`;
                previewEl.classList.remove('hidden');
            }
        }
    }

    function openCreateModal() {
        const unassigned = window.wmsData.unassignedEmployees;
        if (unassigned.length === 0) {
            notify('Hiện tại tất cả nhân viên từ bộ phận Nhân sự đều đã được cấp tài khoản.', 'info');
            return;
        }

        state.editingMaTK = null;
        clearFormErrors();

        document.getElementById('modalIcon').className = 'fa-solid fa-user-plus text-sm';
        document.getElementById('modalTitle').textContent = 'Thêm tài khoản mới';
        document.getElementById('modalSubtitle').textContent = 'Tạo tài khoản đăng nhập và phân công vai trò làm việc cho nhân viên';
        document.getElementById('btnSubmitAccountLabel').textContent = 'Xác nhận lưu tài khoản';

        document.getElementById('maTaiKhoanFieldGroup').classList.add('hidden');
        document.getElementById('usernameFieldGroup').classList.add('sm:col-span-2');
        document.getElementById('fieldMaTK').value = '';

        const fieldUsername = document.getElementById('fieldTenDangNhap');
        fieldUsername.value = '';
        fieldUsername.disabled = false;
        fieldUsername.classList.remove('bg-slate-100', 'text-slate-500', 'cursor-not-allowed');
        document.getElementById('usernameLockBadge').classList.add('hidden');

        const fieldNV = document.getElementById('fieldMaNV');
        fieldNV.disabled = false;
        fieldNV.classList.remove('bg-slate-100', 'text-slate-500', 'cursor-not-allowed');
        fieldNV.innerHTML = `<option value="">-- Chọn nhân viên chưa có tài khoản --</option>` +
            unassigned.map(nv =>
                `<option value="${escapeHtml(nv.maNV)}">${escapeHtml(nv.maNV)} — ${escapeHtml(nv.hoTen)} (${escapeHtml(getKhoLabel(nv.maKho, nv.tenKho))})</option>`
            ).join('');
        document.getElementById('staffLockBadge').classList.add('hidden');

        const defaultRole = window.wmsData.roles.some(r => r.maVaiTro === 'VT03')
            ? 'VT03'
            : (window.wmsData.roles[0]?.maVaiTro || '');
        document.getElementById('fieldMaVaiTro').value = defaultRole;
        document.getElementById('fieldTrangThai').value = 'Hoạt động';

        updateStaffContactPreview();

        document.getElementById('passwordFieldLabel').textContent = 'Mật khẩu';
        document.getElementById('passwordRequiredStar').classList.remove('hidden');
        document.getElementById('confirmPassLabel').textContent = 'Nhập lại mật khẩu';
        document.getElementById('confirmPassStar').classList.remove('hidden');
        document.getElementById('fieldMatKhau').value = '';
        document.getElementById('fieldMatKhau').placeholder = 'Tối thiểu 6 ký tự...';
        document.getElementById('fieldXacNhanMatKhau').value = '';

        document.getElementById('accountFormModal').classList.remove('hidden');
    }

    function openEditModal(maTK) {
        const tk = window.wmsData.accounts.find(x => x.maTaiKhoan === maTK);
        if (!tk) return;

        state.editingMaTK = maTK;
        clearFormErrors();

        document.getElementById('modalIcon').className = 'fa-solid fa-user-pen text-sm';
        document.getElementById('modalTitle').textContent = `Chỉnh sửa tài khoản (${tk.maTaiKhoan})`;
        document.getElementById('modalSubtitle').textContent = 'Cập nhật vai trò, trạng thái sử dụng hoặc đặt lại mật khẩu đăng nhập';
        document.getElementById('btnSubmitAccountLabel').textContent = 'Xác nhận cập nhật';

        document.getElementById('maTaiKhoanFieldGroup').classList.remove('hidden');
        document.getElementById('usernameFieldGroup').classList.remove('sm:col-span-2');
        document.getElementById('fieldMaTK').value = tk.maTaiKhoan;

        const fieldUsername = document.getElementById('fieldTenDangNhap');
        fieldUsername.value = tk.tenDangNhap;
        fieldUsername.disabled = true;
        fieldUsername.classList.add('bg-slate-100', 'text-slate-500', 'cursor-not-allowed');
        document.getElementById('usernameLockBadge').classList.remove('hidden');

        const fieldNV = document.getElementById('fieldMaNV');
        fieldNV.innerHTML = `<option value="${escapeHtml(tk.maNV)}" selected>${escapeHtml(tk.maNV)} — ${escapeHtml(tk.hoTen)}</option>`;
        fieldNV.disabled = true;
        fieldNV.classList.add('bg-slate-100', 'text-slate-500', 'cursor-not-allowed');
        document.getElementById('staffLockBadge').classList.remove('hidden');
        updateStaffContactPreview();

        document.getElementById('fieldMaVaiTro').value = tk.maVaiTro;
        document.getElementById('fieldTrangThai').value = tk.trangThai;

        document.getElementById('passwordFieldLabel').textContent = 'Mật khẩu mới (Tùy chọn)';
        document.getElementById('passwordRequiredStar').classList.add('hidden');
        document.getElementById('confirmPassLabel').textContent = 'Nhập lại mật khẩu mới';
        document.getElementById('confirmPassStar').classList.add('hidden');
        document.getElementById('fieldMatKhau').value = '';
        document.getElementById('fieldMatKhau').placeholder = 'Để trống nếu không đổi mật khẩu...';
        document.getElementById('fieldXacNhanMatKhau').value = '';

        document.getElementById('accountFormModal').classList.remove('hidden');
    }

    function closeAccountFormModal() {
        document.getElementById('accountFormModal').classList.add('hidden');
    }

    async function handleAccountFormSubmit(e) {
        e.preventDefault();
        if (state.isSubmitting) return;
        clearFormErrors();

        const isCreate       = state.editingMaTK === null;
        const tenDangNhap    = document.getElementById('fieldTenDangNhap').value.trim();
        const maNV           = document.getElementById('fieldMaNV').value;
        const maVaiTro       = document.getElementById('fieldMaVaiTro').value;
        const trangThai      = document.getElementById('fieldTrangThai').value;
        const matKhau        = document.getElementById('fieldMatKhau').value;
        const xacNhanMatKhau = document.getElementById('fieldXacNhanMatKhau').value;

        if (isCreate) {
            const missing = [];
            if (!tenDangNhap) missing.push('fieldTenDangNhap');
            if (!maNV) missing.push('fieldMaNV');
            if (!maVaiTro) missing.push('fieldMaVaiTro');
            if (!matKhau) missing.push('fieldMatKhau');
            if (!xacNhanMatKhau) missing.push('fieldXacNhanMatKhau');

            if (missing.length > 0) {
                showFormError('Vui lòng điền đầy đủ các thông tin bắt buộc (*).', missing);
                return;
            }
            if (!/^[a-zA-Z0-9_.-]{3,50}$/.test(tenDangNhap)) {
                showFormError('Tên đăng nhập phải từ 3–50 ký tự, không chứa dấu tiếng Việt hoặc khoảng trắng.', ['fieldTenDangNhap']);
                return;
            }
            if (matKhau.length < 6) {
                showFormError('Mật khẩu phải có tối thiểu 6 ký tự.', ['fieldMatKhau']);
                return;
            }
            if (matKhau !== xacNhanMatKhau) {
                showFormError('Mật khẩu xác nhận không khớp. Vui lòng kiểm tra lại.', ['fieldMatKhau', 'fieldXacNhanMatKhau']);
                return;
            }
        } else {
            if (state.editingMaTK === window.wmsData.currentAdminMaTK && trangThai !== 'Hoạt động') {
                showFormError('Không thể tự khóa hoặc vô hiệu hóa tài khoản Quản trị viên đang đăng nhập phiên hiện tại.', ['fieldTrangThai']);
                return;
            }
            if (state.editingMaTK === window.wmsData.currentAdminMaTK && maVaiTro !== 'VT01') {
                showFormError('Không thể tự thay đổi vai trò Quản trị viên của tài khoản đang đăng nhập phiên hiện tại.', ['fieldMaVaiTro']);
                return;
            }
            if (matKhau !== '' || xacNhanMatKhau !== '') {
                if (matKhau.length < 6) {
                    showFormError('Mật khẩu mới phải có tối thiểu 6 ký tự.', ['fieldMatKhau']);
                    return;
                }
                if (matKhau !== xacNhanMatKhau) {
                    showFormError('Mật khẩu mới nhập lại không khớp.', ['fieldMatKhau', 'fieldXacNhanMatKhau']);
                    return;
                }
            }
        }

        const okConfirm = await wmsConfirm(
            isCreate
                ? `Bạn có chắc chắn muốn tạo mới tài khoản "${tenDangNhap}" không?`
                : `Bạn có chắc chắn muốn lưu các thay đổi cho tài khoản ${state.editingMaTK} không?`,
            isCreate ? 'Xác nhận tạo tài khoản' : 'Xác nhận cập nhật tài khoản',
            { okText: isCreate ? 'Xác nhận tạo' : 'Xác nhận cập nhật', variant: 'amber' }
        );
        if (!okConfirm) return;

        state.isSubmitting = true;
        const btnSubmit = document.getElementById('btnSubmitAccount');
        const labelEl   = document.getElementById('btnSubmitAccountLabel');
        const oldLabel  = labelEl.textContent;
        btnSubmit.disabled = true;
        labelEl.textContent = 'Đang lưu...';

        try {
            const formData = new FormData();
            formData.append('csrf_token', window.csrfToken || '');
            formData.append('maVaiTro', maVaiTro);
            formData.append('trangThai', trangThai);
            formData.append('matKhau', matKhau);
            formData.append('xacNhanMatKhau', xacNhanMatKhau);

            let url = 'index.php?page=vTaiKhoan&action=create';
            if (isCreate) {
                formData.append('tenDangNhap', tenDangNhap);
                formData.append('maNV', maNV);
            } else {
                url = 'index.php?page=vTaiKhoan&action=update';
                formData.append('maTaiKhoan', state.editingMaTK);
            }

            const resp = await fetch(url, { method: 'POST', body: formData });
            const data = await resp.json();

            if (!data.success) {
                showFormError(data.message || 'Không thể lưu thông tin tài khoản.');
                notify(data.message || 'Thao tác thất bại.', 'error');
                return;
            }

            if (isCreate && data.account) {
                window.wmsData.accounts.unshift(data.account);
                if (Array.isArray(data.unassignedEmployees)) {
                    window.wmsData.unassignedEmployees = data.unassignedEmployees;
                }
                if (data.nextMaTK) {
                    window.wmsData.nextMaTK = data.nextMaTK;
                }
                state.selectedMaTK = data.account.maTaiKhoan;
                state.activeStatus = 'ALL';
                state.currentPage = 1;
            } else if (!isCreate && data.account) {
                const idx = window.wmsData.accounts.findIndex(x => x.maTaiKhoan === data.account.maTaiKhoan);
                if (idx !== -1) window.wmsData.accounts[idx] = data.account;
            }

            closeAccountFormModal();
            renderAll();
            notify(data.message || 'Thao tác thành công!', 'success');
        } catch (err) {
            showFormError('Lỗi kết nối máy chủ: ' + (err.message || err));
            notify('Lỗi kết nối máy chủ.', 'error');
        } finally {
            state.isSubmitting = false;
            btnSubmit.disabled = false;
            labelEl.textContent = oldLabel;
        }
    }

    // ==================== 6. MODAL KHÓA / MỞ KHÓA & GỌI AJAX ====================
    function openLockModal(maTK, nextStatus) {
        const tk = window.wmsData.accounts.find(x => x.maTaiKhoan === maTK);
        if (!tk) return;

        if (maTK === window.wmsData.currentAdminMaTK && nextStatus === 'Khóa') {
            notify('Không thể tự khóa tài khoản Quản trị viên đang đăng nhập hệ thống!', 'error');
            return;
        }

        state.pendingLockTarget = { maTaiKhoan: maTK, nextStatus };
        const iconWrap   = document.getElementById('lockModalIconWrap');
        const iconEl     = document.getElementById('lockModalIcon');
        const titleEl    = document.getElementById('lockModalTitle');
        const descEl     = document.getElementById('lockModalDesc');
        const btnConfirm = document.getElementById('btnConfirmLockAction');

        if (nextStatus === 'Khóa') {
            iconWrap.className = 'w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0';
            iconEl.className = 'fa-solid fa-user-lock text-base';
            titleEl.textContent = 'Xác nhận khóa tài khoản';
            descEl.innerHTML = `Bạn có chắc chắn muốn khóa tài khoản <strong>${escapeHtml(tk.tenDangNhap)}</strong> (${escapeHtml(tk.hoTen)})? Người dùng sẽ bị từ chối đăng nhập cho đến khi được mở khóa lại.`;
            btnConfirm.className = 'px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold cursor-pointer';
            btnConfirm.textContent = 'Xác nhận khóa';
        } else {
            iconWrap.className = 'w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0';
            iconEl.className = 'fa-solid fa-lock-open text-base';
            titleEl.textContent = tk.trangThai === 'Chờ kích hoạt' ? 'Xác nhận kích hoạt tài khoản' : 'Xác nhận mở khóa tài khoản';
            descEl.innerHTML = `Chuyển trạng thái tài khoản <strong>${escapeHtml(tk.tenDangNhap)}</strong> (${escapeHtml(tk.hoTen)}) sang <strong>Hoạt động</strong>?`;
            btnConfirm.className = 'px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold cursor-pointer';
            btnConfirm.textContent = 'Xác nhận kích hoạt';
        }

        document.getElementById('lockConfirmModal').classList.remove('hidden');
    }

    function closeLockModal() {
        state.pendingLockTarget = null;
        document.getElementById('lockConfirmModal').classList.add('hidden');
    }

    async function handleConfirmToggleLock() {
        if (state.isSubmitting || !state.pendingLockTarget) return;

        state.isSubmitting = true;
        const btnConfirm = document.getElementById('btnConfirmLockAction');
        btnConfirm.disabled = true;

        try {
            const formData = new FormData();
            formData.append('csrf_token', window.csrfToken || '');
            formData.append('maTaiKhoan', state.pendingLockTarget.maTaiKhoan);
            formData.append('trangThai', state.pendingLockTarget.nextStatus);

            const resp = await fetch('index.php?page=vTaiKhoan&action=toggle_lock', {
                method: 'POST',
                body: formData
            });
            const data = await resp.json();

            if (!data.success) {
                notify(data.message || 'Không thể cập nhật trạng thái tài khoản.', 'error');
                return;
            }

            if (data.account) {
                const idx = window.wmsData.accounts.findIndex(x => x.maTaiKhoan === data.account.maTaiKhoan);
                if (idx !== -1) window.wmsData.accounts[idx] = data.account;
            }

            closeLockModal();
            renderAll();
            notify(data.message || 'Cập nhật trạng thái thành công!', 'success');
        } catch (err) {
            notify('Lỗi kết nối máy chủ: ' + (err.message || err), 'error');
        } finally {
            state.isSubmitting = false;
            btnConfirm.disabled = false;
        }
    }

    // ==================== 7. GẮN SỰ KIỆN & KHỞI CHẠY ====================
    document.getElementById('btnOpenCreateAccount').addEventListener('click', openCreateModal);
    document.getElementById('btnCloseAccountModalTop').addEventListener('click', closeAccountFormModal);
    document.getElementById('btnCloseAccountModalCancel').addEventListener('click', closeAccountFormModal);
    document.getElementById('btnCancelLockAction').addEventListener('click', closeLockModal);
    document.getElementById('btnConfirmLockAction').addEventListener('click', handleConfirmToggleLock);
    document.getElementById('accountForm').addEventListener('submit', handleAccountFormSubmit);
    document.getElementById('fieldMaNV').addEventListener('change', updateStaffContactPreview);
    document.getElementById('fieldMaVaiTro').addEventListener('change', clearFormErrors);

    function updateTkFilterBadge() {
        const btn   = document.getElementById('btnToggleTkFilter');
        const label = document.getElementById('btnToggleTkFilterLabel');
        if (!btn || !label) return;
        const r = document.getElementById('filterRole')?.value || 'ALL';
        const w = document.getElementById('filterWarehouse')?.value || 'ALL';
        const count = (r !== 'ALL' ? 1 : 0) + (w !== 'ALL' ? 1 : 0);
        if (count > 0) {
            label.textContent = `Bộ lọc (${count})`;
            btn.className = 'px-3.5 py-2 text-xs font-semibold border border-amber-500 rounded-lg bg-amber-50 text-amber-800 inline-flex items-center gap-2 transition cursor-pointer whitespace-nowrap';
        } else {
            label.textContent = 'Bộ lọc';
            btn.className = 'px-3.5 py-2 text-xs font-semibold border border-slate-200 rounded-lg bg-white hover:bg-slate-50 text-slate-700 inline-flex items-center gap-2 transition cursor-pointer whitespace-nowrap';
        }
    }

    ['filterRole', 'filterWarehouse'].forEach(id => {
        document.getElementById(id).addEventListener('change', () => {
            state.currentPage = 1;
            updateTkFilterBadge();
            renderAll();
        });
    });

    document.getElementById('btnToggleTkFilter')?.addEventListener('click', (e) => {
        e.stopPropagation();
        document.getElementById('tkFilterPopover')?.classList.toggle('hidden');
    });

    document.getElementById('btnResetTkFilter')?.addEventListener('click', () => {
        const fr = document.getElementById('filterRole');
        const fw = document.getElementById('filterWarehouse');
        if (fr) fr.value = 'ALL';
        if (fw) fw.value = 'ALL';
        state.currentPage = 1;
        updateTkFilterBadge();
        renderAll();
    });

    document.addEventListener('click', (e) => {
        const wrapper = document.getElementById('tkFilterWrapper');
        const popover = document.getElementById('tkFilterPopover');
        if (popover && !popover.classList.contains('hidden') && wrapper && !wrapper.contains(e.target)) {
            popover.classList.add('hidden');
        }
    });

    document.getElementById('searchAccountInput').addEventListener('input', () => {
        state.currentPage = 1;
        renderAll();
    });

    document.querySelectorAll('.tk-toggle-pass').forEach(btn => {
        btn.addEventListener('click', () => {
            const input = document.getElementById(btn.getAttribute('data-toggle-pass'));
            const icon  = document.getElementById(btn.getAttribute('data-eye'));
            if (!input || !icon) return;
            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'fa-regular fa-eye-slash text-sm';
            } else {
                input.type = 'password';
                icon.className = 'fa-regular fa-eye text-sm';
            }
        });
    });

    document.getElementById('btnCloseAccountDrawer')?.addEventListener('click', closeAccountDrawer);
    document.getElementById('tkDetailDrawerBackdrop')?.addEventListener('click', closeAccountDrawer);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const formModal = document.getElementById('accountFormModal');
            const lockModal = document.getElementById('accountLockModal');
            if ((formModal && !formModal.classList.contains('hidden')) || (lockModal && !lockModal.classList.contains('hidden'))) {
                return;
            }
            closeAccountDrawer();
        }
    });

    populateDynamicDropdowns();
    renderAll();
})();
</script>
