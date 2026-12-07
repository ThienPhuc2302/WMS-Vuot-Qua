<?php
/**
 * =========================================================================
 * VIEW: vVaiTro.php (Pure MVC - Module 2 / UC 2.5)
 * Chức năng: Quản lý vai trò và phân quyền
 * Biến đầu vào từ cVaiTro::index():
 * @var array  $dsVaiTro
 * @var array  $dsChucNang
 * @var array  $phanQuyenMap
 * @var array  $capabilityMap
 * @var string $nextMaVaiTro
 * @var string $initialMaVaiTro
 * =========================================================================
 */

$dsVaiTro        = isset($dsVaiTro) && is_array($dsVaiTro) ? $dsVaiTro : [];
$dsChucNang      = isset($dsChucNang) && is_array($dsChucNang) ? $dsChucNang : [];
$phanQuyenMap    = isset($phanQuyenMap) && is_array($phanQuyenMap) ? $phanQuyenMap : [];
$capabilityMap   = isset($capabilityMap) && is_array($capabilityMap) ? $capabilityMap : [];
$nextMaVaiTro    = isset($nextMaVaiTro) ? (string)$nextMaVaiTro : '';
$initialMaVaiTro = isset($initialMaVaiTro) ? (string)$initialMaVaiTro : '';
?>

<div id="vVaiTroWrapper" class="max-w-7xl mx-auto space-y-5 pb-10">

    <!-- ==================== 1. TIÊU ĐỀ TRANG & NÚT THÊM VAI TRÒ ==================== -->
    <div class="flex flex-wrap items-start sm:items-center justify-between gap-4">
        <div>
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-slate-500 mb-1.5">
                <span>Quản trị hệ thống</span>
                <i class="fa-solid fa-chevron-right text-[9px] text-slate-400"></i>
                <span class="font-semibold text-slate-800">Quản lý vai trò và phân quyền</span>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900 mt-1">Quản lý vai trò và phân quyền</h1>
            <p class="text-sm text-slate-500 mt-1">
                Thiết lập nhóm vai trò và cấu hình quyền thao tác chi tiết theo từng phân hệ nghiệp vụ
            </p>
        </div>

        <button type="button" id="btnOpenCreateRole"
            class="px-4 py-2.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold flex items-center gap-2 shadow-sm transition cursor-pointer">
            <i class="fa-solid fa-plus text-xs"></i>
            <span>Thêm vai trò mới</span>
        </button>
    </div>

    <!-- ==================== SPLIT-VIEW 2 CỘT: TRÁI (DANH SÁCH VAI TRÒ ~33%) — PHẢI (MA TRẬN QUYỀN ~67%) ==================== -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
        <!-- CỘT TRÁI (4 cột): DANH SÁCH VAI TRÒ GỌN NHẸ -->
        <section class="lg:col-span-4 bg-white rounded-xl border border-slate-200/90 shadow-sm overflow-hidden lg:sticky lg:top-4">
            <div class="px-4 py-3.5 border-b border-slate-100 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-user-shield text-amber-600 text-sm"></i>
                        <h2 class="text-xs font-bold text-slate-900 uppercase tracking-wide">
                            DANH SÁCH VAI TRÒ
                        </h2>
                        <span id="roleTotalBadge" class="text-xs font-semibold text-slate-400 tabular-nums"></span>
                    </div>
                </div>

                <div class="relative w-full">
                    <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                    <input type="text" id="searchRoleInput" placeholder="Tìm tên vai trò..."
                        class="w-full pl-8 pr-3 py-1.5 text-xs border border-slate-200 rounded-lg bg-slate-50/70 focus:bg-white focus:outline-none focus:border-amber-500">
                </div>
            </div>

            <!-- Tab lọc loại vai trò -->
            <div id="roleTypeTabs" class="px-4 border-b border-slate-200/80 flex flex-wrap items-center gap-4 bg-white"></div>

            <!-- Danh sách vai trò gọn nhẹ (không scroll lồng) -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <tbody id="roleTableBody" class="divide-y divide-slate-100 text-sm text-slate-800"></tbody>
                </table>
            </div>
        </section>

        <!-- CỘT PHẢI (8 cột): MA TRẬN PHÂN QUYỀN ACCORDION -->
        <div class="lg:col-span-8 space-y-4">
        <section class="bg-white rounded-xl border border-slate-200/90 shadow-sm overflow-hidden">
        <!-- Header Ma trận -->
        <div class="px-5 sm:px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2.5">
                <i class="fa-solid fa-table-cells text-amber-600 text-base"></i>
                <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wide">
                    MA TRẬN PHÂN QUYỀN — <span id="selectedRoleHeading" class="text-amber-700">--</span>
                </h2>
                <span id="unsavedIndicator"
                    class="hidden px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-700 text-[11px] font-semibold">
                    Chưa lưu thay đổi
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2 w-full lg:w-auto">
                <select id="filterModuleSelect" aria-label="Lọc theo phân hệ"
                    class="px-3 py-1.5 text-xs font-medium border border-slate-200 rounded-lg bg-white text-slate-700 focus:outline-none focus:border-amber-500">
                    <option value="ALL">Tất cả phân hệ</option>
                </select>

                <div class="relative flex-1 sm:w-52">
                    <i class="fa-solid fa-magnifying-glass absolute left-2.5 top-2 text-slate-400 text-[11px]"></i>
                    <input type="text" id="searchFuncInput" placeholder="Tìm tên chức năng..."
                        class="w-full pl-7 pr-3 py-1.5 text-xs border border-slate-200 rounded-lg bg-slate-50/70 focus:bg-white focus:outline-none focus:border-amber-500">
                </div>

                <button type="button" id="btnExpandAllModules"
                    class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 text-xs font-medium transition cursor-pointer">
                    Mở tất cả
                </button>
                <button type="button" id="btnCollapseAllModules"
                    class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 text-xs font-medium transition cursor-pointer">
                    Thu gọn tất cả
                </button>
            </div>
        </div>

        <!-- Ghi chú quy tắc -->
        <div class="px-5 sm:px-6 py-2.5 bg-slate-50/60 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
            <span>
                <i class="fa-solid fa-circle-info text-amber-600 mr-1"></i>
                Khi chọn quyền <strong>Thêm / Sửa / Xóa / Duyệt</strong>, hệ thống tự động bật quyền <strong>Xem</strong>. Ô gạch ngang (—) là thao tác không áp dụng cho chức năng đó.
            </span>
            <span id="matrixSummaryTop" class="font-semibold text-slate-700 tabular-nums"></span>
        </div>

        <!-- Header cột chung của Ma trận -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead class="bg-slate-50/80 text-slate-500 text-xs font-semibold border-b border-slate-200/80">
                    <tr>
                        <th class="py-3 px-5 min-w-[280px]">Phân hệ / Chức năng nghiệp vụ</th>
                        <th class="py-3 px-3 text-center w-24">
                            <label class="inline-flex flex-col items-center gap-1 cursor-pointer select-none">
                                <span>Xem</span>
                                <input type="checkbox" data-col="xem" class="pq-col-toggle w-3.5 h-3.5 rounded border-slate-300 accent-amber-600 cursor-pointer" title="Chọn/Bỏ chọn cả cột Xem hợp lệ">
                            </label>
                        </th>
                        <th class="py-3 px-3 text-center w-24">
                            <label class="inline-flex flex-col items-center gap-1 cursor-pointer select-none">
                                <span>Thêm</span>
                                <input type="checkbox" data-col="them" class="pq-col-toggle w-3.5 h-3.5 rounded border-slate-300 accent-amber-600 cursor-pointer" title="Chọn/Bỏ chọn cả cột Thêm hợp lệ">
                            </label>
                        </th>
                        <th class="py-3 px-3 text-center w-24">
                            <label class="inline-flex flex-col items-center gap-1 cursor-pointer select-none">
                                <span>Sửa</span>
                                <input type="checkbox" data-col="sua" class="pq-col-toggle w-3.5 h-3.5 rounded border-slate-300 accent-amber-600 cursor-pointer" title="Chọn/Bỏ chọn cả cột Sửa hợp lệ">
                            </label>
                        </th>
                        <th class="py-3 px-3 text-center w-24">
                            <label class="inline-flex flex-col items-center gap-1 cursor-pointer select-none">
                                <span>Xóa</span>
                                <input type="checkbox" data-col="xoa" class="pq-col-toggle w-3.5 h-3.5 rounded border-slate-300 accent-amber-600 cursor-pointer" title="Chọn/Bỏ chọn cả cột Xóa hợp lệ">
                            </label>
                        </th>
                        <th class="py-3 px-3 text-center w-24">
                            <label class="inline-flex flex-col items-center gap-1 cursor-pointer select-none">
                                <span>Duyệt</span>
                                <input type="checkbox" data-col="duyet" class="pq-col-toggle w-3.5 h-3.5 rounded border-slate-300 accent-amber-600 cursor-pointer" title="Chọn/Bỏ chọn cả cột Duyệt hợp lệ">
                            </label>
                        </th>
                    </tr>
                </thead>
                <tbody id="permissionMatrixBody" class="divide-y divide-slate-100 text-sm text-slate-800"></tbody>
            </table>
        </div>
    </section>

    <!-- ==================== 4. THANH LƯU NỔI STICKY KHI CÓ THAY ĐỔI ==================== -->
    <div id="stickySaveBar"
        class="hidden sticky bottom-3 z-30 bg-stone-900 text-white rounded-xl px-5 py-3.5 shadow-xl border border-amber-500/40 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3 min-w-0">
            <span class="w-2.5 h-2.5 rounded-full bg-amber-400 shrink-0 animate-pulse"></span>
            <div class="text-xs leading-snug">
                <span id="stickySaveText" class="font-semibold text-white">Có thay đổi phân quyền chưa lưu</span>
                <span id="matrixErrorInline" class="hidden ml-2 text-rose-300 font-medium">
                    <i class="fa-solid fa-circle-exclamation mr-1"></i>
                    <span id="matrixErrorInlineText"></span>
                </span>
            </div>
        </div>

        <div class="flex items-center gap-2.5 ml-auto shrink-0">
            <button type="button" id="btnResetMatrix"
                class="px-4 py-2 rounded-lg border border-stone-600 bg-stone-800 hover:bg-stone-700 text-stone-200 text-xs font-semibold transition cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed">
                Hủy thiết lập
            </button>
            <button type="button" id="btnSaveMatrix"
                class="px-5 py-2 rounded-lg bg-amber-600 hover:bg-amber-500 text-white text-xs font-semibold flex items-center gap-1.5 shadow-sm transition cursor-pointer disabled:bg-stone-700 disabled:cursor-not-allowed">
                <i class="fa-solid fa-check"></i>
                <span id="btnSaveMatrixLabel">Lưu thiết lập</span>
            </button>
        </div>
    </div>
    </div>
    </div>
</div>

<!-- ==================== MODAL THÊM / SỬA VAI TRÒ ==================== -->
<div id="roleFormModal" class="fixed inset-0 bg-slate-900/50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl border border-slate-200 max-w-lg w-full overflow-hidden">
        <div class="px-6 py-4 bg-stone-900 text-white flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-amber-600 flex items-center justify-center text-white">
                    <i id="roleModalIcon" class="fa-solid fa-shield-halved text-sm"></i>
                </div>
                <div>
                    <h3 id="roleModalTitle" class="text-base font-bold">Thêm vai trò mới</h3>
                    <p id="roleModalSubtitle" class="text-[11px] text-amber-300">
                        Khởi tạo nhóm vai trò phân quyền mới trong hệ thống
                    </p>
                </div>
            </div>
            <button type="button" id="btnCloseRoleModalTop" class="text-white/70 hover:text-white cursor-pointer">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form id="roleForm" novalidate class="p-6 space-y-4 text-sm">
            <div id="roleFormErrorBox" class="hidden p-3.5 rounded-lg bg-red-50 border border-red-200 text-red-700 text-xs flex items-start gap-2.5">
                <i class="fa-solid fa-circle-exclamation text-red-500 text-sm mt-0.5 shrink-0"></i>
                <div id="roleFormErrorMsg" class="font-medium leading-relaxed"></div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div id="roleCodeGroup" class="hidden">
                    <label for="fieldMaVaiTro" class="block text-xs font-semibold text-slate-700 mb-1.5">
                        Mã vai trò
                    </label>
                    <input type="text" id="fieldMaVaiTro" readonly
                        class="w-full px-3.5 py-2.5 border border-slate-200 rounded-lg bg-slate-100 text-slate-600 font-semibold text-sm uppercase cursor-not-allowed">
                </div>

                <div id="roleNameGroup" class="sm:col-span-3">
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="fieldTenVaiTro" class="block text-xs font-semibold text-slate-700">
                            Tên vai trò <span class="text-red-500">*</span>
                        </label>
                        <span id="roleNameLockBadge" class="hidden text-[11px] font-medium text-amber-700">
                            <i class="fa-solid fa-lock mr-1"></i>Vai trò mặc định
                        </span>
                    </div>
                    <input type="text" id="fieldTenVaiTro" maxlength="100" placeholder="VD: Trợ lý quản lý kho..."
                        class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg bg-white text-slate-900 text-sm focus:outline-none focus:border-amber-500">
                </div>
            </div>

            <div>
                <label for="fieldMoTaVaiTro" class="block text-xs font-semibold text-slate-700 mb-1.5">
                    Mô tả phạm vi nhiệm vụ
                </label>
                <textarea id="fieldMoTaVaiTro" rows="3" maxlength="255"
                    placeholder="Mô tả ngắn gọn trách nhiệm và phạm vi nghiệp vụ của vai trò này..."
                    class="w-full px-3.5 py-2.5 border border-slate-300 rounded-lg bg-white text-slate-900 text-sm focus:outline-none focus:border-amber-500 resize-none"></textarea>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                <button type="button" id="btnCloseRoleModalCancel"
                    class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold cursor-pointer">
                    Hủy
                </button>
                <button type="submit" id="btnSubmitRoleForm"
                    class="px-5 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold flex items-center gap-1.5 shadow-sm cursor-pointer disabled:bg-slate-300 disabled:cursor-not-allowed">
                    <i class="fa-solid fa-check"></i>
                    <span id="btnSubmitRoleLabel">Lưu vai trò</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ==================== MODAL XÁC NHẬN XÓA MỀM VAI TRÒ ==================== -->
<div id="deleteRoleModal" class="fixed inset-0 bg-slate-900/50 z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl border border-slate-200 max-w-md w-full overflow-hidden">
        <div class="p-6">
            <div class="flex items-start gap-3.5">
                <div class="w-10 h-10 rounded-xl bg-red-50 text-red-600 flex items-center justify-center shrink-0">
                    <i class="fa-solid fa-trash-can text-base"></i>
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Xác nhận xóa vai trò</h3>
                    <p id="deleteRoleModalDesc" class="text-sm text-slate-600 mt-1.5 leading-relaxed"></p>
                </div>
            </div>
        </div>
        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 flex justify-end gap-2.5">
            <button type="button" id="btnCancelDeleteRole"
                class="px-4 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-semibold cursor-pointer">
                Hủy
            </button>
            <button type="button" id="btnConfirmDeleteRole"
                class="px-4 py-2 rounded-lg bg-red-600 hover:bg-red-700 text-white text-xs font-semibold cursor-pointer disabled:bg-slate-300 disabled:cursor-not-allowed">
                Đồng ý xóa
            </button>
        </div>
    </div>
</div>

<script>
(function () {
    'use strict';

    const CURRENT_PAGE_PARAM = new URLSearchParams(window.location.search).get('page') || 'vVaiTro';
    const ADMIN_ROLE_ID      = 'VT01';
    const CORE_PERM_FUNC_ID  = 'CN009';
    const PERM_COLS          = ['xem', 'them', 'sua', 'xoa', 'duyet'];

    // ==================== 1. DỮ LIỆU THẬT TỪ CONTROLLER ====================
    window.wmsData = Object.assign(window.wmsData || {}, {
        roles: <?= json_encode($dsVaiTro, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
        functions: <?= json_encode($dsChucNang, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
        permissionsMap: <?= json_encode($phanQuyenMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
        capabilityMap: <?= json_encode($capabilityMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
        nextMaVaiTro: <?= json_encode($nextMaVaiTro, JSON_UNESCAPED_UNICODE) ?>,
        initialMaVaiTro: <?= json_encode($initialMaVaiTro, JSON_UNESCAPED_UNICODE) ?>
    });

    const ROLE_COLOR_MAP = {
        VT01: 'text-stone-900',
        VT02: 'text-amber-700',
        VT03: 'text-blue-700',
        VT04: 'text-indigo-700',
        VT05: 'text-emerald-700',
        VT06: 'text-rose-700'
    };

    function resolveInitialRole() {
        const list = window.wmsData.roles;
        if (list.length === 0) return null;
        if (window.wmsData.initialMaVaiTro) {
            const matched = list.find(r => r.maVaiTro === window.wmsData.initialMaVaiTro);
            if (matched) return matched.maVaiTro;
        }
        return list[0].maVaiTro;
    }

    const state = {
        selectedMaVT: resolveInitialRole(),
        roleTypeFilter: 'ALL',
        draftMatrix: {},
        expandedModules: new Set(),
        isDirty: false,
        editingMaVT: null,
        pendingDeleteMaVT: null,
        isSubmitting: false
    };

    // ==================== 2. TIỆN ÍCH ====================
    function escapeHtml(val) {
        if (val === null || val === undefined) return '';
        return String(val)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatDateVN(dateStr) {
        if (!dateStr) return '--';
        const parts = String(dateStr).split(' ')[0].split('-');
        return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : escapeHtml(dateStr);
    }

    function getRoleById(maVT) {
        return window.wmsData.roles.find(r => r.maVaiTro === maVT) || null;
    }

    function isCapabilityAllowed(maCN, col) {
        const caps = window.wmsData.capabilityMap[maCN];
        return Array.isArray(caps) ? caps.includes(col) : true;
    }

    function buildEmptyRowPerm() {
        return { xem: 0, them: 0, sua: 0, xoa: 0, duyet: 0 };
    }

    function cloneMatrixForRole(maVT) {
        const saved = window.wmsData.permissionsMap[maVT] || {};
        const clone = {};
        window.wmsData.functions.forEach(fn => {
            const p = saved[fn.maChucNang];
            clone[fn.maChucNang] = p
                ? {
                    xem:   isCapabilityAllowed(fn.maChucNang, 'xem')   && Number(p.xem)   ? 1 : 0,
                    them:  isCapabilityAllowed(fn.maChucNang, 'them')  && Number(p.them)  ? 1 : 0,
                    sua:   isCapabilityAllowed(fn.maChucNang, 'sua')   && Number(p.sua)   ? 1 : 0,
                    xoa:   isCapabilityAllowed(fn.maChucNang, 'xoa')   && Number(p.xoa)   ? 1 : 0,
                    duyet: isCapabilityAllowed(fn.maChucNang, 'duyet') && Number(p.duyet) ? 1 : 0
                }
                : buildEmptyRowPerm();
        });
        return clone;
    }

    function computeDirtyFlag() {
        if (!state.selectedMaVT) return false;
        const orig = cloneMatrixForRole(state.selectedMaVT);
        for (const fn of window.wmsData.functions) {
            const a = orig[fn.maChucNang] || buildEmptyRowPerm();
            const b = state.draftMatrix[fn.maChucNang] || buildEmptyRowPerm();
            for (const col of PERM_COLS) {
                if (isCapabilityAllowed(fn.maChucNang, col) && a[col] !== b[col]) {
                    return true;
                }
            }
        }
        return false;
    }

    function initExpandedModulesForSelectedRole() {
        state.expandedModules = new Set();
        window.wmsData.functions.forEach(fn => {
            const p = state.draftMatrix[fn.maChucNang];
            if (p && p.xem === 1) {
                state.expandedModules.add(fn.maModule);
            }
        });
    }

    function loadDraftForSelectedRole() {
        state.draftMatrix = state.selectedMaVT ? cloneMatrixForRole(state.selectedMaVT) : {};
        initExpandedModulesForSelectedRole();
        state.isDirty = false;
        hideMatrixInlineError();
    }

    function notify(message, type = 'success') {
        if (typeof window.showToast === 'function') {
            window.showToast(escapeHtml(message), type);
        }
    }

    function showMatrixInlineError(msg) {
        document.getElementById('matrixErrorInlineText').textContent = msg;
        document.getElementById('matrixErrorInline').classList.remove('hidden');
    }

    function hideMatrixInlineError() {
        document.getElementById('matrixErrorInline').classList.add('hidden');
    }

    // ==================== 3. KHỞI TẠO BỘ LỌC PHÂN HỆ ====================
    function populateModuleFilter() {
        const select = document.getElementById('filterModuleSelect');
        const seen = new Set();
        window.wmsData.functions.forEach(fn => {
            if (!seen.has(fn.maModule)) {
                seen.add(fn.maModule);
                const opt = document.createElement('option');
                opt.value = fn.maModule;
                opt.textContent = fn.tenModule;
                select.appendChild(opt);
            }
        });
    }

    // ==================== 4. RENDER TẦNG TRÊN (BẢNG VAI TRÒ FULL-WIDTH) ====================
    function renderRoleTypeTabs() {
        const roles        = window.wmsData.roles;
        const defaultCount = roles.filter(r => r.laMacDinh === 1).length;
        const customCount  = roles.filter(r => r.laMacDinh === 0).length;

        document.getElementById('roleTotalBadge').textContent = `(${roles.length})`;

        const tabs = [
            { key: 'ALL',     label: 'Tất cả',    count: roles.length },
            { key: 'DEFAULT', label: 'Mặc định',  count: defaultCount },
            { key: 'CUSTOM',  label: 'Tùy chỉnh', count: customCount }
        ];

        const wrap = document.getElementById('roleTypeTabs');
        wrap.innerHTML = tabs.map(t => {
            const active = t.key === state.roleTypeFilter;
            const cls = active
                ? 'border-amber-600 text-amber-700 font-semibold'
                : 'border-transparent text-slate-500 hover:text-slate-800 font-medium';
            return `
                <button type="button" data-tab="${t.key}"
                    class="pq-role-tab py-2.5 border-b-2 text-xs inline-flex items-center gap-1.5 transition cursor-pointer ${cls}">
                    <span>${t.label}</span>
                    <span class="text-[11px] tabular-nums ${active ? 'text-amber-700 font-bold' : 'text-slate-400'}">(${t.count})</span>
                </button>
            `;
        }).join('');

        wrap.querySelectorAll('.pq-role-tab').forEach(btn => {
            btn.addEventListener('click', () => {
                state.roleTypeFilter = btn.getAttribute('data-tab');
                renderRoleTypeTabs();
                renderRoleTable();
            });
        });
    }

    function renderRoleTable() {
        const kw = (document.getElementById('searchRoleInput').value || '').trim().toLowerCase();
        const filtered = window.wmsData.roles.filter(r => {
            const matchType = state.roleTypeFilter === 'ALL'
                || (state.roleTypeFilter === 'DEFAULT' && r.laMacDinh === 1)
                || (state.roleTypeFilter === 'CUSTOM' && r.laMacDinh === 0);
            const matchKw = !kw
                || String(r.maVaiTro).toLowerCase().includes(kw)
                || String(r.tenVaiTro).toLowerCase().includes(kw)
                || String(r.moTa || '').toLowerCase().includes(kw);
            return matchType && matchKw;
        });

        const tbody      = document.getElementById('roleTableBody');
        const totalFuncs = window.wmsData.functions.length;

        if (filtered.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="2" class="py-10 text-center text-sm text-slate-400">
                        Không tìm thấy vai trò nào phù hợp với điều kiện lọc.
                    </td>
                </tr>
            `;
            return;
        }

        tbody.innerHTML = filtered.map(r => {
            const isSelected = r.maVaiTro === state.selectedMaVT;
            const isDefault  = r.laMacDinh === 1;
            const typeBadge  = isDefault
                ? `<span class="px-1.5 py-0.5 rounded bg-slate-100 text-[10px] font-medium text-slate-500">Mặc định</span>`
                : `<span class="px-1.5 py-0.5 rounded bg-amber-50 text-[10px] font-semibold text-amber-700">Tùy chỉnh</span>`;

            return `
                <tr data-mavt="${escapeHtml(r.maVaiTro)}"
                    class="pq-role-row cursor-pointer transition hover:bg-amber-50/40 ${isSelected ? 'border-l-4 border-l-amber-500 bg-amber-50/50' : 'bg-white'}">
                    <td class="py-3.5 px-4">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-sm font-semibold text-slate-900">${escapeHtml(r.tenVaiTro)}</span>
                            ${typeBadge}
                        </div>
                    </td>
                    <td class="py-3 px-3 text-right whitespace-nowrap align-middle">
                        <div class="inline-flex items-center justify-end gap-1">
                            <button type="button" data-action="edit" data-mavt="${escapeHtml(r.maVaiTro)}" title="Chỉnh sửa vai trò"
                                class="pq-row-action w-7 h-7 rounded-lg border border-slate-200 bg-white hover:bg-slate-50 text-slate-600 hover:text-amber-700 inline-flex items-center justify-center transition cursor-pointer">
                                <i class="fa-regular fa-pen-to-square text-xs"></i>
                            </button>
                            ${isDefault ? `
                                <button type="button" disabled title="Vai trò mặc định không thể xóa"
                                    class="w-7 h-7 rounded-lg border border-slate-100 bg-slate-50 text-slate-300 inline-flex items-center justify-center cursor-not-allowed">
                                    <i class="fa-regular fa-trash-can text-xs"></i>
                                </button>
                            ` : `
                                <button type="button" data-action="delete" data-mavt="${escapeHtml(r.maVaiTro)}" title="Xóa vai trò"
                                    class="pq-row-action w-7 h-7 rounded-lg border border-red-200 bg-white hover:bg-red-50 text-red-600 inline-flex items-center justify-center transition cursor-pointer">
                                    <i class="fa-regular fa-trash-can text-xs"></i>
                                </button>
                            `}
                        </div>
                    </td>
                </tr>
            `;
        }).join('');

        tbody.querySelectorAll('.pq-role-row').forEach(tr => {
            tr.addEventListener('click', async (e) => {
                if (e.target.closest('.pq-row-action') || e.target.closest('button[disabled]')) return;
                const nextMaVT = tr.getAttribute('data-mavt');
                if (nextMaVT === state.selectedMaVT) return;
                if (state.isDirty) {
                    const ok = await wmsConfirm('Bạn có thay đổi phân quyền chưa lưu. Bỏ qua thay đổi và chuyển sang vai trò khác?', 'Thay đổi chưa lưu');
                    if (!ok) return;
                }
                state.selectedMaVT = nextMaVT;
                loadDraftForSelectedRole();
                renderAll();
            });
        });

        tbody.querySelectorAll('.pq-row-action').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                const action = btn.getAttribute('data-action');
                const maVT   = btn.getAttribute('data-mavt');
                if (action === 'edit') openEditRoleModal(maVT);
                else if (action === 'delete') requestDeleteRole(maVT);
            });
        });
    }

    // ==================== 5. RENDER TẦNG DƯỚI (MA TRẬN ACCORDION + CAPABILITY MAP) ====================
    function getVisibleFunctions() {
        const modFilter = document.getElementById('filterModuleSelect').value;
        const kw        = (document.getElementById('searchFuncInput').value || '').trim().toLowerCase();

        return window.wmsData.functions.filter(fn => {
            const matchMod = modFilter === 'ALL' || fn.maModule === modFilter;
            const matchKw  = !kw
                || fn.maChucNang.toLowerCase().includes(kw)
                || fn.tenChucNang.toLowerCase().includes(kw)
                || fn.tenModule.toLowerCase().includes(kw);
            return matchMod && matchKw;
        });
    }

    function syncMatrixToolbarAndButtons() {
        const role = getRoleById(state.selectedMaVT);
        document.getElementById('selectedRoleHeading').textContent = role
            ? role.tenVaiTro
            : '--';

        state.isDirty = computeDirtyFlag();
        document.getElementById('unsavedIndicator').classList.toggle('hidden', !state.isDirty);

        const stickyBar = document.getElementById('stickySaveBar');
        stickyBar.classList.toggle('hidden', !state.isDirty);
        if (role && state.isDirty) {
            document.getElementById('stickySaveText').textContent =
                `Đang chỉnh sửa phân quyền cho "${role.tenVaiTro}" (${role.maVaiTro}) — chưa lưu thay đổi`;
        }

        document.getElementById('btnResetMatrix').disabled = !state.isDirty || state.isSubmitting;
        document.getElementById('btnSaveMatrix').disabled  = !state.isDirty || state.isSubmitting;

        let activeFuncs = 0;
        let totalChecks = 0;
        window.wmsData.functions.forEach(fn => {
            const p = state.draftMatrix[fn.maChucNang] || buildEmptyRowPerm();
            if (p.xem === 1) activeFuncs++;
            PERM_COLS.forEach(c => {
                if (isCapabilityAllowed(fn.maChucNang, c)) totalChecks += p[c];
            });
        });
        document.getElementById('matrixSummaryTop').textContent =
            `Đang cấp: ${activeFuncs}/${window.wmsData.functions.length} chức năng (${totalChecks} quyền)`;

        // Đồng bộ checkbox header từng cột chỉ tính các ô hợp lệ theo Capability Map
        const visible = getVisibleFunctions();
        PERM_COLS.forEach(col => {
            const headerCb = document.querySelector(`.pq-col-toggle[data-col="${col}"]`);
            if (!headerCb) return;
            const eligible = visible.filter(fn => isCapabilityAllowed(fn.maChucNang, col));
            if (eligible.length === 0) {
                headerCb.checked = false;
                headerCb.indeterminate = false;
                headerCb.disabled = true;
                return;
            }
            headerCb.disabled = false;
            const checkedCount = eligible.filter(fn => (state.draftMatrix[fn.maChucNang]?.[col] || 0) === 1).length;
            headerCb.checked       = checkedCount === eligible.length;
            headerCb.indeterminate = checkedCount > 0 && checkedCount < eligible.length;
        });
    }

    function renderPermissionMatrix() {
        const tbody = document.getElementById('permissionMatrixBody');
        if (!state.selectedMaVT) {
            tbody.innerHTML = `<tr><td colspan="6" class="py-10 text-center text-xs text-slate-400">Chưa có vai trò nào được chọn.</td></tr>`;
            syncMatrixToolbarAndButtons();
            return;
        }

        const visible = getVisibleFunctions();
        if (visible.length === 0) {
            tbody.innerHTML = `<tr><td colspan="6" class="py-10 text-center text-xs text-slate-400">Không tìm thấy chức năng nào phù hợp với bộ lọc.</td></tr>`;
            syncMatrixToolbarAndButtons();
            return;
        }

        const hasSearchOrFilter = (document.getElementById('filterModuleSelect').value !== 'ALL')
            || ((document.getElementById('searchFuncInput').value || '').trim() !== '');

        const groups = [];
        const groupMap = {};
        visible.forEach(fn => {
            if (!groupMap[fn.maModule]) {
                groupMap[fn.maModule] = { maModule: fn.maModule, tenModule: fn.tenModule, items: [] };
                groups.push(groupMap[fn.maModule]);
            }
            groupMap[fn.maModule].items.push(fn);
        });

        const isAdminRole = state.selectedMaVT === ADMIN_ROLE_ID;
        let html = '';

        groups.forEach(g => {
            const isExpanded = hasSearchOrFilter || state.expandedModules.has(g.maModule);
            const activeInGroup = g.items.filter(fn => (state.draftMatrix[fn.maChucNang]?.xem || 0) === 1).length;
            const allModuleChecked = g.items.every(fn => {
                const p = state.draftMatrix[fn.maChucNang] || buildEmptyRowPerm();
                return PERM_COLS
                    .filter(c => isCapabilityAllowed(fn.maChucNang, c))
                    .every(c => p[c] === 1);
            });

            html += `
                <tr class="bg-slate-50/90 border-y border-slate-200/70">
                    <td colspan="6" class="py-2.5 px-5">
                        <div class="flex items-center justify-between gap-2">
                            <button type="button" data-module="${escapeHtml(g.maModule)}"
                                class="pq-acc-toggle flex items-center gap-2.5 text-left cursor-pointer group">
                                <i class="fa-solid ${isExpanded ? 'fa-chevron-down' : 'fa-chevron-right'} text-[11px] text-slate-400 group-hover:text-amber-600 w-3 transition"></i>
                                <span class="text-xs font-bold text-slate-800 group-hover:text-amber-700">${escapeHtml(g.tenModule)}</span>
                                <span class="text-[11px] font-medium tabular-nums ${activeInGroup > 0 ? 'text-amber-700' : 'text-slate-400'}">
                                    (${activeInGroup}/${g.items.length} chức năng)
                                </span>
                            </button>
                            <button type="button" data-module="${escapeHtml(g.maModule)}" data-checked="${allModuleChecked ? '1' : '0'}"
                                class="pq-mod-toggle text-[11px] font-semibold text-amber-700 hover:text-amber-800 cursor-pointer">
                                ${allModuleChecked ? 'Bỏ chọn phân hệ' : 'Chọn tất cả phân hệ'}
                            </button>
                        </div>
                    </td>
                </tr>
            `;

            if (isExpanded) {
                g.items.forEach(fn => {
                    const p = state.draftMatrix[fn.maChucNang] || buildEmptyRowPerm();
                    const isProtectedRow = isAdminRole && fn.maChucNang === CORE_PERM_FUNC_ID;

                    html += `
                        <tr class="hover:bg-amber-50/30 transition">
                            <td class="py-3 px-5 pl-10">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-medium text-slate-800">${escapeHtml(fn.tenChucNang)}</span>
                                    ${isProtectedRow ? `<span class="text-[11px] font-medium text-amber-700" title="Quyền bắt buộc của Quản trị viên"><i class="fa-solid fa-lock text-[10px] mr-0.5"></i>Bắt buộc</span>` : ''}
                                </div>
                            </td>
                            ${PERM_COLS.map(col => {
                                if (!isCapabilityAllowed(fn.maChucNang, col)) {
                                    return `
                                        <td class="py-3 px-3 text-center">
                                            <span class="text-slate-300 select-none text-sm" title="Không áp dụng cho chức năng này">—</span>
                                        </td>
                                    `;
                                }
                                return `
                                    <td class="py-3 px-3 text-center">
                                        <input type="checkbox"
                                            data-macn="${escapeHtml(fn.maChucNang)}"
                                            data-col="${col}"
                                            ${p[col] === 1 ? 'checked' : ''}
                                            class="pq-cell-cb w-4 h-4 rounded border-slate-300 accent-amber-600 cursor-pointer">
                                    </td>
                                `;
                            }).join('')}
                        </tr>
                    `;
                });
            }
        });

        tbody.innerHTML = html;

        tbody.querySelectorAll('.pq-acc-toggle').forEach(btn => {
            btn.addEventListener('click', () => {
                const maMod = btn.getAttribute('data-module');
                if (state.expandedModules.has(maMod)) {
                    state.expandedModules.delete(maMod);
                } else {
                    state.expandedModules.add(maMod);
                }
                renderPermissionMatrix();
            });
        });

        tbody.querySelectorAll('.pq-cell-cb').forEach(cb => {
            cb.addEventListener('change', () => {
                const maCN = cb.getAttribute('data-macn');
                const col  = cb.getAttribute('data-col');
                const val  = cb.checked ? 1 : 0;

                if (!state.draftMatrix[maCN]) state.draftMatrix[maCN] = buildEmptyRowPerm();
                state.draftMatrix[maCN][col] = val;

                if (col !== 'xem' && val === 1 && isCapabilityAllowed(maCN, 'xem')) {
                    state.draftMatrix[maCN].xem = 1;
                } else if (col === 'xem' && val === 0) {
                    state.draftMatrix[maCN].them  = 0;
                    state.draftMatrix[maCN].sua   = 0;
                    state.draftMatrix[maCN].xoa   = 0;
                    state.draftMatrix[maCN].duyet = 0;
                }

                hideMatrixInlineError();
                renderPermissionMatrix();
            });
        });

        tbody.querySelectorAll('.pq-mod-toggle').forEach(btn => {
            btn.addEventListener('click', () => {
                const maMod     = btn.getAttribute('data-module');
                const nextValue = btn.getAttribute('data-checked') === '1' ? 0 : 1;

                visible.filter(fn => fn.maModule === maMod).forEach(fn => {
                    const row = buildEmptyRowPerm();
                    PERM_COLS.forEach(c => {
                        if (isCapabilityAllowed(fn.maChucNang, c)) {
                            row[c] = nextValue;
                        }
                    });
                    state.draftMatrix[fn.maChucNang] = row;
                });

                state.expandedModules.add(maMod);
                hideMatrixInlineError();
                renderPermissionMatrix();
            });
        });

        syncMatrixToolbarAndButtons();
    }

    function renderAll() {
        renderRoleTypeTabs();
        renderRoleTable();
        renderPermissionMatrix();
    }

    // ==================== 6. MODAL THÊM / SỬA VAI TRÒ ====================
    function clearRoleFormError() {
        document.getElementById('roleFormErrorBox').classList.add('hidden');
        document.getElementById('fieldTenVaiTro').classList.remove('border-red-500', 'bg-red-50/40');
    }

    function showRoleFormError(msg, highlightName = false) {
        document.getElementById('roleFormErrorMsg').textContent = msg;
        document.getElementById('roleFormErrorBox').classList.remove('hidden');
        if (highlightName) {
            document.getElementById('fieldTenVaiTro').classList.add('border-red-500', 'bg-red-50/40');
        }
    }

    function openCreateRoleModal() {
        state.editingMaVT = null;
        clearRoleFormError();

        document.getElementById('roleModalIcon').className = 'fa-solid fa-plus text-sm';
        document.getElementById('roleModalTitle').textContent = 'Thêm vai trò mới';
        document.getElementById('roleModalSubtitle').textContent = 'Khởi tạo nhóm vai trò phân quyền mới trong hệ thống';
        document.getElementById('btnSubmitRoleLabel').textContent = 'Lưu vai trò';

        document.getElementById('roleCodeGroup').classList.add('hidden');
        document.getElementById('roleNameGroup').classList.remove('sm:col-span-2');
        document.getElementById('roleNameGroup').classList.add('sm:col-span-3');
        document.getElementById('fieldMaVaiTro').value = '';

        const fieldTen = document.getElementById('fieldTenVaiTro');
        fieldTen.value = '';
        fieldTen.disabled = false;
        fieldTen.classList.remove('bg-slate-100', 'text-slate-500', 'cursor-not-allowed');
        document.getElementById('roleNameLockBadge').classList.add('hidden');

        document.getElementById('fieldMoTaVaiTro').value = '';
        document.getElementById('roleFormModal').classList.remove('hidden');
        setTimeout(() => fieldTen.focus(), 50);
    }

    function openEditRoleModal(maVT) {
        const role = getRoleById(maVT);
        if (!role) return;

        state.editingMaVT = maVT;
        clearRoleFormError();

        const isDefault = role.laMacDinh === 1;
        document.getElementById('roleModalIcon').className = 'fa-solid fa-pen-to-square text-sm';
        document.getElementById('roleModalTitle').textContent = `Chỉnh sửa vai trò (${role.maVaiTro})`;
        document.getElementById('roleModalSubtitle').textContent = isDefault
            ? 'Vai trò mặc định của hệ thống chỉ cho phép cập nhật mô tả'
            : 'Cập nhật tên gọi và mô tả phạm vi nhiệm vụ của vai trò';
        document.getElementById('btnSubmitRoleLabel').textContent = 'Lưu thay đổi';

        document.getElementById('roleCodeGroup').classList.remove('hidden');
        document.getElementById('roleNameGroup').classList.remove('sm:col-span-3');
        document.getElementById('roleNameGroup').classList.add('sm:col-span-2');
        document.getElementById('fieldMaVaiTro').value = role.maVaiTro;

        const fieldTen = document.getElementById('fieldTenVaiTro');
        fieldTen.value = role.tenVaiTro;
        fieldTen.disabled = isDefault;
        if (isDefault) {
            fieldTen.classList.add('bg-slate-100', 'text-slate-500', 'cursor-not-allowed');
            document.getElementById('roleNameLockBadge').classList.remove('hidden');
        } else {
            fieldTen.classList.remove('bg-slate-100', 'text-slate-500', 'cursor-not-allowed');
            document.getElementById('roleNameLockBadge').classList.add('hidden');
        }

        document.getElementById('fieldMoTaVaiTro').value = role.moTa || '';
        document.getElementById('roleFormModal').classList.remove('hidden');
    }

    function closeRoleFormModal() {
        document.getElementById('roleFormModal').classList.add('hidden');
    }

    async function handleRoleFormSubmit(e) {
        e.preventDefault();
        if (state.isSubmitting) return;
        clearRoleFormError();

        const isCreate = state.editingMaVT === null;
        const roleObj  = isCreate ? null : getRoleById(state.editingMaVT);
        const tenVT    = document.getElementById('fieldTenVaiTro').value.trim();
        const moTa     = document.getElementById('fieldMoTaVaiTro').value.trim();

        if ((isCreate || (roleObj && roleObj.laMacDinh === 0)) && tenVT === '') {
            showRoleFormError('Vui lòng không bỏ trống trường này.', true);
            return;
        }

        state.isSubmitting = true;
        const btnSubmit = document.getElementById('btnSubmitRoleForm');
        btnSubmit.disabled = true;

        try {
            const formData = new FormData();
            formData.append('csrf_token', window.csrfToken || '');
            formData.append('tenVaiTro', tenVT);
            formData.append('moTa', moTa);

            let url = `index.php?page=${encodeURIComponent(CURRENT_PAGE_PARAM)}&action=create`;
            if (!isCreate) {
                url = `index.php?page=${encodeURIComponent(CURRENT_PAGE_PARAM)}&action=update`;
                formData.append('maVaiTro', state.editingMaVT);
            }

            const resp = await fetch(url, { method: 'POST', body: formData });
            const data = await resp.json();

            if (!data.success) {
                showRoleFormError(data.message || 'Lỗi hệ thống. Vui lòng thử lại hoặc liên hệ quản trị viên.', true);
                return;
            }

            if (isCreate && data.role) {
                window.wmsData.roles.push(data.role);
                window.wmsData.permissionsMap[data.role.maVaiTro] = {};
                if (data.nextMaVaiTro) window.wmsData.nextMaVaiTro = data.nextMaVaiTro;
                state.selectedMaVT = data.role.maVaiTro;
                state.roleTypeFilter = 'ALL';
                loadDraftForSelectedRole();
            } else if (!isCreate && data.role) {
                const idx = window.wmsData.roles.findIndex(r => r.maVaiTro === data.role.maVaiTro);
                if (idx !== -1) window.wmsData.roles[idx] = data.role;
            }

            closeRoleFormModal();
            renderAll();
            notify(data.message || 'Lưu vai trò thành công.', 'success');
        } catch (err) {
            showRoleFormError('Lỗi hệ thống. Vui lòng thử lại hoặc liên hệ quản trị viên.');
        } finally {
            state.isSubmitting = false;
            btnSubmit.disabled = false;
        }
    }

    // ==================== 7. XÓA MỀM VAI TRÒ ====================
    function requestDeleteRole(maVT) {
        const role = getRoleById(maVT);
        if (!role) return;

        if (role.laMacDinh === 1) {
            notify('Không thể xóa vai trò mặc định của hệ thống.', 'error');
            return;
        }
        if (role.soNguoiDung > 0) {
            notify(`Không thể xóa! Đang có ${role.soNguoiDung} người dùng mang vai trò này. Vui lòng gán người dùng sang vai trò khác trước khi xóa.`, 'error');
            return;
        }

        state.pendingDeleteMaVT = maVT;
        document.getElementById('deleteRoleModalDesc').innerHTML =
            `Bạn có chắc chắn muốn xóa vai trò <strong>${escapeHtml(role.tenVaiTro)}</strong> (${escapeHtml(role.maVaiTro)}) không? Vai trò sẽ được ẩn khỏi danh sách nhưng vẫn bảo toàn lịch sử hệ thống.`;
        document.getElementById('deleteRoleModal').classList.remove('hidden');
    }

    function closeDeleteRoleModal() {
        state.pendingDeleteMaVT = null;
        document.getElementById('deleteRoleModal').classList.add('hidden');
    }

    async function handleConfirmDeleteRole() {
        if (state.isSubmitting || !state.pendingDeleteMaVT) return;

        state.isSubmitting = true;
        const btnConfirm = document.getElementById('btnConfirmDeleteRole');
        btnConfirm.disabled = true;

        try {
            const formData = new FormData();
            formData.append('csrf_token', window.csrfToken || '');
            formData.append('maVaiTro', state.pendingDeleteMaVT);

            const resp = await fetch(`index.php?page=${encodeURIComponent(CURRENT_PAGE_PARAM)}&action=delete`, {
                method: 'POST',
                body: formData
            });
            const data = await resp.json();

            if (!data.success) {
                closeDeleteRoleModal();
                notify(data.message || 'Không thể xóa vai trò.', 'error');
                return;
            }

            window.wmsData.roles = window.wmsData.roles.filter(r => r.maVaiTro !== state.pendingDeleteMaVT);
            delete window.wmsData.permissionsMap[state.pendingDeleteMaVT];
            if (data.nextMaVaiTro) window.wmsData.nextMaVaiTro = data.nextMaVaiTro;

            state.selectedMaVT = window.wmsData.roles.length > 0 ? window.wmsData.roles[0].maVaiTro : null;
            loadDraftForSelectedRole();
            closeDeleteRoleModal();
            renderAll();
            notify(data.message || 'Xóa vai trò thành công.', 'success');
        } catch (err) {
            notify('Lỗi hệ thống. Vui lòng thử lại hoặc liên hệ quản trị viên.', 'error');
        } finally {
            state.isSubmitting = false;
            btnConfirm.disabled = false;
        }
    }

    // ==================== 8. LƯU MA TRẬN PHÂN QUYỀN ====================
    async function handleSaveMatrix() {
        if (state.isSubmitting || !state.selectedMaVT || !state.isDirty) return;
        hideMatrixInlineError();

        if (state.selectedMaVT === ADMIN_ROLE_ID) {
            const corePerm = state.draftMatrix[CORE_PERM_FUNC_ID];
            if (!corePerm || corePerm.xem !== 1 || corePerm.sua !== 1) {
                const msg = 'Không thể gỡ quyền Quản lý vai trò và phân quyền của Quản trị viên.';
                showMatrixInlineError(msg);
                notify(msg, 'error');
                return;
            }
        }

        state.isSubmitting = true;
        const btnSave = document.getElementById('btnSaveMatrix');
        const labelEl = document.getElementById('btnSaveMatrixLabel');
        btnSave.disabled = true;
        labelEl.textContent = 'Đang lưu...';

        try {
            const formData = new FormData();
            formData.append('csrf_token', window.csrfToken || '');
            formData.append('maVaiTro', state.selectedMaVT);
            formData.append('matrix', JSON.stringify(state.draftMatrix));

            const resp = await fetch(`index.php?page=${encodeURIComponent(CURRENT_PAGE_PARAM)}&action=save_matrix`, {
                method: 'POST',
                body: formData
            });
            const data = await resp.json();

            if (!data.success) {
                const msg = data.message || 'Lỗi hệ thống. Vui lòng thử lại hoặc liên hệ quản trị viên.';
                showMatrixInlineError(msg);
                notify(msg, 'error');
                return;
            }

            window.wmsData.permissionsMap[state.selectedMaVT] = data.permissions || {};
            if (data.role) {
                const idx = window.wmsData.roles.findIndex(r => r.maVaiTro === data.role.maVaiTro);
                if (idx !== -1) window.wmsData.roles[idx] = data.role;
            }

            loadDraftForSelectedRole();
            renderAll();
            notify(data.message || 'Cập nhật phân quyền thành công.', 'success');
        } catch (err) {
            const msg = 'Lỗi hệ thống. Vui lòng thử lại hoặc liên hệ quản trị viên.';
            showMatrixInlineError(msg);
            notify(msg, 'error');
        } finally {
            state.isSubmitting = false;
            labelEl.textContent = 'Lưu thiết lập';
            syncMatrixToolbarAndButtons();
        }
    }

    // ==================== 9. GẮN SỰ KIỆN & KHỞI CHẠY ====================
    document.getElementById('btnOpenCreateRole').addEventListener('click', openCreateRoleModal);
    document.getElementById('btnCloseRoleModalTop').addEventListener('click', closeRoleFormModal);
    document.getElementById('btnCloseRoleModalCancel').addEventListener('click', closeRoleFormModal);
    document.getElementById('roleForm').addEventListener('submit', handleRoleFormSubmit);

    document.getElementById('btnCancelDeleteRole').addEventListener('click', closeDeleteRoleModal);
    document.getElementById('btnConfirmDeleteRole').addEventListener('click', handleConfirmDeleteRole);

    document.getElementById('btnSaveMatrix').addEventListener('click', handleSaveMatrix);
    document.getElementById('btnResetMatrix').addEventListener('click', () => {
        loadDraftForSelectedRole();
        renderPermissionMatrix();
        notify('Đã khôi phục thiết lập phân quyền ban đầu.', 'info');
    });

    document.getElementById('btnExpandAllModules').addEventListener('click', () => {
        window.wmsData.functions.forEach(fn => state.expandedModules.add(fn.maModule));
        renderPermissionMatrix();
    });
    document.getElementById('btnCollapseAllModules').addEventListener('click', () => {
        state.expandedModules.clear();
        renderPermissionMatrix();
    });

    document.getElementById('searchRoleInput').addEventListener('input', renderRoleTable);
    document.getElementById('filterModuleSelect').addEventListener('change', renderPermissionMatrix);
    document.getElementById('searchFuncInput').addEventListener('input', renderPermissionMatrix);

    document.querySelectorAll('.pq-col-toggle').forEach(headerCb => {
        headerCb.addEventListener('change', () => {
            const col = headerCb.getAttribute('data-col');
            const val = headerCb.checked ? 1 : 0;
            getVisibleFunctions().forEach(fn => {
                if (!isCapabilityAllowed(fn.maChucNang, col)) return;
                if (!state.draftMatrix[fn.maChucNang]) state.draftMatrix[fn.maChucNang] = buildEmptyRowPerm();
                state.draftMatrix[fn.maChucNang][col] = val;
                if (col !== 'xem' && val === 1 && isCapabilityAllowed(fn.maChucNang, 'xem')) {
                    state.draftMatrix[fn.maChucNang].xem = 1;
                } else if (col === 'xem' && val === 0) {
                    state.draftMatrix[fn.maChucNang].them  = 0;
                    state.draftMatrix[fn.maChucNang].sua   = 0;
                    state.draftMatrix[fn.maChucNang].xoa   = 0;
                    state.draftMatrix[fn.maChucNang].duyet = 0;
                }
            });
            hideMatrixInlineError();
            renderPermissionMatrix();
        });
    });

    populateModuleFilter();
    loadDraftForSelectedRole();
    renderAll();
})();
</script>
