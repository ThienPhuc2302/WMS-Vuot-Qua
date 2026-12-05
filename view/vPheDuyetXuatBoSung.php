<?php
/**
 * =========================================================================
 * VIEW: vPheDuyetXuatBoSung.php
 * Chức năng: Phê duyệt yêu cầu xuất bổ sung
 * Use Case: UC 4.3 - Phê duyệt yêu cầu xuất bổ sung
 * Phụ trách: Ban giám đốc (Role: VT06 / BanGiamDoc)
 * Tài liệu: Module 4 (thi gk/Module4_DacTa_Lop_BSUCBanHanhKeHoachKK.docx)
 * Kiến trúc: Chuẩn BiscuitWMS MVC Layout
 * =========================================================================
 */
$totalRecords = (int)($totalRecords ?? count($danhSachYeuCau ?? []));
$currentPage = (int)($currentPage ?? 1);
$limit = (int)($limit ?? 5);
$totalPages = (int)($totalPages ?? 1);
$fromRecord = (int)($fromRecord ?? 0);
$toRecord = (int)($toRecord ?? 0);

$buildListUrl = function ($targetPage, $targetLimit = null) use ($trangThaiFilter, $keyword, $limit) {
    $params = ['page' => 'vPheDuyetXuatBoSung'];
    if (!empty($trangThaiFilter)) {
        $params['trangThai'] = $trangThaiFilter;
    }
    if (!empty($keyword)) {
        $params['keyword'] = $keyword;
    }
    $useLimit = $targetLimit !== null ? (int)$targetLimit : $limit;
    if ($useLimit !== 5) {
        $params['limit'] = $useLimit;
    }
    if ((int)$targetPage > 1) {
        $params['pg'] = (int)$targetPage;
    }
    return 'index.php?' . http_build_query($params);
};
?>
<div class="max-w-7xl mx-auto space-y-5 pb-6">

    <!-- HEADER TRANG -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-slate-900 flex items-center gap-2.5">
                <i class="fa-solid fa-file-circle-check text-amber-600"></i>
                <span>Phê duyệt yêu cầu xuất bổ sung</span>
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Xem xét biên bản thiếu hàng và phê duyệt tạo phiếu yêu cầu xuất thành phẩm bổ sung (ký hiệu BS)
            </p>
        </div>

        <div class="flex items-center gap-2.5 self-start sm:self-auto">
            <button type="button" onclick="applyFilterYeuCau()"
                class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold flex items-center gap-2 shadow-xs transition cursor-pointer">
                <i class="fa-solid fa-rotate text-slate-500"></i>
                <span>Làm mới</span>
            </button>
        </div>
    </div>

    <!-- THÔNG BÁO LỖI NẾU KHÔNG TÌM THẤY YÊU CẦU -->
    <?php if (!empty($errorMessage)): ?>
        <div class="p-4 rounded-xl border border-rose-300 bg-rose-50 text-rose-900 flex items-start gap-3 shadow-xs">
            <i class="fa-solid fa-circle-exclamation text-rose-600 text-lg mt-0.5 shrink-0"></i>
            <div class="flex-1 text-sm">
                <strong class="font-bold block text-rose-950">Thông báo hệ thống</strong>
                <span class="text-rose-800 mt-0.5 block"><?= htmlspecialchars($errorMessage) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <!-- =================================================================== -->
    <!-- KHỐI 1: DANH SÁCH YÊU CẦU XUẤT BỔ SUNG (MỤC 6 & 12)                 -->
    <!-- =================================================================== -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-3.5 border-b border-slate-200 flex flex-col lg:flex-row items-start lg:items-center justify-between gap-3 bg-slate-50/60">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-list-check text-amber-600 text-base"></i>
                <h2 class="text-base font-bold text-slate-900 uppercase tracking-tight">
                    DANH SÁCH YÊU CẦU XUẤT BỔ SUNG
                </h2>
            </div>

            <!-- Bộ lọc trạng thái & Tìm kiếm -->
            <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full lg:w-auto">
                <select id="filterTrangThai" onchange="applyFilterYeuCau()"
                    class="py-2 px-3 text-xs bg-white border border-slate-300 rounded-lg text-slate-700 font-medium focus:outline-none focus:ring-1 focus:ring-amber-500">
                    <option value="CHO_PHE_DUYET" <?= ($trangThaiFilter ?? 'CHO_PHE_DUYET') === 'CHO_PHE_DUYET' ? 'selected' : '' ?>>Trạng thái: Chờ phê duyệt</option>
                    <option value="DA_PHE_DUYET" <?= ($trangThaiFilter ?? '') === 'DA_PHE_DUYET' ? 'selected' : '' ?>>Trạng thái: Đã phê duyệt</option>
                    <option value="TU_CHOI" <?= ($trangThaiFilter ?? '') === 'TU_CHOI' ? 'selected' : '' ?>>Trạng thái: Đã từ chối</option>
                    <option value="ALL" <?= ($trangThaiFilter ?? '') === 'ALL' ? 'selected' : '' ?>>Tất cả trạng thái</option>
                </select>

                <div class="relative w-full sm:w-64">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" id="searchKeyword" value="<?= htmlspecialchars($keyword ?? '', ENT_QUOTES, 'UTF-8') ?>"
                        onkeydown="if(event.key === 'Enter') applyFilterYeuCau()"
                        placeholder="Tìm mã yêu cầu, mã PXK, lô..."
                        class="w-full pl-8 pr-7 py-2 text-xs bg-white border border-slate-300 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-1 focus:ring-amber-500">
                    <?php if (!empty($keyword)): ?>
                        <button type="button" onclick="document.getElementById('searchKeyword').value=''; applyFilterYeuCau();"
                            class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer">
                            <i class="fa-solid fa-xmark text-xs"></i>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse erp-table text-sm">
                <thead>
                    <tr>
                        <th class="py-3.5 px-6">Mã yêu cầu</th>
                        <th class="py-3.5 px-4">Phiếu xuất kho gốc</th>
                        <th class="py-3.5 px-4">Ngày yêu cầu</th>
                        <th class="py-3.5 px-4">Người yêu cầu</th>
                        <th class="py-3.5 px-4 text-right">Số lượng đề nghị</th>
                        <th class="py-3.5 px-4">Lý do yêu cầu</th>
                        <th class="py-3.5 px-6 text-center">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php if (empty($danhSachYeuCau)): ?>
                        <!-- Luồng thay thế 2.1: Không có yêu cầu nào chờ duyệt -->
                        <tr>
                            <td colspan="7" class="py-10 text-center">
                                <div class="max-w-md mx-auto space-y-2">
                                    <i class="fa-solid fa-folder-open text-2xl text-slate-300 block"></i>
                                    <p class="text-sm font-bold text-slate-800">Không có yêu cầu xuất bổ sung nào cần phê duyệt</p>
                                    <?php if (($trangThaiFilter ?? 'CHO_PHE_DUYET') === 'CHO_PHE_DUYET'): ?>
                                        <div>
                                            <button type="button" onclick="document.getElementById('filterTrangThai').value='ALL'; applyFilterYeuCau();"
                                                class="text-xs text-amber-700 hover:text-amber-800 font-semibold underline cursor-pointer">
                                                Xem danh sách các yêu cầu đã phê duyệt
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($danhSachYeuCau as $row):
                            $isSelected = ($row['maBienBan'] === $selectedMaBienBan);
                            $isChoDuyet = $row['isChoPheDuyet'];
                        ?>
                            <tr onclick="selectYeuCau('<?= htmlspecialchars($row['maBienBan'], ENT_QUOTES, 'UTF-8') ?>')"
                                class="cursor-pointer transition-colors <?= $isSelected ? 'bg-amber-50/80 font-semibold ring-1 ring-inset ring-amber-300' : 'hover:bg-slate-50' ?>">
                                <td class="py-3.5 px-6 font-mono font-bold text-slate-900">
                                    <div class="flex items-center gap-2">
                                        <?php if ($isSelected): ?>
                                            <span class="w-1.5 h-4 rounded-sm bg-amber-600 shrink-0"></span>
                                        <?php endif; ?>
                                        <span><?= htmlspecialchars($row['maBienBan']) ?></span>
                                    </div>
                                </td>
                                <td class="py-3.5 px-4 font-mono text-slate-800 font-medium">
                                    <?= htmlspecialchars($row['maPXK']) ?>
                                </td>
                                <td class="py-3.5 px-4 text-slate-700">
                                    <?= !empty($row['ngayLap']) ? date('d/m/Y H:i', strtotime($row['ngayLap'])) : 'N/A' ?>
                                </td>
                                <td class="py-3.5 px-4 text-slate-800">
                                    <?= !empty($row['nguoiYeuCauHienThi']) ? htmlspecialchars($row['nguoiYeuCauHienThi']) : '<span class="text-slate-400 italic">Chưa ghi nhận</span>' ?>
                                </td>
                                <td class="py-3.5 px-4 text-right font-bold text-slate-900">
                                    <?= number_format((float)$row['soLuongThieu'], 0) ?> <?= htmlspecialchars($row['donViTinh'] ?? '') ?>
                                </td>
                                <td class="py-3.5 px-4 text-slate-700 max-w-xs truncate" title="<?= htmlspecialchars($row['lyDo'] ?? '') ?>">
                                    <?= htmlspecialchars($row['lyDo'] ?? '') ?>
                                </td>
                                <td class="py-3.5 px-6 text-center">
                                    <?php if ($isChoDuyet): ?>
                                        <span class="inline-flex items-center gap-2 text-sm font-medium text-slate-800">
                                            <span class="w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0"></span>
                                            <span>Chờ phê duyệt</span>
                                        </span>
                                    <?php elseif (!empty($row['isTuChoi'])): ?>
                                        <span class="inline-flex items-center gap-2 text-sm font-medium text-rose-700">
                                            <span class="w-2.5 h-2.5 rounded-full bg-rose-500 shrink-0"></span>
                                            <span>Đã từ chối</span>
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-2 text-sm font-medium text-slate-800">
                                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>
                                            <span>Đã phê duyệt</span>
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- PHÂN TRANG DANH SÁCH YÊU CẦU XUẤT BỔ SUNG -->
        <div class="px-6 py-3.5 border-t border-slate-200 bg-slate-50/50 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-600">
            <div class="flex flex-wrap items-center gap-3">
                <span>
                    <?php if ($totalRecords > 0): ?>
                        Đang hiển thị <strong class="text-slate-900"><?= $fromRecord ?>–<?= $toRecord ?></strong> trên tổng <strong class="text-slate-900"><?= $totalRecords ?></strong> yêu cầu
                    <?php else: ?>
                        Không có yêu cầu nào
                    <?php endif; ?>
                </span>

                <div class="flex items-center gap-1.5">
                    <label for="pageSizeSelect" class="text-slate-500">Hiển thị:</label>
                    <select id="pageSizeSelect" onchange="changePageSizeYeuCau(this.value)"
                        class="py-1 px-2 text-xs bg-white border border-slate-300 rounded-md text-slate-700 focus:outline-none focus:ring-1 focus:ring-amber-500">
                        <option value="5" <?= $limit === 5 ? 'selected' : '' ?>>5</option>
                        <option value="10" <?= $limit === 10 ? 'selected' : '' ?>>10</option>
                        <option value="20" <?= $limit === 20 ? 'selected' : '' ?>>20</option>
                        <option value="50" <?= $limit === 50 ? 'selected' : '' ?>>50</option>
                    </select>
                </div>
            </div>

            <?php if ($totalRecords > 0): ?>
                <nav class="flex items-center gap-1" aria-label="Phân trang yêu cầu xuất bổ sung">
                    <?php if ($currentPage <= 1): ?>
                        <button type="button" disabled
                            class="px-2.5 py-1 rounded-md border border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed">
                            Trang trước
                        </button>
                    <?php else: ?>
                        <a href="<?= htmlspecialchars($buildListUrl($currentPage - 1), ENT_QUOTES, 'UTF-8') ?>"
                            class="px-2.5 py-1 rounded-md border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-medium transition">
                            Trang trước
                        </a>
                    <?php endif; ?>

                    <?php
                    $pagesToShow = [];
                    if ($totalPages <= 7) {
                        for ($i = 1; $i <= $totalPages; $i++) $pagesToShow[] = $i;
                    } else {
                        $pagesToShow[] = 1;
                        if ($currentPage > 3) $pagesToShow[] = '...';
                        $start = max(2, $currentPage - 1);
                        $end = min($totalPages - 1, $currentPage + 1);
                        for ($i = $start; $i <= $end; $i++) $pagesToShow[] = $i;
                        if ($currentPage < $totalPages - 2) $pagesToShow[] = '...';
                        $pagesToShow[] = $totalPages;
                    }

                    foreach ($pagesToShow as $item):
                        if ($item === '...'): ?>
                            <span class="px-2 py-1 text-slate-400">...</span>
                        <?php elseif ((int)$item === $currentPage): ?>
                            <span aria-current="page"
                                class="px-2.5 py-1 rounded-md border border-slate-800 bg-slate-800 text-white font-semibold">
                                <?= (int)$item ?>
                            </span>
                        <?php else: ?>
                            <a href="<?= htmlspecialchars($buildListUrl((int)$item), ENT_QUOTES, 'UTF-8') ?>"
                                class="px-2.5 py-1 rounded-md border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-medium transition">
                                <?= (int)$item ?>
                            </a>
                        <?php endif;
                    endforeach;
                    ?>

                    <?php if ($currentPage >= $totalPages): ?>
                        <button type="button" disabled
                            class="px-2.5 py-1 rounded-md border border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed">
                            Trang tiếp theo
                        </button>
                    <?php else: ?>
                        <a href="<?= htmlspecialchars($buildListUrl($currentPage + 1), ENT_QUOTES, 'UTF-8') ?>"
                            class="px-2.5 py-1 rounded-md border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 font-medium transition">
                            Trang tiếp theo
                        </a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </div>
    </div>

    <!-- =================================================================== -->
    <!-- KHỐI 2: CHI TIẾT YÊU CẦU XUẤT BỔ SUNG & THAO TÁC PHÊ DUYỆT (MỤC 7, 8, 9, 12) -->
    <!-- =================================================================== -->
    <?php if (!empty($chiTietYeuCau)):
        $isChoDuyet = $chiTietYeuCau['isChoPheDuyet'];
        $isDaDuyet = $chiTietYeuCau['isDaPheDuyet'];
    ?>
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <!-- Header khu vực chi tiết (không lặp mã phiếu ở tiêu đề) -->
            <div class="px-6 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/70">
                <div class="flex flex-wrap items-center gap-3">
                    <i class="fa-solid fa-clipboard-check text-amber-600 text-lg"></i>
                    <h3 class="text-base font-bold text-slate-900">
                        Chi tiết yêu cầu xuất bổ sung
                    </h3>
                </div>
            </div>

            <!-- Hộp thông báo lỗi / cảnh báo nghiệp vụ -->
            <div id="actionErrorAlertBox" class="hidden mx-6 mt-5 p-4 rounded-xl border border-rose-300 bg-rose-50 text-rose-900 flex items-start gap-3">
                <i class="fa-solid fa-circle-xmark text-rose-600 text-lg mt-0.5 shrink-0"></i>
                <div class="flex-1 text-sm">
                    <strong class="font-bold block text-rose-950" id="actionErrorTitle">Không thể thực hiện thao tác</strong>
                    <span class="text-rose-800 text-xs mt-0.5 block" id="actionErrorMsg"></span>
                </div>
                <button type="button" onclick="hideActionError()" class="text-rose-400 hover:text-rose-700 p-1">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Nội dung chi tiết chia 2 khối rõ ràng: Thông tin thiếu hụt & Thông tin Phiếu xuất kho gốc -->
            <div class="p-6 grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Cột Trái (7 cột): Thông tin Biên bản thiếu hàng & Đề nghị xuất bổ sung -->
                <div class="lg:col-span-7 rounded-xl border border-slate-200 p-5 bg-white space-y-4">
                    <div class="border-b border-slate-100 pb-3">
                        <h4 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                            <i class="fa-solid fa-triangle-exclamation text-amber-600"></i>
                            <span>Thông tin biên bản thiếu hàng & đề nghị bổ sung</span>
                        </h4>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                        <div>
                            <span class="text-black font-bold block text-xs">Mã yêu cầu xuất bổ sung</span>
                            <span class="text-black font-mono font-normal mt-1 block">
                                <?= htmlspecialchars($chiTietYeuCau['maBienBan']) ?>
                            </span>
                        </div>
                        <div>
                            <span class="text-black font-bold block text-xs">
                                <?= $isDaDuyet && !empty($chiTietYeuCau['maPhieuYeuCauBoSung']) ? 'Mã Phiếu xuất bổ sung' : 'Mã PYC bổ sung dự kiến' ?>
                            </span>
                            <span class="text-black font-mono font-normal mt-1 block">
                                <?= htmlspecialchars($chiTietYeuCau['maPhieuYeuCauBoSung'] ?: $chiTietYeuCau['maPhieuYeuCauBoSungDuKien']) ?>
                                <?php if ($isDaDuyet && !empty($chiTietYeuCau['trangThaiPhieuBoSung'])): ?>
                                    <span class="font-sans text-xs font-normal text-black">(<?= htmlspecialchars($chiTietYeuCau['trangThaiPhieuBoSung']) ?>)</span>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div>
                            <span class="text-black font-bold block text-xs">Thành phẩm bị thiếu</span>
                            <span class="text-black font-normal mt-1 block">
                                <?= !empty($chiTietYeuCau['tenTP']) ? htmlspecialchars($chiTietYeuCau['tenTP']) : '<span class="text-slate-400 italic">Không xác định</span>' ?>
                            </span>
                        </div>
                        <div>
                            <span class="text-black font-bold block text-xs">Mã lô thành phẩm</span>
                            <span class="text-black font-mono font-normal mt-1 block"><?= htmlspecialchars($chiTietYeuCau['maLo']) ?></span>
                        </div>
                        <div>
                            <span class="text-black font-bold block text-xs">Số lượng đề nghị xuất bổ sung</span>
                            <span class="text-black font-normal mt-1 block">
                                <?= number_format((float)$chiTietYeuCau['soLuongThieu'], 0) ?> <?= htmlspecialchars($chiTietYeuCau['donViTinh'] ?? '') ?>
                            </span>
                        </div>
                        <div>
                            <span class="text-black font-bold block text-xs">Ngày lập biên bản thiếu hàng</span>
                            <span class="text-black font-normal mt-1 block">
                                <?= !empty($chiTietYeuCau['ngayLap']) ? date('d/m/Y H:i', strtotime($chiTietYeuCau['ngayLap'])) : 'N/A' ?>
                            </span>
                        </div>
                        <div class="sm:col-span-2">
                            <span class="text-black font-bold block text-xs">Lý do yêu cầu / Nội dung thiếu hụt</span>
                            <div class="mt-1 p-3 rounded-lg bg-slate-50 border border-slate-200 text-black font-normal text-sm">
                                <?= !empty($chiTietYeuCau['lyDo']) ? htmlspecialchars($chiTietYeuCau['lyDo']) : 'Không có ghi chú lý do' ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Cột Phải (5 cột): Thông tin Phiếu xuất kho gốc liên quan -->
                <div class="lg:col-span-5 rounded-xl border border-slate-200 p-5 bg-slate-50/60 space-y-4">
                    <div class="border-b border-slate-200 pb-3">
                        <h4 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                            <i class="fa-solid fa-file-invoice text-amber-600"></i>
                            <span>Thông tin Phiếu xuất kho gốc</span>
                        </h4>
                    </div>

                    <div class="space-y-3 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-black font-bold text-xs">Mã Phiếu xuất kho gốc:</span>
                            <span class="font-mono font-normal text-black text-right"><?= htmlspecialchars($chiTietYeuCau['maPXK']) ?></span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-black font-bold text-xs">Mã Lệnh điều phối gốc:</span>
                            <span class="font-mono font-normal text-black text-right"><?= htmlspecialchars($chiTietYeuCau['maLenhDieuPhoi'] ?? 'N/A') ?></span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-black font-bold text-xs">Kho xuất hàng:</span>
                            <span class="font-normal text-black text-right"><?= htmlspecialchars($chiTietYeuCau['tenKho'] ?? ($chiTietYeuCau['maKho'] ?? 'N/A')) ?></span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-black font-bold text-xs">Đơn vị nhận hàng:</span>
                            <span class="font-normal text-black text-right"><?= htmlspecialchars($chiTietYeuCau['donViYeuCau'] ?? 'N/A') ?></span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-black font-bold text-xs">Nhân viên xuất kho:</span>
                            <span class="font-normal text-black text-right"><?= htmlspecialchars($chiTietYeuCau['nguoiLapPXK'] ?? 'N/A') ?></span>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-black font-bold text-xs">Ngày xuất thực tế:</span>
                            <span class="font-normal text-black text-right">
                                <?= !empty($chiTietYeuCau['ngayXuatThucTe']) ? date('d/m/Y H:i', strtotime($chiTietYeuCau['ngayXuatThucTe'])) : 'N/A' ?>
                            </span>
                        </div>
                        <?php if (!empty($chiTietYeuCau['ghiChuPXK'])): ?>
                            <div class="pt-2 border-t border-slate-200">
                                <span class="text-black font-bold block text-xs">Ghi chú Phiếu xuất kho gốc:</span>
                                <span class="text-black font-normal text-xs mt-1 block"><?= htmlspecialchars($chiTietYeuCau['ghiChuPXK']) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- FORM NHẬP LÝ DO TỪ CHỐI (Mặc định ẩn, mở khi bấm nút "Từ chối" - Mục 9) -->
            <?php if ($isChoDuyet): ?>
                <div id="rejectFormContainer" class="hidden mx-6 mb-5 p-5 rounded-xl border border-rose-200 bg-rose-50/50 space-y-3">
                    <div class="flex items-center justify-between">
                        <h4 class="text-sm font-bold text-rose-950 flex items-center gap-2">
                            <i class="fa-solid fa-ban text-rose-600"></i>
                            <span>Nhập lý do từ chối yêu cầu xuất bổ sung</span>
                        </h4>
                        <span class="text-xs text-slate-500" id="rejectCharCounter">0 / 255 ký tự</span>
                    </div>
                    <div>
                        <textarea id="inputLyDoTuChoi" rows="3" maxlength="255"
                            oninput="updateRejectCharCount(this)"
                            placeholder="Nhập lý do từ chối yêu cầu xuất bổ sung (bắt buộc, tối đa 255 ký tự)..."
                            class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg bg-white text-slate-900 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2.5">
                        <button type="button" onclick="closeRejectForm()"
                            class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer">
                            Hủy
                        </button>
                        <button type="button" id="btnSubmitReject" onclick="submitRejectAction('<?= htmlspecialchars($chiTietYeuCau['maBienBan'], ENT_QUOTES, 'UTF-8') ?>')"
                            class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold flex items-center gap-1.5 cursor-pointer">
                            <i class="fa-solid fa-paper-plane"></i>
                            <span>Xác nhận từ chối</span>
                        </button>
                    </div>
                </div>
            <?php endif; ?>

            <!-- KHU VỰC THAO TÁC: NÚT "TỪ CHỐI" VÀ "PHÊ DUYỆT" (MỤC 8, 9, 12) -->
            <div id="actionFooterBar" class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-end gap-3">
                <div class="flex items-center gap-3">
                    <?php if ($isChoDuyet): ?>
                        <button type="button" id="btnOpenReject" onclick="openRejectForm()"
                            class="px-4 py-2.5 rounded-lg border border-rose-300 bg-white hover:bg-rose-50 text-rose-700 text-xs font-bold flex items-center gap-2 transition cursor-pointer">
                            <i class="fa-solid fa-xmark"></i>
                            <span>Từ chối</span>
                        </button>

                        <button type="button" id="btnOpenApproveModal" onclick="openApproveModal('<?= htmlspecialchars($chiTietYeuCau['maBienBan'], ENT_QUOTES, 'UTF-8') ?>', '<?= htmlspecialchars($chiTietYeuCau['maPXK'], ENT_QUOTES, 'UTF-8') ?>', '<?= htmlspecialchars($chiTietYeuCau['maPhieuYeuCauBoSungDuKien'], ENT_QUOTES, 'UTF-8') ?>')"
                            class="px-5 py-2.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold flex items-center gap-2 shadow-sm transition active:scale-95 cursor-pointer">
                            <i class="fa-solid fa-check"></i>
                            <span>Phê duyệt</span>
                        </button>
                    <?php elseif (!empty($chiTietYeuCau['isTuChoi'])): ?>
                        <button type="button" disabled
                            class="px-5 py-2.5 rounded-lg bg-rose-100 text-rose-800 border border-rose-300 text-xs font-bold flex items-center gap-2 cursor-not-allowed">
                            <i class="fa-solid fa-ban"></i>
                            <span>Đã từ chối</span>
                        </button>
                    <?php else: ?>
                        <button type="button" disabled
                            class="px-5 py-2.5 rounded-lg bg-emerald-100 text-emerald-800 border border-emerald-300 text-xs font-bold flex items-center gap-2 cursor-not-allowed">
                            <i class="fa-solid fa-check-double"></i>
                            <span>Đã phê duyệt</span>
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- ==================== HỘP THOẠI XÁC NHẬN PHÊ DUYỆT (MỤC 8 - BƯỚC 6) ==================== -->
<div id="approveConfirmModal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 max-w-md w-full overflow-hidden">
        <div class="p-6 text-center space-y-3">
            <div class="w-12 h-12 rounded-full bg-amber-100 text-amber-600 flex items-center justify-center mx-auto text-xl">
                <i class="fa-solid fa-file-circle-check"></i>
            </div>
            <h3 class="text-base font-bold text-slate-900">Xác nhận phê duyệt yêu cầu xuất bổ sung?</h3>
            <p class="text-xs text-slate-600 leading-relaxed">
                Bạn xác nhận đồng ý phê duyệt yêu cầu <strong id="modalApproveMaBienBan" class="font-mono text-slate-900"></strong>
                (tham chiếu Phiếu xuất kho gốc <strong id="modalApproveMaPXK" class="font-mono text-slate-900"></strong>)?
                <br>Hệ thống sẽ tự động tạo Phiếu yêu cầu xuất bổ sung <strong id="modalApproveMaPYCBS" class="font-mono text-amber-800"></strong> ở trạng thái <strong>"Chờ xử lý"</strong> gửi Quản lý kho.
            </p>
        </div>
        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-2.5">
            <button type="button" onclick="closeApproveModal()"
                class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer">
                Hủy
            </button>
            <button type="button" id="btnConfirmApproveSubmit" onclick="confirmApproveSubmit()"
                class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold flex items-center gap-1.5 cursor-pointer">
                <i class="fa-solid fa-check"></i>
                <span>Đồng ý phê duyệt</span>
            </button>
        </div>
    </div>
</div>

<!-- ==================== JAVASCRIPT XỬ LÝ NGHIỆP VỤ UC 4.3 ==================== -->
<script>
let pendingApproveMaBienBan = '';

function buildYeuCauListUrl(overrides = {}) {
    const state = {
        trangThai: document.getElementById('filterTrangThai') ? document.getElementById('filterTrangThai').value.trim() : 'CHO_PHE_DUYET',
        keyword: document.getElementById('searchKeyword') ? document.getElementById('searchKeyword').value.trim() : '',
        pg: <?= (int)$currentPage ?>,
        limit: document.getElementById('pageSizeSelect') ? (parseInt(document.getElementById('pageSizeSelect').value, 10) || 5) : <?= (int)$limit ?>,
        yc: '',
        ...overrides
    };

    const params = ['page=vPheDuyetXuatBoSung'];
    if (state.yc) params.push('yc=' + encodeURIComponent(state.yc));
    if (state.trangThai) params.push('trangThai=' + encodeURIComponent(state.trangThai));
    if (state.keyword) params.push('keyword=' + encodeURIComponent(state.keyword));
    if (state.pg > 1) params.push('pg=' + encodeURIComponent(state.pg));
    if (state.limit !== 5) params.push('limit=' + encodeURIComponent(state.limit));
    return 'index.php?' + params.join('&');
}

function applyFilterYeuCau() {
    window.location.href = buildYeuCauListUrl({ pg: 1, yc: '' });
}

function changePageSizeYeuCau(newLimit) {
    window.location.href = buildYeuCauListUrl({ limit: parseInt(newLimit, 10) || 5, pg: 1, yc: '' });
}

function selectYeuCau(maBienBan) {
    if (!maBienBan) return;
    window.location.href = buildYeuCauListUrl({ yc: maBienBan });
}

function showActionError(title, message) {
    const box = document.getElementById('actionErrorAlertBox');
    const titleEl = document.getElementById('actionErrorTitle');
    const msgEl = document.getElementById('actionErrorMsg');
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

function hideActionError() {
    const box = document.getElementById('actionErrorAlertBox');
    if (box) box.classList.add('hidden');
}

// Hộp thoại xác nhận Phê duyệt (Mục 8)
function openApproveModal(maBienBan, maPXK, maPYCBS) {
    hideActionError();
    closeRejectForm();
    pendingApproveMaBienBan = maBienBan;
    const elBB = document.getElementById('modalApproveMaBienBan');
    const elPXK = document.getElementById('modalApproveMaPXK');
    const elPYC = document.getElementById('modalApproveMaPYCBS');
    if (elBB) elBB.textContent = maBienBan;
    if (elPXK) elPXK.textContent = maPXK;
    if (elPYC) elPYC.textContent = maPYCBS;

    const modal = document.getElementById('approveConfirmModal');
    if (modal) modal.classList.remove('hidden');
}

// Luồng 7.1: Ban giám đốc hủy thao tác xác nhận -> Đóng hộp thoại, giữ nguyên giao diện chi tiết, không lưu thay đổi
function closeApproveModal() {
    const modal = document.getElementById('approveConfirmModal');
    if (modal) modal.classList.add('hidden');
}

function confirmApproveSubmit() {
    if (!pendingApproveMaBienBan) return;
    const btn = document.getElementById('btnConfirmApproveSubmit');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Đang xử lý...</span>';
    }

    const formData = new FormData();
    formData.append('action', 'approve');
    formData.append('maBienBan', pendingApproveMaBienBan);
    formData.append('csrf_token', window.csrfToken || '');

    fetch('index.php?page=vPheDuyetXuatBoSung&action=approve', {
        method: 'POST',
        body: formData,
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-Token': window.csrfToken || ''
        }
    })
    .then(res => res.json())
    .then(data => {
        closeApproveModal();
        if (data.success) {
            if (typeof showToast === 'function') {
                showToast(data.message || 'Phê duyệt yêu cầu xuất bổ sung thành công!', 'success');
            }
            setTimeout(() => {
                window.location.href = 'index.php?page=vPheDuyetXuatBoSung&trangThai=ALL&yc=' + encodeURIComponent(pendingApproveMaBienBan);
            }, 1200);
        } else {
            showActionError('Không thể phê duyệt yêu cầu', data.message || 'Đã xảy ra lỗi khi phê duyệt!');
            if (data.requireReload) {
                setTimeout(() => window.location.reload(), 1800);
            }
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-check"></i><span>Đồng ý phê duyệt</span>';
            }
        }
    })
    .catch(err => {
        closeApproveModal();
        showActionError('Lỗi kết nối hệ thống', 'Không thể kết nối tới máy chủ: ' + err.message);
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-check"></i><span>Đồng ý phê duyệt</span>';
        }
    });
}

// Form nhập lý do Từ chối (Mục 9) - Ẩn khu vực 2 nút Từ chối / Phê duyệt khi mở form nhập lý do
function openRejectForm() {
    hideActionError();
    const container = document.getElementById('rejectFormContainer');
    const footerBar = document.getElementById('actionFooterBar');
    const input = document.getElementById('inputLyDoTuChoi');
    if (footerBar) {
        footerBar.classList.add('hidden');
    }
    if (container) {
        container.classList.remove('hidden');
        if (input) {
            input.focus();
        }
    }
}

function closeRejectForm() {
    hideActionError();
    const container = document.getElementById('rejectFormContainer');
    const footerBar = document.getElementById('actionFooterBar');
    const input = document.getElementById('inputLyDoTuChoi');
    if (container) container.classList.add('hidden');
    if (footerBar) {
        footerBar.classList.remove('hidden');
    }
    if (input) {
        input.value = '';
        updateRejectCharCount(input);
    }
}

function updateRejectCharCount(textarea) {
    const counter = document.getElementById('rejectCharCounter');
    if (counter && textarea) {
        counter.textContent = textarea.value.length + ' / 255 ký tự';
    }
}

function submitRejectAction(maBienBan) {
    hideActionError();
    const input = document.getElementById('inputLyDoTuChoi');
    const lyDo = input ? input.value.trim() : '';

    if (!lyDo) {
        if (input) input.focus();
        showActionError('Thiếu lý do từ chối', 'Vui lòng nhập lý do từ chối yêu cầu xuất bổ sung (Lý do từ chối là bắt buộc)!');
        return;
    }

    if (lyDo.length > 255) {
        if (input) input.focus();
        showActionError('Vượt quá giới hạn ký tự', 'Lý do từ chối không được vượt quá 255 ký tự!');
        return;
    }

    const btn = document.getElementById('btnSubmitReject');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Đang gửi...</span>';
    }

    const formData = new FormData();
    formData.append('action', 'reject');
    formData.append('maBienBan', maBienBan);
    formData.append('lyDoTuChoi', lyDo);
    formData.append('csrf_token', window.csrfToken || '');

    fetch('index.php?page=vPheDuyetXuatBoSung&action=reject', {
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
                showToast(data.message || 'Đã từ chối yêu cầu xuất bổ sung!', 'success');
            }
            setTimeout(() => window.location.reload(), 1200);
        } else {
            showActionError('Không thể lưu kết quả từ chối', data.message || 'Đã xảy ra lỗi khi từ chối yêu cầu!');
            if (data.requireReload) {
                setTimeout(() => window.location.reload(), 1800);
            }
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i><span>Xác nhận từ chối</span>';
            }
        }
    })
    .catch(err => {
        showActionError('Lỗi kết nối hệ thống', 'Không thể kết nối tới máy chủ: ' + err.message);
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-paper-plane"></i><span>Xác nhận từ chối</span>';
        }
    });
}
</script>
