/**
 * BiscuitWMS UI Utilities
 * Hệ thống Quản Lý Kho Bánh Quy
 */

function renderStatusDot(status) {
    if (!status) return '';
    var s = String(status).trim();
    if (s === 'Đã kiểm định - Đạt' || s === 'Đã kiểm định - Không đạt') {
        s = 'Đã kiểm định';
    }
    if (s === 'Đạt' || s === 'Đã kiểm định' || s === 'Đã hoàn thành' || s === 'Đã tiếp nhận' || s === 'Đã điều phối' || s === 'Hoàn tất nhập kho' || s === 'Hoàn tất' || s === 'Đã nhập kho' || s === '0 (Khớp)') {
        return '<span class="inline-flex items-center gap-2 text-sm font-medium text-slate-800 whitespace-nowrap"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>' + s + '</span>';
    }
    if (s === 'Chờ kiểm định' || s === 'Chờ điều phối' || s === 'Chờ tiếp nhận' || s === 'Chờ xuất kho' || s === 'Chờ nhập kho' || s === 'Đang kiểm kê' || s === 'Đang kiểm đếm' || s === 'Khả dụng') {
        return '<span class="inline-flex items-center gap-2 text-sm font-medium text-slate-800 whitespace-nowrap"><span class="w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0"></span>' + s + '</span>';
    }
    if (s === 'Không đạt' || s === 'Hỏng' || s === 'Lỗi' || s.indexOf('Hao hụt') !== -1 || s.startsWith('+') || s.startsWith('-')) {
        return '<span class="inline-flex items-center gap-2 text-sm font-medium text-slate-800 whitespace-nowrap"><span class="w-2.5 h-2.5 rounded-full bg-rose-500 shrink-0"></span>' + s + '</span>';
    }
    return '<span class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 whitespace-nowrap"><span class="w-2.5 h-2.5 rounded-full bg-slate-400 shrink-0"></span>' + s + '</span>';
}

function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    const toast = document.createElement('div');
    toast.className = 'px-4 py-3 rounded-lg shadow-lg bg-slate-900 text-white text-sm font-medium flex items-center gap-2.5 pointer-events-auto transition-all duration-300';
    const iconClass = type === 'error' ? 'fa-solid fa-circle-exclamation text-rose-400' : 'fa-solid fa-circle-check text-emerald-400';
    toast.innerHTML = `<i class="${iconClass}"></i><span>${message}</span>`;
    container.appendChild(toast);
    setTimeout(() => {
        toast.remove();
    }, 3000);
}

function showNotification(msg, type = 'success') {
    showToast(msg, type);
}

/**
 * Kích hoạt hiệu ứng chuyển cảnh mượt chuẩn ERP (.view-transition-in, 180ms)
 * khi chuyển đổi giữa các màn hình danh sách / chi tiết / tab nội bộ.
 */
function triggerViewTransition(el, scrollToTop = true) {
    if (!el) return;
    el.classList.remove('hidden', 'view-transition-in');
    void el.offsetWidth;
    el.classList.add('view-transition-in');
    if (scrollToTop) {
        const main = document.getElementById('mainWorkspace');
        if (main) {
            main.scrollTo({ top: 0, behavior: 'smooth' });
        }
    }
}

/**
 * Tải một phần nội dung #mainWorkspaceContent bằng fetch() mà KHÔNG reload trang,
 * giữ nguyên Header, Chuông thông báo, Sidebar và Footer đứng im tuyệt đối.
 */
async function wmsSwapMainPartial(url, animateSelector = null) {
    try {
        const cleanUrl = String(url || '').split('#')[0];
        const res = await fetch(cleanUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        if (!res.ok) { window.location.href = url; return; }
        const html = await res.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const newContent = doc.getElementById('mainWorkspaceContent');
        const curContent = document.getElementById('mainWorkspaceContent');
        if (newContent && curContent) {
            curContent.innerHTML = newContent.innerHTML;
            window.history.replaceState(null, '', cleanUrl);
            if (animateSelector) {
                const targetEl = curContent.querySelector(animateSelector);
                if (targetEl) triggerViewTransition(targetEl, false);
            } else {
                triggerViewTransition(curContent, false);
            }
            return;
        }
    } catch (e) {}
    window.location.href = url;
}
