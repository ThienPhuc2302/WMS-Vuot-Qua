<?php
/**
 * =========================================================================
 * VIEW: vPhieuPheDuyet.php
 * Chức năng: Phê duyệt xử lý sau kiểm kê và tiêu hủy
 * Use Case: UC 5.4 - Phê duyệt xử lý sau kiểm kê và tiêu hủy
 * Phụ trách: Ban giám đốc (Role: VT07 / BanGiamDoc)
 * Tài liệu: Module 5 (thi gk/DacTa_Module5.docx)
 * Kiến trúc: Chuẩn BiscuitWMS MVC Layout
 * =========================================================================
 */
$rawDanhSach = isset($danhSachPhieu) && is_array($danhSachPhieu) ? $danhSachPhieu : [];
$csrfToken = $_SESSION['csrf_token'] ?? '';

function vppd_normalize_status($status) {
    $s = mb_strtolower(trim((string)$status), 'UTF-8');
    $s = str_replace(['_', '-'], ' ', $s);
    return preg_replace('/\s+/u', ' ', $s);
}

function vppd_status_group($status) {
    $norm = vppd_normalize_status($status);
    if (in_array($norm, ['chờ duyệt', 'cho duyet', 'choduyet', 'pending'], true)) {
        return 'CHO_DUYET';
    }
    if (in_array($norm, ['đã duyệt', 'da duyet', 'daduyet', 'đồng ý', 'dong y', 'approved', 'approve'], true)) {
        return 'DA_DUYET';
    }
    if (in_array($norm, ['bị từ chối', 'bi tu choi', 'bituchoi', 'từ chối', 'tu choi', 'tuchoi', 'rejected', 'reject'], true)) {
        return 'BI_TU_CHOI';
    }
    return 'IGNORED';
}

/**
 * Chỉ có 2 loại hồ sơ: CHENH_LECH ("Biên bản xử lý chênh lệch") và TIEU_HUY ("Đề nghị tiêu hủy")
 */
function vppd_loai_group($item) {
    $loaiKey = strtoupper(trim((string)($item['loaiKey'] ?? '')));
    if ($loaiKey === 'TIEU_HUY') {
        return 'TIEU_HUY';
    }
    $loaiText = vppd_normalize_status($item['loaiPhieu'] ?? $item['loai'] ?? $item['loaiHoSo'] ?? '');
    if (mb_strpos($loaiText, 'tiêu hủy', 0, 'UTF-8') !== false || mb_strpos($loaiText, 'tieu huy', 0, 'UTF-8') !== false) {
        return 'TIEU_HUY';
    }
    return 'CHENH_LECH';
}

$danhSachPhieu = [];
$tongChoDuyet = 0;
$tongChenhLechChoDuyet = 0;
$tongTieuHuyChoDuyet = 0;
$tongDaXuLy = 0;

foreach ($rawDanhSach as $p) {
    $ttRaw = trim((string)($p['trangThai'] ?? ''));
    $group = vppd_status_group($ttRaw);
    if ($group === 'IGNORED') {
        continue;
    }

    $loaiKey = vppd_loai_group($p);
    $p['loaiKey'] = $loaiKey;
    $p['loaiPhieu'] = ($loaiKey === 'TIEU_HUY') ? 'Đề nghị tiêu hủy' : 'Biên bản xử lý chênh lệch';

    $danhSachPhieu[] = $p;

    if ($group === 'CHO_DUYET') {
        $tongChoDuyet++;
        if ($loaiKey === 'TIEU_HUY') {
            $tongTieuHuyChoDuyet++;
        } else {
            $tongChenhLechChoDuyet++;
        }
    } elseif ($group === 'DA_DUYET' || $group === 'BI_TU_CHOI') {
        $tongDaXuLy++;
    }
}
?>

<div class="flex-1 overflow-y-auto p-6 bg-slate-50">
    <div class="max-w-7xl mx-auto space-y-5 pb-6">
        <!-- Tiêu đề & nút Tải lại -->
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-xl bg-amber-600 text-white flex items-center justify-center text-base shadow-sm">
                    <i class="fa-solid fa-stamp"></i>
                </span>
                <div>
                    <h1 class="text-xl font-bold text-slate-900">Phê duyệt xử lý sau kiểm kê và tiêu hủy</h1>
                    <p class="text-sm text-slate-500 mt-0.5">Xem xét, phê duyệt hoặc từ chối biên bản xử lý chênh lệch kiểm kê và đề nghị tiêu hủy</p>
                </div>
            </div>

            <button type="button" id="btnRefreshPhieuPheDuyet" class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold flex items-center gap-2 cursor-pointer transition-all shadow-sm">
                <i class="fa-solid fa-rotate-right"></i>
                <span>Tải lại danh sách</span>
            </button>
        </div>

        <!-- 4 thẻ thống kê tổng quan -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 flex items-center justify-between">
                    <span>Đang chờ duyệt</span>
                    <i class="fa-solid fa-clock text-amber-600 text-sm"></i>
                </div>
                <div class="mt-2 text-2xl font-bold text-amber-700"><?= number_format($tongChoDuyet) ?></div>
                <div class="mt-1 text-[11px] text-slate-500">Hồ sơ cần Ban giám đốc xem xét</div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 flex items-center justify-between">
                    <span>Biên bản chênh lệch</span>
                    <i class="fa-solid fa-scale-balanced text-blue-600 text-sm"></i>
                </div>
                <div class="mt-2 text-2xl font-bold text-slate-900"><?= number_format($tongChenhLechChoDuyet) ?></div>
                <div class="mt-1 text-[11px] text-slate-500">Cập nhật tồn kho sổ sách khi duyệt</div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 flex items-center justify-between">
                    <span>Đề nghị tiêu hủy</span>
                    <i class="fa-solid fa-trash-can text-rose-600 text-sm"></i>
                </div>
                <div class="mt-2 text-2xl font-bold text-slate-900"><?= number_format($tongTieuHuyChoDuyet) ?></div>
                <div class="mt-1 text-[11px] text-slate-500">Giữ khóa lô hàng chờ thực hiện hủy</div>
            </div>

            <div class="bg-white rounded-xl border border-slate-200 p-4 shadow-sm">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500 flex items-center justify-between">
                    <span>Đã duyệt / Từ chối</span>
                    <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
                </div>
                <div class="mt-2 text-2xl font-bold text-emerald-700"><?= number_format($tongDaXuLy) ?></div>
                <div class="mt-1 text-[11px] text-slate-500">Đã ghi nhận kết quả phê duyệt</div>
            </div>
        </div>

        <!-- Bảng danh sách tổng hợp -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 border-b border-slate-200 flex flex-col md:flex-row items-start md:items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <i class="fa-solid fa-file-signature text-amber-600 text-base"></i>
                    <h2 class="text-sm font-bold text-slate-900 uppercase tracking-tight">DANH SÁCH BIÊN BẢN XỬ LÝ & ĐỀ NGHỊ TIÊU HỦY</h2>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 w-full md:w-auto">
                    <select id="filterLoaiPhieu" class="text-xs bg-slate-50 border border-slate-300 rounded-lg px-2.5 py-1.5 text-slate-700 font-medium focus:outline-none focus:ring-1 focus:ring-amber-500">
                        <option value="ALL">Tất cả loại hồ sơ</option>
                        <option value="CHENH_LECH">Biên bản xử lý chênh lệch</option>
                        <option value="TIEU_HUY">Đề nghị tiêu hủy</option>
                    </select>

                    <select id="filterTrangThaiPhieu" class="text-xs bg-slate-50 border border-slate-300 rounded-lg px-2.5 py-1.5 text-slate-700 font-medium focus:outline-none focus:ring-1 focus:ring-amber-500">
                        <option value="CHO_DUYET" selected>Chờ duyệt</option>
                        <option value="DA_DUYET">Đã duyệt</option>
                        <option value="BI_TU_CHOI">Từ chối</option>
                        <option value="ALL">Tất cả (Chờ duyệt / Đã duyệt / Từ chối)</option>
                    </select>

                    <div class="relative flex-1 md:w-64">
                        <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                        </span>
                        <input type="text" id="searchPhieuInput" placeholder="Tìm mã phiếu, mã lô, vị trí..."
                            class="w-full pl-8 pr-3 py-1.5 text-xs bg-slate-50 border border-slate-300 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-amber-500">
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse erp-table">
                    <thead>
                        <tr class="bg-slate-50 text-slate-700 text-[11px] uppercase font-semibold border-b border-slate-200">
                            <th class="py-3 px-4">Mã hồ sơ</th>
                            <th class="py-3 px-3">Loại hồ sơ</th>
                            <th class="py-3 px-3">Mã lô (NL / TP)</th>
                            <th class="py-3 px-3">Mã vị trí</th>
                            <th class="py-3 px-3 text-right">SL liên quan</th>
                            <th class="py-3 px-3">Ngày tạo / xử lý</th>
                            <th class="py-3 px-3 text-center">Trạng thái</th>
                            <th class="py-3 px-4 text-center">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-xs" id="phieuTableBody"></tbody>
                </table>
            </div>

            <div class="px-5 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-xs text-slate-500" id="phieuFooterBar">
                <span id="phieuSummaryCount">Hiển thị <?= count($danhSachPhieu) ?> hồ sơ</span>
                <div id="phieuPaginationContainer"></div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Chi tiết & Phê duyệt hồ sơ -->
<div id="phieuDetailModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-[1px] p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xl max-w-2xl w-full overflow-hidden max-h-[90vh] flex flex-col">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                    <i class="fa-solid fa-file-lines text-base"></i>
                </span>
                <div>
                    <h3 id="detailModalTitle" class="text-sm font-bold text-slate-900">Chi tiết hồ sơ phê duyệt</h3>
                    <p id="detailModalSubtitle" class="text-[11px] text-slate-500"></p>
                </div>
            </div>
            <button type="button" id="btnCloseDetailModal" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <div class="p-5 overflow-y-auto space-y-4 text-xs" id="detailModalBody"></div>

        <div id="detailModalError" class="hidden mx-5 mb-3 rounded-lg bg-rose-50 border border-rose-200 px-3 py-2 text-xs font-medium text-rose-700"></div>

        <div id="detailModalFooter" class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2.5">
            <button type="button" id="btnCancelDetailModal" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer transition-colors">
                Đóng / Hủy
            </button>

            <div id="decisionActionGroup" class="flex items-center gap-2.5">
                <button type="button" id="btnChooseReject" class="px-4 py-2 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-600 hover:text-white text-rose-700 text-xs font-semibold flex items-center gap-1.5 cursor-pointer transition-colors">
                    <i class="fa-solid fa-xmark"></i>
                    <span>Từ chối</span>
                </button>
                <button type="button" id="btnChooseApprove" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold flex items-center gap-1.5 cursor-pointer transition-colors shadow-sm">
                    <i class="fa-solid fa-check"></i>
                    <span>Phê duyệt</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Xác nhận Phê duyệt -->
<div id="confirmApproveModal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-slate-900/50 backdrop-blur-[1px] p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xl max-w-md w-full overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                    <i class="fa-solid fa-check-double text-base"></i>
                </span>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Xác nhận phê duyệt</h3>
                    <p id="approveTargetLabel" class="text-[11px] text-slate-500"></p>
                </div>
            </div>
            <button type="button" id="btnCloseApproveModal" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <div class="p-5 space-y-2 text-xs text-slate-600 leading-relaxed">
            <p class="font-medium text-slate-800" id="approveConfirmQuestion">Bạn có chắc chắn muốn phê duyệt hồ sơ này?</p>
            <p id="approveConfirmImpact" class="text-slate-600"></p>
        </div>

        <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
            <button type="button" id="btnCancelApproveModal" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer transition-colors">
                Hủy
            </button>
            <button type="button" id="btnSubmitApprove" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold flex items-center gap-1.5 cursor-pointer transition-colors shadow-sm">
                <i class="fa-solid fa-check"></i>
                <span>Xác nhận</span>
            </button>
        </div>
    </div>
</div>

<!-- Modal Nhập lý do Từ chối -->
<div id="rejectReasonModal" class="fixed inset-0 z-[60] hidden items-center justify-center bg-slate-900/50 backdrop-blur-[1px] p-4">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xl max-w-md w-full overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                    <i class="fa-solid fa-ban text-base"></i>
                </span>
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Từ chối phương án xử lý</h3>
                    <p id="rejectTargetLabel" class="text-[11px] text-slate-500"></p>
                </div>
            </div>
            <button type="button" id="btnCloseRejectModal" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <form id="rejectReasonForm" class="p-5 space-y-3 text-xs">
            <p class="text-slate-600 leading-relaxed">
                Khi từ chối, trạng thái hồ sơ sẽ chuyển sang <strong class="text-rose-700">Từ chối</strong>, giữ nguyên tồn kho và trạng thái hàng hóa, đồng thời gửi thông báo đến Quản lý kho để điều chỉnh.
            </p>

            <div>
                <label for="inputLyDoTuChoi" class="block font-semibold text-slate-700 mb-1">
                    Lý do từ chối <span class="text-rose-600">*</span>
                </label>
                <textarea id="inputLyDoTuChoi" name="lyDoTuChoi" rows="3" required placeholder="Nhập lý do từ chối để gửi lại cho Quản lý kho..."
                    class="w-full px-3 py-2 rounded-lg border border-slate-300 text-slate-800 focus:outline-none focus:ring-2 focus:ring-rose-500"></textarea>
            </div>

            <div id="rejectFormError" class="hidden rounded-lg bg-rose-50 border border-rose-200 px-3 py-2 text-xs font-medium text-rose-700"></div>

            <div class="pt-2 flex items-center justify-end gap-2.5 border-t border-slate-100">
                <button type="button" id="btnCancelRejectModal" class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-semibold cursor-pointer transition-colors">
                    Hủy
                </button>
                <button type="submit" id="btnSubmitReject" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold flex items-center gap-1.5 cursor-pointer transition-colors shadow-sm">
                    <i class="fa-solid fa-paper-plane"></i>
                    <span>Xác nhận từ chối</span>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
var rawPhieuList = <?= json_encode($danhSachPhieu, JSON_UNESCAPED_UNICODE) ?>;
var csrfToken = <?= json_encode($csrfToken, JSON_UNESCAPED_UNICODE) ?>;

var phieuPage = 1;
var phieuPageSize = 8;
var selectedPhieu = null;

function notifyPhieu(msg, type) {
    if (typeof showToast === 'function') {
        showToast(msg, type || 'info');
        return;
    }

    var box = document.getElementById('phieuToastBox');
    if (!box) {
        box = document.createElement('div');
        box.id = 'phieuToastBox';
        box.className = 'fixed bottom-5 right-5 z-[70] max-w-sm rounded-xl px-4 py-3 text-xs font-semibold shadow-lg border';
        document.body.appendChild(box);
    }

    if (type === 'success') {
        box.className = 'fixed bottom-5 right-5 z-[70] max-w-sm rounded-xl px-4 py-3 text-xs font-semibold shadow-lg border bg-emerald-600 text-white border-emerald-700';
    } else if (type === 'error') {
        box.className = 'fixed bottom-5 right-5 z-[70] max-w-sm rounded-xl px-4 py-3 text-xs font-semibold shadow-lg border bg-rose-600 text-white border-rose-700';
    } else {
        box.className = 'fixed bottom-5 right-5 z-[70] max-w-sm rounded-xl px-4 py-3 text-xs font-semibold shadow-lg border bg-slate-800 text-white border-slate-900';
    }

    box.textContent = msg;
    box.style.display = 'block';
    clearTimeout(window.__phieuToastTimer);
    window.__phieuToastTimer = setTimeout(function() {
        box.style.display = 'none';
    }, 3500);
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
        .replace(/đ/g, 'd')
        .replace(/[_-]+/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();
}

/**
 * Chỉ có 2 loại: TIEU_HUY ("Đề nghị tiêu hủy") và CHENH_LECH ("Biên bản xử lý chênh lệch")
 */
function getLoaiKey(item) {
    var explicit = String(item.loaiKey || '').toUpperCase().trim();
    if (explicit === 'TIEU_HUY') return 'TIEU_HUY';
    if (explicit === 'CHENH_LECH') return 'CHENH_LECH';

    var raw = normalizeText(item.loaiPhieu || item.loai || item.loaiHoSo || '');
    if (raw.includes('tieu huy') || raw === 'tieuhuy') {
        return 'TIEU_HUY';
    }
    return 'CHENH_LECH';
}

function getLoaiLabel(item) {
    return getLoaiKey(item) === 'TIEU_HUY' ? 'Đề nghị tiêu hủy' : 'Biên bản xử lý chênh lệch';
}

function getTrangThaiKey(item) {
    var norm = normalizeText(item.trangThai || '');
    if (norm === 'cho duyet' || norm === 'choduyet' || norm === 'pending') {
        return 'CHO_DUYET';
    }
    if (norm === 'da duyet' || norm === 'daduyet' || norm === 'dong y' || norm === 'approved' || norm === 'approve') {
        return 'DA_DUYET';
    }
    if (norm === 'tu choi' || norm === 'tuchoi' || norm === 'bi tu choi' || norm === 'bituchoi' || norm === 'rejected' || norm === 'reject') {
        return 'BI_TU_CHOI';
    }
    return 'IGNORED';
}

function getMaHoSo(item) {
    return item.maHoSo || item.maBienBan || item.maDeNghi || item.maPhieu || item.ma || '';
}

function getMaLo(item) {
    return item.maLo || item.maLoNL || item.maLoTP || item.maLoNguyenLieu || item.maLoThanhPham || '—';
}

function getMaViTri(item) {
    return item.maViTri || item.viTri || '—';
}

function getNgayHienThi(item) {
    return item.ngayXuLy || item.ngayDeNghi || item.ngayLap || item.ngayTao || '—';
}

function getSoLuongLienQuan(item) {
    if (getLoaiKey(item) === 'TIEU_HUY') {
        var hong = Number(item.soLuongHong ?? item.soLuong ?? 0);
        return (isNaN(hong) ? 0 : hong).toLocaleString();
    }
    if (item.soLuongChenhLech !== undefined && item.soLuongChenhLech !== null && item.soLuongChenhLech !== '') {
        var cl = Number(item.soLuongChenhLech);
        return (cl > 0 ? '+' : '') + (isNaN(cl) ? 0 : cl).toLocaleString();
    }
    var sysQty = Number(item.soLuongHeThong ?? item.soLuongTheoSoSach ?? 0);
    var actQty = Number(item.soLuongThucTe ?? 0);
    var diff = actQty - sysQty;
    return (diff > 0 ? '+' : '') + (isNaN(diff) ? 0 : diff).toLocaleString();
}

function renderTrangThaiBadge(trangThai) {
    var key = getTrangThaiKey({ trangThai: trangThai });
    var text = (trangThai && String(trangThai).trim() !== '') ? String(trangThai).trim() : 'Chờ duyệt';

    if (key === 'DA_DUYET') {
        return '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>' + escapeHtml(text) + '</span>';
    }
    if (key === 'BI_TU_CHOI') {
        return '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200"><span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>' + escapeHtml(text) + '</span>';
    }
    return '<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>' + escapeHtml(text) + '</span>';
}

function getFilteredPhieu() {
    var kw = normalizeText(document.getElementById('searchPhieuInput')?.value || '');
    var loai = document.getElementById('filterLoaiPhieu')?.value || 'ALL';
    var tt = document.getElementById('filterTrangThaiPhieu')?.value || 'CHO_DUYET';

    return (rawPhieuList || []).filter(function(item) {
        var stKey = getTrangThaiKey(item);
        if (stKey === 'IGNORED') return false;

        if (loai !== 'ALL' && getLoaiKey(item) !== loai) return false;
        if (tt !== 'ALL' && stKey !== tt) return false;

        if (kw !== '') {
            var haystack = normalizeText([
                getMaHoSo(item),
                getLoaiLabel(item),
                getMaLo(item),
                item.maLoNL || '',
                item.maLoTP || '',
                getMaViTri(item),
                item.nguyenNhan || '',
                item.lyDoTieuHuy || item.lyDo || '',
                item.trangThai || ''
            ].join(' '));
            if (!haystack.includes(kw)) return false;
        }
        return true;
    });
}

function renderPhieuTable() {
    var tbody = document.getElementById('phieuTableBody');
    var pagEl = document.getElementById('phieuPaginationContainer');
    var countEl = document.getElementById('phieuSummaryCount');
    if (!tbody) return;

    var ttFilter = document.getElementById('filterTrangThaiPhieu')?.value || 'CHO_DUYET';
    var filtered = getFilteredPhieu();

    if (countEl) {
        countEl.textContent = 'Hiển thị ' + filtered.length + ' / ' + (rawPhieuList || []).length + ' hồ sơ';
    }

    if (filtered.length === 0) {
        var emptyMsg = (ttFilter === 'CHO_DUYET')
            ? 'Không có biên bản xử lý hoặc đề nghị tiêu hủy nào đang chờ duyệt.'
            : 'Không có hồ sơ phù hợp với bộ lọc hiện tại.';
        tbody.innerHTML = '<tr><td colspan="8" class="py-10 text-center text-slate-500 text-xs font-medium">' + escapeHtml(emptyMsg) + '</td></tr>';
        if (pagEl) pagEl.innerHTML = '';
        return;
    }

    var totalPages = Math.ceil(filtered.length / phieuPageSize) || 1;
    if (phieuPage > totalPages) phieuPage = totalPages;
    if (phieuPage < 1) phieuPage = 1;

    var start = (phieuPage - 1) * phieuPageSize;
    var items = filtered.slice(start, start + phieuPageSize);

    tbody.innerHTML = '';
    items.forEach(function(item, idx) {
        var maHS = getMaHoSo(item);
        var loaiKey = getLoaiKey(item);
        var loaiLabel = getLoaiLabel(item);
        var maLo = getMaLo(item);
        var maVT = getMaViTri(item);
        var slStr = getSoLuongLienQuan(item);
        var ngayStr = getNgayHienThi(item);
        var trangThai = item.trangThai || 'Chờ duyệt';

        var loaiBadge = (loaiKey === 'TIEU_HUY')
            ? '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200">' + escapeHtml(loaiLabel) + '</span>'
            : '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">' + escapeHtml(loaiLabel) + '</span>';

        var tr = document.createElement('tr');
        tr.className = 'hover:bg-slate-50 transition-colors';
        tr.innerHTML = `
            <td class="py-3 px-4 font-bold text-slate-900 whitespace-nowrap">${escapeHtml(maHS)}</td>
            <td class="py-3 px-3 whitespace-nowrap">${loaiBadge}</td>
            <td class="py-3 px-3 font-medium text-slate-800 whitespace-nowrap">${escapeHtml(maLo)}</td>
            <td class="py-3 px-3 text-slate-700 whitespace-nowrap">${escapeHtml(maVT)}</td>
            <td class="py-3 px-3 text-right font-semibold text-slate-900 whitespace-nowrap">${escapeHtml(slStr)}</td>
            <td class="py-3 px-3 text-slate-600 whitespace-nowrap">${escapeHtml(ngayStr)}</td>
            <td class="py-3 px-3 text-center whitespace-nowrap">${renderTrangThaiBadge(trangThai)}</td>
            <td class="py-3 px-4 text-center whitespace-nowrap">
                <button type="button" data-index="${start + idx}" class="btn-view-phieu px-2.5 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-amber-50 hover:border-amber-300 hover:text-amber-700 text-slate-700 text-xs font-semibold cursor-pointer transition-colors" title="Xem chi tiết hồ sơ">
                    <i class="fa-solid fa-eye"></i>
                    <span class="ml-1">Chi tiết</span>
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
            html += '<button type="button" onclick="goPhieuPage(' + (phieuPage - 1) + ')" class="px-3 py-1 rounded-lg border border-slate-300 bg-white text-slate-700 text-xs ' + (phieuPage === 1 ? 'opacity-50 cursor-not-allowed' : 'hover:bg-slate-100 cursor-pointer') + '">Trước</button>';
            for (var p = 1; p <= totalPages; p++) {
                html += '<button type="button" onclick="goPhieuPage(' + p + ')" class="w-7 h-7 rounded-lg text-xs font-semibold ' + (p === phieuPage ? 'bg-amber-600 text-white' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-100 cursor-pointer') + '">' + p + '</button>';
            }
            html += '<button type="button" onclick="goPhieuPage(' + (phieuPage + 1) + ')" class="px-3 py-1 rounded-lg border border-slate-300 bg-white text-slate-700 text-xs ' + (phieuPage === totalPages ? 'opacity-50 cursor-not-allowed' : 'hover:bg-slate-100 cursor-pointer') + '">Sau</button>';
            html += '</div>';
            pagEl.innerHTML = html;
        }
    }

    document.querySelectorAll('.btn-view-phieu').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var i = parseInt(this.getAttribute('data-index') || '-1', 10);
            if (i >= 0 && filtered[i]) {
                openDetailModal(filtered[i]);
            }
        });
    });
}

function goPhieuPage(p) {
    phieuPage = p;
    renderPhieuTable();
}

function setDetailError(msg) {
    var el = document.getElementById('detailModalError');
    if (!el) return;
    if (!msg) {
        el.classList.add('hidden');
        el.textContent = '';
    } else {
        el.classList.remove('hidden');
        el.textContent = msg;
    }
}

function openDetailModal(item) {
    selectedPhieu = item;
    setDetailError('');

    var loaiKey = getLoaiKey(item);
    var maHS = getMaHoSo(item);
    var trangThai = item.trangThai || 'Chờ duyệt';
    var isPending = (getTrangThaiKey(item) === 'CHO_DUYET');

    document.getElementById('detailModalTitle').textContent = (loaiKey === 'TIEU_HUY')
        ? 'Chi tiết đề nghị tiêu hủy'
        : 'Chi tiết biên bản xử lý chênh lệch';
    document.getElementById('detailModalSubtitle').textContent = 'Mã hồ sơ: ' + maHS + ' • Trạng thái: ' + trangThai;

    var bodyEl = document.getElementById('detailModalBody');

    if (loaiKey === 'TIEU_HUY') {
        var maLoTieuHuy = item.maLoNL || item.maLoTP || item.maLo || '—';
        var slHong = Number(item.soLuongHong ?? item.soLuong ?? 0);
        var lyDo = item.lyDoTieuHuy || item.lyDo || item.nguyenNhan || '—';

        bodyEl.innerHTML = `
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 bg-slate-50 p-4 rounded-xl border border-slate-200">
                <div>
                    <div class="text-[11px] text-slate-500 font-semibold uppercase">Mã đề nghị</div>
                    <div class="mt-0.5 font-bold text-slate-900">${escapeHtml(maHS)}</div>
                </div>
                <div>
                    <div class="text-[11px] text-slate-500 font-semibold uppercase">Mã lô (maLoNL / maLoTP)</div>
                    <div class="mt-0.5 font-bold text-slate-900">${escapeHtml(maLoTieuHuy)}</div>
                </div>
                <div>
                    <div class="text-[11px] text-slate-500 font-semibold uppercase">Mã vị trí (maViTri)</div>
                    <div class="mt-0.5 font-semibold text-slate-800">${escapeHtml(getMaViTri(item))}</div>
                </div>
                <div>
                    <div class="text-[11px] text-slate-500 font-semibold uppercase">Số lượng hỏng</div>
                    <div class="mt-0.5 font-bold text-rose-700">${(isNaN(slHong) ? 0 : slHong).toLocaleString()}</div>
                </div>
                <div class="sm:col-span-2">
                    <div class="text-[11px] text-slate-500 font-semibold uppercase">Lý do tiêu hủy</div>
                    <div class="mt-0.5 text-slate-800 leading-relaxed">${escapeHtml(lyDo)}</div>
                </div>
            </div>
        `;
    } else {
        var maLoNL = item.maLoNL || item.maLoNguyenLieu || '';
        var maLoTP = item.maLoTP || item.maLoThanhPham || '';
        var maLoDisplay = (maLoNL && maLoTP) ? (maLoNL + ' / ' + maLoTP) : (maLoNL || maLoTP || item.maLo || '—');
        var sysQty = Number(item.soLuongHeThong ?? item.soLuongTheoSoSach ?? 0);
        var actQty = Number(item.soLuongThucTe ?? 0);
        var diffQty = (item.soLuongChenhLech !== undefined && item.soLuongChenhLech !== null && item.soLuongChenhLech !== '')
            ? Number(item.soLuongChenhLech)
            : (actQty - sysQty);
        var nguyenNhan = item.nguyenNhan || item.lyDo || '—';
        var phuongAn = item.phuongAnXuLy || item.phuongAnDeXuat || '—';

        bodyEl.innerHTML = `
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 bg-slate-50 p-4 rounded-xl border border-slate-200">
                <div>
                    <div class="text-[11px] text-slate-500 font-semibold uppercase">Mã biên bản xử lý</div>
                    <div class="mt-0.5 font-bold text-slate-900">${escapeHtml(maHS)}</div>
                </div>
                <div>
                    <div class="text-[11px] text-slate-500 font-semibold uppercase">Mã lô NVL / Mã lô TP</div>
                    <div class="mt-0.5 font-bold text-slate-900">${escapeHtml(maLoDisplay)}</div>
                </div>
                <div>
                    <div class="text-[11px] text-slate-500 font-semibold uppercase">Mã vị trí</div>
                    <div class="mt-0.5 font-semibold text-slate-800">${escapeHtml(getMaViTri(item))}</div>
                </div>
                <div>
                    <div class="text-[11px] text-slate-500 font-semibold uppercase">Ngày xử lý</div>
                    <div class="mt-0.5 font-semibold text-slate-800">${escapeHtml(getNgayHienThi(item))}</div>
                </div>
                <div>
                    <div class="text-[11px] text-slate-500 font-semibold uppercase">Số lượng theo hệ thống</div>
                    <div class="mt-0.5 font-semibold text-slate-800">${(isNaN(sysQty) ? 0 : sysQty).toLocaleString()}</div>
                </div>
                <div>
                    <div class="text-[11px] text-slate-500 font-semibold uppercase">Số lượng thực tế</div>
                    <div class="mt-0.5 font-semibold text-blue-700">${(isNaN(actQty) ? 0 : actQty).toLocaleString()}</div>
                </div>
                <div class="sm:col-span-2">
                    <div class="text-[11px] text-slate-500 font-semibold uppercase">Số lượng chênh lệch</div>
                    <div class="mt-0.5 font-bold ${diffQty < 0 ? 'text-rose-700' : (diffQty > 0 ? 'text-emerald-700' : 'text-slate-800')}">${(diffQty > 0 ? '+' : '') + (isNaN(diffQty) ? 0 : diffQty).toLocaleString()}</div>
                </div>
                <div class="sm:col-span-2">
                    <div class="text-[11px] text-slate-500 font-semibold uppercase">Nguyên nhân</div>
                    <div class="mt-0.5 text-slate-800 leading-relaxed">${escapeHtml(nguyenNhan)}</div>
                </div>
                <div class="sm:col-span-2">
                    <div class="text-[11px] text-slate-500 font-semibold uppercase">Phương án xử lý đề xuất</div>
                    <div class="mt-0.5 text-slate-800 leading-relaxed">${escapeHtml(phuongAn)}</div>
                </div>
            </div>
        `;
    }

    if (item.lyDoTuChoi) {
        bodyEl.innerHTML += `
            <div class="rounded-xl bg-rose-50 border border-rose-200 p-3.5">
                <div class="text-[11px] font-bold uppercase text-rose-700">Lý do từ chối đã ghi nhận</div>
                <div class="mt-1 text-rose-800">${escapeHtml(item.lyDoTuChoi)}</div>
            </div>
        `;
    }

    var actionGroup = document.getElementById('decisionActionGroup');
    if (actionGroup) {
        actionGroup.classList.toggle('hidden', !isPending);
        actionGroup.classList.toggle('flex', isPending);
    }

    var modal = document.getElementById('phieuDetailModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeDetailModal() {
    var modal = document.getElementById('phieuDetailModal');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    setDetailError('');
}

function openApproveModal() {
    if (!selectedPhieu) return;
    var maHS = getMaHoSo(selectedPhieu);
    var loaiKey = getLoaiKey(selectedPhieu);

    document.getElementById('approveTargetLabel').textContent = getLoaiLabel(selectedPhieu) + ' — ' + maHS;
    document.getElementById('approveConfirmQuestion').textContent = 'Xác nhận phê duyệt hồ sơ ' + maHS + '?';
    document.getElementById('approveConfirmImpact').textContent = (loaiKey === 'TIEU_HUY')
        ? 'Trạng thái đề nghị tiêu hủy sẽ chuyển thành "Đã duyệt", giữ nguyên trạng thái khóa lô hàng và chờ thực hiện hủy.'
        : 'Trạng thái biên bản sẽ chuyển thành "Đã duyệt" và cập nhật tồn kho sổ sách theo phương án/thực tế.';

    var modal = document.getElementById('confirmApproveModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeApproveModal() {
    var modal = document.getElementById('confirmApproveModal');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function openRejectModal() {
    if (!selectedPhieu) return;
    var maHS = getMaHoSo(selectedPhieu);
    document.getElementById('rejectTargetLabel').textContent = getLoaiLabel(selectedPhieu) + ' — ' + maHS;
    document.getElementById('inputLyDoTuChoi').value = '';
    var errEl = document.getElementById('rejectFormError');
    if (errEl) {
        errEl.classList.add('hidden');
        errEl.textContent = '';
    }

    var modal = document.getElementById('rejectReasonModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.getElementById('inputLyDoTuChoi').focus();
}

function closeRejectModal() {
    var modal = document.getElementById('rejectReasonModal');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
}

function submitDecision(decisionType, lyDoTuChoi) {
    if (!selectedPhieu) return;

    if (!navigator.onLine) {
        notifyPhieu('Không thể phê duyệt do mất kết nối mạng', 'error');
        setDetailError('Không thể phê duyệt do mất kết nối mạng');
        return;
    }

    var maHS = getMaHoSo(selectedPhieu);
    var loaiKey = getLoaiKey(selectedPhieu);
    var actionName = (decisionType === 'APPROVE') ? 'pheDuyetPhieu' : 'tuChoiPhieu';

    var btnApprove = document.getElementById('btnSubmitApprove');
    var btnReject = document.getElementById('btnSubmitReject');
    var activeBtn = (decisionType === 'APPROVE') ? btnApprove : btnReject;
    var origHtml = activeBtn ? activeBtn.innerHTML : '';

    if (activeBtn) {
        activeBtn.disabled = true;
        activeBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang xử lý...';
    }

    var body = new URLSearchParams();
    body.append('action', actionName);
    body.append('maHoSo', maHS);
    body.append('maBienBan', maHS);
    body.append('maDeNghi', maHS);
    body.append('loaiPhieu', loaiKey);
    if (decisionType === 'REJECT') {
        body.append('lyDoTuChoi', lyDoTuChoi || '');
    }
    body.append('csrf_token', csrfToken);

    fetch('index.php?page=vPhieuPheDuyet&action=' + actionName, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: body.toString()
    })
    .then(function(res) { return res.json(); })
    .then(function(res) {
        if (activeBtn) {
            activeBtn.disabled = false;
            activeBtn.innerHTML = origHtml;
        }

        if (res.success) {
            closeApproveModal();
            closeRejectModal();
            closeDetailModal();

            var successMsg = res.message;
            if (!successMsg) {
                if (decisionType === 'REJECT') {
                    successMsg = 'Đã từ chối hồ sơ và gửi thông báo đến Quản lý kho.';
                } else if (loaiKey === 'TIEU_HUY') {
                    successMsg = 'Phê duyệt đề nghị tiêu hủy thành công';
                } else {
                    successMsg = 'Phê duyệt thành công và đã cập nhật tồn kho sổ sách';
                }
            }

            notifyPhieu(successMsg, 'success');
            setTimeout(function() { location.reload(); }, 650);
        } else {
            var errMsg = res.message || 'Không thể xử lý phê duyệt do lỗi hệ thống';
            if (decisionType === 'REJECT') {
                var rErr = document.getElementById('rejectFormError');
                if (rErr) {
                    rErr.textContent = errMsg;
                    rErr.classList.remove('hidden');
                }
            } else {
                closeApproveModal();
                setDetailError(errMsg);
            }
            notifyPhieu(errMsg, 'error');
        }
    })
    .catch(function(err) {
        console.error(err);
        if (activeBtn) {
            activeBtn.disabled = false;
            activeBtn.innerHTML = origHtml;
        }
        closeApproveModal();
        var netMsg = 'Không thể phê duyệt do mất kết nối mạng';
        setDetailError(netMsg);
        notifyPhieu(netMsg, 'error');
    });
}

document.getElementById('btnCloseDetailModal')?.addEventListener('click', closeDetailModal);
document.getElementById('btnCancelDetailModal')?.addEventListener('click', closeDetailModal);
document.getElementById('phieuDetailModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeDetailModal();
});

document.getElementById('btnChooseApprove')?.addEventListener('click', openApproveModal);
document.getElementById('btnCloseApproveModal')?.addEventListener('click', closeApproveModal);
document.getElementById('btnCancelApproveModal')?.addEventListener('click', closeApproveModal);
document.getElementById('confirmApproveModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeApproveModal();
});
document.getElementById('btnSubmitApprove')?.addEventListener('click', function() {
    submitDecision('APPROVE', '');
});

document.getElementById('btnChooseReject')?.addEventListener('click', openRejectModal);
document.getElementById('btnCloseRejectModal')?.addEventListener('click', closeRejectModal);
document.getElementById('btnCancelRejectModal')?.addEventListener('click', closeRejectModal);
document.getElementById('rejectReasonModal')?.addEventListener('click', function(e) {
    if (e.target === this) closeRejectModal();
});

document.getElementById('rejectReasonForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    var lyDo = document.getElementById('inputLyDoTuChoi').value.trim();
    var rErr = document.getElementById('rejectFormError');
    if (!lyDo) {
        if (rErr) {
            rErr.textContent = 'Vui lòng nhập lý do từ chối.';
            rErr.classList.remove('hidden');
        }
        return;
    }
    if (rErr) {
        rErr.classList.add('hidden');
        rErr.textContent = '';
    }
    submitDecision('REJECT', lyDo);
});

document.getElementById('filterLoaiPhieu')?.addEventListener('change', function() {
    phieuPage = 1;
    renderPhieuTable();
});
document.getElementById('filterTrangThaiPhieu')?.addEventListener('change', function() {
    phieuPage = 1;
    renderPhieuTable();
});
document.getElementById('searchPhieuInput')?.addEventListener('input', function() {
    phieuPage = 1;
    renderPhieuTable();
});
document.getElementById('btnRefreshPhieuPheDuyet')?.addEventListener('click', function() {
    location.reload();
});

renderPhieuTable();
</script>