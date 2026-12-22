/**
 * Weekly Engineering Presentation - Live Dashboard Widget Engine
 * Fetches live data from:
 *   1. /utility/dashboard/machine-data  (Engineering Utility)
 *   2. /mtc/dashboard/maintenance/data  (Maintenance)
 *   3. /dashboard/wwtp/wco-data         (WWTP / WCO)
 * Renders WCO-themed KPI cards, ApexCharts, tables, and editable presentation blocks.
 */
(function (window) {
    'use strict';

    const WCO_COLORS = {
        crimson: '#8B0D0D',
        crimsonBright: '#C81E1E',
        slateDark: '#0F172A',
        slateMid: '#475569',
        slateMuted: '#64748B',
        green: '#15803D',
        amber: '#D97706',
        blue: '#1D4ED8',
        teal: '#0F766E',
        border: '#E2E8F0',
        surface: '#F8FAFC'
    };

    const CATALOG = [
        // 1. Engineering Utility (/dashboard/engineering-utility)
        {
            type: 'util_kpi_smkp',
            source: 'utility',
            section: 'cost_smkp',
            title: 'KPI Efisiensi SMKP & Utility Cost',
            subtitle: 'BB/FG, Listrik/KM, dan Total Utility Cost',
            icon: 'mdi-gauge',
            defaultCols: 12,
            defaultHeight: 'compact',
            kind: 'kpi'
        },
        {
            type: 'util_chart_smkp',
            source: 'utility',
            section: 'cost_smkp',
            title: 'Tren Efisiensi Batubara/FG & Listrik/KM',
            subtitle: 'Perbandingan realisasi bulanan vs target SMKP',
            icon: 'mdi-chart-line',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'util_chart_utility_cost',
            source: 'utility',
            section: 'cost_smkp',
            title: 'Tren Utility Cost Bulanan (Rp Juta)',
            subtitle: 'Realisasi biaya operasional utilitas bulanan',
            icon: 'mdi-cash-fast',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'util_chart_water_raw',
            source: 'utility',
            section: 'water_usage',
            title: 'Pemakaian Air Raw (Sumur & PDAM vs Kuota)',
            subtitle: 'Realisasi pemakaian air mentah terhadap kuota periode',
            icon: 'mdi-water-pump',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'util_chart_water_proses',
            source: 'utility',
            section: 'water_usage',
            title: 'Pemakaian Air Proses per Area',
            subtitle: 'Distribusi pemakaian air area produksi dan support',
            icon: 'mdi-water-outline',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'util_chart_compressor',
            source: 'utility',
            section: 'compressor',
            title: 'Tren Running Hour Compressor',
            subtitle: 'RH1, GA57, IR55, dan GA55 harian',
            icon: 'mdi-air-filter',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'util_chart_ahu',
            source: 'utility',
            section: 'ahu',
            title: 'Ringkasan & Tren AHU (Temp & Ampere)',
            subtitle: 'Suhu outlet dan arus motor AHU 1-4',
            icon: 'mdi-air-conditioner',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'kpi'
        },
        {
            type: 'util_chart_cooling_tower',
            source: 'utility',
            section: 'cooling_tower',
            title: 'Tren Cooling Tower (Temp & Pressure)',
            subtitle: 'Rata-rata suhu dan tekanan outlet cooling tower',
            icon: 'mdi-fan',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'util_kpi_mdp',
            source: 'utility',
            section: 'mdp',
            title: 'Ringkasan MDP Listrik & Daya',
            subtitle: 'Arus, tegangan, daya aktif, dan status trafo',
            icon: 'mdi-flash-outline',
            defaultCols: 6,
            defaultHeight: 'compact',
            kind: 'kpi'
        },
        {
            type: 'util_table_genset',
            source: 'utility',
            section: 'genset',
            title: 'Log Warming Up Genset',
            subtitle: 'Riwayat speed, suhu, tekanan oli, dan running hour genset',
            icon: 'mdi-engine-outline',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'table'
        },
        {
            type: 'util_table_water_quality',
            source: 'utility',
            section: 'analisis_utility',
            title: 'Tabel Kualitas Air Utility (pH, TDS, Hardness)',
            subtitle: 'Cooling Tower, RO, Water Softener, Boiler, Feed Water',
            icon: 'mdi-flask-outline',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'table'
        },

        // 2. Maintenance (/mtc/dashboard/maintenance)
        {
            type: 'mtc_kpi_summary',
            source: 'maintenance',
            section: 'multi_kpi',
            title: 'KPI Ringkasan Maintenance & Reliability',
            subtitle: 'Schedule %, Breakdown, Downtime, MTTR, MTBF, Cost',
            icon: 'mdi-wrench-clock',
            defaultCols: 12,
            defaultHeight: 'compact',
            kind: 'kpi'
        },
        {
            type: 'mtc_chart_schedule',
            source: 'maintenance',
            section: 'schedule',
            title: 'Schedule Maintenance Completion',
            subtitle: 'Pencapaian PM per kategori unit (Target >= 95%)',
            icon: 'mdi-calendar-check-outline',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'mtc_chart_breakdown',
            source: 'maintenance',
            section: 'reliability',
            title: 'Tren Frekuensi Breakdown',
            subtitle: 'Jumlah kejadian korektif vs target standar',
            icon: 'mdi-alert-circle-outline',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'mtc_chart_downtime',
            source: 'maintenance',
            section: 'reliability',
            title: 'Tren Persentase Downtime (%)',
            subtitle: 'Persentase jam henti mesin terhadap target < 2%',
            icon: 'mdi-timer-alert-outline',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'mtc_chart_mttr_mtbf',
            source: 'maintenance',
            section: 'reliability',
            title: 'Korelasi MTTR vs MTBF',
            subtitle: 'Tren Mean Time To Repair dan Mean Time Between Failure',
            icon: 'mdi-chart-timeline-variant',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'mtc_chart_cost',
            source: 'maintenance',
            section: 'cost',
            title: 'Realisasi Maintenance Cost vs Budget',
            subtitle: 'Tren biaya pemeliharaan Departemen Engineering',
            icon: 'mdi-cash-multiple',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'mtc_table_top_machines',
            source: 'maintenance',
            section: 'top_machines',
            title: 'Top Mesin: MTTR Terlama',
            subtitle: 'Daftar mesin dengan waktu perbaikan terlama',
            icon: 'mdi-format-list-numbered',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'table'
        },
        {
            type: 'mtc_table_top_mtbf',
            source: 'maintenance',
            section: 'top_machines',
            title: 'Top Mesin: MTBF Terendah (Prioritas)',
            subtitle: 'Mesin dengan frekuensi breakdown tertinggi dan MTBF terendah',
            icon: 'mdi-alert-octagram-outline',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'table'
        },
        {
            type: 'mtc_table_top_cost',
            source: 'maintenance',
            section: 'top_machines',
            title: 'Top Mesin: Maintenance Cost Tertinggi',
            subtitle: 'Mesin dengan pemakaian biaya sparepart tertinggi',
            icon: 'mdi-currency-usd',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'table'
        },
        {
            type: 'mtc_chart_unit_off',
            source: 'maintenance',
            section: 'unit_off',
            title: 'Donut Status Unit Off per Area',
            subtitle: 'Distribusi unit offline aktif berdasarkan kategori area',
            icon: 'mdi-power-plug-off-outline',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'mtc_table_unit_off',
            source: 'maintenance',
            section: 'unit_off',
            title: 'Daftar Live Unit Off',
            subtitle: 'Tabel detail mesin yang sedang berstatus Off',
            icon: 'mdi-format-list-bulleted',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'table'
        },

        // 3. WWTP / WCO (/dashboard/wwtp/wco)
        {
            type: 'wwtp_kpi_summary',
            source: 'wwtp',
            section: 'multi_kpi',
            title: 'KPI Biaya, Chemical & Sludge WWTP',
            subtitle: 'Biaya/m3, Total Cost Chemical, Sludge, dan Kepatuhan',
            icon: 'mdi-recycle',
            defaultCols: 12,
            defaultHeight: 'compact',
            kind: 'kpi'
        },
        {
            type: 'wwtp_chart_cod',
            source: 'wwtp',
            section: 'kepatuhan_cod',
            title: 'Tren Kepatuhan Effluent COD (Target <= 300)',
            subtitle: 'Pemantauan nilai COD effluent harian terhadap baku mutu',
            icon: 'mdi-chart-bar',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wwtp_chart_tss',
            source: 'wwtp',
            section: 'kepatuhan_tss',
            title: 'Tren Kepatuhan Effluent TSS (Target <= 100)',
            subtitle: 'Pemantauan nilai TSS effluent harian terhadap baku mutu',
            icon: 'mdi-chart-bar-stacked',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wwtp_chart_influent',
            source: 'wwtp',
            section: 'influent_mingguan',
            title: 'Tren Volume Influent Mingguan',
            subtitle: 'Sparta, Garam, Domestik, Step 3, dan Storage',
            icon: 'mdi-waves-arrow-right',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wwtp_chart_effluent',
            source: 'wwtp',
            section: 'effluent_mingguan',
            title: 'Tren Volume Effluent Mingguan',
            subtitle: 'Perbandingan output Full Proses vs DAF Pre',
            icon: 'mdi-waves-arrow-left',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },
        {
            type: 'wwtp_table_chemical',
            source: 'wwtp',
            section: 'biaya',
            title: 'Tabel Konsumsi Chemical WWTP',
            subtitle: 'Pemakaian bahan kimia standar dan kontribusi biaya',
            icon: 'mdi-table',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'table'
        },
        {
            type: 'wwtp_table_status_operasi',
            source: 'wwtp',
            section: 'status_operasi',
            title: 'Status Operasi Pit WWTP',
            subtitle: 'Pit Sparta, Garam, Domestic, Produksi Step, dan Outlet vs Std',
            icon: 'mdi-water-check-outline',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'table'
        },
        {
            type: 'wwtp_table_sludge_mgmt',
            source: 'wwtp',
            section: 'sludge_mgmt',
            title: 'Parameter Sludge Management',
            subtitle: 'Drain Lumpur, Running Hour SCP, Hasil Lumpur, dan Sludge Content',
            icon: 'mdi-dump-truck',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'table'
        },
        {
            type: 'wwtp_table_perf_sample',
            source: 'wwtp',
            section: 'performance_sampel',
            title: 'Performance Sampel WWTP',
            subtitle: 'Analisa SV30, MLSS, SVI, DO, dan pH per titik sampel',
            icon: 'mdi-test-tube',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'table'
        },
        {
            type: 'wwtp_chart_cost_chemical_yearly',
            source: 'wwtp',
            section: 'detail_cost_chemical',
            title: 'Tren Cost Chemical & Biaya/m3 Tahunan',
            subtitle: 'Perbandingan bulanan total cost chemical dan biaya olah per m3',
            icon: 'mdi-chart-areaspline',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'chart'
        },

        // 4. Elemen Presentasi Manual
        {
            type: 'manual_insight',
            source: 'manual',
            section: 'manual',
            title: 'Analisis & Catatan Temuan',
            subtitle: 'Poin analisis eksekutif yang dapat diedit langsung',
            icon: 'mdi-text-box-edit-outline',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'manual'
        },
        {
            type: 'manual_action_plan',
            source: 'manual',
            section: 'manual',
            title: 'Action Plan Improvement',
            subtitle: 'Daftar program perbaikan bernomor 01, 02, 03 gaya WCO',
            icon: 'mdi-clipboard-check-outline',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'manual'
        },
        {
            type: 'manual_photo',
            source: 'manual',
            section: 'manual',
            title: 'Foto & Dokumentasi Lapangan',
            subtitle: 'Upload foto before/after, temuan mesin, atau dokumentasi',
            icon: 'mdi-image-plus-outline',
            defaultCols: 6,
            defaultHeight: 'normal',
            kind: 'manual'
        },
        {
            type: 'manual_kpi',
            source: 'manual',
            section: 'manual',
            title: 'Kartu Highlight KPI Custom',
            subtitle: 'Blok sorotan angka atau target strategis',
            icon: 'mdi-card-text-outline',
            defaultCols: 4,
            defaultHeight: 'compact',
            kind: 'manual'
        }
    ];

    const chartInstances = {};
    const renderedPayloads = {};

    function esc(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function fmtNum(val, dec) {
        if (val === null || val === undefined || isNaN(Number(val))) return '-';
        return Number(val).toLocaleString('id-ID', {
            minimumFractionDigits: dec || 0,
            maximumFractionDigits: dec !== undefined ? dec : 2
        });
    }

    function fmtRp(val) {
        if (val === null || val === undefined || isNaN(Number(val))) return 'Rp 0';
        return 'Rp ' + Math.round(Number(val)).toLocaleString('id-ID');
    }

    function fmtShortDate(iso) {
        if (!iso) return '';
        const parts = String(iso).split('-');
        if (parts.length !== 3) return iso;
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        return parts[2] + ' ' + (months[parseInt(parts[1], 10) - 1] || parts[1]);
    }

    // Smart DataStore with request deduplication per filter window
    const DataStore = {
        cache: {},
        pending: {},
        endpoints: {
            utility: '/utility/dashboard/machine-data',
            maintenance: '/mtc/dashboard/maintenance/data',
            wwtp: '/dashboard/wwtp/wco-data',
            uploadImage: '/dashboard/presentasi-weekly/upload-image'
        },

        setEndpoints(eps) {
            Object.assign(this.endpoints, eps || {});
        },

        invalidate() {
            this.cache = {};
            this.pending = {};
        },

        buildUrl(source, section, filter) {
            const start = filter.startDate;
            const end = filter.endDate;
            const year = start ? start.substring(0, 4) : new Date().getFullYear();

            if (source === 'utility') {
                const params = new URLSearchParams({
                    section: section,
                    mode: 'custom',
                    start_date: start,
                    end_date: end,
                    cost_year: year,
                    genset_year: year
                });
                return this.endpoints.utility + '?' + params.toString();
            }

            if (source === 'maintenance') {
                const params = new URLSearchParams({
                    section: section,
                    filter_type: 'custom',
                    start_date: start,
                    end_date: end,
                    year: year
                });
                return this.endpoints.maintenance + '?' + params.toString();
            }

            if (source === 'wwtp') {
                const params = new URLSearchParams({
                    section: section,
                    start_date: start,
                    end_date: end
                });
                return this.endpoints.wwtp + '?' + params.toString();
            }

            return null;
        },

        async fetchSection(source, section, filter) {
            const key = `${source}|${section}|${filter.startDate}|${filter.endDate}`;
            if (this.cache[key]) return this.cache[key];
            if (this.pending[key]) return this.pending[key];

            const url = this.buildUrl(source, section, filter);
            if (!url) return null;

            const promise = fetch(url, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(async (res) => {
                    if (!res.ok) {
                        throw new Error(`HTTP ${res.status}`);
                    }
                    const json = await res.json();
                    this.cache[key] = json;
                    delete this.pending[key];
                    return json;
                })
                .catch((err) => {
                    delete this.pending[key];
                    throw err;
                });

            this.pending[key] = promise;
            return promise;
        }
    };

    function destroyChart(id) {
        if (chartInstances[id]) {
            try {
                chartInstances[id].destroy();
            } catch (e) {
                // ignore destroy errors
            }
            delete chartInstances[id];
        }
    }

    function getChartHeight(heightMode, isPresent) {
        if (isPresent) {
            if (heightMode === 'compact') return 220;
            if (heightMode === 'tall') return 420;
            return 310;
        }
        if (heightMode === 'compact') return 165;
        if (heightMode === 'tall') return 285;
        return 215;
    }

    function baseChartOptions(height) {
        return {
            chart: {
                height: height,
                fontFamily: 'Plus Jakarta Sans, Inter, sans-serif',
                toolbar: { show: false },
                animations: { enabled: false },
                background: 'transparent'
            },
            grid: {
                borderColor: '#E2E8F0',
                strokeDashArray: 3,
                padding: { left: 6, right: 8, top: 4, bottom: 0 }
            },
            legend: {
                position: 'top',
                horizontalAlign: 'right',
                fontSize: '11px',
                fontWeight: 600,
                labels: { colors: '#334155' },
                markers: { width: 9, height: 9, radius: 2 }
            },
            tooltip: {
                theme: 'light',
                style: { fontSize: '11px' }
            },
            dataLabels: { enabled: false }
        };
    }

    function renderKpiStrip(container, items) {
        const cols = items.length >= 6 ? 3 : items.length >= 4 ? 4 : items.length || 1;
        let html = `<div class="wp-kpi-grid" style="grid-template-columns: repeat(${cols}, minmax(0, 1fr));">`;
        items.forEach((item) => {
            const tone = item.tone || 'neutral'; // ok | danger | warn | crimson | neutral
            html += `
                <div class="wp-kpi-box wp-tone-${tone}">
                    <div class="wp-kpi-label">${esc(item.label)}</div>
                    <div class="wp-kpi-value">${esc(item.value)}</div>
                    <div class="wp-kpi-sub">${esc(item.sub || '')}</div>
                </div>
            `;
        });
        html += '</div>';
        container.innerHTML = html;
    }

    function renderTable(container, headers, rows, emptyMsg) {
        if (!rows || !rows.length) {
            renderEmpty(container, emptyMsg || 'Belum ada data tabel untuk periode ini.');
            return;
        }
        let html = '<div class="wp-table-wrap"><table class="wp-table"><thead><tr>';
        headers.forEach((h) => {
            html += `<th class="${h.align === 'right' ? 'text-end' : h.align === 'center' ? 'text-center' : ''}">${esc(h.label)}</th>`;
        });
        html += '</tr></thead><tbody>';
        rows.forEach((r) => {
            html += '<tr>';
            r.forEach((cell, idx) => {
                const align = headers[idx] && headers[idx].align;
                const cls = align === 'right' ? 'text-end' : align === 'center' ? 'text-center' : '';
                if (cell && typeof cell === 'object') {
                    html += `<td class="${cls}"><span class="wp-status-tag wp-tag-${esc(cell.tone || 'neutral')}">${esc(cell.text)}</span></td>`;
                } else {
                    html += `<td class="${cls}">${esc(cell)}</td>`;
                }
            });
            html += '</tr>';
        });
        html += '</tbody></table></div>';
        container.innerHTML = html;
    }

    function renderLoading(container, label) {
        container.innerHTML = `
            <div class="wp-state wp-state-loading" role="status" aria-live="polite">
                <span class="wp-spinner" aria-hidden="true"></span>
                <span>Memuat ${esc(label || 'data dashboard')}...</span>
            </div>
        `;
    }

    function renderEmpty(container, message) {
        container.innerHTML = `
            <div class="wp-state wp-state-empty">
                <i class="mdi mdi-database-off-outline" aria-hidden="true"></i>
                <div>
                    <div class="wp-state-title">Data tidak tersedia</div>
                    <div class="wp-state-desc">${esc(message || 'Tidak ada catatan pada rentang tanggal yang dipilih. Ubah periode di bar atas.')}</div>
                </div>
            </div>
        `;
    }

    function renderError(container, errMsg, onRetry) {
        container.innerHTML = `
            <div class="wp-state wp-state-error" role="alert">
                <i class="mdi mdi-alert-circle-outline" aria-hidden="true"></i>
                <div>
                    <div class="wp-state-title">Gagal memuat data</div>
                    <div class="wp-state-desc">${esc(errMsg || 'Terjadi kendala saat mengambil API dashboard.')}</div>
                </div>
                <button type="button" class="wp-retry-btn">Coba Lagi</button>
            </div>
        `;
        const btn = container.querySelector('.wp-retry-btn');
        if (btn && typeof onRetry === 'function') {
            btn.addEventListener('click', onRetry);
        }
    }

    function mountApexChart(container, instanceId, options) {
        destroyChart(instanceId);
        container.innerHTML = `<div class="wp-chart-mount" id="chart-${esc(instanceId)}"></div>`;
        const el = container.querySelector('.wp-chart-mount');
        const chart = new ApexCharts(el, options);
        chart.render();
        chartInstances[instanceId] = chart;
        return chart;
    }

    async function renderWidget(container, widget, filter, options) {
        const opts = options || {};
        const instanceId = widget.id;
        const chartH = getChartHeight(widget.height || 'normal', !!opts.isPresent);

        // Manual widgets (no network call)
        if (widget.type === 'manual_insight') {
            destroyChart(instanceId);
            const heading = widget.data && widget.data.heading ? widget.data.heading : 'Analisis & Catatan Utama';
            const bullets = widget.data && Array.isArray(widget.data.bullets) && widget.data.bullets.length
                ? widget.data.bullets
                : [
                    'Ringkasan performa minggu ini dibandingkan dengan target standar.',
                    'Temuan utama yang perlu perhatian lintas tim Utility, Maintenance, dan WWTP.',
                    'Tindak lanjut prioritas untuk minggu berikutnya.'
                ];

            renderedPayloads[instanceId] = { kind: 'insight', heading, bullets };

            if (opts.readOnly) {
                container.innerHTML = `
                    <div class="wp-insight-box">
                        <div class="wp-insight-title">${esc(heading)}</div>
                        <ul class="wp-insight-list">
                            ${bullets.map((b) => `<li>${esc(b)}</li>`).join('')}
                        </ul>
                    </div>
                `;
            } else {
                container.innerHTML = `
                    <div class="wp-insight-box">
                        <div class="wp-insight-title" contenteditable="true" data-manual-field="heading">${esc(heading)}</div>
                        <textarea class="wp-insight-editor" rows="5" aria-label="Poin analisis, satu baris per poin">${esc(bullets.join('\n'))}</textarea>
                        <div class="wp-editor-hint">Tulis satu poin per baris. Perubahan tersimpan otomatis.</div>
                    </div>
                `;
                const titleEl = container.querySelector('[data-manual-field="heading"]');
                const ta = container.querySelector('.wp-insight-editor');
                const sync = () => {
                    widget.data = {
                        heading: titleEl.textContent.trim() || 'Analisis & Catatan Utama',
                        bullets: ta.value.split('\n').map((s) => s.trim()).filter(Boolean)
                    };
                    renderedPayloads[instanceId] = { kind: 'insight', ...widget.data };
                    if (opts.onChange) opts.onChange();
                };
                titleEl.addEventListener('blur', sync);
                ta.addEventListener('input', sync);
            }
            return;
        }

        if (widget.type === 'manual_action_plan') {
            destroyChart(instanceId);
            const items = widget.data && Array.isArray(widget.data.items) && widget.data.items.length
                ? widget.data.items
                : [
                    { title: 'Optimalisasi PM Preventive', desc: 'Pastikan kepatuhan jadwal inspeksi mingguan >= 95%.', status: 'ON PROGRESS' },
                    { title: 'Pengendalian Kuota Air & Energi', desc: 'Monitoring pemakaian sumur bor dan efisiensi batubara/FG.', status: 'OPEN' },
                    { title: 'Stabilitas Effluent WWTP', desc: 'Jaga nilai COD <= 300 ppm dan TSS <= 100 ppm.', status: 'ON PROGRESS' }
                ];

            renderedPayloads[instanceId] = { kind: 'action_plan', items };

            const renderActionHtml = () => {
                let html = '<div class="wp-action-list">';
                items.forEach((it, idx) => {
                    const num = String(idx + 1).padStart(2, '0');
                    const statusTone = /done|selesai/i.test(it.status) ? 'ok' : /open/i.test(it.status) ? 'neutral' : 'warn';
                    html += `
                        <div class="wp-action-item" data-action-idx="${idx}">
                            <div class="wp-action-num">${num}</div>
                            <div class="wp-action-body">
                                <div class="wp-action-top">
                                    <div class="wp-action-title" ${opts.readOnly ? '' : 'contenteditable="true" data-af="title"'}>${esc(it.title)}</div>
                                    <span class="wp-status-tag wp-tag-${statusTone}" ${opts.readOnly ? '' : 'contenteditable="true" data-af="status"'}>${esc(it.status || 'OPEN')}</span>
                                </div>
                                <div class="wp-action-desc" ${opts.readOnly ? '' : 'contenteditable="true" data-af="desc"'}>${esc(it.desc)}</div>
                            </div>
                        </div>
                    `;
                });
                html += '</div>';
                if (!opts.readOnly) {
                    html += `
                        <div class="wp-action-controls">
                            <button type="button" class="wp-mini-btn" data-act="add">+ Tambah Poin</button>
                            ${items.length > 1 ? '<button type="button" class="wp-mini-btn" data-act="remove">- Hapus Terakhir</button>' : ''}
                        </div>
                    `;
                }
                container.innerHTML = html;

                if (!opts.readOnly) {
                    container.querySelectorAll('.wp-action-item').forEach((row) => {
                        const i = parseInt(row.dataset.actionIdx, 10);
                        row.querySelectorAll('[data-af]').forEach((el) => {
                            el.addEventListener('blur', () => {
                                items[i][el.dataset.af] = el.textContent.trim();
                                widget.data = { items };
                                renderedPayloads[instanceId] = { kind: 'action_plan', items };
                                if (opts.onChange) opts.onChange();
                            });
                        });
                    });
                    const addBtn = container.querySelector('[data-act="add"]');
                    if (addBtn) {
                        addBtn.addEventListener('click', () => {
                            items.push({ title: 'Program Perbaikan Baru', desc: 'Deskripsi singkat langkah kerja dan PIC.', status: 'OPEN' });
                            widget.data = { items };
                            if (opts.onChange) opts.onChange();
                            renderActionHtml();
                        });
                    }
                    const remBtn = container.querySelector('[data-act="remove"]');
                    if (remBtn) {
                        remBtn.addEventListener('click', () => {
                            items.pop();
                            widget.data = { items };
                            if (opts.onChange) opts.onChange();
                            renderActionHtml();
                        });
                    }
                }
            };

            renderActionHtml();
            return;
        }

        if (widget.type === 'manual_photo') {
            destroyChart(instanceId);
            const photos = (widget.data && Array.isArray(widget.data.photos)) ? widget.data.photos : [];
            widget.data = { photos };
            renderedPayloads[instanceId] = { kind: 'photo', photos };

            const renderPhotoUi = () => {
                const cols = photos.length <= 1 ? 1 : 2;
                let html = '';

                if (photos.length) {
                    html += `<div class="wp-photo-grid" style="grid-template-columns: repeat(${cols}, minmax(0, 1fr));">`;
                    photos.forEach((p, idx) => {
                        html += `
                            <figure class="wp-photo-card" data-photo-idx="${idx}">
                                <div class="wp-photo-img-wrap">
                                    <img src="${esc(p.url)}" alt="${esc(p.caption || 'Dokumentasi lapangan')}" width="400" height="240">
                                    ${opts.readOnly ? '' : `<button type="button" class="wp-photo-del" data-del-photo="${idx}" aria-label="Hapus foto"><i class="mdi mdi-close" aria-hidden="true"></i></button>`}
                                </div>
                                <figcaption class="wp-photo-caption" ${opts.readOnly ? '' : 'contenteditable="true" data-cap-idx="' + idx + '"'}>${esc(p.caption || 'Keterangan foto')}</figcaption>
                            </figure>
                        `;
                    });
                    html += '</div>';
                } else if (opts.readOnly) {
                    html += '<div class="wp-state"><div class="wp-state-desc">Belum ada foto yang diunggah.</div></div>';
                } else {
                    html += `
                        <div class="wp-photo-empty">
                            <i class="mdi mdi-camera-plus-outline" aria-hidden="true"></i>
                            <div class="wp-state-title">Unggah Foto Dokumentasi</div>
                            <div class="wp-state-desc">JPG, PNG, atau WEBP (maks 10MB, otomatis dikompresi hingga 4 foto per blok).</div>
                        </div>
                    `;
                }

                if (!opts.readOnly && photos.length < 4) {
                    html += `
                        <div class="wp-photo-bar">
                            <label class="wp-mini-btn wp-upload-label">
                                <i class="mdi mdi-upload" aria-hidden="true"></i>
                                <span>${photos.length ? 'Tambah Foto' : 'Pilih Foto'}</span>
                                <input type="file" accept="image/jpeg,image/png,image/webp" multiple class="wp-file-input" style="display:none;">
                            </label>
                            <span class="wp-upload-status"></span>
                        </div>
                    `;
                }

                container.innerHTML = html;

                if (!opts.readOnly) {
                    // Caption edit
                    container.querySelectorAll('[data-cap-idx]').forEach((el) => {
                        el.addEventListener('blur', () => {
                            const i = parseInt(el.dataset.capIdx, 10);
                            if (photos[i]) {
                                photos[i].caption = el.textContent.trim();
                                widget.data = { photos };
                                renderedPayloads[instanceId] = { kind: 'photo', photos };
                                if (opts.onChange) opts.onChange();
                            }
                        });
                    });

                    // Delete photo
                    container.querySelectorAll('[data-del-photo]').forEach((btn) => {
                        btn.addEventListener('click', () => {
                            const i = parseInt(btn.dataset.delPhoto, 10);
                            photos.splice(i, 1);
                            widget.data = { photos };
                            renderedPayloads[instanceId] = { kind: 'photo', photos };
                            if (opts.onChange) opts.onChange();
                            renderPhotoUi();
                        });
                    });

                    // Upload photo(s)
                    const fileInput = container.querySelector('.wp-file-input');
                    const statusEl = container.querySelector('.wp-upload-status');
                    if (fileInput) {
                        fileInput.addEventListener('change', async () => {
                            const files = Array.from(fileInput.files || []).slice(0, Math.max(0, 4 - photos.length));
                            if (!files.length) return;
                            const csrf = document.querySelector('meta[name="csrf-token"]');
                            const token = csrf ? csrf.getAttribute('content') : '';

                            if (statusEl) statusEl.textContent = 'Mengunggah foto...';
                            for (const file of files) {
                                const fd = new FormData();
                                fd.append('image', file);
                                try {
                                    const res = await fetch(DataStore.endpoints.uploadImage, {
                                        method: 'POST',
                                        headers: {
                                            'X-CSRF-TOKEN': token,
                                            'Accept': 'application/json',
                                            'X-Requested-With': 'XMLHttpRequest'
                                        },
                                        body: fd
                                    });
                                    const json = await res.json();
                                    if (!res.ok || !json.url) {
                                        throw new Error(json.message || 'Gagal mengunggah foto');
                                    }
                                    const baseName = file.name.replace(/\.[^/.]+$/, '').replace(/[_-]+/g, ' ');
                                    photos.push({ url: json.url, caption: baseName || 'Dokumentasi' });
                                } catch (err) {
                                    if (statusEl) statusEl.textContent = err.message || 'Upload gagal';
                                }
                            }
                            widget.data = { photos };
                            renderedPayloads[instanceId] = { kind: 'photo', photos };
                            if (opts.onChange) opts.onChange();
                            renderPhotoUi();
                        });
                    }
                }
            };

            renderPhotoUi();
            return;
        }

        if (widget.type === 'manual_kpi') {
            destroyChart(instanceId);
            const d = Object.assign({
                label: 'TARGET PRIORITAS MINGGU INI',
                value: '100%',
                sub: 'Klik teks untuk mengubah angka & keterangan'
            }, widget.data || {});

            renderedPayloads[instanceId] = { kind: 'kpi', items: [{ label: d.label, value: d.value, sub: d.sub, tone: 'crimson' }] };

            container.innerHTML = `
                <div class="wp-kpi-box wp-tone-crimson wp-kpi-hero">
                    <div class="wp-kpi-label" ${opts.readOnly ? '' : 'contenteditable="true" data-mf="label"'}>${esc(d.label)}</div>
                    <div class="wp-kpi-value" ${opts.readOnly ? '' : 'contenteditable="true" data-mf="value"'}>${esc(d.value)}</div>
                    <div class="wp-kpi-sub" ${opts.readOnly ? '' : 'contenteditable="true" data-mf="sub"'}>${esc(d.sub)}</div>
                </div>
            `;
            if (!opts.readOnly) {
                container.querySelectorAll('[data-mf]').forEach((el) => {
                    el.addEventListener('blur', () => {
                        d[el.dataset.mf] = el.textContent.trim();
                        widget.data = d;
                        renderedPayloads[instanceId] = { kind: 'kpi', items: [{ label: d.label, value: d.value, sub: d.sub, tone: 'crimson' }] };
                        if (opts.onChange) opts.onChange();
                    });
                });
            }
            return;
        }

        // Live dashboard widgets
        const meta = CATALOG.find((c) => c.type === widget.type);
        if (!meta) {
            renderError(container, 'Tipe widget tidak dikenali.');
            return;
        }

        renderLoading(container, meta.title);

        try {
            // ================= 1. ENGINEERING UTILITY =================
            if (widget.type === 'util_kpi_smkp') {
                const res = await DataStore.fetchSection('utility', 'cost_smkp', filter);
                const s = res && res.cost_smkp && res.cost_smkp.summary;
                if (!s) return renderEmpty(container, 'Data SMKP & Utility Cost belum tersedia untuk tahun ini.');
                const bbOk = s.avg_bb_per_fg > 0 && s.avg_bb_per_fg <= s.target_bb;
                const lOk = s.avg_listrik_per_km > 0 && s.avg_listrik_per_km <= s.target_listrik;
                const items = [
                    {
                        label: 'AVG BATUBARA / FG',
                        value: fmtNum(s.avg_bb_per_fg, 2) + ' kg/ton',
                        sub: `Target <= ${s.target_bb} | Latest (${s.latest_month}): ${fmtNum(s.latest_bb_per_fg, 2)}`,
                        tone: s.avg_bb_per_fg === 0 ? 'neutral' : (bbOk ? 'ok' : 'danger')
                    },
                    {
                        label: 'AVG LISTRIK / KM',
                        value: fmtNum(s.avg_listrik_per_km, 2) + ' kWh/ton',
                        sub: `Target <= ${s.target_listrik} | Latest (${s.latest_month}): ${fmtNum(s.latest_listrik_per_km, 2)}`,
                        tone: s.avg_listrik_per_km === 0 ? 'neutral' : (lOk ? 'ok' : 'danger')
                    },
                    {
                        label: 'TOTAL UTILITY COST (' + (res.cost_smkp.year || '') + ')',
                        value: 'Rp ' + fmtNum(s.total_utility_cost_jt, 1) + ' Jt',
                        sub: `Rata-rata: Rp ${fmtNum(s.avg_utility_cost_jt, 1)} Jt/bln`,
                        tone: 'crimson'
                    },
                    {
                        label: 'COST BULAN TERAKHIR',
                        value: 'Rp ' + fmtNum(s.latest_utility_cost_jt, 1) + ' Jt',
                        sub: `Periode tercatat: ${s.latest_month}`,
                        tone: 'neutral'
                    }
                ];
                renderedPayloads[instanceId] = { kind: 'kpi', items };
                renderKpiStrip(container, items);
                return;
            }

            if (widget.type === 'util_chart_smkp') {
                const res = await DataStore.fetchSection('utility', 'cost_smkp', filter);
                const months = (res && res.cost_smkp && res.cost_smkp.months) || [];
                const active = months.filter((m) => m.has_data);
                if (!active.length) return renderEmpty(container, 'Belum ada data bulanan SMKP pada tahun ini.');

                const cats = months.map((m) => m.month_name);
                const bbSeries = months.map((m) => m.bb_per_fg);
                const lSeries = months.map((m) => m.listrik_per_km);

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'line' }),
                    series: [
                        { name: 'BB / FG (kg/ton)', data: bbSeries },
                        { name: 'Listrik / KM (kWh/ton)', data: lSeries }
                    ],
                    colors: [WCO_COLORS.crimson, WCO_COLORS.slateDark],
                    stroke: { width: [3, 2.5], curve: 'smooth' },
                    markers: { size: 4, strokeWidth: 2, strokeColors: '#ffffff' },
                    xaxis: { categories: cats, labels: { style: { colors: '#475569', fontSize: '11px' } } },
                    yaxis: { labels: { style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'util_chart_utility_cost') {
                const res = await DataStore.fetchSection('utility', 'cost_smkp', filter);
                const months = (res && res.cost_smkp && res.cost_smkp.months) || [];
                const active = months.filter((m) => m.has_data);
                if (!active.length) return renderEmpty(container, 'Belum ada data bulanan Utility Cost pada tahun ini.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'bar' }),
                    series: [{ name: 'Utility Cost (Rp Jt)', data: months.map((m) => m.utility_cost_jt) }],
                    colors: [WCO_COLORS.crimson],
                    plotOptions: { bar: { columnWidth: '55%', borderRadius: 3, dataLabels: { position: 'top' } } },
                    dataLabels: { enabled: true, formatter: (v) => v ? fmtNum(v, 0) : '', offsetY: -16, style: { fontSize: '9.5px', colors: [WCO_COLORS.slateDark] } },
                    xaxis: { categories: months.map((m) => m.month_name), labels: { style: { colors: '#475569', fontSize: '11px' } } },
                    yaxis: { labels: { formatter: (v) => fmtNum(v, 0) + ' Jt', style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'util_chart_water_raw') {
                const res = await DataStore.fetchSection('utility', 'water_usage', filter);
                const raw = res && res.water_usage && res.water_usage.raw;
                const items = (raw && raw.items) || [];
                if (!items.length) return renderEmpty(container, 'Belum ada data pemakaian air mentah pada periode ini.');

                const cats = items.map((i) => i.sumber || i.name || i.jenis_pemakaian || '-');
                const aktual = items.map((i) => Number(i.aktual || i.total_pemakaian || 0));
                const quota = items.map((i) => Number(i.quota || i.expected_quota || 0));

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'bar' }),
                    series: [
                        { name: 'Aktual (m3)', data: aktual },
                        { name: 'Kuota (m3)', data: quota }
                    ],
                    colors: [WCO_COLORS.crimson, '#94A3B8'],
                    plotOptions: { bar: { columnWidth: '58%', borderRadius: 3 } },
                    xaxis: { categories: cats, labels: { style: { colors: '#475569', fontSize: '11px' } } },
                    yaxis: { labels: { style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'util_chart_water_proses') {
                const res = await DataStore.fetchSection('utility', 'water_usage', filter);
                const items = (res && res.water_usage && res.water_usage.proses && res.water_usage.proses.items) || [];
                if (!items.length) return renderEmpty(container, 'Belum ada data pemakaian air proses pada periode ini.');

                const top = items.slice(0, 8);
                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'bar' }),
                    series: [{ name: 'Pemakaian (m3)', data: top.map((i) => Number(i.total_pemakaian || 0)) }],
                    colors: [WCO_COLORS.slateDark],
                    plotOptions: { bar: { horizontal: true, barHeight: '62%', borderRadius: 3 } },
                    xaxis: { categories: top.map((i) => i.jenis_pemakaian || '-'), labels: { style: { colors: '#475569', fontSize: '11px' } } },
                    yaxis: { labels: { style: { colors: '#334155', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'util_chart_compressor') {
                const res = await DataStore.fetchSection('utility', 'compressor', filter);
                const trends = (res && res.compressor && res.compressor.daily_trends) || [];
                if (!trends.length) return renderEmpty(container, 'Belum ada log running hour compressor pada periode ini.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'line' }),
                    series: [
                        { name: 'GA57', data: trends.map((t) => Number(t.ga57_avg || 0)) },
                        { name: 'IR55', data: trends.map((t) => Number(t.ir55_avg || 0)) },
                        { name: 'GA55', data: trends.map((t) => Number(t.ga55_avg || 0)) }
                    ],
                    colors: [WCO_COLORS.crimson, WCO_COLORS.slateDark, WCO_COLORS.teal],
                    stroke: { width: 2.5, curve: 'smooth' },
                    markers: { size: 3 },
                    xaxis: { categories: trends.map((t) => fmtShortDate(t.tanggal)), labels: { style: { colors: '#475569', fontSize: '11px' } } },
                    yaxis: { labels: { style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'util_chart_ahu') {
                const res = await DataStore.fetchSection('utility', 'ahu', filter);
                const s = res && res.ahu && res.ahu.summary;
                if (!s || !s.count) return renderEmpty(container, 'Belum ada log AHU pada periode ini.');

                const items = [
                    { label: 'AVG TEMP OUT AHU', value: fmtNum(s.temp_out_avg, 1) + ' C', sub: `Min: ${fmtNum(s.temp_out_min, 1)} C | Max: ${fmtNum(s.temp_out_max, 1)} C`, tone: 'crimson' },
                    { label: 'AMPERE AHU 1 / 2', value: `${fmtNum(s.ampere_1_avg, 1)} / ${fmtNum(s.ampere_2_avg, 1)} A`, sub: 'Rata-rata arus periode', tone: 'neutral' },
                    { label: 'AMPERE AHU 3 / 4', value: `${fmtNum(s.ampere_3_avg, 1)} / ${fmtNum(s.ampere_4_avg, 1)} A`, sub: `Total log: ${s.count} catatan`, tone: 'neutral' }
                ];
                renderedPayloads[instanceId] = { kind: 'kpi', items };
                renderKpiStrip(container, items);
                return;
            }

            if (widget.type === 'util_chart_cooling_tower') {
                const res = await DataStore.fetchSection('utility', 'cooling_tower', filter);
                const trends = (res && res.cooling_tower && res.cooling_tower.daily_trends) || [];
                if (!trends.length) return renderEmpty(container, 'Belum ada data cooling tower pada periode ini.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'line' }),
                    series: [
                        { name: 'Temp Out (C)', data: trends.map((t) => Number(t.temp_out_avg || 0)) },
                        { name: 'Pressure Out (Bar)', data: trends.map((t) => Number(t.pressure_out_avg || 0)) }
                    ],
                    colors: [WCO_COLORS.crimson, WCO_COLORS.blue],
                    stroke: { width: 2.5, curve: 'smooth' },
                    markers: { size: 3 },
                    xaxis: { categories: trends.map((t) => fmtShortDate(t.tanggal)), labels: { style: { colors: '#475569', fontSize: '11px' } } },
                    yaxis: [
                        { title: { text: 'Temp (C)', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } },
                        { opposite: true, title: { text: 'Bar', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } }
                    ]
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'util_kpi_mdp') {
                const res = await DataStore.fetchSection('utility', 'mdp', filter);
                const s = res && res.mdp && res.mdp.summary;
                if (!s || !s.count) return renderEmpty(container, 'Belum ada laporan MDP pada periode ini.');
                const latest = s.latest || {};
                const items = [
                    { label: 'ARUS RATA-RATA (I1/I2/I3)', value: `${fmtNum(latest.arus_i1, 0)} / ${fmtNum(latest.arus_i2, 0)} / ${fmtNum(latest.arus_i3, 0)} A`, sub: 'Pembacaan terakhir MDP', tone: 'neutral' },
                    { label: 'DAYA AKTIF (P1/P2/P3)', value: `${fmtNum(latest.daya_p1, 1)} / ${fmtNum(latest.daya_p2, 1)} / ${fmtNum(latest.daya_p3, 1)}`, sub: `Total log periode: ${s.count} catatan`, tone: 'crimson' },
                    { label: 'STATUS TRAFO & OIL', value: latest.status || 'Normal', sub: `Level Oil: ${latest.level_oil || '-'}`, tone: /normal|ok/i.test(latest.status || 'ok') ? 'ok' : 'warn' }
                ];
                renderedPayloads[instanceId] = { kind: 'kpi', items };
                renderKpiStrip(container, items);
                return;
            }

            if (widget.type === 'util_table_genset') {
                const res = await DataStore.fetchSection('utility', 'genset', filter);
                const g = res && res.genset;
                const runs = (g && g.runs) || [];
                if (!runs.length) return renderEmpty(container, 'Belum ada catatan warming up genset pada tahun ini.');

                const headers = [
                    { label: 'Tanggal' },
                    { label: 'Speed', align: 'right' },
                    { label: 'Temp (C)', align: 'right' },
                    { label: 'Oil Press', align: 'right' },
                    { label: 'RH', align: 'right' }
                ];
                const rows = runs.slice(-6).reverse().map((r) => [
                    fmtShortDate(r.tanggal) + ' ' + (r.jam || ''),
                    fmtNum(r.engine_speed, 0),
                    fmtNum(r.engine_temperature, 1),
                    fmtNum(r.engine_oil_pressure, 1),
                    fmtNum(r.running_hour, 1)
                ]);
                renderedPayloads[instanceId] = { kind: 'table', headers, rows };
                renderTable(container, headers, rows);
                return;
            }

            if (widget.type === 'util_table_water_quality') {
                const res = await DataStore.fetchSection('utility', 'analisis_utility', filter);
                const ws = res && res.analisis_utility && res.analisis_utility.water_systems;
                if (!ws) return renderEmpty(container, 'Belum ada data analisa kualitas air pada periode ini.');
                const systems = [ws.cooling_tower, ws.reverse_osmosis, ws.water_softener, ws.boiler, ws.fresh_water].filter(Boolean);
                if (!systems.length) return renderEmpty(container, 'Belum ada data analisa kualitas air pada periode ini.');

                const headers = [
                    { label: 'Sistem Air' },
                    { label: 'pH', align: 'right' },
                    { label: 'TDS (ppm)', align: 'right' },
                    { label: 'Hardness', align: 'right' }
                ];
                const rows = systems.map((s) => [
                    s.name || '-',
                    fmtNum(s.ph, 2),
                    fmtNum(s.tds, 1),
                    fmtNum(s.hardness, 1)
                ]);
                renderedPayloads[instanceId] = { kind: 'table', headers, rows };
                renderTable(container, headers, rows);
                return;
            }

            // ================= 2. MAINTENANCE =================
            if (widget.type === 'mtc_kpi_summary') {
                const [sched, rel, cost] = await Promise.all([
                    DataStore.fetchSection('maintenance', 'schedule', filter),
                    DataStore.fetchSection('maintenance', 'reliability', filter),
                    DataStore.fetchSection('maintenance', 'cost', filter)
                ]);
                const kSched = sched && sched.kpi && sched.kpi.schedule_completion;
                const kRel = (rel && rel.kpi) || {};
                const kCost = cost && cost.kpi && cost.kpi.cost;

                const items = [
                    {
                        label: 'SCHEDULE PM',
                        value: kSched ? fmtNum(kSched.value, 1) + '%' : '-',
                        sub: kSched ? `${kSched.completed_count}/${kSched.planned_count} selesai (Target >= 95%)` : 'Target >= 95%',
                        tone: kSched && kSched.status === 'optimal' ? 'ok' : 'danger'
                    },
                    {
                        label: 'TOTAL BREAKDOWN',
                        value: kRel.total_breakdown ? kRel.total_breakdown.value + 'x' : '-',
                        sub: kRel.total_breakdown ? kRel.total_breakdown.subtext : 'Paket Korektif',
                        tone: kRel.total_breakdown && kRel.total_breakdown.status === 'optimal' ? 'ok' : 'danger'
                    },
                    {
                        label: 'DOWNTIME',
                        value: kRel.downtime ? fmtNum(kRel.downtime.percentage, 2) + '%' : '-',
                        sub: kRel.downtime ? `${fmtNum(kRel.downtime.hours, 1)} Jam (Target <= 2%)` : 'Target <= 2%',
                        tone: kRel.downtime && kRel.downtime.status === 'optimal' ? 'ok' : 'danger'
                    },
                    {
                        label: 'MTTR',
                        value: kRel.mttr ? fmtNum(kRel.mttr.value, 2) + ' Jam' : '-',
                        sub: 'Target <= 3.0 Jam',
                        tone: kRel.mttr && kRel.mttr.status === 'optimal' ? 'ok' : 'danger'
                    },
                    {
                        label: 'MTBF',
                        value: kRel.mtbf ? fmtNum(kRel.mtbf.value, 0) + ' Jam' : '-',
                        sub: 'Target >= 612 Jam',
                        tone: kRel.mtbf && kRel.mtbf.status === 'optimal' ? 'ok' : 'danger'
                    },
                    {
                        label: 'MAINTENANCE COST',
                        value: kCost ? kCost.value : '-',
                        sub: kCost ? `Utilisasi: ${fmtNum(kCost.budget_utilization, 1)}% dari budget` : 'Dept. ENG',
                        tone: kCost && kCost.status === 'optimal' ? 'ok' : 'danger'
                    }
                ];
                renderedPayloads[instanceId] = { kind: 'kpi', items };
                renderKpiStrip(container, items);
                return;
            }

            if (widget.type === 'mtc_chart_schedule') {
                const res = await DataStore.fetchSection('maintenance', 'schedule', filter);
                const ch = res && res.charts && res.charts.schedule_maintenance;
                if (!ch || !ch.series || !ch.series.length) return renderEmpty(container, 'Belum ada data jadwal PM pada periode ini.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'bar' }),
                    series: ch.series.map((s) => ({ name: s.name, data: s.data })),
                    colors: [WCO_COLORS.crimson, WCO_COLORS.slateDark, WCO_COLORS.teal, WCO_COLORS.amber],
                    plotOptions: { bar: { columnWidth: '58%', borderRadius: 3 } },
                    xaxis: { categories: ch.categories || [], labels: { style: { colors: '#475569', fontSize: '11px' } } },
                    yaxis: { max: 100, labels: { formatter: (v) => v + '%', style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'mtc_chart_breakdown') {
                const res = await DataStore.fetchSection('maintenance', 'reliability', filter);
                const ch = res && res.charts && res.charts.total_breakdown;
                if (!ch || !ch.series || !ch.series.length) return renderEmpty(container, 'Belum ada data breakdown pada periode ini.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'bar' }),
                    series: ch.series.map((s) => ({ name: s.name, data: s.data })),
                    colors: [WCO_COLORS.crimson],
                    plotOptions: { bar: { columnWidth: '48%', borderRadius: 3, dataLabels: { position: 'top' } } },
                    dataLabels: { enabled: true, offsetY: -16, style: { fontSize: '10px', colors: [WCO_COLORS.slateDark] } },
                    annotations: ch.target ? {
                        yaxis: [{ y: ch.target, borderColor: WCO_COLORS.crimsonBright, strokeDashArray: 4, label: { text: 'STD: ' + ch.target, style: { background: WCO_COLORS.crimsonBright, color: '#fff', fontSize: '10px' } } }]
                    } : {},
                    xaxis: { categories: ch.categories || [], labels: { style: { colors: '#475569', fontSize: '11px' } } },
                    yaxis: { labels: { style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'mtc_chart_downtime') {
                const res = await DataStore.fetchSection('maintenance', 'reliability', filter);
                const ch = res && res.charts && res.charts.total_downtime;
                if (!ch || !ch.series || !ch.series.length) return renderEmpty(container, 'Belum ada data downtime pada periode ini.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'line' }),
                    series: ch.series.map((s) => ({ name: s.name, data: s.data })),
                    colors: [WCO_COLORS.crimson],
                    stroke: { width: 3, curve: 'smooth' },
                    markers: { size: 5, strokeColors: '#fff', strokeWidth: 2 },
                    dataLabels: {
                        enabled: true,
                        formatter: (v) => fmtNum(v, 2) + '%',
                        offsetY: -8,
                        style: { fontSize: '10px', colors: [WCO_COLORS.crimson] }
                    },
                    annotations: {
                        yaxis: [{ y: ch.target || 2, borderColor: WCO_COLORS.green, strokeDashArray: 4, label: { text: 'Target <= ' + (ch.target || 2) + '%', style: { background: WCO_COLORS.green, color: '#fff', fontSize: '10px' } } }]
                    },
                    xaxis: { categories: ch.categories || [], labels: { style: { colors: '#475569', fontSize: '11px' } } },
                    yaxis: { labels: { formatter: (v) => fmtNum(v, 1) + '%', style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'mtc_chart_mttr_mtbf') {
                const res = await DataStore.fetchSection('maintenance', 'reliability', filter);
                const ch = res && res.charts && res.charts.mttr_mtbf_correlation;
                if (!ch || !ch.series || !ch.series.length) return renderEmpty(container, 'Belum ada data korelasi MTTR & MTBF.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'line' }),
                    series: ch.series,
                    colors: [WCO_COLORS.slateDark, WCO_COLORS.crimson],
                    stroke: { width: [2.5, 3], curve: 'smooth' },
                    markers: { size: 4 },
                    xaxis: { categories: ch.categories || [], labels: { style: { colors: '#475569', fontSize: '11px' } } },
                    yaxis: [
                        { title: { text: 'MTBF (Jam)', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } },
                        { opposite: true, title: { text: 'MTTR (Jam)', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } }
                    ]
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'mtc_chart_cost') {
                const res = await DataStore.fetchSection('maintenance', 'cost', filter);
                const ch = res && res.charts && res.charts.cost_maintenance;
                if (!ch || !ch.series || !ch.series.length) return renderEmpty(container, 'Belum ada data maintenance cost pada periode ini.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'bar' }),
                    series: ch.series.map((s) => ({ name: s.name, data: s.data })),
                    colors: [WCO_COLORS.crimson, '#94A3B8'],
                    plotOptions: { bar: { columnWidth: '52%', borderRadius: 3 } },
                    xaxis: { categories: ch.categories || [], labels: { style: { colors: '#475569', fontSize: '11px' } } },
                    yaxis: { labels: { formatter: (v) => v >= 1000000 ? (v / 1000000).toFixed(0) + ' Jt' : v, style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'mtc_table_top_machines') {
                const res = await DataStore.fetchSection('maintenance', 'top_machines', filter);
                const tables = (res && res.tables) || {};
                const hasMttr = Array.isArray(tables.top_mttr) && tables.top_mttr.length > 0;
                const list = hasMttr ? tables.top_mttr : (tables.top_cost || []);
                if (!list.length) return renderEmpty(container, 'Tidak ada data mesin korektif pada periode ini.');

                if (hasMttr) {
                    const headers = [
                        { label: 'Mesin' },
                        { label: 'Area' },
                        { label: 'Rata MTTR', align: 'right' },
                        { label: 'Status', align: 'center' }
                    ];
                    const rows = list.slice(0, 6).map((m) => {
                        const tone = m.status_color === 'danger' ? 'danger' : m.status_color === 'warning' ? 'warn' : 'ok';
                        return [
                            m.nama_mesin || m.name || '-',
                            m.area || '-',
                            fmtNum(m.rata_mttr, 2) + ' Jam',
                            { text: m.status || '-', tone }
                        ];
                    });
                    renderedPayloads[instanceId] = { kind: 'table', headers, rows };
                    renderTable(container, headers, rows);
                } else {
                    const headers = [
                        { label: 'Mesin' },
                        { label: 'Area' },
                        { label: 'Share', align: 'right' },
                        { label: 'Total Cost', align: 'right' }
                    ];
                    const rows = list.slice(0, 6).map((m) => [
                        m.nama_mesin || m.name || '-',
                        m.area || '-',
                        fmtNum(m.persentase || 0, 1) + '%',
                        m.total_cost_formatted || fmtRp(m.total_cost || 0)
                    ]);
                    renderedPayloads[instanceId] = { kind: 'table', headers, rows };
                    renderTable(container, headers, rows);
                }
                return;
            }

            if (widget.type === 'mtc_table_top_mtbf') {
                const res = await DataStore.fetchSection('maintenance', 'top_machines', filter);
                const list = (res && res.tables && res.tables.top_mtbf) || [];
                if (!list.length) return renderEmpty(container, 'Tidak ada data Top MTBF pada periode ini.');

                const headers = [
                    { label: 'Mesin' },
                    { label: 'Area' },
                    { label: 'Breakdown', align: 'center' },
                    { label: 'MTBF (Jam)', align: 'right' },
                    { label: 'Status', align: 'center' }
                ];
                const rows = list.slice(0, 6).map((m) => [
                    m.nama_mesin || '-',
                    m.area || '-',
                    String(m.breakdown_freq || 0) + 'x',
                    fmtNum(m.nilai_mtbf, 0) + ' Jam',
                    { text: m.status || '-', tone: m.status_color === 'danger' ? 'danger' : 'ok' }
                ]);
                renderedPayloads[instanceId] = { kind: 'table', headers, rows };
                renderTable(container, headers, rows);
                return;
            }

            if (widget.type === 'mtc_table_top_cost') {
                const res = await DataStore.fetchSection('maintenance', 'top_machines', filter);
                const list = (res && res.tables && res.tables.top_cost) || [];
                if (!list.length) return renderEmpty(container, 'Tidak ada data pemakaian biaya sparepart mesin pada periode ini.');

                const headers = [
                    { label: 'Mesin' },
                    { label: 'Area' },
                    { label: 'Share', align: 'right' },
                    { label: 'Total Cost', align: 'right' }
                ];
                const rows = list.slice(0, 6).map((m) => [
                    m.nama_mesin || '-',
                    m.area || '-',
                    fmtNum(m.persentase || 0, 1) + '%',
                    m.total_cost_formatted || fmtRp(m.total_cost || 0)
                ]);
                renderedPayloads[instanceId] = { kind: 'table', headers, rows };
                renderTable(container, headers, rows);
                return;
            }

            if (widget.type === 'mtc_chart_unit_off') {
                const res = await DataStore.fetchSection('maintenance', 'unit_off', filter);
                const ch = res && res.charts && res.charts.unit_off;
                if (!ch || !ch.series || !ch.series.length || Number(ch.total) === 0) {
                    return renderEmpty(container, 'Tidak ada unit berstatus Off pada periode ini (semua unit beroperasi).');
                }
                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'donut' }),
                    series: ch.series,
                    labels: ch.labels || [],
                    colors: [WCO_COLORS.crimson, WCO_COLORS.slateDark, WCO_COLORS.amber, WCO_COLORS.teal, WCO_COLORS.blue],
                    legend: { position: 'right', fontSize: '11px' },
                    plotOptions: { pie: { donut: { size: '62%', labels: { show: true, total: { show: true, label: 'Unit Off', formatter: () => String(ch.total || 0) } } } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'mtc_table_unit_off') {
                const res = await DataStore.fetchSection('maintenance', 'unit_off', filter);
                const list = (res && res.tables && res.tables.unit_off_list) || [];
                if (!list.length) return renderEmpty(container, 'Tidak ada unit berstatus Off pada periode ini.');

                const headers = [
                    { label: 'Mesin / Unit' },
                    { label: 'Area' },
                    { label: 'Tanggal' },
                    { label: 'Status', align: 'center' }
                ];
                const rows = list.slice(0, 6).map((u) => [
                    u.nama_mesin || u.mesin || '-',
                    u.area || u.jenis_mtc || '-',
                    fmtShortDate(u.tanggal) || '-',
                    { text: u.status || 'Off', tone: 'danger' }
                ]);
                renderedPayloads[instanceId] = { kind: 'table', headers, rows };
                renderTable(container, headers, rows);
                return;
            }

            // ================= 3. WWTP / WCO =================
            if (widget.type === 'wwtp_kpi_summary') {
                const [biaya, sludge, cod, tss] = await Promise.all([
                    DataStore.fetchSection('wwtp', 'biaya', filter),
                    DataStore.fetchSection('wwtp', 'sludge_mgmt', filter),
                    DataStore.fetchSection('wwtp', 'kepatuhan_cod', filter),
                    DataStore.fetchSection('wwtp', 'kepatuhan_tss', filter)
                ]);
                const c1 = biaya && biaya.card1_biaya_per_m3;
                const c2 = biaya && biaya.card2_total_cost_chem;
                const c3 = sludge && sludge.card3_pengangkutan_sludge;
                const codVal = cod && cod.card12_trend_kepatuhan_effluent_cod;
                const tssVal = tss && tss.card17_hse_training_effluent_tss;

                const items = [
                    {
                        label: 'BIAYA OLAH / m3',
                        value: c1 ? c1.formatted : '-',
                        sub: c1 ? c1.target : 'Target <= Rp 20.000/m3',
                        tone: c1 && !c1.is_over ? 'ok' : 'danger'
                    },
                    {
                        label: 'TOTAL COST CHEMICAL',
                        value: c2 ? c2.formatted : '-',
                        sub: c2 ? c2.target : 'Standar <= Rp 45 Jt',
                        tone: c2 && !c2.is_over ? 'ok' : 'danger'
                    },
                    {
                        label: 'PENGANGKUTAN SLUDGE',
                        value: c3 ? c3.formatted : '-',
                        sub: c3 ? `Estimasi: ${c3.cost_formatted}` : 'Akumulasi periode',
                        tone: 'neutral'
                    },
                    {
                        label: 'KEPATUHAN COD / TSS',
                        value: `${codVal ? fmtNum(codVal.compliance, 0) : '-'}% / ${tssVal ? fmtNum(tssVal.compliance, 0) : '-'}%`,
                        sub: 'Baku mutu COD <= 300 | TSS <= 100',
                        tone: (codVal && codVal.compliance >= 90 && tssVal && tssVal.compliance >= 90) ? 'ok' : 'warn'
                    }
                ];
                renderedPayloads[instanceId] = { kind: 'kpi', items };
                renderKpiStrip(container, items);
                return;
            }

            if (widget.type === 'wwtp_chart_cod') {
                const res = await DataStore.fetchSection('wwtp', 'kepatuhan_cod', filter);
                const d = res && res.card12_trend_kepatuhan_effluent_cod;
                if (!d || !d.values || !d.values.length) return renderEmpty(container, 'Belum ada data uji COD pada periode ini.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'bar' }),
                    series: [{ name: 'Effluent COD (ppm)', data: d.values }],
                    colors: [WCO_COLORS.crimson],
                    plotOptions: { bar: { columnWidth: '52%', borderRadius: 3 } },
                    annotations: {
                        yaxis: [{ y: 300, borderColor: WCO_COLORS.green, strokeDashArray: 4, label: { text: 'Baku Mutu 300 ppm', style: { background: WCO_COLORS.green, color: '#fff', fontSize: '10px' } } }]
                    },
                    xaxis: { categories: d.categories || [], labels: { style: { colors: '#475569', fontSize: '11px' } } },
                    yaxis: { labels: { style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'wwtp_chart_tss') {
                const res = await DataStore.fetchSection('wwtp', 'kepatuhan_tss', filter);
                const d = res && (res.card17_hse_training_effluent_tss || res.card17_she_training_effluent_tss);
                if (!d || !d.values || !d.values.length) return renderEmpty(container, 'Belum ada data uji TSS pada periode ini.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'bar' }),
                    series: [{ name: 'Effluent TSS (ppm)', data: d.values }],
                    colors: [WCO_COLORS.slateDark],
                    plotOptions: { bar: { columnWidth: '52%', borderRadius: 3 } },
                    annotations: {
                        yaxis: [{ y: 100, borderColor: WCO_COLORS.crimsonBright, strokeDashArray: 4, label: { text: 'Baku Mutu 100 ppm', style: { background: WCO_COLORS.crimsonBright, color: '#fff', fontSize: '10px' } } }]
                    },
                    xaxis: { categories: d.categories || [], labels: { style: { colors: '#475569', fontSize: '11px' } } },
                    yaxis: { labels: { style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'wwtp_chart_influent') {
                const res = await DataStore.fetchSection('wwtp', 'influent_mingguan', filter);
                const d = res && res.card14_influent_mingguan;
                if (!d || !d.categories || !d.categories.length) return renderEmpty(container, 'Belum ada data influent mingguan.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'bar', stacked: true }),
                    series: [
                        { name: 'Sparta', data: d.sparta || [] },
                        { name: 'Garam', data: d.garam || [] },
                        { name: 'Domestik', data: d.domestik || [] },
                        { name: 'Step 3', data: d.step3 || [] },
                        { name: 'Storage', data: d.storage || [] }
                    ],
                    colors: [WCO_COLORS.crimson, WCO_COLORS.slateDark, WCO_COLORS.teal, WCO_COLORS.amber, '#64748B'],
                    plotOptions: { bar: { columnWidth: '55%', borderRadius: 2 } },
                    xaxis: { categories: d.categories, labels: { style: { colors: '#475569', fontSize: '11px' } } },
                    yaxis: { labels: { style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'wwtp_chart_effluent') {
                const res = await DataStore.fetchSection('wwtp', 'effluent_mingguan', filter);
                const d = res && res.card11_trend_effluent_mingguan;
                if (!d || !d.categories || !d.categories.length) return renderEmpty(container, 'Belum ada data effluent mingguan.');

                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'area' }),
                    series: [
                        { name: 'Full Proses (m3)', data: d.full_proses || [] },
                        { name: 'DAF Pre (m3)', data: d.daf_pre || [] }
                    ],
                    colors: [WCO_COLORS.crimson, WCO_COLORS.teal],
                    stroke: { width: 2.5, curve: 'smooth' },
                    fill: { type: 'solid', opacity: 0.14 },
                    xaxis: { categories: d.categories, labels: { style: { colors: '#475569', fontSize: '11px' } } },
                    yaxis: { labels: { style: { colors: '#475569', fontSize: '11px' } } }
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

            if (widget.type === 'wwtp_table_chemical') {
                const res = await DataStore.fetchSection('wwtp', 'biaya', filter);
                const list = (res && res.card9_chem_consumption) || [];
                if (!list.length) return renderEmpty(container, 'Belum ada catatan pemakaian chemical WWTP.');

                const headers = [
                    { label: 'Chemical' },
                    { label: 'Pemakaian', align: 'right' },
                    { label: 'Total Biaya', align: 'right' }
                ];
                const rows = list.slice(0, 7).map((item) => [
                    item.nama || item.chemical || item.name || '-',
                    (item.qty !== undefined ? fmtNum(item.qty, 1) : fmtNum(item.total_pemakaian || 0, 1)) + ' ' + (item.satuan || 'kg'),
                    item.cost_formatted || fmtRp(item.total_cost || item.biaya || 0)
                ]);
                renderedPayloads[instanceId] = { kind: 'table', headers, rows };
                renderTable(container, headers, rows);
                return;
            }

            if (widget.type === 'wwtp_table_status_operasi') {
                const res = await DataStore.fetchSection('wwtp', 'status_operasi', filter);
                const list = (res && res.card10_status_operasi) || [];
                if (!list.length) return renderEmpty(container, 'Belum ada data status operasi pit WWTP.');

                const headers = [
                    { label: 'Pit / Area' },
                    { label: 'Rata-rata / Hari', align: 'right' },
                    { label: 'Standar', align: 'right' },
                    { label: 'Status', align: 'center' }
                ];
                const rows = list.map((p) => [
                    p.name || '-',
                    p.volume || (fmtNum(p.daily_val, 1) + ' m3/day'),
                    '<= ' + fmtNum(p.standard, 0) + ' m3/day',
                    { text: p.status || 'NORMAL', tone: p.is_over ? 'danger' : 'ok' }
                ]);
                renderedPayloads[instanceId] = { kind: 'table', headers, rows };
                renderTable(container, headers, rows);
                return;
            }

            if (widget.type === 'wwtp_table_sludge_mgmt') {
                const res = await DataStore.fetchSection('wwtp', 'sludge_mgmt', filter);
                const s = res && res.card15_sludge_mgmt;
                if (!s) return renderEmpty(container, 'Belum ada data sludge management pada periode ini.');

                const headers = [
                    { label: 'Parameter Sludge' },
                    { label: 'Aktual', align: 'right' },
                    { label: 'Standar', align: 'right' },
                    { label: 'Status', align: 'center' }
                ];
                const rows = [
                    ['Drain Lumpur', fmtNum(s.drain_lumpur, 1) + ' m3/hr', s.drain_lumpur_std || '<= 19 m3/hr', { text: s.drain_lumpur_ok ? 'OK' : 'NOK', tone: s.drain_lumpur_ok ? 'ok' : 'danger' }],
                    ['Running Hour SCP', fmtNum(s.running_hour_scp, 1) + ' jam/hr', s.running_hour_std || '<= 6 jam/hr', { text: s.running_hour_ok ? 'OK' : 'NOK', tone: s.running_hour_ok ? 'ok' : 'danger' }],
                    ['Hasil Lumpur', fmtNum(s.hasil_lumpur, 2) + ' Ton/hr', s.hasil_lumpur_std || '<= 1.2 ton/hr', { text: s.hasil_lumpur_ok ? 'OK' : 'NOK', tone: s.hasil_lumpur_ok ? 'ok' : 'danger' }],
                    ['Sludge Content', fmtNum(s.sludge_content, 1) + '%', s.sludge_content_std || '>= 20%', { text: s.sludge_content_ok ? 'OK' : 'NOK', tone: s.sludge_content_ok ? 'ok' : 'danger' }]
                ];
                renderedPayloads[instanceId] = { kind: 'table', headers, rows };
                renderTable(container, headers, rows);
                return;
            }

            if (widget.type === 'wwtp_table_perf_sample') {
                const res = await DataStore.fetchSection('wwtp', 'performance_sampel', filter);
                const list = (res && res.card13_chem_storage_performance && res.card13_chem_storage_performance.samples) || [];
                if (!list.length) return renderEmpty(container, 'Belum ada data performance sampel WWTP.');

                const headers = [
                    { label: 'Titik Sampel' },
                    { label: 'SV30', align: 'right' },
                    { label: 'MLSS', align: 'right' },
                    { label: 'SVI', align: 'right' },
                    { label: 'DO', align: 'right' },
                    { label: 'pH', align: 'right' },
                    { label: 'Status', align: 'center' }
                ];
                const rows = list.slice(0, 6).map((x) => [
                    x.nama_sampel || '-',
                    fmtNum(x.sv30, 0),
                    fmtNum(x.mlss, 0),
                    fmtNum(x.svi, 0),
                    fmtNum(x.do, 1),
                    fmtNum(x.ph, 2),
                    { text: x.status || '-', tone: x.status === 'OK' ? 'ok' : 'danger' }
                ]);
                renderedPayloads[instanceId] = { kind: 'table', headers, rows };
                renderTable(container, headers, rows);
                return;
            }

            if (widget.type === 'wwtp_chart_cost_chemical_yearly') {
                const res = await DataStore.fetchSection('wwtp', 'detail_cost_chemical', filter);
                const d = res && res.card_detail_cost_chemical;
                if (!d || !d.months || !d.months.length) return renderEmpty(container, 'Belum ada data tahunan cost chemical WWTP.');

                const costJt = (d.cost_chemical || []).map((v) => v === null ? null : Math.round((Number(v) / 1000000) * 10) / 10);
                const chartOpts = Object.assign(baseChartOptions(chartH), {
                    chart: Object.assign(baseChartOptions(chartH).chart, { type: 'line' }),
                    series: [
                        { name: 'Total Chemical (Rp Jt)', type: 'column', data: costJt },
                        { name: 'Biaya / m3 (Rp)', type: 'line', data: d.biaya_per_m3 || [] }
                    ],
                    colors: [WCO_COLORS.crimson, WCO_COLORS.slateDark],
                    stroke: { width: [0, 3], curve: 'smooth' },
                    plotOptions: { bar: { columnWidth: '52%', borderRadius: 3 } },
                    xaxis: { categories: d.months, labels: { style: { colors: '#475569', fontSize: '11px' } } },
                    yaxis: [
                        { title: { text: 'Rp Jt', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } },
                        { opposite: true, title: { text: 'Rp/m3', style: { fontSize: '10px', color: '#64748B' } }, labels: { style: { colors: '#475569', fontSize: '11px' } } }
                    ]
                });
                renderedPayloads[instanceId] = { kind: 'chart', chartId: instanceId };
                mountApexChart(container, instanceId, chartOpts);
                return;
            }

        } catch (err) {
            renderError(container, 'Tidak dapat mengambil data (' + (err.message || 'Network error') + ').', () => {
                DataStore.invalidate();
                renderWidget(container, widget, filter, options);
            });
        }
    }

    async function captureChartPng(widgetId) {
        const chart = chartInstances[widgetId];
        if (!chart || typeof chart.dataURI !== 'function') return null;
        try {
            const res = await chart.dataURI();
            return res && res.imgURI ? res.imgURI : null;
        } catch (e) {
            return null;
        }
    }

    window.WPWidgets = {
        WCO_COLORS,
        CATALOG,
        DataStore,
        chartInstances,
        renderedPayloads,
        renderWidget,
        destroyChart,
        captureChartPng
    };
})(window);
