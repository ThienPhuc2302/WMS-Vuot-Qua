<?php
/**
 * =========================================================================
 * VIEW: vDeNghiTieuHuy.php
 * Use Case: UC 4.4 - Xử lý hàng hư hỏng / tiêu hủy
 * Actor chính: Quản lý kho (Role: VT02 / QuanLyKho)
 * Giao diện Master chuẩn ERP BiscuitWMS - Đồng bộ 100% CSDL MySQL
 * =========================================================================
 */
$isTabTP = (($activeTab ?? 'TP') === 'TP');
$tenLoaiTab = $isTabTP ? 'Thành phẩm' : 'Nguyên liệu';
?>
<div class="max-w-7xl mx-auto space-y-5 pb-6">

    <!-- HEADER TRANG & TAB CHUYỂN ĐỔI (THÀNH PHẨM / NGUYÊN LIỆU - MỤC 3.1 & 3.3) -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-slate-900 flex items-center gap-2.5">
                <i class="fa-solid fa-trash-can text-amber-600"></i>
                <span>Xử lý hàng hư hỏng / tiêu hủy</span>
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Khóa chất lượng số lượng hàng hư hỏng/quá hạn tại từng lô – vị trí và lập đề nghị trình Ban giám đốc phê duyệt
            </p>
        </div>

        <div class="flex items-center gap-2.5 self-start sm:self-auto">
            <!-- Nút chuyển đổi 2 Tab: Thành phẩm (Mặc định) & Nguyên liệu -->
            <div class="flex items-center gap-1.5 bg-white p-1 rounded-xl border border-slate-200 shadow-xs text-xs">
                <button type="button" onclick="switchTab('TP')"
                    class="px-3.5 py-2 rounded-lg font-semibold whitespace-nowrap transition cursor-pointer flex items-center gap-1.5 <?= $isTabTP ? 'bg-amber-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' ?>">
                    <i class="fa-solid fa-cookie-bite"></i>
                    <span>Thành phẩm</span>
                </button>
                <button type="button" onclick="switchTab('NL')"
                    class="px-3.5 py-2 rounded-lg font-semibold whitespace-nowrap transition cursor-pointer flex items-center gap-1.5 <?= !$isTabTP ? 'bg-amber-600 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' ?>">
                    <i class="fa-solid fa-wheat-awn"></i>
                    <span>Nguyên liệu</span>
                </button>
            </div>

            <button type="button" onclick="applyStockFilter()"
                class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold flex items-center gap-1.5 shadow-xs transition cursor-pointer">
                <i class="fa-solid fa-rotate text-slate-500"></i>
                <span>Làm mới</span>
            </button>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- KHỐI 1: DANH SÁCH LÔ HÀNG ĐANG TỒN TRONG KHO (MỤC 3.1, 3.2 & 3.3)   -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-3.5 border-b border-slate-200 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-3 bg-slate-50/60">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-boxes-stacked text-amber-600 text-base"></i>
                <h2 class="text-base font-bold text-slate-900 uppercase tracking-tight">
                    DANH SÁCH LÔ <?= mb_strtoupper($tenLoaiTab, 'UTF-8') ?> ĐANG TỒN TRONG KHO
                </h2>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                    <?= count($danhSachTonKho ?? []) ?> vị trí
                </span>
            </div>

            <!-- Bộ lọc Kho & Tìm kiếm -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full lg:w-auto">
                <select id="filterMaKho" onchange="applyStockFilter()"
                    class="py-2 px-3 text-xs bg-white border border-slate-300 rounded-lg text-slate-700 font-medium focus:outline-none focus:ring-1 focus:ring-amber-500">
                    <option value="">Tất cả kho <?= htmlspecialchars(mb_strtolower($tenLoaiTab, 'UTF-8')) ?></option>
                    <?php foreach (($danhSachKho ?? []) as $kho): ?>
                        <option value="<?= htmlspecialchars($kho['maKho']) ?>" <?= ($maKhoFilter ?? '') === $kho['maKho'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($kho['tenKho']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <div class="relative w-full sm:w-64">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" id="searchKeyword" value="<?= htmlspecialchars($keyword ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        onkeydown="if(event.key === 'Enter') applyStockFilter()"
                        placeholder="Tìm mã lô, tên hàng, vị trí..."
                        class="w-full pl-8 pr-7 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-amber-500">
                    <?php if (!empty($keyword)): ?>
                        <button type="button" onclick="document.getElementById('searchKeyword').value=''; applyStockFilter();"
                            class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer">
                            <i class="fa-solid fa-xmark text-xs"></i>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse erp-table text-xs">
                <thead>
                    <tr class="whitespace-nowrap">
                        <th class="py-3 px-3">Mã lô</th>
                        <th class="py-3 px-2.5">Tên hàng hóa</th>
                        <th class="py-3 px-2.5">Kho</th>
                        <th class="py-3 px-2">Vị trí</th>
                        <th class="py-3 px-2 text-right">Tồn</th>
                        <th class="py-3 px-2 text-right">Giữ xuất</th>
                        <th class="py-3 px-2 text-right">Khóa CL</th>
                        <th class="py-3 px-2 text-right">Khả dụng</th>
                        <th class="py-3 px-2">HSD</th>
                        <th class="py-3 px-2 text-center">QC</th>
                        <th class="py-3 px-3 text-center">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($danhSachTonKho)): ?>
                        <!-- Luồng thay thế 2.2: Không có lô hàng đang tồn trong kho -->
                        <tr>
                            <td colspan="11" class="py-10 text-center">
                                <div class="max-w-md mx-auto space-y-2">
                                    <i class="fa-solid fa-box-open text-2xl text-slate-300 block"></i>
                                    <p class="text-sm font-bold text-slate-800">Hiện không có lô hàng nào tồn</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($danhSachTonKho as $row):
                            $isSelected = (!empty($selectedItem) && $selectedItem['maTonKho'] === $row['maTonKho']);
                            $canPropose = ($row['slKhaDung'] > 0);
                            $dvt = $row['donViTinh'] ?? '';
                        ?>
                            <tr class="transition-colors <?= $isSelected ? 'bg-amber-50/80 font-semibold ring-1 ring-inset ring-amber-300' : 'hover:bg-slate-50' ?>">
                                <td class="py-2.5 px-3 font-mono font-bold text-slate-900 whitespace-nowrap">
                                    <div><?= htmlspecialchars($row['maLo']) ?></div>
                                    <span class="block font-sans text-[10px] font-normal text-slate-500"><?= htmlspecialchars($row['tenLoaiHang']) ?></span>
                                </td>
                                <td class="py-2.5 px-2.5 font-semibold text-slate-900 max-w-[150px]" title="<?= htmlspecialchars($row['tenMatHang']) ?> (Mã: <?= htmlspecialchars($row['maMatHang']) ?>)">
                                    <div class="truncate"><?= htmlspecialchars($row['tenMatHang']) ?></div>
                                </td>
                                <td class="py-2.5 px-2.5 text-slate-800 font-medium max-w-[130px]" title="<?= htmlspecialchars($row['tenKho']) ?>">
                                    <div class="truncate"><?= htmlspecialchars($row['tenKho']) ?></div>
                                </td>
                                <td class="py-2.5 px-2 text-slate-800 font-mono font-semibold whitespace-nowrap" title="<?= htmlspecialchars($row['viTriHienThi']) ?>">
                                    <?= htmlspecialchars($row['maViTri']) ?>
                                </td>
                                <td class="py-2.5 px-2 text-right font-bold text-slate-900 whitespace-nowrap">
                                    <?= number_format($row['slTonThucTe'], 0) ?> <span class="font-normal text-slate-500"><?= htmlspecialchars($dvt) ?></span>
                                </td>
                                <td class="py-2.5 px-2 text-right text-slate-600 whitespace-nowrap">
                                    <?= number_format($row['slDaGiuXuat'], 0) ?>
                                </td>
                                <td class="py-2.5 px-2 text-right whitespace-nowrap <?= $row['slDaKhoaChatLuong'] > 0 ? 'font-bold text-rose-600' : 'text-slate-600' ?>">
                                    <?= number_format($row['slDaKhoaChatLuong'], 0) ?>
                                </td>
                                <td class="py-2.5 px-2 text-right font-bold whitespace-nowrap <?= $canPropose ? 'text-emerald-700' : 'text-slate-400' ?>">
                                    <?= number_format($row['slKhaDung'], 0) ?> <span class="font-normal"><?= htmlspecialchars($dvt) ?></span>
                                </td>
                                <td class="py-2.5 px-2 text-slate-700 whitespace-nowrap">
                                    <?= !empty($row['hanSuDung']) ? date('d/m/Y', strtotime($row['hanSuDung'])) : 'N/A' ?>
                                </td>
                                <td class="py-2.5 px-2 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-slate-800">
                                        <span class="w-1.5 h-1.5 rounded-full <?= ($row['trangThaiQC'] ?? '') === 'Đạt' ? 'bg-emerald-500' : 'bg-amber-500' ?>"></span>
                                        <span><?= htmlspecialchars($row['trangThaiQC'] ?? 'N/A') ?></span>
                                    </span>
                                </td>
                                <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                    <?php if ($canPropose): ?>
                                        <button type="button"
                                            onclick='openProposalForm(<?= json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>)'
                                            class="px-2.5 py-1 rounded-md text-xs font-semibold transition cursor-pointer <?= $isSelected ? 'bg-amber-600 text-white shadow-xs' : 'bg-amber-50 hover:bg-amber-600 text-amber-800 hover:text-white border border-amber-200' ?>">
                                            Lập đề xuất
                                        </button>
                                    <?php else: ?>
                                        <span class="text-[11px] text-slate-400 italic">Đã khóa hết</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- KHỐI 2: FORM LẬP ĐỀ XUẤT XỬ LÝ HÀNG HƯ HỎNG (MỤC 3.4, 3.5 & 5)      -->
    <!-- =================================================================== -->
    <div id="proposalFormSection" class="<?= !empty($selectedItem) ? '' : 'hidden' ?> bg-white rounded-xl border-2 border-amber-500/80 shadow-md overflow-hidden transition-all">
        <div class="px-6 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-amber-50/70">
            <div class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-lg bg-amber-600 text-white flex items-center justify-center shadow-xs shrink-0">
                    <i class="fa-solid fa-file-shield text-base"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">
                        Lập đề xuất xử lý hàng hư hỏng / tiêu hủy
                    </h3>
                    <p class="text-xs text-slate-600">
                        Khóa chất lượng số lượng hàng hỏng tại lô – vị trí đã chọn và gửi đề nghị đến Ban giám đốc phê duyệt
                    </p>
                </div>
            </div>
        </div>

        <!-- Hộp hiển thị lỗi validate / cảnh báo -->
        <div id="proposalErrorBox" class="hidden mx-6 mt-5 p-4 rounded-xl border border-rose-300 bg-rose-50 text-rose-900 flex items-start gap-3">
            <i class="fa-solid fa-circle-xmark text-rose-600 text-lg mt-0.5 shrink-0"></i>
            <div class="flex-1 text-sm">
                <strong class="font-bold block text-rose-950" id="proposalErrorTitle">Dữ liệu không hợp lệ</strong>
                <span class="text-rose-800 text-xs mt-0.5 block" id="proposalErrorMsg"></span>
            </div>
            <button type="button" onclick="hideProposalError()" class="text-rose-400 hover:text-rose-700 p-1">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="formDeXuatXuLy" onsubmit="event.preventDefault(); submitProposalForm();" enctype="multipart/form-data" class="p-6 space-y-6">
            <input type="hidden" id="formMaTonKho" name="maTonKho" value="<?= htmlspecialchars($selectedItem['maTonKho'] ?? '') ?>">
            <input type="hidden" id="formSlKhaDungBanDau" name="slKhaDungBanDau" value="<?= htmlspecialchars((string)($selectedItem['slKhaDung'] ?? '0')) ?>">

            <!-- PHẦN A: THÔNG TIN TỰ ĐỘNG ĐIỀN TỪ CSDL (CHỈ ĐỌC - NỀN XÁM PHÂN BIỆT RÕ VỚI Ô NHẬP) -->
            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                <div class="flex items-center justify-between border-b border-slate-200 pb-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-600 flex items-center gap-1.5">
                        <i class="fa-solid fa-database text-amber-600"></i>
                        <span>Thông tin lô hàng – vị trí (Tự động truy xuất từ CSDL)</span>
                    </span>
                    <span id="displayTrangThaiQC" class="text-xs font-semibold text-emerald-700">
                        QC: <?= htmlspecialchars($selectedItem['trangThaiQC'] ?? 'Đạt') ?>
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5 text-xs">
                    <div>
                        <label class="block text-slate-500 font-medium mb-1">Loại hàng</label>
                        <input type="text" id="displayLoaiHang" disabled value="<?= htmlspecialchars($selectedItem['tenLoaiHang'] ?? '') ?>"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg bg-slate-100 text-slate-800 font-semibold">
                    </div>
                    <div>
                        <label class="block text-slate-500 font-medium mb-1">Mã lô</label>
                        <input type="text" id="displayMaLo" disabled value="<?= htmlspecialchars($selectedItem['maLo'] ?? '') ?>"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg bg-slate-100 text-slate-900 font-mono font-bold">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-slate-500 font-medium mb-1">Tên hàng hóa</label>
                        <input type="text" id="displayTenMatHang" disabled value="<?= htmlspecialchars($selectedItem['tenMatHang'] ?? '') ?>"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg bg-slate-100 text-slate-900 font-semibold">
                    </div>
                    <div>
                        <label class="block text-slate-500 font-medium mb-1">Hạn sử dụng</label>
                        <input type="text" id="displayHanSuDung" disabled value="<?= !empty($selectedItem['hanSuDung']) ? date('d/m/Y', strtotime($selectedItem['hanSuDung'])) : '' ?>"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg bg-slate-100 text-slate-800 font-medium">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-slate-500 font-medium mb-1">Kho lưu trữ</label>
                        <input type="text" id="displayKho" disabled value="<?= !empty($selectedItem) ? htmlspecialchars($selectedItem['tenKho'] . ' (' . $selectedItem['maKho'] . ')') : '' ?>"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg bg-slate-100 text-slate-800 font-semibold">
                    </div>
                    <div>
                        <label class="block text-slate-500 font-medium mb-1">Vị trí kệ</label>
                        <input type="text" id="displayViTri" disabled value="<?= !empty($selectedItem) ? htmlspecialchars($selectedItem['maViTri'] . ' (' . $selectedItem['viTriHienThi'] . ')') : '' ?>"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg bg-slate-100 text-slate-900 font-mono font-semibold">
                    </div>
                    <div>
                        <label class="block text-slate-500 font-medium mb-1">Tồn thực tế / Đã giữ xuất</label>
                        <input type="text" id="displayTonVaGiu" disabled value="<?= !empty($selectedItem) ? (number_format($selectedItem['slTonThucTe'], 0) . ' / ' . number_format($selectedItem['slDaGiuXuat'], 0) . ' ' . $selectedItem['donViTinh']) : '' ?>"
                            class="w-full px-3 py-2 border border-slate-200 rounded-lg bg-slate-100 text-slate-800 font-semibold">
                    </div>
                    <div>
                        <label class="block text-slate-500 font-medium mb-1">Đã khóa CL / Khả dụng</label>
                        <input type="text" id="displayKhoaVaKhaDung" disabled value="<?= !empty($selectedItem) ? (number_format($selectedItem['slDaKhoaChatLuong'], 0) . ' / ' . number_format($selectedItem['slKhaDung'], 0) . ' ' . $selectedItem['donViTinh']) : '' ?>"
                            class="w-full px-3 py-2 border border-emerald-300 rounded-lg bg-emerald-50 text-emerald-800 font-bold">
                    </div>
                </div>
            </div>

            <!-- PHẦN B: THÔNG TIN DO QUẢN LÝ KHO NHẬP (NỀN TRẮNG, CÓ ĐÁNH DẤU BẮT BUỘC *) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 text-sm">
                <!-- 1. Số lượng hàng hỏng cần xử lý -->
                <div class="lg:col-span-4">
                    <label for="inputSoLuongHong" class="block text-slate-700 font-semibold mb-1.5 text-xs">
                        Số lượng hàng hỏng cần xử lý <span id="labelDonViTinh"><?= !empty($selectedItem['donViTinh']) ? '(' . htmlspecialchars($selectedItem['donViTinh']) . ')' : '' ?></span> <span class="text-rose-600">(*)</span>
                    </label>
                    <input type="number" step="any" id="inputSoLuongHong" name="soLuongHong"
                        oninput="markFormDirty(); validateQuantityLive();"
                        placeholder="Nhập số lượng hỏng (> 0)..."
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg bg-white text-slate-900 font-bold text-sm focus:outline-none focus:ring-2 focus:ring-amber-500">
                    <!-- Cảnh báo tức thì khi vượt khả dụng (Mục 4.2 & 5) -->
                    <p id="liveQtyWarning" class="hidden text-xs font-semibold text-rose-600 mt-1">
                        <i class="fa-solid fa-triangle-exclamation mr-1"></i>Số lượng đề xuất vượt quá số lượng hàng khả dụng tại lô–vị trí. Vui lòng kiểm tra lại số lượng.
                    </p>
                </div>

                <!-- 2. Phương án xử lý (Chỉ gồm Tiêu hủy hoặc Chuyển kho lỗi - Mục 3.4) -->
                <div class="lg:col-span-4">
                    <label for="selectPhuongAnXuLy" class="block text-slate-700 font-semibold mb-1.5 text-xs">
                        Phương án xử lý <span class="text-rose-600">(*)</span>
                    </label>
                    <select id="selectPhuongAnXuLy" name="phuongAnXuLy"
                        onchange="markFormDirty(); clearFieldError(this);"
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg bg-white text-slate-900 font-semibold text-sm focus:outline-none focus:ring-2 focus:ring-amber-500">
                        <option value="">-- Chọn phương án xử lý --</option>
                        <option value="Tiêu hủy">Tiêu hủy</option>
                        <option value="Chuyển kho lỗi">Chuyển kho lỗi</option>
                    </select>
                </div>

                <!-- 3. File minh chứng đính kèm (Tùy chọn) -->
                <div class="lg:col-span-4">
                    <label for="inputMinhChung" class="block text-slate-700 font-semibold mb-1.5 text-xs">
                        Đính kèm minh chứng (JPG, PNG, WEBP, PDF ≤ 5MB)
                    </label>
                    <input type="file" id="inputMinhChung" name="minhChung"
                        accept=".jpg,.jpeg,.png,.webp,.pdf"
                        onchange="markFormDirty(); validateFileClient(this);"
                        class="w-full px-3 py-2 border border-slate-300 rounded-lg bg-white text-slate-700 text-xs file:mr-3 file:py-1 file:px-2.5 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-amber-50 file:text-amber-800 hover:file:bg-amber-100">
                </div>

                <!-- 4. Lý do hàng hỏng -->
                <div class="sm:col-span-2 lg:col-span-12">
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="inputLyDoHong" class="block text-slate-700 font-semibold text-xs">
                            Lý do hàng hư hỏng / quá hạn <span class="text-rose-600">(*)</span>
                        </label>
                        <span id="lyDoCharCount" class="text-xs text-slate-400">0 / 255 ký tự</span>
                    </div>
                    <textarea id="inputLyDoHong" name="lyDo" rows="2" maxlength="255"
                        oninput="markFormDirty(); clearFieldError(this); updateLyDoCount(this);"
                        placeholder="Nhập rõ nguyên nhân hàng hỏng (ví dụ: Bao bì móp vỡ khi nâng hạ, ẩm mốc cục bộ, quá hạn bảo quản...)"
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg bg-white text-slate-900 text-sm focus:outline-none focus:ring-2 focus:ring-amber-500"></textarea>
                </div>
            </div>

            <!-- NÚT THAO TÁC: HỦY/THOÁT & TRÌNH PHÊ DUYỆT & KHÓA HÀNG -->
            <div class="pt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div class="text-xs text-slate-500">
                    <i class="fa-solid fa-lock text-amber-600 mr-1"></i>
                    <span>Tồn kho thực tế không bị trừ tại bước lập đề xuất. Hàng đã khóa không thể xuất kho.</span>
                </div>

                <div class="flex items-center gap-3">
                    <button type="button" id="btnCancelProposal" onclick="handleCancelProposal()"
                        class="px-4 py-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold flex items-center gap-2 transition cursor-pointer">
                        <i class="fa-solid fa-xmark"></i>
                        <span>Hủy / Thoát</span>
                    </button>

                    <button type="submit" id="btnSubmitProposal"
                        class="px-5 py-2.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold flex items-center gap-2 shadow-sm transition active:scale-95 cursor-pointer">
                        <i class="fa-solid fa-lock"></i>
                        <span>Trình phê duyệt & Khóa hàng</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- =================================================================== -->
    <!-- KHỐI 3: DANH SÁCH ĐỀ NGHỊ TIÊU HỦY / XỬ LÝ HÀNG HỎNG ĐÃ LẬP         -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-3.5 border-b border-slate-200 flex items-center justify-between bg-slate-50/60">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-clipboard-list text-amber-600 text-base"></i>
                <h3 class="text-sm font-bold text-slate-900 uppercase tracking-tight">
                    ĐỀ NGHỊ TIÊU HỦY & BIÊN BẢN XỬ LÝ HÀNG HỎNG ĐÃ LẬP (<?= mb_strtoupper($tenLoaiTab, 'UTF-8') ?>)
                </h3>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse erp-table text-xs">
                <thead>
                    <tr class="whitespace-nowrap">
                        <th class="py-3 px-3">Mã đề nghị</th>
                        <th class="py-3 px-2.5">Mã biên bản</th>
                        <th class="py-3 px-2.5">Mã lô</th>
                        <th class="py-3 px-2 text-right">SL</th>
                        <th class="py-3 px-2.5">Lý do xử lý</th>
                        <th class="py-3 px-2.5">Người đề nghị</th>
                        <th class="py-3 px-3 text-center">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($danhSachDeNghi)): ?>
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400 text-xs">
                                Chưa có đề nghị xử lý hàng hỏng nào cho loại hàng này.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($danhSachDeNghi as $dn):
                            $isCho = in_array($dn['trangThai'], ['Chờ duyệt', 'Chờ phê duyệt']);
                        ?>
                            <tr class="hover:bg-slate-50">
                                <td class="py-2.5 px-3 font-mono font-bold text-slate-900 whitespace-nowrap"><?= htmlspecialchars($dn['maDeNghi']) ?></td>
                                <td class="py-2.5 px-2.5 font-mono text-slate-700 whitespace-nowrap"><?= htmlspecialchars($dn['maBienBan'] ?? 'N/A') ?></td>
                                <td class="py-2.5 px-2.5 font-mono font-semibold text-slate-900 whitespace-nowrap"><?= htmlspecialchars($dn['maLo']) ?></td>
                                <td class="py-2.5 px-2 text-right font-bold text-rose-700 whitespace-nowrap"><?= number_format((float)$dn['soLuong'], 0) ?></td>
                                <td class="py-2.5 px-2.5 text-slate-700 max-w-[320px]" title="<?= htmlspecialchars($dn['lyDo'] ?? '') ?>">
                                    <div class="truncate"><?= htmlspecialchars($dn['lyDo'] ?? '') ?></div>
                                </td>
                                <td class="py-2.5 px-2.5 text-slate-700 whitespace-nowrap"><?= htmlspecialchars($dn['nguoiDeNghi'] ?? '') ?></td>
                                <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-800">
                                        <span class="w-1.5 h-1.5 rounded-full <?= $isCho ? 'bg-amber-500' : 'bg-emerald-500' ?>"></span>
                                        <span><?= htmlspecialchars($dn['trangThai']) ?></span>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ==================== HỘP THOẠI XÁC NHẬN HỦY THAO TÁC (MỤC 4.1) ==================== -->
<div id="cancelProposalModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-md w-full overflow-hidden">
        <div class="p-6 text-center space-y-3">
            <div class="w-12 h-12 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center mx-auto text-xl">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <h3 class="text-base font-bold text-slate-900">Xác nhận hủy lập đề xuất xử lý?</h3>
            <p class="text-xs text-slate-600 leading-relaxed">
                Hệ thống sẽ đóng biểu mẫu, không lưu biên bản, không tạo đề nghị tiêu hủy và không khóa hàng tồn kho.
            </p>
        </div>
        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
            <button type="button" onclick="closeCancelProposalModal()"
                class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer">
                Tiếp tục nhập
            </button>
            <button type="button" onclick="confirmCancelProposalAction()"
                class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer">
                Đồng ý hủy
            </button>
        </div>
    </div>
</div>

<!-- ==================== JAVASCRIPT XỬ LÝ NGHIỆP VỤ UC 4.4 ==================== -->
<script>
const currentActiveTab = '<?= $isTabTP ? 'TP' : 'NL' ?>';
let isProposalFormDirty = false;
let currentAvailableStock = <?= (float)($selectedItem['slKhaDung'] ?? 0) ?>;

function switchTab(tabCode) {
    window.location.href = 'index.php?page=vDeNghiTieuHuy&tab=' + encodeURIComponent(tabCode);
}

function applyStockFilter() {
    const kho = document.getElementById('filterMaKho') ? document.getElementById('filterMaKho').value.trim() : '';
    const kw = document.getElementById('searchKeyword') ? document.getElementById('searchKeyword').value.trim() : '';

    let url = 'index.php?page=vDeNghiTieuHuy&tab=' + encodeURIComponent(currentActiveTab);
    if (kho) url += '&maKho=' + encodeURIComponent(kho);
    if (kw) url += '&keyword=' + encodeURIComponent(kw);
    window.location.href = url;
}

function markFormDirty() {
    isProposalFormDirty = true;
}

function clearFieldError(el) {
    if (el) {
        el.classList.remove('border-rose-500', 'ring-2', 'ring-rose-200', 'bg-rose-50');
    }
}

function markFieldError(el) {
    if (el) {
        el.classList.add('border-rose-500', 'ring-2', 'ring-rose-200', 'bg-rose-50');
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

// Mở form lập đề xuất và tự động điền thông tin từ bản ghi lô – vị trí (Mục 3.4)
function openProposalForm(rowData) {
    if (!rowData) return;
    hideProposalError();

    const dvt = rowData.donViTinh || '';
    currentAvailableStock = parseFloat(rowData.slKhaDung || '0');

    document.getElementById('formMaTonKho').value = rowData.maTonKho || '';
    document.getElementById('formSlKhaDungBanDau').value = currentAvailableStock;
    document.getElementById('displayLoaiHang').value = rowData.tenLoaiHang || '';
    document.getElementById('displayMaLo').value = rowData.maLo || '';
    document.getElementById('displayTenMatHang').value = rowData.tenMatHang || '';
    document.getElementById('displayHanSuDung').value = rowData.hanSuDung ? rowData.hanSuDung.split('-').reverse().join('/') : 'N/A';
    document.getElementById('displayKho').value = (rowData.tenKho || '') + ' (' + (rowData.maKho || '') + ')';
    document.getElementById('displayViTri').value = (rowData.maViTri || '') + ' (' + (rowData.viTriHienThi || '') + ')';
    document.getElementById('displayTonVaGiu').value = Number(rowData.slTonThucTe || 0).toLocaleString('vi-VN') + ' / ' + Number(rowData.slDaGiuXuat || 0).toLocaleString('vi-VN') + ' ' + dvt;
    document.getElementById('displayKhoaVaKhaDung').value = Number(rowData.slDaKhoaChatLuong || 0).toLocaleString('vi-VN') + ' / ' + Number(rowData.slKhaDung || 0).toLocaleString('vi-VN') + ' ' + dvt;
    document.getElementById('displayTrangThaiQC').textContent = 'QC: ' + (rowData.trangThaiQC || 'Đạt');
    document.getElementById('labelDonViTinh').textContent = dvt ? '(' + dvt + ')' : '';

    // Reset các trường người dùng nhập
    const qtyInput = document.getElementById('inputSoLuongHong');
    const methodSelect = document.getElementById('selectPhuongAnXuLy');
    const reasonInput = document.getElementById('inputLyDoHong');
    const fileInput = document.getElementById('inputMinhChung');
    const warnEl = document.getElementById('liveQtyWarning');

    if (qtyInput) {
        qtyInput.value = '';
        clearFieldError(qtyInput);
    }
    if (methodSelect) {
        methodSelect.value = '';
        clearFieldError(methodSelect);
    }
    if (reasonInput) {
        reasonInput.value = '';
        clearFieldError(reasonInput);
        updateLyDoCount(reasonInput);
    }
    if (fileInput) {
        fileInput.value = '';
        clearFieldError(fileInput);
    }
    if (warnEl) warnEl.classList.add('hidden');

    isProposalFormDirty = false;

    const section = document.getElementById('proposalFormSection');
    if (section) {
        section.classList.remove('hidden');
        section.scrollIntoView({ behavior: 'smooth', block: 'start' });
        setTimeout(() => {
            if (qtyInput) qtyInput.focus();
        }, 300);
    }
}

// Kiểm tra trực tiếp số lượng khi gõ (Mục 4.2 & 5)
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

// Kiểm tra file minh chứng phía Client (Mục 4.4)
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

// Xử lý nút Hủy/Thoát (Mục 4.1)
function handleCancelProposal() {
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
    hideProposalError();
    const section = document.getElementById('proposalFormSection');
    if (section) section.classList.add('hidden');
    isProposalFormDirty = false;
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// Gửi đề xuất xử lý & khóa hàng (Mục 3.5 & 3.6)
function submitProposalForm() {
    hideProposalError();

    const maTonKho = document.getElementById('formMaTonKho')?.value.trim() || '';
    const qtyInput = document.getElementById('inputSoLuongHong');
    const methodSelect = document.getElementById('selectPhuongAnXuLy');
    const reasonInput = document.getElementById('inputLyDoHong');
    const fileInput = document.getElementById('inputMinhChung');

    if (!maTonKho) {
        showProposalError('Chưa chọn lô hàng', 'Vui lòng chọn một lô hàng và vị trí lưu trữ trong bảng tồn kho!');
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
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Đang khóa hàng & trình duyệt...</span>';
    }

    const formEl = document.getElementById('formDeXuatXuLy');
    const formData = new FormData(formEl);
    formData.append('action', 'submitProposal');
    formData.append('csrf_token', window.csrfToken || '');

    fetch('index.php?page=vDeNghiTieuHuy&action=submitProposal', {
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
                window.location.href = 'index.php?page=vDeNghiTieuHuy&tab=' + encodeURIComponent(currentActiveTab);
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
                btn.innerHTML = '<i class="fa-solid fa-lock"></i><span>Trình phê duyệt & Khóa hàng</span>';
            }
        }
    })
    .catch(err => {
        showProposalError('Lỗi kết nối hệ thống', 'Lỗi kết nối. Dữ liệu chưa được lưu.');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-lock"></i><span>Trình phê duyệt & Khóa hàng</span>';
        }
    });
}
</script>
