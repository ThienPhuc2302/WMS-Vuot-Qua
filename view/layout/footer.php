            </main>

            <!-- ==================== FOOTER ==================== -->
            <footer class="h-12 bg-white border-t border-stone-200 px-8 flex items-center justify-between text-xs text-stone-500 shrink-0">
                <span>© 2026 BiscuitWMS - Hệ thống Quản lý Kho Nhà máy Bánh Quy</span>
                <span>Phiên bản v1.0.4 • Môi trường Phát triển ứng dụng</span>
            </footer>
        </div>
    </div>

    <!-- ==================== MODAL XEM TRƯỚC PHIẾU IN A4 ==================== -->
    <div id="printModal" class="fixed inset-0 bg-slate-900/60 z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-xl border border-slate-200 max-w-3xl w-full max-h-[90vh] flex flex-col overflow-hidden">
            <div class="px-6 py-4 bg-stone-900 text-white flex items-center justify-between">
                <div class="flex items-center gap-2.5 text-base font-semibold">
                    <i class="fa-solid fa-print text-amber-400"></i>
                    <span>Bản xem trước chứng từ in ấn (Khổ A4)</span>
                </div>
                <div class="flex items-center gap-2">
                    <button onclick="window.print()" class="px-3.5 py-1.5 bg-amber-600 hover:bg-amber-700 text-white rounded-lg text-xs font-semibold flex items-center gap-1.5 transition cursor-pointer">
                        <i class="fa-solid fa-print"></i>
                        <span>In phiếu</span>
                    </button>
                    <button onclick="closePrintModal()" class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-white hover:bg-stone-800 transition cursor-pointer">
                        <i class="fa-solid fa-xmark text-lg"></i>
                    </button>
                </div>
            </div>
            <div id="printModalBody" class="p-6 overflow-y-auto flex-1 bg-stone-100 flex justify-center">
                <!-- Nội dung phiếu A4 sẽ render vào đây -->
            </div>
        </div>
    </div>

    <!-- ==================== MODAL XÁC NHẬN DÙNG CHUNG (THAY THẾ NATIVE CONFIRM) ==================== -->
    <div id="wmsConfirmModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-[1px] z-[60] hidden items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-md w-full overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-circle-question text-base"></i>
                </div>
                <h3 id="wmsConfirmTitle" class="text-sm font-bold text-slate-900">Xác nhận thao tác</h3>
            </div>
            <div id="wmsConfirmMessage" class="px-5 py-4 text-sm text-slate-600 leading-relaxed"></div>
            <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button type="button" id="wmsConfirmCancelBtn"
                    class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold transition cursor-pointer">
                    Hủy bỏ
                </button>
                <button type="button" id="wmsConfirmOkBtn"
                    class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-sm transition cursor-pointer">
                    Xác nhận
                </button>
            </div>
        </div>
    </div>

    <!-- Toast container (Góc trên bên phải, dưới Header, không che nút thao tác bên dưới) -->
    <div id="toastContainer" class="fixed top-20 right-6 z-50 flex flex-col gap-2.5 max-w-sm w-full pointer-events-none"></div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('leftSidebar');
            const icon = document.getElementById('sidebarToggleIcon');
            if (sidebar) {
                sidebar.classList.toggle('-ml-80');
                if (icon) {
                    icon.classList.toggle('rotate-90');
                }
            }
        }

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

        function wmsConfirm(message, title = 'Xác nhận thao tác') {
            return new Promise((resolve) => {
                const modal = document.getElementById('wmsConfirmModal');
                const titleEl = document.getElementById('wmsConfirmTitle');
                const msgEl = document.getElementById('wmsConfirmMessage');
                const okBtn = document.getElementById('wmsConfirmOkBtn');
                const cancelBtn = document.getElementById('wmsConfirmCancelBtn');
                if (!modal || !okBtn || !cancelBtn) { resolve(true); return; }

                titleEl.textContent = title;
                msgEl.textContent = message;
                modal.classList.remove('hidden');
                modal.classList.add('flex');

                const cleanup = (val) => {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                    okBtn.removeEventListener('click', onOk);
                    cancelBtn.removeEventListener('click', onCancel);
                    modal.removeEventListener('click', onBackdrop);
                    resolve(val);
                };
                const onOk = () => cleanup(true);
                const onCancel = () => cleanup(false);
                const onBackdrop = (e) => { if (e.target === modal) cleanup(false); };

                okBtn.addEventListener('click', onOk);
                cancelBtn.addEventListener('click', onCancel);
                modal.addEventListener('click', onBackdrop);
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
