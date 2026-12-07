<?php
/**
 * =========================================================================
 * VIEW: vPhieuYeuCauNhapXuat.php
 * Chức năng: Tiếp nhận & Quản lý Phiếu Yêu Cầu Nhập / Xuất Kho (UC 1.1)
 * Vai trò: Quản lý kho (VT02 / QuanLyKho)
 * Kiến trúc: BiscuitWMS MVC - Enterprise Minimalist UI
 * =========================================================================
 */
$csrfToken = class_exists('CsrfHelper') ? CsrfHelper::getToken() : '';
$rawInitialTab = $_GET['tab'] ?? 'nhap';
$initialTab = in_array($rawInitialTab, ['nhap', 'xuat', 'bosung'], true) ? $rawInitialTab : 'nhap';
$initNhap = isset($dsPhieuNhap) && is_array($dsPhieuNhap) ? $dsPhieuNhap : null;
$initXuat = isset($dsPhieuXuat) && is_array($dsPhieuXuat) ? $dsPhieuXuat : null;
$initBoSung = isset($dsXuatBoSung) && is_array($dsXuatBoSung) ? $dsXuatBoSung : null;
?>

<style>
  .wms-tabular { font-variant-numeric: tabular-nums; }
</style>

<div class="max-w-7xl mx-auto space-y-5 pb-6 text-slate-800">

    <!-- 1. HEADER + CỤM TAB PILL GÓC PHẢI + NÚT IMPORT -->
    <div class="flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
      <div class="min-w-0">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
          <span>Tiếp nhận yêu cầu</span>
          <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
          <span class="font-semibold text-slate-800">Tiếp nhận &amp; QL phiếu yêu cầu</span>
        </nav>
        <h1 class="text-2xl font-bold text-slate-900 mt-1">
          Tiếp nhận &amp; Quản lý Phiếu Yêu Cầu Nhập / Xuất Kho
        </h1>
        <p class="text-sm text-slate-500 mt-1">
          Tiếp nhận, rà soát và phê duyệt yêu cầu nhập xuất kho.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2.5 shrink-0">
        <!-- Nút mở Modal Import Excel -->
        <button type="button" onclick="openImportModal()"
          class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold shadow-sm flex items-center gap-2 transition-colors whitespace-nowrap cursor-pointer">
          <i class="fa-solid fa-file-excel text-white"></i>
          <span id="btnImportLabel">Import Excel Nhập kho</span>
        </button>
      </div>
    </div>

    <!-- 2. 4 THẺ KPI MỎNG GỌN (SLIM ACTIONABLE CARDS - CLICK ĐỂ LỌC NHANH) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5">
      <button type="button" onclick="filterByKpi('ALL')" id="kpiCardAll"
        class="text-left bg-white rounded-xl border border-slate-200 px-4 py-3 hover:border-slate-300 transition-all ring-2 ring-slate-900/5">
        <div class="flex items-center justify-between">
          <span id="kpiLabelAll" class="text-xs font-medium text-slate-500">Tổng phiếu nhập</span>
          <i class="fa-solid fa-layer-group text-slate-400 text-xs"></i>
        </div>
        <div id="kpiValAll" class="text-2xl font-bold text-slate-900 mt-1 wms-tabular">0</div>
      </button>

      <button type="button" onclick="filterByKpi('PENDING_KPI')" id="kpiCardPending"
        class="text-left bg-white rounded-xl border border-slate-200 px-4 py-3 hover:border-amber-300 transition-all">
        <div class="flex items-center justify-between">
          <span class="text-xs font-medium text-slate-500 flex items-center gap-1.5">
            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
            <span id="kpiLabelPending">Chờ xác nhận</span>
          </span>
          <span id="kpiSubPending" class="text-[11px] text-amber-600 font-medium">Cần duyệt</span>
        </div>
        <div id="kpiValPending" class="text-2xl font-bold text-amber-600 mt-1 wms-tabular">0</div>
      </button>

      <button type="button" onclick="filterByKpi('NEXT_STEP')" id="kpiCardNext"
        class="text-left bg-white rounded-xl border border-slate-200 px-4 py-3 hover:border-blue-300 transition-all">
        <div class="flex items-center justify-between">
          <span class="text-xs font-medium text-slate-500 flex items-center gap-1.5">
            <span class="w-2 h-2 rounded-full bg-blue-600"></span>
            <span id="kpiLabelNext">Chờ kiểm định</span>
          </span>
          <span id="kpiSubNext" class="text-[11px] text-slate-500 font-medium pr-1">Đã chuyển QC</span>
        </div>
        <div id="kpiValNext" class="text-2xl font-bold text-blue-600 mt-1 wms-tabular">0</div>
      </button>

      <button type="button" onclick="filterByKpi('CANCEL_KPI')" id="kpiCardCancel"
        class="text-left bg-white rounded-xl border border-slate-200 px-4 py-3 hover:border-rose-300 transition-all">
        <div class="flex items-center justify-between">
          <span class="text-xs font-medium text-slate-500 flex items-center gap-1.5">
            <span class="w-2 h-2 rounded-full bg-slate-400"></span>
            <span id="kpiLabelCancel">Đã hủy</span>
          </span>
          <i class="fa-solid fa-ban text-slate-300 text-xs"></i>
        </div>
        <div id="kpiValCancel" class="text-2xl font-bold text-slate-600 mt-1 wms-tabular">0</div>
      </button>
    </div>

    <!-- 3. KHUNG BẢNG DỮ LIỆU CHÍNH (ĐỒNG BỘ STYLE UC 3.x) -->
    <div class="bg-white rounded-xl border border-slate-200/90 shadow-sm overflow-hidden">

      <!-- Hàng 1: Thanh 2 Tab chuẩn gạch chân cam -->
      <div class="px-6 pt-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-slate-50/40">
        <div class="flex items-center gap-1 -mb-px" role="tablist">
          <button type="button" id="tabBtnNhap" onclick="switchMainTab('nhap')" role="tab" aria-selected="true"
            class="px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-amber-600 text-amber-700 flex items-center gap-2 transition cursor-pointer focus:outline-none">
            <i class="fa-solid fa-download text-sm"></i>
            <span>Phiếu yêu cầu Nhập</span>
            <span id="badgeTabNhap" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 tabular-nums wms-tabular">0</span>
          </button>
          <button type="button" id="tabBtnXuat" onclick="switchMainTab('xuat')" role="tab" aria-selected="false"
            class="px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-2 transition cursor-pointer focus:outline-none">
            <i class="fa-solid fa-upload text-sm"></i>
            <span>Phiếu yêu cầu Xuất</span>
            <span id="badgeTabXuat" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-200/80 text-slate-700 tabular-nums wms-tabular">0</span>
          </button>
          <button type="button" id="tabBtnBoSung" onclick="switchMainTab('bosung')" role="tab" aria-selected="false"
            class="px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-2 transition cursor-pointer focus:outline-none">
            <i class="fa-solid fa-file-circle-plus text-sm"></i>
            <span>Phiếu yêu cầu Xuất bổ sung</span>
            <span id="badgeTabBoSung" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-200/80 text-slate-700 tabular-nums wms-tabular">0</span>
          </button>
        </div>
        <span id="tableTitle" class="hidden">DANH SÁCH PHIẾU YÊU CẦU NHẬP KHO</span>
      </div>

      <!-- Hàng 2: Thanh lọc ngang (Nhóm hàng + Nhóm trạng thái + Dropdown trạng thái + Tìm kiếm) -->
      <div class="px-6 py-3 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3 bg-white">
        <div id="standardSegmentFilters" class="flex flex-wrap items-center gap-2.5">
          <!-- Segmented Control 1: Tất cả / Nguyên liệu / Thành phẩm -->
          <div class="inline-flex p-0.5 rounded-lg bg-slate-100 border border-slate-200/70">
            <button type="button" onclick="setGroupFilter('ALL')" id="segAll"
              class="px-3 py-1.5 rounded-md text-xs font-semibold transition-all bg-white text-slate-900 shadow-2xs cursor-pointer whitespace-nowrap">
              Tất cả (<span id="cntGroupAll" class="wms-tabular">0</span>)
            </button>
            <button type="button" onclick="setGroupFilter('NL')" id="segNL"
              class="px-3 py-1.5 rounded-md text-xs font-semibold text-slate-600 hover:text-slate-900 transition-all flex items-center gap-1.5 cursor-pointer whitespace-nowrap">
              <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
              Nguyên liệu (<span id="cntGroupNL" class="wms-tabular">0</span>)
            </button>
            <button type="button" onclick="setGroupFilter('TP')" id="segTP"
              class="px-3 py-1.5 rounded-md text-xs font-semibold text-slate-600 hover:text-slate-900 transition-all flex items-center gap-1.5 cursor-pointer whitespace-nowrap">
              <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
              Thành phẩm (<span id="cntGroupTP" class="wms-tabular">0</span>)
            </button>
          </div>

          <!-- Segmented Control 2: Tất cả / Cần xử lý / Tiến độ & Đóng phiếu -->
          <div class="inline-flex p-0.5 rounded-lg bg-slate-100/90 border border-slate-200/80">
            <button type="button" onclick="setStatusGroupFilter('ALL')" id="segStAll"
              class="px-3 py-1.5 rounded-md text-xs font-semibold transition-all bg-white text-slate-900 shadow-xs ring-1 ring-slate-900/5 cursor-pointer whitespace-nowrap">
              Tất cả
            </button>
            <button type="button" onclick="setStatusGroupFilter('PENDING')" id="segStPending"
              class="px-3 py-1.5 rounded-md text-xs font-medium text-slate-600 hover:text-slate-900 transition-all cursor-pointer whitespace-nowrap">
              Cần xử lý
            </button>
            <button type="button" onclick="setStatusGroupFilter('PROGRESS')" id="segStProgress"
              class="px-3 py-1.5 rounded-md text-xs font-medium text-slate-600 hover:text-slate-900 transition-all cursor-pointer whitespace-nowrap">
              Tiến độ &amp; Đóng phiếu
            </button>
          </div>
        </div>

        <div id="boSungReadOnlyHint" class="hidden inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-slate-100 border border-slate-200/80 text-xs text-slate-600">
          <i class="fa-solid fa-eye text-slate-400"></i>
          <span>Chỉ xem danh sách đã import (Ban giám đốc phê duyệt)</span>
        </div>

        <div class="flex items-center gap-2.5 w-full lg:w-auto">
          <select id="filterTrangThai" onchange="applyFilters()"
            class="w-[210px] shrink-0 px-3 py-2 text-xs font-medium text-left border border-slate-200 rounded-lg bg-white text-slate-700 focus:outline-none focus:border-amber-500 cursor-pointer">
            <option value="ALL">Tất cả trạng thái</option>
          </select>

          <div class="relative flex-1 lg:w-64">
            <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
            <input type="text" id="filterKeyword" oninput="applyFilters()"
              placeholder="Tìm mã phiếu, đối tác, chứng từ..."
              class="w-full pl-8 pr-3 py-2 text-xs border border-slate-200 rounded-lg bg-slate-50/70 focus:bg-white focus:outline-none focus:border-amber-500">
          </div>
        </div>
      </div>

      <!-- Bảng dữ liệu -->
      <div class="w-full">
        <table class="w-full text-left border-collapse table-fixed">
          <thead>
            <tr class="border-b border-slate-200 text-[11px] font-semibold uppercase tracking-wider text-slate-500 bg-slate-50/70">
              <th id="thColCode" class="py-3.5 pl-5 pr-2 w-[17%] whitespace-nowrap">Mã phiếu &amp; Ngày lập</th>
              <th id="thColPartner" class="py-3.5 px-3 w-[33%]">Đối tác / Đơn vị &amp; Phân loại</th>
              <th id="thColQty" class="py-3.5 pl-2 pr-4 w-[12%] text-right whitespace-nowrap">Số lượng</th>
              <th id="thColDate" class="py-3.5 px-3 w-[13%] text-center whitespace-nowrap">Ngày giao dự kiến</th>
              <th id="thColStock" class="py-3.5 px-3 w-[12%] whitespace-nowrap" style="display:none;">Đáp ứng tồn kho</th>
              <th id="thColStatus" class="py-3.5 px-3 w-[17%] whitespace-nowrap">Trạng thái</th>
              <th id="thColAction" class="py-3.5 pl-2 pr-6 w-[8%] text-center whitespace-nowrap">Thao tác</th>
            </tr>
          </thead>
          <tbody id="tableBody" class="divide-y divide-slate-100 text-sm">
            <tr>
              <td colspan="7" class="py-12 text-center text-slate-400 text-sm">
                <i class="fa-solid fa-spinner fa-spin mr-2"></i>Đang tải dữ liệu phiếu yêu cầu...
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Chân bảng / Phân trang đồng bộ UC 3.x -->
      <div class="px-6 py-3.5 bg-white border-t border-slate-100 flex flex-wrap items-center justify-between gap-3 rounded-b-xl">
        <div id="paginationInfo" class="text-xs text-slate-500">Đang tải danh sách phiếu...</div>
        <div class="flex items-center gap-1.5" id="paginationControls"></div>
      </div>
    </div>
</div>

<!-- ===================================================================== -->
<!-- MODAL 1: CHI TIẾT PHIẾU & DUYỆT CHUYỂN BƯỚC / HỦY PHIẾU               -->
<!-- ===================================================================== -->
<div id="detailModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-[1px] p-4">
  <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-4xl max-h-[90vh] flex flex-col overflow-hidden">
    <!-- Header Modal (3 tầng bên trái, Trạng thái + vạch dọc + nút đóng bên phải) -->
    <div class="px-6 py-5 border-b border-slate-200 flex items-start justify-between gap-4 bg-white">
      <div class="min-w-0">
        <div id="mdEyebrow" class="text-[11px] font-semibold uppercase tracking-wider text-slate-500"></div>
        <h3 id="mdTitle" class="text-xl font-bold tracking-tight text-slate-900 mt-0.5 wms-tabular"></h3>
        <p id="mdSubtitle" class="text-xs text-slate-500 mt-1"></p>
      </div>
      <div class="flex items-center gap-3 shrink-0 pt-0.5">
        <div id="mdStatusDot" class="pr-3.5 border-r border-slate-200"></div>
        <button type="button" onclick="closeDetailModal()"
          class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center transition-colors cursor-pointer"
          aria-label="Đóng">
          <i class="fa-solid fa-xmark"></i>
        </button>
      </div>
    </div>

    <!-- Body Modal -->
    <div class="p-6 overflow-y-auto space-y-5 flex-1 bg-white">
      <!-- Thông tin chung (nền trắng sạch, phân cách bằng đường kẻ ngang mảnh) -->
      <div id="mdMetaGrid" class="grid grid-cols-2 lg:grid-cols-4 gap-4 border-b border-slate-200 pb-5"></div>

      <!-- Lý do hủy (chỉ hiện khi phiếu ở trạng thái Đã hủy) -->
      <div id="mdCancelBanner" class="hidden rounded-lg bg-slate-50 border border-slate-200/80 px-3.5 py-2.5 text-xs text-slate-600 flex items-start gap-2"></div>

      <!-- Cảnh báo tồn kho (chỉ hiện ở tab Xuất kho - dạng chữ màu gọn, không khung nền/viền) -->
      <div id="mdStockBanner" class="hidden text-xs font-medium flex items-center gap-1.5"></div>

      <!-- Bảng chi tiết mặt hàng -->
      <div>
        <h4 class="text-sm font-semibold text-slate-900 mb-3">
          Chi tiết mặt hàng
        </h4>
        <div class="border border-slate-200 rounded-xl overflow-hidden">
          <table class="w-full text-left border-collapse">
            <thead>
              <tr class="bg-slate-50/80 border-b border-slate-200 text-[11px] text-slate-500 font-semibold uppercase tracking-wider">
                <th class="py-2.5 px-3.5 w-[100px]">Mã hàng</th>
                <th class="py-2.5 px-3.5">Tên nguyên liệu / thành phẩm</th>
                <th class="py-2.5 px-3.5" id="mdThExtra">Mã lô &amp; NSX / HSD</th>
                <th class="py-2.5 px-3.5 text-right w-[105px]">SL Yêu cầu</th>
                <th class="py-2.5 px-3.5 text-right w-[115px]" id="mdThAvail" style="display:none;">Tồn khả dụng</th>
                <th class="py-2.5 px-3.5 text-right w-[70px]">ĐVT</th>
              </tr>
            </thead>
            <tbody id="mdItemsBody" class="divide-y divide-slate-100 text-sm text-slate-800"></tbody>
          </table>
        </div>
      </div>

      <!-- Khung nhập lý do hủy (ẩn mặc định, bật khi bấm Hủy phiếu) -->
      <div id="cancelReasonBox" class="hidden rounded-xl border border-rose-200 bg-rose-50/60 p-4 space-y-2.5">
        <label class="block text-xs font-semibold text-rose-800">
          Lý do hủy phiếu yêu cầu <span class="text-rose-600">*</span>
        </label>
        <textarea id="cancelReasonInput" rows="2"
          placeholder="Nhập lý do hủy phiếu (VD: Sai số lượng chứng từ gốc, Nhà cung cấp báo hoãn giao, Thiếu tồn kho nghiêm trọng)..."
          class="w-full rounded-xl border border-rose-200 bg-white px-3 py-2 text-xs text-slate-800 focus:outline-none focus:border-rose-500"></textarea>
        <div class="flex justify-end gap-2">
          <button type="button" onclick="toggleCancelBox(false)"
            class="px-3 py-1.5 rounded-lg text-xs font-medium text-slate-600 hover:bg-white">
            Đóng lại
          </button>
          <button type="button" onclick="confirmCancelPhieu()"
            class="px-4 py-1.5 rounded-lg text-xs font-semibold bg-rose-600 hover:bg-rose-700 text-white shadow-sm">
            Xác nhận hủy phiếu
          </button>
        </div>
      </div>
    </div>

    <!-- Footer Modal: Nút hành động theo đúng trạng thái -->
    <div id="mdFooterBar" class="px-6 py-3.5 border-t border-slate-100 bg-slate-50/70 flex flex-wrap items-center justify-end gap-2.5">
      <div id="mdActionButtons" class="flex flex-wrap items-center gap-2.5"></div>
    </div>
  </div>
</div>

<!-- ===================================================================== -->
<!-- MODAL 2: IMPORT FILE EXCEL / CSV (NHẬP KHO & XUẤT KHO)                -->
<!-- ===================================================================== -->
<div id="importModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 backdrop-blur-[1px] p-4">
  <div class="bg-white rounded-2xl border border-slate-200 shadow-2xl w-full max-w-xl overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/60">
      <div>
        <h3 class="text-lg font-bold text-slate-900">Import Phiếu Yêu Cầu từ Excel</h3>
        <p class="text-xs text-slate-500 mt-0.5">Phiếu mới import sẽ lưu ở trạng thái <strong class="text-amber-600">Chờ xác nhận</strong> để Quản lý kho rà soát</p>
      </div>
      <button type="button" onclick="closeImportModal()"
        class="w-8 h-8 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100 flex items-center justify-center">
        <i class="fa-solid fa-xmark"></i>
      </button>
    </div>

    <form id="importForm" onsubmit="submitImportExcel(event)" class="p-6 space-y-4">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

      <!-- Chọn loại chứng từ Import -->
      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Loại chứng từ Import</label>
        <select id="importLoaiChungTu" name="loai_import" onchange="updateImportTemplateHint()"
          class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-xs font-medium text-slate-800 bg-white focus:outline-none focus:border-amber-500">
          <option value="NHAP_NL">1. Phiếu yêu cầu Nhập Nguyên liệu (Từ Nhà cung cấp)</option>
          <option value="NHAP_TP">2. Phiếu yêu cầu Nhập Thành phẩm (Từ Phân xưởng sản xuất)</option>
          <option value="XUAT_NL">3. Phiếu yêu cầu Xuất Nguyên liệu (Cấp cho Phân xưởng)</option>
          <option value="XUAT_TP">4. Phiếu yêu cầu Xuất Thành phẩm (Giao Siêu thị / Khách hàng)</option>
          <option value="XUAT_BS">5. Đề nghị Xuất bổ sung (Gửi Ban giám đốc phê duyệt)</option>
        </select>
      </div>

      <!-- Khung hiển thị lỗi chi tiết từng dòng khi file không hợp lệ -->
      <div id="importErrorBox" class="hidden rounded-xl border border-rose-200 bg-rose-50/70 px-3.5 py-2.5 text-xs text-rose-700 whitespace-pre-line max-h-44 overflow-y-auto"></div>

      <!-- Vùng chọn file -->
      <div>
        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Chọn tệp dữ liệu (.xlsx hoặc .csv)</label>
        <label class="flex flex-col items-center justify-center border-2 border-dashed border-slate-300 hover:border-amber-500 rounded-xl p-6 cursor-pointer bg-slate-50/40 transition-colors">
          <i class="fa-solid fa-cloud-arrow-up text-2xl text-slate-400 mb-2"></i>
          <span id="selectedFileName" class="text-xs font-medium text-slate-700">Nhấn để chọn file Excel (.xlsx) hoặc CSV (.csv)</span>
          <span class="text-[11px] text-slate-400 mt-1">Dung lượng tối đa 5MB • Hỗ trợ UTF-8</span>
          <input type="file" id="excelFileInput" name="excel_file" accept=".xlsx,.xls,.csv" required class="hidden"
            onchange="document.getElementById('selectedFileName').textContent = this.files[0] ? this.files[0].name : 'Nhấn để chọn file'">
        </label>
      </div>

      <div class="flex items-center justify-end gap-2.5 pt-2">
        <button type="button" onclick="closeImportModal()"
          class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-semibold text-slate-600 hover:bg-slate-50">
          Hủy bỏ
        </button>
        <button type="submit" id="btnSubmitImport"
          class="px-5 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-sm flex items-center gap-2">
          <i class="fa-solid fa-file-import"></i>
          <span>Tiếp nhận &amp; Lưu Chờ xác nhận</span>
        </button>
      </div>
    </form>
  </div>
</div>

<!-- TOAST THÔNG BÁO -->
<div id="wmsToast" class="fixed bottom-5 right-5 z-50 hidden items-center gap-2.5 px-4 py-3 rounded-xl shadow-lg border text-xs font-semibold bg-white"></div>

<script>
const CSRF_TOKEN = <?= json_encode($csrfToken) ?>;
const API_BASE = 'index.php?page=vPhieuYeuCauNhapXuat';

const state = {
  tab: <?= json_encode($initialTab) ?>,
  group: 'ALL',       // ALL | NL | TP
  statusGroup: 'ALL', // ALL | PENDING | PROGRESS
  status: 'ALL',
  keyword: '',
  page: 1,
  perPage: 10,
  data: {
    nhap: <?= json_encode($initNhap ?? []) ?>,
    xuat: <?= json_encode($initXuat ?? []) ?>,
    bosung: <?= json_encode($initBoSung ?? []) ?>
  },
  loaded: {
    nhap: <?= $initNhap !== null ? 'true' : 'false' ?>,
    xuat: <?= $initXuat !== null ? 'true' : 'false' ?>,
    bosung: <?= $initBoSung !== null ? 'true' : 'false' ?>
  },
  currentDetail: null
};

const STATUS_DOT_MAP = {
  'Chờ xác nhận':             { dot: 'bg-amber-500',   text: 'text-amber-700' },
  'Chờ duyệt':                { dot: 'bg-amber-500',   text: 'text-amber-700' },
  'Chờ kiểm định':            { dot: 'bg-amber-500',   text: 'text-amber-700' },
  'Chờ điều phối':            { dot: 'bg-amber-500',   text: 'text-amber-700' },
  'Đang điều phối':           { dot: 'bg-blue-600',    text: 'text-blue-700' },
  'Đã điều phối':             { dot: 'bg-blue-600',    text: 'text-blue-700' },
  'Đã kiểm định':             { dot: 'bg-emerald-600', text: 'text-emerald-700' },
  'Đã kiểm định - Đạt':       { dot: 'bg-emerald-600', text: 'text-emerald-700' },
  'Đã duyệt':                 { dot: 'bg-emerald-600', text: 'text-emerald-700' },
  'Hoàn tất':                 { dot: 'bg-emerald-600', text: 'text-emerald-700' },
  'Đã kiểm định - Không đạt': { dot: 'bg-emerald-600', text: 'text-emerald-700' },
  'Từ chối':                  { dot: 'bg-rose-500',    text: 'text-rose-600' },
  'Đã hủy':                   { dot: 'bg-slate-300',   text: 'text-slate-400 line-through' }
};

const STATUS_PRIORITY_MAP = {
  'Chờ xác nhận':             0,
  'Chờ duyệt':                0,
  'Chờ kiểm định':            1,
  'Chờ điều phối':            1,
  'Đã kiểm định':             1,
  'Đã kiểm định - Đạt':       1,
  'Đã kiểm định - Không đạt': 1,
  'Đang điều phối':           1,
  'Đã điều phối':             1,
  'Đã duyệt':                 1,
  'Hoàn tất':                 2,
  'Từ chối':                  2,
  'Đã hủy':                   2
};

function renderStatusDot(status) {
  const normalized = (status === 'Đã kiểm định - Đạt' || status === 'Đã kiểm định - Không đạt')
    ? 'Đã kiểm định'
    : status;
  const cfg = STATUS_DOT_MAP[normalized] || { dot: 'bg-slate-400', text: 'text-slate-600' };
  return `<span class="inline-flex items-center gap-2 text-xs font-medium ${cfg.text}">
    <span class="w-2 h-2 rounded-full ${cfg.dot} shrink-0"></span>
    <span>${escapeHtml(normalized || 'Không xác định')}</span>
  </span>`;
}

function formatQty(val) {
  const num = Number(val || 0);
  return Math.round(num).toLocaleString('vi-VN');
}

function formatDateVN(dateStr) {
  if (!dateStr) return '—';
  const parts = String(dateStr).split(' ')[0].split('-');
  return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : dateStr;
}

function escapeHtml(str) {
  return String(str ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function showToast(msg, type = 'success') {
  const el = document.getElementById('wmsToast');
  el.className = 'fixed bottom-5 right-5 z-50 flex items-center gap-2.5 px-4 py-3 rounded-xl shadow-lg border text-xs font-semibold bg-white ' +
    (type === 'error' ? 'border-rose-200 text-rose-700' : 'border-emerald-200 text-emerald-700');
  el.innerHTML = `<i class="fa-solid ${type === 'error' ? 'fa-circle-exclamation text-rose-500' : 'fa-circle-check text-emerald-500'}"></i><span>${escapeHtml(msg)}</span>`;
  el.classList.remove('hidden');
  clearTimeout(window._toastTimer);
  window._toastTimer = setTimeout(() => el.classList.add('hidden'), 3600);
}

function isNguyenLieuRow(row) {
  const loai = (row.loaiYeuCau || '').toLowerCase();
  const nhom = (row.nhomHang || '').toUpperCase();
  if (nhom === 'NL') return true;
  if (nhom === 'TP') return false;
  return loai.includes('ncc') || loai.includes('nguyên liệu') || loai.includes('bổ sung') || loai.includes('điều chỉnh');
}

async function fetchTabList(tab, force = false) {
  if (state.loaded[tab] && !force) {
    renderAll();
    return;
  }
  try {
    const res = await fetch(`${API_BASE}&action=getList&tab=${tab}`);
    const json = await res.json();
    if (!json.success) {
      showToast(json.message || 'Không thể tải danh sách phiếu', 'error');
      return;
    }
    state.data[tab] = json.data || [];
    state.loaded[tab] = true;
    renderAll();
  } catch (err) {
    showToast('Lỗi kết nối máy chủ khi tải dữ liệu', 'error');
  }
}

function switchMainTab(tab) {
  state.tab = tab;
  state.group = 'ALL';
  state.statusGroup = 'ALL';
  state.status = 'ALL';
  state.keyword = '';
  state.page = 1;
  document.getElementById('filterKeyword').value = '';

  const btnNhap = document.getElementById('tabBtnNhap');
  const btnXuat = document.getElementById('tabBtnXuat');
  const btnBoSung = document.getElementById('tabBtnBoSung');
  const badgeNhap = document.getElementById('badgeTabNhap');
  const badgeXuat = document.getElementById('badgeTabXuat');
  const badgeBoSung = document.getElementById('badgeTabBoSung');
  const stdFilters = document.getElementById('standardSegmentFilters');
  const boSungHint = document.getElementById('boSungReadOnlyHint');

  const activeTabCls = 'px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-amber-600 text-amber-700 flex items-center gap-2 transition cursor-pointer focus:outline-none';
  const inactiveTabCls = 'px-4 py-3 text-xs font-bold uppercase tracking-wide border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-2 transition cursor-pointer focus:outline-none';
  const activeBadgeCls = 'px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 tabular-nums wms-tabular';
  const inactiveBadgeCls = 'px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-200/80 text-slate-700 tabular-nums wms-tabular';

  [
    [btnNhap, badgeNhap, tab === 'nhap'],
    [btnXuat, badgeXuat, tab === 'xuat'],
    [btnBoSung, badgeBoSung, tab === 'bosung']
  ].forEach(([btn, badge, isAct]) => {
    if (!btn || !badge) return;
    btn.className = isAct ? activeTabCls : inactiveTabCls;
    btn.setAttribute('aria-selected', isAct ? 'true' : 'false');
    badge.className = isAct ? activeBadgeCls : inactiveBadgeCls;
  });

  if (tab === 'nhap') {
    if (stdFilters) stdFilters.classList.remove('hidden');
    if (boSungHint) boSungHint.classList.add('hidden');
    document.getElementById('btnImportLabel').textContent = 'Import Excel Nhập kho';
    document.getElementById('tableTitle').textContent = 'DANH SÁCH PHIẾU YÊU CẦU NHẬP KHO';
    document.getElementById('thColCode').textContent = 'Mã phiếu & Ngày lập';
    document.getElementById('thColPartner').textContent = 'Đối tác / Đơn vị & Phân loại';
    document.getElementById('thColQty').textContent = 'Số lượng';
    document.getElementById('thColDate').textContent = 'Ngày giao dự kiến';
    document.getElementById('thColStock').style.display = 'none';
    document.getElementById('thColAction').style.display = '';
    document.getElementById('thColCode').className = 'py-3.5 pl-5 pr-2 w-[17%] whitespace-nowrap';
    document.getElementById('thColPartner').className = 'py-3.5 px-3 w-[33%]';
    document.getElementById('thColQty').className = 'py-3.5 pl-2 pr-4 w-[12%] text-right whitespace-nowrap';
    document.getElementById('thColDate').className = 'py-3.5 px-3 w-[13%] text-center whitespace-nowrap';
    document.getElementById('thColStatus').className = 'py-3.5 px-3 w-[17%] whitespace-nowrap';
    document.getElementById('thColAction').className = 'py-3.5 pl-2 pr-6 w-[8%] text-center whitespace-nowrap';
    document.getElementById('filterKeyword').placeholder = 'Tìm mã phiếu, đối tác, chứng từ...';
  } else if (tab === 'xuat') {
    if (stdFilters) stdFilters.classList.remove('hidden');
    if (boSungHint) boSungHint.classList.add('hidden');
    document.getElementById('btnImportLabel').textContent = 'Import Excel Xuất kho';
    document.getElementById('tableTitle').textContent = 'DANH SÁCH PHIẾU YÊU CẦU XUẤT KHO';
    document.getElementById('thColCode').textContent = 'Mã phiếu & Ngày lập';
    document.getElementById('thColPartner').textContent = 'Đối tác / Đơn vị & Phân loại';
    document.getElementById('thColQty').textContent = 'Số lượng';
    document.getElementById('thColDate').textContent = 'Ngày yêu cầu';
    document.getElementById('thColStock').style.display = '';
    document.getElementById('thColAction').style.display = '';
    document.getElementById('thColCode').className = 'py-3.5 pl-5 pr-2 w-[16%] whitespace-nowrap';
    document.getElementById('thColPartner').className = 'py-3.5 px-3 w-[26%]';
    document.getElementById('thColQty').className = 'py-3.5 pl-2 pr-4 w-[11%] text-right whitespace-nowrap';
    document.getElementById('thColDate').className = 'py-3.5 px-3 w-[11%] text-center whitespace-nowrap';
    document.getElementById('thColStock').className = 'py-3.5 px-3 w-[12%] whitespace-nowrap';
    document.getElementById('thColStatus').className = 'py-3.5 px-3 w-[16%] whitespace-nowrap';
    document.getElementById('thColAction').className = 'py-3.5 pl-2 pr-6 w-[8%] text-center whitespace-nowrap';
    document.getElementById('filterKeyword').placeholder = 'Tìm mã phiếu, đối tác, chứng từ...';
  } else {
    // Tab Phiếu yêu cầu Xuất bổ sung (chỉ xem danh sách import, không cho thao tác)
    if (stdFilters) stdFilters.classList.add('hidden');
    if (boSungHint) boSungHint.classList.remove('hidden');
    document.getElementById('btnImportLabel').textContent = 'Import Excel Xuất bổ sung';
    document.getElementById('tableTitle').textContent = 'DANH SÁCH PHIẾU YÊU CẦU XUẤT BỔ SUNG';
    document.getElementById('thColCode').textContent = 'Mã yêu cầu & Ngày lập';
    document.getElementById('thColPartner').textContent = 'Phiếu xuất gốc & Lý do / Minh chứng';
    document.getElementById('thColQty').textContent = 'SL bổ sung';
    document.getElementById('thColDate').textContent = 'Người tiếp nhận';
    document.getElementById('thColStock').style.display = 'none';
    document.getElementById('thColAction').style.display = 'none';
    document.getElementById('thColCode').className = 'py-3.5 pl-5 pr-2 w-[18%] whitespace-nowrap';
    document.getElementById('thColPartner').className = 'py-3.5 px-3 w-[42%]';
    document.getElementById('thColQty').className = 'py-3.5 pl-2 pr-4 w-[11%] text-right whitespace-nowrap';
    document.getElementById('thColDate').className = 'py-3.5 px-3 w-[15%] text-center whitespace-nowrap';
    document.getElementById('thColStatus').className = 'py-3.5 px-3 w-[14%] whitespace-nowrap';
    document.getElementById('filterKeyword').placeholder = 'Tìm mã YC, mã PXK gốc, lý do, minh chứng...';
  }

  setGroupFilter('ALL');
  setStatusGroupFilter('ALL');
  fetchTabList(tab);
}

function getStatusGroupsForTab() {
  if (state.tab === 'nhap') {
    return {
      pending: ['Chờ xác nhận', 'Chờ kiểm định'],
      progress: ['Đã kiểm định - Đạt', 'Đã kiểm định - Không đạt', 'Đang điều phối', 'Đã điều phối', 'Hoàn tất', 'Đã hủy']
    };
  }
  if (state.tab === 'bosung') {
    return {
      pending: ['Chờ duyệt'],
      progress: ['Đã duyệt', 'Từ chối']
    };
  }
  return {
    pending: ['Chờ xác nhận', 'Chờ điều phối'],
    progress: ['Đã điều phối', 'Hoàn tất', 'Đã hủy']
  };
}

function setGroupFilter(grp) {
  state.group = grp;
  state.page = 1;
  const activeCls = 'px-3 py-1.5 rounded-md text-xs font-semibold transition-all bg-white text-slate-900 shadow-xs ring-1 ring-slate-900/5 cursor-pointer whitespace-nowrap flex items-center gap-1.5';
  const inactiveCls = 'px-3 py-1.5 rounded-md text-xs font-medium text-slate-600 hover:text-slate-900 transition-all cursor-pointer whitespace-nowrap flex items-center gap-1.5';
  document.getElementById('segAll').className = grp === 'ALL' ? activeCls : inactiveCls;
  document.getElementById('segNL').className = grp === 'NL' ? activeCls : inactiveCls;
  document.getElementById('segTP').className = grp === 'TP' ? activeCls : inactiveCls;
  renderTable();
}

function setStatusGroupFilter(stGrp) {
  state.statusGroup = stGrp;
  state.status = 'ALL';
  state.page = 1;
  const activeCls = 'px-3 py-1.5 rounded-md text-xs font-semibold transition-all bg-white text-slate-900 shadow-xs ring-1 ring-slate-900/5 cursor-pointer whitespace-nowrap';
  const inactiveCls = 'px-3 py-1.5 rounded-md text-xs font-medium text-slate-600 hover:text-slate-900 transition-all cursor-pointer whitespace-nowrap';
  document.getElementById('segStAll').className = stGrp === 'ALL' ? activeCls : inactiveCls;
  document.getElementById('segStPending').className = stGrp === 'PENDING' ? activeCls : inactiveCls;
  document.getElementById('segStProgress').className = stGrp === 'PROGRESS' ? activeCls : inactiveCls;
  populateStatusDropdown();
  renderTable();
}

function populateStatusDropdown() {
  const sel = document.getElementById('filterTrangThai');
  const groups = getStatusGroupsForTab();
  let list = [];

  if (state.statusGroup === 'PENDING') {
    list = groups.pending;
  } else if (state.statusGroup === 'PROGRESS') {
    list = groups.progress;
  } else {
    list = [...groups.pending, ...groups.progress];
  }

  sel.innerHTML = `<option value="ALL">Tất cả trạng thái</option>` +
    list.map(st => `<option value="${st}">${st}</option>`).join('');
  sel.value = state.status;
}

function filterByKpi(target) {
  setStatusGroupFilter('ALL');
  if (target === 'PENDING_KPI') {
    state.status = state.tab === 'bosung' ? 'Chờ duyệt' : 'Chờ xác nhận';
  } else if (target === 'NEXT_STEP') {
    state.status = state.tab === 'nhap' ? 'Chờ kiểm định' : (state.tab === 'xuat' ? 'Chờ điều phối' : 'Đã duyệt');
  } else if (target === 'CANCEL_KPI') {
    state.status = state.tab === 'bosung' ? 'Từ chối' : 'Đã hủy';
  } else {
    state.status = target;
  }
  document.getElementById('filterTrangThai').value = state.status;
  state.page = 1;
  renderTable();
}

function applyFilters() {
  state.status = document.getElementById('filterTrangThai').value;
  state.keyword = document.getElementById('filterKeyword').value.trim().toLowerCase();
  state.page = 1;
  renderTable();
}

function resetFilters() {
  state.group = 'ALL';
  state.statusGroup = 'ALL';
  state.status = 'ALL';
  state.keyword = '';
  state.page = 1;
  document.getElementById('filterKeyword').value = '';
  setGroupFilter('ALL');
  setStatusGroupFilter('ALL');
}

function renderAll() {
  const list = state.data[state.tab] || [];

  // Cập nhật badge trên tab pill
  document.getElementById('badgeTabNhap').textContent = (state.data.nhap || []).length;
  document.getElementById('badgeTabXuat').textContent = (state.data.xuat || []).length;
  const badgeBS = document.getElementById('badgeTabBoSung');
  if (badgeBS) badgeBS.textContent = (state.data.bosung || []).length;

  // Cập nhật 4 thẻ KPI
  if (state.tab === 'bosung') {
    document.getElementById('kpiLabelAll').textContent = 'Tổng YC xuất bổ sung';
    document.getElementById('kpiLabelPending').textContent = 'Chờ duyệt';
    document.getElementById('kpiSubPending').textContent = 'Chờ BGD duyệt';
    document.getElementById('kpiLabelNext').textContent = 'Đã duyệt';
    document.getElementById('kpiSubNext').textContent = 'BGD phê duyệt';
    document.getElementById('kpiLabelCancel').textContent = 'Từ chối';

    document.getElementById('kpiValAll').textContent = list.length;
    document.getElementById('kpiValPending').textContent = list.filter(r => r.trangThai === 'Chờ duyệt').length;
    document.getElementById('kpiValNext').textContent = list.filter(r => r.trangThai === 'Đã duyệt').length;
    document.getElementById('kpiValCancel').textContent = list.filter(r => r.trangThai === 'Từ chối').length;
  } else {
    const nextStatus = state.tab === 'nhap' ? 'Chờ kiểm định' : 'Chờ điều phối';
    document.getElementById('kpiLabelAll').textContent = state.tab === 'nhap' ? 'Tổng phiếu nhập' : 'Tổng phiếu xuất';
    document.getElementById('kpiLabelPending').textContent = 'Chờ xác nhận';
    document.getElementById('kpiSubPending').textContent = 'Cần duyệt';
    document.getElementById('kpiLabelNext').textContent = nextStatus;
    document.getElementById('kpiSubNext').textContent = state.tab === 'nhap' ? 'Đã chuyển QC' : 'Sẵn sàng FEFO';
    document.getElementById('kpiLabelCancel').textContent = 'Đã hủy';

    document.getElementById('kpiValAll').textContent = list.length;
    document.getElementById('kpiValPending').textContent = list.filter(r => r.trangThai === 'Chờ xác nhận').length;
    document.getElementById('kpiValNext').textContent = list.filter(r => r.trangThai === nextStatus).length;
    document.getElementById('kpiValCancel').textContent = list.filter(r => r.trangThai === 'Đã hủy').length;

    // Cập nhật số lượng theo nhóm hàng trên Segmented Control
    const cntNL = list.filter(isNguyenLieuRow).length;
    const cntTP = list.length - cntNL;
    document.getElementById('cntGroupAll').textContent = list.length;
    document.getElementById('cntGroupNL').textContent = cntNL;
    document.getElementById('cntGroupTP').textContent = cntTP;
  }

  renderTable();
}

function renderTable() {
  const raw = state.data[state.tab] || [];
  const groups = getStatusGroupsForTab();

  if (state.tab === 'bosung') {
    const filteredBS = raw.filter(row => {
      if (state.status !== 'ALL' && row.trangThai !== state.status) return false;
      if (state.keyword) {
        const hay = [
          row.maYeuCau, row.maPXKGoc, row.donViNhan,
          row.nguoiYeuCau, row.tenNguoiYeuCau, row.lyDoYeuCau, row.minhChung
        ].join(' ').toLowerCase();
        if (!hay.includes(state.keyword)) return false;
      }
      return true;
    }).sort((a, b) => {
      const pa = STATUS_PRIORITY_MAP[a.trangThai] ?? 1;
      const pb = STATUS_PRIORITY_MAP[b.trangThai] ?? 1;
      if (pa !== pb) return pa - pb;
      const da = String(a.ngayYeuCau || '');
      const db = String(b.ngayYeuCau || '');
      if (da !== db) return db.localeCompare(da);
      return String(b.maYeuCau || '').localeCompare(String(a.maYeuCau || ''));
    });

    const totalPages = Math.max(1, Math.ceil(filteredBS.length / state.perPage));
    if (state.page > totalPages) state.page = totalPages;
    const start = (state.page - 1) * state.perPage;
    const pageItems = filteredBS.slice(start, start + state.perPage);

    const tbody = document.getElementById('tableBody');
    if (pageItems.length === 0) {
      tbody.innerHTML = `<tr>
        <td colspan="5" class="py-12 text-center text-slate-400 text-xs">
          Chưa có phiếu yêu cầu xuất bổ sung nào được import phù hợp với điều kiện lọc hiện tại.
        </td>
      </tr>`;
    } else {
      tbody.innerHTML = pageItems.map(row => {
        const pxkGoc = row.maPXKGoc ? escapeHtml(row.maPXKGoc) : 'Không gắn PXK gốc';
        const donVi = row.donViNhan ? ` · ${escapeHtml(row.donViNhan)}` : '';
        const minhChung = row.minhChung
          ? `<div class="text-[11px] text-slate-400 mt-0.5 truncate" title="${escapeHtml(row.minhChung)}"><i class="fa-solid fa-paperclip text-[10px] mr-1"></i>${escapeHtml(row.minhChung)}</div>`
          : '';
        return `<tr class="hover:bg-slate-50/70 transition-colors">
          <td class="py-3.5 pl-5 pr-2 whitespace-nowrap align-top">
            <div class="font-semibold text-slate-900 wms-tabular truncate">${escapeHtml(row.maYeuCau)}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">Ngày YC: ${formatDateVN(row.ngayYeuCau)}</div>
          </td>
          <td class="py-3.5 px-3 align-top">
            <div class="text-xs font-semibold text-slate-700 truncate">${pxkGoc}<span class="font-normal text-slate-500">${donVi}</span></div>
            <div class="text-xs text-slate-600 mt-0.5 line-clamp-2" title="${escapeHtml(row.lyDoYeuCau || '')}">${escapeHtml(row.lyDoYeuCau || '—')}</div>
            ${minhChung}
          </td>
          <td class="py-3.5 pl-2 pr-4 text-right whitespace-nowrap align-top">
            <div class="font-semibold text-slate-900 wms-tabular">${formatQty(row.soLuongXuatBoSung)}</div>
          </td>
          <td class="py-3.5 px-3 text-center text-xs text-slate-700 whitespace-nowrap align-top">
            <div class="font-medium text-slate-800 truncate">${escapeHtml(row.tenNguoiYeuCau || row.nguoiYeuCau || '—')}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">${escapeHtml(row.nguoiYeuCau || '')}</div>
          </td>
          <td class="py-3.5 px-3 whitespace-nowrap align-top">
            ${renderStatusDot(row.trangThai)}
          </td>
        </tr>`;
      }).join('');
    }

    renderPagination(filteredBS.length, totalPages, start);
    return;
  }
  const filtered = raw.filter(row => {
    const isNL = isNguyenLieuRow(row);
    if (state.group === 'NL' && !isNL) return false;
    if (state.group === 'TP' && isNL) return false;
    if (state.statusGroup === 'PENDING' && !groups.pending.includes(row.trangThai)) return false;
    if (state.statusGroup === 'PROGRESS' && !groups.progress.includes(row.trangThai)) return false;
    if (state.status !== 'ALL' && row.trangThai !== state.status) return false;
    if (state.keyword) {
      const hay = [
        row.maPhieuYeuCau, row.tenDoiTac, row.tenNCC, row.xuongYeuCau,
        row.maChungTuGoc, row.maKeHoach, row.nguoiYeuCau
      ].join(' ').toLowerCase();
      if (!hay.includes(state.keyword)) return false;
    }
    return true;
  }).sort((a, b) => {
    const pa = STATUS_PRIORITY_MAP[a.trangThai] ?? 1;
    const pb = STATUS_PRIORITY_MAP[b.trangThai] ?? 1;
    if (pa !== pb) return pa - pb;
    const da = String(a.ngayYeuCau || '');
    const db = String(b.ngayYeuCau || '');
    if (da !== db) return db.localeCompare(da);
    return String(b.maPhieuYeuCau || '').localeCompare(String(a.maPhieuYeuCau || ''));
  });

  const totalPages = Math.max(1, Math.ceil(filtered.length / state.perPage));
  if (state.page > totalPages) state.page = totalPages;
  const start = (state.page - 1) * state.perPage;
  const pageItems = filtered.slice(start, start + state.perPage);

  const tbody = document.getElementById('tableBody');
  if (pageItems.length === 0) {
    tbody.innerHTML = `<tr>
      <td colspan="7" class="py-12 text-center text-slate-400 text-xs">
        Không tìm thấy phiếu yêu cầu nào phù hợp với điều kiện lọc hiện tại.
      </td>
    </tr>`;
  } else {
    tbody.innerHTML = pageItems.map(row => {
      const isNL = isNguyenLieuRow(row);
      const groupText = isNL ? 'Nguyên liệu' : 'Thành phẩm';
      const groupIcon = isNL ? 'fa-wheat-awn text-blue-500' : 'fa-box-open text-amber-500';

      const partner = state.tab === 'nhap'
        ? (row.tenNCC || (row.maKeHoach ? `Phân xưởng (${row.maKeHoach})` : 'Nguồn nhập nội bộ'))
        : (row.xuongYeuCau || 'Đơn vị nhận hàng');

      const refCode = row.maChungTuGoc || row.maKeHoach || row.nguoiYeuCau || '—';
      const dateVal = state.tab === 'nhap' ? (row.ngayGiaoDuKien || row.ngayYeuCau) : row.ngayYeuCau;

      let stockCell = '';
      if (state.tab === 'xuat') {
        const ttTon = row.tinhTrangTon || 'Đủ tồn';
        let stockHtml = '<span class="text-xs text-slate-400">—</span>';
        if (ttTon === 'Đủ tồn') {
          stockHtml = '<span class="inline-flex items-center gap-1.5 text-xs font-medium text-emerald-700"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Đủ tồn</span>';
        } else if (ttTon === 'Thiếu tồn') {
          stockHtml = '<span class="inline-flex items-center gap-1.5 text-xs font-medium text-rose-600"><span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>Thiếu tồn</span>';
        }
        stockCell = `<td class="py-3.5 px-4 whitespace-nowrap">${stockHtml}</td>`;
      }

      // Chuẩn nghiệp vụ cột Số lượng: tránh cộng gộp sai đơn vị (VD: Quả + Kg)
      const itemsArr = Array.isArray(row.dsChiTiet) ? row.dsChiTiet : [];
      const itemCount = Number(row.soDong ?? itemsArr.length ?? 0);
      const uniqueUnits = [...new Set(itemsArr.map(i => (i.donViTinh || '').trim()).filter(Boolean))];
      const singleUnit = uniqueUnits.length === 1 ? uniqueUnits[0] : '';
      let qtyMain = '';
      let qtySub = '';
      if (itemCount === 1) {
        qtyMain = `${formatQty(row.tongSoLuong)}${singleUnit ? ' ' + escapeHtml(singleUnit) : ''}`;
        qtySub = '1 mặt hàng';
      } else {
        qtyMain = `${itemCount} mặt hàng`;
        qtySub = `Tổng: ${formatQty(row.tongSoLuong)}${singleUnit ? ' ' + escapeHtml(singleUnit) : ''}`;
      }

      const isPending = row.trangThai === 'Chờ xác nhận';
      return `<tr onclick="openDetailModal('${escapeHtml(row.maPhieuYeuCau)}')"
        class="group hover:bg-amber-50/40 transition-colors cursor-pointer">
        <td class="py-3.5 pl-5 pr-2 whitespace-nowrap">
          <div class="font-semibold text-slate-900 wms-tabular truncate">${escapeHtml(row.maPhieuYeuCau)}</div>
          <div class="text-[11px] text-slate-400 mt-0.5">Lập: ${formatDateVN(row.ngayYeuCau)}</div>
        </td>
        <td class="py-3.5 px-3">
          <div class="font-medium text-slate-800 truncate">${escapeHtml(partner)}</div>
          <div class="text-[11px] text-slate-500 mt-0.5 flex items-center gap-1.5 min-w-0">
            <i class="fa-solid ${groupIcon} text-[10px] shrink-0"></i>
            <span class="font-medium text-slate-600 shrink-0">${groupText}</span>
            <span class="text-slate-300 shrink-0">·</span>
            <span class="truncate">${escapeHtml(refCode)}</span>
          </div>
        </td>
        <td class="py-3.5 pl-2 pr-5 text-right whitespace-nowrap">
          <div class="font-semibold text-slate-900 wms-tabular">${qtyMain}</div>
          <div class="text-[11px] text-slate-400 mt-0.5 wms-tabular">${qtySub}</div>
        </td>
        <td class="py-3.5 px-3 text-center text-xs text-slate-600 wms-tabular whitespace-nowrap">
          ${formatDateVN(dateVal)}
        </td>
        ${stockCell}
        <td class="py-3.5 px-3 whitespace-nowrap">
          ${renderStatusDot(row.trangThai)}
        </td>
        <td class="py-3.5 pl-2 pr-6 text-center whitespace-nowrap">
          <span title="${isPending ? 'Rà soát & Duyệt' : 'Xem chi tiết'}"
            class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-300 group-hover:text-amber-600 group-hover:bg-amber-50 transition-colors">
            <i class="fa-solid fa-chevron-right text-xs"></i>
          </span>
        </td>
      </tr>`;
    }).join('');
  }

  renderPagination(filtered.length, totalPages, start);
}

function renderPagination(totalItems, totalPages, startIdx = 0) {
  const fromNum = totalItems === 0 ? 0 : startIdx + 1;
  const toNum = Math.min(startIdx + state.perPage, totalItems);
  document.getElementById('paginationInfo').textContent =
    `Hiển thị ${fromNum}–${toNum} trên tổng số ${totalItems} phiếu`;

  const wrap = document.getElementById('paginationControls');
  let html = `
    <button type="button" onclick="goPage(${state.page - 1})" ${state.page === 1 ? 'disabled' : ''}
      class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium flex items-center gap-1 ${state.page === 1 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-600 hover:bg-slate-50 cursor-pointer'}">
      <i class="fa-solid fa-chevron-left text-[10px]"></i>
      <span>Trước</span>
    </button>
  `;

  for (let p = 1; p <= totalPages; p++) {
    if (totalPages > 7 && Math.abs(p - state.page) > 2 && p !== 1 && p !== totalPages) continue;
    const activeCls = p === state.page
      ? 'bg-amber-600 text-white border-amber-600 font-bold shadow-2xs'
      : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50 font-medium';
    html += `<button type="button" onclick="goPage(${p})"
      class="w-8 h-8 rounded-lg border text-xs transition cursor-pointer ${activeCls}">${p}</button>`;
  }

  html += `
    <button type="button" onclick="goPage(${state.page + 1})" ${state.page === totalPages ? 'disabled' : ''}
      class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs font-medium flex items-center gap-1 ${state.page === totalPages ? 'text-slate-300 cursor-not-allowed' : 'text-slate-600 hover:bg-slate-50 cursor-pointer'}">
      <span>Sau</span>
      <i class="fa-solid fa-chevron-right text-[10px]"></i>
    </button>
  `;
  wrap.innerHTML = html;
}

function goPage(p) {
  state.page = Math.max(1, p);
  renderTable();
}

// =========================================================================
// CHI TIẾT PHIẾU & DUYỆT / HỦY
// =========================================================================
async function openDetailModal(maPhieu) {
  const modal = document.getElementById('detailModal');
  modal.classList.remove('hidden');
  modal.classList.add('flex');
  toggleCancelBox(false);

  document.getElementById('mdEyebrow').textContent = state.tab === 'nhap' ? 'PHIẾU YÊU CẦU NHẬP KHO' : 'PHIẾU YÊU CẦU XUẤT KHO';
  document.getElementById('mdTitle').textContent = maPhieu;
  document.getElementById('mdSubtitle').textContent = 'Đang tải thông tin phiếu...';
  document.getElementById('mdStatusDot').innerHTML = '';
  document.getElementById('mdCancelBanner')?.classList.add('hidden');
  document.getElementById('mdItemsBody').innerHTML =
    '<tr><td colspan="6" class="py-8 text-center text-slate-400 text-sm"><i class="fa-solid fa-spinner fa-spin mr-1.5"></i>Đang tải chi tiết...</td></tr>';

  try {
    const res = await fetch(`${API_BASE}&action=getDetail&tab=${state.tab}&maPhieu=${encodeURIComponent(maPhieu)}`);
    const json = await res.json();
    if (!json.success) {
      showToast(json.message || 'Không lấy được chi tiết phiếu', 'error');
      closeDetailModal();
      return;
    }

    const header = json.header || {};
    const items = json.items || [];
    state.currentDetail = { header, items };

    document.getElementById('mdEyebrow').textContent = header.loaiYeuCau || (state.tab === 'nhap' ? 'YÊU CẦU NHẬP KHO' : 'YÊU CẦU XUẤT KHO');
    document.getElementById('mdTitle').textContent = header.maPhieuYeuCau || maPhieu;
    document.getElementById('mdStatusDot').innerHTML = renderStatusDot(header.trangThai);
    document.getElementById('mdSubtitle').textContent =
      `Người yêu cầu: ${header.nguoiYeuCau || '—'} · Ngày lập: ${formatDateVN(header.ngayYeuCau)}`;

    const isNhap = state.tab === 'nhap';
    const totalQty = items.reduce((s, i) => s + Number(i.soLuongYeuCau || 0), 0) || Number(header.tongSoLuong || 0);
    const uniqueUnits = [...new Set(items.map(i => (i.donViTinh || '').trim()).filter(Boolean))];
    const unitLabel = uniqueUnits.length === 1 ? uniqueUnits[0] : 'ĐV';

    document.getElementById('mdMetaGrid').innerHTML = `
      <div>
        <div class="text-[11px] font-medium uppercase tracking-wider text-slate-500">${isNhap ? 'Đối tác / Nguồn' : 'Đơn vị nhận'}</div>
        <div class="text-sm font-semibold text-slate-900 mt-1">${escapeHtml(isNhap ? (header.tenNCC || header.nguonHienThi || header.maKeHoach || '—') : (header.xuongYeuCau || '—'))}</div>
      </div>
      <div>
        <div class="text-[11px] font-medium uppercase tracking-wider text-slate-500">${isNhap ? 'Chứng từ gốc / PO' : 'Kế hoạch sản xuất'}</div>
        <div class="text-sm font-semibold text-slate-900 mt-1">${escapeHtml(header.maChungTuGoc || header.maKeHoach || '—')}</div>
      </div>
      <div>
        <div class="text-[11px] font-medium uppercase tracking-wider text-slate-500">${isNhap ? 'Ngày giao dự kiến' : 'Ngày yêu cầu'}</div>
        <div class="text-sm font-semibold text-slate-900 mt-1 wms-tabular">${formatDateVN(isNhap ? (header.ngayGiaoDuKien || header.ngayYeuCau) : header.ngayYeuCau)}</div>
      </div>
      <div>
        <div class="text-[11px] font-medium uppercase tracking-wider text-slate-500">Số mặt hàng</div>
        <div class="text-sm font-semibold text-slate-900 mt-1 wms-tabular">${items.length} mặt hàng · ${formatQty(totalQty)} ${escapeHtml(unitLabel)}</div>
      </div>
    `;

    // Banner Lý do hủy (nếu phiếu Đã hủy)
    const cancelBanner = document.getElementById('mdCancelBanner');
    if (cancelBanner) {
      if (header.trangThai === 'Đã hủy') {
        let cancelReason = '';
        const lyDoStr = String(header.lyDoHuy || header.lyDoXuat || '');
        const m = lyDoStr.match(/\[Đã hủy:\s*(.+?)\]$/);
        if (m) {
          cancelReason = m[1];
        } else if (header.lyDoHuy) {
          cancelReason = header.lyDoHuy;
        }
        cancelBanner.innerHTML = `<i class="fa-solid fa-circle-info text-slate-400 mt-0.5"></i><span><strong>Phiếu đã hủy</strong>${cancelReason ? ': ' + escapeHtml(cancelReason) : ' — chứng từ không còn hiệu lực xử lý.'}</span>`;
        cancelBanner.classList.remove('hidden');
      } else {
        cancelBanner.classList.add('hidden');
      }
    }

    // Banner & Cột tồn khả dụng cho Xuất kho
    const banner = document.getElementById('mdStockBanner');
    const thExtra = document.getElementById('mdThExtra');
    const thAvail = document.getElementById('mdThAvail');

    if (isNhap) {
      banner.classList.add('hidden');
      thExtra.textContent = 'Mã lô & NSX / HSD';
      thAvail.style.display = 'none';
    } else {
      thExtra.textContent = 'Ghi chú / Lý do xuất';
      thAvail.style.display = '';
      const hasShortage = items.some(it => Number(it.tonKhaDung ?? 0) < Number(it.soLuongYeuCau || 0));
      banner.classList.remove('hidden');
      if (hasShortage) {
        banner.className = 'text-xs font-medium text-rose-600 flex items-center gap-1.5';
        banner.innerHTML = `<i class="fa-solid fa-triangle-exclamation text-rose-600"></i><span><strong>Thiếu tồn kho khả dụng:</strong> Một số mặt hàng vượt quá lượng tồn đạt chuẩn hiện có trong kho.</span>`;
      } else {
        banner.className = 'text-xs font-medium text-emerald-700 flex items-center gap-1.5';
        banner.innerHTML = `<i class="fa-solid fa-circle-check text-emerald-600"></i><span><strong>Đủ tồn kho khả dụng:</strong> Toàn bộ mặt hàng đều đáp ứng đủ số lượng để chuyển điều phối FEFO.</span>`;
      }
    }

    document.getElementById('mdItemsBody').innerHTML = items.length === 0
      ? '<tr><td colspan="6" class="py-6 text-center text-slate-400 text-sm">Phiếu chưa có dòng chi tiết mặt hàng.</td></tr>'
      : items.map(it => {
          const code = it.maNL || it.maTP || '—';
          const name = it.tenNL || it.tenTP || '—';
          const quyCachHtml = it.quyCachDongGoi
            ? `<div class="text-xs text-slate-500 mt-0.5">${escapeHtml(it.quyCachDongGoi)}</div>`
            : '';

          let extraHtml = '';
          if (isNhap) {
            const loCode = escapeHtml(it.maLo || '—');
            const nsxTxt = it.ngaySanXuat ? `NSX: ${formatDateVN(it.ngaySanXuat)}` : '';
            const hsdTxt = it.hanSuDung ? `HSD: ${formatDateVN(it.hanSuDung)}` : '';
            const datesTxt = [nsxTxt, hsdTxt].filter(Boolean).join(' · ');
            extraHtml = `<div class="font-medium text-slate-800 wms-tabular">${loCode}</div>` +
              (datesTxt ? `<div class="text-xs text-slate-500 mt-0.5 wms-tabular">${datesTxt}</div>` : '');
          } else {
            const lyDoClean = String(header.lyDoXuat || '').replace(/\s*\[Đã hủy:.*?\]$/, '').trim();
            extraHtml = `<div class="text-xs text-slate-500">${escapeHtml(lyDoClean || '—')}</div>`;
          }

          let availCol = '';
          if (!isNhap) {
            const avail = Number(it.tonKhaDung ?? 0);
            const req = Number(it.soLuongYeuCau || 0);
            const ok = avail >= req;
            availCol = `<td class="py-3 px-3.5 text-right font-semibold wms-tabular ${ok ? 'text-emerald-700' : 'text-rose-600'}">
              ${formatQty(avail)}
            </td>`;
          }

          return `<tr>
            <td class="py-3 px-3.5 font-semibold text-slate-800 wms-tabular align-top">${escapeHtml(code)}</td>
            <td class="py-3 px-3.5 align-top">
              <div class="font-medium text-slate-900">${escapeHtml(name)}</div>
              ${quyCachHtml}
            </td>
            <td class="py-3 px-3.5 align-top">${extraHtml}</td>
            <td class="py-3 px-3.5 text-right font-semibold text-slate-900 wms-tabular align-top">${formatQty(it.soLuongYeuCau)}</td>
            ${availCol}
            <td class="py-3 px-3.5 text-right text-slate-500 align-top">${escapeHtml(it.donViTinh || '')}</td>
          </tr>`;
        }).join('');

    renderModalActions(header);
  } catch (err) {
    showToast('Lỗi tải chi tiết phiếu yêu cầu', 'error');
    closeDetailModal();
  }
}

function renderModalActions(header) {
  const wrap = document.getElementById('mdActionButtons');
  const footerBar = document.getElementById('mdFooterBar');
  const st = header.trangThai;
  const isNL = isNguyenLieuRow(header);
  if (footerBar) footerBar.classList.remove('hidden');

  if (st === 'Chờ xác nhận') {
    const approveText = state.tab === 'nhap'
      ? 'Duyệt & Chuyển kiểm định QC'
      : 'Duyệt chuyển điều phối';
    wrap.innerHTML = `
      <button type="button" onclick="toggleCancelBox(true)"
        class="px-4 py-2 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold transition-colors cursor-pointer">
        <i class="fa-solid fa-ban mr-1.5"></i>Hủy phiếu
      </button>
      <button type="button" onclick="confirmApprovePhieu()"
        class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-sm transition-colors cursor-pointer">
        <i class="fa-solid fa-check mr-1.5"></i>${approveText}
      </button>
    `;
    return;
  }

  // Nút điều hướng nhanh sang phân hệ tiếp theo khi đã duyệt
  if (state.tab === 'xuat' && st === 'Chờ điều phối') {
    const targetPage = isNL ? 'vDieuPhoiXuatNL' : 'vDieuPhoiXuatTP';
    wrap.innerHTML = `<a href="index.php?page=${targetPage}"
      class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold inline-flex items-center gap-1.5">
      <span>Sang màn hình Điều phối xuất FEFO</span>
      <i class="fa-solid fa-arrow-right"></i>
    </a>`;
    return;
  }

  if (state.tab === 'nhap' && st === 'Đã kiểm định - Đạt') {
    const targetPage = isNL ? 'vDieuPhoiNhapNL' : 'vDieuPhoiNhapTP';
    wrap.innerHTML = `<a href="index.php?page=${targetPage}"
      class="px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold inline-flex items-center gap-1.5">
      <span>Sang màn hình Điều phối nhập kho</span>
      <i class="fa-solid fa-arrow-right"></i>
    </a>`;
    return;
  }

  wrap.innerHTML = '';
  if (footerBar) footerBar.classList.add('hidden');
}

function closeDetailModal() {
  const modal = document.getElementById('detailModal');
  modal.classList.add('hidden');
  modal.classList.remove('flex');
  state.currentDetail = null;
}

function toggleCancelBox(show) {
  const box = document.getElementById('cancelReasonBox');
  if (show) {
    box.classList.remove('hidden');
    document.getElementById('cancelReasonInput').focus();
  } else {
    box.classList.add('hidden');
    document.getElementById('cancelReasonInput').value = '';
  }
}

async function confirmApprovePhieu() {
  if (!state.currentDetail) return;
  const maPhieu = state.currentDetail.header.maPhieuYeuCau;

  try {
    const fd = new FormData();
    fd.append('csrf_token', CSRF_TOKEN);
    fd.append('tab', state.tab);
    fd.append('maPhieu', maPhieu);

    const res = await fetch(`${API_BASE}&action=duyetPhieu`, { method: 'POST', body: fd });
    const json = await res.json();
    if (!json.success) {
      showToast(json.message || 'Không thể duyệt phiếu', 'error');
      return;
    }

    showToast(json.message || 'Đã duyệt chuyển trạng thái phiếu thành công');
    closeDetailModal();
    await fetchTabList(state.tab, true);
  } catch (err) {
    showToast('Lỗi kết nối khi duyệt phiếu', 'error');
  }
}

async function confirmCancelPhieu() {
  if (!state.currentDetail) return;
  const lyDo = document.getElementById('cancelReasonInput').value.trim();
  if (!lyDo) {
    showToast('Vui lòng nhập lý do hủy phiếu trước khi xác nhận', 'error');
    document.getElementById('cancelReasonInput').focus();
    return;
  }

  const maPhieu = state.currentDetail.header.maPhieuYeuCau;
  try {
    const fd = new FormData();
    fd.append('csrf_token', CSRF_TOKEN);
    fd.append('tab', state.tab);
    fd.append('maPhieu', maPhieu);
    fd.append('lyDoHuy', lyDo);

    const res = await fetch(`${API_BASE}&action=huyPhieu`, { method: 'POST', body: fd });
    const json = await res.json();
    if (!json.success) {
      showToast(json.message || 'Không thể hủy phiếu', 'error');
      return;
    }

    showToast(json.message || 'Đã hủy phiếu yêu cầu');
    closeDetailModal();
    await fetchTabList(state.tab, true);
  } catch (err) {
    showToast('Lỗi kết nối khi hủy phiếu', 'error');
  }
}

// =========================================================================
// IMPORT EXCEL / CSV
// =========================================================================
const SAMPLE_TEMPLATES = {
  NHAP_NL: {
    cols: 'maNCC, maChungTuGoc, ngayGiaoDuKien, maNL, soLuongYeuCau, donViTinh, quyCachDongGoi, ngaySanXuat, hanSuDung',
    csv: "maNCC,maChungTuGoc,ngayGiaoDuKien,maNL,soLuongYeuCau,donViTinh,quyCachDongGoi,ngaySanXuat,hanSuDung\nNCC01,PO-NCC01-20261205,2026-12-05,NL001,1500,Kg,Bao PP 25kg,2026-11-28,2027-05-28\n"
  },
  NHAP_TP: {
    cols: 'maKeHoach, maChungTuGoc, ngayGiaoDuKien, maTP, soLuongYeuCau, donViTinh, quyCachDongGoi, ngaySanXuat, hanSuDung',
    csv: "maKeHoach,maChungTuGoc,ngayGiaoDuKien,maTP,soLuongYeuCau,donViTinh,quyCachDongGoi,ngaySanXuat,hanSuDung\nKHSX2026110105,SX-PX1-20261205,2026-12-05,TP001,800,Hộp,24 hộp/thùng,2026-12-01,2027-06-01\n"
  },
  XUAT_NL: {
    cols: 'maKeHoach, xuongYeuCau, lyDoXuat, maNL, soLuongYeuCau, donViTinh',
    csv: "maKeHoach,xuongYeuCau,lyDoXuat,maNL,soLuongYeuCau,donViTinh\nKHSX2026110105,Phân xưởng nướng bánh số 1,Cấp nguyên liệu ca sáng,NL001,600,Kg\n"
  },
  XUAT_TP: {
    cols: 'xuongYeuCau, lyDoXuat, maTP, soLuongYeuCau, donViTinh',
    csv: "xuongYeuCau,lyDoXuat,maTP,soLuongYeuCau,donViTinh\nHệ thống Siêu thị Co.opmart,Giao đơn hàng tuần 49,TP001,400,Hộp\n"
  }
};

function openImportModal() {
  const sel = document.getElementById('importLoaiChungTu');
  const defaultType = state.tab === 'nhap' ? 'NHAP_NL' : (state.tab === 'bosung' ? 'XUAT_BS' : 'XUAT_NL');
  document.getElementById('importForm').reset();
  sel.value = defaultType;
  updateImportTemplateHint();
  document.getElementById('selectedFileName').textContent = 'Nhấn để chọn file Excel (.xlsx) hoặc CSV (.csv)';
  const errBox = document.getElementById('importErrorBox');
  if (errBox) {
    errBox.classList.add('hidden');
    errBox.textContent = '';
  }
  const modal = document.getElementById('importModal');
  modal.classList.remove('hidden');
  modal.classList.add('flex');
}

function closeImportModal() {
  const modal = document.getElementById('importModal');
  modal.classList.add('hidden');
  modal.classList.remove('flex');
}

function updateImportTemplateHint() {
  const hintEl = document.getElementById('importColumnsHint');
  if (!hintEl) return;
  const type = document.getElementById('importLoaiChungTu').value;
  hintEl.textContent = SAMPLE_TEMPLATES[type].cols;
}

function downloadSampleCsv() {
  const type = document.getElementById('importLoaiChungTu').value;
  const blob = new Blob(['\uFEFF' + SAMPLE_TEMPLATES[type].csv], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `Mau_${type}.csv`;
  a.click();
  URL.revokeObjectURL(url);
}

async function submitImportExcel(e) {
  e.preventDefault();
  const fileInput = document.getElementById('excelFileInput');
  const errBox = document.getElementById('importErrorBox');
  if (errBox) {
    errBox.classList.add('hidden');
    errBox.textContent = '';
  }
  if (!fileInput || !fileInput.files || fileInput.files.length === 0) {
    showToast('Vui lòng chọn file Excel (.xlsx) hoặc CSV trước khi tiếp nhận', 'error');
    return;
  }

  const btn = document.getElementById('btnSubmitImport');
  btn.disabled = true;
  btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i><span>Đang xử lý...</span>';

  try {
    const fd = new FormData(document.getElementById('importForm'));
    const res = await fetch(`${API_BASE}&action=importExcel`, { method: 'POST', body: fd });
    const json = await res.json();
    if (!json.success) {
      const msg = json.message || 'Import file thất bại';
      if (errBox) {
        errBox.textContent = msg;
        errBox.classList.remove('hidden');
      }
      showToast(msg.split('\n')[0], 'error');
      return;
    }

    showToast(json.message || 'Import thành công! Phiếu đang ở trạng thái Chờ xác nhận.');
    const loaiVal = document.getElementById('importLoaiChungTu').value;
    const isImportXuat = loaiVal.startsWith('XUAT_');
    closeImportModal();
    if (loaiVal === 'XUAT_BS') {
      state.loaded.bosung = false;
      switchMainTab('bosung');
      return;
    }
    state.loaded.nhap = false;
    state.loaded.xuat = false;
    switchMainTab(isImportXuat ? 'xuat' : 'nhap');
  } catch (err) {
    showToast('Lỗi kết nối khi tải lên tệp Excel', 'error');
  } finally {
    btn.disabled = false;
    btn.innerHTML = '<i class="fa-solid fa-file-import"></i><span>Tiếp nhận &amp; Lưu Chờ xác nhận</span>';
  }
}

// Khởi chạy trang
document.addEventListener('DOMContentLoaded', () => {
  switchMainTab(state.tab);
  // Nạp ngầm các tab còn lại nếu chưa được truyền sẵn từ server
  ['nhap', 'xuat', 'bosung'].forEach(t => {
    if (t === state.tab || state.loaded[t]) return;
    fetch(`${API_BASE}&action=getList&tab=${t}`)
      .then(r => r.json())
      .then(j => {
        if (j.success) {
          state.data[t] = j.data || [];
          state.loaded[t] = true;
          document.getElementById('badgeTabNhap').textContent = (state.data.nhap || []).length;
          document.getElementById('badgeTabXuat').textContent = (state.data.xuat || []).length;
          const badgeBS = document.getElementById('badgeTabBoSung');
          if (badgeBS) badgeBS.textContent = (state.data.bosung || []).length;
        }
      })
      .catch(() => {});
  });
});
</script>