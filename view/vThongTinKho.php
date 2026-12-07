<?php
$e = function ($val) {
    return htmlspecialchars((string)($val ?? ''), ENT_QUOTES, 'UTF-8');
};

$sucChuaHienTai = (float)($khoInfo['sucChuaHienTai'] ?? 0);
$sucChuaToiDa = (float)($khoInfo['sucChuaToiDa'] ?? 0);
$tyLeLapDay = $sucChuaToiDa > 0 ? min(100, round(($sucChuaHienTai / $sucChuaToiDa) * 100, 1)) : 0;
$barColor = $tyLeLapDay >= 90 ? 'bg-rose-600' : ($tyLeLapDay >= 75 ? 'bg-amber-500' : 'bg-emerald-600');

$todayTs = strtotime(date('Y-m-d'));
$dsLoFormatted = [];
foreach (($dsLoTonKho ?? []) as $lo) {
    $hsdRaw = $lo['hanSuDung'] ?? '';
    $hsdFmt = $hsdRaw ? date('d/m/Y', strtotime($hsdRaw)) : '—';
    $daysLeft = $hsdRaw ? (int)floor((strtotime($hsdRaw) - $todayTs) / 86400) : null;
    $dsLoFormatted[] = [
        'maLo'          => (string)($lo['maLo'] ?? ''),
        'loaiHang'      => (string)($lo['loaiHang'] ?? ''),
        'maHang'        => (string)($lo['maHang'] ?? ''),
        'tenHang'       => (string)($lo['tenHang'] ?? ''),
        'donViTinh'     => (string)($lo['donViTinh'] ?? ''),
        'maViTri'       => (string)($lo['maViTri'] ?? ''),
        'slTon'         => (float)($lo['slTon'] ?? 0),
        'soLuongTamGiu' => (float)($lo['soLuongTamGiu'] ?? 0),
        'khaDung'       => (float)($lo['khaDung'] ?? 0),
        'hanSuDung'     => $hsdFmt,
        'daysLeft'      => $daysLeft,
        'trangThai'     => (string)($lo['trangThai'] ?? '')
    ];
}
?>

<div class="max-w-7xl mx-auto space-y-5 pb-6">

    <!-- HEADER TRANG -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
                <span>Trang chủ</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <span class="font-semibold text-slate-800">Thông tin kho phụ trách</span>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Thông tin kho phụ trách</h1>
            <p class="text-xs sm:text-sm text-slate-500 mt-1">
                Tổng quan kho được phân công, đầu việc chờ xử lý, tình trạng kệ và tồn kho theo thứ tự FEFO
            </p>
        </div>

        <div class="flex items-center gap-2.5 self-start sm:self-auto">
            <button type="button" onclick="window.location.reload()"
                class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold flex items-center gap-1.5 shadow-sm transition cursor-pointer">
                <i class="fa-solid fa-rotate text-slate-400"></i>
                <span>Làm mới</span>
            </button>
        </div>
    </div>

    <?php if (empty($maKho) || empty($khoInfo)): ?>
        <!-- TRẠNG THÁI CHƯA ĐƯỢC GÁN KHO -->
        <div class="bg-white rounded-xl border border-amber-200 shadow-sm p-6 flex items-start gap-4">
            <div class="w-10 h-10 rounded-lg bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center shrink-0">
                <i class="fa-solid fa-triangle-exclamation text-lg"></i>
            </div>
            <div class="space-y-1">
                <h2 class="text-base font-bold text-slate-900">Tài khoản chưa được phân công kho phụ trách</h2>
                <p class="text-sm text-slate-600">
                    <?= empty($maKho)
                        ? 'Tài khoản hiện tại chưa được gán mã kho trong hồ sơ nhân viên.'
                        : 'Không tìm thấy thông tin kho <strong>' . $e($maKho) . '</strong> trong hệ thống.' ?>
                    Vui lòng liên hệ <strong>Quản lý kho</strong> hoặc <strong>Quản trị viên</strong> để cập nhật phân công kho làm việc.
                </p>
            </div>
        </div>
    <?php else: ?>

        <!-- KHỐI 1: THÔNG TIN KHO PHỤ TRÁCH & NHÂN SỰ CÙNG TRỰC -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            <!-- Thông tin kho (8 cột) -->
            <div class="lg:col-span-8 bg-white rounded-xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between gap-5">
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3.5">
                        <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                            <i class="fa-solid fa-warehouse text-amber-600"></i>
                            <span>Thông tin chung kho phụ trách</span>
                        </h2>
                    </div>

                    <?php $isActiveKho = ($khoInfo['trangThai'] ?? '') === 'Hoạt động'; ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-4 pt-4 text-sm">
                        <div>
                            <span class="text-xs text-slate-500 block">Tên kho</span>
                            <span class="font-bold text-slate-900 mt-0.5 block"><?= $e($khoInfo['tenKho']) ?></span>
                        </div>
                        <div>
                            <span class="text-xs text-slate-500 block">Mã kho</span>
                            <span class="font-mono font-bold text-slate-900 mt-0.5 block"><?= $e($khoInfo['maKho']) ?></span>
                        </div>
                        <div>
                            <span class="text-xs text-slate-500 block">Loại kho</span>
                            <span class="font-semibold text-slate-800 mt-0.5 block"><?= $e($khoInfo['loaiKho']) ?></span>
                        </div>
                        <div>
                            <span class="text-xs text-slate-500 block">Điều kiện bảo quản</span>
                            <span class="font-semibold text-slate-800 mt-0.5 block"><?= $e($khoInfo['dieuKienBaoQuan']) ?></span>
                        </div>
                        <div>
                            <span class="text-xs text-slate-500 block">Địa chỉ</span>
                            <span class="font-medium text-slate-800 mt-0.5 block"><?= $e($khoInfo['diaChi'] ?: '—') ?></span>
                        </div>
                        <div>
                            <span class="text-xs text-slate-500 block">Trạng thái</span>
                            <span class="inline-flex items-center gap-1.5 font-semibold mt-0.5 <?= $isActiveKho ? 'text-emerald-700' : 'text-rose-700' ?>">
                                <span class="w-2 h-2 rounded-full <?= $isActiveKho ? 'bg-emerald-500' : 'bg-rose-500' ?>"></span>
                                <?= $e($khoInfo['trangThai']) ?>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Thanh tiến độ sức chứa -->
                <div class="pt-4 border-t border-slate-100">
                    <div class="flex items-center justify-between text-xs mb-1.5">
                        <span class="font-semibold text-slate-700">Mức độ sử dụng sức chứa kho</span>
                        <span class="tabular-nums font-bold text-slate-900">
                            <?= number_format($sucChuaHienTai, 0, ',', '.') ?> / <?= number_format($sucChuaToiDa, 0, ',', '.') ?>
                            <span class="text-slate-500 font-semibold ml-1">(<?= $tyLeLapDay ?>%)</span>
                        </span>
                    </div>
                    <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full <?= $barColor ?> rounded-full transition-all" style="width: <?= $tyLeLapDay ?>%"></div>
                    </div>
                </div>
            </div>

            <!-- Nhân sự cùng trực kho (4 cột) -->
            <div class="lg:col-span-4 bg-white rounded-xl border border-slate-200 shadow-sm p-6 flex flex-col">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3.5">
                    <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                        <i class="fa-solid fa-users text-amber-600"></i>
                        <span>Nhân sự trực kho</span>
                    </h2>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700 tabular-nums">
                        <?= count($dsNhanSu) ?> người
                    </span>
                </div>

                <div class="divide-y divide-slate-100 mt-2 flex-1 overflow-y-auto max-h-56">
                    <?php if (empty($dsNhanSu)): ?>
                        <div class="py-6 text-center text-xs text-slate-400">Chưa có nhân sự nào được gán vào kho này.</div>
                    <?php else: ?>
                        <?php foreach ($dsNhanSu as $nv):
                            $isMe = ($nv['maNV'] ?? '') === ($user['maNV'] ?? '');
                        ?>
                            <div class="py-2.5 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-full bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center shrink-0">
                                        <?= $e(mb_substr($nv['hoTen'] ?? 'NV', 0, 2)) ?>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="text-xs font-semibold text-slate-900 truncate">
                                            <?= $e($nv['hoTen']) ?>
                                            <?php if ($isMe): ?>
                                                <span class="text-[10px] font-semibold text-amber-700 bg-amber-50 border border-amber-200 px-1.5 py-0.2 rounded ml-1">Bạn</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-[11px] text-slate-500 truncate">
                                            <?= $e($nv['vaiTro']) ?><?= !empty($nv['soDienThoai']) ? ' • ' . $e($nv['soDienThoai']) : '' ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- KHỐI 2: VIỆC CẦN LÀM NGAY (3 THẺ KPI ĐIỀU HƯỚNG) -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <a href="<?= $e($urlNhap) ?>"
                class="group bg-white rounded-xl border border-slate-200 hover:border-amber-400 shadow-sm p-5 flex items-center justify-between gap-4 transition">
                <div class="flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-lg bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-dolly text-base"></i>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-slate-500">Lệnh chờ nhập kho</div>
                        <div class="text-2xl font-bold text-slate-900 tabular-nums mt-0.5"><?= (int)$viecCanLam['lenhChoNhap'] ?></div>
                    </div>
                </div>
                <i class="fa-solid fa-chevron-right text-xs text-slate-300 group-hover:text-amber-600 transition"></i>
            </a>

            <a href="<?= $e($urlXuat) ?>"
                class="group bg-white rounded-xl border border-slate-200 hover:border-amber-400 shadow-sm p-5 flex items-center justify-between gap-4 transition">
                <div class="flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-lg bg-amber-50 border border-amber-200 text-amber-600 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-truck-ramp-box text-base"></i>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-slate-500">Lệnh chờ xuất kho</div>
                        <div class="text-2xl font-bold text-slate-900 tabular-nums mt-0.5"><?= (int)$viecCanLam['lenhChoXuat'] ?></div>
                    </div>
                </div>
                <i class="fa-solid fa-chevron-right text-xs text-slate-300 group-hover:text-amber-600 transition"></i>
            </a>

            <a href="<?= $e($urlTieuHuy) ?>"
                class="group bg-white rounded-xl border border-slate-200 hover:border-amber-400 shadow-sm p-5 flex items-center justify-between gap-4 transition">
                <div class="flex items-center gap-3.5">
                    <div class="w-10 h-10 rounded-lg bg-rose-50 border border-rose-200 text-rose-600 flex items-center justify-center shrink-0">
                        <i class="fa-solid fa-file-circle-xmark text-base"></i>
                    </div>
                    <div>
                        <div class="text-xs font-semibold text-slate-500">Đề nghị chờ xuất tiêu hủy</div>
                        <div class="text-2xl font-bold text-slate-900 tabular-nums mt-0.5"><?= (int)$viecCanLam['deNghiTieuHuy'] ?></div>
                    </div>
                </div>
                <i class="fa-solid fa-chevron-right text-xs text-slate-300 group-hover:text-amber-600 transition"></i>
            </a>
        </div>

        <!-- KHỐI 3: TÌNH TRẠNG VỊ TRÍ KỆ TRONG KHO -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-3.5 border-b border-slate-100">
                <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-table-cells text-amber-600"></i>
                    <span>Tình trạng vị trí kệ trong kho</span>
                </h2>
                <span class="text-xs text-slate-500 font-medium tabular-nums">
                    Tổng cộng: <strong class="text-slate-900"><?= (int)$thongKeViTri['tongKe'] ?></strong> vị trí kệ
                </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-4">
                <div class="rounded-lg border border-slate-200 bg-slate-50/70 px-4 py-3">
                    <div class="flex items-center gap-2 text-xs text-slate-600">
                        <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                        <span>Kệ trống</span>
                    </div>
                    <div class="text-xl font-bold text-slate-900 tabular-nums mt-1"><?= (int)$thongKeViTri['trong'] ?></div>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50/70 px-4 py-3">
                    <div class="flex items-center gap-2 text-xs text-slate-600">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span>Đang chứa hàng</span>
                    </div>
                    <div class="text-xl font-bold text-slate-900 tabular-nums mt-1"><?= (int)$thongKeViTri['dangChua'] ?></div>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50/70 px-4 py-3">
                    <div class="flex items-center gap-2 text-xs text-slate-600">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        <span>Đã đầy</span>
                    </div>
                    <div class="text-xl font-bold text-slate-900 tabular-nums mt-1"><?= (int)$thongKeViTri['day'] ?></div>
                </div>
                <div class="rounded-lg border border-slate-200 bg-slate-50/70 px-4 py-3">
                    <div class="flex items-center gap-2 text-xs text-slate-600">
                        <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                        <span>Khóa / Bảo trì</span>
                    </div>
                    <div class="text-xl font-bold text-slate-900 tabular-nums mt-1"><?= (int)$thongKeViTri['khoaBaoTri'] ?></div>
                </div>
            </div>
        </div>

        <!-- KHỐI 4: DANH SÁCH LÔ HÀNG ĐANG LƯU TẠI KHO (FEFO) -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/40">
                <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                    <i class="fa-solid fa-boxes-stacked text-amber-600"></i>
                    <span>Danh sách lô hàng đang lưu tại kho (FEFO)</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 tabular-nums"><?= count($dsLoFormatted) ?></span>
                </h2>

                <div class="relative w-full sm:w-72">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" id="ttkSearchInput" oninput="filterStockLots()"
                        placeholder="Tìm mã lô, tên hàng, vị trí kệ..."
                        class="w-full pl-8 pr-7 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:border-amber-500">
                    <button type="button" id="ttkClearSearchBtn" onclick="clearLotSearch()" title="Xóa tìm kiếm"
                        class="hidden absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer">
                        <i class="fa-solid fa-xmark text-xs"></i>
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse erp-table text-xs">
                    <thead>
                        <tr class="bg-slate-100/80 text-slate-700 uppercase font-semibold text-[11px] tracking-wider border-b border-slate-200 whitespace-nowrap">
                            <th class="py-3 px-5">Mã lô</th>
                            <th class="py-3 px-4">Tên hàng hóa</th>
                            <th class="py-3 px-4">Vị trí kệ</th>
                            <th class="py-3 px-4 text-right">SL tồn</th>
                            <th class="py-3 px-4 text-right">Tạm giữ</th>
                            <th class="py-3 px-4 text-right">Khả dụng</th>
                            <th class="py-3 px-5">Hạn sử dụng</th>
                        </tr>
                    </thead>
                    <tbody id="ttkStockBody" class="divide-y divide-slate-100"></tbody>
                </table>
            </div>

            <div class="px-6 py-3 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-500">
                <div id="ttkPaginationInfo">Đang tải danh sách lô hàng...</div>
                <div id="ttkPaginationControls" class="flex items-center gap-1.5"></div>
            </div>
        </div>

    <?php endif; ?>
</div>

<?php if (!empty($maKho) && !empty($khoInfo)): ?>
<script>
(function () {
    const stockLots = <?= json_encode($dsLoFormatted, JSON_UNESCAPED_UNICODE) ?>;
    const pageSize = 10;
    let currentPage = 1;
    let searchKeyword = '';

    function esc(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function fmtNum(n) {
        return Number(n || 0).toLocaleString('vi-VN', { maximumFractionDigits: 2 });
    }

    function renderExpiryBadge(item) {
        if (!item.hanSuDung || item.hanSuDung === '—') {
            return '<span class="text-slate-400">—</span>';
        }
        if (item.daysLeft !== null && item.daysLeft < 0) {
            return `<span class="font-semibold text-rose-600 tabular-nums">${esc(item.hanSuDung)} (Hết hạn)</span>`;
        }
        if (item.daysLeft !== null && item.daysLeft <= 30) {
            return `<span class="font-semibold text-amber-700 tabular-nums">${esc(item.hanSuDung)} (Còn ${item.daysLeft} ngày)</span>`;
        }
        return `<span class="text-slate-700 font-medium tabular-nums">${esc(item.hanSuDung)}</span>`;
    }

    function renderTable() {
        const tbody = document.getElementById('ttkStockBody');
        const infoEl = document.getElementById('ttkPaginationInfo');
        const ctrlEl = document.getElementById('ttkPaginationControls');
        if (!tbody) return;

        const kw = searchKeyword.trim().toLowerCase();
        const filtered = stockLots.filter(item => {
            if (!kw) return true;
            return (item.maLo || '').toLowerCase().includes(kw)
                || (item.tenHang || '').toLowerCase().includes(kw)
                || (item.maHang || '').toLowerCase().includes(kw)
                || (item.maViTri || '').toLowerCase().includes(kw);
        });

        const total = filtered.length;
        const totalPages = Math.max(1, Math.ceil(total / pageSize));
        if (currentPage > totalPages) currentPage = totalPages;
        if (currentPage < 1) currentPage = 1;

        const startIdx = (currentPage - 1) * pageSize;
        const pageItems = filtered.slice(startIdx, startIdx + pageSize);

        if (pageItems.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="py-10 text-center text-slate-500 text-sm">
                        <div class="flex flex-col items-center gap-2">
                            <i class="fa-solid fa-box-open text-2xl text-slate-300"></i>
                            <span>${kw ? 'Không tìm thấy lô hàng phù hợp với từ khóa tìm kiếm.' : 'Hiện chưa có lô hàng nào đang lưu trong kho này.'}</span>
                        </div>
                    </td>
                </tr>
            `;
        } else {
            tbody.innerHTML = pageItems.map(item => `
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-3 px-5 font-mono font-semibold text-slate-900 whitespace-nowrap">${esc(item.maLo)}</td>
                    <td class="py-3 px-4">
                        <div class="font-semibold text-slate-900">${esc(item.tenHang)}</div>
                        <div class="text-[11px] text-slate-500">${esc(item.maHang)} • ${esc(item.donViTinh)}</div>
                    </td>
                    <td class="py-3 px-4 font-mono font-medium text-slate-700 whitespace-nowrap">${esc(item.maViTri)}</td>
                    <td class="py-3 px-4 text-right font-semibold text-slate-900 tabular-nums whitespace-nowrap">${fmtNum(item.slTon)}</td>
                    <td class="py-3 px-4 text-right text-slate-600 tabular-nums whitespace-nowrap">${fmtNum(item.soLuongTamGiu)}</td>
                    <td class="py-3 px-4 text-right font-bold text-emerald-700 tabular-nums whitespace-nowrap">${fmtNum(item.khaDung)}</td>
                    <td class="py-3 px-5 whitespace-nowrap">${renderExpiryBadge(item)}</td>
                </tr>
            `).join('');
        }

        if (infoEl) {
            const fromNum = total === 0 ? 0 : startIdx + 1;
            const toNum = Math.min(total, startIdx + pageSize);
            infoEl.textContent = `Hiển thị ${fromNum}–${toNum} trên tổng số ${total} lô hàng`;
        }
        if (typeof window.renderWmsPagination === 'function') {
            window.renderWmsPagination(ctrlEl, currentPage, totalPages, function (p) {
                currentPage = p;
                renderTable();
            });
        }
    }

    window.filterStockLots = function () {
        const input = document.getElementById('ttkSearchInput');
        const clearBtn = document.getElementById('ttkClearSearchBtn');
        searchKeyword = input ? input.value : '';
        if (clearBtn) clearBtn.classList.toggle('hidden', !searchKeyword);
        currentPage = 1;
        renderTable();
    };

    window.clearLotSearch = function () {
        const input = document.getElementById('ttkSearchInput');
        if (input) input.value = '';
        window.filterStockLots();
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', renderTable);
    } else {
        renderTable();
    }
})();
</script>
<?php endif; ?>
