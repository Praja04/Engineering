@extends('layouts.app')

@section('title', 'Maintenance Result Dashboard')

@section('styles')
    <style>
        .mr-stat-card {
            border-radius: 12px;
            transition: transform 0.18s ease, box-shadow 0.18s ease;
            border-top: 3px solid transparent !important;
        }

        .mr-stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08) !important;
        }

        .mr-stat-blue   { border-top-color: #2563eb !important; }
        .mr-stat-green  { border-top-color: #10b981 !important; }
        .mr-stat-amber  { border-top-color: #f59e0b !important; }
        .mr-stat-purple { border-top-color: #7c3aed !important; }
        .mr-stat-teal   { border-top-color: #0d9488 !important; }
        .mr-stat-sky    { border-top-color: #0284c7 !important; }

        .mr-kpi-num {
            font-size: 1.4rem;
            font-weight: 800;
            letter-spacing: -0.4px;
            font-variant-numeric: tabular-nums;
            line-height: 1.2;
        }

        .mr-card {
            border-radius: 12px;
        }

        .mr-card .card-header {
            padding: 13px 18px;
        }

        .mr-card-title {
            font-size: 0.9rem;
            font-weight: 700;
            margin: 0;
        }

        /* Segmented Mode Switcher */
        .mr-mode-group {
            background: rgba(148, 163, 184, 0.14);
            border-radius: 8px;
            padding: 3px;
            display: inline-flex;
            gap: 2px;
        }

        .mr-mode-btn {
            border: none;
            background: transparent;
            color: #64748b;
            font-size: 0.74rem;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .mr-mode-btn.active {
            background: #2563eb;
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(37, 99, 235, 0.28);
        }

        /* Finding Status Donut Layout */
        .mr-donut-layout {
            display: flex;
            align-items: center;
            gap: 12px;
            min-height: 230px;
        }

        .mr-donut-box {
            width: 56%;
        }

        .mr-donut-legend {
            width: 44%;
            font-size: 0.82rem;
        }

        .mr-fstat-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px dashed rgba(148, 163, 184, 0.25);
        }

        .mr-fstat-row:last-child {
            border-bottom: none;
        }

        .mr-dot {
            width: 10px;
            height: 10px;
            border-radius: 3px;
            display: inline-block;
            margin-right: 7px;
        }

        .mr-table {
            font-size: 0.8rem;
        }

        .mr-table thead th {
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            font-weight: 700;
            padding: 9px 11px;
            white-space: nowrap;
        }

        .mr-table tbody td {
            padding: 8px 11px;
            vertical-align: middle;
        }

        .mr-num-col {
            font-variant-numeric: tabular-nums;
        }

        .mr-loading {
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

        [data-bs-theme="dark"] .mr-loading {
            background: rgba(15, 23, 42, 0.65);
        }

        .mr-loading.active {
            display: flex;
        }

        @media (max-width: 575.98px) {
            .mr-donut-layout {
                flex-direction: column;
            }
            .mr-donut-box,
            .mr-donut-legend {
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
                    <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-3 py-1 fw-bold text-uppercase"
                        style="font-size: 11px; letter-spacing: 0.06em;">
                        Machine Ledger &bull; Maintenance Result
                    </span>
                    <h3 class="fw-bold fs-3 mb-1 mt-2" style="letter-spacing: -0.4px;">
                        Maintenance Result Dashboard
                    </h3>
                    <p class="text-muted small mb-0">
                        Evaluasi temuan maintenance, biaya penggantian part, availability unit, schedule compliance &amp; part lifetime history
                    </p>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <a href="{{ route('mtc.dashboard.breakdown-performance') }}"
                        class="btn btn-outline-primary btn-sm px-3 py-2 fw-semibold">
                        <i class="mdi mdi-chart-timeline-variant me-1"></i> Breakdown Performance
                    </a>
                    <ol class="breadcrumb m-0 ms-2 d-none d-md-flex">
                        <li class="breadcrumb-item"><a href="javascript:void(0);" class="text-muted">Dashboard MTC</a></li>
                        <li class="breadcrumb-item active text-primary fw-semibold">Maintenance Result</li>
                    </ol>
                </div>
            </div>

            {{-- FILTER PANEL --}}
            <div class="card border-0 shadow-sm mr-card mb-4">
                <div class="card-body p-3 px-4">
                    <div class="row g-3 align-items-end">
                        <div class="col-xl-2 col-md-3 col-sm-6">
                            <label class="form-label fw-semibold small text-muted mb-1">PERIODE MULAI</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-transparent"><i class="mdi mdi-calendar-start text-primary"></i></span>
                                <input type="date" id="filterStartDate" class="form-control" value="{{ $defaultStart }}">
                            </div>
                        </div>
                        <div class="col-xl-2 col-md-3 col-sm-6">
                            <label class="form-label fw-semibold small text-muted mb-1">PERIODE SELESAI</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-transparent"><i class="mdi mdi-calendar-end text-primary"></i></span>
                                <input type="date" id="filterEndDate" class="form-control" value="{{ $defaultEnd }}">
                            </div>
                        </div>
                        <div class="col-xl-3 col-md-3 col-sm-6">
                            <label class="form-label fw-semibold small text-muted mb-1">AREA / DEPARTEMEN</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-transparent"><i class="mdi mdi-domain text-primary"></i></span>
                                <select id="filterArea" class="form-select">
                                    <option value="">Semua Area</option>
                                    @foreach ($areas as $dept)
                                        <option value="{{ $dept }}">{{ $dept }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-xl-3 col-md-3 col-sm-6">
                            <label class="form-label fw-semibold small text-muted mb-1">JENIS UNIT</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-transparent"><i class="mdi mdi-cog-outline text-primary"></i></span>
                                <select id="filterJenis" class="form-select">
                                    <option value="">Semua Jenis</option>
                                    @foreach ($jenisList as $jenis)
                                        <option value="{{ $jenis }}">{{ $jenis }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-xl-2 col-md-12 d-flex gap-2">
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

            {{-- ROW 1: 6 KPI CARDS --}}
            <div class="row g-3 mb-4">
                <div class="col-xl-2 col-md-4 col-6">
                    <div class="card border-0 shadow-sm h-100 mr-stat-card mr-stat-blue">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="text-muted text-uppercase fw-semibold" style="font-size: 10.5px;">Total Unit</span>
                                <span class="avatar-xs rounded-2 bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width: 30px; height: 30px;">
                                    <i class="mdi mdi-factory fs-6"></i>
                                </span>
                            </div>
                            <div class="mr-kpi-num" id="kpiTotalUnit">--</div>
                            <div class="text-muted mt-1" style="font-size: 11px;">Unit Terdaftar</div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-2 col-md-4 col-6">
                    <div class="card border-0 shadow-sm h-100 mr-stat-card mr-stat-green">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="text-muted text-uppercase fw-semibold" style="font-size: 10.5px;">Schedule MTC</span>
                                <span class="avatar-xs rounded-2 bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width: 30px; height: 30px;">
                                    <i class="mdi mdi-calendar-check fs-6"></i>
                                </span>
                            </div>
                            <div class="mr-kpi-num text-success" id="kpiSchedulePct">--%</div>
                            <div class="text-muted mt-1" id="kpiScheduleSub" style="font-size: 11px;">Terlaksana</div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-2 col-md-4 col-6">
                    <div class="card border-0 shadow-sm h-100 mr-stat-card mr-stat-amber">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="text-muted text-uppercase fw-semibold" style="font-size: 10.5px;">Total Temuan</span>
                                <span class="avatar-xs rounded-2 bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width: 30px; height: 30px;">
                                    <i class="mdi mdi-magnify fs-6"></i>
                                </span>
                            </div>
                            <div class="mr-kpi-num" id="kpiTotalTemuan">--</div>
                            <div class="text-muted mt-1" style="font-size: 11px;">Finding Terdeteksi</div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-2 col-md-4 col-6">
                    <div class="card border-0 shadow-sm h-100 mr-stat-card mr-stat-purple">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="text-muted text-uppercase fw-semibold" style="font-size: 10.5px;">Total Cost</span>
                                <span class="avatar-xs rounded-2 d-flex align-items-center justify-content-center" style="width: 30px; height: 30px; background: rgba(124, 58, 237, 0.12); color: #7c3aed;">
                                    <i class="mdi mdi-cash-multiple fs-6"></i>
                                </span>
                            </div>
                            <div class="mr-kpi-num" id="kpiTotalCost" style="font-size: 1.18rem;">Rp --</div>
                            <div class="text-muted mt-1" style="font-size: 11px;">Penggantian Part</div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-2 col-md-4 col-6">
                    <div class="card border-0 shadow-sm h-100 mr-stat-card mr-stat-teal">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="text-muted text-uppercase fw-semibold" style="font-size: 10.5px;">Availability</span>
                                <span class="avatar-xs rounded-2 d-flex align-items-center justify-content-center" style="width: 30px; height: 30px; background: rgba(13, 148, 136, 0.12); color: #0d9488;">
                                    <i class="mdi mdi-check-circle-outline fs-6"></i>
                                </span>
                            </div>
                            <div class="mr-kpi-num" id="kpiAvailability" style="color: #0d9488;">--%</div>
                            <div class="text-muted mt-1" style="font-size: 11px;">Kesiapan Unit</div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-2 col-md-4 col-6">
                    <div class="card border-0 shadow-sm h-100 mr-stat-card mr-stat-sky">
                        <div class="card-body p-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="text-muted text-uppercase fw-semibold" style="font-size: 10.5px;">Compliance</span>
                                <span class="avatar-xs rounded-2 bg-info-subtle text-info d-flex align-items-center justify-content-center" style="width: 30px; height: 30px;">
                                    <i class="mdi mdi-shield-check-outline fs-6"></i>
                                </span>
                            </div>
                            <div class="mr-kpi-num text-info" id="kpiCompliance">--%</div>
                            <div class="text-muted mt-1" style="font-size: 11px;">Pencapaian Jadwal</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ROW 2: MAINTENANCE TREND & FINDING STATUS --}}
            <div class="row g-3 mb-4">
                <div class="col-xl-8 col-12">
                    <div class="card border-0 shadow-sm h-100 mr-card">
                        <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-primary-subtle text-primary p-1 px-2"><i class="mdi mdi-chart-line"></i></span>
                                <h5 class="mr-card-title">Maintenance Trend</h5>
                            </div>
                            <div class="mr-mode-group" id="trendModeSwitch">
                                <button type="button" class="mr-mode-btn active" data-mode="monthly">Monthly</button>
                                <button type="button" class="mr-mode-btn" data-mode="quarterly">Quarterly</button>
                                <button type="button" class="mr-mode-btn" data-mode="yearly">Yearly</button>
                            </div>
                        </div>
                        <div class="card-body position-relative">
                            <div class="mr-loading" id="loadTrend"><div class="spinner-border spinner-border-sm text-primary"></div></div>
                            <div id="chartMaintenanceTrend" style="min-height: 245px;"></div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-4 col-12">
                    <div class="card border-0 shadow-sm h-100 mr-card">
                        <div class="card-header bg-transparent border-bottom d-flex align-items-center gap-2">
                            <span class="badge bg-success-subtle text-success p-1 px-2"><i class="mdi mdi-check-decagram-outline"></i></span>
                            <h5 class="mr-card-title">Finding Status</h5>
                        </div>
                        <div class="card-body">
                            <div class="mr-donut-layout">
                                <div class="mr-donut-box" id="chartFindingStatus"></div>
                                <div class="mr-donut-legend" id="legendFindingStatus">
                                    <div class="mr-fstat-row">
                                        <span><span class="mr-dot" style="background:#10b981;"></span>Closed</span>
                                        <strong class="mr-num-col" id="fstatClosed">0</strong>
                                    </div>
                                    <div class="mr-fstat-row">
                                        <span><span class="mr-dot" style="background:#f59e0b;"></span>In Progress</span>
                                        <strong class="mr-num-col" id="fstatProgress">0</strong>
                                    </div>
                                    <div class="mr-fstat-row">
                                        <span><span class="mr-dot" style="background:#2563eb;"></span>Open</span>
                                        <strong class="mr-num-col" id="fstatOpen">0</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ROW 3: TOP TEMUAN, COST BY DEPT, TOP UNIT PART REPLACEMENT --}}
            <div class="row g-3 mb-4">
                <div class="col-xl-4 col-lg-4 col-12">
                    <div class="card border-0 shadow-sm h-100 mr-card">
                        <div class="card-header bg-transparent border-bottom d-flex align-items-center gap-2">
                            <span class="badge bg-warning-subtle text-warning p-1 px-2"><i class="mdi mdi-alert-circle-outline"></i></span>
                            <h5 class="mr-card-title">List Temuan Terbanyak</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mr-table mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width: 40px;">No</th>
                                            <th>Temuan</th>
                                            <th class="text-center">Frekuensi</th>
                                            <th class="text-end">%</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyTopFindings">
                                        <tr><td colspan="4" class="text-center text-muted py-4">Memuat data...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-4 col-lg-4 col-12">
                    <div class="card border-0 shadow-sm h-100 mr-card">
                        <div class="card-header bg-transparent border-bottom d-flex align-items-center gap-2">
                            <span class="badge bg-info-subtle text-info p-1 px-2"><i class="mdi mdi-chart-bar"></i></span>
                            <h5 class="mr-card-title">Maintenance Cost by Dept</h5>
                        </div>
                        <div class="card-body">
                            <div id="chartCostByDept" style="min-height: 220px;"></div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-4 col-lg-4 col-12">
                    <div class="card border-0 shadow-sm h-100 mr-card">
                        <div class="card-header bg-transparent border-bottom d-flex align-items-center gap-2">
                            <span class="badge bg-primary-subtle text-primary p-1 px-2"><i class="mdi mdi-trophy-outline"></i></span>
                            <h5 class="mr-card-title">Top Unit by Part Replacement</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mr-table mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="text-center" style="width: 40px;">No</th>
                                            <th>Unit</th>
                                            <th class="text-center">Penggantian</th>
                                            <th class="text-end">% Total</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyTopUnitParts">
                                        <tr><td colspan="4" class="text-center text-muted py-4">Memuat data...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ROW 4: RECENT MAINTENANCE ACTIVITIES & PART LIFETIME HISTORY --}}
            <div class="row g-3">
                <div class="col-xl-7 col-12">
                    <div class="card border-0 shadow-sm h-100 mr-card">
                        <div class="card-header bg-transparent border-bottom d-flex align-items-center gap-2">
                            <span class="badge bg-primary-subtle text-primary p-1 px-2"><i class="mdi mdi-clipboard-list-outline"></i></span>
                            <h5 class="mr-card-title">Recent Maintenance Activities</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive" style="max-height: 320px;">
                                <table class="table table-hover mr-table mb-0">
                                    <thead class="table-light sticky-top">
                                        <tr>
                                            <th class="text-center" style="width: 34px;">No</th>
                                            <th>Date</th>
                                            <th>WO No</th>
                                            <th>Unit</th>
                                            <th>Findings</th>
                                            <th>Action Taken</th>
                                            <th class="text-end">Cost (Rp)</th>
                                            <th class="text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyRecentActivities">
                                        <tr><td colspan="8" class="text-center text-muted py-4">Memuat data...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-5 col-12">
                    <div class="card border-0 shadow-sm h-100 mr-card">
                        <div class="card-header bg-transparent border-bottom d-flex align-items-center gap-2">
                            <span class="badge bg-success-subtle text-success p-1 px-2"><i class="mdi mdi-history"></i></span>
                            <h5 class="mr-card-title">Part Lifetime History</h5>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive" style="max-height: 320px;">
                                <table class="table table-hover mr-table mb-0">
                                    <thead class="table-light sticky-top">
                                        <tr>
                                            <th>Part</th>
                                            <th class="text-center">Last Replacement</th>
                                            <th class="text-center">Current Replacement</th>
                                            <th class="text-center">Lifetime</th>
                                            <th class="text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tbodyPartLifetime">
                                        <tr><td colspan="5" class="text-center text-muted py-4">Memuat data...</td></tr>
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
            const API_URL = "{{ route('mtc.dashboard.maintenance-result.data') }}";
            const DEFAULT_START = "{{ $defaultStart }}";
            const DEFAULT_END = "{{ $defaultEnd }}";
            let activeTrendMode = 'monthly';
            const charts = {
                trend: null,
                findingStatus: null,
                costDept: null,
            };

            function statusBadgeClass(badge) {
                switch (badge) {
                    case 'closed': return 'bg-success-subtle text-success';
                    case 'progress': return 'bg-warning-subtle text-warning';
                    case 'rejected': return 'bg-danger-subtle text-danger';
                    default: return 'bg-info-subtle text-info';
                }
            }

            function renderMaintenanceTrend(trend) {
                const options = {
                    chart: {
                        type: 'line',
                        height: 245,
                        toolbar: { show: false },
                        fontFamily: 'inherit',
                    },
                    series: [
                        { name: 'Total WO', type: 'column', data: trend.total_wo || [] },
                        { name: 'Findings', type: 'line', data: trend.findings || [] },
                        { name: 'Cost (Jt Rp)', type: 'line', data: trend.cost_jt || [] },
                    ],
                    colors: ['#2563eb', '#f59e0b', '#10b981'],
                    stroke: { width: [0, 2.5, 2.5], curve: 'smooth' },
                    plotOptions: {
                        bar: { columnWidth: '38%', borderRadius: 5 }
                    },
                    markers: { size: [0, 4, 4], hover: { size: 6 } },
                    dataLabels: {
                        enabled: true,
                        enabledOnSeries: [0],
                        style: { fontSize: '10px', fontWeight: 700, colors: ['#475569'] },
                        offsetY: -8,
                    },
                    xaxis: {
                        categories: trend.labels || [],
                        axisBorder: { show: false },
                        axisTicks: { show: false },
                        labels: { style: { fontSize: '11px', colors: '#64748b' } }
                    },
                    yaxis: [
                        {
                            title: { text: 'Total WO', style: { fontSize: '10px', color: '#64748b' } },
                            labels: { style: { fontSize: '10px', colors: '#64748b' } },
                            min: 0
                        },
                        {
                            opposite: true,
                            title: { text: 'Findings / Jt Rp', style: { fontSize: '10px', color: '#64748b' } },
                            labels: { style: { fontSize: '10px', colors: '#64748b' } },
                            min: 0
                        }
                    ],
                    legend: { position: 'top', horizontalAlign: 'center', fontSize: '11.5px', markers: { width: 10, height: 10, radius: 3 } },
                    grid: { borderColor: 'rgba(148, 163, 184, 0.2)', strokeDashArray: 4 },
                    tooltip: { shared: true, intersect: false }
                };

                if (charts.trend) charts.trend.destroy();
                charts.trend = new ApexCharts(document.querySelector('#chartMaintenanceTrend'), options);
                charts.trend.render();
            }

            function renderFindingStatus(fstat) {
                const total = fstat.total || 0;
                const isEmpty = total === 0;
                const series = isEmpty ? [1] : [fstat.closed || 0, fstat.in_progress || 0, fstat.open || 0];
                const labels = isEmpty ? ['Tidak ada temuan'] : ['Closed', 'In Progress', 'Open'];
                const colors = isEmpty ? ['#cbd5e1'] : ['#10b981', '#f59e0b', '#2563eb'];

                $('#fstatClosed').text(fstat.closed || 0);
                $('#fstatProgress').text(fstat.in_progress || 0);
                $('#fstatOpen').text(fstat.open || 0);

                const options = {
                    chart: { type: 'donut', height: 220, fontFamily: 'inherit' },
                    series: series,
                    labels: labels,
                    colors: colors,
                    legend: { show: false },
                    stroke: { width: 2, colors: ['#ffffff'] },
                    dataLabels: {
                        enabled: !isEmpty,
                        formatter: val => val.toFixed(1) + '%',
                        style: { fontSize: '10.5px', fontWeight: 700 },
                        dropShadow: { enabled: false }
                    },
                    plotOptions: {
                        pie: {
                            donut: {
                                size: '64%',
                                labels: {
                                    show: true,
                                    name: { show: true, fontSize: '12px', color: '#64748b', offsetY: 18 },
                                    value: {
                                        show: true,
                                        fontSize: '20px',
                                        fontWeight: 800,
                                        offsetY: -12,
                                        formatter: () => total
                                    },
                                    total: {
                                        show: true,
                                        showAlways: true,
                                        label: 'Temuan',
                                        fontSize: '12px',
                                        color: '#64748b',
                                        formatter: () => total
                                    }
                                }
                            }
                        }
                    },
                    tooltip: { enabled: !isEmpty }
                };

                if (charts.findingStatus) charts.findingStatus.destroy();
                charts.findingStatus = new ApexCharts(document.querySelector('#chartFindingStatus'), options);
                charts.findingStatus.render();
            }

            function renderCostByDept(costDept) {
                const labels = costDept.labels || [];
                const values = costDept.values_jt || [];
                const options = {
                    chart: { type: 'bar', height: 220, toolbar: { show: false }, fontFamily: 'inherit' },
                    series: [{ name: 'Cost (Jt Rp)', data: values.length ? values : [0] }],
                    colors: ['#2563eb', '#10b981', '#f59e0b', '#7c3aed', '#0ea5e9'],
                    plotOptions: {
                        bar: {
                            distributed: true,
                            columnWidth: '45%',
                            borderRadius: 6,
                            dataLabels: { position: 'top' }
                        }
                    },
                    legend: { show: false },
                    dataLabels: {
                        enabled: true,
                        formatter: val => val > 0 ? `Rp ${val} Jt` : 'Rp 0',
                        offsetY: -18,
                        style: { fontSize: '10.5px', fontWeight: 700, colors: ['#475569'] }
                    },
                    xaxis: {
                        categories: labels.length ? labels : ['-'],
                        axisBorder: { show: false },
                        axisTicks: { show: false },
                        labels: { style: { fontSize: '11px', fontWeight: 600, colors: '#64748b' } }
                    },
                    yaxis: {
                        labels: {
                            formatter: v => v + 'M',
                            style: { fontSize: '10px', colors: '#64748b' }
                        }
                    },
                    grid: { borderColor: 'rgba(148, 163, 184, 0.2)', strokeDashArray: 4 }
                };

                if (charts.costDept) charts.costDept.destroy();
                charts.costDept = new ApexCharts(document.querySelector('#chartCostByDept'), options);
                charts.costDept.render();
            }

            function renderTables(tables) {
                // 1. Top Findings
                const findings = tables.top_findings || [];
                $('#tbodyTopFindings').html(findings.length ? findings.map(r => `
                    <tr>
                        <td class="text-center fw-bold text-muted">${r.no}</td>
                        <td class="fw-semibold">${r.temuan}</td>
                        <td class="text-center fw-bold mr-num-col">${r.frekuensi}</td>
                        <td class="text-end fw-semibold text-primary mr-num-col">${r.pct}%</td>
                    </tr>
                `).join('') : '<tr><td colspan="4" class="text-center text-muted py-4">Belum ada temuan pada periode ini</td></tr>');

                // 2. Top Units by Part Replacement
                const uParts = tables.top_unit_parts || [];
                $('#tbodyTopUnitParts').html(uParts.length ? uParts.map(r => `
                    <tr>
                        <td class="text-center fw-bold text-muted">${r.no}</td>
                        <td class="fw-semibold">${r.unit}</td>
                        <td class="text-center fw-bold mr-num-col">${r.total}</td>
                        <td class="text-end fw-semibold text-primary mr-num-col">${r.pct}%</td>
                    </tr>
                `).join('') : '<tr><td colspan="4" class="text-center text-muted py-4">Belum ada penggantian part</td></tr>');

                // 3. Recent Maintenance Activities
                const acts = tables.recent_activities || [];
                $('#tbodyRecentActivities').html(acts.length ? acts.map((r, i) => `
                    <tr>
                        <td class="text-center text-muted fw-semibold">${i + 1}</td>
                        <td class="text-nowrap mr-num-col">${r.date}</td>
                        <td class="fw-bold text-primary text-nowrap mr-num-col">${r.wo_no}</td>
                        <td class="fw-semibold">${r.unit}</td>
                        <td>${r.findings}</td>
                        <td>${r.action_taken}</td>
                        <td class="text-end fw-semibold text-nowrap mr-num-col">${r.cost_fmt}</td>
                        <td class="text-center"><span class="badge rounded-pill ${statusBadgeClass(r.status_badge)}">${r.status}</span></td>
                    </tr>
                `).join('') : '<tr><td colspan="8" class="text-center text-muted py-4">Tidak ada aktivitas pada periode ini</td></tr>');

                // 4. Part Lifetime History
                const life = tables.part_lifetime || [];
                $('#tbodyPartLifetime').html(life.length ? life.map(r => `
                    <tr>
                        <td class="fw-semibold">${r.part}</td>
                        <td class="text-center text-nowrap mr-num-col">${r.last_date}</td>
                        <td class="text-center text-nowrap mr-num-col">${r.curr_date}</td>
                        <td class="text-center fw-bold text-nowrap mr-num-col">${r.lifetime}</td>
                        <td class="text-center">
                            <span class="badge rounded-pill ${r.status === 'OK' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning'}">${r.status}</span>
                        </td>
                    </tr>
                `).join('') : '<tr><td colspan="5" class="text-center text-muted py-4">Belum ada riwayat penggantian part</td></tr>');
            }

            function loadDashboard() {
                $('#loadTrend').addClass('active');
                $('#refreshSpin').addClass('mdi-spin');

                $.ajax({
                    url: API_URL,
                    type: 'GET',
                    data: {
                        start_date: $('#filterStartDate').val(),
                        end_date: $('#filterEndDate').val(),
                        area: $('#filterArea').val(),
                        jenis: $('#filterJenis').val(),
                        trend_mode: activeTrendMode,
                    },
                    success: function(res) {
                        if (!res || !res.status) return;

                        // KPIs
                        $('#kpiTotalUnit').text(res.kpi.total_unit);
                        $('#kpiSchedulePct').text(res.kpi.schedule_pct + '%');
                        $('#kpiScheduleSub').text(`Terlaksana (${res.kpi.completed_count}/${res.kpi.planned_count})`);
                        $('#kpiTotalTemuan').text(res.kpi.total_temuan);
                        $('#kpiTotalCost').text(res.kpi.total_cost_short);
                        $('#kpiAvailability').text(res.kpi.availability_pct + '%');
                        $('#kpiCompliance').text(res.kpi.compliance_pct + '%');

                        // Charts & Tables
                        renderMaintenanceTrend(res.trend);
                        renderFindingStatus(res.finding_status);
                        renderCostByDept(res.cost_by_dept);
                        renderTables(res.tables);
                    },
                    error: function(err) {
                        console.error('Failed to load Maintenance Result Dashboard', err);
                    },
                    complete: function() {
                        $('#loadTrend').removeClass('active');
                        setTimeout(() => $('#refreshSpin').removeClass('mdi-spin'), 400);
                    }
                });
            }

            $('#trendModeSwitch .mr-mode-btn').on('click', function() {
                $('#trendModeSwitch .mr-mode-btn').removeClass('active');
                $(this).addClass('active');
                activeTrendMode = $(this).data('mode');
                loadDashboard();
            });

            $('#filterStartDate, #filterEndDate, #filterArea, #filterJenis').on('change', loadDashboard);
            $('#btnRefresh').on('click', loadDashboard);
            $('#btnReset').on('click', function() {
                $('#filterStartDate').val(DEFAULT_START);
                $('#filterEndDate').val(DEFAULT_END);
                $('#filterArea').val('');
                $('#filterJenis').val('');
                loadDashboard();
            });

            loadDashboard();
        });
    </script>
@endsection
