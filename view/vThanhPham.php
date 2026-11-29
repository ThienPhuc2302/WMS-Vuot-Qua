<?php
/**
 * =========================================================================
 * VIEW: vThanhPham.php
 * Chức năng: Quản lý thành phẩm
 * Use Case: UC 3.3 - Quản lý thành phẩm
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 3 (05_Usecase/module 3 test case usecase fix.md)
 * Kiến trúc: Chuẩn BiscuitWMS MVC Layout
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

<!-- ==================== NỘI DUNG CHÍNH GIAO DIỆN THÀNH PHẨM ==================== -->
<div class="max-w-7xl mx-auto space-y-5 pb-6">

                    <!-- Tiêu đề chức năng + Nút Thêm mới -->
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <h1 class="text-xl font-bold text-slate-900">Quản lý thành phẩm</h1>
                            <p class="text-sm text-slate-500 mt-1">Quản lý danh mục bánh quy thành phẩm, quy cách đóng gói và định mức tồn kho an toàn (Min / Max)</p>
                        </div>

                        <button onclick="openCreateModal()"
                            class="px-4 py-2.5 rounded-lg bg-amberbrand-500 hover:bg-amberbrand-600 text-white text-sm font-semibold flex items-center gap-2 shadow-sm transition cursor-pointer">
                            <i class="fa-solid fa-plus"></i>
                            <span>Thêm thành phẩm mới</span>
                        </button>
                    </div>

                    <!-- Thẻ thống kê nhanh Master Data -->
                    <div id="kpiSummaryRow" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <!-- Render bằng JS -->
                    </div>

                    <!-- Bảng danh sách thành phẩm (Full-width) -->
                    <div class="bg-white rounded-xl border border-slate-200/90 shadow-sm overflow-hidden">
                        <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-list-check text-amberbrand-500 text-base"></i>
                                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wide">DANH SÁCH THÀNH PHẨM HIỆN CÓ</h2>
                            </div>

                            <!-- Bộ lọc & Tìm kiếm -->
                            <div class="flex flex-wrap items-center gap-2.5 w-full lg:w-auto">
                                <select id="filterGroup" onchange="onFilterChange()"
                                    class="px-3 py-2 text-xs font-medium border border-slate-200 rounded-lg bg-slate-50/70 text-slate-700 focus:outline-none focus:border-amberbrand-500 focus:bg-white">
                                    <option value="ALL">Tất cả nhóm sản phẩm</option>
                                </select>

                                <select id="filterStatus" onchange="onFilterChange()"
                                    class="px-3 py-2 text-xs font-medium border border-slate-200 rounded-lg bg-slate-50/70 text-slate-700 focus:outline-none focus:border-amberbrand-500 focus:bg-white">
                                    <option value="ALL">Tất cả trạng thái</option>
                                    <option value="Hoạt động">Hoạt động</option>
                                    <option value="Ngừng hoạt động">Ngừng hoạt động</option>
                                </select>

                                <div class="relative flex-1 sm:w-64">
                                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                                    <input type="text" id="searchInput" oninput="onFilterChange()"
                                        placeholder="Tìm mã TP, tên bánh quy..." 
                                        class="w-full pl-8 pr-3 py-2 text-xs border border-slate-200 rounded-lg bg-slate-50/70 focus:bg-white focus:outline-none focus:border-amberbrand-500">
                                </div>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse erp-table">
                                <thead>
                                    <tr>
                                        <th class="py-3.5 px-5">Mã TP</th>
                                        <th class="py-3.5 px-4">Tên thành phẩm</th>
                                        <th class="py-3.5 px-4">Nhóm sản phẩm</th>
                                        <th class="py-3.5 px-4">ĐVT</th>
                                        <th class="py-3.5 px-4">Quy cách đóng gói</th>
                                        <th class="py-3.5 px-4 text-right">Định mức (Min – Max)</th>
                                        <th class="py-3.5 px-4 text-right">Tồn kho</th>
                                        <th class="py-3.5 px-4">Trạng thái</th>
                                        <th class="py-3.5 px-5 text-center">Thao tác</th>
                                    </tr>
                                </thead>
                                <tbody id="finishedProductTableBody" class="divide-y divide-slate-100">
                                    <!-- Render bằng JS -->
                                </tbody>
                            </table>
                        </div>

                        <!-- Thanh phân trang chuẩn style mới nhất -->
                        <div class="px-6 py-3.5 bg-white border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                            <div id="paginationInfo" class="text-xs text-slate-500">
                                Đang tải danh sách thành phẩm...
                            </div>
                            <div id="paginationControls" class="flex items-center gap-1.5">
                                <!-- Render bằng JS -->
                            </div>
                        </div>
                    </div>

                    <!-- 2 Khối Chi Tiết Thành Phẩm Đang Chọn (Đồng bộ bố cục 2 card phía dưới của ảnh mẫu) -->
                    <div id="detailCardsContainer" class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                        <!-- Render bằng JS -->
                    </div>

                </div>

<!-- ==================== MODAL THÊM / CHỈNH SỬA THÀNH PHẨM ==================== -->
<div id="productFormModal" class="fixed inset-0 bg-slate-900/50 z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-xl border border-slate-200 max-w-2xl w-full overflow-hidden animate-fadeIn">
            <div class="px-6 py-4 bg-espresso-900 text-white flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-amberbrand-500 flex items-center justify-center text-white">
                        <i id="modalHeaderIcon" class="fa-solid fa-cookie-bite text-sm"></i>
                    </div>
                    <div>
                        <h3 id="modalHeaderTitle" class="text-base font-bold">Thêm thành phẩm mới</h3>
                        <p id="modalHeaderSubtitle" class="text-[11px] text-amber-300">Khai báo thông tin Master Data bánh quy thành phẩm vào hệ thống</p>
                    </div>
                </div>
                <button onclick="closeProductFormModal()" class="text-white/70 hover:text-white cursor-pointer">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form id="productForm" onsubmit="submitProductForm(event)" class="p-6 space-y-4 text-sm">
                <!-- Hộp thông báo lỗi validation (Ngoại lệ 7.1 & 7.2) -->
                <div id="formErrorBanner" class="hidden p-3.5 rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs flex items-start gap-2.5">
                    <i class="fa-solid fa-circle-exclamation text-red-500 text-sm mt-0.5"></i>
                    <div id="formErrorText" class="font-medium"></div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <div class="flex items-center justify-between h-5 mb-1.5">
                            <label class="text-xs font-semibold text-slate-700">
                                Mã thành phẩm (MATP) <span class="text-red-500">*</span>
                            </label>
                        </div>
                        <input type="text" id="fieldMaTP" placeholder="VD: TP014"
                            class="w-full h-10 px-3.5 py-2 border border-slate-300 rounded-lg text-sm font-semibold text-slate-900 focus:outline-none focus:border-amberbrand-500 uppercase">
                    </div>

                    <div>
                        <div class="flex items-center justify-between h-5 mb-1.5">
                            <label class="text-xs font-semibold text-slate-700">
                                Nhóm sản phẩm <span class="text-red-500">*</span>
                            </label>
                        </div>
                        <select id="fieldTenNhom"
                            class="w-full h-10 px-3.5 py-2 border border-slate-300 rounded-lg bg-white text-sm text-slate-900 focus:outline-none focus:border-amberbrand-500">
                            <!-- Nạp từ nhomthanhpham -->
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <div class="flex items-center justify-between h-5 mb-1.5">
                            <label class="text-xs font-semibold text-slate-700">
                                Tên thành phẩm <span class="text-red-500">*</span>
                            </label>
                        </div>
                        <input type="text" id="fieldTenTP" placeholder="VD: Bánh quy bơ Hạnh Nhân Cao Cấp 350g"
                            class="w-full h-10 px-3.5 py-2 border border-slate-300 rounded-lg text-sm text-slate-900 focus:outline-none focus:border-amberbrand-500">
                    </div>

                    <div>
                        <div class="flex items-center justify-between h-5 mb-1.5">
                            <label class="text-xs font-semibold text-slate-700">
                                Đơn vị tính cơ sở <span class="text-red-500">*</span>
                            </label>
                            <div class="relative group/lock inline-flex items-center">
                                <span id="unitLockedBadge" title="Đơn vị tính cơ sở đã được khóa do thành phẩm này đã phát sinh giao dịch nhập/xuất kho."
                                    class="hidden text-[10px] font-semibold text-amber-700 bg-amber-50 px-2 py-0.5 rounded border border-amber-200 cursor-help flex items-center gap-1 transition-all">
                                    <i class="fa-solid fa-lock text-[10px]"></i>
                                    <span>Đã khóa</span>
                                    <!-- Tooltip tinh tế khi rê chuột vào nút Đã khóa -->
                                    <div class="absolute bottom-full right-0 mb-2 hidden group-hover/lock:flex flex-col w-64 p-2.5 bg-slate-900 text-white text-[11px] font-normal rounded-xl shadow-2xl border border-slate-700 z-50 pointer-events-none">
                                        <div class="flex items-start gap-1.5 leading-relaxed text-left">
                                            <i class="fa-solid fa-circle-info text-amber-400 mt-0.5 shrink-0 text-xs"></i>
                                            <span>Đơn vị tính cơ sở đã được khóa cố định do thành phẩm này đã phát sinh giao dịch nhập/xuất kho.</span>
                                        </div>
                                        <div class="w-2 h-2 bg-slate-900 rotate-45 absolute -bottom-1 right-4 border-r border-b border-slate-700"></div>
                                    </div>
                                </span>
                            </div>
                        </div>
                        <select id="fieldDonViTinh"
                            class="w-full h-10 px-3.5 py-2 border border-slate-300 rounded-lg bg-white text-sm text-slate-900 focus:outline-none focus:border-amberbrand-500">
                            <option value="">-- Chọn đơn vị tính --</option>
                            <option value="Hộp">Hộp</option>
                            <option value="Gói">Gói</option>
                            <option value="Thanh">Thanh</option>
                            <option value="Thùng">Thùng</option>
                            <option value="Khay">Khay</option>
                        </select>
                    </div>

                    <div>
                        <div class="flex items-center justify-between h-5 mb-1.5">
                            <label class="text-xs font-semibold text-slate-700">
                                Quy cách đóng gói
                            </label>
                        </div>
                        <div class="flex gap-2">
                            <input type="number" id="fieldQuyCachSo" min="1" placeholder="VD: 24"
                                class="w-5/12 h-10 px-3 py-2 border border-slate-300 rounded-lg text-sm text-slate-900 focus:outline-none focus:border-amberbrand-500 font-medium">
                            <select id="fieldQuyCachDonVi" disabled title="Vui lòng chọn đơn vị tính cơ sở trước"
                                class="w-7/12 h-10 px-3 py-2 border border-slate-300 rounded-lg bg-slate-100 text-slate-400 text-sm focus:outline-none focus:border-amberbrand-500 cursor-not-allowed transition-all">
                                <option value="">-- Chọn ĐVT trước --</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between h-5 mb-1.5">
                            <label class="text-xs font-semibold text-slate-700">
                                Định mức tồn tối thiểu (Min) <span class="text-red-500">*</span>
                            </label>
                        </div>
                        <input type="number" id="fieldMin" min="0" placeholder="VD: 100"
                            class="w-full h-10 px-3.5 py-2 border border-slate-300 rounded-lg text-sm font-semibold text-slate-900 focus:outline-none focus:border-amberbrand-500">
                    </div>

                    <div>
                        <div class="flex items-center justify-between h-5 mb-1.5">
                            <label class="text-xs font-semibold text-slate-700">
                                Định mức tồn tối đa (Max) <span class="text-red-500">*</span>
                            </label>
                        </div>
                        <input type="number" id="fieldMax" min="0" placeholder="VD: 5000"
                            class="w-full h-10 px-3.5 py-2 border border-slate-300 rounded-lg text-sm font-semibold text-slate-900 focus:outline-none focus:border-amberbrand-500">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">
                            Mô tả & Lưu ý bảo quản
                        </label>
                        <textarea id="fieldMoTa" rows="2" placeholder="VD: Bảo quản nơi khô ráo, thoáng mát, nhiệt độ 20°C – 28°C, tránh ánh nắng trực tiếp..."
                            class="w-full px-3.5 py-2 border border-slate-300 rounded-lg text-sm text-slate-900 focus:outline-none focus:border-amberbrand-500"></textarea>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-200 flex items-center justify-end gap-3">
                    <button type="button" onclick="closeProductFormModal()"
                        class="px-4 py-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium cursor-pointer">
                        Hủy bỏ
                    </button>
                    <button type="submit" id="btnSubmitForm"
                        class="px-5 py-2.5 rounded-lg bg-amberbrand-500 hover:bg-amberbrand-600 text-white text-sm font-semibold flex items-center gap-2 shadow-sm cursor-pointer">
                        <i class="fa-solid fa-check"></i>
                        <span id="btnSubmitFormLabel">Xác nhận lưu thành phẩm</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

<!-- ==================== MODAL XÁC NHẬN VÔ HIỆU HÓA (LUỒNG 3.2) ==================== -->
<div id="deactivateModal" class="fixed inset-0 bg-slate-900/50 z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-xl shadow-xl border border-slate-200 max-w-md w-full overflow-hidden">
            <div class="p-6 space-y-4">
                <div class="flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-full bg-amber-100 text-amberbrand-600 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-triangle-exclamation text-lg"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Xác nhận ngừng hoạt động thành phẩm</h3>
                        <p id="deactivateMessage" class="text-sm text-slate-600 mt-1.5 leading-relaxed">
                            Bạn có chắc chắn muốn ngừng hoạt động thành phẩm này?
                        </p>
                    </div>
                </div>
            </div>
            <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex justify-end gap-2.5">
                <button onclick="closeDeactivateModal()"
                    class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-sm font-medium cursor-pointer">
                    Hủy
                </button>
                <button onclick="confirmDeactivateProduct()"
                    class="px-4 py-2 rounded-lg bg-amberbrand-500 hover:bg-amberbrand-600 text-white text-sm font-semibold cursor-pointer">
                    Xác nhận ngừng hoạt động
                </button>
            </div>
        </div>
    </div>

<!-- ==================== JAVASCRIPT XỬ LÝ GIAO DIỆN (100% CSDL REAL MYSQL) ==================== -->
<script>
        // ==================== 1. DỮ LIỆU THỰC TẾ TỪ CSDL MYSQL (quanlykho_vuotqua) ====================
        const nhomThanhPhamData = <?= json_encode($danhSachNhom ?? [], JSON_UNESCAPED_UNICODE) ?>;
        let thanhPhamList = <?= json_encode($danhSachThanhPham ?? [], JSON_UNESCAPED_UNICODE) ?>;

        // ==================== 2. STATE QUẢN LÝ GIAO DIỆN ====================
        let currentPage = 1;
        const pageSize = 5;
        let selectedMaTP = (thanhPhamList.length > 0) ? thanhPhamList[0].maTP : 'TP001';
        let editingMaTP = null; // null = Thêm mới, string = Chỉnh sửa
        let pendingDeactivateMaTP = null;

        // ==================== 3. LỌC & PHÂN TRANG DỮ LIỆU ====================
        function populateGroupDropdowns() {
            const filterSelect = document.getElementById('filterGroup');
            const formSelect = document.getElementById('fieldTenNhom');
            if (!filterSelect || !formSelect) return;

            filterSelect.innerHTML = '<option value="ALL">Tất cả nhóm sản phẩm</option>';
            formSelect.innerHTML = '<option value="">-- Chọn nhóm sản phẩm --</option>';

            nhomThanhPhamData.forEach(nhom => {
                const opt1 = document.createElement('option');
                opt1.value = nhom.maNhom;
                opt1.textContent = `${nhom.maNhom} - ${nhom.tenNhom}`;
                filterSelect.appendChild(opt1);

                const opt2 = document.createElement('option');
                opt2.value = nhom.maNhom;
                opt2.textContent = `${nhom.maNhom} — ${nhom.tenNhom}`;
                formSelect.appendChild(opt2);
            });
        }

        // Ràng buộc liên động (Cascading Dropdown): Lọc quy cách theo ĐVT cơ sở
        function updatePackagingUnitOptions(unit, preselectedValue = '') {
            const qcSelect = document.getElementById('fieldQuyCachDonVi');
            if (!qcSelect) return;

            const packagingMap = {
                'Hộp': ['hộp/thùng', 'hộp/két', 'hộp/khay', 'hộp/pallet'],
                'Gói': ['gói/thùng', 'gói/két', 'gói/khay', 'gói/pallet'],
                'Thanh': ['thanh/thùng', 'thanh/két', 'thanh/pallet'],
                'Khay': ['khay/thùng', 'khay/pallet'],
                'Thùng': ['thùng/pallet', 'thùng/kiện']
            };

            if (!unit || !packagingMap[unit]) {
                qcSelect.disabled = true;
                qcSelect.className = 'w-7/12 h-10 px-3 py-2 border border-slate-300 rounded-lg bg-slate-100 text-slate-400 text-sm focus:outline-none focus:border-amberbrand-500 cursor-not-allowed transition-all';
                qcSelect.title = 'Vui lòng chọn đơn vị tính cơ sở trước';
                qcSelect.innerHTML = '<option value="">-- Chọn ĐVT trước --</option>';
                qcSelect.value = '';
            } else {
                qcSelect.disabled = false;
                qcSelect.className = 'w-7/12 h-10 px-3 py-2 border border-slate-300 rounded-lg bg-white text-slate-900 text-sm focus:outline-none focus:border-amberbrand-500 cursor-pointer transition-all';
                qcSelect.title = 'Chọn quy cách đóng gói phù hợp';

                let html = '<option value="">-- Chọn quy cách --</option>';
                packagingMap[unit].forEach(pkg => {
                    html += `<option value="${pkg}">${pkg}</option>`;
                });
                qcSelect.innerHTML = html;

                if (preselectedValue && packagingMap[unit].includes(preselectedValue)) {
                    qcSelect.value = preselectedValue;
                } else {
                    qcSelect.value = '';
                }
            }
        }

        function getFilteredProducts() {
            const keyword = (document.getElementById('searchInput')?.value || '').trim().toLowerCase();
            const groupFilter = document.getElementById('filterGroup')?.value || 'ALL';
            const statusFilter = document.getElementById('filterStatus')?.value || 'ALL';

            return thanhPhamList.filter(tp => {
                const matchKeyword = !keyword ||
                    (tp.maTP && tp.maTP.toLowerCase().includes(keyword)) ||
                    (tp.tenTP && tp.tenTP.toLowerCase().includes(keyword)) ||
                    (tp.quyCachDongGoi && tp.quyCachDongGoi.toLowerCase().includes(keyword));
                const matchGroup = groupFilter === 'ALL' || tp.maNhom === groupFilter || tp.tenNhom === groupFilter;
                const matchStatus = statusFilter === 'ALL' || tp.trangThai === statusFilter;
                return matchKeyword && matchGroup && matchStatus;
            });
        }

        function onFilterChange() {
            currentPage = 1;
            renderAll();
        }

        function goToPage(page) {
            const filtered = getFilteredProducts();
            const totalPages = Math.max(1, Math.ceil(filtered.length / pageSize));
            currentPage = Math.min(Math.max(1, page), totalPages);
            renderAll();
        }

        function selectProductRow(maTP) {
            selectedMaTP = maTP;
            renderAll();
        }

        // ==================== 4. RENDER KPI, BẢNG, PHÂN TRANG & CHI TIẾT ====================
        function renderKPICards() {
            const totalCount = thanhPhamList.length;
            const activeCount = thanhPhamList.filter(x => x.trangThai === 'Hoạt động').length;
            const inactiveCount = totalCount - activeCount;
            const totalStockUnits = thanhPhamList.reduce((acc, item) => acc + Number(item.soLuongTon), 0);

            document.getElementById('kpiSummaryRow').innerHTML = `
                <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-2xs flex items-center justify-between">
                    <div>
                        <span class="text-xs font-medium text-slate-500">Tổng danh mục thành phẩm</span>
                        <div class="text-xl font-bold text-slate-900 mt-1">${totalCount} <span class="text-xs font-normal text-slate-500">sản phẩm</span></div>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-amberbrand-50 text-amberbrand-500 flex items-center justify-center">
                        <i class="fa-solid fa-cookie-bite text-lg"></i>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-2xs flex items-center justify-between">
                    <div>
                        <span class="text-xs font-medium text-slate-500">Đang hoạt động</span>
                        <div class="text-xl font-bold text-slate-900 mt-1">${activeCount} <span class="text-xs font-normal text-slate-500">/ ${inactiveCount} ngừng HĐ</span></div>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <i class="fa-solid fa-circle-check text-lg"></i>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-2xs flex items-center justify-between">
                    <div>
                        <span class="text-xs font-medium text-slate-500">Nhóm dòng bánh quy</span>
                        <div class="text-xl font-bold text-slate-900 mt-1">${nhomThanhPhamData.length} <span class="text-xs font-normal text-slate-500">nhóm sản phẩm</span></div>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                        <i class="fa-solid fa-layer-group text-lg"></i>
                    </div>
                </div>

                <div class="bg-white rounded-xl border border-slate-200/90 p-4 shadow-2xs flex items-center justify-between">
                    <div>
                        <span class="text-xs font-medium text-slate-500">Tổng tồn kho thành phẩm</span>
                        <div class="text-xl font-bold text-slate-900 mt-1">${totalStockUnits.toLocaleString('vi-VN')} <span class="text-xs font-normal text-slate-500">đơn vị</span></div>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-slate-100 text-slate-700 flex items-center justify-center">
                        <i class="fa-solid fa-boxes-stacked text-lg"></i>
                    </div>
                </div>
            `;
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
                    <span>Ngừng hoạt động</span>
                </span>
            `;
        }

        function renderTableAndPagination() {
            const filtered = getFilteredProducts();
            const totalItems = filtered.length;
            const totalPages = Math.max(1, Math.ceil(totalItems / pageSize));
            if (currentPage > totalPages) currentPage = totalPages;

            const startIdx = (currentPage - 1) * pageSize;
            const pageItems = filtered.slice(startIdx, startIdx + pageSize);

            const tbody = document.getElementById('finishedProductTableBody');

            if (pageItems.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="9" class="py-10 text-center text-slate-500 text-sm">
                            <i class="fa-regular fa-folder-open text-2xl text-slate-300 block mb-2"></i>
                            Không tìm thấy thành phẩm nào phù hợp với điều kiện tìm kiếm.
                        </td>
                    </tr>
                `;
            } else {
                tbody.innerHTML = pageItems.map(tp => {
                    const isSelected = tp.maTP === selectedMaTP;
                    const isInactive = tp.trangThai === 'Ngừng hoạt động';

                    return `
                        <tr onclick="selectProductRow('${tp.maTP}')"
                            class="cursor-pointer transition ${isSelected ? 'bg-amberbrand-50/90 font-medium' : ''} ${isInactive ? 'opacity-70' : ''}">
                            <td class="py-3.5 px-5 font-semibold text-slate-900">
                                <div class="flex items-center gap-2">
                                    <span class="w-1.5 h-4 rounded-sm ${isSelected ? 'bg-amberbrand-500' : 'bg-transparent'}"></span>
                                    <span>${tp.maTP}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 font-medium text-slate-900">${tp.tenTP}</td>
                            <td class="py-3.5 px-4 text-slate-700 font-medium">${tp.tenNhom || tp.maNhom}</td>
                            <td class="py-3.5 px-4 text-slate-700">${tp.donViTinh}</td>
                            <td class="py-3.5 px-4 text-slate-600">${tp.quyCachDongGoi || '—'}</td>
                            <td class="py-3.5 px-4 text-right text-slate-700">
                                <span class="font-medium">${Number(tp.soLuongToiThieu).toLocaleString('vi-VN')}</span>
                                <span class="text-slate-400 mx-1">–</span>
                                <span class="font-medium">${Number(tp.soLuongToiDa).toLocaleString('vi-VN')}</span>
                            </td>
                            <td class="py-3.5 px-4 text-right font-bold text-slate-900">
                                ${Number(tp.soLuongTon).toLocaleString('vi-VN')} ${tp.donViTinh}
                            </td>
                            <td class="py-3.5 px-4">
                                ${renderStatusDot(tp.trangThai)}
                            </td>
                            <td class="py-3.5 px-5 text-center" onclick="event.stopPropagation()">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <button onclick="openEditModal('${tp.maTP}')" title="Chỉnh sửa thông tin thành phẩm"
                                        class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-amber-50 hover:border-amber-300 hover:text-amber-700 text-slate-700 text-xs font-medium transition flex items-center gap-1.5 cursor-pointer">
                                        <i class="fa-regular fa-pen-to-square"></i>
                                        <span>Sửa</span>
                                    </button>
                                    ${tp.trangThai === 'Hoạt động' ? `
                                        <button onclick="requestDeactivate('${tp.maTP}')" title="Vô hiệu hóa (Ngừng hoạt động)"
                                            class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-red-50 hover:border-red-200 hover:text-red-600 text-slate-600 text-xs font-medium transition flex items-center gap-1.5 cursor-pointer">
                                            <i class="fa-solid fa-ban"></i>
                                            <span>Ngừng HĐ</span>
                                        </button>
                                    ` : `
                                        <button onclick="reactivateProduct('${tp.maTP}')" title="Kích hoạt lại thành phẩm"
                                            class="px-2.5 py-1.5 rounded-lg border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-xs font-medium transition flex items-center gap-1.5 cursor-pointer">
                                            <i class="fa-solid fa-rotate-left"></i>
                                            <span>Mở lại</span>
                                        </button>
                                    `}
                                </div>
                            </td>
                        </tr>
                    `;
                }).join('');
            }

            // Cập nhật thông tin & nút phân trang
            const fromNum = totalItems === 0 ? 0 : startIdx + 1;
            const toNum = Math.min(startIdx + pageSize, totalItems);
            document.getElementById('paginationInfo').textContent =
                `Hiển thị ${fromNum}–${toNum} trên tổng số ${totalItems} thành phẩm`;

            let pageButtonsHTML = `
                <button onclick="goToPage(${currentPage - 1})" ${currentPage === 1 ? 'disabled' : ''}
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
                    <button onclick="goToPage(${p})"
                        class="w-8 h-8 rounded-lg border text-xs transition cursor-pointer ${activeBtnClass}">
                        ${p}
                    </button>
                `;
            }

            pageButtonsHTML += `
                <button onclick="goToPage(${currentPage + 1})" ${currentPage === totalPages ? 'disabled' : ''}
                    class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium flex items-center gap-1 ${currentPage === totalPages ? 'text-slate-300 cursor-not-allowed' : 'text-slate-600 hover:bg-slate-50 cursor-pointer'}">
                    <span>Sau</span>
                    <i class="fa-solid fa-chevron-right text-[10px]"></i>
                </button>
            `;

            document.getElementById('paginationControls').innerHTML = pageButtonsHTML;
        }

        function renderDetailCards() {
            const tp = thanhPhamList.find(x => x.maTP === selectedMaTP) || thanhPhamList[0];
            if (!tp) return;

            const nhomInfo = nhomThanhPhamData.find(n => n.maNhom === tp.maNhom || n.tenNhom === tp.tenNhom);
            const stockPercent = tp.soLuongToiDa > 0
                ? Math.min(100, Math.round((tp.soLuongTon / tp.soLuongToiDa) * 100))
                : 0;

            let stockHealthText = 'Mức tồn an toàn';
            let stockDotColor = 'bg-emerald-500';
            if (tp.soLuongTon === 0) {
                stockHealthText = 'Hết tồn kho (0)';
                stockDotColor = 'bg-slate-400';
            } else if (tp.soLuongTon < tp.soLuongToiThieu) {
                stockHealthText = 'Dưới định mức tối thiểu (Cần sản xuất)';
                stockDotColor = 'bg-red-500';
            } else if (tp.soLuongTon > tp.soLuongToiDa) {
                stockHealthText = 'Vượt định mức tối đa';
                stockDotColor = 'bg-amber-500';
            }

            document.getElementById('detailCardsContainer').innerHTML = `
                <!-- Card Trái: Chi Tiết Thông Tin Thành Phẩm (7 cột) -->
                <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200/90 p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3.5">
                        <div class="flex items-center gap-2.5">
                            <i class="fa-solid fa-file-lines text-amberbrand-500 text-base"></i>
                            <h3 class="text-base font-bold text-slate-900">Chi Tiết Thông Tin Thành Phẩm</h3>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-x-5 gap-y-4 text-sm">
                        <div class="col-span-2 sm:col-span-2">
                            <span class="text-xs text-slate-500 block">Tên thương mại thành phẩm</span>
                            <strong class="text-slate-900 mt-1 block">${tp.tenTP}</strong>
                        </div>
                        <div>
                            <span class="text-xs text-slate-500 block">Đơn vị tính cơ sở</span>
                            <strong class="text-slate-900 mt-1 block">
                                ${tp.donViTinh}
                                ${tp.hasTransactions ? '<i class="fa-solid fa-lock text-amber-600 text-xs ml-1" title="Đã khóa do có giao dịch kho"></i>' : ''}
                            </strong>
                        </div>
                        <div>
                            <span class="text-xs text-slate-500 block">Nhóm sản phẩm</span>
                            <strong class="text-slate-900 mt-1 block">${tp.tenNhom || tp.maNhom}</strong>
                        </div>
                        <div>
                            <span class="text-xs text-slate-500 block">Quy cách đóng gói</span>
                            <strong class="text-slate-900 mt-1 block">${tp.quyCachDongGoi || 'Chưa cập nhật'}</strong>
                        </div>
                        <div>
                            <span class="text-xs text-slate-500 block">Trạng thái sử dụng</span>
                            <div class="mt-1">${renderStatusDot(tp.trangThai)}</div>
                        </div>
                        <div class="col-span-2 sm:col-span-3 bg-slate-50/80 p-3.5 rounded-lg border border-slate-200/70">
                            <span class="text-xs font-semibold text-slate-600 block mb-1">Mô tả & Quy chuẩn bảo quản kho</span>
                            <p class="text-xs text-slate-700 leading-relaxed">${tp.moTa || (nhomInfo ? nhomInfo.moTa : 'Bảo quản nơi khô ráo, thoáng mát.')}</p>
                        </div>
                    </div>
                </div>

                <!-- Card Phải: Định Mức Tồn Kho & Thao Tác Nhanh (5 cột) -->
                <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200/90 p-6 shadow-sm flex flex-col justify-between space-y-4">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3.5">
                            <div class="flex items-center gap-2.5">
                                <i class="fa-solid fa-sliders text-amberbrand-500 text-base"></i>
                                <h3 class="text-base font-bold text-slate-900">Định Mức Tồn Kho An Toàn</h3>
                            </div>
                            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-800">
                                <span class="w-2.5 h-2.5 rounded-full ${stockDotColor}"></span>
                                <span>${stockHealthText}</span>
                            </span>
                        </div>

                        <div class="grid grid-cols-3 gap-3 text-center">
                            <div class="p-3 rounded-lg bg-slate-50 border border-slate-200/70">
                                <span class="text-[11px] text-slate-500 block">Tồn tối thiểu (Min)</span>
                                <strong class="text-sm font-bold text-slate-900 mt-1 block">${Number(tp.soLuongToiThieu).toLocaleString('vi-VN')}</strong>
                            </div>
                            <div class="p-3 rounded-lg bg-slate-50 border border-slate-200/70">
                                <span class="text-[11px] text-amber-700 block font-medium">Tồn hiện tại</span>
                                <strong class="text-sm font-extrabold text-amber-600 mt-1 block">${Number(tp.soLuongTon).toLocaleString('vi-VN')}</strong>
                            </div>
                            <div class="p-3 rounded-lg bg-slate-50 border border-slate-200/70">
                                <span class="text-[11px] text-slate-500 block">Tồn tối đa (Max)</span>
                                <strong class="text-sm font-bold text-slate-900 mt-1 block">${Number(tp.soLuongToiDa).toLocaleString('vi-VN')}</strong>
                            </div>
                        </div>

                        <div>
                            <div class="flex justify-between text-xs text-slate-500 mb-1.5">
                                <span>Tỷ lệ lấp đầy so với định mức Max</span>
                                <span class="font-semibold text-slate-800">${stockPercent}%</span>
                            </div>
                            <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                                <div class="h-full bg-amberbrand-500 rounded-full transition-all" style="width: ${stockPercent}%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                        <button onclick="openEditModal('${tp.maTP}')"
                            class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold flex items-center gap-1.5 cursor-pointer">
                            <i class="fa-regular fa-pen-to-square"></i>
                            <span>Chỉnh sửa định mức</span>
                        </button>
                        ${tp.trangThai === 'Hoạt động' ? `
                            <button onclick="requestDeactivate('${tp.maTP}')"
                                class="px-4 py-2 rounded-lg bg-amberbrand-500 hover:bg-amberbrand-600 text-white text-xs font-semibold flex items-center gap-1.5 shadow-2xs cursor-pointer">
                                <i class="fa-solid fa-ban"></i>
                                <span>Ngừng hoạt động</span>
                            </button>
                        ` : `
                            <button onclick="reactivateProduct('${tp.maTP}')"
                                class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold flex items-center gap-1.5 shadow-2xs cursor-pointer">
                                <i class="fa-solid fa-rotate-left"></i>
                                <span>Kích hoạt lại</span>
                            </button>
                        `}
                    </div>
                </div>
            `;
        }

        function renderAll() {
            renderKPICards();
            renderTableAndPagination();
            renderDetailCards();
        }

        // ==================== 5. LUỒNG THÊM MỚI & CẬP NHẬT THÀNH PHẨM (UC 3.3) ====================
        function clearFormValidationStyles() {
            document.getElementById('formErrorBanner').classList.add('hidden');
            ['fieldMaTP', 'fieldTenTP', 'fieldTenNhom', 'fieldDonViTinh', 'fieldQuyCachSo', 'fieldQuyCachDonVi', 'fieldMin', 'fieldMax'].forEach(id => {
                const el = document.getElementById(id);
                if (el) el.classList.remove('border-red-500', 'bg-red-50/40');
            });
        }

        function showFormError(message, invalidFieldIds = []) {
            const banner = document.getElementById('formErrorBanner');
            const textEl = document.getElementById('formErrorText');
            textEl.textContent = message;
            banner.classList.remove('hidden');

            invalidFieldIds.forEach(id => {
                const el = document.getElementById(id);
                if (el) el.classList.add('border-red-500', 'bg-red-50/40');
            });
        }

        function openCreateModal() {
            editingMaTP = null;
            clearFormValidationStyles();

            document.getElementById('modalHeaderTitle').textContent = 'Thêm thành phẩm mới';
            document.getElementById('modalHeaderSubtitle').textContent = 'Khai báo thông tin Master Data bánh quy thành phẩm vào hệ thống';
            document.getElementById('btnSubmitFormLabel').textContent = 'Xác nhận lưu thành phẩm';

            // Gợi ý mã tiếp theo
            let nextNum = thanhPhamList.length + 1;
            let suggestedCode = 'TP' + String(nextNum).padStart(3, '0');
            while (thanhPhamList.some(x => x.maTP === suggestedCode)) {
                nextNum++;
                suggestedCode = 'TP' + String(nextNum).padStart(3, '0');
            }

            const fieldMaTP = document.getElementById('fieldMaTP');
            fieldMaTP.value = suggestedCode;
            fieldMaTP.disabled = false;
            fieldMaTP.classList.remove('bg-slate-100', 'text-slate-500');

            // Bắt buộc người dùng tự chọn, không auto-fill
            document.getElementById('fieldTenTP').value = '';
            document.getElementById('fieldTenNhom').value = '';

            const fieldDVT = document.getElementById('fieldDonViTinh');
            fieldDVT.value = '';
            fieldDVT.disabled = false;
            fieldDVT.classList.remove('bg-slate-100', 'text-slate-500', 'cursor-not-allowed');
            document.getElementById('unitLockedBadge').classList.add('hidden');

            document.getElementById('fieldQuyCachSo').value = '';
            updatePackagingUnitOptions(''); // Khóa mờ và hiển thị '-- Chọn ĐVT trước --'
            document.getElementById('fieldMin').value = '';
            document.getElementById('fieldMax').value = '';
            document.getElementById('fieldMoTa').value = '';

            document.getElementById('productFormModal').classList.remove('hidden');
        }

        function openEditModal(maTP) {
            const tp = thanhPhamList.find(x => x.maTP === maTP);
            if (!tp) return;

            editingMaTP = maTP;
            clearFormValidationStyles();

            document.getElementById('modalHeaderTitle').textContent = `Chỉnh sửa thành phẩm (${tp.maTP})`;
            document.getElementById('modalHeaderSubtitle').textContent = 'Cập nhật quy cách đóng gói, mô tả bảo quản và định mức tồn kho Min / Max';
            document.getElementById('btnSubmitFormLabel').textContent = 'Xác nhận cập nhật';

            const fieldMaTP = document.getElementById('fieldMaTP');
            fieldMaTP.value = tp.maTP;
            fieldMaTP.disabled = true;
            fieldMaTP.classList.add('bg-slate-100', 'text-slate-500');

            document.getElementById('fieldTenTP').value = tp.tenTP;
            document.getElementById('fieldTenNhom').value = tp.maNhom;

            // Quy tắc 3.1: Khóa cố định Đơn vị tính nếu đã phát sinh giao dịch nhập/xuất kho
            const fieldDVT = document.getElementById('fieldDonViTinh');
            fieldDVT.value = tp.donViTinh;
            if (tp.hasTransactions) {
                fieldDVT.disabled = true;
                fieldDVT.classList.add('bg-slate-100', 'text-slate-500', 'cursor-not-allowed');
                document.getElementById('unitLockedBadge').classList.remove('hidden');
            } else {
                fieldDVT.disabled = false;
                fieldDVT.classList.remove('bg-slate-100', 'text-slate-500', 'cursor-not-allowed');
                document.getElementById('unitLockedBadge').classList.add('hidden');
            }

            // Phân tách số lượng và nạp quy cách tương ứng với ĐVT của sản phẩm
            let preselectedQcUnit = '';
            if (tp.quyCachDongGoi) {
                const match = tp.quyCachDongGoi.match(/^(\d+)\s*(.*)$/);
                if (match) {
                    document.getElementById('fieldQuyCachSo').value = match[1];
                    preselectedQcUnit = match[2];
                } else {
                    document.getElementById('fieldQuyCachSo').value = '';
                    preselectedQcUnit = tp.quyCachDongGoi;
                }
            } else {
                document.getElementById('fieldQuyCachSo').value = '';
            }
            updatePackagingUnitOptions(tp.donViTinh, preselectedQcUnit);
            document.getElementById('fieldMin').value = tp.soLuongToiThieu;
            document.getElementById('fieldMax').value = tp.soLuongToiDa;
            document.getElementById('fieldMoTa').value = tp.moTa || '';

            document.getElementById('productFormModal').classList.remove('hidden');
        }

        function closeProductFormModal() {
            document.getElementById('productFormModal').classList.add('hidden');
        }

        async function submitProductForm(e) {
            e.preventDefault();
            clearFormValidationStyles();

            const maTP = document.getElementById('fieldMaTP').value.trim().toUpperCase();
            const tenTP = document.getElementById('fieldTenTP').value.trim();
            const maNhom = document.getElementById('fieldTenNhom').value;
            const donViTinh = document.getElementById('fieldDonViTinh').value;
            
            const soQuyCach = document.getElementById('fieldQuyCachSo').value.trim();
            const dvtQuyCach = document.getElementById('fieldQuyCachDonVi').value.trim();
            let quyCachDongGoi = '';
            if (soQuyCach && dvtQuyCach) {
                quyCachDongGoi = `${soQuyCach} ${dvtQuyCach}`;
            } else if (soQuyCach) {
                quyCachDongGoi = `${soQuyCach}`;
            } else if (dvtQuyCach) {
                quyCachDongGoi = `${dvtQuyCach}`;
            }

            const minRaw = document.getElementById('fieldMin').value.trim();
            const maxRaw = document.getElementById('fieldMax').value.trim();
            const moTa = document.getElementById('fieldMoTa').value.trim();

            // Client-side validation: Bắt buộc chọn / nhập các trường (*)
            const missingFields = [];
            if (!maTP) missingFields.push('fieldMaTP');
            if (!tenTP) missingFields.push('fieldTenTP');
            if (!maNhom) missingFields.push('fieldTenNhom');
            if (!donViTinh) missingFields.push('fieldDonViTinh');
            if (minRaw === '') missingFields.push('fieldMin');
            if (maxRaw === '') missingFields.push('fieldMax');

            if (missingFields.length > 0) {
                showFormError('Vui lòng điền và chọn đầy đủ các trường thông tin bắt buộc (*).', missingFields);
                return;
            }

            const minVal = Number(minRaw);
            const maxVal = Number(maxRaw);

            if (isNaN(minVal) || isNaN(maxVal) || minVal < 0 || maxVal <= 0 || minVal > maxVal) {
                showFormError('Định mức tồn kho không hợp lệ. Yêu cầu: 0 ≤ Tối thiểu (Min) ≤ Tối đa (Max) và Max > 0.', ['fieldMin', 'fieldMax']);
                return;
            }

            const formData = new FormData();
            formData.append('csrf_token', window.csrfToken || '');
            formData.append('maTP', maTP);
            formData.append('tenTP', tenTP);
            formData.append('maNhom', maNhom);
            formData.append('donViTinh', donViTinh);
            formData.append('quyCachDongGoi', quyCachDongGoi);
            formData.append('soLuongToiThieu', minVal);
            formData.append('soLuongToiDa', maxVal);
            formData.append('moTa', moTa);

            const action = editingMaTP === null ? 'create' : 'update';
            const submitBtn = document.getElementById('btnSubmitForm');
            const originalBtnContent = submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Đang lưu...</span>';

            try {
                const response = await fetch(`index.php?page=vThanhPham&action=${action}`, {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();

                if (!response.ok || !result.success) {
                    showFormError(result.message || 'Đã xảy ra lỗi khi lưu thông tin thành phẩm!');
                    return;
                }

                closeProductFormModal();
                showToast(result.message, 'success');
                selectedMaTP = maTP;
                await refreshProductsData();
            } catch (err) {
                showFormError('Lỗi kết nối máy chủ: ' + err.message);
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnContent;
            }
        }

        // ==================== 6. LUỒNG VÔ HIỆU HÓA THÀNH PHẨM (LUỒNG 3.2 & NGOẠI LỆ 3.3) ====================
        function requestDeactivate(maTP) {
            const tp = thanhPhamList.find(x => x.maTP === maTP);
            if (!tp) return;

            // Ngoại lệ 3.3: Không thể ngừng hoạt động khi còn tồn kho hoặc giao dịch chờ
            if (Number(tp.soLuongTon) > 0 || tp.hasPendingOrders) {
                showToast(
                    `Thành phẩm "${tp.tenTP}" vẫn còn số lượng tồn kho (${Number(tp.soLuongTon).toLocaleString('vi-VN')} ${tp.donViTinh}) hoặc đơn hàng chờ xuất. Không thể ngừng hoạt động.`,
                    'error'
                );
                return;
            }

            pendingDeactivateMaTP = maTP;
            document.getElementById('deactivateMessage').innerHTML =
                `Bạn có chắc chắn muốn chuyển thành phẩm <strong>${tp.tenTP} (${tp.maTP})</strong> sang trạng thái <strong>Ngừng hoạt động</strong>? Dữ liệu lịch sử giao dịch vẫn được lưu giữ.`;
            document.getElementById('deactivateModal').classList.remove('hidden');
        }

        function closeDeactivateModal() {
            pendingDeactivateMaTP = null;
            document.getElementById('deactivateModal').classList.add('hidden');
        }

        async function confirmDeactivateProduct() {
            if (!pendingDeactivateMaTP) return;
            const formData = new FormData();
            formData.append('csrf_token', window.csrfToken || '');
            formData.append('maTP', pendingDeactivateMaTP);

            try {
                const response = await fetch('index.php?page=vThanhPham&action=deactivate', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();

                if (!response.ok || !result.success) {
                    showToast(result.message || 'Không thể ngừng hoạt động thành phẩm!', 'error');
                    return;
                }

                closeDeactivateModal();
                showToast(result.message, 'success');
                await refreshProductsData();
            } catch (err) {
                showToast('Lỗi kết nối máy chủ: ' + err.message, 'error');
            }
        }

        async function reactivateProduct(maTP) {
            if (!maTP) return;
            const formData = new FormData();
            formData.append('csrf_token', window.csrfToken || '');
            formData.append('maTP', maTP);

            try {
                const response = await fetch('index.php?page=vThanhPham&action=reactivate', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();

                if (!response.ok || !result.success) {
                    showToast(result.message || 'Không thể kích hoạt lại thành phẩm!', 'error');
                    return;
                }

                showToast(result.message, 'success');
                await refreshProductsData();
            } catch (err) {
                showToast('Lỗi kết nối máy chủ: ' + err.message, 'error');
            }
        }

        async function refreshProductsData() {
            try {
                const response = await fetch('index.php?page=vThanhPham&action=get_products');
                const data = await response.json();
                if (data.success && Array.isArray(data.products)) {
                    thanhPhamList = data.products;
                    if (!thanhPhamList.some(x => x.maTP === selectedMaTP) && thanhPhamList.length > 0) {
                        selectedMaTP = thanhPhamList[0].maTP;
                    }
                    renderAll();
                }
            } catch (err) {
                console.error('Lỗi khi tải lại dữ liệu thành phẩm:', err);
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
            toast.innerHTML = `${iconHTML}<span>${message}</span>`;
            container.appendChild(toast);

            setTimeout(() => {
                toast.remove();
            }, 4000);
        }

        // ==================== 8. KHỞI CHẠY GIAO DIỆN ====================
        function initProductView() {
            populateGroupDropdowns();
            renderAll();

            // Ràng buộc liên động (Cascading): khi ĐVT thay đổi, cập nhật ngay dropdown Quy cách
            const fieldDVT = document.getElementById('fieldDonViTinh');
            if (fieldDVT) {
                fieldDVT.addEventListener('change', function() {
                    updatePackagingUnitOptions(this.value);
                });
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initProductView);
        } else {
            initProductView();
        }
</script>
