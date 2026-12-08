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
$formatQty = static function ($value) {
    return number_format((float)$value, 0, ',', '.');
};
?>
<div class="max-w-7xl mx-auto space-y-4 pb-6">
    <!-- Thanh điều hướng đầu trang -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
                <span>Quản lý Thành phẩm</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>" class="hover:text-amber-600 font-medium transition">
                    Điều phối xuất thành phẩm
                </a>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <span class="font-semibold text-slate-800">
                    <?= htmlspecialchars(!empty($selectedPYCId) ? $selectedPYCId : 'Chi tiết phân bổ', ENT_QUOTES, 'UTF-8') ?>
                </span>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">
                Chi tiết phân bổ thành phẩm xuất kho
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Phân bổ lô thành phẩm theo nguyên tắc FEFO và ban hành lệnh điều phối xuất kho
            </p>
        </div>

        <div class="flex items-center gap-2.5 self-start sm:self-auto shrink-0">
            <a href="<?= htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8') ?>"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-xs transition">
                <i class="fa-solid fa-arrow-left text-slate-500"></i>
                <span>Quay lại danh sách</span>
            </a>

            <?php if (empty($errorFefo) && !empty($fefoData)):
                $phieuTop = $fefoData['phieu'];
                $lenhTop = $phieuTop['lenhDieuPhoi'] ?? null;
            ?>
                <button type="button"
                    onclick="printAllocation('<?= htmlspecialchars((string)($phieuTop['maPhieuYeuCau'] ?? ''), ENT_QUOTES, 'UTF-8') ?>', '<?= htmlspecialchars($lenhTop['maLenh'] ?? '', ENT_QUOTES, 'UTF-8') ?>')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold shadow-xs transition cursor-pointer">
                    <i class="fa-solid fa-print text-slate-500"></i>
                    <span>In bảng phân bổ (A4)</span>
                </button>
            <?php endif; ?>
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
    ?>
        <div id="allocationContainer" class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <!-- 1. HEADER CARD -->
            <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <i class="fa-solid fa-boxes-stacked text-amber-600 text-base"></i>
                    <h2 class="text-sm sm:text-base font-bold text-slate-900 uppercase tracking-tight">
                        CHI TIẾT PHÂN BỔ THÀNH PHẨM
                    </h2>
                </div>
                <?php if ($isDaDieuPhoi && !empty($lenhSaved['maLenh'])): ?>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-slate-100 text-slate-700 border border-slate-200 text-xs font-semibold">
                        <i class="fa-solid fa-file-invoice text-slate-500"></i>
                        <span>Mã lệnh:</span>
                        <span class="font-mono font-bold text-slate-800"><?= htmlspecialchars((string)($lenhSaved['maLenh'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                    </span>
                <?php endif; ?>
            </div>

            <!-- 2. THÔNG TIN PHIẾU (4 CỘT) -->
            <div class="px-6 py-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 border-b border-slate-100">
                <div>
                    <div class="text-xs text-slate-500 mb-1">Mã phiếu yêu cầu</div>
                    <div class="text-sm font-bold text-slate-900 font-mono">
                        <?= htmlspecialchars((string)($phieu['maPhieuYeuCau'] ?? '')) ?>
                    </div>
                </div>

                <div>
                    <div class="text-xs text-slate-500 mb-1">Đơn vị yêu cầu</div>
                    <div class="text-sm font-bold text-slate-900 leading-snug">
                        <?= htmlspecialchars((string)($phieu['donViYeuCau'] ?? '')) ?>
                    </div>
                </div>

                <div>
                    <div class="text-xs text-slate-500 mb-1">Ngày yêu cầu / Người đề nghị</div>
                    <div class="text-sm font-bold text-slate-900">
                        <?= date('d/m/Y', strtotime($phieu['ngayYeuCau'])) ?>
                    </div>
                    <?php if (!empty($phieu['nguoiYeuCau'])): ?>
                        <div class="text-xs text-slate-500 mt-0.5">
                            <?= htmlspecialchars((string)($phieu['nguoiYeuCau'] ?? '')) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div>
                    <div class="text-xs text-slate-500 mb-1">Lý do xuất</div>
                    <div class="text-sm font-semibold text-slate-900 leading-snug">
                        <?= htmlspecialchars($phieu['lyDoXuat'] ?? 'Xuất kho theo hợp đồng') ?>
                    </div>
                </div>
            </div>

            <!-- 3. TÓM TẮT TỒN KHẢ DỤNG & LƯỢNG CẦN XUẤT -->
            <div class="px-6 py-3.5 border-b border-slate-200 flex flex-wrap items-center gap-3">
                <div class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-200 bg-slate-50/70 text-xs sm:text-sm text-slate-600">
                    <span>Tổng tồn khả dụng:</span>
                    <strong class="font-bold <?= ($isDuTonToanBo || $isDaDieuPhoi) ? 'text-emerald-600' : 'text-rose-600' ?>">
                        <?= $formatQty($tongKhaDung) ?>
                    </strong>
                </div>
                <div class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-200 bg-slate-50/70 text-xs sm:text-sm text-slate-600">
                    <span>Tổng lượng cần xuất:</span>
                    <strong class="font-bold text-slate-900">
                        <?= $formatQty($tongYeuCau) ?>
                    </strong>
                </div>
            </div>

            <!-- 4. BẢNG PHÂN BỔ FEFO HỢP NHẤT (5 CỘT) -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="bg-slate-50/90 border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                            <th class="py-3.5 px-6 w-[25%]">Thành phẩm</th>
                            <th class="py-3.5 px-4 w-[31%]">Mã lô / Kho / Vị trí</th>
                            <th class="py-3.5 px-4 text-center whitespace-nowrap w-[13%]">Hạn sử dụng</th>
                            <th class="py-3.5 px-4 text-right whitespace-nowrap w-[15%]">Tồn khả dụng</th>
                            <th class="py-3.5 px-6 text-right whitespace-nowrap w-[16%]"><?= $isDaDieuPhoi ? 'Số lượng phân bổ' : 'Đề xuất phân bổ' ?></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($fefoData['danhSachMatHang'])): ?>
                            <tr>
                                <td colspan="5" class="py-8 px-6 text-center text-slate-500 text-sm">
                                    Phiếu yêu cầu chưa có danh sách thành phẩm.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($fefoData['danhSachMatHang'] as $mhIdx => $mh):
                                $allocatedLots = array_values(array_filter(
                                    $mh['danhSachLo'] ?? [],
                                    static function ($lot) {
                                        return (float)($lot['soLuongPhanBo'] ?? 0) > 0;
                                    }
                                ));
                                $groupTopBorder = $mhIdx > 0 ? 'border-t border-slate-200' : '';
                            ?>
                                <?php if (empty($allocatedLots)): ?>
                                    <tr class="<?= $groupTopBorder ?> hover:bg-slate-50/50">
                                        <td class="py-4 px-6 align-top border-r border-slate-100">
                                            <div class="font-bold text-slate-900 leading-snug">
                                                <?= htmlspecialchars((string)($mh['tenMatHang'] ?? '')) ?>
                                            </div>
                                            <div class="text-xs text-slate-500 mt-1">
                                                Cần <?= $formatQty($mh['soLuongYeuCau']) ?> <?= htmlspecialchars((string)($mh['donViTinh'] ?? '')) ?>
                                            </div>
                                        </td>
                                        <td colspan="3" class="py-4 px-4 text-rose-600 text-xs sm:text-sm font-medium align-middle">
                                            Không có lô thành phẩm đạt kiểm định, còn hạn và có tồn khả dụng.
                                        </td>
                                        <td class="py-4 px-6 text-right font-bold text-rose-600 whitespace-nowrap align-middle">
                                            <?= $formatQty(0) ?> <?= htmlspecialchars((string)($mh['donViTinh'] ?? '')) ?>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php $rowCount = count($allocatedLots); ?>
                                    <?php foreach ($allocatedLots as $loIdx => $lo):
                                        $viTriCompact = (!empty($lo['day']) || !empty($lo['ke']) || !empty($lo['tang']))
                                            ? "{$lo['day']} / {$lo['ke']} / {$lo['tang']}"
                                            : ($lo['maViTri'] ?? '');
                                        $khoViTri = trim(($lo['tenKho'] ?? '') . ($viTriCompact !== '' ? ' · ' . $viTriCompact : ''));
                                        if ($khoViTri === '') {
                                            $khoViTri = $lo['viTriHienThi'] ?? '';
                                        }
                                    ?>
                                        <tr class="<?= $loIdx === 0 ? $groupTopBorder : '' ?> hover:bg-slate-50/50">
                                            <?php if ($loIdx === 0): ?>
                                                <td rowspan="<?= $rowCount ?>" class="py-4 px-6 align-top border-r border-slate-100 bg-white">
                                                    <div class="font-bold text-slate-900 leading-snug">
                                                        <?= htmlspecialchars((string)($mh['tenMatHang'] ?? '')) ?>
                                                    </div>
                                                    <div class="text-xs text-slate-500 mt-1">
                                                        Cần <?= $formatQty($mh['soLuongYeuCau']) ?> <?= htmlspecialchars((string)($mh['donViTinh'] ?? '')) ?>
                                                    </div>
                                                </td>
                                            <?php endif; ?>
                                            <td class="py-3.5 px-4 align-middle">
                                                <div class="font-mono font-bold text-slate-900 text-xs sm:text-[13px]">
                                                    <?= htmlspecialchars((string)($lo['maLo'] ?? '')) ?>
                                                </div>
                                                <div class="text-xs text-slate-500 mt-0.5 leading-snug">
                                                    <?= htmlspecialchars($khoViTri) ?>
                                                </div>
                                            </td>
                                            <td class="py-3.5 px-4 text-center text-slate-700 font-medium whitespace-nowrap align-middle">
                                                <?= !empty($lo['hanSuDung']) ? date('d/m/Y', strtotime($lo['hanSuDung'])) : 'N/A' ?>
                                            </td>
                                            <td class="py-3.5 px-4 text-right text-slate-700 font-medium whitespace-nowrap align-middle">
                                                <?= $formatQty($lo['slKhaDung']) ?> <?= htmlspecialchars((string)($mh['donViTinh'] ?? '')) ?>
                                            </td>
                                            <td class="py-3.5 px-6 text-right font-bold text-slate-900 whitespace-nowrap align-middle">
                                                <?= $formatQty($lo['soLuongPhanBo']) ?> <?= htmlspecialchars((string)($mh['donViTinh'] ?? '')) ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>

                                <?php if (!$mh['isDuTon'] && !$isDaDieuPhoi && (float)$mh['soLuongThieu'] > 0): ?>
                                    <tr class="bg-rose-50/50">
                                        <td colspan="5" class="py-2 px-6 text-right text-xs font-semibold text-rose-700">
                                            Còn thiếu <?= $formatQty($mh['soLuongThieu']) ?> <?= htmlspecialchars((string)($mh['donViTinh'] ?? '')) ?> thành phẩm này.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- 5. FOOTER XÁC NHẬN ĐIỀU PHỐI -->
            <div class="px-6 py-4 bg-white border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="text-sm font-medium flex items-center gap-2">
                    <?php if ($isDaDieuPhoi): ?>
                        <i class="fa-solid fa-circle-check text-emerald-600 shrink-0"></i>
                        <span class="text-emerald-700">
                            Đã điều phối thành công.
                        </span>
                    <?php elseif ($isDuTonToanBo): ?>
                        <i class="fa-solid fa-circle-check text-emerald-600 shrink-0"></i>
                        <span class="text-emerald-700">
                            Đủ tồn khả dụng cho toàn bộ phiếu theo nguyên tắc FEFO.
                        </span>
                    <?php else: ?>
                        <i class="fa-solid fa-circle-exclamation text-rose-600 shrink-0"></i>
                        <span class="text-rose-700">
                            Chưa đủ tồn khả dụng cho toàn bộ phiếu (còn thiếu <?= $formatQty($tongThieu) ?>); không thể xác nhận điều phối.
                        </span>
                    <?php endif; ?>
                </div>

                <div class="flex items-center gap-2.5 self-end sm:self-auto shrink-0">
                    <?php if ($isDaDieuPhoi): ?>
                        <button type="button" disabled
                            class="px-5 py-2.5 rounded-lg text-xs sm:text-sm font-semibold inline-flex items-center gap-2 whitespace-nowrap bg-slate-200 text-slate-500 cursor-not-allowed">
                            <i class="fa-solid fa-lock"></i>
                            <span>Đã điều phối</span>
                        </button>
                    <?php elseif ($isDuTonToanBo): ?>
                        <button type="button" id="btnConfirmDispatch"
                            onclick="confirmDispatch('<?= htmlspecialchars((string)($phieu['maPhieuYeuCau'] ?? ''), ENT_QUOTES, 'UTF-8') ?>')"
                            class="px-5 py-2.5 rounded-lg text-xs sm:text-sm font-semibold inline-flex items-center gap-2 whitespace-nowrap bg-amber-600 hover:bg-amber-700 text-white shadow-sm transition active:scale-95 cursor-pointer">
                            <i class="fa-solid fa-check"></i>
                            <span>Xác nhận điều phối</span>
                        </button>
                    <?php else: ?>
                        <button type="button" disabled
                            title="Không đủ số lượng tồn kho khả dụng để thực hiện điều phối xuất kho"
                            class="px-5 py-2.5 rounded-lg text-xs sm:text-sm font-semibold inline-flex items-center gap-2 whitespace-nowrap bg-slate-200 text-slate-500 cursor-not-allowed">
                            <i class="fa-solid fa-ban"></i>
                            <span>Không thể điều phối</span>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
// Xác nhận điều phối xuất kho (AJAX)
async function confirmDispatch(maPYC) {
    if (!maPYC) {
        if (typeof showToast === 'function') showToast('Vui lòng chọn phiếu yêu cầu cần điều phối!', 'error');
        return;
    }

    const ghiChu = document.getElementById('ghiChuDieuPhoi') ? document.getElementById('ghiChuDieuPhoi').value.trim() : '';
    const btn = document.getElementById('btnConfirmDispatch');

    const ok = await wmsConfirm('Bạn có chắc chắn muốn xác nhận ban hành Lệnh điều phối xuất kho cho phiếu ' + maPYC + ' theo thuật toán FEFO không?', 'Xác nhận điều phối xuất kho');
    if (!ok) {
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
            }
            setTimeout(() => {
                window.location.reload();
            }, 1200);
        } else {
            if (typeof showToast === 'function') {
                showToast(data.message || 'Lỗi khi điều phối xuất kho!', 'error');
            }
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-check"></i> <span>Xác nhận điều phối</span>';
            }
        }
    })
    .catch(err => {
        console.error('Lỗi fetch confirmDispatch:', err);
        if (typeof showToast === 'function') {
            showToast('Lỗi kết nối máy chủ khi điều phối: ' + err.message, 'error');
        }
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-check"></i> <span>Xác nhận điều phối</span>';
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
