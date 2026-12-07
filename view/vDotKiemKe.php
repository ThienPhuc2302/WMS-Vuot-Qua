<?php
/**
 * =========================================================================
 * VIEW: vDotKiemKe.php
 * Chức năng: Ban hành kế hoạch đợt kiểm kê
 * Use Case: UC 4.5 - Ban hành kế hoạch đợt kiểm kê
 * Phụ trách: Ban giám đốc (Role: VT07 / BanGiamDoc)
 * Tài liệu: Module 4 (thi gk/Module4_DacTa_Lop_BSUCBanHanhKeHoachKK.docx)
 * Kiến trúc: Chuẩn BiscuitWMS MVC Layout
 * =========================================================================
 */
$hasKhoHoatDong = !empty($danhSachKhoHoatDong);
$hasThanhVienKK = !empty($danhSachThanhVienKK);
$tongThanhVienKK = count($danhSachThanhVienKK ?? []);
$canPublish = ($hasKhoHoatDong && $hasThanhVienKK);
?>
<div class="max-w-7xl mx-auto space-y-5 pb-6">

    <!-- HEADER TRANG -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
                <span>Phê duyệt &amp; Kiểm kê</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <span class="font-semibold text-slate-800">Ban hành kế hoạch kiểm kê</span>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">
                Ban hành kế hoạch đợt kiểm kê
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Lập kế hoạch kiểm kê kho định kỳ hoặc đột xuất, chốt tồn kho sổ sách tại thời điểm ban hành và phân công Nhóm kiểm kê
            </p>
        </div>

        <div class="flex items-center gap-2.5 self-start sm:self-auto shrink-0">
            <button type="button" onclick="window.location.href='index.php?page=vDotKiemKe'"
                class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold flex items-center gap-1.5 shadow-xs transition cursor-pointer whitespace-nowrap">
                <i class="fa-solid fa-rotate text-slate-500"></i>
                <span>Làm mới</span>
            </button>
        </div>
    </div>

    <!-- CẢNH BÁO LUỒNG THAY THẾ 2.1: CHƯA CÓ KHO HOẠT ĐỘNG HOẶC TÀI KHOẢN NHÓM KIỂM KÊ -->
    <?php if (!$canPublish): ?>
        <div class="p-4 rounded-xl border border-rose-300 bg-rose-50 text-rose-900 flex items-start gap-3 shadow-xs">
            <i class="fa-solid fa-triangle-exclamation text-rose-600 text-lg mt-0.5 shrink-0"></i>
            <div class="flex-1 text-sm">
                <strong class="font-bold block text-rose-950">Không đủ điều kiện ban hành kế hoạch đợt kiểm kê</strong>
                <span class="text-rose-800 text-xs mt-0.5 block">
                    <?php if (!$hasKhoHoatDong): ?>
                        Hiện không có kho nào ở trạng thái "Hoạt động" thuộc phạm vi kiểm kê.
                    <?php endif; ?>
                    <?php if (!$hasThanhVienKK): ?>
                        Hiện không có tài khoản Nhóm kiểm kê (VT04) nào khả dụng trong hệ thống.
                    <?php endif; ?>
                </span>
            </div>
        </div>
    <?php endif; ?>

    <!-- =================================================================== -->
    <!-- KHỐI 1: FORM BAN HÀNH KẾ HOẠCH ĐỢT KIỂM KÊ (MỤC 4, 5 & 6)           -->
    <!-- =================================================================== -->
    <div id="publishPlanCard" class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 pt-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50/40">
            <div class="flex items-center gap-1 -mb-px" role="tablist">
                <a href="index.php?page=vDotKiemKe" role="tab" aria-selected="true"
                    class="px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-amber-600 text-amber-700 flex items-center gap-2 transition cursor-pointer focus:outline-none">
                    <i class="fa-solid fa-file-pen text-sm"></i>
                    <span>Lập kế hoạch đợt mới</span>
                </a>
                <a href="index.php?page=vDotKiemKe&action=danhSach" role="tab" aria-selected="false"
                    class="px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-2 transition cursor-pointer focus:outline-none">
                    <i class="fa-solid fa-list-check text-sm"></i>
                    <span>Đợt kiểm kê đã ban hành</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-200/80 text-slate-700 tabular-nums"><?= (int)($totalDotBanHanh ?? 0) ?></span>
                </a>
            </div>
        </div>

        <!-- Hộp hiển thị lỗi validate -->
        <div id="planErrorBox" class="hidden mx-6 mt-5 p-4 rounded-xl border border-rose-300 bg-rose-50 text-rose-900 flex items-start gap-3">
            <i class="fa-solid fa-circle-xmark text-rose-600 text-lg mt-0.5 shrink-0"></i>
            <div class="flex-1 text-sm">
                <strong class="font-bold block text-rose-950" id="planErrorTitle">Dữ liệu không hợp lệ</strong>
                <span class="text-rose-800 text-xs mt-0.5 block" id="planErrorMsg"></span>
            </div>
            <button type="button" onclick="hidePlanError()" class="text-rose-400 hover:text-rose-700 p-1">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="formBanHanhDotKiemKe" onsubmit="event.preventDefault(); submitPublishPlan();" class="p-6 space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 text-sm">
                <!-- 1. Tên đợt kiểm kê -->
                <div class="lg:col-span-6">
                    <label for="inputTenDot" class="block text-slate-700 font-semibold mb-1.5 text-xs">
                        Tên đợt kiểm kê <span class="text-rose-600">(*)</span>
                    </label>
                    <input type="text" id="inputTenDot" name="tenDotKiemKe" maxlength="100"
                        oninput="clearFieldError(this)"
                        placeholder="Tự động tạo: Kiểm kê định kỳ &lt;Tên kho&gt; (<?= date('m/Y') ?>)"
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg bg-white text-slate-900 text-sm focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>

                <!-- 2. Quy tắc sinh mã & Mã đợt kiểm kê -->
                <div class="lg:col-span-3">
                    <label for="selectQuyTacMa" class="block text-slate-700 font-semibold mb-1.5 text-xs">
                        Kỳ kiểm kê (Sinh mã tự động)
                    </label>
                    <select id="selectQuyTacMa" onchange="refreshSuggestedCode()"
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg bg-white text-slate-800 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-amber-500">
                        <option value="THANG">Định kỳ tháng (KK_YYYYMM)</option>
                        <option value="QUY">Định kỳ quý (KK_YYYY_Qx)</option>
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <label for="inputMaDot" class="block text-slate-700 font-semibold mb-1.5 text-xs">
                        Mã đợt kiểm kê <span class="text-rose-600">(*)</span>
                    </label>
                    <input type="text" id="inputMaDot" name="maDotKiemKe" maxlength="30"
                        value="<?= htmlspecialchars($maDotGoiY ?? '') ?>"
                        oninput="this.value = this.value.toUpperCase(); clearFieldError(this);"
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg bg-white text-slate-900 font-mono font-bold text-sm focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>

                <!-- 3. Phạm vi kiểm kê: Loại kho & Kho hoạt động -->
                <div class="lg:col-span-3">
                    <label for="selectPhamViLoai" class="block text-slate-700 font-semibold mb-1.5 text-xs">
                        Phạm vi loại kho <span class="text-rose-600">(*)</span>
                    </label>
                    <select id="selectPhamViLoai" onchange="filterWarehouseOptions()"
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg bg-white text-slate-900 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-amber-500">
                        <option value="">Tất cả (Kho NL & Kho TP)</option>
                        <option value="Kho Thành phẩm">Kho thành phẩm</option>
                        <option value="Kho NVL">Kho nguyên liệu</option>
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <label for="selectMaKho" class="block text-slate-700 font-semibold mb-1.5 text-xs">
                        Kho thực hiện kiểm kê <span class="text-rose-600">(*)</span>
                    </label>
                    <select id="selectMaKho" name="maKho" onchange="clearFieldError(this); refreshSuggestedCode(); updateAutoTenDotKiemKe();"
                        <?= !$hasKhoHoatDong ? 'disabled' : '' ?>
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg bg-white text-slate-900 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                        <option value="">-- Chọn kho hoạt động --</option>
                        <?php foreach (($danhSachKhoHoatDong ?? []) as $kho): ?>
                            <option value="<?= htmlspecialchars((string)($kho['maKho'] ?? '')) ?>"
                                data-loaikho="<?= htmlspecialchars((string)($kho['loaiKho'] ?? '')) ?>"
                                data-tenkho="<?= htmlspecialchars((string)($kho['tenKho'] ?? '')) ?>">
                                <?= htmlspecialchars((string)($kho['tenKho'] ?? '')) ?> (<?= htmlspecialchars((string)($kho['loaiKho'] ?? '')) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- 4. Ngày bắt đầu & Ngày kết thúc -->
                <div class="lg:col-span-3">
                    <label for="inputNgayBatDau" class="block text-slate-700 font-semibold mb-1.5 text-xs">
                        Ngày bắt đầu <span class="text-rose-600">(*)</span>
                    </label>
                    <input type="date" id="inputNgayBatDau" name="ngayBatDau" value="<?= date('Y-m-d') ?>"
                        onchange="clearFieldError(this); refreshSuggestedCode(); updateAutoTenDotKiemKe();"
                        oninput="updateAutoTenDotKiemKe();"
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg bg-white text-slate-900 text-sm focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>

                <div class="lg:col-span-3">
                    <label for="inputNgayKetThuc" class="block text-slate-700 font-semibold mb-1.5 text-xs">
                        Ngày kết thúc
                    </label>
                    <input type="date" id="inputNgayKetThuc" name="ngayKetThuc"
                        onchange="clearFieldError(this)"
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg bg-white text-slate-900 text-sm focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>

                <!-- 5. Phân công thành viên Nhóm kiểm kê -->
                <div class="lg:col-span-12">
                    <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 space-y-3.5">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <label for="inputSoLuongThanhVien" class="block text-slate-800 font-bold text-xs">
                                Phân công thành viên Nhóm kiểm kê <span class="text-rose-600">(*)</span>
                            </label>
                            <span class="inline-flex items-center gap-1.5 text-xs text-slate-600 bg-white px-2.5 py-1 rounded-md border border-slate-200">
                                <i class="fa-solid fa-users text-amber-600"></i>
                                <span>Tổng nhân viên kiểm kê khả dụng: <strong class="text-slate-900"><?= $tongThanhVienKK ?></strong></span>
                            </span>
                        </div>

                        <!-- Nhập số lượng thành viên -->
                        <div class="flex flex-wrap items-center gap-3">
                            <label for="inputSoLuongThanhVien" class="text-xs font-semibold text-slate-700 whitespace-nowrap">
                                Nhập số lượng thành viên:
                            </label>
                            <input type="number" id="inputSoLuongThanhVien" name="soLuongThanhVien"
                                min="1" max="<?= $tongThanhVienKK ?>" step="1"
                                value="<?= $hasThanhVienKK ? '1' : '' ?>"
                                <?= !$hasThanhVienKK ? 'disabled' : '' ?>
                                oninput="handleSoLuongChange()"
                                placeholder="1 - <?= $tongThanhVienKK ?>"
                                class="w-36 px-3 py-2 border border-slate-300 rounded-lg bg-white text-slate-900 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                        </div>

                        <p id="soLuongThanhVienError" class="hidden text-xs font-medium text-rose-600 flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-exclamation"></i>
                            <span id="soLuongThanhVienErrorText"></span>
                        </p>

                        <!-- Bảng phân công thành viên -->
                        <div id="phanCongTableContainer" class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
                            <table class="w-full text-left border-collapse text-sm">
                                <thead class="bg-slate-100/90 border-b border-slate-200 text-xs font-bold text-slate-700 uppercase">
                                    <tr>
                                        <th class="py-2.5 px-3 text-center w-16 border-r border-slate-200">STT</th>
                                        <th class="py-2.5 px-3 w-72 border-r border-slate-200">Mã NV</th>
                                        <th class="py-2.5 px-3 border-r border-slate-200">Tên thành viên</th>
                                        <th class="py-2.5 px-3 w-48">Vai trò</th>
                                    </tr>
                                </thead>
                                <tbody id="phanCongTableBody" class="divide-y divide-slate-200">
                                    <tr>
                                        <td colspan="4" class="py-6 px-4 text-center text-xs text-slate-400 italic">
                                            Nhập số lượng thành viên để tạo bảng phân công.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Nút thao tác: Hủy/Thoát & Ban hành -->
            <div class="pt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div class="text-xs text-slate-500">
                    <i class="fa-solid fa-camera text-amber-600 mr-1"></i>
                    <span>Khi ban hành, hệ thống tự động chốt số liệu tồn kho sổ sách hiện tại vào biên bản kiểm kê (không làm thay đổi tồn kho thực tế).</span>
                </div>

                <div class="flex items-center gap-3">
                    <button type="button" onclick="handleCancelPlan()"
                        class="px-4 py-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold flex items-center gap-2 transition cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                        <span>Hủy / Thoát</span>
                    </button>

                    <button type="submit" id="btnPublishPlan" <?= !$canPublish ? 'disabled' : '' ?>
                        class="px-5 py-2.5 rounded-lg text-xs font-bold flex items-center gap-2 transition <?= $canPublish ? 'bg-amber-600 hover:bg-amber-700 text-white shadow-sm active:scale-95 cursor-pointer' : 'bg-slate-200 text-slate-400 cursor-not-allowed' ?>">
                        <i class="fa-solid fa-paper-plane"></i>
                        <span>Ban hành</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- ==================== MODAL XÁC NHẬN HỦY THAO TÁC (MỤC 9) ==================== -->
<div id="cancelPlanModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-md w-full overflow-hidden">
        <div class="p-6 text-center space-y-3">
            <div class="w-12 h-12 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center mx-auto text-xl">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <h3 class="text-base font-bold text-slate-900">Xác nhận hủy lập kế hoạch đợt kiểm kê?</h3>
            <p class="text-xs text-slate-600 leading-relaxed">
                Hệ thống sẽ hủy thao tác, không lưu đợt kiểm kê, không chốt tồn kho và không phân công thành viên.
            </p>
        </div>
        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
            <button type="button" onclick="closeCancelPlanModal()"
                class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer">
                Tiếp tục lập kế hoạch
            </button>
            <button type="button" onclick="confirmCancelPlanAction()"
                class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer">
                Đồng ý hủy
            </button>
        </div>
    </div>
</div>

<!-- Portal Dropdown cho Combobox Mã NV (tránh bị cắt bởi overflow) -->
<div id="nvComboboxDropdown" class="fixed z-[9999] hidden bg-white border border-slate-300 rounded-lg shadow-xl max-h-60 overflow-y-auto py-1 text-sm"></div>

<!-- ==================== JAVASCRIPT XỬ LÝ NGHIỆP VỤ UC 4.5 ==================== -->
<script>
const DANH_SACH_NV_KIEM_KE = <?= json_encode(array_values($danhSachThanhVienKK ?? []), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const TONG_NV_KIEM_KE = DANH_SACH_NV_KIEM_KE.length;

let phanCongRows = [];
let activeComboRowIndex = null;
let activeComboHighlightIndex = 0;
let activeComboOptions = [];
let phanCongTableVersion = 0;

function normalizeSearchStr(str) {
    return String(str || '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd')
        .trim();
}

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function formatNvDisplay(nv) {
    return `${nv.hoTen} _ (${nv.maNV})`;
}

function showSoLuongError(msg) {
    const input = document.getElementById('inputSoLuongThanhVien');
    const errEl = document.getElementById('soLuongThanhVienError');
    const errText = document.getElementById('soLuongThanhVienErrorText');
    if (input) {
        input.classList.add('border-rose-500', 'ring-2', 'ring-rose-200', 'bg-rose-50');
    }
    if (errEl && errText) {
        errText.textContent = msg;
        errEl.classList.remove('hidden');
    }
}

function hideSoLuongError() {
    const input = document.getElementById('inputSoLuongThanhVien');
    const errEl = document.getElementById('soLuongThanhVienError');
    if (input) {
        input.classList.remove('border-rose-500', 'ring-2', 'ring-rose-200', 'bg-rose-50');
    }
    if (errEl) {
        errEl.classList.add('hidden');
    }
}

function handleSoLuongChange() {
    closeNvCombobox();
    hidePlanError();
    const input = document.getElementById('inputSoLuongThanhVien');
    if (!input) return;

    const raw = input.value.trim();
    if (raw === '') {
        hideSoLuongError();
        phanCongRows = [];
        renderPhanCongTable();
        return;
    }

    if (!/^\d+$/.test(raw)) {
        showSoLuongError('Số lượng thành viên phải là số nguyên dương!');
        phanCongRows = [];
        renderPhanCongTable();
        return;
    }

    const sl = parseInt(raw, 10);
    if (sl < 1 || sl > TONG_NV_KIEM_KE) {
        showSoLuongError(`Số lượng thành viên phải >= 1 và không vượt quá tổng nhân viên kiểm kê (${TONG_NV_KIEM_KE})!`);
        phanCongRows = [];
        renderPhanCongTable();
        return;
    }

    hideSoLuongError();

    // Giữ lại các dòng đã nhập trước đó khi tăng/giảm số lượng
    if (phanCongRows.length < sl) {
        while (phanCongRows.length < sl) {
            phanCongRows.push({
                maNV: '',
                hoTen: '',
                vaiTroTrongNhom: phanCongRows.length === 0 ? 'Trưởng nhóm' : 'Thành viên',
                inputText: ''
            });
        }
    } else if (phanCongRows.length > sl) {
        phanCongRows = phanCongRows.slice(0, sl);
    }

    // Đảm bảo luôn có đúng 1 Trưởng nhóm ở dòng đầu tiên
    if (phanCongRows.length > 0 && !phanCongRows.some(r => r.vaiTroTrongNhom === 'Trưởng nhóm')) {
        phanCongRows[0].vaiTroTrongNhom = 'Trưởng nhóm';
    }

    renderPhanCongTable();
}

function renderPhanCongTable(highlightTop = false) {
    phanCongTableVersion++;
    const tbody = document.getElementById('phanCongTableBody');
    if (!tbody) return;

    if (!phanCongRows.length) {
        tbody.innerHTML = `
            <tr>
                <td colspan="4" class="py-6 px-4 text-center text-xs text-slate-400 italic">
                    Nhập số lượng thành viên để tạo bảng phân công.
                </td>
            </tr>
        `;
        return;
    }

    tbody.innerHTML = phanCongRows.map((row, idx) => {
        const isLeader = row.vaiTroTrongNhom === 'Trưởng nhóm';
        const rowBg = (highlightTop && idx === 0)
            ? 'bg-slate-100 transition-colors duration-500'
            : 'bg-white';
        const sttBadge = `<span class="text-slate-900 font-semibold text-xs">${idx + 1}</span>`;
        const tenHtml = row.hoTen
            ? `<span class="text-slate-900 font-medium">${escapeHtml(row.hoTen)}</span>`
            : `<span class="text-slate-400 italic text-xs">-- Tự động hiển thị theo Mã NV --</span>`;

        return `
            <tr data-row-idx="${idx}" class="${rowBg}">
                <td class="py-2.5 px-3 text-center border-r border-slate-200 align-middle">
                    ${sttBadge}
                </td>
                <td class="py-2 px-3 border-r border-slate-200 align-middle">
                    <div class="relative flex items-center">
                        <input type="text"
                            id="comboInput_${idx}"
                            data-row-idx="${idx}"
                            autocomplete="off"
                            value="${escapeHtml(row.inputText)}"
                            placeholder="Chọn hoặc nhập mã / tên NV..."
                            onfocus="openNvCombobox(${idx}, false)"
                            oninput="onNvComboInput(${idx}, this.value)"
                            onkeydown="onNvComboKeydown(event, ${idx})"
                            onblur="onNvComboBlur(${idx})"
                            class="w-full pl-3 pr-14 py-2 border border-slate-300 rounded-lg bg-white text-slate-900 text-xs font-mono font-semibold focus:outline-none focus:ring-2 focus:ring-slate-400">
                        ${row.inputText ? `
                            <button type="button"
                                tabindex="-1"
                                title="Xóa lựa chọn"
                                onmousedown="event.preventDefault(); clearNvRow(${idx});"
                                class="absolute right-7 text-slate-400 hover:text-rose-600 px-1 py-1 cursor-pointer">
                                <i class="fa-solid fa-xmark text-xs"></i>
                            </button>
                        ` : ''}
                        <button type="button"
                            tabindex="-1"
                            title="Mở danh sách nhân viên"
                            onmousedown="event.preventDefault(); toggleNvCombobox(${idx});"
                            class="absolute right-1.5 text-slate-400 hover:text-slate-700 px-1.5 py-1 cursor-pointer">
                            <i class="fa-solid fa-chevron-down text-[11px]"></i>
                        </button>
                    </div>
                </td>
                <td id="tenThanhVienCell_${idx}" class="py-2.5 px-3 border-r border-slate-200 align-middle">
                    ${tenHtml}
                </td>
                <td class="py-2 px-3 align-middle">
                    <select id="vaiTroSelect_${idx}"
                        onchange="handleRoleChange(${idx}, this.value)"
                        class="w-full px-2.5 py-2 border border-slate-300 rounded-lg bg-white text-slate-900 text-xs font-semibold focus:outline-none focus:ring-2 focus:ring-slate-400 cursor-pointer">
                        <option value="Trưởng nhóm" ${isLeader ? 'selected' : ''}>Trưởng nhóm</option>
                        <option value="Thành viên" ${!isLeader ? 'selected' : ''}>Thành viên</option>
                    </select>
                </td>
            </tr>
        `;
    }).join('');

    if (highlightTop) {
        setTimeout(() => {
            const firstTr = tbody.querySelector('tr[data-row-idx="0"]');
            if (firstTr) {
                firstTr.classList.remove('bg-slate-100');
                firstTr.classList.add('bg-white');
            }
        }, 700);
    }
}

function getSelectedMaNVsExcept(excludeIdx) {
    const set = new Set();
    phanCongRows.forEach((r, i) => {
        if (i !== excludeIdx && r.maNV) {
            set.add(r.maNV.toUpperCase());
        }
    });
    return set;
}

function getFilteredAvailableNv(rowIdx, filterQuery) {
    const usedByOthers = getSelectedMaNVsExcept(rowIdx);
    const q = normalizeSearchStr(filterQuery);
    return DANH_SACH_NV_KIEM_KE.filter(nv => {
        if (usedByOthers.has(nv.maNV.toUpperCase())) return false;
        if (!q) return true;
        const maNorm = normalizeSearchStr(nv.maNV);
        const tenNorm = normalizeSearchStr(nv.hoTen);
        const fullNorm = normalizeSearchStr(formatNvDisplay(nv));
        return maNorm.includes(q) || tenNorm.includes(q) || fullNorm.includes(q);
    });
}

function positionNvCombobox(rowIdx) {
    const input = document.getElementById(`comboInput_${rowIdx}`);
    const dropdown = document.getElementById('nvComboboxDropdown');
    if (!input || !dropdown) return;

    const rect = input.getBoundingClientRect();
    const dropWidth = Math.max(rect.width, 280);
    const spaceBelow = window.innerHeight - rect.bottom;
    const estHeight = Math.min(240, dropdown.scrollHeight || 200);

    dropdown.style.width = `${dropWidth}px`;
    dropdown.style.left = `${Math.max(8, Math.min(rect.left, window.innerWidth - dropWidth - 8))}px`;

    if (spaceBelow < estHeight + 12 && rect.top > estHeight + 12) {
        dropdown.style.top = `${rect.top - estHeight - 4}px`;
    } else {
        dropdown.style.top = `${rect.bottom + 4}px`;
    }
}

function renderNvComboboxDropdown(rowIdx, filterQuery) {
    const dropdown = document.getElementById('nvComboboxDropdown');
    if (!dropdown) return;

    const usedByOthers = getSelectedMaNVsExcept(rowIdx);
    const options = getFilteredAvailableNv(rowIdx, filterQuery);
    activeComboOptions = options;
    if (activeComboHighlightIndex >= options.length) {
        activeComboHighlightIndex = 0;
    }

    const q = normalizeSearchStr(filterQuery);
    const duplicateMatch = q
        ? DANH_SACH_NV_KIEM_KE.find(nv =>
            usedByOthers.has(nv.maNV.toUpperCase()) &&
            (normalizeSearchStr(nv.maNV) === q || normalizeSearchStr(nv.hoTen).includes(q))
        )
        : null;

    if (!options.length) {
        if (duplicateMatch) {
            dropdown.innerHTML = `
                <div class="px-3 py-2.5 text-xs text-rose-600 font-medium flex items-center gap-1.5">
                    <i class="fa-solid fa-ban"></i>
                    <span>${escapeHtml(formatNvDisplay(duplicateMatch))} đã được chọn ở dòng khác!</span>
                </div>
            `;
        } else {
            dropdown.innerHTML = `
                <div class="px-3 py-2.5 text-xs text-slate-400 italic">
                    Không tìm thấy nhân viên kiểm kê khả dụng phù hợp.
                </div>
            `;
        }
    } else {
        const currentMaNV = (phanCongRows[rowIdx]?.maNV || '').toUpperCase();
        dropdown.innerHTML = options.map((nv, optIdx) => {
            const isSelected = nv.maNV.toUpperCase() === currentMaNV;
            const isHighlighted = optIdx === activeComboHighlightIndex;
            const cls = isHighlighted
                ? 'bg-amber-50 text-amber-900'
                : (isSelected ? 'bg-slate-50 text-slate-900' : 'text-slate-700 hover:bg-amber-50/70');
            return `
                <div onmousedown="event.preventDefault(); selectNvForRow(${rowIdx}, '${escapeHtml(nv.maNV)}');"
                    onmouseenter="activeComboHighlightIndex = ${optIdx};"
                    class="px-3 py-2 cursor-pointer flex items-center justify-between gap-2 text-xs ${cls}">
                    <span class="font-medium">${escapeHtml(formatNvDisplay(nv))}</span>
                    ${isSelected ? '<i class="fa-solid fa-check text-amber-600 text-[11px]"></i>' : ''}
                </div>
            `;
        }).join('');
    }

    dropdown.classList.remove('hidden');
    positionNvCombobox(rowIdx);
}

function openNvCombobox(rowIdx, useCurrentTextAsFilter = false) {
    activeComboRowIndex = rowIdx;
    activeComboHighlightIndex = 0;
    const input = document.getElementById(`comboInput_${rowIdx}`);
    if (input) clearFieldError(input);
    const filterText = useCurrentTextAsFilter ? (phanCongRows[rowIdx]?.inputText || '') : '';
    renderNvComboboxDropdown(rowIdx, filterText);
}

function toggleNvCombobox(rowIdx) {
    const dropdown = document.getElementById('nvComboboxDropdown');
    const isOpenForSame = activeComboRowIndex === rowIdx && dropdown && !dropdown.classList.contains('hidden');
    if (isOpenForSame) {
        closeNvCombobox();
    } else {
        const input = document.getElementById(`comboInput_${rowIdx}`);
        if (input) input.focus();
        openNvCombobox(rowIdx, false);
    }
}

function closeNvCombobox() {
    const dropdown = document.getElementById('nvComboboxDropdown');
    if (dropdown) dropdown.classList.add('hidden');
    activeComboRowIndex = null;
    activeComboOptions = [];
}

function updateTenThanhVienCell(rowIdx) {
    const cell = document.getElementById(`tenThanhVienCell_${rowIdx}`);
    const row = phanCongRows[rowIdx];
    if (!cell || !row) return;
    cell.innerHTML = row.hoTen
        ? `<span class="text-slate-900 font-medium">${escapeHtml(row.hoTen)}</span>`
        : `<span class="text-slate-400 italic text-xs">-- Tự động hiển thị theo Mã NV --</span>`;
}

function onNvComboInput(rowIdx, val) {
    const row = phanCongRows[rowIdx];
    if (!row) return;

    row.inputText = val;
    const trimmedUpper = val.trim().toUpperCase();
    const usedByOthers = getSelectedMaNVsExcept(rowIdx);

    // Nếu người dùng gõ chính xác Mã NV khả dụng -> cập nhật Tên thành viên ngay lập tức
    const exactMatch = DANH_SACH_NV_KIEM_KE.find(nv => nv.maNV.toUpperCase() === trimmedUpper);
    if (exactMatch && !usedByOthers.has(exactMatch.maNV.toUpperCase())) {
        row.maNV = exactMatch.maNV;
        row.hoTen = exactMatch.hoTen;
    } else {
        row.maNV = '';
        row.hoTen = '';
    }
    updateTenThanhVienCell(rowIdx);

    activeComboRowIndex = rowIdx;
    activeComboHighlightIndex = 0;
    renderNvComboboxDropdown(rowIdx, val);
}

function selectNvForRow(rowIdx, maNV) {
    const row = phanCongRows[rowIdx];
    if (!row) return;

    const usedByOthers = getSelectedMaNVsExcept(rowIdx);
    if (usedByOthers.has(String(maNV).toUpperCase())) {
        if (typeof showToast === 'function') {
            showToast(`Nhân viên ${maNV} đã được chọn ở dòng khác!`, 'error');
        }
        return;
    }

    const nv = DANH_SACH_NV_KIEM_KE.find(item => item.maNV.toUpperCase() === String(maNV).toUpperCase());
    if (!nv) return;

    row.maNV = nv.maNV;
    row.hoTen = nv.hoTen;
    row.inputText = nv.maNV;

    closeNvCombobox();
    renderPhanCongTable();
}

function clearNvRow(rowIdx) {
    const row = phanCongRows[rowIdx];
    if (!row) return;
    row.maNV = '';
    row.hoTen = '';
    row.inputText = '';
    closeNvCombobox();
    renderPhanCongTable();
    const input = document.getElementById(`comboInput_${rowIdx}`);
    if (input) input.focus();
}

function onNvComboKeydown(event, rowIdx) {
    if (event.key === 'ArrowDown') {
        event.preventDefault();
        if (activeComboRowIndex !== rowIdx) {
            openNvCombobox(rowIdx, true);
            return;
        }
        if (activeComboOptions.length > 0) {
            activeComboHighlightIndex = (activeComboHighlightIndex + 1) % activeComboOptions.length;
            renderNvComboboxDropdown(rowIdx, phanCongRows[rowIdx]?.inputText || '');
        }
    } else if (event.key === 'ArrowUp') {
        event.preventDefault();
        if (activeComboOptions.length > 0) {
            activeComboHighlightIndex = (activeComboHighlightIndex - 1 + activeComboOptions.length) % activeComboOptions.length;
            renderNvComboboxDropdown(rowIdx, phanCongRows[rowIdx]?.inputText || '');
        }
    } else if (event.key === 'Enter') {
        event.preventDefault();
        if (activeComboRowIndex === rowIdx && activeComboOptions.length > 0) {
            const chosen = activeComboOptions[activeComboHighlightIndex] || activeComboOptions[0];
            if (chosen) {
                selectNvForRow(rowIdx, chosen.maNV);
            }
        } else {
            validateManualComboEntry(rowIdx);
        }
    } else if (event.key === 'Escape') {
        closeNvCombobox();
    }
}

function validateManualComboEntry(rowIdx) {
    const row = phanCongRows[rowIdx];
    if (!row) return;

    const input = document.getElementById(`comboInput_${rowIdx}`);
    const raw = (row.inputText || '').trim();
    if (raw === '') {
        row.maNV = '';
        row.hoTen = '';
        row.inputText = '';
        updateTenThanhVienCell(rowIdx);
        return;
    }

    const normRaw = normalizeSearchStr(raw);
    const usedByOthers = getSelectedMaNVsExcept(rowIdx);

    const matched = DANH_SACH_NV_KIEM_KE.find(nv =>
        normalizeSearchStr(nv.maNV) === normRaw ||
        normalizeSearchStr(nv.hoTen) === normRaw ||
        normalizeSearchStr(formatNvDisplay(nv)) === normRaw
    );

    if (matched) {
        if (usedByOthers.has(matched.maNV.toUpperCase())) {
            row.maNV = '';
            row.hoTen = '';
            row.inputText = '';
            if (input) input.value = '';
            updateTenThanhVienCell(rowIdx);
            if (typeof showToast === 'function') {
                showToast(`Nhân viên ${formatNvDisplay(matched)} đã được chọn ở dòng khác!`, 'error');
            }
            return;
        }
        row.maNV = matched.maNV;
        row.hoTen = matched.hoTen;
        row.inputText = matched.maNV;
        if (input) {
            input.value = matched.maNV;
            clearFieldError(input);
        }
        updateTenThanhVienCell(rowIdx);
        return;
    }

    // Không khớp nhân viên hợp lệ
    row.maNV = '';
    row.hoTen = '';
    updateTenThanhVienCell(rowIdx);
    if (input) {
        input.classList.add('border-rose-500', 'ring-2', 'ring-rose-200', 'bg-rose-50');
    }
}

function onNvComboBlur(rowIdx) {
    const verAtBlur = phanCongTableVersion;
    setTimeout(() => {
        if (verAtBlur !== phanCongTableVersion) return;
        if (activeComboRowIndex === rowIdx) {
            closeNvCombobox();
        }
        validateManualComboEntry(rowIdx);
    }, 120);
}

function handleRoleChange(rowIdx, newRole) {
    const row = phanCongRows[rowIdx];
    if (!row) return;

    closeNvCombobox();

    if (newRole === 'Trưởng nhóm') {
        // Chỉ 1 Trưởng nhóm trong bảng; chọn Trưởng nhóm sẽ đẩy dòng đó lên đầu bảng
        phanCongRows.forEach(r => {
            r.vaiTroTrongNhom = 'Thành viên';
        });
        row.vaiTroTrongNhom = 'Trưởng nhóm';
        if (rowIdx > 0) {
            const [promoted] = phanCongRows.splice(rowIdx, 1);
            phanCongRows.unshift(promoted);
        }
        renderPhanCongTable(true);
        return;
    }

    // Nếu người dùng đổi dòng Trưởng nhóm duy nhất thành Thành viên -> giữ nguyên và thông báo
    const hasOtherLeader = phanCongRows.some((r, i) => i !== rowIdx && r.vaiTroTrongNhom === 'Trưởng nhóm');
    if (!hasOtherLeader) {
        row.vaiTroTrongNhom = 'Trưởng nhóm';
        renderPhanCongTable();
        if (typeof showToast === 'function') {
            showToast('Bảng phân công phải có đúng 1 Trưởng nhóm. Để đổi Trưởng nhóm, hãy chọn "Trưởng nhóm" ở thành viên khác.', 'warning');
        }
        return;
    }

    row.vaiTroTrongNhom = 'Thành viên';
    renderPhanCongTable();
}

window.addEventListener('scroll', () => {
    if (activeComboRowIndex !== null) {
        positionNvCombobox(activeComboRowIndex);
    }
}, true);

window.addEventListener('resize', () => {
    if (activeComboRowIndex !== null) {
        positionNvCombobox(activeComboRowIndex);
    }
});

document.addEventListener('click', (e) => {
    const dropdown = document.getElementById('nvComboboxDropdown');
    if (!dropdown || dropdown.classList.contains('hidden')) return;
    if (dropdown.contains(e.target)) return;
    if (e.target && e.target.id && e.target.id.startsWith('comboInput_')) return;
    closeNvCombobox();
});

function clearFieldError(el) {
    if (el) el.classList.remove('border-rose-500', 'ring-2', 'ring-rose-200', 'bg-rose-50');
}

function markFieldError(el) {
    if (el) {
        el.classList.add('border-rose-500', 'ring-2', 'ring-rose-200', 'bg-rose-50');
        el.focus();
    }
}

function showPlanError(title, message) {
    const box = document.getElementById('planErrorBox');
    const titleEl = document.getElementById('planErrorTitle');
    const msgEl = document.getElementById('planErrorMsg');
    if (box && titleEl && msgEl) {
        titleEl.textContent = title || 'Dữ liệu không hợp lệ';
        msgEl.textContent = message || '';
        box.classList.remove('hidden');
        box.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    if (typeof showToast === 'function') {
        showToast(message, 'error');
    }
}

function hidePlanError() {
    const box = document.getElementById('planErrorBox');
    if (box) box.classList.add('hidden');
}

// Lọc danh sách kho theo phạm vi loại kho (Kho nguyên liệu / Kho thành phẩm)
function filterWarehouseOptions() {
    const phamVi = document.getElementById('selectPhamViLoai')?.value || '';
    const selectKho = document.getElementById('selectMaKho');
    if (!selectKho) return;

    let currentValid = false;
    Array.from(selectKho.options).forEach(opt => {
        if (!opt.value) {
            opt.hidden = false;
            return;
        }
        const loaiKho = opt.dataset.loaikho || '';
        const match = (!phamVi || loaiKho === phamVi);
        opt.hidden = !match;
        if (match && opt.selected) {
            currentValid = true;
        }
    });

    if (!currentValid) {
        selectKho.value = '';
    }
    refreshSuggestedCode();
    updateAutoTenDotKiemKe();
}

let lastAutoTenDot = '';

// Tự động tạo tên đợt kiểm kê theo format: "Kiểm kê định kỳ <Tên kho> (<Tháng>/<Năm>)"
function buildAutoTenDotKiemKe(tenKho, ngayBatDau) {
    const khoClean = String(tenKho || '').trim();
    const ngayClean = String(ngayBatDau || '').trim();
    if (!khoClean) return '';

    const match = ngayClean.match(/^(\d{4})-(\d{2})-\d{2}$/);
    if (!match) return '';

    const year = match[1];
    const month = match[2];
    return `Kiểm kê định kỳ ${khoClean} (${month}/${year})`;
}

function updateAutoTenDotKiemKe() {
    const tenInput = document.getElementById('inputTenDot');
    const selectKho = document.getElementById('selectMaKho');
    const bdInput = document.getElementById('inputNgayBatDau');
    if (!tenInput || !selectKho || !bdInput) return;

    const selectedOpt = selectKho.options[selectKho.selectedIndex];
    const tenKho = (selectKho.value && selectedOpt) ? (selectedOpt.dataset.tenkho || '') : '';
    const autoName = buildAutoTenDotKiemKe(tenKho, bdInput.value);

    if (autoName) {
        tenInput.value = autoName;
        lastAutoTenDot = autoName;
        clearFieldError(tenInput);
    } else if (tenInput.value === lastAutoTenDot) {
        tenInput.value = '';
        lastAutoTenDot = '';
    }
}

document.addEventListener('DOMContentLoaded', () => {
    updateAutoTenDotKiemKe();
    handleSoLuongChange();
});

// Gọi API gợi ý mã đợt kiểm kê tự động theo quy tắc KK_YYYY_Qx / KK_YYYYMM
function refreshSuggestedCode() {
    const quyTac = document.getElementById('selectQuyTacMa')?.value || 'THANG';
    const maKho = document.getElementById('selectMaKho')?.value || '';
    const ngayBD = document.getElementById('inputNgayBatDau')?.value || '';

    const url = 'index.php?page=vDotKiemKe&action=generateCode'
        + '&quyTac=' + encodeURIComponent(quyTac)
        + '&maKho=' + encodeURIComponent(maKho)
        + '&ngayBatDau=' + encodeURIComponent(ngayBD);

    fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
        .then(res => res.json())
        .then(data => {
            if (data.success && data.maDotKiemKe) {
                const maInput = document.getElementById('inputMaDot');
                if (maInput) maInput.value = data.maDotKiemKe;
            }
        })
        .catch(() => {});
}

// Hủy thao tác (Mục 9)
function handleCancelPlan() {
    const modal = document.getElementById('cancelPlanModal');
    if (modal) modal.classList.remove('hidden');
}

function closeCancelPlanModal() {
    const modal = document.getElementById('cancelPlanModal');
    if (modal) modal.classList.add('hidden');
}

function confirmCancelPlanAction() {
    closeCancelPlanModal();
    hidePlanError();
    hideSoLuongError();
    closeNvCombobox();
    const form = document.getElementById('formBanHanhDotKiemKe');
    if (form) form.reset();
    lastAutoTenDot = '';
    phanCongRows = [];
    handleSoLuongChange();
    filterWarehouseOptions();
    if (typeof showToast === 'function') {
        showToast('Đã hủy thao tác ban hành kế hoạch kiểm kê.', 'info');
    }
}

// Gửi ban hành kế hoạch đợt kiểm kê (Mục 6, 7 & 8)
async function submitPublishPlan() {
    hidePlanError();
    closeNvCombobox();

    const tenInput = document.getElementById('inputTenDot');
    const maInput = document.getElementById('inputMaDot');
    const khoSelect = document.getElementById('selectMaKho');
    const bdInput = document.getElementById('inputNgayBatDau');
    const ktInput = document.getElementById('inputNgayKetThuc');
    const slInput = document.getElementById('inputSoLuongThanhVien');

    if (!tenInput.value.trim()) {
        markFieldError(tenInput);
        showPlanError('Thiếu thông tin bắt buộc', 'Tên đợt kiểm kê không được để trống!');
        return;
    }
    if (!maInput.value.trim()) {
        markFieldError(maInput);
        showPlanError('Thiếu thông tin bắt buộc', 'Mã đợt kiểm kê không được để trống!');
        return;
    }
    if (!khoSelect.value.trim()) {
        markFieldError(khoSelect);
        showPlanError('Chưa chọn phạm vi kho', 'Vui lòng chọn kho thực hiện kiểm kê!');
        return;
    }
    if (!bdInput.value.trim()) {
        markFieldError(bdInput);
        showPlanError('Thiếu ngày bắt đầu', 'Vui lòng chọn ngày bắt đầu kiểm kê!');
        return;
    }
    if (ktInput.value.trim() && ktInput.value.trim() < bdInput.value.trim()) {
        markFieldError(ktInput);
        showPlanError('Thời gian không hợp lệ', 'Ngày kết thúc không được nhỏ hơn ngày bắt đầu!');
        return;
    }

    const slRaw = (slInput?.value || '').trim();
    const slVal = parseInt(slRaw, 10);
    if (!/^\d+$/.test(slRaw) || slVal < 1 || slVal > TONG_NV_KIEM_KE) {
        showSoLuongError(`Số lượng thành viên phải >= 1 và không vượt quá tổng nhân viên kiểm kê (${TONG_NV_KIEM_KE})!`);
        markFieldError(slInput);
        showPlanError('Số lượng thành viên không hợp lệ', `Vui lòng nhập số lượng thành viên từ 1 đến ${TONG_NV_KIEM_KE}!`);
        return;
    }

    if (phanCongRows.length !== slVal) {
        showPlanError('Dữ liệu phân công không đồng bộ', 'Số dòng bảng phân công không khớp với số lượng thành viên đã nhập!');
        return;
    }

    const seenMaNV = new Set();
    let leaderCount = 0;
    for (let i = 0; i < phanCongRows.length; i++) {
        const row = phanCongRows[i];
        const rowInput = document.getElementById(`comboInput_${i}`);
        if (!row.maNV) {
            markFieldError(rowInput);
            showPlanError('Thiếu thành viên kiểm kê', `Dòng ${i + 1}: Vui lòng chọn mã nhân viên kiểm kê hợp lệ!`);
            return;
        }
        const key = row.maNV.toUpperCase();
        if (seenMaNV.has(key)) {
            markFieldError(rowInput);
            showPlanError('Trùng thành viên phân công', `Dòng ${i + 1}: Nhân viên ${row.maNV} bị trùng lặp trong bảng phân công!`);
            return;
        }
        seenMaNV.add(key);
        if (row.vaiTroTrongNhom === 'Trưởng nhóm') {
            leaderCount++;
        }
    }

    if (leaderCount !== 1) {
        showPlanError('Vai trò nhóm không hợp lệ', 'Bảng phân công phải có đúng 1 thành viên giữ vai trò Trưởng nhóm!');
        return;
    }

    const okConfirm = await wmsConfirm(
        'Bạn có chắc chắn muốn ban hành kế hoạch đợt kiểm kê này không? Hệ thống sẽ chốt số liệu sổ sách hiện tại và gửi phân công tới nhóm kiểm kê.',
        'Xác nhận ban hành đợt kiểm kê',
        { okText: 'Xác nhận ban hành', variant: 'amber' }
    );
    if (!okConfirm) return;

    const btn = document.getElementById('btnPublishPlan');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Đang ban hành & chốt sổ sách...</span>';
    }

    const payloadPhanCong = phanCongRows.map(r => ({
        maNV: r.maNV,
        vaiTroTrongNhom: r.vaiTroTrongNhom
    }));

    const formData = new FormData(document.getElementById('formBanHanhDotKiemKe'));
    formData.set('soLuongThanhVien', String(slVal));
    formData.append('phanCong', JSON.stringify(payloadPhanCong));
    formData.append('action', 'publish');
    formData.append('csrf_token', window.csrfToken || '');

    fetch('index.php?page=vDotKiemKe&action=publish', {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-Token': window.csrfToken || ''
        }
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            if (typeof showToast === 'function') {
                showToast(data.message || 'Ban hành kế hoạch đợt kiểm kê thành công!', 'success');
            }
            setTimeout(() => {
                window.location.href = 'index.php?page=vDotKiemKe';
            }, 1200);
        } else {
            if (data.field === 'tenDotKiemKe') markFieldError(tenInput);
            if (data.field === 'maDotKiemKe') markFieldError(maInput);
            if (data.field === 'maKho') markFieldError(khoSelect);
            if (data.field === 'ngayBatDau') markFieldError(bdInput);
            if (data.field === 'ngayKetThuc') markFieldError(ktInput);
            if (data.field === 'soLuongThanhVien') {
                showSoLuongError(data.message || 'Số lượng thành viên không hợp lệ!');
                markFieldError(slInput);
            }

            showPlanError('Không thể ban hành kế hoạch', data.message || 'Đã xảy ra lỗi khi ban hành kế hoạch!');
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i><span>Ban hành</span>';
            }
        }
    })
    .catch(err => {
        showPlanError('Lỗi kết nối hệ thống', 'Không thể ban hành kế hoạch đợt kiểm kê do lỗi hệ thống.');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i><span>Ban hành</span>';
        }
    });
}
</script>
