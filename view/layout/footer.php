                </div>
            </main>

            <!-- ==================== FOOTER ==================== -->
            <footer class="min-h-12 py-2.5 sm:py-0 sm:h-12 bg-white border-t border-stone-200 px-4 sm:px-8 flex flex-col sm:flex-row items-center justify-between gap-1 text-center sm:text-left text-[11px] sm:text-xs text-stone-500 shrink-0">
                <span>© 2026 BiscuitWMS - Hệ thống Quản lý Kho Nhà máy Bánh Quy</span>
                <span>Phiên bản v2.0.0 • <?= (defined('APP_ENV') && APP_ENV === 'production') ? 'Bản phát hành chính thức' : 'Môi trường Phát triển ứng dụng' ?></span>
            </footer>
        </div>
    </div>

    <!-- ==================== MODAL XEM TRƯỚC PHIẾU IN A4 ==================== -->
    <div id="printModal" class="fixed inset-0 bg-slate-900/60 z-50 hidden flex items-center justify-center p-3 sm:p-4">
        <div class="bg-white rounded-xl shadow-xl border border-slate-200 w-[calc(100vw-1.5rem)] sm:w-full max-w-3xl max-h-[90vh] flex flex-col overflow-hidden">
            <div class="px-4 sm:px-6 py-3.5 sm:py-4 bg-stone-900 text-white flex items-center justify-between gap-2 shrink-0">
                <div class="flex items-center gap-2 text-sm sm:text-base font-semibold min-w-0">
                    <i class="fa-solid fa-print text-amber-400 shrink-0"></i>
                    <span class="truncate">Bản xem trước chứng từ in ấn (Khổ A4)</span>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button onclick="window.print()" class="px-3 sm:px-3.5 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-xs font-semibold flex items-center gap-1.5 transition cursor-pointer">
                        <i class="fa-solid fa-print"></i>
                        <span>In phiếu</span>
                    </button>
                    <button onclick="closePrintModal()" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-white hover:bg-stone-800 transition cursor-pointer">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>
            </div>
            <div id="printModalBody" class="p-3 sm:p-6 overflow-y-auto overflow-x-auto flex-1 bg-stone-100 flex justify-center">
                <!-- Nội dung phiếu A4 sẽ render vào đây -->
            </div>
        </div>
    </div>

    <!-- ==================== MODAL XÁC NHẬN DÙNG CHUNG (THAY THẾ NATIVE CONFIRM) ==================== -->
    <div id="wmsConfirmModal" role="dialog" aria-modal="true" aria-labelledby="wmsConfirmTitle"
        class="fixed inset-0 bg-slate-900/50 backdrop-blur-[2px] z-[70] hidden items-center justify-center p-3 sm:p-4">
        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200/90 w-[calc(100vw-1.5rem)] sm:w-full max-w-[420px] max-h-[90vh] flex flex-col overflow-hidden">
            <div class="px-5 pt-5 pb-4 flex items-start gap-3.5">
                <div id="wmsConfirmIconWrap" class="w-11 h-11 rounded-xl bg-amber-50 border border-amber-200/80 text-amber-600 flex items-center justify-center shrink-0 shadow-2xs">
                    <i id="wmsConfirmIcon" class="fa-solid fa-shield-halved text-lg"></i>
                </div>
                <div class="flex-1 min-w-0 pt-0.5">
                    <h3 id="wmsConfirmTitle" class="text-[15px] font-bold text-slate-900 leading-snug">Xác nhận thao tác</h3>
                    <p id="wmsConfirmSubtitle" class="text-xs text-slate-400 mt-0.5">Vui lòng kiểm tra kỹ thông tin trước khi tiếp tục</p>
                </div>
                <button type="button" id="wmsConfirmCloseBtn" aria-label="Đóng"
                    class="w-7 h-7 -mt-1 -mr-1 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition cursor-pointer shrink-0">
                    <i class="fa-solid fa-xmark text-sm"></i>
                </button>
            </div>
            <div id="wmsConfirmMessage" class="px-5 pb-5 pl-[74px] text-[13.5px] text-slate-600 leading-relaxed overflow-y-auto"></div>
            <div class="px-5 py-3.5 bg-slate-50/90 border-t border-slate-100 flex items-center justify-end gap-2.5 shrink-0">
                <button type="button" id="wmsConfirmCancelBtn"
                    class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold transition active:scale-[0.98] cursor-pointer">
                    Hủy bỏ
                </button>
                <button type="button" id="wmsConfirmOkBtn"
                    class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 transition active:scale-[0.98] cursor-pointer">
                    <i class="fa-solid fa-check text-[11px]"></i>
                    <span id="wmsConfirmOkText">Xác nhận</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Toast container (Góc trên bên phải, dưới Header, không che nút thao tác bên dưới) -->
    <div id="toastContainer" class="fixed top-20 right-3 left-3 sm:left-auto sm:right-6 z-50 flex flex-col gap-2.5 sm:max-w-sm sm:w-full pointer-events-none"></div>

    <script>
        function isDesktopViewport() {
            return window.innerWidth >= 1024;
        }

        function closeMobileSidebar() {
            const sidebar = document.getElementById('leftSidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            const icon = document.getElementById('sidebarToggleIcon');
            if (sidebar) {
                sidebar.classList.add('-translate-x-full');
                sidebar.classList.remove('translate-x-0');
            }
            if (backdrop) {
                backdrop.classList.add('hidden');
            }
            if (icon) {
                icon.classList.remove('rotate-90');
            }
        }

        function toggleSidebar() {
            const sidebar = document.getElementById('leftSidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            const icon = document.getElementById('sidebarToggleIcon');
            if (!sidebar) return;

            if (isDesktopViewport()) {
                sidebar.classList.toggle('lg:-ml-80');
                if (icon) icon.classList.toggle('rotate-90');
            } else {
                const isOpen = sidebar.classList.contains('translate-x-0');
                if (isOpen) {
                    closeMobileSidebar();
                } else {
                    sidebar.classList.remove('-translate-x-full');
                    sidebar.classList.add('translate-x-0');
                    if (backdrop) backdrop.classList.remove('hidden');
                    if (icon) icon.classList.add('rotate-90');
                }
            }
        }

        // Tự động đóng Drawer khi chọn menu trên Mobile/Tablet và reset khi resize lên Desktop
        document.addEventListener('DOMContentLoaded', function () {
            const sidebarMenu = document.getElementById('sidebarMenu');
            if (sidebarMenu) {
                sidebarMenu.addEventListener('click', function (e) {
                    if (!isDesktopViewport() && e.target.closest('a[href]')) {
                        closeMobileSidebar();
                    }
                });
            }
            window.addEventListener('resize', function () {
                if (isDesktopViewport()) {
                    const backdrop = document.getElementById('sidebarBackdrop');
                    if (backdrop) backdrop.classList.add('hidden');
                }
            });

            // Đảm bảo mọi bảng .erp-table đều nằm trong wrapper overflow-x-auto để vuốt ngang mượt trên Mobile/iPad
            document.querySelectorAll('table.erp-table').forEach(function (tbl) {
                const parent = tbl.parentElement;
                if (parent && !parent.classList.contains('overflow-x-auto') && !parent.classList.contains('overflow-auto')) {
                    const wrap = document.createElement('div');
                    wrap.className = 'overflow-x-auto w-full';
                    parent.insertBefore(wrap, tbl);
                    wrap.appendChild(tbl);
                }
            });
        });

        function showToast(msg, type = 'info') {
            const container = document.getElementById('toastContainer');
            if (!container) return;
            const toast = document.createElement('div');
            const borderClass = type === 'error' ? 'border-rose-500/60 bg-stone-900/95 text-white' : 
                               type === 'success' ? 'border-emerald-500/60 bg-stone-900/95 text-white' : 
                               'border-amber-600/40 bg-stone-900/95 text-white';
            const iconClass = type === 'error' ? 'fa-solid fa-circle-xmark text-rose-500' : 
                             type === 'success' ? 'fa-solid fa-circle-check text-emerald-400' : 
                             'fa-solid fa-circle-info text-amber-400';
            toast.className = `pointer-events-auto px-5 py-3.5 rounded-2xl shadow-2xl border flex items-center gap-3.5 text-xs sm:text-sm font-semibold transition-all duration-300 backdrop-blur-md transform translate-x-6 opacity-0 ${borderClass}`;
            toast.innerHTML = `
                <i class="${iconClass} text-xl shrink-0"></i>
                <span class="flex-1 leading-snug">${msg}</span>
                <button type="button" onclick="this.parentElement.remove()" class="text-stone-400 hover:text-white p-1 rounded-lg transition ml-1 shrink-0">
                    <i class="fa-solid fa-xmark text-xs"></i>
                </button>
            `;
            container.appendChild(toast);
            requestAnimationFrame(() => {
                toast.classList.remove('translate-x-6', 'opacity-0');
            });
            setTimeout(() => {
                toast.classList.add('opacity-0', 'translate-x-6');
                setTimeout(() => toast.remove(), 300);
            }, 3500);
        }

        function wmsConfirm(message, title = 'Xác nhận thao tác', options = {}) {
            return new Promise((resolve) => {
                const modal = document.getElementById('wmsConfirmModal');
                const titleEl = document.getElementById('wmsConfirmTitle');
                const subEl = document.getElementById('wmsConfirmSubtitle');
                const msgEl = document.getElementById('wmsConfirmMessage');
                const okBtn = document.getElementById('wmsConfirmOkBtn');
                const okTextEl = document.getElementById('wmsConfirmOkText');
                const cancelBtn = document.getElementById('wmsConfirmCancelBtn');
                const closeBtn = document.getElementById('wmsConfirmCloseBtn');
                const iconWrap = document.getElementById('wmsConfirmIconWrap');
                const iconEl = document.getElementById('wmsConfirmIcon');
                if (!modal || !okBtn || !cancelBtn) { resolve(true); return; }

                const opts = (options && typeof options === 'object') ? options : {};
                const variant = opts.variant || 'amber';
                const variants = {
                    amber: {
                        wrap: 'w-11 h-11 rounded-xl bg-amber-50 border border-amber-200/80 text-amber-600 flex items-center justify-center shrink-0 shadow-2xs',
                        icon: 'fa-solid fa-shield-halved text-lg',
                        btn: 'px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 transition active:scale-[0.98] cursor-pointer'
                    },
                    emerald: {
                        wrap: 'w-11 h-11 rounded-xl bg-emerald-50 border border-emerald-200/80 text-emerald-600 flex items-center justify-center shrink-0 shadow-2xs',
                        icon: 'fa-solid fa-circle-check text-lg',
                        btn: 'px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 transition active:scale-[0.98] cursor-pointer'
                    },
                    rose: {
                        wrap: 'w-11 h-11 rounded-xl bg-rose-50 border border-rose-200/80 text-rose-600 flex items-center justify-center shrink-0 shadow-2xs',
                        icon: 'fa-solid fa-triangle-exclamation text-lg',
                        btn: 'px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-sm inline-flex items-center gap-1.5 transition active:scale-[0.98] cursor-pointer'
                    }
                };
                const v = variants[variant] || variants.amber;
                if (iconWrap) iconWrap.className = v.wrap;
                if (iconEl) iconEl.className = v.icon;
                okBtn.className = v.btn;

                titleEl.textContent = title || 'Xác nhận thao tác';
                if (subEl) subEl.textContent = opts.subtitle || 'Vui lòng kiểm tra kỹ thông tin trước khi tiếp tục';
                msgEl.textContent = message;
                if (okTextEl) okTextEl.textContent = opts.okText || 'Xác nhận';
                cancelBtn.textContent = opts.cancelText || 'Hủy bỏ';

                modal.classList.remove('hidden');
                modal.classList.add('flex');

                const cleanup = (val) => {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                    okBtn.removeEventListener('click', onOk);
                    cancelBtn.removeEventListener('click', onCancel);
                    if (closeBtn) closeBtn.removeEventListener('click', onCancel);
                    modal.removeEventListener('click', onBackdrop);
                    document.removeEventListener('keydown', onKeydown);
                    resolve(val);
                };
                const onOk = () => cleanup(true);
                const onCancel = () => cleanup(false);
                const onBackdrop = (e) => { if (e.target === modal) cleanup(false); };
                const onKeydown = (e) => { if (e.key === 'Escape') cleanup(false); };

                okBtn.addEventListener('click', onOk);
                cancelBtn.addEventListener('click', onCancel);
                if (closeBtn) closeBtn.addEventListener('click', onCancel);
                modal.addEventListener('click', onBackdrop);
                document.addEventListener('keydown', onKeydown);
                okBtn.focus();
            });
        }

        function renderWmsPagination(ctrlEl, currentPage, totalPages, onPageChange) {
            if (!ctrlEl) return;
            const cur = Math.max(1, parseInt(currentPage, 10) || 1);
            const tot = Math.max(1, parseInt(totalPages, 10) || 1);
            const pages = [];
            if (tot <= 7) {
                for (let i = 1; i <= tot; i++) pages.push(i);
            } else {
                pages.push(1);
                if (cur > 3) pages.push('...');
                const s = Math.max(2, cur - 1);
                const e = Math.min(tot - 1, cur + 1);
                for (let i = s; i <= e; i++) pages.push(i);
                if (cur < tot - 2) pages.push('...');
                pages.push(tot);
            }

            let html = `<button type="button" ${cur <= 1 ? 'disabled class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-300 cursor-not-allowed inline-flex items-center gap-1 text-xs"' : `data-wms-pg="${cur - 1}" class="wms-pg-btn px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-medium transition inline-flex items-center gap-1 text-xs cursor-pointer"`}><i class="fa-solid fa-chevron-left text-[10px]"></i>Trước</button>`;
            pages.forEach((p) => {
                if (p === '...') {
                    html += '<span class="px-1.5 text-slate-400 font-semibold select-none text-xs">...</span>';
                } else if (p === cur) {
                    html += `<span aria-current="page" class="w-8 h-8 rounded-lg inline-flex items-center justify-center bg-amber-600 text-white font-semibold shadow-sm text-xs">${p}</span>`;
                } else {
                    html += `<button type="button" data-wms-pg="${p}" class="wms-pg-btn w-8 h-8 rounded-lg inline-flex items-center justify-center border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-medium transition text-xs cursor-pointer">${p}</button>`;
                }
            });
            html += `<button type="button" ${cur >= tot ? 'disabled class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-300 cursor-not-allowed inline-flex items-center gap-1 text-xs"' : `data-wms-pg="${cur + 1}" class="wms-pg-btn px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-medium transition inline-flex items-center gap-1 text-xs cursor-pointer"`}>Sau<i class="fa-solid fa-chevron-right text-[10px]"></i></button>`;

            ctrlEl.innerHTML = html;
            ctrlEl.querySelectorAll('.wms-pg-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const target = parseInt(btn.getAttribute('data-wms-pg'), 10);
                    if (target && typeof onPageChange === 'function') onPageChange(target);
                });
            });
        }
    </script>
</body>
</html>
