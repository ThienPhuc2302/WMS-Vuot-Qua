/**
 * =========================================================================
 * MODULE: baocao_bi.js
 * Executive BI Dashboard Controller & Apache ECharts 5 Engine
 * View: vBaoCaoThongKeTP.php (BiscuitWMS - Ban Giám Đốc)
 * Rules: Pure Vanilla ES6+, 100% Real MySQL Data, Zero Mock Fallbacks, XSS-safe
 * =========================================================================
 */
(function () {
    'use strict';

    const COLORS = {
        indigo: '#2563EB',
        teal: '#0D9488',
        amber: '#D97706',
        orange: '#F97316',
        rose: '#E11D48',
        slate: '#64748B',
        slateLight: '#94A3B8',
        gridBorder: '#E2E8F0',
        textMuted: '#64748B',
        textDark: '#0F172A'
    };

    const FEFO_META = {
        quaHan: { label: 'Quá hạn (≤0n)', color: COLORS.rose, badgeCls: 'bg-rose-50 text-rose-700 border-rose-200' },
        khanCap14: { label: 'Khẩn cấp (1–14n)', color: COLORS.orange, badgeCls: 'bg-orange-50 text-orange-700 border-orange-200' },
        canHan30: { label: 'Cận hạn (15–30n)', color: COLORS.amber, badgeCls: 'bg-amber-50 text-amber-700 border-amber-200' },
        anToan: { label: 'An toàn (>30n)', color: COLORS.teal, badgeCls: 'bg-teal-50 text-teal-700 border-teal-200' }
    };

    const MATRIX_ZONES = [
        { name: 'Nguy cơ đứt hàng', color: COLORS.rose },
        { name: 'Ứ đọng vốn', color: COLORS.amber },
        { name: 'Chủ lực khỏe', color: COLORS.teal },
        { name: 'Biến động thấp', color: COLORS.slate }
    ];

    const charts = {
        sparkDio: null,
        sparkQc: null,
        sparkShrink: null,
        trend: null,
        warehouse: null,
        fefo: null,
        risk: null
    };

    const state = {
        data: null,
        trendMode: 'all',
        fefoMode: 'all',
        isLoading: false,
        activeController: null,
        drawer: {
            open: false,
            type: null,
            title: '',
            subtitle: '',
            badge: '',
            rows: [],
            filteredRows: [],
            search: '',
            page: 1,
            pageSize: 10
        }
    };

    /* ---------------------------------------------------------------------
     * Formatting & Security Utilities
     * ------------------------------------------------------------------ */

    function $(id) {
        return document.getElementById(id);
    }

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function toNum(val, fallback = 0) {
        if (val === null || val === undefined || val === '') return fallback;
        const n = Number(val);
        return Number.isFinite(n) ? n : fallback;
    }

    function fmtNum(val, decimals = 0) {
        const n = Number(val);
        if (!Number.isFinite(n)) return '0';
        return n.toLocaleString('vi-VN', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals
        });
    }

    function fmtDec(val, decimals = 1) {
        if (val === null || val === undefined || val === '') return '—';
        const n = Number(val);
        if (!Number.isFinite(n)) return '—';
        return n.toLocaleString('vi-VN', {
            minimumFractionDigits: decimals,
            maximumFractionDigits: decimals
        });
    }

    function fmtCompact(val) {
        const n = Number(val);
        if (!Number.isFinite(n)) return '0';
        const abs = Math.abs(n);
        if (abs >= 1e9) return fmtNum(n / 1e9, 1) + 'B';
        if (abs >= 1e6) return fmtNum(n / 1e6, 1) + 'M';
        if (abs >= 1e4) return fmtNum(n / 1e3, 1) + 'K';
        return fmtNum(n, Number.isInteger(n) ? 0 : 1);
    }

    function fmtDateVN(dateStr) {
        if (!dateStr) return '--';
        const clean = String(dateStr).trim().slice(0, 10);
        const parts = clean.split('-');
        if (parts.length !== 3) return clean;
        return `${parts[2]}/${parts[1]}/${parts[0]}`;
    }

    function fmtShortDate(dateStr) {
        if (!dateStr) return '--';
        const clean = String(dateStr).trim().slice(0, 10);
        const parts = clean.split('-');
        if (parts.length !== 3) return clean;
        return `${parts[2]}/${parts[1]}`;
    }

    function fmtDateTimeVN(dtStr) {
        if (!dtStr) return '--';
        const s = String(dtStr).trim();
        const d = fmtDateVN(s);
        const t = s.length >= 16 ? s.slice(11, 16) : '';
        return t ? `${d} ${t}` : d;
    }

    function todayISO() {
        const now = new Date();
        const y = now.getFullYear();
        const m = String(now.getMonth() + 1).padStart(2, '0');
        const d = String(now.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function shiftDaysISO(baseISO, deltaDays) {
        const parts = String(baseISO).split('-').map(Number);
        if (parts.length !== 3) return baseISO;
        const dt = new Date(parts[0], parts[1] - 1, parts[2]);
        dt.setDate(dt.getDate() + deltaDays);
        const y = dt.getFullYear();
        const m = String(dt.getMonth() + 1).padStart(2, '0');
        const d = String(dt.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function debounce(fn, waitMs) {
        let timer = null;
        return function (...args) {
            clearTimeout(timer);
            timer = setTimeout(() => fn.apply(this, args), waitMs);
        };
    }

    /* ---------------------------------------------------------------------
     * ECharts Instance Management
     * ------------------------------------------------------------------ */

    function getChart(key, domId) {
        const el = $(domId);
        if (!el) return null;
        if (typeof window.echarts === 'undefined') {
            el.innerHTML = '<div class="h-full min-h-[120px] flex items-center justify-center text-xs text-rose-600 px-3 text-center">Không thể tải thư viện Apache ECharts 5. Vui lòng kiểm tra kết nối mạng hoặc tệp tĩnh.</div>';
            return null;
        }
        let instance = window.echarts.getInstanceByDom(el);
        if (!instance) {
            instance = window.echarts.init(el, null, { renderer: 'canvas' });
        }
        charts[key] = instance;
        return instance;
    }

    function setEmptyChart(chart, message) {
        if (!chart) return;
        chart.clear();
        chart.setOption({
            animation: false,
            graphic: [{
                type: 'group',
                left: 'center',
                top: 'middle',
                children: [
                    {
                        type: 'text',
                        style: {
                            text: message || 'Chưa có dữ liệu trong kỳ lọc',
                            fill: COLORS.textMuted,
                            font: '500 12px Inter, system-ui, -apple-system, sans-serif',
                            textAlign: 'center'
                        }
                    }
                ]
            }]
        }, true);
    }

    function resizeAllCharts() {
        Object.keys(charts).forEach((key) => {
            const c = charts[key];
            if (c && !c.isDisposed()) {
                c.resize();
            }
        });
    }

    /* ---------------------------------------------------------------------
     * Filter Controls, Validation & Error Banner
     * ------------------------------------------------------------------ */

    function showDateError(msg) {
        const box = $('bcDateError');
        const text = $('bcDateErrorText');
        if (!box || !text) return;
        text.textContent = msg;
        box.classList.remove('hidden');
    }

    function hideDateError() {
        const box = $('bcDateError');
        if (box) box.classList.add('hidden');
    }

    function readFormFilters() {
        const khoEl = $('bcFilterKho');
        const tuEl = $('bcTuNgay');
        const denEl = $('bcDenNgay');
        const cmpEl = $('bcComparePrev');
        const fallback = (state.data && state.data.filters) || {};

        return {
            maKho: khoEl ? String(khoEl.value || 'ALL').trim() : (fallback.maKho || 'ALL'),
            tuNgay: tuEl ? String(tuEl.value || '').trim() : (fallback.tuNgay || ''),
            denNgay: denEl ? String(denEl.value || '').trim() : (fallback.denNgay || ''),
            mucHSD: fallback.mucHSD || 'ALL',
            comparePrev: cmpEl ? (cmpEl.checked ? '1' : '0') : (fallback.comparePrev ? '1' : '0')
        };
    }

    function validateFilters(f) {
        if (!f.tuNgay || !f.denNgay) {
            showDateError('Vui lòng chọn đầy đủ Từ ngày và Đến ngày trước khi xem báo cáo.');
            return false;
        }
        if (f.tuNgay > f.denNgay) {
            showDateError('Ngày bắt đầu không được lớn hơn ngày kết thúc.');
            return false;
        }
        hideDateError();
        return true;
    }

    function buildActionUrl(action, overrides = {}) {
        const f = Object.assign(readFormFilters(), overrides);
        const params = new URLSearchParams();
        params.set('page', 'vBaoCaoThongKeTP');
        params.set('action', action);
        params.set('maKho', f.maKho || 'ALL');
        params.set('tuNgay', f.tuNgay);
        params.set('denNgay', f.denNgay);
        params.set('mucHSD', f.mucHSD || 'ALL');
        params.set('comparePrev', String(f.comparePrev ?? '1'));
        return `index.php?${params.toString()}`;
    }

    function setLoading(loading) {
        state.isLoading = loading;
        const btn = $('bcBtnSubmit');
        if (!btn) return;
        btn.disabled = loading;
        if (loading) {
            btn.classList.add('opacity-70', 'cursor-wait');
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-xs"></i><span>Đang tải...</span>';
        } else {
            btn.classList.remove('opacity-70', 'cursor-wait');
            btn.innerHTML = '<i class="fa-solid fa-magnifying-glass text-xs"></i><span>Xem báo cáo</span>';
        }
    }

    async function applyFilter(overrides = {}) {
        const f = Object.assign(readFormFilters(), overrides);
        if (!validateFilters(f)) return;

        if (state.activeController) {
            state.activeController.abort();
        }
        state.activeController = new AbortController();
        setLoading(true);

        try {
            const url = buildActionUrl('filter', overrides);
            const res = await fetch(url, {
                method: 'GET',
                headers: { 'Accept': 'application/json' },
                signal: state.activeController.signal
            });

            const text = await res.text();
            let json = null;
            try {
                json = JSON.parse(text);
            } catch (parseErr) {
                throw new Error(`Phản hồi máy chủ không hợp lệ (HTTP ${res.status}).`);
            }

            if (!res.ok || !json || json.success !== true) {
                throw new Error((json && json.message) ? json.message : `Lỗi tải báo cáo (HTTP ${res.status}).`);
            }

            state.data = json.data;
            renderAll();
        } catch (err) {
            if (err && err.name === 'AbortError') return;
            showDateError(err && err.message ? err.message : 'Không thể kết nối máy chủ để lọc dữ liệu.');
        } finally {
            setLoading(false);
        }
    }

    function syncSlicerUI() {
        const f = (state.data && state.data.filters) || {};

        const khoEl = $('bcFilterKho');
        if (khoEl && f.maKho) {
            khoEl.value = f.maKho;
        }
        const tuEl = $('bcTuNgay');
        if (tuEl && f.tuNgay) {
            tuEl.value = f.tuNgay;
        }
        const denEl = $('bcDenNgay');
        if (denEl && f.denNgay) {
            denEl.value = f.denNgay;
        }
        const cmpEl = $('bcComparePrev');
        if (cmpEl && typeof f.comparePrev !== 'undefined') {
            cmpEl.checked = Boolean(f.comparePrev);
        }

        // Quick-range button active highlight
        const today = todayISO();
        document.querySelectorAll('.bc-quick-range[data-days]').forEach((btn) => {
            const days = parseInt(btn.getAttribute('data-days') || '0', 10);
            const expectedTu = days > 0 ? shiftDaysISO(today, -(days - 1)) : '';
            const isActive = days > 0 && f.denNgay === today && f.tuNgay === expectedTu;
            btn.classList.toggle('bg-amber-50', isActive);
            btn.classList.toggle('border-amber-400', isActive);
            btn.classList.toggle('text-amber-700', isActive);
            btn.classList.toggle('font-semibold', isActive);
            btn.classList.toggle('bg-slate-50', !isActive);
            btn.classList.toggle('border-slate-200', !isActive);
            btn.classList.toggle('text-slate-600', !isActive);
        });

        // A4 print metadata
        const scopeLabel = f.tenKhoDangChon || (f.maKho === 'ALL' ? 'Tất cả các kho' : f.maKho) || 'Tất cả các kho';
        const daysText = f.soNgayKy ? ` (${f.soNgayKy} ngày)` : '';
        let meta = `Phạm vi: ${scopeLabel} | Kỳ: ${fmtDateVN(f.tuNgay)} – ${fmtDateVN(f.denNgay)}${daysText}`;
        if (f.comparePrev && f.prevTuNgay && f.prevDenNgay) {
            meta += ` | Kỳ trước: ${fmtDateVN(f.prevTuNgay)} – ${fmtDateVN(f.prevDenNgay)}`;
        }
        const printMetaEl = $('bcPrintMeta');
        if (printMetaEl) printMetaEl.textContent = meta;
    }

    /* ---------------------------------------------------------------------
     * Smart Narrative
     * ------------------------------------------------------------------ */

    function condenseNarrative(text) {
        return String(text || '')
            .replace(/^Lưu lượng\s+/i, '')
            .replace(/^Áp lực kho bãi:\s*/i, '')
            .replace(/^Điểm nóng vận hành:\s*/i, '')
            .replace(/so với kỳ trước/gi, 'vs kỳ trước')
            .replace(/độ phủ tồn kho dự kiến đủ cung ứng/gi, 'đủ cung ứng')
            .replace(/cần ưu tiên xuất FEFO\.?/gi, 'cần ưu tiên FEFO.')
            .trim();
    }

    function renderSmartNarrative() {
        const list = $('bcSmartNarrativeList');
        if (!list) return;
        const items = Array.isArray(state.data && state.data.smartNarrative) ? state.data.smartNarrative : [];
        if (items.length === 0) {
            list.innerHTML = '<li class="text-xs text-slate-500 italic">Chưa đủ dữ liệu phát sinh trong kỳ để tổng hợp nhận định.</li>';
            return;
        }
        const dotColors = ['bg-indigo-500', 'bg-amber-500', 'bg-teal-500'];
        list.innerHTML = items.map((text, idx) => {
            const dot = dotColors[idx % dotColors.length];
            return `
                <li class="flex items-center gap-2 text-xs text-slate-700 leading-snug">
                    <span class="w-1.5 h-1.5 rounded-full ${dot} shrink-0"></span>
                    <span class="truncate" title="${escapeHtml(text)}">${escapeHtml(condenseNarrative(text))}</span>
                </li>
            `;
        }).join('');
    }

    /* ---------------------------------------------------------------------
     * 4 Executive KPI Cards + Sparklines
     * ------------------------------------------------------------------ */

    function setBadge(el, text, tone) {
        if (!el) return;
        const toneMap = {
            teal: 'bg-teal-50 text-teal-700 border-teal-200',
            indigo: 'bg-indigo-50 text-indigo-700 border-indigo-200',
            amber: 'bg-amber-50 text-amber-700 border-amber-200',
            rose: 'bg-rose-50 text-rose-700 border-rose-200',
            slate: 'bg-slate-100 text-slate-600 border-slate-200'
        };
        const cls = toneMap[tone] || toneMap.slate;
        el.className = `inline-flex items-center gap-1 px-2 py-0.5 rounded-full border text-[11px] font-semibold whitespace-nowrap ${cls}`;
        el.textContent = text;
    }

    function renderSparkline(chartKey, domId, values, strokeColor, unitSuffix) {
        const chart = getChart(chartKey, domId);
        if (!chart) return;

        const clean = Array.isArray(values)
            ? values.map((v) => (v === null || v === undefined ? null : Number(v))).filter((v) => v === null || Number.isFinite(v))
            : [];
        const hasPoint = clean.some((v) => v !== null);
        if (!hasPoint) {
            setEmptyChart(chart, 'Không có chuỗi dữ liệu');
            return;
        }

        const xLabels = clean.map((_, idx) => `Mốc ${idx + 1}`);
        chart.setOption({
            animationDuration: 350,
            grid: { left: 4, right: 4, top: 6, bottom: 4 },
            tooltip: {
                trigger: 'axis',
                confine: true,
                backgroundColor: 'rgba(15, 23, 42, 0.92)',
                borderWidth: 0,
                padding: [4, 8],
                textStyle: { color: '#F8FAFC', fontSize: 11 },
                formatter: (params) => {
                    const p = Array.isArray(params) ? params[0] : params;
                    if (!p || p.value === null || p.value === undefined) return '';
                    return `${escapeHtml(p.name)}: <b>${fmtDec(p.value, 2)}${escapeHtml(unitSuffix)}</b>`;
                }
            },
            xAxis: { type: 'category', show: false, boundaryGap: false, data: xLabels },
            yAxis: { type: 'value', show: false, scale: true },
            series: [{
                type: 'line',
                data: clean,
                smooth: 0.3,
                showSymbol: false,
                symbolSize: 5,
                connectNulls: true,
                lineStyle: { color: strokeColor, width: 2 },
                itemStyle: { color: strokeColor },
                areaStyle: {
                    color: {
                        type: 'linear',
                        x: 0, y: 0, x2: 0, y2: 1,
                        colorStops: [
                            { offset: 0, color: strokeColor + '33' },
                            { offset: 1, color: strokeColor + '03' }
                        ]
                    }
                }
            }]
        }, true);
    }

    function renderQcSpark(qc) {
        const chart = getChart('sparkQc', 'bcSparkQc');
        if (!chart) return;

        const nccTotal = toNum(qc.nccTotal, 0);
        const sxTotal = toNum(qc.sxTotal, 0);
        if (nccTotal === 0 && sxTotal === 0) {
            setEmptyChart(chart, 'Chưa có lô kiểm định');
            return;
        }

        const nccRate = nccTotal > 0 ? Math.min(100, Math.max(0, toNum(qc.nccPassRate, 0))) : 0;
        const sxRate = sxTotal > 0 ? Math.min(100, Math.max(0, toNum(qc.sxPassRate, 0))) : 0;

        chart.setOption({
            animationDuration: 350,
            grid: { left: 54, right: 44, top: 4, bottom: 4 },
            tooltip: {
                trigger: 'axis',
                axisPointer: { type: 'none' },
                confine: true,
                backgroundColor: 'rgba(15, 23, 42, 0.92)',
                borderWidth: 0,
                padding: [5, 8],
                textStyle: { color: '#F8FAFC', fontSize: 11 },
                formatter: (params) => {
                    const p = Array.isArray(params) ? params[0] : params;
                    if (!p) return '';
                    const isNcc = p.dataIndex === 0;
                    const cnt = isNcc ? nccTotal : sxTotal;
                    const lbl = isNcc ? 'QC NCC' : 'QC Sản xuất';
                    if (cnt === 0) return `${lbl}: Chưa phát sinh kiểm định`;
                    return `${lbl}: <b>${fmtDec(p.value, 1)}%</b> (${fmtNum(cnt)} lô)`;
                }
            },
            xAxis: { type: 'value', min: 0, max: 100, show: false },
            yAxis: {
                type: 'category',
                inverse: true,
                data: ['QC NCC', 'QC SX'],
                axisLine: { show: false },
                axisTick: { show: false },
                axisLabel: { color: COLORS.textMuted, fontSize: 10, fontWeight: 600 }
            },
            series: [{
                type: 'bar',
                barWidth: 8,
                showBackground: true,
                backgroundStyle: { color: '#F1F5F9', borderRadius: 4 },
                data: [
                    {
                        value: nccRate,
                        itemStyle: { color: nccTotal > 0 ? COLORS.teal : '#CBD5E1', borderRadius: 4 }
                    },
                    {
                        value: sxRate,
                        itemStyle: { color: sxTotal > 0 ? COLORS.indigo : '#CBD5E1', borderRadius: 4 }
                    }
                ],
                label: {
                    show: true,
                    position: 'right',
                    fontSize: 10,
                    fontWeight: 600,
                    color: COLORS.textDark,
                    formatter: (p) => {
                        const cnt = p.dataIndex === 0 ? nccTotal : sxTotal;
                        return cnt > 0 ? `${fmtDec(p.value, 1)}%` : '—';
                    }
                }
            }]
        }, true);
    }

    function renderKPIs() {
        const d = state.data || {};
        const kpis = d.kpis || {};
        const comparePrev = Boolean(d.filters && d.filters.comparePrev);

        // 1. Tổng Nhập – Xuất trong kỳ
        const dio = kpis.dio || {};
        const dioValEl = $('bcKpiDioVal');
        const dioSubEl = $('bcKpiDioSub');
        const dioBadgeEl = $('bcKpiDioBadge');
        const nxBarNhap = $('bcNxBarNhap');
        const nxBarXuat = $('bcNxBarXuat');

        const tongNhapKy = toNum(dio.tongNhapKy, 0);
        const tongXuatKy = toNum(dio.tongXuatKy, 0);
        const tongLuuChuyen = tongNhapKy + tongXuatKy;
        const nhapPct = tongLuuChuyen > 0 ? (tongNhapKy / tongLuuChuyen) * 100 : 0;
        const xuatPct = tongLuuChuyen > 0 ? (tongXuatKy / tongLuuChuyen) * 100 : 0;

        if (dioValEl) {
            dioValEl.textContent = `${fmtNum(tongNhapKy, 0)} / ${fmtNum(tongXuatKy, 0)}`;
        }
        if (dioBadgeEl) {
            setBadge(dioBadgeEl, `TB ${fmtDec(dio.xuatTBNgay, 1)}/n`, 'indigo');
        }
        if (dioSubEl) {
            dioSubEl.textContent = `Tồn hiện tại: ${fmtCompact(dio.tongTonHienTai)}`;
        }
        if (nxBarNhap) {
            nxBarNhap.style.width = `${nhapPct}%`;
            nxBarNhap.title = `Nhập kho: ${fmtNum(tongNhapKy, 0)} (${fmtDec(nhapPct, 1)}%)`;
        }
        if (nxBarXuat) {
            nxBarXuat.style.width = `${xuatPct}%`;
            nxBarXuat.title = `Xuất kho: ${fmtNum(tongXuatKy, 0)} (${fmtDec(xuatPct, 1)}%)`;
        }

        // 2. Shelf Life Health (FEFO)
        const hsd = kpis.shelfLifeHealth || {};
        const hsdValEl = $('bcKpiHsdVal');
        const hsdBadgeEl = $('bcKpiHsdBadge');
        const hsdSubEl = $('bcKpiHsdSub');
        const safeBar = $('bcHsdBarSafe');
        const riskBar = $('bcHsdBarRisk');

        const safePct = Math.min(100, Math.max(0, toNum(hsd.safePercent, 0)));
        const riskPct = Math.min(100, Math.max(0, toNum(hsd.riskPercent, 0)));

        if (hsdValEl) {
            hsdValEl.textContent = toNum(hsd.tongSlTon, 0) > 0 ? `${fmtDec(safePct, 1)}%` : '—';
        }
        if (hsdBadgeEl) {
            const quaHan = toNum(hsd.soLoQuaHan, 0);
            const khanCap = toNum(hsd.soLoKhanCap, 0);
            const canHan = toNum(hsd.soLoCanHan, 0);
            if (quaHan > 0) {
                setBadge(hsdBadgeEl, `${fmtNum(quaHan)} lô quá hạn`, 'rose');
            } else if (khanCap > 0) {
                setBadge(hsdBadgeEl, `${fmtNum(khanCap)} lô khẩn cấp`, 'amber');
            } else if (canHan > 0) {
                setBadge(hsdBadgeEl, `${fmtNum(canHan)} lô cận hạn`, 'amber');
            } else {
                setBadge(hsdBadgeEl, 'An toàn FEFO', 'teal');
            }
        }
        if (hsdSubEl) {
            hsdSubEl.textContent = `An toàn: ${fmtCompact(hsd.slAnToan)} · Rủi ro: ${fmtCompact(hsd.slRuiRo)}`;
        }
        if (safeBar) {
            safeBar.style.width = `${safePct}%`;
            safeBar.title = `An toàn (>30 ngày): ${fmtDec(safePct, 1)}% (${fmtNum(hsd.slAnToan)})`;
        }
        if (riskBar) {
            riskBar.style.width = `${riskPct}%`;
            riskBar.title = `Cận hạn / Quá hạn (≤30 ngày): ${fmtDec(riskPct, 1)}% (${fmtNum(hsd.slRuiRo)})`;
        }

        // 3. QC Pass Rate
        const qc = kpis.qcPassRate || {};
        const qcValEl = $('bcKpiQcVal');
        const qcBadgeEl = $('bcKpiQcBadge');
        const qcSubEl = $('bcKpiQcSub');
        const totalLots = toNum(qc.totalLots, 0);

        if (qcValEl) {
            qcValEl.textContent = totalLots > 0 ? `${fmtDec(qc.passRate, 1)}%` : '—';
        }
        if (qcBadgeEl) {
            if (totalLots === 0) {
                setBadge(qcBadgeEl, 'Chưa có kiểm định', 'slate');
            } else if (comparePrev && qc.deltaPercent !== null && qc.deltaPercent !== undefined && Number.isFinite(Number(qc.deltaPercent))) {
                const delta = Number(qc.deltaPercent);
                if (delta > 0.05) {
                    setBadge(qcBadgeEl, `▲ +${fmtDec(delta, 1)}%`, 'teal');
                } else if (delta < -0.05) {
                    setBadge(qcBadgeEl, `▼ ${fmtDec(delta, 1)}%`, 'rose');
                } else {
                    setBadge(qcBadgeEl, 'Không đổi', 'slate');
                }
            } else {
                setBadge(qcBadgeEl, `${fmtNum(qc.passedLots)}/${fmtNum(totalLots)} lô đạt`, 'teal');
            }
        }
        if (qcSubEl) {
            const nccStr = toNum(qc.nccTotal, 0) > 0 ? `${fmtDec(qc.nccPassRate, 1)}%` : '—';
            const sxStr = toNum(qc.sxTotal, 0) > 0 ? `${fmtDec(qc.sxPassRate, 1)}%` : '—';
            qcSubEl.textContent = `Đạt ${fmtNum(qc.passedLots)}/${fmtNum(totalLots)} lô · NCC ${nccStr} · SX ${sxStr}`;
        }
        renderQcSpark(qc);

        // 4. Shrinkage Rate
        const shrink = kpis.shrinkageRate || {};
        const shrinkValEl = $('bcKpiShrinkVal');
        const shrinkBadgeEl = $('bcKpiShrinkBadge');
        const shrinkSubEl = $('bcKpiShrinkSub');
        const threshold = toNum(shrink.threshold, 2.0);
        const isOver = Boolean(shrink.isOverThreshold);

        if (shrinkValEl) {
            shrinkValEl.textContent = (shrink.rate !== null && shrink.rate !== undefined && Number.isFinite(Number(shrink.rate)))
                ? `${fmtDec(shrink.rate, 2)}%`
                : '—';
        }
        if (shrinkBadgeEl) {
            if (isOver) {
                setBadge(shrinkBadgeEl, `Vượt ngưỡng ${fmtDec(threshold, 1)}%`, 'rose');
            } else if (comparePrev && shrink.deltaPercent !== null && shrink.deltaPercent !== undefined && Number.isFinite(Number(shrink.deltaPercent))) {
                const delta = Number(shrink.deltaPercent);
                if (delta < -0.01) {
                    setBadge(shrinkBadgeEl, `▼ ${fmtDec(Math.abs(delta), 2)}%`, 'teal');
                } else if (delta > 0.01) {
                    setBadge(shrinkBadgeEl, `▲ +${fmtDec(delta, 2)}%`, 'amber');
                } else {
                    setBadge(shrinkBadgeEl, `≤ ${fmtDec(threshold, 1)}%`, 'teal');
                }
            } else {
                setBadge(shrinkBadgeEl, `Trong ngưỡng ≤ ${fmtDec(threshold, 1)}%`, 'teal');
            }
        }
        if (shrinkSubEl) {
            shrinkSubEl.textContent = `Hỏng ${fmtCompact(shrink.slHong)} · Hủy ${fmtCompact(shrink.slTieuHuy)} · Lệch âm ${fmtCompact(shrink.slLechAmKiemKe)}`;
        }
        const slHong = Math.max(0, toNum(shrink.slHong, 0));
        const slHuy = Math.max(0, toNum(shrink.slTieuHuy, 0));
        const slLech = Math.max(0, toNum(shrink.slLechAmKiemKe, 0));
        const tongHaoHut = slHong + slHuy + slLech;
        const hongPct = tongHaoHut > 0 ? (slHong / tongHaoHut) * 100 : 0;
        const huyPct = tongHaoHut > 0 ? (slHuy / tongHaoHut) * 100 : 0;
        const lechPct = tongHaoHut > 0 ? (slLech / tongHaoHut) * 100 : 0;

        const barHong = $('bcShrinkBarHong');
        const barHuy = $('bcShrinkBarHuy');
        const barLech = $('bcShrinkBarLech');
        if (barHong) {
            barHong.style.width = `${hongPct}%`;
            barHong.title = `Hỏng: ${fmtNum(slHong, 0)} (${fmtDec(hongPct, 1)}%)`;
        }
        if (barHuy) {
            barHuy.style.width = `${huyPct}%`;
            barHuy.title = `Hủy: ${fmtNum(slHuy, 0)} (${fmtDec(huyPct, 1)}%)`;
        }
        if (barLech) {
            barLech.style.width = `${lechPct}%`;
            barLech.title = `Lệch âm: ${fmtNum(slLech, 0)} (${fmtDec(lechPct, 1)}%)`;
        }
    }

    /* ---------------------------------------------------------------------
     * Chart 1: Combo Trend + 7-Day Regression Forecast
     * ------------------------------------------------------------------ */

    function updateTrendModeButtons() {
        document.querySelectorAll('.bc-trend-mode[data-mode]').forEach((btn) => {
            const mode = btn.getAttribute('data-mode');
            const active = mode === state.trendMode;
            btn.classList.remove('bg-white', 'text-indigo-600', 'border-indigo-600', 'border-slate-200');
            btn.classList.toggle('bg-indigo-600', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('font-semibold', active);
            btn.classList.toggle('shadow-sm', active);
            btn.classList.toggle('bg-transparent', !active);
            btn.classList.toggle('text-slate-600', !active);
            btn.classList.toggle('font-medium', !active);
        });
    }

    function renderChartTrend() {
        updateTrendModeButtons();
        const chart = getChart('trend', 'bcChartTrend');
        const footer = $('bcTrendFooter');
        if (!chart) return;

        const tf = (state.data && state.data.trendForecast) || {};
        const actual = Array.isArray(tf.series) ? tf.series : [];
        const mode = state.trendMode;

        if (actual.length === 0) {
            setEmptyChart(chart, 'Chưa có dữ liệu nhập – xuất kho trong kỳ đã chọn');
            if (footer) footer.innerHTML = '<span>Không có phát sinh nhập – xuất trong kỳ.</span>';
            return;
        }

        const dates = actual.map((d) => d.ngay);

        const actualMeta = actual.map((d) => {
            if (mode === 'nl') {
                return { nhap: toNum(d.nhapNL, 0), xuat: toNum(d.xuatNL, 0), soPhieuNhap: d.soPhieuNhap, soPhieuXuat: d.soPhieuXuat };
            }
            if (mode === 'tp') {
                return { nhap: toNum(d.nhapTP, 0), xuat: toNum(d.xuatTP, 0), soPhieuNhap: d.soPhieuNhap, soPhieuXuat: d.soPhieuXuat };
            }
            return { nhap: toNum(d.tongNhap, 0), xuat: toNum(d.tongXuat, 0), soPhieuNhap: d.soPhieuNhap, soPhieuXuat: d.soPhieuXuat };
        });

        const totalLen = dates.length;
        const nhapActualSeries = actualMeta.map((m) => m.nhap);
        const xuatActualSeries = actualMeta.map((m) => m.xuat);

        const seriesList = [
            {
                name: 'Nhập kho',
                type: 'bar',
                data: nhapActualSeries,
                barWidth: 'auto',
                barMaxWidth: 18,
                itemStyle: { color: COLORS.teal, borderRadius: [3, 3, 0, 0] }
            },
            {
                name: 'Xuất kho',
                type: 'bar',
                data: xuatActualSeries,
                barWidth: 'auto',
                barMaxWidth: 18,
                itemStyle: { color: COLORS.indigo, borderRadius: [3, 3, 0, 0] }
            }
        ];

        const startZoomPct = totalLen > 45 ? Math.round(((totalLen - 45) / totalLen) * 100) : 0;

        chart.setOption({
            animationDuration: 400,
            grid: { left: 48, right: 20, top: 38, bottom: 52, containLabel: true },
            legend: {
                top: 2,
                right: 4,
                itemWidth: 12,
                itemHeight: 8,
                textStyle: { fontSize: 11, color: COLORS.textMuted }
            },
            tooltip: {
                trigger: 'axis',
                axisPointer: { type: 'shadow' },
                backgroundColor: 'rgba(15, 23, 42, 0.94)',
                borderWidth: 0,
                padding: [8, 10],
                textStyle: { color: '#F8FAFC', fontSize: 12 },
                formatter: (params) => {
                    const list = Array.isArray(params) ? params : [params];
                    if (list.length === 0) return '';
                    const idx = list[0].dataIndex;
                    const dateStr = dates[idx];
                    const am = actualMeta[idx];
                    const docInfo = (am.soPhieuNhap !== undefined || am.soPhieuXuat !== undefined)
                        ? `<div style="margin-top:4px;font-size:11px;color:#CBD5E1;">Chứng từ: ${fmtNum(am.soPhieuNhap)} phiếu nhập · ${fmtNum(am.soPhieuXuat)} phiếu xuất</div>`
                        : '';
                    return `
                        <div style="font-weight:700;margin-bottom:4px;">${escapeHtml(fmtDateVN(dateStr))}</div>
                        <div><span style="display:inline-block;width:8px;height:8px;border-radius:2px;background:${COLORS.teal};margin-right:6px;"></span>Nhập kho: <b>${fmtNum(am.nhap, 0)}</b></div>
                        <div><span style="display:inline-block;width:8px;height:8px;border-radius:2px;background:${COLORS.indigo};margin-right:6px;"></span>Xuất kho: <b>${fmtNum(am.xuat, 0)}</b></div>
                        ${docInfo}
                    `;
                }
            },
            xAxis: {
                type: 'category',
                data: dates,
                axisLine: { lineStyle: { color: COLORS.gridBorder } },
                axisTick: { show: false },
                axisLabel: {
                    color: COLORS.textMuted,
                    fontSize: 10,
                    formatter: (val) => fmtShortDate(val)
                }
            },
            yAxis: {
                type: 'value',
                min: 0,
                splitLine: { lineStyle: { color: '#F1F5F9', type: 'dashed' } },
                axisLabel: {
                    color: COLORS.textMuted,
                    fontSize: 10,
                    formatter: (val) => fmtCompact(val)
                }
            },
            dataZoom: [
                { type: 'inside', xAxisIndex: 0, start: startZoomPct, end: 100 },
                {
                    type: 'slider',
                    xAxisIndex: 0,
                    height: 18,
                    bottom: 4,
                    start: startZoomPct,
                    end: 100,
                    borderColor: COLORS.gridBorder,
                    fillerColor: 'rgba(37, 99, 235, 0.10)',
                    handleStyle: { color: COLORS.indigo },
                    labelFormatter: (_, str) => fmtShortDate(str)
                }
            ],
            series: seriesList
        }, true);

        if (footer) {
            const sumNhap = actualMeta.reduce((acc, r) => acc + r.nhap, 0);
            const sumXuat = actualMeta.reduce((acc, r) => acc + r.xuat, 0);
            const avgNhapMode = actual.length > 0 ? sumNhap / actual.length : 0;
            const avgXuatMode = actual.length > 0 ? sumXuat / actual.length : 0;
            const modeLabel = mode === 'nl' ? 'Nguyên liệu' : (mode === 'tp' ? 'Thành phẩm' : 'Tất cả');
            const avgText = ` · TB/ngày: Nhập ${fmtCompact(avgNhapMode)} | Xuất ${fmtCompact(avgXuatMode)}`;
            footer.innerHTML = `
                <span>Chế độ: <strong class="text-slate-700">${escapeHtml(modeLabel)}</strong>${escapeHtml(avgText)}</span>
                <span>Tổng kỳ: Nhập <strong class="text-teal-700">${fmtCompact(sumNhap)}</strong> / Xuất <strong class="text-indigo-700">${fmtCompact(sumXuat)}</strong></span>
            `;
        }
    }

    /* ---------------------------------------------------------------------
     * Chart 2: Warehouse Capacity Pressure (Horizontal Bar + Cross-Filter)
     * ------------------------------------------------------------------ */

    function renderChartWarehouse() {
        const chart = getChart('warehouse', 'bcChartWarehouse');
        const footer = $('bcWarehouseFooter');
        if (!chart) return;

        const list = Array.isArray(state.data && state.data.warehousePressure) ? state.data.warehousePressure : [];
        const activeKho = (state.data && state.data.filters && state.data.filters.maKho) || 'ALL';

        if (list.length === 0) {
            setEmptyChart(chart, 'Không có dữ liệu sức chứa kho');
            if (footer) footer.innerHTML = '<span>Chưa có danh mục kho khả dụng.</span>';
            return;
        }

        const categories = list.map((w) => w.tenKho || w.maKho);
        const seriesData = list.map((w) => {
            const pct = Math.max(0, toNum(w.tyLeLapDay, 0));
            const baseColor = pct >= 85 ? COLORS.rose : (pct >= 70 ? COLORS.amber : COLORS.indigo);
            const isSelected = activeKho !== 'ALL' && activeKho === w.maKho;
            const isDimmed = activeKho !== 'ALL' && activeKho !== w.maKho;
            const isInside = pct >= 55;

            return {
                value: pct,
                raw: w,
                label: {
                    position: isInside ? 'insideRight' : 'right',
                    color: isInside ? '#FFFFFF' : COLORS.textDark,
                    fontWeight: isInside ? 600 : 500
                },
                itemStyle: {
                    color: baseColor,
                    borderRadius: [0, 4, 4, 0],
                    opacity: isDimmed ? 0.42 : 1,
                    borderColor: isSelected ? COLORS.textDark : 'transparent',
                    borderWidth: isSelected ? 2 : 0
                }
            };
        });

        chart.setOption({
            animationDuration: 350,
            grid: { left: 16, right: 36, top: 30, bottom: 16, containLabel: true },
            tooltip: {
                trigger: 'axis',
                axisPointer: { type: 'shadow' },
                confine: true,
                backgroundColor: 'rgba(15, 23, 42, 0.94)',
                borderWidth: 0,
                padding: [8, 10],
                textStyle: { color: '#F8FAFC', fontSize: 12 },
                formatter: (params) => {
                    const p = Array.isArray(params) ? params[0] : params;
                    const w = p && p.data && p.data.raw;
                    if (!w) return '';
                    return `
                        <div style="font-weight:700;margin-bottom:4px;">${escapeHtml(w.tenKho)} (${escapeHtml(w.maKho)})</div>
                        <div style="font-size:11px;color:#CBD5E1;margin-bottom:4px;">${escapeHtml(w.loaiKho)} · ${escapeHtml(w.trangThai)}</div>
                        <div>Lấp đầy: <b>${fmtDec(w.tyLeLapDay, 1)}%</b> (${fmtNum(w.sucChuaHienTai)} / ${fmtNum(w.sucChuaToiDa)})</div>
                        <div>Nhập TB: <b>${fmtDec(w.nhapTBNgay, 1)}</b>/n · Xuất TB: <b>${fmtDec(w.xuatTBNgay, 1)}</b>/n</div>
                        <div style="margin-top:5px;font-size:11px;color:#93C5FD;">Nhấp để ${activeKho === w.maKho ? 'bỏ lọc kho này' : 'lọc chéo toàn Dashboard theo kho'}</div>
                    `;
                }
            },
            xAxis: {
                type: 'value',
                min: 0,
                max: (val) => Math.max(100, Math.ceil((val.max || 100) / 10) * 10),
                splitLine: { lineStyle: { color: '#F1F5F9', type: 'dashed' } },
                axisLabel: { color: COLORS.textMuted, fontSize: 10, formatter: '{value}%' }
            },
            yAxis: {
                type: 'category',
                inverse: true,
                data: categories,
                axisLine: { lineStyle: { color: COLORS.gridBorder } },
                axisTick: { show: false },
                axisLabel: {
                    color: COLORS.textDark,
                    fontSize: 11,
                    fontWeight: 600,
                    width: 170,
                    overflow: 'none'
                }
            },
            series: [{
                name: 'Tỷ lệ lấp đầy',
                type: 'bar',
                barMaxWidth: 20,
                cursor: 'pointer',
                data: seriesData,
                label: {
                    show: true,
                    position: 'right',
                    fontSize: 11,
                    color: COLORS.textDark,
                    formatter: (p) => {
                        const w = p.data && p.data.raw;
                        if (!w) return '';
                        const pctText = `${fmtDec(w.tyLeLapDay, 1)}%`;
                        if (w.trangThai && w.trangThai !== 'Hoạt động') {
                            return `${pctText} (${w.trangThai})`;
                        }
                        return pctText;
                    }
                },
                markLine: {
                    symbol: ['none', 'none'],
                    silent: true,
                    lineStyle: { color: COLORS.amber, width: 1.5, type: 'dashed' },
                    label: {
                        show: true,
                        position: 'start',
                        distance: 4,
                        formatter: 'Ngưỡng 85%',
                        color: COLORS.amber,
                        fontSize: 10,
                        fontWeight: 700
                    },
                    data: [{ xAxis: 85 }]
                }
            }]
        }, true);

        chart.off('click');
        chart.on('click', (params) => {
            const w = params && params.data && params.data.raw;
            if (!w || !w.maKho) return;
            const nextKho = (activeKho === w.maKho) ? 'ALL' : w.maKho;
            const khoEl = $('bcFilterKho');
            if (khoEl) khoEl.value = nextKho;
            applyFilter({ maKho: nextKho });
        });

        if (footer) {
            const over85 = list.filter((w) => toNum(w.tyLeLapDay, 0) >= 85).length;
            const totalCur = list.reduce((acc, w) => acc + toNum(w.sucChuaHienTai, 0), 0);
            const totalMax = list.reduce((acc, w) => acc + toNum(w.sucChuaToiDa, 0), 0);
            const overallPct = totalMax > 0 ? (totalCur / totalMax) * 100 : 0;
            footer.innerHTML = `
                <span>Toàn hệ thống: <strong class="text-slate-700">${fmtDec(overallPct, 1)}%</strong> · Kho ≥ 85%: <strong class="${over85 > 0 ? 'text-rose-600' : 'text-teal-700'}">${over85}/${list.length}</strong></span>
                <span class="text-slate-400">Nhấp thanh kho để lọc chéo</span>
            `;
        }
    }

    /* ---------------------------------------------------------------------
     * Chart 3: FEFO Aging Donut Chart + Drill-Through
     * ------------------------------------------------------------------ */

    function updateFefoModeButtons() {
        document.querySelectorAll('.bc-fefo-mode[data-mode]').forEach((btn) => {
            const mode = btn.getAttribute('data-mode');
            const active = mode === state.fefoMode;
            btn.classList.remove('bg-white', 'text-indigo-600', 'border-indigo-600', 'border-slate-200');
            btn.classList.toggle('bg-indigo-600', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('font-semibold', active);
            btn.classList.toggle('shadow-sm', active);
            btn.classList.toggle('bg-transparent', !active);
            btn.classList.toggle('text-slate-600', !active);
            btn.classList.toggle('font-medium', !active);
        });
    }

    function renderChartFefo() {
        updateFefoModeButtons();
        const chart = getChart('fefo', 'bcChartFefo');
        if (!chart) return;

        const fefo = (state.data && state.data.fefoAging) || {};
        const nl = fefo.NguyenLieu || {};
        const tp = fefo.ThanhPham || {};
        const mode = state.fefoMode;
        const buckets = ['quaHan', 'khanCap14', 'canHan30', 'anToan'];

        const modeLabel = mode === 'nl' ? 'Nguyên liệu' : (mode === 'tp' ? 'Thành phẩm' : 'Tất cả');
        const modeLoaiFilter = mode === 'nl' ? 'Nguyên liệu' : (mode === 'tp' ? 'Thành phẩm' : 'ALL');

        let totalSL = 0;
        let totalLots = 0;
        const pieData = buckets.map((bKey) => {
            const meta = FEFO_META[bKey];
            const nlB = (nl && nl[bKey]) || { sl: 0, soLo: 0 };
            const tpB = (tp && tp[bKey]) || { sl: 0, soLo: 0 };
            let sl = 0;
            let soLo = 0;
            if (mode === 'nl') {
                sl = toNum(nlB.sl, 0);
                soLo = toNum(nlB.soLo, 0);
            } else if (mode === 'tp') {
                sl = toNum(tpB.sl, 0);
                soLo = toNum(tpB.soLo, 0);
            } else {
                sl = toNum(nlB.sl, 0) + toNum(tpB.sl, 0);
                soLo = toNum(nlB.soLo, 0) + toNum(tpB.soLo, 0);
            }
            totalSL += sl;
            totalLots += soLo;
            return {
                name: meta.label,
                value: sl,
                sl,
                soLo,
                nhomHSD: bKey,
                bucketLabel: meta.label,
                loaiHangFilter: modeLoaiFilter,
                loaiHangLabel: modeLabel,
                itemStyle: { color: meta.color },
                label: { show: sl > 0 },
                labelLine: { show: sl > 0 }
            };
        });

        if (totalSL <= 0) {
            setEmptyChart(chart, 'Không có lô tồn kho có hạn sử dụng');
            return;
        }

        pieData.forEach((item) => {
            item.tongSL = totalSL;
            item.pct = totalSL > 0 ? (item.sl / totalSL) * 100 : 0;
        });

        chart.setOption({
            animationDuration: 350,
            legend: {
                bottom: 0,
                left: 'center',
                icon: 'roundRect',
                itemWidth: 10,
                itemHeight: 10,
                itemGap: 12,
                textStyle: { fontSize: 11, color: COLORS.textMuted }
            },
            tooltip: {
                trigger: 'item',
                confine: true,
                backgroundColor: 'rgba(15, 23, 42, 0.94)',
                borderWidth: 0,
                padding: [8, 10],
                textStyle: { color: '#F8FAFC', fontSize: 12 },
                formatter: (p) => {
                    const d = p.data || {};
                    return `
                        <div style="font-weight:700;margin-bottom:4px;">${escapeHtml(d.loaiHangLabel)} — ${escapeHtml(d.bucketLabel)}</div>
                        <div>Tỷ trọng: <b>${fmtDec(d.pct, 1)}%</b></div>
                        <div>Số lượng tồn: <b>${fmtNum(d.sl)}</b> / ${fmtNum(d.tongSL)}</div>
                        <div>Số lô hàng: <b>${fmtNum(d.soLo)} lô</b></div>
                        <div style="margin-top:5px;font-size:11px;color:#93C5FD;">Nhấp để xem chi tiết các lô</div>
                    `;
                }
            },
            graphic: [{
                type: 'group',
                left: 'center',
                top: '39%',
                children: [
                    {
                        type: 'text',
                        left: 'center',
                        top: 0,
                        style: {
                            text: `${fmtNum(totalLots)} lô`,
                            fill: COLORS.textDark,
                            font: '700 20px Inter, system-ui, -apple-system, sans-serif',
                            textAlign: 'center'
                        }
                    },
                    {
                        type: 'text',
                        left: 'center',
                        top: 25,
                        style: {
                            text: 'Tổng lô tồn',
                            fill: COLORS.textMuted,
                            font: '500 11px Inter, system-ui, -apple-system, sans-serif',
                            textAlign: 'center'
                        }
                    }
                ]
            }],
            series: [{
                name: 'Phân bổ hạn sử dụng',
                type: 'pie',
                radius: ['52%', '76%'],
                center: ['50%', '45%'],
                avoidLabelOverlap: true,
                cursor: 'pointer',
                itemStyle: {
                    borderRadius: 6,
                    borderColor: '#FFFFFF',
                    borderWidth: 2
                },
                label: {
                    fontSize: 11,
                    fontWeight: 600,
                    color: COLORS.textDark,
                    formatter: (p) => (p.percent > 0 ? `${fmtDec(p.percent, 1)}%` : '')
                },
                labelLine: {
                    length: 10,
                    length2: 8
                },
                data: pieData
            }]
        }, true);

        chart.off('click');
        chart.on('click', (params) => {
            const d = params && params.data;
            if (!d || !d.nhomHSD) return;
            openFefoDrawer(d.loaiHangFilter || 'ALL', d.nhomHSD, d.bucketLabel);
        });
    }

    /* ---------------------------------------------------------------------
     * Chart 4: Risk & Shrinkage Pareto + Drill-Through
     * ------------------------------------------------------------------ */

    function renderChartRisk() {
        const chart = getChart('risk', 'bcChartRisk');
        if (!chart) return;

        const list = Array.isArray(state.data && state.data.riskPareto) ? state.data.riskPareto : [];
        const hasAny = list.some((r) => toNum(r.tongSL, 0) > 0 || toNum(r.soHoSo, 0) > 0);

        if (list.length === 0 || !hasAny) {
            setEmptyChart(chart, 'Chưa ghi nhận chênh lệch, hàng hỏng hoặc tiêu hủy trong kỳ');
            return;
        }

        const categories = list.map((r) => r.nhom);

        chart.setOption({
            animationDuration: 350,
            grid: { left: 10, right: 56, top: 36, bottom: 16, containLabel: true },
            legend: {
                top: 2,
                right: 4,
                itemWidth: 11,
                itemHeight: 8,
                textStyle: { fontSize: 11, color: COLORS.textMuted }
            },
            tooltip: {
                trigger: 'axis',
                axisPointer: { type: 'shadow' },
                confine: true,
                backgroundColor: 'rgba(15, 23, 42, 0.94)',
                borderWidth: 0,
                padding: [8, 10],
                textStyle: { color: '#F8FAFC', fontSize: 12 },
                formatter: (params) => {
                    const arr = Array.isArray(params) ? params : [params];
                    const raw = arr[0] && arr[0].data && arr[0].data.raw;
                    if (!raw) return '';
                    return `
                        <div style="font-weight:700;margin-bottom:4px;">${escapeHtml(raw.nhom)}</div>
                        <div><span style="display:inline-block;width:8px;height:8px;border-radius:2px;background:${COLORS.indigo};margin-right:6px;"></span>Đã xử lý: <b>${fmtNum(raw.slDaXuLy)}</b></div>
                        <div><span style="display:inline-block;width:8px;height:8px;border-radius:2px;background:${COLORS.amber};margin-right:6px;"></span>Chờ xử lý: <b>${fmtNum(raw.slChoXuLy)}</b></div>
                        <div style="margin-top:3px;border-top:1px solid rgba(255,255,255,0.12);padding-top:3px;">Tổng SL ảnh hưởng: <b>${fmtNum(raw.tongSL)}</b> (${fmtNum(raw.soHoSo)} hồ sơ)</div>
                        <div style="margin-top:5px;font-size:11px;color:#93C5FD;">Nhấp thanh để xem chi tiết chứng từ</div>
                    `;
                }
            },
            xAxis: {
                type: 'value',
                splitLine: { lineStyle: { color: '#F1F5F9', type: 'dashed' } },
                axisLabel: { color: COLORS.textMuted, fontSize: 10, formatter: (v) => fmtCompact(v) }
            },
            yAxis: {
                type: 'category',
                inverse: true,
                data: categories,
                axisLine: { lineStyle: { color: COLORS.gridBorder } },
                axisTick: { show: false },
                axisLabel: { color: COLORS.textDark, fontSize: 11, fontWeight: 600 }
            },
            series: [
                {
                    name: 'Đã xử lý',
                    type: 'bar',
                    stack: 'risk',
                    barMaxWidth: 20,
                    cursor: 'pointer',
                    itemStyle: { color: COLORS.indigo },
                    data: list.map((r) => ({ value: toNum(r.slDaXuLy, 0), raw: r }))
                },
                {
                    name: 'Chờ xử lý',
                    type: 'bar',
                    stack: 'risk',
                    barMaxWidth: 20,
                    cursor: 'pointer',
                    itemStyle: { color: COLORS.amber, borderRadius: [0, 4, 4, 0] },
                    label: {
                        show: true,
                        position: 'right',
                        fontSize: 10,
                        fontWeight: 600,
                        color: COLORS.textDark,
                        formatter: (p) => {
                            const raw = p.data && p.data.raw;
                            if (!raw) return '';
                            return `${fmtCompact(raw.tongSL)} (${fmtNum(raw.soHoSo)} hs)`;
                        }
                    },
                    data: list.map((r) => ({ value: toNum(r.slChoXuLy, 0), raw: r }))
                }
            ]
        }, true);

        chart.off('click');
        chart.on('click', (params) => {
            const raw = params && params.data && params.data.raw;
            if (!raw || !raw.key) return;
            openRiskDrawer(raw.key, raw.nhom, params.seriesName || '');
        });
    }

    /* ---------------------------------------------------------------------
     * Top Exported Items Table (Merged TP + NL, 3 compact columns)
     * ------------------------------------------------------------------ */

    function renderTopExportTable() {
        const tbody = $('bcTopExportTableBody');
        const footer = $('bcTopExportFooter');
        if (!tbody) return;

        const items = Array.isArray(state.data && state.data.topExportItems)
            ? state.data.topExportItems
            : [];

        if (items.length === 0) {
            tbody.innerHTML = '<tr><td colspan="3" class="py-12 text-center text-slate-400">Chưa có dữ liệu xuất kho trong kỳ đã chọn</td></tr>';
            if (footer) {
                footer.innerHTML = '<span>Phát sinh xuất: <strong class="text-slate-700">0 mặt hàng</strong></span>';
            }
            return;
        }

        const maxExport = Math.max(...items.map((i) => toNum(i.tongXuat, 0)), 1);

        tbody.innerHTML = items.map((item) => {
            const tongXuat = toNum(item.tongXuat, 0);
            const soPhieu = toNum(item.soPhieu, 0);
            const tonHienTai = toNum(item.tonHienTai, 0);
            const barPct = Math.min(100, Math.max(4, (tongXuat / maxExport) * 100));
            const isNL = item.loai === 'Nguyên liệu';
            const barColor = isNL ? 'bg-teal-600' : 'bg-indigo-600';
            const dvt = item.donViTinh ? ` <span class="text-[10px] text-slate-400 font-normal">${escapeHtml(item.donViTinh)}</span>` : '';

            return `
                <tr class="hover:bg-slate-50 transition-colors">
                    <td class="py-2 px-2 align-middle">
                        <div class="font-semibold text-slate-800 leading-snug">${escapeHtml(item.ten || item.ma)}</div>
                        <div class="text-[11px] text-slate-400 mt-0.5">${escapeHtml(item.ma)} · ${escapeHtml(item.loai || '')}</div>
                    </td>
                    <td class="py-2 px-2 align-middle">
                        <div class="flex items-baseline justify-between gap-1.5 whitespace-nowrap">
                            <span class="text-xs font-semibold text-slate-800 tabular-nums">${fmtNum(tongXuat, 0)}${dvt}</span>
                            <span class="text-[10px] text-slate-400 tabular-nums">${fmtNum(soPhieu, 0)} phiếu</span>
                        </div>
                        <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden mt-1.5">
                            <div class="h-full ${barColor} rounded-full transition-all duration-300" style="width: ${barPct.toFixed(1)}%"></div>
                        </div>
                    </td>
                    <td class="py-2 px-2 text-right align-middle whitespace-nowrap">
                        <span class="font-medium text-slate-700 tabular-nums">${fmtNum(tonHienTai, 0)}</span>${dvt}
                    </td>
                </tr>
            `;
        }).join('');

        if (footer) {
            footer.innerHTML = `<span>Phát sinh xuất: <strong class="text-slate-700">${fmtNum(items.length)} mặt hàng</strong></span>`;
        }
    }

    /* ---------------------------------------------------------------------
     * Slide-Over Drill-Through Drawer
     * ------------------------------------------------------------------ */

    function openFefoDrawer(loaiHang, nhomHSD, bucketLabel) {
        const all = Array.isArray(state.data && state.data.dsLoCanHan) ? state.data.dsLoCanHan : [];
        const rows = all.filter((r) => (loaiHang === 'ALL' || r.loaiHang === loaiHang) && r.nhomHSD === nhomHSD);
        const scopeText = loaiHang === 'ALL' ? 'Tất cả' : loaiHang;

        state.drawer = {
            open: true,
            type: 'fefo',
            title: `Chi tiết lô hàng — ${scopeText}`,
            subtitle: `Danh sách lô thuộc nhóm ${bucketLabel} theo điều kiện lọc hiện tại`,
            badge: `${scopeText} · ${bucketLabel}`,
            rows,
            filteredRows: rows.slice(),
            search: '',
            page: 1,
            pageSize: 10
        };
        openDrawerUI();
    }

    function openRiskDrawer(riskGroup, groupLabel, statusFilter = '') {
        const all = Array.isArray(state.data && state.data.dsRuiRoChenhLech) ? state.data.dsRuiRoChenhLech : [];
        let rows = all.filter((r) => r.riskGroup === riskGroup || r.riskGroup === groupLabel);
        if (statusFilter === 'Chờ xử lý') {
            rows = rows.filter((r) => r.trangThai === 'Chờ duyệt');
        } else if (statusFilter === 'Đã xử lý') {
            rows = rows.filter((r) => r.trangThai !== 'Chờ duyệt');
        }

        const filterSuffix = statusFilter ? ` — ${statusFilter}` : '';
        state.drawer = {
            open: true,
            type: 'risk',
            title: `Hồ sơ rủi ro — ${groupLabel}${filterSuffix}`,
            subtitle: `Nhóm ${groupLabel}${filterSuffix}`,
            badge: `${groupLabel}${filterSuffix}`,
            rows,
            filteredRows: rows.slice(),
            search: '',
            page: 1,
            pageSize: 10
        };
        openDrawerUI();
    }

    function openDrawerUI() {
        const drawer = $('bcDrillDrawer');
        const panel = $('bcDrawerPanel');
        const backdrop = $('bcDrawerBackdrop');
        const titleEl = $('bcDrawerTitle');
        const subEl = $('bcDrawerSubtitle');
        const badgeEl = $('bcDrawerFilterBadge');
        const searchEl = $('bcDrawerSearch');

        if (!drawer) return;

        if (titleEl) titleEl.textContent = state.drawer.title;
        if (subEl) subEl.textContent = state.drawer.subtitle;
        if (badgeEl) badgeEl.textContent = state.drawer.badge;
        if (searchEl) searchEl.value = '';

        renderDrawerTable();

        drawer.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');

        requestAnimationFrame(() => {
            if (backdrop) backdrop.classList.remove('opacity-0');
            if (panel) {
                panel.classList.remove('scale-95', 'opacity-0');
                panel.classList.add('scale-100', 'opacity-100');
            }
        });
    }

    function closeDrawerUI() {
        if (!state.drawer.open) return;
        state.drawer.open = false;

        const drawer = $('bcDrillDrawer');
        const panel = $('bcDrawerPanel');
        const backdrop = $('bcDrawerBackdrop');

        if (backdrop) backdrop.classList.add('opacity-0');
        if (panel) {
            panel.classList.remove('scale-100', 'opacity-100');
            panel.classList.add('scale-95', 'opacity-0');
        }
        document.body.classList.remove('overflow-hidden');

        setTimeout(() => {
            if (!state.drawer.open && drawer) {
                drawer.classList.add('hidden');
            }
        }, 220);
    }

    function filterDrawerRows() {
        const q = (state.drawer.search || '').trim().toLowerCase();
        const rows = state.drawer.rows || [];
        if (!q) {
            state.drawer.filteredRows = rows.slice();
        } else if (state.drawer.type === 'fefo') {
            state.drawer.filteredRows = rows.filter((r) =>
                [r.loaiHang, r.maLo, r.maMatHang, r.tenMatHang, r.tenKho, r.maViTri, r.mucDoCanhBao]
                    .some((v) => String(v ?? '').toLowerCase().includes(q))
            );
        } else {
            state.drawer.filteredRows = rows.filter((r) =>
                [r.nhomSuCo, r.maChungTu, r.tenKho, r.viTri, r.noiDung, r.nguoiLap, r.trangThai]
                    .some((v) => String(v ?? '').toLowerCase().includes(q))
            );
        }
        state.drawer.page = 1;
        renderDrawerTable();
    }

    function renderDrawerTable() {
        const thead = $('bcDrawerTableHead');
        const tbody = $('bcDrawerTableBody');
        const summary = $('bcDrawerSummary');
        const pagination = $('bcDrawerPagination');
        if (!thead || !tbody) return;

        const isFefo = state.drawer.type === 'fefo';
        if (isFefo) {
            thead.innerHTML = `
                <tr>
                    <th class="py-2.5 px-3">Mã lô</th>
                    <th class="py-2.5 px-3">Mặt hàng</th>
                    <th class="py-2.5 px-3">Kho / Vị trí</th>
                    <th class="py-2.5 px-3 text-right">SL tồn</th>
                    <th class="py-2.5 px-3">HSD</th>
                    <th class="py-2.5 px-3 text-center">Còn lại</th>
                </tr>
            `;
        } else {
            thead.innerHTML = `
                <tr>
                    <th class="py-2.5 px-3">Mã chứng từ</th>
                    <th class="py-2.5 px-3">Ngày ghi nhận</th>
                    <th class="py-2.5 px-3">Kho / Vị trí</th>
                    <th class="py-2.5 px-3 text-right">SL ảnh hưởng</th>
                    <th class="py-2.5 px-3">Nội dung</th>
                    <th class="py-2.5 px-3">Người lập</th>
                    <th class="py-2.5 px-3">Trạng thái</th>
                </tr>
            `;
        }

        const filtered = state.drawer.filteredRows || [];
        const total = filtered.length;
        const pageSize = state.drawer.pageSize;
        const totalPages = Math.max(1, Math.ceil(total / pageSize));
        state.drawer.page = Math.min(Math.max(1, state.drawer.page), totalPages);

        const startIdx = (state.drawer.page - 1) * pageSize;
        const pageRows = filtered.slice(startIdx, startIdx + pageSize);

        if (pageRows.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="${isFefo ? 6 : 7}" class="py-10 px-4 text-center text-xs text-slate-500">
                        Không có dữ liệu chi tiết phù hợp với điều kiện lọc hoặc tìm kiếm hiện tại.
                    </td>
                </tr>
            `;
        } else if (isFefo) {
            tbody.innerHTML = pageRows.map((r) => {
                const days = toNum(r.soNgayConLai, 0);
                const daysText = days <= 0 ? `Quá ${Math.abs(days)}n` : `${days} ngày`;
                return `
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="py-2.5 px-3 whitespace-nowrap text-xs font-semibold text-slate-900">${escapeHtml(r.maLo)}</td>
                        <td class="py-2.5 px-3 min-w-[210px]">
                            <div class="text-xs font-semibold text-slate-900">${escapeHtml(r.tenMatHang)}</div>
                            <div class="text-[11px] text-slate-400">${escapeHtml(r.maMatHang)}</div>
                        </td>
                        <td class="py-2.5 px-3 min-w-[180px]">
                            <div class="text-xs text-slate-800">${escapeHtml(r.tenKho)}</div>
                            <div class="text-[11px] text-slate-400">${escapeHtml(r.maViTri || '--')}</div>
                        </td>
                        <td class="py-2.5 px-3 text-right whitespace-nowrap text-xs font-semibold text-slate-900 tabular-nums">
                            ${fmtNum(r.slTon)} <span class="font-normal text-slate-500">${escapeHtml(r.donViTinh)}</span>
                        </td>
                        <td class="py-2.5 px-3 whitespace-nowrap text-xs text-slate-700">${escapeHtml(fmtDateVN(r.hanSuDung))}</td>
                        <td class="py-2.5 px-3 text-center whitespace-nowrap text-xs font-semibold ${days <= 0 ? 'text-rose-600' : (days <= 14 ? 'text-orange-600' : 'text-slate-700')}">${escapeHtml(daysText)}</td>
                    </tr>
                `;
            }).join('');
        } else {
            tbody.innerHTML = pageRows.map((r) => {
                const processed = Boolean(r.isProcessed);
                const dotCls = r.trangThai === 'Từ chối'
                    ? 'bg-rose-500'
                    : (processed ? 'bg-emerald-500' : 'bg-amber-500');
                return `
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="py-2.5 px-3 whitespace-nowrap text-xs font-semibold text-slate-900">${escapeHtml(r.maChungTu)}</td>
                        <td class="py-2.5 px-3 whitespace-nowrap text-xs text-slate-600">${escapeHtml(fmtDateTimeVN(r.ngayGhiNhan))}</td>
                        <td class="py-2.5 px-3">
                            <div class="text-xs text-slate-800">${escapeHtml(r.tenKho)}</div>
                            <div class="text-[11px] text-slate-400">${escapeHtml(r.viTri || '--')}</div>
                        </td>
                        <td class="py-2.5 px-3 text-right whitespace-nowrap text-xs font-semibold text-slate-900 tabular-nums">
                            ${fmtNum(r.soLuongAnhHuong)} <span class="font-normal text-slate-500">${escapeHtml(r.donViTinh)}</span>
                        </td>
                        <td class="py-2.5 px-3 text-xs text-slate-700 max-w-xs">${escapeHtml(r.noiDung || '--')}</td>
                        <td class="py-2.5 px-3 whitespace-nowrap text-xs text-slate-600">${escapeHtml(r.nguoiLap || '--')}</td>
                        <td class="py-2.5 px-3 whitespace-nowrap">
                            <span class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-800">
                                <span class="w-2 h-2 rounded-full ${dotCls} shrink-0"></span>
                                <span>${escapeHtml(r.trangThai)}</span>
                            </span>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        if (summary) {
            const from = total === 0 ? 0 : startIdx + 1;
            const to = Math.min(total, startIdx + pageSize);
            summary.textContent = `Hiển thị ${from}–${to} trên ${fmtNum(total)} bản ghi`;
        }

        if (pagination) {
            pagination.innerHTML = buildPaginationHtml(state.drawer.page, totalPages);
        }
    }

    function buildPaginationHtml(current, totalPages) {
        if (totalPages <= 1) return '';
        const btnBase = 'px-2.5 py-1 rounded border text-xs font-medium transition-colors cursor-pointer';
        const items = [];

        items.push(`
            <button type="button" data-page="${current - 1}" ${current <= 1 ? 'disabled' : ''}
                class="${btnBase} ${current <= 1 ? 'border-slate-200 text-slate-300 cursor-not-allowed' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'}">
                <i class="fa-solid fa-chevron-left text-[10px]"></i>
            </button>
        `);

        const pages = [];
        for (let p = 1; p <= totalPages; p++) {
            if (p === 1 || p === totalPages || Math.abs(p - current) <= 1) {
                pages.push(p);
            } else if (pages[pages.length - 1] !== '...') {
                pages.push('...');
            }
        }

        pages.forEach((p) => {
            if (p === '...') {
                items.push('<span class="px-1.5 text-xs text-slate-400">...</span>');
            } else {
                const active = p === current;
                items.push(`
                    <button type="button" data-page="${p}"
                        class="${btnBase} ${active ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'}">
                        ${p}
                    </button>
                `);
            }
        });

        items.push(`
            <button type="button" data-page="${current + 1}" ${current >= totalPages ? 'disabled' : ''}
                class="${btnBase} ${current >= totalPages ? 'border-slate-200 text-slate-300 cursor-not-allowed' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50'}">
                <i class="fa-solid fa-chevron-right text-[10px]"></i>
            </button>
        `);

        return items.join('');
    }

    /* ---------------------------------------------------------------------
     * Orchestration & Event Binding
     * ------------------------------------------------------------------ */

    /* ---------------------------------------------------------------------
     * Corporate A4 Print Report Renderer (Hidden on Web, Shown on Print)
     * ------------------------------------------------------------------ */

    function renderPrintReport() {
        const container = $('bcPrintReportArea');
        const d = state.data;
        if (!container || !d) return;

        const f = d.filters || {};
        const kpis = d.kpis || {};
        const dio = kpis.dio || {};
        const hsd = kpis.shelfLifeHealth || {};
        const qc = kpis.qcPassRate || {};
        const shrink = kpis.shrinkageRate || {};

        const scopeLabel = f.tenKhoDangChon || (f.maKho === 'ALL' ? 'Tất cả các kho' : f.maKho) || 'Tất cả các kho';
        const periodLabel = `${fmtDateVN(f.tuNgay)} – ${fmtDateVN(f.denNgay)}${f.soNgayKy ? ` (${f.soNgayKy} ngày)` : ''}`;
        const now = new Date();
        const pad2 = (n) => String(n).padStart(2, '0');
        const exportTime = `${pad2(now.getDate())}/${pad2(now.getMonth() + 1)}/${now.getFullYear()} ${pad2(now.getHours())}:${pad2(now.getMinutes())}`;
        const userName = String(window.BC_CURRENT_USER_NAME || '');

        const warehouses = Array.isArray(d.warehousePressure) ? d.warehousePressure : [];
        let sumCapCur = 0;
        let sumCapMax = 0;
        const warehouseRowsHtml = warehouses.map((w, idx) => {
            const cur = toNum(w.sucChuaHienTai, 0);
            const max = toNum(w.sucChuaToiDa, 0);
            sumCapCur += cur;
            sumCapMax += max;
            return `
                <tr>
                    <td style="text-align:center;">${idx + 1}</td>
                    <td>${escapeHtml(w.maKho)}</td>
                    <td><strong>${escapeHtml(w.tenKho)}</strong></td>
                    <td>${escapeHtml(w.loaiKho)}</td>
                    <td style="text-align:center;">${escapeHtml(w.trangThai)}</td>
                    <td style="text-align:right;">${fmtNum(cur, 0)}</td>
                    <td style="text-align:right;">${fmtNum(max, 0)}</td>
                    <td style="text-align:right;"><strong>${fmtDec(w.tyLeLapDay, 1)}%</strong></td>
                </tr>
            `;
        }).join('');
        const overallCapPct = sumCapMax > 0 ? (sumCapCur / sumCapMax) * 100 : 0;

        const topItems = Array.isArray(d.topExportItems) ? d.topExportItems : [];
        let sumTopPhieu = 0;
        const topRowsHtml = topItems.length > 0
            ? topItems.map((it, idx) => {
                const phieu = toNum(it.soPhieu, 0);
                sumTopPhieu += phieu;
                return `
                    <tr>
                        <td style="text-align:center;">${idx + 1}</td>
                        <td>${escapeHtml(it.ma)}</td>
                        <td><strong>${escapeHtml(it.ten)}</strong></td>
                        <td>${escapeHtml(it.loai)}</td>
                        <td style="text-align:center;">${escapeHtml(it.donViTinh)}</td>
                        <td style="text-align:right;"><strong>${fmtNum(it.tongXuat, 0)}</strong></td>
                        <td style="text-align:right;">${fmtNum(phieu, 0)}</td>
                        <td style="text-align:right;">${fmtNum(it.tonHienTai, 0)}</td>
                    </tr>
                `;
            }).join('')
            : `<tr><td colspan="8" style="text-align:center;font-style:italic;">Không có phát sinh xuất kho hoàn tất trong kỳ.</td></tr>`;

        const allLots = Array.isArray(d.dsLoCanHan) ? d.dsLoCanHan : [];
        const nearLots = allLots.filter((lo) => toNum(lo.soNgayConLai, 999) <= 30);
        let sumLotTon = 0;
        const fefoSectionHtml = nearLots.length > 0 ? `
            <div class="bc-erp-section">
                <div class="bc-erp-section-title">III. Danh sách lô hàng cận hạn / quá hạn (&le; 30 ngày)</div>
                <table class="bc-erp-table">
                    <thead>
                        <tr>
                            <th style="width:34px;">STT</th>
                            <th style="width:85px;">Loại hàng</th>
                            <th style="width:125px;">Mã lô</th>
                            <th>Tên mặt hàng</th>
                            <th style="width:48px;">ĐVT</th>
                            <th style="width:165px;">Kho / Vị trí</th>
                            <th style="width:72px;">SL tồn</th>
                            <th style="width:78px;">Hạn sử dụng</th>
                            <th style="width:72px;">Còn lại</th>
                            <th style="width:95px;">Mức cảnh báo</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${nearLots.map((lo, idx) => {
                            const sl = toNum(lo.slTon, 0);
                            const days = toNum(lo.soNgayConLai, 0);
                            sumLotTon += sl;
                            return `
                                <tr>
                                    <td style="text-align:center;">${idx + 1}</td>
                                    <td>${escapeHtml(lo.loaiHang)}</td>
                                    <td>${escapeHtml(lo.maLo)}</td>
                                    <td><strong>${escapeHtml(lo.tenMatHang)}</strong></td>
                                    <td style="text-align:center;">${escapeHtml(lo.donViTinh)}</td>
                                    <td>${escapeHtml(lo.tenKho)} (${escapeHtml(lo.maViTri)})</td>
                                    <td style="text-align:right;">${fmtNum(sl, 0)}</td>
                                    <td style="text-align:center;">${escapeHtml(fmtDateVN(lo.hanSuDung))}</td>
                                    <td style="text-align:center;">${days <= 0 ? `Quá ${Math.abs(days)}n` : `${days} ngày`}</td>
                                    <td style="text-align:center;">${escapeHtml(lo.mucDoCanhBao)}</td>
                                </tr>
                            `;
                        }).join('')}
                        <tr style="font-weight:700;background-color:#f8fafc;">
                            <td colspan="6" style="text-align:right;">TỔNG CỘNG (${fmtNum(nearLots.length)} lô)</td>
                            <td style="text-align:right;">${fmtNum(sumLotTon, 0)}</td>
                            <td colspan="3"></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        ` : '';

        const risks = Array.isArray(d.dsRuiRoChenhLech) ? d.dsRuiRoChenhLech : [];
        let sumRiskQty = 0;
        const riskRowsHtml = risks.length > 0
            ? risks.map((rr, idx) => {
                const sl = toNum(rr.soLuongAnhHuong, 0);
                sumRiskQty += sl;
                return `
                    <tr>
                        <td style="text-align:center;">${idx + 1}</td>
                        <td>${escapeHtml(rr.nhomSuCo)}</td>
                        <td>${escapeHtml(rr.maChungTu)}</td>
                        <td style="text-align:center;">${escapeHtml(fmtDateTimeVN(rr.ngayGhiNhan))}</td>
                        <td>${escapeHtml(rr.tenKho)}</td>
                        <td style="text-align:right;">${fmtNum(sl, 0)}</td>
                        <td style="text-align:center;">${escapeHtml(rr.donViTinh)}</td>
                        <td>${escapeHtml(rr.noiDung)}</td>
                        <td>${escapeHtml(rr.nguoiLap)}</td>
                        <td style="text-align:center;">${escapeHtml(rr.trangThai)}</td>
                    </tr>
                `;
            }).join('')
            : `<tr><td colspan="10" style="text-align:center;font-style:italic;">Không phát sinh hồ sơ sự cố trong kỳ.</td></tr>`;

        const totalLots = toNum(qc.totalLots, 0);
        const qcValText = totalLots > 0 ? `${fmtDec(qc.passRate, 1)}%` : '—';
        const shrinkValText = (shrink.rate !== null && shrink.rate !== undefined && Number.isFinite(Number(shrink.rate)))
            ? `${fmtDec(shrink.rate, 2)}%`
            : '—';

        container.innerHTML = `
            <div style="display:flex;justify-content:space-between;align-items:flex-start;border-bottom:2px solid #1e293b;padding-bottom:7px;">
                <div>
                    <div style="font-weight:700;font-size:13px;text-transform:uppercase;">CÔNG TY CỔ PHẦN BÁNH QUY VƯỢT QUA</div>
                    <div style="font-size:11px;">Nhà máy sản xuất bánh quy — Bộ phận Quản lý Kho vận</div>
                    <div style="font-size:10px;color:#334155;">Địa chỉ: KCN Tân Bình, TP. Hồ Chí Minh</div>
                </div>
                <div style="text-align:right;font-size:11px;line-height:1.4;">
                    <div>Phạm vi kho: <strong>${escapeHtml(scopeLabel)}</strong></div>
                    <div>Kỳ báo cáo: <strong>${escapeHtml(periodLabel)}</strong></div>
                    <div>Ngày giờ xuất: <strong>${escapeHtml(exportTime)}</strong></div>
                </div>
            </div>

            <div style="text-align:center;margin:10px 0 8px 0;">
                <div style="font-size:16px;font-weight:700;letter-spacing:0.3px;">BÁO CÁO THỐNG KÊ TỔNG HỢP KHO VẬN</div>
            </div>

            <table class="bc-erp-table" style="margin-bottom:10px;">
                <tbody>
                    <tr>
                        <td style="width:25%;padding:6px 8px;">
                            <div style="font-size:10px;font-weight:700;text-transform:uppercase;color:#334155;">Tổng Nhập – Xuất trong kỳ</div>
                            <div style="font-size:14px;font-weight:700;margin:2px 0;">${fmtNum(dio.tongNhapKy, 0)} / ${fmtNum(dio.tongXuatKy, 0)}</div>
                            <div style="font-size:10px;">Tồn hiện tại: ${fmtNum(dio.tongTonHienTai, 0)} · TB xuất ${fmtDec(dio.xuatTBNgay, 1)}/n</div>
                        </td>
                        <td style="width:25%;padding:6px 8px;">
                            <div style="font-size:10px;font-weight:700;text-transform:uppercase;color:#334155;">Tỷ lệ tồn an toàn HSD</div>
                            <div style="font-size:14px;font-weight:700;margin:2px 0;">${toNum(hsd.tongSlTon, 0) > 0 ? `${fmtDec(hsd.safePercent, 1)}%` : '—'}</div>
                            <div style="font-size:10px;">An toàn: ${fmtNum(hsd.slAnToan, 0)} · Rủi ro: ${fmtNum(hsd.slRuiRo, 0)}</div>
                        </td>
                        <td style="width:25%;padding:6px 8px;">
                            <div style="font-size:10px;font-weight:700;text-transform:uppercase;color:#334155;">Tỷ lệ đạt QC</div>
                            <div style="font-size:14px;font-weight:700;margin:2px 0;">${qcValText}</div>
                            <div style="font-size:10px;">Đạt ${fmtNum(qc.passedLots, 0)}/${fmtNum(totalLots, 0)} lô · NCC ${toNum(qc.nccTotal, 0) > 0 ? fmtDec(qc.nccPassRate, 1) + '%' : '—'} · SX ${toNum(qc.sxTotal, 0) > 0 ? fmtDec(qc.sxPassRate, 1) + '%' : '—'}</div>
                        </td>
                        <td style="width:25%;padding:6px 8px;">
                            <div style="font-size:10px;font-weight:700;text-transform:uppercase;color:#334155;">Tỷ lệ hao hụt</div>
                            <div style="font-size:14px;font-weight:700;margin:2px 0;">${shrinkValText}</div>
                            <div style="font-size:10px;">Hỏng: ${fmtNum(shrink.slHong, 0)} · Hủy: ${fmtNum(shrink.slTieuHuy, 0)} · Lệch âm: ${fmtNum(shrink.slLechAmKiemKe, 0)}</div>
                        </td>
                    </tr>
                </tbody>
            </table>

            <div class="bc-erp-section">
                <div class="bc-erp-section-title">I. Tình trạng sử dụng sức chứa các kho</div>
                <table class="bc-erp-table">
                    <thead>
                        <tr>
                            <th style="width:34px;">STT</th>
                            <th style="width:90px;">Mã kho</th>
                            <th>Tên kho</th>
                            <th style="width:110px;">Loại kho</th>
                            <th style="width:85px;">Trạng thái</th>
                            <th style="width:95px;">Sức chứa hiện tại</th>
                            <th style="width:95px;">Sức chứa tối đa</th>
                            <th style="width:80px;">Tỷ lệ lấp đầy</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${warehouseRowsHtml}
                        <tr style="font-weight:700;background-color:#f8fafc;">
                            <td colspan="5" style="text-align:right;">TỔNG CỘNG (${fmtNum(warehouses.length)} kho)</td>
                            <td style="text-align:right;">${fmtNum(sumCapCur, 0)}</td>
                            <td style="text-align:right;">${fmtNum(sumCapMax, 0)}</td>
                            <td style="text-align:right;">${fmtDec(overallCapPct, 1)}%</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="bc-erp-section">
                <div class="bc-erp-section-title">II. Top mặt hàng xuất kho nhiều nhất trong kỳ</div>
                <table class="bc-erp-table">
                    <thead>
                        <tr>
                            <th style="width:34px;">STT</th>
                            <th style="width:80px;">Mã hàng</th>
                            <th>Tên mặt hàng</th>
                            <th style="width:95px;">Nhóm hàng</th>
                            <th style="width:55px;">ĐVT</th>
                            <th style="width:85px;">SL đã xuất</th>
                            <th style="width:70px;">Số phiếu</th>
                            <th style="width:85px;">Tồn hiện tại</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${topRowsHtml}
                        <tr style="font-weight:700;background-color:#f8fafc;">
                            <td colspan="6" style="text-align:right;">TỔNG CỘNG (${fmtNum(topItems.length)} mặt hàng phát sinh xuất)</td>
                            <td style="text-align:right;">${fmtNum(sumTopPhieu, 0)}</td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            ${fefoSectionHtml}

            <div class="bc-erp-section">
                <div class="bc-erp-section-title">${nearLots.length > 0 ? 'IV' : 'III'}. Tổng hợp hồ sơ sự cố &amp; xử lý</div>
                <table class="bc-erp-table">
                    <thead>
                        <tr>
                            <th style="width:34px;">STT</th>
                            <th style="width:110px;">Nhóm sự cố</th>
                            <th style="width:105px;">Mã chứng từ</th>
                            <th style="width:92px;">Ngày ghi nhận</th>
                            <th style="width:120px;">Kho</th>
                            <th style="width:70px;">SL ảnh hưởng</th>
                            <th style="width:45px;">ĐVT</th>
                            <th>Nội dung / Lý do</th>
                            <th style="width:95px;">Người lập</th>
                            <th style="width:80px;">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${riskRowsHtml}
                        <tr style="font-weight:700;background-color:#f8fafc;">
                            <td colspan="5" style="text-align:right;">TỔNG CỘNG (${fmtNum(risks.length)} hồ sơ)</td>
                            <td style="text-align:right;">${fmtNum(sumRiskQty, 0)}</td>
                            <td colspan="4"></td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="bc-erp-sign">
                <div style="text-align:right;font-style:italic;font-size:11px;margin-bottom:8px;">
                    Ngày ${now.getDate()} tháng ${now.getMonth() + 1} năm ${now.getFullYear()}
                </div>
                <table style="width:100%;border-collapse:collapse;text-align:center;font-size:11.5px;">
                    <tr>
                        <td style="width:50%;vertical-align:top;">
                            <div style="font-weight:700;">Người lập biểu</div>
                            <div style="font-style:italic;font-size:10.5px;">(Ký, họ tên)</div>
                            <div style="height:68px;"></div>
                            <div style="font-weight:700;">${escapeHtml(userName)}</div>
                        </td>
                        <td style="width:50%;vertical-align:top;">
                            <div style="font-weight:700;">Ban giám đốc</div>
                            <div style="font-style:italic;font-size:10.5px;">(Ký, họ tên, đóng dấu)</div>
                            <div style="height:68px;"></div>
                        </td>
                    </tr>
                </table>
            </div>
        `;
    }

    function renderAll() {
        if (!state.data) return;
        syncSlicerUI();
        renderSmartNarrative();
        renderKPIs();
        renderTopExportTable();
        renderChartWarehouse();
        renderChartFefo();
        renderChartRisk();
        renderChartTrend();
        renderPrintReport();
    }

    function bindEvents() {
        // Slicer Form
        const form = $('bcFilterForm');
        if (form) {
            form.addEventListener('submit', (e) => {
                e.preventDefault();
                applyFilter();
            });
        }

        // Warehouse select change -> apply immediately
        const khoSelect = $('bcFilterKho');
        if (khoSelect) {
            khoSelect.addEventListener('change', () => applyFilter());
        }

        // Compare previous period toggle
        const cmpCheck = $('bcComparePrev');
        if (cmpCheck) {
            cmpCheck.addEventListener('change', () => applyFilter());
        }

        // Clear cross-filter warehouse chip
        const clearChip = $('bcClearKhoChip');
        if (clearChip) {
            clearChip.addEventListener('click', () => {
                if (khoSelect) khoSelect.value = 'ALL';
                applyFilter({ maKho: 'ALL' });
            });
        }

        // Reset filters button (All warehouses + last 30 days)
        const btnReset = $('bcBtnReset');
        if (btnReset) {
            btnReset.addEventListener('click', () => {
                const den = todayISO();
                const tu = shiftDaysISO(den, -29);
                const tuEl = $('bcTuNgay');
                const denEl = $('bcDenNgay');
                if (khoSelect) khoSelect.value = 'ALL';
                if (tuEl) tuEl.value = tu;
                if (denEl) denEl.value = den;
                if (cmpCheck) cmpCheck.checked = true;
                applyFilter({ maKho: 'ALL', tuNgay: tu, denNgay: den });
            });
        }

        // Quick date range buttons
        document.querySelectorAll('.bc-quick-range[data-days]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const days = parseInt(btn.getAttribute('data-days') || '30', 10);
                if (!Number.isFinite(days) || days <= 0) return;
                const den = todayISO();
                const tu = shiftDaysISO(den, -(days - 1));
                const tuEl = $('bcTuNgay');
                const denEl = $('bcDenNgay');
                if (tuEl) tuEl.value = tu;
                if (denEl) denEl.value = den;
                applyFilter({ tuNgay: tu, denNgay: den });
            });
        });

        // Trend mode switcher (all / nl / tp) - instant local re-render
        document.querySelectorAll('.bc-trend-mode[data-mode]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const mode = btn.getAttribute('data-mode');
                if (!mode || !['all', 'nl', 'tp'].includes(mode)) return;
                state.trendMode = mode;
                renderChartTrend();
            });
        });

        // FEFO Donut mode switcher (all / nl / tp) - instant local re-render
        document.querySelectorAll('.bc-fefo-mode[data-mode]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const mode = btn.getAttribute('data-mode');
                if (!mode || !['all', 'nl', 'tp'].includes(mode)) return;
                state.fefoMode = mode;
                renderChartFefo();
            });
        });

        // Print A4
        const btnPrint = $('bcBtnPrint');
        if (btnPrint) {
            btnPrint.addEventListener('click', () => {
                renderPrintReport();
                setTimeout(() => window.print(), 60);
            });
        }
        window.addEventListener('beforeprint', renderPrintReport);

        // Export Excel (Header button + Drawer button)
        const triggerExport = () => {
            const f = readFormFilters();
            if (!validateFilters(f)) return;
            window.location.href = buildActionUrl('exportExcel');
        };
        const btnExport = $('bcBtnExportExcel');
        if (btnExport) btnExport.addEventListener('click', triggerExport);

        const btnDrawerExport = $('bcDrawerExportBtn');
        if (btnDrawerExport) btnDrawerExport.addEventListener('click', triggerExport);

        // Drawer interactions
        const drawerClose = $('bcDrawerClose');
        if (drawerClose) drawerClose.addEventListener('click', closeDrawerUI);

        const drawerBackdrop = $('bcDrawerBackdrop');
        if (drawerBackdrop) drawerBackdrop.addEventListener('click', closeDrawerUI);

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && state.drawer.open) {
                closeDrawerUI();
            }
        });

        const drawerSearch = $('bcDrawerSearch');
        if (drawerSearch) {
            drawerSearch.addEventListener('input', (e) => {
                state.drawer.search = e.target.value || '';
                filterDrawerRows();
            });
        }

        const drawerPagination = $('bcDrawerPagination');
        if (drawerPagination) {
            drawerPagination.addEventListener('click', (e) => {
                const btn = e.target.closest('button[data-page]');
                if (!btn || btn.disabled) return;
                const p = parseInt(btn.getAttribute('data-page') || '1', 10);
                if (Number.isFinite(p) && p >= 1) {
                    state.drawer.page = p;
                    renderDrawerTable();
                }
            });
        }

        // Responsive chart resize + crisp A4 print resize
        window.addEventListener('resize', debounce(resizeAllCharts, 120));
        window.addEventListener('beforeprint', resizeAllCharts);
        window.addEventListener('afterprint', resizeAllCharts);
    }

    function init() {
        state.data = (typeof window.BC_INITIAL_DATA === 'object' && window.BC_INITIAL_DATA !== null)
            ? window.BC_INITIAL_DATA
            : {};
        bindEvents();
        renderAll();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
