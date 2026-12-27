<div class="app-menu navbar-menu">
    @php
        $jabatan = strtolower(Auth::user()?->jabatan ?? '');
        $bagian = trim(Auth::user()?->bagian ?? '');
        $departement = strtolower(Auth::user()?->departemen ?? '');
    @endphp

    <!-- LOGO -->
    <div class="navbar-brand-box">
        <a href="{{ route('home') }}" class="logo logo-dark">
            <span class="logo-sm">
                <img src="{{ asset('assets/images/logo/kecap.png') }}" alt="" height="22">
            </span>
            <span class="logo-lg">
                <img src="{{ asset('assets/images/logo/kecap.png') }}" alt="" height="100">
            </span>
        </a>
        <a href="{{ route('home') }}" class="logo logo-light">
            <span class="logo-sm">
                <img src="{{ asset('assets/images/logo/kecap.png') }}" alt="" height="22">
            </span>
            <span class="logo-lg">
                <img src="{{ asset('assets/images/logo/kecap.png') }}" alt="" height="100">
            </span>
        </a>
        <button type="button" class="btn btn-sm p-0 fs-20 header-item float-end btn-vertical-sm-hover"
            id="vertical-hover">
            <i class="ri-record-circle-line"></i>
        </button>
    </div>

    <div id="scrollbar" class="p-3">
        <div class="container-fluid">
            <div id="two-column-menu"></div>

            <ul class="navbar-nav" id="navbar-nav">
                <!-- /////////////////////PPT Weekly/////////////// -->
                @can('permission', 'ppt_weekly_view')
                 <li class="menu-title"><span data-key="t-ppt">Power Point</span></li>

                    <li class="nav-item">
                        <a href="{{ route('engineering.presentation.index') }}"
                            class="nav-link menu-link text-warning fw-semibold {{ request()->routeIs('engineering.presentation.*') ? 'active' : '' }}"
                            data-key="t-ppt-weekly">
                            <i class="mdi mdi-presentation-play text-warning"></i>
                            <span data-key="t-ppt-weekly">PPT Weekly</span>
                        </a>
                    </li>
                @endcan

                <!-- /////////////////////Dashboard/////////////// -->
                @if (in_array($departement, ['engineering', 'it', 'ite']) || $jabatan === 'admin')
                    <li class="menu-title"><span data-key="t-dashboard">Dashboard</span></li>

                    @include('layouts.components.sidebar-scoring.dashboard-scoring')
                    @include('layouts.components.sidebar-boiler.dashboard')
                    @include('layouts.components.sidebar-utility.dashboard')
                    @include('layouts.components.sidebar-maintenance.dashboard-maintenance')
                    @include('layouts.components.sidebar-ejo.dashboard-ejo')
                    @include('layouts.components.sidebar-epr.dashboard-epr')
                    @include('layouts.components.sidebar-operasional.dashboard')

                    <!-- /////////////////////menu/////////////// -->
                    <li class="menu-title"><span data-key="t-menu">Engineering Menu</span></li>
                    @include('layouts.components.sidebar-utility.kpi')
                    @include('layouts.components.sidebar-utility.utility')
                    @include('layouts.components.sidebar-utility.utility_project')
                    @include('layouts.components.sidebar-epr.menu-epr')
                    @include('layouts.components.sidebar-utility.wwtp')
                    {{-- @include('layouts.components.sidebar-boiler.menu-boiler') --}}
                    @include('layouts.components.sidebar-kalibrasi.menu-kalibrasi')
                    @include('layouts.components.sidebar-scoring.menu-scoring-input')
                    @include('layouts.components.sidebar-maintenance.menu-maintenance')
                    @include('layouts.components.sidebar-ejo.menu-ejo')


                    <!-- /////////////////////Data Master/////////////// -->
                    @if (in_array($jabatan, ['admin', 'dept_head', 'supervisor', 'foreman']))
                        <li class="menu-title"><span data-key="t-menu">Data Master</span></li>

                        @include('layouts.components.sidebar-kalibrasi.data-master')
                        @include('layouts.components.sidebar-scoring.menu-scoring-master')
                        @include('layouts.components.sidebar-maintenance.master-maintenance')
                        @include('layouts.components.sidebar-epr.master-epr')
                    @endif

                    <!-- /////////////////////Manage User/////////////// -->
                    @if (in_array($jabatan, ['admin', 'dept_head', 'foreman', 'supervisor']))
                        <li class="nav-item">
                            <a href="{{ url('users/index') }}"
                                class="nav-link menu-link  {{ request()->routeIs('users.*') ? 'active' : '' }}">
                                <i class="mdi mdi-folder-account"></i> <span data-key="t-tkbm">Manage User</span>
                            </a>
                        </li>
                    @endif

                    <!-- /////////////////////Role & Permission (Khusus Admin)/////////////// -->
                    @can('role', 'admin')
                        <li class="nav-item">
                            <a href="{{ route('access-control.index') }}"
                                class="nav-link menu-link {{ request()->routeIs('access-control.*') ? 'active' : '' }}">
                                <i class="mdi mdi-shield-key-outline"></i> <span data-key="t-roles">Role & Permission</span>
                            </a>
                        </li>
                    @endcan
                @else
                    <li class="menu-title"><span data-key="t-menu">Menu</span></li>
                    @include('layouts.components.sidebar-dept.dept_lain')

                    {{-- Jika user dept lain memiliki permission menu Engineering --}}
                    @if (auth()->user()?->hasAnyPermission([
                                'utility_dashboard',
                                'wwtp_dashboard',
                                'project_utility_dashboard',
                                'mtc_dashboard',
                                'utility_kpi_menu',
                                'utility_menu',
                                'project_utility_menu',
                                'wwtp_menu',
                                'mtc_menu',
                                'mtc_master',
                                'user_manage',
                                'access_manage',
                            ]))
                        @if (auth()->user()?->hasAnyPermission([
                                    'utility_dashboard',
                                    'wwtp_dashboard',
                                    'project_utility_dashboard',
                                    'mtc_dashboard',
                                ]))
                            <li class="menu-title"><span data-key="t-dashboard">Dashboard</span></li>
                            @include('layouts.components.sidebar-boiler.dashboard')
                            @include('layouts.components.sidebar-utility.dashboard')
                            @include('layouts.components.sidebar-maintenance.dashboard-maintenance')
                        @endif

                        @if (auth()->user()?->hasAnyPermission([
                                    'utility_kpi_menu',
                                    'utility_menu',
                                    'project_utility_menu',
                                    'wwtp_menu',
                                    'mtc_menu',
                                ]))
                            <li class="menu-title"><span data-key="t-menu">Engineering Menu</span></li>
                            @include('layouts.components.sidebar-utility.kpi')
                            @include('layouts.components.sidebar-utility.utility')
                            @include('layouts.components.sidebar-utility.utility_project')
                            @include('layouts.components.sidebar-utility.wwtp')
                            @include('layouts.components.sidebar-maintenance.menu-maintenance')
                        @endif

                        @if (auth()->user()?->hasAnyPermission(['mtc_master']))
                            <li class="menu-title"><span data-key="t-menu">Data Master</span></li>
                            @include('layouts.components.sidebar-maintenance.master-maintenance')
                        @endif

                        @can('permission', 'user_manage')
                            <li class="nav-item">
                                <a href="{{ url('users/index') }}"
                                    class="nav-link menu-link {{ request()->routeIs('users.*') ? 'active' : '' }}">
                                    <i class="mdi mdi-folder-account"></i> <span data-key="t-tkbm">Manage User</span>
                                </a>
                            </li>
                        @endcan

                        @can('permission', 'access_manage')
                            <li class="nav-item">
                                <a href="{{ route('access-control.index') }}"
                                    class="nav-link menu-link {{ request()->routeIs('access-control.*') ? 'active' : '' }}">
                                    <i class="mdi mdi-shield-key-outline"></i> <span data-key="t-roles">Role & Permission</span>
                                </a>
                            </li>
                        @endcan
                    @endif
                @endif
            </ul>
        </div>
    </div>

    <div class="sidebar-background"></div>
</div>

<div class="vertical-overlay"></div>
