<?php
$e = static function ($v) {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
};
$danhSachDeNghi = $danhSachDeNghi ?? [];
$tenNhanVienHienTai = $_SESSION['user']['hoTen'] ?? ($_SESSION['user']['maNV'] ?? 'Nhân viên kho');
?>

<div id="toastContainer" class="fixed top-5 right-5 z-50 flex flex-col items-end gap-2 pointer-events-none"></div>

<div class="w-full">
    <div class="max-w-[1440px] mx-auto space-y-5 pb-8">

        <!-- ==============================================================
             MÀN HÌNH 1: DANH SÁCH ĐỀ NGHỊ TIÊU HỦY (PHÂN TRANG 5 DÒNG/TRANG)
        =============================================================== -->
        <div id="viewDanhSach" class="space-y-4">
            <!-- Breadcrumb & Header -->
            <div>
                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
                    <span>Kho bãi &amp; Xử lý sự cố</span>
                    <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                    <span class="font-semibold text-slate-800">Lập phiếu xuất kho tiêu hủy</span>
                </nav>
                <h1 class="text-2xl font-bold text-slate-900 mt-1">Lập phiếu xuất kho tiêu hủy</h1>
                <p class="text-sm text-slate-500 mt-1">
                    Chọn hồ sơ đề nghị tiêu hủy đã được Ban Giám Đốc phê duyệt để kiểm tra vị trí kệ và xác nhận xuất hủy
                </p>
            </div>

            <!-- Card Danh Sách -->
            <section class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
                <!-- Thanh 2 Tab + Tìm kiếm -->
                <div class="px-6 pt-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50/40">
                    <div class="flex items-center gap-1 -mb-px" role="tablist">
                        <button type="button" id="pxthTabPending" data-tab="CHO_XUAT" role="tab" aria-selected="true"
                            onclick="switchPxthTab('CHO_XUAT')"
                            class="pxth-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-amber-600 text-amber-700 flex items-center gap-2 transition cursor-pointer focus:outline-none">
                            <i class="fa-solid fa-list-check text-sm"></i>
                            <span>Đề nghị chờ xuất tiêu hủy</span>
                            <span id="pxthBadgePending" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 tabular-nums">0</span>
                        </button>
                        <button type="button" id="pxthTabDone" data-tab="DA_HUY" role="tab" aria-selected="false"
                            onclick="switchPxthTab('DA_HUY')"
                            class="pxth-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-2 transition cursor-pointer focus:outline-none">
                            <i class="fa-solid fa-clock-rotate-left text-sm"></i>
                            <span>Phiếu xuất tiêu hủy đã lập</span>
                            <span id="pxthBadgeDone" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-200/80 text-slate-700 tabular-nums">0</span>
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5 pb-2.5 w-full sm:w-auto">
                        <div class="relative flex-1 sm:w-64">
                            <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3 top-1/2 -translate-y-1/2"></i>
                            <input type="text" id="searchInput" oninput="onFilterChange()"
                                   placeholder="Tìm mã đề nghị, mã lô, tên hàng..."
                                   class="pl-8 pr-3 py-2 w-full rounded-lg border border-slate-200 bg-white text-xs text-slate-800 focus:outline-none focus:border-amber-500">
                        </div>
                    </div>
                </div>

                <!-- Bảng dữ liệu -->
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/80 text-slate-600 text-xs font-semibold border-b border-slate-200/80">
                                <th id="thPxthCol1" class="py-3.5 px-5">Mã đề nghị</th>
                                <th class="py-3.5 px-4">Mã lô</th>
                                <th class="py-3.5 px-4">Tên hàng hóa</th>
                                <th class="py-3.5 px-4">Vị trí kệ</th>
                                <th class="py-3.5 px-4 text-right">Số lượng hủy</th>
                                <th class="py-3.5 px-5 text-right">Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyDeNghi" class="divide-y divide-slate-100 text-[13px]">
                        </tbody>
                    </table>
                </div>

                <!-- Thanh phân trang -->
                <div id="paginationBar" class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 text-[13px]">
                    <div id="paginationInfo" class="text-slate-500 font-medium"></div>
                    <div id="paginationControls" class="flex items-center gap-1.5"></div>
                </div>
            </section>
        </div>

        <!-- ==============================================================
             MÀN HÌNH 2: CHI TIẾT & XÁC NHẬN XUẤT TIÊU HỦY (2 CỘT)
        =============================================================== -->
        <div id="viewChiTiet" class="hidden space-y-4">
            <!-- Breadcrumb có nút quay lại -->
            <div>
                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
                    <span>Kho bãi &amp; Xử lý sự cố</span>
                    <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                    <button type="button" onclick="quayLaiDanhSach()" class="hover:text-amber-600 font-medium cursor-pointer transition">
                        Lập phiếu xuất kho tiêu hủy
                    </button>
                    <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                    <span id="bcMaDeNghi" class="font-semibold text-slate-800">—</span>
                </nav>

                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h1 class="text-2xl font-bold text-slate-900 mt-1">Lập phiếu xuất kho tiêu hủy</h1>
                        <p class="text-sm text-slate-500 mt-1">
                            Đối chiếu thông tin lô hàng tại vị trí kệ và xác nhận xuất kho tiêu hủy
                        </p>
                    </div>
                    <button type="button" onclick="quayLaiDanhSach()"
                            class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-sm font-semibold text-slate-700 cursor-pointer">
                        <i class="fa-solid fa-arrow-left mr-1.5"></i> Quay lại danh sách
                    </button>
                </div>
            </div>

            <!-- Chi tiết phiếu và vị trí xử lý trên cùng một trang -->
            <form id="formXacNhanTieuHuy" class="space-y-4">
                <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token'] ?? '') ?>">
                <input type="hidden" id="inputMaDeNghi" name="maDeNghi" value="">

                <!-- Thông tin chi tiết phiếu xuất tiêu hủy -->
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6 space-y-5">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3.5">
                        <h2 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                            <i class="fa-solid fa-file-lines text-amber-600"></i>
                            Chi Tiết Phiếu Xuất Kho Tiêu Hủy
                        </h2>
                        <div class="flex items-center gap-2">
                            <span id="detailBadgeMaPhieu" class="hidden px-2.5 py-1 rounded-md bg-slate-100 text-slate-700 font-mono text-xs font-bold border border-slate-200"></span>
                            <span id="detailBadgeTrangThai" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold"></span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div class="border-b border-slate-100 pb-2.5">
                            <span class="text-xs text-slate-500 block">Mã đề nghị tiêu hủy</span>
                            <span id="dtMaDeNghi" class="font-bold text-slate-900 text-sm mt-0.5 block">—</span>
                        </div>
                        <div class="border-b border-slate-100 pb-2.5">
                            <span class="text-xs text-slate-500 block">Mã lô hàng</span>
                            <span id="dtMaLo" class="font-bold text-slate-900 text-sm mt-0.5 block">—</span>
                        </div>

                        <div class="border-b border-slate-100 pb-2.5">
                            <span class="text-xs text-slate-500 block">Tên hàng hóa</span>
                            <span id="dtTenHang" class="font-bold text-slate-900 mt-0.5 block">—</span>
                        </div>
                        <div class="border-b border-slate-100 pb-2.5">
                            <span class="text-xs text-slate-500 block">Hạn sử dụng lô</span>
                            <span id="dtHanSuDung" class="font-semibold text-slate-800 mt-0.5 block">—</span>
                        </div>

                        <div class="border-b border-slate-100 pb-2.5">
                            <span class="text-xs text-slate-500 block">Kho lưu trữ</span>
                            <span id="dtTenKho" class="font-semibold text-slate-800 mt-0.5 block">—</span>
                        </div>
                        <div class="border-b border-slate-100 pb-2.5">
                            <span class="text-xs text-slate-500 block">Người đề nghị</span>
                            <span id="dtNguoiDeNghi" class="font-semibold text-slate-800 mt-0.5 block">—</span>
                        </div>

                        <div class="border-b border-slate-100 pb-2.5">
                            <span class="text-xs text-slate-500 block">Ngày lập đề nghị</span>
                            <span id="dtNgayDeNghi" class="font-semibold text-slate-800 mt-0.5 block">—</span>
                        </div>
                        <div class="border-b border-slate-100 pb-2.5">
                            <span class="text-xs text-slate-500 block">Nhân viên xuất tiêu hủy</span>
                            <span id="dtNhanVienXuat" class="font-semibold text-slate-800 mt-0.5 block"><?= $e($tenNhanVienHienTai) ?></span>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="text-xs text-slate-500 block mb-1.5">Số lượng đề nghị tiêu hủy</label>
                            <div id="dtSoLuongDeNghiBox"
                                 class="px-3.5 py-2.5 rounded-lg bg-slate-100 border border-slate-200 font-bold text-slate-900 text-sm">
                                —
                            </div>
                        </div>

                        <input type="hidden" id="inputSoLuongThucXuat" name="soLuongThucXuat" value="">

                        <div class="sm:col-span-2">
                            <span class="text-xs text-slate-500 block mb-1.5">Lý do tiêu hủy</span>
                            <div id="dtLyDo"
                                 class="px-3.5 py-2.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-800 font-medium text-sm">
                                —
                            </div>
                        </div>
                    </div>

                <!-- Vị trí bốc hàng và thao tác phiếu -->
                <div class="border-t border-slate-200 pt-5 space-y-5">
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="font-bold text-slate-900 text-sm flex items-center gap-2">
                                <i class="fa-solid fa-warehouse text-amber-600"></i>
                                Vị trí kệ bốc hàng tiêu hủy
                            </h2>
                            <span class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-600 text-[11px] font-semibold">
                                Cố định theo đề nghị
                            </span>
                        </div>

                        <!-- Banner hướng dẫn -->
                        <div id="boxThongBaoKe" class="p-3 rounded-xl bg-amber-50/80 border border-amber-200 text-xs text-amber-900 flex items-start gap-2.5">
                            <i class="fa-solid fa-circle-info text-amber-600 mt-0.5"></i>
                            <span>
                                Nhân viên kho đến đúng vị trí kệ bên dưới để bốc hàng ra khỏi kho trước khi bấm xác nhận hoàn tất.
                            </span>
                        </div>

                        <!-- Banner hoàn tất (giống ảnh mẫu) -->
                        <div id="boxThongTinPhieuDaLap" class="hidden p-3.5 rounded-xl bg-emerald-50/90 border border-emerald-200 text-xs text-emerald-900 space-y-1">
                            <div class="flex items-center justify-between font-bold text-emerald-800">
                                <span class="flex items-center gap-1.5">
                                    <i class="fa-solid fa-circle-check text-emerald-600"></i>
                                    <span>Đã hoàn tất bốc hàng xuất tiêu hủy</span>
                                </span>
                                <span id="dtBadgeSoLuongDaHuy" class="text-emerald-700 font-bold"></span>
                            </div>
                            <div id="dtThongTinPhieuChiTiet" class="text-emerald-700 text-[11px] pl-5"></div>
                        </div>

                        <!-- Thẻ vị trí kệ -->
                        <div class="p-4 rounded-xl border-2 border-amber-400 bg-amber-50/30 space-y-2">
                            <div class="flex items-center justify-between">
                                <span id="dtViTriTieuDe" class="font-bold text-slate-900 text-sm">—</span>
                                <span id="dtViTriMa" class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-mono text-xs font-bold">—</span>
                            </div>
                            <div class="flex items-center justify-between text-xs text-slate-600 pt-1 border-t border-amber-200/60">
                                <span>Tồn hiện tại trên kệ:</span>
                                <span id="dtTonTrenKe" class="font-bold text-emerald-700">—</span>
                            </div>
                            <div class="flex items-center justify-between text-xs text-slate-600">
                                <span>Tồn dự kiến sau tiêu hủy:</span>
                                <span id="dtTonSauHuy" class="font-bold text-slate-900">—</span>
                            </div>
                        </div>
                    </div>

                    <!-- Thanh nút bấm hành động dưới cùng bên phải (giống ảnh mẫu) -->
                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                        <button type="button" id="btnHuyBo" onclick="quayLaiDanhSach()"
                                class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-sm font-semibold text-slate-700 cursor-pointer">
                            Hủy bỏ
                        </button>

                        <button type="button" id="btnInPhieu" onclick="inPhieuXuatTieuHuy()"
                                class="hidden px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-sm font-semibold text-slate-800 shadow-xs cursor-pointer inline-flex items-center gap-2">
                            <i class="fa-solid fa-print text-slate-600"></i>
                            <span>In phiếu</span>
                        </button>

                        <button type="submit" id="btnXacNhanTieuHuy"
                                class="px-5 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-sm font-bold shadow-sm cursor-pointer inline-flex items-center gap-2">
                            <i class="fa-solid fa-check"></i>
                            <span>Xác nhận xuất tiêu hủy</span>
                        </button>

                        <button type="button" id="btnDaLuuPhieu" disabled
                                class="hidden px-4 py-2.5 rounded-xl bg-slate-200/80 text-slate-500 text-sm font-semibold cursor-not-allowed inline-flex items-center gap-2">
                            <i class="fa-solid fa-check"></i>
                            <span>Đã lưu phiếu xuất</span>
                        </button>
                    </div>
                </div>
                </div>
            </form>
        </div>

    </div>
</div>

<script>
window.wmsDeNghiData = <?= json_encode($danhSachDeNghi, JSON_UNESCAPED_UNICODE) ?>;
const TEN_NHAN_VIEN_DANG_NHAP = <?= json_encode($tenNhanVienHienTai, JSON_UNESCAPED_UNICODE) ?>;
let currentDeNghi = null;
let currentPage = 1;
const PAGE_SIZE = 10;

function formatNumber(num) {
    return Number(num || 0).toLocaleString('vi-VN', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
}

function formatDateTime(str) {
    if (!str) return '—';
    const d = new Date(str.replace(' ', 'T'));
    if (isNaN(d.getTime())) return str;
    return d.toLocaleDateString('vi-VN') + ' ' + d.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });
}

function isChoXuat(trangThai) {
    return ['Đã duyệt', 'Đã duyệt tiêu hủy', 'Chờ xuất kho'].includes((trangThai || '').trim());
}

function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    const toast = document.createElement('div');
    toast.className = 'pointer-events-auto flex items-center gap-3 px-4 py-3 rounded-xl shadow-xl bg-slate-900 text-white text-xs font-medium border border-slate-700 max-w-md';
    toast.innerHTML = type === 'success'
        ? '<span class="w-5 h-5 rounded-full bg-emerald-500 flex items-center justify-center shrink-0"><i class="fa-solid fa-check"></i></span>'
        : '<span class="w-5 h-5 rounded-full bg-rose-500 flex items-center justify-center shrink-0"><i class="fa-solid fa-xmark"></i></span>';
    const span = document.createElement('span');
    span.textContent = message;
    toast.appendChild(span);
    container.appendChild(toast);
    setTimeout(() => toast.remove(), 4000);
}

function onFilterChange() {
    currentPage = 1;
    renderDanhSach();
}

function goToPage(page) {
    currentPage = page;
    renderDanhSach();
}

let activePxthTab = 'CHO_XUAT';

function switchPxthTab(tab) {
    activePxthTab = tab === 'DA_HUY' ? 'DA_HUY' : 'CHO_XUAT';
    currentPage = 1;
    const isP = activePxthTab === 'CHO_XUAT';
    const btnP = document.getElementById('pxthTabPending');
    const btnD = document.getElementById('pxthTabDone');
    const badgeP = document.getElementById('pxthBadgePending');
    const badgeD = document.getElementById('pxthBadgeDone');
    const activeCls = 'pxth-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-amber-600 text-amber-700 flex items-center gap-2 transition cursor-pointer focus:outline-none';
    const inactiveCls = 'pxth-tab-btn px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-2 transition cursor-pointer focus:outline-none';
    if (btnP) { btnP.className = isP ? activeCls : inactiveCls; btnP.setAttribute('aria-selected', isP ? 'true' : 'false'); }
    if (btnD) { btnD.className = !isP ? activeCls : inactiveCls; btnD.setAttribute('aria-selected', !isP ? 'true' : 'false'); }
    if (badgeP) badgeP.className = 'px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums ' + (isP ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700');
    if (badgeD) badgeD.className = 'px-2 py-0.5 rounded-full text-[11px] font-bold tabular-nums ' + (!isP ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700');
    renderDanhSach();
}

/**
 * Render bảng danh sách có phân trang 5 dòng/trang
 */
function renderDanhSach() {
    const filter = activePxthTab;
    const thCol1 = document.getElementById('thPxthCol1');
    if (thCol1) thCol1.textContent = filter === 'DA_HUY' ? 'Mã phiếu xuất TH / Mã đề nghị' : 'Mã đề nghị';
    const keyword = document.getElementById('searchInput').value.trim().toLowerCase();
    const tbody = document.getElementById('tbodyDeNghi');
    const paginationBar = document.getElementById('paginationBar');
    const paginationInfo = document.getElementById('paginationInfo');
    const paginationControls = document.getElementById('paginationControls');

    const pendingCount = window.wmsDeNghiData.filter(item => isChoXuat(item.trangThai)).length;
    const doneCount = window.wmsDeNghiData.length - pendingCount;
    const badgeP = document.getElementById('pxthBadgePending');
    const badgeD = document.getElementById('pxthBadgeDone');
    if (badgeP) badgeP.textContent = String(pendingCount);
    if (badgeD) badgeD.textContent = String(doneCount);

    const filtered = window.wmsDeNghiData.filter(item => {
        const choXuat = isChoXuat(item.trangThai);
        if (filter === 'CHO_XUAT' && !choXuat) return false;
        if (filter === 'DA_HUY' && choXuat) return false;

        if (keyword) {
            const maLo = (item.maLoNL || item.maLoTP || '').toLowerCase();
            const maPX = (item.maPhieuXuatTH || '').toLowerCase();
            const text = `${item.maDeNghi} ${maLo} ${maPX} ${item.tenHang} ${item.maViTri}`.toLowerCase();
            if (!text.includes(keyword)) return false;
        }
        return true;
    });

    const totalItems = filtered.length;
    if (totalItems === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="6" class="py-12 px-5 text-center text-slate-500">
                    <i class="fa-solid fa-box-open text-3xl text-slate-300 mb-2 block"></i>
                    Không có hồ sơ đề nghị tiêu hủy nào phù hợp.
                </td>
            </tr>`;
        paginationBar.classList.add('hidden');
        return;
    }

    const totalPages = Math.ceil(totalItems / PAGE_SIZE);
    if (currentPage > totalPages) currentPage = totalPages;
    if (currentPage < 1) currentPage = 1;

    const startIdx = (currentPage - 1) * PAGE_SIZE;
    const endIdx = Math.min(startIdx + PAGE_SIZE, totalItems);
    const pageItems = filtered.slice(startIdx, endIdx);

    tbody.innerHTML = pageItems.map(item => {
        const choXuat = isChoXuat(item.trangThai);
        const maLo = item.maLoNL || item.maLoTP || '—';
        const badgeHtml = choXuat
            ? `<span class="inline-flex items-center gap-1.5 text-amber-600 font-semibold">
                   <span class="w-2 h-2 rounded-full bg-amber-500"></span> Chờ xuất tiêu hủy
                   <i class="fa-solid fa-chevron-right text-[10px] text-slate-400 ml-1"></i>
               </span>`
            : `<span class="inline-flex items-center gap-1.5 text-emerald-600 font-semibold">
                   <span class="w-2 h-2 rounded-full bg-emerald-500"></span> Đã tiêu hủy
                   <i class="fa-solid fa-chevron-right text-[10px] text-slate-400 ml-1"></i>
               </span>`;

        return `
            <tr onclick="moChiTietDeNghi('${item.maDeNghi}')"
                class="hover:bg-amber-50/50 cursor-pointer transition-colors group">
                <td class="py-3.5 px-5 border-l-4 ${choXuat ? 'border-amber-500' : 'border-emerald-500'}">
                    ${!choXuat && item.maPhieuXuatTH
                        ? `<div class="font-bold text-slate-900">${item.maPhieuXuatTH}</div>
                           <div class="text-[11px] font-mono text-slate-400 mt-0.5">${item.maDeNghi}</div>`
                        : `<span class="font-bold text-slate-900">${item.maDeNghi}</span>`}
                </td>
                <td class="py-3.5 px-4 text-slate-700">${maLo}</td>
                <td class="py-3.5 px-4 font-semibold text-slate-900">${item.tenHang}</td>
                <td class="py-3.5 px-4 text-slate-700">${item.maViTri || '—'}</td>
                <td class="py-3.5 px-4 text-right font-bold text-slate-900">
                    ${formatNumber(item.soLuong)} ${item.donViTinh}
                </td>
                <td class="py-3.5 px-5 text-right whitespace-nowrap">${badgeHtml}</td>
            </tr>`;
    }).join('');

    // Cập nhật thông tin & nút phân trang (có chữ Trước / Sau)
    paginationBar.classList.remove('hidden');
    paginationInfo.textContent = `Hiển thị ${startIdx + 1}–${endIdx} trên tổng ${totalItems} hồ sơ`;

    let buttonsHtml = `
        <button type="button" ${currentPage === 1 ? 'disabled' : `onclick="goToPage(${currentPage - 1})"`}
                class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer inline-flex items-center gap-1.5">
            <i class="fa-solid fa-chevron-left text-[10px]"></i>
            <span>Trước</span>
        </button>`;

    for (let p = 1; p <= totalPages; p++) {
        const activeClass = p === currentPage
            ? 'bg-amber-600 text-white border-amber-600'
            : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-100';
        buttonsHtml += `
            <button type="button" onclick="goToPage(${p})"
                    class="w-8 h-8 rounded-lg border font-bold ${activeClass} cursor-pointer">
                ${p}
            </button>`;
    }

    buttonsHtml += `
        <button type="button" ${currentPage === totalPages ? 'disabled' : `onclick="goToPage(${currentPage + 1})"`}
                class="px-3 py-1.5 rounded-lg border border-slate-200 bg-white text-slate-700 font-semibold hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer inline-flex items-center gap-1.5">
            <span>Sau</span>
            <i class="fa-solid fa-chevron-right text-[10px]"></i>
        </button>`;

    paginationControls.innerHTML = buttonsHtml;
}

/**
 * Chuyển sang Màn hình 2 (Chi tiết đề nghị)
 */
function moChiTietDeNghi(maDeNghi) {
    const item = window.wmsDeNghiData.find(d => d.maDeNghi === maDeNghi);
    if (!item) return;
    currentDeNghi = item;

    const choXuat = isChoXuat(item.trangThai);
    const maLo = item.maLoNL || item.maLoTP || '—';
    const dvt = item.donViTinh || '';

    document.getElementById('bcMaDeNghi').textContent = item.maDeNghi;
    document.getElementById('inputMaDeNghi').value = item.maDeNghi;
    document.getElementById('dtMaDeNghi').textContent = item.maDeNghi;
    document.getElementById('dtMaLo').textContent = maLo;
    document.getElementById('dtTenHang').textContent = `${item.maHang || ''} - ${item.tenHang}`;
    document.getElementById('dtHanSuDung').textContent = item.hanSuDung ? new Date(item.hanSuDung).toLocaleDateString('vi-VN') : '—';
    document.getElementById('dtTenKho').textContent = item.tenKho || item.maKho || '—';
    document.getElementById('dtNguoiDeNghi').textContent = item.tenNguoiDeNghi || item.nguoiDeNghi || '—';
    document.getElementById('dtNgayDeNghi').textContent = formatDateTime(item.ngayDeNghi);
    document.getElementById('dtNhanVienXuat').textContent = item.tenNguoiLapPhieu || TEN_NHAN_VIEN_DANG_NHAP;
    document.getElementById('dtSoLuongDeNghiBox').textContent = `${formatNumber(item.soLuong)} ${dvt}`;
    document.getElementById('dtLyDo').textContent = item.lyDo || '—';

    // Cột phải: thông tin vị trí kệ
    const viTriLabel = (item.day && item.ke && item.tang)
        ? `Dãy ${item.day} • Kệ ${item.ke} • Tầng ${item.tang}`
        : `Vị trí ${item.maViTri || '—'}`;
    document.getElementById('dtViTriTieuDe').textContent = viTriLabel;
    document.getElementById('dtViTriMa').textContent = item.maViTri || '—';
    document.getElementById('dtTonTrenKe').textContent = `${formatNumber(item.slTon)} ${dvt}`;

    const tonSauHuy = choXuat
        ? Math.max(0, Number(item.slTon || 0) - Number(item.soLuong || 0))
        : Number(item.slTon || 0);
    document.getElementById('dtTonSauHuy').textContent = `${formatNumber(tonSauHuy)} ${dvt}`;

    // Input & Trạng thái các nút bấm
    const inputSL = document.getElementById('inputSoLuongThucXuat');
    const btnHuyBo = document.getElementById('btnHuyBo');
    const btnInPhieu = document.getElementById('btnInPhieu');
    const btnXacNhan = document.getElementById('btnXacNhanTieuHuy');
    const btnDaLuu = document.getElementById('btnDaLuuPhieu');
    const badge = document.getElementById('detailBadgeTrangThai');
    const badgeMaPhieu = document.getElementById('detailBadgeMaPhieu');
    const boxHuongDan = document.getElementById('boxThongBaoKe');
    const boxDaLap = document.getElementById('boxThongTinPhieuDaLap');

    inputSL.value = item.soLuong;

    if (choXuat) {
        badge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200';
        badge.innerHTML = '<span class="w-2 h-2 rounded-full bg-amber-500"></span> Chờ xuất tiêu hủy';
        badgeMaPhieu.classList.add('hidden');

        inputSL.readOnly = false;
        inputSL.classList.remove('bg-slate-100', 'text-slate-600');
        inputSL.classList.add('bg-white', 'text-slate-900');

        boxHuongDan.classList.remove('hidden');
        boxDaLap.classList.add('hidden');

        btnHuyBo.classList.remove('hidden');
        btnXacNhan.classList.remove('hidden');
        btnXacNhan.disabled = false;
        btnInPhieu.classList.add('hidden');
        btnDaLuu.classList.add('hidden');
    } else {
        badge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200';
        badge.innerHTML = '<span class="w-2 h-2 rounded-full bg-emerald-500"></span> Đã tiêu hủy';

        if (item.maPhieuXuatTH) {
            badgeMaPhieu.textContent = item.maPhieuXuatTH;
            badgeMaPhieu.classList.remove('hidden');
        } else {
            badgeMaPhieu.classList.add('hidden');
        }

        inputSL.readOnly = true;
        inputSL.classList.remove('bg-white', 'text-slate-900');
        inputSL.classList.add('bg-slate-100', 'text-slate-600');

        boxHuongDan.classList.add('hidden');
        boxDaLap.classList.remove('hidden');
        document.getElementById('dtBadgeSoLuongDaHuy').textContent = `${formatNumber(item.slDaXuat || item.soLuong)} ${dvt}`;
        document.getElementById('dtThongTinPhieuChiTiet').textContent =
            `Mã phiếu: ${item.maPhieuXuatTH || '—'} • Ngày xuất: ${formatDateTime(item.ngayXuat)}`;

        // Hiển thị đúng cặp nút giống ảnh mẫu: [In phiếu] [✓ Đã lưu phiếu xuất]
        btnHuyBo.classList.add('hidden');
        btnXacNhan.classList.add('hidden');
        btnInPhieu.classList.remove('hidden');
        btnDaLuu.classList.remove('hidden');
    }

    document.getElementById('viewDanhSach').classList.add('hidden');
    triggerViewTransition(document.getElementById('viewChiTiet'));
}

function quayLaiDanhSach() {
    document.getElementById('viewChiTiet').classList.add('hidden');
    triggerViewTransition(document.getElementById('viewDanhSach'));
    renderDanhSach();
}

/**
 * In mẫu Phiếu Xuất Kho Tiêu Hủy A4 chuẩn
 */
function inPhieuXuatTieuHuy() {
    if (!currentDeNghi) return;

    const item = currentDeNghi;
    const maPhieu = item.maPhieuXuatTH || 'PXTH——————';
    const maLo = item.maLoNL || item.maLoTP || '—';
    const dvt = item.donViTinh || '';
    const slXuat = formatNumber(item.slDaXuat || item.soLuong);
    const ngayXuatStr = formatDateTime(item.ngayXuat);
    const hsdStr = item.hanSuDung ? new Date(item.hanSuDung).toLocaleDateString('vi-VN') : '—';
    const nguoiLap = item.tenNguoiLapPhieu || TEN_NHAN_VIEN_DANG_NHAP;
    const viTriDayDu = (item.day && item.ke && item.tang)
        ? `${item.maViTri} (Dãy ${item.day} - Kệ ${item.ke} - Tầng ${item.tang})`
        : (item.maViTri || '—');

    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, m => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[m]));

    const printWin = window.open('', '_blank', 'width=900,height=700');
    if (!printWin) {
        showToast('Trình duyệt đang chặn cửa sổ bật lên. Vui lòng cho phép popup để in phiếu!', 'error');
        return;
    }

    printWin.document.write(`<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<title>Phiếu Xuất Kho Tiêu Hủy - ${esc(maPhieu)}</title>
<style>
    * { box-sizing: border-box; font-family: "Times New Roman", Times, serif; }
    body { margin: 0; padding: 24px 32px; color: #111; font-size: 14px; line-height: 1.5; }
    .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #111; padding-bottom: 12px; margin-bottom: 20px; }
    .company-name { font-weight: bold; font-size: 15px; text-transform: uppercase; }
    .company-sub { font-size: 12px; color: #444; }
    .doc-code { text-align: right; font-size: 13px; }
    .title { text-align: center; margin: 18px 0 6px; font-size: 20px; font-weight: bold; text-transform: uppercase; }
    .subtitle { text-align: center; font-style: italic; font-size: 13px; margin-bottom: 20px; }
    .info-grid { width: 100%; margin-bottom: 18px; border-collapse: collapse; }
    .info-grid td { padding: 4px 6px; vertical-align: top; }
    .label { font-weight: bold; width: 185px; }
    table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
    table.items th, table.items td { border: 1px solid #222; padding: 8px 10px; }
    table.items th { background: #f3f4f6; text-align: center; font-weight: bold; }
    .text-center { text-align: center; }
    .text-right { text-align: right; }
    .signatures { display: flex; justify-content: space-between; margin-top: 40px; text-align: center; }
    .sig-box { width: 30%; }
    .sig-title { font-weight: bold; }
    .sig-note { font-style: italic; font-size: 12px; color: #555; }
    .sig-space { height: 75px; }
    @media print {
        body { padding: 10mm 12mm; }
        @page { size: A4 portrait; margin: 10mm; }
    }
</style>
</head>
<body>
    <div class="header">
        <div>
            <div class="company-name">NHÀ MÁY SẢN XUẤT BÁNH QUY BISCUITWMS</div>
            <div class="company-sub">Bộ phận Quản lý Kho bãi & Vật tư</div>
        </div>
        <div class="doc-code">
            <div><strong>Số phiếu:</strong> ${esc(maPhieu)}</div>
            <div><strong>Mã đề nghị:</strong> ${esc(item.maDeNghi)}</div>
        </div>
    </div>

    <div class="title">PHIẾU XUẤT KHO TIÊU HỦY HÀNG HÓA</div>
    <div class="subtitle">Ngày xuất tiêu hủy: ${esc(ngayXuatStr)}</div>

    <table class="info-grid">
        <tr>
            <td class="label">Kho xuất tiêu hủy:</td>
            <td>${esc(item.tenKho || item.maKho || '—')}</td>
            <td class="label">Người lập phiếu:</td>
            <td>${esc(nguoiLap)}</td>
        </tr>
        <tr>
            <td class="label">Người đề nghị tiêu hủy:</td>
            <td>${esc(item.tenNguoiDeNghi || item.nguoiDeNghi || '—')}</td>
            <td class="label">Ngày lập đề nghị:</td>
            <td>${esc(formatDateTime(item.ngayDeNghi))}</td>
        </tr>
        <tr>
            <td class="label">Lý do tiêu hủy:</td>
            <td colspan="3">${esc(item.lyDo || '—')}</td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width:45px;">STT</th>
                <th>Mã hàng</th>
                <th>Tên hàng hóa</th>
                <th>Mã lô</th>
                <th>HSD</th>
                <th>Vị trí kệ xuất</th>
                <th>ĐVT</th>
                <th>SL xuất hủy</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center">1</td>
                <td class="text-center">${esc(item.maHang || '—')}</td>
                <td>${esc(item.tenHang)}</td>
                <td class="text-center">${esc(maLo)}</td>
                <td class="text-center">${esc(hsdStr)}</td>
                <td class="text-center">${esc(viTriDayDu)}</td>
                <td class="text-center">${esc(dvt)}</td>
                <td class="text-right"><strong>${esc(slXuat)}</strong></td>
            </tr>
        </tbody>
    </table>

    <div class="signatures">
        <div class="sig-box">
            <div class="sig-title">Người lập phiếu</div>
            <div class="sig-note">(Ký, ghi rõ họ tên)</div>
            <div class="sig-space"></div>
            <div><strong>${esc(nguoiLap)}</strong></div>
        </div>
        <div class="sig-box">
            <div class="sig-title">Quản lý kho</div>
            <div class="sig-note">(Ký, ghi rõ họ tên)</div>
            <div class="sig-space"></div>
            <div>........................................</div>
        </div>
        <div class="sig-box">
            <div class="sig-title">Đại diện giám sát tiêu hủy</div>
            <div class="sig-note">(Ký, ghi rõ họ tên)</div>
            <div class="sig-space"></div>
            <div>........................................</div>
        </div>
    </div>

    <script>
        window.onload = function () {
            window.focus();
            window.print();
        };
    <\/script>
</body>
</html>`);
    printWin.document.close();
}

/**
 * Submit xác nhận xuất tiêu hủy (Cập nhật trực tiếp trên màn hình không cần F5)
 */
document.getElementById('formXacNhanTieuHuy').addEventListener('submit', async function (e) {
    e.preventDefault();
    if (!currentDeNghi) return;

    const okConfirm = await wmsConfirm(
        `Bạn có chắc chắn muốn xác nhận xuất kho tiêu hủy cho đề nghị ${currentDeNghi.maDeNghi || ''}? Thao tác này sẽ trừ tồn kho và không thể hoàn tác.`,
        'Xác nhận xuất kho tiêu hủy',
        { okText: 'Xác nhận tiêu hủy', variant: 'rose' }
    );
    if (!okConfirm) return;

    const btn = document.getElementById('btnXacNhanTieuHuy');
    btn.disabled = true;

    try {
        const res = await fetch('index.php?page=vPhieuXuatTieuHuy&action=xac_nhan_tieu_huy', {
            method: 'POST',
            body: new FormData(this),
            credentials: 'same-origin'
        });
        const data = await res.json();

        if (data.success) {
            showToast(data.message, 'success');

            // Cập nhật ngay state trên client & chuyển nút sang [In phiếu] + [✓ Đã lưu phiếu xuất]
            currentDeNghi.trangThai = 'Đã tiêu hủy';
            currentDeNghi.slTon = data.slTonMoi;
            currentDeNghi.slDaXuat = currentDeNghi.soLuong;
            currentDeNghi.maPhieuXuatTH = data.maPhieuXuatTH;
            currentDeNghi.ngayXuat = data.ngayXuat;
            currentDeNghi.tenNguoiLapPhieu = TEN_NHAN_VIEN_DANG_NHAP;

            moChiTietDeNghi(currentDeNghi.maDeNghi);
        } else {
            showToast(data.message || 'Không thể xác nhận xuất tiêu hủy.', 'error');
            btn.disabled = false;
        }
    } catch (err) {
        console.error(err);
        showToast('Lỗi kết nối máy chủ khi lập phiếu xuất tiêu hủy.', 'error');
        btn.disabled = false;
    }
});

// Khởi tạo bảng khi mở trang
renderDanhSach();
</script>
