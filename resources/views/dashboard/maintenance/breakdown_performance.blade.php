@extends('layouts.app')

@section('title', 'Breakdown Performance Dashboard')

@section('styles')
    <style>
        .bp-stat-card {
            border-radius: 12px;
            transition: transform 0.18s ease, box-shadow 0.18s ease;
            border-left: 3px solid transparent !important;
        }

        .bp-stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08) !important;
        }

        .bp-stat-primary { border-left-color: #2563eb !important; }
        .bp-stat-emerald { border-left-color: #10b981 !important; }
        .bp-stat-amber   { border-left-color: #f59e0b !important; }
        .bp-stat-violet  { border-left-color: #7c3aed !important; }

        .bp-kpi-num {
            font-size: 1.55rem;
            font-weight: 800;
            letter-spacing: -0.5px;
            font-variant-numeric: tabular-nums;
            line-height: 1.2;
        }

        .bp-card {
            border-radius: 12px;
        }

        .bp-card .card-header {
            padding: 13px 18px;
        }

        .bp-card-title {
            font-size: 0.9rem;
            font-weight: 700;
            margin: 0;
        }

        .bp-donut-layout {
            display: flex;
            align-items: center;
            gap: 12px;
            min-height: 185px;
        }

        .bp-donut-chart-box {
            width: 50%;
            min-width: 140px;
        }

        .bp-donut-legend {
            width: 50%;
            font-size: 0.78rem;
        }

        .bp-legend-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 5px 0;
            border-bottom: 1px dashed rgba(148, 163, 184, 0.25);
        }

        .bp-legend-item:last-child {
            border-bottom: none;
        }

        .bp-legend-dot {
            width: 9px;
            height: 9px;
            border-radius: 3px;
            flex-shrink: 0;
            display: inline-block;
        }

        .bp-legend-name {
            font-weight: 600;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .bp-legend-val {
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        .bp-table {
            font-size: 0.8rem;
        }

        .bp-table thead th {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            font-weight: 700;
            padding: 9px 12px;
            white-space: nowrap;
        }

        .bp-table tbody td {
            padding: 8px 12px;
            vertical-align: middle;
        }

        .bp-num-col {
            font-variant-numeric: tabular-nums;
        }

        .bp-sortable {
            cursor: pointer;
            user-select: none;
            transition: background-color 0.15s ease;
        }

        .bp-sortable:hover {
            background-color: rgba(37, 99, 235, 0.08) !important;
        }

        .bp-sort-icon {
            font-size: 12px;
            opacity: 0.45;
            margin-left: 2px;
            vertical-align: middle;
        }

        .bp-sortable.sort-active .bp-sort-icon {
            opacity: 1;
            color: #2563eb;
        }

        .bp-loading {
            position: absolute;
            inset: 0;
            background: rgba(255, 255, 255, 0.65);
            backdrop-filter: blur(2px);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 10;
            border-radius: 0 0 12px 12px;
        }

        [data-bs-theme="dark"] .bp-loading {
            background: rgba(15, 23, 42, 0.65);
        }

        .bp-loading.active {
            display: flex;
        }

        @media (max-width: 575.98px) {
            .bp-donut-layout {
                flex-direction: column;
            }
            .bp-donut-chart-box,
            .bp-donut-legend {
                width: 100%;
            }
        }
    </style>
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid pb-5">

            {{-- PAGE HEADER --}}
            <div class="d-flex align-items-start justify-content-between flex-wrap gap-3 mb-4">
                <div>
                    <span class="badge rounded-pill bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 fw-bold text-uppercase"
                        style="font-size: 11px; letter-spacing: 0.06em;">
                        Machine Ledger &bull; Breakdown Analytics
                    </span>
                    <h3 class="fw-bold fs-3 mb-1 mt-2" style="letter-spacing: -0.4px;">
                        Breakdown Performance Dashboard
                    </h3>
                    <p class="text-muted small mb-0">
                        Monitoring frekuensi breakdown, downtime lost (exclude unit backup), biaya perbaikan, serta tren MTTR &amp; MTBF per area &mdash;
                        <span class="fw-semibold">Update: <span id="bpLastUpdate">--</span></span>
                    </p>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <a href="{{ route('mtc.dashboard.maintenance-result') }}"
                        class="btn btn-outline-primary btn-sm px-3 py-2 fw-semibold">
                        <i class="mdi mdi-clipboard-check-multiple-outline me-1"></i> Maintenance Result
                    </a>
                    <ol class="breadcrumb m-0 ms-2 d-none d-md-flex">
                        <li class="breadcrumb-item"><a href="javascript:void(0);" class="text-muted">Dashboard MTC</a></li>
                        <li class="breadcrumb-item active text-primary fw-semibold">Breakdown Performance</li>
                    </ol>
                </div>
            </div>

            {{-- FILTER PANEL --}}
            <div class="card border-0 shadow-sm bp-card mb-4">
                <div class="card-body p-3 px-4">
                    <div class="row g-3 align-items-end">
                        <div class="col-xl-3 col-md-4 col-sm-6">
                            <label class="form-label fw-semibold small text-muted mb-1">PERIODE MULAI</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-transparent"><i class="mdi mdi-calendar-start text-primary"></i></span>
                                <input type="date" id="filterStartDate" class="form-control" value="{{ $defaultStart }}">
                            </div>
                        </div>
                        <div class="col-xl-3 col-md-4 col-sm-6">
                            <label class="form-label fw-semibold small text-muted mb-1">PERIODE SELESAI</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-transparent"><i class="mdi mdi-calendar-end text-primary"></i></span>
                                <input type="date" id="filterEndDate" class="form-control" value="{{ $defaultEnd }}">
                            </div>
                        </div>
                        <div class="col-xl-4 col-md-4 col-sm-8">
                            <label class="form-label fw-semibold small text-muted mb-1">AREA / JENIS UNIT</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-transparent"><i class="mdi mdi-layers-outline text-primary"></i></span>
                                <select id="filterArea" class="form-select">
                                    <option value="">Semua Area</option>
                                    @foreach ($areas as $area)
                                        <option value="{{ $area }}">{{ $area }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-xl-2 col-md-12 col-sm-4 d-flex gap-2">
                            <button type="button" id="btnRefresh" class="btn btn-primary btn-sm w-100 fw-semibold py-2">
                                <i class="mdi mdi-refresh me-1" id="refreshSpin"></i> Refresh
                            </button>
                            <button type="button" id="btnReset" class="btn btn-light border btn-sm px-3 py-2" title="Reset Filter">
                                <i class="mdi mdi-restore"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ROW 1: 4 EXECUTIVE KPI CARDS --}}
            <div class="row g-3 mb-4">
                <div class="col-xl-3 col-md-6">
                    <div class="card border-0 shadow-sm h-100 bp-stat-card bp-stat-primary">
                        <div class="card-body p-3 px-4">
                            <div class="d-flex align-items-start justify-content-between">
                                <div>
                                    <span class="text-muted text-uppercase fw-semibold" style="font-size: 11px; letter-spacing: 0.05em;">Total Breakdown</span>
                                    <div class="d-flex align-items-center gap-2 mt-2">
                                        <span class="bp-kpi-num" id="kpiBreakdownVal">--</span>
                                        <span id="kpiBreakdownDelta"></span>
                                    </div>
                                    <div class="text-muted mt-1" style="font-size: 11.5px;">vs. periode sebelumnya</div>
                                </div>
                                <div class="avatar-sm rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center flex-shrink-0"
                                    style="width: 44px; height: 44px;">
                                    <i class="mdi mdi-alert-circle-outline fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="card border-0 shadow-sm h-100 bp-stat-card bp-stat-emerald">
                        <div class="card-body p-3 px-4">
                            <div class="d-flex align-items-start justify-content-between">
                                <div>
                                    <span class="text-muted text-uppercase fw-semibold" style="font-size: 11px; letter-spacing: 0.05em;">Total Downtime Lost</span>
                                    <div class="d-flex align-items-center gap-2 mt-2">
                                        <span class="bp-kpi-num" id="kpiDowntimeVal">-- h</span>
                                        <span id="kpiDowntimeDelta"></span>
                                    </div>
                                    <div class="text-muted mt-1" id="kpiDowntimeSub" style="font-size: 11.5px;">vs. periode sebelumnya</div>
                                </div>
                                <div class="avatar-sm rounded-3 bg-success-subtle text-success d-flex align-items-center justify-content-center flex-shrink-0"
                                    style="width: 44px; height: 44px;">
                                    <i class="mdi mdi-clock-alert-outline fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="card border-0 shadow-sm h-100 bp-stat-card bp-stat-amber">
                        <div class="card-body p-3 px-4">
                            <div class="d-flex align-items-start justify-content-between">
                                <div>
                                    <span class="text-muted text-uppercase fw-semibold" style="font-size: 11px; letter-spacing: 0.05em;">Total Cost</span>
                                    <div class="d-flex align-items-center gap-2 mt-2 flex-wrap">
                                        <span class="bp-kpi-num" id="kpiCostVal" style="font-size: 1.35rem;">Rp --</span>
                                        <span id="kpiCostDelta"></span>
                                    </div>
                                    <div class="text-muted mt-1" style="font-size: 11.5px;">vs. periode sebelumnya</div>
                                </div>
                                <div class="avatar-sm rounded-3 bg-warning-subtle text-warning d-flex align-items-center justify-content-center flex-shrink-0"
                                    style="width: 44px; height: 44px;">
                                    <i class="mdi mdi-cash-multiple fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="card border-0 shadow-sm h-100 bp-stat-card bp-stat-violet">
                        <div class="card-body p-3 px-4">
                            <div class="d-flex align-items-start justify-content-between">
                                <div>
                                    <span class="text-muted text-uppercase fw-semibold" style="font-size: 11px; letter-spacing: 0.05em;">MTTR / MTBF</span>
                                    <div class="d-flex align-items-center gap-2 mt-2">
                                        <span class="bp-kpi-num" id="kpiMttrMtbfVal" style="font-size: 1.35rem;">-- h / -- h</span>
                                    </div>
                                    <div class="text-muted mt-1" style="font-size: 11.5px;">Mean Time To Repair &amp; Between Failures</div>
                                </div>
                                <div class="avatar-sm rounded-3 d-flex align-items-center justify-content-center flex-shrink-0"
                                    style="width: 44px; height: 44px; background: rgba(124, 58, 237, 0.12); color: #7c3aed;">
                                    <i class="mdi mdi-wrench-clock fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ROW 2: TREND BREAKDOWN & PARETO BY PART --}}
            <div class="row g-3 mb-4">
                <div class="col-xl-6 col-12">
                    <div class="card border-0 shadow-sm h-100 bp-card">
                        <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-primary-subtle text-primary p-1 px-2"><i class="mdi mdi-chart-bar"></i></span>
                                <h5 class="bp-card-title">Trend Breakdown &ndash; <span class="lblArea text-primary">Semua Area</span></h5>
                            </div>
                            <span class="badge bg-light text-muted border fw-semibold">7 Bulan Terakhir</span>
                        </div>
                        <div class="card-body position-relative">
                            <div class="bp-loading" id="loadTrend"><div class="spinner-border spinner-border-sm text-primary"></div></div>
                            <div id="chartTrendBreakdown" style="min-height: 255px;"></div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-6 col-12">
                    <div class="card border-0 shadow-sm h-100 bp-card">
                        <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-warning-subtle text-warning p-1 px-2"><i class="mdi mdi-trophy-outline"></i></span>
                                <h5 class="bp-card-title">Pareto Breakdown by Part (<span class="lblArea text-primary">Semua Area</span>)</h5>
                            </div>
                            <span class="badge bg-light text-muted border fw-semibold">Frekuensi &amp; Kumulatif %</span>
                        </div>
                        <div class="card-body position-relative">
                            <div class="bp-loading" id="loadPareto"><div class="spinner-border spinner-border-sm text-primary"></div></div>
                            <div id="chartParetoPart" style="min-height: 255px;"></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ROW 3: 3 DONUT CHARTS BY UNIT --}}
            <div class="row g-3 mb-4">
                <div class="col-xl-4 col-lg-4 col-12">
                    <div class="card border-0 shadow-sm h-100 bp-card">
                        <div class="card-header bg-transparent border-bottom d-flex align-items-center gap-2">
                            <span class="badge bg-info-subtle text-info p-1 px-2"><i class="mdi mdi-chart-pie"></i></span>
                            <h5 class="bp-card-title">Breakdown by Unit (<span class="lblArea text-primary">Semua Area</span>)</h5>
                        </div>
                        <div class="card-body">
                            <div class="bp-donut-layout">
                                <div class="bp-donut-chart-box" id="donutBreakdownUnit"></div>
                                <div class="bp-donut-legend" id="legendBreakdownUnit"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-4 col-lg-4 col-12">
                    <div class="card border-0 shadow-sm h-100 bp-card">
                        <div class="card-header bg-transparent border-bottom d-flex align-items-center gap-2">
                            <span class="badge bg-success-subtle text-success p-1 px-2"><i class="mdi mdi-timer-outline"></i></span>
                            <h5 class="bp-card-title">Downtime by Unit (<span class="lblArea text-primary">Semua Area</span>)</h5>
                        </div>
                        <div class="card-body">
                            <div class="bp-donut-layout">
                                <div class="bp-donut-chart-box" id="donutDowntimeUnit"></div>
                                <div class="bp-donut-legend" id="legendDowntimeUnit"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-4 col-lg-4 col-12">
                    <div class="card border-0 shadow-sm h-100 bp-card">
                        <div class="card-header bg-transparent border-bottom d-flex align-items-center gap-2">
                            <span class="badge bg-warning-subtle text-warning p-1 px-2"><i class="mdi mdi-cash-multiple"></i></span>
                            <h5 class="bp-card-title">Cost by Unit (<span class="lblArea text-primary">Semua Area</span>)</h5>
                        </div>
                        <div class="card-body">
                            <div class="bp-donut-layout">
                                <div class="bp-donut-chart-box" id="donutCostUnit"></div>
                                <div class="bp-donut-legend" id="legendCostUnit"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ROW 4: TOP 5 PART FREQUENCY & DETAIL BREAKDOWN TABLE --}}
            <div class="row g-3">
                <div class="col-xl-5 col-12">
                    <div class="card border-0 shadow-sm h-100 bp-card">
                        <div class="card-header bg-transparent border-bottom d-flex align-items-center gap-2">
                            <span class="badge bg-primary-subtle text-primary p-1 px-2"><i class="mdi mdi-format-list-numbered"></i></span>
                            <h5 class="bp-card-title">Top 5 Part Frequency (<span class="lblArea text-primary">Semua Area</span>)</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover bp-table mb-0" id="tableTopParts">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center bp-sortable" data-table="top" data-key="no" style="width: 44px;">No <i class="mdi mdi-swap-vertical bp-sort-icon"></i></th>
                                            <th class="bp-sortable" data-table="top" data-key="mid">MID <i class="mdi mdi-swap-vertical bp-sort-icon"></i></th>
                                            <th class="bp-sortable" data-table="top" data-key="desc">Deskripsi / Part <i class="mdi mdi-swap-vertical bp-sort-icon"></i></th>
                                            <th class="text-center bp-sortable" data-table="top" data-key="frekuensi">Freq <i class="mdi mdi-swap-vertical bp-sort-icon"></i></th>
                                            <th class="text-end bp-sortable" data-table="top" data-key="pct">% <i class="mdi mdi-swap-vertical bp-sort-icon"></i></th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyTopParts">
                                        <tr><td colspan="5" class="text-center text-muted py-4">Memuat data...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-7 col-12">
                    <div class="card border-0 shadow-sm h-100 bp-card">
                        <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-danger-subtle text-danger p-1 px-2"><i class="mdi mdi-table-large"></i></span>
                                <h5 class="bp-card-title">Detail Breakdown &ndash; <span class="lblArea text-primary">Semua Area</span> <span class="text-muted fw-normal">(Sort by Cost)</span></h5>
                            </div>
                            <span class="badge bg-light text-muted border fw-semibold" id="detailCountLabel">0 records</span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive" style="max-height: 330px;">
                                <table class="table table-hover bp-table mb-0" id="tableDetailBreakdown">
                                    <thead class="table-light sticky-top">
                                        <tr>
                                            <th class="text-center bp-sortable" data-table="detail" data-key="no" style="width: 38px;">No <i class="mdi mdi-swap-vertical bp-sort-icon"></i></th>
                                            <th class="bp-sortable" data-table="detail" data-key="tanggal_iso">Tanggal <i class="mdi mdi-swap-vertical bp-sort-icon"></i></th>
                                            <th class="bp-sortable" data-table="detail" data-key="unit">Unit <i class="mdi mdi-swap-vertical bp-sort-icon"></i></th>
                                            <th class="bp-sortable" data-table="detail" data-key="mid">MID <i class="mdi mdi-swap-vertical bp-sort-icon"></i></th>
                                            <th class="bp-sortable" data-table="detail" data-key="desc">Deskripsi / Part <i class="mdi mdi-swap-vertical bp-sort-icon"></i></th>
                                            <th class="bp-sortable" data-table="detail" data-key="kategori">Kategori <i class="mdi mdi-swap-vertical bp-sort-icon"></i></th>
                                            <th class="text-center text-primary bp-sortable" data-table="detail" data-key="mttr">MTTR (h) <i class="mdi mdi-swap-vertical bp-sort-icon"></i></th>
                                            <th class="text-center bp-sortable" data-table="detail" data-key="downtime">Downtime (h) <i class="mdi mdi-swap-vertical bp-sort-icon"></i></th>
                                            <th class="text-end bp-sortable sort-active" data-table="detail" data-key="cost">Cost (Rp) <i class="mdi mdi-arrow-down bp-sort-icon"></i></th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyDetailBreakdown">
                                        <tr><td colspan="9" class="text-center text-muted py-4">Memuat data...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            const API_URL = "{{ route('mtc.dashboard.breakdown-performance.data') }}";
            const DEFAULT_START = "{{ $defaultStart }}";
            const DEFAULT_END = "{{ $defaultEnd }}";
            const charts = {
                trend: null,
                pareto: null,
                donutBreakdown: null,
                donutDowntime: null,
                donutCost: null,
            };

            function formatDeltaBadge(delta) {
                if (delta === null || delta === undefined) {
                    return '<span class="badge bg-secondary-subtle text-secondary">0%</span>';
                }
                const num = parseFloat(delta);
                if (num < 0) {
                    return `<span class="badge bg-success-subtle text-success fw-bold"><i class="mdi mdi-arrow-down-thin"></i>${Math.abs(num)}%</span>`;
                } else if (num > 0) {
                    return `<span class="badge bg-danger-subtle text-danger fw-bold"><i class="mdi mdi-arrow-up-thin"></i>+${num}%</span>`;
                }
                return '<span class="badge bg-secondary-subtle text-secondary">0%</span>';
            }

            function statusBadgeClass(badge) {
                switch (badge) {
                    case 'closed': return 'bg-success-subtle text-success';
                    case 'progress': return 'bg-warning-subtle text-warning';
                    case 'rejected': return 'bg-danger-subtle text-danger';
                    default: return 'bg-info-subtle text-info';
                }
            }

            function renderTrendChart(trend) {
                const options = {
                    chart: {
                        type: 'line',
                        height: 255,
                        toolbar: { show: false },
                        fontFamily: 'inherit',
                    },
                    series: [
                        { name: 'Frequency', type: 'column', data: trend.frequency || [] },
                        { name: 'Downtime (h)', type: 'line', data: trend.downtime || [] },
                        { name: 'Cost (Jt Rp)', type: 'line', data: trend.cost_jt || [] },
                    ],
                    colors: ['#2563eb', '#f59e0b', '#10b981'],
                    stroke: { width: [0, 2.5, 2.5], curve: 'smooth' },
                    plotOptions: {
                        bar: { columnWidth: '40%', borderRadius: 5 }
                    },
                    markers: { size: [0, 4, 4], hover: { size: 6 } },
                    dataLabels: {
                        enabled: true,
                        enabledOnSeries: [0],
                        style: { fontSize: '10px', fontWeight: 700, colors: ['#475569'] },
                        offsetY: -8,
                    },
                    xaxis: {
                        categories: trend.labels || trend.categories || [],
                        axisBorder: { show: false },
                        axisTicks: { show: false },
                        labels: { style: { fontSize: '11px', colors: '#64748b' } }
                    },
                    yaxis: [
                        {
                            title: { text: 'Freq', style: { fontSize: '10px', color: '#64748b' } },
                            labels: { style: { fontSize: '10px', colors: '#64748b' } },
                            min: 0
                        },
                        {
                            opposite: true,
                            title: { text: 'Hours / Jt Rp', style: { fontSize: '10px', color: '#64748b' } },
                            labels: { style: { fontSize: '10px', colors: '#64748b' } },
                            min: 0
                        }
                    ],
                    legend: { position: 'top', horizontalAlign: 'center', fontSize: '11.5px', markers: { width: 10, height: 10, radius: 3 } },
                    grid: { borderColor: 'rgba(148, 163, 184, 0.2)', strokeDashArray: 4 },
                    tooltip: { shared: true, intersect: false }
                };

                if (charts.trend) charts.trend.destroy();
                charts.trend = new ApexCharts(document.querySelector('#chartTrendBreakdown'), options);
                charts.trend.render();
            }

            function renderParetoChart(pareto) {
                const labels = pareto.labels || pareto.categories || [];
                const freqs = pareto.frequencies || pareto.frequency || [];
                const pcts = pareto.percentages || [];
                const cumPcts = pareto.cumulative_pct || pareto.cumulative || [];

                if (!labels.length) {
                    if (charts.pareto) {
                        charts.pareto.destroy();
                        charts.pareto = null;
                    }
                    $('#chartParetoPart').html('<div class="d-flex align-items-center justify-content-center text-muted small" style="height:255px;">Belum ada data breakdown korektif pada periode ini</div>');
                    return;
                }
                $('#chartParetoPart').empty();

                const options = {
                    chart: {
                        type: 'line',
                        height: 255,
                        toolbar: { show: false },
                        fontFamily: 'inherit',
                    },
                    series: [
                        { name: 'n Korektif', type: 'column', data: freqs },
                        { name: 'Kumulatif (%)', type: 'line', data: cumPcts },
                    ],
                    colors: ['#0ea5e9', '#f59e0b'],
                    stroke: { width: [0, 3], curve: ['straight', 'stepline'] },
                    plotOptions: {
                        bar: { columnWidth: '42%', borderRadius: 5 }
                    },
                    markers: { size: [0, 4.5], colors: ['#f59e0b'], strokeWidth: 0 },
                    dataLabels: {
                        enabled: true,
                        formatter: function(val, opts) {
                            if (opts.seriesIndex === 1) return val + '%';
                            const p = pcts[opts.dataPointIndex];
                            return p !== undefined ? `${val} (${p}%)` : val;
                        },
                        style: { fontSize: '10px', fontWeight: 700, colors: ['#475569', '#d97706'] },
                        background: { enabled: false },
                        offsetY: -7,
                    },
                    xaxis: {
                        categories: labels,
                        axisBorder: { show: false },
                        axisTicks: { show: false },
                        labels: { style: { fontSize: '10.5px', colors: '#64748b' }, trim: true, maxHeight: 48 }
                    },
                    yaxis: [
                        {
                            title: { text: 'n Korektif', style: { fontSize: '10px', color: '#64748b' } },
                            labels: { style: { fontSize: '10px', colors: '#64748b' } },
                            min: 0
                        },
                        {
                            opposite: true,
                            min: 0,
                            max: 100,
                            title: { text: 'Kumulatif (%)', style: { fontSize: '10px', color: '#64748b' } },
                            labels: {
                                formatter: val => val + '%',
                                style: { fontSize: '10px', colors: '#64748b' }
                            }
                        }
                    ],
                    legend: { position: 'top', horizontalAlign: 'center', fontSize: '11.5px', markers: { width: 10, height: 10, radius: 3 } },
                    grid: { borderColor: 'rgba(148, 163, 184, 0.2)', strokeDashArray: 4 },
                    tooltip: {
                        shared: true,
                        intersect: false,
                        y: {
                            formatter: function(val, opts) {
                                if (opts.seriesIndex === 1) return val + '% (Kumulatif)';
                                const p = pcts[opts.dataPointIndex];
                                return `${val} kejadian` + (p !== undefined ? ` (${p}% dari total)` : '');
                            }
                        }
                    }
                };

                if (charts.pareto) charts.pareto.destroy();
                charts.pareto = new ApexCharts(document.querySelector('#chartParetoPart'), options);
                charts.pareto.render();
            }

            function renderUnitDonut(chartKey, elSelector, legendSelector, dataObj) {
                const isEmpty = !dataObj.series || dataObj.series.length === 0 || dataObj.series.every(v => v === 0);
                const series = isEmpty ? [1] : dataObj.series;
                const labels = isEmpty ? ['Tidak ada data'] : dataObj.labels;
                const colors = isEmpty ? ['#cbd5e1'] : (dataObj.colors || ['#2563eb', '#f59e0b', '#10b981', '#7c3aed']);
                const centerDisplay = dataObj.center_val || dataObj.center_total || '0';

                const options = {
                    chart: { type: 'donut', height: 185, fontFamily: 'inherit' },
                    series: series,
                    labels: labels,
                    colors: colors,
                    legend: { show: false },
                    stroke: { width: 2, colors: ['#ffffff'] },
                    dataLabels: {
                        enabled: !isEmpty,
                        formatter: val => val.toFixed(1) + '%',
                        style: { fontSize: '10px', fontWeight: 700 },
                        dropShadow: { enabled: false }
                    },
                    plotOptions: {
                        pie: {
                            donut: {
                                size: '64%',
                                labels: {
                                    show: true,
                                    name: {
                                        show: true,
                                        fontSize: '11px',
                                        color: '#64748b',
                                        offsetY: 16,
                                    },
                                    value: {
                                        show: true,
                                        fontSize: '15px',
                                        fontWeight: 800,
                                        offsetY: -12,
                                        formatter: () => centerDisplay
                                    },
                                    total: {
                                        show: true,
                                        showAlways: true,
                                        label: dataObj.center_sub || 'Total',
                                        fontSize: '11px',
                                        color: '#64748b',
                                        formatter: () => centerDisplay
                                    }
                                }
                            }
                        }
                    },
                    tooltip: { enabled: !isEmpty }
                };

                if (charts[chartKey]) charts[chartKey].destroy();
                charts[chartKey] = new ApexCharts(document.querySelector(elSelector), options);
                charts[chartKey].render();

                const legendItems = dataObj.legend || [];
                if (!legendItems.length) {
                    $(legendSelector).html('<div class="text-muted small text-center py-3">Belum ada data pada periode ini</div>');
                } else {
                    const html = legendItems.map(item => `
                        <div class="bp-legend-item">
                            <div class="d-flex align-items-center gap-2 overflow-hidden">
                                <span class="bp-legend-dot" style="background:${item.color};"></span>
                                <span class="bp-legend-name" title="${item.label}">${item.label}</span>
                            </div>
                            <span class="bp-legend-val">${item.value} <small class="text-muted fw-normal">(${item.pct}%)</small></span>
                        </div>
                    `).join('');
                    $(legendSelector).html(html);
                }
            }

            let cachedTopParts = [];
            let cachedDetails = [];
            const sortState = {
                top:    { key: 'frekuensi', dir: 'desc' },
                detail: { key: 'cost',      dir: 'desc' },
            };

            function sortRows(rows, key, dir) {
                const numericKeys = ['no', 'frekuensi', 'pct', 'mttr', 'downtime', 'cost'];
                return [...rows].sort((a, b) => {
                    let va = a[key];
                    let vb = b[key];
                    if (numericKeys.includes(key)) {
                        va = Number(va || 0);
                        vb = Number(vb || 0);
                        return dir === 'asc' ? va - vb : vb - va;
                    }
                    va = String(va || '').toLowerCase();
                    vb = String(vb || '').toLowerCase();
                    return dir === 'asc' ? va.localeCompare(vb) : vb.localeCompare(va);
                });
            }

            function drawTopPartsTable() {
                const rows = sortRows(cachedTopParts, sortState.top.key, sortState.top.dir);
                if (!rows.length) {
                    $('#tbodyTopParts').html('<tr><td colspan="5" class="text-center text-muted py-4">Tidak ada data part / kendala</td></tr>');
                    return;
                }
                $('#tbodyTopParts').html(rows.map((r, idx) => `
                    <tr>
                        <td class="text-center fw-bold text-muted">${r.no ?? (idx + 1)}</td>
                        <td class="text-nowrap bp-num-col"><span class="badge bg-light text-dark border">${r.mid || '-'}</span></td>
                        <td class="fw-semibold">${r.desc || r.part || '-'}</td>
                        <td class="text-center fw-bold bp-num-col">${r.frekuensi}</td>
                        <td class="text-end fw-semibold text-primary bp-num-col">${r.pct}%</td>
                    </tr>
                `).join(''));
            }

            function drawDetailBreakdownTable() {
                const rows = sortRows(cachedDetails, sortState.detail.key, sortState.detail.dir);
                $('#detailCountLabel').text(`${rows.length} records`);
                if (!rows.length) {
                    $('#tbodyDetailBreakdown').html('<tr><td colspan="9" class="text-center text-muted py-4">Tidak ada data breakdown pada periode ini</td></tr>');
                    return;
                }
                $('#tbodyDetailBreakdown').html(rows.map((r, idx) => `
                    <tr>
                        <td class="text-center text-muted fw-semibold">${idx + 1}</td>
                        <td class="text-nowrap bp-num-col">${r.tanggal}</td>
                        <td>
                            <div class="fw-semibold">${r.unit}</div>
                            ${r.has_backup ? '<span class="badge bg-success-subtle text-success" style="font-size: 9.5px;">Ada Backup</span>' : ''}
                        </td>
                        <td class="text-nowrap bp-num-col"><span class="badge bg-light text-dark border">${r.mid || '-'}</span></td>
                        <td>${r.desc || r.part || '-'}</td>
                        <td><span class="badge bg-light text-secondary border">${r.kategori}</span></td>
                        <td class="text-center fw-bold text-primary bp-num-col">${Number(r.mttr || 0).toFixed(2)}</td>
                        <td class="text-center fw-semibold bp-num-col">${Number(r.downtime || 0).toFixed(1)}</td>
                        <td class="text-end fw-bold text-nowrap bp-num-col">${r.cost_fmt}</td>
                    </tr>
                `).join(''));
            }

            function renderTables(tables) {
                cachedTopParts = tables.top_parts || [];
                cachedDetails = (tables.detail_breakdown || []).map((r, i) => ({ ...r, no: i + 1 }));
                drawTopPartsTable();
                drawDetailBreakdownTable();
            }

            $(document).on('click', '.bp-sortable', function() {
                const tbl = $(this).data('table');
                const key = $(this).data('key');
                if (!tbl || !key) return;

                if (sortState[tbl].key === key) {
                    sortState[tbl].dir = sortState[tbl].dir === 'asc' ? 'desc' : 'asc';
                } else {
                    sortState[tbl].key = key;
                    sortState[tbl].dir = ['no', 'tanggal_iso', 'unit', 'mid', 'desc', 'kategori'].includes(key) ? 'asc' : 'desc';
                }

                const $table = $(this).closest('table');
                $table.find('.bp-sortable').removeClass('sort-active').find('.bp-sort-icon')
                    .removeClass('mdi-arrow-up mdi-arrow-down').addClass('mdi-swap-vertical');
                $(this).addClass('sort-active').find('.bp-sort-icon')
                    .removeClass('mdi-swap-vertical')
                    .addClass(sortState[tbl].dir === 'asc' ? 'mdi-arrow-up' : 'mdi-arrow-down');

                if (tbl === 'top') drawTopPartsTable();
                else drawDetailBreakdownTable();
            });

            function loadDashboard() {
                $('#loadTrend, #loadPareto').addClass('active');
                $('#refreshSpin').addClass('mdi-spin');

                $.ajax({
                    url: API_URL,
                    type: 'GET',
                    data: {
                        start_date: $('#filterStartDate').val(),
                        end_date: $('#filterEndDate').val(),
                        area: $('#filterArea').val(),
                    },
                    success: function(res) {
                        if (!res || !res.status) return;

                        $('.lblArea').text(res.area_label || 'Semua Area');
                        $('#bpLastUpdate').text(res.last_update || '-');

                        // KPIs
                        $('#kpiBreakdownVal').text(res.kpi.total_breakdown.value);
                        $('#kpiBreakdownDelta').html(formatDeltaBadge(res.kpi.total_breakdown.delta));

                        $('#kpiDowntimeVal').text(res.kpi.total_downtime.value + ' h');
                        $('#kpiDowntimeDelta').html(formatDeltaBadge(res.kpi.total_downtime.delta));
                        if (res.kpi.total_downtime.backup_hours > 0) {
                            $('#kpiDowntimeSub').text(`Exclude ${res.kpi.total_downtime.backup_hours} h unit backup`);
                        } else {
                            $('#kpiDowntimeSub').text('vs. periode sebelumnya');
                        }

                        $('#kpiCostVal').text(res.kpi.total_cost.formatted);
                        $('#kpiCostDelta').html(formatDeltaBadge(res.kpi.total_cost.delta));

                        $('#kpiMttrMtbfVal').text(`${res.kpi.mttr_mtbf.mttr} h / ${res.kpi.mttr_mtbf.mtbf} h`);

                        // Charts & Tables
                        renderTrendChart(res.trend);
                        renderParetoChart(res.pareto);
                        renderUnitDonut('donutBreakdown', '#donutBreakdownUnit', '#legendBreakdownUnit', res.donuts.breakdown_by_unit);
                        renderUnitDonut('donutDowntime', '#donutDowntimeUnit', '#legendDowntimeUnit', res.donuts.downtime_by_unit);
                        renderUnitDonut('donutCost', '#donutCostUnit', '#legendCostUnit', res.donuts.cost_by_unit);
                        renderTables(res.tables);
                    },
                    error: function(err) {
                        console.error('Failed to load Breakdown Performance Dashboard', err);
                    },
                    complete: function() {
                        $('#loadTrend, #loadPareto').removeClass('active');
                        setTimeout(() => $('#refreshSpin').removeClass('mdi-spin'), 400);
                    }
                });
            }

            $('#filterStartDate, #filterEndDate, #filterArea').on('change', loadDashboard);
            $('#btnRefresh').on('click', loadDashboard);
            $('#btnReset').on('click', function() {
                $('#filterStartDate').val(DEFAULT_START);
                $('#filterEndDate').val(DEFAULT_END);
                $('#filterArea').val('');
                loadDashboard();
            });

            loadDashboard();
        });
    </script>
@endsection
