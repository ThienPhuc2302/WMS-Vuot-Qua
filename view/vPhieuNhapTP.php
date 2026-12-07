<?php
/**
 * =========================================================================
 * VIEW: vPhieuNhapTP.php
 * Chức năng: Lập phiếu nhập thành phẩm (Hỗ trợ phân bổ ĐA KỆ & Tự động chia kệ)
 * Use Case: UC 3.2 - Lập phiếu nhập thành phẩm
 * Phụ trách: Nhân viên kho (Role: VT03 / NhanVienKho)
 * =========================================================================
 */
/** @var array $orders Danh sách lệnh điều phối truyền từ Controller cPhieuNhapTP */
/** @var array $shelves Danh sách vị trí kệ truyền từ Controller cPhieuNhapTP */
$ordersFromDB = $orders;
$shelvesFromDB = $shelves;
$currentUserName = (string)($_SESSION['user']['hoTen'] ?? '');
?>
<style>
    #pnkPrintArea {
        display: none;
    }
    @media print {
        @page {
            size: A4 portrait;
            margin: 0;
        }
        html, body {
            height: auto !important;
            overflow: visible !important;
            display: block !important;
            background: #ffffff !important;
            color: #000000 !important;
            font-family: "Times New Roman", Times, serif;
        }
        body > header,
        #leftSidebar,
        #sidebarBackdrop,
        footer,
        #printModal,
        #toastContainer,
        #viewWorkspaceContainer,
        .no-print {
            display: none !important;
        }
        div:has(> #mainWorkspace),
        div:has(> div > #mainWorkspace),
        #mainWorkspace {
            display: block !important;
            height: auto !important;
            overflow: visible !important;
            padding: 0 !important;
            margin: 0 !important;
            background: #ffffff !important;
        }
        #pnkPrintArea {
            display: block !important;
            position: static !important;
            width: 100% !important;
            padding: 12mm 14mm !important;
            box-sizing: border-box !important;
            background: #ffffff !important;
            color: #000000 !important;
            font-size: 12px;
            line-height: 1.45;
        }
        .pnk-print-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }
        .pnk-print-table thead {
            display: table-header-group;
        }
        .pnk-print-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .pnk-print-table th,
        .pnk-print-table td {
            border: 1px solid #333333;
            padding: 6px 7px;
            font-size: 11.5px;
            color: #000000;
            vertical-align: middle;
        }
        .pnk-print-table th {
            background-color: #f1f5f9 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
            font-weight: 700;
            text-align: center;
        }
        .pnk-sign-block {
            break-inside: avoid;
            page-break-inside: avoid;
            margin-top: 22px;
        }
    }
</style>
<div id="viewWorkspaceContainer"></div>
<div id="pnkPrintArea"></div>

<script>
window.wmsData = window.wmsData || {};

function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function renderStatusDot(status) {
    if (!status) return '';
    var s = String(status).trim();
    if (s === 'Trống' || s === 'Còn trống') {
        return '<span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700 whitespace-nowrap"><span class="w-2.5 h-2.5 rounded-full bg-sky-500 shrink-0"></span>' + escapeHtml(s) + '</span>';
    }
    if (s === 'Đang chứa') {
        return '<span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700 whitespace-nowrap"><span class="w-2.5 h-2.5 rounded-full bg-indigo-500 shrink-0"></span>' + escapeHtml(s) + '</span>';
    }
    if (s === 'Đầy') {
        return '<span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700 whitespace-nowrap"><span class="w-2.5 h-2.5 rounded-full bg-slate-500 shrink-0"></span>' + escapeHtml(s) + '</span>';
    }
    if (s === 'Đạt' || s === 'Đã hoàn thành' || s === 'Đã tiếp nhận' || s === 'Đã điều phối' || s === 'Hoàn tất nhập kho' || s === 'Hoàn tất' || s === 'Đã nhập kho') {
        return '<span class="inline-flex items-center gap-2 text-sm font-medium text-slate-800 whitespace-nowrap"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500 shrink-0"></span>' + escapeHtml(s) + '</span>';
    }
    if (s === 'Chờ kiểm định' || s === 'Chờ điều phối' || s === 'Chờ tiếp nhận' || s === 'Chờ xuất kho' || s === 'Chờ nhập kho' || s === 'Khả dụng' || s.indexOf('Chờ nhập') !== -1) {
        return '<span class="inline-flex items-center gap-2 text-sm font-medium text-slate-800 whitespace-nowrap"><span class="w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0"></span>' + escapeHtml(s) + '</span>';
    }
    if (s === 'Không đạt' || s === 'Hỏng' || s === 'Lỗi' || s.indexOf('Hao hụt') !== -1) {
        return '<span class="inline-flex items-center gap-2 text-sm font-medium text-slate-800 whitespace-nowrap"><span class="w-2.5 h-2.5 rounded-full bg-rose-500 shrink-0"></span>' + escapeHtml(s) + '</span>';
    }
    return '<span class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 whitespace-nowrap"><span class="w-2.5 h-2.5 rounded-full bg-slate-400 shrink-0"></span>' + escapeHtml(s) + '</span>';
}

function formatShelfLocation(code) {
    if (!code) return '';
    var str = String(code).trim();
    var m = str.match(/^([A-Z0-9]+)-K(\d+)-T(\d+)$/i);
    if (m) {
        var day = m[1].toUpperCase();
        var ke = parseInt(m[2], 10);
        var tang = parseInt(m[3], 10);
        return '<span class="font-bold text-slate-900">Dãy ' + escapeHtml(day) + ' • Kệ ' + (ke < 10 ? '0' + ke : ke) + ' • Tầng ' + tang + '</span>';
    }
    return '<span class="font-bold text-slate-900">' + escapeHtml(str) + '</span>';
}

function isShelfUsable(s) {
    if (!s) return false;
    var okStatus = (!s.trangThaiChuaHang || s.trangThaiChuaHang === 'Khả dụng');
    var notFull = (s.trangThai !== 'Đầy') && (s.sucChuaConTrong > 0 || s.sucChuaToiDa === 0);
    return okStatus && notFull;
}

function sortShelvesByAvailability(shelves) {
    if (!Array.isArray(shelves)) return [];
    return shelves.slice().sort(function(a, b) {
        var scoreA = !isShelfUsable(a) ? 3 : ((a.trangThai === 'Trống' || a.trangThai === 'Còn trống') ? 1 : 2);
        var scoreB = !isShelfUsable(b) ? 3 : ((b.trangThai === 'Trống' || b.trangThai === 'Còn trống') ? 1 : 2);
        if (scoreA !== scoreB) return scoreA - scoreB;
        return String(a.maViTri).localeCompare(String(b.maViTri));
    });
}

function sortInboundOrdersByPriority(orders) {
    if (!Array.isArray(orders)) return [];
    return orders.slice().sort(function(a, b) {
        var aPending = (a.trangThai === 'Chờ nhập kho' || a.trangThai === 'Chờ tiếp nhận');
        var bPending = (b.trangThai === 'Chờ nhập kho' || b.trangThai === 'Chờ tiếp nhận');
        if (aPending && !bPending) return -1;
        if (!aPending && bPending) return 1;
        return String(a.maLenhDP).localeCompare(String(b.maLenhDP));
    });
}

function isOrderCompleted(order) {
    if (!order) return false;
    return order.trangThai === 'Hoàn tất nhập kho'
        || order.trangThai === 'Hoàn tất nhập kho - Hao hụt'
        || order.trangThai === 'Hoàn tất'
        || order.trangThai === 'Đã nhập kho';
}

var currentSessionUserName = <?= json_encode($currentUserName, JSON_UNESCAPED_UNICODE) ?>;
var initialDBOrders = <?= json_encode($ordersFromDB, JSON_UNESCAPED_UNICODE) ?>;
var initialDBShelves = <?= json_encode($shelvesFromDB, JSON_UNESCAPED_UNICODE) ?>;

var defaultShelves = sortShelvesByAvailability(
    (Array.isArray(initialDBShelves) ? initialDBShelves : []).map(function(s) {
        var maxCap = Number(s.sucChuaKhaDung || 0);
        var used   = Number(s.slDangChua || 0);
        var free   = (s.sucChuaConTrong !== undefined && s.sucChuaConTrong !== null)
            ? Number(s.sucChuaConTrong)
            : Math.max(0, maxCap - used);
        return {
            maViTri: s.maViTri,
            maKho: s.maKho || '',
            tenKho: s.tenKho || '',
            sucChuaToiDa: maxCap,
            slDangChua: used,
            sucChuaConTrong: free,
            trangThai: s.trangThaiSuDung || 'Trống',
            trangThaiChuaHang: s.trangThaiChuaHang || 'Khả dụng'
        };
    })
);

wmsData.finishedInboundOrders = (Array.isArray(initialDBOrders) ? initialDBOrders : []).map(function(item) {
    var done = (item.trangThai === 'Hoàn tất nhập kho' || item.trangThai === 'Hoàn tất nhập kho - Hao hụt' || item.trangThai === 'Hoàn tất' || item.trangThai === 'Đã nhập kho');
    var slPhanBoNum = (item.soLuongPhanBo !== null && item.soLuongPhanBo !== undefined && item.soLuongPhanBo !== '') ? Number(item.soLuongPhanBo) : null;
    var slThuc = done
        ? ((item.slThucNhap !== null && item.slThucNhap !== undefined && item.slThucNhap !== '') ? Number(item.slThucNhap) : null)
        : '';
    var nsxStr = item.ngaySanXuat ? String(item.ngaySanXuat).split('-').reverse().join('/') : null;
    var hsdStr = item.hanSuDung ? String(item.hanSuDung).split('-').reverse().join('/') : null;

    var savedAllocations = Array.isArray(item.chiTietKe)
        ? item.chiTietKe.map(function(ct) {
            return { maViTri: ct.maViTri, soLuongNhap: Number(ct.soLuongNhap || 0) };
        })
        : [];

    return {
        maChiTietLenh: item.maChiTietLenh || '',
        maLenhDP: item.maLenhDieuPhoi,
        maPhieuYeuCau: item.maPhieuYeuCau || '',
        ngayDieuPhoi: item.ngayDieuPhoi || '',
        maPhieuNhap: item.maPNK || '',
        maLo: item.maLo,
        tenTP: item.tenTP,
        phanXuong: item.phanXuong || null,
        soLuongPhanBo: (item.soLuongPhanBo !== null && item.soLuongPhanBo !== undefined && item.soLuongPhanBo !== '') ? Number(item.soLuongPhanBo) : null,
        soLuongThucNhan: slThuc,
        donViTinh: item.donViTinh || 'ĐV',
        maKhoTiepNhan: item.maKhoTiepNhan || null,
        khoTiepNhan: item.tenKho || null,
        nsx: nsxStr,
        hsd: hsdStr,
        quyCach: item.quyCachDongGoi || null,
        nguoiDieuPhoi: item.tenNguoiDieuPhoi || item.nguoiDieuPhoi || null,
        trangThaiQC: item.trangThaiKiemDinh || null,
        trangThai: item.trangThai || '',
        ghiChu: item.ghiChuNhapKho || item.lyDoGiaiTrinh || '',
        lyDoChenhLech: item.lyDoChenhLech || '',
        ngayNhapThucTe: item.ngayNhapThucTe || '',
        tenNguoiLap: item.tenNguoiLap || '',
        phanBoKe: done ? savedAllocations : []
    };
});
wmsData.finishedInboundOrders = sortInboundOrdersByPriority(wmsData.finishedInboundOrders);

var viewMode = 'list'; // 'list' | 'detail'
var selectedIndex = 0;
var orderCurrentPage = 1;
var orderPageSize = 10;
var orderSearchKeyword = '';
var orderStatusFilter = 'PENDING';

var shelfCurrentPage = 1;
var shelfPageSize = 4;
var selectedShelfDay = '';
var selectedShelfKe = '';
var selectedShelfTang = '';

function parseShelfCode(code) {
    var m = String(code || '').trim().match(/^([A-Z0-9]+)-K(\d+)-T(\d+)$/i);
    if (m) {
        return { day: m[1].toUpperCase(), ke: parseInt(m[2], 10), tang: parseInt(m[3], 10) };
    }
    return { day: '', ke: 0, tang: 0 };
}

function getTargetShelvesForOrder(tpOrder) {
    var sorted = sortShelvesByAvailability(defaultShelves);
    if (tpOrder && tpOrder.maKhoTiepNhan) {
        return sorted.filter(function(s) { return s.maKho === tpOrder.maKhoTiepNhan; });
    }
    return sorted;
}

/**
 * Lấy tất cả các lô thuộc cùng 1 Lệnh điều phối + cùng 1 Kho tiếp nhận (và cùng nhóm trạng thái chờ/đã nhập)
 */
function getSiblingLotsInBatch(tpOrder) {
    if (!tpOrder) return [];
    var targetDone = isOrderCompleted(tpOrder);
    return (wmsData.finishedInboundOrders || []).filter(function(o) {
        return o.maLenhDP === tpOrder.maLenhDP
            && (o.maKhoTiepNhan || '') === (tpOrder.maKhoTiepNhan || '')
            && isOrderCompleted(o) === targetDone;
    });
}

/**
 * Tính sức chứa còn trống khả dụng của 1 kệ đối với lô hiện tại (đã trừ tạm lượng mà các lô anh em trong cùng lệnh đã chọn)
 */
function getEffectiveShelfFree(shelf, currentOrder) {
    if (!shelf) return 0;
    var baseFree = Number(shelf.sucChuaConTrong || 0);
    if (!currentOrder || isOrderCompleted(currentOrder)) return baseFree;
    var siblings = getSiblingLotsInBatch(currentOrder);
    var usedByOthers = 0;
    siblings.forEach(function(sib) {
        if (sib === currentOrder) return;
        (sib.phanBoKe || []).forEach(function(a) {
            if (a.maViTri === shelf.maViTri) {
                var q = Number(a.soLuongNhap || 0);
                if (!isNaN(q) && q > 0) usedByOthers += q;
            }
        });
    });
    return Math.max(0, Math.round((baseFree - usedByOthers) * 100) / 100);
}

function isLotReadyForBatchSave(lot) {
    if (!lot || isOrderCompleted(lot)) return false;
    if (!hasValidActualQty(lot)) return false;
    var slThuc = Number(lot.soLuongThucNhan);
    if (lot.soLuongPhanBo !== null && slThuc < lot.soLuongPhanBo && !String(lot.lyDoChenhLech || '').trim()) return false;
    var daPhanBo = getAllocatedTotal(lot);
    return Math.abs(daPhanBo - slThuc) < 0.001 && (lot.phanBoKe || []).length > 0;
}

function getGroupedOrderList(orders) {
    var groups = [];
    var map = {};
    (orders || []).forEach(function(o) {
        var key = String(o.maLenhDP || '') + '||' + String(o.maKhoTiepNhan || '') + '||' + (isOrderCompleted(o) ? 'DONE' : 'PENDING');
        if (!map[key]) {
            map[key] = {
                key: key,
                maLenhDP: o.maLenhDP,
                maPhieuYeuCau: o.maPhieuYeuCau || '',
                maKhoTiepNhan: o.maKhoTiepNhan || '',
                khoTiepNhan: o.khoTiepNhan || '',
                phanXuong: o.phanXuong || '',
                trangThai: o.trangThai,
                isDone: isOrderCompleted(o),
                firstOrder: o,
                lots: [],
                tongPhanBo: 0
            };
            groups.push(map[key]);
        }
        map[key].lots.push(o);
        map[key].tongPhanBo += Number(o.soLuongPhanBo || 0);
    });
    return groups;
}

function getAllocatedTotal(tpOrder) {
    if (!tpOrder || !Array.isArray(tpOrder.phanBoKe)) return 0;
    return tpOrder.phanBoKe.reduce(function(sum, a) {
        var n = Number(a.soLuongNhap);
        return sum + (isNaN(n) || n < 0 ? 0 : n);
    }, 0);
}

function getWarehouseTotalFreeCapacity(tpOrder) {
    return getTargetShelvesForOrder(tpOrder).reduce(function(sum, s) {
        return sum + (isShelfUsable(s) ? Number(s.sucChuaConTrong || 0) : 0);
    }, 0);
}

function hasValidActualQty(tpOrder) {
    if (!tpOrder) return false;
    var val = tpOrder.soLuongThucNhan;
    if (val === '' || val === null || val === undefined || isNaN(Number(val))) return false;
    var num = Number(val);
    if (num <= 0) return false;
    if (tpOrder.soLuongPhanBo !== null && num > tpOrder.soLuongPhanBo) return false;
    return true;
}

function renderAllocationSummaryHtml(tpOrder) {
    var dvt = escapeHtml(tpOrder.donViTinh || 'ĐV');
    var rawVal = tpOrder.soLuongThucNhan;
    var slThuc = (rawVal !== '' && rawVal !== null && rawVal !== undefined && !isNaN(Number(rawVal)))
        ? Number(rawVal)
        : 0;
    if (slThuc <= 0) {
        return '<div class="rounded-lg border border-amber-200 bg-amber-50/70 px-3 py-2.5 flex items-center gap-2.5 text-xs text-amber-800">'
            + '<i class="fa-solid fa-circle-info text-amber-600 text-sm shrink-0"></i>'
            + '<span>Vui lòng nhập <strong>Số lượng thực nhận</strong> (&gt; 0) ở cột bên trái để bắt đầu chọn &amp; chia lên các ô kệ.</span>'
            + '</div>';
    }

    if (tpOrder.soLuongPhanBo !== null && slThuc > tpOrder.soLuongPhanBo) {
        return '<div class="rounded-lg border border-rose-300 bg-rose-50 px-3 py-2.5 text-xs text-rose-700 font-semibold flex items-center gap-2">'
            + '<i class="fa-solid fa-circle-exclamation shrink-0"></i>'
            + '<span>Số lượng thực nhận (' + slThuc.toLocaleString('vi-VN') + ') vượt quá phân bổ (' + Number(tpOrder.soLuongPhanBo).toLocaleString('vi-VN') + ' ' + dvt + '). Vui lòng sửa lại!</span>'
            + '</div>';
    }

    var daPhanBo = Math.round(getAllocatedTotal(tpOrder) * 100) / 100;
    var conLai = Math.round((slThuc - daPhanBo) * 100) / 100;
    var tongTrongKho = getWarehouseTotalFreeCapacity(tpOrder);
    var isWarehouseShort = slThuc > tongTrongKho;

    var conLaiClass = Math.abs(conLai) < 0.001
        ? 'text-emerald-700'
        : (conLai > 0 ? 'text-amber-700' : 'text-rose-700');
    var conLaiLabel = Math.abs(conLai) < 0.001
        ? '0 ' + dvt
        : (conLai > 0 ? conLai.toLocaleString('vi-VN') + ' ' + dvt : '-' + Math.abs(conLai).toLocaleString('vi-VN') + ' ' + dvt);

    var warnHtml = isWarehouseShort
        ? '<div class="mt-2 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs text-rose-700 flex items-start gap-1.5">'
            + '<i class="fa-solid fa-triangle-exclamation mt-0.5 shrink-0"></i>'
            + '<span>Tổng sức chứa còn trống của <strong>' + escapeHtml(tpOrder.khoTiepNhan || tpOrder.maKhoTiepNhan) + '</strong> chỉ còn <strong>' + tongTrongKho.toLocaleString('vi-VN') + ' ' + dvt + '</strong> (thiếu ' + (slThuc - tongTrongKho).toLocaleString('vi-VN') + ').</span>'
          + '</div>'
        : '';

    return '<div class="grid grid-cols-3 gap-2">'
        + '<div class="rounded-lg border border-slate-200 bg-slate-50/80 px-2.5 py-2 text-center">'
            + '<div class="text-[11px] text-slate-500 font-medium">Cần xếp</div>'
            + '<div class="text-sm font-bold text-slate-900 tabular-nums mt-0.5">' + slThuc.toLocaleString('vi-VN') + ' <span class="text-[11px] font-normal text-slate-500">' + dvt + '</span></div>'
        + '</div>'
        + '<div class="rounded-lg border border-slate-200 bg-slate-50/80 px-2.5 py-2 text-center">'
            + '<div class="text-[11px] text-slate-500 font-medium">Đã xếp</div>'
            + '<div class="text-sm font-bold text-slate-900 tabular-nums mt-0.5">' + daPhanBo.toLocaleString('vi-VN') + ' <span class="text-[11px] font-normal text-slate-500">' + dvt + '</span></div>'
        + '</div>'
        + '<div class="rounded-lg border ' + (Math.abs(conLai) < 0.001 ? 'border-emerald-200 bg-emerald-50/70' : (conLai > 0 ? 'border-amber-200 bg-amber-50/70' : 'border-rose-200 bg-rose-50/70')) + ' px-2.5 py-2 text-center">'
            + '<div class="text-[11px] text-slate-500 font-medium">' + (Math.abs(conLai) < 0.001 ? 'Hoàn tất' : (conLai > 0 ? 'Còn lại' : 'Vượt quá')) + '</div>'
            + '<div class="text-sm font-bold tabular-nums mt-0.5 ' + conLaiClass + '">' + conLaiLabel + '</div>'
        + '</div>'
        + '</div>'
        + warnHtml;
}

function renderSelectedChipsHtml(tpOrder, isDone) {
    if (!tpOrder.phanBoKe || tpOrder.phanBoKe.length === 0) return '';
    var dvt = escapeHtml(tpOrder.donViTinh || 'ĐV');
    return '<div class="flex flex-wrap gap-1.5 pt-1">' + tpOrder.phanBoKe.map(function(a) {
        return '<span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200 text-xs text-amber-900 font-medium">'
            + '<span>' + escapeHtml(a.maViTri) + ': <strong>' + Number(a.soLuongNhap || 0).toLocaleString('vi-VN') + '</strong> ' + dvt + '</span>'
            + (!isDone ? '<button type="button" onclick="removeShelfAllocation(\'' + escapeHtml(a.maViTri) + '\')" class="text-amber-600 hover:text-rose-600 cursor-pointer ml-0.5" title="Bỏ chọn kệ"><i class="fa-solid fa-xmark text-[10px]"></i></button>' : '')
            + '</span>';
    }).join('') + '</div>';
}

function renderLotCardProgressHtml(lot) {
    var dvt = escapeHtml(lot.donViTinh || 'ĐV');
    var slThuc = (lot.soLuongThucNhan !== '' && lot.soLuongThucNhan !== null && !isNaN(Number(lot.soLuongThucNhan))) ? Number(lot.soLuongThucNhan) : 0;
    var daXep = Math.round(getAllocatedTotal(lot) * 100) / 100;
    var conLai = Math.round((slThuc - daXep) * 100) / 100;
    var lotDone = isOrderCompleted(lot);

    if (lotDone && lot.maPhieuNhap) {
        return '';
    }
    if (slThuc > 0 && Math.abs(conLai) < 0.001 && (lot.phanBoKe || []).length > 0) {
        return '<span class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Đã xếp đủ (' + (lot.phanBoKe || []).length + ' kệ)</span>';
    }
    if (daXep > 0 && conLai > 0) {
        return '<span class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-700"><span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>Còn thiếu ' + conLai.toLocaleString('vi-VN') + ' ' + dvt + '</span>';
    }
    if (conLai < 0) {
        return '<span class="inline-flex items-center gap-1.5 text-xs font-semibold text-rose-700"><span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>Vượt ' + Math.abs(conLai).toLocaleString('vi-VN') + ' ' + dvt + '</span>';
    }
    return '<span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-400"><span class="w-1.5 h-1.5 rounded-full bg-slate-300"></span>Chưa xếp kệ</span>';
}

function updateGlobalFooterDOM() {
    var tpOrder = wmsData.finishedInboundOrders[selectedIndex];
    if (!tpOrder) return;
    var siblings = getSiblingLotsInBatch(tpOrder);
    if (siblings.length === 0) siblings = [tpOrder];
    var isDone = isOrderCompleted(tpOrder);
    var readyCount = siblings.filter(function(l) { return isOrderCompleted(l) || isLotReadyForBatchSave(l); }).length;
    var notReadyLots = siblings.filter(function(l) { return !isOrderCompleted(l) && !isLotReadyForBatchSave(l); });
    var allReady = !isDone && notReadyLots.length === 0;

    var progEl = document.getElementById('globalBatchProgressText');
    if (progEl) {
        progEl.innerHTML = 'Tiến độ: <strong class="' + (readyCount === siblings.length ? 'text-emerald-700' : 'text-amber-700') + '">' + readyCount + ' / ' + siblings.length + '</strong> lô đã chia đủ';
    }
    var btnSave = document.getElementById('btnSaveFinishedInbound');
    if (btnSave && !isDone) {
        btnSave.disabled = !allReady;
        btnSave.title = allReady
            ? 'Lưu đồng loạt toàn bộ phiếu nhập kho'
            : ('Chưa chia đủ kệ cho: ' + notReadyLots.map(function(l) { return l.maLo; }).join(', '));
        btnSave.className = 'px-5 py-2.5 rounded-lg text-sm font-semibold flex items-center gap-2 whitespace-nowrap transition '
            + (allReady ? 'bg-amber-600 hover:bg-amber-700 text-white shadow-sm cursor-pointer' : 'bg-slate-200 text-slate-500 cursor-not-allowed');
    }
}

function updateAllocationSummaryDOM() {
    var tpOrder = wmsData.finishedInboundOrders[selectedIndex];
    if (!tpOrder) return;
    var sumBox = document.getElementById('allocationSummaryBox');
    if (sumBox) sumBox.innerHTML = renderAllocationSummaryHtml(tpOrder);
    var chipsBox = document.getElementById('selectedShelvesChips');
    if (chipsBox) chipsBox.innerHTML = renderSelectedChipsHtml(tpOrder, isOrderCompleted(tpOrder));
    var lotProgBox = document.getElementById('lotProgressBox_' + selectedIndex);
    if (lotProgBox) lotProgBox.innerHTML = renderLotCardProgressHtml(tpOrder);
    updateGlobalFooterDOM();

    var unlocked = isOrderCompleted(tpOrder) || hasValidActualQty(tpOrder);
    var btnAuto = document.getElementById('btnAutoAllocateShelves');
    if (btnAuto) {
        btnAuto.disabled = !unlocked;
        btnAuto.className = 'px-2.5 py-1 rounded-md border text-xs font-semibold flex items-center gap-1.5 transition whitespace-nowrap '
            + (unlocked ? 'bg-amber-50 hover:bg-amber-100 border-amber-200 text-amber-800 cursor-pointer' : 'bg-slate-100 border-slate-200 text-slate-400 cursor-not-allowed opacity-60');
    }
    var panel = document.getElementById('shelfAllocationPanel');
    if (panel) {
        if (unlocked) {
            panel.classList.remove('opacity-50', 'pointer-events-none', 'select-none');
        } else {
            panel.classList.add('opacity-50', 'pointer-events-none', 'select-none');
        }
    }
}

function renderCurrentView() {
    var container = document.getElementById('viewWorkspaceContainer');
    if (!container) return;

    wmsData.finishedInboundOrders = wmsData.finishedInboundOrders || [];
    if (wmsData.finishedInboundOrders.length === 0) {
        viewMode = 'list';
    }
    if (selectedIndex >= wmsData.finishedInboundOrders.length) selectedIndex = 0;

    var tpOrder = wmsData.finishedInboundOrders[selectedIndex] || {
        maLenhDP: '', maLo: '', tenTP: '', donViTinh: 'ĐV', phanBoKe: [], trangThai: '', soLuongPhanBo: null, soLuongThucNhan: null
    };
    var isDone = isOrderCompleted(tpOrder);
    var dvt = escapeHtml(tpOrder.donViTinh || 'ĐV');
    var isLech = (tpOrder.soLuongThucNhan !== '' && tpOrder.soLuongThucNhan !== null && Number(tpOrder.soLuongThucNhan) > 0 && tpOrder.soLuongPhanBo !== null && Number(tpOrder.soLuongThucNhan) < Number(tpOrder.soLuongPhanBo));

    // Lọc & phân trang bảng lệnh điều phối (gom 1 dòng / 1 Lệnh ĐP × 1 Kho)
    var allGroups = getGroupedOrderList(wmsData.finishedInboundOrders);
    var pendingOrderCount = allGroups.filter(function(g) { return !g.isDone; }).length;
    var doneOrderCount = allGroups.length - pendingOrderCount;
    var kw = orderSearchKeyword.toLowerCase().trim();
    var filteredGroups = allGroups.filter(function(g) {
        if (orderStatusFilter === 'PENDING' && g.isDone) return false;
        if (orderStatusFilter === 'DONE' && !g.isDone) return false;
        if (!kw) return true;
        if (String(g.maLenhDP || '').toLowerCase().includes(kw)
            || String(g.maPhieuYeuCau || '').toLowerCase().includes(kw)
            || String(g.khoTiepNhan || '').toLowerCase().includes(kw)
            || String(g.trangThai || '').toLowerCase().includes(kw)) return true;
        return g.lots.some(function(o) {
            return String(o.maLo || '').toLowerCase().includes(kw)
                || String(o.tenTP || '').toLowerCase().includes(kw)
                || String(o.maPhieuNhap || '').toLowerCase().includes(kw)
                || String(o.phanXuong || '').toLowerCase().includes(kw);
        });
    });

    var totalOrders = filteredGroups.length;
    var totalOrderPages = Math.max(1, Math.ceil(totalOrders / orderPageSize));
    if (orderCurrentPage > totalOrderPages) orderCurrentPage = totalOrderPages;
    if (orderCurrentPage < 1) orderCurrentPage = 1;
    var startOrderIdx = (orderCurrentPage - 1) * orderPageSize;
    var displayedGroups = filteredGroups.slice(startOrderIdx, startOrderIdx + orderPageSize);

    var siblingLots = getSiblingLotsInBatch(tpOrder);
    var readyLotsCount = siblingLots.filter(isLotReadyForBatchSave).length;

    // Kệ thuộc kho tiếp nhận của lệnh
    var targetShelves = getTargetShelvesForOrder(tpOrder);
    var uniqueDays = [], uniqueKes = [], uniqueTangs = [];
    targetShelves.forEach(function(s) {
        var p = parseShelfCode(s.maViTri);
        if (p.day && uniqueDays.indexOf(p.day) === -1) uniqueDays.push(p.day);
        if (p.ke && uniqueKes.indexOf(p.ke) === -1) uniqueKes.push(p.ke);
        if (p.tang && uniqueTangs.indexOf(p.tang) === -1) uniqueTangs.push(p.tang);
    });
    uniqueDays.sort();
    uniqueKes.sort(function(a, b) { return a - b; });
    uniqueTangs.sort(function(a, b) { return a - b; });

    var allShelves = targetShelves.filter(function(s) {
        var p = parseShelfCode(s.maViTri);
        if (selectedShelfDay && p.day !== selectedShelfDay) return false;
        if (selectedShelfKe && String(p.ke) !== selectedShelfKe) return false;
        if (selectedShelfTang && String(p.tang) !== selectedShelfTang) return false;
        return true;
    });

    var hasShelfFilter = !!(selectedShelfDay || selectedShelfKe || selectedShelfTang);
    var allocMap = {};
    (tpOrder.phanBoKe || []).forEach(function(a) { allocMap[a.maViTri] = a.soLuongNhap; });
    var hasActualQty = hasValidActualQty(tpOrder);
    var allocationUnlocked = isDone || hasActualQty;

    // Ưu tiên đưa kệ đã tick chọn lên đầu, sau đó tới kệ trống khả dụng (không cắt trang 4 kệ/trang nữa)
    var displayedShelves = allShelves.slice().sort(function(a, b) {
        var selA = Object.prototype.hasOwnProperty.call(allocMap, a.maViTri) ? 0 : 1;
        var selB = Object.prototype.hasOwnProperty.call(allocMap, b.maViTri) ? 0 : 1;
        if (selA !== selB) return selA - selB;
        var freeA = getEffectiveShelfFree(a, tpOrder);
        var freeB = getEffectiveShelfFree(b, tpOrder);
        var usA = ((!a.trangThaiChuaHang || a.trangThaiChuaHang === 'Khả dụng') && a.trangThai !== 'Đầy' && (freeA > 0 || a.sucChuaToiDa === 0)) ? 0 : 1;
        var usB = ((!b.trangThaiChuaHang || b.trangThaiChuaHang === 'Khả dụng') && b.trangThai !== 'Đầy' && (freeB > 0 || b.sucChuaToiDa === 0)) ? 0 : 1;
        if (usA !== usB) return usA - usB;
        return String(a.maViTri).localeCompare(String(b.maViTri));
    });

    var batchLotsForFooter = siblingLots.length > 0 ? siblingLots : [tpOrder];
    var notReadyLots = batchLotsForFooter.filter(function(l) { return !isOrderCompleted(l) && !isLotReadyForBatchSave(l); });
    var allBatchReady = !isDone && notReadyLots.length === 0;
    var saveDisabledTooltip = allBatchReady
        ? 'Lưu đồng loạt toàn bộ phiếu nhập kho'
        : ('Chưa chia đủ kệ cho: ' + notReadyLots.map(function(l) { return l.maLo; }).join(', '));

    container.innerHTML = `
<div class="max-w-7xl mx-auto space-y-5 pb-0">
    <div>
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
            <span>Quản lý Thành phẩm</span>
            <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
            ${viewMode === 'detail' ? `
                <button type="button" onclick="backToOrderList()" class="hover:text-amber-600 font-medium cursor-pointer transition">Lập phiếu nhập thành phẩm</button>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <span class="font-semibold text-slate-800">${escapeHtml(tpOrder.maLenhDP)}</span>
            ` : `
                <span class="font-semibold text-slate-800">Lập phiếu nhập thành phẩm</span>
            `}
        </nav>
        <h1 class="text-2xl font-bold text-slate-900 mt-1">Lập phiếu nhập thành phẩm</h1>
        <p class="text-sm text-slate-500 mt-1">Tiếp nhận lô thành phẩm từ phân xưởng theo lệnh điều phối và phân bổ lưu trữ lên một hoặc nhiều vị trí kệ</p>
    </div>

    ${viewMode === 'list' ? `
    <!-- Bảng danh sách lệnh điều phối (Màn hình 1: Danh sách) -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden view-transition-in">
        <div class="px-6 pt-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50/40">
            <div class="flex items-center gap-1 -mb-px" role="tablist">
                <button type="button" onclick="handleOrderStatusChange('PENDING')" role="tab" aria-selected="${orderStatusFilter !== 'DONE' ? 'true' : 'false'}"
                    class="px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 ${orderStatusFilter !== 'DONE' ? 'border-amber-600 text-amber-700' : 'border-transparent text-slate-500 hover:text-slate-800'} flex items-center gap-2 transition cursor-pointer focus:outline-none">
                    <i class="fa-solid fa-list-check text-sm"></i>
                    <span>Lệnh chờ nhập kho</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold ${orderStatusFilter !== 'DONE' ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700'} tabular-nums">${pendingOrderCount}</span>
                </button>
                <button type="button" onclick="handleOrderStatusChange('DONE')" role="tab" aria-selected="${orderStatusFilter === 'DONE' ? 'true' : 'false'}"
                    class="px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 ${orderStatusFilter === 'DONE' ? 'border-amber-600 text-amber-700' : 'border-transparent text-slate-500 hover:text-slate-800'} flex items-center gap-2 transition cursor-pointer focus:outline-none">
                    <i class="fa-solid fa-clock-rotate-left text-sm"></i>
                    <span>Phiếu nhập đã lập</span>
                    <span class="px-2 py-0.5 rounded-full text-[11px] font-bold ${orderStatusFilter === 'DONE' ? 'bg-amber-100 text-amber-800' : 'bg-slate-200/80 text-slate-700'} tabular-nums">${doneOrderCount}</span>
                </button>
            </div>
            <div class="flex items-center gap-2.5 pb-2.5 w-full sm:w-auto">
                <div class="relative flex-1 sm:w-64">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                        <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    </span>
                    <input type="text" id="orderSearchInput" oninput="handleOrderSearch(this.value)" value="${escapeHtml(orderSearchKeyword)}"
                        placeholder="Tìm mã lệnh, mã lô, bánh..."
                        class="w-full pl-8 pr-7 py-2 text-xs bg-white border border-slate-200 rounded-lg text-slate-800 placeholder-slate-400 focus:outline-none focus:border-amber-500 transition">
                    ${orderSearchKeyword ? `
                        <button type="button" onclick="clearOrderSearch()" title="Xóa tìm kiếm" class="absolute inset-y-0 right-0 flex items-center pr-2.5 text-slate-400 hover:text-slate-600 cursor-pointer">
                            <i class="fa-solid fa-xmark text-xs"></i>
                        </button>
                    ` : ''}
                </div>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse erp-table">
                <thead>
                    <tr>
                        <th class="py-3.5 px-6">${orderStatusFilter === 'DONE' ? 'Mã phiếu nhập / Mã lệnh ĐP' : 'Mã lệnh ĐP'}</th>
                        <th class="py-3.5 px-4">Mã lô</th>
                        <th class="py-3.5 px-4">Tên thành phẩm</th>
                        <th class="py-3.5 px-4">Phân xưởng</th>
                        <th class="py-3.5 px-4 text-right">Số lượng phân bổ</th>
                        <th class="py-3.5 px-6">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    ${displayedGroups.length === 0 ? `
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-500 text-sm">
                                <div class="flex flex-col items-center gap-2">
                                    <i class="fa-solid fa-box-open text-2xl text-slate-300"></i>
                                    ${orderSearchKeyword ? `
                                        <span>Không tìm thấy lệnh điều phối phù hợp với từ khóa "<strong>${escapeHtml(orderSearchKeyword)}</strong>".</span>
                                        <button type="button" onclick="clearOrderSearch()" class="text-amber-600 underline font-medium cursor-pointer">Xóa tìm kiếm</button>
                                    ` : `
                                        <span class="font-medium text-slate-600">${orderStatusFilter === 'DONE' ? 'Chưa có phiếu nhập thành phẩm nào được lập.' : 'Hiện không có lệnh điều phối nhập thành phẩm nào cần xử lý.'}</span>
                                    `}
                                </div>
                            </td>
                        </tr>
                    ` : displayedGroups.map(function(grp) {
                        var orderItem = grp.firstOrder;
                        var globalIdx = wmsData.finishedInboundOrders.indexOf(orderItem);
                        var isMulti = grp.lots.length > 1;
                        var loSummary = grp.lots.map(function(l) {
                            return '<div class="leading-snug">' + escapeHtml(l.maLo) + '</div>';
                        }).join('');
                        var tpSummary = grp.lots.map(function(l) {
                            return '<div class="leading-snug">' + escapeHtml(l.tenTP) + '</div>';
                        }).join('');
                        return `
                        <tr onclick="selectListItem(${globalIdx})" class="group cursor-pointer transition ${globalIdx === selectedIndex ? 'border-l-4 border-l-amber-500 bg-amber-50/40 font-medium' : 'hover:bg-slate-50'}">
                            <td class="py-3.5 px-6 align-top">
                                ${orderStatusFilter === 'DONE' && orderItem.maPhieuNhap
                                    ? `<div class="font-semibold text-slate-900">${escapeHtml(orderItem.maPhieuNhap)}</div>
                                       <div class="text-[11px] font-mono text-slate-400 mt-0.5">${escapeHtml(grp.maLenhDP)}</div>`
                                    : `<div class="font-semibold text-slate-900">${escapeHtml(grp.maLenhDP)}</div>
                                       ${grp.khoTiepNhan ? '<div class="text-[11px] text-slate-400 mt-0.5">' + escapeHtml(grp.khoTiepNhan) + '</div>' : ''}`}
                            </td>
                            <td class="py-3.5 px-4 align-top space-y-1">${loSummary}</td>
                            <td class="py-3.5 px-4 align-top space-y-1">${tpSummary}</td>
                            <td class="py-3.5 px-4 align-top text-slate-600">${orderItem.phanXuong ? escapeHtml(orderItem.phanXuong) : '<span class="text-slate-400 italic">Chưa xác định</span>'}</td>
                            <td class="py-3.5 px-4 align-top text-right font-semibold">${Number(grp.tongPhanBo).toLocaleString('vi-VN')} ${escapeHtml(orderItem.donViTinh)}</td>
                            <td class="py-3.5 px-6 align-top">
                                <div class="flex items-center justify-between gap-2">
                                    ${renderStatusDot(grp.trangThai)}
                                    <i class="fa-solid fa-chevron-right text-xs text-slate-300 group-hover:text-amber-600 transition" title="${grp.isDone ? 'Xem phiếu' : 'Lập phiếu'}"></i>
                                </div>
                            </td>
                        </tr>`;
                    }).join('')}
                </tbody>
            </table>
        </div>
        <div class="px-6 py-3 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-500">
            <div>
                Đang hiển thị <strong class="text-slate-700">${totalOrders === 0 ? 0 : startOrderIdx + 1}–${Math.min(totalOrders, startOrderIdx + orderPageSize)}</strong> trên tổng <strong class="text-slate-700">${totalOrders}</strong> ${orderStatusFilter === 'DONE' ? 'phiếu' : 'lệnh'}
            </div>
            <div class="flex items-center gap-1.5">
                <button type="button" onclick="changeOrderPage(${orderCurrentPage - 1})" ${orderCurrentPage === 1 ? 'disabled class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-300 bg-white cursor-not-allowed text-xs font-medium"' : 'class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 bg-white hover:bg-slate-100 text-xs font-medium cursor-pointer transition"'}>
                    <i class="fa-solid fa-chevron-left mr-1"></i>Trước
                </button>
                ${Array.from({length: totalOrderPages}, function(_, i) { return i + 1; }).map(function(p) {
                    return '<button type="button" onclick="changeOrderPage(' + p + ')" class="w-8 h-8 rounded-lg text-xs font-semibold flex items-center justify-center transition cursor-pointer ' + (p === orderCurrentPage ? 'bg-amber-600 text-white shadow-sm' : 'border border-slate-300 text-slate-700 bg-white hover:bg-slate-100') + '">' + p + '</button>';
                }).join('')}
                <button type="button" onclick="changeOrderPage(${orderCurrentPage + 1})" ${orderCurrentPage === totalOrderPages ? 'disabled class="px-3 py-1.5 rounded-lg border border-slate-200 text-slate-300 bg-white cursor-not-allowed text-xs font-medium"' : 'class="px-3 py-1.5 rounded-lg border border-slate-300 text-slate-700 bg-white hover:bg-slate-100 text-xs font-medium cursor-pointer transition"'}>
                    Sau<i class="fa-solid fa-chevron-right ml-1"></i>
                </button>
            </div>
        </div>
    </div>
    ` : `
    <!-- Khối thông tin chung của Lệnh điều phối (Full-width Header) -->
    <div class="bg-white rounded-xl border border-slate-200 px-6 py-4 shadow-sm view-transition-in">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-clipboard-list text-amber-600 text-lg"></i>
                <h3 class="text-base font-bold text-slate-900">Thông Tin Chung Lệnh Điều Phối</h3>
                <span class="text-slate-300 select-none">|</span>
                <span class="text-sm font-semibold font-mono text-slate-600">${escapeHtml(tpOrder.maLenhDP)}</span>
            </div>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-4 pt-3 text-xs">
            <div>
                <span class="text-slate-500 block">Mã phiếu yêu cầu</span>
                <span class="text-sm font-bold text-slate-900 mt-0.5 block">${tpOrder.maPhieuYeuCau ? escapeHtml(tpOrder.maPhieuYeuCau) : '—'}</span>
            </div>
            <div>
                <span class="text-slate-500 block">Kho tiếp nhận</span>
                <span class="text-sm font-bold text-slate-900 mt-0.5 block">${tpOrder.khoTiepNhan ? escapeHtml(tpOrder.khoTiepNhan) : 'Chưa xác định'}</span>
            </div>
            <div>
                <span class="text-slate-500 block">Người điều phối</span>
                <span class="text-sm font-semibold text-slate-800 mt-0.5 block">${tpOrder.nguoiDieuPhoi ? escapeHtml(tpOrder.nguoiDieuPhoi) : 'Chưa xác định'}</span>
            </div>
            <div>
                <span class="text-slate-500 block">Ngày điều phối</span>
                <span class="text-sm font-semibold text-slate-800 mt-0.5 block tabular-nums">${tpOrder.ngayDieuPhoi ? escapeHtml(formatPrintDate(tpOrder.ngayDieuPhoi)) : '—'}</span>
            </div>
            <div>
                <span class="text-slate-500 block">Kiểm định chất lượng</span>
                <div class="mt-1 flex items-center gap-2">${tpOrder.trangThaiQC ? renderStatusDot(tpOrder.trangThaiQC) : '<span class="text-slate-400 italic text-sm">Chưa kiểm định</span>'}</div>
            </div>
        </div>
    </div>

    <!-- 2 Cột: Danh sách chi tiết các lô (7 cột) & Phân bổ vị trí lưu trữ cho lô đang chọn (5 cột) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch view-transition-in">
        <!-- Cột Trái: Khung trắng cân bằng chiều cao cột phải (vừa đẹp 3 lô, >3 lô tự cuộn) -->
        <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200 p-6 shadow-sm flex flex-col min-h-[540px]">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4 gap-2 shrink-0">
                <div class="flex items-center gap-2.5">
                    <i class="fa-solid fa-file-invoice text-amber-600 text-lg"></i>
                    <h3 class="text-base font-bold text-slate-900 whitespace-nowrap">Chi Tiết Phiếu Nhập Thành Phẩm</h3>
                </div>
                ${isDone && tpOrder.maPhieuNhap
                    ? '<span class="text-xs text-slate-500 whitespace-nowrap">Phiếu nhập: <strong class="font-mono font-semibold text-slate-800">' + escapeHtml(tpOrder.maPhieuNhap) + '</strong></span>'
                    : (siblingLots.length > 1 ? '<span class="text-xs text-slate-500">Chọn từng lô để phân bổ vị trí kệ ở cột phải</span>' : '')}
            </div>

            <div class="space-y-3 max-h-[480px] overflow-y-auto pr-1">
                ${(siblingLots.length > 0 ? siblingLots : [tpOrder]).map(function(lot) {
                    var lotIdx = wmsData.finishedInboundOrders.indexOf(lot);
                    var isActive = (lotIdx === selectedIndex);
                    var lotDone = isOrderCompleted(lot);
                    var lotDvt = escapeHtml(lot.donViTinh || 'ĐV');
                    var lotLech = (lot.soLuongThucNhan !== '' && lot.soLuongThucNhan !== null && Number(lot.soLuongThucNhan) > 0 && lot.soLuongPhanBo !== null && Number(lot.soLuongThucNhan) < Number(lot.soLuongPhanBo));
                    var hsdText = (lot.nsx && lot.hsd) ? (lot.nsx + ' – ' + lot.hsd) : (lot.hsd || 'Chưa có HSD');

                    return `
                    <div onclick="if(${lotIdx} !== selectedIndex){ switchBatchLot(${lotIdx}); }"
                        class="rounded-xl border p-3.5 transition cursor-pointer ${isActive ? 'border-amber-500 bg-amber-50/20 ring-1 ring-amber-400 shadow-sm' : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50/40'}">
                        <div class="flex items-start justify-between gap-2 mb-2.5">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-slate-900 truncate" title="${escapeHtml(lot.tenTP)}">${escapeHtml(lot.tenTP)}</div>
                                <div class="text-xs text-slate-500 mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                    <span>Lô: <strong class="text-slate-800 font-semibold font-mono">${escapeHtml(lot.maLo)}</strong></span>
                                    <span class="text-slate-300">•</span>
                                    <span>Quy cách: <strong class="text-slate-700 font-medium">${lot.quyCach ? escapeHtml(lot.quyCach) : 'Chưa xác định'}</strong></span>
                                    <span class="text-slate-300">•</span>
                                    <span class="tabular-nums">HSD: <strong class="text-slate-700 font-medium">${escapeHtml(hsdText)}</strong></span>
                                </div>
                            </div>
                            <div id="lotProgressBox_${lotIdx}" class="shrink-0">${renderLotCardProgressHtml(lot)}</div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 text-sm">
                            <div class="sm:col-span-3">
                                <label class="block text-slate-500 mb-1 text-[11px]">SL phân bổ</label>
                                <input type="text" disabled value="${lot.soLuongPhanBo !== null ? Number(lot.soLuongPhanBo).toLocaleString('vi-VN') + ' ' + lotDvt : '—'}"
                                    class="w-full px-2.5 py-1.5 border border-slate-200 rounded-lg bg-slate-50 text-slate-700 font-semibold text-xs">
                            </div>
                            <div class="sm:col-span-4">
                                <label class="block text-slate-700 font-medium mb-1 text-[11px]">SL thực nhận (${lotDvt}) (*)</label>
                                <input type="number" min="1" step="any" ${isActive ? 'id="inputSoLuongThucNhan"' : ''}
                                    onclick="event.stopPropagation(); if(${lotIdx} !== selectedIndex){ switchBatchLot(${lotIdx}); }"
                                    oninput="handleLotQuantityChange(${lotIdx}, this.value, this)" ${lotDone ? 'disabled' : ''}
                                    value="${lot.soLuongThucNhan !== '' && lot.soLuongThucNhan !== null ? lot.soLuongThucNhan : ''}"
                                    placeholder="Nhập SL..."
                                    class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg bg-white text-slate-900 font-bold text-xs focus:outline-none focus:ring-1 focus:ring-amber-500 focus:border-amber-500">
                            </div>
                            <div class="sm:col-span-5">
                                <label class="block text-slate-700 font-medium mb-1 text-[11px]">Ghi chú nhập kho</label>
                                <input type="text" ${isActive ? 'id="inputGhiChu"' : ''}
                                    onclick="event.stopPropagation()"
                                    oninput="handleLotNoteChange(${lotIdx}, this.value)" ${lotDone ? 'disabled' : ''} value="${escapeHtml(lot.ghiChu)}"
                                    placeholder="Ghi chú (tùy chọn)..."
                                    class="w-full px-2.5 py-1.5 border border-slate-300 rounded-lg bg-white text-slate-800 text-xs">
                            </div>

                            <div id="rowLyDoChenhLech_${lotIdx}" class="${lotLech ? '' : 'hidden'} sm:col-span-12">
                                <label class="block text-rose-700 font-semibold mb-1 text-[11px]">Lý do chênh lệch hao hụt / hàng vỡ (*)</label>
                                <input type="text" ${isActive ? 'id="inputLyDoChenhLech"' : ''}
                                    onclick="event.stopPropagation()"
                                    oninput="handleLotDiscrepancyChange(${lotIdx}, this.value)" ${lotDone ? 'disabled' : ''} value="${escapeHtml(lot.lyDoChenhLech)}"
                                    placeholder="Nhập lý do hàng hỏng do vận chuyển bốc dỡ..."
                                    class="w-full px-2.5 py-1.5 border border-rose-300 rounded-lg bg-white text-slate-800 text-xs">
                            </div>
                        </div>
                    </div>`;
                }).join('')}
            </div>
        </div>

        <!-- Cột Phải: Phân bổ vị trí lưu trữ đa kệ cho lô đang chọn -->
        <div class="lg:col-span-5 bg-white rounded-xl border border-slate-200 p-6 shadow-sm flex flex-col justify-between lg:sticky lg:top-4">
            <div class="flex-1 flex flex-col">
                <div class="border-b border-slate-100 pb-3 flex items-center justify-between gap-2">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-table-cells text-amber-600 text-base shrink-0"></i>
                            <h3 class="text-base font-bold text-slate-900 truncate">${isDone ? 'Vị trí lưu trữ đã phân bổ' : 'Phân bổ vị trí lưu trữ'}</h3>
                        </div>
                        ${siblingLots.length > 1 ? '<div class="text-xs text-slate-500 mt-0.5 pl-6 truncate">Đang chọn: <strong class="font-mono font-semibold text-slate-800">' + escapeHtml(tpOrder.maLo) + '</strong></div>' : ''}
                    </div>
                    ${!isDone ? `
                        <button type="button" id="btnAutoAllocateShelves" onclick="autoAllocateShelves()" ${allocationUnlocked ? '' : 'disabled'}
                            class="px-2.5 py-1 rounded-md border text-xs font-semibold flex items-center gap-1.5 transition whitespace-nowrap ${allocationUnlocked ? 'bg-amber-50 hover:bg-amber-100 border-amber-200 text-amber-800 cursor-pointer' : 'bg-slate-100 border-slate-200 text-slate-400 cursor-not-allowed opacity-60'}"
                            title="${allocationUnlocked ? 'Tự động gợi ý chia lên các kệ còn trống liền kề' : 'Vui lòng nhập Số lượng thực nhận trước'}">
                            <i class="fa-solid fa-wand-magic-sparkles text-[11px]"></i>
                            <span>Tự động chia kệ</span>
                        </button>
                    ` : ''}
                </div>

                ${isDone ? `
                    <!-- Chế độ XEM phiếu đã hoàn tất: hiển thị danh sách kệ từ chitietphieunhap -->
                    <div class="py-3 space-y-2.5 flex-1">
                        <div class="rounded-lg bg-emerald-50/70 border border-emerald-200 px-3.5 py-2.5 text-xs text-emerald-800 font-medium flex items-center justify-between">
                            <span><i class="fa-solid fa-circle-check mr-1.5"></i>Đã hoàn tất xếp lên ${tpOrder.phanBoKe.length} vị trí kệ</span>
                            <strong>${tpOrder.soLuongThucNhan !== null ? Number(tpOrder.soLuongThucNhan).toLocaleString('vi-VN') + ' ' + dvt : ''}</strong>
                        </div>
                        ${tpOrder.phanBoKe.length === 0 ? `
                            <div class="p-5 text-center text-slate-400 text-xs bg-slate-50 rounded-lg border border-dashed border-slate-200">
                                Không có bản ghi chi tiết vị trí trong bảng chitietphieunhap.
                            </div>
                        ` : tpOrder.phanBoKe.map(function(ct) {
                            return `
                            <div class="px-3.5 py-2.5 rounded-lg border border-slate-200 bg-slate-50/60 flex items-center justify-between gap-3">
                                <div>
                                    <div class="text-sm">${formatShelfLocation(ct.maViTri)}</div>
                                    <div class="text-xs text-slate-500 mt-0.5">Mã ô kệ: ${escapeHtml(ct.maViTri)}</div>
                                </div>
                                <div class="text-right">
                                    <span class="px-2.5 py-1 rounded-md bg-white border border-slate-200 text-sm font-bold text-slate-900">
                                        ${Number(ct.soLuongNhap).toLocaleString('vi-VN')} ${dvt}
                                    </span>
                                </div>
                            </div>`;
                        }).join('')}
                    </div>
                ` : `
                    <!-- Thanh theo dõi tiến độ phân bổ đa kệ -->
                    <div class="pt-2.5 space-y-1.5">
                        <div id="allocationSummaryBox">${renderAllocationSummaryHtml(tpOrder)}</div>
                        <div id="selectedShelvesChips">${renderSelectedChipsHtml(tpOrder, false)}</div>
                    </div>

                    <div id="shelfAllocationPanel" class="flex-1 flex flex-col transition-opacity ${allocationUnlocked ? '' : 'opacity-50 pointer-events-none select-none'}">
                    <!-- Bộ lọc Dãy / Kệ / Tầng tức thì (onchange) -->
                    <div class="py-2.5 border-b border-slate-100 flex items-center gap-1.5">
                        <div class="grid grid-cols-3 gap-1.5 flex-1">
                            <select id="shelfFilterDay" onchange="applyShelfFilter()" class="py-1.5 px-2 bg-slate-50 border border-slate-300 rounded-md text-slate-700 text-xs focus:ring-1 focus:ring-amber-500 focus:outline-none">
                                <option value="">Tất cả dãy</option>
                                ${uniqueDays.map(function(d) { return '<option value="' + escapeHtml(d) + '" ' + (selectedShelfDay === d ? 'selected' : '') + '>Dãy ' + escapeHtml(d) + '</option>'; }).join('')}
                            </select>
                            <select id="shelfFilterKe" onchange="applyShelfFilter()" class="py-1.5 px-2 bg-slate-50 border border-slate-300 rounded-md text-slate-700 text-xs focus:ring-1 focus:ring-amber-500 focus:outline-none">
                                <option value="">Tất cả kệ</option>
                                ${uniqueKes.map(function(k) { return '<option value="' + k + '" ' + (selectedShelfKe === String(k) ? 'selected' : '') + '>Kệ ' + (k < 10 ? '0' + k : k) + '</option>'; }).join('')}
                            </select>
                            <select id="shelfFilterTang" onchange="applyShelfFilter()" class="py-1.5 px-2 bg-slate-50 border border-slate-300 rounded-md text-slate-700 text-xs focus:ring-1 focus:ring-amber-500 focus:outline-none">
                                <option value="">Tất cả tầng</option>
                                ${uniqueTangs.map(function(t) { return '<option value="' + t + '" ' + (selectedShelfTang === String(t) ? 'selected' : '') + '>Tầng ' + t + '</option>'; }).join('')}
                            </select>
                        </div>
                        ${(selectedShelfDay || selectedShelfKe || selectedShelfTang) ? '<button type="button" onclick="clearShelfFilter()" title="Xóa bộ lọc" class="p-1.5 text-slate-400 hover:text-rose-600 rounded cursor-pointer"><i class="fa-solid fa-rotate-left text-xs"></i></button>' : ''}
                    </div>

                    <!-- Danh sách kệ cuộn mượt (ưu tiên kệ đã chọn & kệ trống lên đầu) -->
                    <div class="space-y-2 py-2 max-h-[380px] overflow-y-auto pr-1">
                        ${displayedShelves.length === 0 ? `
                            <div class="p-5 text-center text-slate-500 bg-slate-50 rounded-lg border border-dashed border-slate-300 my-2">
                                <span class="text-xs font-medium">Không tìm thấy vị trí kệ phù hợp trong kho này.</span>
                                ${hasShelfFilter ? '<div class="mt-1.5"><button type="button" onclick="clearShelfFilter()" class="text-xs text-amber-600 underline font-semibold cursor-pointer">Xem tất cả vị trí</button></div>' : ''}
                            </div>
                        ` : displayedShelves.map(function(vt) {
                            var effFree = getEffectiveShelfFree(vt, tpOrder);
                            var usable = (!vt.trangThaiChuaHang || vt.trangThaiChuaHang === 'Khả dụng') && (vt.trangThai !== 'Đầy') && (effFree > 0 || vt.sucChuaToiDa === 0);
                            var isSelected = Object.prototype.hasOwnProperty.call(allocMap, vt.maViTri);
                            var allocVal = isSelected ? allocMap[vt.maViTri] : '';

                            var itemClass = 'px-3 py-2 rounded-lg border transition flex items-center justify-between gap-2 ';
                            if (isSelected) {
                                itemClass += 'border-amber-500 bg-amber-50/50 shadow-sm ';
                            } else if (!usable) {
                                itemClass += 'border-slate-200 bg-slate-50/70 opacity-60 cursor-not-allowed ';
                            } else {
                                itemClass += 'border-slate-200 hover:bg-slate-50 cursor-pointer ';
                            }

                            var statusBadge = renderStatusDot(vt.trangThai);
                            if (vt.trangThaiChuaHang && vt.trangThaiChuaHang !== 'Khả dụng') {
                                statusBadge += '<span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-rose-100 text-rose-700 whitespace-nowrap">' + escapeHtml(vt.trangThaiChuaHang) + '</span>';
                            }

                            return `
                            <div onclick="${usable || isSelected ? "toggleShelfAllocation('" + escapeHtml(vt.maViTri) + "')" : ''}" class="${itemClass}">
                                <div class="min-w-0 flex-1">
                                    <div class="text-sm">${formatShelfLocation(vt.maViTri)}</div>
                                    <div class="text-xs text-slate-500 mt-0.5">
                                        Còn trống: <strong class="${effFree > 0 ? 'text-slate-700' : 'text-rose-600'}">${Number(effFree).toLocaleString('vi-VN')}</strong> / ${Number(vt.sucChuaToiDa).toLocaleString('vi-VN')} ${dvt}
                                    </div>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    ${isSelected ? `
                                        <input type="number" min="1" max="${effFree}" step="any"
                                            value="${allocVal}"
                                            onclick="event.stopPropagation()"
                                            oninput="updateShelfAllocationQty('${escapeHtml(vt.maViTri)}', this.value, this)"
                                            class="w-20 px-2 py-1 text-right text-xs font-bold border border-amber-400 rounded bg-white text-slate-900 focus:outline-none focus:ring-1 focus:ring-amber-500"
                                            title="Số lượng xếp lên kệ ${escapeHtml(vt.maViTri)} (tối đa ${effFree})">
                                    ` : statusBadge}
                                    <i class="fa-solid ${isSelected ? 'fa-square-check text-amber-600 text-lg' : 'fa-regular fa-square text-slate-300 text-lg'}"></i>
                                </div>
                            </div>`;
                        }).join('')}
                    </div>

                    <!-- Thanh trạng thái danh sách kệ -->
                    <div class="pt-2 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                        <span>Hiển thị <strong>${displayedShelves.length}</strong> vị trí kệ</span>
                        ${tpOrder.phanBoKe.length > 0 ? '<button type="button" onclick="clearShelfAllocations()" class="text-xs text-slate-500 hover:text-rose-600 underline cursor-pointer">Bỏ chọn tất cả</button>' : ''}
                    </div>
                    </div>
                `}
            </div>
        </div>
    </div>

    <!-- Thanh chốt phiếu toàn cục cố định ở cuối trang (không nổi theo cuộn) -->
    <div class="bg-white rounded-xl border border-slate-200 px-5 py-3.5 shadow-sm flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 flex-wrap">
            <button type="button" onclick="backToOrderList()"
                class="px-3.5 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-medium inline-flex items-center gap-1.5 whitespace-nowrap cursor-pointer transition">
                <i class="fa-solid fa-arrow-left"></i><span>Quay lại</span>
            </button>
            <div id="globalBatchProgressText" class="text-xs text-slate-600">
                Tiến độ: <strong class="${readyLotsCount === batchLotsForFooter.length ? 'text-emerald-700' : 'text-amber-700'}">${isDone ? batchLotsForFooter.length : readyLotsCount} / ${batchLotsForFooter.length}</strong> lô đã chia đủ
            </div>
        </div>
        <div class="flex items-center gap-2.5 flex-wrap">
            <button type="button" onclick="printFinishedInbound()" ${isDone ? '' : 'disabled'}
                title="${isDone ? 'In phiếu nhập kho' : 'Lưu phiếu nhập kho xong mới có thể in phiếu'}"
                class="px-4 py-2 rounded-lg border text-sm font-medium inline-flex items-center gap-2 whitespace-nowrap transition ${isDone ? 'border-slate-300 bg-white hover:bg-slate-50 text-slate-700 cursor-pointer' : 'border-slate-200 bg-slate-50 text-slate-400 cursor-not-allowed opacity-70'}">
                <i class="fa-solid fa-print"></i><span>In phiếu</span>
            </button>
            <button type="button" id="btnSaveFinishedInbound" onclick="saveFinishedInbound()" ${allBatchReady ? '' : 'disabled'}
                title="${escapeHtml(saveDisabledTooltip)}"
                class="px-5 py-2 rounded-lg text-sm font-semibold inline-flex items-center gap-2 whitespace-nowrap transition ${allBatchReady ? 'bg-amber-600 hover:bg-amber-700 text-white shadow-sm cursor-pointer' : 'bg-slate-200 text-slate-500 cursor-not-allowed'}">
                <i class="fa-solid fa-check"></i>
                <span>${isDone ? 'Đã lưu phiếu nhập' : (batchLotsForFooter.length > 1 ? 'Xác nhận lưu tất cả (' + batchLotsForFooter.length + ' lô)' : 'Xác nhận lưu phiếu nhập kho')}</span>
            </button>
        </div>
    </div>
    `}
</div>`;
}

function highlightOrderRow(idx) {
    selectedIndex = idx;
    renderCurrentView();
}

function switchBatchLot(idx) {
    selectedIndex = idx;
    shelfCurrentPage = 1;
    renderCurrentView();
}

function selectListItem(idx) {
    selectedIndex = idx;
    viewMode = 'detail';
    shelfCurrentPage = 1;
    selectedShelfDay = '';
    selectedShelfKe = '';
    selectedShelfTang = '';
    renderCurrentView();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function backToOrderList() {
    viewMode = 'list';
    renderCurrentView();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function changeOrderPage(p) {
    orderCurrentPage = p;
    renderCurrentView();
}

function handleOrderSearch(val) {
    orderSearchKeyword = String(val || '');
    orderCurrentPage = 1;
    renderCurrentView();
    setTimeout(function() {
        var input = document.getElementById('orderSearchInput');
        if (input) {
            input.focus();
            input.setSelectionRange(input.value.length, input.value.length);
        }
    }, 10);
}

function clearOrderSearch() {
    orderSearchKeyword = '';
    orderCurrentPage = 1;
    renderCurrentView();
}

function handleOrderStatusChange(val) {
    orderStatusFilter = String(val || '');
    orderCurrentPage = 1;
    var firstMatchIdx = wmsData.finishedInboundOrders.findIndex(function(o) {
        if (orderStatusFilter === 'PENDING' && isOrderCompleted(o)) return false;
        if (orderStatusFilter === 'DONE' && !isOrderCompleted(o)) return false;
        return true;
    });
    if (firstMatchIdx !== -1) {
        selectedIndex = firstMatchIdx;
    }
    renderCurrentView();
}

function applyShelfFilter() {
    selectedShelfDay = document.getElementById('shelfFilterDay')?.value || '';
    selectedShelfKe = document.getElementById('shelfFilterKe')?.value || '';
    selectedShelfTang = document.getElementById('shelfFilterTang')?.value || '';
    shelfCurrentPage = 1;
    renderCurrentView();
}

function clearShelfFilter() {
    selectedShelfDay = '';
    selectedShelfKe = '';
    selectedShelfTang = '';
    shelfCurrentPage = 1;
    renderCurrentView();
}

function changeShelfPage(p) {
    shelfCurrentPage = p;
    renderCurrentView();
}

function handleLotNoteChange(idx, val) {
    var lot = wmsData.finishedInboundOrders[idx];
    if (lot) lot.ghiChu = val;
}

function handleLotDiscrepancyChange(idx, val) {
    var lot = wmsData.finishedInboundOrders[idx];
    if (lot) lot.lyDoChenhLech = val;
}

function handleLotQuantityChange(idx, val, inputEl) {
    if (idx !== selectedIndex) {
        selectedIndex = idx;
    }
    var tpOrder = wmsData.finishedInboundOrders[idx];
    if (!tpOrder) return;
    var str = String(val).trim();
    var rowChenhLech = document.getElementById('rowLyDoChenhLech_' + idx);

    if (str === '') {
        tpOrder.soLuongThucNhan = '';
        if (rowChenhLech) rowChenhLech.classList.add('hidden');
        if (inputEl) inputEl.classList.remove('border-rose-500', 'bg-rose-50/40', 'text-rose-700');
        updateAllocationSummaryDOM();
        return;
    }

    var num = Number(val);
    tpOrder.soLuongThucNhan = isNaN(num) ? '' : num;

    if (!isNaN(num) && tpOrder.soLuongPhanBo !== null && num > tpOrder.soLuongPhanBo) {
        if (inputEl) inputEl.classList.add('border-rose-500', 'bg-rose-50/40', 'text-rose-700');
        if (rowChenhLech) rowChenhLech.classList.add('hidden');
        tpOrder.phanBoKe = [];
        showToast('Số lượng thực nhận không được vượt quá số lượng phân bổ (' + Number(tpOrder.soLuongPhanBo).toLocaleString('vi-VN') + ' ' + tpOrder.donViTinh + ')!', 'error');
        updateAllocationSummaryDOM();
        return;
    }

    if (inputEl) inputEl.classList.remove('border-rose-500', 'bg-rose-50/40', 'text-rose-700');
    if (rowChenhLech) {
        if (!isNaN(num) && num > 0 && tpOrder.soLuongPhanBo !== null && num < tpOrder.soLuongPhanBo) {
            rowChenhLech.classList.remove('hidden');
        } else {
            rowChenhLech.classList.add('hidden');
        }
    }
    updateAllocationSummaryDOM();
}

function handleNoteChange(val) {
    var tpOrder = wmsData.finishedInboundOrders[selectedIndex];
    if (tpOrder) tpOrder.ghiChu = val;
}

function handleDiscrepancyReasonChange(val) {
    var tpOrder = wmsData.finishedInboundOrders[selectedIndex];
    if (tpOrder) tpOrder.lyDoChenhLech = val;
}

function handleQuantityChange(val) {
    var tpOrder = wmsData.finishedInboundOrders[selectedIndex];
    if (!tpOrder) return;
    var str = String(val).trim();
    var rowChenhLech = document.getElementById('rowLyDoChenhLech');
    var inputEl = document.getElementById('inputSoLuongThucNhan');

    if (str === '') {
        tpOrder.soLuongThucNhan = '';
        if (rowChenhLech) rowChenhLech.classList.add('hidden');
        if (inputEl) inputEl.classList.remove('border-rose-500', 'bg-rose-50/40', 'text-rose-700');
        updateAllocationSummaryDOM();
        return;
    }

    var num = Number(val);
    tpOrder.soLuongThucNhan = isNaN(num) ? '' : num;

    if (!isNaN(num) && tpOrder.soLuongPhanBo !== null && num > tpOrder.soLuongPhanBo) {
        if (inputEl) inputEl.classList.add('border-rose-500', 'bg-rose-50/40', 'text-rose-700');
        if (rowChenhLech) rowChenhLech.classList.add('hidden');
        tpOrder.phanBoKe = [];
        showToast('Số lượng thực nhận không được vượt quá số lượng phân bổ (' + Number(tpOrder.soLuongPhanBo).toLocaleString('vi-VN') + ' ' + tpOrder.donViTinh + ')!', 'error');
        renderCurrentView();
        setTimeout(function() {
            var el = document.getElementById('inputSoLuongThucNhan');
            if (el) {
                el.classList.add('border-rose-500', 'bg-rose-50/40', 'text-rose-700');
                el.focus();
                el.select();
            }
        }, 10);
        return;
    }

    if (inputEl) inputEl.classList.remove('border-rose-500', 'bg-rose-50/40', 'text-rose-700');
    if (rowChenhLech) {
        if (!isNaN(num) && num > 0 && tpOrder.soLuongPhanBo !== null && num < tpOrder.soLuongPhanBo) {
            rowChenhLech.classList.remove('hidden');
        } else {
            rowChenhLech.classList.add('hidden');
        }
    }
    updateAllocationSummaryDOM();
}

function toggleShelfAllocation(maViTri) {
    var tpOrder = wmsData.finishedInboundOrders[selectedIndex];
    if (!tpOrder || isOrderCompleted(tpOrder)) return;

    if (!hasValidActualQty(tpOrder)) {
        showToast('Vui lòng nhập Số lượng thực nhận lớn hơn 0 trước khi chọn vị trí kệ!', 'error');
        document.getElementById('inputSoLuongThucNhan')?.focus();
        return;
    }

    var idx = tpOrder.phanBoKe.findIndex(function(a) { return a.maViTri === maViTri; });
    if (idx !== -1) {
        tpOrder.phanBoKe.splice(idx, 1);
        renderCurrentView();
        return;
    }

    var shelf = defaultShelves.find(function(s) { return s.maViTri === maViTri; });
    var effFree = getEffectiveShelfFree(shelf, tpOrder);
    if (!shelf || !isShelfUsable(shelf) || (shelf.sucChuaToiDa > 0 && effFree <= 0)) {
        showToast('Vị trí ' + maViTri + ' không khả dụng hoặc đã hết sức chứa trống!', 'error');
        return;
    }

    // Tự điền sẵn số lượng còn thiếu (hoặc tối đa sức chứa trống khả dụng của kệ)
    var targetTotal = (tpOrder.soLuongThucNhan !== '' && tpOrder.soLuongThucNhan !== null && Number(tpOrder.soLuongThucNhan) > 0)
        ? Number(tpOrder.soLuongThucNhan)
        : Number(tpOrder.soLuongPhanBo || 0);
    var conLai = Math.max(0, targetTotal - getAllocatedTotal(tpOrder));
    var defaultQty = conLai > 0 ? Math.min(conLai, effFree) : effFree;

    tpOrder.phanBoKe.push({
        maViTri: maViTri,
        soLuongNhap: Math.round(defaultQty * 100) / 100
    });
    renderCurrentView();
}

function removeShelfAllocation(maViTri) {
    var tpOrder = wmsData.finishedInboundOrders[selectedIndex];
    if (!tpOrder || isOrderCompleted(tpOrder)) return;
    tpOrder.phanBoKe = tpOrder.phanBoKe.filter(function(a) { return a.maViTri !== maViTri; });
    renderCurrentView();
}

function clearShelfAllocations() {
    var tpOrder = wmsData.finishedInboundOrders[selectedIndex];
    if (!tpOrder || isOrderCompleted(tpOrder)) return;
    tpOrder.phanBoKe = [];
    renderCurrentView();
}

function updateShelfAllocationQty(maViTri, val, inputEl) {
    var tpOrder = wmsData.finishedInboundOrders[selectedIndex];
    if (!tpOrder) return;
    var item = tpOrder.phanBoKe.find(function(a) { return a.maViTri === maViTri; });
    if (!item) return;
    var num = Number(val);
    if (isNaN(num) || num < 0) num = 0;

    var shelf = defaultShelves.find(function(s) { return s.maViTri === maViTri; });
    var effFree = getEffectiveShelfFree(shelf, tpOrder);
    if (shelf && shelf.sucChuaToiDa > 0 && num > effFree) {
        num = effFree;
        if (inputEl) inputEl.value = num;
        showToast('Kệ ' + maViTri + ' chỉ còn trống tối đa ' + Number(effFree).toLocaleString('vi-VN') + ' ' + (tpOrder.donViTinh || '') + '!', 'error');
    }

    item.soLuongNhap = num;
    updateAllocationSummaryDOM();
}

/**
 * Thuật toán Gợi ý chia kệ tự động (Auto-Putaway):
 * Ưu tiên gom lên các kệ Trống liền kề cùng dãy, sau đó mới tới kệ Đang chứa còn dư chỗ
 */
function autoAllocateAllLots() {
    var tpOrder = wmsData.finishedInboundOrders[selectedIndex];
    if (!tpOrder || isOrderCompleted(tpOrder)) return;
    var lots = getSiblingLotsInBatch(tpOrder);
    if (lots.length === 0) lots = [tpOrder];

    // Xóa phân bổ cũ để chia lại gọn gàng từ đầu theo thứ tự lô
    lots.forEach(function(l) { if (!isOrderCompleted(l)) l.phanBoKe = []; });

    var failedLots = [];
    lots.forEach(function(lot) {
        if (isOrderCompleted(lot) || !hasValidActualQty(lot)) {
            if (!isOrderCompleted(lot)) failedLots.push(lot.maLo);
            return;
        }
        var remaining = Number(lot.soLuongThucNhan);
        var usable = getTargetShelvesForOrder(lot).filter(function(s) {
            return isShelfUsable(s) && getEffectiveShelfFree(s, lot) > 0;
        });
        var result = [];
        for (var i = 0; i < usable.length && remaining > 0.001; i++) {
            var s = usable[i];
            var take = Math.min(remaining, getEffectiveShelfFree(s, lot));
            if (take > 0) {
                result.push({ maViTri: s.maViTri, soLuongNhap: Math.round(take * 100) / 100 });
                remaining = Math.round((remaining - take) * 100) / 100;
            }
        }
        lot.phanBoKe = result;
        if (remaining > 0.001) failedLots.push(lot.maLo);
    });

    renderCurrentView();
    if (failedLots.length > 0) {
        showToast('Một số lô chưa đủ sức chứa kệ hoặc thiếu SL thực nhận: ' + failedLots.join(', '), 'error');
    } else {
        showToast('Đã tự động phân bổ kệ cho toàn bộ ' + lots.length + ' lô thành công!', 'success');
    }
}

function autoAllocateShelves() {
    var tpOrder = wmsData.finishedInboundOrders[selectedIndex];
    if (!tpOrder || isOrderCompleted(tpOrder)) return;

    if (!hasValidActualQty(tpOrder)) {
        showToast('Vui lòng nhập Số lượng thực nhận lớn hơn 0 trước khi tự động chia kệ!', 'error');
        document.getElementById('inputSoLuongThucNhan')?.focus();
        return;
    }
    var slThuc = Number(tpOrder.soLuongThucNhan);
    if (tpOrder.soLuongPhanBo !== null && slThuc > tpOrder.soLuongPhanBo) {
        showToast('Số lượng thực nhận (' + slThuc.toLocaleString('vi-VN') + ') vượt quá số lượng phân bổ (' + Number(tpOrder.soLuongPhanBo).toLocaleString('vi-VN') + ')! Không thể chia kệ.', 'error');
        document.getElementById('inputSoLuongThucNhan')?.focus();
        return;
    }

    var usableShelves = getTargetShelvesForOrder(tpOrder).filter(function(s) {
        return isShelfUsable(s) && getEffectiveShelfFree(s, tpOrder) > 0;
    });
    if (usableShelves.length === 0) {
        showToast('Kho tiếp nhận hiện không còn vị trí kệ nào khả dụng!', 'error');
        return;
    }

    var remaining = slThuc;
    var result = [];
    for (var i = 0; i < usableShelves.length && remaining > 0.001; i++) {
        var s = usableShelves[i];
        var take = Math.min(remaining, getEffectiveShelfFree(s, tpOrder));
        if (take > 0) {
            result.push({ maViTri: s.maViTri, soLuongNhap: Math.round(take * 100) / 100 });
            remaining = Math.round((remaining - take) * 100) / 100;
        }
    }

    tpOrder.phanBoKe = result;
    renderCurrentView();

    if (remaining > 0.001) {
        showToast('Đã phân bổ tối đa sức chứa kho hiện tại. Còn dư ' + remaining.toLocaleString('vi-VN') + ' ' + tpOrder.donViTinh + ' — cần Quản lý kho tách lệnh sang kho khác!', 'error');
    } else {
        showToast('Đã tự động chia ' + slThuc.toLocaleString('vi-VN') + ' ' + tpOrder.donViTinh + ' lên ' + result.length + ' vị trí kệ!', 'success');
    }
}

async function saveFinishedInbound() {
    var tpOrder = wmsData.finishedInboundOrders[selectedIndex];
    if (!tpOrder || isOrderCompleted(tpOrder)) return;

    // Đồng bộ lại các ô input của lô đang mở
    var rawSlCurrent = document.getElementById('inputSoLuongThucNhan')?.value;
    if (rawSlCurrent !== undefined) {
        tpOrder.soLuongThucNhan = String(rawSlCurrent).trim() === '' ? '' : Number(rawSlCurrent);
    }
    var lyDoEl = document.getElementById('inputLyDoChenhLech');
    if (lyDoEl) tpOrder.lyDoChenhLech = lyDoEl.value || '';
    var ghiChuEl = document.getElementById('inputGhiChu');
    if (ghiChuEl) tpOrder.ghiChu = ghiChuEl.value || '';

    var lotsToSave = getSiblingLotsInBatch(tpOrder);
    if (lotsToSave.length === 0) lotsToSave = [tpOrder];

    // Kiểm tra hợp lệ toàn bộ các lô trong đợt (tự chuyển focus sang lô chưa đủ nếu thiếu)
    var shelfRunningUse = {};
    var batchPayload = [];
    for (var li = 0; li < lotsToSave.length; li++) {
        var lot = lotsToSave[li];
        var lotGlobalIdx = wmsData.finishedInboundOrders.indexOf(lot);
        var slVal = lot.soLuongThucNhan;
        if (slVal === '' || slVal === null || slVal === undefined || isNaN(Number(slVal)) || Number(slVal) <= 0) {
            if (lotGlobalIdx !== selectedIndex) { selectedIndex = lotGlobalIdx; renderCurrentView(); }
            showToast('Lô ' + lot.maLo + ': Vui lòng nhập số lượng thực nhận lớn hơn 0!', 'error');
            setTimeout(function() { document.getElementById('inputSoLuongThucNhan')?.focus(); }, 20);
            return;
        }
        var slThuc = Number(slVal);
        if (lot.soLuongPhanBo !== null && slThuc > lot.soLuongPhanBo) {
            if (lotGlobalIdx !== selectedIndex) { selectedIndex = lotGlobalIdx; renderCurrentView(); }
            showToast('Lô ' + lot.maLo + ': Số lượng thực nhận không được vượt quá phân bổ (' + lot.soLuongPhanBo.toLocaleString('vi-VN') + ')!', 'error');
            return;
        }
        var lyDoCL = String(lot.lyDoChenhLech || '').trim();
        if (lot.soLuongPhanBo !== null && slThuc < lot.soLuongPhanBo && !lyDoCL) {
            if (lotGlobalIdx !== selectedIndex) { selectedIndex = lotGlobalIdx; renderCurrentView(); }
            showToast('Lô ' + lot.maLo + ': Vui lòng nhập lý do chênh lệch hao hụt / hàng lỗi!', 'error');
            setTimeout(function() { document.getElementById('inputLyDoChenhLech')?.focus(); }, 20);
            return;
        }
        if (!lot.phanBoKe || lot.phanBoKe.length === 0) {
            if (lotGlobalIdx !== selectedIndex) { selectedIndex = lotGlobalIdx; renderCurrentView(); }
            showToast('Lô ' + lot.maLo + ': Vui lòng chọn vị trí kệ (hoặc bấm "Tự động chia kệ")!', 'error');
            return;
        }

        var tongKe = 0;
        for (var i = 0; i < lot.phanBoKe.length; i++) {
            var alloc = lot.phanBoKe[i];
            var shelf = defaultShelves.find(function(s) { return s.maViTri === alloc.maViTri; });
            var qty = Number(alloc.soLuongNhap || 0);
            if (qty <= 0) {
                if (lotGlobalIdx !== selectedIndex) { selectedIndex = lotGlobalIdx; renderCurrentView(); }
                showToast('Lô ' + lot.maLo + ': Số lượng xếp lên kệ ' + alloc.maViTri + ' phải lớn hơn 0!', 'error');
                return;
            }
            if (!shelf || !isShelfUsable(shelf)) {
                if (lotGlobalIdx !== selectedIndex) { selectedIndex = lotGlobalIdx; renderCurrentView(); }
                showToast('Vị trí kệ ' + alloc.maViTri + ' không còn khả dụng!', 'error');
                return;
            }
            shelfRunningUse[alloc.maViTri] = Math.round(((shelfRunningUse[alloc.maViTri] || 0) + qty) * 100) / 100;
            if (shelf.sucChuaToiDa > 0 && shelfRunningUse[alloc.maViTri] > shelf.sucChuaConTrong + 0.001) {
                if (lotGlobalIdx !== selectedIndex) { selectedIndex = lotGlobalIdx; renderCurrentView(); }
                showToast('Tổng lượng xếp lên kệ ' + alloc.maViTri + ' vượt quá sức chứa còn trống (' + shelf.sucChuaConTrong.toLocaleString('vi-VN') + ')!', 'error');
                return;
            }
            tongKe = Math.round((tongKe + qty) * 100) / 100;
        }
        if (Math.abs(tongKe - slThuc) > 0.001) {
            if (lotGlobalIdx !== selectedIndex) { selectedIndex = lotGlobalIdx; renderCurrentView(); }
            showToast('Lô ' + lot.maLo + ': Tổng phân bổ kệ (' + tongKe.toLocaleString('vi-VN') + ') phải khớp Số lượng thực nhận (' + slThuc.toLocaleString('vi-VN') + ')!', 'error');
            return;
        }

        batchPayload.push({
            maChiTietLenh: lot.maChiTietLenh || '',
            slThucNhap: slThuc,
            lyDoChenhLech: lyDoCL,
            ghiChu: String(lot.ghiChu || '').trim(),
            phanBoKe: lot.phanBoKe
        });
    }

    var btn = document.getElementById('btnSaveFinishedInbound');
    var confirmMsg = lotsToSave.length > 1
        ? 'Bạn có chắc chắn muốn lưu đồng loạt ' + lotsToSave.length + ' phiếu nhập kho cho lệnh ' + tpOrder.maLenhDP + ' không? Tồn kho thành phẩm và vị trí kệ sẽ được cập nhật ngay lập tức.'
        : 'Bạn có chắc chắn muốn lưu phiếu nhập kho cho lệnh ' + tpOrder.maLenhDP + ' không? Tồn kho thành phẩm và vị trí kệ sẽ được cập nhật ngay lập tức.';
    var okConfirm = await wmsConfirm(confirmMsg, 'Xác nhận lưu phiếu nhập thành phẩm', { okText: 'Xác nhận lưu phiếu', variant: 'emerald' });
    if (!okConfirm) return;

    var originalText = btn ? btn.innerHTML : '';
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i><span>Đang lưu vào CSDL...</span>';
    }

    try {
        var formData = new FormData();
        formData.append('action', 'save');
        formData.append('csrf_token', window.csrfToken || '');
        formData.append('maLenhDieuPhoi', tpOrder.maLenhDP);
        formData.append('batchItems', JSON.stringify(batchPayload));

        var response = await fetch('index.php?page=vPhieuNhapTP&action=save', {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': window.csrfToken || ''
            }
        });

        if (!response.ok) {
            var errText = await response.text();
            throw new Error('Máy chủ phản hồi lỗi HTTP ' + response.status + ': ' + errText.substring(0, 120));
        }

        var res = await response.json();
        if (res.success) {
            if (Array.isArray(res.results)) {
                res.results.forEach(function(rItem) {
                    var matched = lotsToSave.find(function(l) { return (l.maChiTietLenh && l.maChiTietLenh === rItem.maChiTietLenh) || l.maLo === rItem.maLoTP; });
                    if (matched) {
                        matched.trangThai = 'Đã nhập kho';
                        if (rItem.maPNK) matched.maPhieuNhap = rItem.maPNK;
                        if (Array.isArray(rItem.chiTietKe)) matched.phanBoKe = rItem.chiTietKe;
                    }
                });
            } else {
                tpOrder.trangThai = 'Đã nhập kho';
                if (res.maPNK) tpOrder.maPhieuNhap = res.maPNK;
            }

            if (Array.isArray(res.updatedShelves)) {
                res.updatedShelves.forEach(function(us) {
                    var target = defaultShelves.find(function(s) { return s.maViTri === us.maViTri; });
                    if (target) {
                        target.slDangChua = Number(us.slDangChua);
                        target.sucChuaConTrong = Number(us.sucChuaConTrong);
                        target.trangThai = us.trangThai;
                    }
                });
            }

            showToast(res.message || 'Lập phiếu nhập kho thành phẩm thành công!', 'success');
            renderCurrentView();
        } else {
            if (btn) { btn.disabled = false; btn.innerHTML = originalText; }
            showToast(res.message || 'Lỗi lưu phiếu nhập kho!', 'error');
        }
    } catch (err) {
        if (btn) { btn.disabled = false; btn.innerHTML = originalText; }
        showToast(err.message || 'Lỗi kết nối máy chủ cơ sở dữ liệu!', 'error');
    }
}

function formatPrintDate(val) {
    if (!val) return '--';
    var s = String(val).trim();
    if (/^\d{2}\/\d{2}\/\d{4}$/.test(s)) return s;
    var datePart = s.slice(0, 10);
    var p = datePart.split('-');
    if (p.length === 3) {
        var timePart = s.length >= 16 ? ' ' + s.slice(11, 16) : '';
        return p[2] + '/' + p[1] + '/' + p[0] + timePart;
    }
    return s;
}

async function printFinishedInbound() {
    var tpOrder = wmsData.finishedInboundOrders[selectedIndex];
    if (!tpOrder || !isOrderCompleted(tpOrder)) {
        showToast('Chỉ có thể in phiếu nhập kho sau khi đã lưu hoàn tất!', 'error');
        return;
    }

    var pData = {
        maPNK: tpOrder.maPhieuNhap || '',
        ngayNhapThucTe: tpOrder.ngayNhapThucTe || '',
        maLenhDieuPhoi: tpOrder.maLenhDP || '',
        tenKho: tpOrder.khoTiepNhan || tpOrder.maKhoTiepNhan || '',
        tenNguoiLap: tpOrder.tenNguoiLap || currentSessionUserName || '',
        maLoTP: tpOrder.maLo || '',
        tenTP: tpOrder.tenTP || '',
        donViTinh: tpOrder.donViTinh || 'ĐV',
        nsx: tpOrder.nsx || '',
        hsd: tpOrder.hsd || '',
        soLuongPhanBo: Number(tpOrder.soLuongPhanBo || 0),
        slThucNhap: Number(tpOrder.soLuongThucNhan || 0),
        lyDoChenhLech: tpOrder.lyDoChenhLech || '',
        chiTietKe: Array.isArray(tpOrder.phanBoKe) ? tpOrder.phanBoKe : []
    };

    if (pData.maPNK) {
        try {
            var res = await fetch('index.php?page=vPhieuNhapTP&action=getPrintData&maPNK=' + encodeURIComponent(pData.maPNK));
            var json = await res.json();
            if (json && json.success && json.data) {
                var d = json.data;
                pData.maPNK = d.maPNK || pData.maPNK;
                pData.ngayNhapThucTe = d.ngayNhapThucTe || pData.ngayNhapThucTe;
                pData.maLenhDieuPhoi = d.maLenhDieuPhoi || pData.maLenhDieuPhoi;
                pData.tenKho = d.tenKho || pData.tenKho;
                pData.tenNguoiLap = d.tenNguoiLap || pData.tenNguoiLap;
                pData.maLoTP = d.maLoTP || pData.maLoTP;
                pData.tenTP = d.tenTP || pData.tenTP;
                pData.donViTinh = d.donViTinh || pData.donViTinh;
                pData.nsx = d.ngaySanXuat ? formatPrintDate(d.ngaySanXuat) : pData.nsx;
                pData.hsd = d.hanSuDung ? formatPrintDate(d.hanSuDung) : pData.hsd;
                pData.soLuongPhanBo = Number(d.soLuongPhanBo !== undefined ? d.soLuongPhanBo : pData.soLuongPhanBo);
                pData.slThucNhap = Number(d.slThucNhap !== undefined ? d.slThucNhap : pData.slThucNhap);
                pData.lyDoChenhLech = d.lyDoChenhLech || pData.lyDoChenhLech;
                if (Array.isArray(d.chiTietKe) && d.chiTietKe.length > 0) {
                    pData.chiTietKe = d.chiTietKe;
                }
                if (Array.isArray(d.danhSachLo) && d.danhSachLo.length > 0) {
                    pData.danhSachLo = d.danhSachLo;
                }
            }
        } catch (e) {
            // Tiếp tục in từ dữ liệu hiện có trên màn hình nếu không tải thêm được chi tiết
        }
    }

    var lotsToPrint = (Array.isArray(pData.danhSachLo) && pData.danhSachLo.length > 0) ? pData.danhSachLo : [pData];
    var tongPhanBoTP = 0;
    var tongThucNhapTP = 0;
    var tongChenhLechTP = 0;
    var rowsTpHtml = lotsToPrint.map(function(lotItem, idx) {
        var lPhanBo = Number(lotItem.soLuongPhanBo || 0);
        var lThucNhap = Number(lotItem.slThucNhap !== undefined ? lotItem.slThucNhap : (lotItem.soLuongThucNhan || 0));
        var lChenhLech = (lotItem.soLuongChenhLech !== undefined) ? Number(lotItem.soLuongChenhLech || 0) : Math.max(0, lPhanBo - lThucNhap);
        tongPhanBoTP += lPhanBo;
        tongThucNhapTP += lThucNhap;
        tongChenhLechTP += lChenhLech;
        var lotKeHtml = (Array.isArray(lotItem.chiTietKe) && lotItem.chiTietKe.length > 0)
            ? lotItem.chiTietKe.map(function(k) {
                return escapeHtml(k.maViTri) + ': <strong>' + Number(k.soLuongNhap || 0).toLocaleString('vi-VN') + '</strong>';
            }).join('<br>')
            : '--';
        var lNsx = lotItem.ngaySanXuat ? formatPrintDate(lotItem.ngaySanXuat) : (lotItem.nsx || '--');
        var lHsd = lotItem.hanSuDung ? formatPrintDate(lotItem.hanSuDung) : (lotItem.hsd || '--');
        return '<tr>'
            + '<td style="text-align:center;">' + (idx + 1) + '</td>'
            + '<td>' + escapeHtml(lotItem.maLoTP || '--') + '</td>'
            + '<td><strong>' + escapeHtml(lotItem.tenTP || '--') + '</strong></td>'
            + '<td style="text-align:center;">' + escapeHtml(lotItem.donViTinh || 'ĐV') + '</td>'
            + '<td style="text-align:center;">' + escapeHtml(lNsx) + ' / ' + escapeHtml(lHsd) + '</td>'
            + '<td>' + lotKeHtml + '</td>'
            + '<td style="text-align:right;">' + lPhanBo.toLocaleString('vi-VN') + '</td>'
            + '<td style="text-align:right;"><strong>' + lThucNhap.toLocaleString('vi-VN') + '</strong></td>'
            + '<td style="text-align:right;">' + lChenhLech.toLocaleString('vi-VN') + '</td>'
            + '<td>' + escapeHtml(lotItem.lyDoChenhLech || '--') + '</td>'
            + '</tr>';
    }).join('');
    var ngayNhapText = pData.ngayNhapThucTe ? formatPrintDate(pData.ngayNhapThucTe) : new Date().toLocaleString('vi-VN');
    var nguoiLapText = pData.tenNguoiLap || currentSessionUserName || '';

    var printEl = document.getElementById('pnkPrintArea');
    if (!printEl) return;

    printEl.innerHTML = `
        <div style="display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #1e293b;padding-bottom:8px;">
            <div>
                <div style="font-weight:700;font-size:13px;text-transform:uppercase;">CÔNG TY CỔ PHẦN BÁNH QUY VƯỢT QUA</div>
                <div style="font-size:11.5px;">Nhà máy sản xuất bánh quy — Bộ phận Quản lý Kho vận</div>
                <div style="font-size:10.5px;color:#334155;">Địa chỉ: KCN Tân Bình, TP. Hồ Chí Minh</div>
            </div>
            <div style="text-align:right;font-size:11px;">
                <div style="font-weight:700;font-size:12px;">Mẫu số 01-VT</div>
                <div style="font-style:italic;">(Ban hành theo Thông tư số 200/2014/TT-BTC)</div>
            </div>
        </div>

        <div style="text-align:center;margin:14px 0 10px 0;">
            <div style="font-size:17px;font-weight:700;letter-spacing:0.3px;">PHIẾU NHẬP KHO THÀNH PHẨM</div>
            <div style="font-size:11.5px;margin-top:2px;">Số phiếu: <strong>${escapeHtml(pData.maPNK || '--')}</strong> &nbsp;|&nbsp; Ngày nhập: <strong>${escapeHtml(ngayNhapText)}</strong></div>
        </div>

        <table style="width:100%;font-size:11.5px;margin-bottom:8px;border-collapse:collapse;">
            <tr>
                <td style="padding:2px 0;width:55%;">Mã lệnh điều phối: <strong>${escapeHtml(pData.maLenhDieuPhoi)}</strong></td>
                <td style="padding:2px 0;width:45%;">Kho tiếp nhận: <strong>${escapeHtml(pData.tenKho)}</strong></td>
            </tr>
            <tr>
                <td style="padding:2px 0;">Người lập phiếu: <strong>${escapeHtml(nguoiLapText || '--')}</strong></td>
                <td style="padding:2px 0;">Đơn vị giao: <strong>Phân xưởng sản xuất</strong></td>
            </tr>
        </table>

        <table class="pnk-print-table">
            <thead>
                <tr>
                    <th style="width:32px;">STT</th>
                    <th style="width:105px;">Mã lô TP</th>
                    <th>Tên thành phẩm</th>
                    <th style="width:45px;">ĐVT</th>
                    <th style="width:95px;">NSX / HSD</th>
                    <th style="width:115px;">Vị trí kệ xếp hàng</th>
                    <th style="width:68px;">SL điều phối</th>
                    <th style="width:68px;">SL thực nhập</th>
                    <th style="width:62px;">Chênh lệch</th>
                    <th style="width:95px;">Lý do chênh lệch</th>
                </tr>
            </thead>
            <tbody>
                ${rowsTpHtml}
                <tr style="font-weight:700;background-color:#f8fafc;">
                    <td colspan="6" style="text-align:right;">TỔNG CỘNG</td>
                    <td style="text-align:right;">${tongPhanBoTP.toLocaleString('vi-VN')}</td>
                    <td style="text-align:right;">${tongThucNhapTP.toLocaleString('vi-VN')}</td>
                    <td style="text-align:right;">${tongChenhLechTP.toLocaleString('vi-VN')}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>

        <div class="pnk-sign-block">
            <div style="text-align:right;font-style:italic;font-size:11px;margin-bottom:10px;">
                Ngày ${new Date().getDate()} tháng ${new Date().getMonth() + 1} năm ${new Date().getFullYear()}
            </div>
            <table style="width:100%;border-collapse:collapse;text-align:center;font-size:11.5px;">
                <tr>
                    <td style="width:25%;vertical-align:top;padding:0 4px;">
                        <div style="font-weight:700;">Người lập phiếu</div>
                        <div style="font-style:italic;font-size:10.5px;">(Ký, họ tên)</div>
                        <div style="height:68px;"></div>
                        <div style="font-weight:700;">${escapeHtml(nguoiLapText)}</div>
                    </td>
                    <td style="width:25%;vertical-align:top;padding:0 4px;">
                        <div style="font-weight:700;">Người giao hàng</div>
                        <div style="font-size:10.5px;">(Phân xưởng)</div>
                        <div style="font-style:italic;font-size:10.5px;">(Ký, họ tên)</div>
                        <div style="height:54px;"></div>
                    </td>
                    <td style="width:25%;vertical-align:top;padding:0 4px;">
                        <div style="font-weight:700;">Thủ kho</div>
                        <div style="font-style:italic;font-size:10.5px;">(Ký, họ tên)</div>
                        <div style="height:68px;"></div>
                    </td>
                    <td style="width:25%;vertical-align:top;padding:0 4px;">
                        <div style="font-weight:700;">Quản lý kho</div>
                        <div style="font-style:italic;font-size:10.5px;">(Ký, họ tên)</div>
                        <div style="height:68px;"></div>
                    </td>
                </tr>
            </table>
        </div>
    `;

    window.print();
}

document.addEventListener('DOMContentLoaded', renderCurrentView);
if (document.readyState === 'complete' || document.readyState === 'interactive') {
    renderCurrentView();
}
</script>