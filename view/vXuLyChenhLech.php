<?php
/**
 * =========================================================================
 * VIEW: vXuLyChenhLech.php
 * Chức năng: Xử lý chênh lệch sau kiểm kê
 * Use Case: UC 5.3 - Xử lý chênh lệch sau kiểm kê
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Tài liệu: Module 5 (thi gk/DacTa_Module5.docx)
 * Kiến trúc: Chuẩn BiscuitWMS MVC Layout
 * =========================================================================
 */
$currentLoai = $_GET['loai'] ?? 'NL';
$currentLoai = strtoupper($currentLoai) === 'TP' ? 'TP' : 'NL';

$danhSachBienBan = isset($danhSachBienBan) && is_array($danhSachBienBan) ? $danhSachBienBan : [];
$currentBienBan = isset($currentBienBan) && is_array($currentBienBan) ? $currentBienBan : [];
$danhSachLoChenhLech = isset($danhSachLoChenhLech) && is_array($danhSachLoChenhLech) ? $danhSachLoChenhLech : [];
$chiTietChenhLech = isset($chiTietChenhLech) && is_array($chiTietChenhLech) ? $chiTietChenhLech : [];

$maBienBanHienTai = $currentBienBan['maBienBan'] ?? ($_GET['mabb'] ?? '');
$maLoChon = $_GET['malo'] ?? ($danhSachLoChenhLech[0]['maLo'] ?? '');
$trangThaiBB = trim($currentBienBan['trangThai'] ?? 'Đang đếm');
$tenKhoBB = $currentBienBan['tenKho'] ?? ($currentLoai === 'TP' ? 'Kho Thành Phẩm Bánh Quy 1' : 'Kho Nguyên Liệu Khô 1');
$maKhoBB = $currentBienBan['maKho'] ?? ($currentLoai === 'TP' ? 'KHO_TP_01' : 'KHO_NVL_01');
?>

<style>
@media print {
    @page { size: A4 landscape; margin: 10mm; }
    body * { visibility: hidden; }
    #printableArea, #printableArea * { visibility: visible; }
    #printableArea { position: absolute; left: 0; top: 0; width: 100%; margin: 0; padding: 0; background: white !important; }
    .no-print, input, button, select, textarea { display: none !important; }
    table { width: 100% !important; border-collapse: collapse !important; }
    th, td { padding: 6px 8px !important; font-size: 11px !important; border: 1px solid #cbd5e1 !important; }
    .print-only { display: block !important; }
}
.print-only { display: none; }
</style>

<div id="printableArea" class="max-w-7xl mx-auto space-y-5 pb-6">
    <!-- Tiêu đề & chuyển danh mục NL / TP -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900">Xử lý chênh lệch sau kiểm kê</h1>
            <p class="text-sm text-slate-500 mt-1">Lập phương án xử lý chênh lệch thừa/thiếu và hàng hỏng theo từng lô, gửi Ban Giám đốc phê duyệt</p>
        </div>

        <div class="flex items-center gap-1.5 bg-white p-1 rounded-xl border border-slate-200 shadow-sm text-xs no-print">
            <a href="index.php?page=vXuLyChenhLech&loai=NL" class="px-3.5 py-1.5 rounded-lg font-semibold whitespace-nowrap transition-all <?= ($currentLoai === 'NL') ? 'bg-amber-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' ?>">
                <i class="fa-solid fa-wheat-awn mr-1"></i> Xử lý chênh lệch nguyên liệu
            </a>
            <a href="index.php?page=vXuLyChenhLech&loai=TP" class="px-3.5 py-1.5 rounded-lg font-semibold whitespace-nowrap transition-all <?= ($currentLoai === 'TP') ? 'bg-amber-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' ?>">
                <i class="fa-solid fa-cookie-bite mr-1"></i> Xử lý chênh lệch thành phẩm
            </a>
        </div>
    </div>

    <!-- 3 thẻ thông tin -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 shadow-sm hover:border-amber-300 transition-all flex flex-col justify-between">
            <div class="flex items-center justify-between mb-1">
                <label for="selectBienBan" class="text-xs text-slate-500 uppercase font-bold tracking-wider flex items-center gap-1.5">
                    <i class="fa-solid fa-file-lines text-amber-600 text-sm"></i> Biên bản kiểm kê
                </label>
                <span class="text-xs font-bold text-slate-700"><?= htmlspecialchars($maBienBanHienTai ?: '—') ?></span>
            </div>
            <div class="mt-2.5">
                <?php if (!empty($danhSachBienBan)): ?>
                    <select id="selectBienBan" onchange="location.href='index.php?page=vXuLyChenhLech&loai=<?= $currentLoai ?>&mabb=' + encodeURIComponent(this.value)"
                        class="w-full text-xs sm:text-sm font-bold text-slate-800 bg-slate-50 hover:bg-slate-100/80 border border-slate-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:bg-white cursor-pointer transition-all shadow-sm no-print">
                        <?php foreach ($danhSachBienBan as $bb): ?>
                            <?php $maBB = $bb['maBienBan'] ?? ''; ?>
                            <option value="<?= htmlspecialchars($maBB) ?>" <?= ($maBB === $maBienBanHienTai) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($maBB) ?> — <?= htmlspecialchars($bb['tenDotKiemKe'] ?? ($bb['maDotKiemKe'] ?? '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                <?php else: ?>
                    <div class="text-xs font-medium text-slate-500 py-2">Không có biên bản kiểm kê chênh lệch cần xử lý</div>
                <?php endif; ?>
                <div class="print-only text-sm font-bold text-slate-900 mt-1"><?= htmlspecialchars($maBienBanHienTai) ?></div>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 shadow-sm hover:border-amber-300 transition-all flex flex-col justify-between">
            <div class="flex items-center justify-between mb-1">
                <span class="text-xs text-slate-500 uppercase font-bold tracking-wider flex items-center gap-1.5">
                    <i class="fa-solid fa-warehouse text-amber-600 text-sm"></i> Kho & Trạng thái
                </span>
                <span class="text-xs font-bold text-slate-700"><?= htmlspecialchars($maKhoBB) ?></span>
            </div>
            <div class="mt-2.5 flex items-center justify-between gap-2 py-1">
                <div class="text-sm font-bold text-slate-900 truncate"><?= htmlspecialchars($tenKhoBB) ?></div>
                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 shrink-0">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <?= htmlspecialchars($trangThaiBB) ?>
                </span>
            </div>
        </div>

        <div class="bg-white rounded-xl border border-slate-200 p-4 sm:p-5 shadow-sm hover:border-amber-300 transition-all flex flex-col justify-between">
            <div class="flex items-center justify-between mb-1">
                <span class="text-xs text-slate-500 uppercase font-bold tracking-wider flex items-center gap-1.5">
                    <i class="fa-solid fa-boxes-stacked text-amber-600 text-sm"></i> Lô đang xử lý
                </span>
                <span id="lotCountBadge" class="text-xs font-bold text-amber-700"><?= count($danhSachLoChenhLech) ?> lô chênh lệch</span>
            </div>
            <div class="mt-2.5 py-1 flex items-center justify-between gap-2">
                <div id="activeLotLabel" class="text-sm font-bold text-slate-900 truncate">
                    <?= htmlspecialchars($maLoChon ?: 'Chưa chọn mã lô') ?>
                </div>
                <span id="activeLotStatusBadge"></span>
            </div>
        </div>
    </div>

    <!-- Danh sách các mã lô có chênh lệch thuộc biên bản được chọn -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 flex flex-col md:flex-row items-start md:items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-layer-group text-amber-600 text-lg"></i>
                <h2 class="text-sm sm:text-base font-bold text-slate-900 uppercase tracking-tight">DANH SÁCH MÃ LÔ PHÁT SINH CHÊNH LỆCH</h2>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 w-full md:w-auto no-print">
                <select id="lotFilterStatus" class="text-xs bg-slate-50 border border-slate-300 rounded-lg px-2.5 py-1.5 text-slate-700 font-medium focus:outline-none focus:ring-1 focus:ring-amber-500">
                    <option value="ALL">Tất cả lô</option>
                    <option value="UNPROCESSED">Chưa xử lý</option>
                    <option value="PROCESSED">Đã xử lý</option>
                </select>

                <div class="relative flex-1 md:w-60">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" id="lotSearchInput" placeholder="Tìm mã lô, tên hàng, vị trí..."
                        class="w-full pl-8 pr-3 py-1.5 text-xs bg-slate-50 border border-slate-300 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-amber-500">
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse erp-table">
                <thead>
                    <tr class="bg-slate-50 text-slate-700 text-[11px] uppercase font-semibold border-b border-slate-200">
                        <th class="py-3 px-4">Mã lô</th>
                        <th class="py-3 px-3">Tên hàng hóa</th>
                        <th class="py-3 px-3">Vị trí lưu trữ</th>
                        <th class="py-3 px-3 text-right">Tổng chênh lệch</th>
                        <th class="py-3 px-3 text-center">Trạng thái xử lý</th>
                        <th class="py-3 px-4 text-center no-print">Chọn lô</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs" id="lotTableBody"></tbody>
            </table>
        </div>

        <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between no-print" id="lotPaginationContainer"></div>
    </div>

    <!-- Chi tiết chênh lệch theo từng vị trí/kệ & Form nhập nguyên nhân, phương án xử lý -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-sliders text-amber-600 text-lg"></i>
                <h2 class="text-sm sm:text-base font-bold text-slate-900 uppercase tracking-tight">
                    CHI TIẾT CHÊNH LỆCH & PHƯƠNG ÁN XỬ LÝ
                    <span id="detailTitleLot" class="text-amber-600 ml-1"><?= $maLoChon ? '(' . htmlspecialchars($maLoChon) . ')' : '' ?></span>
                </h2>
            </div>
            <span class="text-xs text-slate-500 no-print">
                Dòng đã xử lý sẽ tự động khóa lại để tránh gửi trùng hồ sơ
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse erp-table">
                <thead>
                    <tr class="bg-slate-50 text-slate-700 text-[11px] uppercase font-semibold border-b border-slate-200">
                        <th class="py-3 px-3">Mã BB / Mã lô</th>
                        <th class="py-3 px-3">Mã vị trí</th>
                        <th class="py-3 px-3">Tên hàng</th>
                        <th class="py-3 px-3 text-right">SL sổ sách</th>
                        <th class="py-3 px-3 text-right">SL thực tế</th>
                        <th class="py-3 px-3 text-right">Chênh lệch</th>
                        <th class="py-3 px-3">Nguyên nhân</th>
                        <th class="py-3 px-3">Phương án xử lý</th>
                        <th class="py-3 px-3">Giải trình</th>
                        <th class="py-3 px-3 text-center">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs" id="detailTableBody"></tbody>
            </table>
        </div>

        <div class="px-5 py-4 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-4">
            <div id="saveHintText" class="text-xs text-slate-500">
                Hồ sơ sau khi lưu sẽ chuyển sang trạng thái <strong class="text-amber-700">Chờ duyệt</strong> để Ban Giám đốc xem xét.
            </div>

            <div class="flex items-center gap-3 ml-auto no-print">
                <button type="button" onclick="window.print()" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-medium flex items-center gap-2 cursor-pointer transition-colors shadow-sm">
                    <i class="fa-solid fa-print"></i>
                    <span>In biên bản</span>
                </button>

                <button type="button" id="btnHuyXuLy" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold flex items-center gap-2 cursor-pointer transition-colors">
                    <i class="fa-solid fa-rotate-left"></i>
                    <span>Hủy</span>
                </button>

                <button type="button" id="btnLuuXuLy" class="px-5 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold flex items-center gap-2 cursor-pointer transition-all shadow-sm">
                    <i class="fa-solid fa-paper-plane"></i>
                    <span>Xác nhận lưu biên bản xử lý</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal xác nhận lưu biên bản xử lý chênh lệch -->
<div id="confirmSaveModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-[1px] p-4 no-print">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xl max-w-md w-full overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i class="fa-solid fa-file-shield text-base"></i>
                </span>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Xác nhận lưu biên bản xử lý</h3>
                    <p class="text-[11px] text-slate-500">Biên bản: <span id="modalMaBienBan" class="font-semibold text-slate-700"></span></p>
                </div>
            </div>
            <button type="button" id="btnCloseConfirmModal" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <div class="p-5 space-y-3 text-xs text-slate-600 leading-relaxed">
            <p>
                Hồ sơ xử lý chênh lệch cho lô <strong id="modalMaLo" class="text-slate-900"></strong> sẽ được lưu và chuyển sang trạng thái
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 font-semibold">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>Chờ duyệt
                </span>
                để Ban Giám đốc phê duyệt. Sau khi lưu, các dòng này sẽ khóa lại.
            </p>
            <div class="bg-slate-50 rounded-xl p-3 border border-slate-200/80 flex items-center justify-between text-[11px]">
                <span class="text-slate-500">Số dòng chênh lệch mới xử lý:</span>
                <strong id="modalSoDong" class="text-slate-800 text-xs"></strong>
            </div>
        </div>

        <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
            <button type="button" id="btnCancelConfirmModal" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer transition-colors">
                Hủy bỏ
            </button>
            <button type="button" id="btnConfirmSaveSubmit" class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold flex items-center gap-1.5 cursor-pointer transition-colors shadow-sm">
                <i class="fa-solid fa-check"></i>
                <span>Đồng ý lưu</span>
            </button>
        </div>
    </div>
</div>

<script>
var currentLoai = <?= json_encode($currentLoai, JSON_UNESCAPED_UNICODE) ?>;
var maBienBanHienTai = <?= json_encode($maBienBanHienTai, JSON_UNESCAPED_UNICODE) ?>;
var csrfToken = <?= json_encode($_SESSION['csrf_token'] ?? '', JSON_UNESCAPED_UNICODE) ?>;

var rawLots = <?= json_encode($danhSachLoChenhLech, JSON_UNESCAPED_UNICODE) ?>;
var rawDetails = <?= json_encode($chiTietChenhLech, JSON_UNESCAPED_UNICODE) ?>;

var selectedLotCode = <?= json_encode($maLoChon, JSON_UNESCAPED_UNICODE) ?>;
var lotPage = 1;
var lotPageSize = 5;
var pendingSaveRows = null;

var NGUYEN_NHAN_OPTIONS = [
    'Thất lạc do nhân viên làm mất',
    'Nhập sai số lượng khi ghi nhận',
    'Hư hỏng do bảo quản / ẩm mốc / va đập',
    'Lệch đơn vị quy đổi hoặc phiếu xuất/nhập chưa cập nhật',
    'Nguyên nhân khác'
];

var PHUONG_AN_OPTIONS = [
    'Điều chỉnh tăng/giảm tồn kho sổ sách',
    'Lập đề nghị tiêu hủy',
    'Chuyển kho lỗi'
];

function mapDetailsFromRaw(src) {
    return (src || []).map(function(row, idx) {
        return {
            key: row.maChiTiet || ('row_' + idx),
            maChiTiet: row.maChiTiet || '',
            maBienBan: row.maBienBan || maBienBanHienTai,
            maLo: row.maLo || '',
            maViTri: row.maViTri || '',
            maTonKho: row.maTonKho || '',
            tenHang: row.tenHang || '',
            donViTinh: row.donViTinh || '',
            soLuongTheoSoSach: Number(row.soLuongTheoSoSach) || 0,
            slTot: (row.soLuongTotThucTe !== undefined && row.soLuongTotThucTe !== null) ? Number(row.soLuongTotThucTe) : (Number(row.soLuongThucTe) || 0),
            slHong: (row.soLuongHongThucTe !== undefined && row.soLuongHongThucTe !== null) ? Number(row.soLuongHongThucTe) : 0,
            soLuongChenhLech: Number(row.soLuongChenhLech) || 0,
            daXuLy: Number(row.daXuLy) === 1 ? 1 : 0,
            trangThaiXuLy: row.trangThaiXuLy || '',
            nguyenNhan: row.nguyenNhan || '',
            phuongAn: row.phuongAn || '',
            giaiTrinh: row.giaiTrinh || ''
        };
    });
}

var detailState = mapDetailsFromRaw(rawDetails);

function notifyUser(msg, type) {
    if (typeof showToast === 'function') {
        showToast(msg, type || 'info');
        return;
    }

    var toastBox = document.getElementById('customToastBox');
    if (!toastBox) {
        toastBox = document.createElement('div');
        toastBox.id = 'customToastBox';
        toastBox.className = 'fixed bottom-5 right-5 z-[60] max-w-sm rounded-xl px-4 py-3 text-xs font-semibold shadow-lg border transition-all';
        document.body.appendChild(toastBox);
    }

    if (type === 'success') {
        toastBox.className = 'fixed bottom-5 right-5 z-[60] max-w-sm rounded-xl px-4 py-3 text-xs font-semibold shadow-lg border bg-emerald-600 text-white border-emerald-700';
    } else if (type === 'error') {
        toastBox.className = 'fixed bottom-5 right-5 z-[60] max-w-sm rounded-xl px-4 py-3 text-xs font-semibold shadow-lg border bg-rose-600 text-white border-rose-700';
    } else {
        toastBox.className = 'fixed bottom-5 right-5 z-[60] max-w-sm rounded-xl px-4 py-3 text-xs font-semibold shadow-lg border bg-slate-800 text-white border-slate-900';
    }

    toastBox.textContent = msg;
    toastBox.style.display = 'block';

    clearTimeout(window.__toastTimer);
    window.__toastTimer = setTimeout(function() {
        toastBox.style.display = 'none';
    }, 3200);
}

function formatChenhLechBadge(val, dvt) {
    var num = Number(val) || 0;
    var suffix = dvt ? (' ' + dvt) : '';
    if (num > 0) {
        return '<span class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-600"><span class="w-2 h-2 rounded-full bg-blue-500 shrink-0"></span>+' + num.toLocaleString() + suffix + ' (Thừa)</span>';
    }
    if (num < 0) {
        return '<span class="inline-flex items-center gap-1.5 text-xs font-semibold text-rose-600"><span class="w-2 h-2 rounded-full bg-rose-500 shrink-0"></span>' + num.toLocaleString() + suffix + ' (Thiếu)</span>';
    }
    return '<span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600"><span class="w-2 h-2 rounded-full bg-emerald-500 shrink-0"></span>0' + suffix + '</span>';
}

function formatXuLyBadge(daXuLy, trangThaiXuLy) {
    if (daXuLy === 1) {
        var label = trangThaiXuLy ? ('Đã xử lý (' + trangThaiXuLy + ')') : 'Đã xử lý';
        return '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200"><i class="fa-solid fa-circle-check"></i>' + label + '</span>';
    }
    return '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200"><i class="fa-solid fa-clock"></i>Chưa xử lý</span>';
}

function syncActiveLotHeader() {
    var activeLabel = document.getElementById('activeLotLabel');
    var detailTitle = document.getElementById('detailTitleLot');
    var statusBadge = document.getElementById('activeLotStatusBadge');
    var btnLuu = document.getElementById('btnLuuXuLy');
    var hintText = document.getElementById('saveHintText');

    if (activeLabel) activeLabel.textContent = selectedLotCode || 'Chưa chọn mã lô';
    if (detailTitle) detailTitle.textContent = selectedLotCode ? ('(' + selectedLotCode + ')') : '';

    var lotObj = rawLots.find(function(l) { return l.maLo === selectedLotCode; });
    var isLotProcessed = lotObj ? (Number(lotObj.daXuLy) === 1) : false;

    if (statusBadge) {
        statusBadge.innerHTML = selectedLotCode ? formatXuLyBadge(isLotProcessed ? 1 : 0, lotObj ? lotObj.trangThaiXuLy : '') : '';
    }

    var currentRows = detailState.filter(function(r) {
        return !selectedLotCode || r.maLo === selectedLotCode;
    });
    var hasEditable = currentRows.some(function(r) { return r.daXuLy !== 1; });

    if (btnLuu) {
        if (!hasEditable || currentRows.length === 0) {
            btnLuu.disabled = true;
            btnLuu.classList.add('opacity-50', 'cursor-not-allowed');
            btnLuu.classList.remove('hover:bg-amber-700', 'cursor-pointer');
        } else {
            btnLuu.disabled = false;
            btnLuu.classList.remove('opacity-50', 'cursor-not-allowed');
            btnLuu.classList.add('hover:bg-amber-700', 'cursor-pointer');
        }
    }

    if (hintText) {
        if (currentRows.length > 0 && !hasEditable) {
            hintText.innerHTML = '<span class="text-emerald-700 font-semibold"><i class="fa-solid fa-lock mr-1"></i>Lô này đã xử lý và khóa chỉnh sửa.</span>';
        } else {
            hintText.innerHTML = 'Hồ sơ sau khi lưu sẽ chuyển sang trạng thái <strong class="text-amber-700">Chờ duyệt</strong> để Ban Giám đốc xem xét.';
        }
    }
}

function renderLotTable() {
    var tbody = document.getElementById('lotTableBody');
    var pagEl = document.getElementById('lotPaginationContainer');
    if (!tbody) return;

    if (!maBienBanHienTai && rawLots.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="py-8 text-center text-slate-500 text-xs">Không có biên bản kiểm kê chênh lệch cần xử lý</td></tr>';
        if (pagEl) pagEl.innerHTML = '';
        return;
    }

    var searchInput = document.getElementById('lotSearchInput');
    var filterStatusEl = document.getElementById('lotFilterStatus');
    var kw = searchInput ? searchInput.value.toLowerCase().trim() : '';
    var stFilter = filterStatusEl ? filterStatusEl.value : 'ALL';

    var filtered = rawLots.filter(function(l) {
        var isProc = Number(l.daXuLy) === 1;
        if (stFilter === 'UNPROCESSED' && isProc) return false;
        if (stFilter === 'PROCESSED' && !isProc) return false;

        return (l.maLo || '').toLowerCase().includes(kw) ||
               (l.tenHang || '').toLowerCase().includes(kw) ||
               (l.viTri || l.maViTri || '').toLowerCase().includes(kw);
    });

    if (filtered.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="py-8 text-center text-slate-500 text-xs">Không có lô hàng chênh lệch phù hợp bộ lọc</td></tr>';
        if (pagEl) pagEl.innerHTML = '';
        return;
    }

    var totalPages = Math.ceil(filtered.length / lotPageSize) || 1;
    if (lotPage > totalPages) lotPage = totalPages;
    if (lotPage < 1) lotPage = 1;

    var start = (lotPage - 1) * lotPageSize;
    var pageItems = filtered.slice(start, start + lotPageSize);

    tbody.innerHTML = '';
    pageItems.forEach(function(lot) {
        var maLo = lot.maLo || '';
        var isSelected = (maLo === selectedLotCode);
        var isProc = Number(lot.daXuLy) === 1;
        var viTriText = lot.viTri || lot.maViTri || '—';
        var cl = Number(lot.tongChenhLech !== undefined ? lot.tongChenhLech : lot.soLuongChenhLech) || 0;

        var tr = document.createElement('tr');
        tr.className = 'transition-colors ' + (isSelected ? 'bg-amber-50/70' : (isProc ? 'bg-slate-50/50' : 'hover:bg-slate-50'));
        tr.innerHTML = `
            <td class="py-3 px-4 font-semibold text-slate-900 whitespace-nowrap">${maLo}</td>
            <td class="py-3 px-3 font-medium text-slate-900">${lot.tenHang || ''}</td>
            <td class="py-3 px-3 text-slate-600">${viTriText}</td>
            <td class="py-3 px-3 text-right whitespace-nowrap">${formatChenhLechBadge(cl, lot.donViTinh || '')}</td>
            <td class="py-3 px-3 text-center whitespace-nowrap">${formatXuLyBadge(isProc ? 1 : 0, lot.trangThaiXuLy || '')}</td>
            <td class="py-3 px-4 text-center no-print whitespace-nowrap">
                <button type="button" data-malo="${maLo}" class="btn-chon-lo px-3 py-1.5 rounded-lg text-xs font-semibold cursor-pointer transition-all ${isSelected ? 'bg-amber-600 text-white shadow-sm' : 'bg-white border border-slate-300 text-slate-700 hover:bg-slate-100'}">
                    ${isSelected ? '<i class="fa-solid fa-check mr-1"></i>Đang chọn' : (isProc ? 'Xem lô' : 'Chọn xử lý')}
                </button>
            </td>
        `;
        tbody.appendChild(tr);
    });

    if (pagEl) {
        if (totalPages <= 1) {
            pagEl.innerHTML = '';
        } else {
            var html = '<div class="flex items-center gap-1.5">';
            html += '<button type="button" onclick="changeLotPage(' + (lotPage - 1) + ')" class="px-3 py-1 rounded-lg border border-slate-300 bg-white text-slate-700 text-xs ' + (lotPage === 1 ? 'opacity-50 cursor-not-allowed' : 'hover:bg-slate-100 cursor-pointer') + '">Trước</button>';
            for (var i = 1; i <= totalPages; i++) {
                html += '<button type="button" onclick="changeLotPage(' + i + ')" class="w-7 h-7 rounded-lg text-xs font-semibold ' + (i === lotPage ? 'bg-amber-600 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 cursor-pointer') + '">' + i + '</button>';
            }
            html += '<button type="button" onclick="changeLotPage(' + (lotPage + 1) + ')" class="px-3 py-1 rounded-lg border border-slate-300 bg-white text-slate-700 text-xs ' + (lotPage === totalPages ? 'opacity-50 cursor-not-allowed' : 'hover:bg-slate-100 cursor-pointer') + '">Sau</button>';
            html += '</div>';
            pagEl.innerHTML = html;
        }
    }

    document.querySelectorAll('.btn-chon-lo').forEach(function(btn) {
        btn.addEventListener('click', function() {
            selectedLotCode = this.getAttribute('data-malo') || '';
            syncActiveLotHeader();
            renderLotTable();
            renderDetailTable();
        });
    });
}

function changeLotPage(p) {
    lotPage = p;
    renderLotTable();
}

function renderDetailTable() {
    var tbody = document.getElementById('detailTableBody');
    if (!tbody) return;

    syncActiveLotHeader();

    if (!maBienBanHienTai && detailState.length === 0) {
        tbody.innerHTML = '<tr><td colspan="10" class="py-8 text-center text-slate-500 text-xs">Không có biên bản kiểm kê chênh lệch cần xử lý</td></tr>';
        return;
    }

    var rows = detailState.filter(function(r) {
        if (!selectedLotCode) return true;
        return r.maLo === selectedLotCode;
    });

    if (rows.length === 0) {
        var emptyMsg = selectedLotCode
            ? ('Lô ' + (currentLoai === 'TP' ? 'thành phẩm ' : 'nguyên liệu ') + selectedLotCode + ' không có chi tiết chênh lệch cần xử lý')
            : 'Biên bản kiểm kê không có lô hàng chênh lệch';
        tbody.innerHTML = '<tr><td colspan="10" class="py-8 text-center text-slate-500 text-xs">' + emptyMsg + '</td></tr>';
        return;
    }

    tbody.innerHTML = '';
    rows.forEach(function(row) {
        var locked = (row.daXuLy === 1);
        var disabledAttr = locked ? 'disabled' : '';
        var lockedClass = locked ? 'bg-slate-100 text-slate-500 cursor-not-allowed' : 'bg-white text-slate-800';

        var reasonOpts = '<option value="">-- Chọn nguyên nhân --</option>';
        NGUYEN_NHAN_OPTIONS.forEach(function(opt) {
            var sel = (row.nguyenNhan === opt) ? 'selected' : '';
            reasonOpts += '<option value="' + opt.replace(/"/g, '&quot;') + '" ' + sel + '>' + opt + '</option>';
        });

        var planOpts = '<option value="">-- Chọn phương án --</option>';
        PHUONG_AN_OPTIONS.forEach(function(opt) {
            var sel = (row.phuongAn === opt) ? 'selected' : '';
            planOpts += '<option value="' + opt.replace(/"/g, '&quot;') + '" ' + sel + '>' + opt + '</option>';
        });

        var tr = document.createElement('tr');
        tr.className = 'align-top ' + (locked ? 'bg-slate-50/70' : 'hover:bg-slate-50/70');
        tr.innerHTML = `
            <td class="py-3 px-3 whitespace-nowrap">
                <div class="font-semibold text-slate-900">${row.maBienBan}</div>
                <div class="text-[11px] text-slate-500 font-medium">${row.maLo}</div>
            </td>
            <td class="py-3 px-3 font-medium text-slate-700 whitespace-nowrap">${row.maViTri || '—'}</td>
            <td class="py-3 px-3 font-medium text-slate-900">${row.tenHang}</td>
            <td class="py-3 px-3 text-right font-semibold text-slate-800 whitespace-nowrap">${row.soLuongTheoSoSach.toLocaleString()} ${row.donViTinh}</td>
            <td class="py-3 px-3 text-right whitespace-nowrap">
                <div class="font-bold text-slate-900">${(row.slTot + row.slHong).toLocaleString()} ${row.donViTinh}</div>
                <div class="text-[11px] text-slate-500">Tốt: ${row.slTot.toLocaleString()} • Hỏng: ${row.slHong.toLocaleString()}</div>
            </td>
            <td class="py-3 px-3 text-right whitespace-nowrap">${formatChenhLechBadge(row.soLuongChenhLech, row.donViTinh)}</td>
            <td class="py-3 px-3">
                <select data-key="${row.key}" ${disabledAttr} class="xl-reason w-36 text-xs border border-slate-300 rounded-lg px-2 py-1.5 ${lockedClass} focus:outline-none focus:ring-1 focus:ring-amber-500">
                    ${reasonOpts}
                </select>
                <div class="print-only text-[11px] mt-1">${row.nguyenNhan || '—'}</div>
            </td>
            <td class="py-3 px-3">
                <select data-key="${row.key}" ${disabledAttr} class="xl-plan w-40 text-xs border border-slate-300 rounded-lg px-2 py-1.5 ${lockedClass} focus:outline-none focus:ring-1 focus:ring-amber-500">
                    ${planOpts}
                </select>
                <div class="print-only text-[11px] mt-1">${row.phuongAn || '—'}</div>
            </td>
            <td class="py-3 px-3">
                <input type="text" data-key="${row.key}" ${disabledAttr} value="${(row.giaiTrinh || '').replace(/"/g, '&quot;')}" placeholder="Nhập giải trình..."
                    class="xl-note w-36 text-xs border border-slate-300 rounded-lg px-2.5 py-1.5 ${lockedClass} focus:outline-none focus:ring-1 focus:ring-amber-500">
                <div class="print-only text-[11px] mt-1">${row.giaiTrinh || '—'}</div>
            </td>
            <td class="py-3 px-3 text-center whitespace-nowrap">
                ${formatXuLyBadge(row.daXuLy, row.trangThaiXuLy)}
            </td>
        `;
        tbody.appendChild(tr);
    });

    document.querySelectorAll('.xl-reason').forEach(function(el) {
        el.addEventListener('change', function() {
            var k = this.getAttribute('data-key');
            var item = detailState.find(function(x) { return x.key === k; });
            if (item && item.daXuLy !== 1) item.nguyenNhan = this.value;
        });
    });

    document.querySelectorAll('.xl-plan').forEach(function(el) {
        el.addEventListener('change', function() {
            var k = this.getAttribute('data-key');
            var item = detailState.find(function(x) { return x.key === k; });
            if (item && item.daXuLy !== 1) item.phuongAn = this.value;
        });
    });

    document.querySelectorAll('.xl-note').forEach(function(el) {
        el.addEventListener('input', function() {
            var k = this.getAttribute('data-key');
            var item = detailState.find(function(x) { return x.key === k; });
            if (item && item.daXuLy !== 1) item.giaiTrinh = this.value;
        });
    });
}

function openConfirmModal(rows) {
    pendingSaveRows = rows;
    var modal = document.getElementById('confirmSaveModal');
    if (!modal) return;

    document.getElementById('modalMaBienBan').textContent = maBienBanHienTai || '—';
    document.getElementById('modalMaLo').textContent = selectedLotCode || 'Tất cả lô chưa xử lý';
    document.getElementById('modalSoDong').textContent = rows.length + ' dòng';

    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeConfirmModal() {
    var modal = document.getElementById('confirmSaveModal');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    pendingSaveRows = null;
}

document.getElementById('btnCloseConfirmModal')?.addEventListener('click', closeConfirmModal);
document.getElementById('btnCancelConfirmModal')?.addEventListener('click', closeConfirmModal);
document.getElementById('confirmSaveModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeConfirmModal();
});

document.getElementById('btnConfirmSaveSubmit')?.addEventListener('click', function() {
    if (!pendingSaveRows || pendingSaveRows.length === 0) {
        closeConfirmModal();
        return;
    }

    var rowsToSave = pendingSaveRows.slice();
    var btnLuu = document.getElementById('btnLuuXuLy');
    var btnConfirm = this;
    var originalHtml = btnLuu ? btnLuu.innerHTML : '';

    closeConfirmModal();

    var formData = new URLSearchParams();
    formData.append('action', 'luuXuLy');
    formData.append('loaiHang', currentLoai);
    formData.append('maBienBan', maBienBanHienTai);
    formData.append('maLo', selectedLotCode || '');
    formData.append('items', JSON.stringify(rowsToSave));
    formData.append('csrf_token', csrfToken);

    if (btnLuu) {
        btnLuu.disabled = true;
        btnLuu.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang lưu...';
    }
    if (btnConfirm) btnConfirm.disabled = true;

    fetch('index.php?page=vXuLyChenhLech&action=luuXuLy', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: formData.toString()
    })
    .then(function(res) { return res.json(); })
    .then(function(res) {
        if (res.success) {
            notifyUser(res.message || 'Xử lý chênh lệch thành công, đã gửi chờ Ban Giám đốc phê duyệt', 'success');
            setTimeout(function() {
                location.reload();
            }, 700);
        } else {
            notifyUser(res.message || 'Không thể lưu biên bản do lỗi hệ thống', 'error');
            if (btnLuu) {
                btnLuu.disabled = false;
                btnLuu.innerHTML = originalHtml;
            }
            if (btnConfirm) btnConfirm.disabled = false;
        }
    })
    .catch(function(err) {
        console.error(err);
        notifyUser('Không thể lưu biên bản do lỗi hệ thống', 'error');
        if (btnLuu) {
            btnLuu.disabled = false;
            btnLuu.innerHTML = originalHtml;
        }
        if (btnConfirm) btnConfirm.disabled = false;
    });
});

var lotSearchEl = document.getElementById('lotSearchInput');
if (lotSearchEl) {
    lotSearchEl.addEventListener('input', function() {
        lotPage = 1;
        renderLotTable();
    });
}

var lotFilterEl = document.getElementById('lotFilterStatus');
if (lotFilterEl) {
    lotFilterEl.addEventListener('change', function() {
        lotPage = 1;
        renderLotTable();
    });
}

var btnHuy = document.getElementById('btnHuyXuLy');
if (btnHuy) {
    btnHuy.addEventListener('click', function() {
        detailState = mapDetailsFromRaw(rawDetails);
        renderDetailTable();
        notifyUser('Đã hủy thay đổi và khôi phục trạng thái hiện tại.', 'info');
    });
}

var btnLuu = document.getElementById('btnLuuXuLy');
if (btnLuu) {
    btnLuu.addEventListener('click', function() {
        if (!maBienBanHienTai || detailState.length === 0) {
            notifyUser('Không có biên bản kiểm kê chênh lệch cần xử lý', 'error');
            return;
        }

        var targetRows = detailState.filter(function(r) {
            var matchLot = !selectedLotCode || r.maLo === selectedLotCode;
            return matchLot && r.daXuLy !== 1;
        });

        if (targetRows.length === 0) {
            notifyUser('Các dòng chênh lệch của lô này đã được xử lý rồi!', 'info');
            return;
        }

        for (var i = 0; i < targetRows.length; i++) {
            var r = targetRows[i];
            if (!r.nguyenNhan || !r.phuongAn || !r.giaiTrinh || r.giaiTrinh.trim() === '') {
                notifyUser('Vui lòng chọn đầy đủ nguyên nhân, phương án xử lý và nhập giải trình cho lô ' + r.maLo + ' (vị trí ' + (r.maViTri || '—') + ').', 'error');
                return;
            }
        }

        openConfirmModal(targetRows);
    });
}

renderLotTable();
renderDetailTable();
</script>