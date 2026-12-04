<?php
/**
 * =========================================================================
 * VIEW: vDieuPhoiXuatTPChiTiet.php
 * Chức năng: Chi tiết phân bổ lô thành phẩm xuất kho (FEFO) - UC 4.1
 * Phụ trách: Quản lý kho (Role: VT02 / QuanLyKho)
 * Kiến trúc: Chuẩn BiscuitWMS MVC Layout
 * =========================================================================
 */
// Biến được Controller cDieuPhoiXuatTP::detail() truyền sang:
// $selectedPYCId: Mã phiếu yêu cầu đang xem
// $fefoData: Dữ liệu tính toán phân bổ FEFO
// $errorFefo: Thông báo lỗi nếu có
// $backUrl: URL quay lại danh sách giữ nguyên trang, từ khóa, bộ lọc
$backUrl = $backUrl ?? 'index.php?page=vDieuPhoiXuatTP';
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
                    Chi tiết phân bổ lô thành phẩm
                </h1>
            </div>
        </div>
    </div>

    <?php if (!empty($errorFefo) || empty($fefoData)): ?>
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-10 text-center">
            <i class="fa-solid fa-circle-info text-3xl text-slate-400 mb-3 block"></i>
            <p class="text-sm font-semibold text-slate-800">
                <?= htmlspecialchars($errorFefo ?? 'Không tìm thấy thông tin phiếu yêu cầu.') ?>
            </p>
            <div class="mt-4">
                <a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-xs font-semibold transition">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span>Quay lại danh sách phiếu</span>
                </a>
            </div>
        </div>
    <?php else:
        $phieu = $fefoData['phieu'];
        $isDaDieuPhoi = $fefoData['isDaDieuPhoi'];
        $isDuTonToanBo = $fefoData['isDuTonToanBo'];
        $lenhSaved = $phieu['lenhDieuPhoi'] ?? null;

        $tongYeuCau = (float)$fefoData['tongSoLuongYeuCau'];
        $tongKhaDung = (float)$fefoData['tongSoLuongKhaDung'];
        $tongPhanBo = (float)$fefoData['tongSoLuongPhanBo'];
        $tongThieu = max(0, $tongYeuCau - $tongPhanBo);
        $tyLeDapUng = $tongYeuCau > 0 ? round(($tongPhanBo / $tongYeuCau) * 100, 1) : 100;
    ?>
        <div id="allocationContainer" class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <!-- Header chi tiết phiếu -->
            <div class="px-6 py-4 border-b border-slate-200 flex flex-col md:flex-row md:items-center justify-between gap-4 bg-slate-50/70">
                <div>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h2 class="text-base font-bold text-slate-900">
                            Phiếu yêu cầu: <span class="font-mono"><?= htmlspecialchars($phieu['maPhieuYeuCau']) ?></span>
                        </h2>
                        <?php if ($isDaDieuPhoi): ?>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200">
                                Đã lập Lệnh điều phối
                            </span>
                        <?php else: ?>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
                                Đề xuất theo FEFO
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-slate-600 mt-1.5">
                        <span>Khách hàng: <strong class="text-slate-900"><?= htmlspecialchars($phieu['donViYeuCau']) ?></strong></span>
                        <span class="text-slate-300">•</span>
                        <span>Ngày YC: <strong class="text-slate-800"><?= date('d/m/Y', strtotime($phieu['ngayYeuCau'])) ?></strong></span>
                        <span class="text-slate-300">•</span>
                        <span>Mục đích: <strong class="text-slate-700"><?= htmlspecialchars($phieu['lyDoXuat'] ?? 'Xuất kho theo hợp đồng') ?></strong></span>
                        <?php if (!empty($lenhSaved['maLenh'])): ?>
                            <span class="text-slate-300">•</span>
                            <span>Mã lệnh điều phối: <strong class="text-slate-900 font-mono"><?= htmlspecialchars($lenhSaved['maLenh']) ?></strong></span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Khung tóm tắt số lượng (nền & chữ trung tính) -->
                <div class="inline-flex flex-wrap items-center gap-4 px-4 py-2.5 rounded-lg border border-slate-200 bg-white text-xs text-slate-700 self-start md:self-auto shrink-0">
                    <div>
                        <span class="text-slate-500 block text-[10px] uppercase font-semibold">Tồn khả dụng</span>
                        <strong class="text-sm text-slate-900">
                            <?= number_format($tongKhaDung, 0) ?> sp
                        </strong>
                    </div>
                    <span class="w-px h-6 bg-slate-200"></span>
                    <div>
                        <span class="text-slate-500 block text-[10px] uppercase font-semibold">Cần xuất</span>
                        <strong class="text-sm text-slate-900">
                            <?= number_format($tongYeuCau, 0) ?> sp
                        </strong>
                    </div>
                    <span class="w-px h-6 bg-slate-200"></span>
                    <div>
                        <span class="text-slate-500 block text-[10px] uppercase font-semibold">Có thể phân bổ</span>
                        <strong class="text-sm text-slate-900">
                            <?= number_format($tongPhanBo, 0) ?> sp
                        </strong>
                    </div>
                    <?php if (!$isDuTonToanBo && !$isDaDieuPhoi): ?>
                        <span class="w-px h-6 bg-slate-200"></span>
                        <div>
                            <span class="text-slate-500 block text-[10px] uppercase font-semibold">Còn thiếu</span>
                            <strong class="text-sm text-rose-600">
                                <?= number_format($tongThieu, 0) ?> sp
                            </strong>
                        </div>
                    <?php endif; ?>
                    <span class="w-px h-6 bg-slate-200"></span>
                    <div class="flex items-center gap-1.5">
                        <?php if ($isDuTonToanBo): ?>
                            <span class="font-semibold text-emerald-700">Đủ hàng (100%)</span>
                        <?php else: ?>
                            <span class="font-semibold text-rose-600">Đạt <?= $tyLeDapUng ?>%</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Một cảnh báo chính duy nhất khi thiếu tồn kho -->
            <?php if (!$isDuTonToanBo && !$isDaDieuPhoi): ?>
                <div class="mx-6 mt-4 px-4 py-3 rounded-lg border border-rose-200 bg-rose-50/70 text-rose-900 flex items-start sm:items-center gap-2.5 text-xs">
                    <i class="fa-solid fa-triangle-exclamation text-rose-600 text-sm mt-0.5 sm:mt-0 shrink-0"></i>
                    <div>
                        <strong class="font-semibold text-rose-900">Tồn kho khả dụng không đủ đáp ứng phiếu xuất:</strong>
                        <span>Cần xuất <?= number_format($tongYeuCau, 0) ?> sp, có thể phân bổ <?= number_format($tongPhanBo, 0) ?> sp, còn thiếu <strong class="text-rose-700"><?= number_format($tongThieu, 0) ?> sp</strong> (đạt <?= $tyLeDapUng ?>%). Không thể xác nhận điều phối khi chưa đủ hàng.</span>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Danh sách các mặt hàng và Bảng phân bổ FEFO từng mặt hàng -->
            <div class="p-6 space-y-6">
                <?php foreach ($fefoData['danhSachMatHang'] as $idx => $mh): ?>
                    <div class="border border-slate-200 rounded-xl overflow-hidden">
                        <!-- Tiêu đề mặt hàng -->
                        <div class="px-5 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5">
                                <span class="w-6 h-6 rounded-full bg-slate-700 text-white text-xs font-bold flex items-center justify-center shrink-0">
                                    <?= $idx + 1 ?>
                                </span>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900">
                                        <?= htmlspecialchars($mh['tenMatHang']) ?>
                                    </h3>
                                    <span class="text-xs text-slate-500">
                                        Mã TP: <code class="text-slate-700 font-mono"><?= htmlspecialchars($mh['maMatHang']) ?></code> • Đơn vị tính: <strong><?= htmlspecialchars($mh['donViTinh']) ?></strong>
                                    </span>
                                </div>
                            </div>

                            <!-- Chỉ số đáp ứng của mặt hàng -->
                            <div class="flex flex-wrap items-center gap-3 text-xs text-slate-700">
                                <span>Cần: <strong class="text-slate-900"><?= number_format($mh['soLuongYeuCau'], 0) ?> <?= htmlspecialchars($mh['donViTinh']) ?></strong></span>
                                <span class="text-slate-300">•</span>
                                <span>Tồn khả dụng: <strong class="text-slate-900"><?= number_format($mh['tongTonKhaDung'], 0) ?> <?= htmlspecialchars($mh['donViTinh']) ?></strong></span>
                                <span class="text-slate-300">•</span>
                                <span>Phân bổ: <strong class="text-slate-900"><?= number_format($mh['soLuongDaPhanBo'], 0) ?> <?= htmlspecialchars($mh['donViTinh']) ?></strong></span>
                                <span class="text-slate-300">•</span>
                                <?php if ($mh['isDuTon']): ?>
                                    <span class="font-semibold text-emerald-700">Đủ 100%</span>
                                <?php else: ?>
                                    <span class="font-semibold text-rose-600">
                                        Thiếu <?= number_format($mh['soLuongThieu'], 0) ?> <?= htmlspecialchars($mh['donViTinh']) ?> (Đạt <?= $mh['tyLePhanBo'] ?>%)
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Bảng danh sách các lô phân bổ theo FEFO -->
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse erp-table text-xs">
                                <thead>
                                    <tr class="bg-white text-slate-600 uppercase font-semibold text-[11px] tracking-wider border-b border-slate-200">
                                        <th class="py-3 px-5">Thứ tự ưu tiên (FEFO)</th>
                                        <th class="py-3 px-4">Mã lô TP</th>
                                        <th class="py-3 px-4">Hạn sử dụng</th>
                                        <th class="py-3 px-4">Vị trí lưu trữ kệ kho</th>
                                        <th class="py-3 px-4 text-right">Tồn khả dụng</th>
                                        <th class="py-3 px-5 text-right font-bold text-slate-800">Số lượng phân bổ</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    <?php if (empty($mh['danhSachLo'])): ?>
                                        <tr>
                                            <td colspan="6" class="py-6 text-center text-slate-500 font-medium">
                                                Không tìm thấy lô thành phẩm nào trong kho đạt chuẩn kiểm định và còn hạn sử dụng.
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php foreach ($mh['danhSachLo'] as $lo): 
                                            $isAllocated = ($lo['soLuongPhanBo'] > 0);
                                        ?>
                                            <tr class="<?= $isAllocated ? 'bg-white' : 'bg-slate-50/50 opacity-65' ?>">
                                                <td class="py-3 px-5 text-slate-800 whitespace-nowrap">
                                                    <span class="font-bold text-slate-900 mr-1.5"><?= $lo['stt'] ?>.</span>
                                                    <span class="font-medium text-slate-700">
                                                        <?= htmlspecialchars($lo['ghiChuFEFO']) ?>
                                                    </span>
                                                    <?php if ($lo['stt'] === 1): ?>
                                                        <span class="ml-1.5 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-800 border border-amber-200">
                                                            HSD gần nhất
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="py-3 px-4 font-mono font-semibold text-slate-900 whitespace-nowrap">
                                                    <?= htmlspecialchars($lo['maLo']) ?>
                                                    <?php if (!empty($lo['phanXuong'])): ?>
                                                        <span class="block font-sans text-[11px] font-normal text-slate-500">
                                                            <?= htmlspecialchars($lo['phanXuong']) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="py-3 px-4 text-slate-800 whitespace-nowrap">
                                                    <span class="font-semibold text-slate-900">
                                                        <?= $lo['hanSuDung'] ? date('d/m/Y', strtotime($lo['hanSuDung'])) : 'N/A' ?>
                                                    </span>
                                                    <?php if (isset($lo['soNgayConHan'])): ?>
                                                        <span class="text-slate-500 text-[11px] ml-1">
                                                            (Còn <?= $lo['soNgayConHan'] ?> ngày)
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="py-3 px-4 text-slate-700">
                                                    <div class="font-medium text-slate-900"><?= htmlspecialchars($lo['viTriHienThi']) ?></div>
                                                    <div class="text-[11px] text-slate-500 font-mono">Mã vị trí: <?= htmlspecialchars($lo['maViTri']) ?></div>
                                                </td>
                                                <td class="py-3 px-4 text-right font-medium text-slate-800 whitespace-nowrap">
                                                    <?= number_format($lo['slKhaDung'], 0) ?> <?= htmlspecialchars($mh['donViTinh']) ?>
                                                </td>
                                                <td class="py-3 px-5 text-right whitespace-nowrap">
                                                    <?php if ($isAllocated): ?>
                                                        <span class="font-bold text-slate-900 text-sm">
                                                            <?= number_format($lo['soLuongPhanBo'], 0) ?>
                                                        </span>
                                                        <span class="text-xs font-normal text-slate-500 ml-1">
                                                            <?= htmlspecialchars($mh['donViTinh']) ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-slate-400 font-medium italic">0 (Dự phòng)</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- FOOTER ĐIỀU KHIỂN & XÁC NHẬN ĐIỀU PHỐI -->
            <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex flex-col md:flex-row items-stretch md:items-center justify-between gap-4">
                <!-- Trạng thái tổng quan -->
                <div class="flex items-center gap-2 text-xs">
                    <span class="text-slate-500">Trạng thái phân bổ:</span>
                    <?php if ($isDaDieuPhoi): ?>
                        <span class="inline-flex items-center gap-1.5 font-semibold text-emerald-800 bg-emerald-50 px-3 py-1 rounded-full border border-emerald-200">
                            <i class="fa-solid fa-circle-check text-emerald-600 text-xs"></i>
                            <span>Đã điều phối thành công (Lệnh: <?= htmlspecialchars($lenhSaved['maLenh'] ?? '') ?>)</span>
                        </span>
                    <?php elseif ($isDuTonToanBo): ?>
                        <span class="inline-flex items-center gap-1.5 font-semibold text-slate-900">
                            <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
                            <span>Đáp ứng đủ 100% (<?= number_format($tongPhanBo, 0) ?> / <?= number_format($tongYeuCau, 0) ?> sp)</span>
                        </span>
                    <?php else: ?>
                        <span class="inline-flex items-center gap-1.5 font-semibold text-slate-700 bg-slate-100 px-3 py-1 rounded-full border border-slate-300">
                            <span>Chưa đủ tồn kho (Đạt <?= $tyLeDapUng ?>%)</span>
                        </span>
                    <?php endif; ?>
                </div>

                <!-- Nút thao tác -->
                <div class="flex flex-wrap items-center gap-3">
                    <?php if (!$isDaDieuPhoi): ?>
                        <input type="text" id="ghiChuDieuPhoi" placeholder="Ghi chú điều phối (tùy chọn)..."
                            class="px-3 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-slate-400 w-full sm:w-64">
                    <?php endif; ?>

                    <!-- In bảng phân bổ -->
                    <button type="button" onclick="printAllocation('<?= htmlspecialchars($phieu['maPhieuYeuCau'], ENT_QUOTES, 'UTF-8') ?>', '<?= htmlspecialchars($lenhSaved['maLenh'] ?? '', ENT_QUOTES, 'UTF-8') ?>')" 
                        class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold flex items-center gap-2 whitespace-nowrap shadow-xs transition cursor-pointer">
                        <i class="fa-solid fa-print text-slate-500"></i>
                        <span>In bảng phân bổ (A4)</span>
                    </button>

                    <!-- Xác nhận điều phối xuất kho -->
                    <?php if ($isDaDieuPhoi): ?>
                        <button type="button" disabled
                            class="px-5 py-2 rounded-lg text-xs font-semibold flex items-center gap-2 whitespace-nowrap bg-slate-200 text-slate-500 cursor-not-allowed border border-slate-300">
                            <i class="fa-solid fa-lock"></i>
                            <span>Phiếu đã điều phối</span>
                        </button>
                    <?php elseif ($isDuTonToanBo): ?>
                        <button type="button" id="btnConfirmDispatch" onclick="confirmDispatch('<?= htmlspecialchars($phieu['maPhieuYeuCau'], ENT_QUOTES, 'UTF-8') ?>')" 
                            class="px-5 py-2 rounded-lg text-xs font-semibold flex items-center gap-2 whitespace-nowrap bg-amber-600 hover:bg-amber-700 text-white shadow-sm transition active:scale-95 cursor-pointer">
                            <i class="fa-solid fa-check"></i>
                            <span>Xác nhận điều phối xuất kho</span>
                        </button>
                    <?php else: ?>
                        <button type="button" disabled 
                            title="Không đủ số lượng tồn kho khả dụng để thực hiện điều phối xuất kho"
                            class="px-5 py-2 rounded-lg text-xs font-semibold flex items-center gap-2 whitespace-nowrap bg-slate-200 text-slate-500 border border-slate-300 cursor-not-allowed">
                            <i class="fa-solid fa-ban"></i>
                            <span>Không thể điều phối (Thiếu tồn kho)</span>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
// Xác nhận điều phối xuất kho (AJAX)
function confirmDispatch(maPYC) {
    if (!maPYC) {
        if (typeof showToast === 'function') showToast('Vui lòng chọn phiếu yêu cầu cần điều phối!', 'error');
        return;
    }

    const ghiChu = document.getElementById('ghiChuDieuPhoi') ? document.getElementById('ghiChuDieuPhoi').value.trim() : '';
    const btn = document.getElementById('btnConfirmDispatch');

    if (!confirm('Bạn có chắc chắn muốn xác nhận ban hành Lệnh điều phối xuất kho cho phiếu ' + maPYC + ' theo thuật toán FEFO không?')) {
        return;
    }

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1.5"></i> Đang xử lý điều phối...';
    }

    const formData = new FormData();
    formData.append('action', 'confirmDispatch');
    formData.append('maPhieuYeuCau', maPYC);
    formData.append('ghiChu', ghiChu);
    formData.append('csrf_token', window.csrfToken || '');

    fetch('index.php?page=vDieuPhoiXuatTP&action=confirmDispatch', {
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
                showToast(data.message || 'Điều phối xuất kho thành công!', 'success');
            } else {
                alert(data.message || 'Điều phối xuất kho thành công!');
            }
            setTimeout(() => {
                window.location.reload();
            }, 1200);
        } else {
            if (typeof showToast === 'function') {
                showToast(data.message || 'Lỗi khi điều phối xuất kho!', 'error');
            } else {
                alert(data.message || 'Lỗi khi điều phối xuất kho!');
            }
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-check"></i> <span>Xác nhận điều phối xuất kho</span>';
            }
        }
    })
    .catch(err => {
        console.error('Lỗi fetch confirmDispatch:', err);
        if (typeof showToast === 'function') {
            showToast('Lỗi kết nối máy chủ khi điều phối: ' + err.message, 'error');
        } else {
            alert('Lỗi kết nối máy chủ: ' + err.message);
        }
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-check"></i> <span>Xác nhận điều phối xuất kho</span>';
        }
    });
}

function escapeHtmlPrint(val) {
    return String(val ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

// In bảng phân bổ FEFO chuẩn khổ A4
function printAllocation(maPYC, maLenh) {
    const modal = document.getElementById('printModal');
    const body = document.getElementById('printModalBody');
    if (!modal || !body) {
        window.print();
        return;
    }

    body.innerHTML = '<div class="py-12 text-center text-slate-500"><i class="fa-solid fa-spinner fa-spin text-2xl mb-2"></i><br>Đang tải dữ liệu in ấn...</div>';
    modal.classList.remove('hidden');

    let url = 'index.php?page=vDieuPhoiXuatTP&action=getPrintData';
    if (maLenh) {
        url += '&maLenh=' + encodeURIComponent(maLenh);
    } else {
        url += '&maPhieuYeuCau=' + encodeURIComponent(maPYC);
    }

    fetch(url, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(res => {
        if (!res.success) {
            body.innerHTML = '<div class="p-6 text-center text-rose-600 font-bold">' + escapeHtmlPrint(res.message || 'Lỗi tải bản in') + '</div>';
            return;
        }

        renderPrintA4(res);
    })
    .catch(err => {
        body.innerHTML = '<div class="p-6 text-center text-rose-600 font-bold">Lỗi kết nối: ' + escapeHtmlPrint(err.message) + '</div>';
    });
}

// Đóng modal in
function closePrintModal() {
    const modal = document.getElementById('printModal');
    if (modal) modal.classList.add('hidden');
}

// Render nội dung A4
function renderPrintA4(response) {
    const body = document.getElementById('printModalBody');
    if (!body) return;

    const isSaved = (response.type === 'saved');
    let title = isSaved ? 'LỆNH ĐIỀU PHỐI XUẤT KHO THÀNH PHẨM' : 'BẢNG ĐỀ XUẤT PHÂN BỔ XUẤT KHO (FEFO)';
    let data = response.data;

    let html = `
        <div class="bg-white p-8 w-full max-w-2xl text-slate-800 text-xs font-sans shadow-sm border border-slate-300">
            <div class="flex justify-between items-start border-b border-slate-300 pb-4 mb-4">
                <div>
                    <h2 class="text-sm font-bold uppercase text-slate-900 tracking-wider">CÔNG TY CỔ PHẦN BÁNH KẸO BISCUITWMS</h2>
                    <p class="text-[11px] text-slate-500">Hệ thống Quản trị & Điều phối Kho Thành Phẩm Nhà Máy</p>
                    <p class="text-[11px] text-slate-500">Địa chỉ: Lô B1 - Khu Công Nghiệp Tân Bình, TP. Hồ Chí Minh</p>
                </div>
                <div class="text-right">
                    <p class="text-[11px] font-mono text-slate-600">Mã PYC: <strong>${escapeHtmlPrint(isSaved ? data.maPhieuYeuCau : data.phieu.maPhieuYeuCau)}</strong></p>
                    ${isSaved && data.maLenh ? `<p class="text-[11px] font-mono text-emerald-800 font-bold">Lệnh: ${escapeHtmlPrint(data.maLenh)}</p>` : ''}
                    <p class="text-[10px] text-slate-400 mt-0.5">Ngày in: ${new Date().toLocaleDateString('vi-VN')} ${new Date().toLocaleTimeString('vi-VN')}</p>
                </div>
            </div>

            <div class="text-center my-4">
                <h1 class="text-base font-extrabold uppercase text-slate-900 tracking-wide">${title}</h1>
                <p class="text-[11px] text-slate-500 italic mt-0.5">Tiêu chuẩn xuất kho theo nguyên tắc Hạn sử dụng trước - Xuất trước (FEFO)</p>
            </div>

            <div class="grid grid-cols-2 gap-2 p-3 bg-slate-50 rounded-lg border border-slate-200 mb-4 text-[11px]">
                <div>
                    <p>Khách hàng/Đơn vị nhận: <strong>${escapeHtmlPrint(isSaved ? (data.donViYeuCau || '') : (data.phieu.donViYeuCau || ''))}</strong></p>
                    <p class="mt-1">Lý do xuất: <span>${escapeHtmlPrint(isSaved ? (data.lyDoXuat || '') : (data.phieu.lyDoXuat || ''))}</span></p>
                </div>
                <div>
                    <p>Kho xuất hàng: <strong>${escapeHtmlPrint(isSaved ? (data.tenKho || 'Kho Thành Phẩm') : 'Kho Thành Phẩm Bánh Quy')}</strong></p>
                    <p class="mt-1">Người điều phối: <strong>${isSaved ? escapeHtmlPrint(data.tenNguoiDieuPhoi || 'Quản lý kho') : '<?= htmlspecialchars($_SESSION['user']['hoTen'] ?? 'Quản lý kho', ENT_QUOTES, 'UTF-8') ?>'}</strong></p>
                </div>
            </div>

            <div class="mb-6">
                <table class="w-full text-left border-collapse border border-slate-300 text-[11px]">
                    <thead>
                        <tr class="bg-slate-100 text-slate-800 font-bold border-b border-slate-300">
                            <th class="p-2 border-r border-slate-300 text-center w-8">STT</th>
                            <th class="p-2 border-r border-slate-300">Tên thành phẩm</th>
                            <th class="p-2 border-r border-slate-300">Mã lô TP</th>
                            <th class="p-2 border-r border-slate-300 text-center">Hạn sử dụng</th>
                            <th class="p-2 border-r border-slate-300">Vị trí kệ kho</th>
                            <th class="p-2 text-right">SL phân bổ</th>
                        </tr>
                    </thead>
                    <tbody>
    `;

    let stt = 1;
    let tongSL = 0;

    if (isSaved && data.chiTiet) {
        data.chiTiet.forEach(item => {
            tongSL += parseFloat(item.soLuongPhanBo || 0);
            html += `
                <tr class="border-b border-slate-200">
                    <td class="p-2 border-r border-slate-200 text-center">${stt++}</td>
                    <td class="p-2 border-r border-slate-200 font-semibold">${escapeHtmlPrint(item.tenTP)}</td>
                    <td class="p-2 border-r border-slate-200 font-mono">${escapeHtmlPrint(item.maLo)}</td>
                    <td class="p-2 border-r border-slate-200 text-center">${escapeHtmlPrint(item.hanSuDung ? item.hanSuDung.split('-').reverse().join('/') : '')}</td>
                    <td class="p-2 border-r border-slate-200">${escapeHtmlPrint(item.day ? `Dãy ${item.day} • Kệ ${item.ke} • Tầng ${item.tang}` : item.maViTri)}</td>
                    <td class="p-2 text-right font-bold">${parseFloat(item.soLuongPhanBo).toLocaleString('vi-VN')} ${escapeHtmlPrint(item.donViTinh || '')}</td>
                </tr>
            `;
        });
    } else if (data.danhSachMatHang) {
        data.danhSachMatHang.forEach(mh => {
            if (mh.danhSachLo) {
                mh.danhSachLo.forEach(lo => {
                    if (lo.soLuongPhanBo > 0) {
                        tongSL += parseFloat(lo.soLuongPhanBo);
                        html += `
                            <tr class="border-b border-slate-200">
                                <td class="p-2 border-r border-slate-200 text-center">${stt++}</td>
                                <td class="p-2 border-r border-slate-200 font-semibold">${escapeHtmlPrint(mh.tenMatHang)}</td>
                                <td class="p-2 border-r border-slate-200 font-mono">${escapeHtmlPrint(lo.maLo)}</td>
                                <td class="p-2 border-r border-slate-200 text-center">${escapeHtmlPrint(lo.hanSuDung ? lo.hanSuDung.split('-').reverse().join('/') : '')}</td>
                                <td class="p-2 border-r border-slate-200">${escapeHtmlPrint(lo.viTriHienThi)}</td>
                                <td class="p-2 text-right font-bold">${parseFloat(lo.soLuongPhanBo).toLocaleString('vi-VN')} ${escapeHtmlPrint(mh.donViTinh || '')}</td>
                            </tr>
                        `;
                    }
                });
            }
        });
    }

    html += `
                        <tr class="bg-slate-50 font-bold border-t border-slate-300">
                            <td colspan="5" class="p-2 text-right border-r border-slate-300 uppercase">Tổng cộng số lượng xuất kho:</td>
                            <td class="p-2 text-right text-sm text-slate-900">${tongSL.toLocaleString('vi-VN')}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="grid grid-cols-3 gap-4 text-center mt-8 pt-4 border-t border-slate-200 text-[11px]">
                <div>
                    <p class="font-bold text-slate-900">NGƯỜI YÊU CẦU</p>
                    <p class="text-[10px] text-slate-400 italic">(Ký và ghi rõ họ tên)</p>
                    <div class="h-16"></div>
                    <p class="font-medium text-slate-700">${escapeHtmlPrint(isSaved ? (data.nguoiYeuCau || '') : (data.phieu.nguoiYeuCau || ''))}</p>
                </div>
                <div>
                    <p class="font-bold text-slate-900">QUẢN LÝ KHO (ĐIỀU PHỐI)</p>
                    <p class="text-[10px] text-slate-400 italic">(Ký và ghi rõ họ tên)</p>
                    <div class="h-16"></div>
                    <p class="font-medium text-slate-700">${isSaved ? escapeHtmlPrint(data.tenNguoiDieuPhoi || 'Quản lý kho') : '<?= htmlspecialchars($_SESSION['user']['hoTen'] ?? 'Quản lý kho', ENT_QUOTES, 'UTF-8') ?>'}</p>
                </div>
                <div>
                    <p class="font-bold text-slate-900">THỦ KHO XUẤT THỰC TẾ</p>
                    <p class="text-[10px] text-slate-400 italic">(Ký nhận bàn giao)</p>
                    <div class="h-16"></div>
                    <p class="font-medium text-slate-500">Chờ nhận lệnh</p>
                </div>
            </div>
        </div>
    `;

    body.innerHTML = html;
}
</script>
