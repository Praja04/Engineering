@php
$jabatan = strtolower(Auth::user()->jabatan ?? '');
$bagian = trim(Auth::user()->bagian ?? '');
@endphp

@if (
($jabatan === 'admin') ||
($jabatan === 'dept_head') ||
($jabatan === 'supervisor') ||
(in_array($jabatan, ['foreman', 'operator']) && in_array($bagian, ['Engineering Maintenance & Improvement', 'Engineering Produksi', 'Engineering Kalibrasi', 'Kalibrasi']))
)
<li class="nav-item">
    <a class="nav-link menu-link" href="#sidebarDashboardScoring" data-bs-toggle="collapse" role="button" aria-expanded="false" aria-controls="sidebarDashboardScoring">
        <i class="mdi mdi-speedometer"></i>
        <span data-key="t-dashboards">Dashboard Retail</span>
    </a>
    <div class="collapse menu-dropdown" id="sidebarDashboardScoring">
        <ul class="nav nav-sm flex-column">
            <li class="nav-item">
                <a href="{{ url('/dashboard/mesin/scoring') }}" class="nav-link" data-key="t-analytics">
                    <i class="mdi mdi-chart-bar me-2"></i> Dashboard Scoring Mesin
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ url('dashboard/mesin/downtime') }}" class="nav-link" data-key="t-analytics">
                    <i class="ri-pulse-line me-2"></i> OEE Mesin Retail
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('dashboard.downtime.hmi') }}" class="nav-link" data-key="t-analytics">
                    <i class="ri-alarm-warning-line me-2"></i> Retail Machine Monitor
                </a>
            </li>
        </ul>
    </div>
</li>

@endif
