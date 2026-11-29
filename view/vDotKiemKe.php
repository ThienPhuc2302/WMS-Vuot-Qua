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
$canPublish = ($hasKhoHoatDong && $hasThanhVienKK);
?>
<div class="max-w-7xl mx-auto space-y-5 pb-6">

    <!-- HEADER TRANG -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900 flex items-center gap-2.5">
                <i class="fa-solid fa-calendar-check text-amber-600"></i>
                <span>Ban hành kế hoạch đợt kiểm kê</span>
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Lập kế hoạch kiểm kê kho định kỳ hoặc đột xuất, chốt tồn kho sổ sách tại thời điểm ban hành và phân công Nhóm kiểm kê
            </p>
        </div>

        <div class="flex items-center gap-2.5 self-start sm:self-auto">
            <button type="button" onclick="window.location.href='index.php?page=vDotKiemKe'"
                class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold flex items-center gap-1.5 shadow-xs transition cursor-pointer">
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
                        Hiện không có tài khoản Nhóm kiểm kê (VT05) nào khả dụng trong hệ thống.
                    <?php endif; ?>
                </span>
            </div>
        </div>
    <?php endif; ?>

    <!-- =================================================================== -->
    <!-- KHỐI 1: FORM BAN HÀNH KẾ HOẠCH ĐỢT KIỂM KÊ (MỤC 4, 5 & 6)           -->
    <!-- =================================================================== -->
    <div id="publishPlanCard" class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-3.5 border-b border-slate-200 flex items-center justify-between bg-slate-50/60">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-file-pen text-amber-600 text-base"></i>
                <h2 class="text-base font-bold text-slate-900 uppercase tracking-tight">
                    LẬP KẾ HOẠCH ĐỢT KIỂM KÊ MỚI
                </h2>
            </div>
            <span class="text-xs text-slate-500">Trạng thái khi ban hành: <strong class="text-amber-700">Đang thực hiện</strong></span>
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
                    <input type="text" id="inputTenDot" name="tenDotKiemKe" maxlength="150"
                        oninput="clearFieldError(this)"
                        placeholder="Ví dụ: Kiểm kê định kỳ Kho Thành Phẩm Bánh Quy 1 (Tháng 11/2026)"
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
                    <select id="selectMaKho" name="maKho" onchange="clearFieldError(this); refreshSuggestedCode();"
                        <?= !$hasKhoHoatDong ? 'disabled' : '' ?>
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg bg-white text-slate-900 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-amber-500">
                        <option value="">-- Chọn kho hoạt động --</option>
                        <?php foreach (($danhSachKhoHoatDong ?? []) as $kho): ?>
                            <option value="<?= htmlspecialchars($kho['maKho']) ?>"
                                data-loaikho="<?= htmlspecialchars($kho['loaiKho']) ?>">
                                <?= htmlspecialchars($kho['tenKho']) ?> (<?= htmlspecialchars($kho['loaiKho']) ?>)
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
                        onchange="clearFieldError(this); refreshSuggestedCode();"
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

                <!-- 5. Thành viên Nhóm kiểm kê được phân công -->
                <div class="lg:col-span-12">
                    <label for="selectThanhVienKK" class="block text-slate-700 font-semibold mb-1.5 text-xs">
                        Phân công thành viên Nhóm kiểm kê (Vai trò VT05 đang hoạt động) <span class="text-rose-600">(*)</span>
                    </label>
                    <select id="selectThanhVienKK" name="maTaiKhoan" onchange="clearFieldError(this)"
                        <?= !$hasThanhVienKK ? 'disabled' : '' ?>
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg bg-white text-slate-900 text-sm font-medium focus:outline-none focus:ring-2 focus:ring-amber-500">
                        <option value="">-- Chọn tài khoản Nhóm kiểm kê phụ trách đợt kiểm kê --</option>
                        <?php foreach (($danhSachThanhVienKK ?? []) as $tv): ?>
                            <option value="<?= htmlspecialchars($tv['maTaiKhoan']) ?>">
                                <?= htmlspecialchars($tv['hoTen']) ?> — Tài khoản: <?= htmlspecialchars($tv['tenDangNhap']) ?> (<?= htmlspecialchars($tv['maNV']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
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

    <!-- =================================================================== -->
    <!-- KHỐI 2: DANH SÁCH ĐỢT KIỂM KÊ ĐÃ BAN HÀNH                           -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-3.5 border-b border-slate-200 flex items-center justify-between bg-slate-50/60">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-list-check text-amber-600 text-base"></i>
                <h2 class="text-base font-bold text-slate-900 uppercase tracking-tight">
                    DANH SÁCH KẾ HOẠCH ĐỢT KIỂM KÊ
                </h2>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                    <?= count($danhSachDotKiemKe ?? []) ?> đợt
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse erp-table text-sm">
                <thead>
                    <tr>
                        <th class="py-3.5 px-6">Mã đợt kiểm kê</th>
                        <th class="py-3.5 px-4">Tên đợt kiểm kê</th>
                        <th class="py-3.5 px-4">Kho kiểm kê</th>
                        <th class="py-3.5 px-4">Thời gian</th>
                        <th class="py-3.5 px-4">Người kiểm kê phân công</th>
                        <th class="py-3.5 px-4 text-right">Dòng chốt sổ sách</th>
                        <th class="py-3.5 px-6 text-center">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($danhSachDotKiemKe)): ?>
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400 text-sm">
                                Chưa có đợt kiểm kê nào được ban hành trong hệ thống.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($danhSachDotKiemKe as $dot):
                            $isSelected = ($dot['maDotKiemKe'] === ($selectedMaDot ?? ''));
                            $isDangThucHien = ($dot['trangThai'] === 'Đang thực hiện');
                        ?>
                            <tr onclick="window.location.href='index.php?page=vDotKiemKe&dot=<?= urlencode($dot['maDotKiemKe']) ?>'"
                                class="cursor-pointer transition-colors <?= $isSelected ? 'bg-amber-50/80 font-semibold ring-1 ring-inset ring-amber-300' : 'hover:bg-slate-50' ?>">
                                <td class="py-3.5 px-6 font-mono font-bold text-slate-900">
                                    <?= htmlspecialchars($dot['maDotKiemKe']) ?>
                                </td>
                                <td class="py-3.5 px-4 text-slate-900 whitespace-normal max-w-xs">
                                    <?= htmlspecialchars($dot['tenDotKiemKe']) ?>
                                </td>
                                <td class="py-3.5 px-4 text-slate-800">
                                    <?= htmlspecialchars($dot['tenKho'] ?? $dot['maKho']) ?>
                                </td>
                                <td class="py-3.5 px-4 text-slate-700">
                                    <?= date('d/m/Y', strtotime($dot['ngayBatDau'])) ?>
                                    <?= !empty($dot['ngayKetThuc']) ? (' – ' . date('d/m/Y', strtotime($dot['ngayKetThuc']))) : '' ?>
                                </td>
                                <td class="py-3.5 px-4 text-slate-800">
                                    <?= !empty($dot['tenNguoiKiemKe']) ? htmlspecialchars($dot['tenNguoiKiemKe']) : '<span class="text-slate-400 italic">Chưa gắn</span>' ?>
                                </td>
                                <td class="py-3.5 px-4 text-right font-bold text-slate-900">
                                    <?= (int)($dot['soDongSnapshot'] ?? 0) ?> vị trí
                                </td>
                                <td class="py-3.5 px-6 text-center">
                                    <span class="inline-flex items-center gap-2 text-xs font-semibold text-slate-800">
                                        <span class="w-2.5 h-2.5 rounded-full <?= $isDangThucHien ? 'bg-amber-500' : 'bg-emerald-500' ?>"></span>
                                        <span><?= htmlspecialchars($dot['trangThai']) ?></span>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- KHỐI 3: SNAPSHOT SỐ LIỆU TỒN KHO SỔ SÁCH ĐÃ CHỐT (MỤC 7.2)          -->
    <!-- =================================================================== -->
    <?php if (!empty($chiTietDot)): ?>
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-3.5 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-slate-50/60">
                <div class="flex items-center gap-2.5">
                    <i class="fa-solid fa-database text-amber-600 text-base"></i>
                    <h3 class="text-sm font-bold text-slate-900 uppercase tracking-tight">
                        SỐ LIỆU TỒN KHO SỔ SÁCH ĐÃ CHỐT: <span class="font-mono text-amber-800"><?= htmlspecialchars($chiTietDot['maDotKiemKe']) ?></span>
                    </h3>
                </div>
                <div class="text-xs text-slate-600">
                    Biên bản: <strong class="font-mono text-slate-900"><?= htmlspecialchars($chiTietDot['maBienBan'] ?? 'Chưa khởi tạo') ?></strong>
                    • Kho: <strong><?= htmlspecialchars($chiTietDot['tenKho'] ?? $chiTietDot['maKho']) ?></strong>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse erp-table text-sm">
                    <thead>
                        <tr>
                            <th class="py-3 px-6">Mã chi tiết</th>
                            <th class="py-3 px-4">Mã lô</th>
                            <th class="py-3 px-4">Tên hàng hóa</th>
                            <th class="py-3 px-4">Vị trí kệ</th>
                            <th class="py-3 px-4 text-right">SL sổ sách đã chốt</th>
                            <th class="py-3 px-6">Tình trạng chốt</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($chiTietDot['snapshot'])): ?>
                            <tr>
                                <td colspan="6" class="py-6 text-center text-slate-400 text-xs">
                                    Không có dòng tồn kho sổ sách nào được chốt cho đợt kiểm kê này.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($chiTietDot['snapshot'] as $sp): ?>
                                <tr class="hover:bg-slate-50">
                                    <td class="py-3 px-6 font-mono text-slate-700"><?= htmlspecialchars($sp['maChiTiet']) ?></td>
                                    <td class="py-3 px-4 font-mono font-semibold text-slate-900"><?= htmlspecialchars($sp['maLo']) ?></td>
                                    <td class="py-3 px-4 text-slate-900 font-medium whitespace-normal max-w-xs"><?= htmlspecialchars($sp['tenMatHang']) ?></td>
                                    <td class="py-3 px-4 font-mono font-semibold text-slate-800"><?= htmlspecialchars($sp['maViTri']) ?></td>
                                    <td class="py-3 px-4 text-right font-bold text-amber-800">
                                        <?= number_format((float)$sp['soLuongTheoSoSach'], 0) ?> <?= htmlspecialchars($sp['donViTinh']) ?>
                                    </td>
                                    <td class="py-3 px-6 text-slate-600 text-xs"><?= htmlspecialchars($sp['tinhTrang']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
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

<!-- ==================== JAVASCRIPT XỬ LÝ NGHIỆP VỤ UC 4.5 ==================== -->
<script>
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
}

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
    const form = document.getElementById('formBanHanhDotKiemKe');
    if (form) form.reset();
    filterWarehouseOptions();
    if (typeof showToast === 'function') {
        showToast('Đã hủy thao tác ban hành kế hoạch kiểm kê.', 'info');
    }
}

// Gửi ban hành kế hoạch đợt kiểm kê (Mục 6, 7 & 8)
function submitPublishPlan() {
    hidePlanError();

    const tenInput = document.getElementById('inputTenDot');
    const maInput = document.getElementById('inputMaDot');
    const khoSelect = document.getElementById('selectMaKho');
    const bdInput = document.getElementById('inputNgayBatDau');
    const ktInput = document.getElementById('inputNgayKetThuc');
    const tvSelect = document.getElementById('selectThanhVienKK');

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
    if (!tvSelect.value.trim()) {
        markFieldError(tvSelect);
        showPlanError('Chưa phân công thành viên', 'Vui lòng chọn thành viên Nhóm kiểm kê để phân công!');
        return;
    }

    const btn = document.getElementById('btnPublishPlan');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Đang ban hành & chốt sổ sách...</span>';
    }

    const formData = new FormData(document.getElementById('formBanHanhDotKiemKe'));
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
                window.location.href = 'index.php?page=vDotKiemKe&dot=' + encodeURIComponent(data.maDotKiemKe || '');
            }, 1200);
        } else {
            if (data.field === 'tenDotKiemKe') markFieldError(tenInput);
            if (data.field === 'maDotKiemKe') markFieldError(maInput);
            if (data.field === 'maKho') markFieldError(khoSelect);
            if (data.field === 'ngayBatDau') markFieldError(bdInput);
            if (data.field === 'ngayKetThuc') markFieldError(ktInput);
            if (data.field === 'maTaiKhoan') markFieldError(tvSelect);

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
