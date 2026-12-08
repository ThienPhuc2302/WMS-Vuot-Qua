/**
 * =========================================================================
 * assets/js/notifications.js
 * Chuông thông báo thời gian thực (Notification Center) - BiscuitWMS
 * - Gọi JSON API: index.php?page=notifications (cThongBao::list)
 * - Tự làm mới mỗi 60 giây khi tab đang hiển thị
 * - Lưu trạng thái "đã xem" vào localStorage theo mã nhân viên
 * - Không dùng dữ liệu giả: khi tải lỗi sẽ hiển thị lỗi thật để khắc phục
 * =========================================================================
 */
(function () {
    'use strict';

    var wrap = document.getElementById('wmsNotifWrap');
    if (!wrap) return;

    var btn        = document.getElementById('wmsNotifBtn');
    var panel      = document.getElementById('wmsNotifPanel');
    var badge      = document.getElementById('wmsNotifBadge');
    var totalBadge = document.getElementById('wmsNotifTotalBadge');
    var listEl     = document.getElementById('wmsNotifList');
    var footerEl   = document.getElementById('wmsNotifFooter');
    var refreshBtn = document.getElementById('wmsNotifRefresh');
    var markAllBtn = document.getElementById('wmsNotifMarkAll');
    var filterBtns = wrap.querySelectorAll('[data-notif-filter]');

    var endpoint = wrap.getAttribute('data-endpoint') || 'index.php?page=notifications';
    var maNV     = wrap.getAttribute('data-ma-nv') || 'anonymous';
    var storageKey = 'wms_notif_read_' + maNV;
    var POLL_MS  = 60000;

    var state = {
        items: [],
        total: 0,
        filter: 'all',
        loading: false,
        loadedOnce: false,
        lastLoadAt: 0,
        updatedLabel: '',
        errors: [],
        failure: ''
    };

    var SEVERITY_STYLE = {
        danger:  { box: 'bg-rose-50 text-rose-600 border-rose-100',   count: 'bg-rose-50 text-rose-700 border-rose-200' },
        warning: { box: 'bg-amber-50 text-amber-600 border-amber-100', count: 'bg-amber-50 text-amber-800 border-amber-200' },
        info:    { box: 'bg-sky-50 text-sky-600 border-sky-100',       count: 'bg-sky-50 text-sky-700 border-sky-200' }
    };

    function esc(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    // ------------------------- Trạng thái đã xem -------------------------
    function loadReadSet() {
        try {
            var raw = window.localStorage.getItem(storageKey);
            var arr = raw ? JSON.parse(raw) : [];
            return new Set(Array.isArray(arr) ? arr : []);
        } catch (e) {
            return new Set();
        }
    }

    var readSet = loadReadSet();

    function saveReadSet() {
        try {
            window.localStorage.setItem(storageKey, JSON.stringify(Array.from(readSet)));
        } catch (e) { /* localStorage bị chặn: bỏ qua việc ghi nhớ, không ảnh hưởng dữ liệu */ }
    }

    function markRead(id) {
        if (id && !readSet.has(id)) {
            readSet.add(id);
            saveReadSet();
            updateBadge();
        }
    }

    function markAllRead() {
        state.items.forEach(function (it) { readSet.add(it.id); });
        saveReadSet();
        updateBadge();
        renderList();
    }

    // ------------------------------ Hiển thị ------------------------------
    function unreadItems() {
        return state.items.filter(function (it) { return !readSet.has(it.id); });
    }

    function updateBadge() {
        var unreadSum = unreadItems().reduce(function (sum, it) { return sum + (parseInt(it.count, 10) || 0); }, 0);
        if (unreadSum > 0) {
            badge.textContent = unreadSum > 99 ? '99+' : String(unreadSum);
            badge.classList.remove('hidden');
        } else {
            badge.classList.add('hidden');
        }
        try {
            window.sessionStorage.setItem('wms_notif_badge_' + maNV, String(unreadSum));
        } catch (e) { /* bỏ qua nếu sessionStorage bị chặn */ }
        if (totalBadge) {
            totalBadge.textContent = state.total > 99 ? '99+' : String(state.total);
        }
        btn.setAttribute('title', unreadSum > 0 ? ('Thông báo (' + unreadSum + ' chưa xem)') : 'Thông báo');
    }

    function matchesFilter(it) {
        if (state.filter === 'task')  return it.category === 'task' || it.category === 'info';
        if (state.filter === 'alert') return it.category === 'alert';
        return true;
    }

    function updateFilterButtons() {
        var counts = {
            all: state.items.length,
            task: state.items.filter(function (i) { return i.category === 'task' || i.category === 'info'; }).length,
            alert: state.items.filter(function (i) { return i.category === 'alert'; }).length
        };
        filterBtns.forEach(function (b) {
            var key = b.getAttribute('data-notif-filter');
            var active = key === state.filter;
            b.className = 'px-3 py-1 rounded-full text-[11px] font-semibold transition cursor-pointer focus:outline-none ' +
                (active ? 'bg-amber-600 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200');
            var label = b.getAttribute('data-label') || b.textContent;
            b.innerHTML = esc(label) + ' <span class="tabular-nums opacity-80">' + counts[key] + '</span>';
        });
    }

    function renderItem(it) {
        var sev = SEVERITY_STYLE[it.severity] || SEVERITY_STYLE.info;
        var unread = !readSet.has(it.id);
        return '' +
            '<a href="' + esc(it.url) + '" data-notif-id="' + esc(it.id) + '" ' +
                'class="wms-notif-item flex gap-3 px-4 py-3 transition hover:bg-slate-50 ' + (unread ? 'bg-amber-50/40' : '') + '">' +
                '<div class="w-9 h-9 rounded-lg border flex items-center justify-center shrink-0 ' + sev.box + '">' +
                    '<i class="' + esc(it.icon || 'fa-solid fa-bell') + ' text-sm"></i>' +
                '</div>' +
                '<div class="min-w-0 flex-1">' +
                    '<div class="flex items-start justify-between gap-2">' +
                        '<div class="text-[13px] leading-snug ' + (unread ? 'font-bold text-slate-900' : 'font-semibold text-slate-700') + '">' + esc(it.title) + '</div>' +
                        '<span class="shrink-0 w-2 h-2 rounded-full mt-1.5 ' + (unread ? 'bg-amber-500' : 'bg-slate-300') + '" title="' + (unread ? 'Chưa xem' : 'Đã xem') + '"></span>' +
                    '</div>' +
                    '<div class="text-xs text-slate-600 mt-0.5 leading-relaxed">' + esc(it.description) + '</div>' +
                    '<div class="flex items-center justify-between gap-2 mt-1.5">' +
                        '<span class="text-[11px] text-slate-400">' + esc(it.timeLabel) + '</span>' +
                        '<span class="px-2 py-0.5 rounded-full border text-[11px] font-bold tabular-nums ' + sev.count + '">' + esc(it.count) + '</span>' +
                    '</div>' +
                '</div>' +
            '</a>';
    }

    function renderList() {
        updateFilterButtons();

        if (state.failure) {
            listEl.innerHTML = '' +
                '<div class="px-5 py-8 text-center">' +
                    '<i class="fa-solid fa-circle-exclamation text-2xl text-rose-400 block mb-2"></i>' +
                    '<div class="text-sm font-semibold text-slate-800">Không thể tải thông báo</div>' +
                    '<div class="text-xs text-slate-500 mt-1 leading-relaxed">' + esc(state.failure) + '</div>' +
                    '<button type="button" id="wmsNotifRetry" class="mt-3 px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-700 cursor-pointer">Thử lại</button>' +
                '</div>';
            var retry = document.getElementById('wmsNotifRetry');
            if (retry) retry.addEventListener('click', function () { load(true); });
            return;
        }

        if (!state.loadedOnce) {
            listEl.innerHTML = '<div class="px-5 py-8 text-center text-xs text-slate-400">Đang tải thông báo...</div>';
            return;
        }

        var visible = state.items.filter(matchesFilter);
        if (visible.length === 0) {
            listEl.innerHTML = '' +
                '<div class="px-5 py-10 text-center">' +
                    '<i class="fa-regular fa-circle-check text-2xl text-emerald-400 block mb-2"></i>' +
                    '<div class="text-sm font-semibold text-slate-700">Không có thông báo nào</div>' +
                    '<div class="text-xs text-slate-400 mt-1">Hiện chưa có đầu việc hoặc cảnh báo cần xử lý.</div>' +
                '</div>';
            return;
        }
        listEl.innerHTML = visible.map(renderItem).join('');
    }

    function renderFooter() {
        var html = state.updatedLabel ? ('Cập nhật lúc ' + esc(state.updatedLabel)) : 'Chưa có dữ liệu';
        if (state.errors.length > 0) {
            var detail = state.errors.map(function (e) { return e.source + ': ' + e.message; }).join('\n');
            html += ' <span class="text-rose-600 font-semibold ml-1" title="' + esc(detail) + '">' +
                    '<i class="fa-solid fa-triangle-exclamation"></i> ' + state.errors.length + ' nguồn dữ liệu lỗi</span>';
        }
        footerEl.innerHTML = html;
    }

    function pad(n) { return n < 10 ? '0' + n : String(n); }

    // ------------------------------ Tải dữ liệu ------------------------------
    function load(force) {
        if (state.loading) return;
        if (!force && document.hidden) return;
        state.loading = true;
        if (refreshBtn) refreshBtn.querySelector('i').classList.add('fa-spin');

        fetch(endpoint, {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) {
            return res.text().then(function (text) {
                var data;
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    throw new Error('Phản hồi không hợp lệ từ máy chủ (phiên đăng nhập có thể đã hết hạn). Vui lòng tải lại trang.');
                }
                if (!res.ok || !data.success) {
                    throw new Error((data && data.message) ? data.message : ('Lỗi máy chủ (HTTP ' + res.status + ')'));
                }
                return data;
            });
        }).then(function (data) {
            state.items = Array.isArray(data.notifications) ? data.notifications : [];
            state.total = parseInt(data.total, 10) || 0;
            state.errors = Array.isArray(data.errors) ? data.errors : [];
            state.failure = '';
            state.loadedOnce = true;

            // Dọn các ID đã xem không còn tồn tại (chỉ khi mọi nguồn dữ liệu đều tải thành công)
            if (state.errors.length === 0) {
                var currentIds = new Set(state.items.map(function (i) { return i.id; }));
                var pruned = false;
                Array.from(readSet).forEach(function (id) {
                    if (!currentIds.has(id)) { readSet.delete(id); pruned = true; }
                });
                if (pruned) saveReadSet();
            }

            var now = new Date();
            state.updatedLabel = pad(now.getHours()) + ':' + pad(now.getMinutes()) + ':' + pad(now.getSeconds());
            state.lastLoadAt = now.getTime();
        }).catch(function (err) {
            var msg = err && err.message ? String(err.message) : String(err);
            state.failure = /failed to fetch|networkerror|load failed|aborted/i.test(msg)
                ? 'Không thể kết nối tới máy chủ. Vui lòng kiểm tra kết nối mạng rồi bấm Thử lại.'
                : msg;
        }).then(function () {
            state.loading = false;
            if (refreshBtn) refreshBtn.querySelector('i').classList.remove('fa-spin');
            updateBadge();
            renderFooter();
            renderList();
        });
    }

    // ------------------------------ Popover ------------------------------
    function isOpen() { return !panel.classList.contains('hidden'); }

    function openPanel() {
        panel.classList.remove('hidden');
        panel.classList.remove('view-transition-in');
        void panel.offsetWidth;
        panel.classList.add('view-transition-in');
        btn.setAttribute('aria-expanded', 'true');
        renderList();
        if (Date.now() - state.lastLoadAt > 15000) load(true);
    }

    function closePanel() {
        panel.classList.add('hidden');
        btn.setAttribute('aria-expanded', 'false');
    }

    btn.addEventListener('click', function (e) {
        e.stopPropagation();
        if (isOpen()) closePanel(); else openPanel();
    });

    document.addEventListener('click', function (e) {
        if (isOpen() && !wrap.contains(e.target)) closePanel();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && isOpen()) {
            closePanel();
            btn.focus();
        }
    });

    listEl.addEventListener('click', function (e) {
        var link = e.target.closest ? e.target.closest('.wms-notif-item') : null;
        if (link) markRead(link.getAttribute('data-notif-id'));
    });

    if (refreshBtn) refreshBtn.addEventListener('click', function (e) { e.stopPropagation(); load(true); });
    if (markAllBtn) markAllBtn.addEventListener('click', function (e) { e.stopPropagation(); markAllRead(); });

    filterBtns.forEach(function (b) {
        b.addEventListener('click', function (e) {
            e.stopPropagation();
            state.filter = b.getAttribute('data-notif-filter') || 'all';
            renderList();
        });
    });

    // ------------------------------ Khởi chạy ------------------------------
    updateBadge();
    renderFooter();
    renderList();
    load(true);

    setInterval(function () {
        if (!document.hidden) load(false);
    }, POLL_MS);

    document.addEventListener('visibilitychange', function () {
        if (!document.hidden && Date.now() - state.lastLoadAt > 30000) load(false);
    });
})();
