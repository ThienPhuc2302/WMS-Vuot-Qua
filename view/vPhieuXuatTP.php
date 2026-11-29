<?php
/**
 * =========================================================================
 * VIEW: vPhieuXuatTP.php
 * Chức năng: Lập phiếu xuất thành phẩm
 * Use Case: UC 4.2 - Lập phiếu xuất thành phẩm
 * Phụ trách: Nhân viên kho (Role: VT03 / NhanVienKho)
 * Tài liệu: Module 4 (thi gk/Module4_DacTa_Lop_BSUCBanHanhKeHoachKK.docx)
 * Kiến trúc: Chuẩn BiscuitWMS MVC Layout
 * =========================================================================
 */
$tenNhanVienHienTai = $_SESSION['user']['hoTen'] ?? ($_SESSION['user']['maNV'] ?? 'Nhân viên kho');
$maNhanVienHienTai = $_SESSION['user']['maNV'] ?? '';
?>
<div class="max-w-7xl mx-auto space-y-5 pb-6">

    <!-- HEADER TRANG -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900 flex items-center gap-2.5">
                <i class="fa-solid fa-truck-moving text-amber-600"></i>
                <span>Lập phiếu xuất thành phẩm</span>
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Thực hiện xuất kho thành phẩm theo lệnh điều phối thuộc kho được phân công
            </p>
        </div>

        <div class="flex items-center gap-2.5 self-start sm:self-auto">
            <button type="button" onclick="refreshLatestData()"
                class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold flex items-center gap-2 shadow-xs transition cursor-pointer">
                <i class="fa-solid fa-rotate text-slate-500"></i>
                <span>Làm mới</span>
            </button>
        </div>
    </div>

    <!-- CẢNH BÁO LỖI TRUY CẬP HOẶC LỆNH KHÔNG THUỘC KHO PHÂN CÔNG -->
    <?php if (!empty($errorMessage)): ?>
        <div class="p-4 rounded-xl border border-rose-300 bg-rose-50 text-rose-900 flex items-start gap-3 shadow-xs">
            <i class="fa-solid fa-shield-halved text-rose-600 text-lg mt-0.5 shrink-0"></i>
            <div class="flex-1 text-sm">
                <strong class="font-bold block text-rose-950">Từ chối thực hiện lệnh điều phối</strong>
                <span class="text-rose-800 mt-0.5 block"><?= htmlspecialchars($errorMessage) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <!-- =================================================================== -->
    <!-- KHỐI 1: DANH SÁCH LỆNH ĐIỀU PHỐI XUẤT KHO (MỤC 3)                   -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-3.5 border-b border-slate-200 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-3 bg-slate-50/60">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-list-check text-amber-600 text-base"></i>
                <h2 class="text-base font-bold text-slate-900 uppercase tracking-tight">
                    DANH SÁCH LỆNH ĐIỀU PHỐI XUẤT KHO
                </h2>
            </div>

            <!-- KHU VỰC BỘ LỌC (MỤC 6): Kho được phân công, Trạng thái lệnh, Tìm kiếm -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full lg:w-auto">
                <!-- Bộ lọc 1: Kho được phân công -->
                <select id="filterMaKho" onchange="applyFilterLenh()"
                    class="py-2 px-3 text-xs bg-white border border-slate-300 rounded-lg text-slate-700 font-medium focus:outline-none focus:ring-1 focus:ring-amber-500">
                    <option value="">Tất cả kho được phân công</option>
                    <?php foreach (($danhSachKhoPhanCong ?? []) as $kho): ?>
                        <option value="<?= htmlspecialchars($kho['maKho']) ?>" <?= ($maKhoFilter ?? '') === $kho['maKho'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($kho['tenKho']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <!-- Bộ lọc 2: Trạng thái lệnh -->
                <select id="filterTrangThai" onchange="applyFilterLenh()"
                    class="py-2 px-3 text-xs bg-white border border-slate-300 rounded-lg text-slate-700 font-medium focus:outline-none focus:ring-1 focus:ring-amber-500">
                    <option value="CHO_XUAT" <?= ($trangThaiFilter ?? 'CHO_XUAT') === 'CHO_XUAT' ? 'selected' : '' ?>>Trạng thái: Chờ xuất</option>
                    <option value="DA_HOAN_TAT" <?= ($trangThaiFilter ?? '') === 'DA_HOAN_TAT' ? 'selected' : '' ?>>Trạng thái: Đã hoàn tất</option>
                    <option value="ALL" <?= ($trangThaiFilter ?? '') === 'ALL' ? 'selected' : '' ?>>Tất cả trạng thái</option>
                </select>

                <!-- Bộ lọc 3: Tìm kiếm theo mã lệnh, lô, vị trí hoặc đơn vị nhận -->
                <div class="relative w-full sm:w-64">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" id="searchKeyword" value="<?= htmlspecialchars($keyword ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        onkeydown="if(event.key === 'Enter') applyFilterLenh()"
                        placeholder="Tìm mã lệnh, lô, vị trí, đơn vị nhận..."
                        class="w-full pl-8 pr-7 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-amber-500">
                    <?php if (!empty($keyword)): ?>
                        <button type="button" onclick="document.getElementById('searchKeyword').value=''; applyFilterLenh();"
                            class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer">
                            <i class="fa-solid fa-xmark text-xs"></i>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Bảng Danh sách lệnh điều phối: Chỉ giữ 6 cột thông tin chính, gọn gàng, không dòng phụ -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse erp-table text-sm">
                <thead>
                    <tr>
                        <th class="py-3.5 px-6">Mã lệnh điều phối</th>
                        <th class="py-3.5 px-4">Ngày điều phối</th>
                        <th class="py-3.5 px-4">Kho xuất</th>
                        <th class="py-3.5 px-4">Đơn vị nhận</th>
                        <th class="py-3.5 px-4 text-right">Tổng SL điều phối</th>
                        <th class="py-3.5 px-6 text-center">Trạng thái lệnh</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($danhSachLenh)): ?>
                        <!-- Luồng 2.1: Không có lệnh điều phối chờ xuất -->
                        <tr>
                            <td colspan="6" class="py-10 text-center">
                                <div class="max-w-md mx-auto space-y-2">
                                    <i class="fa-solid fa-box-open text-2xl text-slate-300 block"></i>
                                    <p class="text-sm font-bold text-slate-800">Hiện không có lệnh xuất kho nào cần xử lý</p>
                                    <?php if (($trangThaiFilter ?? 'CHO_XUAT') === 'CHO_XUAT'): ?>
                                        <div>
                                            <button type="button" onclick="document.getElementById('filterTrangThai').value='ALL'; applyFilterLenh();"
                                                class="text-xs text-amber-700 hover:text-amber-800 font-semibold underline cursor-pointer">
                                                Xem các lệnh đã hoàn tất
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($danhSachLenh as $row):
                            $isSelected = ($row['maLenh'] === $selectedMaLenh);
                            $isChoXuat = in_array($row['trangThai'], ['Chờ xuất', 'Chờ xuất kho']);
                        ?>
                            <tr onclick="selectLenh('<?= htmlspecialchars($row['maLenh'], ENT_QUOTES, 'UTF-8') ?>')"
                                class="cursor-pointer transition-colors <?= $isSelected ? 'bg-amber-50/80 font-semibold ring-1 ring-inset ring-amber-300' : 'hover:bg-slate-50' ?>">
                                <td class="py-3.5 px-6 font-mono font-bold text-slate-900">
                                    <div class="flex items-center gap-2">
                                        <?php if ($isSelected): ?>
                                            <span class="w-1.5 h-4 rounded-sm bg-amber-600 shrink-0"></span>
                                        <?php endif; ?>
                                        <span><?= htmlspecialchars($row['maLenh']) ?></span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 text-slate-700">
                                    <?= !empty($row['ngayDieuPhoi']) ? date('d/m/Y H:i', strtotime($row['ngayDieuPhoi'])) : 'N/A' ?>
                                </td>
                                <td class="py-3.5 px-4 text-slate-800 font-medium">
                                    <?= htmlspecialchars($row['tenKho']) ?>
                                </td>
                                <td class="py-3.5 px-4 text-slate-800" title="<?= htmlspecialchars($row['lyDoXuat'] ?? '') ?>">
                                    <?= htmlspecialchars($row['donViYeuCau']) ?>
                                </td>
                                <td class="py-3.5 px-4 text-right font-bold text-slate-900">
                                    <?= number_format((float)$row['tongSoLuongPhanBo'], 0) ?>
                                </td>
                                <td class="py-3.5 px-6 text-center">
                                    <?php if ($isChoXuat): ?>
                                        <span class="inline-flex items-center gap-2 text-sm font-medium text-slate-800">
                                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0"></span>
                                            <span>Chờ xuất</span>
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-2 text-sm font-medium text-slate-800">
                                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
                                            <span>Đã hoàn tất</span>
                                        </span>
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
    <!-- KHỐI 2: CHI TIẾT LỆNH ĐIỀU PHỐI XUẤT KHO (MỤC 4)                    -->
    <!-- =================================================================== -->
    <?php if (!empty($chiTietLenh)):
        $isChoXuat = $chiTietLenh['isChoXuat'];
        $isDaHoanTat = $chiTietLenh['isDaHoanTat'];
        $isDuTonToanBo = $chiTietLenh['isDuTonToanBo'];
        $chiTietList = $chiTietLenh['chiTiet'] ?? [];
    ?>
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <!-- Phần tiêu đề: Chi tiết lệnh điều phối xuất kho: [Mã lệnh], Trạng thái và nút Lập phiếu xuất kho -->
            <div class="px-6 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/70">
                <div class="flex flex-wrap items-center gap-3">
                    <i class="fa-solid fa-clipboard-list text-amber-600 text-lg"></i>
                    <h3 class="text-base font-bold text-slate-900">
                        Chi tiết lệnh điều phối xuất kho: <span class="font-mono text-amber-800"><?= htmlspecialchars($chiTietLenh['maLenh']) ?></span>
                    </h3>
                    <?php if ($isChoXuat): ?>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                            <span>Chờ xuất</span>
                        </span>
                    <?php else: ?>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span>Đã hoàn tất</span>
                        </span>
                    <?php endif; ?>
                </div>

                <div class="flex items-center gap-2.5 self-start sm:self-auto shrink-0">
                    <?php if ($isChoXuat): ?>
                        <button type="button" id="btnToggleExportForm" onclick="openExportFormSection()"
                            class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold flex items-center gap-2 shadow-sm transition active:scale-95 cursor-pointer">
                            <i class="fa-solid fa-file-export"></i>
                            <span>Lập phiếu xuất kho</span>
                        </button>
                    <?php else: ?>
                        <button type="button" onclick="openPrintModal('<?= htmlspecialchars($chiTietLenh['maLenh'], ENT_QUOTES, 'UTF-8') ?>')"
                            class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold flex items-center gap-2 shadow-xs transition cursor-pointer">
                            <i class="fa-solid fa-print text-amber-600"></i>
                            <span>In phiếu xuất kho</span>
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Phần thông tin tóm tắt: Chỉ giữ Kho xuất, Đơn vị nhận, Tổng số lượng điều phối (Mục 4) -->
            <div class="px-6 py-3.5 bg-white border-b border-slate-100 flex flex-wrap items-center justify-between gap-4 text-sm">
                <div class="flex flex-wrap items-center gap-x-8 gap-y-2">
                    <div>
                        <span class="text-slate-500">Kho xuất:</span>
                        <strong class="text-slate-900 ml-1"><?= htmlspecialchars($chiTietLenh['tenKho']) ?></strong>
                    </div>
                    <div>
                        <span class="text-slate-500">Đơn vị nhận:</span>
                        <strong class="text-slate-900 ml-1"><?= htmlspecialchars($chiTietLenh['donViYeuCau']) ?></strong>
                    </div>
                    <div>
                        <span class="text-slate-500">Tổng số lượng điều phối:</span>
                        <strong class="text-amber-800 font-bold ml-1"><?= number_format((float)$chiTietLenh['tongSoLuongPhanBo'], 0) ?></strong>
                    </div>
                </div>

                <!-- Khu vực thông tin tra cứu mở rộng (ẩn gọn, chỉ mở khi cần xem PYC gốc / Lý do xuất) -->
                <details class="text-xs text-slate-500">
                    <summary class="cursor-pointer hover:text-amber-700 font-medium select-none">
                        Thông tin mở rộng
                    </summary>
                    <div class="mt-2 p-3 rounded-lg bg-slate-50 border border-slate-200 text-slate-700 space-y-1">
                        <div>Phiếu yêu cầu gốc: <strong class="font-mono"><?= htmlspecialchars($chiTietLenh['maPhieuYeuCau']) ?></strong></div>
                        <div>Người điều phối: <strong><?= htmlspecialchars($chiTietLenh['tenNguoiDieuPhoi']) ?></strong> (<?= date('d/m/Y H:i', strtotime($chiTietLenh['ngayDieuPhoi'])) ?>)</div>
                        <?php if (!empty($chiTietLenh['lyDoXuat'])): ?>
                            <div>Lý do xuất: <span><?= htmlspecialchars($chiTietLenh['lyDoXuat']) ?></span></div>
                        <?php endif; ?>
                    </div>
                </details>
            </div>

            <!-- Phần chi tiết lô – vị trí: Giữ đúng 7 cột chuẩn theo Mục 4 & 5 -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse erp-table text-sm">
                    <thead>
                        <tr>
                            <th class="py-3.5 px-6 text-center w-14">STT</th>
                            <th class="py-3.5 px-4">Thành phẩm</th>
                            <th class="py-3.5 px-4">Lô thành phẩm</th>
                            <th class="py-3.5 px-4">Hạn sử dụng</th>
                            <th class="py-3.5 px-4">Vị trí lưu trữ</th>
                            <th class="py-3.5 px-4 text-right">Tồn tại vị trí / Đang giữ</th>
                            <th class="py-3.5 px-6 text-right">Số lượng được điều phối</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($chiTietList as $ct): ?>
                            <tr class="<?= !$ct['isDuTon'] && $isChoXuat ? 'bg-rose-50/60' : 'hover:bg-slate-50' ?>">
                                <td class="py-3.5 px-6 text-center font-semibold text-slate-700"><?= $ct['stt'] ?></td>
                                <td class="py-3.5 px-4 font-semibold text-slate-900 whitespace-normal max-w-xs" title="Mã TP: <?= htmlspecialchars($ct['maTP']) ?>">
                                    <?= htmlspecialchars($ct['tenTP']) ?>
                                </td>
                                <td class="py-3.5 px-4 font-mono font-semibold text-slate-900" title="<?= htmlspecialchars($ct['phanXuong'] ?? '') ?>">
                                    <?= htmlspecialchars($ct['maLo']) ?>
                                </td>
                                <td class="py-3.5 px-4 text-slate-700">
                                    <?= !empty($ct['hanSuDung']) ? date('d/m/Y', strtotime($ct['hanSuDung'])) : 'N/A' ?>
                                </td>
                                <td class="py-3.5 px-4 text-slate-800 font-medium" title="Mã vị trí: <?= htmlspecialchars($ct['maViTri']) ?>">
                                    <?= htmlspecialchars($ct['viTriHienThi']) ?>
                                </td>
                                <td class="py-3.5 px-4 text-right">
                                    <span class="font-semibold <?= $ct['isDuTon'] ? 'text-slate-800' : 'text-rose-600 font-bold' ?>">
                                        <?= number_format($ct['slTonHienTai'], 0) ?>
                                    </span>
                                    <span class="text-slate-400 mx-1">/</span>
                                    <span class="text-slate-600"><?= number_format($ct['soLuongTamGiuHienTai'], 0) ?> <?= htmlspecialchars($ct['donViTinh']) ?></span>
                                </td>
                                <td class="py-3.5 px-6 text-right font-bold text-slate-900">
                                    <?= number_format($ct['soLuongPhanBo'], 0) ?> <?= htmlspecialchars($ct['donViTinh']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- =================================================================== -->
        <!-- KHỐI 3: FORM LẬP PHIẾU XUẤT KHO THÀNH PHẨM (Ẩn mặc định, mở khi bấm "Lập phiếu xuất kho") -->
        <!-- =================================================================== -->
        <div id="exportSlipFormSection" class="<?= ($openFormMode || !$isChoXuat || !$isDuTonToanBo) ? '' : 'hidden' ?> bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden transition-all">
            <div class="px-6 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/70">
                <div class="flex items-center gap-2.5">
                    <i class="fa-solid fa-file-invoice text-amber-600 text-lg"></i>
                    <h3 class="text-base font-bold text-slate-900">
                        <?= $isChoXuat ? 'Phiếu xuất kho thành phẩm' : 'Thông tin phiếu xuất kho đã hoàn tất' ?>
                    </h3>
                </div>
                <span class="px-3 py-1 rounded-lg bg-white border border-slate-200 text-xs font-mono font-bold text-slate-800">
                    Mã phiếu: <?= htmlspecialchars($chiTietLenh['maPXK'] ?: $chiTietLenh['maPXKDuKien']) ?>
                </span>
            </div>

            <!-- CẢNH BÁO TỒN KHO RÕ RÀNG KHI KHÔNG ĐỦ TỒN KHẢ DỤNG (LUỒNG 8.1) -->
            <div id="stockShortageAlertBox" class="<?= (!$isDuTonToanBo && $isChoXuat) ? '' : 'hidden' ?> mx-6 mt-5 p-4 rounded-xl border border-rose-300 bg-rose-50 text-rose-900">
                <div class="flex items-start gap-3">
                    <i class="fa-solid fa-triangle-exclamation text-rose-600 text-lg mt-0.5 shrink-0"></i>
                    <div class="flex-1 text-sm">
                        <div class="font-bold text-rose-950">
                            Cảnh báo thiếu hụt tồn kho khả dụng (Từ chối xuất kho)
                        </div>
                        <p class="text-rose-800 text-xs mt-1">
                            Tồn kho khả dụng tại vị trí không đủ đáp ứng lệnh điều phối. Hệ thống không trừ tồn, không giải phóng lượng giữ và đã thông báo Quản lý kho:
                        </p>
                        <ul id="stockShortageList" class="list-disc list-inside mt-1.5 space-y-1 font-semibold text-rose-900 text-xs">
                            <?php foreach (($chiTietLenh['danhSachCanhBaoTon'] ?? []) as $cb): ?>
                                <li><?= htmlspecialchars($cb) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- HỘP HIỂN THỊ LỖI KIỂM TRA SỐ LIỆU (LUỒNG 8.2 / NGOẠI LỆ) -->
            <div id="formValidationErrorBox" class="hidden mx-6 mt-5 p-4 rounded-xl border border-rose-300 bg-rose-50 text-rose-900 flex items-start gap-3">
                <i class="fa-solid fa-circle-xmark text-rose-600 text-lg mt-0.5 shrink-0"></i>
                <div class="flex-1 text-sm">
                    <strong class="font-bold block text-rose-950" id="formValidationErrorTitle">Dữ liệu xuất kho không hợp lệ</strong>
                    <span class="text-rose-800 text-xs mt-0.5 block" id="formValidationErrorMsg"></span>
                </div>
                <button type="button" onclick="hideValidationError()" class="text-rose-400 hover:text-rose-700 p-1">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Form Phiếu Xuất Kho: Tinh gọn, không lặp lại Mã lệnh / Kho xuất / Đơn vị nhận đã có ở trên -->
            <form id="formLapPhieuXuatTP" onsubmit="event.preventDefault(); submitConfirmExport();" class="p-6 space-y-5">
                <input type="hidden" id="inputMaLenh" name="maLenh" value="<?= htmlspecialchars($chiTietLenh['maLenh']) ?>">

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                    <div>
                        <label class="block text-slate-600 font-medium mb-1 text-xs">Người lập phiếu</label>
                        <input type="text" disabled value="<?= htmlspecialchars($chiTietLenh['nguoiXuat'] ?: $tenNhanVienHienTai) ?>"
                            class="w-full px-3.5 py-2 border border-slate-200 rounded-lg bg-slate-50 text-slate-800 font-semibold text-sm">
                    </div>
                    <div>
                        <label class="block text-slate-600 font-medium mb-1 text-xs">Thời gian xuất</label>
                        <input type="text" disabled value="<?= !empty($chiTietLenh['ngayXuatThucTe']) ? date('d/m/Y H:i', strtotime($chiTietLenh['ngayXuatThucTe'])) : date('d/m/Y H:i') ?>"
                            class="w-full px-3.5 py-2 border border-slate-200 rounded-lg bg-slate-50 text-slate-800 font-medium text-sm">
                    </div>
                    <div>
                        <label class="block text-slate-700 font-medium mb-1 text-xs">Ghi chú phiếu xuất</label>
                        <input type="text" id="inputGhiChuPXK" name="ghiChu" <?= !$isChoXuat ? 'disabled' : '' ?>
                            value="<?= htmlspecialchars($chiTietLenh['ghiChuPhieuXuat'] ?: '') ?>"
                            placeholder="Nhập ghi chú xuất kho (nếu có)..."
                            class="w-full px-3.5 py-2 border border-slate-300 rounded-lg text-sm <?= $isChoXuat ? 'bg-white text-slate-900' : 'bg-slate-50 text-slate-600' ?> focus:outline-none focus:ring-1 focus:ring-amber-500">
                    </div>
                </div>

                <!-- Bảng nhập số lượng thực xuất theo từng Lô – Vị trí -->
                <div class="overflow-x-auto border border-slate-200 rounded-xl">
                    <table class="w-full text-left border-collapse erp-table text-sm">
                        <thead>
                            <tr>
                                <th class="py-3 px-4 text-center w-12">STT</th>
                                <th class="py-3 px-4">Thành phẩm</th>
                                <th class="py-3 px-4">Lô thành phẩm</th>
                                <th class="py-3 px-4">Vị trí lưu trữ</th>
                                <th class="py-3 px-4 text-right">SL được điều phối</th>
                                <th class="py-3 px-4 text-right w-48">SL thực xuất (*)</th>
                                <th class="py-3 px-4 text-center">Đối chiếu</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($chiTietList as $ct):
                                $maCT = $ct['maChiTiet'];
                                $slPhanBo = (float)$ct['soLuongPhanBo'];
                            ?>
                                <tr id="rowChiTiet_<?= htmlspecialchars($maCT) ?>" class="<?= !$ct['isDuTon'] && $isChoXuat ? 'bg-rose-50/70' : '' ?>">
                                    <td class="py-3 px-4 text-center font-semibold text-slate-700"><?= $ct['stt'] ?></td>
                                    <td class="py-3 px-4 font-semibold text-slate-900 whitespace-normal max-w-xs">
                                        <?= htmlspecialchars($ct['tenTP']) ?>
                                    </td>
                                    <td class="py-3 px-4 font-mono font-semibold text-slate-900">
                                        <?= htmlspecialchars($ct['maLo']) ?>
                                    </td>
                                    <td class="py-3 px-4 text-slate-800">
                                        <?= htmlspecialchars($ct['viTriHienThi']) ?>
                                    </td>
                                    <td class="py-3 px-4 text-right font-semibold text-slate-900">
                                        <?= number_format($slPhanBo, 0) ?> <?= htmlspecialchars($ct['donViTinh']) ?>
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <input type="number"
                                                step="any"
                                                id="inputThucXuat_<?= htmlspecialchars($maCT) ?>"
                                                name="soLuongThucXuat[<?= htmlspecialchars($maCT) ?>]"
                                                data-machitiet="<?= htmlspecialchars($maCT) ?>"
                                                data-malo="<?= htmlspecialchars($ct['maLo']) ?>"
                                                data-mavitri="<?= htmlspecialchars($ct['maViTri']) ?>"
                                                data-tentp="<?= htmlspecialchars($ct['tenTP']) ?>"
                                                data-dvt="<?= htmlspecialchars($ct['donViTinh']) ?>"
                                                data-phanbo="<?= $slPhanBo ?>"
                                                data-khadung="<?= min($ct['slTonHienTai'], $ct['slKhaDungChoLenh']) ?>"
                                                value="<?= $slPhanBo ?>"
                                                <?= !$isChoXuat ? 'disabled' : '' ?>
                                                oninput="validateRowQuantity(this)"
                                                class="input-thuc-xuat w-28 text-right px-3 py-1.5 border border-slate-300 rounded-lg font-bold text-sm <?= $isChoXuat ? 'bg-white text-slate-900 focus:outline-none focus:ring-2 focus:ring-amber-500' : 'bg-slate-100 text-slate-600' ?>">
                                            <span class="text-xs text-slate-500"><?= htmlspecialchars($ct['donViTinh']) ?></span>
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-center" id="statusCell_<?= htmlspecialchars($maCT) ?>">
                                        <?php if (!$ct['isDuTon'] && $isChoXuat): ?>
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-700">
                                                Thiếu tồn
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                                                Khớp
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="bg-slate-50 border-t border-slate-200 font-bold text-sm text-slate-900">
                                <td colspan="4" class="py-3 px-4 text-right">Tổng cộng thực xuất:</td>
                                <td class="py-3 px-4 text-right"><?= number_format((float)$chiTietLenh['tongSoLuongPhanBo'], 0) ?></td>
                                <td class="py-3 px-4 text-right text-amber-800" id="totalThucXuatDisplay">
                                    <?= number_format((float)$chiTietLenh['tongSoLuongPhanBo'], 0) ?>
                                </td>
                                <td class="py-3 px-4 text-center" id="totalMatchBadge">
                                    <span class="text-emerald-700 text-xs font-bold">Đúng định mức</span>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Nút hành động: Hủy/Thoát và Xác nhận xuất kho -->
                <div class="pt-3 border-t border-slate-200 flex items-center justify-end gap-3">
                    <?php if ($isChoXuat): ?>
                        <button type="button" id="btnCancelExport" onclick="handleCancelExport('<?= htmlspecialchars($chiTietLenh['maLenh'], ENT_QUOTES, 'UTF-8') ?>')"
                            class="px-4 py-2.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold flex items-center gap-2 transition cursor-pointer">
                            <i class="fa-solid fa-xmark"></i>
                            <span>Hủy / Thoát</span>
                        </button>

                        <button type="submit" id="btnConfirmExport"
                            class="px-5 py-2.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold flex items-center gap-2 shadow-sm transition active:scale-95 cursor-pointer">
                            <i class="fa-solid fa-check"></i>
                            <span>Xác nhận xuất kho</span>
                        </button>
                    <?php else: ?>
                        <button type="button" disabled
                            class="px-5 py-2.5 rounded-lg bg-emerald-100 text-emerald-800 border border-emerald-300 text-xs font-bold flex items-center gap-2 cursor-not-allowed">
                            <i class="fa-solid fa-check-double"></i>
                            <span>Đã hoàn tất xuất kho</span>
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<!-- ==================== MODAL XÁC NHẬN HỦY THAO TÁC XUẤT KHO (LUỒNG 7.1) ==================== -->
<div id="cancelConfirmModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-md w-full overflow-hidden">
        <div class="p-6 text-center space-y-3">
            <div class="w-12 h-12 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center mx-auto text-xl">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <h3 class="text-base font-bold text-slate-900">Xác nhận hủy lập phiếu xuất kho?</h3>
            <p class="text-xs text-slate-600 leading-relaxed">
                Hệ thống sẽ đóng biểu mẫu phiếu xuất kho, không lưu dữ liệu và giữ nguyên trạng thái lệnh <strong id="cancelModalMaLenh" class="font-mono text-slate-900"></strong> là <strong>"Chờ xuất"</strong>.
            </p>
        </div>
        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
            <button type="button" onclick="closeCancelModal()"
                class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer">
                Không, tiếp tục
            </button>
            <button type="button" onclick="confirmCancelExportAction()"
                class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer">
                Đồng ý hủy
            </button>
        </div>
    </div>
</div>

<!-- ==================== JAVASCRIPT XỬ LÝ NGHIỆP VỤ UC 4.2 ==================== -->
<script>
// Nút Làm mới: Tải lại dữ liệu mới nhất từ database, giữ bộ lọc hiện tại
function refreshLatestData() {
    applyFilterLenh();
}

// Áp dụng bộ lọc danh sách lệnh điều phối
function applyFilterLenh() {
    const kw = document.getElementById('searchKeyword') ? document.getElementById('searchKeyword').value.trim() : '';
    const tt = document.getElementById('filterTrangThai') ? document.getElementById('filterTrangThai').value.trim() : 'CHO_XUAT';
    const kho = document.getElementById('filterMaKho') ? document.getElementById('filterMaKho').value.trim() : '';

    let url = 'index.php?page=vPhieuXuatTP';
    const params = [];
    if (tt) params.push('trangThai=' + encodeURIComponent(tt));
    if (kho) params.push('maKho=' + encodeURIComponent(kho));
    if (kw) params.push('keyword=' + encodeURIComponent(kw));

    if (params.length > 0) {
        url += '&' + params.join('&');
    }
    window.location.href = url;
}

// Chọn 1 lệnh điều phối để xem chi tiết
function selectLenh(maLenh, scrollToForm = false) {
    if (!maLenh) return;
    const kw = document.getElementById('searchKeyword') ? document.getElementById('searchKeyword').value.trim() : '';
    const tt = document.getElementById('filterTrangThai') ? document.getElementById('filterTrangThai').value.trim() : 'CHO_XUAT';
    const kho = document.getElementById('filterMaKho') ? document.getElementById('filterMaKho').value.trim() : '';

    let url = 'index.php?page=vPhieuXuatTP&lenh=' + encodeURIComponent(maLenh);
    if (tt) url += '&trangThai=' + encodeURIComponent(tt);
    if (kho) url += '&maKho=' + encodeURIComponent(kho);
    if (kw) url += '&keyword=' + encodeURIComponent(kw);
    if (scrollToForm) url += '&mode=form';

    window.location.href = url;
}

// Mở Form lập phiếu xuất kho khi bấm "Lập phiếu xuất kho"
function openExportFormSection() {
    const section = document.getElementById('exportSlipFormSection');
    if (section) {
        section.classList.remove('hidden');
        section.scrollIntoView({ behavior: 'smooth', block: 'start' });
        const firstInput = section.querySelector('.input-thuc-xuat:not([disabled])');
        if (firstInput) {
            setTimeout(() => firstInput.focus(), 300);
        }
    }
}

function escapeHtmlPrintTP(val) {
    return String(val ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

// Hiển thị lỗi kiểm tra dữ liệu (Luồng 8.2)
function showValidationError(title, message) {
    const box = document.getElementById('formValidationErrorBox');
    const titleEl = document.getElementById('formValidationErrorTitle');
    const msgEl = document.getElementById('formValidationErrorMsg');
    if (box && titleEl && msgEl) {
        titleEl.textContent = title || 'Dữ liệu xuất kho không hợp lệ';
        msgEl.textContent = message || '';
        box.classList.remove('hidden');
        box.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
    if (typeof showToast === 'function') {
        showToast(message, 'error');
    }
}

function hideValidationError() {
    const box = document.getElementById('formValidationErrorBox');
    if (box) box.classList.add('hidden');
}

// Kiểm tra trực tiếp từng dòng số lượng thực xuất khi người dùng nhập
function validateRowQuantity(inputEl) {
    if (!inputEl) return true;
    const maCT = inputEl.dataset.machitiet;
    const slPhanBo = parseFloat(inputEl.dataset.phanbo || '0');
    const slKhaDung = parseFloat(inputEl.dataset.khadung || '0');
    const rawVal = inputEl.value.trim();
    const statusCell = document.getElementById('statusCell_' + maCT);

    let isValid = true;
    let statusHtml = '';

    if (rawVal === '' || isNaN(rawVal)) {
        isValid = false;
        statusHtml = '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-700">Chưa nhập</span>';
        inputEl.classList.add('border-rose-500', 'bg-rose-50');
    } else {
        const val = parseFloat(rawVal);
        if (val <= 0) {
            isValid = false;
            statusHtml = '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-700">Phải > 0</span>';
            inputEl.classList.add('border-rose-500', 'bg-rose-50');
        } else if (Math.abs(val - slPhanBo) > 0.001) {
            isValid = false;
            statusHtml = '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-700">Không khớp</span>';
            inputEl.classList.add('border-rose-500', 'bg-rose-50');
        } else if (slKhaDung < slPhanBo) {
            isValid = false;
            statusHtml = '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-700">Thiếu tồn</span>';
            inputEl.classList.remove('border-rose-500', 'bg-rose-50');
        } else {
            statusHtml = '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">Khớp</span>';
            inputEl.classList.remove('border-rose-500', 'bg-rose-50');
        }
    }

    if (statusCell) {
        statusCell.innerHTML = statusHtml;
    }

    updateTotalThucXuatSummary();
    return isValid;
}

// Cập nhật tổng số lượng thực xuất ở dòng chân bảng
function updateTotalThucXuatSummary() {
    const inputs = document.querySelectorAll('.input-thuc-xuat');
    let totalThuc = 0;
    let totalPhanBo = 0;
    let allMatched = true;

    inputs.forEach(inp => {
        const pb = parseFloat(inp.dataset.phanbo || '0');
        const val = parseFloat(inp.value || '0');
        totalPhanBo += pb;
        if (!isNaN(val) && val > 0) {
            totalThuc += val;
        }
        if (inp.value.trim() === '' || isNaN(val) || val <= 0 || Math.abs(val - pb) > 0.001) {
            allMatched = false;
        }
    });

    const totalDisplay = document.getElementById('totalThucXuatDisplay');
    const badge = document.getElementById('totalMatchBadge');
    if (totalDisplay) {
        totalDisplay.textContent = totalThuc.toLocaleString('vi-VN');
    }
    if (badge) {
        if (allMatched && Math.abs(totalThuc - totalPhanBo) <= 0.001) {
            badge.innerHTML = '<span class="text-emerald-700 text-xs font-bold">Đúng định mức</span>';
        } else {
            badge.innerHTML = '<span class="text-rose-600 text-xs font-bold">Lệch điều phối</span>';
        }
    }
}

// Khôi phục toàn bộ ô nhập về đúng số lượng điều phối
function resetQuantitiesToAllocated() {
    hideValidationError();
    const inputs = document.querySelectorAll('.input-thuc-xuat');
    inputs.forEach(inp => {
        inp.value = inp.dataset.phanbo;
        validateRowQuantity(inp);
    });
}

// Xử lý nút Hủy / Thoát (Luồng 7.1)
function handleCancelExport(maLenh) {
    const modal = document.getElementById('cancelConfirmModal');
    const label = document.getElementById('cancelModalMaLenh');
    if (label) label.textContent = maLenh || '';
    if (modal) {
        modal.classList.remove('hidden');
    }
}

function closeCancelModal() {
    const modal = document.getElementById('cancelConfirmModal');
    if (modal) modal.classList.add('hidden');
}

function confirmCancelExportAction() {
    closeCancelModal();
    hideValidationError();
    resetQuantitiesToAllocated();
    const section = document.getElementById('exportSlipFormSection');
    if (section) {
        section.classList.add('hidden');
    }
    window.scrollTo({ top: 0, behavior: 'smooth' });
    if (typeof showToast === 'function') {
        showToast('Đã hủy lập phiếu xuất kho. Lệnh điều phối vẫn ở trạng thái "Chờ xuất".', 'info');
    }
}

// Xử lý bấm "Xác nhận xuất kho" (Mục 3.4)
function submitConfirmExport() {
    hideValidationError();

    const maLenhEl = document.getElementById('inputMaLenh');
    const maLenh = maLenhEl ? maLenhEl.value.trim() : '';
    if (!maLenh) {
        showValidationError('Thiếu thông tin lệnh', 'Không tìm thấy mã lệnh điều phối cần xuất kho!');
        return;
    }

    const inputs = document.querySelectorAll('.input-thuc-xuat');
    const soLuongMap = {};

    for (let i = 0; i < inputs.length; i++) {
        const inp = inputs[i];
        const maCT = inp.dataset.machitiet;
        const maLo = inp.dataset.malo;
        const maViTri = inp.dataset.mavitri;
        const dvt = inp.dataset.dvt || 'sp';
        const slPhanBo = parseFloat(inp.dataset.phanbo || '0');
        const rawVal = inp.value.trim();

        if (rawVal === '' || isNaN(rawVal)) {
            inp.focus();
            validateRowQuantity(inp);
            showValidationError(
                'Số lượng thực xuất không hợp lệ',
                `Vui lòng nhập số lượng thực xuất hợp lệ cho lô ${maLo} tại vị trí ${maViTri}!`
            );
            return;
        }

        const val = parseFloat(rawVal);
        if (val <= 0) {
            inp.focus();
            validateRowQuantity(inp);
            showValidationError(
                'Số lượng thực xuất phải là số dương',
                `Số lượng thực xuất tại lô ${maLo} (Vị trí ${maViTri}) phải lớn hơn 0!`
            );
            return;
        }

        if (Math.abs(val - slPhanBo) > 0.001) {
            inp.focus();
            validateRowQuantity(inp);
            showValidationError(
                'Số lượng thực xuất không khớp điều phối',
                `Số lượng thực xuất tại lô ${maLo} (Vị trí ${maViTri}) là ${val.toLocaleString('vi-VN')} ${dvt}, không khớp với số lượng điều phối (${slPhanBo.toLocaleString('vi-VN')} ${dvt}).`
            );
            return;
        }

        soLuongMap[maCT] = val;
    }

    const ghiChu = document.getElementById('inputGhiChuPXK') ? document.getElementById('inputGhiChuPXK').value.trim() : '';
    const btn = document.getElementById('btnConfirmExport');

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Đang xử lý...</span>';
    }

    const formData = new FormData();
    formData.append('action', 'confirmExport');
    formData.append('maLenh', maLenh);
    formData.append('ghiChu', ghiChu);
    formData.append('soLuongThucXuatJson', JSON.stringify(soLuongMap));
    formData.append('csrf_token', window.csrfToken || '');

    fetch('index.php?page=vPhieuXuatTP&action=confirmExport', {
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
                showToast(data.message || 'Xác nhận xuất kho thành phẩm thành công!', 'success');
            }
            setTimeout(() => {
                window.location.href = 'index.php?page=vPhieuXuatTP&trangThai=ALL&lenh=' + encodeURIComponent(maLenh);
            }, 1200);
        } else {
            if (data.errorCode === 'INSUFFICIENT_STOCK') {
                const alertBox = document.getElementById('stockShortageAlertBox');
                const listEl = document.getElementById('stockShortageList');
                if (alertBox) {
                    alertBox.classList.remove('hidden');
                    if (listEl && Array.isArray(data.shortageDetails)) {
                        listEl.innerHTML = data.shortageDetails.map(item => `<li>${escapeHtmlPrintTP(item)}</li>`).join('');
                    }
                    alertBox.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                if (typeof showToast === 'function') {
                    showToast(data.message, 'error');
                }
            } else if (data.errorCode === 'ALREADY_PROCESSED' || data.requireReload) {
                showValidationError('Lệnh đã được xử lý trước đó', data.message);
                setTimeout(() => {
                    window.location.reload();
                }, 1800);
            } else {
                showValidationError('Không thể xác nhận xuất kho', data.message || 'Đã xảy ra lỗi khi xác nhận xuất kho!');
            }

            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-check"></i><span>Xác nhận xuất kho</span>';
            }
        }
    })
    .catch(err => {
        showValidationError(
            'Lỗi kết nối hệ thống',
            'Không thể kết nối đến máy chủ khi lưu phiếu xuất kho. Dữ liệu tồn kho được bảo toàn: ' + err.message
        );
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-check"></i><span>Xác nhận xuất kho</span>';
        }
    });
}

// Mở modal xem trước và in Phiếu xuất kho khổ A4
function openPrintModal(maLenh) {
    const modal = document.getElementById('printModal');
    const body = document.getElementById('printModalBody');
    if (!modal || !body) {
        window.print();
        return;
    }

    body.innerHTML = '<div class="py-12 text-center text-slate-500"><i class="fa-solid fa-spinner fa-spin text-2xl mb-2"></i><br>Đang tải dữ liệu Phiếu xuất kho...</div>';
    modal.classList.remove('hidden');

    fetch('index.php?page=vPhieuXuatTP&action=getPrintData&maLenh=' + encodeURIComponent(maLenh), {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(res => {
        if (!res.success || !res.data) {
            body.innerHTML = '<div class="p-6 text-center text-rose-600 font-bold">' + escapeHtmlPrintTP(res.message || 'Không thể tải dữ liệu in!') + '</div>';
            return;
        }
        const d = res.data;
        let rowsHtml = '';
        let tongSL = 0;
        (d.chiTiet || []).forEach(ct => {
            tongSL += parseFloat(ct.soLuongPhanBo || 0);
            rowsHtml += `
                <tr class="border-b border-slate-300">
                    <td class="p-2 border-r border-slate-300 text-center">${escapeHtmlPrintTP(ct.stt)}</td>
                    <td class="p-2 border-r border-slate-300 font-semibold">${escapeHtmlPrintTP(ct.tenTP)}</td>
                    <td class="p-2 border-r border-slate-300 font-mono">${escapeHtmlPrintTP(ct.maLo)}</td>
                    <td class="p-2 border-r border-slate-300 text-center">${escapeHtmlPrintTP(ct.hanSuDung ? ct.hanSuDung.split('-').reverse().join('/') : '')}</td>
                    <td class="p-2 border-r border-slate-300">${escapeHtmlPrintTP(ct.viTriHienThi)} (${escapeHtmlPrintTP(ct.maViTri)})</td>
                    <td class="p-2 border-r border-slate-300 text-right">${parseFloat(ct.soLuongPhanBo).toLocaleString('vi-VN')} ${escapeHtmlPrintTP(ct.donViTinh)}</td>
                    <td class="p-2 text-right font-bold">${parseFloat(ct.soLuongCanThucXuat).toLocaleString('vi-VN')} ${escapeHtmlPrintTP(ct.donViTinh)}</td>
                </tr>
            `;
        });

        body.innerHTML = `
            <div class="bg-white p-8 w-full max-w-2xl text-slate-800 text-xs font-sans shadow-sm border border-slate-300">
                <div class="flex justify-between items-start border-b border-slate-300 pb-4 mb-4">
                    <div>
                        <h2 class="text-sm font-bold uppercase text-slate-900">CÔNG TY CỔ PHẦN BÁNH KẸO BISCUITWMS</h2>
                        <p class="text-[11px] text-slate-500">Hệ thống Quản lý Kho Thành Phẩm Nhà Máy Bánh Quy</p>
                    </div>
                    <div class="text-right font-mono text-[11px]">
                        <p>Mã PXK: <strong>${escapeHtmlPrintTP(d.maPXK || d.maPXKDuKien)}</strong></p>
                        <p>Mã Lệnh: <strong>${escapeHtmlPrintTP(d.maLenh)}</strong></p>
                    </div>
                </div>
                <div class="text-center my-4">
                    <h1 class="text-base font-extrabold uppercase text-slate-900">PHIẾU XUẤT KHO THÀNH PHẨM</h1>
                    <p class="text-[11px] text-slate-500 italic">Ngày xuất: ${escapeHtmlPrintTP(d.ngayXuatThucTe || new Date().toLocaleString('vi-VN'))}</p>
                </div>
                <div class="grid grid-cols-2 gap-2 p-3 bg-slate-50 rounded-lg border border-slate-200 mb-4 text-[11px]">
                    <div>
                        <p>Đơn vị nhận: <strong>${escapeHtmlPrintTP(d.donViYeuCau || '')}</strong></p>
                        <p class="mt-1">Lý do xuất: <span>${escapeHtmlPrintTP(d.lyDoXuat || '')}</span></p>
                    </div>
                    <div>
                        <p>Kho xuất: <strong>${escapeHtmlPrintTP(d.tenKho)} (${escapeHtmlPrintTP(d.maKho)})</strong></p>
                        <p class="mt-1">Nhân viên xuất kho: <strong>${d.nguoiXuat ? escapeHtmlPrintTP(d.nguoiXuat) : '<?= htmlspecialchars($tenNhanVienHienTai, ENT_QUOTES, 'UTF-8') ?>'}</strong></p>
                    </div>
                </div>
                <table class="w-full text-left border-collapse border border-slate-300 text-[11px] mb-6">
                    <thead>
                        <tr class="bg-slate-100 font-bold border-b border-slate-300">
                            <th class="p-2 border-r border-slate-300 text-center">STT</th>
                            <th class="p-2 border-r border-slate-300">Thành phẩm</th>
                            <th class="p-2 border-r border-slate-300">Mã lô TP</th>
                            <th class="p-2 border-r border-slate-300 text-center">HSD</th>
                            <th class="p-2 border-r border-slate-300">Vị trí kệ</th>
                            <th class="p-2 border-r border-slate-300 text-right">SL điều phối</th>
                            <th class="p-2 text-right">SL thực xuất</th>
                        </tr>
                    </thead>
                    <tbody>${rowsHtml}</tbody>
                    <tfoot>
                        <tr class="bg-slate-50 font-bold">
                            <td colspan="6" class="p-2 border-r border-slate-300 text-right">TỔNG CỘNG THỰC XUẤT:</td>
                            <td class="p-2 text-right">${tongSL.toLocaleString('vi-VN')} sp</td>
                        </tr>
                    </tfoot>
                </table>
                <div class="grid grid-cols-3 text-center text-[11px] pt-4 pb-10">
                    <div><strong>Người lập phiếu</strong><br><span class="text-slate-400">(Ký, ghi rõ họ tên)</span></div>
                    <div><strong>Người nhận hàng</strong><br><span class="text-slate-400">(Ký, ghi rõ họ tên)</span></div>
                    <div><strong>Quản lý kho</strong><br><span class="text-slate-400">(Ký, ghi rõ họ tên)</span></div>
                </div>
            </div>
        `;
    })
    .catch(err => {
        body.innerHTML = '<div class="p-6 text-center text-rose-600 font-bold">Lỗi tải bản in: ' + escapeHtmlPrintTP(err.message) + '</div>';
    });
}

function closePrintModal() {
    const modal = document.getElementById('printModal');
    if (modal) modal.classList.add('hidden');
}

<?php if (!empty($openFormMode)): ?>
document.addEventListener('DOMContentLoaded', function() {
    openExportFormSection();
});
<?php endif; ?>
</script>
