<?php
/**
 * =========================================================================
 * VIEW: vNguyenLieu.php
 * Chức năng: Quản lý danh mục nguyên liệu
 * Use Case: UC 1.2 (CN002) - Quản lý danh mục nguyên liệu
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Kiến trúc: Đồng bộ 100% chuẩn BiscuitWMS ERP (vThanhPham.php)
 * =========================================================================
 */
?>
<style>
    /* Styling bảng chuẩn ERP của BiscuitWMS */
    .erp-table th {
        background-color: #f8fafc;
        color: #64748b;
        font-weight: 600;
        font-size: 0.8125rem;
        border-bottom: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .erp-table td {
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.875rem;
        color: #1e293b;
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
    .border-espresso-950 { border-color: #1f1108; }
</style>

<!-- ==================== NỘI DUNG CHÍNH GIAO DIỆN NGUYÊN LIỆU ==================== -->
<div class="max-w-7xl mx-auto space-y-5 pb-6">

    <!-- Tiêu đề chức năng + Nút hành động (Header động theo List / Detail) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
                <span>Quản lý Nguyên liệu</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <span id="nlBreadcrumbListLabel" class="font-semibold text-slate-800">Danh mục nguyên liệu</span>
                <span id="nlBreadcrumbDetailSep" class="hidden text-slate-400"><i class="fa-solid fa-chevron-right text-[9px]"></i></span>
                <span id="nlBreadcrumbDetailMa" class="hidden font-semibold text-slate-800"></span>
            </nav>
            <div class="flex flex-wrap items-center gap-3">
                <h1 id="nlMainTitle" class="text-2xl font-bold text-slate-900 mt-1">Quản lý nguyên liệu</h1>
            </div>
            <p id="nlPageDesc" class="text-sm text-slate-500 mt-1">Quản lý danh mục nguyên liệu sản xuất, điều kiện bảo quản (nhiệt độ / độ ẩm) và định mức tồn tối thiểu</p>
        </div>

        <div id="nlHeaderActions" class="flex items-center gap-2.5 shrink-0">
            <button type="button" onclick="exportMaterialsExcel()"
                class="px-3.5 py-2.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold flex items-center gap-2 shadow-2xs transition cursor-pointer">
                <i class="fa-solid fa-file-excel text-emerald-600"></i>
                <span>Xuất Excel</span>
            </button>
            <button type="button" onclick="openCreateModal()"
                class="px-4 py-2.5 rounded-lg bg-amberbrand-500 hover:bg-amberbrand-600 text-white text-sm font-semibold flex items-center gap-2 shadow-sm transition cursor-pointer">
                <i class="fa-solid fa-plus"></i>
                <span>Thêm nguyên liệu mới</span>
            </button>
        </div>
    </div>

    <!-- MÀN HÌNH 1: Bảng danh sách nguyên liệu (Full-width) -->
    <div id="nlListViewSection" class="bg-white rounded-xl border border-slate-200/90 shadow-sm">
        <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 rounded-t-xl">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-list-check text-amber-600 text-base"></i>
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wide">DANH SÁCH NGUYÊN LIỆU HIỆN CÓ</h2>
            </div>

            <!-- Bộ lọc (Popover) & Tìm kiếm -->
            <div class="flex items-center gap-2.5 w-full sm:w-auto">
                <div class="relative" id="nlFilterWrapper">
                    <button type="button" id="btnToggleNlFilter" onclick="toggleNlFilterPopover(event)"
                        class="px-3.5 py-2 text-xs font-semibold border border-slate-200 rounded-lg bg-white hover:bg-slate-50 text-slate-700 inline-flex items-center gap-2 transition cursor-pointer whitespace-nowrap">
                        <i class="fa-solid fa-sliders text-[11px]"></i>
                        <span id="btnToggleNlFilterLabel">Bộ lọc</span>
                        <i class="fa-solid fa-chevron-down text-[10px] text-slate-400"></i>
                    </button>

                    <div id="nlFilterPopover" class="hidden absolute right-0 mt-2 w-72 bg-white rounded-xl border border-slate-200 shadow-xl p-4 z-30 space-y-3.5">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                            <span class="text-xs font-bold text-slate-800 uppercase tracking-wide">Bộ lọc nguyên liệu</span>
                            <button type="button" onclick="resetNlFilters()" class="text-xs font-semibold text-amberbrand-600 hover:text-amberbrand-700 cursor-pointer">Đặt lại</button>
                        </div>

                        <div>
                            <label for="filterStorage" class="block text-xs font-medium text-slate-600 mb-1">Loại kho bảo quản</label>
                            <select id="filterStorage" onchange="onFilterChange()"
                                class="w-full px-3 py-2 text-xs font-medium border border-slate-200 rounded-lg bg-slate-50/70 focus:bg-white text-slate-700 focus:outline-none focus:border-amberbrand-500">
                                <option value="ALL">Tất cả loại kho</option>
                                <option value="Kho khô">Kho khô</option>
                                <option value="Kho mát">Kho mát</option>
                                <option value="Kho lạnh">Kho lạnh</option>
                            </select>
                        </div>

                        <div>
                            <label for="filterStatus" class="block text-xs font-medium text-slate-600 mb-1">Trạng thái sử dụng</label>
                            <select id="filterStatus" onchange="onFilterChange()"
                                class="w-full px-3 py-2 text-xs font-medium border border-slate-200 rounded-lg bg-slate-50/70 focus:bg-white text-slate-700 focus:outline-none focus:border-amberbrand-500">
                                <option value="ALL">Tất cả trạng thái</option>
                                <option value="Hoạt động">Hoạt động</option>
                                <option value="Ngừng sử dụng">Ngừng sử dụng</option>
                            </select>
                        </div>

                        <div>
                            <label for="filterStock" class="block text-xs font-medium text-slate-600 mb-1">Mức tồn kho</label>
                            <select id="filterStock" onchange="onFilterChange()"
                                class="w-full px-3 py-2 text-xs font-medium border border-slate-200 rounded-lg bg-slate-50/70 focus:bg-white text-slate-700 focus:outline-none focus:border-amberbrand-500">
                                <option value="ALL">Tất cả mức tồn</option>
                                <option value="BELOW_MIN">Dưới định mức tối thiểu</option>
                                <option value="ZERO">Hết tồn kho (0)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="relative flex-1 sm:w-64">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                    <input type="text" id="searchInput" oninput="onFilterChange()"
                        placeholder="Tìm mã NL, tên nguyên liệu..."
                        class="w-full pl-8 pr-3 py-2 text-xs border border-slate-200 rounded-lg bg-slate-50/70 focus:bg-white focus:outline-none focus:border-amberbrand-500">
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse erp-table text-[13px]">
                <thead>
                    <tr>
                        <th class="py-3.5 pl-4 pr-2.5 whitespace-nowrap">Mã NL</th>
                        <th class="py-3.5 px-2.5">Tên nguyên liệu</th>
                        <th class="py-3.5 px-2.5 whitespace-nowrap">Loại kho bảo quản</th>
                        <th class="py-3.5 px-2.5 whitespace-nowrap">ĐVT</th>
                        <th class="py-3.5 px-2.5 whitespace-nowrap">Điều kiện bảo quản</th>
                        <th class="py-3.5 px-2.5 text-right whitespace-nowrap">Định mức tối thiểu</th>
                        <th class="py-3.5 px-2.5 text-right whitespace-nowrap">Tồn kho</th>
                        <th class="py-3.5 pl-2.5 pr-4 whitespace-nowrap">Trạng thái</th>
                    </tr>
                </thead>
                <tbody id="materialTableBody" class="divide-y divide-slate-100">
                    <!-- Render bằng JS -->
                </tbody>
            </table>
        </div>

        <!-- Thanh phân trang chuẩn -->
        <div class="px-6 py-3.5 bg-white border-t border-slate-100 flex flex-wrap items-center justify-between gap-3 rounded-b-xl">
            <div id="paginationInfo" class="text-xs text-slate-500">
                Đang tải danh sách nguyên liệu...
            </div>
            <div id="paginationControls" class="flex items-center gap-1.5">
                <!-- Render bằng JS -->
            </div>
        </div>
    </div>

    <!-- MÀN HÌNH 2: CHI TIẾT NGUYÊN LIỆU (KHUNG THỐNG NHẤT CHUẨN ODOO/SAP) -->
    <div id="nlDetailViewSection" class="hidden">
        <div id="detailCardsContainer" class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
            <!-- Render bằng JS -->
        </div>
    </div>

</div>

<!-- ==================== MODAL THÊM / CHỈNH SỬA NGUYÊN LIỆU ==================== -->
<div id="materialFormModal" class="fixed inset-0 bg-slate-900/50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl border border-slate-200 max-w-2xl w-full overflow-hidden">
        <div class="px-6 py-4 bg-espresso-900 text-white flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-amberbrand-500 flex items-center justify-center text-white">
                    <i class="fa-solid fa-wheat-awn text-sm"></i>
                </div>
                <div>
                    <h3 id="modalHeaderTitle" class="text-base font-bold">Thêm nguyên liệu mới</h3>
                    <p id="modalHeaderSubtitle" class="text-[11px] text-amber-300">Khai báo thông tin Master Data nguyên liệu & tiêu chuẩn bảo quản</p>
                </div>
            </div>
            <button type="button" onclick="closeMaterialFormModal()" class="text-white/70 hover:text-white cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form id="materialForm" onsubmit="submitMaterialForm(event)" class="p-6 space-y-4 text-sm">
            <!-- Hộp thông báo lỗi validation -->
            <div id="formErrorBanner" class="hidden p-3.5 rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs flex items-start gap-2.5">
                <i class="fa-solid fa-circle-exclamation text-red-500 text-sm mt-0.5"></i>
                <div id="formErrorText" class="font-medium"></div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="sm:col-span-2">
                    <div class="flex items-center justify-between h-5 mb-1.5">
                        <label for="fieldTenNL" class="text-xs font-semibold text-slate-700">
                            Tên nguyên liệu <span class="text-red-500">*</span>
                        </label>
                    </div>
                    <input type="text" id="fieldTenNL" placeholder="VD: Bột mì đa dụng thượng hạng số 8"
                        class="w-full h-10 px-3.5 py-2 border border-slate-300 rounded-lg text-sm text-slate-900 focus:outline-none focus:border-amberbrand-500">
                </div>

                <div>
                    <div class="flex items-center justify-between h-5 mb-1.5">
                        <label for="fieldLoaiKho" class="text-xs font-semibold text-slate-700">
                            Loại kho bảo quản <span class="text-red-500">*</span>
                        </label>
                    </div>
                    <select id="fieldLoaiKho" onchange="updateStorageHint(this.value)"
                        class="w-full h-10 px-3.5 py-2 border border-slate-300 rounded-lg bg-white text-sm text-slate-900 focus:outline-none focus:border-amberbrand-500">
                        <option value="">-- Chọn loại kho --</option>
                        <option value="Kho khô">Kho khô</option>
                        <option value="Kho mát">Kho mát</option>
                        <option value="Kho lạnh">Kho lạnh</option>
                    </select>
                </div>

                <div>
                    <div class="flex items-center justify-between h-5 mb-1.5">
                        <label for="fieldDonViTinh" class="text-xs font-semibold text-slate-700">
                            Đơn vị tính cơ sở <span class="text-red-500">*</span>
                        </label>
                        <div class="relative group/lock inline-flex items-center">
                            <span id="unitLockedBadge" title="Đơn vị tính cơ sở đã được khóa do nguyên liệu này đã phát sinh lô/giao dịch nhập xuất kho."
                                class="hidden text-[10px] font-semibold text-amber-700 bg-amber-50 px-2 py-0.5 rounded border border-amber-200 cursor-help flex items-center gap-1 transition-all">
                                <i class="fa-solid fa-lock text-[10px]"></i>
                                <span>Đã khóa</span>
                                <div class="absolute bottom-full right-0 mb-2 hidden group-hover/lock:flex flex-col w-64 p-2.5 bg-slate-900 text-white text-[11px] font-normal rounded-xl shadow-2xl border border-slate-700 z-50 pointer-events-none">
                                    <div class="flex items-start gap-1.5 leading-relaxed text-left">
                                        <i class="fa-solid fa-circle-info text-amber-400 mt-0.5 shrink-0 text-xs"></i>
                                        <span>Đơn vị tính cơ sở đã được khóa cố định do nguyên liệu này đã phát sinh lô/giao dịch kho.</span>
                                    </div>
                                    <div class="w-2 h-2 bg-slate-900 rotate-45 absolute -bottom-1 right-4 border-r border-b border-slate-700"></div>
                                </div>
                            </span>
                        </div>
                    </div>
                    <select id="fieldDonViTinh"
                        class="w-full h-10 px-3.5 py-2 border border-slate-300 rounded-lg bg-white text-sm text-slate-900 focus:outline-none focus:border-amberbrand-500">
                        <option value="">-- Chọn đơn vị tính --</option>
                        <option value="Kg">Kg</option>
                        <option value="Gram">Gram</option>
                        <option value="Lít">Lít</option>
                        <option value="Quả">Quả</option>
                        <option value="Bao">Bao</option>
                        <option value="Thùng">Thùng</option>
                        <option value="Can">Can</option>
                    </select>
                </div>

                <div>
                    <div class="flex items-center justify-between h-5 mb-1.5">
                        <label for="fieldNhietDo" class="text-xs font-semibold text-slate-700">
                            Nhiệt độ tiêu chuẩn (°C)
                        </label>
                    </div>
                    <input type="number" step="0.1" id="fieldNhietDo" placeholder="VD: 25.0"
                        class="w-full h-10 px-3.5 py-2 border border-slate-300 rounded-lg text-sm text-slate-900 focus:outline-none focus:border-amberbrand-500">
                </div>

                <div>
                    <div class="flex items-center justify-between h-5 mb-1.5">
                        <label for="fieldDoAm" class="text-xs font-semibold text-slate-700">
                            Độ ẩm tiêu chuẩn (%)
                        </label>
                    </div>
                    <input type="number" step="0.1" min="0" max="100" id="fieldDoAm" placeholder="VD: 60.0"
                        class="w-full h-10 px-3.5 py-2 border border-slate-300 rounded-lg text-sm text-slate-900 focus:outline-none focus:border-amberbrand-500">
                </div>

                <div class="sm:col-span-2">
                    <div class="flex items-center justify-between h-5 mb-1.5">
                        <label for="fieldMin" class="text-xs font-semibold text-slate-700">
                            Định mức tồn tối thiểu (Min) <span class="text-red-500">*</span>
                        </label>
                        <span id="storageHintText" class="text-[11px] text-slate-500"></span>
                    </div>
                    <input type="number" step="any" min="0" id="fieldMin" placeholder="VD: 500"
                        class="w-full h-10 px-3.5 py-2 border border-slate-300 rounded-lg text-sm font-semibold text-slate-900 focus:outline-none focus:border-amberbrand-500">
                </div>
            </div>

            <div class="pt-4 border-t border-slate-200 flex items-center justify-end gap-3">
                <button type="button" onclick="closeMaterialFormModal()"
                    class="px-4 py-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium cursor-pointer">
                    Hủy bỏ
                </button>
                <button type="submit" id="btnSubmitForm"
                    class="px-5 py-2.5 rounded-lg bg-amberbrand-500 hover:bg-amberbrand-600 text-white text-sm font-semibold flex items-center gap-2 shadow-sm cursor-pointer">
                    <i class="fa-solid fa-check"></i>
                    <span id="btnSubmitFormLabel">Xác nhận lưu nguyên liệu</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== MODAL XÁC NHẬN NGỪNG SỬ DỤNG ==================== -->
<div id="deactivateModal" class="fixed inset-0 bg-slate-900/50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl border border-slate-200 max-w-md w-full overflow-hidden">
        <div class="p-6 space-y-4">
            <div class="flex items-start gap-3.5">
                <div class="w-10 h-10 rounded-full bg-amber-100 text-amberbrand-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-triangle-exclamation text-lg"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Xác nhận ngừng sử dụng nguyên liệu</h3>
                    <p id="deactivateMessage" class="text-sm text-slate-600 mt-1.5 leading-relaxed">
                        Bạn có chắc chắn muốn ngừng sử dụng nguyên liệu này?
                    </p>
                </div>
            </div>
        </div>
        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex justify-end gap-2.5">
            <button type="button" onclick="closeDeactivateModal()"
                class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-sm font-medium cursor-pointer">
                Hủy
            </button>
            <button type="button" onclick="confirmDeactivateMaterial()"
                class="px-4 py-2 rounded-lg bg-amberbrand-500 hover:bg-amberbrand-600 text-white text-sm font-semibold cursor-pointer">
                Xác nhận ngừng sử dụng
            </button>
        </div>
    </div>
</div>

<!-- ==================== JAVASCRIPT XỬ LÝ GIAO DIỆN (100% REAL MYSQL) ==================== -->
<script>
    // ==================== 1. DỮ LIỆU THỰC TẾ TỪ MYSQL ====================
    const currentPageRoute = new URLSearchParams(window.location.search).get('page') || 'vNguyenLieu';
    let nguyenLieuList     = <?= json_encode($danhSachNguyenLieu ?? [], JSON_UNESCAPED_UNICODE) ?>;
    let tonKhoTheoLoMap    = <?= json_encode($tonKhoTheoLoMap ?? [], JSON_UNESCAPED_UNICODE) ?>;

    // ==================== 2. STATE QUẢN LÝ GIAO DIỆN ====================
    let nlViewMode            = 'list'; // 'list' | 'detail'
    let currentPage           = 1;
    const pageSize            = 10;
    let selectedMaNL          = (nguyenLieuList.length > 0) ? nguyenLieuList[0].maNL : 'NL001';
    let editingMaNL           = null; // null = Thêm mới, string = Chỉnh sửa
    let pendingDeactivateMaNL = null;

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatNumberVN(val) {
        const num = Number(val || 0);
        return num.toLocaleString('vi-VN', { maximumFractionDigits: 2 });
    }

    function formatStorageCondition(nl) {
        const hasTemp = nl.nhietDoTieuChuan !== null && nl.nhietDoTieuChuan !== '';
        const hasHum  = nl.doAmTieuChuan !== null && nl.doAmTieuChuan !== '';
        if (!hasTemp && !hasHum) return '—';
        const parts = [];
        if (hasTemp) parts.push(`${formatNumberVN(nl.nhietDoTieuChuan)}°C`);
        if (hasHum)  parts.push(`${formatNumberVN(nl.doAmTieuChuan)}%`);
        return parts.join(' · ');
    }

    function renderStorageBadge(loaiKho) {
        const val = String(loaiKho || '').trim();
        if (val === 'Kho lạnh') {
            return `<span class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-700"><i class="fa-regular fa-snowflake text-[11px]"></i>${escapeHtml(val)}</span>`;
        }
        if (val === 'Kho mát') {
            return `<span class="inline-flex items-center gap-1.5 text-xs font-semibold text-sky-700"><i class="fa-regular fa-snowflake text-[11px]"></i>${escapeHtml(val)}</span>`;
        }
        return `<span class="text-xs font-medium text-stone-600">${escapeHtml(val || '—')}</span>`;
    }

    function renderStatusDot(trangThai) {
        if (trangThai === 'Hoạt động') {
            return `
                <span class="inline-flex items-center gap-2 text-xs font-semibold text-slate-800 whitespace-nowrap">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
                    <span>Hoạt động</span>
                </span>
            `;
        }
        return `
            <span class="inline-flex items-center gap-2 text-xs font-medium text-slate-500 whitespace-nowrap">
                <span class="w-2.5 h-2.5 rounded-full bg-slate-400 shrink-0"></span>
                <span>Ngừng sử dụng</span>
            </span>
        `;
    }

    // ==================== 3. LỌC & PHÂN TRANG ====================
    function getFilteredMaterials() {
        const keyword       = (document.getElementById('searchInput')?.value || '').trim().toLowerCase();
        const storageFilter = document.getElementById('filterStorage')?.value || 'ALL';
        const statusFilter  = document.getElementById('filterStatus')?.value || 'ALL';
        const stockFilter   = document.getElementById('filterStock')?.value || 'ALL';

        return nguyenLieuList.filter(nl => {
            const matchKeyword = !keyword ||
                (nl.maNL && nl.maNL.toLowerCase().includes(keyword)) ||
                (nl.tenNL && nl.tenNL.toLowerCase().includes(keyword)) ||
                (nl.loaiKhoBaoQuan && nl.loaiKhoBaoQuan.toLowerCase().includes(keyword));
            const matchStorage = storageFilter === 'ALL' || nl.loaiKhoBaoQuan === storageFilter;
            const matchStatus  = statusFilter === 'ALL' || nl.trangThai === statusFilter;
            let matchStock = true;
            if (stockFilter === 'BELOW_MIN') {
                matchStock = Number(nl.soLuongTon) < Number(nl.dinhMucToiThieu);
            } else if (stockFilter === 'ZERO') {
                matchStock = Number(nl.soLuongTon) <= 0;
            }
            return matchKeyword && matchStorage && matchStatus && matchStock;
        });
    }

    function updateNlFilterBadge() {
        const btn   = document.getElementById('btnToggleNlFilter');
        const label = document.getElementById('btnToggleNlFilterLabel');
        if (!btn || !label) return;

        const st = document.getElementById('filterStorage')?.value || 'ALL';
        const tt = document.getElementById('filterStatus')?.value || 'ALL';
        const sk = document.getElementById('filterStock')?.value || 'ALL';
        const count = (st !== 'ALL' ? 1 : 0) + (tt !== 'ALL' ? 1 : 0) + (sk !== 'ALL' ? 1 : 0);

        if (count > 0) {
            label.textContent = `Bộ lọc (${count})`;
            btn.className = 'px-3.5 py-2 text-xs font-semibold border border-amber-500 rounded-lg bg-amber-50 text-amber-800 inline-flex items-center gap-2 transition cursor-pointer whitespace-nowrap';
        } else {
            label.textContent = 'Bộ lọc';
            btn.className = 'px-3.5 py-2 text-xs font-semibold border border-slate-200 rounded-lg bg-white hover:bg-slate-50 text-slate-700 inline-flex items-center gap-2 transition cursor-pointer whitespace-nowrap';
        }
    }

    function toggleNlFilterPopover(e) {
        if (e) e.stopPropagation();
        document.getElementById('nlFilterPopover')?.classList.toggle('hidden');
    }

    function resetNlFilters() {
        const fs = document.getElementById('filterStorage');
        const ft = document.getElementById('filterStatus');
        const fk = document.getElementById('filterStock');
        if (fs) fs.value = 'ALL';
        if (ft) ft.value = 'ALL';
        if (fk) fk.value = 'ALL';
        onFilterChange();
    }

    function onFilterChange() {
        currentPage = 1;
        updateNlFilterBadge();
        renderAll();
    }

    function goToPage(page) {
        const filtered   = getFilteredMaterials();
        const totalPages = Math.max(1, Math.ceil(filtered.length / pageSize));
        currentPage      = Math.min(Math.max(1, page), totalPages);
        renderAll();
    }

    function selectMaterialRow(maNL) {
        selectedMaNL = maNL;
        nlViewMode   = 'detail';
        renderAll();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function backToMaterialList() {
        nlViewMode = 'list';
        renderAll();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function exportMaterialsExcel() {
        const kw = encodeURIComponent((document.getElementById('searchInput')?.value || '').trim());
        const lk = encodeURIComponent(document.getElementById('filterStorage')?.value || 'ALL');
        const tt = encodeURIComponent(document.getElementById('filterStatus')?.value || 'ALL');
        const sk = encodeURIComponent(document.getElementById('filterStock')?.value || 'ALL');
        window.location.href = `index.php?page=${encodeURIComponent(currentPageRoute)}&action=export_excel&keyword=${kw}&loaiKhoBaoQuan=${lk}&trangThai=${tt}&stockFilter=${sk}`;
    }

    // ==================== 4. RENDER BẢNG, PHÂN TRANG & CHI TIẾT ====================
    function renderTableAndPagination() {
        const filtered   = getFilteredMaterials();
        const totalItems = filtered.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / pageSize));
        if (currentPage > totalPages) currentPage = totalPages;

        const startIdx  = (currentPage - 1) * pageSize;
        const pageItems = filtered.slice(startIdx, startIdx + pageSize);
        const tbody     = document.getElementById('materialTableBody');

        if (pageItems.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="8" class="py-10 text-center text-slate-500 text-sm">
                        <i class="fa-regular fa-folder-open text-2xl text-slate-300 block mb-2"></i>
                        Không tìm thấy nguyên liệu nào phù hợp với điều kiện tìm kiếm.
                    </td>
                </tr>
            `;
        } else {
            tbody.innerHTML = pageItems.map(nl => {
                const isSelected = nl.maNL === selectedMaNL;
                const isInactive = nl.trangThai === 'Ngừng sử dụng';
                const ton        = Number(nl.soLuongTon);
                const minStock   = Number(nl.dinhMucToiThieu);
                const isBelowMin = !isInactive && ton < minStock;
                const tonColorCls = isBelowMin ? 'text-red-600' : 'text-slate-900';

                return `
                    <tr onclick="selectMaterialRow('${escapeHtml(nl.maNL)}')"
                        class="group cursor-pointer transition ${isSelected ? 'bg-amberbrand-50/90 font-medium' : 'hover:bg-slate-50'} ${isInactive ? 'opacity-70' : ''}">
                        <td class="py-3.5 pl-4 pr-2.5 font-semibold text-slate-900 whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <span class="w-1.5 h-4 rounded-sm ${isSelected ? 'bg-amberbrand-500' : 'bg-transparent'}"></span>
                                <span>${escapeHtml(nl.maNL)}</span>
                            </div>
                        </td>
                        <td class="py-3.5 px-2.5 font-medium text-slate-900">${escapeHtml(nl.tenNL)}</td>
                        <td class="py-3.5 px-2.5 whitespace-nowrap">${renderStorageBadge(nl.loaiKhoBaoQuan)}</td>
                        <td class="py-3.5 px-2.5 text-slate-700 whitespace-nowrap">${escapeHtml(nl.donViTinh)}</td>
                        <td class="py-3.5 px-2.5 text-slate-600 whitespace-nowrap tabular-nums">${formatStorageCondition(nl)}</td>
                        <td class="py-3.5 px-2.5 text-right text-slate-700 whitespace-nowrap tabular-nums">
                            ${formatNumberVN(minStock)} ${escapeHtml(nl.donViTinh)}
                        </td>
                        <td class="py-3.5 px-2.5 text-right font-bold ${tonColorCls} whitespace-nowrap tabular-nums">
                            ${formatNumberVN(ton)} ${escapeHtml(nl.donViTinh)}
                            ${(isBelowMin && ton > 0) ? '<i class="fa-solid fa-triangle-exclamation text-[10px] text-red-500 ml-1" title="Dưới định mức tối thiểu"></i>' : ''}
                        </td>
                        <td class="py-3.5 pl-2.5 pr-4 whitespace-nowrap">
                            <div class="flex items-center justify-between gap-2">
                                ${renderStatusDot(nl.trangThai)}
                                <i class="fa-solid fa-chevron-right text-xs text-slate-300 group-hover:text-amberbrand-600 transition"></i>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        const fromNum = totalItems === 0 ? 0 : startIdx + 1;
        const toNum   = Math.min(startIdx + pageSize, totalItems);
        document.getElementById('paginationInfo').textContent =
            `Hiển thị ${fromNum}–${toNum} trên tổng số ${totalItems} nguyên liệu`;

        let pageButtonsHTML = `
            <button type="button" onclick="goToPage(${currentPage - 1})" ${currentPage === 1 ? 'disabled' : ''}
                class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium flex items-center gap-1 ${currentPage === 1 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-600 hover:bg-slate-50 cursor-pointer'}">
                <i class="fa-solid fa-chevron-left text-[10px]"></i>
                <span>Trước</span>
            </button>
        `;

        for (let p = 1; p <= totalPages; p++) {
            const activeBtnClass = p === currentPage
                ? 'bg-amberbrand-500 text-white border-amberbrand-500 font-bold shadow-2xs'
                : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50 font-medium';
            pageButtonsHTML += `
                <button type="button" onclick="goToPage(${p})"
                    class="w-8 h-8 rounded-lg border text-xs transition cursor-pointer ${activeBtnClass}">
                    ${p}
                </button>
            `;
        }

        pageButtonsHTML += `
            <button type="button" onclick="goToPage(${currentPage + 1})" ${currentPage === totalPages ? 'disabled' : ''}
                class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium flex items-center gap-1 ${currentPage === totalPages ? 'text-slate-300 cursor-not-allowed' : 'text-slate-600 hover:bg-slate-50 cursor-pointer'}">
                <span>Sau</span>
                <i class="fa-solid fa-chevron-right text-[10px]"></i>
            </button>
        `;

        document.getElementById('paginationControls').innerHTML = pageButtonsHTML;
    }

    function formatDateShortVN(dateStr) {
        if (!dateStr) return '—';
        const parts = String(dateStr).slice(0, 10).split('-');
        return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : dateStr;
    }

    function renderInventoryBreakdownCard(nl) {
        const items            = Array.isArray(tonKhoTheoLoMap[nl.maNL]) ? tonKhoTheoLoMap[nl.maNL] : [];
        const uniqueWarehouses = new Set(items.map(i => i.maKho)).size;
        const uniqueLots       = new Set(items.map(i => i.maLoNL)).size;
        const uniqueShelves    = items.length;

        const summaryText = items.length > 0
            ? `${uniqueWarehouses} kho • ${uniqueLots} lô • ${uniqueShelves} kệ`
            : 'Chưa có tồn kho';

        const bodyHtml = items.length === 0 ? `
            <div class="px-6 pb-6">
                <div class="py-6 px-4 text-center rounded-lg border border-dashed border-slate-200 bg-slate-50/70">
                    <i class="fa-solid fa-box-open text-slate-300 text-xl mb-1.5 block"></i>
                    <span class="text-xs text-slate-500">Nguyên liệu này hiện chưa có lô hàng nào lưu trữ trên kệ.</span>
                </div>
            </div>
        ` : `
            <div class="overflow-x-auto max-h-[260px] overflow-y-auto border-t border-slate-100">
                <table class="w-full text-left border-collapse">
                    <thead class="bg-slate-50 text-slate-500 text-[11px] font-semibold uppercase tracking-wider sticky top-0 z-10 border-b border-slate-200/80">
                        <tr>
                            <th class="py-2.5 px-6">Kho &amp; Vị trí kệ</th>
                            <th class="py-2.5 px-4">Mã lô &amp; Nhà cung cấp</th>
                            <th class="py-2.5 px-4">Hạn dùng</th>
                            <th class="py-2.5 px-6 text-right">SL tồn</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs">
                        ${items.map(row => {
                            const isKhoLoi = row.loaiKho === 'Kho Hàng lỗi';
                            const daysLeft = Number(row.soNgayConLai);
                            let hsdCls = 'text-slate-700';
                            let hsdHint = '';
                            if (daysLeft <= 0) {
                                hsdCls = 'text-red-600 font-semibold';
                                hsdHint = '<div class="text-[10px] text-red-500">Quá hạn</div>';
                            } else if (daysLeft <= 30) {
                                hsdCls = 'text-amber-700 font-semibold';
                                hsdHint = `<div class="text-[10px] text-amber-600">Còn ${daysLeft} ngày</div>`;
                            }

                            const viTriLabel = (row.day && row.ke && row.tang)
                                ? `Dãy ${row.day} • Kệ ${String(row.ke).padStart(2, '0')} • Tầng ${row.tang}`
                                : row.maViTri;
                            const tamGiu = Number(row.soLuongTamGiu || 0);

                            return `
                                <tr class="hover:bg-amberbrand-50/50 transition">
                                    <td class="py-3 px-6">
                                        <div class="font-semibold text-slate-900 flex items-center gap-1.5">
                                            ${isKhoLoi ? '<span class="w-2 h-2 rounded-full bg-red-500 shrink-0" title="Kho hàng lỗi / cách ly"></span>' : ''}
                                            <span>${escapeHtml(row.tenKho)}</span>
                                        </div>
                                        <div class="text-[11px] text-slate-500 mt-0.5">${escapeHtml(viTriLabel)}</div>
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <div class="font-medium text-slate-800">${escapeHtml(row.maLoNL)}</div>
                                        <div class="text-[11px] text-slate-500 mt-0.5 truncate max-w-[240px]" title="${escapeHtml(row.tenNCC)}">${escapeHtml(row.tenNCC)}</div>
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <div class="${hsdCls}">${formatDateShortVN(row.hanSuDung)}</div>
                                        ${hsdHint}
                                    </td>
                                    <td class="py-3 px-6 text-right whitespace-nowrap tabular-nums">
                                        <div class="font-bold text-slate-900">${formatNumberVN(row.slTon)} <span class="font-normal text-slate-500">${escapeHtml(nl.donViTinh)}</span></div>
                                        ${tamGiu > 0 ? `<div class="text-[10px] text-amber-600">Giữ chỗ: ${formatNumberVN(tamGiu)}</div>` : ''}
                                    </td>
                                </tr>
                            `;
                        }).join('')}
                    </tbody>
                </table>
            </div>
        `;

        return `
            <div class="border-t border-slate-200/80">
                <div class="px-6 py-4 flex items-center justify-between bg-white gap-2">
                    <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <i class="fa-solid fa-boxes-stacked text-amber-600"></i>
                        Phân bổ tồn kho theo Lô &amp; Kệ (FEFO)
                    </h3>
                    <span class="text-xs font-medium text-slate-500 tabular-nums">${summaryText}</span>
                </div>
                ${bodyHtml}
            </div>
        `;
    }

    function renderDetailCards() {
        const nl = nguyenLieuList.find(x => x.maNL === selectedMaNL) || nguyenLieuList[0];
        if (!nl) return;

        const ton      = Number(nl.soLuongTon);
        const minStock = Number(nl.dinhMucToiThieu);
        const ratio    = minStock > 0 ? Math.min(100, Math.round((ton / minStock) * 100)) : (ton > 0 ? 100 : 0);

        let stockHealthText = 'Mức tồn an toàn';
        let stockDotColor   = 'bg-emerald-500';
        let barColor        = 'bg-emerald-600';
        if (ton === 0) {
            stockHealthText = 'Hết tồn kho (0)';
            stockDotColor   = 'bg-slate-400';
            barColor        = 'bg-slate-400';
        } else if (ton < minStock) {
            stockHealthText = 'Dưới định mức tối thiểu (Cần nhập thêm)';
            stockDotColor   = 'bg-red-500';
            barColor        = 'bg-red-500';
        }

        const tempDisplay = (nl.nhietDoTieuChuan !== null && nl.nhietDoTieuChuan !== '')
            ? `${formatNumberVN(nl.nhietDoTieuChuan)} °C` : 'Chưa thiết lập';
        const humDisplay  = (nl.doAmTieuChuan !== null && nl.doAmTieuChuan !== '')
            ? `${formatNumberVN(nl.doAmTieuChuan)} %` : 'Chưa thiết lập';

        document.getElementById('detailCardsContainer').innerHTML = `
            <!-- TẦNG TRÊN: 2 CỘT 60/40 -->
            <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-100">
                <!-- Trái (7/12): Thông tin định danh & Điều kiện bảo quản -->
                <div class="lg:col-span-7 p-6">
                    <h2 class="text-sm font-bold text-slate-800 flex items-center gap-2 mb-5">
                        <i class="fa-regular fa-file-lines text-amber-600"></i>
                        Thông tin định danh &amp; Tiêu chuẩn bảo quản
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-4 text-sm">
                        <div class="pb-3 border-b border-slate-100">
                            <span class="text-xs font-medium text-slate-600 block">Mã nguyên liệu</span>
                            <span class="text-sm font-bold text-slate-900 mt-1 block">${escapeHtml(nl.maNL)}</span>
                        </div>
                        <div class="pb-3 border-b border-slate-100">
                            <span class="text-xs font-medium text-slate-600 block">Loại kho bảo quản bắt buộc</span>
                            <div class="mt-1">${renderStorageBadge(nl.loaiKhoBaoQuan)}</div>
                        </div>
                        <div class="pb-3 border-b border-slate-100">
                            <span class="text-xs font-medium text-slate-600 block">Đơn vị tính cơ sở</span>
                            <span class="text-sm font-medium text-slate-800 mt-1 inline-flex items-center gap-1.5">
                                ${escapeHtml(nl.donViTinh)}
                                ${nl.hasTransactions ? '<i class="fa-solid fa-lock text-[11px] text-amber-600" title="Đã phát sinh lô/giao dịch kho"></i>' : ''}
                            </span>
                        </div>
                        <div class="pb-3 border-b border-slate-100">
                            <span class="text-xs font-medium text-slate-600 block">Trạng thái sử dụng</span>
                            <div class="mt-1.5">${renderStatusDot(nl.trangThai)}</div>
                        </div>
                        <div class="pt-0.5">
                            <span class="text-xs font-medium text-slate-600 block">Nhiệt độ tiêu chuẩn</span>
                            <span class="text-sm font-semibold text-slate-800 mt-1 block tabular-nums">${tempDisplay}</span>
                        </div>
                        <div class="pt-0.5">
                            <span class="text-xs font-medium text-slate-600 block">Độ ẩm tiêu chuẩn</span>
                            <span class="text-sm font-semibold text-slate-800 mt-1 block tabular-nums">${humDisplay}</span>
                        </div>
                    </div>
                </div>

                <!-- Phải (5/12): Tồn kho & Định mức tối thiểu -->
                <div class="lg:col-span-5 p-6 bg-slate-50/30">
                    <div class="flex items-center justify-between mb-5 gap-2">
                        <h2 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                            <i class="fa-solid fa-sliders text-amber-600"></i>
                            Tồn kho &amp; Định mức
                        </h2>
                        <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700">
                            <span class="w-1.5 h-1.5 rounded-full ${stockDotColor}"></span>
                            <span>${stockHealthText}</span>
                        </span>
                    </div>

                    <div class="p-4 rounded-xl bg-amber-50/70 border border-amber-200/70 mb-4">
                        <span class="text-xs font-medium text-slate-600 block">Tồn kho hiện tại</span>
                        <div class="mt-1 flex items-baseline gap-1.5">
                            <span class="text-2xl font-bold text-amber-700 tabular-nums">${formatNumberVN(ton)}</span>
                            <span class="text-xs font-medium text-slate-500">${escapeHtml(nl.donViTinh)}</span>
                        </div>
                    </div>

                    <div class="mb-4">
                        <div class="flex justify-between text-xs mb-1.5">
                            <span class="font-medium text-slate-600">Mức đáp ứng định mức tối thiểu</span>
                            <span class="font-bold text-slate-800 tabular-nums">${ratio}%</span>
                        </div>
                        <div class="w-full h-2 bg-slate-200/80 rounded-full overflow-hidden">
                            <div class="h-full ${barColor} rounded-full transition-all" style="width: ${ratio}%"></div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3 pt-3 border-t border-slate-200/70">
                        <div class="p-3 rounded-lg bg-white border border-slate-200/80">
                            <span class="text-xs font-medium text-slate-600 block">Định mức tối thiểu</span>
                            <span class="text-base font-bold text-slate-900 mt-0.5 block tabular-nums">${formatNumberVN(minStock)} <span class="text-xs font-normal text-slate-500">${escapeHtml(nl.donViTinh)}</span></span>
                        </div>
                        <div class="p-3 rounded-lg bg-white border border-slate-200/80">
                            <span class="text-xs font-medium text-slate-600 block">Số lô phát sinh</span>
                            <span class="text-base font-bold text-slate-900 mt-0.5 block tabular-nums">${Number(nl.transactionCount || 0)} <span class="text-xs font-normal text-slate-500">lô</span></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TẦNG GIỮA: BẢNG PHÂN BỔ TỒN KHO FULL 100% -->
            ${renderInventoryBreakdownCard(nl)}

            <!-- THANH ĐÁY KHUNG (FOOTER BAR) -->
            <div class="px-6 py-3.5 bg-slate-50/80 border-t border-slate-200/80 flex items-center justify-end gap-2.5">
                <button type="button" onclick="openEditModal('${escapeHtml(nl.maNL)}')"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50 transition cursor-pointer">
                    <i class="fa-regular fa-pen-to-square text-slate-500"></i>
                    <span>Chỉnh sửa thông tin</span>
                </button>
                ${nl.trangThai === 'Hoạt động' ? `
                    <button type="button" onclick="requestDeactivate('${escapeHtml(nl.maNL)}')"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-amberbrand-500 hover:bg-amberbrand-600 text-white text-xs font-semibold shadow-2xs transition cursor-pointer">
                        <i class="fa-solid fa-ban"></i>
                        <span>Ngừng sử dụng</span>
                    </button>
                ` : `
                    <button type="button" onclick="reactivateMaterial('${escapeHtml(nl.maNL)}')"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-2xs transition cursor-pointer">
                        <i class="fa-solid fa-rotate-left"></i>
                        <span>Kích hoạt lại</span>
                    </button>
                `}
            </div>
        `;
    }

    function renderAll() {
        const listEl        = document.getElementById('nlListViewSection');
        const detailEl      = document.getElementById('nlDetailViewSection');
        const bcList        = document.getElementById('nlBreadcrumbListLabel');
        const bcSep         = document.getElementById('nlBreadcrumbDetailSep');
        const bcMa          = document.getElementById('nlBreadcrumbDetailMa');
        const mainTitle     = document.getElementById('nlMainTitle');
        const pageDesc      = document.getElementById('nlPageDesc');
        const headerActions = document.getElementById('nlHeaderActions');

        if (nlViewMode === 'detail' && selectedMaNL) {
            const nl = nguyenLieuList.find(x => x.maNL === selectedMaNL) || nguyenLieuList[0];
            if (listEl) listEl.classList.add('hidden');
            if (detailEl) triggerViewTransition(detailEl);
            if (bcList) {
                bcList.className = 'hover:text-amberbrand-600 font-medium cursor-pointer transition';
                bcList.onclick   = backToMaterialList;
            }
            if (bcSep) bcSep.classList.remove('hidden');
            if (bcMa) {
                bcMa.classList.remove('hidden');
                bcMa.textContent = selectedMaNL;
            }
            if (nl) {
                if (mainTitle) mainTitle.textContent = nl.tenNL || nl.maNL;
                if (pageDesc) pageDesc.classList.add('hidden');
                if (headerActions) {
                    headerActions.innerHTML = `
                        <button type="button" onclick="backToMaterialList()"
                            class="px-3.5 py-2.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold flex items-center gap-2 shadow-2xs transition cursor-pointer">
                            <i class="fa-solid fa-arrow-left text-slate-500"></i>
                            <span>Quay lại</span>
                        </button>
                    `;
                }
            }
            renderDetailCards();
        } else {
            if (detailEl) detailEl.classList.add('hidden');
            if (listEl) triggerViewTransition(listEl);
            if (bcList) {
                bcList.className = 'font-semibold text-slate-800';
                bcList.onclick   = null;
            }
            if (bcSep) bcSep.classList.add('hidden');
            if (bcMa) bcMa.classList.add('hidden');
            if (mainTitle) mainTitle.textContent = 'Quản lý nguyên liệu';
            if (pageDesc) pageDesc.classList.remove('hidden');
            if (headerActions) {
                headerActions.innerHTML = `
                    <button type="button" onclick="exportMaterialsExcel()"
                        class="px-3.5 py-2.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold flex items-center gap-2 shadow-2xs transition cursor-pointer">
                        <i class="fa-solid fa-file-excel text-emerald-600"></i>
                        <span>Xuất Excel</span>
                    </button>
                    <button type="button" onclick="openCreateModal()"
                        class="px-4 py-2.5 rounded-lg bg-amberbrand-500 hover:bg-amberbrand-600 text-white text-sm font-semibold flex items-center gap-2 shadow-sm transition cursor-pointer">
                        <i class="fa-solid fa-plus"></i>
                        <span>Thêm nguyên liệu mới</span>
                    </button>
                `;
            }
            renderTableAndPagination();
        }
    }

    // ==================== 5. LUỒNG THÊM MỚI & CẬP NHẬT ====================
    function updateStorageHint(loaiKho) {
        const hintEl = document.getElementById('storageHintText');
        const tempEl = document.getElementById('fieldNhietDo');
        const humEl  = document.getElementById('fieldDoAm');
        if (!hintEl) return;

        if (loaiKho === 'Kho lạnh') {
            hintEl.textContent = 'Gợi ý Kho lạnh: 2°C – 6°C · 55% – 60%';
            if (tempEl) tempEl.placeholder = 'VD: 4.0';
            if (humEl)  humEl.placeholder  = 'VD: 55.0';
        } else if (loaiKho === 'Kho mát') {
            hintEl.textContent = 'Gợi ý Kho mát: 16°C – 20°C · 55% – 60%';
            if (tempEl) tempEl.placeholder = 'VD: 18.0';
            if (humEl)  humEl.placeholder  = 'VD: 55.0';
        } else if (loaiKho === 'Kho khô') {
            hintEl.textContent = 'Gợi ý Kho khô: 24°C – 26°C · 55% – 60%';
            if (tempEl) tempEl.placeholder = 'VD: 25.0';
            if (humEl)  humEl.placeholder  = 'VD: 60.0';
        } else {
            hintEl.textContent = '';
        }
    }

    function clearFormValidationStyles() {
        document.getElementById('formErrorBanner').classList.add('hidden');
        ['fieldTenNL', 'fieldLoaiKho', 'fieldDonViTinh', 'fieldNhietDo', 'fieldDoAm', 'fieldMin'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.classList.remove('border-red-500', 'bg-red-50/40');
        });
    }

    function showFormError(message, invalidFieldIds = []) {
        document.getElementById('formErrorText').textContent = message;
        document.getElementById('formErrorBanner').classList.remove('hidden');
        invalidFieldIds.forEach(id => {
            const el = document.getElementById(id);
            if (el) el.classList.add('border-red-500', 'bg-red-50/40');
        });
    }

    function openCreateModal() {
        editingMaNL = null;
        clearFormValidationStyles();

        document.getElementById('modalHeaderTitle').textContent    = 'Thêm nguyên liệu mới';
        document.getElementById('modalHeaderSubtitle').textContent = 'Khai báo thông tin Master Data nguyên liệu & tiêu chuẩn bảo quản';
        document.getElementById('btnSubmitFormLabel').textContent  = 'Xác nhận lưu nguyên liệu';

        document.getElementById('fieldTenNL').value   = '';
        document.getElementById('fieldLoaiKho').value = '';
        document.getElementById('fieldNhietDo').value = '';
        document.getElementById('fieldDoAm').value    = '';
        document.getElementById('fieldMin').value     = '';
        updateStorageHint('');

        const fieldDVT = document.getElementById('fieldDonViTinh');
        fieldDVT.value    = '';
        fieldDVT.disabled = false;
        fieldDVT.classList.remove('bg-slate-100', 'text-slate-500', 'cursor-not-allowed');
        document.getElementById('unitLockedBadge').classList.add('hidden');

        document.getElementById('materialFormModal').classList.remove('hidden');
    }

    function openEditModal(maNL) {
        const nl = nguyenLieuList.find(x => x.maNL === maNL);
        if (!nl) return;

        editingMaNL = maNL;
        clearFormValidationStyles();

        document.getElementById('modalHeaderTitle').textContent    = `Chỉnh sửa nguyên liệu (${nl.maNL})`;
        document.getElementById('modalHeaderSubtitle').textContent = 'Cập nhật điều kiện bảo quản, nhiệt độ/độ ẩm tiêu chuẩn và định mức tối thiểu';
        document.getElementById('btnSubmitFormLabel').textContent  = 'Xác nhận cập nhật';

        document.getElementById('fieldTenNL').value   = nl.tenNL || '';
        document.getElementById('fieldLoaiKho').value = nl.loaiKhoBaoQuan || '';
        document.getElementById('fieldNhietDo').value = (nl.nhietDoTieuChuan !== null) ? nl.nhietDoTieuChuan : '';
        document.getElementById('fieldDoAm').value    = (nl.doAmTieuChuan !== null) ? nl.doAmTieuChuan : '';
        document.getElementById('fieldMin').value     = nl.dinhMucToiThieu;
        updateStorageHint(nl.loaiKhoBaoQuan || '');

        const fieldDVT = document.getElementById('fieldDonViTinh');
        // Nếu DB có ĐVT ngoài danh sách mặc định thì tự thêm option để không mất giá trị
        if (nl.donViTinh && ![...fieldDVT.options].some(o => o.value === nl.donViTinh)) {
            const opt = document.createElement('option');
            opt.value = nl.donViTinh;
            opt.textContent = nl.donViTinh;
            fieldDVT.appendChild(opt);
        }
        fieldDVT.value = nl.donViTinh || '';

        if (nl.hasTransactions) {
            fieldDVT.disabled = true;
            fieldDVT.classList.add('bg-slate-100', 'text-slate-500', 'cursor-not-allowed');
            document.getElementById('unitLockedBadge').classList.remove('hidden');
        } else {
            fieldDVT.disabled = false;
            fieldDVT.classList.remove('bg-slate-100', 'text-slate-500', 'cursor-not-allowed');
            document.getElementById('unitLockedBadge').classList.add('hidden');
        }

        document.getElementById('materialFormModal').classList.remove('hidden');
    }

    function closeMaterialFormModal() {
        document.getElementById('materialFormModal').classList.add('hidden');
    }

    async function submitMaterialForm(e) {
        e.preventDefault();
        clearFormValidationStyles();

        const tenNL          = document.getElementById('fieldTenNL').value.trim();
        const loaiKhoBaoQuan = document.getElementById('fieldLoaiKho').value;
        const donViTinh      = document.getElementById('fieldDonViTinh').value;
        const nhietDoRaw     = document.getElementById('fieldNhietDo').value.trim();
        const doAmRaw        = document.getElementById('fieldDoAm').value.trim();
        const minRaw         = document.getElementById('fieldMin').value.trim();

        const missingFields = [];
        if (!tenNL) missingFields.push('fieldTenNL');
        if (!loaiKhoBaoQuan) missingFields.push('fieldLoaiKho');
        if (!donViTinh) missingFields.push('fieldDonViTinh');
        if (minRaw === '') missingFields.push('fieldMin');

        if (missingFields.length > 0) {
            showFormError('Vui lòng điền và chọn đầy đủ các trường thông tin bắt buộc (*).', missingFields);
            return;
        }

        const minVal = Number(minRaw);
        if (isNaN(minVal) || minVal < 0) {
            showFormError('Định mức tồn tối thiểu phải là số lớn hơn hoặc bằng 0.', ['fieldMin']);
            return;
        }

        if (nhietDoRaw !== '' && (isNaN(Number(nhietDoRaw)) || Number(nhietDoRaw) < -30 || Number(nhietDoRaw) > 60)) {
            showFormError('Nhiệt độ tiêu chuẩn phải nằm trong khoảng -30°C đến 60°C.', ['fieldNhietDo']);
            return;
        }

        if (doAmRaw !== '' && (isNaN(Number(doAmRaw)) || Number(doAmRaw) < 0 || Number(doAmRaw) > 100)) {
            showFormError('Độ ẩm tiêu chuẩn phải nằm trong khoảng 0% đến 100%.', ['fieldDoAm']);
            return;
        }

        const formData = new FormData();
        formData.append('csrf_token', window.csrfToken || '');
        if (editingMaNL !== null) formData.append('maNL', editingMaNL);
        formData.append('tenNL', tenNL);
        formData.append('loaiKhoBaoQuan', loaiKhoBaoQuan);
        formData.append('donViTinh', donViTinh);
        formData.append('nhietDoTieuChuan', nhietDoRaw);
        formData.append('doAmTieuChuan', doAmRaw);
        formData.append('dinhMucToiThieu', minVal);

        const isEditNl = (editingMaNL !== null);
        const okConfirm = await wmsConfirm(
            isEditNl
                ? `Bạn có chắc chắn muốn lưu các thay đổi cho nguyên liệu "${tenNL}" (${editingMaNL}) không?`
                : `Bạn có chắc chắn muốn thêm nguyên liệu mới "${tenNL}" vào danh mục không?`,
            isEditNl ? 'Xác nhận cập nhật nguyên liệu' : 'Xác nhận thêm nguyên liệu',
            { okText: isEditNl ? 'Xác nhận cập nhật' : 'Xác nhận lưu', variant: 'amber' }
        );
        if (!okConfirm) return;

        const action    = editingMaNL === null ? 'create' : 'update';
        const submitBtn = document.getElementById('btnSubmitForm');
        const oldHtml   = submitBtn.innerHTML;
        submitBtn.disabled  = true;
        submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Đang lưu...</span>';

        try {
            const response = await fetch(`index.php?page=${encodeURIComponent(currentPageRoute)}&action=${action}`, {
                method: 'POST',
                body: formData
            });
            const result = await response.json();

            if (!response.ok || !result.success) {
                showFormError(result.message || 'Đã xảy ra lỗi khi lưu thông tin nguyên liệu!');
                return;
            }

            closeMaterialFormModal();
            showToast(result.message, 'success');
            selectedMaNL = result.maNL || editingMaNL || selectedMaNL;
            await refreshMaterialsData();
        } catch (err) {
            showFormError('Lỗi kết nối máy chủ: ' + err.message);
        } finally {
            submitBtn.disabled  = false;
            submitBtn.innerHTML = oldHtml;
        }
    }

    // ==================== 6. NGỪNG SỬ DỤNG / KÍCH HOẠT LẠI ====================
    function requestDeactivate(maNL) {
        const nl = nguyenLieuList.find(x => x.maNL === maNL);
        if (!nl) return;

        if (Number(nl.soLuongTon) > 0 || nl.hasPendingOrders) {
            showToast(
                `Nguyên liệu "${nl.tenNL}" vẫn còn tồn kho (${formatNumberVN(nl.soLuongTon)} ${nl.donViTinh}) hoặc còn phiếu yêu cầu nhập/xuất đang chờ xử lý. Không thể ngừng sử dụng.`,
                'error'
            );
            return;
        }

        pendingDeactivateMaNL = maNL;
        document.getElementById('deactivateMessage').innerHTML =
            `Bạn có chắc chắn muốn chuyển nguyên liệu <strong>${escapeHtml(nl.tenNL)} (${escapeHtml(nl.maNL)})</strong> sang trạng thái <strong>Ngừng sử dụng</strong>? Dữ liệu lịch sử giao dịch vẫn được lưu giữ.`;
        document.getElementById('deactivateModal').classList.remove('hidden');
    }

    function closeDeactivateModal() {
        pendingDeactivateMaNL = null;
        document.getElementById('deactivateModal').classList.add('hidden');
    }

    async function confirmDeactivateMaterial() {
        if (!pendingDeactivateMaNL) return;
        const formData = new FormData();
        formData.append('csrf_token', window.csrfToken || '');
        formData.append('maNL', pendingDeactivateMaNL);

        try {
            const response = await fetch(`index.php?page=${encodeURIComponent(currentPageRoute)}&action=deactivate`, {
                method: 'POST',
                body: formData
            });
            const result = await response.json();

            if (!response.ok || !result.success) {
                showToast(result.message || 'Không thể ngừng sử dụng nguyên liệu!', 'error');
                return;
            }

            closeDeactivateModal();
            showToast(result.message, 'success');
            await refreshMaterialsData();
        } catch (err) {
            showToast('Lỗi kết nối máy chủ: ' + err.message, 'error');
        }
    }

    async function reactivateMaterial(maNL) {
        if (!maNL) return;
        const formData = new FormData();
        formData.append('csrf_token', window.csrfToken || '');
        formData.append('maNL', maNL);

        try {
            const response = await fetch(`index.php?page=${encodeURIComponent(currentPageRoute)}&action=reactivate`, {
                method: 'POST',
                body: formData
            });
            const result = await response.json();

            if (!response.ok || !result.success) {
                showToast(result.message || 'Không thể kích hoạt lại nguyên liệu!', 'error');
                return;
            }

            showToast(result.message, 'success');
            await refreshMaterialsData();
        } catch (err) {
            showToast('Lỗi kết nối máy chủ: ' + err.message, 'error');
        }
    }

    async function refreshMaterialsData() {
        try {
            const response = await fetch(`index.php?page=${encodeURIComponent(currentPageRoute)}&action=get_materials`);
            const data = await response.json();
            if (data.success && Array.isArray(data.materials)) {
                nguyenLieuList = data.materials;
                if (data.inventoryMap) tonKhoTheoLoMap = data.inventoryMap;
                if (!nguyenLieuList.some(x => x.maNL === selectedMaNL) && nguyenLieuList.length > 0) {
                    selectedMaNL = nguyenLieuList[0].maNL;
                }
                renderAll();
            }
        } catch (err) {
            console.error('Lỗi khi tải lại dữ liệu nguyên liệu:', err);
        }
    }

    // ==================== 7. TOAST THÔNG BÁO ====================
    function showToast(message, type = 'success') {
        const container = document.getElementById('toastContainer');
        if (!container) return;
        const toast = document.createElement('div');

        let iconHTML = '<i class="fa-solid fa-circle-check text-emerald-400 text-base shrink-0"></i>';
        let borderClass = 'border-slate-700';
        if (type === 'error') {
            iconHTML = '<i class="fa-solid fa-circle-xmark text-red-400 text-base shrink-0"></i>';
            borderClass = 'border-red-500/60';
        } else if (type === 'info') {
            iconHTML = '<i class="fa-solid fa-circle-info text-amber-400 text-base shrink-0"></i>';
            borderClass = 'border-amber-500/50';
        }

        toast.className = `max-w-md px-4 py-3 rounded-xl shadow-lg bg-espresso-900 border ${borderClass} text-white text-xs font-medium flex items-center gap-3 pointer-events-auto leading-relaxed`;
        toast.innerHTML = `${iconHTML}<span>${escapeHtml(message)}</span>`;
        container.appendChild(toast);

        setTimeout(() => toast.remove(), 4000);
    }

    // ==================== 8. KHỞI CHẠY GIAO DIỆN ====================
    function initMaterialView() {
        renderAll();

        document.addEventListener('click', function(e) {
            const wrapper = document.getElementById('nlFilterWrapper');
            const popover = document.getElementById('nlFilterPopover');
            if (popover && !popover.classList.contains('hidden') && wrapper && !wrapper.contains(e.target)) {
                popover.classList.add('hidden');
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && nlViewMode === 'detail') {
                const formModal = document.getElementById('materialFormModal');
                const deactModal = document.getElementById('deactivateModal');
                if ((formModal && !formModal.classList.contains('hidden')) || (deactModal && !deactModal.classList.contains('hidden'))) {
                    return;
                }
                backToMaterialList();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initMaterialView);
    } else {
        initMaterialView();
    }
</script>