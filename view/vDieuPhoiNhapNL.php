<?php
$dsPhieuChoDieuPhoi = isset($dsPhieuChoDieuPhoi) && is_array($dsPhieuChoDieuPhoi) ? $dsPhieuChoDieuPhoi : [];
$dsKhoHoatDong      = isset($dsKhoHoatDong) && is_array($dsKhoHoatDong) ? $dsKhoHoatDong : [];
$dsLenhDaBanHanh    = isset($dsLenhDaBanHanh) && is_array($dsLenhDaBanHanh) ? $dsLenhDaBanHanh : [];
$currentUser        = isset($currentUser) && is_array($currentUser) ? $currentUser : [];

$tenNguoiDieuPhoi = $currentUser['hoTen'] ?? '';
$maNguoiDieuPhoi  = $currentUser['maNV'] ?? '';
?>

<style>
    .erp-table th {
        background-color: #f8fafc;
        color: #64748b;
        font-weight: 600;
        font-size: 0.78rem;
        border-bottom: 1px solid #e2e8f0;
    }
    .erp-table td {
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.84rem;
        color: #1e293b;
    }
    .erp-table tbody tr:hover td {
        background-color: #fffbeb;
    }
</style>

<div id="vDieuPhoiNhapNLWrapper" class="max-w-7xl mx-auto space-y-5 pb-8">

    <!-- ==================== TIÊU ĐỀ CHỨC NĂNG & BREADCRUMB ==================== -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <nav id="dpTopBreadcrumb" aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
                <span>Quản lý Nguyên liệu</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <span id="dpBreadcrumbCurrentList" class="font-semibold text-slate-800">Điều phối nhập nguyên liệu</span>
                <span id="dpBreadcrumbDetailSep" class="hidden text-slate-400"><i class="fa-solid fa-chevron-right text-[9px]"></i></span>
                <span id="dpBreadcrumbDetailMa" class="hidden font-semibold text-slate-800"></span>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Điều phối nhập nguyên liệu</h1>
            <p class="text-sm text-slate-500 mt-1">
                Tiếp nhận lô nguyên liệu đạt kiểm định QC và phân bổ vào kho bảo quản tương thích (Kho khô / Kho mát / Kho lạnh)
            </p>
        </div>
    </div>

    <?php if (!empty($errorMsg)): ?>
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800 flex items-center gap-2.5" role="alert">
            <i class="fa-solid fa-circle-exclamation text-rose-600"></i>
            <span><?= htmlspecialchars((string)$errorMsg, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    <?php endif; ?>

    <!-- ==================== MÀN HÌNH 1: BẢNG GỘP 2 TAB CHUYỂN ĐỔI & PHÂN TRANG ==================== -->
    <section id="dpListSection" class="space-y-5">
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">

            <div class="px-6 pt-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50/40">
                <div class="flex items-center gap-1 -mb-px" role="tablist">
                    <button type="button" id="dpTabRequests" data-tab="requests" role="tab" aria-selected="true"
                        class="dp-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-amber-600 text-amber-700 flex items-center gap-2 transition cursor-pointer focus:outline-none">
                        <i class="fa-solid fa-list-check text-sm"></i>
                        <span>Phiếu yêu cầu chờ điều phối</span>
                        <span id="dpTabCountRequests" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 tabular-nums">0</span>
                    </button>

                    <button type="button" id="dpTabOrders" data-tab="orders" role="tab" aria-selected="false"
                        class="dp-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-2 transition cursor-pointer focus:outline-none">
                        <i class="fa-solid fa-clock-rotate-left text-sm"></i>
                        <span>Lệnh điều phối đã ban hành</span>
                        <span id="dpTabCountOrders" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-200/80 text-slate-700 tabular-nums">0</span>
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pb-2.5 w-full sm:w-auto">
                    <select id="dpFilterStatus" aria-label="Lọc trạng thái phiếu"
                        class="px-3 py-2 text-xs font-medium border border-slate-200 rounded-lg bg-white text-slate-700 focus:outline-none focus:border-amber-500">
                        <option value="NEED_DISPATCH" selected>Cần điều phối</option>
                        <option value="Đã điều phối">Đã điều phối</option>
                        <option value="ALL">Tất cả trạng thái</option>
                    </select>

                    <select id="dpFilterOrderStatus" aria-label="Lọc trạng thái lệnh điều phối"
                        class="hidden px-3 py-2 text-xs font-medium border border-slate-200 rounded-lg bg-white text-slate-700 focus:outline-none focus:border-amber-500">
                        <option value="ALL" selected>Tất cả trạng thái lệnh</option>
                        <option value="Chờ nhập kho">Chờ nhập kho</option>
                        <option value="Đã nhập kho">Đã nhập kho</option>
                        <option value="Đã hủy">Đã hủy</option>
                    </select>

                    <div class="relative flex-1 sm:w-64">
                        <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                        <input type="text" id="dpSearchInput" placeholder="Tìm mã phiếu, mã lô, nguyên liệu, NCC..."
                            class="w-full pl-8 pr-3 py-2 text-xs border border-slate-200 rounded-lg bg-white focus:outline-none focus:border-amber-500">
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse erp-table">
                    <thead id="dpUnifiedTableHead"></thead>
                    <tbody id="dpUnifiedTableBody" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>

            <div class="px-6 py-3.5 bg-white border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <div id="dpPaginationInfo" class="text-xs text-slate-500"></div>
                <div id="dpPaginationControls" class="flex items-center gap-1.5"></div>
            </div>
        </div>
    </section>

    <!-- ==================== MÀN HÌNH 2: TÁC NGHIỆP ĐIỀU PHỐI PHIẾU YÊU CẦU ==================== -->
    <div id="dpDetailViewWrapper" class="hidden space-y-5">

        <!-- 2 CARD SONG SONG (CHI TIẾT PHIẾU & KHO TIẾP NHẬN HOẠT ĐỘNG) -->
        <section id="dpDetailSection" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">

            <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200 p-6 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3.5 gap-2">
                        <div class="flex items-center gap-2.5">
                            <i class="fa-solid fa-file-invoice text-amber-600 text-base"></i>
                            <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wide">CHI TIẾT PHIẾU YÊU CẦU NHẬP</h2>
                        </div>
                    </div>

                    <div id="dpRequestDetailBody" class="pt-4">
                        <div class="py-8 text-center text-sm text-slate-400">
                            Chọn một phiếu yêu cầu ở bảng trên để xem thông tin chi tiết.
                        </div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200/80 shadow-sm flex flex-col">
                <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-slate-800 uppercase tracking-wide flex items-center gap-2">
                        <i class="fa-solid fa-warehouse text-amber-600"></i>
                        <span>KHO TIẾP NHẬN ĐANG HOẠT ĐỘNG</span>
                    </h2>
                    <span id="dpWarehouseCountLabel" class="text-xs font-medium text-slate-500">
                        <?= count($dsKhoHoatDong) ?> kho khả dụng
                    </span>
                </div>

                <div id="dpWarehouseCapacityList" class="divide-y divide-slate-100 px-5 max-h-[340px] overflow-y-auto"></div>
            </div>
        </section>

        <!-- BẢNG PHÂN BỔ KHO CHO TỪNG LÔ NGUYÊN LIỆU -->
        <form id="dpDispatchForm" class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden" novalidate>
            <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <i class="fa-solid fa-boxes-stacked text-amber-600 text-base"></i>
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wide">
                        DANH SÁCH LÔ NGUYÊN LIỆU CẦN PHÂN BỔ KHO TIẾP NHẬN
                    </h2>
                </div>
                <span id="dpLotHeaderMeta" class="text-xs text-slate-500"></span>
            </div>

            <div id="dpValidationAlert" class="hidden mx-6 mt-4 p-3.5 rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs flex items-start gap-2.5">
                <i class="fa-solid fa-circle-exclamation text-red-500 text-sm mt-0.5 shrink-0"></i>
                <div id="dpValidationAlertText" class="font-medium leading-relaxed"></div>
            </div>

            <div class="mt-2">
                <table class="w-full text-left border-collapse erp-table table-fixed">
                    <thead>
                        <tr>
                            <th class="py-3 px-4 w-[16%]">Mã lô &amp; QC</th>
                            <th class="py-3 px-3 w-[25%]">Nguyên liệu &amp; Bảo quản</th>
                            <th class="py-3 px-3 w-[11%] text-right">Số lượng</th>
                            <th class="py-3 px-3 w-[12%]">NSX / HSD</th>
                            <th class="py-3 px-4 w-[36%]">Kho tiếp nhận &amp; Số lượng phân bổ</th>
                        </tr>
                    </thead>
                    <tbody id="dpLotTableBody" class="divide-y divide-slate-100">
                        <tr>
                            <td colspan="5" class="py-8 px-6 text-center text-sm text-slate-400">
                                Chưa có dữ liệu lô nguyên liệu để hiển thị.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Ghi chú điều phối & Thanh thao tác xác nhận -->
            <div class="p-6 bg-slate-50/70 border-t border-slate-200 space-y-4">
                <div>
                    <label for="dpGhiChu" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Lý do giải trình / Ghi chú điều phối <span id="dpGhiChuReqBadge" class="text-slate-400 font-normal">(Tùy chọn — Bắt buộc khi tách kho hoặc chuyển Kho Hàng lỗi)</span>
                    </label>
                    <input type="text" id="dpGhiChu" name="lyDoGiaiTrinh" maxlength="255"
                        placeholder="Nhập chỉ đạo xếp kệ, nhiệt độ bảo quản cho nhân viên kho (nếu có)..."
                        class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-lg bg-white text-slate-800 focus:outline-none focus:border-amber-500">
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-200/70">
                    <div id="dpFooterOrderInfo" class="text-xs text-slate-500">
                        Mã lệnh điều phối: <strong class="text-slate-800">Tự động sinh khi xác nhận</strong>
                        •
                        Trạng thái lệnh sinh ra: <strong class="text-amber-700">Chờ nhập kho</strong>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <button type="button" id="dpBtnBack"
                            class="px-4 py-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-sm font-medium transition cursor-pointer">
                            Quay lại danh sách
                        </button>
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

<div id="dpToastContainer" class="fixed bottom-6 right-6 z-50 space-y-2.5 pointer-events-none"></div>

<script>
(function () {
    'use strict';

    window.wmsData = {
        requests: <?= json_encode($dsPhieuChoDieuPhoi, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
        recentOrders: <?= json_encode($dsLenhDaBanHanh, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
        warehouses: <?= json_encode($dsKhoHoatDong, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
        csrfToken: <?= json_encode($_SESSION['csrf_token'] ?? '', JSON_UNESCAPED_UNICODE) ?>
    };

    const state = {
        activeTab: 'requests',
        pageRequests: 1,
        pageOrders: 1,
        pageSize: 10,
        viewMode: 'list',
        selectedMaPhieu: null,
        isSubmitting: false,
        pauseListRefresh: false
    };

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

    function formatDateTimeVN(dateStr) {
        if (!dateStr) return '--';
        const [dPart, tPart] = String(dateStr).split(' ');
        const parts = (dPart || '').split('-');
        const dateFmt = parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : dPart;
        const timeFmt = tPart ? tPart.slice(0, 5) : '';
        return escapeHtml(timeFmt ? `${dateFmt} ${timeFmt}` : dateFmt);
    }

    function formatNumberVN(num) {
        const parsed = Number(num);
        if (Number.isNaN(parsed)) return '0';
        return parsed.toLocaleString('vi-VN', { maximumFractionDigits: 2 });
    }

    function isKhoCompatibleWithLot(kho, lo) {
        if (!kho || kho.trangThai !== 'Hoạt động') return false;
        if (lo.trangThaiKiemDinh === 'Không đạt') {
            return kho.loaiKho === 'Kho Hàng lỗi';
        }
        if (kho.loaiKho !== 'Kho NVL') return false;
        const dk = String(kho.dieuKienBaoQuan || '').toLowerCase();
        const yc = String(lo.loaiKhoBaoQuan || '').trim().toLowerCase();
        if (yc === 'kho khô') return dk.includes('khô');
        if (yc === 'kho lạnh') return dk.includes('lạnh');
        if (yc === 'kho mát') return dk.includes('mát');
        return false;
    }

    function renderStatusDot(statusText) {
        const rawText = statusText || '--';
        const text = (rawText === 'Đã kiểm định - Đạt' || rawText === 'Đã kiểm định - Không đạt')
            ? 'Đã kiểm định'
            : rawText;
        let dotClass = 'bg-amber-500';
        if (text === 'Đã điều phối' || text === 'Đã nhập kho' || text === 'Hoàn tất' || text === 'Đạt' || text === 'Đã kiểm định') {
            dotClass = 'bg-emerald-500';
        } else if (text === 'Đang điều phối') {
            dotClass = 'bg-blue-500';
        } else if (text === 'Không đạt' || text === 'Đã hủy') {
            dotClass = 'bg-red-500';
        }
        return `
            <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-800 whitespace-nowrap">
                <span class="w-2 h-2 rounded-full ${dotClass} shrink-0"></span>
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

        setTimeout(() => toast.remove(), 4500);
    }

    function getKhoPendingCap(kho) {
        return Math.max(0, Number(kho && kho.sucChuaChoNhap ? kho.sucChuaChoNhap : 0) || 0);
    }

    function getKhoFreeCap(kho) {
        if (!kho) return 0;
        if (kho.sucChuaConLai !== undefined && kho.sucChuaConLai !== null) {
            return Math.max(0, Number(kho.sucChuaConLai) || 0);
        }
        return Math.max(0, (Number(kho.sucChuaToiDa) || 0) - (Number(kho.sucChuaHienTai) || 0) - getKhoPendingCap(kho));
    }

    // ==================== 1. RENDER CARD SỨC CHỨA KHO TIẾP NHẬN ====================
    function renderWarehouseCapacityCards() {
        const container = document.getElementById('dpWarehouseCapacityList');
        const countLbl = document.getElementById('dpWarehouseCountLabel');
        if (!container) return;

        const warehouses = window.wmsData.warehouses || [];
        if (countLbl) countLbl.textContent = `${warehouses.length} kho khả dụng`;

        if (warehouses.length === 0) {
            container.innerHTML = `<div class="py-8 text-center text-xs text-slate-500">Không có kho tiếp nhận nào đang ở trạng thái Hoạt động.</div>`;
            return;
        }

        container.innerHTML = warehouses.map(kho => {
            const maxCap = Number(kho.sucChuaToiDa) || 0;
            const curCap = Number(kho.sucChuaHienTai) || 0;
            const pendingCap = getKhoPendingCap(kho);
            const freeCap = getKhoFreeCap(kho);
            const pct = maxCap > 0 ? Math.min(100, Math.round(((curCap + pendingCap) / maxCap) * 100)) : 0;
            const isKhoLoi = kho.loaiKho === 'Kho Hàng lỗi';

            let barColor = 'bg-emerald-500';
            if (isKhoLoi) barColor = 'bg-slate-500';
            else if (pct > 90) barColor = 'bg-rose-500';
            else if (pct >= 75) barColor = 'bg-amber-600';

            const freeTextCls = (!isKhoLoi && pct < 75) ? 'text-emerald-700' : 'text-slate-900';

            return `
                <div class="py-3.5 first:pt-4 last:pb-4">
                    <div class="flex items-start justify-between gap-3 mb-1.5">
                        <div class="min-w-0">
                            <div class="text-sm font-semibold text-slate-800 truncate">${escapeHtml(kho.tenKho)}</div>
                            <div class="text-xs text-slate-500 mt-0.5">
                                ${escapeHtml(kho.maKho)} • ${escapeHtml(kho.loaiKho)}
                                ${kho.dieuKienBaoQuan ? ` • <span class="font-medium text-amber-800">${escapeHtml(kho.dieuKienBaoQuan)}</span>` : ''}
                            </div>
                            <div class="text-[11px] text-slate-500 mt-1 truncate" title="${escapeHtml(kho.nguoiPhuTrachKho || 'Chưa phân công')}">
                                <i class="fa-regular fa-user text-slate-400 mr-1"></i>Phụ trách: <span class="font-medium text-slate-700">${escapeHtml(kho.nguoiPhuTrachKho || 'Chưa phân công')}</span>
                            </div>
                        </div>
                        <div class="text-right shrink-0">
                            <span class="text-[11px] font-medium text-slate-500 block">Còn trống</span>
                            <span class="text-sm font-bold ${freeTextCls} tabular-nums">${formatNumberVN(freeCap)}</span>
                        </div>
                    </div>
                    <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden my-1.5">
                        <div class="h-full ${barColor} rounded-full transition-all" style="width: ${pct}%"></div>
                    </div>
                    <div class="flex items-center justify-between text-xs text-slate-500">
                        <span>
                            Đã dùng: <span class="font-medium text-slate-700 tabular-nums">${formatNumberVN(curCap)}</span> / <span class="tabular-nums">${formatNumberVN(maxCap)}</span>
                            ${pendingCap > 0 ? ` • <span class="text-amber-700 font-medium">Chờ nhập: <span class="tabular-nums">${formatNumberVN(pendingCap)}</span></span>` : ''}
                        </span>
                        <span class="font-medium text-slate-600 tabular-nums">${pct}%</span>
                    </div>
                </div>
            `;
        }).join('');
    }

    // ==================== 2. BẢNG GỘP 2 TAB + BỘ LỌC + PHÂN TRANG ====================
    function getFilteredRequests() {
        const keyword = (document.getElementById('dpSearchInput').value || '').trim().toLowerCase();
        const statusFilter = document.getElementById('dpFilterStatus').value;

        return (window.wmsData.requests || []).filter(req => {
            if (state.pauseListRefresh && req.maPhieuYeuCau === state.selectedMaPhieu) {
                return true;
            }
            const matchStatus = statusFilter === 'ALL'
                ? true
                : (statusFilter === 'NEED_DISPATCH'
                    ? (req.trangThai !== 'Đã điều phối' && req.trangThai !== 'Hoàn tất')
                    : req.trangThai === statusFilter);

            const dsLo = Array.isArray(req.dsLo) ? req.dsLo : [];
            const matchLotText = dsLo.some(l =>
                String(l.maLoNL || '').toLowerCase().includes(keyword) ||
                String(l.maNL || '').toLowerCase().includes(keyword) ||
                String(l.tenNL || '').toLowerCase().includes(keyword)
            );

            const matchKeyword = !keyword ||
                String(req.maPhieuYeuCau || '').toLowerCase().includes(keyword) ||
                String(req.tenNCC || '').toLowerCase().includes(keyword) ||
                String(req.maChungTuGoc || '').toLowerCase().includes(keyword) ||
                matchLotText;

            return matchStatus && matchKeyword;
        });
    }

    function getFilteredOrders() {
        const keyword = (document.getElementById('dpSearchInput').value || '').trim().toLowerCase();
        const orderStatus = document.getElementById('dpFilterOrderStatus').value;

        return (window.wmsData.recentOrders || []).filter(ldp => {
            const matchStatus = orderStatus === 'ALL' ? true : (ldp.trangThai === orderStatus);
            const matchKeyword = !keyword ||
                String(ldp.maLenhDieuPhoi || '').toLowerCase().includes(keyword) ||
                String(ldp.maPhieuYeuCau || '').toLowerCase().includes(keyword) ||
                String(ldp.maLoNL || '').toLowerCase().includes(keyword) ||
                String(ldp.maNL || '').toLowerCase().includes(keyword) ||
                String(ldp.tenNL || '').toLowerCase().includes(keyword) ||
                String(ldp.tenKho || ldp.maKhoTiepNhan || '').toLowerCase().includes(keyword) ||
                String(ldp.lyDoGiaiTrinh || '').toLowerCase().includes(keyword);

            return matchStatus && matchKeyword;
        });
    }

    function updateTabBadges() {
        const pendingReqs = (window.wmsData.requests || []).filter(
            r => r.trangThai !== 'Đã điều phối' && r.trangThai !== 'Hoàn tất'
        ).length;
        const totalOrders = (window.wmsData.recentOrders || []).length;

        const badgeReq = document.getElementById('dpTabCountRequests');
        const badgeOrd = document.getElementById('dpTabCountOrders');
        if (badgeReq) badgeReq.textContent = String(pendingReqs);
        if (badgeOrd) badgeOrd.textContent = String(totalOrders);
    }

    function switchListTab(tabName) {
        state.activeTab = tabName;
        state.pauseListRefresh = false;

        const btnReq = document.getElementById('dpTabRequests');
        const btnOrd = document.getElementById('dpTabOrders');
        const selReq = document.getElementById('dpFilterStatus');
        const selOrd = document.getElementById('dpFilterOrderStatus');
        const searchInp = document.getElementById('dpSearchInput');

        if (tabName === 'requests') {
            btnReq.className = 'dp-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-amber-600 text-amber-700 flex items-center gap-2 transition cursor-pointer focus:outline-none';
            btnReq.setAttribute('aria-selected', 'true');
            btnOrd.className = 'dp-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-2 transition cursor-pointer focus:outline-none';
            btnOrd.setAttribute('aria-selected', 'false');

            selReq.classList.remove('hidden');
            selOrd.classList.add('hidden');
            searchInp.placeholder = 'Tìm mã phiếu, mã lô, nguyên liệu, NCC...';
        } else {
            btnOrd.className = 'dp-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-amber-600 text-amber-700 flex items-center gap-2 transition cursor-pointer focus:outline-none';
            btnOrd.setAttribute('aria-selected', 'true');
            btnReq.className = 'dp-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-2 transition cursor-pointer focus:outline-none';
            btnReq.setAttribute('aria-selected', 'false');

            selOrd.classList.remove('hidden');
            selReq.classList.add('hidden');
            searchInp.placeholder = 'Tìm mã lệnh ĐP, mã lô, nguyên liệu, kho, ghi chú...';
        }

        renderUnifiedTable();
    }

    function renderPaginationBar(total, currentPage, unitLabel, onPageChange) {
        const totalPages = Math.max(1, Math.ceil(total / state.pageSize));
        const startIdx = (currentPage - 1) * state.pageSize;
        const from = total === 0 ? 0 : startIdx + 1;
        const to = Math.min(startIdx + state.pageSize, total);

        document.getElementById('dpPaginationInfo').textContent =
            total === 0 ? `Hiển thị 0 ${unitLabel}` : `Hiển thị ${from}–${to} trên tổng số ${total} ${unitLabel}`;

        const controls = document.getElementById('dpPaginationControls');
        let html = `
            <button type="button" data-page="${currentPage - 1}" ${currentPage === 1 ? 'disabled' : ''}
                class="dp-page-btn px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium flex items-center gap-1 ${currentPage === 1 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-600 hover:bg-slate-50 cursor-pointer'}">
                <i class="fa-solid fa-chevron-left text-[10px]"></i>
                <span>Trước</span>
            </button>
        `;

        for (let p = 1; p <= totalPages; p++) {
            const activeCls = p === currentPage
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
            <button type="button" data-page="${currentPage + 1}" ${currentPage === totalPages ? 'disabled' : ''}
                class="dp-page-btn px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium flex items-center gap-1 ${currentPage === totalPages ? 'text-slate-300 cursor-not-allowed' : 'text-slate-600 hover:bg-slate-50 cursor-pointer'}">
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
                    onPageChange(targetPage);
                }
            });
        });
    }

    function renderUnifiedTable() {
        updateTabBadges();
        const thead = document.getElementById('dpUnifiedTableHead');
        const tbody = document.getElementById('dpUnifiedTableBody');

        if (state.activeTab === 'requests') {
            thead.innerHTML = `
                <tr>
                    <th class="py-3.5 px-5">Mã phiếu yêu cầu</th>
                    <th class="py-3.5 px-4">Nhà cung cấp</th>
                    <th class="py-3.5 px-4">Chứng từ gốc</th>
                    <th class="py-3.5 px-4">Ngày yêu cầu</th>
                    <th class="py-3.5 px-4">Tiến độ kiểm định QC</th>
                    <th class="py-3.5 px-5">Trạng thái phiếu</th>
                </tr>
            `;

            const filtered = getFilteredRequests();
            const total = filtered.length;
            const totalPages = Math.max(1, Math.ceil(total / state.pageSize));
            if (state.pageRequests > totalPages) state.pageRequests = totalPages;

            const startIdx = (state.pageRequests - 1) * state.pageSize;
            const pageItems = filtered.slice(startIdx, startIdx + state.pageSize);

            if (pageItems.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="py-10 px-6 text-center text-sm text-slate-500">
                            <i class="fa-regular fa-folder-open text-2xl text-slate-300 block mb-2"></i>
                            Không tìm thấy phiếu yêu cầu nhập nguyên liệu phù hợp.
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
                            <td class="py-3.5 px-5 font-semibold text-slate-900 whitespace-nowrap">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-1.5 h-4 rounded-sm ${isSelected ? 'bg-amber-600' : 'bg-transparent'}"></span>
                                    <span>${escapeHtml(req.maPhieuYeuCau)}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-slate-800">${escapeHtml(req.tenNCC || '--')}</td>
                            <td class="py-3.5 px-4 text-slate-700 whitespace-nowrap">${escapeHtml(req.maChungTuGoc || '--')}</td>
                            <td class="py-3.5 px-4 text-slate-600 whitespace-nowrap">${formatDateVN(req.ngayYeuCau)}</td>
                            <td class="py-3.5 px-4 text-slate-700 whitespace-nowrap">${checkedLots} / ${totalLots} lô đã kiểm định</td>
                            <td class="py-3.5 px-5 dp-row-status whitespace-nowrap">
                                <div class="flex items-center justify-between gap-2">
                                    ${renderStatusDot(req.trangThai)}
                                    <i class="fa-solid fa-chevron-right text-xs text-slate-300 group-hover:text-amber-600 transition"></i>
                                </div>
                            </td>
                        </tr>
                    `;
                }).join('');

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

            renderPaginationBar(total, state.pageRequests, 'phiếu yêu cầu', (targetPage) => {
                state.pageRequests = targetPage;
                renderUnifiedTable();
            });
        } else {
            thead.innerHTML = `
                <tr>
                    <th class="py-3.5 px-4">Mã lệnh ĐP</th>
                    <th class="py-3.5 px-3">Mã lô NL</th>
                    <th class="py-3.5 px-4">Nguyên liệu</th>
                    <th class="py-3.5 px-3">Kho tiếp nhận</th>
                    <th class="py-3.5 px-3 text-right">SL phân bổ</th>
                    <th class="py-3.5 px-3">Thời gian ĐP</th>
                    <th class="py-3.5 px-4">Ghi chú điều phối</th>
                    <th class="py-3.5 px-4">Trạng thái</th>
                </tr>
            `;

            const filtered = getFilteredOrders();
            const total = filtered.length;
            const totalPages = Math.max(1, Math.ceil(total / state.pageSize));
            if (state.pageOrders > totalPages) state.pageOrders = totalPages;

            const startIdx = (state.pageOrders - 1) * state.pageSize;
            const pageItems = filtered.slice(startIdx, startIdx + state.pageSize);

            if (pageItems.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="8" class="py-10 px-6 text-center text-sm text-slate-500">
                            <i class="fa-regular fa-folder-open text-2xl text-slate-300 block mb-2"></i>
                            Không tìm thấy lệnh điều phối nhập nguyên liệu nào phù hợp.
                        </td>
                    </tr>
                `;
            } else {
                tbody.innerHTML = pageItems.map(ldp => `
                    <tr>
                        <td class="py-3.5 px-4 font-mono text-xs font-bold text-slate-900 whitespace-nowrap">${escapeHtml(ldp.maLenhDieuPhoi)}</td>
                        <td class="py-3.5 px-3 font-mono text-xs font-semibold text-amber-800 whitespace-nowrap">${escapeHtml(ldp.maLoNL)}</td>
                        <td class="py-3.5 px-4">${escapeHtml(`${ldp.maNL || ''} - ${ldp.tenNL || ''}`)}</td>
                        <td class="py-3.5 px-3 whitespace-nowrap">
                            <div class="font-medium text-slate-800">${escapeHtml(ldp.tenKho || ldp.maKhoTiepNhan)}</div>
                            <div class="text-[11px] text-slate-500 mt-0.5"><i class="fa-regular fa-user text-slate-400 mr-1"></i>${escapeHtml(ldp.nguoiPhuTrachKho || 'Chưa phân công')}</div>
                        </td>
                        <td class="py-3.5 px-3 text-right font-bold tabular-nums whitespace-nowrap">
                            ${formatNumberVN(ldp.soLuongPhanBo)} ${escapeHtml(ldp.donViTinh || '')}
                        </td>
                        <td class="py-3.5 px-3 text-xs text-slate-600 tabular-nums whitespace-nowrap">${formatDateTimeVN(ldp.ngayDieuPhoi)}</td>
                        <td class="py-3.5 px-4 text-xs text-slate-600">${escapeHtml(ldp.lyDoGiaiTrinh || '-')}</td>
                        <td class="py-3.5 px-4 whitespace-nowrap">${renderStatusDot(ldp.trangThai)}</td>
                    </tr>
                `).join('');
            }

            renderPaginationBar(total, state.pageOrders, 'lệnh điều phối', (targetPage) => {
                state.pageOrders = targetPage;
                renderUnifiedTable();
            });
        }
    }

    // ==================== 3. RENDER CHI TIẾT PHIẾU & BẢNG PHÂN BỔ LÔ ====================
    function buildWarehouseOptionsForLot(lo, selectedMaKho = '', excludeKhos = []) {
        const compatibleList = [];
        const takenList = [];
        const incompatibleList = [];

        (window.wmsData.warehouses || []).forEach(kho => {
            const compatible = isKhoCompatibleWithLot(kho, lo);
            const freeCap = getKhoFreeCap(kho);
            const isSelected = Boolean(selectedMaKho && selectedMaKho === kho.maKho);
            const isTaken = !isSelected && excludeKhos.includes(kho.maKho);

            const item = { kho, compatible, freeCap, isSelected, isTaken };

            if (isTaken) {
                takenList.push(item);
            } else if (compatible && (freeCap > 0 || isSelected)) {
                compatibleList.push(item);
            } else {
                incompatibleList.push(item);
            }
        });

        compatibleList.sort((a, b) => {
            if (b.freeCap !== a.freeCap) return b.freeCap - a.freeCap;
            return String(a.kho.maKho).localeCompare(String(b.kho.maKho));
        });

        incompatibleList.sort((a, b) => {
            const dkA = String(a.kho.dieuKienBaoQuan || a.kho.loaiKho || '');
            const dkB = String(b.kho.dieuKienBaoQuan || b.kho.loaiKho || '');
            if (dkA !== dkB) return dkA.localeCompare(dkB, 'vi');
            return String(a.kho.maKho).localeCompare(String(b.kho.maKho));
        });

        let html = `<option value="">-- Chọn kho tiếp nhận --</option>`;

        if (compatibleList.length > 0) {
            const groupTitle = lo.trangThaiKiemDinh === 'Không đạt'
                ? '★ Kho cách ly bắt buộc (Hàng không đạt QC)'
                : `★ Kho gợi ý (${lo.loaiKhoBaoQuan || 'Phù hợp bảo quản'})`;

            html += `<optgroup label="${escapeHtml(groupTitle)}">`;
            compatibleList.forEach(({ kho, freeCap, isSelected }) => {
                html += `
                    <option value="${escapeHtml(kho.maKho)}" ${isSelected ? 'selected' : ''}>
                        ${escapeHtml(kho.tenKho)} — Còn trống: ${formatNumberVN(freeCap)}
                    </option>
                `;
            });
            html += `</optgroup>`;
        }

        if (takenList.length > 0) {
            html += `<optgroup label="Đã chọn ở dòng tách khác">`;
            takenList.forEach(({ kho, freeCap }) => {
                html += `
                    <option value="${escapeHtml(kho.maKho)}" disabled>
                        ${escapeHtml(kho.tenKho)} (Trống: ${formatNumberVN(freeCap)}) — Đã chọn
                    </option>
                `;
            });
            html += `</optgroup>`;
        }

        if (incompatibleList.length > 0) {
            html += `<optgroup label="Kho khác (Không phù hợp điều kiện / Hết chỗ)">`;
            incompatibleList.forEach(({ kho, compatible, freeCap }) => {
                const reason = !compatible
                    ? (kho.dieuKienBaoQuan || kho.loaiKho || 'Khác điều kiện')
                    : 'Hết sức chứa';
                html += `
                    <option value="${escapeHtml(kho.maKho)}" disabled>
                        ${escapeHtml(kho.tenKho)} (Trống: ${formatNumberVN(freeCap)}) [${escapeHtml(reason)}]
                    </option>
                `;
            });
            html += `</optgroup>`;
        }

        return html;
    }

    function syncNoDuplicateWarehousesInLot(row, lo) {
        const selects = Array.from(row.querySelectorAll('.dp-warehouse-select'));
        const chosen = selects.map(s => s.value).filter(Boolean);

        selects.forEach(sel => {
            const cur = sel.value;
            const others = chosen.filter(v => v !== cur);
            sel.innerHTML = buildWarehouseOptionsForLot(lo, cur, others);

            const aRow = sel.closest('.dp-alloc-row');
            const qtyInp = aRow ? aRow.querySelector('.dp-alloc-qty') : null;
            if (qtyInp && !qtyInp.disabled) {
                const khoObj = (window.wmsData.warehouses || []).find(k => k.maKho === cur);
                const freeCap = khoObj ? getKhoFreeCap(khoObj) : Number(lo.soLuongLo);
                const maxAllowed = Math.max(0.01, Math.min(Number(lo.soLuongLo) || 0, freeCap));
                qtyInp.setAttribute('max', String(maxAllowed));
            }
        });

        const compatibleCount = (window.wmsData.warehouses || []).filter(k =>
            isKhoCompatibleWithLot(k, lo) && getKhoFreeCap(k) > 0
        ).length;

        const btnSplit = row.querySelector('.dp-btn-split-lot');
        if (btnSplit) {
            const canSplitMore = selects.length < compatibleCount;
            btnSplit.disabled = !canSplitMore;
            btnSplit.title = canSplitMore
                ? 'Tách lượng nhập vào thêm kho tương thích khác'
                : 'Đã chọn hết số kho tương thích khả dụng';
            if (!canSplitMore) {
                btnSplit.classList.add('opacity-40', 'cursor-not-allowed');
            } else {
                btnSplit.classList.remove('opacity-40', 'cursor-not-allowed');
            }
        }
    }

    function createAllocationRowHtml(lo, maKho = '', soLuong = 0, isFirst = true, disabled = false, excludeKhos = []) {
        const totalLot = Number(lo.soLuongLo) || 0;
        const khoObj = (window.wmsData.warehouses || []).find(k => k.maKho === maKho);
        const freeCap = khoObj ? getKhoFreeCap(khoObj) : totalLot;
        const maxAttr = Math.max(0.01, Math.min(totalLot, freeCap));

        return `
            <div class="dp-alloc-row flex items-center gap-1.5">
                <select ${disabled ? 'disabled' : ''}
                    class="dp-warehouse-select flex-1 min-w-0 px-2.5 py-1.5 text-xs font-medium border border-slate-300 rounded-lg ${disabled ? 'bg-slate-100 text-slate-600 cursor-not-allowed' : 'bg-white text-slate-800'} focus:outline-none focus:border-amber-500">
                    ${buildWarehouseOptionsForLot(lo, maKho, excludeKhos)}
                </select>
                <input type="number" step="0.01" min="0.01" max="${maxAttr}" value="${(soLuong !== '' && soLuong !== null && Number(soLuong) > 0) ? soLuong : ''}" placeholder="Nhập SL" ${disabled ? 'disabled' : ''}
                    class="dp-alloc-qty w-24 shrink-0 px-2 py-1.5 text-xs font-bold text-right border border-slate-300 rounded-lg ${disabled ? 'bg-slate-100 text-slate-600' : 'bg-white text-slate-900'} focus:outline-none focus:border-amber-500 tabular-nums">
                ${disabled ? '' : (isFirst ? `
                    <button type="button" title="Tách lượng nhập vào thêm kho khác"
                        class="dp-btn-split-lot px-2 py-1.5 rounded-lg border border-amber-300 bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-semibold shrink-0 cursor-pointer">
                        <i class="fa-solid fa-code-branch"></i>
                    </button>
                ` : `
                    <button type="button" title="Xóa dòng tách kho"
                        class="dp-btn-remove-split px-2 py-1.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs shrink-0 cursor-pointer">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                `)}
            </div>
        `;
    }

    function attachQtyInputGuards(inp, row, lo, onChanged) {
        if (!inp || inp.disabled) return;

        inp.addEventListener('keydown', (e) => {
            if (e.key === '-' || e.key === '+' || e.key === 'e' || e.key === 'E') {
                e.preventDefault();
            }
        });

        inp.addEventListener('input', () => {
            const rawStr = String(inp.value ?? '').trim();
            if (rawStr.startsWith('-')) {
                inp.value = rawStr.replace(/^-+/, '');
            }
            onChanged();
        });

        inp.addEventListener('change', () => {
            const val = Number(inp.value);
            const totalLot = Number(lo.soLuongLo) || 0;
            const aRow = inp.closest('.dp-alloc-row');
            const sel = aRow ? aRow.querySelector('.dp-warehouse-select') : null;
            const khoObj = sel ? (window.wmsData.warehouses || []).find(k => k.maKho === sel.value) : null;
            const freeCap = khoObj ? getKhoFreeCap(khoObj) : totalLot;

            if (Number.isNaN(val) || val <= 0) {
                showToast(`Lô ${lo.maLoNL}: Số lượng phân bổ phải lớn hơn 0 (không được nhập số âm hoặc bằng 0).`, 'error');
            } else if (val > totalLot + 0.001) {
                showToast(`Lô ${lo.maLoNL}: Số lượng phân bổ (${formatNumberVN(val)}) không được vượt quá tổng số lượng của lô (${formatNumberVN(totalLot)} ${lo.donViTinh}).`, 'error');
            } else if (khoObj && val > freeCap + 0.001) {
                showToast(`Kho ${khoObj.tenKho} chỉ còn trống ${formatNumberVN(freeCap)}, không đủ chứa ${formatNumberVN(val)} ${lo.donViTinh}.`, 'error');
            }
            onChanged();
        });
    }

    function autoFillDefaultQtyOnSelectChange(sel, container, lo) {
        const aRow = sel ? sel.closest('.dp-alloc-row') : null;
        const qtyInp = aRow ? aRow.querySelector('.dp-alloc-qty') : null;
        if (!qtyInp || qtyInp.disabled || !sel.value) return;

        const curVal = Number(qtyInp.value || 0);
        if (curVal > 0) return;

        const totalLot = Number(lo.soLuongLo) || 0;
        let otherAllocated = 0;
        container.querySelectorAll('.dp-alloc-row').forEach(r => {
            if (r === aRow) return;
            const q = Number((r.querySelector('.dp-alloc-qty') || {}).value || 0);
            if (!Number.isNaN(q) && q > 0) otherAllocated += q;
        });

        const remainLot = Math.max(0, Number((totalLot - otherAllocated).toFixed(2)));
        const khoObj = (window.wmsData.warehouses || []).find(k => k.maKho === sel.value);
        const freeCap = khoObj
            ? getKhoFreeCap(khoObj)
            : remainLot;

        const suggested = Number(Math.min(remainLot, freeCap).toFixed(2));
        if (suggested > 0) {
            qtyInp.value = String(suggested);
        }
    }

    function bindLotAllocationEvents() {
        document.querySelectorAll('#dpLotTableBody .dp-lot-row').forEach(row => {
            const maLoNL = row.getAttribute('data-malonl');
            const req = window.wmsData.requests.find(r => r.maPhieuYeuCau === state.selectedMaPhieu);
            const lo = req ? (req.dsLo || []).find(l => l.maLoNL === maLoNL) : null;
            if (!lo) return;

            const container = row.querySelector('.dp-alloc-container');
            if (!container) return;

            const handleRowChanged = () => {
                syncNoDuplicateWarehousesInLot(row, lo);
                refreshAllLotAllocationStatuses();
            };

            const btnSplit = container.querySelector('.dp-btn-split-lot');
            if (btnSplit) {
                btnSplit.addEventListener('click', () => {
                    if (btnSplit.disabled) return;
                    const totalLot = Number(lo.soLuongLo) || 0;
                    let allocated = 0;
                    let hasInvalid = false;

                    container.querySelectorAll('.dp-alloc-qty').forEach(inp => {
                        const v = Number(inp.value);
                        if (Number.isNaN(v) || v <= 0 || v > totalLot) {
                            hasInvalid = true;
                        }
                        allocated += Math.max(0, v || 0);
                    });

                    if (hasInvalid) {
                        showToast(`Lô ${lo.maLoNL}: Vui lòng nhập số lượng hợp lệ (> 0 và ≤ ${formatNumberVN(totalLot)} ${lo.donViTinh}) trước khi tách kho.`, 'error');
                        return;
                    }

                    const remain = Number((totalLot - allocated).toFixed(2));
                    if (remain <= 0) {
                        showToast(`Lô ${lo.maLoNL} đã phân bổ đủ ${formatNumberVN(totalLot)} ${lo.donViTinh}. Hãy giảm số lượng ở dòng trên trước khi tách thêm kho.`, 'info');
                        return;
                    }

                    const chosenKhos = Array.from(container.querySelectorAll('.dp-warehouse-select'))
                        .map(s => s.value)
                        .filter(Boolean);
                    const nextKho = (window.wmsData.warehouses || [])
                        .filter(k =>
                            isKhoCompatibleWithLot(k, lo) &&
                            getKhoFreeCap(k) > 0 &&
                            !chosenKhos.includes(k.maKho)
                        )
                        .sort((a, b) => (getKhoFreeCap(b) - getKhoFreeCap(a)))[0];

                    if (!nextKho) {
                        showToast('Không còn kho tương thích điều kiện bảo quản thứ 2 để tách lô.', 'info');
                        return;
                    }

                    const nextKhoFree = getKhoFreeCap(nextKho);
                    const defaultSplitQty = Number(Math.min(remain, nextKhoFree).toFixed(2));

                    const temp = document.createElement('div');
                    temp.innerHTML = createAllocationRowHtml(lo, nextKho.maKho, defaultSplitQty, false, false, chosenKhos).trim();
                    const newRowEl = temp.firstElementChild;
                    container.appendChild(newRowEl);

                    const btnRemove = newRowEl.querySelector('.dp-btn-remove-split');
                    if (btnRemove) {
                        btnRemove.addEventListener('click', () => {
                            newRowEl.remove();
                            handleRowChanged();
                        });
                    }
                    const newSel = newRowEl.querySelector('select');
                    if (newSel) {
                        newSel.addEventListener('change', () => {
                            autoFillDefaultQtyOnSelectChange(newSel, container, lo);
                            handleRowChanged();
                        });
                    }
                    attachQtyInputGuards(newRowEl.querySelector('.dp-alloc-qty'), row, lo, handleRowChanged);

                    handleRowChanged();
                });
            }

            container.querySelectorAll('select').forEach(sel => {
                sel.addEventListener('change', () => {
                    autoFillDefaultQtyOnSelectChange(sel, container, lo);
                    handleRowChanged();
                });
            });
            container.querySelectorAll('.dp-alloc-qty').forEach(inp => {
                attachQtyInputGuards(inp, row, lo, handleRowChanged);
            });

            syncNoDuplicateWarehousesInLot(row, lo);
            updateLotAllocationStatus(row, lo);
        });
    }

    function getModalUsedCapacityByKho() {
        const totals = {};
        document.querySelectorAll('#dpLotTableBody .dp-lot-row[data-actionable="1"] .dp-alloc-row').forEach(aRow => {
            const sel = aRow.querySelector('.dp-warehouse-select');
            const inp = aRow.querySelector('.dp-alloc-qty');
            const maKho = sel ? sel.value : '';
            const val = Number(inp ? inp.value : 0);
            if (maKho && !Number.isNaN(val) && val > 0) {
                totals[maKho] = Number(((totals[maKho] || 0) + val).toFixed(2));
            }
        });
        return totals;
    }

    function refreshAllLotAllocationStatuses() {
        const req = window.wmsData.requests.find(r => r.maPhieuYeuCau === state.selectedMaPhieu);
        if (!req) return;
        const usedByKho = getModalUsedCapacityByKho();
        document.querySelectorAll('#dpLotTableBody .dp-lot-row[data-actionable="1"]').forEach(rEl => {
            const maLoNL = rEl.getAttribute('data-malonl');
            const lo = (req.dsLo || []).find(l => l.maLoNL === maLoNL);
            if (lo) updateLotAllocationStatus(rEl, lo, usedByKho);
        });
    }

    function updateLotAllocationStatus(row, lo, usedByKho = null) {
        if (row.getAttribute('data-actionable') !== '1') return;
        const container = row.querySelector('.dp-alloc-container');
        const statusLbl = row.querySelector('.dp-lot-alloc-status');
        if (!container || !statusLbl) return;

        const usedTotals = usedByKho || getModalUsedCapacityByKho();
        const totalLot = Number(lo.soLuongLo) || 0;
        let sum = 0;
        let invalidMsg = '';

        container.querySelectorAll('.dp-alloc-row').forEach(aRow => {
            const sel = aRow.querySelector('.dp-warehouse-select');
            const inp = aRow.querySelector('.dp-alloc-qty');
            const rawStr = inp ? String(inp.value).trim() : '';
            const val = rawStr === '' ? NaN : Number(rawStr);

            if (inp) {
                inp.classList.remove('border-rose-500', 'bg-rose-50', 'text-rose-700');
            }

            if (rawStr === '') {
                return;
            }

            if (Number.isNaN(val) || val <= 0) {
                if (inp) inp.classList.add('border-rose-500', 'bg-rose-50', 'text-rose-700');
                if (!invalidMsg) invalidMsg = 'Số lượng phân bổ phải lớn hơn 0';
                return;
            }

            if (val > totalLot + 0.001) {
                if (inp) inp.classList.add('border-rose-500', 'bg-rose-50', 'text-rose-700');
                if (!invalidMsg) invalidMsg = `Vượt quá tổng số lượng của lô (${formatNumberVN(totalLot)} ${lo.donViTinh})`;
            }

            const maKho = sel ? sel.value : '';
            const khoObj = (window.wmsData.warehouses || []).find(k => k.maKho === maKho);
            if (khoObj) {
                const freeCap = getKhoFreeCap(khoObj);
                const totalAllocatedToKho = usedTotals[maKho] || 0;
                if (val > freeCap + 0.001) {
                    if (inp) inp.classList.add('border-rose-500', 'bg-rose-50', 'text-rose-700');
                    if (!invalidMsg) invalidMsg = `Vượt sức chứa trống của ${khoObj.tenKho} (${formatNumberVN(freeCap)})`;
                } else if (totalAllocatedToKho > freeCap + 0.001) {
                    if (inp) inp.classList.add('border-rose-500', 'bg-rose-50', 'text-rose-700');
                    if (!invalidMsg) invalidMsg = `Tổng lượng các lô vào ${khoObj.tenKho} (${formatNumberVN(totalAllocatedToKho)}) vượt sức chứa trống (${formatNumberVN(freeCap)})`;
                }
            }

            sum = Number((sum + val).toFixed(2));
        });

        if (invalidMsg !== '') {
            statusLbl.textContent = `Lỗi nhập liệu: ${invalidMsg}`;
            statusLbl.className = 'dp-lot-alloc-status text-[11px] font-semibold text-rose-600 mt-1';
            return;
        }

        const diff = Number((totalLot - sum).toFixed(2));
        if (Math.abs(diff) <= 0.001) {
            statusLbl.textContent = `Đã phân bổ: ${formatNumberVN(sum)} / ${formatNumberVN(totalLot)} ${lo.donViTinh} (Khớp)`;
            statusLbl.className = 'dp-lot-alloc-status text-[11px] font-semibold text-emerald-700 mt-1';
        } else if (diff > 0) {
            statusLbl.textContent = `Đã phân bổ: ${formatNumberVN(sum)} (Còn thiếu ${formatNumberVN(diff)} ${lo.donViTinh})`;
            statusLbl.className = 'dp-lot-alloc-status text-[11px] font-semibold text-rose-600 mt-1';
        } else {
            statusLbl.textContent = `Đã phân bổ: ${formatNumberVN(sum)} (Vượt quá ${formatNumberVN(Math.abs(diff))} ${lo.donViTinh} so với lô)`;
            statusLbl.className = 'dp-lot-alloc-status text-[11px] font-semibold text-rose-600 mt-1';
        }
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
        renderWarehouseCapacityCards();

        if (!req) {
            lotMeta.textContent = '';
            detailBody.innerHTML = `<div class="py-8 text-center text-sm text-slate-400">Chưa có phiếu yêu cầu nào được chọn.</div>`;
            return;
        }

        const isDispatched = (req.trangThai === 'Đã điều phối' || req.trangThai === 'Hoàn tất');
        lotMeta.innerHTML = `Phiếu đang xử lý: <strong class="text-slate-800">${escapeHtml(req.maPhieuYeuCau)}</strong>`;

        detailBody.innerHTML = `
            <div class="grid grid-cols-2 gap-x-5 gap-y-3 text-sm">
                <div class="border-b border-slate-100 pb-2.5">
                    <span class="text-xs font-medium text-slate-500 block">Mã phiếu yêu cầu</span>
                    <span class="text-sm font-bold text-slate-900 mt-1 block">${escapeHtml(req.maPhieuYeuCau)}</span>
                </div>
                <div class="border-b border-slate-100 pb-2.5">
                    <span class="text-xs font-medium text-slate-500 block">Mã chứng từ gốc</span>
                    <span class="text-sm font-bold text-amber-800 mt-1 block">${escapeHtml(req.maChungTuGoc || '--')}</span>
                </div>
                <div class="col-span-2 border-b border-slate-100 pb-2.5">
                    <span class="text-xs font-medium text-slate-500 block">Nhà cung cấp</span>
                    <span class="text-sm font-bold text-slate-900 mt-1 block">${escapeHtml(req.tenNCC || '--')}</span>
                </div>
                <div class="border-b border-slate-100 pb-2.5">
                    <span class="text-xs font-medium text-slate-500 block">Ngày yêu cầu</span>
                    <span class="text-sm font-medium text-slate-800 mt-1 block tabular-nums">${formatDateVN(req.ngayYeuCau)}</span>
                </div>
                <div class="border-b border-slate-100 pb-2.5">
                    <span class="text-xs font-medium text-slate-500 block">Ngày giao dự kiến</span>
                    <span class="text-sm font-medium text-slate-800 mt-1 block tabular-nums">${formatDateVN(req.ngayGiaoDuKien)}</span>
                </div>
                <div class="border-b border-slate-100 pb-2.5">
                    <span class="text-xs font-medium text-slate-500 block">Người yêu cầu</span>
                    <span class="text-sm font-medium text-slate-800 mt-1 block">${escapeHtml(req.nguoiYeuCau || '--')}</span>
                </div>
                <div class="border-b border-slate-100 pb-2.5">
                    <span class="text-xs font-medium text-slate-500 block">Loại yêu cầu nhập</span>
                    <span class="text-sm font-medium text-slate-800 mt-1 block">${escapeHtml(req.loaiYeuCau || '--')}</span>
                </div>
                <div class="col-span-2 pt-0.5">
                    <span class="text-xs font-medium text-slate-500 block">Trạng thái xử lý</span>
                    <div class="mt-1.5">${renderStatusDot(req.trangThai)}</div>
                </div>
            </div>
        `;

        const dsLo = Array.isArray(req.dsLo) ? req.dsLo : [];
        let actionableLotCount = 0;

        if (dsLo.length === 0) {
            lotTbody.innerHTML = `
                <tr>
                    <td colspan="5" class="py-8 px-6 text-center text-sm text-slate-400">
                        Phiếu yêu cầu này chưa có dòng lô nguyên liệu nào.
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
                    lo.trangThai === 'Đang xuất kho' ||
                    lo.trangThai === 'Đã xuất hết' ||
                    lo.trangThai === 'Khóa' ||
                    isDispatched
                );
                const disableSelect = isLockedByQC || isAlreadyDispatchedLot;
                if (!disableSelect) actionableLotCount++;

                const soLuong = Number(lo.soLuongLo) || 0;
                const nhietDoStr = lo.nhietDoTieuChuan !== null && lo.nhietDoTieuChuan !== undefined ? `${lo.nhietDoTieuChuan}°C` : '-';
                const doAmStr = lo.doAmTieuChuan !== null && lo.doAmTieuChuan !== undefined ? `${lo.doAmTieuChuan}%` : '-';

                let initialRowsHtml = '';
                if (Array.isArray(lo.phanBoSaved) && lo.phanBoSaved.length > 0) {
                    initialRowsHtml = lo.phanBoSaved.map((pb, idx) =>
                        createAllocationRowHtml(lo, pb.maKhoTiepNhan, Number(pb.soLuongPhanBo) || 0, idx === 0, true)
                    ).join('');
                } else if (!disableSelect) {
                    initialRowsHtml = createAllocationRowHtml(lo, '', 0, true, false);
                }

                return `
                    <tr class="dp-lot-row transition ${isLockedByQC ? 'bg-slate-50/70 opacity-80' : ''}"
                        data-malonl="${escapeHtml(lo.maLoNL)}"
                        data-qc="${escapeHtml(qcStatus)}"
                        data-soluong="${soLuong}"
                        data-actionable="${disableSelect ? '0' : '1'}">
                        <td class="py-3.5 px-4 align-top">
                            <div class="font-mono text-xs font-bold text-slate-900 break-all">${escapeHtml(lo.maLoNL)}</div>
                            <div class="mt-1">${renderStatusDot(qcStatus)}</div>
                            ${lo.maBienBan ? `<div class="text-[11px] font-mono text-emerald-700 mt-0.5">${escapeHtml(lo.maBienBan)}</div>` : ''}
                        </td>
                        <td class="py-3.5 px-3 align-top">
                            <div class="font-semibold text-slate-900 leading-snug">${escapeHtml(lo.tenNL || '--')}</div>
                            <div class="text-xs text-slate-500 mt-1">
                                ${escapeHtml(lo.maNL || '--')} •
                                <span class="font-semibold text-amber-800">${escapeHtml(lo.loaiKhoBaoQuan || '')}</span>
                                <span class="text-[11px]">(${nhietDoStr} / ${doAmStr})</span>
                            </div>
                        </td>
                        <td class="py-3.5 px-3 text-right font-bold text-slate-900 align-top tabular-nums whitespace-nowrap">
                            ${formatNumberVN(soLuong)} ${escapeHtml(lo.donViTinh || '')}
                        </td>
                        <td class="py-3.5 px-3 text-xs text-slate-600 align-top tabular-nums">
                            <div>${formatDateVN(lo.ngaySanXuat)}</div>
                            <div class="font-semibold text-slate-800 mt-0.5">${formatDateVN(lo.hanSuDung)}</div>
                        </td>
                        <td class="py-3.5 px-4 align-top">
                            ${isLockedByQC ? `
                                <div class="flex items-center gap-2">
                                    <select disabled
                                        class="w-full px-3 py-1.5 text-xs font-medium border border-slate-200 rounded-lg bg-slate-100 text-slate-500 cursor-not-allowed">
                                        <option>Chưa kiểm định QC (Đã khóa)</option>
                                    </select>
                                    <i class="fa-solid fa-lock text-slate-400 text-xs shrink-0"></i>
                                </div>
                            ` : `
                                <div class="dp-alloc-container space-y-1.5">
                                    ${initialRowsHtml}
                                </div>
                                ${disableSelect ? '' : `<div class="dp-lot-alloc-status text-[11px] font-semibold text-emerald-700 mt-1"></div>`}
                            `}
                        </td>
                    </tr>
                `;
            }).join('');

            bindLotAllocationEvents();
        }

        ghiChuInput.value = req.lyDoGiaiTrinh || '';
        ghiChuInput.disabled = isDispatched || actionableLotCount === 0;
        btnReset.disabled = isDispatched || actionableLotCount === 0;

        const footerOrderInfo = document.getElementById('dpFooterOrderInfo');
        if (footerOrderInfo) {
            if (!isDispatched && actionableLotCount > 0) {
                footerOrderInfo.innerHTML = `Mã lệnh điều phối: <strong class="text-slate-800">Tự động sinh khi xác nhận</strong> • Trạng thái lệnh sinh ra: <strong class="text-amber-700">Chờ nhập kho</strong>`;
            } else {
                const ordersByReq = (window.wmsData.recentOrders || []).filter(o => o.maPhieuYeuCau === req.maPhieuYeuCau);
                if (ordersByReq.length > 0) {
                    const maLenhList = Array.from(new Set(ordersByReq.map(o => o.maLenhDieuPhoi))).join(', ');
                    const statusList = Array.from(new Set(ordersByReq.map(o => o.trangThai || 'Chờ nhập kho'))).join(', ');
                    footerOrderInfo.innerHTML = `Mã lệnh điều phối: <strong class="text-slate-800">${escapeHtml(maLenhList)}</strong> • Trạng thái lệnh: <strong class="text-amber-700">${escapeHtml(statusList)}</strong>`;
                } else {
                    footerOrderInfo.innerHTML = `Mã lệnh điều phối: <strong class="text-slate-800">Tự động sinh khi xác nhận</strong> • Trạng thái lệnh sinh ra: <strong class="text-amber-700">Chờ nhập kho</strong>`;
                }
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
        updateTabBadges();
        const listEl = document.getElementById('dpListSection');
        const detailEl = document.getElementById('dpDetailViewWrapper');
        const bcList = document.getElementById('dpBreadcrumbCurrentList');
        const bcSep = document.getElementById('dpBreadcrumbDetailSep');
        const bcMa = document.getElementById('dpBreadcrumbDetailMa');

        if (state.viewMode === 'detail' && state.selectedMaPhieu) {
            if (listEl) listEl.classList.add('hidden');
            if (detailEl) triggerViewTransition(detailEl);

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
            if (listEl) triggerViewTransition(listEl);

            if (bcList) {
                bcList.className = 'font-semibold text-slate-800';
                bcList.onclick = null;
            }
            if (bcSep) bcSep.classList.add('hidden');
            if (bcMa) bcMa.classList.add('hidden');

            renderUnifiedTable();
        }
    }

    // ==================== 4. VALIDATE & GỬI AJAX LƯU LỆNH ĐIỀU PHỐI ====================
    async function handleSubmitDispatch(event) {
        event.preventDefault();
        if (state.isSubmitting || !state.selectedMaPhieu) return;

        const alertBox = document.getElementById('dpValidationAlert');
        const alertText = document.getElementById('dpValidationAlertText');
        alertBox.classList.add('hidden');

        const req = window.wmsData.requests.find(r => r.maPhieuYeuCau === state.selectedMaPhieu);
        const rows = document.querySelectorAll('#dpLotTableBody .dp-lot-row');
        const dsPhanBo = [];
        const usedCapacitySession = {};
        let validationError = '';

        rows.forEach(row => {
            row.classList.remove('bg-red-50');
            if (validationError !== '') return;
            if (row.getAttribute('data-actionable') !== '1') return;

            const maLoNL = row.getAttribute('data-malonl');
            const lo = req ? (req.dsLo || []).find(l => l.maLoNL === maLoNL) : null;
            const totalLot = Number(row.getAttribute('data-soluong')) || 0;
            const dvt = lo ? (lo.donViTinh || '') : '';
            const allocRows = row.querySelectorAll('.dp-alloc-row');

            const allocations = [];
            const chosenKhos = new Set();
            let sumLot = 0;

            allocRows.forEach(aRow => {
                if (validationError !== '') return;
                const sel = aRow.querySelector('.dp-warehouse-select');
                const inp = aRow.querySelector('.dp-alloc-qty');
                const maKho = sel ? sel.value : '';
                const rawVal = inp ? String(inp.value).trim() : '';
                const qty = rawVal === '' ? NaN : Number(rawVal);

                if (!maKho) {
                    validationError = `Lô ${maLoNL}: Vui lòng chọn đầy đủ kho tiếp nhận trên tất cả các dòng.`;
                    row.classList.add('bg-red-50');
                    return;
                }
                if (Number.isNaN(qty) || qty <= 0) {
                    validationError = `Lô ${maLoNL}: Số lượng phân bổ phải lớn hơn 0 (không được nhập số âm hoặc bằng 0).`;
                    row.classList.add('bg-red-50');
                    return;
                }
                if (qty > totalLot + 0.001) {
                    validationError = `Lô ${maLoNL}: Số lượng phân bổ (${formatNumberVN(qty)} ${dvt}) không được vượt quá tổng số lượng của lô (${formatNumberVN(totalLot)} ${dvt}).`;
                    row.classList.add('bg-red-50');
                    return;
                }
                if (chosenKhos.has(maKho)) {
                    validationError = `Lô ${maLoNL}: Không được chọn trùng cùng một kho (${maKho}) trên nhiều dòng tách.`;
                    row.classList.add('bg-red-50');
                    return;
                }
                chosenKhos.add(maKho);

                const khoObj = (window.wmsData.warehouses || []).find(k => k.maKho === maKho);
                if (!khoObj || (lo && !isKhoCompatibleWithLot(khoObj, lo))) {
                    validationError = `Lô ${maLoNL}: Kho được chọn (${khoObj ? khoObj.tenKho : maKho}) không phù hợp điều kiện bảo quản bắt buộc.`;
                    row.classList.add('bg-red-50');
                    return;
                }

                const freeCap = getKhoFreeCap(khoObj) - (usedCapacitySession[maKho] || 0);
                if (qty > freeCap + 0.001) {
                    validationError = `Sức chứa còn lại của ${khoObj.tenKho} (${formatNumberVN(Math.max(0, freeCap))}) không đủ cho số lượng ${formatNumberVN(qty)}. Vui lòng chọn kho khác hoặc tách lượng nhập.`;
                    row.classList.add('bg-red-50');
                    return;
                }

                usedCapacitySession[maKho] = (usedCapacitySession[maKho] || 0) + qty;
                sumLot = Number((sumLot + qty).toFixed(2));
                allocations.push({ maKhoTiepNhan: maKho, soLuongPhanBo: qty });
            });

            if (validationError === '' && sumLot > totalLot + 0.001) {
                validationError = `Lô ${maLoNL}: Tổng lượng phân bổ (${formatNumberVN(sumLot)} ${dvt}) vượt quá tổng số lượng của lô (${formatNumberVN(totalLot)} ${dvt}).`;
                row.classList.add('bg-red-50');
                return;
            }
            if (validationError === '' && Math.abs(sumLot - totalLot) > 0.001) {
                validationError = `Lô ${maLoNL}: Tổng lượng phân bổ (${formatNumberVN(sumLot)} ${dvt}) không khớp với số lượng lô (${formatNumberVN(totalLot)} ${dvt}).`;
                row.classList.add('bg-red-50');
                return;
            }

            if (validationError === '' && allocations.length > 0) {
                dsPhanBo.push({ maLoNL, allocations });
            }
        });

        if (validationError !== '') {
            alertText.textContent = validationError;
            alertBox.classList.remove('hidden');
            return;
        }

        if (dsPhanBo.length === 0) {
            alertText.textContent = 'Không có lô nguyên liệu hợp lệ nào để thực hiện điều phối.';
            alertBox.classList.remove('hidden');
            return;
        }

        const ghiChuEl = document.getElementById('dpGhiChu');
        const lyDoGiaiTrinhVal = (ghiChuEl.value || '').trim();
        ghiChuEl.classList.remove('border-red-500', 'ring-2', 'ring-red-200');
        const hasSplitOrErrorLot = dsPhanBo.some(item => {
            if ((item.allocations || []).length > 1) return true;
            if ((item.allocations || []).some(a => {
                const khoObj = (window.wmsData.warehouses || []).find(k => k.maKho === a.maKhoTiepNhan);
                return khoObj && khoObj.loaiKho === 'Kho Hàng lỗi';
            })) return true;
            const lotObj = (req.dsLo || []).find(l => l.maLoNL === item.maLoNL);
            return lotObj && lotObj.trangThaiKiemDinh === 'Không đạt';
        });
        if (hasSplitOrErrorLot && lyDoGiaiTrinhVal === '') {
            alertText.textContent = 'Bắt buộc nhập Lý do giải trình khi tách 1 lô ra nhiều kho hoặc chuyển lô về Kho Hàng lỗi.';
            alertBox.classList.remove('hidden');
            ghiChuEl.classList.add('border-red-500', 'ring-2', 'ring-red-200');
            ghiChuEl.focus();
            return;
        }

        const okConfirm = await wmsConfirm(
            `Bạn có chắc chắn muốn xác nhận điều phối phiếu ${state.selectedMaPhieu} không? Lệnh nhập kho sẽ được sinh ra và gửi tới thủ kho.`,
            'Xác nhận điều phối nhập nguyên liệu',
            { okText: 'Xác nhận điều phối', variant: 'amber' }
        );
        if (!okConfirm) return;

        state.isSubmitting = true;
        const btnSubmit = document.getElementById('dpBtnSubmit');
        btnSubmit.disabled = true;
        btnSubmit.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Đang xử lý...</span>';

        try {
            const formData = new FormData();
            formData.append('csrf_token', window.wmsData.csrfToken || '');
            formData.append('lyDoGiaiTrinh', lyDoGiaiTrinhVal);
            formData.append('dsPhanBo', JSON.stringify(dsPhanBo));

            const response = await fetch('index.php?page=vDieuPhoiNhapNL&action=save', {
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

            if (Array.isArray(data.warehouses)) {
                window.wmsData.warehouses = data.warehouses;
            }
            if (Array.isArray(data.recentOrders)) {
                window.wmsData.recentOrders = data.recentOrders;
            }

            if (req) {
                req.trangThai = data.trangThaiPhieu || 'Đã điều phối';
                req.lyDoGiaiTrinh = lyDoGiaiTrinhVal;

                if (Array.isArray(req.dsLo)) {
                    const createdCodes = Array.isArray(data.dsMaLenh) ? data.dsMaLenh : [];
                    req.dsLo.forEach(lo => {
                        const matched = dsPhanBo.find(p => p.maLoNL === lo.maLoNL);
                        if (matched) {
                            lo.trangThai = 'Chờ nhập kho';
                            const serverOrders = (window.wmsData.recentOrders || []).filter(
                                o => o.maLoNL === lo.maLoNL && createdCodes.includes(o.maLenhDieuPhoi)
                            );
                            if (serverOrders.length > 0) {
                                req.maPhieuYeuCau = serverOrders[0].maPhieuYeuCau || req.maPhieuYeuCau;
                                state.selectedMaPhieu = req.maPhieuYeuCau;
                                lo.phanBoSaved = serverOrders;
                            } else {
                                lo.phanBoSaved = (matched.allocations || []).map(a => ({
                                    ...a,
                                    maPhieuYeuCau: req.maPhieuYeuCau,
                                    maLenhDieuPhoi: createdCodes.shift() || '',
                                    trangThai: 'Chờ nhập kho'
                                }));
                            }
                        }
                    });
                }
            }

            state.pauseListRefresh = true;
            renderAll();

            const maLenhText = (Array.isArray(data.dsMaLenh) && data.dsMaLenh.length > 0)
                ? ` (${data.dsMaLenh.join(', ')} — Chờ nhập kho)`
                : '';
            showToast((data.message || 'Điều phối nhập nguyên liệu thành công!') + maLenhText, 'success');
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

    document.querySelectorAll('.dp-tab-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const targetTab = btn.getAttribute('data-tab');
            if (targetTab && targetTab !== state.activeTab) {
                switchListTab(targetTab);
            }
        });
    });

    document.getElementById('dpSearchInput').addEventListener('input', () => {
        if (state.activeTab === 'requests') {
            state.pageRequests = 1;
            state.pauseListRefresh = false;
        } else {
            state.pageOrders = 1;
        }
        renderUnifiedTable();
    });

    document.getElementById('dpFilterStatus').addEventListener('change', () => {
        state.pageRequests = 1;
        state.pauseListRefresh = false;
        renderUnifiedTable();
    });

    document.getElementById('dpFilterOrderStatus').addEventListener('change', () => {
        state.pageOrders = 1;
        renderUnifiedTable();
    });

    document.getElementById('dpDispatchForm').addEventListener('submit', handleSubmitDispatch);

    document.getElementById('dpBtnReset').addEventListener('click', () => {
        document.getElementById('dpValidationAlert').classList.add('hidden');
        renderSelectedRequestDetails();
    });

    document.getElementById('dpBtnBack').addEventListener('click', backToRequestList);

    function backToRequestList() {
        state.viewMode = 'list';
        state.pauseListRefresh = false;
        document.getElementById('dpValidationAlert').classList.add('hidden');
        renderAll();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    if (window.wmsData.requests.length > 0) {
        state.selectedMaPhieu = window.wmsData.requests[0].maPhieuYeuCau;
    }
    renderAll();
})();
</script>