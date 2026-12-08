/**
 * BiscuitWMS - Modal Hồ sơ cá nhân & Đổi mật khẩu
 * Kết nối 100% MySQL thật qua ?page=profile (cHoSo)
 */
(function () {
    'use strict';

    const ENDPOINT = 'index.php?page=profile';
    let modalEl = null;
    let activeTab = 'info';
    let isSubmitting = false;
    let profileLoaded = false;

    function formatFetchError(err) {
        const msg = (err && err.message) ? String(err.message) : '';
        if (!msg || /failed to fetch|networkerror|load failed|aborted/i.test(msg)) {
            return 'Không thể kết nối tới máy chủ. Vui lòng kiểm tra kết nối mạng hoặc dịch vụ web rồi thử lại.';
        }
        return msg;
    }

    async function parseJsonResponse(res) {
        const text = await res.text();
        try {
            return JSON.parse(text);
        } catch (e) {
            throw new Error('Phản hồi máy chủ không hợp lệ (phiên đăng nhập có thể đã hết hạn). Vui lòng tải lại trang.');
        }
    }

    function getInitials(fullName) {
        const clean = String(fullName || '').trim();
        if (!clean) return 'NV';
        return Array.from(clean).slice(0, 2).join('').toUpperCase();
    }

    function showProfileToast(message, type) {
        const isError = type === 'error';
        let container = document.getElementById('wmsProfileToastContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'wmsProfileToastContainer';
            container.className = 'fixed top-5 right-3 left-3 sm:left-auto sm:right-5 z-[90] flex flex-col gap-2 pointer-events-none sm:max-w-sm';
            document.body.appendChild(container);
        }

        const toast = document.createElement('div');
        toast.className = isError
            ? 'pointer-events-auto flex items-center gap-2.5 px-4 py-3 rounded-xl bg-rose-600 text-white text-sm font-medium shadow-lg border border-rose-500/40 transition-all duration-200'
            : 'pointer-events-auto flex items-center gap-2.5 px-4 py-3 rounded-xl bg-emerald-600 text-white text-sm font-medium shadow-lg border border-emerald-500/40 transition-all duration-200';

        const icon = document.createElement('i');
        icon.className = isError ? 'fa-solid fa-circle-exclamation text-sm' : 'fa-solid fa-circle-check text-sm';

        const text = document.createElement('span');
        text.textContent = message;

        toast.appendChild(icon);
        toast.appendChild(text);
        container.appendChild(toast);

        setTimeout(function () {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(-4px)';
            setTimeout(function () {
                toast.remove();
            }, 220);
        }, 3200);
    }

    function buildModal() {
        const wrapper = document.createElement('div');
        wrapper.id = 'wmsProfileModal';
        wrapper.setAttribute('role', 'dialog');
        wrapper.setAttribute('aria-modal', 'true');
        wrapper.setAttribute('aria-labelledby', 'wmsProfileTitle');
        wrapper.className = 'hidden fixed inset-0 z-[70] flex items-center justify-center p-3 sm:p-4 bg-stone-950/50 backdrop-blur-[1px]';

        wrapper.innerHTML = `
            <div id="wmsProfileDialog" class="w-[calc(100vw-1.5rem)] sm:w-full max-w-lg max-h-[90vh] flex flex-col bg-white rounded-2xl shadow-2xl border border-stone-200/90 overflow-hidden view-transition-in">
                <!-- Header tinh gọn tone nâu đen BiscuitWMS -->
                <div class="px-4 sm:px-6 pt-4 sm:pt-5 pb-3.5 sm:pb-4 flex items-start justify-between gap-3 sm:gap-4 bg-[#28150c] border-b border-[#422415] shrink-0">
                    <div class="flex items-center gap-3.5 min-w-0">
                        <div id="wmsProfileAvatar" class="w-11 h-11 rounded-full bg-amber-600 text-white flex items-center justify-center text-sm font-bold shrink-0 tracking-wide shadow-inner">
                            --
                        </div>
                        <div class="min-w-0">
                            <h2 id="wmsProfileTitle" class="text-base font-bold text-white truncate">Đang tải hồ sơ...</h2>
                            <p id="wmsProfileSubtitle" class="text-xs text-amber-300/90 mt-0.5 truncate">Đang kết nối dữ liệu nhân viên...</p>
                        </div>
                    </div>
                    <button id="wmsProfileCloseBtn" type="button" aria-label="Đóng"
                        class="w-8 h-8 rounded-lg flex items-center justify-center text-amber-200/70 hover:text-white hover:bg-[#3d2113] transition cursor-pointer focus:outline-none shrink-0">
                        <i class="fa-solid fa-xmark text-base"></i>
                    </button>
                </div>

                <!-- 2 Tab gạch chân cam -->
                <div class="px-4 sm:px-6 border-b border-stone-200 flex items-center gap-5 sm:gap-6 bg-stone-50/60 shrink-0 overflow-x-auto">
                    <button type="button" data-profile-tab="info"
                        class="py-3 text-sm font-semibold border-b-2 border-amber-600 text-amber-700 transition cursor-pointer focus:outline-none">
                        Thông tin cá nhân
                    </button>
                    <button type="button" data-profile-tab="password"
                        class="py-3 text-sm font-medium border-b-2 border-transparent text-stone-500 hover:text-stone-800 transition cursor-pointer focus:outline-none">
                        Đổi mật khẩu
                    </button>
                </div>

                <!-- Trạng thái tải / lỗi chung -->
                <div id="wmsProfileLoading" class="px-6 py-10 text-center text-sm text-stone-500 hidden">
                    <i class="fa-solid fa-spinner fa-spin text-amber-600 mr-2"></i>Đang tải thông tin hồ sơ...
                </div>
                <div id="wmsProfileLoadError" class="mx-6 mt-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700 hidden"></div>

                <!-- Tab 1: Thông tin cá nhân -->
                <form id="wmsProfileInfoForm" class="px-4 sm:px-6 py-4 sm:py-5 space-y-4 sm:space-y-5 overflow-y-auto flex-1" novalidate>
                    <!-- Thông tin định danh (Read-only, trình bày tinh tế không lạm dụng badge) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-3 pb-4 border-b border-stone-100">
                        <div>
                            <div class="text-xs font-medium text-stone-400 uppercase tracking-wider">Mã nhân viên</div>
                            <div id="pfReadMaNV" class="mt-0.5 font-mono text-sm font-semibold text-stone-800">—</div>
                        </div>
                        <div>
                            <div class="text-xs font-medium text-stone-400 uppercase tracking-wider">Tên đăng nhập</div>
                            <div id="pfReadTenDangNhap" class="mt-0.5 font-mono text-sm font-medium text-stone-800">—</div>
                        </div>
                        <div>
                            <div class="text-xs font-medium text-stone-400 uppercase tracking-wider">Vai trò</div>
                            <div id="pfReadVaiTro" class="mt-0.5 text-sm font-medium text-stone-800">—</div>
                        </div>
                        <div>
                            <div class="text-xs font-medium text-stone-400 uppercase tracking-wider">Kho phụ trách</div>
                            <div id="pfReadKho" class="mt-0.5 text-sm font-medium text-stone-800">—</div>
                        </div>
                    </div>

                    <!-- Các trường cho phép chỉnh sửa -->
                    <div class="space-y-3.5">
                        <div>
                            <label for="pfHoTen" class="block text-xs font-semibold text-stone-700 mb-1">
                                Họ và tên <span class="text-rose-500">*</span>
                            </label>
                            <input id="pfHoTen" name="hoTen" type="text" maxlength="100" required
                                class="w-full px-3.5 py-2 text-sm rounded-lg border border-stone-300 bg-white text-stone-900 focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-500/15 transition"
                                placeholder="Nhập họ và tên">
                            <p id="pfErrHoTen" class="mt-1 text-xs text-rose-600 hidden"></p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                            <div>
                                <label for="pfSoDienThoai" class="block text-xs font-semibold text-stone-700 mb-1">
                                    Số điện thoại <span class="text-rose-500">*</span>
                                </label>
                                <input id="pfSoDienThoai" name="soDienThoai" type="tel" maxlength="15" required
                                    class="w-full px-3.5 py-2 text-sm rounded-lg border border-stone-300 bg-white text-stone-900 focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-500/15 transition"
                                    placeholder="0901234567">
                                <p id="pfErrSoDienThoai" class="mt-1 text-xs text-rose-600 hidden"></p>
                            </div>

                            <div>
                                <label for="pfEmail" class="block text-xs font-semibold text-stone-700 mb-1">
                                    Email <span class="text-rose-500">*</span>
                                </label>
                                <input id="pfEmail" name="email" type="email" maxlength="100" required
                                    class="w-full px-3.5 py-2 text-sm rounded-lg border border-stone-300 bg-white text-stone-900 focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-500/15 transition"
                                    placeholder="ten@congty.vn">
                                <p id="pfErrEmail" class="mt-1 text-xs text-rose-600 hidden"></p>
                            </div>
                        </div>
                    </div>

                    <div id="pfInfoGeneralError" class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-xs text-rose-700 hidden"></div>

                    <div class="pt-2 flex items-center justify-end gap-2.5 border-t border-stone-100">
                        <button type="button" data-profile-close
                            class="px-4 py-2 rounded-lg border border-stone-300 bg-white hover:bg-stone-50 text-stone-700 text-sm font-medium transition cursor-pointer">
                            Đóng
                        </button>
                        <button id="pfSaveInfoBtn" type="submit"
                            class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold shadow-sm transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                            Lưu thay đổi
                        </button>
                    </div>
                </form>

                <!-- Tab 2: Đổi mật khẩu -->
                <form id="wmsProfilePassForm" class="px-4 sm:px-6 py-4 sm:py-5 space-y-4 overflow-y-auto flex-1 hidden" novalidate>
                    <div>
                        <label for="pfCurrentPassword" class="block text-xs font-semibold text-stone-700 mb-1">
                            Mật khẩu hiện tại <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input id="pfCurrentPassword" name="currentPassword" type="password" autocomplete="current-password" required
                                class="w-full pl-3.5 pr-10 py-2 text-sm rounded-lg border border-stone-300 bg-white text-stone-900 focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-500/15 transition"
                                placeholder="Nhập mật khẩu hiện tại">
                            <button type="button" data-toggle-pass="pfCurrentPassword" aria-label="Ẩn/hiện mật khẩu"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 w-7 h-7 flex items-center justify-center text-stone-400 hover:text-stone-700 cursor-pointer focus:outline-none">
                                <i class="fa-regular fa-eye text-xs"></i>
                            </button>
                        </div>
                        <p id="pfErrCurrentPassword" class="mt-1 text-xs text-rose-600 hidden"></p>
                    </div>

                    <div>
                        <label for="pfNewPassword" class="block text-xs font-semibold text-stone-700 mb-1">
                            Mật khẩu mới <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input id="pfNewPassword" name="newPassword" type="password" autocomplete="new-password" required
                                class="w-full pl-3.5 pr-10 py-2 text-sm rounded-lg border border-stone-300 bg-white text-stone-900 focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-500/15 transition"
                                placeholder="Tối thiểu 6 ký tự">
                            <button type="button" data-toggle-pass="pfNewPassword" aria-label="Ẩn/hiện mật khẩu"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 w-7 h-7 flex items-center justify-center text-stone-400 hover:text-stone-700 cursor-pointer focus:outline-none">
                                <i class="fa-regular fa-eye text-xs"></i>
                            </button>
                        </div>
                        <p class="mt-1 text-[11px] text-stone-400">Ít nhất 6 ký tự và khác mật khẩu hiện tại.</p>
                        <p id="pfErrNewPassword" class="mt-1 text-xs text-rose-600 hidden"></p>
                    </div>

                    <div>
                        <label for="pfConfirmPassword" class="block text-xs font-semibold text-stone-700 mb-1">
                            Xác nhận mật khẩu mới <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input id="pfConfirmPassword" name="confirmPassword" type="password" autocomplete="new-password" required
                                class="w-full pl-3.5 pr-10 py-2 text-sm rounded-lg border border-stone-300 bg-white text-stone-900 focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-500/15 transition"
                                placeholder="Nhập lại mật khẩu mới">
                            <button type="button" data-toggle-pass="pfConfirmPassword" aria-label="Ẩn/hiện mật khẩu"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 w-7 h-7 flex items-center justify-center text-stone-400 hover:text-stone-700 cursor-pointer focus:outline-none">
                                <i class="fa-regular fa-eye text-xs"></i>
                            </button>
                        </div>
                        <p id="pfErrConfirmPassword" class="mt-1 text-xs text-rose-600 hidden"></p>
                    </div>

                    <div id="pfPassGeneralError" class="p-3 rounded-lg bg-rose-50 border border-rose-200 text-xs text-rose-700 hidden"></div>

                    <div class="pt-2 flex items-center justify-end gap-2.5 border-t border-stone-100">
                        <button type="button" data-profile-close
                            class="px-4 py-2 rounded-lg border border-stone-300 bg-white hover:bg-stone-50 text-stone-700 text-sm font-medium transition cursor-pointer">
                            Đóng
                        </button>
                        <button id="pfSavePassBtn" type="submit"
                            class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold shadow-sm transition cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed">
                            Cập nhật mật khẩu
                        </button>
                    </div>
                </form>
            </div>
        `;

        document.body.appendChild(wrapper);
        bindModalEvents(wrapper);
        return wrapper;
    }

    function clearErrors(scope) {
        const ids = scope === 'info'
            ? ['pfErrHoTen', 'pfErrSoDienThoai', 'pfErrEmail', 'pfInfoGeneralError']
            : ['pfErrCurrentPassword', 'pfErrNewPassword', 'pfErrConfirmPassword', 'pfPassGeneralError'];
        ids.forEach(function (id) {
            const el = document.getElementById(id);
            if (el) {
                el.textContent = '';
                el.classList.add('hidden');
            }
        });
    }

    function showFieldError(elementId, message) {
        const el = document.getElementById(elementId);
        if (el) {
            el.textContent = message;
            el.classList.remove('hidden');
        }
    }

    function switchTab(tab) {
        activeTab = tab;
        const infoForm = document.getElementById('wmsProfileInfoForm');
        const passForm = document.getElementById('wmsProfilePassForm');
        const tabBtns = modalEl.querySelectorAll('[data-profile-tab]');

        tabBtns.forEach(function (btn) {
            const isActive = btn.getAttribute('data-profile-tab') === tab;
            btn.className = isActive
                ? 'py-3 text-sm font-semibold border-b-2 border-amber-600 text-amber-700 transition cursor-pointer focus:outline-none'
                : 'py-3 text-sm font-medium border-b-2 border-transparent text-stone-500 hover:text-stone-800 transition cursor-pointer focus:outline-none';
        });

        if (!profileLoaded) {
            infoForm.classList.add('hidden');
            passForm.classList.add('hidden');
            return;
        }

        if (tab === 'info') {
            infoForm.classList.remove('hidden');
            passForm.classList.add('hidden');
        } else {
            infoForm.classList.add('hidden');
            passForm.classList.remove('hidden');
            clearErrors('password');
        }
    }

    function populateProfile(data) {
        const hoTen = data.hoTen || '';
        const tenVaiTro = data.tenVaiTro || '';
        const maNV = data.maNV || '';
        const khoText = data.tenKho
            ? data.tenKho + (data.maKho ? ' (' + data.maKho + ')' : '')
            : 'Toàn hệ thống';

        document.getElementById('wmsProfileAvatar').textContent = getInitials(hoTen);
        document.getElementById('wmsProfileTitle').textContent = hoTen || 'Hồ sơ cá nhân';
        document.getElementById('wmsProfileSubtitle').textContent = [tenVaiTro, maNV].filter(Boolean).join(' · ');

        document.getElementById('pfReadMaNV').textContent = maNV || '—';
        document.getElementById('pfReadTenDangNhap').textContent = data.tenDangNhap || '—';
        document.getElementById('pfReadVaiTro').textContent = tenVaiTro || '—';
        document.getElementById('pfReadKho').textContent = khoText;

        document.getElementById('pfHoTen').value = hoTen;
        document.getElementById('pfSoDienThoai').value = data.soDienThoai || '';
        document.getElementById('pfEmail').value = data.email || '';
    }

    async function loadProfile() {
        const loadingEl = document.getElementById('wmsProfileLoading');
        const errorEl = document.getElementById('wmsProfileLoadError');
        const infoForm = document.getElementById('wmsProfileInfoForm');
        const passForm = document.getElementById('wmsProfilePassForm');

        profileLoaded = false;
        loadingEl.classList.remove('hidden');
        errorEl.classList.add('hidden');
        infoForm.classList.add('hidden');
        passForm.classList.add('hidden');

        try {
            const res = await fetch(ENDPOINT + '&action=get', {
                method: 'GET',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            const json = await parseJsonResponse(res);
            if (!res.ok || !json.success) {
                throw new Error(json.message || 'Không thể tải thông tin hồ sơ.');
            }
            populateProfile(json.data);
            profileLoaded = true;
            loadingEl.classList.add('hidden');
            switchTab(activeTab);
        } catch (err) {
            loadingEl.classList.add('hidden');
            errorEl.innerHTML = '';
            const msgWrap = document.createElement('div');
            msgWrap.className = 'flex items-center justify-between gap-3';
            const msgText = document.createElement('span');
            msgText.textContent = formatFetchError(err);
            const retryBtn = document.createElement('button');
            retryBtn.type = 'button';
            retryBtn.className = 'shrink-0 px-3 py-1.5 rounded-lg bg-white border border-rose-300 text-rose-700 hover:bg-rose-100 font-semibold text-xs transition cursor-pointer';
            retryBtn.textContent = 'Thử lại';
            retryBtn.addEventListener('click', loadProfile);
            msgWrap.appendChild(msgText);
            msgWrap.appendChild(retryBtn);
            errorEl.appendChild(msgWrap);
            errorEl.classList.remove('hidden');
        }
    }

    function openModal() {
        if (!modalEl) {
            modalEl = buildModal();
        }
        activeTab = 'info';
        clearErrors('info');
        clearErrors('password');
        document.getElementById('wmsProfilePassForm').reset();
        modalEl.classList.remove('hidden');
        loadProfile();
    }

    function closeModal() {
        if (!modalEl) return;
        modalEl.classList.add('hidden');
    }

    async function handleSaveInfo(e) {
        e.preventDefault();
        if (isSubmitting) return;
        clearErrors('info');

        const hoTen = document.getElementById('pfHoTen').value.trim();
        const soDienThoai = document.getElementById('pfSoDienThoai').value.trim();
        const email = document.getElementById('pfEmail').value.trim();

        let hasErr = false;
        if (!hoTen) {
            showFieldError('pfErrHoTen', 'Họ và tên không được để trống.');
            hasErr = true;
        }
        if (!soDienThoai || !/^(0|\+84)[0-9]{8,10}$/.test(soDienThoai)) {
            showFieldError('pfErrSoDienThoai', 'Số điện thoại không hợp lệ (ví dụ: 0901234567).');
            hasErr = true;
        }
        if (!email || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            showFieldError('pfErrEmail', 'Địa chỉ email không đúng định dạng.');
            hasErr = true;
        }
        if (hasErr) return;

        const btn = document.getElementById('pfSaveInfoBtn');
        const origText = btn.textContent;
        isSubmitting = true;
        btn.disabled = true;
        btn.textContent = 'Đang lưu...';

        try {
            const res = await fetch(ENDPOINT + '&action=updateInfo', {
                method: 'POST',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ hoTen, soDienThoai, email })
            });
            const json = await parseJsonResponse(res);
            if (!res.ok || !json.success) {
                const fieldMap = {
                    hoTen: 'pfErrHoTen',
                    soDienThoai: 'pfErrSoDienThoai',
                    email: 'pfErrEmail'
                };
                if (json.field && fieldMap[json.field]) {
                    showFieldError(fieldMap[json.field], json.message);
                } else {
                    showFieldError('pfInfoGeneralError', json.message || 'Cập nhật thất bại.');
                }
                return;
            }

            // Cập nhật trực tiếp Header & Modal
            const updatedName = (json.data && json.data.hoTen) ? json.data.hoTen : hoTen;
            const initials = getInitials(updatedName);

            const headerNameEl = document.getElementById('headerWarehouseScope');
            const headerBadgeEl = document.getElementById('wmsUserBadge');
            if (headerNameEl) headerNameEl.textContent = updatedName;
            if (headerBadgeEl) headerBadgeEl.textContent = initials;

            document.getElementById('wmsProfileTitle').textContent = updatedName;
            document.getElementById('wmsProfileAvatar').textContent = initials;

            showProfileToast(json.message || 'Cập nhật thông tin cá nhân thành công.', 'success');
        } catch (err) {
            showFieldError('pfInfoGeneralError', formatFetchError(err));
        } finally {
            isSubmitting = false;
            btn.disabled = false;
            btn.textContent = origText;
        }
    }

    async function handleChangePassword(e) {
        e.preventDefault();
        if (isSubmitting) return;
        clearErrors('password');

        const currentPassword = document.getElementById('pfCurrentPassword').value;
        const newPassword = document.getElementById('pfNewPassword').value;
        const confirmPassword = document.getElementById('pfConfirmPassword').value;

        let hasErr = false;
        if (!currentPassword) {
            showFieldError('pfErrCurrentPassword', 'Vui lòng nhập mật khẩu hiện tại.');
            hasErr = true;
        }
        if (newPassword.length < 6) {
            showFieldError('pfErrNewPassword', 'Mật khẩu mới phải có ít nhất 6 ký tự.');
            hasErr = true;
        } else if (newPassword === currentPassword) {
            showFieldError('pfErrNewPassword', 'Mật khẩu mới phải khác mật khẩu hiện tại.');
            hasErr = true;
        }
        if (confirmPassword !== newPassword) {
            showFieldError('pfErrConfirmPassword', 'Xác nhận mật khẩu mới không khớp.');
            hasErr = true;
        }
        if (hasErr) return;

        const btn = document.getElementById('pfSavePassBtn');
        const origText = btn.textContent;
        isSubmitting = true;
        btn.disabled = true;
        btn.textContent = 'Đang cập nhật...';

        try {
            const res = await fetch(ENDPOINT + '&action=changePassword', {
                method: 'POST',
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ currentPassword, newPassword, confirmPassword })
            });
            const json = await parseJsonResponse(res);
            if (!res.ok || !json.success) {
                const fieldMap = {
                    currentPassword: 'pfErrCurrentPassword',
                    newPassword: 'pfErrNewPassword',
                    confirmPassword: 'pfErrConfirmPassword'
                };
                if (json.field && fieldMap[json.field]) {
                    showFieldError(fieldMap[json.field], json.message);
                } else {
                    showFieldError('pfPassGeneralError', json.message || 'Đổi mật khẩu thất bại.');
                }
                return;
            }

            document.getElementById('wmsProfilePassForm').reset();
            showProfileToast(json.message || 'Đổi mật khẩu thành công.', 'success');
        } catch (err) {
            showFieldError('pfPassGeneralError', formatFetchError(err));
        } finally {
            isSubmitting = false;
            btn.disabled = false;
            btn.textContent = origText;
        }
    }

    function bindModalEvents(wrapper) {
        // Đóng khi bấm nút X hoặc nút Đóng
        document.getElementById('wmsProfileCloseBtn').addEventListener('click', closeModal);
        wrapper.querySelectorAll('[data-profile-close]').forEach(function (btn) {
            btn.addEventListener('click', closeModal);
        });

        // Đóng khi click nền mờ
        wrapper.addEventListener('click', function (e) {
            if (e.target === wrapper) {
                closeModal();
            }
        });

        // Chuyển tab
        wrapper.querySelectorAll('[data-profile-tab]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                switchTab(btn.getAttribute('data-profile-tab'));
            });
        });

        // Ẩn/hiện mật khẩu
        wrapper.querySelectorAll('[data-toggle-pass]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const targetId = btn.getAttribute('data-toggle-pass');
                const input = document.getElementById(targetId);
                const icon = btn.querySelector('i');
                if (!input || !icon) return;
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.className = 'fa-regular fa-eye-slash text-xs';
                } else {
                    input.type = 'password';
                    icon.className = 'fa-regular fa-eye text-xs';
                }
            });
        });

        // Submit forms
        document.getElementById('wmsProfileInfoForm').addEventListener('submit', handleSaveInfo);
        document.getElementById('wmsProfilePassForm').addEventListener('submit', handleChangePassword);
    }

    document.addEventListener('DOMContentLoaded', function () {
        const triggerBtn = document.getElementById('wmsProfileBtn');
        if (triggerBtn) {
            triggerBtn.addEventListener('click', openModal);
        }

        // Đóng Modal khi nhấn phím Escape
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && modalEl && !modalEl.classList.contains('hidden')) {
                closeModal();
            }
        });
    });
})();
