<?php
/**
 * =========================================================================
 * VIEW: vPhieuXuatTPChiTiet.php
 * Chức năng: Trang riêng Chi tiết lệnh điều phối & Lập phiếu xuất thành phẩm (UC 4.2)
 * Phụ trách: Nhân viên kho (Role: VT03 / NhanVienKho)
 * Kiến trúc: Chuẩn BiscuitWMS MVC Layout
 * =========================================================================
 */
$tenNhanVienHienTai = $_SESSION['user']['hoTen'] ?? ($_SESSION['user']['maNV'] ?? 'Nhân viên kho');
$maNhanVienHienTai = $_SESSION['user']['maNV'] ?? '';
$backUrl = $backUrl ?? 'index.php?page=vPhieuXuatTP';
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
                    Chi tiết lệnh điều phối &amp; Lập phiếu xuất kho
                </h1>
            </div>
        </div>
    </div>

    <?php if (!empty($errorMessage) || empty($chiTietLenh)): ?>
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-10 text-center">
            <i class="fa-solid fa-shield-halved text-3xl text-rose-500 mb-3 block"></i>
            <p class="text-sm font-semibold text-slate-800">
                <?= htmlspecialchars($errorMessage ?? 'Không tìm thấy thông tin lệnh điều phối xuất kho.') ?>
            </p>
            <div class="mt-4">
                <a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold transition">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Quay lại danh sách</span>
                </a>
            </div>
        </div>
    <?php else:
        $isChoXuat = $chiTietLenh['isChoXuat'];
        $isDaHoanTat = $chiTietLenh['isDaHoanTat'];
        $isDuTonToanBo = $chiTietLenh['isDuTonToanBo'];
        $chiTietList = $chiTietLenh['chiTiet'] ?? [];
    ?>
        <!-- KHỐI 1: CHI TIẾT LỆNH ĐIỀU PHỐI XUẤT KHO -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/70">
                <div class="flex flex-wrap items-center gap-3">
                    <i class="fa-solid fa-clipboard-list text-amber-600 text-lg"></i>
                    <h2 class="text-base font-bold text-slate-900">
                        Lệnh điều phối: <span class="font-mono text-slate-900"><?= htmlspecialchars($chiTietLenh['maLenh']) ?></span>
                    </h2>
                    <?php if ($isChoXuat): ?>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-amber-50 text-amber-800 border border-amber-200">
                            Chờ xuất
                        </span>
                    <?php else: ?>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">
                            Đã hoàn tất
                        </span>
                    <?php endif; ?>
                </div>

                <div class="flex items-center gap-2.5 self-start sm:self-auto shrink-0">
                    <?php if ($isChoXuat): ?>
                        <button type="button" id="btnToggleExportForm" onclick="openExportFormSection()"
                            class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold flex items-center gap-2 shadow-sm transition active:scale-95 cursor-pointer">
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

            <!-- Thông tin tóm tắt -->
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
                        <strong class="text-slate-900 font-bold ml-1"><?= number_format((float)$chiTietLenh['tongSoLuongPhanBo'], 0) ?></strong>
                    </div>
                </div>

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

            <!-- Bảng chi tiết lô – vị trí -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse erp-table text-xs table-fixed">
                    <thead>
                        <tr class="bg-slate-100/80 text-slate-700 uppercase font-semibold text-[11px] tracking-wider border-b border-slate-200 whitespace-nowrap">
                            <th class="py-3 px-3 text-center w-[5%]">STT</th>
                            <th class="py-3 px-3 w-[24%]">Thành phẩm</th>
                            <th class="py-3 px-3 w-[17%]">Lô TP</th>
                            <th class="py-3 px-3 w-[10%]">HSD</th>
                            <th class="py-3 px-3 w-[19%]">Vị trí lưu trữ</th>
                            <th class="py-3 px-3 text-right w-[13%]">Tồn / Giữ</th>
                            <th class="py-3 px-4 text-right w-[12%]">SL điều phối</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($chiTietList as $ct): ?>
                            <tr class="<?= !$ct['isDuTon'] && $isChoXuat ? 'bg-rose-50/60' : 'hover:bg-slate-50' ?>">
                                <td class="py-3 px-3 text-center font-semibold text-slate-700"><?= $ct['stt'] ?></td>
                                <td class="py-3 px-3 font-semibold text-slate-900 truncate" title="<?= htmlspecialchars($ct['tenTP']) ?> (Mã TP: <?= htmlspecialchars($ct['maTP']) ?>)">
                                    <?= htmlspecialchars($ct['tenTP']) ?>
                                </td>
                                <td class="py-3 px-3 font-mono font-semibold text-slate-900 truncate" title="<?= htmlspecialchars($ct['maLo']) ?>">
                                    <?= htmlspecialchars($ct['maLo']) ?>
                                </td>
                                <td class="py-3 px-3 text-slate-700 whitespace-nowrap">
                                    <?= !empty($ct['hanSuDung']) ? date('d/m/Y', strtotime($ct['hanSuDung'])) : 'N/A' ?>
                                </td>
                                <td class="py-3 px-3 text-slate-800 truncate" title="<?= htmlspecialchars($ct['viTriHienThi']) ?> (<?= htmlspecialchars($ct['maViTri']) ?>)">
                                    <?= htmlspecialchars($ct['viTriHienThi']) ?>
                                </td>
                                <td class="py-3 px-3 text-right whitespace-nowrap">
                                    <span class="font-semibold <?= $ct['isDuTon'] ? 'text-slate-800' : 'text-rose-600 font-bold' ?>">
                                        <?= number_format($ct['slTonHienTai'], 0) ?>
                                    </span>
                                    <span class="text-slate-400 mx-0.5">/</span>
                                    <span class="text-slate-600"><?= number_format($ct['soLuongTamGiuHienTai'], 0) ?> <?= htmlspecialchars($ct['donViTinh']) ?></span>
                                </td>
                                <td class="py-3 px-4 text-right font-bold text-slate-900 whitespace-nowrap">
                                    <?= number_format($ct['soLuongPhanBo'], 0) ?> <?= htmlspecialchars($ct['donViTinh']) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- KHỐI 2: FORM LẬP PHIẾU XUẤT KHO THÀNH PHẨM -->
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

            <!-- CẢNH BÁO TỒN KHO KHI KHÔNG ĐỦ TỒN KHẢ DỤNG -->
            <div id="stockShortageAlertBox" class="<?= (!$isDuTonToanBo && $isChoXuat) ? '' : 'hidden' ?> mx-6 mt-4 p-3.5 rounded-lg border border-rose-200 bg-rose-50/70 text-rose-900">
                <div class="flex items-start gap-2.5">
                    <i class="fa-solid fa-triangle-exclamation text-rose-600 text-sm mt-0.5 shrink-0"></i>
                    <div class="flex-1 text-xs">
                        <div class="font-semibold text-rose-900">
                            Không đủ tồn kho khả dụng để xuất
                        </div>
                        <ul id="stockShortageList" class="list-disc list-inside mt-1 space-y-0.5 text-rose-800">
                            <?php foreach (($chiTietLenh['danhSachCanhBaoTon'] ?? []) as $cb): ?>
                                <li><?= htmlspecialchars($cb) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- HỘP HIỂN THỊ LỖI KIỂM TRA SỐ LIỆU -->
            <div id="formValidationErrorBox" class="hidden mx-6 mt-5 p-4 rounded-xl border border-rose-200 bg-rose-50/80 text-rose-900 flex items-start gap-3">
                <i class="fa-solid fa-circle-xmark text-rose-600 text-lg mt-0.5 shrink-0"></i>
                <div class="flex-1 text-sm">
                    <strong class="font-bold block text-rose-950" id="formValidationErrorTitle">Dữ liệu xuất kho không hợp lệ</strong>
                    <span class="text-rose-800 text-xs mt-0.5 block" id="formValidationErrorMsg"></span>
                </div>
                <button type="button" onclick="hideValidationError()" class="text-rose-400 hover:text-rose-700 p-1 cursor-pointer">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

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
                    <table class="w-full text-left border-collapse erp-table text-xs table-fixed">
                        <thead>
                            <tr class="bg-slate-100/80 text-slate-700 uppercase font-semibold text-[11px] tracking-wider border-b border-slate-200 whitespace-nowrap">
                                <th class="py-3 px-3 text-center w-[5%]">STT</th>
                                <th class="py-3 px-3 w-[23%]">Thành phẩm</th>
                                <th class="py-3 px-3 w-[16%]">Lô TP</th>
                                <th class="py-3 px-3 w-[18%]">Vị trí lưu trữ</th>
                                <th class="py-3 px-3 text-right w-[11%]">SL điều phối</th>
                                <th class="py-3 px-3 text-right w-[17%]">SL thực xuất (*)</th>
                                <th class="py-3 px-3 text-center w-[10%]">Đối chiếu</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($chiTietList as $ct):
                                $maCT = $ct['maChiTiet'];
                                $slPhanBo = (float)$ct['soLuongPhanBo'];
                            ?>
                                <tr id="rowChiTiet_<?= htmlspecialchars($maCT) ?>" class="<?= !$ct['isDuTon'] && $isChoXuat ? 'bg-rose-50/70' : '' ?>">
                                    <td class="py-3 px-3 text-center font-semibold text-slate-700"><?= $ct['stt'] ?></td>
                                    <td class="py-3 px-3 font-semibold text-slate-900 truncate" title="<?= htmlspecialchars($ct['tenTP']) ?>">
                                        <?= htmlspecialchars($ct['tenTP']) ?>
                                    </td>
                                    <td class="py-3 px-3 font-mono font-semibold text-slate-900 truncate" title="<?= htmlspecialchars($ct['maLo']) ?>">
                                        <?= htmlspecialchars($ct['maLo']) ?>
                                    </td>
                                    <td class="py-3 px-3 text-slate-800 truncate" title="<?= htmlspecialchars($ct['viTriHienThi']) ?>">
                                        <?= htmlspecialchars($ct['viTriHienThi']) ?>
                                    </td>
                                    <td class="py-3 px-3 text-right font-semibold text-slate-900 whitespace-nowrap">
                                        <?= number_format($slPhanBo, 0) ?> <?= htmlspecialchars($ct['donViTinh']) ?>
                                    </td>
                                    <td class="py-3 px-3 text-right">
                                        <div class="flex items-center justify-end gap-1">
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
                                                class="input-thuc-xuat w-20 text-right px-2 py-1 border border-slate-300 rounded-md font-bold text-xs <?= $isChoXuat ? 'bg-white text-slate-900 focus:outline-none focus:ring-1 focus:ring-amber-500' : 'bg-slate-100 text-slate-600' ?>">
                                            <span class="text-[11px] text-slate-500"><?= htmlspecialchars($ct['donViTinh']) ?></span>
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
                                <td class="py-3 px-4 text-right text-slate-900" id="totalThucXuatDisplay">
                                    <?= number_format((float)$chiTietLenh['tongSoLuongPhanBo'], 0) ?>
                                </td>
                                <td class="py-3 px-4 text-center" id="totalMatchBadge">
                                    <span class="text-emerald-700 text-xs font-bold">Đúng định mức</span>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- Nút hành động -->
                <?php $disableActions = ($isChoXuat && !$isDuTonToanBo); ?>
                <div class="pt-3 border-t border-slate-200 flex flex-wrap items-center justify-end gap-3">
                    <button type="button" <?= $disableActions ? 'disabled title="Không đủ tồn kho khả dụng"' : 'onclick="openPrintModal(\'' . htmlspecialchars($chiTietLenh['maLenh'], ENT_QUOTES, 'UTF-8') . '\')"' ?>
                        class="px-4 py-2 rounded-lg border text-xs font-semibold flex items-center gap-2 transition <?= $disableActions ? 'border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed' : 'border-slate-300 bg-white hover:bg-slate-50 text-slate-700 shadow-xs cursor-pointer' ?>">
                        <i class="fa-solid fa-print <?= $disableActions ? 'text-slate-400' : 'text-amber-600' ?>"></i>
                        <span>In phiếu xuất kho</span>
                    </button>
                    <?php if ($isChoXuat): ?>
                        <button type="button" id="btnCancelExport" onclick="handleCancelExport('<?= htmlspecialchars($chiTietLenh['maLenh'], ENT_QUOTES, 'UTF-8') ?>')"
                            class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold flex items-center gap-2 transition cursor-pointer">
                            <i class="fa-solid fa-xmark"></i>
                            <span>Hủy / Thoát</span>
                        </button>

                        <?php if ($isDuTonToanBo): ?>
                            <button type="submit" id="btnConfirmExport"
                                class="px-5 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold flex items-center gap-2 shadow-sm transition active:scale-95 cursor-pointer">
                                <i class="fa-solid fa-check"></i>
                                <span>Xác nhận xuất kho</span>
                            </button>
                        <?php else: ?>
                            <button type="button" id="btnConfirmExport" disabled
                                title="Không đủ số lượng tồn kho khả dụng để thực hiện xuất kho"
                                class="px-5 py-2 rounded-lg bg-slate-200 text-slate-500 border border-slate-300 text-xs font-semibold flex items-center gap-2 cursor-not-allowed">
                                <i class="fa-solid fa-ban"></i>
                                <span>Không đủ tồn kho để xuất</span>
                            </button>
                        <?php endif; ?>
                    <?php else: ?>
                        <button type="button" disabled
                            class="px-5 py-2 rounded-lg bg-emerald-100 text-emerald-800 border border-emerald-300 text-xs font-semibold flex items-center gap-2 cursor-not-allowed">
                            <i class="fa-solid fa-check-double"></i>
                            <span>Đã hoàn tất xuất kho</span>
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    <?php endif; ?>
</div>

<!-- MODAL XÁC NHẬN HỦY THAO TÁC XUẤT KHO -->
<div id="cancelConfirmModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl border border-slate-200 max-w-md w-full overflow-hidden">
        <div class="p-6 text-center space-y-2.5">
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
                class="px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold cursor-pointer">
                Đồng ý hủy
            </button>
        </div>
    </div>
</div>

<script>
const backToListUrl = <?= json_encode($backUrl, JSON_UNESCAPED_UNICODE) ?>;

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

function resetQuantitiesToAllocated() {
    hideValidationError();
    const inputs = document.querySelectorAll('.input-thuc-xuat');
    inputs.forEach(inp => {
        inp.value = inp.dataset.phanbo;
        validateRowQuantity(inp);
    });
}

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
                window.location.reload();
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
