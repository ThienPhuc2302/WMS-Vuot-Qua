<?php
/**
- =========================================================================
- VIEW: vPhieuNhapNL.php
- Chức năng: Lập phiếu nhập nguyên liệu (Hỗ trợ phân bổ ĐA KỆ & Tự động chia kệ)
- Use Case: UC 1.4 - Lập phiếu nhập nguyên liệu
- Phụ trách: Nhân viên kho (Role: VT03)
- Kiến trúc: Đồng bộ chuẩn BiscuitWMS MVC Layout (vPhieuNhapTP)
- =========================================================================
 */
/** @var array $orders Danh sách lệnh điều phối truyền từ Controller cPhieuNhapNL */
/** @var array $shelves Danh sách vị trí kệ truyền từ Controller cPhieuNhapNL */
$ordersFromDB  = $orders ?? [];
$shelvesFromDB = $shelves ?? [];
?>
<div id="viewWorkspaceContainer"></div>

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

var initialDBOrders  = <?= json_encode($ordersFromDB, JSON_UNESCAPED_UNICODE) ?>;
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

wmsData.materialInboundOrders = (Array.isArray(initialDBOrders) ? initialDBOrders : []).map(function(item) {
    var done = isOrderCompleted(item);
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
        maLo: item.maLoNL,
        maNL: item.maNL,
        tenNL: item.tenNL,
        tenNCC: item.tenNCC || null,
        quyCach: item.quyCachDongGoi || null,
        soLuongPhanBo: (item.soLuongPhanBo !== null && item.soLuongPhanBo !== undefined && item.soLuongPhanBo !== '') ? Number(item.soLuongPhanBo) : null,
        soLuongThucNhan: slThuc,
        slHongCachLy: 0,
        donViTinh: item.donViTinh || 'ĐV',
        maKhoTiepNhan: item.maKhoTiepNhan || null,
        khoTiepNhan: item.tenKho || null,
        dieuKienBaoQuan: item.dieuKienBaoQuan || null,
        nsx: nsxStr,
        hsd: hsdStr,
        nguoiDieuPhoi: item.tenNguoiDieuPhoi || item.nguoiDieuPhoi || null,
        trangThaiQC: item.trangThaiKiemDinh || null,
        trangThai: item.trangThai || '',
        ghiChu: item.ghiChuNhapKho || item.lyDoGiaiTrinh || '',
        lyDoChenhLech: item.lyDoChenhLech || '',
        phanBoKe: done ? savedAllocations : []
    };
});
wmsData.materialInboundOrders = sortInboundOrdersByPriority(wmsData.materialInboundOrders);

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

function getTargetShelvesForOrder(nlOrder) {
    var sorted = sortShelvesByAvailability(defaultShelves);
    if (nlOrder && nlOrder.maKhoTiepNhan) {
        return sorted.filter(function(s) { return s.maKho === nlOrder.maKhoTiepNhan; });
    }
    return sorted;
}

function getSiblingLotsInBatch(nlOrder) {
    if (!nlOrder) return [];
    var targetDone = isOrderCompleted(nlOrder);
    return (wmsData.materialInboundOrders || []).filter(function(o) {
        return o.maLenhDP === nlOrder.maLenhDP
            && (o.maKhoTiepNhan || '') === (nlOrder.maKhoTiepNhan || '')
            && isOrderCompleted(o) === targetDone;
    });
}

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
    var slVal = lot.soLuongThucNhan;
    if (slVal === '' || slVal === null || slVal === undefined || isNaN(Number(slVal))) return false;
    var slThuc = Number(slVal);
    var slHong = Number(lot.slHongCachLy || 0);
    if (slThuc < 0 || slHong < 0 || (slThuc === 0 && slHong === 0)) return false;
    if (lot.soLuongPhanBo !== null && (slThuc + slHong) > lot.soLuongPhanBo + 0.001) return false;
    if (lot.soLuongPhanBo !== null && slThuc < lot.soLuongPhanBo && !String(lot.lyDoChenhLech || '').trim()) return false;
    if (slThuc > 0) {
        var daPhanBo = getAllocatedTotal(lot);
        return Math.abs(daPhanBo - slThuc) < 0.001 && (lot.phanBoKe || []).length > 0;
    }
    return true;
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

function getAllocatedTotal(nlOrder) {
    if (!nlOrder || !Array.isArray(nlOrder.phanBoKe)) return 0;
    return nlOrder.phanBoKe.reduce(function(sum, a) {
        var n = Number(a.soLuongNhap);
        return sum + (isNaN(n) || n < 0 ? 0 : n);
    }, 0);
}

function getWarehouseTotalFreeCapacity(nlOrder) {
    return getTargetShelvesForOrder(nlOrder).reduce(function(sum, s) {
        return sum + (isShelfUsable(s) ? Number(s.sucChuaConTrong || 0) : 0);
    }, 0);
}

function hasValidActualQty(nlOrder) {
    if (!nlOrder) return false;
    var val = nlOrder.soLuongThucNhan;
    if (val === '' || val === null || val === undefined || isNaN(Number(val))) return false;
    var num = Number(val);
    var slHong = Number(nlOrder.slHongCachLy || 0);
    if (num <= 0) return false;
    if (nlOrder.soLuongPhanBo !== null && (num + slHong) > nlOrder.soLuongPhanBo + 0.001) return false;
    return true;
}

function renderAllocationSummaryHtml(nlOrder) {
    var dvt = escapeHtml(nlOrder.donViTinh || 'ĐV');
    var rawVal = nlOrder.soLuongThucNhan;
    var slThuc = (rawVal !== '' && rawVal !== null && rawVal !== undefined && !isNaN(Number(rawVal)))
        ? Number(rawVal)
        : 0;
    var slHong = Number(nlOrder.slHongCachLy || 0);

    if (slThuc <= 0) {
        return '<div class="rounded-lg border border-amber-200 bg-amber-50/70 px-3 py-2.5 flex items-center gap-2.5 text-xs text-amber-800">'
            + '<i class="fa-solid fa-circle-info text-amber-600 text-sm shrink-0"></i>'
            + '<span>Vui lòng nhập <strong>SL thực nhập đạt chuẩn</strong> (&gt; 0) ở cột bên trái để bắt đầu chọn &amp; chia lên các ô kệ.</span>'
            + '</div>';
    }

    if (nlOrder.soLuongPhanBo !== null && (slThuc + slHong) > nlOrder.soLuongPhanBo + 0.001) {
        return '<div class="rounded-lg border border-rose-300 bg-rose-50 px-3 py-2.5 text-xs text-rose-700 font-semibold flex items-center gap-2">'
            + '<i class="fa-solid fa-circle-exclamation shrink-0"></i>'
            + '<span>Tổng thực nhập đạt (' + slThuc.toLocaleString('vi-VN') + ') + hàng hỏng (' + slHong.toLocaleString('vi-VN') + ') vượt quá phân bổ (' + Number(nlOrder.soLuongPhanBo).toLocaleString('vi-VN') + ' ' + dvt + '). Vui lòng sửa lại!</span>'
            + '</div>';
    }

    var daPhanBo = Math.round(getAllocatedTotal(nlOrder) * 100) / 100;
    var conLai = Math.round((slThuc - daPhanBo) * 100) / 100;
    var tongTrongKho = getWarehouseTotalFreeCapacity(nlOrder);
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
            + '<span>Tổng sức chứa còn trống của <strong>' + escapeHtml(nlOrder.khoTiepNhan || nlOrder.maKhoTiepNhan) + '</strong> chỉ còn <strong>' + tongTrongKho.toLocaleString('vi-VN') + ' ' + dvt + '</strong> (thiếu ' + (slThuc - tongTrongKho).toLocaleString('vi-VN') + ').</span>'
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

function renderSelectedChipsHtml(nlOrder, isDone) {
    if (!nlOrder.phanBoKe || nlOrder.phanBoKe.length === 0) return '';
    var dvt = escapeHtml(nlOrder.donViTinh || 'ĐV');
    return '<div class="flex flex-wrap gap-1.5 pt-1">' + nlOrder.phanBoKe.map(function(a) {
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
    var nlOrder = wmsData.materialInboundOrders[selectedIndex];
    if (!nlOrder) return;
    var siblings = getSiblingLotsInBatch(nlOrder);
    if (siblings.length === 0) siblings = [nlOrder];
    var isDone = isOrderCompleted(nlOrder);
    var readyCount = siblings.filter(function(l) { return isOrderCompleted(l) || isLotReadyForBatchSave(l); }).length;
    var notReadyLots = siblings.filter(function(l) { return !isOrderCompleted(l) && !isLotReadyForBatchSave(l); });
    var allReady = !isDone && notReadyLots.length === 0;

    var progEl = document.getElementById('globalBatchProgressText');
    if (progEl) {
        progEl.innerHTML = 'Tiến độ: <strong class="' + (readyCount === siblings.length ? 'text-emerald-700' : 'text-amber-700') + '">' + readyCount + ' / ' + siblings.length + '</strong> lô đã chia đủ';
    }
    var btnSave = document.getElementById('btnSaveMaterialInbound');
    if (btnSave && !isDone) {
        btnSave.disabled = !allReady;
        btnSave.title = allReady
            ? 'Lưu đồng loạt toàn bộ phiếu nhập kho'
            : ('Chưa chia đủ kệ cho: ' + notReadyLots.map(function(l) { return l.maLo; }).join(', '));
        btnSave.className = 'px-5 py-2 rounded-lg text-sm font-semibold inline-flex items-center gap-2 whitespace-nowrap transition '
            + (allReady ? 'bg-amber-600 hover:bg-amber-700 text-white shadow-sm cursor-pointer' : 'bg-slate-200 text-slate-500 cursor-not-allowed');
    }
}

function updateAllocationSummaryDOM() {
    var nlOrder = wmsData.materialInboundOrders[selectedIndex];
    if (!nlOrder) return;
    var sumBox = document.getElementById('allocationSummaryBox');
    if (sumBox) sumBox.innerHTML = renderAllocationSummaryHtml(nlOrder);
    var chipsBox = document.getElementById('selectedShelvesChips');
    if (chipsBox) chipsBox.innerHTML = renderSelectedChipsHtml(nlOrder, isOrderCompleted(nlOrder));
    var lotProgBox = document.getElementById('lotProgressBox_' + selectedIndex);
    if (lotProgBox) lotProgBox.innerHTML = renderLotCardProgressHtml(nlOrder);
    updateGlobalFooterDOM();

    var unlocked = isOrderCompleted(nlOrder) || hasValidActualQty(nlOrder);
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

    wmsData.materialInboundOrders = wmsData.materialInboundOrders || [];
    if (wmsData.materialInboundOrders.length === 0) {
        viewMode = 'list';
    }
    if (selectedIndex >= wmsData.materialInboundOrders.length) selectedIndex = 0;

    var nlOrder = wmsData.materialInboundOrders[selectedIndex] || {
        maLenhDP: '', maLo: '', maNL: '', tenNL: '', donViTinh: 'ĐV', phanBoKe: [], trangThai: '', soLuongPhanBo: null, soLuongThucNhan: null
    };
    var isDone = isOrderCompleted(nlOrder);
    var dvt = escapeHtml(nlOrder.donViTinh || 'ĐV');
    var slThucNum = (nlOrder.soLuongThucNhan !== '' && nlOrder.soLuongThucNhan !== null) ? Number(nlOrder.soLuongThucNhan) : null;
    var isLech = (!isDone && slThucNum !== null && slThucNum >= 0 && nlOrder.soLuongPhanBo !== null && slThucNum < Number(nlOrder.soLuongPhanBo))
        || (isDone && !!nlOrder.lyDoChenhLech);

    // Lọc & phân trang bảng lệnh điều phối (gom 1 dòng / 1 Lệnh ĐP × 1 Kho)
    var allGroups = getGroupedOrderList(wmsData.materialInboundOrders);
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
                || String(o.maNL || '').toLowerCase().includes(kw)
                || String(o.tenNL || '').toLowerCase().includes(kw)
                || String(o.maPhieuNhap || '').toLowerCase().includes(kw);
        });
    });

    var totalOrders = filteredGroups.length;
    var totalOrderPages = Math.max(1, Math.ceil(totalOrders / orderPageSize));
    if (orderCurrentPage > totalOrderPages) orderCurrentPage = totalOrderPages;
    if (orderCurrentPage < 1) orderCurrentPage = 1;
    var startOrderIdx = (orderCurrentPage - 1) * orderPageSize;
    var displayedGroups = filteredGroups.slice(startOrderIdx, startOrderIdx + orderPageSize);

    var siblingLots = getSiblingLotsInBatch(nlOrder);
    var readyLotsCount = siblingLots.filter(isLotReadyForBatchSave).length;

    // Kệ thuộc kho tiếp nhận của lệnh
    var targetShelves = getTargetShelvesForOrder(nlOrder);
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
    (nlOrder.phanBoKe || []).forEach(function(a) { allocMap[a.maViTri] = a.soLuongNhap; });
    var allocationUnlocked = isDone || hasValidActualQty(nlOrder);

    var displayedShelves = allShelves.slice().sort(function(a, b) {
        var selA = Object.prototype.hasOwnProperty.call(allocMap, a.maViTri) ? 0 : 1;
        var selB = Object.prototype.hasOwnProperty.call(allocMap, b.maViTri) ? 0 : 1;
        if (selA !== selB) return selA - selB;
        var freeA = getEffectiveShelfFree(a, nlOrder);
        var freeB = getEffectiveShelfFree(b, nlOrder);
        var usA = ((!a.trangThaiChuaHang || a.trangThaiChuaHang === 'Khả dụng') && a.trangThai !== 'Đầy' && (freeA > 0 || a.sucChuaToiDa === 0)) ? 0 : 1;
        var usB = ((!b.trangThaiChuaHang || b.trangThaiChuaHang === 'Khả dụng') && b.trangThai !== 'Đầy' && (freeB > 0 || b.sucChuaToiDa === 0)) ? 0 : 1;
        if (usA !== usB) return usA - usB;
        return String(a.maViTri).localeCompare(String(b.maViTri));
    });

    var batchLotsForFooter = siblingLots.length > 0 ? siblingLots : [nlOrder];
    var notReadyLots = batchLotsForFooter.filter(function(l) { return !isOrderCompleted(l) && !isLotReadyForBatchSave(l); });
    var allBatchReady = !isDone && notReadyLots.length === 0;
    var saveDisabledTooltip = allBatchReady
        ? 'Lưu đồng loạt toàn bộ phiếu nhập kho'
        : ('Chưa chia đủ kệ cho: ' + notReadyLots.map(function(l) { return l.maLo; }).join(', '));

    container.innerHTML = `
<div class="max-w-7xl mx-auto space-y-5 pb-0">
    <div>
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
            <span>Quản lý Nguyên liệu</span>
            <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
            ${viewMode === 'detail' ? `
                <button type="button" onclick="backToOrderList()" class="hover:text-amber-600 font-medium cursor-pointer transition">Lập phiếu nhập nguyên liệu</button>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <span class="font-semibold text-slate-800">${escapeHtml(nlOrder.maLenhDP)}</span>
            ` : `
                <span class="font-semibold text-slate-800">Lập phiếu nhập nguyên liệu</span>
            `}
        </nav>
        <h1 class="text-2xl font-bold text-slate-900 mt-1">Lập phiếu nhập nguyên liệu</h1>
        <p class="text-sm text-slate-500 mt-1">Tiếp nhận lô nguyên liệu theo lệnh điều phối và phân bổ lưu trữ lên một hoặc nhiều vị trí kệ</p>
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
                        placeholder="Tìm mã lệnh, mã lô, nguyên liệu..."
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
                        <th class="py-3.5 px-4">Mã lô NL</th>
                        <th class="py-3.5 px-4">Tên nguyên liệu</th>
                        <th class="py-3.5 px-4">Kho tiếp nhận</th>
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
                                        <span class="font-medium text-slate-600">${orderStatusFilter === 'DONE' ? 'Chưa có phiếu nhập nguyên liệu nào được lập.' : 'Hiện không có lệnh điều phối nhập nguyên liệu nào cần xử lý.'}</span>
                                    `}
                                </div>
                            </td>
                        </tr>
                    ` : displayedGroups.map(function(grp) {
                        var orderItem = grp.firstOrder;
                        var globalIdx = wmsData.materialInboundOrders.indexOf(orderItem);
                        var isMulti = grp.lots.length > 1;
                        var loSummary = grp.lots.map(function(l) {
                            return '<div class="leading-snug">' + escapeHtml(l.maLo) + '</div>';
                        }).join('');
                        var nlSummary = grp.lots.map(function(l) {
                            return '<div class="leading-snug">' + escapeHtml(l.maNL) + ' - ' + escapeHtml(l.tenNL) + '</div>';
                        }).join('');
                        return `
                        <tr onclick="selectListItem(${globalIdx})" class="group cursor-pointer transition ${globalIdx === selectedIndex ? 'border-l-4 border-l-amber-500 bg-amber-50/40 font-medium' : 'hover:bg-slate-50'}">
                            <td class="py-3.5 px-6 align-top">
                                ${orderStatusFilter === 'DONE' && orderItem.maPhieuNhap
                                    ? `<div class="font-semibold text-slate-900">${escapeHtml(orderItem.maPhieuNhap)}</div>
                                       <div class="text-[11px] font-mono text-slate-400 mt-0.5">${escapeHtml(grp.maLenhDP)}</div>`
                                    : `<span class="font-semibold text-slate-900">${escapeHtml(grp.maLenhDP)}</span>`}
                            </td>
                            <td class="py-3.5 px-4 align-top font-mono text-xs text-slate-700 space-y-1">${loSummary}</td>
                            <td class="py-3.5 px-4 align-top space-y-1">${nlSummary}</td>
                            <td class="py-3.5 px-4 align-top text-slate-600">${grp.khoTiepNhan ? escapeHtml(grp.khoTiepNhan) : '<span class="text-slate-400 italic">Chưa xác định</span>'}</td>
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
                <span class="text-sm font-semibold font-mono text-slate-600">${escapeHtml(nlOrder.maLenhDP)}</span>
            </div>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-4 pt-3 text-xs">
            <div>
                <span class="text-slate-500 block">Mã phiếu yêu cầu</span>
                <span class="text-sm font-bold text-slate-900 mt-0.5 block">${nlOrder.maPhieuYeuCau ? escapeHtml(nlOrder.maPhieuYeuCau) : '—'}</span>
            </div>
            <div>
                <span class="text-slate-500 block">Kho tiếp nhận</span>
                <span class="text-sm font-bold text-slate-900 mt-0.5 block">${nlOrder.khoTiepNhan ? escapeHtml(nlOrder.khoTiepNhan) : 'Chưa xác định'}</span>
            </div>
            <div>
                <span class="text-slate-500 block">Người điều phối</span>
                <span class="text-sm font-semibold text-slate-800 mt-0.5 block">${nlOrder.nguoiDieuPhoi ? escapeHtml(nlOrder.nguoiDieuPhoi) : 'Chưa xác định'}</span>
            </div>
            <div>
                <span class="text-slate-500 block">Ngày điều phối</span>
                <span class="text-sm font-semibold text-slate-800 mt-0.5 block tabular-nums">${nlOrder.ngayDieuPhoi ? escapeHtml(String(nlOrder.ngayDieuPhoi).slice(0, 16)) : '—'}</span>
            </div>
            <div>
                <span class="text-slate-500 block">Kiểm định chất lượng</span>
                <div class="mt-1 flex items-center gap-2">${nlOrder.trangThaiQC ? renderStatusDot(nlOrder.trangThaiQC) : '<span class="text-slate-400 italic text-sm">Chưa kiểm định</span>'}</div>
            </div>
        </div>
    </div>

    <!-- 2 Cột: Danh sách chi tiết các lô NL (7 cột) & Phân bổ vị trí lưu trữ cho lô đang chọn (5 cột) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch view-transition-in">
        <!-- Cột Trái: Khung trắng cân bằng chiều cao cột phải (vừa đẹp 3 lô, >3 lô tự cuộn) -->
        <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200 p-6 shadow-sm flex flex-col min-h-[540px]">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4 gap-2 shrink-0">
                <div class="flex items-center gap-2.5">
                    <i class="fa-solid fa-file-invoice text-amber-600 text-lg"></i>
                    <h3 class="text-base font-bold text-slate-900 whitespace-nowrap">Chi Tiết Phiếu Nhập Nguyên Liệu</h3>
                </div>
                ${isDone && nlOrder.maPhieuNhap
                    ? '<span class="text-xs text-slate-500 whitespace-nowrap">Phiếu nhập: <strong class="font-mono font-semibold text-slate-800">' + escapeHtml(nlOrder.maPhieuNhap) + '</strong></span>'
                    : (siblingLots.length > 1 ? '<span class="text-xs text-slate-500">Chọn từng lô để phân bổ vị trí kệ ở cột phải</span>' : '')}
            </div>

            <div class="space-y-3 max-h-[480px] overflow-y-auto pr-1">
                ${(siblingLots.length > 0 ? siblingLots : [nlOrder]).map(function(lot) {
                    var lotIdx = wmsData.materialInboundOrders.indexOf(lot);
                    var isActive = (lotIdx === selectedIndex);
                    var lotDone = isOrderCompleted(lot);
                    var lotDvt = escapeHtml(lot.donViTinh || 'ĐV');
                    var lotSlNum = (lot.soLuongThucNhan !== '' && lot.soLuongThucNhan !== null) ? Number(lot.soLuongThucNhan) : null;
                    var lotLech = (!lotDone && lotSlNum !== null && lotSlNum >= 0 && lot.soLuongPhanBo !== null && lotSlNum < Number(lot.soLuongPhanBo))
                        || (lotDone && !!lot.lyDoChenhLech);
                    var hsdText = (lot.nsx && lot.hsd) ? (lot.nsx + ' – ' + lot.hsd) : (lot.hsd || 'Chưa có HSD');

                    return `
                    <div onclick="if(${lotIdx} !== selectedIndex){ switchBatchLot(${lotIdx}); }"
                        class="rounded-xl border p-3.5 transition cursor-pointer ${isActive ? 'border-amber-500 bg-amber-50/20 ring-1 ring-amber-400 shadow-sm' : 'border-slate-200 bg-white hover:border-slate-300 hover:bg-slate-50/40'}">
                        <div class="flex items-start justify-between gap-2 mb-2.5">
                            <div class="min-w-0">
                                <div class="text-sm font-bold text-slate-900 truncate" title="${escapeHtml(lot.maNL + ' - ' + lot.tenNL)}">${escapeHtml(lot.maNL)} - ${escapeHtml(lot.tenNL)}</div>
                                <div class="text-xs text-slate-500 mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                    <span>Lô: <strong class="text-slate-800 font-semibold font-mono">${escapeHtml(lot.maLo)}</strong></span>
                                    <span class="text-slate-300">•</span>
                                    <span>NCC: <strong class="text-slate-700 font-medium">${lot.tenNCC ? escapeHtml(lot.tenNCC) : 'Chưa xác định'}</strong></span>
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
                                <label class="block text-slate-700 font-medium mb-1 text-[11px]">SL đạt chuẩn (${lotDvt}) (*)</label>
                                <input type="number" min="0" step="any" ${isActive ? 'id="inputSoLuongThucNhan"' : ''}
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
                                <label class="block text-rose-700 font-semibold mb-1 text-[11px]">Lý do chênh lệch hao hụt / hàng hỏng (*)</label>
                                <input type="text" ${isActive ? 'id="inputLyDoChenhLech"' : ''}
                                    onclick="event.stopPropagation()"
                                    oninput="handleLotDiscrepancyChange(${lotIdx}, this.value)" ${lotDone ? 'disabled' : ''} value="${escapeHtml(lot.lyDoChenhLech)}"
                                    placeholder="Nhập lý do hàng thiếu hoặc bao bì rách hỏng cần cách ly..."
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
                        ${siblingLots.length > 1 ? '<div class="text-xs text-slate-500 mt-0.5 pl-6 truncate">Đang chọn: <strong class="font-mono font-semibold text-slate-800">' + escapeHtml(nlOrder.maLo) + '</strong></div>' : ''}
                    </div>
                    ${!isDone ? `
                        <button type="button" id="btnAutoAllocateShelves" onclick="autoAllocateShelves()" ${allocationUnlocked ? '' : 'disabled'}
                            class="px-2.5 py-1 rounded-md border text-xs font-semibold flex items-center gap-1.5 transition whitespace-nowrap ${allocationUnlocked ? 'bg-amber-50 hover:bg-amber-100 border-amber-200 text-amber-800 cursor-pointer' : 'bg-slate-100 border-slate-200 text-slate-400 cursor-not-allowed opacity-60'}"
                            title="${allocationUnlocked ? 'Tự động gợi ý chia lên các kệ còn trống liền kề' : 'Vui lòng nhập SL thực nhập đạt chuẩn trước'}">
                            <i class="fa-solid fa-wand-magic-sparkles text-[11px]"></i>
                            <span>Tự động chia kệ</span>
                        </button>
                    ` : ''}
                </div>

                ${isDone ? `
                    <!-- Chế độ XEM phiếu đã hoàn tất: hiển thị danh sách kệ từ chitietphieunhap -->
                    <div class="py-3 space-y-2.5 flex-1">
                        <div class="rounded-lg bg-emerald-50/70 border border-emerald-200 px-3.5 py-2.5 text-xs text-emerald-800 font-medium flex items-center justify-between">
                            <span><i class="fa-solid fa-circle-check mr-1.5"></i>Đã hoàn tất xếp lên ${nlOrder.phanBoKe.length} vị trí kệ</span>
                            <strong>${nlOrder.soLuongThucNhan !== null ? Number(nlOrder.soLuongThucNhan).toLocaleString('vi-VN') + ' ' + dvt : ''}</strong>
                        </div>
                        ${nlOrder.phanBoKe.length === 0 ? `
                            <div class="p-5 text-center text-slate-400 text-xs bg-slate-50 rounded-lg border border-dashed border-slate-200">
                                Không có bản ghi chi tiết vị trí trong bảng chitietphieunhap.
                            </div>
                        ` : nlOrder.phanBoKe.map(function(ct) {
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
                        <div id="allocationSummaryBox">${renderAllocationSummaryHtml(nlOrder)}</div>
                        <div id="selectedShelvesChips">${renderSelectedChipsHtml(nlOrder, false)}</div>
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
                        ${hasShelfFilter ? '<button type="button" onclick="clearShelfFilter()" title="Xóa bộ lọc" class="p-1.5 text-slate-400 hover:text-rose-600 rounded cursor-pointer"><i class="fa-solid fa-rotate-left text-xs"></i></button>' : ''}
                    </div>

                    <!-- Danh sách kệ cuộn mượt (ưu tiên kệ đã chọn & kệ trống lên đầu) -->
                    <div class="space-y-2 py-2 max-h-[380px] overflow-y-auto pr-1">
                        ${displayedShelves.length === 0 ? `
                            <div class="p-5 text-center text-slate-500 bg-slate-50 rounded-lg border border-dashed border-slate-300 my-2">
                                <span class="text-xs font-medium">Không tìm thấy vị trí kệ phù hợp trong kho này.</span>
                                ${hasShelfFilter ? '<div class="mt-1.5"><button type="button" onclick="clearShelfFilter()" class="text-xs text-amber-600 underline font-semibold cursor-pointer">Xem tất cả vị trí</button></div>' : ''}
                            </div>
                        ` : displayedShelves.map(function(vt) {
                            var effFree = getEffectiveShelfFree(vt, nlOrder);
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
                                        <input type="number" min="0.01" max="${effFree}" step="any"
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
                        ${nlOrder.phanBoKe.length > 0 ? '<button type="button" onclick="clearShelfAllocations()" class="text-xs text-slate-500 hover:text-rose-600 underline cursor-pointer">Bỏ chọn tất cả</button>' : ''}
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
            <button type="button" onclick="printMaterialInboundReceipt()" ${isDone ? '' : 'disabled'}
                title="${isDone ? 'In phiếu nhập kho' : 'Lưu phiếu nhập kho xong mới có thể in phiếu'}"
                class="px-4 py-2 rounded-lg border text-sm font-medium inline-flex items-center gap-2 whitespace-nowrap transition ${isDone ? 'border-slate-300 bg-white hover:bg-slate-50 text-slate-700 cursor-pointer' : 'border-slate-200 bg-slate-50 text-slate-400 cursor-not-allowed opacity-70'}">
                <i class="fa-solid fa-print"></i><span>In phiếu</span>
            </button>
            <button type="button" id="btnSaveMaterialInbound" onclick="saveMaterialInbound()" ${allBatchReady ? '' : 'disabled'}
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
    var firstMatchIdx = wmsData.materialInboundOrders.findIndex(function(o) {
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
    var lot = wmsData.materialInboundOrders[idx];
    if (lot) lot.ghiChu = val;
}

function handleLotDiscrepancyChange(idx, val) {
    var lot = wmsData.materialInboundOrders[idx];
    if (lot) lot.lyDoChenhLech = val;
}

function handleLotDamagedChange(idx, val, inputEl) {
    if (idx !== selectedIndex) selectedIndex = idx;
    var nlOrder = wmsData.materialInboundOrders[idx];
    if (!nlOrder) return;
    if (nlOrder.maKhoTiepNhan === 'KHO_LOI_01') {
        nlOrder.slHongCachLy = 0;
        return;
    }
    var num = Number(val);
    nlOrder.slHongCachLy = Math.max(0, isNaN(num) ? 0 : num);
    var slThuc = Number(nlOrder.soLuongThucNhan || 0);
    if (nlOrder.soLuongPhanBo !== null && (slThuc + nlOrder.slHongCachLy) > nlOrder.soLuongPhanBo + 0.001) {
        if (inputEl) inputEl.classList.add('border-rose-500', 'bg-rose-50/40', 'text-rose-700');
        showToast('Tổng thực nhập + hàng hỏng vượt quá số lượng phân bổ (' + Number(nlOrder.soLuongPhanBo).toLocaleString('vi-VN') + ' ' + nlOrder.donViTinh + ')!', 'error');
    } else if (inputEl) {
        inputEl.classList.remove('border-rose-500', 'bg-rose-50/40', 'text-rose-700');
    }
    updateAllocationSummaryDOM();
}

function handleLotQuantityChange(idx, val, inputEl) {
    if (idx !== selectedIndex) selectedIndex = idx;
    var nlOrder = wmsData.materialInboundOrders[idx];
    if (!nlOrder) return;
    var str = String(val).trim();
    var rowChenhLech = document.getElementById('rowLyDoChenhLech_' + idx);

    if (str === '') {
        nlOrder.soLuongThucNhan = '';
        if (rowChenhLech) rowChenhLech.classList.add('hidden');
        if (inputEl) inputEl.classList.remove('border-rose-500', 'bg-rose-50/40', 'text-rose-700');
        updateAllocationSummaryDOM();
        return;
    }

    var num = Number(val);
    nlOrder.soLuongThucNhan = isNaN(num) ? '' : num;
    var slHong = Number(nlOrder.slHongCachLy || 0);

    if (!isNaN(num) && nlOrder.soLuongPhanBo !== null && (num + slHong) > nlOrder.soLuongPhanBo + 0.001) {
        if (inputEl) inputEl.classList.add('border-rose-500', 'bg-rose-50/40', 'text-rose-700');
        if (rowChenhLech) rowChenhLech.classList.add('hidden');
        nlOrder.phanBoKe = [];
        showToast('Tổng thực nhập + hàng hỏng vượt quá số lượng phân bổ (' + Number(nlOrder.soLuongPhanBo).toLocaleString('vi-VN') + ' ' + nlOrder.donViTinh + ')!', 'error');
        updateAllocationSummaryDOM();
        return;
    }

    if (inputEl) inputEl.classList.remove('border-rose-500', 'bg-rose-50/40', 'text-rose-700');
    if (rowChenhLech) {
        if (!isNaN(num) && num >= 0 && nlOrder.soLuongPhanBo !== null && num < nlOrder.soLuongPhanBo) {
            rowChenhLech.classList.remove('hidden');
        } else {
            rowChenhLech.classList.add('hidden');
        }
    }
    updateAllocationSummaryDOM();
}

function handleNoteChange(val) {
    var nlOrder = wmsData.materialInboundOrders[selectedIndex];
    if (nlOrder) nlOrder.ghiChu = val;
}

function handleDiscrepancyReasonChange(val) {
    var nlOrder = wmsData.materialInboundOrders[selectedIndex];
    if (nlOrder) nlOrder.lyDoChenhLech = val;
}

function handleQuantityChange(val) {
    var nlOrder = wmsData.materialInboundOrders[selectedIndex];
    if (!nlOrder) return;
    var str = String(val).trim();
    var rowChenhLech = document.getElementById('rowLyDoChenhLech');
    var inputEl = document.getElementById('inputSoLuongThucNhan');

    if (str === '') {
        nlOrder.soLuongThucNhan = '';
        if (rowChenhLech) rowChenhLech.classList.add('hidden');
        if (inputEl) inputEl.classList.remove('border-rose-500', 'bg-rose-50/40', 'text-rose-700');
        updateAllocationSummaryDOM();
        return;
    }

    var num = Number(val);
    nlOrder.soLuongThucNhan = isNaN(num) ? '' : num;
    var slHong = Number(nlOrder.slHongCachLy || 0);

    if (!isNaN(num) && nlOrder.soLuongPhanBo !== null && (num + slHong) > nlOrder.soLuongPhanBo + 0.001) {
        if (inputEl) inputEl.classList.add('border-rose-500', 'bg-rose-50/40', 'text-rose-700');
        if (rowChenhLech) rowChenhLech.classList.add('hidden');
        nlOrder.phanBoKe = [];
        showToast('Tổng thực nhập + hàng hỏng không được vượt quá số lượng phân bổ (' + Number(nlOrder.soLuongPhanBo).toLocaleString('vi-VN') + ' ' + nlOrder.donViTinh + ')!', 'error');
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
        if (!isNaN(num) && num >= 0 && nlOrder.soLuongPhanBo !== null && num < nlOrder.soLuongPhanBo) {
            rowChenhLech.classList.remove('hidden');
        } else {
            rowChenhLech.classList.add('hidden');
        }
    }
    updateAllocationSummaryDOM();
}

function handleDamagedQuantityChange(val) {
    var nlOrder = wmsData.materialInboundOrders[selectedIndex];
    if (!nlOrder) return;
    if (nlOrder.maKhoTiepNhan === 'KHO_LOI_01') {
        nlOrder.slHongCachLy = 0;
        return;
    }

    var inputEl = document.getElementById('inputSlHongCachLy');
    var num = Number(val);
    nlOrder.slHongCachLy = Math.max(0, isNaN(num) ? 0 : num);

    var slThuc = Number(nlOrder.soLuongThucNhan || 0);
    if (nlOrder.soLuongPhanBo !== null && (slThuc + nlOrder.slHongCachLy) > nlOrder.soLuongPhanBo + 0.001) {
        if (inputEl) inputEl.classList.add('border-rose-500', 'bg-rose-50/40', 'text-rose-700');
        showToast(
            'Tổng thực nhập (' + slThuc.toLocaleString('vi-VN') + ') + hàng hỏng (' + nlOrder.slHongCachLy.toLocaleString('vi-VN') + ') vượt quá số lượng phân bổ (' + Number(nlOrder.soLuongPhanBo).toLocaleString('vi-VN') + ' ' + nlOrder.donViTinh + ')!',
            'error'
        );
    } else if (inputEl) {
        inputEl.classList.remove('border-rose-500', 'bg-rose-50/40', 'text-rose-700');
    }

    updateAllocationSummaryDOM();
}

async function printMaterialInboundReceipt() {
    var nlOrder = wmsData.materialInboundOrders[selectedIndex];
    if (!nlOrder || !nlOrder.maPhieuNhap) {
        showToast('Chỉ có thể in phiếu nhập kho sau khi đã lưu thành công!', 'error');
        return;
    }

    try {
        var res = await fetch('index.php?page=vPhieuNhapNL&action=getPrintData&maPNK=' + encodeURIComponent(nlOrder.maPhieuNhap));
        var json = await res.json();
        if (!res.ok || !json.success || !json.data) {
            throw new Error((json && json.message) ? json.message : 'Không thể tải dữ liệu in phiếu.');
        }

        var d = json.data;
        var shelves = Array.isArray(d.chiTietKe) ? d.chiTietKe : [];
        var viTriHtml = shelves.length > 0
            ? shelves.map(function(s) {
                return escapeHtml(s.maViTri || '') + ': <strong>' + Number(s.soLuongNhap || 0).toLocaleString('vi-VN') + '</strong>';
            }).join('<br>')
            : '--';

        var ngayNhapStr = '-';
        var signDateStr = 'Ngày ..... tháng ..... năm .....';
        if (d.ngayNhapThucTe) {
            var dt = new Date(String(d.ngayNhapThucTe).replace(' ', 'T'));
            if (!isNaN(dt.getTime())) {
                var dd = String(dt.getDate()).padStart(2, '0');
                var mm = String(dt.getMonth() + 1).padStart(2, '0');
                var yyyy = dt.getFullYear();
                var hh = String(dt.getHours()).padStart(2, '0');
                var mi = String(dt.getMinutes()).padStart(2, '0');
                ngayNhapStr = dd + '/' + mm + '/' + yyyy + ' ' + hh + ':' + mi;
                signDateStr = 'Ngày ' + dt.getDate() + ' tháng ' + (dt.getMonth() + 1) + ' năm ' + yyyy;
            } else {
                ngayNhapStr = String(d.ngayNhapThucTe);
            }
        }

        var fmtDateVN = function(str) {
            if (!str) return '-';
            var parts = String(str).split('-');
            if (parts.length === 3) return parts[2] + '/' + parts[1] + '/' + parts[0];
            return str;
        };

        var lots = (Array.isArray(d.danhSachLo) && d.danhSachLo.length > 0) ? d.danhSachLo : [d];
        var tongPhanBo = 0;
        var tongThucNhap = 0;
        var tongChenhLech = 0;
        var rowsHtml = lots.map(function(lotItem, idx) {
            var lotShelves = Array.isArray(lotItem.chiTietKe) ? lotItem.chiTietKe : [];
            var lotViTriHtml = lotShelves.length > 0
                ? lotShelves.map(function(s) {
                    return escapeHtml(s.maViTri || '') + ': <strong>' + Number(s.soLuongNhap || 0).toLocaleString('vi-VN') + '</strong>';
                }).join('<br>')
                : '--';
            var lPhanBo = Number(lotItem.soLuongPhanBo || 0);
            var lThucNhap = Number(lotItem.slThucNhap || 0);
            var lChenhLech = Number(lotItem.soLuongChenhLech || 0);
            tongPhanBo += lPhanBo;
            tongThucNhap += lThucNhap;
            tongChenhLech += lChenhLech;
            return '<tr>'
                + '<td style="text-align:center;">' + (idx + 1) + '</td>'
                + '<td style="text-align:center;">' + escapeHtml(lotItem.maLoNL || '-') + '</td>'
                + '<td style="font-weight:bold;">' + escapeHtml(lotItem.tenNL || '-') + '</td>'
                + '<td style="text-align:center;">' + escapeHtml(lotItem.donViTinh || '') + '</td>'
                + '<td style="text-align:center;">' + escapeHtml(fmtDateVN(lotItem.ngaySanXuat)) + ' /<br>' + escapeHtml(fmtDateVN(lotItem.hanSuDung)) + '</td>'
                + '<td>' + lotViTriHtml + '</td>'
                + '<td style="text-align:right;">' + lPhanBo.toLocaleString('vi-VN') + '</td>'
                + '<td style="text-align:right;font-weight:bold;">' + lThucNhap.toLocaleString('vi-VN') + '</td>'
                + '<td style="text-align:right;">' + lChenhLech.toLocaleString('vi-VN') + '</td>'
                + '<td>' + escapeHtml(lotItem.lyDoChenhLech || '--') + '</td>'
                + '</tr>';
        }).join('');

        var printWin = window.open('', '_blank', 'width=960,height=740');
        if (!printWin) {
            showToast('Trình duyệt đã chặn cửa sổ bật lên (Popup). Vui lòng cho phép mở popup để in phiếu.', 'error');
            return;
        }

        var html = '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8">'
            + '<title>Phiếu nhập kho nguyên liệu - ' + escapeHtml(d.maPNK) + '</title>'
            + '<style>'
            + '@page{size:A4 portrait;margin:15mm;}'
            + 'body{font-family:"Times New Roman",Times,serif;color:#000;margin:24px 28px;font-size:13px;line-height:1.4;}'
            + '.top-header{display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:18px;}'
            + '.company-name{font-weight:bold;font-size:13px;text-transform:uppercase;}'
            + '.form-code{text-align:right;font-size:12px;}'
            + '.title-block{text-align:center;margin:10px 0 18px;}'
            + '.title-block h1{margin:0 0 4px 0;font-size:19px;font-weight:bold;text-transform:uppercase;letter-spacing:0.3px;}'
            + '.meta-grid{display:grid;grid-template-columns:1fr 1fr;gap:4px 32px;margin-bottom:14px;font-size:13px;}'
            + 'table{width:100%;border-collapse:collapse;margin-top:6px;font-size:12.5px;}'
            + 'th,td{border:1px solid #000;padding:7px 8px;vertical-align:middle;}'
            + 'th{font-weight:bold;text-align:center;background:#fff;}'
            + '.sign-date{text-align:right;font-style:italic;font-size:12.5px;margin-top:18px;margin-bottom:6px;padding-right:16px;}'
            + '.sign-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;text-align:center;font-size:12.5px;}'
            + '.sign-title{font-weight:bold;}'
            + '.sign-note{font-style:italic;font-size:12px;}'
            + '.sign-name{margin-top:64px;font-weight:bold;}'
            + '@media print{body{margin:0;}}'
            + '</style></head><body>'
            + '<div class="top-header">'
            + '<div>'
            + '<div class="company-name">CÔNG TY CỔ PHẦN BÁNH QUY VƯỢT QUA</div>'
            + '<div>Nhà máy sản xuất bánh quy — Bộ phận Quản lý Kho vận</div>'
            + '<div>Địa chỉ: KCN Tân Bình, TP. Hồ Chí Minh</div>'
            + '</div>'
            + '<div class="form-code">'
            + '<div style="font-weight:bold;">Mẫu số 01-VT</div>'
            + '<div style="font-style:italic;">(Ban hành theo Thông tư số 200/2014/TT-BTC)</div>'
            + '</div>'
            + '</div>'
            + '<div class="title-block">'
            + '<h1>PHIẾU NHẬP KHO NGUYÊN LIỆU</h1>'
            + '<div>Số phiếu: <strong>' + escapeHtml(d.maPNK) + '</strong> &nbsp;|&nbsp; Ngày nhập: <strong>' + escapeHtml(ngayNhapStr) + '</strong></div>'
            + '</div>'
            + '<div class="meta-grid">'
            + '<div>Mã lệnh điều phối: <strong>' + escapeHtml(d.maLenhDieuPhoi || '-') + '</strong></div>'
            + '<div>Kho tiếp nhận: <strong>' + escapeHtml(d.tenKho || d.maKho || '-') + '</strong></div>'
            + '<div>Người lập phiếu: <strong>' + escapeHtml(d.tenNguoiLap || '-') + '</strong></div>'
            + '<div>Nhà cung cấp: <strong>' + escapeHtml(d.tenNCC || '-') + '</strong></div>'
            + '</div>'
            + '<table>'
            + '<thead><tr>'
            + '<th style="width:34px;">STT</th>'
            + '<th style="width:120px;">Mã lô NL</th>'
            + '<th>Tên nguyên liệu</th>'
            + '<th style="width:45px;">ĐVT</th>'
            + '<th style="width:85px;">NSX / HSD</th>'
            + '<th style="width:120px;">Vị trí kệ xếp hàng</th>'
            + '<th style="width:65px;">SL điều phối</th>'
            + '<th style="width:65px;">SL thực nhập</th>'
            + '<th style="width:55px;">Chênh lệch</th>'
            + '<th style="width:95px;">Lý do chênh lệch</th>'
            + '</tr></thead>'
            + '<tbody>'
            + rowsHtml
            + '<tr>'
            + '<td colspan="6" style="text-align:center;font-weight:bold;">TỔNG CỘNG</td>'
            + '<td style="text-align:right;font-weight:bold;">' + tongPhanBo.toLocaleString('vi-VN') + '</td>'
            + '<td style="text-align:right;font-weight:bold;">' + tongThucNhap.toLocaleString('vi-VN') + '</td>'
            + '<td style="text-align:right;font-weight:bold;">' + tongChenhLech.toLocaleString('vi-VN') + '</td>'
            + '<td></td>'
            + '</tr>'
            + '</tbody>'
            + '</table>'
            + '<div class="sign-date">' + escapeHtml(signDateStr) + '</div>'
            + '<div class="sign-grid">'
            + '<div><div class="sign-title">Người lập phiếu</div><div class="sign-note">(Ký, họ tên)</div><div class="sign-name">' + escapeHtml(d.tenNguoiLap || '') + '</div></div>'
            + '<div><div class="sign-title">Người giao hàng</div><div>(Nhà cung cấp)</div><div class="sign-note">(Ký, họ tên)</div></div>'
            + '<div><div class="sign-title">Thủ kho</div><div class="sign-note">(Ký, họ tên)</div></div>'
            + '<div><div class="sign-title">Quản lý kho</div><div class="sign-note">(Ký, họ tên)</div></div>'
            + '</div>'
            + '</body></html>';

        printWin.document.open();
        printWin.document.write(html);
        printWin.document.close();
        printWin.focus();
        setTimeout(function() {
            printWin.print();
        }, 250);
    } catch (err) {
        showToast((err && err.message) ? err.message : 'Có lỗi xảy ra khi tải dữ liệu in phiếu!', 'error');
    }
}

function toggleShelfAllocation(maViTri) {
    var nlOrder = wmsData.materialInboundOrders[selectedIndex];
    if (!nlOrder || isOrderCompleted(nlOrder)) return;

    if (!hasValidActualQty(nlOrder)) {
        showToast('Vui lòng nhập SL thực nhập đạt chuẩn lớn hơn 0 trước khi chọn vị trí kệ!', 'error');
        document.getElementById('inputSoLuongThucNhan')?.focus();
        return;
    }

    var idx = nlOrder.phanBoKe.findIndex(function(a) { return a.maViTri === maViTri; });
    if (idx !== -1) {
        nlOrder.phanBoKe.splice(idx, 1);
        renderCurrentView();
        return;
    }

    var shelf = defaultShelves.find(function(s) { return s.maViTri === maViTri; });
    var effFree = getEffectiveShelfFree(shelf, nlOrder);
    if (!shelf || !isShelfUsable(shelf) || (shelf.sucChuaToiDa > 0 && effFree <= 0)) {
        showToast('Vị trí ' + maViTri + ' không khả dụng hoặc đã hết sức chứa trống!', 'error');
        return;
    }

    var targetTotal = Number(nlOrder.soLuongThucNhan || 0);
    var conLai = Math.max(0, targetTotal - getAllocatedTotal(nlOrder));
    var defaultQty = conLai > 0 ? Math.min(conLai, effFree) : effFree;

    nlOrder.phanBoKe.push({
        maViTri: maViTri,
        soLuongNhap: Math.round(defaultQty * 100) / 100
    });
    renderCurrentView();
}

function removeShelfAllocation(maViTri) {
    var nlOrder = wmsData.materialInboundOrders[selectedIndex];
    if (!nlOrder || isOrderCompleted(nlOrder)) return;
    nlOrder.phanBoKe = nlOrder.phanBoKe.filter(function(a) { return a.maViTri !== maViTri; });
    renderCurrentView();
}

function clearShelfAllocations() {
    var nlOrder = wmsData.materialInboundOrders[selectedIndex];
    if (!nlOrder || isOrderCompleted(nlOrder)) return;
    nlOrder.phanBoKe = [];
    renderCurrentView();
}

function updateShelfAllocationQty(maViTri, val, inputEl) {
    var nlOrder = wmsData.materialInboundOrders[selectedIndex];
    if (!nlOrder) return;
    var item = nlOrder.phanBoKe.find(function(a) { return a.maViTri === maViTri; });
    if (!item) return;
    var num = Number(val);
    if (isNaN(num) || num < 0) num = 0;

    var shelf = defaultShelves.find(function(s) { return s.maViTri === maViTri; });
    var effFree = getEffectiveShelfFree(shelf, nlOrder);
    if (shelf && shelf.sucChuaToiDa > 0 && num > effFree) {
        num = effFree;
        if (inputEl) inputEl.value = num;
        showToast('Kệ ' + maViTri + ' chỉ còn trống tối đa ' + Number(effFree).toLocaleString('vi-VN') + ' ' + (nlOrder.donViTinh || '') + '!', 'error');
    }

    item.soLuongNhap = num;
    updateAllocationSummaryDOM();
}

function autoAllocateAllLots() {
    var nlOrder = wmsData.materialInboundOrders[selectedIndex];
    if (!nlOrder || isOrderCompleted(nlOrder)) return;
    var lots = getSiblingLotsInBatch(nlOrder);
    if (lots.length === 0) lots = [nlOrder];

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
    var nlOrder = wmsData.materialInboundOrders[selectedIndex];
    if (!nlOrder || isOrderCompleted(nlOrder)) return;

    if (!hasValidActualQty(nlOrder)) {
        showToast('Vui lòng nhập SL thực nhập đạt chuẩn lớn hơn 0 trước khi tự động chia kệ!', 'error');
        document.getElementById('inputSoLuongThucNhan')?.focus();
        return;
    }

    var slThuc = Number(nlOrder.soLuongThucNhan);
    var usableShelves = getTargetShelvesForOrder(nlOrder).filter(function(s) {
        return isShelfUsable(s) && getEffectiveShelfFree(s, nlOrder) > 0;
    });
    if (usableShelves.length === 0) {
        showToast('Kho tiếp nhận hiện không còn vị trí kệ nào khả dụng!', 'error');
        return;
    }

    var remaining = slThuc;
    var result = [];
    for (var i = 0; i < usableShelves.length && remaining > 0.001; i++) {
        var s = usableShelves[i];
        var take = Math.min(remaining, getEffectiveShelfFree(s, nlOrder));
        if (take > 0) {
            result.push({ maViTri: s.maViTri, soLuongNhap: Math.round(take * 100) / 100 });
            remaining = Math.round((remaining - take) * 100) / 100;
        }
    }

    nlOrder.phanBoKe = result;
    renderCurrentView();

    if (remaining > 0.001) {
        showToast('Đã phân bổ tối đa sức chứa kho hiện tại. Còn dư ' + remaining.toLocaleString('vi-VN') + ' ' + nlOrder.donViTinh + ' — cần Quản lý kho tách lệnh sang kho khác!', 'error');
    } else {
        showToast('Đã tự động chia ' + slThuc.toLocaleString('vi-VN') + ' ' + nlOrder.donViTinh + ' lên ' + result.length + ' vị trí kệ!', 'success');
    }
}

async function saveMaterialInbound() {
    var nlOrder = wmsData.materialInboundOrders[selectedIndex];
    if (!nlOrder || isOrderCompleted(nlOrder)) return;

    var rawSlCurrent = document.getElementById('inputSoLuongThucNhan')?.value;
    if (rawSlCurrent !== undefined) {
        nlOrder.soLuongThucNhan = String(rawSlCurrent).trim() === '' ? '' : Math.round(Number(rawSlCurrent) * 100) / 100;
    }
    var slHongEl = document.getElementById('inputSlHongCachLy');
    if (slHongEl) nlOrder.slHongCachLy = Math.round((Number(slHongEl.value) || 0) * 100) / 100;
    var lyDoEl = document.getElementById('inputLyDoChenhLech');
    if (lyDoEl) nlOrder.lyDoChenhLech = lyDoEl.value || '';
    var ghiChuEl = document.getElementById('inputGhiChu');
    if (ghiChuEl) nlOrder.ghiChu = ghiChuEl.value || '';

    var lotsToSave = getSiblingLotsInBatch(nlOrder);
    if (lotsToSave.length === 0) lotsToSave = [nlOrder];

    var shelfRunningUse = {};
    var batchPayload = [];
    for (var li = 0; li < lotsToSave.length; li++) {
        var lot = lotsToSave[li];
        var lotGlobalIdx = wmsData.materialInboundOrders.indexOf(lot);
        var slVal = lot.soLuongThucNhan;
        if (slVal === '' || slVal === null || slVal === undefined || isNaN(Number(slVal))) {
            if (lotGlobalIdx !== selectedIndex) { selectedIndex = lotGlobalIdx; renderCurrentView(); }
            showToast('Lô ' + lot.maLo + ': Vui lòng nhập số lượng thực nhận đạt chuẩn!', 'error');
            setTimeout(function() { document.getElementById('inputSoLuongThucNhan')?.focus(); }, 20);
            return;
        }
        var slThuc = Math.round(Number(slVal) * 100) / 100;
        var slHong = Math.round((Number(lot.slHongCachLy) || 0) * 100) / 100;
        if (slThuc < 0 || slHong < 0 || (slThuc === 0 && slHong === 0)) {
            if (lotGlobalIdx !== selectedIndex) { selectedIndex = lotGlobalIdx; renderCurrentView(); }
            showToast('Lô ' + lot.maLo + ': Tổng số lượng tiếp nhận thực tế phải lớn hơn 0!', 'error');
            return;
        }
        if (lot.soLuongPhanBo !== null && (slThuc + slHong) > lot.soLuongPhanBo + 0.001) {
            if (lotGlobalIdx !== selectedIndex) { selectedIndex = lotGlobalIdx; renderCurrentView(); }
            showToast('Lô ' + lot.maLo + ': Tổng thực nhập đạt + hàng hỏng vượt quá số lượng điều phối (' + lot.soLuongPhanBo.toLocaleString('vi-VN') + ')!', 'error');
            return;
        }
        var lyDoCL = String(lot.lyDoChenhLech || '').trim();
        if (lot.soLuongPhanBo !== null && slThuc < lot.soLuongPhanBo && !lyDoCL) {
            if (lotGlobalIdx !== selectedIndex) { selectedIndex = lotGlobalIdx; renderCurrentView(); }
            showToast('Lô ' + lot.maLo + ': Vui lòng nhập lý do chênh lệch hao hụt / hàng hỏng!', 'error');
            setTimeout(function() { document.getElementById('inputLyDoChenhLech')?.focus(); }, 20);
            return;
        }
        if (slThuc > 0 && (!lot.phanBoKe || lot.phanBoKe.length === 0)) {
            if (lotGlobalIdx !== selectedIndex) { selectedIndex = lotGlobalIdx; renderCurrentView(); }
            showToast('Lô ' + lot.maLo + ': Vui lòng chọn vị trí kệ (hoặc bấm "Tự động chia kệ")!', 'error');
            return;
        }

        var tongKe = 0;
        for (var i = 0; i < (lot.phanBoKe || []).length; i++) {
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
            showToast('Lô ' + lot.maLo + ': Tổng phân bổ kệ (' + tongKe.toLocaleString('vi-VN') + ') phải khớp SL thực nhập đạt chuẩn (' + slThuc.toLocaleString('vi-VN') + ')!', 'error');
            return;
        }

        batchPayload.push({
            maChiTietLenh: lot.maChiTietLenh || '',
            slThucNhap: slThuc,
            slHongCachLy: slHong,
            lyDoChenhLech: lyDoCL,
            ghiChu: String(lot.ghiChu || '').trim(),
            phanBoKe: lot.phanBoKe || []
        });
    }

    var btn = document.getElementById('btnSaveMaterialInbound');
    var originalText = btn ? btn.innerHTML : '';
    var confirmMsg = lotsToSave.length > 1
        ? 'Bạn có chắc chắn muốn lưu đồng loạt ' + lotsToSave.length + ' phiếu nhập kho cho lệnh ' + nlOrder.maLenhDP + ' không? Tồn kho và vị trí lưu trữ sẽ được cập nhật ngay lập tức.'
        : 'Bạn có chắc chắn muốn lưu phiếu nhập kho cho lệnh ' + nlOrder.maLenhDP + ' không? Tồn kho và vị trí lưu trữ sẽ được cập nhật ngay lập tức.';
    var okConfirm = await wmsConfirm(confirmMsg, 'Xác nhận lưu phiếu nhập nguyên liệu', { okText: 'Xác nhận lưu phiếu', variant: 'emerald' });
    if (!okConfirm) return;

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-circle-notch fa-spin"></i><span>Đang lưu vào CSDL...</span>';
    }

    try {
        var formData = new FormData();
        formData.append('action', 'save');
        formData.append('csrf_token', window.csrfToken || '');
        formData.append('maLenhDieuPhoi', nlOrder.maLenhDP);
        formData.append('batchItems', JSON.stringify(batchPayload));

        var response = await fetch('index.php?page=vPhieuNhapNL&action=save', {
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
                    var matched = lotsToSave.find(function(l) { return (l.maChiTietLenh && l.maChiTietLenh === rItem.maChiTietLenh) || l.maLo === rItem.maLoNL; });
                    if (matched) {
                        matched.trangThai = 'Đã nhập kho';
                        if (rItem.maPNK) matched.maPhieuNhap = rItem.maPNK;
                        if (Array.isArray(rItem.chiTietKe)) matched.phanBoKe = rItem.chiTietKe;
                    }
                });
            } else {
                nlOrder.trangThai = 'Đã nhập kho';
                if (res.maPNK) nlOrder.maPhieuNhap = res.maPNK;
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

            showToast(res.message || 'Lập phiếu nhập kho nguyên liệu thành công!', 'success');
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

document.addEventListener('DOMContentLoaded', renderCurrentView);
if (document.readyState === 'complete' || document.readyState === 'interactive') {
    renderCurrentView();
}
</script>