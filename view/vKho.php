<?php
/**
 * =========================================================================
 * VIEW: vKho.php
 * Chức năng: Quản lý danh sách kho
 * Use Case: UC 5.1 - Quản lý danh sách kho
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 5 (thi gk/DacTa_Module5.docx)
 * Kiến trúc: Chuẩn BiscuitWMS MVC Layout
 * =========================================================================
 */
$danhSachKho = isset($danhSachKho) && is_array($danhSachKho) ? $danhSachKho : [];
$csrfToken = $_SESSION['csrf_token'] ?? '';

$isDisabledStatus = function ($status) {
    $s = mb_strtolower(trim((string)$status), 'UTF-8');
    $norm = preg_replace('/\s+/u', ' ', $s);
    if ($norm === '') {
        return false;
    }
    if (in_array($norm, ['vô hiệu hóa', 'vo hieu hoa', 'bảo trì', 'bao tri', 'ngừng hoạt động', 'ngung hoat dong', 'không hoạt động', 'khong hoat dong'], true)) {
        return true;
    }
    if (mb_strpos($norm, 'vô hiệu') !== false || mb_strpos($norm, 'bảo trì') !== false || mb_strpos($norm, 'ngừng hoạt động') !== false) {
        return true;
    }
    return false;
};

$tongKho = count($danhSachKho);
$khoHoatDong = 0;
$khoVoHieuHoa = 0;
$tongSucChuaToiDa = 0;
$tongSucChuaHienTai = 0;

foreach ($danhSachKho as $k) {
    $tt = trim((string)($k['trangThai'] ?? 'Hoạt động'));
    if ($isDisabledStatus($tt)) {
        $khoVoHieuHoa++;
    } else {
        $khoHoatDong++;
    }
    $tongSucChuaToiDa += (float)($k['sucChuaToiDa'] ?? 0);
    $tongSucChuaHienTai += (float)($k['sucChuaHienTai'] ?? 0);
}
?>

<div class="max-w-7xl mx-auto space-y-5 pb-6">
    <!-- Tiêu đề & nút Thêm kho -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <span class="w-10 h-10 rounded-xl bg-amber-600 text-white flex items-center justify-center text-base shadow-sm">
                <i class="fa-solid fa-warehouse"></i>
            </span>
            <div>
                <h1 class="text-xl font-bold text-slate-900">Quản lý danh sách kho</h1>
                <p class="text-sm text-slate-500 mt-0.5">Thiết lập thông tin kho lưu trữ, sức chứa và trạng thái vận hành trên hệ thống</p>
            </div>
        </div>

        <button type="button" id="btnOpenAddKho" class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold flex items-center gap-2 cursor-pointer transition-all shadow-sm">
            <i class="fa-solid fa-plus"></i>
            <span>Thêm kho</span>
        </button>
    </div>

    <!-- 4 thẻ thống kê tổng quan -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 flex items-center justify-between">
                <span>Tổng số kho</span>
                <i class="fa-solid fa-boxes-stacked text-amber-600 text-sm"></i>
            </div>
            <div class="mt-2 text-2xl font-bold text-slate-900"><?= number_format($tongKho) ?></div>
            <div class="mt-1 text-[11px] text-slate-500">
                <span class="text-emerald-600 font-semibold"><?= $khoHoatDong ?> hoạt động</span> •
                <span class="text-slate-500 font-medium"><?= $khoVoHieuHoa ?> vô hiệu hóa</span>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 flex items-center justify-between">
                <span>Kho đang hoạt động</span>
                <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
            </div>
            <div class="mt-2 text-2xl font-bold text-emerald-700"><?= number_format($khoHoatDong) ?></div>
            <div class="mt-1 text-[11px] text-slate-500">Sẵn sàng tiếp nhận & lưu trữ</div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 flex items-center justify-between">
                <span>Tổng sức chứa tối đa</span>
                <i class="fa-solid fa-gauge-high text-amber-600 text-sm"></i>
            </div>
            <div class="mt-2 text-2xl font-bold text-slate-900"><?= number_format($tongSucChuaToiDa) ?></div>
            <div class="mt-1 text-[11px] text-slate-500">Đơn vị sức chứa hệ thống</div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 flex items-center justify-between">
                <span>Đang lưu trữ thực tế</span>
                <i class="fa-solid fa-chart-pie text-blue-600 text-sm"></i>
            </div>
            <div class="mt-2 text-2xl font-bold text-blue-700"><?= number_format($tongSucChuaHienTai) ?></div>
            <div class="mt-1 text-[11px] text-slate-500">
                <?php $tyLe = $tongSucChuaToiDa > 0 ? round(($tongSucChuaHienTai / $tongSucChuaToiDa) * 100, 1) : 0; ?>
                Tỷ lệ sử dụng: <strong class="text-slate-700"><?= $tyLe ?>%</strong>
            </div>
        </div>
    </div>

    <!-- Bảng danh sách kho -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 flex flex-col md:flex-row items-start md:items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-list-check text-amber-600 text-base"></i>
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-tight">DANH SÁCH KHO TRONG HỆ THỐNG</h2>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 w-full md:w-auto">
                <select id="filterLoaiKho" class="text-xs bg-slate-50 border border-slate-300 rounded-lg px-2.5 py-1.5 text-slate-700 font-medium focus:outline-none focus:ring-1 focus:ring-amber-500">
                    <option value="ALL">Tất cả loại kho</option>
                </select>

                <select id="filterTrangThaiKho" class="text-xs bg-slate-50 border border-slate-300 rounded-lg px-2.5 py-1.5 text-slate-700 font-medium focus:outline-none focus:ring-1 focus:ring-amber-500">
                    <option value="ALL">Tất cả trạng thái</option>
                    <option value="ACTIVE">Hoạt động</option>
                    <option value="DISABLED">Vô hiệu hóa</option>
                </select>

                <div class="relative flex-1 md:w-64">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" id="searchKhoInput" placeholder="Tìm mã kho, tên kho, địa chỉ..."
                        class="w-full pl-8 pr-3 py-1.5 text-xs bg-slate-50 border border-slate-300 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-amber-500">
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse erp-table">
                <thead>
                    <tr class="bg-slate-50 text-slate-700 text-[11px] uppercase font-semibold border-b border-slate-200">
                        <th class="py-3 px-4">Mã kho</th>
                        <th class="py-3 px-3">Tên kho</th>
                        <th class="py-3 px-3">Loại kho</th>
                        <th class="py-3 px-3">Điều kiện bảo quản</th>
                        <th class="py-3 px-3">Địa chỉ</th>
                        <th class="py-3 px-3 text-right">Sức chứa tối đa</th>
                        <th class="py-3 px-3 text-right">Đang chứa</th>
                        <th class="py-3 px-3 text-center">Trạng thái</th>
                        <th class="py-3 px-4 text-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs" id="khoTableBody"></tbody>
            </table>
        </div>

        <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-xs text-slate-500" id="khoFooterBar">
            <span id="khoSummaryCount">Hiển thị <?= count($danhSachKho) ?> kho</span>
            <div id="khoPaginationContainer"></div>
        </div>
    </div>
</div>

<!-- Modal Thêm / Cập nhật thông tin kho -->
<div id="khoFormModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-[1px] p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xl max-w-lg w-full overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i id="khoFormIcon" class="fa-solid fa-warehouse text-base"></i>
                </span>
                <div>
                    <h3 id="khoFormTitle" class="text-sm font-bold text-slate-900">Thêm kho mới</h3>
                    <p id="khoFormSubtitle" class="text-[11px] text-slate-500">Trạng thái mặc định khi tạo mới là Hoạt động và sức chứa hiện tại = 0</p>
                </div>
            </div>
            <button type="button" id="btnCloseKhoFormModal" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <form id="khoForm" class="p-5 space-y-4 text-xs">
            <input type="hidden" id="khoFormMode" value="add">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="inputMaKho" class="block font-semibold text-slate-700 mb-1">
                        Mã kho <span class="text-rose-600">*</span>
                    </label>
                    <input type="text" id="inputMaKho" name="maKho" required placeholder="VD: KHO_NVL_03"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500 uppercase">
                </div>

                <div>
                    <label for="inputLoaiKho" class="block font-semibold text-slate-700 mb-1">
                        Loại kho <span class="text-rose-600">*</span>
                    </label>
                    <input type="text" id="inputLoaiKho" name="loaiKho" list="loaiKhoSuggestions" required placeholder="VD: Kho nguyên liệu / Kho thành phẩm"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 bg-white text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500">
                    <datalist id="loaiKhoSuggestions"></datalist>
                </div>
            </div>

            <div>
                <label for="inputTenKho" class="block font-semibold text-slate-700 mb-1">
                    Tên kho <span class="text-rose-600">*</span>
                </label>
                <input type="text" id="inputTenKho" name="tenKho" required placeholder="VD: Kho Nguyên Liệu Khô 2"
                    class="w-full px-3 py-2 rounded-lg border border-slate-300 text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="inputDieuKienBaoQuan" class="block font-semibold text-slate-700 mb-1">
                        Điều kiện bảo quản
                    </label>
                    <input type="text" id="inputDieuKienBaoQuan" name="dieuKienBaoQuan" placeholder="VD: Khô ráo, thoáng mát, 20-25°C"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>

                <div>
                    <label for="inputSucChuaToiDa" class="block font-semibold text-slate-700 mb-1">
                        Sức chứa tối đa (&gt; 0) <span class="text-rose-600">*</span>
                    </label>
                    <input type="number" id="inputSucChuaToiDa" name="sucChuaToiDa" step="any" min="0.01" required placeholder="VD: 5000"
                        class="w-full px-3 py-2 rounded-lg border border-slate-300 text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500">
                </div>
            </div>

            <div>
                <label for="inputDiaChi" class="block font-semibold text-slate-700 mb-1">
                    Địa chỉ kho
                </label>
                <input type="text" id="inputDiaChi" name="diaChi" placeholder="VD: Khu B, Nhà máy Bánh Quy BiscuítWMS"
                    class="w-full px-3 py-2 rounded-lg border border-slate-300 text-slate-800 focus:outline-none focus:ring-2 focus:ring-amber-500">
            </div>

            <div id="khoFormError" class="hidden rounded-lg bg-rose-50 border border-rose-200 px-3 py-2 text-xs font-medium text-rose-700"></div>

            <div class="pt-2 flex items-center justify-end gap-2.5 border-t border-slate-100">
                <button type="button" id="btnCancelKhoForm" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-semibold cursor-pointer transition-colors">
                    Hủy
                </button>
                <button type="submit" id="btnSubmitKhoForm" class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white font-semibold flex items-center gap-1.5 cursor-pointer transition-colors shadow-sm">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span id="btnSubmitKhoFormText">Lưu kho</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal xác nhận vô hiệu hóa kho -->
<div id="disableKhoModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-[1px] p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xl max-w-md w-full overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                    <i class="fa-solid fa-ban text-base"></i>
                </span>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Xác nhận vô hiệu hóa kho</h3>
                    <p class="text-[11px] text-slate-500">Kho: <span id="disableKhoMaTen" class="font-semibold text-slate-700"></span></p>
                </div>
            </div>
            <button type="button" id="btnCloseDisableKhoModal" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <div class="p-5 space-y-2.5 text-xs text-slate-600 leading-relaxed">
            <p class="font-medium text-slate-800">Bạn có chắc chắn muốn vô hiệu hóa kho này?</p>
            <p>
                Hệ thống sẽ kiểm tra tổng tồn kho bằng 0 và không có phiếu/đợt mở liên quan trước khi chuyển trạng thái sang
                <strong class="text-rose-700">Vô hiệu hóa</strong>. Dữ liệu lịch sử vẫn được bảo toàn.
            </p>
        </div>

        <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
            <button type="button" id="btnCancelDisableKho" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer transition-colors">
                Hủy
            </button>
            <button type="button" id="btnConfirmDisableKho" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold flex items-center gap-1.5 cursor-pointer transition-colors shadow-sm">
                <i class="fa-solid fa-check"></i>
                <span>Xác nhận</span>
            </button>
        </div>
    </div>
</div>

<script>
var rawKhoList = <?= json_encode($danhSachKho, JSON_UNESCAPED_UNICODE) ?>;
var csrfToken = <?= json_encode($csrfToken, JSON_UNESCAPED_UNICODE) ?>;

var khoPage = 1;
var khoPageSize = 8;
var targetDisableMaKho = '';

function notifyKho(msg, type) {
    if (typeof showToast === 'function') {
        showToast(msg, type || 'info');
        return;
    }

    var box = document.getElementById('khoToastBox');
    if (!box) {
        box = document.createElement('div');
        box.id = 'khoToastBox';
        box.className = 'fixed bottom-5 right-5 z-[60] max-w-sm rounded-xl px-4 py-3 text-xs font-semibold shadow-lg border';
        document.body.appendChild(box);
    }

    if (type === 'success') {
        box.className = 'fixed bottom-5 right-5 z-[60] max-w-sm rounded-xl px-4 py-3 text-xs font-semibold shadow-lg border bg-emerald-600 text-white border-emerald-700';
    } else if (type === 'error') {
        box.className = 'fixed bottom-5 right-5 z-[60] max-w-sm rounded-xl px-4 py-3 text-xs font-semibold shadow-lg border bg-rose-600 text-white border-rose-700';
    } else {
        box.className = 'fixed bottom-5 right-5 z-[60] max-w-sm rounded-xl px-4 py-3 text-xs font-semibold shadow-lg border bg-slate-800 text-white border-slate-900';
    }

    box.textContent = msg;
    box.style.display = 'block';
    clearTimeout(window.__khoToastTimer);
    window.__khoToastTimer = setTimeout(function() {
        box.style.display = 'none';
    }, 3200);
}

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function normalizeText(str) {
    return String(str || '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/\s+/g, ' ')
        .trim();
}

function isKhoDisabled(trangThai) {
    var norm = normalizeText(trangThai);
    if (!norm) return false;
    if (
        norm === 'vo hieu hoa' ||
        norm === 'bao tri' ||
        norm === 'ngung hoat dong' ||
        norm === 'khong hoat dong' ||
        norm.includes('vo hieu') ||
        norm.includes('bao tri') ||
        norm.includes('ngung hoat dong')
    ) {
        return true;
    }
    return false;
}

function populateLoaiKhoFilter() {
    var sel = document.getElementById('filterLoaiKho');
    var datalist = document.getElementById('loaiKhoSuggestions');
    var prevVal = sel ? (sel.value || 'ALL') : 'ALL';
    var seen = {};
    var uniqueTypes = [];

    (rawKhoList || []).forEach(function(k) {
        var val = (k.loaiKho || '').trim();
        if (val !== '' && !seen[val]) {
            seen[val] = true;
            uniqueTypes.push(val);
        }
    });

    if (sel) {
        sel.innerHTML = '<option value="ALL">Tất cả loại kho</option>';
        uniqueTypes.forEach(function(val) {
            var opt = document.createElement('option');
            opt.value = val;
            opt.textContent = val;
            sel.appendChild(opt);
        });

        if (Array.from(sel.options).some(function(o) { return o.value === prevVal; })) {
            sel.value = prevVal;
        } else {
            sel.value = 'ALL';
        }
    }

    if (datalist) {
        datalist.innerHTML = '';
        uniqueTypes.forEach(function(val) {
            var op = document.createElement('option');
            op.value = val;
            datalist.appendChild(op);
        });
    }
}

function renderTrangThaiKhoBadge(trangThai) {
    if (isKhoDisabled(trangThai)) {
        return '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200"><span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>Vô hiệu hóa</span>';
    }
    return '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Hoạt động</span>';
}

function getFilteredKho() {
    var kw = normalizeText(document.getElementById('searchKhoInput')?.value || '');
    var loai = document.getElementById('filterLoaiKho')?.value || 'ALL';
    var tt = document.getElementById('filterTrangThaiKho')?.value || 'ALL';

    return (rawKhoList || []).filter(function(k) {
        var kLoai = (k.loaiKho || '').trim();
        var kTT = (k.trangThai || 'Hoạt động').trim();
        var disabled = isKhoDisabled(kTT);

        if (loai !== 'ALL' && normalizeText(kLoai) !== normalizeText(loai)) return false;
        if (tt === 'ACTIVE' && disabled) return false;
        if (tt === 'DISABLED' && !disabled) return false;

        if (kw !== '') {
            var haystack = normalizeText([
                k.maKho || '',
                k.tenKho || '',
                k.loaiKho || '',
                k.dieuKienBaoQuan || '',
                k.diaChi || '',
                k.trangThai || '',
                disabled ? 'vo hieu hoa' : 'hoat dong'
            ].join(' '));
            if (!haystack.includes(kw)) return false;
        }
        return true;
    });
}

function renderKhoTable() {
    var tbody = document.getElementById('khoTableBody');
    var pagEl = document.getElementById('khoPaginationContainer');
    var countEl = document.getElementById('khoSummaryCount');
    if (!tbody) return;

    if (!rawKhoList || rawKhoList.length === 0) {
        tbody.innerHTML = '<tr><td colspan="9" class="py-10 text-center text-slate-500 text-xs font-medium">Chưa có kho nào trong hệ thống.</td></tr>';
        if (pagEl) pagEl.innerHTML = '';
        if (countEl) countEl.textContent = 'Hiển thị 0 kho';
        return;
    }

    var filtered = getFilteredKho();
    if (countEl) {
        countEl.textContent = 'Hiển thị ' + filtered.length + ' / ' + rawKhoList.length + ' kho';
    }

    if (filtered.length === 0) {
        tbody.innerHTML = '<tr><td colspan="9" class="py-10 text-center text-slate-500 text-xs">Không tìm thấy kho phù hợp với bộ lọc hiện tại.</td></tr>';
        if (pagEl) pagEl.innerHTML = '';
        return;
    }

    var totalPages = Math.ceil(filtered.length / khoPageSize) || 1;
    if (khoPage > totalPages) khoPage = totalPages;
    if (khoPage < 1) khoPage = 1;

    var start = (khoPage - 1) * khoPageSize;
    var items = filtered.slice(start, start + khoPageSize);

    tbody.innerHTML = '';
    items.forEach(function(k) {
        var maKho = k.maKho || '';
        var tenKho = k.tenKho || '';
        var loaiKho = k.loaiKho || '—';
        var dkBaoQuan = k.dieuKienBaoQuan || '—';
        var diaChi = k.diaChi || '—';
        var maxCap = Number(k.sucChuaToiDa) || 0;
        var curCap = Number(k.sucChuaHienTai) || 0;
        var trangThai = k.trangThai || 'Hoạt động';
        var disabled = isKhoDisabled(trangThai);

        var tr = document.createElement('tr');
        tr.className = 'transition-colors ' + (disabled ? 'bg-slate-50/70 text-slate-500' : 'hover:bg-slate-50');
        tr.innerHTML = `
            <td class="py-3 px-4 font-bold ${disabled ? 'text-slate-500' : 'text-slate-900'} whitespace-nowrap">${escapeHtml(maKho)}</td>
            <td class="py-3 px-3 font-semibold ${disabled ? 'text-slate-500' : 'text-slate-900'}">${escapeHtml(tenKho)}</td>
            <td class="py-3 px-3 ${disabled ? 'text-slate-500' : 'text-slate-700'} whitespace-nowrap">${escapeHtml(loaiKho)}</td>
            <td class="py-3 px-3 ${disabled ? 'text-slate-400' : 'text-slate-600'}">${escapeHtml(dkBaoQuan)}</td>
            <td class="py-3 px-3 ${disabled ? 'text-slate-400' : 'text-slate-600'}">${escapeHtml(diaChi)}</td>
            <td class="py-3 px-3 text-right font-semibold ${disabled ? 'text-slate-500' : 'text-slate-800'} whitespace-nowrap">${maxCap.toLocaleString()}</td>
            <td class="py-3 px-3 text-right font-semibold ${disabled ? 'text-slate-500' : 'text-blue-700'} whitespace-nowrap">${curCap.toLocaleString()}</td>
            <td class="py-3 px-3 text-center whitespace-nowrap">${renderTrangThaiKhoBadge(trangThai)}</td>
            <td class="py-3 px-4 text-center whitespace-nowrap">
                <div class="inline-flex items-center gap-1.5">
                    <button type="button" data-makho="${escapeHtml(maKho)}" class="btn-edit-kho px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-amber-50 hover:border-amber-300 hover:text-amber-700 text-slate-700 text-xs font-semibold cursor-pointer transition-colors" title="Cập nhật thông tin kho">
                        <i class="fa-solid fa-pen-to-square"></i>
                        <span class="ml-1">Cập nhật</span>
                    </button>
                    ${!disabled ? `
                    <button type="button" data-makho="${escapeHtml(maKho)}" data-tenkho="${escapeHtml(tenKho)}" class="btn-disable-kho px-2.5 py-1.5 rounded-lg border border-rose-200 bg-rose-50/70 hover:bg-rose-600 hover:text-white text-rose-700 text-xs font-semibold cursor-pointer transition-colors" title="Vô hiệu hóa kho">
                        <i class="fa-solid fa-ban"></i>
                        <span class="ml-1">Vô hiệu hóa</span>
                    </button>` : ''}
                </div>
            </td>
        `;
        tbody.appendChild(tr);
    });

    if (pagEl) {
        if (totalPages <= 1) {
            pagEl.innerHTML = '';
        } else {
            var html = '<div class="flex items-center gap-1.5">';
            html += '<button type="button" onclick="goKhoPage(' + (khoPage - 1) + ')" class="px-3 py-1 rounded-lg border border-slate-300 bg-white text-slate-700 text-xs ' + (khoPage === 1 ? 'opacity-50 cursor-not-allowed' : 'hover:bg-slate-100 cursor-pointer') + '">Trước</button>';
            for (var p = 1; p <= totalPages; p++) {
                html += '<button type="button" onclick="goKhoPage(' + p + ')" class="w-7 h-7 rounded-lg text-xs font-semibold ' + (p === khoPage ? 'bg-amber-600 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 cursor-pointer') + '">' + p + '</button>';
            }
            html += '<button type="button" onclick="goKhoPage(' + (khoPage + 1) + ')" class="px-3 py-1 rounded-lg border border-slate-300 bg-white text-slate-700 text-xs ' + (khoPage === totalPages ? 'opacity-50 cursor-not-allowed' : 'hover:bg-slate-100 cursor-pointer') + '">Sau</button>';
            html += '</div>';
            pagEl.innerHTML = html;
        }
    }

    document.querySelectorAll('.btn-edit-kho').forEach(function(btn) {
        btn.addEventListener('click', function() {
            openEditKhoModal(this.getAttribute('data-makho') || '');
        });
    });

    document.querySelectorAll('.btn-disable-kho').forEach(function(btn) {
        btn.addEventListener('click', function() {
            openDisableKhoModal(
                this.getAttribute('data-makho') || '',
                this.getAttribute('data-tenkho') || ''
            );
        });
    });
}

function goKhoPage(p) {
    khoPage = p;
    renderKhoTable();
}

function setFormError(msg) {
    var errEl = document.getElementById('khoFormError');
    if (!errEl) return;
    if (!msg) {
        errEl.classList.add('hidden');
        errEl.textContent = '';
    } else {
        errEl.classList.remove('hidden');
        errEl.textContent = msg;
    }
}

function openAddKhoModal() {
    setFormError('');
    document.getElementById('khoFormMode').value = 'add';
    document.getElementById('khoFormTitle').textContent = 'Thêm kho mới';
    document.getElementById('khoFormSubtitle').textContent = 'Trạng thái mặc định là Hoạt động và sức chứa hiện tại = 0';
    document.getElementById('btnSubmitKhoFormText').textContent = 'Lưu kho';

    var maInput = document.getElementById('inputMaKho');
    maInput.value = '';
    maInput.readOnly = false;
    maInput.classList.remove('bg-slate-100', 'text-slate-500', 'cursor-not-allowed');
    maInput.classList.add('bg-white', 'text-slate-800');

    document.getElementById('inputTenKho').value = '';
    document.getElementById('inputLoaiKho').value = '';
    document.getElementById('inputDieuKienBaoQuan').value = '';
    document.getElementById('inputDiaChi').value = '';
    document.getElementById('inputSucChuaToiDa').value = '';

    var modal = document.getElementById('khoFormModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    maInput.focus();
}

function openEditKhoModal(maKho) {
    var kho = (rawKhoList || []).find(function(item) { return item.maKho === maKho; });
    if (!kho) {
        notifyKho('Không tìm thấy kho', 'error');
        return;
    }

    setFormError('');
    document.getElementById('khoFormMode').value = 'edit';
    document.getElementById('khoFormTitle').textContent = 'Cập nhật thông tin kho';
    document.getElementById('khoFormSubtitle').textContent = 'Mã kho bị khóa không cho phép chỉnh sửa';
    document.getElementById('btnSubmitKhoFormText').textContent = 'Cập nhật';

    var maInput = document.getElementById('inputMaKho');
    maInput.value = kho.maKho || '';
    maInput.readOnly = true;
    maInput.classList.remove('bg-white', 'text-slate-800');
    maInput.classList.add('bg-slate-100', 'text-slate-500', 'cursor-not-allowed');

    document.getElementById('inputTenKho').value = kho.tenKho || '';
    document.getElementById('inputLoaiKho').value = kho.loaiKho || '';
    document.getElementById('inputDieuKienBaoQuan').value = kho.dieuKienBaoQuan || '';
    document.getElementById('inputDiaChi').value = kho.diaChi || '';
    document.getElementById('inputSucChuaToiDa').value = kho.sucChuaToiDa ?? '';

    var modal = document.getElementById('khoFormModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.getElementById('inputTenKho').focus();
}

function closeKhoFormModal() {
    var modal = document.getElementById('khoFormModal');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    setFormError('');
}

document.getElementById('btnOpenAddKho')?.addEventListener('click', openAddKhoModal);
document.getElementById('btnCloseKhoFormModal')?.addEventListener('click', closeKhoFormModal);
document.getElementById('btnCancelKhoForm')?.addEventListener('click', closeKhoFormModal);
document.getElementById('khoFormModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeKhoFormModal();
});

document.getElementById('khoForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    setFormError('');

    var mode = document.getElementById('khoFormMode').value;
    var maKho = document.getElementById('inputMaKho').value.trim().toUpperCase();
    var tenKho = document.getElementById('inputTenKho').value.trim();
    var loaiKho = document.getElementById('inputLoaiKho').value.trim();
    var dieuKienBaoQuan = document.getElementById('inputDieuKienBaoQuan').value.trim();
    var diaChi = document.getElementById('inputDiaChi').value.trim();
    var sucChuaToiDa = parseFloat(document.getElementById('inputSucChuaToiDa').value);

    if (!maKho || !tenKho || !loaiKho || isNaN(sucChuaToiDa) || sucChuaToiDa <= 0) {
        setFormError('Vui lòng nhập đầy đủ Mã kho, Tên kho, Loại kho và Sức chứa tối đa lớn hơn 0.');
        return;
    }

    var actionName = (mode === 'edit') ? 'capNhatKho' : 'themKho';
    var btnSubmit = document.getElementById('btnSubmitKhoForm');
    var originalBtn = btnSubmit.innerHTML;
    btnSubmit.disabled = true;
    btnSubmit.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang xử lý...';

    var body = new URLSearchParams();
    body.append('action', actionName);
    body.append('maKho', maKho);
    body.append('tenKho', tenKho);
    body.append('loaiKho', loaiKho);
    body.append('dieuKienBaoQuan', dieuKienBaoQuan);
    body.append('diaChi', diaChi);
    body.append('sucChuaToiDa', sucChuaToiDa);
    body.append('csrf_token', csrfToken);

    fetch('index.php?page=vKho&action=' + actionName, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body.toString()
    })
    .then(function(res) { return res.json(); })
    .then(function(res) {
        btnSubmit.disabled = false;
        btnSubmit.innerHTML = originalBtn;

        if (res.success) {
            closeKhoFormModal();
            notifyKho(res.message || (mode === 'edit' ? 'Cập nhật kho thành công' : 'Thêm kho mới thành công'), 'success');
            setTimeout(function() { location.reload(); }, 650);
        } else {
            setFormError(res.message || (mode === 'edit' ? 'Không thể cập nhật thông tin kho do lỗi hệ thống' : 'Không thể lưu thông tin kho do lỗi hệ thống'));
        }
    })
    .catch(function(err) {
        console.error(err);
        btnSubmit.disabled = false;
        btnSubmit.innerHTML = originalBtn;
        setFormError(mode === 'edit' ? 'Không thể cập nhật thông tin kho do lỗi hệ thống' : 'Không thể lưu thông tin kho do lỗi hệ thống');
    });
});

function openDisableKhoModal(maKho, tenKho) {
    if (!maKho) return;
    targetDisableMaKho = maKho;
    document.getElementById('disableKhoMaTen').textContent = maKho + (tenKho ? (' — ' + tenKho) : '');
    var modal = document.getElementById('disableKhoModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeDisableKhoModal() {
    var modal = document.getElementById('disableKhoModal');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    targetDisableMaKho = '';
}

document.getElementById('btnCloseDisableKhoModal')?.addEventListener('click', closeDisableKhoModal);
document.getElementById('btnCancelDisableKho')?.addEventListener('click', closeDisableKhoModal);
document.getElementById('disableKhoModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeDisableKhoModal();
});

document.getElementById('btnConfirmDisableKho')?.addEventListener('click', function() {
    if (!targetDisableMaKho) return;

    var maKho = targetDisableMaKho;
    var btn = this;
    var orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang xử lý...';

    var body = new URLSearchParams();
    body.append('action', 'voHieuHoaKho');
    body.append('maKho', maKho);
    body.append('csrf_token', csrfToken);

    fetch('index.php?page=vKho&action=voHieuHoaKho', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body.toString()
    })
    .then(function(res) { return res.json(); })
    .then(function(res) {
        btn.disabled = false;
        btn.innerHTML = orig;
        closeDisableKhoModal();

        if (res.success) {
            notifyKho(res.message || 'Vô hiệu hóa kho thành công.', 'success');
            setTimeout(function() { location.reload(); }, 650);
        } else {
            notifyKho(res.message || 'Không thể vô hiệu hóa kho do lỗi hệ thống', 'error');
        }
    })
    .catch(function(err) {
        console.error(err);
        btn.disabled = false;
        btn.innerHTML = orig;
        closeDisableKhoModal();
        notifyKho('Không thể vô hiệu hóa kho do lỗi hệ thống', 'error');
    });
});

document.getElementById('searchKhoInput')?.addEventListener('input', function() {
    khoPage = 1;
    renderKhoTable();
});
document.getElementById('filterLoaiKho')?.addEventListener('change', function() {
    khoPage = 1;
    renderKhoTable();
});
document.getElementById('filterTrangThaiKho')?.addEventListener('change', function() {
    khoPage = 1;
    renderKhoTable();
});

populateLoaiKhoFilter();
renderKhoTable();
</script>