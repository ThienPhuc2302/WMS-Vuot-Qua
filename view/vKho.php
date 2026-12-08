<?php
/**
 * =========================================================================
 * VIEW: vKho.php
 * Chức năng: Quản lý danh sách kho
 * Use Case: UC 5.1 - Quản lý danh sách kho
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 5 (thi gk/DacTa_Module5.docx)
 * Kiến trúc: Chuẩn BiscuitWMS MVC Layout (Đồng bộ chuẩn Master-Detail vThanhPham)
 * =========================================================================
 */
$danhSachKho = isset($danhSachKho) && is_array($danhSachKho) ? $danhSachKho : [];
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
    .border-espresso-950 { border-color: #1f1108; }
</style>

<!-- ==================== NỘI DUNG CHÍNH GIAO DIỆN QUẢN LÝ KHO ==================== -->
<div class="max-w-7xl mx-auto space-y-5 pb-6">

    <!-- Tiêu đề chức năng + Nút Thêm mới (Header động theo List / Detail) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
                <span>Kho bãi &amp; Xử lý sự cố</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <span id="khoBreadcrumbListLabel" class="font-semibold text-slate-800">Quản lý danh sách kho</span>
                <span id="khoBreadcrumbDetailSep" class="hidden text-slate-400"><i class="fa-solid fa-chevron-right text-[9px]"></i></span>
                <span id="khoBreadcrumbDetailMa" class="hidden font-semibold text-slate-800"></span>
            </nav>
            <div class="flex flex-wrap items-center gap-3">
                <h1 id="khoMainTitle" class="text-2xl font-bold text-slate-900 mt-1">Quản lý danh sách kho</h1>
            </div>
            <p id="khoPageDesc" class="text-sm text-slate-500 mt-1">Thiết lập danh sách kho lưu trữ, điều kiện bảo quản, sức chứa tối đa và trạng thái vận hành</p>
        </div>

        <div id="khoHeaderActions" class="flex items-center gap-2.5 shrink-0">
            <button type="button" onclick="openCreateKhoModal()"
                class="px-4 py-2.5 rounded-lg bg-amberbrand-500 hover:bg-amberbrand-600 text-white text-sm font-semibold flex items-center gap-2 shadow-sm transition cursor-pointer">
                <i class="fa-solid fa-plus"></i>
                <span>Thêm kho mới</span>
            </button>
        </div>
    </div>

    <!-- MÀN HÌNH 1: BẢNG DANH SÁCH KHO (Full-width) -->
    <div id="khoListViewSection" class="bg-white rounded-xl border border-slate-200/90 shadow-sm">
        <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 rounded-t-xl">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-list-check text-amber-600 text-base"></i>
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wide">DANH SÁCH KHO HIỆN CÓ</h2>
            </div>

            <!-- Bộ lọc (Popover) & Tìm kiếm -->
            <div class="flex items-center gap-2.5 w-full sm:w-auto">
                <div class="relative" id="khoFilterWrapper">
                    <button type="button" id="btnToggleKhoFilter" onclick="toggleKhoFilterPopover(event)"
                        class="px-3.5 py-2 text-xs font-semibold border border-slate-200 rounded-lg bg-white hover:bg-slate-50 text-slate-700 inline-flex items-center gap-2 transition cursor-pointer whitespace-nowrap">
                        <i class="fa-solid fa-sliders text-[11px]"></i>
                        <span id="btnToggleKhoFilterLabel">Bộ lọc</span>
                        <i class="fa-solid fa-chevron-down text-[10px] text-slate-400"></i>
                    </button>

                    <div id="khoFilterPopover" class="hidden absolute right-0 mt-2 w-72 bg-white rounded-xl border border-slate-200 shadow-xl p-4 z-30 space-y-3.5">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                            <span class="text-xs font-bold text-slate-800 uppercase tracking-wide">Bộ lọc danh sách kho</span>
                            <button type="button" onclick="resetKhoFilters()" class="text-xs font-semibold text-amberbrand-600 hover:text-amberbrand-700 cursor-pointer">Đặt lại</button>
                        </div>

                        <div>
                            <label for="filterLoaiKho" class="block text-xs font-medium text-slate-600 mb-1">Loại kho</label>
                            <select id="filterLoaiKho" onchange="onKhoFilterChange()"
                                class="w-full px-3 py-2 text-xs font-medium border border-slate-200 rounded-lg bg-slate-50/70 focus:bg-white text-slate-700 focus:outline-none focus:border-amberbrand-500">
                                <option value="ALL">Tất cả loại kho</option>
                                <option value="Kho NVL">Kho NVL</option>
                                <option value="Kho Thành phẩm">Kho Thành phẩm</option>
                                <option value="Kho Hàng lỗi">Kho Hàng lỗi</option>
                            </select>
                        </div>

                        <div>
                            <label for="filterTrangThaiKho" class="block text-xs font-medium text-slate-600 mb-1">Trạng thái vận hành</label>
                            <select id="filterTrangThaiKho" onchange="onKhoFilterChange()"
                                class="w-full px-3 py-2 text-xs font-medium border border-slate-200 rounded-lg bg-slate-50/70 focus:bg-white text-slate-700 focus:outline-none focus:border-amberbrand-500">
                                <option value="ALL">Tất cả trạng thái</option>
                                <option value="Hoạt động">Hoạt động</option>
                                <option value="NGUNG_HOAT_DONG">Ngừng hoạt động</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="relative flex-1 sm:w-64">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                    <input type="text" id="searchKhoInput" oninput="onKhoFilterChange()"
                        placeholder="Tìm mã kho, tên kho, địa chỉ..."
                        class="w-full pl-8 pr-3 py-2 text-xs border border-slate-200 rounded-lg bg-slate-50/70 focus:bg-white focus:outline-none focus:border-amberbrand-500">
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse erp-table">
                <thead>
                    <tr>
                        <th class="py-3 pl-4 pr-2 whitespace-nowrap">Mã kho</th>
                        <th class="py-3 px-2">Tên kho</th>
                        <th class="py-3 px-2 whitespace-nowrap">Loại kho</th>
                        <th class="py-3 px-2 whitespace-nowrap" title="Điều kiện bảo quản">Bảo quản</th>
                        <th class="py-3 px-2">Địa chỉ</th>
                        <th class="py-3 px-2 text-right whitespace-nowrap">Sức chứa tối đa</th>
                        <th class="py-3 px-2 text-right whitespace-nowrap">Đang chứa</th>
                        <th class="py-3 pl-2 pr-4 whitespace-nowrap">Trạng thái</th>
                    </tr>
                </thead>
                <tbody id="khoTableBody" class="divide-y divide-slate-100">
                    <!-- Render bằng JS -->
                </tbody>
            </table>
        </div>

        <!-- Thanh phân trang chuẩn style BiscuitWMS -->
        <div class="px-6 py-3.5 bg-white border-t border-slate-100 flex flex-wrap items-center justify-between gap-3 rounded-b-xl">
            <div id="khoPaginationInfo" class="text-xs text-slate-500">
                Đang tải danh sách kho...
            </div>
            <div id="khoPaginationControls" class="flex items-center gap-1.5">
                <!-- Render bằng JS -->
            </div>
        </div>
    </div>

    <!-- MÀN HÌNH 2: CHI TIẾT KHO (KHUNG THỐNG NHẤT CHUẨN ODOO/SAP) -->
    <div id="khoDetailViewSection" class="hidden space-y-5">
        <div id="khoDetailCardsContainer" class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
            <!-- Render bằng JS -->
        </div>
        <div id="khoDetailLotsContainer" class="bg-white rounded-xl border border-slate-200/90 shadow-2xs overflow-hidden">
            <!-- Danh sách lô hàng đang lưu trữ trong kho -->
        </div>
    </div>

</div>

<!-- ==================== MODAL THÊM / CẬP NHẬT THÔNG TIN KHO ==================== -->
<div id="khoFormModal" class="fixed inset-0 bg-slate-900/50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl border border-slate-200 max-w-2xl w-full overflow-hidden">
        <div class="px-6 py-4 bg-espresso-900 text-white flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-amberbrand-500 flex items-center justify-center text-white">
                    <i id="khoModalHeaderIcon" class="fa-solid fa-warehouse text-sm"></i>
                </div>
                <div>
                    <h3 id="khoModalHeaderTitle" class="text-base font-bold">Thêm kho mới</h3>
                    <p id="khoModalHeaderSubtitle" class="text-[11px] text-amber-300">Mã kho tự động sinh theo loại kho; tên kho tự động gợi ý theo loại kho và điều kiện bảo quản</p>
                </div>
            </div>
            <button type="button" onclick="closeKhoFormModal()" class="text-white/70 hover:text-white cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form id="khoForm" onsubmit="submitKhoForm(event)" class="p-6 space-y-4 text-sm">
            <!-- Hộp thông báo lỗi validation -->
            <div id="khoFormErrorBanner" class="hidden p-3.5 rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs flex items-start gap-2.5">
                <i class="fa-solid fa-circle-exclamation text-red-500 text-sm mt-0.5"></i>
                <div id="khoFormErrorText" class="font-medium"></div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <div class="flex items-center justify-between h-5 mb-1.5">
                        <label for="fieldMaKho" class="text-xs font-semibold text-slate-700">
                            Mã kho <span class="text-red-500">*</span>
                        </label>
                    </div>
                    <input type="text" id="fieldMaKho" readonly placeholder="-- Chọn loại kho để tạo mã --"
                        class="w-full h-10 px-3.5 py-2 border border-slate-300 rounded-lg bg-slate-100 text-slate-600 font-semibold text-sm uppercase cursor-not-allowed focus:outline-none">
                </div>

                <div>
                    <div class="flex items-center justify-between h-5 mb-1.5">
                        <label for="fieldSucChuaToiDa" class="text-xs font-semibold text-slate-700">
                            Sức chứa tối đa <span class="text-red-500">*</span>
                        </label>
                    </div>
                    <input type="number" id="fieldSucChuaToiDa" min="1" step="1" placeholder="VD: 10000"
                        class="w-full h-10 px-3.5 py-2 border border-slate-300 rounded-lg text-sm font-semibold text-slate-900 focus:outline-none focus:border-amberbrand-500">
                </div>

                <div>
                    <div class="flex items-center justify-between h-5 mb-1.5">
                        <label for="fieldLoaiKho" class="text-xs font-semibold text-slate-700">
                            Loại kho <span class="text-red-500">*</span>
                        </label>
                        <div class="relative group/lock inline-flex items-center">
                            <span id="khoTypeLockedBadge"
                                class="hidden text-[10px] font-semibold text-amber-700 bg-amber-50 px-2 py-0.5 rounded border border-amber-200 cursor-help flex items-center gap-1">
                                <i class="fa-solid fa-lock text-[10px]"></i>
                                <span>Đã khóa</span>
                                <div class="absolute bottom-full right-0 mb-2 hidden group-hover/lock:flex flex-col w-64 p-2.5 bg-slate-900 text-white text-[11px] font-normal rounded-xl shadow-2xl border border-slate-700 z-50 pointer-events-none">
                                    <div class="flex items-start gap-1.5 leading-relaxed text-left">
                                        <i class="fa-solid fa-circle-info text-amber-400 mt-0.5 shrink-0 text-xs"></i>
                                        <span>Kho đang lưu trữ hàng hóa, không thể thay đổi Loại kho hoặc Điều kiện bảo quản để tránh xung đột nghiệp vụ.</span>
                                    </div>
                                    <div class="w-2 h-2 bg-slate-900 rotate-45 absolute -bottom-1 right-4 border-r border-b border-slate-700"></div>
                                </div>
                            </span>
                        </div>
                    </div>
                    <select id="fieldLoaiKho"
                        class="w-full h-10 px-3.5 py-2 border border-slate-300 rounded-lg bg-white text-sm text-slate-900 focus:outline-none focus:border-amberbrand-500">
                        <option value="">-- Chọn loại kho --</option>
                        <option value="Kho NVL">Kho NVL</option>
                        <option value="Kho Thành phẩm">Kho Thành phẩm</option>
                        <option value="Kho Hàng lỗi">Kho Hàng lỗi</option>
                    </select>
                </div>

                <div>
                    <div class="flex items-center justify-between h-5 mb-1.5">
                        <label for="fieldDieuKienBaoQuan" class="text-xs font-semibold text-slate-700">
                            Điều kiện bảo quản <span class="text-red-500">*</span>
                        </label>
                    </div>
                    <select id="fieldDieuKienBaoQuan" disabled title="Vui lòng chọn loại kho trước"
                        class="w-full h-10 px-3.5 py-2 border border-slate-300 rounded-lg bg-slate-100 text-slate-400 text-sm focus:outline-none focus:border-amberbrand-500 cursor-not-allowed transition-all">
                        <option value="">-- Chọn loại kho trước --</option>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <div class="flex items-center justify-between h-5 mb-1.5">
                        <label for="fieldTenKho" class="text-xs font-semibold text-slate-700">
                            Tên kho <span class="text-red-500">*</span>
                        </label>
                        <button type="button" id="btnApplyKhoNameSuggestion" onclick="applySuggestedKhoName(true)"
                            class="hidden text-[11px] font-semibold text-amberbrand-600 hover:text-amberbrand-700 inline-flex items-center gap-1 cursor-pointer">
                            <i class="fa-solid fa-wand-magic-sparkles text-[10px]"></i>
                            <span id="btnApplyKhoNameSuggestionText">Dùng tên gợi ý</span>
                        </button>
                    </div>
                    <input type="text" id="fieldTenKho" placeholder="Chọn loại kho và điều kiện bảo quản để tự động gợi ý tên kho..."
                        class="w-full h-10 px-3.5 py-2 border border-slate-300 rounded-lg text-sm text-slate-900 focus:outline-none focus:border-amberbrand-500">
                </div>

                <div class="sm:col-span-2">
                    <label for="fieldNguoiQuanLy" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Người phụ trách kho <span class="text-red-500">*</span>
                    </label>
                    <select id="fieldNguoiQuanLy"
                        class="w-full h-10 px-3.5 py-2 border border-slate-300 rounded-lg bg-white text-sm text-slate-900 focus:outline-none focus:border-amberbrand-500">
                        <option value="">-- Chọn người phụ trách kho --</option>
                        <?php foreach (($danhSachQuanLy ?? []) as $ql):
                            $assignedMa = trim((string)($ql['assignedMaKho'] ?? ''));
                            $assignedTen = trim((string)($ql['assignedTenKho'] ?? ''));
                            $baseLabel = $ql['hoTen'] . ' (' . $ql['maNV'] . ')';
                        ?>
                            <option value="<?= htmlspecialchars((string)($ql['maNV'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                data-assigned-kho="<?= htmlspecialchars($assignedMa, ENT_QUOTES, 'UTF-8') ?>"
                                data-base-label="<?= htmlspecialchars($baseLabel, ENT_QUOTES, 'UTF-8') ?>"
                                data-assigned-label="<?= htmlspecialchars($assignedTen !== '' ? ($assignedTen . ' - ' . $assignedMa) : $assignedMa, ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($baseLabel, ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="fieldDiaChi" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Địa chỉ kho
                    </label>
                    <input type="text" id="fieldDiaChi" placeholder="VD: Khu A5 - Nhà máy Bánh Quy"
                        class="w-full h-10 px-3.5 py-2 border border-slate-300 rounded-lg text-sm text-slate-900 focus:outline-none focus:border-amberbrand-500">
                </div>
            </div>

            <div class="pt-4 border-t border-slate-200 flex items-center justify-end gap-3">
                <button type="button" onclick="closeKhoFormModal()"
                    class="px-4 py-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium cursor-pointer">
                    Hủy bỏ
                </button>
                <button type="submit" id="btnSubmitKhoForm"
                    class="px-5 py-2.5 rounded-lg bg-amberbrand-500 hover:bg-amberbrand-600 text-white text-sm font-semibold flex items-center gap-2 shadow-sm cursor-pointer">
                    <i class="fa-solid fa-check"></i>
                    <span id="btnSubmitKhoFormLabel">Lưu kho</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== MODAL XÁC NHẬN VÔ HIỆU HÓA KHO ==================== -->
<div id="disableKhoModal" class="fixed inset-0 bg-slate-900/50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl border border-slate-200 max-w-md w-full overflow-hidden">
        <div class="p-6 space-y-4">
            <div class="flex items-start gap-3.5">
                <div id="disableKhoIconWrap" class="w-10 h-10 rounded-full bg-amber-100 text-amberbrand-600 flex items-center justify-center shrink-0">
                    <i id="disableKhoIcon" class="fa-solid fa-triangle-exclamation text-lg"></i>
                </div>
                <div>
                    <h3 id="disableKhoTitle" class="text-base font-bold text-slate-900">Xác nhận vô hiệu hóa kho</h3>
                    <p id="disableKhoMessage" class="text-sm text-slate-600 mt-1.5 leading-relaxed">
                        Bạn có chắc chắn muốn vô hiệu hóa kho này?
                    </p>
                </div>
            </div>
        </div>
        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex justify-end gap-2.5">
            <button type="button" onclick="closeDisableKhoModal()"
                class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-sm font-medium cursor-pointer">
                Hủy
            </button>
            <button type="button" id="btnConfirmDisableKho" onclick="confirmDisableKho()"
                class="px-4 py-2 rounded-lg bg-amberbrand-500 hover:bg-amberbrand-600 text-white text-sm font-semibold cursor-pointer">
                Xác nhận vô hiệu hóa
            </button>
        </div>
    </div>
</div>

<!-- ==================== JAVASCRIPT XỬ LÝ GIAO DIỆN (100% CSDL REAL MYSQL) ==================== -->
<script>
    // ==================== 1. DỮ LIỆU THỰC TẾ TỪ CSDL MYSQL (quanlykho_vuotqua) ====================
    let khoList = <?= json_encode($danhSachKho, JSON_UNESCAPED_UNICODE) ?>;

    // ==================== 2. STATE QUẢN LÝ GIAO DIỆN ====================
    let khoViewMode = 'list'; // 'list' | 'detail'
    let khoCurrentPage = 1;
    const khoPageSize = 10;
    let selectedMaKho = (khoList.length > 0) ? khoList[0].maKho : '';
    let editingMaKho = null; // null = Thêm mới, string = Cập nhật
    let pendingDisableMaKho = null;
    let pendingStatusAction = 'disable';
    let isTenKhoManuallyEdited = false;

    // ==================== 3. TIỆN ÍCH CHUẨN HÓA & BẢO MẬT XSS ====================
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

    function isKhoActive(trangThai) {
        return String(trangThai || 'Hoạt động').trim() === 'Hoạt động';
    }

    function renderKhoStatusDot(trangThai) {
        if (isKhoActive(trangThai)) {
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
                <span>Ngừng hoạt động</span>
            </span>
        `;
    }

    // ==================== 4. RÀNG BUỘC LIÊN ĐỘNG LOẠI KHO -> ĐIỀU KIỆN BẢO QUẢN ====================
    function updateStorageConditionOptions(loaiKho, preselectedValue = '', isLocked = false) {
        const dkSelect = document.getElementById('fieldDieuKienBaoQuan');
        if (!dkSelect) return;

        // Khớp 100% ràng buộc CHECK (chk_kho_loai & chk_kho_dk) trong quanlykho.sql
        const storageMap = {
            'Kho NVL': ['Kho khô', 'Kho mát', 'Kho lạnh', 'Thường'],
            'Kho Thành phẩm': ['Thường', 'Kho mát'],
            'Kho Hàng lỗi': ['Thường']
        };

        const options = storageMap[loaiKho];
        if (!loaiKho || !options) {
            dkSelect.disabled = true;
            dkSelect.className = 'w-full h-10 px-3.5 py-2 border border-slate-300 rounded-lg bg-slate-100 text-slate-400 text-sm focus:outline-none focus:border-amberbrand-500 cursor-not-allowed transition-all';
            dkSelect.title = 'Vui lòng chọn loại kho trước';
            dkSelect.innerHTML = '<option value="">-- Chọn loại kho trước --</option>';
            dkSelect.value = '';
            return;
        }

        let html = '<option value="">-- Chọn điều kiện bảo quản --</option>';
        options.forEach(opt => {
            html += `<option value="${escapeHtml(opt)}">${escapeHtml(opt)}</option>`;
        });
        dkSelect.innerHTML = html;

        if (preselectedValue && options.includes(preselectedValue)) {
            dkSelect.value = preselectedValue;
        } else if (options.length === 1) {
            dkSelect.value = options[0];
        } else {
            dkSelect.value = '';
        }

        if (isLocked) {
            dkSelect.disabled = true;
            dkSelect.className = 'w-full h-10 px-3.5 py-2 border border-slate-300 rounded-lg bg-slate-100 text-slate-500 text-sm focus:outline-none focus:border-amberbrand-500 cursor-not-allowed transition-all';
            dkSelect.title = 'Kho đang chứa hàng, điều kiện bảo quản đã được khóa';
        } else {
            dkSelect.disabled = false;
            dkSelect.className = 'w-full h-10 px-3.5 py-2 border border-slate-300 rounded-lg bg-white text-slate-900 text-sm focus:outline-none focus:border-amberbrand-500 cursor-pointer transition-all';
            dkSelect.title = 'Chọn điều kiện bảo quản phù hợp với loại kho';
        }
    }

    // ==================== 4B. TỰ ĐỘNG SINH MÃ KHO & GỢI Ý TÊN KHO ====================
    function computeNextMaKhoPreview(loaiKho) {
        const prefixMap = {
            'Kho NVL': 'KHO_NVL_',
            'Kho Thành phẩm': 'KHO_TP_',
            'Kho Hàng lỗi': 'KHO_LOI_'
        };
        const prefix = prefixMap[loaiKho];
        if (!prefix) return '';

        const regex = new RegExp('^' + prefix + '(\\d+)$', 'i');
        let maxNum = 0;
        const existingSet = new Set();

        (khoList || []).forEach(k => {
            const code = String(k.maKho || '').trim().toUpperCase();
            if (!code) return;
            existingSet.add(code);
            const m = code.match(regex);
            if (m) {
                const n = parseInt(m[1], 10);
                if (!isNaN(n) && n > maxNum) maxNum = n;
            }
        });

        let nextNum = maxNum + 1;
        let candidate = prefix + String(nextNum).padStart(2, '0');
        while (existingSet.has(candidate)) {
            nextNum++;
            candidate = prefix + String(nextNum).padStart(2, '0');
        }
        return candidate;
    }

    function computeSuggestedKhoName(loaiKho, dieuKienBaoQuan) {
        if (!loaiKho || !dieuKienBaoQuan) return '';

        const nameBaseMap = {
            'Kho NVL': {
                'Kho khô': 'Kho Nguyên Liệu Khô',
                'Kho mát': 'Kho Nguyên Liệu Mát',
                'Kho lạnh': 'Kho Nguyên Liệu Lạnh',
                'Thường': 'Kho Nguyên Liệu Thường'
            },
            'Kho Thành phẩm': {
                'Thường': 'Kho Thành Phẩm Bánh Quy',
                'Kho khô': 'Kho Thành Phẩm Khô',
                'Kho mát': 'Kho Thành Phẩm Mát'
            },
            'Kho Hàng lỗi': {
                'Thường': 'Kho Hàng Lỗi & Cách Ly'
            }
        };

        const baseName = nameBaseMap[loaiKho]?.[dieuKienBaoQuan];
        if (!baseName) return '';

        const existingNames = new Set(
            (khoList || []).map(k => String(k.tenKho || '').trim().toLowerCase()).filter(Boolean)
        );

        const escapedBase = baseName.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
        const seqRegex = new RegExp('^' + escapedBase + '(?:\\s+(\\d+))?$', 'i');
        let maxSeq = 0;
        let hasMatch = false;

        (khoList || []).forEach(k => {
            const name = String(k.tenKho || '').trim();
            const m = name.match(seqRegex);
            if (m) {
                hasMatch = true;
                const num = m[1] ? parseInt(m[1], 10) : 1;
                if (!isNaN(num) && num > maxSeq) maxSeq = num;
            }
        });

        if (!hasMatch && !existingNames.has(baseName.toLowerCase())) {
            return baseName + ' 1';
        }

        let nextSeq = maxSeq + 1;
        let candidate = `${baseName} ${nextSeq}`;
        while (existingNames.has(candidate.toLowerCase())) {
            nextSeq++;
            candidate = `${baseName} ${nextSeq}`;
        }
        return candidate;
    }

    function applySuggestedKhoName(force = false) {
        if (editingMaKho !== null) return;
        const loaiKho = document.getElementById('fieldLoaiKho')?.value || '';
        const dk = document.getElementById('fieldDieuKienBaoQuan')?.value || '';
        const tenInput = document.getElementById('fieldTenKho');
        const btnSuggest = document.getElementById('btnApplyKhoNameSuggestion');
        const btnText = document.getElementById('btnApplyKhoNameSuggestionText');
        if (!tenInput) return;

        const suggested = computeSuggestedKhoName(loaiKho, dk);
        if (!suggested) {
            if (btnSuggest) btnSuggest.classList.add('hidden');
            if (!isTenKhoManuallyEdited || force) {
                tenInput.value = '';
            }
            return;
        }

        if (force || !isTenKhoManuallyEdited || tenInput.value.trim() === '') {
            tenInput.value = suggested;
            isTenKhoManuallyEdited = false;
        }

        if (btnSuggest && btnText) {
            if (tenInput.value.trim() !== suggested) {
                btnText.textContent = `Gợi ý: ${suggested}`;
                btnSuggest.classList.remove('hidden');
            } else {
                btnSuggest.classList.add('hidden');
            }
        }
    }

    // ==================== 5. LỌC, TÌM KIẾM & PHÂN TRANG ====================
    function getFilteredWarehouses() {
        const kw = normalizeSearchText(document.getElementById('searchKhoInput')?.value || '');
        const loai = document.getElementById('filterLoaiKho')?.value || 'ALL';
        const tt = document.getElementById('filterTrangThaiKho')?.value || 'ALL';

        return (khoList || []).filter(k => {
            const kLoai = String(k.loaiKho || '').trim();
            const kActive = isKhoActive(k.trangThai);

            if (loai !== 'ALL' && kLoai !== loai) return false;
            if (tt === 'Hoạt động' && !kActive) return false;
            if (tt === 'NGUNG_HOAT_DONG' && kActive) return false;

            if (kw !== '') {
                const haystack = normalizeSearchText([
                    k.maKho || '',
                    k.tenKho || '',
                    k.loaiKho || '',
                    k.dieuKienBaoQuan || '',
                    k.diaChi || '',
                    kActive ? 'Hoạt động' : 'Ngừng hoạt động'
                ].join(' '));
                if (!haystack.includes(kw)) return false;
            }
            return true;
        });
    }

    function updateKhoFilterBadge() {
        const btn = document.getElementById('btnToggleKhoFilter');
        const label = document.getElementById('btnToggleKhoFilterLabel');
        if (!btn || !label) return;
        const l = document.getElementById('filterLoaiKho')?.value || 'ALL';
        const s = document.getElementById('filterTrangThaiKho')?.value || 'ALL';
        const count = (l !== 'ALL' ? 1 : 0) + (s !== 'ALL' ? 1 : 0);

        if (count > 0) {
            label.textContent = `Bộ lọc (${count})`;
            btn.className = 'px-3.5 py-2 text-xs font-semibold border border-amber-500 rounded-lg bg-amber-50 text-amber-800 inline-flex items-center gap-2 transition cursor-pointer whitespace-nowrap';
        } else {
            label.textContent = 'Bộ lọc';
            btn.className = 'px-3.5 py-2 text-xs font-semibold border border-slate-200 rounded-lg bg-white hover:bg-slate-50 text-slate-700 inline-flex items-center gap-2 transition cursor-pointer whitespace-nowrap';
        }
    }

    function toggleKhoFilterPopover(e) {
        if (e) e.stopPropagation();
        document.getElementById('khoFilterPopover')?.classList.toggle('hidden');
    }

    function resetKhoFilters() {
        const fl = document.getElementById('filterLoaiKho');
        const fs = document.getElementById('filterTrangThaiKho');
        if (fl) fl.value = 'ALL';
        if (fs) fs.value = 'ALL';
        onKhoFilterChange();
    }

    function onKhoFilterChange() {
        khoCurrentPage = 1;
        updateKhoFilterBadge();
        renderKhoAll();
    }

    function goToKhoPage(page) {
        const filtered = getFilteredWarehouses();
        const totalPages = Math.max(1, Math.ceil(filtered.length / khoPageSize));
        khoCurrentPage = Math.min(Math.max(1, page), totalPages);
        renderKhoAll();
    }

    function selectKhoRow(maKho) {
        selectedMaKho = maKho;
        khoViewMode = 'detail';
        renderKhoAll();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function backToKhoList() {
        khoViewMode = 'list';
        renderKhoAll();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // ==================== 6. RENDER BẢNG, PHÂN TRANG & CHI TIẾT KHO ====================
    function renderKhoTableAndPagination() {
        const tbody = document.getElementById('khoTableBody');
        const infoEl = document.getElementById('khoPaginationInfo');
        const controlsEl = document.getElementById('khoPaginationControls');
        if (!tbody) return;

        if (!khoList || khoList.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="8" class="py-10 text-center text-slate-500 text-sm">
                        <i class="fa-regular fa-folder-open text-2xl text-slate-300 block mb-2"></i>
                        Chưa có kho nào trong hệ thống.
                    </td>
                </tr>
            `;
            if (infoEl) infoEl.textContent = 'Hiển thị 0–0 trên tổng số 0 kho';
            if (controlsEl) controlsEl.innerHTML = '';
            return;
        }

        const filtered = getFilteredWarehouses();
        const totalItems = filtered.length;
        const totalPages = Math.max(1, Math.ceil(totalItems / khoPageSize));
        if (khoCurrentPage > totalPages) khoCurrentPage = totalPages;

        const startIdx = (khoCurrentPage - 1) * khoPageSize;
        const pageItems = filtered.slice(startIdx, startIdx + khoPageSize);

        if (pageItems.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="8" class="py-10 text-center text-slate-500 text-sm">
                        <i class="fa-regular fa-folder-open text-2xl text-slate-300 block mb-2"></i>
                        Không tìm thấy kho nào phù hợp với điều kiện tìm kiếm.
                    </td>
                </tr>
            `;
        } else {
            tbody.innerHTML = pageItems.map(k => {
                const maKho = k.maKho || '';
                const isSelected = maKho === selectedMaKho;
                const inactive = !isKhoActive(k.trangThai);
                const maxCap = Number(k.sucChuaToiDa) || 0;
                const curCap = Number(k.sucChuaHienTai) || 0;

                return `
                    <tr onclick="selectKhoRow('${escapeHtml(maKho)}')"
                        class="group cursor-pointer transition ${isSelected ? 'bg-amberbrand-50/90 font-medium' : 'hover:bg-slate-50'} ${inactive ? 'opacity-70' : ''}">
                        <td class="py-3 pl-4 pr-2 font-semibold text-slate-900 whitespace-nowrap">
                            <div class="flex items-center gap-1.5">
                                <span class="w-1 h-4 rounded-sm shrink-0 ${isSelected ? 'bg-amberbrand-500' : 'bg-transparent'}"></span>
                                <span>${escapeHtml(maKho)}</span>
                            </div>
                        </td>
                        <td class="py-3 px-2 font-medium text-slate-900 whitespace-normal break-words min-w-[140px]">${escapeHtml(k.tenKho || '')}</td>
                        <td class="py-3 px-2 text-slate-700 font-medium whitespace-nowrap">${escapeHtml(k.loaiKho || '—')}</td>
                        <td class="py-3 px-2 text-slate-600 whitespace-nowrap">${escapeHtml(k.dieuKienBaoQuan || '—')}</td>
                        <td class="py-3 px-2 text-slate-600 whitespace-normal break-words max-w-[210px] leading-snug">${escapeHtml(k.diaChi || '—')}</td>
                        <td class="py-3 px-2 text-right text-slate-700 whitespace-nowrap tabular-nums">${maxCap.toLocaleString('vi-VN')}</td>
                        <td class="py-3 px-2 text-right font-bold text-slate-900 whitespace-nowrap tabular-nums">${curCap.toLocaleString('vi-VN')}</td>
                        <td class="py-3 pl-2 pr-4 whitespace-nowrap">
                            <div class="flex items-center justify-between gap-2">
                                ${renderKhoStatusDot(k.trangThai)}
                                <i class="fa-solid fa-chevron-right text-xs text-slate-300 group-hover:text-amberbrand-600 transition"></i>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        const fromNum = totalItems === 0 ? 0 : startIdx + 1;
        const toNum = Math.min(startIdx + khoPageSize, totalItems);
        if (infoEl) {
            infoEl.textContent = `Hiển thị ${fromNum}–${toNum} trên tổng số ${totalItems} kho`;
        }

        if (controlsEl) {
            let pageButtonsHTML = `
                <button type="button" onclick="goToKhoPage(${khoCurrentPage - 1})" ${khoCurrentPage === 1 ? 'disabled' : ''}
                    class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium flex items-center gap-1 ${khoCurrentPage === 1 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-600 hover:bg-slate-50 cursor-pointer'}">
                    <i class="fa-solid fa-chevron-left text-[10px]"></i>
                    <span>Trước</span>
                </button>
            `;

            for (let p = 1; p <= totalPages; p++) {
                const activeBtnClass = p === khoCurrentPage
                    ? 'bg-amberbrand-500 text-white border-amberbrand-500 font-bold shadow-2xs'
                    : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50 font-medium';
                pageButtonsHTML += `
                    <button type="button" onclick="goToKhoPage(${p})"
                        class="w-8 h-8 rounded-lg border text-xs transition cursor-pointer ${activeBtnClass}">
                        ${p}
                    </button>
                `;
            }

            pageButtonsHTML += `
                <button type="button" onclick="goToKhoPage(${khoCurrentPage + 1})" ${khoCurrentPage === totalPages ? 'disabled' : ''}
                    class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium flex items-center gap-1 ${khoCurrentPage === totalPages ? 'text-slate-300 cursor-not-allowed' : 'text-slate-600 hover:bg-slate-50 cursor-pointer'}">
                    <span>Sau</span>
                    <i class="fa-solid fa-chevron-right text-[10px]"></i>
                </button>
            `;

            controlsEl.innerHTML = pageButtonsHTML;
        }
    }

    function renderKhoDetailCards() {
        const container = document.getElementById('khoDetailCardsContainer');
        if (!container) return;

        const k = khoList.find(x => x.maKho === selectedMaKho) || khoList[0];
        if (!k) return;

        const maxCap = Number(k.sucChuaToiDa) || 0;
        const curCap = Number(k.sucChuaHienTai) || 0;
        const freeCap = Math.max(0, maxCap - curCap);
        const capPercent = maxCap > 0 ? Math.min(100, Math.round((curCap / maxCap) * 100)) : 0;
        const hasGoods = curCap > 0;
        const active = isKhoActive(k.trangThai);

        let capHealthText = 'Sức chứa ổn định';
        let capDotColor = 'bg-emerald-500';
        if (curCap === 0) {
            capHealthText = 'Kho trống (0%)';
            capDotColor = 'bg-slate-400';
        } else if (capPercent >= 100) {
            capHealthText = 'Đã đầy sức chứa';
            capDotColor = 'bg-red-500';
        } else if (capPercent >= 85) {
            capHealthText = 'Sắp đầy (≥ 85%)';
            capDotColor = 'bg-amber-500';
        }

        container.innerHTML = `
            <!-- TẦNG TRÊN: 2 CỘT CHIA TỶ LỆ 7/5 TRONG CÙNG 1 KHUNG -->
            <div class="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-slate-100">
                <!-- Trái (7/12): Thông tin định danh & Bảo quản -->
                <div class="lg:col-span-7 p-6">
                    <h2 class="text-sm font-bold text-slate-800 flex items-center gap-2 mb-5">
                        <i class="fa-regular fa-file-lines text-amber-600"></i>
                        Thông tin định danh &amp; Điều kiện bảo quản
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-4 text-sm">
                        <div class="pb-3 border-b border-slate-100">
                            <span class="text-xs font-medium text-slate-600 block">Mã kho</span>
                            <span class="text-sm font-bold text-slate-900 mt-1 block">${escapeHtml(k.maKho)}</span>
                        </div>
                        <div class="pb-3 border-b border-slate-100">
                            <span class="text-xs font-medium text-slate-600 block">Tên kho</span>
                            <span class="text-sm font-medium text-slate-800 mt-1 block">${escapeHtml(k.tenKho)}</span>
                        </div>
                        <div class="pb-3 border-b border-slate-100">
                            <span class="text-xs font-medium text-slate-600 block">Loại kho</span>
                            <span class="text-sm font-medium text-slate-800 mt-1 inline-flex items-center gap-1.5">
                                ${escapeHtml(k.loaiKho || '—')}
                                ${hasGoods ? '<i class="fa-solid fa-lock text-[11px] text-amber-600" title="Kho đang chứa hàng, khóa thay đổi Loại kho"></i>' : ''}
                            </span>
                        </div>
                        <div class="pb-3 border-b border-slate-100">
                            <span class="text-xs font-medium text-slate-600 block">Điều kiện bảo quản</span>
                            <span class="text-sm font-medium text-slate-800 mt-1 inline-flex items-center gap-1.5">
                                ${escapeHtml(k.dieuKienBaoQuan || '—')}
                                ${hasGoods ? '<i class="fa-solid fa-lock text-[11px] text-amber-600" title="Kho đang chứa hàng, khóa thay đổi Điều kiện bảo quản"></i>' : ''}
                            </span>
                        </div>
                        <div class="pb-3 border-b border-slate-100">
                            <span class="text-xs font-medium text-slate-600 block">Người phụ trách kho</span>
                            <span class="text-sm font-semibold text-slate-800 mt-1 block">
                                ${k.tenNguoiQuanLy
                                    ? `${escapeHtml(k.tenNguoiQuanLy)} <span class="text-xs font-normal text-slate-500">(${escapeHtml(k.nguoiQuanLy)})</span>`
                                    : '<span class="text-slate-400 font-normal italic">Chưa phân công</span>'}
                            </span>
                        </div>
                        <div class="pb-3 border-b border-slate-100">
                            <span class="text-xs font-medium text-slate-600 block">Trạng thái vận hành</span>
                            <div class="mt-1.5">${renderKhoStatusDot(k.trangThai)}</div>
                        </div>
                        <div class="pt-0.5">
                            <span class="text-xs font-medium text-slate-600 block">Địa chỉ kho</span>
                            <p class="text-sm font-medium text-slate-700 mt-1 leading-relaxed">${escapeHtml(k.diaChi || 'Chưa cập nhật địa chỉ')}</p>
                        </div>
                        <div class="pt-0.5">
                            <span class="text-xs font-medium text-slate-600 block">Tổng số vị trí kệ</span>
                            <p class="text-sm font-semibold text-slate-800 mt-1 tabular-nums">
                                ${Number(k.shelfCount || 0).toLocaleString('vi-VN')} vị trí
                                <span class="text-slate-400 font-normal mx-1">&middot;</span>
                                <span class="text-emerald-700">${Number(k.emptyShelfCount || 0).toLocaleString('vi-VN')} trống</span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Phải (5/12): Sức chứa & Tình trạng khai thác -->
                <div class="lg:col-span-5 p-6 bg-slate-50/30">
                    <div class="flex items-center justify-between mb-5 gap-2">
                        <h2 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                            <i class="fa-solid fa-gauge-high text-amber-600"></i>
                            Sức chứa &amp; Khai thác
                        </h2>
                        <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700">
                            <span class="w-1.5 h-1.5 rounded-full ${capDotColor}"></span>
                            <span>${capHealthText}</span>
                        </span>
                    </div>

                    <!-- Số lượng đang lưu trữ làm điểm nhấn chính -->
                    <div class="p-4 rounded-xl bg-amber-50/70 border border-amber-200/70 mb-4">
                        <span class="text-xs font-medium text-slate-600 block">Đang lưu trữ thực tế</span>
                        <div class="mt-1 flex items-baseline gap-1.5">
                            <span class="text-2xl font-bold text-amber-700 tabular-nums">${curCap.toLocaleString('vi-VN')}</span>
                            <span class="text-xs font-medium text-slate-500">đơn vị sức chứa</span>
                        </div>
                    </div>

                    <!-- Thanh tiến độ sức chứa -->
                    <div class="mb-4">
                        <div class="flex justify-between text-xs mb-1.5">
                            <span class="font-medium text-slate-600">Tỷ lệ lấp đầy so với tối đa</span>
                            <span class="font-bold text-slate-800 tabular-nums">${capPercent}%</span>
                        </div>
                        <div class="w-full h-2 bg-slate-200/80 rounded-full overflow-hidden">
                            <div class="h-full bg-amber-600 rounded-full transition-all" style="width: ${capPercent}%"></div>
                        </div>
                    </div>

                    <!-- 2 ô Sức chứa tối đa / Còn trống đối xứng -->
                    <div class="grid grid-cols-2 gap-3 pt-3 border-t border-slate-200/70">
                        <div class="p-3 rounded-lg bg-white border border-slate-200/80">
                            <span class="text-xs font-medium text-slate-600 block">Sức chứa tối đa</span>
                            <span class="text-base font-bold text-slate-900 mt-0.5 block tabular-nums">${maxCap.toLocaleString('vi-VN')}</span>
                        </div>
                        <div class="p-3 rounded-lg bg-white border border-slate-200/80">
                            <span class="text-xs font-medium text-slate-600 block">Sức chứa còn trống</span>
                            <span class="text-base font-bold text-emerald-700 mt-0.5 block tabular-nums">${freeCap.toLocaleString('vi-VN')}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- THANH ĐÁY KHUNG (FOOTER BAR): NÚT THAO TÁC CHUNG CỦA HỒ SƠ -->
            <div class="px-6 py-3.5 bg-slate-50/80 border-t border-slate-200/80 flex items-center justify-between gap-2.5">
                <button type="button" onclick="backToKhoList()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50 transition cursor-pointer">
                    <i class="fa-solid fa-arrow-left text-slate-500"></i>
                    <span>Quay lại danh sách</span>
                </button>
                <div class="flex items-center gap-2.5">
                    <button type="button" onclick="openEditKhoModal('${escapeHtml(k.maKho)}')" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-white border border-slate-300 text-slate-700 text-xs font-semibold hover:bg-slate-50 transition cursor-pointer">
                        <i class="fa-regular fa-pen-to-square text-slate-500"></i>
                        <span>Chỉnh sửa thông tin</span>
                    </button>
                    ${active ? `
                        <button type="button" onclick="requestDisableKho('${escapeHtml(k.maKho)}')" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-amberbrand-500 hover:bg-amberbrand-600 text-white text-xs font-semibold shadow-2xs transition cursor-pointer">
                            <i class="fa-solid fa-ban"></i>
                            <span>Vô hiệu hóa kho</span>
                        </button>
                    ` : `
                        <button type="button" onclick="requestActivateKho('${escapeHtml(k.maKho)}')" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-2xs transition cursor-pointer">
                            <i class="fa-solid fa-power-off"></i>
                            <span>Kích hoạt lại kho</span>
                        </button>
                    `}
                </div>
            </div>
        `;

        loadKhoDetailLots(k.maKho);
    }

    let currentKhoLots = [];
    let currentKhoLotSearch = '';

    async function loadKhoDetailLots(maKho) {
        const box = document.getElementById('khoDetailLotsContainer');
        if (!box) return;
        currentKhoLots = [];
        currentKhoLotSearch = '';

        box.innerHTML = `
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-2">
                    <i class="fa-solid fa-boxes-stacked text-amber-600"></i>
                    DANH SÁCH LÔ HÀNG ĐANG LƯU TRỮ TRONG KHO
                </h2>
            </div>
            <div class="p-6 text-center text-xs text-slate-400">
                <i class="fa-solid fa-spinner fa-spin mr-1.5"></i> Đang tải danh sách lô hàng...
            </div>
        `;

        try {
            const res = await fetch('index.php?page=vKho&action=getLoHangTrongKho&maKho=' + encodeURIComponent(maKho));
            const json = await res.json();
            if (!json || !json.success) {
                throw new Error((json && json.message) ? json.message : 'Không thể tải danh sách lô hàng.');
            }
            currentKhoLots = Array.isArray(json.lots) ? json.lots : [];
            renderKhoDetailLots();
        } catch (err) {
            box.innerHTML = `
                <div class="p-6 text-center text-xs text-rose-600">
                    ${escapeHtml(err && err.message ? err.message : 'Lỗi tải dữ liệu lô hàng.')}
                </div>
            `;
        }
    }

    function filterKhoDetailLots(val) {
        currentKhoLotSearch = String(val || '');
        renderKhoDetailLots();
        setTimeout(() => {
            const inp = document.getElementById('khoLotSearchInput');
            if (inp) {
                inp.focus();
                inp.setSelectionRange(inp.value.length, inp.value.length);
            }
        }, 0);
    }

    function formatKhoShelfPos(lo) {
        if (lo.day && lo.ke && lo.tang) {
            return `Dãy ${escapeHtml(lo.day)} • Kệ ${escapeHtml(lo.ke)} • Tầng ${escapeHtml(lo.tang)}`;
        }
        return escapeHtml(lo.maViTri || '--');
    }

    function formatKhoDateVN(d) {
        if (!d) return '--';
        const p = String(d).slice(0, 10).split('-');
        return p.length === 3 ? `${p[2]}/${p[1]}/${p[0]}` : String(d);
    }

    function renderKhoDetailLots() {
        const box = document.getElementById('khoDetailLotsContainer');
        if (!box) return;

        const allLots = currentKhoLots || [];
        const q = currentKhoLotSearch.trim().toLowerCase();
        const filtered = q
            ? allLots.filter(l =>
                String(l.maLo || '').toLowerCase().includes(q)
                || String(l.tenMatHang || '').toLowerCase().includes(q)
                || String(l.maMatHang || '').toLowerCase().includes(q)
                || String(l.maViTri || '').toLowerCase().includes(q)
            )
            : allLots;

        const uniqueLots = new Set(allLots.map(l => l.maLo));
        const uniqueShelves = new Set(allLots.map(l => l.maViTri));
        const totalQty = allLots.reduce((acc, l) => acc + (Number(l.slTon) || 0), 0);
        const summaryText = `${uniqueLots.size.toLocaleString('vi-VN')} lô • ${uniqueShelves.size.toLocaleString('vi-VN')} kệ • Tổng ${totalQty.toLocaleString('vi-VN')} đơn vị`;

        let bodyHtml = '';
        if (allLots.length === 0) {
            bodyHtml = `
                <div class="p-6">
                    <div class="border border-dashed border-slate-200 rounded-lg bg-slate-50/70 py-8 px-4 text-center text-sm text-slate-500">
                        Kho này hiện chưa có lô hàng nào đang lưu trữ.
                    </div>
                </div>
            `;
        } else if (filtered.length === 0) {
            bodyHtml = `
                <div class="p-6 text-center text-sm text-slate-400">
                    Không tìm thấy lô hàng nào khớp với từ khóa "${escapeHtml(currentKhoLotSearch)}".
                </div>
            `;
        } else {
            const rowsHtml = filtered.map(lo => {
                const days = lo.soNgayConLai !== null && lo.soNgayConLai !== undefined ? Number(lo.soNgayConLai) : null;
                let hsdCls = 'text-slate-800';
                let hsdNote = '';
                if (days !== null) {
                    if (days <= 0) {
                        hsdCls = 'text-rose-600 font-semibold';
                        hsdNote = `<div class="text-[11px] text-rose-600">Quá hạn ${Math.abs(days)} ngày</div>`;
                    } else if (days <= 30) {
                        hsdCls = 'text-amber-700 font-semibold';
                        hsdNote = `<div class="text-[11px] text-amber-600">Còn ${days} ngày</div>`;
                    } else {
                        hsdNote = `<div class="text-[11px] text-slate-400">Còn ${days} ngày</div>`;
                    }
                }

                const tamGiu = Number(lo.soLuongTamGiu || 0);
                const tt = String(lo.trangThaiTon || 'Khả dụng');
                let dotCls = 'bg-emerald-500';
                if (tt === 'Đang giữ') dotCls = 'bg-amber-500';
                else if (tt === 'Chờ hủy') dotCls = 'bg-rose-500';

                return `
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="py-2.5 px-4 align-middle whitespace-nowrap">
                            <div class="font-semibold text-slate-900">${escapeHtml(lo.maLo)}</div>
                            <div class="text-[11px] text-slate-400">${escapeHtml(lo.loaiHang)}</div>
                        </td>
                        <td class="py-2.5 px-4 align-middle">
                            <div class="font-medium text-slate-800">${escapeHtml(lo.tenMatHang || '--')}</div>
                            <div class="text-[11px] text-slate-400">${escapeHtml(lo.maMatHang || '')}</div>
                        </td>
                        <td class="py-2.5 px-4 align-middle whitespace-nowrap">
                            <div class="font-medium text-slate-800">${formatKhoShelfPos(lo)}</div>
                            <div class="text-[11px] text-slate-400">${escapeHtml(lo.maViTri || '')}</div>
                        </td>
                        <td class="py-2.5 px-4 align-middle whitespace-nowrap">
                            <div class="${hsdCls} tabular-nums">${formatKhoDateVN(lo.hanSuDung)}</div>
                            ${hsdNote}
                        </td>
                        <td class="py-2.5 px-4 text-right align-middle whitespace-nowrap">
                            <div class="font-bold text-slate-900 tabular-nums">${Number(lo.slTon || 0).toLocaleString('vi-VN')} <span class="text-[11px] font-normal text-slate-500">${escapeHtml(lo.donViTinh || '')}</span></div>
                            ${tamGiu > 0 ? `<div class="text-[11px] text-amber-600 tabular-nums">Giữ chỗ: ${tamGiu.toLocaleString('vi-VN')}</div>` : ''}
                        </td>
                        <td class="py-2.5 px-4 align-middle whitespace-nowrap">
                            <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700">
                                <span class="w-2 h-2 rounded-full ${dotCls}"></span>
                                <span>${escapeHtml(tt)}</span>
                            </span>
                        </td>
                    </tr>
                `;
            }).join('');

            bodyHtml = `
                <div class="max-h-[320px] overflow-y-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead class="sticky top-0 z-10 bg-slate-50/95 backdrop-blur-sm border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="py-2.5 px-4">Mã lô</th>
                                <th class="py-2.5 px-4">Mặt hàng</th>
                                <th class="py-2.5 px-4">Vị trí kệ</th>
                                <th class="py-2.5 px-4">Hạn sử dụng</th>
                                <th class="py-2.5 px-4 text-right">SL tồn</th>
                                <th class="py-2.5 px-4">Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            ${rowsHtml}
                        </tbody>
                    </table>
                </div>
            `;
        }

        box.innerHTML = `
            <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-2">
                    <i class="fa-solid fa-boxes-stacked text-amber-600"></i>
                    DANH SÁCH LÔ HÀNG ĐANG LƯU TRỮ TRONG KHO
                </h2>
                <div class="flex flex-wrap items-center gap-3">
                    <span class="text-xs font-medium text-slate-500">${escapeHtml(summaryText)}</span>
                    ${allLots.length > 0 ? `
                        <div class="relative">
                            <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-2 text-slate-400 text-[11px]"></i>
                            <input type="text" id="khoLotSearchInput" value="${escapeHtml(currentKhoLotSearch)}"
                                oninput="filterKhoDetailLots(this.value)"
                                placeholder="Tìm mã lô, mặt hàng..."
                                class="pl-7 pr-2.5 py-1 text-xs border border-slate-200 rounded-lg bg-slate-50 focus:bg-white focus:outline-none focus:border-amber-500 w-48">
                        </div>
                    ` : ''}
                </div>
            </div>
            ${bodyHtml}
        `;
    }

    function renderKhoAll() {
        const listEl = document.getElementById('khoListViewSection');
        const detailEl = document.getElementById('khoDetailViewSection');
        const bcList = document.getElementById('khoBreadcrumbListLabel');
        const bcSep = document.getElementById('khoBreadcrumbDetailSep');
        const bcMa = document.getElementById('khoBreadcrumbDetailMa');
        const mainTitle = document.getElementById('khoMainTitle');
        const pageDesc = document.getElementById('khoPageDesc');
        const headerActions = document.getElementById('khoHeaderActions');

        if (khoViewMode === 'detail' && selectedMaKho) {
            const k = khoList.find(x => x.maKho === selectedMaKho) || khoList[0];
            if (listEl) listEl.classList.add('hidden');
            if (detailEl) triggerViewTransition(detailEl);
            if (bcList) {
                bcList.className = 'hover:text-amberbrand-600 font-medium cursor-pointer transition';
                bcList.onclick = backToKhoList;
            }
            if (bcSep) bcSep.classList.remove('hidden');
            if (bcMa) {
                bcMa.classList.remove('hidden');
                bcMa.textContent = selectedMaKho;
            }
            if (k) {
                if (mainTitle) mainTitle.textContent = k.tenKho || k.maKho;
                if (pageDesc) pageDesc.classList.add('hidden');
                if (headerActions) headerActions.innerHTML = '';
            }
            renderKhoDetailCards();
        } else {
            if (detailEl) detailEl.classList.add('hidden');
            if (listEl) triggerViewTransition(listEl);
            if (bcList) {
                bcList.className = 'font-semibold text-slate-800';
                bcList.onclick = null;
            }
            if (bcSep) bcSep.classList.add('hidden');
            if (bcMa) bcMa.classList.add('hidden');
            if (mainTitle) mainTitle.textContent = 'Quản lý danh sách kho';
            if (pageDesc) pageDesc.classList.remove('hidden');
            if (headerActions) {
                headerActions.innerHTML = `
                    <button type="button" onclick="openCreateKhoModal()"
                        class="px-4 py-2.5 rounded-lg bg-amberbrand-500 hover:bg-amberbrand-600 text-white text-sm font-semibold flex items-center gap-2 shadow-sm transition cursor-pointer">
                        <i class="fa-solid fa-plus"></i>
                        <span>Thêm kho mới</span>
                    </button>
                `;
            }
            renderKhoTableAndPagination();
        }
    }

    // ==================== 7. LUỒNG THÊM MỚI & CẬP NHẬT KHO (UC 5.1) ====================
    function clearKhoFormValidationStyles() {
        document.getElementById('khoFormErrorBanner')?.classList.add('hidden');
        ['fieldMaKho', 'fieldTenKho', 'fieldLoaiKho', 'fieldDieuKienBaoQuan', 'fieldNguoiQuanLy', 'fieldSucChuaToiDa', 'fieldDiaChi'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.classList.remove('border-red-500', 'bg-red-50/40');
        });
    }

    function showKhoFormError(message, invalidFieldIds = []) {
        const banner = document.getElementById('khoFormErrorBanner');
        const textEl = document.getElementById('khoFormErrorText');
        if (textEl) textEl.textContent = message;
        if (banner) banner.classList.remove('hidden');

        invalidFieldIds.forEach(id => {
            const el = document.getElementById(id);
            if (el) el.classList.add('border-red-500', 'bg-red-50/40');
        });
    }

    function refreshNguoiPhuTrachOptions(currentEditingMaKho = null) {
        const sel = document.getElementById('fieldNguoiQuanLy');
        if (!sel) return;
        Array.from(sel.options).forEach(opt => {
            if (!opt.value) return;
            const assignedKho = opt.getAttribute('data-assigned-kho') || '';
            const baseLabel = opt.getAttribute('data-base-label') || opt.textContent;
            const assignedLabel = opt.getAttribute('data-assigned-label') || assignedKho;
            const isTakenByOther = (assignedKho !== '' && assignedKho !== (currentEditingMaKho || ''));
            opt.disabled = isTakenByOther;
            opt.textContent = isTakenByOther
                ? `${baseLabel} — Đã phụ trách ${assignedLabel}`
                : baseLabel;
        });
    }

    function openCreateKhoModal() {
        editingMaKho = null;
        isTenKhoManuallyEdited = false;
        clearKhoFormValidationStyles();

        document.getElementById('khoModalHeaderTitle').textContent = 'Thêm kho mới';
        document.getElementById('khoModalHeaderSubtitle').textContent = 'Mã kho tự động sinh theo loại kho; tên kho tự động gợi ý theo loại kho và điều kiện bảo quản';
        document.getElementById('btnSubmitKhoFormLabel').textContent = 'Lưu kho';

        const fieldMa = document.getElementById('fieldMaKho');
        fieldMa.value = '';
        fieldMa.readOnly = true;
        fieldMa.placeholder = '-- Chọn loại kho để tạo mã --';

        document.getElementById('fieldTenKho').value = '';
        refreshNguoiPhuTrachOptions(null);
        document.getElementById('fieldNguoiQuanLy').value = '';
        document.getElementById('fieldSucChuaToiDa').value = '';
        document.getElementById('fieldDiaChi').value = '';
        document.getElementById('btnApplyKhoNameSuggestion')?.classList.add('hidden');

        const fieldLoai = document.getElementById('fieldLoaiKho');
        fieldLoai.value = '';
        fieldLoai.disabled = false;
        fieldLoai.classList.remove('bg-slate-100', 'text-slate-500', 'cursor-not-allowed');
        fieldLoai.classList.add('bg-white', 'text-slate-900');
        document.getElementById('khoTypeLockedBadge').classList.add('hidden');

        updateStorageConditionOptions('', '', false);

        document.getElementById('khoFormModal').classList.remove('hidden');
        fieldLoai.focus();
    }

    function openEditKhoModal(maKho) {
        const k = khoList.find(x => x.maKho === maKho);
        if (!k) {
            if (typeof showToast === 'function') showToast('Không tìm thấy kho', 'error');
            return;
        }

        editingMaKho = maKho;
        isTenKhoManuallyEdited = true;
        clearKhoFormValidationStyles();

        document.getElementById('khoModalHeaderTitle').textContent = `Cập nhật thông tin kho (${k.maKho})`;
        document.getElementById('khoModalHeaderSubtitle').textContent = 'Mã kho được khóa cố định; điều chỉnh tên kho, địa chỉ và sức chứa tối đa';
        document.getElementById('btnSubmitKhoFormLabel').textContent = 'Cập nhật';

        const fieldMa = document.getElementById('fieldMaKho');
        fieldMa.value = k.maKho || '';
        fieldMa.readOnly = true;

        document.getElementById('fieldTenKho').value = k.tenKho || '';
        refreshNguoiPhuTrachOptions(k.maKho);
        document.getElementById('fieldNguoiQuanLy').value = k.nguoiQuanLy || '';
        document.getElementById('fieldSucChuaToiDa').value = k.sucChuaToiDa ?? '';
        document.getElementById('fieldDiaChi').value = k.diaChi || '';
        document.getElementById('btnApplyKhoNameSuggestion')?.classList.add('hidden');

        const hasGoods = Number(k.sucChuaHienTai || 0) > 0;
        const fieldLoai = document.getElementById('fieldLoaiKho');
        fieldLoai.value = k.loaiKho || '';
        if (hasGoods) {
            fieldLoai.disabled = true;
            fieldLoai.classList.remove('bg-white', 'text-slate-900');
            fieldLoai.classList.add('bg-slate-100', 'text-slate-500', 'cursor-not-allowed');
            document.getElementById('khoTypeLockedBadge').classList.remove('hidden');
        } else {
            fieldLoai.disabled = false;
            fieldLoai.classList.remove('bg-slate-100', 'text-slate-500', 'cursor-not-allowed');
            fieldLoai.classList.add('bg-white', 'text-slate-900');
            document.getElementById('khoTypeLockedBadge').classList.add('hidden');
        }

        updateStorageConditionOptions(k.loaiKho || '', k.dieuKienBaoQuan || '', hasGoods);

        document.getElementById('khoFormModal').classList.remove('hidden');
        document.getElementById('fieldTenKho').focus();
    }

    function closeKhoFormModal() {
        document.getElementById('khoFormModal')?.classList.add('hidden');
        clearKhoFormValidationStyles();
    }

    async function submitKhoForm(e) {
        e.preventDefault();
        clearKhoFormValidationStyles();

        const maKho = document.getElementById('fieldMaKho').value.trim().toUpperCase();
        const tenKho = document.getElementById('fieldTenKho').value.trim();
        const loaiKho = document.getElementById('fieldLoaiKho').value.trim();
        const dieuKienBaoQuan = document.getElementById('fieldDieuKienBaoQuan').value.trim();
        const nguoiQuanLy = document.getElementById('fieldNguoiQuanLy').value.trim();
        const diaChi = document.getElementById('fieldDiaChi').value.trim();
        const sucChuaRaw = document.getElementById('fieldSucChuaToiDa').value.trim();

        const missingFields = [];
        if (!loaiKho) missingFields.push('fieldLoaiKho');
        if (!dieuKienBaoQuan) missingFields.push('fieldDieuKienBaoQuan');
        if (editingMaKho !== null && !maKho) missingFields.push('fieldMaKho');
        if (!tenKho) missingFields.push('fieldTenKho');
        if (!nguoiQuanLy) missingFields.push('fieldNguoiQuanLy');
        if (sucChuaRaw === '') missingFields.push('fieldSucChuaToiDa');

        if (missingFields.length > 0) {
            showKhoFormError('Vui lòng điền và chọn đầy đủ các trường thông tin bắt buộc (*).', missingFields);
            return;
        }

        const sucChuaToiDa = Number(sucChuaRaw);
        if (isNaN(sucChuaToiDa) || sucChuaToiDa <= 0 || !Number.isInteger(sucChuaToiDa)) {
            showKhoFormError('Sức chứa tối đa không được âm và phải là số nguyên dương lớn hơn 0.', ['fieldSucChuaToiDa']);
            return;
        }

        if (editingMaKho !== null) {
            const currentKho = khoList.find(x => x.maKho === editingMaKho);
            const curCap = Number(currentKho?.sucChuaHienTai || 0);
            if (sucChuaToiDa < curCap) {
                showKhoFormError(
                    `Sức chứa tối đa mới (${sucChuaToiDa.toLocaleString('vi-VN')}) không được nhỏ hơn sức chứa đang lưu trữ thực tế (${curCap.toLocaleString('vi-VN')}).`,
                    ['fieldSucChuaToiDa']
                );
                return;
            }
        }

        const isEditKho = (editingMaKho !== null);
        const okConfirm = await wmsConfirm(
            isEditKho
                ? `Bạn có chắc chắn muốn lưu các thay đổi cho kho ${tenKho} (${maKho}) không?`
                : `Bạn có chắc chắn muốn thêm kho mới "${tenKho}" vào hệ thống không?`,
            isEditKho ? 'Xác nhận cập nhật kho' : 'Xác nhận thêm kho mới',
            { okText: isEditKho ? 'Xác nhận cập nhật' : 'Xác nhận lưu', variant: 'amber' }
        );
        if (!okConfirm) return;

        const actionName = (editingMaKho !== null) ? 'capNhatKho' : 'themKho';
        const submitBtn = document.getElementById('btnSubmitKhoForm');
        const originalBtnHTML = submitBtn.innerHTML;
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Đang lưu...</span>';

        const body = new URLSearchParams();
        body.append('action', actionName);
        body.append('maKho', maKho);
        body.append('tenKho', tenKho);
        body.append('loaiKho', loaiKho);
        body.append('dieuKienBaoQuan', dieuKienBaoQuan);
        body.append('nguoiQuanLy', nguoiQuanLy);
        body.append('diaChi', diaChi);
        body.append('sucChuaToiDa', String(sucChuaToiDa));
        body.append('csrf_token', window.csrfToken || '');

        try {
            const response = await fetch('index.php?page=vKho&action=' + actionName, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString()
            });
            const result = await response.json();

            if (!response.ok || !result.success) {
                showKhoFormError(result.message || 'Không thể lưu thông tin kho!');
                return;
            }

            closeKhoFormModal();
            if (typeof showToast === 'function') {
                showToast(result.message || (editingMaKho !== null ? 'Cập nhật kho thành công' : 'Thêm kho mới thành công'), 'success');
            }
            setTimeout(() => location.reload(), 650);
        } catch (err) {
            showKhoFormError('Lỗi kết nối máy chủ: ' + err.message);
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnHTML;
        }
    }

    // ==================== 8. LUỒNG VÔ HIỆU HÓA & KÍCH HOẠT LẠI KHO (UC 5.1) ====================
    function openKhoStatusModal(mode, maKho, messageHtml) {
        pendingStatusAction = mode;
        pendingDisableMaKho = maKho;

        const iconWrap = document.getElementById('disableKhoIconWrap');
        const icon = document.getElementById('disableKhoIcon');
        const title = document.getElementById('disableKhoTitle');
        const btn = document.getElementById('btnConfirmDisableKho');

        if (mode === 'activate') {
            if (iconWrap) iconWrap.className = 'w-10 h-10 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0';
            if (icon) icon.className = 'fa-solid fa-power-off text-lg';
            if (title) title.textContent = 'Xác nhận kích hoạt lại kho';
            if (btn) {
                btn.className = 'px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold cursor-pointer';
                btn.textContent = 'Xác nhận kích hoạt';
            }
        } else {
            if (iconWrap) iconWrap.className = 'w-10 h-10 rounded-full bg-amber-100 text-amberbrand-600 flex items-center justify-center shrink-0';
            if (icon) icon.className = 'fa-solid fa-triangle-exclamation text-lg';
            if (title) title.textContent = 'Xác nhận vô hiệu hóa kho';
            if (btn) {
                btn.className = 'px-4 py-2 rounded-lg bg-amberbrand-500 hover:bg-amberbrand-600 text-white text-sm font-semibold cursor-pointer';
                btn.textContent = 'Xác nhận vô hiệu hóa';
            }
        }

        document.getElementById('disableKhoMessage').innerHTML = messageHtml;
        document.getElementById('disableKhoModal').classList.remove('hidden');
    }

    function requestDisableKho(maKho) {
        const k = khoList.find(x => x.maKho === maKho);
        if (!k) return;

        const curCap = Number(k.sucChuaHienTai || 0);
        if (curCap > 0) {
            if (typeof showToast === 'function') {
                showToast(
                    `Không thể vô hiệu hóa kho "${k.tenKho}" do kho vẫn đang lưu trữ (${curCap.toLocaleString('vi-VN')} đơn vị).`,
                    'error'
                );
            }
            return;
        }

        openKhoStatusModal(
            'disable',
            maKho,
            `Bạn có chắc chắn muốn vô hiệu hóa kho <strong>${escapeHtml(k.tenKho)} (${escapeHtml(k.maKho)})</strong> sang trạng thái Ngừng hoạt động? Dữ liệu lịch sử vẫn được bảo toàn trong hệ thống.`
        );
    }

    function requestActivateKho(maKho) {
        const k = khoList.find(x => x.maKho === maKho);
        if (!k) return;

        openKhoStatusModal(
            'activate',
            maKho,
            `Bạn có chắc chắn muốn kích hoạt lại kho <strong>${escapeHtml(k.tenKho)} (${escapeHtml(k.maKho)})</strong> sang trạng thái Hoạt động để sử dụng bình thường?`
        );
    }

    function closeDisableKhoModal() {
        pendingDisableMaKho = null;
        document.getElementById('disableKhoModal')?.classList.add('hidden');
    }

    async function confirmDisableKho() {
        if (!pendingDisableMaKho) return;

        const actionName = pendingStatusAction === 'activate' ? 'kichHoatLaiKho' : 'voHieuHoaKho';
        const btn = document.getElementById('btnConfirmDisableKho');
        const originalHTML = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang xử lý...';

        const body = new URLSearchParams();
        body.append('action', actionName);
        body.append('maKho', pendingDisableMaKho);
        body.append('csrf_token', window.csrfToken || '');

        try {
            const response = await fetch(`index.php?page=vKho&action=${actionName}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body.toString()
            });
            const result = await response.json();
            closeDisableKhoModal();

            if (!response.ok || !result.success) {
                if (typeof showToast === 'function') {
                    showToast(result.message || 'Không thể cập nhật trạng thái kho!', 'error');
                }
                return;
            }

            if (typeof showToast === 'function') {
                showToast(result.message || 'Cập nhật trạng thái kho thành công.', 'success');
            }
            setTimeout(() => location.reload(), 650);
        } catch (err) {
            closeDisableKhoModal();
            if (typeof showToast === 'function') {
                showToast('Lỗi kết nối máy chủ: ' + err.message, 'error');
            }
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalHTML;
        }
    }

    // ==================== 9. KHỞI CHẠY GIAO DIỆN ====================
    function initKhoView() {
        renderKhoAll();

        // Ràng buộc liên động (Cascading): khi Loại kho thay đổi, lọc Điều kiện bảo quản, tự sinh Mã kho & gợi ý Tên kho
        const fieldLoaiKho = document.getElementById('fieldLoaiKho');
        if (fieldLoaiKho) {
            fieldLoaiKho.addEventListener('change', function() {
                updateStorageConditionOptions(this.value, '', false);
                if (editingMaKho === null) {
                    const fieldMa = document.getElementById('fieldMaKho');
                    if (fieldMa) {
                        fieldMa.value = computeNextMaKhoPreview(this.value);
                    }
                    applySuggestedKhoName(false);
                }
            });
        }

        // Khi Điều kiện bảo quản thay đổi ở chế độ Thêm mới -> tự động gợi ý Tên kho
        const fieldDK = document.getElementById('fieldDieuKienBaoQuan');
        if (fieldDK) {
            fieldDK.addEventListener('change', function() {
                if (editingMaKho === null) {
                    applySuggestedKhoName(false);
                }
            });
        }

        // Theo dõi nếu người dùng tự sửa Tên kho (vẫn hiện nút bấm dùng lại tên gợi ý)
        const fieldTenKho = document.getElementById('fieldTenKho');
        if (fieldTenKho) {
            fieldTenKho.addEventListener('input', function() {
                if (editingMaKho !== null) return;
                const loaiKho = document.getElementById('fieldLoaiKho')?.value || '';
                const dk = document.getElementById('fieldDieuKienBaoQuan')?.value || '';
                const suggested = computeSuggestedKhoName(loaiKho, dk);
                const val = this.value.trim();

                if (val === '') {
                    isTenKhoManuallyEdited = false;
                } else {
                    isTenKhoManuallyEdited = (val !== suggested);
                }

                const btnSuggest = document.getElementById('btnApplyKhoNameSuggestion');
                const btnText = document.getElementById('btnApplyKhoNameSuggestionText');
                if (btnSuggest && btnText && suggested && val !== suggested) {
                    btnText.textContent = `Gợi ý: ${suggested}`;
                    btnSuggest.classList.remove('hidden');
                } else if (btnSuggest) {
                    btnSuggest.classList.add('hidden');
                }
            });
        }

        // Chặn nhập số âm, ký tự khoa học (e/E), dấu cộng/trừ/chấm vào ô Sức chứa tối đa
        const fieldSucChua = document.getElementById('fieldSucChuaToiDa');
        if (fieldSucChua) {
            fieldSucChua.addEventListener('keydown', function(e) {
                if (['-', '+', 'e', 'E', '.', ','].includes(e.key)) {
                    e.preventDefault();
                }
            });
            fieldSucChua.addEventListener('input', function() {
                const digitsOnly = this.value.replace(/[^0-9]/g, '');
                if (this.value !== digitsOnly) {
                    this.value = digitsOnly;
                }
            });
        }

        // Đóng popover bộ lọc khi click ra ngoài
        document.addEventListener('click', function(e) {
            const wrapper = document.getElementById('khoFilterWrapper');
            const popover = document.getElementById('khoFilterPopover');
            if (popover && !popover.classList.contains('hidden') && wrapper && !wrapper.contains(e.target)) {
                popover.classList.add('hidden');
            }
        });

        // Đóng modal khi click ra nền mờ
        document.getElementById('khoFormModal')?.addEventListener('click', function(e) {
            if (e.target === this) closeKhoFormModal();
        });
        document.getElementById('disableKhoModal')?.addEventListener('click', function(e) {
            if (e.target === this) closeDisableKhoModal();
        });

        // Nhấn Escape quay lại danh sách khi đang xem chi tiết (nếu không mở modal)
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && khoViewMode === 'detail') {
                const formModal = document.getElementById('khoFormModal');
                const disableModal = document.getElementById('disableKhoModal');
                if ((formModal && !formModal.classList.contains('hidden')) || (disableModal && !disableModal.classList.contains('hidden'))) {
                    return;
                }
                backToKhoList();
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initKhoView);
    } else {
        initKhoView();
    }
</script>
