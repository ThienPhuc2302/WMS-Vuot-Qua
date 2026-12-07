<?php
/**
 * =========================================================================
 * VIEW: vPhieuPheDuyet.php
 * Chức năng: Phê duyệt xử lý sau kiểm kê và tiêu hủy
 * Use Case: UC 5.4 - Phê duyệt xử lý sau kiểm kê và tiêu hủy
 * Phụ trách: Ban giám đốc (Role: VT06 / BanGiamDoc)
 * Tài liệu: Module 5 (thi gk/DacTa_Module5.docx)
 * Kiến trúc: Chuẩn BiscuitWMS MVC Layout (Đồng bộ chuẩn Master-Detail Module 3)
 * =========================================================================
 */
$danhSachPhieu = isset($danhSachPhieu) && is_array($danhSachPhieu) ? $danhSachPhieu : [];
?>
<style>
    /* Styling bảng chuẩn ERP của BiscuitWMS (tối ưu vừa khung không mất cột) */
    .erp-table th {
        background-color: #f8fafc;
        color: #64748b;
        font-weight: 600;
        font-size: 0.75rem;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .erp-table td {
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.8125rem;
        color: #1e293b;
        white-space: normal;
        vertical-align: middle;
    }
    .erp-table td.whitespace-nowrap {
        white-space: nowrap;
    }
    .erp-table tbody tr:hover td {
        background-color: #fdf8f3;
    }
    /* Custom brand theme colors */
    .bg-amberbrand-50 { background-color: #fdf8f3; }
    .bg-amberbrand-100 { background-color: #faeedc; }
    .bg-amberbrand-500 { background-color: #d97706; }
    .bg-amberbrand-600 { background-color: #c26505; }
    .hover\:bg-amberbrand-600:hover { background-color: #c26505; }
    .text-amberbrand-500 { color: #d97706; }
    .text-amberbrand-600 { color: #c26505; }
    .text-amberbrand-700 { color: #92400e; }
    .border-amberbrand-500 { border-color: #d97706; }
    .focus\:border-amberbrand-500:focus { border-color: #d97706; }
    .bg-espresso-900 { background-color: #2b180c; }

    @media print {
        @page { size: A4 landscape; margin: 8mm; }
        html, body, #mainWorkspace, .overflow-hidden, .overflow-y-auto {
            height: auto !important;
            overflow: visible !important;
            display: block !important;
            background: #ffffff !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        header, aside, #leftSidebar, #sidebarBackdrop, footer, #toastContainer,
        #confirmApproveModal, #rejectReasonModal, #printModal, #ppdMainContainer {
            display: none !important;
        }
        #printPheDuyetArea {
            display: block !important;
            width: 100% !important;
            color: #0f172a !important;
            font-size: 10.5px !important;
            line-height: 1.3 !important;
        }
        #printPheDuyetArea table {
            width: 100% !important;
            border-collapse: collapse !important;
            page-break-inside: auto;
        }
        #printPheDuyetArea thead {
            display: table-header-group;
        }
        #printPheDuyetArea tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        #printPheDuyetArea th,
        #printPheDuyetArea td {
            padding: 3.5px 6px !important;
            border: 1px solid #cbd5e1 !important;
            font-size: 10.5px !important;
            line-height: 1.25 !important;
            vertical-align: middle !important;
        }
        #printPheDuyetArea th {
            background-color: #f8fafc !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
</style>

<!-- ==================== NỘI DUNG CHÍNH GIAO DIỆN PHÊ DUYỆT ==================== -->
<div id="ppdMainContainer" class="max-w-7xl mx-auto space-y-5 pb-6">

    <!-- Tiêu đề & Breadcrumb động theo List / Detail -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
                <span>Phê duyệt &amp; Kiểm kê</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <span id="ppdBreadcrumbListLabel" class="text-slate-800 font-semibold">Phê duyệt kiểm kê &amp; tiêu hủy</span>
                <span id="ppdBreadcrumbDetailSep" class="hidden text-slate-400"><i class="fa-solid fa-chevron-right text-[9px]"></i></span>
                <span id="ppdBreadcrumbDetailMa" class="hidden text-slate-900 font-bold"></span>
            </nav>
            <h1 id="ppdMainTitle" class="text-2xl font-bold text-slate-900 mt-1">Phê duyệt xử lý sau kiểm kê và tiêu hủy</h1>
            <p id="ppdPageDesc" class="text-sm text-slate-500 mt-1">Xem xét, phê duyệt hoặc từ chối biên bản xử lý chênh lệch kiểm kê, hàng hỏng và đề nghị tiêu hủy</p>
        </div>

        <div id="ppdHeaderActions" class="flex items-center gap-2.5 shrink-0">
            <button type="button" onclick="location.reload()"
                class="px-4 py-2 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold inline-flex items-center gap-2 shadow-2xs transition cursor-pointer">
                <i class="fa-solid fa-rotate-right text-slate-500"></i>
                <span>Tải lại danh sách</span>
            </button>
        </div>
    </div>

    <!-- MÀN HÌNH 1: BẢNG DANH SÁCH HỒ SƠ CHỜ DUYỆT & LỊCH SỬ -->
    <section id="ppdListViewSection" class="bg-white rounded-xl border border-slate-200/90 shadow-sm overflow-hidden">
        <div class="px-6 pt-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50/40">
            <div class="flex items-center gap-1 -mb-px" role="tablist">
                <button type="button" id="ppdTabPending" data-tab="pending" role="tab" aria-selected="true"
                    onclick="switchPpdTab('pending')"
                    class="ppd-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-amber-600 text-amber-700 flex items-center gap-2 transition cursor-pointer focus:outline-none">
                    <i class="fa-solid fa-file-signature text-sm"></i>
                    <span>Hồ sơ chờ phê duyệt</span>
                    <span id="ppdBadgePending" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 tabular-nums">0</span>
                </button>
                <button type="button" id="ppdTabHistory" data-tab="history" role="tab" aria-selected="false"
                    onclick="switchPpdTab('history')"
                    class="ppd-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-2 transition cursor-pointer focus:outline-none">
                    <i class="fa-solid fa-clock-rotate-left text-sm"></i>
                    <span>Lịch sử đã phê duyệt</span>
                    <span id="ppdBadgeHistory" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-200/80 text-slate-700 tabular-nums">0</span>
                </button>
            </div>

            <!-- Lọc loại hồ sơ & Tìm kiếm -->
            <div class="flex flex-wrap items-center gap-2.5 pb-2.5 w-full sm:w-auto">
                <select id="filterLoaiPhieu" onchange="onPpdFilterChange()"
                    class="px-3 py-2 text-xs font-medium border border-slate-200 rounded-lg bg-white text-slate-700 focus:outline-none focus:border-amber-500">
                    <option value="ALL">Tất cả loại hồ sơ</option>
                    <option value="CHENH_LECH">Biên bản xử lý chênh lệch</option>
                    <option value="TIEU_HUY">Đề nghị tiêu hủy</option>
                </select>

                <div class="relative flex-1 sm:w-64">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                    <input type="text" id="searchPhieuInput" oninput="onPpdFilterChange()"
                        placeholder="Tìm mã hồ sơ, mã lô, vị trí..."
                        class="w-full pl-8 pr-3 py-2 text-xs border border-slate-200 rounded-lg bg-white focus:outline-none focus:border-amber-500">
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse erp-table">
                <thead>
                    <tr>
                        <th class="py-3 pl-4 pr-2 whitespace-nowrap">Mã hồ sơ</th>
                        <th class="py-3 px-2 whitespace-nowrap">Loại hồ sơ</th>
                        <th class="py-3 px-2">Mã lô / Vị trí</th>
                        <th class="py-3 px-2">Kho</th>
                        <th class="py-3 px-2 text-right whitespace-nowrap">SL liên quan</th>
                        <th class="py-3 px-2 whitespace-nowrap">Ngày lập</th>
                        <th class="py-3 pl-2 pr-4 whitespace-nowrap">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100" id="phieuTableBody">
                    <!-- Render bằng JS -->
                </tbody>
            </table>
        </div>

        <div class="px-6 py-3.5 bg-white border-t border-slate-100 flex flex-wrap items-center justify-between gap-3 rounded-b-xl">
            <div id="ppdPaginationInfo" class="text-xs text-slate-500">
                Đang tải danh sách hồ sơ...
            </div>
            <div id="ppdPaginationControls" class="flex items-center gap-1.5">
                <!-- Render bằng JS -->
            </div>
        </div>
    </section>

    <!-- MÀN HÌNH 2: CHI TIẾT HỒ SƠ PHÊ DUYỆT (KHUNG ODOO/SAP) -->
    <section id="ppdDetailViewSection" class="hidden">
        <div id="ppdDetailContainer" class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
            <!-- Render bằng JS -->
        </div>
    </section>

</div>

<!-- ==================== KHUNG IN A4 CHUYÊN DỤNG ==================== -->
<div id="printPheDuyetArea" class="hidden"></div>

<!-- ==================== MODAL XÁC NHẬN PHÊ DUYỆT (CHUẨN MODULE 3) ==================== -->
<div id="confirmApproveModal" class="fixed inset-0 bg-slate-900/50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl border border-slate-200 max-w-md w-full overflow-hidden">
        <div class="px-6 py-4 bg-espresso-900 text-white flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-emerald-600 flex items-center justify-center text-white">
                    <i class="fa-solid fa-check-double text-sm"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold">Xác nhận phê duyệt hồ sơ</h3>
                    <p id="approveTargetLabel" class="text-[11px] text-amber-300"></p>
                </div>
            </div>
            <button type="button" onclick="closeApproveModal()" class="text-white/70 hover:text-white cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <div class="p-6 space-y-3 text-xs text-slate-600 leading-relaxed">
            <p id="approveConfirmQuestion" class="text-sm font-semibold text-slate-900"></p>
            <div id="approveConfirmImpact" class="p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 leading-relaxed"></div>
        </div>

        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex justify-end gap-2.5">
            <button type="button" onclick="closeApproveModal()"
                class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer">
                Hủy bỏ
            </button>
            <button type="button" id="btnSubmitApprove" onclick="submitApprove()"
                class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold inline-flex items-center gap-1.5 cursor-pointer shadow-sm">
                <i class="fa-solid fa-check"></i>
                <span>Xác nhận phê duyệt</span>
            </button>
        </div>
    </div>
</div>

<!-- ==================== MODAL NHẬP LÝ DO TỪ CHỐI (CHUẨN MODULE 3) ==================== -->
<div id="rejectReasonModal" class="fixed inset-0 bg-slate-900/50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl border border-slate-200 max-w-md w-full overflow-hidden">
        <div class="px-6 py-4 bg-espresso-900 text-white flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-rose-600 flex items-center justify-center text-white">
                    <i class="fa-solid fa-ban text-sm"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold">Từ chối phương án xử lý</h3>
                    <p id="rejectTargetLabel" class="text-[11px] text-amber-300"></p>
                </div>
            </div>
            <button type="button" onclick="closeRejectModal()" class="text-white/70 hover:text-white cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form id="rejectReasonForm" onsubmit="submitReject(event)" class="p-6 space-y-4 text-xs">
            <p class="text-slate-600 leading-relaxed">
                Khi từ chối, hồ sơ sẽ chuyển sang trạng thái <strong class="text-rose-700">Từ chối</strong>, giữ nguyên tồn kho và gửi thông báo đến Quản lý kho để điều chỉnh lại.
            </p>

            <div>
                <label for="inputLyDoTuChoi" class="block font-semibold text-slate-700 mb-1.5">
                    Lý do từ chối <span class="text-red-500">*</span>
                </label>
                <textarea id="inputLyDoTuChoi" name="lyDoTuChoi" rows="3" placeholder="Nhập lý do từ chối chi tiết để gửi lại cho Quản lý kho..."
                    class="w-full px-3.5 py-2 rounded-lg border border-slate-300 text-sm text-slate-800 focus:outline-none focus:border-rose-500"></textarea>
            </div>

            <div id="rejectFormError" class="hidden p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 font-medium"></div>

            <div class="pt-3 flex items-center justify-end gap-2.5 border-t border-slate-100">
                <button type="button" onclick="closeRejectModal()"
                    class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-semibold cursor-pointer">
                    Hủy bỏ
                </button>
                <button type="submit" id="btnSubmitReject"
                    class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold inline-flex items-center gap-1.5 cursor-pointer shadow-sm">
                    <i class="fa-solid fa-paper-plane"></i>
                    <span>Xác nhận từ chối</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== JAVASCRIPT XỬ LÝ GIAO DIỆN (100% CSDL REAL MYSQL) ==================== -->
<script>
    let rawPhieuList = <?= json_encode($danhSachPhieu, JSON_UNESCAPED_UNICODE) ?>;

    let ppdViewMode = 'list'; // 'list' | 'detail'
    let ppdCurrentPage = 1;
    const ppdPageSize = 10;
    let selectedHoSoId = '';

    // ==================== 1. TIỆN ÍCH CHỐNG XSS & ĐỊNH DẠNG ====================
    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function normalizeSearchText(str) {
        return String(str || '')
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function formatDateVN(dateStr) {
        if (!dateStr) return '—';
        const parts = String(dateStr).slice(0, 10).split('-');
        return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : escapeHtml(dateStr);
    }

    function renderStatusDot(trangThai) {
        const st = String(trangThai || 'Chờ duyệt').trim();
        let dotCls = 'bg-amber-500';
        let txtCls = 'text-amber-700 font-semibold';
        if (st === 'Đã duyệt') {
            dotCls = 'bg-emerald-500';
            txtCls = 'text-emerald-700 font-semibold';
        } else if (st === 'Từ chối') {
            dotCls = 'bg-rose-500';
            txtCls = 'text-rose-600 font-semibold';
        }
        return `
            <span class="inline-flex items-center gap-2 text-xs ${txtCls} whitespace-nowrap">
                <span class="w-2.5 h-2.5 rounded-full ${dotCls} shrink-0"></span>
                <span>${escapeHtml(st)}</span>
            </span>
        `;
    }

    function renderLoaiBadge(item) {
        if (item.loaiKey === 'TIEU_HUY') {
            return '<span class="text-xs font-semibold text-rose-600 whitespace-nowrap">Đề nghị tiêu hủy</span>';
        }
        return '<span class="text-xs font-semibold text-blue-600 whitespace-nowrap">Xử lý chênh lệch</span>';
    }

    function formatRelatedQty(item) {
        if (item.loaiKey === 'TIEU_HUY' || item.subLoaiKey === 'HANG_HONG') {
            return `<span class="text-rose-600 font-bold tabular-nums">-${Number(item.soLuongHong || 0).toLocaleString('vi-VN')}</span>`;
        }
        const diff = Number(item.soLuongChenhLech || 0);
        if (diff > 0) {
            return `<span class="text-blue-600 font-bold tabular-nums">+${diff.toLocaleString('vi-VN')}</span>`;
        }
        if (diff < 0) {
            return `<span class="text-rose-600 font-bold tabular-nums">${diff.toLocaleString('vi-VN')}</span>`;
        }
        return '<span class="text-slate-700 font-semibold tabular-nums">0</span>';
    }

    // ==================== 2. LỌC & PHÂN TRANG MÀN HÌNH 1 ====================
    function togglePpdFilterPopover(e) {
        if (e) e.stopPropagation();
        document.getElementById('ppdFilterPopover')?.classList.toggle('hidden');
    }

    function resetPpdFilters() {
        const fl = document.getElementById('filterLoaiPhieu');
        const fs = document.getElementById('filterTrangThaiPhieu');
        if (fl) fl.value = 'ALL';
        if (fs) fs.value = 'ALL';
        onPpdFilterChange();
    }

    function updatePpdFilterBadge() {
        const btn = document.getElementById('btnTogglePpdFilter');
        const lbl = document.getElementById('btnTogglePpdFilterLabel');
        if (!btn || !lbl) return;
        const l = document.getElementById('filterLoaiPhieu')?.value || 'ALL';
        const s = document.getElementById('filterTrangThaiPhieu')?.value || 'ALL';
        const count = (l !== 'ALL' ? 1 : 0) + (s !== 'ALL' ? 1 : 0);

        if (count > 0) {
            lbl.textContent = `Bộ lọc (${count})`;
            btn.className = 'px-3.5 py-2 text-xs font-semibold border border-amber-500 rounded-lg bg-amber-50 text-amber-800 inline-flex items-center gap-2 transition cursor-pointer whitespace-nowrap';
        } else {
            lbl.textContent = 'Bộ lọc';
            btn.className = 'px-3.5 py-2 text-xs font-semibold border border-slate-200 rounded-lg bg-white hover:bg-slate-50 text-slate-700 inline-flex items-center gap-2 transition cursor-pointer whitespace-nowrap';
        }
    }

    function onPpdFilterChange() {
        ppdCurrentPage = 1;
        updatePpdFilterBadge();
        renderPpdAll();
    }

    function goToPpdPage(p) {
        ppdCurrentPage = Math.max(1, p);
        renderPpdAll();
    }

    function selectPhieuRow(maHoSo) {
        selectedHoSoId = maHoSo;
        ppdViewMode = 'detail';
        renderPpdAll();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function backToPpdList() {
        ppdViewMode = 'list';
        renderPpdAll();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    let activePpdTab = 'pending';

    function switchPpdTab(tabName) {
        activePpdTab = tabName === 'history' ? 'history' : 'pending';
        ppdCurrentPage = 1;
        const isP = activePpdTab === 'pending';
        const btnP = document.getElementById('ppdTabPending');
        const btnH = document.getElementById('ppdTabHistory');
        const badgeP = document.getElementById('ppdBadgePending');
        const badgeH = document.getElementById('ppdBadgeHistory');
        const activeCls = 'ppd-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-amber-600 text-amber-700 flex items-center gap-2 transition cursor-pointer focus:outline-none';
        const inactiveCls = 'ppd-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-2 transition cursor-pointer focus:outline-none';
        if (btnP) { btnP.className = isP ? activeCls : inactiveCls; btnP.setAttribute('aria-selected', isP ? 'true' : 'false'); }
        if (btnH) { btnH.className = !isP ? activeCls : inactiveCls; btnH.setAttribute('aria-selected', !isP ? 'true' : 'false'); }
        if (badgeP) badgeP.className = 'px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums ' + (isP ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700');
        if (badgeH) badgeH.className = 'px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums ' + (!isP ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700');
        renderPpdTableAndPagination();
    }

    function getFilteredPhieuList() {
        const kw = normalizeSearchText(document.getElementById('searchPhieuInput')?.value || '');
        const loai = document.getElementById('filterLoaiPhieu')?.value || 'ALL';

        return (rawPhieuList || []).filter(item => {
            const st = String(item.trangThai || '').trim();
            if (activePpdTab === 'pending' && st !== 'Chờ duyệt') return false;
            if (activePpdTab === 'history' && st === 'Chờ duyệt') return false;
            if (loai !== 'ALL' && item.loaiKey !== loai) return false;

            if (kw !== '') {
                const hay = normalizeSearchText([
                    item.maHoSo || '',
                    item.loaiPhieu || '',
                    item.maLo || '',
                    item.maViTri || '',
                    item.tenKho || '',
                    item.nguyenNhan || '',
                    item.phuongAnXuLy || ''
                ].join(' '));
                if (!hay.includes(kw)) return false;
            }
            return true;
        });
    }

    function renderPpdTableAndPagination() {
        const tbody = document.getElementById('phieuTableBody');
        const infoEl = document.getElementById('ppdPaginationInfo');
        const ctrlEl = document.getElementById('ppdPaginationControls');
        if (!tbody) return;

        const pendingCount = (rawPhieuList || []).filter(item => String(item.trangThai || '').trim() === 'Chờ duyệt').length;
        const historyCount = (rawPhieuList || []).length - pendingCount;
        const badgeP = document.getElementById('ppdBadgePending');
        const badgeH = document.getElementById('ppdBadgeHistory');
        if (badgeP) badgeP.textContent = String(pendingCount);
        if (badgeH) badgeH.textContent = String(historyCount);

        const filtered = getFilteredPhieuList();
        const totalItems = filtered.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / ppdPageSize));
        if (ppdCurrentPage > totalPages) ppdCurrentPage = totalPages;

        const startIdx = (ppdCurrentPage - 1) * ppdPageSize;
        const pageItems = filtered.slice(startIdx, startIdx + ppdPageSize);

        if (pageItems.length === 0) {
            const emptyMsg = (activePpdTab === 'pending')
                ? 'Không có biên bản xử lý hoặc đề nghị tiêu hủy nào đang chờ duyệt.'
                : 'Chưa có hồ sơ đã phê duyệt hoặc từ chối phù hợp.';
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="py-10 text-center text-slate-500 text-sm">
                        <i class="fa-regular fa-folder-open text-2xl text-slate-300 block mb-2"></i>
                        ${escapeHtml(emptyMsg)}
                    </td>
                </tr>
            `;
        } else {
            tbody.innerHTML = pageItems.map(item => {
                const maHS = item.maHoSo || '';
                const isSelected = (maHS === selectedHoSoId);
                return `
                    <tr data-mahs="${escapeHtml(maHS)}"
                        class="ppd-list-row group cursor-pointer transition ${isSelected ? 'bg-amberbrand-50/90 font-medium' : 'hover:bg-slate-50'}">
                        <td class="py-3.5 pl-4 pr-2 font-semibold text-slate-900 whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <span class="w-1.5 h-4 rounded-sm ${isSelected ? 'bg-amberbrand-500' : 'bg-transparent'}"></span>
                                <span>${escapeHtml(maHS)}</span>
                            </div>
                        </td>
                        <td class="py-3.5 px-2 whitespace-nowrap">${renderLoaiBadge(item)}</td>
                        <td class="py-3.5 px-2 whitespace-normal">
                            <div class="font-medium text-slate-800">${escapeHtml(item.maLo || '—')}</div>
                            <div class="text-[11px] text-slate-500">Vị trí: ${escapeHtml(item.maViTri || '—')}</div>
                        </td>
                        <td class="py-3.5 px-2 whitespace-normal text-slate-700">${escapeHtml(item.tenKho || item.maKho || '—')}</td>
                        <td class="py-3.5 px-2 text-right whitespace-nowrap">${formatRelatedQty(item)}</td>
                        <td class="py-3.5 px-2 text-slate-600 whitespace-nowrap tabular-nums">${formatDateVN(item.ngayLap)}</td>
                        <td class="py-3.5 pl-2 pr-4 whitespace-nowrap">
                            <div class="flex items-center justify-between gap-2">
                                ${renderStatusDot(item.trangThai)}
                                <i class="fa-solid fa-chevron-right text-xs text-slate-300 group-hover:text-amberbrand-600 transition"></i>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');

            tbody.querySelectorAll('.ppd-list-row').forEach(tr => {
                tr.addEventListener('click', function() {
                    selectPhieuRow(this.getAttribute('data-mahs') || '');
                });
            });
        }

        const fromNum = totalItems === 0 ? 0 : startIdx + 1;
        const toNum = Math.min(startIdx + ppdPageSize, totalItems);
        if (infoEl) infoEl.textContent = `Hiển thị ${fromNum}–${toNum} trên tổng số ${totalItems} hồ sơ`;

        if (ctrlEl) {
            if (totalPages <= 1) {
                ctrlEl.innerHTML = '';
            } else {
                let html = `
                    <button type="button" onclick="goToPpdPage(${ppdCurrentPage - 1})" ${ppdCurrentPage === 1 ? 'disabled' : ''}
                        class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium flex items-center gap-1 ${ppdCurrentPage === 1 ? 'text-slate-300 cursor-not-allowed' : 'bg-white text-slate-600 hover:bg-slate-50 cursor-pointer'}">
                        <i class="fa-solid fa-chevron-left text-[10px]"></i><span>Trước</span>
                    </button>
                `;
                for (let p = 1; p <= totalPages; p++) {
                    const cls = p === ppdCurrentPage
                        ? 'bg-amberbrand-500 text-white border-amberbrand-500 font-bold shadow-2xs'
                        : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50 font-medium';
                    html += `<button type="button" onclick="goToPpdPage(${p})" class="w-8 h-8 rounded-lg border text-xs transition cursor-pointer ${cls}">${p}</button>`;
                }
                html += `
                    <button type="button" onclick="goToPpdPage(${ppdCurrentPage + 1})" ${ppdCurrentPage === totalPages ? 'disabled' : ''}
                        class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium flex items-center gap-1 ${ppdCurrentPage === totalPages ? 'text-slate-300 cursor-not-allowed' : 'bg-white text-slate-600 hover:bg-slate-50 cursor-pointer'}">
                        <span>Sau</span><i class="fa-solid fa-chevron-right text-[10px]"></i>
                    </button>
                `;
                ctrlEl.innerHTML = html;
            }
        }
    }

    // ==================== 3. MÀN HÌNH 2: CHI TIẾT HỒ SƠ PHÊ DUYỆT ====================
    function renderPpdDetailView() {
        const container = document.getElementById('ppdDetailContainer');
        if (!container) return;

        const item = rawPhieuList.find(x => x.maHoSo === selectedHoSoId);
        if (!item) return;

        const isPending = (String(item.trangThai || '').trim() === 'Chờ duyệt');
        const items = Array.isArray(item.chiTietItems) ? item.chiTietItems : [];
        const sysQty = Number(item.soLuongTheoSoSach || 0);
        const actQty = Number(item.soLuongThucTe || 0);
        const diffQty = Number(item.soLuongChenhLech || 0);
        const hongQty = Number(item.soLuongHong || 0);

        const detailTableHtml = items.length === 0 ? `
            <div class="px-6 pb-6">
                <div class="py-6 px-4 text-center rounded-lg border border-dashed border-slate-200 bg-slate-50/70 text-xs text-slate-500">
                    Không có dòng chi tiết lô hàng đính kèm trong hồ sơ này.
                </div>
            </div>
        ` : `
            <div class="overflow-x-auto border-t border-slate-100">
                <table class="w-full text-left border-collapse erp-table">
                    <thead>
                        <tr>
                            <th class="py-2.5 pl-6 pr-2">Mã lô</th>
                            <th class="py-2.5 px-2">Tên hàng hóa</th>
                            <th class="py-2.5 px-2 whitespace-nowrap">Vị trí kệ</th>
                            <th class="py-2.5 px-2 text-right whitespace-nowrap">SL sổ sách</th>
                            <th class="py-2.5 px-2 text-right whitespace-nowrap">SL thực tế</th>
                            <th class="py-2.5 px-2 text-right whitespace-nowrap">Chênh lệch</th>
                            <th class="py-2.5 pl-2 pr-6">Ghi chú / Giải trình</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        ${items.map(ct => {
                            const dvt = escapeHtml(ct.donViTinh || '');
                            const d = Number(ct.soLuongChenhLech || 0);
                            const dCls = d > 0 ? 'text-blue-600' : (d < 0 ? 'text-rose-600' : 'text-slate-700');
                            const dText = (d > 0 ? '+' : '') + d.toLocaleString('vi-VN') + (dvt ? ' ' + dvt : '');
                            return `
                                <tr class="hover:bg-amberbrand-50/50 transition">
                                    <td class="py-3 pl-6 pr-2 font-semibold text-slate-900 whitespace-nowrap">${escapeHtml(ct.maLo || '—')}</td>
                                    <td class="py-3 px-2 font-medium text-slate-800">${escapeHtml(ct.tenHang || '—')}</td>
                                    <td class="py-3 px-2 text-slate-600 whitespace-nowrap">${escapeHtml(ct.maViTri || '—')}</td>
                                    <td class="py-3 px-2 text-right whitespace-nowrap tabular-nums">${Number(ct.soLuongTheoHeThong || 0).toLocaleString('vi-VN')} ${dvt}</td>
                                    <td class="py-3 px-2 text-right font-semibold text-slate-900 whitespace-nowrap tabular-nums">${Number(ct.soLuongThucTe || 0).toLocaleString('vi-VN')} ${dvt}</td>
                                    <td class="py-3 px-2 text-right font-bold ${dCls} whitespace-nowrap tabular-nums">${dText}</td>
                                    <td class="py-3 pl-2 pr-6 text-slate-600">${escapeHtml(ct.ghiChu || '—')}</td>
                                </tr>
                            `;
                        }).join('')}
                    </tbody>
                </table>
            </div>
        `;

        container.innerHTML = `
            <!-- TẦNG TRÊN: 2 CỘT CHIA TỶ LỆ 7/5 TRONG CÙNG 1 KHUNG -->
            <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-100">
                <!-- Trái (7/12): Thông tin hồ sơ & Phương án -->
                <div class="lg:col-span-7 p-6">
                    <h2 class="text-sm font-bold text-slate-800 flex items-center gap-2 mb-5">
                        <i class="fa-regular fa-file-lines text-amber-600"></i>
                        Thông tin hồ sơ &amp; Phương án đề xuất
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-4 text-sm">
                        <div class="pb-3 border-b border-slate-100">
                            <span class="text-xs font-medium text-slate-500 block">Mã hồ sơ</span>
                            <span class="text-sm font-bold text-slate-900 mt-1 block">${escapeHtml(item.maHoSo)}</span>
                        </div>
                        <div class="pb-3 border-b border-slate-100">
                            <span class="text-xs font-medium text-slate-500 block">Loại hồ sơ</span>
                            <div class="mt-1">${renderLoaiBadge(item)}</div>
                        </div>
                        <div class="pb-3 border-b border-slate-100">
                            <span class="text-xs font-medium text-slate-500 block">Kho liên quan</span>
                            <span class="text-sm font-medium text-slate-800 mt-1 block">${escapeHtml(item.tenKho || item.maKho || '—')}</span>
                        </div>
                        <div class="pb-3 border-b border-slate-100">
                            <span class="text-xs font-medium text-slate-500 block">Người lập / Ngày lập</span>
                            <span class="text-sm font-medium text-slate-800 mt-1 block">${escapeHtml(item.nguoiLap || '—')} • ${formatDateVN(item.ngayLap)}</span>
                        </div>
                        <div class="pt-0.5">
                            <span class="text-xs font-medium text-slate-500 block">${item.loaiKey === 'TIEU_HUY' ? 'Lý do tiêu hủy' : 'Nguyên nhân'}</span>
                            <p class="text-sm text-slate-800 mt-1 leading-relaxed">${escapeHtml(item.nguyenNhan || '—')}</p>
                        </div>
                        <div class="pt-0.5">
                            <span class="text-xs font-medium text-slate-500 block">Phương án xử lý đề xuất</span>
                            <p class="text-sm font-medium text-slate-800 mt-1 leading-relaxed">${escapeHtml(item.phuongAnXuLy || '—')}</p>
                        </div>
                    </div>
                </div>

                <!-- Phải (5/12): Tổng hợp số liệu & Quyết định -->
                <div class="lg:col-span-5 p-6 bg-slate-50/30 flex flex-col justify-between space-y-4">
                    <div>
                        <div class="flex items-center justify-between mb-4 gap-2">
                            <h2 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                                <i class="fa-solid fa-scale-balanced text-amber-600"></i>
                                Số liệu đối soát
                            </h2>
                            ${renderStatusDot(item.trangThai)}
                        </div>

                        <div class="p-4 rounded-xl bg-amber-50/70 border border-amber-200/70 mb-4">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-medium text-slate-600 block">
                                    ${item.loaiKey === 'TIEU_HUY' ? 'Số lượng đề nghị tiêu hủy' : 'Tổng chênh lệch ghi nhận'}
                                </span>
                                ${item.loaiKey === 'TIEU_HUY' ? (
                                    String(item.trangThai || '').trim() === 'Từ chối'
                                        ? '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap"><i class="fa-solid fa-lock-open text-[10px]"></i> Đã mở khóa</span>'
                                        : '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100/80 text-amber-800 border border-amber-300 whitespace-nowrap"><i class="fa-solid fa-lock text-[10px]"></i> Đang khóa</span>'
                                ) : ''}
                            </div>
                            <div class="mt-1 text-2xl font-bold tabular-nums ${diffQty < 0 || item.loaiKey === 'TIEU_HUY' ? 'text-rose-700' : 'text-blue-700'}">
                                ${item.loaiKey === 'TIEU_HUY'
                                    ? hongQty.toLocaleString('vi-VN')
                                    : ((diffQty > 0 ? '+' : '') + diffQty.toLocaleString('vi-VN'))}
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="p-3 rounded-lg bg-white border border-slate-200/80">
                                <span class="text-xs font-medium text-slate-500 block">SL theo sổ sách</span>
                                <span class="text-base font-bold text-slate-900 mt-0.5 block tabular-nums">${sysQty.toLocaleString('vi-VN')}</span>
                            </div>
                            <div class="p-3 rounded-lg bg-white border border-slate-200/80">
                                <span class="text-xs font-medium text-slate-500 block">SL thực tế</span>
                                <span class="text-base font-bold text-blue-700 mt-0.5 block tabular-nums">${actQty.toLocaleString('vi-VN')}</span>
                            </div>
                        </div>
                    </div>

                    ${item.lyDoTuChoi ? `
                        <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-xs">
                            <div class="font-bold text-rose-700 uppercase text-[11px]">Lý do từ chối đã ghi nhận</div>
                            <div class="mt-1 text-rose-800 leading-relaxed">${escapeHtml(item.lyDoTuChoi)}</div>
                        </div>
                    ` : ''}
                </div>
            </div>

            <!-- TẦNG GIỮA: CHI TIẾT LÔ & VỊ TRÍ -->
            <div class="border-t border-slate-200/80">
                <div class="px-6 py-4 flex items-center justify-between bg-white">
                    <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <i class="fa-solid fa-boxes-stacked text-amber-600"></i>
                        Chi tiết lô hàng &amp; Vị trí liên quan
                    </h3>
                    <span class="text-xs font-medium text-slate-500">${items.length} dòng chi tiết</span>
                </div>
                ${detailTableHtml}
            </div>

            <!-- THANH ĐÁY KHUNG (FOOTER BAR): HÀNH ĐỘNG PHÊ DUYỆT -->
            <div class="px-6 py-3.5 bg-slate-50/80 border-t border-slate-200/80 flex flex-wrap items-center justify-between gap-2.5">
                <button type="button" onclick="backToPpdList()"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50 transition cursor-pointer">
                    <i class="fa-solid fa-arrow-left text-slate-500"></i>
                    <span>Quay lại danh sách</span>
                </button>

                <div class="flex flex-wrap items-center gap-2.5">
                    <button type="button" onclick="printPhieuPheDuyet()"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50 transition cursor-pointer">
                        <i class="fa-solid fa-print text-slate-500"></i>
                        <span>In hồ sơ</span>
                    </button>

                    ${isPending ? `
                        <button type="button" onclick="openRejectModal()"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg border border-rose-300 bg-rose-50 hover:bg-rose-600 hover:text-white text-rose-700 text-xs font-semibold transition cursor-pointer">
                            <i class="fa-solid fa-xmark"></i>
                            <span>Từ chối</span>
                        </button>
                        <button type="button" onclick="openApproveModal()"
                            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-2xs transition cursor-pointer">
                            <i class="fa-solid fa-check"></i>
                            <span>Phê duyệt</span>
                        </button>
                    ` : ''}
                </div>
            </div>
        `;
    }

    function renderPpdAll() {
        const listEl = document.getElementById('ppdListViewSection');
        const detailEl = document.getElementById('ppdDetailViewSection');
        const bcList = document.getElementById('ppdBreadcrumbListLabel');
        const bcSep = document.getElementById('ppdBreadcrumbDetailSep');
        const bcMa = document.getElementById('ppdBreadcrumbDetailMa');
        const mainTitle = document.getElementById('ppdMainTitle');
        const pageDesc = document.getElementById('ppdPageDesc');
        const headerActions = document.getElementById('ppdHeaderActions');

        if (ppdViewMode === 'detail' && selectedHoSoId) {
            const item = rawPhieuList.find(x => x.maHoSo === selectedHoSoId);
            if (listEl) listEl.classList.add('hidden');
            if (detailEl) {
                detailEl.classList.remove('hidden', 'view-transition-in');
                void detailEl.offsetWidth;
                detailEl.classList.add('view-transition-in');
            }
            if (bcList) {
                bcList.className = 'hover:text-amberbrand-600 font-medium cursor-pointer transition';
                bcList.onclick = backToPpdList;
            }
            if (bcSep) bcSep.classList.remove('hidden');
            if (bcMa) {
                bcMa.classList.remove('hidden');
                bcMa.textContent = selectedHoSoId;
            }
            if (item && mainTitle) {
                mainTitle.textContent = `${item.loaiPhieu} (${item.maHoSo})`;
            }
            if (pageDesc) pageDesc.classList.add('hidden');
            if (headerActions) headerActions.classList.add('hidden');
            renderPpdDetailView();
        } else {
            if (detailEl) detailEl.classList.add('hidden');
            if (listEl) listEl.classList.remove('hidden');
            if (bcList) {
                bcList.className = 'text-slate-800 font-semibold';
                bcList.onclick = null;
            }
            if (bcSep) bcSep.classList.add('hidden');
            if (bcMa) bcMa.classList.add('hidden');
            if (mainTitle) mainTitle.textContent = 'Phê duyệt xử lý sau kiểm kê và tiêu hủy';
            if (pageDesc) pageDesc.classList.remove('hidden');
            if (headerActions) headerActions.classList.remove('hidden');
            renderPpdTableAndPagination();
        }
    }

    // ==================== 4. MODAL PHÊ DUYỆT & TỪ CHỐI ====================
    function openApproveModal() {
        const item = rawPhieuList.find(x => x.maHoSo === selectedHoSoId);
        if (!item) return;

        document.getElementById('approveTargetLabel').textContent = `${item.loaiPhieu} — ${item.maHoSo}`;
        document.getElementById('approveConfirmQuestion').textContent = `Bạn có chắc chắn muốn phê duyệt hồ sơ ${item.maHoSo}?`;
        document.getElementById('approveConfirmImpact').textContent = (item.loaiKey === 'TIEU_HUY')
            ? 'Trạng thái đề nghị tiêu hủy sẽ chuyển thành "Đã duyệt", giữ nguyên trạng thái khóa lô hàng và chờ thủ kho lập phiếu xuất tiêu hủy.'
            : 'Trạng thái biên bản sẽ chuyển thành "Đã duyệt" và hệ thống sẽ tự động cập nhật tồn kho sổ sách theo số lượng thực tế đã kiểm đếm.';
        document.getElementById('confirmApproveModal')?.classList.remove('hidden');
    }

    function closeApproveModal() {
        document.getElementById('confirmApproveModal')?.classList.add('hidden');
    }

    async function submitApprove() {
        const item = rawPhieuList.find(x => x.maHoSo === selectedHoSoId);
        if (!item) return;

        const btn = document.getElementById('btnSubmitApprove');
        const orig = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Đang xử lý...</span>';

        const body = new URLSearchParams();
        body.append('action', 'pheDuyetPhieu');
        body.append('maHoSo', item.maHoSo);
        body.append('loaiPhieu', item.loaiKey);
        body.append('csrf_token', window.csrfToken || '');

        try {
            const response = await fetch('index.php?page=vPhieuPheDuyet&action=pheDuyetPhieu', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString()
            });
            const res = await response.json();
            closeApproveModal();

            if (res.success) {
                item.trangThai = res.trangThai || 'Đã duyệt';
                if (typeof showToast === 'function') showToast(res.message || 'Phê duyệt thành công!', 'success');
                renderPpdAll();
            } else {
                if (typeof showToast === 'function') showToast(res.message || 'Không thể phê duyệt hồ sơ!', 'error');
            }
        } catch (err) {
            closeApproveModal();
            if (typeof showToast === 'function') showToast('Không thể phê duyệt do mất kết nối mạng.', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = orig;
        }
    }

    function openRejectModal() {
        const item = rawPhieuList.find(x => x.maHoSo === selectedHoSoId);
        if (!item) return;

        document.getElementById('rejectTargetLabel').textContent = `${item.loaiPhieu} — ${item.maHoSo}`;
        document.getElementById('inputLyDoTuChoi').value = '';
        const errEl = document.getElementById('rejectFormError');
        if (errEl) {
            errEl.classList.add('hidden');
            errEl.textContent = '';
        }
        document.getElementById('rejectReasonModal')?.classList.remove('hidden');
        document.getElementById('inputLyDoTuChoi').focus();
    }

    function closeRejectModal() {
        document.getElementById('rejectReasonModal')?.classList.add('hidden');
    }

    async function submitReject(e) {
        e.preventDefault();
        const item = rawPhieuList.find(x => x.maHoSo === selectedHoSoId);
        if (!item) return;

        const lyDo = document.getElementById('inputLyDoTuChoi').value.trim();
        const errEl = document.getElementById('rejectFormError');
        if (!lyDo) {
            if (errEl) {
                errEl.textContent = 'Vui lòng nhập lý do từ chối trước khi xác nhận.';
                errEl.classList.remove('hidden');
            }
            return;
        }

        const btn = document.getElementById('btnSubmitReject');
        const orig = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Đang xử lý...</span>';

        const body = new URLSearchParams();
        body.append('action', 'tuChoiPhieu');
        body.append('maHoSo', item.maHoSo);
        body.append('loaiPhieu', item.loaiKey);
        body.append('lyDoTuChoi', lyDo);
        body.append('csrf_token', window.csrfToken || '');

        try {
            const response = await fetch('index.php?page=vPhieuPheDuyet&action=tuChoiPhieu', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString()
            });
            const res = await response.json();

            if (res.success) {
                item.trangThai = res.trangThai || 'Từ chối';
                item.lyDoTuChoi = lyDo;
                closeRejectModal();
                if (typeof showToast === 'function') showToast(res.message || 'Đã từ chối hồ sơ!', 'success');
                renderPpdAll();
            } else {
                if (errEl) {
                    errEl.textContent = res.message || 'Không thể từ chối hồ sơ!';
                    errEl.classList.remove('hidden');
                }
            }
        } catch (err) {
            if (errEl) {
                errEl.textContent = 'Không thể từ chối do mất kết nối mạng.';
                errEl.classList.remove('hidden');
            }
        } finally {
            btn.disabled = false;
            btn.innerHTML = orig;
        }
    }

    // ==================== 5. IN HỒ SƠ PHÊ DUYỆT (A4 SẠCH) ====================
    function printPhieuPheDuyet() {
        const printEl = document.getElementById('printPheDuyetArea');
        const item = rawPhieuList.find(x => x.maHoSo === selectedHoSoId);
        if (!printEl || !item) return;

        const items = Array.isArray(item.chiTietItems) ? item.chiTietItems : [];
        const rowsHtml = items.map((ct, idx) => {
            const dvt = escapeHtml(ct.donViTinh || '');
            const d = Number(ct.soLuongChenhLech || 0);
            const dText = (d > 0 ? '+' : '') + d.toLocaleString('vi-VN') + (dvt ? ' ' + dvt : '');
            return `
                <tr>
                    <td style="text-align:center;">${idx + 1}</td>
                    <td style="font-weight:600; white-space:nowrap;">${escapeHtml(ct.maLo || '—')}</td>
                    <td>${escapeHtml(ct.tenHang || '—')}</td>
                    <td style="white-space:nowrap;">${escapeHtml(ct.maViTri || '—')}</td>
                    <td style="text-align:right; white-space:nowrap;">${Number(ct.soLuongTheoHeThong || 0).toLocaleString('vi-VN')} ${dvt}</td>
                    <td style="text-align:right; white-space:nowrap;">${Number(ct.soLuongThucTe || 0).toLocaleString('vi-VN')} ${dvt}</td>
                    <td style="text-align:right; font-weight:600; white-space:nowrap;">${dText}</td>
                    <td>${escapeHtml(ct.ghiChu || '—')}</td>
                </tr>
            `;
        }).join('');

        printEl.innerHTML = `
            <div style="margin-bottom:8px; border-bottom:1.5px solid #0f172a; padding-bottom:6px; display:flex; justify-content:space-between; align-items:flex-end;">
                <div>
                    <div style="font-size:15px; font-weight:800; text-transform:uppercase;">HỒ SƠ PHÊ DUYỆT ${escapeHtml(item.loaiPhieu)}</div>
                    <div style="font-size:11.5px; font-weight:600; color:#334155; margin-top:1px;">Mã hồ sơ: ${escapeHtml(item.maHoSo)}</div>
                </div>
                <div style="text-align:right; font-size:10.5px; color:#475569;">
                    <div>Ngày lập: <strong>${formatDateVN(item.ngayLap)}</strong></div>
                    <div>Trạng thái: <strong>${escapeHtml(item.trangThai)}</strong></div>
                </div>
            </div>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:4px 20px; margin-bottom:8px; font-size:10.5px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:6px; padding:6px 10px;">
                <div><strong>Kho:</strong> ${escapeHtml(item.tenKho || item.maKho || '—')}</div>
                <div><strong>Người lập:</strong> ${escapeHtml(item.nguoiLap || '—')}</div>
                <div><strong>Nguyên nhân / Lý do:</strong> ${escapeHtml(item.nguyenNhan || '—')}</div>
                <div><strong>Phương án đề xuất:</strong> ${escapeHtml(item.phuongAnXuLy || '—')}</div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th style="text-align:center; width:32px;">STT</th>
                        <th>Mã lô</th>
                        <th>Tên hàng hóa</th>
                        <th>Vị trí</th>
                        <th style="text-align:right;">SL sổ sách</th>
                        <th style="text-align:right;">SL thực tế</th>
                        <th style="text-align:right;">Chênh lệch</th>
                        <th>Ghi chú</th>
                    </tr>
                </thead>
                <tbody>
                    ${rowsHtml || '<tr><td colspan="8" style="text-align:center; padding:10px;">Không có dòng chi tiết.</td></tr>'}
                </tbody>
            </table>

            <div style="display:grid; grid-template-columns:1fr 1fr; gap:24px; margin-top:14px; text-align:center; font-size:10.5px; break-inside:avoid;">
                <div>
                    <div style="font-weight:700;">Quản lý kho (Người đề xuất)</div>
                    <div style="color:#64748b; font-size:9.5px;">(Ký, ghi rõ họ tên)</div>
                    <div style="height:34px;"></div>
                </div>
                <div>
                    <div style="font-weight:700;">Ban Giám đốc phê duyệt</div>
                    <div style="color:#64748b; font-size:9.5px;">(Ký, ghi rõ họ tên)</div>
                    <div style="height:34px;"></div>
                </div>
            </div>
        `;
        window.print();
    }

    // ==================== 6. KHỞI CHẠY GIAO DIỆN ====================
    function initPhieuPheDuyetView() {
        updatePpdFilterBadge();
        renderPpdAll();

        document.addEventListener('click', function(e) {
            const wrap = document.getElementById('ppdFilterWrapper');
            const pop  = document.getElementById('ppdFilterPopover');
            if (pop && !pop.classList.contains('hidden') && wrap && !wrap.contains(e.target)) {
                pop.classList.add('hidden');
            }
        });

        document.getElementById('confirmApproveModal')?.addEventListener('click', function(e) {
            if (e.target === this) closeApproveModal();
        });
        document.getElementById('rejectReasonModal')?.addEventListener('click', function(e) {
            if (e.target === this) closeRejectModal();
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && ppdViewMode === 'detail') {
                const m1 = document.getElementById('confirmApproveModal');
                const m2 = document.getElementById('rejectReasonModal');
                if ((m1 && !m1.classList.contains('hidden')) || (m2 && !m2.classList.contains('hidden'))) {
                    return;
                }
                backToPpdList();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPhieuPheDuyetView);
    } else {
        initPhieuPheDuyetView();
    }
</script>
