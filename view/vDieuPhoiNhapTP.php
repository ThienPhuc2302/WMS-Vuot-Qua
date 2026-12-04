<?php
/**
 * =========================================================================
 * VIEW: vDieuPhoiNhapTP.php
 * Chức năng: Điều phối nhập thành phẩm
 * Use Case: UC 3.1 - Điều phối nhập thành phẩm
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 3 (05_Usecase/module 3 test case usecase fix.md)
 * Kiến trúc: Chuẩn BiscuitWMS MVC Layout
 *
 * Quy tắc Pure MVC BiscuitWMS:
 * - Chỉ chứa phần ruột giao diện (Header, Sidebar, Footer do controller nhúng từ view/layout/).
 * - Không viết SQL, không require/include, không khởi tạo Model/Controller trong View.
 * - Không hardcode dữ liệu giả (Zero Mock Data & No Hardcoded Vestiges).
 *
 * Biến đầu vào do cDieuPhoiNhapTP::index() truyền sang:
 * @var array      $dsPhieuChoDieuPhoi Danh sách phiếu yêu cầu nhập TP chờ điều phối (mỗi phiếu kèm mảng 'dsLo')
 * @var array      $dsKhoHoatDong      Danh sách kho tiếp nhận đang hoạt động ('Kho Thành phẩm', 'Kho Hàng lỗi')
 * @var array|null $currentUser        Thông tin Quản lý kho từ $_SESSION['user']
 * =========================================================================
 */

$dsPhieuChoDieuPhoi = isset($dsPhieuChoDieuPhoi) && is_array($dsPhieuChoDieuPhoi) ? $dsPhieuChoDieuPhoi : [];
$dsKhoHoatDong      = isset($dsKhoHoatDong) && is_array($dsKhoHoatDong) ? $dsKhoHoatDong : [];
$currentUser        = isset($currentUser) && is_array($currentUser) ? $currentUser : [];

$tenNguoiDieuPhoi = $currentUser['hoTen'] ?? '';
$maNguoiDieuPhoi  = $currentUser['maNV'] ?? '';
?>

<style>
    /* Đồng bộ bảng ERP với style chung BiscuitWMS */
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
        background-color: #fffbeb;
    }
</style>

<div id="vDieuPhoiNhapTPWrapper" class="max-w-7xl mx-auto space-y-5 pb-8">

    <!-- ==================== TIÊU ĐỀ CHỨC NĂNG & BREADCRUMB ==================== -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <nav id="dpTopBreadcrumb" aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
                <span>Quản lý Thành phẩm</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <span id="dpBreadcrumbCurrentList" class="text-slate-800 font-semibold">Điều phối nhập thành phẩm</span>
                <span id="dpBreadcrumbDetailSep" class="hidden text-slate-400"><i class="fa-solid fa-chevron-right text-[9px]"></i></span>
                <span id="dpBreadcrumbDetailMa" class="hidden text-slate-900 font-bold"></span>
            </nav>
            <h1 class="text-xl font-bold text-slate-900">Điều phối nhập thành phẩm</h1>
            <p class="text-sm text-slate-500 mt-1">
                Tiếp nhận phiếu yêu cầu nhập thành phẩm từ phân xưởng đã kiểm định QC và phân bổ kho lưu trữ phù hợp
            </p>
        </div>
    </div>

    <!-- ==================== PHẦN 1: DANH SÁCH PHIẾU YÊU CẦU NHẬP THÀNH PHẨM CHỜ ĐIỀU PHỐI ==================== -->
    <section id="dpListSection" class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-list-check text-amber-600 text-base"></i>
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wide">
                    DANH SÁCH PHIẾU YÊU CẦU NHẬP THÀNH PHẨM CHỜ ĐIỀU PHỐI
                </h2>
            </div>

            <!-- Bộ lọc & Tìm kiếm -->
            <div class="flex flex-wrap items-center gap-2.5 w-full sm:w-auto">
                <select id="dpFilterStatus" aria-label="Lọc trạng thái phiếu"
                    class="px-3 py-2 text-xs font-medium border border-slate-200 rounded-lg bg-slate-50/70 text-slate-700 focus:outline-none focus:border-amber-500 focus:bg-white">
                    <option value="NEED_DISPATCH" selected>Cần điều phối</option>
                    <option value="Đã điều phối">Đã điều phối</option>
                    <option value="ALL">Tất cả trạng thái</option>
                </select>

                <div class="relative flex-1 sm:w-64">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                    <input type="text" id="dpSearchInput" placeholder="Tìm mã phiếu, KHSX, phân xưởng..."
                        class="w-full pl-8 pr-3 py-2 text-xs border border-slate-200 rounded-lg bg-slate-50/70 focus:bg-white focus:outline-none focus:border-amber-500">
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse erp-table">
                <thead>
                    <tr>
                        <th class="py-3.5 px-5">Mã phiếu yêu cầu</th>
                        <th class="py-3.5 px-4">Kế hoạch SX</th>
                        <th class="py-3.5 px-4">Phân xưởng sản xuất</th>
                        <th class="py-3.5 px-4">Ngày yêu cầu</th>
                        <th class="py-3.5 px-4">Tiến độ kiểm định QC</th>
                        <th class="py-3.5 px-5">Trạng thái phiếu</th>
                    </tr>
                </thead>
                <tbody id="dpRequestTableBody" class="divide-y divide-slate-100">
                    <?php if (empty($dsPhieuChoDieuPhoi)): ?>
                        <tr>
                            <td colspan="6" class="py-10 px-6 text-center text-sm text-slate-500">
                                <i class="fa-regular fa-folder-open text-2xl text-slate-300 block mb-2"></i>
                                Hiện chưa có phiếu yêu cầu nhập thành phẩm nào đang chờ điều phối.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Thanh phân trang chuẩn style BiscuitWMS -->
        <div class="px-6 py-3.5 bg-white border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div id="dpPaginationInfo" class="text-xs text-slate-500"></div>
            <div id="dpPaginationControls" class="flex items-center gap-1.5"></div>
        </div>
    </section>

    <!-- ==================== MÀN HÌNH 2: TÁC NGHIỆP ĐIỀU PHỐI PHIẾU YÊU CẦU ==================== -->
    <div id="dpDetailViewWrapper" class="hidden space-y-5">

    <!-- ==================== PHẦN 2: 2 CARD SONG SONG (CHI TIẾT PHIẾU & KHO TIẾP NHẬN HOẠT ĐỘNG) ==================== -->
    <section id="dpDetailSection" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">

        <!-- Card Trái (5 cột): Thông tin chi tiết phiếu yêu cầu nhập -->
        <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200 p-6 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between border-b border-slate-100 pb-3.5 gap-2">
                    <div class="flex items-center gap-2.5">
                        <i class="fa-solid fa-file-invoice text-amber-600 text-base"></i>
                        <h3 class="text-base font-bold text-slate-900">Chi Tiết Phiếu Yêu Cầu Nhập</h3>
                    </div>
                </div>

                <!-- Nội dung chi tiết do JS render từ dữ liệu thật của Controller -->
                <div id="dpRequestDetailBody" class="pt-4">
                    <div class="py-8 text-center text-sm text-slate-400">
                        Chọn một phiếu yêu cầu ở bảng trên để xem thông tin chi tiết và tiến hành phân bổ kho.
                    </div>
                </div>
            </div>
        </div>

        <!-- Card Phải (7 cột): Danh sách kho tiếp nhận đang hoạt động (Danh sách phẳng chuẩn ERP) -->
        <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200/80 shadow-sm flex flex-col">
            <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-warehouse text-amber-600"></i>
                    Kho Tiếp Nhận Đang Hoạt Động
                </h3>
                <span class="text-xs font-medium text-slate-500">
                    <?= count($dsKhoHoatDong) ?> kho khả dụng
                </span>
            </div>

            <div class="divide-y divide-slate-100 px-5 max-h-[340px] overflow-y-auto">
                <?php if (empty($dsKhoHoatDong)): ?>
                    <div class="py-8 text-center text-xs text-slate-500">
                        Không có kho tiếp nhận nào đang ở trạng thái Hoạt động.
                    </div>
                <?php else: ?>
                    <?php foreach ($dsKhoHoatDong as $kho):
                        $sucChuaMax  = (float)($kho['sucChuaToiDa'] ?? 0);
                        $sucChuaHien = (float)($kho['sucChuaHienTai'] ?? 0);
                        $conTrong    = max(0, $sucChuaMax - $sucChuaHien);
                        $tyLeDay     = $sucChuaMax > 0 ? min(100, (int)round(($sucChuaHien / $sucChuaMax) * 100)) : 0;
                        $isKhoLoi    = (($kho['loaiKho'] ?? '') === 'Kho Hàng lỗi');
                        if ($isKhoLoi) {
                            $barColor = 'bg-slate-500';
                        } elseif ($tyLeDay > 90) {
                            $barColor = 'bg-rose-500';
                        } elseif ($tyLeDay >= 75) {
                            $barColor = 'bg-amber-600';
                        } else {
                            $barColor = 'bg-emerald-500';
                        }
                        $freeTextCls = (!$isKhoLoi && $tyLeDay < 75) ? 'text-emerald-700' : 'text-slate-900';
                    ?>
                        <div class="py-4 first:pt-4 last:pb-4">
                            <div class="flex items-start justify-between gap-3 mb-2">
                                <div class="min-w-0">
                                    <div class="text-sm font-semibold text-slate-800 truncate">
                                        <?= htmlspecialchars((string)($kho['tenKho'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                    <div class="text-xs text-slate-500 mt-0.5">
                                        <?= htmlspecialchars((string)($kho['maKho'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                        • <?= htmlspecialchars((string)($kho['loaiKho'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <span class="text-xs font-medium text-slate-500 block">Còn trống</span>
                                    <span class="text-sm font-bold <?= $freeTextCls ?> tabular-nums"><?= number_format($conTrong, 0, ',', '.') ?></span>
                                </div>
                            </div>

                            <!-- Thanh tiến độ mảnh -->
                            <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden my-2">
                                <div class="h-full <?= $barColor ?> rounded-full transition-all" style="width: <?= $tyLeDay ?>%"></div>
                            </div>

                            <div class="flex items-center justify-between text-xs text-slate-500">
                                <span>Đã dùng: <span class="font-medium text-slate-700 tabular-nums"><?= number_format($sucChuaHien, 0, ',', '.') ?></span> / <span class="tabular-nums"><?= number_format($sucChuaMax, 0, ',', '.') ?></span></span>
                                <span class="font-medium text-slate-600 tabular-nums"><?= $tyLeDay ?>%</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- ==================== PHẦN 3: BẢNG PHÂN BỔ KHO CHO TỪNG LÔ THÀNH PHẨM ==================== -->
    <form id="dpDispatchForm" class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-boxes-stacked text-amber-600 text-base"></i>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wide">
                    DANH SÁCH LÔ THÀNH PHẨM CẦN PHÂN BỔ KHO TIẾP NHẬN
                </h3>
            </div>
            <span id="dpLotHeaderMeta" class="text-xs text-slate-500"></span>
        </div>

        <!-- Hộp cảnh báo lỗi validation (Ngoại lệ 8.1 & 8.2) -->
        <div id="dpValidationAlert" class="hidden mx-6 mt-4 p-3.5 rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs flex items-start gap-2.5">
            <i class="fa-solid fa-circle-exclamation text-red-500 text-sm mt-0.5 shrink-0"></i>
            <div id="dpValidationAlertText" class="font-medium leading-relaxed"></div>
        </div>

        <div class="overflow-x-auto mt-2">
            <table class="w-full text-left border-collapse erp-table">
                <thead>
                    <tr>
                        <th class="py-3.5 px-5">Mã lô TP</th>
                        <th class="py-3.5 px-4">Tên thành phẩm &amp; Quy cách</th>
                        <th class="py-3.5 px-4 text-right">Số lượng</th>
                        <th class="py-3.5 px-4">NSX – HSD</th>
                        <th class="py-3.5 px-4">Kết quả QC</th>
                        <th class="py-3.5 px-5">Kho tiếp nhận chỉ định</th>
                    </tr>
                </thead>
                <tbody id="dpLotTableBody" class="divide-y divide-slate-100">
                    <tr>
                        <td colspan="6" class="py-8 px-6 text-center text-sm text-slate-400">
                            Chưa có dữ liệu lô thành phẩm để hiển thị.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Ghi chú điều phối & Nút xác nhận -->
        <div class="p-6 bg-slate-50/70 border-t border-slate-200 space-y-4">
            <div>
                <label for="dpGhiChu" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Ghi chú điều phối (Tùy chọn)
                </label>
                <input type="text" id="dpGhiChu" name="lyDoGiaiTrinh" maxlength="255"
                    placeholder="Nhập chỉ đạo cho nhân viên kho tiếp nhận (nếu có)..."
                    class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-lg bg-white text-slate-800 focus:outline-none focus:border-amber-500">
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                <div id="dpOrderStatusInfo" class="text-xs text-slate-500">
                    Mã lệnh điều phối: <strong class="text-slate-700">Tự động sinh khi xác nhận</strong> &middot; Trạng thái lệnh sinh ra: <strong class="text-amber-700">Chờ nhập kho</strong>
                </div>

                <div class="flex items-center gap-2.5">
                    <button type="button" id="dpBtnReset"
                        class="px-4 py-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium transition cursor-pointer">
                        Đặt lại
                    </button>
                    <button type="submit" id="dpBtnSubmit"
                        class="px-5 py-2.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold flex items-center gap-2 shadow-sm transition cursor-pointer disabled:bg-slate-300 disabled:text-slate-500 disabled:cursor-not-allowed">
                        <i class="fa-solid fa-check"></i>
                        <span>Xác nhận điều phối</span>
                    </button>
                </div>
            </div>
        </div>
    </form>
    </div>
</div>

<!-- Container Toast thông báo nội bộ (Không dùng alert/confirm) -->
<div id="dpToastContainer" class="fixed bottom-6 right-6 z-50 space-y-2.5 pointer-events-none"></div>

<script>
(function () {
    'use strict';

    // ==================== 1. NHẬN DỮ LIỆU THẬT TỪ CONTROLLER (ZERO MOCK) ====================
    window.wmsData = {
        requests: <?= json_encode($dsPhieuChoDieuPhoi, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
        warehouses: <?= json_encode($dsKhoHoatDong, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>
    };

    const state = {
        currentPage: 1,
        pageSize: 10,
        viewMode: 'list', // 'list' | 'detail'
        selectedMaPhieu: null,
        isSubmitting: false,
        pauseListRefresh: false // Cơ chế UX "Khoan một nhịp": giữ nguyên dòng vừa điều phối tại chỗ
    };

    // ==================== 2. HÀM TIỆN ÍCH CHỐNG XSS & ĐỊNH DẠNG ====================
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

    function formatNumberVN(num) {
        const parsed = Number(num);
        if (Number.isNaN(parsed)) return '0';
        return parsed.toLocaleString('vi-VN');
    }

    function renderStatusDot(statusText) {
        const text = statusText || '--';
        let dotClass = 'bg-amber-500';
        if (text === 'Đã điều phối' || text === 'Hoàn tất' || text === 'Đạt') {
            dotClass = 'bg-emerald-500';
        } else if (text === 'Đang điều phối') {
            dotClass = 'bg-blue-500';
        } else if (text === 'Đã kiểm định - Đạt' || text === 'Đã kiểm định - Không đạt') {
            dotClass = 'bg-amber-500';
        } else if (text === 'Không đạt' || text === 'Đã hủy') {
            dotClass = 'bg-red-500';
        }
        return `
            <span class="inline-flex items-center gap-2 text-xs font-medium text-slate-800 whitespace-nowrap">
                <span class="w-2.5 h-2.5 rounded-full ${dotClass} shrink-0"></span>
                <span>${escapeHtml(text)}</span>
            </span>
        `;
    }

    function showToast(message, type = 'success') {
        const container = document.getElementById('dpToastContainer');
        if (!container) return;

        const toast = document.createElement('div');
        let iconHtml = '<i class="fa-solid fa-circle-check text-emerald-400 text-base shrink-0"></i>';
        let borderClass = 'border-slate-700';

        if (type === 'error') {
            iconHtml = '<i class="fa-solid fa-circle-xmark text-red-400 text-base shrink-0"></i>';
            borderClass = 'border-red-500/60';
        } else if (type === 'info') {
            iconHtml = '<i class="fa-solid fa-circle-info text-amber-400 text-base shrink-0"></i>';
            borderClass = 'border-amber-500/50';
        }

        toast.className = `max-w-md px-4 py-3 rounded-xl shadow-lg bg-slate-900 border ${borderClass} text-white text-xs font-medium flex items-center gap-3 pointer-events-auto leading-relaxed`;
        toast.innerHTML = `${iconHtml}<span>${escapeHtml(message)}</span>`;
        container.appendChild(toast);

        setTimeout(() => toast.remove(), 4000);
    }

    // ==================== 3. LỌC, PHÂN TRANG & RENDER BẢNG PHIẾU YÊU CẦU ====================
    function getFilteredRequests() {
        const keyword = (document.getElementById('dpSearchInput').value || '').trim().toLowerCase();
        const statusFilter = document.getElementById('dpFilterStatus').value;

        return window.wmsData.requests.filter(req => {
            // Cơ chế "Khoan một nhịp": vẫn giữ phiếu đang chọn trên màn hình ngay sau khi lưu
            if (state.pauseListRefresh && req.maPhieuYeuCau === state.selectedMaPhieu) {
                return true;
            }
            const matchStatus = statusFilter === 'ALL'
                ? true
                : (statusFilter === 'NEED_DISPATCH'
                    ? (req.trangThai !== 'Đã điều phối' && req.trangThai !== 'Hoàn tất')
                    : req.trangThai === statusFilter);
            const matchKeyword = !keyword ||
                String(req.maPhieuYeuCau || '').toLowerCase().includes(keyword) ||
                String(req.maKeHoach || req.maChungTuGoc || '').toLowerCase().includes(keyword) ||
                String(req.maPhanXuong || req.phanXuong || '').toLowerCase().includes(keyword);
            return matchStatus && matchKeyword;
        });
    }

    function renderRequestTable() {
        const filtered = getFilteredRequests();
        const total = filtered.length;
        const totalPages = Math.max(1, Math.ceil(total / state.pageSize));
        if (state.currentPage > totalPages) state.currentPage = totalPages;

        const startIdx = (state.currentPage - 1) * state.pageSize;
        const pageItems = filtered.slice(startIdx, startIdx + state.pageSize);
        const tbody = document.getElementById('dpRequestTableBody');

        if (pageItems.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="py-10 px-6 text-center text-sm text-slate-500">
                        <i class="fa-regular fa-folder-open text-2xl text-slate-300 block mb-2"></i>
                        Không tìm thấy phiếu yêu cầu nhập thành phẩm phù hợp.
                    </td>
                </tr>
            `;
        } else {
            tbody.innerHTML = pageItems.map(req => {
                const isSelected = req.maPhieuYeuCau === state.selectedMaPhieu;
                const dsLo = Array.isArray(req.dsLo) ? req.dsLo : [];
                const totalLots = req.tongSoLo !== undefined ? Number(req.tongSoLo) : dsLo.length;
                const checkedLots = req.soLoDaKiemDinh !== undefined
                    ? Number(req.soLoDaKiemDinh)
                    : dsLo.filter(l => l.trangThaiKiemDinh === 'Đạt' || l.trangThaiKiemDinh === 'Không đạt').length;

                return `
                    <tr data-ma-phieu="${escapeHtml(req.maPhieuYeuCau)}"
                        class="dp-request-row group cursor-pointer transition ${isSelected ? 'bg-amber-50 font-medium' : 'hover:bg-slate-50'}">
                        <td class="py-3.5 px-5 font-semibold text-slate-900">
                            <div class="flex items-center gap-2.5">
                                <span class="w-1.5 h-4 rounded-sm ${isSelected ? 'bg-amber-600' : 'bg-transparent'}"></span>
                                <span>${escapeHtml(req.maPhieuYeuCau)}</span>
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-slate-800">${escapeHtml(req.maKeHoach || req.maChungTuGoc || '--')}</td>
                        <td class="py-3.5 px-4 text-slate-700">${escapeHtml(req.maPhanXuong || req.phanXuong || '--')}</td>
                        <td class="py-3.5 px-4 text-slate-600">${formatDateVN(req.ngayYeuCau)}</td>
                        <td class="py-3.5 px-4 text-slate-700">${checkedLots} / ${totalLots} lô đã kiểm định</td>
                        <td class="py-3.5 px-5 dp-row-status">
                            <div class="flex items-center justify-between gap-2">
                                ${renderStatusDot(req.trangThai)}
                                <i class="fa-solid fa-chevron-right text-xs text-slate-300 group-hover:text-amber-600 transition" title="Điều phối"></i>
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');

            // Click dòng mở màn hình chi tiết điều phối
            tbody.querySelectorAll('.dp-request-row').forEach(tr => {
                tr.addEventListener('click', () => {
                    const maPhieu = tr.getAttribute('data-ma-phieu');
                    state.pauseListRefresh = false;
                    state.selectedMaPhieu = maPhieu;
                    state.viewMode = 'detail';
                    renderAll();
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                });
            });
        }

        // Cập nhật phân trang
        const from = total === 0 ? 0 : startIdx + 1;
        const to = Math.min(startIdx + state.pageSize, total);
        document.getElementById('dpPaginationInfo').textContent =
            total === 0 ? 'Hiển thị 0 phiếu yêu cầu' : `Hiển thị ${from}–${to} trên tổng số ${total} phiếu yêu cầu`;

        const controls = document.getElementById('dpPaginationControls');
        let html = `
            <button type="button" data-page="${state.currentPage - 1}" ${state.currentPage === 1 ? 'disabled' : ''}
                class="dp-page-btn px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium flex items-center gap-1 ${state.currentPage === 1 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-600 hover:bg-slate-50 cursor-pointer'}">
                <i class="fa-solid fa-chevron-left text-[10px]"></i>
                <span>Trước</span>
            </button>
        `;

        for (let p = 1; p <= totalPages; p++) {
            const activeCls = p === state.currentPage
                ? 'bg-amber-600 text-white border-amber-600 font-bold'
                : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50 font-medium';
            html += `
                <button type="button" data-page="${p}"
                    class="dp-page-btn w-8 h-8 rounded-lg border text-xs transition cursor-pointer ${activeCls}">
                    ${p}
                </button>
            `;
        }

        html += `
            <button type="button" data-page="${state.currentPage + 1}" ${state.currentPage === totalPages ? 'disabled' : ''}
                class="dp-page-btn px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium flex items-center gap-1 ${state.currentPage === totalPages ? 'text-slate-300 cursor-not-allowed' : 'text-slate-600 hover:bg-slate-50 cursor-pointer'}">
                <span>Sau</span>
                <i class="fa-solid fa-chevron-right text-[10px]"></i>
            </button>
        `;
        controls.innerHTML = html;

        controls.querySelectorAll('.dp-page-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                if (btn.disabled) return;
                const targetPage = Number(btn.getAttribute('data-page'));
                if (!Number.isNaN(targetPage)) {
                    state.currentPage = targetPage;
                    renderRequestTable();
                }
            });
        });
    }

    // ==================== 4. RENDER CHI TIẾT PHIẾU & BẢNG PHÂN BỔ LÔ ====================
    function buildWarehouseOptions(selectedMaKho, qcStatus) {
        let options = `<option value="" data-loai="">-- Chọn kho tiếp nhận --</option>`;
        window.wmsData.warehouses.forEach(kho => {
            // Lọc kho theo kết quả QC: Đạt -> Kho Thành phẩm, Không đạt -> Kho Hàng lỗi
            if (qcStatus === 'Đạt' && kho.loaiKho !== 'Kho Thành phẩm') return;
            if (qcStatus === 'Không đạt' && kho.loaiKho !== 'Kho Hàng lỗi') return;

            const selectedAttr = selectedMaKho && selectedMaKho === kho.maKho ? 'selected' : '';
            options += `
                <option value="${escapeHtml(kho.maKho)}" data-loai="${escapeHtml(kho.loaiKho)}" ${selectedAttr}>
                    ${escapeHtml(kho.maKho)} - ${escapeHtml(kho.tenKho)} (${escapeHtml(kho.loaiKho)})
                </option>
            `;
        });
        return options;
    }

    function renderSelectedRequestDetails() {
        const req = window.wmsData.requests.find(r => r.maPhieuYeuCau === state.selectedMaPhieu);
        const detailBody = document.getElementById('dpRequestDetailBody');
        const lotTbody = document.getElementById('dpLotTableBody');
        const lotMeta = document.getElementById('dpLotHeaderMeta');
        const btnSubmit = document.getElementById('dpBtnSubmit');
        const btnReset = document.getElementById('dpBtnReset');
        const ghiChuInput = document.getElementById('dpGhiChu');
        const alertBox = document.getElementById('dpValidationAlert');

        alertBox.classList.add('hidden');

        if (!req) {
            lotMeta.textContent = '';
            detailBody.innerHTML = `
                <div class="py-8 text-center text-sm text-slate-400">
                    Chọn một phiếu yêu cầu ở bảng trên để xem thông tin chi tiết và tiến hành phân bổ kho.
                </div>
            `;
            lotTbody.innerHTML = `
                <tr>
                    <td colspan="6" class="py-8 px-6 text-center text-sm text-slate-400">
                        Chưa có phiếu yêu cầu nào được chọn.
                    </td>
                </tr>
            `;
            btnSubmit.disabled = true;
            btnReset.disabled = true;
            ghiChuInput.disabled = true;
            ghiChuInput.value = '';
            return;
        }

        const isDispatched = (req.trangThai === 'Đã điều phối' || req.trangThai === 'Hoàn tất');
        lotMeta.innerHTML = '';

        detailBody.innerHTML = `
            <div class="grid grid-cols-2 gap-x-5 gap-y-3 text-sm">
                <div class="border-b border-slate-100 pb-2.5">
                    <span class="text-xs font-medium text-slate-600 block">Mã phiếu yêu cầu</span>
                    <span class="text-sm font-bold text-slate-900 mt-1 block">${escapeHtml(req.maPhieuYeuCau)}</span>
                </div>
                <div class="border-b border-slate-100 pb-2.5">
                    <span class="text-xs font-medium text-slate-600 block">Mã kế hoạch sản xuất</span>
                    <span class="text-sm font-bold text-slate-900 mt-1 block">${escapeHtml(req.maKeHoach || req.maChungTuGoc || '--')}</span>
                </div>
                <div class="border-b border-slate-100 pb-2.5">
                    <span class="text-xs font-medium text-slate-600 block">Phân xưởng sản xuất</span>
                    <span class="text-sm font-medium text-slate-800 mt-1 block">${escapeHtml(req.maPhanXuong || req.phanXuong || '--')}</span>
                </div>
                <div class="border-b border-slate-100 pb-2.5">
                    <span class="text-xs font-medium text-slate-600 block">Mã chứng từ gốc</span>
                    <span class="text-sm font-medium text-slate-800 mt-1 block">${escapeHtml(req.maChungTuGoc || '--')}</span>
                </div>
                <div class="border-b border-slate-100 pb-2.5">
                    <span class="text-xs font-medium text-slate-600 block">Ngày yêu cầu</span>
                    <span class="text-sm font-medium text-slate-800 mt-1 block tabular-nums">${formatDateVN(req.ngayYeuCau)}</span>
                </div>
                <div class="border-b border-slate-100 pb-2.5">
                    <span class="text-xs font-medium text-slate-600 block">Ngày giao dự kiến</span>
                    <span class="text-sm font-medium text-slate-800 mt-1 block tabular-nums">${formatDateVN(req.ngayGiaoDuKien)}</span>
                </div>
                <div class="border-b border-slate-100 pb-2.5">
                    <span class="text-xs font-medium text-slate-600 block">Người yêu cầu</span>
                    <span class="text-sm font-medium text-slate-800 mt-1 block">${escapeHtml(req.nguoiYeuCau || '--')}</span>
                </div>
                <div class="border-b border-slate-100 pb-2.5">
                    <span class="text-xs font-medium text-slate-600 block">Trạng thái xử lý</span>
                    <div class="mt-1.5">${renderStatusDot(req.trangThai)}</div>
                </div>
                <div class="col-span-2 pt-0.5">
                    <span class="text-xs font-medium text-slate-600 block">Loại yêu cầu nhập</span>
                    <span class="text-sm font-medium text-slate-800 mt-1 block">${escapeHtml(req.loaiYeuCau || '--')}</span>
                </div>
            </div>
        `;

        const dsLo = Array.isArray(req.dsLo) ? req.dsLo : [];
        let actionableLotCount = 0;

        if (dsLo.length === 0) {
            lotTbody.innerHTML = `
                <tr>
                    <td colspan="6" class="py-8 px-6 text-center text-sm text-slate-400">
                        Phiếu yêu cầu này chưa có dòng lô thành phẩm nào.
                    </td>
                </tr>
            `;
        } else {
            lotTbody.innerHTML = dsLo.map(lo => {
                const qcStatus = lo.trangThaiKiemDinh || 'Chờ kiểm định';
                const isLockedByQC = (qcStatus !== 'Đạt' && qcStatus !== 'Không đạt');
                const isAlreadyDispatchedLot = (
                    lo.trangThai === 'Chờ nhập kho' ||
                    lo.trangThai === 'Đã lưu kho' ||
                    lo.trangThai === 'Hoàn tất nhập kho' ||
                    lo.trangThai === 'Đã điều phối' ||
                    isDispatched
                );
                const disableSelect = isLockedByQC || isAlreadyDispatchedLot;

                if (!disableSelect) actionableLotCount++;

                const soLuong = lo.soLuongYeuCau !== undefined ? lo.soLuongYeuCau : (lo.soLuongLo || 0);
                const savedKho = lo.maKhoTiepNhan || '';

                return `
                    <tr class="dp-lot-row transition ${isLockedByQC ? 'bg-slate-50/70 opacity-80' : ''}"
                        data-malotp="${escapeHtml(lo.maLoTP)}"
                        data-qc="${escapeHtml(qcStatus)}"
                        data-soluong="${escapeHtml(soLuong)}"
                        data-actionable="${disableSelect ? '0' : '1'}">
                        <td class="py-3.5 px-5 font-semibold text-slate-900">${escapeHtml(lo.maLoTP)}</td>
                        <td class="py-3.5 px-4">
                            <div class="font-medium text-slate-900">${escapeHtml(lo.tenTP || '--')}</div>
                            <div class="text-xs text-slate-500 mt-0.5">
                                Mã TP: ${escapeHtml(lo.maTP || '--')}
                                ${lo.quyCachDongGoi ? ` • ${escapeHtml(lo.quyCachDongGoi)}` : ''}
                            </div>
                        </td>
                        <td class="py-3.5 px-4 text-right font-bold text-slate-900">
                            ${formatNumberVN(soLuong)} ${escapeHtml(lo.donViTinh || '')}
                        </td>
                        <td class="py-3.5 px-4 text-slate-600">
                            ${formatDateVN(lo.ngaySanXuat)} – ${formatDateVN(lo.hanSuDung)}
                        </td>
                        <td class="py-3.5 px-4">${renderStatusDot(qcStatus)}</td>
                        <td class="py-3.5 px-5">
                            ${isLockedByQC ? `
                                <div class="flex items-center gap-2">
                                    <select disabled
                                        class="w-full min-w-[230px] px-3 py-2 text-xs font-medium border border-slate-200 rounded-lg bg-slate-100 text-slate-500 cursor-not-allowed">
                                        <option>Chưa kiểm định QC (Đã khóa)</option>
                                    </select>
                                    <i class="fa-solid fa-lock text-slate-400 text-xs shrink-0" title="Chỉ được phân bổ sau khi QC xác nhận"></i>
                                </div>
                            ` : `
                                <select ${disableSelect ? 'disabled' : ''}
                                    class="dp-warehouse-select w-full min-w-[230px] px-3 py-2 text-xs font-medium border border-slate-300 rounded-lg ${disableSelect ? 'bg-slate-100 text-slate-600 cursor-not-allowed' : 'bg-white text-slate-800'} focus:outline-none focus:border-amber-500">
                                    ${buildWarehouseOptions(savedKho, qcStatus)}
                                </select>
                            `}
                        </td>
                    </tr>
                `;
            }).join('');
        }

        ghiChuInput.value = req.lyDoGiaiTrinh || '';
        ghiChuInput.disabled = isDispatched || actionableLotCount === 0;
        btnReset.disabled = isDispatched || actionableLotCount === 0;

        const statusInfoEl = document.getElementById('dpOrderStatusInfo');
        if (statusInfoEl) {
            const maLenhList = [];
            const trangThaiLenhList = [];
            if (Array.isArray(req.dsMaLenhMoi) && req.dsMaLenhMoi.length > 0) {
                req.dsMaLenhMoi.forEach(m => {
                    if (m && !maLenhList.includes(m)) maLenhList.push(m);
                });
            }
            dsLo.forEach(lo => {
                if (lo.maLenhDieuPhoi && !maLenhList.includes(lo.maLenhDieuPhoi)) {
                    maLenhList.push(lo.maLenhDieuPhoi);
                }
                if (lo.trangThaiLenh && !trangThaiLenhList.includes(lo.trangThaiLenh)) {
                    trangThaiLenhList.push(lo.trangThaiLenh);
                }
            });

            if (maLenhList.length > 0) {
                const statusLabel = trangThaiLenhList.length > 0 ? trangThaiLenhList.join(', ') : 'Chờ nhập kho';
                const statusCls = statusLabel === 'Hoàn tất nhập kho' ? 'text-emerald-700' : 'text-amber-700';
                statusInfoEl.innerHTML = `Mã lệnh điều phối: <strong class="text-slate-800">${escapeHtml(maLenhList.join(', '))}</strong> &middot; Trạng thái lệnh: <strong class="${statusCls}">${escapeHtml(statusLabel)}</strong>`;
            } else {
                statusInfoEl.innerHTML = `Mã lệnh điều phối: <strong class="text-slate-700">Tự động sinh khi xác nhận</strong> &middot; Trạng thái lệnh sinh ra: <strong class="text-amber-700">Chờ nhập kho</strong>`;
            }
        }

        if (isDispatched) {
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<i class="fa-solid fa-circle-check"></i><span>Đã xác nhận điều phối</span>';
        } else if (actionableLotCount === 0) {
            btnSubmit.disabled = true;
            btnSubmit.innerHTML = '<i class="fa-solid fa-lock"></i><span>Chưa có lô đủ điều kiện</span>';
        } else {
            btnSubmit.disabled = false;
            btnSubmit.innerHTML = '<i class="fa-solid fa-check"></i><span>Xác nhận điều phối</span>';
        }
    }

    function renderAll() {
        const listEl = document.getElementById('dpListSection');
        const detailEl = document.getElementById('dpDetailViewWrapper');
        const bcList = document.getElementById('dpBreadcrumbCurrentList');
        const bcSep = document.getElementById('dpBreadcrumbDetailSep');
        const bcMa = document.getElementById('dpBreadcrumbDetailMa');

        if (state.viewMode === 'detail' && state.selectedMaPhieu) {
            if (listEl) listEl.classList.add('hidden');
            if (detailEl) {
                detailEl.classList.remove('hidden', 'view-transition-in');
                void detailEl.offsetWidth;
                detailEl.classList.add('view-transition-in');
            }

            if (bcList) {
                bcList.className = 'hover:text-amber-600 font-medium cursor-pointer transition';
                bcList.onclick = backToRequestList;
            }
            if (bcSep) bcSep.classList.remove('hidden');
            if (bcMa) {
                bcMa.classList.remove('hidden');
                bcMa.textContent = state.selectedMaPhieu;
            }

            renderSelectedRequestDetails();
        } else {
            if (detailEl) detailEl.classList.add('hidden');
            if (listEl) listEl.classList.remove('hidden');

            if (bcList) {
                bcList.className = 'text-slate-800 font-semibold';
                bcList.onclick = null;
            }
            if (bcSep) bcSep.classList.add('hidden');
            if (bcMa) bcMa.classList.add('hidden');

            renderRequestTable();
        }
    }

    // ==================== 5. VALIDATE (NGOẠI LỆ 8.1, 8.2) & GỬI AJAX LƯU ====================
    async function handleSubmitDispatch(event) {
        event.preventDefault();
        if (state.isSubmitting || !state.selectedMaPhieu) return;

        const alertBox = document.getElementById('dpValidationAlert');
        const alertText = document.getElementById('dpValidationAlertText');
        alertBox.classList.add('hidden');

        const rows = document.querySelectorAll('#dpLotTableBody .dp-lot-row');
        let missingWarehouse = false;
        let wrongWarehouse = false;
        const dsPhanBo = [];

        rows.forEach(row => {
            row.classList.remove('bg-red-50');
            const isActionable = row.getAttribute('data-actionable') === '1';
            if (!isActionable) return;

            const select = row.querySelector('.dp-warehouse-select');
            if (!select) return;

            select.classList.remove('border-red-500', 'bg-red-50/40');
            const maLoTP = row.getAttribute('data-malotp');
            const qcStatus = row.getAttribute('data-qc');
            const soLuongPhanBo = Number(row.getAttribute('data-soluong')) || 0;
            const maKhoTiepNhan = select.value;
            const selectedOpt = select.options[select.selectedIndex];
            const loaiKho = selectedOpt ? selectedOpt.getAttribute('data-loai') : '';

            // Ngoại lệ 8.1: Chưa phân bổ đủ kho tiếp nhận cho các lô đã kiểm định
            if (!maKhoTiepNhan) {
                missingWarehouse = true;
                row.classList.add('bg-red-50');
                select.classList.add('border-red-500', 'bg-red-50/40');
                return;
            }

            // Ngoại lệ 8.2: Phân bổ sai kho so với kết quả kiểm định
            if ((qcStatus === 'Đạt' && loaiKho !== 'Kho Thành phẩm') ||
                (qcStatus === 'Không đạt' && loaiKho !== 'Kho Hàng lỗi')) {
                wrongWarehouse = true;
                row.classList.add('bg-red-50');
                select.classList.add('border-red-500', 'bg-red-50/40');
                return;
            }

            dsPhanBo.push({
                maLoTP: maLoTP,
                maKhoTiepNhan: maKhoTiepNhan,
                soLuongPhanBo: soLuongPhanBo
            });
        });

        if (missingWarehouse) {
            alertText.textContent = 'Vui lòng chọn đầy đủ kho tiếp nhận cho tất cả các lô thành phẩm đã kiểm định.';
            alertBox.classList.remove('hidden');
            return;
        }

        if (wrongWarehouse) {
            alertText.textContent = 'Lô hàng không đạt chuẩn bắt buộc phải điều phối về Kho hàng lỗi. Lô hàng đạt chuẩn bắt buộc điều phối về Kho thành phẩm.';
            alertBox.classList.remove('hidden');
            return;
        }

        if (dsPhanBo.length === 0) {
            alertText.textContent = 'Không có lô thành phẩm hợp lệ nào để thực hiện điều phối.';
            alertBox.classList.remove('hidden');
            return;
        }

        // Chống double-click khi gửi POST AJAX
        state.isSubmitting = true;
        const btnSubmit = document.getElementById('dpBtnSubmit');
        btnSubmit.disabled = true;
        btnSubmit.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Đang xử lý...</span>';

        try {
            const formData = new FormData();
            formData.append('csrf_token', window.csrfToken || '');
            formData.append('maPhieuYeuCau', state.selectedMaPhieu);
            formData.append('lyDoGiaiTrinh', (document.getElementById('dpGhiChu').value || '').trim());
            formData.append('dsPhanBo', JSON.stringify(dsPhanBo));

            const response = await fetch('index.php?page=vDieuPhoiNhapTP&action=save', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (!data.success) {
                alertText.textContent = data.message || 'Không thể lưu lệnh điều phối. Vui lòng thử lại.';
                alertBox.classList.remove('hidden');
                showToast(alertText.textContent, 'error');
                btnSubmit.disabled = false;
                btnSubmit.innerHTML = '<i class="fa-solid fa-check"></i><span>Xác nhận điều phối</span>';
                return;
            }

            // 1. CƠ CHẾ CHUYỂN TRẠNG THÁI LIỀN TRÊN DOM (Không bắt F5)
            const currentReq = window.wmsData.requests.find(r => r.maPhieuYeuCau === state.selectedMaPhieu);
            if (currentReq) {
                currentReq.trangThai = data.trangThaiPhieu || 'Đã điều phối';
                currentReq.lyDoGiaiTrinh = (document.getElementById('dpGhiChu').value || '').trim();
                currentReq.dsMaLenhMoi = Array.isArray(data.dsMaLenh) ? data.dsMaLenh : [];

                if (Array.isArray(currentReq.dsLo)) {
                    currentReq.dsLo.forEach(lo => {
                        const matched = dsPhanBo.find(p => p.maLoTP === lo.maLoTP);
                        if (matched) {
                            lo.maKhoTiepNhan = matched.maKhoTiepNhan;
                            lo.trangThai = 'Đã điều phối';
                        }
                    });
                }
            }

            // 2. CƠ CHẾ KHOAN MỘT NHỊP (Giữ nguyên phiếu vừa điều phối ngay trên màn hình)
            state.pauseListRefresh = true;
            renderAll();
            const maLenhText = (Array.isArray(data.dsMaLenh) && data.dsMaLenh.length > 0)
                ? ` (${data.dsMaLenh.join(', ')} — Chờ nhập kho)`
                : '';
            showToast((data.message || 'Điều phối nhập thành phẩm thành công!') + maLenhText, 'success');

        } catch (err) {
            alertText.textContent = 'Lỗi kết nối máy chủ khi lưu điều phối: ' + (err.message || err);
            alertBox.classList.remove('hidden');
            showToast(alertText.textContent, 'error');
            btnSubmit.disabled = false;
            btnSubmit.innerHTML = '<i class="fa-solid fa-check"></i><span>Xác nhận điều phối</span>';
        } finally {
            state.isSubmitting = false;
        }
    }

    // ==================== 6. GẮN SỰ KIỆN & KHỞI TẠO ====================
    document.getElementById('dpSearchInput').addEventListener('input', () => {
        state.currentPage = 1;
        state.pauseListRefresh = false;
        renderRequestTable();
    });

    document.getElementById('dpFilterStatus').addEventListener('change', () => {
        state.currentPage = 1;
        state.pauseListRefresh = false;
        renderRequestTable();
    });

    document.getElementById('dpDispatchForm').addEventListener('submit', handleSubmitDispatch);

    document.getElementById('dpBtnReset').addEventListener('click', () => {
        document.getElementById('dpValidationAlert').classList.add('hidden');
        renderSelectedRequestDetails();
    });

    function backToRequestList() {
        state.viewMode = 'list';
        document.getElementById('dpValidationAlert').classList.add('hidden');
        renderAll();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    // Khởi tạo màn hình Danh sách phiếu yêu cầu nhập thành phẩm (Cách 2)
    if (window.wmsData.requests.length > 0) {
        state.selectedMaPhieu = window.wmsData.requests[0].maPhieuYeuCau;
    }
    renderAll();
})();
</script>
