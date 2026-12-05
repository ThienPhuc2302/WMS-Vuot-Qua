<?php
/**
 * =========================================================================
 * VIEW: vDeNghiTieuHuyLapDeXuat.php
 * Use Case: UC 4.4 - Trang riêng Lập đề xuất xử lý hàng hư hỏng / tiêu hủy
 * Actor chính: Quản lý kho (Role: VT02 / QuanLyKho)
 * Giao diện chuẩn BiscuitWMS - Đồng bộ với UC 4.1
 * =========================================================================
 */
$backUrl = $backUrl ?? 'index.php?page=vDeNghiTieuHuy';
$isEditMode = !empty($isEditMode) && !empty($proposalDetail);
$canResubmit = $isEditMode && (($proposalDetail['trangThai'] ?? '') === 'Từ chối');
$isReadOnlyEdit = $isEditMode && !$canResubmit;

$prefillQty = $isEditMode ? rtrim(rtrim(number_format((float)$proposalDetail['soLuong'], 2, '.', ''), '0'), '.') : '';
$prefillMethod = $isEditMode ? ($proposalDetail['phuongAnChon'] ?? 'Tiêu hủy') : '';
$prefillReason = $isEditMode ? (string)($proposalDetail['lyDo'] ?? '') : '';
$prefillMinhChung = $isEditMode ? (string)($proposalDetail['minhChung'] ?? '') : '';
$afterSuccessUrl = $backUrl;
if ($isEditMode) {
    $afterSuccessUrl = 'index.php?page=vDeNghiTieuHuy&tab=' . urlencode(($activeTab ?? 'TP') === 'NL' ? 'NL' : 'TP');
}
?>
<div class="max-w-7xl mx-auto space-y-5 pb-6">
    <!-- Thanh điều hướng đầu trang -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>"
                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-xs transition">
                <i class="fa-solid fa-arrow-left text-slate-500"></i>
                <span>Quay lại danh sách</span>
            </a>
            <div>
                <h1 class="text-lg sm:text-xl font-bold text-slate-900">
                    <?= $isEditMode ? 'Chỉnh sửa & trình lại đề xuất xử lý hàng hư hỏng' : 'Lập đề xuất xử lý hàng hư hỏng / tiêu hủy' ?>
                </h1>
            </div>
        </div>
    </div>

    <?php if (!empty($errorCreate) || empty($selectedItem)): ?>
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-10 text-center">
            <i class="fa-solid fa-circle-info text-3xl text-slate-400 mb-3 block"></i>
            <p class="text-sm font-semibold text-slate-800">
                <?= htmlspecialchars($errorCreate ?? 'Không tìm thấy thông tin lô hàng cần lập đề xuất.') ?>
            </p>
            <div class="mt-4">
                <a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold transition">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Quay lại danh sách</span>
                </a>
            </div>
        </div>
    <?php else: ?>
        <div id="proposalFormSection" class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/70">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h2 class="text-base font-bold text-slate-900">
                            <?= $isEditMode ? 'Chi tiết đề xuất: <span class="font-mono">' . htmlspecialchars($proposalDetail['maDeNghi']) . '</span>' : 'Thông tin đề xuất xử lý hàng hư hỏng' ?>
                        </h2>
                        <?php if ($isEditMode): ?>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-200/80 text-slate-700">
                                Lần trình: <?= (int)($proposalDetail['lanTrinh'] ?? 1) ?>
                            </span>
                            <?php if (!empty($proposalDetail['maBienBan'])): ?>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-mono font-medium bg-white border border-slate-200 text-slate-700">
                                    Biên bản: <?= htmlspecialchars($proposalDetail['maBienBan']) ?>
                                </span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        <?= $isEditMode
                            ? 'Xem lý do từ chối của Ban giám đốc, điều chỉnh thông tin cần thiết và gửi lại để khóa tồn kho & phê duyệt'
                            : 'Khóa chất lượng số lượng hàng hỏng tại lô – vị trí đã chọn và gửi đề nghị đến Ban giám đốc phê duyệt' ?>
                    </p>
                </div>
            </div>

            <?php if ($isEditMode && (!empty($proposalDetail['tuChoiGanNhat']) || $canResubmit)):
                $rej = $proposalDetail['tuChoiGanNhat'] ?? null;
            ?>
                <!-- HỘP HIỂN THỊ LÝ DO TỪ CHỐI TỪ BAN GIÁM ĐỐC -->
                <div class="mx-6 mt-4 p-4 rounded-xl border border-rose-200 bg-rose-50/80 text-rose-950 space-y-2">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2 text-xs font-bold text-rose-800 uppercase tracking-wide">
                            <i class="fa-solid fa-ban text-rose-600"></i>
                            <span>Lý do bị Ban giám đốc từ chối</span>
                        </div>
                        <?php if ($rej): ?>
                            <div class="text-[11px] text-rose-700 flex flex-wrap items-center gap-x-3 gap-y-0.5">
                                <span>Người từ chối: <strong><?= htmlspecialchars($rej['tenNguoiPheDuyet'] ?? '') ?></strong></span>
                                <?php if (!empty($rej['ngayPheDuyet'])): ?>
                                    <span>•</span>
                                    <span>Thời gian: <strong><?= date('d/m/Y H:i', strtotime($rej['ngayPheDuyet'])) ?></strong></span>
                                <?php endif; ?>
                                <?php if (!empty($rej['maPheDuyet'])): ?>
                                    <span>•</span>
                                    <span class="font-mono"><?= htmlspecialchars($rej['maPheDuyet']) ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="p-3 rounded-lg bg-white border border-rose-200 text-sm text-slate-900 font-medium leading-relaxed">
                        <?= htmlspecialchars($proposalDetail['lyDoTuChoi'] ?: 'Ban giám đốc đã từ chối và yêu cầu cập nhật lại thông tin đề xuất.') ?>
                    </div>
                    <?php if ($canResubmit): ?>
                        <p class="text-xs text-rose-800 flex items-center gap-1.5">
                            <i class="fa-solid fa-lock-open text-rose-600 shrink-0"></i>
                            <span>Lượng hàng khóa trước đó đã được mở khóa khi từ chối. Khi gửi lại, hệ thống sẽ <strong>khóa lại số lượng mới</strong> theo tồn khả dụng hiện tại (<strong><?= number_format((float)$selectedItem['slKhaDung'], 0) ?> <?= htmlspecialchars($selectedItem['donViTinh'] ?? '') ?></strong>).</span>
                        </p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($isReadOnlyEdit): ?>
                <div class="mx-6 mt-4 p-3.5 rounded-lg border border-sky-200 bg-sky-50 text-sky-900 text-xs flex items-center gap-2">
                    <i class="fa-solid fa-circle-info text-sky-600 shrink-0"></i>
                    <span>Đề nghị này hiện đang ở trạng thái <strong><?= htmlspecialchars($proposalDetail['trangThai']) ?></strong>, chỉ xem chi tiết và không thể chỉnh sửa gửi lại.</span>
                </div>
            <?php elseif ($canResubmit && (float)($selectedItem['slKhaDung'] ?? 0) <= 0): ?>
                <div class="mx-6 mt-4 p-3.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-900 text-xs flex items-center gap-2">
                    <i class="fa-solid fa-triangle-exclamation text-rose-600 shrink-0"></i>
                    <span>Lô – vị trí này hiện có tồn khả dụng bằng <strong>0</strong> nên không thể khóa lại số lượng để gửi đề xuất.</span>
                </div>
            <?php endif; ?>

            <!-- Hộp hiển thị lỗi validate -->
            <div id="proposalErrorBox" class="hidden mx-6 mt-4 p-3.5 rounded-lg border border-rose-200 bg-rose-50/80 text-rose-900 flex items-start gap-2.5">
                <i class="fa-solid fa-circle-xmark text-rose-600 text-base mt-0.5 shrink-0"></i>
                <div class="flex-1 text-xs">
                    <strong class="font-semibold block text-rose-950" id="proposalErrorTitle">Dữ liệu không hợp lệ</strong>
                    <span class="text-rose-800 mt-0.5 block" id="proposalErrorMsg"></span>
                </div>
                <button type="button" onclick="hideProposalError()" class="text-rose-400 hover:text-rose-700 p-1 cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form id="formDeXuatXuLy" onsubmit="event.preventDefault(); submitProposalForm();" enctype="multipart/form-data" class="p-6 space-y-5">
                <input type="hidden" id="formMaTonKho" name="maTonKho" value="<?= htmlspecialchars($selectedItem['maTonKho']) ?>">
                <input type="hidden" id="formSlKhaDungBanDau" name="slKhaDungBanDau" value="<?= htmlspecialchars((string)$selectedItem['slKhaDung']) ?>">
                <?php if ($isEditMode): ?>
                    <input type="hidden" id="formMaDeNghi" name="maDeNghi" value="<?= htmlspecialchars($proposalDetail['maDeNghi']) ?>">
                <?php endif; ?>

                <!-- PHẦN A: THÔNG TIN TỰ ĐỘNG ĐIỀN TỪ CSDL -->
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                    <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-600">
                            Thông tin lô hàng – vị trí (Tự động truy xuất từ CSDL)
                        </span>
                        <span id="displayTrangThaiQC" class="text-xs font-semibold text-slate-700">
                            QC: <?= htmlspecialchars($selectedItem['trangThaiQC'] ?? 'Đạt') ?>
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs">
                        <div>
                            <label class="block text-slate-500 font-medium mb-1">Loại hàng</label>
                            <input type="text" id="displayLoaiHang" disabled value="<?= htmlspecialchars($selectedItem['tenLoaiHang'] ?? '') ?>"
                                class="w-full px-3 py-2 border border-slate-200 rounded-lg bg-slate-100 text-slate-800 font-medium">
                        </div>
                        <div>
                            <label class="block text-slate-500 font-medium mb-1">Mã lô</label>
                            <input type="text" id="displayMaLo" disabled value="<?= htmlspecialchars($selectedItem['maLo'] ?? '') ?>"
                                class="w-full px-3 py-2 border border-slate-200 rounded-lg bg-slate-100 text-slate-900 font-mono font-semibold">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-slate-500 font-medium mb-1">Tên hàng hóa</label>
                            <input type="text" id="displayTenMatHang" disabled value="<?= htmlspecialchars($selectedItem['tenMatHang'] ?? '') ?>"
                                class="w-full px-3 py-2 border border-slate-200 rounded-lg bg-slate-100 text-slate-900 font-medium">
                        </div>
                        <div>
                            <label class="block text-slate-500 font-medium mb-1">Hạn sử dụng</label>
                            <input type="text" id="displayHanSuDung" disabled value="<?= !empty($selectedItem['hanSuDung']) ? date('d/m/Y', strtotime($selectedItem['hanSuDung'])) : 'N/A' ?>"
                                class="w-full px-3 py-2 border border-slate-200 rounded-lg bg-slate-100 text-slate-800">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-slate-500 font-medium mb-1">Kho lưu trữ</label>
                            <input type="text" id="displayKho" disabled value="<?= htmlspecialchars(($selectedItem['tenKho'] ?? '') . ' (' . ($selectedItem['maKho'] ?? '') . ')') ?>"
                                class="w-full px-3 py-2 border border-slate-200 rounded-lg bg-slate-100 text-slate-800 font-medium">
                        </div>
                        <div>
                            <label class="block text-slate-500 font-medium mb-1">Vị trí kệ</label>
                            <input type="text" id="displayViTri" disabled value="<?= htmlspecialchars(($selectedItem['maViTri'] ?? '') . ' (' . ($selectedItem['viTriHienThi'] ?? '') . ')') ?>"
                                class="w-full px-3 py-2 border border-slate-200 rounded-lg bg-slate-100 text-slate-900 font-mono">
                        </div>
                        <div>
                            <label class="block text-slate-500 font-medium mb-1">Tồn thực tế / Đã giữ xuất</label>
                            <input type="text" id="displayTonVaGiu" disabled value="<?= number_format($selectedItem['slTonThucTe'], 0) . ' / ' . number_format($selectedItem['slDaGiuXuat'], 0) . ' ' . htmlspecialchars($selectedItem['donViTinh'] ?? '') ?>"
                                class="w-full px-3 py-2 border border-slate-200 rounded-lg bg-slate-100 text-slate-800">
                        </div>
                        <div>
                            <label class="block text-slate-500 font-medium mb-1">Đã khóa CL / Khả dụng</label>
                            <input type="text" id="displayKhoaVaKhaDung" disabled value="<?= number_format($selectedItem['slDaKhoaChatLuong'], 0) . ' / ' . number_format($selectedItem['slKhaDung'], 0) . ' ' . htmlspecialchars($selectedItem['donViTinh'] ?? '') ?>"
                                class="w-full px-3 py-2 border border-slate-200 rounded-lg bg-slate-100 text-slate-900 font-semibold">
                        </div>
                    </div>
                </div>

                <!-- PHẦN B: THÔNG TIN QUẢN LÝ KHO NHẬP -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 text-xs">
                    <div class="lg:col-span-4">
                        <label for="inputSoLuongHong" class="block text-slate-700 font-semibold mb-1.5">
                            Số lượng hàng hỏng cần xử lý <?= !empty($selectedItem['donViTinh']) ? '(' . htmlspecialchars($selectedItem['donViTinh']) . ')' : '' ?> <span class="text-rose-600">*</span>
                        </label>
                        <input type="number" step="any" id="inputSoLuongHong" name="soLuongHong" <?= !$isReadOnlyEdit ? 'autofocus' : 'disabled' ?>
                            value="<?= htmlspecialchars($prefillQty, ENT_QUOTES, 'UTF-8') ?>"
                            oninput="markFormDirty(); validateQuantityLive();"
                            placeholder="Nhập số lượng hỏng (> 0)..."
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg <?= $isReadOnlyEdit ? 'bg-slate-100 text-slate-600' : 'bg-white text-slate-900' ?> font-semibold text-xs focus:outline-none focus:ring-1 focus:ring-slate-400">
                        <p id="liveQtyWarning" class="hidden text-xs font-medium text-rose-600 mt-1">
                            Số lượng đề xuất vượt quá số lượng hàng khả dụng tại lô–vị trí.
                        </p>
                    </div>

                    <div class="lg:col-span-4">
                        <label for="selectPhuongAnXuLy" class="block text-slate-700 font-semibold mb-1.5">
                            Phương án xử lý <span class="text-rose-600">*</span>
                        </label>
                        <select id="selectPhuongAnXuLy" name="phuongAnXuLy" <?= $isReadOnlyEdit ? 'disabled' : '' ?>
                            onchange="markFormDirty(); clearFieldError(this);"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg <?= $isReadOnlyEdit ? 'bg-slate-100 text-slate-600' : 'bg-white text-slate-900' ?> font-medium text-xs focus:outline-none focus:ring-1 focus:ring-slate-400">
                            <option value="">-- Chọn phương án xử lý --</option>
                            <option value="Tiêu hủy" <?= $prefillMethod === 'Tiêu hủy' ? 'selected' : '' ?>>Tiêu hủy</option>
                            <option value="Chuyển kho lỗi" <?= $prefillMethod === 'Chuyển kho lỗi' ? 'selected' : '' ?>>Chuyển kho lỗi</option>
                        </select>
                    </div>

                    <div class="lg:col-span-4">
                        <label for="inputMinhChung" class="block text-slate-700 font-semibold mb-1.5">
                            Đính kèm minh chứng (JPG, PNG, WEBP, PDF ≤ 5MB)
                        </label>
                        <input type="file" id="inputMinhChung" name="minhChung" <?= $isReadOnlyEdit ? 'disabled' : '' ?>
                            accept=".jpg,.jpeg,.png,.webp,.pdf"
                            onchange="markFormDirty(); validateFileClient(this);"
                            class="w-full px-3 py-1.5 border border-slate-300 rounded-lg <?= $isReadOnlyEdit ? 'bg-slate-100 text-slate-500' : 'bg-white text-slate-700' ?> text-xs file:mr-3 file:py-1 file:px-2.5 file:rounded-md file:border file:border-slate-200 file:text-xs file:font-medium file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                        <?php if ($prefillMinhChung !== ''): ?>
                            <div class="mt-1.5 flex items-center justify-between gap-2 text-[11px] text-slate-600">
                                <span class="truncate">Hiện tại: <strong class="font-mono text-slate-800"><?= htmlspecialchars(basename($prefillMinhChung)) ?></strong></span>
                                <a href="index.php?page=vDeNghiTieuHuy&action=viewMinhChung&file=<?= urlencode(basename($prefillMinhChung)) ?>"
                                    target="_blank" rel="noopener"
                                    class="text-amber-700 hover:text-amber-900 font-semibold whitespace-nowrap hover:underline">
                                    Xem file cũ
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="sm:col-span-2 lg:col-span-12">
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="inputLyDoHong" class="block text-slate-700 font-semibold">
                                Lý do hàng hư hỏng / quá hạn <span class="text-rose-600">*</span>
                            </label>
                            <span id="lyDoCharCount" class="text-[11px] text-slate-400"><?= mb_strlen($prefillReason, 'UTF-8') ?> / 255 ký tự</span>
                        </div>
                        <textarea id="inputLyDoHong" name="lyDo" rows="2" maxlength="255" <?= $isReadOnlyEdit ? 'disabled' : '' ?>
                            oninput="markFormDirty(); clearFieldError(this); updateLyDoCount(this);"
                            placeholder="Nhập rõ nguyên nhân hàng hỏng (ví dụ: Bao bì móp vỡ khi nâng hạ, ẩm mốc cục bộ, quá hạn bảo quản...)"
                            class="w-full px-3 py-2 border border-slate-300 rounded-lg <?= $isReadOnlyEdit ? 'bg-slate-100 text-slate-600' : 'bg-white text-slate-900' ?> text-xs focus:outline-none focus:ring-1 focus:ring-slate-400"><?= htmlspecialchars($prefillReason) ?></textarea>
                    </div>
                </div>

                <!-- NÚT THAO TÁC -->
                <div class="pt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
                    <div class="text-xs text-slate-500">
                        <span>Tồn kho thực tế không bị trừ tại bước lập đề xuất. Hàng đã khóa không thể xuất kho.</span>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <button type="button" id="btnCancelProposal" onclick="handleCancelProposal()"
                            class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition cursor-pointer">
                            <?= $isReadOnlyEdit ? 'Quay lại' : 'Hủy / Thoát' ?>
                        </button>

                        <?php if (!$isReadOnlyEdit): ?>
                            <?php $disableResubmitZeroStock = ($canResubmit && (float)($selectedItem['slKhaDung'] ?? 0) <= 0); ?>
                            <button type="submit" id="btnSubmitProposal" <?= $disableResubmitZeroStock ? 'disabled' : '' ?>
                                class="px-4 py-2 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition <?= $disableResubmitZeroStock ? 'bg-slate-200 text-slate-500 cursor-not-allowed' : 'bg-amber-600 hover:bg-amber-700 text-white shadow-sm active:scale-95 cursor-pointer' ?>">
                                <i class="fa-solid fa-lock"></i>
                                <span><?= $isEditMode ? 'Cập nhật, khóa hàng & trình duyệt lại' : 'Trình phê duyệt & Khóa hàng' ?></span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<!-- HỘP THOẠI XÁC NHẬN HỦY THAO TÁC -->
<div id="cancelProposalModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl border border-slate-200 max-w-md w-full overflow-hidden">
        <div class="p-6 text-center space-y-2.5">
            <h3 class="text-base font-bold text-slate-900">Xác nhận hủy lập đề xuất xử lý?</h3>
            <p class="text-xs text-slate-600 leading-relaxed">
                Hệ thống sẽ không lưu biên bản, không tạo đề nghị tiêu hủy và không khóa hàng tồn kho, sau đó quay lại danh sách.
            </p>
        </div>
        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
            <button type="button" onclick="closeCancelProposalModal()"
                class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer">
                Tiếp tục nhập
            </button>
            <button type="button" onclick="confirmCancelProposalAction()"
                class="px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold cursor-pointer">
                Đồng ý hủy
            </button>
        </div>
    </div>
</div>

<script>
const backToListUrl = <?= json_encode($backUrl, JSON_UNESCAPED_UNICODE) ?>;
const afterSuccessRedirectUrl = <?= json_encode($afterSuccessUrl, JSON_UNESCAPED_UNICODE) ?>;
const isEditMode = <?= $isEditMode ? 'true' : 'false' ?>;
let isProposalFormDirty = false;
const currentAvailableStock = <?= (float)($selectedItem['slKhaDung'] ?? 0) ?>;

function markFormDirty() {
    isProposalFormDirty = true;
}

function clearFieldError(el) {
    if (el) {
        el.classList.remove('border-rose-500', 'ring-1', 'ring-rose-200', 'bg-rose-50');
    }
}

function markFieldError(el) {
    if (el) {
        el.classList.add('border-rose-500', 'ring-1', 'ring-rose-200', 'bg-rose-50');
        el.focus();
    }
}

function showProposalError(title, message) {
    const box = document.getElementById('proposalErrorBox');
    const titleEl = document.getElementById('proposalErrorTitle');
    const msgEl = document.getElementById('proposalErrorMsg');
    if (box && titleEl && msgEl) {
        titleEl.textContent = title || 'Thông báo lỗi';
        msgEl.textContent = message || '';
        box.classList.remove('hidden');
        box.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    if (typeof showToast === 'function') {
        showToast(message, 'error');
    }
}

function hideProposalError() {
    const box = document.getElementById('proposalErrorBox');
    if (box) box.classList.add('hidden');
}

function updateLyDoCount(el) {
    const counter = document.getElementById('lyDoCharCount');
    if (counter && el) {
        counter.textContent = el.value.length + ' / 255 ký tự';
    }
}

function validateQuantityLive() {
    const qtyInput = document.getElementById('inputSoLuongHong');
    const warnEl = document.getElementById('liveQtyWarning');
    if (!qtyInput || !warnEl) return true;

    const raw = qtyInput.value.trim();
    if (raw === '') {
        warnEl.classList.add('hidden');
        clearFieldError(qtyInput);
        return false;
    }

    const val = parseFloat(raw);
    if (isNaN(val) || val <= 0) {
        warnEl.classList.add('hidden');
        return false;
    }

    if (val > currentAvailableStock) {
        warnEl.classList.remove('hidden');
        qtyInput.classList.add('border-rose-500', 'bg-rose-50');
        return false;
    }

    warnEl.classList.add('hidden');
    clearFieldError(qtyInput);
    return true;
}

function validateFileClient(fileInput) {
    if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
        clearFieldError(fileInput);
        return true;
    }
    const f = fileInput.files[0];
    const allowedExts = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
    const ext = (f.name.split('.').pop() || '').toLowerCase();

    if (!allowedExts.includes(ext)) {
        markFieldError(fileInput);
        showProposalError('File minh chứng không hợp lệ', 'Định dạng file không được hỗ trợ! Chỉ chấp nhận JPG, JPEG, PNG, WEBP hoặc PDF.');
        return false;
    }

    if (f.size <= 0 || f.size > 5 * 1024 * 1024) {
        markFieldError(fileInput);
        showProposalError('Dung lượng file vượt giới hạn', 'File minh chứng phải có dung lượng lớn hơn 0 và không vượt quá 5MB!');
        return false;
    }

    clearFieldError(fileInput);
    return true;
}

function handleCancelProposal() {
    if (isEditMode) {
        if (isProposalFormDirty) {
            const modal = document.getElementById('cancelProposalModal');
            if (modal) modal.classList.remove('hidden');
        } else {
            confirmCancelProposalAction();
        }
        return;
    }

    const qtyVal = document.getElementById('inputSoLuongHong')?.value.trim() || '';
    const methodVal = document.getElementById('selectPhuongAnXuLy')?.value.trim() || '';
    const reasonVal = document.getElementById('inputLyDoHong')?.value.trim() || '';
    const fileVal = document.getElementById('inputMinhChung')?.value || '';

    if (isProposalFormDirty || qtyVal !== '' || methodVal !== '' || reasonVal !== '' || fileVal !== '') {
        const modal = document.getElementById('cancelProposalModal');
        if (modal) modal.classList.remove('hidden');
    } else {
        confirmCancelProposalAction();
    }
}

function closeCancelProposalModal() {
    const modal = document.getElementById('cancelProposalModal');
    if (modal) modal.classList.add('hidden');
}

function confirmCancelProposalAction() {
    closeCancelProposalModal();
    isProposalFormDirty = false;
    window.location.href = backToListUrl;
}

function submitProposalForm() {
    hideProposalError();

    const maTonKho = document.getElementById('formMaTonKho')?.value.trim() || '';
    const qtyInput = document.getElementById('inputSoLuongHong');
    const methodSelect = document.getElementById('selectPhuongAnXuLy');
    const reasonInput = document.getElementById('inputLyDoHong');
    const fileInput = document.getElementById('inputMinhChung');

    if (!maTonKho) {
        showProposalError('Chưa chọn lô hàng', 'Không xác định được lô hàng và vị trí cần xử lý!');
        return;
    }

    const rawQty = qtyInput ? qtyInput.value.trim() : '';
    if (rawQty === '' || isNaN(rawQty) || parseFloat(rawQty) <= 0) {
        markFieldError(qtyInput);
        showProposalError('Số lượng không hợp lệ', 'Vui lòng nhập số lượng hàng hỏng lớn hơn 0!');
        return;
    }

    const qty = parseFloat(rawQty);
    if (qty > currentAvailableStock) {
        markFieldError(qtyInput);
        document.getElementById('liveQtyWarning')?.classList.remove('hidden');
        showProposalError(
            'Số lượng vượt khả dụng (Mục 4.2)',
            'Số lượng đề xuất vượt quá số lượng hàng khả dụng tại lô–vị trí. Vui lòng kiểm tra lại số lượng.'
        );
        return;
    }

    const methodVal = methodSelect ? methodSelect.value.trim() : '';
    if (!methodVal) {
        markFieldError(methodSelect);
        showProposalError('Thiếu phương án xử lý (Mục 4.3)', 'Vui lòng chọn phương án xử lý (Tiêu hủy hoặc Chuyển kho lỗi)!');
        return;
    }

    const reasonVal = reasonInput ? reasonInput.value.trim() : '';
    if (!reasonVal) {
        markFieldError(reasonInput);
        showProposalError('Thiếu lý do xử lý (Mục 4.3)', 'Vui lòng nhập lý do hàng hư hỏng cần xử lý!');
        return;
    }

    if (!validateFileClient(fileInput)) {
        return;
    }

    const btn = document.getElementById('btnSubmitProposal');
    const defaultBtnHtml = isEditMode
        ? '<i class="fa-solid fa-lock"></i><span>Cập nhật, khóa hàng & trình duyệt lại</span>'
        : '<i class="fa-solid fa-lock"></i><span>Trình phê duyệt & Khóa hàng</span>';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Đang khóa hàng & trình duyệt...</span>';
    }

    const actionName = isEditMode ? 'resubmitProposal' : 'submitProposal';
    const formEl = document.getElementById('formDeXuatXuLy');
    const formData = new FormData(formEl);
    formData.append('action', actionName);
    formData.append('csrf_token', window.csrfToken || '');

    fetch('index.php?page=vDeNghiTieuHuy&action=' + actionName, {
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
            isProposalFormDirty = false;
            if (typeof showToast === 'function') {
                showToast(data.message || 'Trình phê duyệt và khóa hàng thành công!', 'success');
            }
            setTimeout(() => {
                window.location.href = afterSuccessRedirectUrl;
            }, 1300);
        } else {
            if (data.field === 'soLuongHong') markFieldError(qtyInput);
            if (data.field === 'phuongAnXuLy') markFieldError(methodSelect);
            if (data.field === 'lyDo') markFieldError(reasonInput);
            if (data.field === 'minhChung') markFieldError(fileInput);

            showProposalError('Không thể trình phê duyệt', data.message || 'Đã xảy ra lỗi khi xử lý!');
            if (data.requireReload) {
                setTimeout(() => window.location.reload(), 2000);
            }
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = defaultBtnHtml;
            }
        }
    })
    .catch(() => {
        showProposalError('Lỗi kết nối hệ thống', 'Lỗi kết nối. Dữ liệu chưa được lưu.');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = defaultBtnHtml;
        }
    });
}
</script>
