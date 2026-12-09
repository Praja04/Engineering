@can('permission', 'mtc_menu')
    <li class="nav-item">
        <a class="nav-link menu-link {{ request()->is('mtc/*') ? '' : 'collapsed' }}" href="#sidebarMtc"
            data-bs-toggle="collapse" role="button" aria-expanded="{{ request()->is('mtc/*') ? 'true' : 'false' }}"
            aria-controls="sidebarMtc">
            <i class="mdi mdi-account-wrench"></i> <span data-key="t-mtc">Maintenance</span>
        </a>
        <div class="collapse menu-dropdown {{ request()->is('mtc/*') ? 'show' : '' }}" id="sidebarMtc">
            <ul class="nav nav-sm flex-column">
                <li class="nav-item">
                    <a href="#" data-bs-target="#sidebarFormMtc" data-bs-toggle="collapse" role="button"
                        aria-expanded="{{ request()->is('mtc/form/*') ? 'true' : 'false' }}" aria-controls="sidebarFormMtc"
                        class="nav-link" data-key="t-m-mtc">
                        <i class="mdi mdi-view-grid"></i>Form Mtc
                    </a>
                    <div class="collapse menu-dropdown {{ request()->is('mtc/form/*') ? 'show' : '' }}" id="sidebarFormMtc">
                        <ul class="nav nav-sm flex-column">
                            @can('permission', 'mtc_form_motor_pompa')
                                <li class="nav-item">
                                    <a href="{{ route('mtc.motor-pump.index') }}"
                                        class="nav-link {{ request()->routeIs('mtc.motor-pump.index') ? 'active' : '' }}">
                                        <i class="mdi mdi-file-document"></i>Form Motor Pump</a>
                                </li>
                            @endcan
                            @can('permission', 'mtc_form_utility')
                                <li class="nav-item">
                                    <a href="{{ route('mtc.utility.index') }}"
                                        class="nav-link {{ request()->routeIs('mtc.utility.index') ? 'active' : '' }}">
                                        <i class="mdi mdi-file-document"></i>Form Utility</a>
                                </li>
                            @endcan
                            @can('permission', 'mtc_form_electrical')
                                <li class="nav-item">
                                    <a href="{{ route('mtc.electrical.index') }}"
                                        class="nav-link {{ request()->routeIs('mtc.electrical.index') ? 'active' : '' }}">
                                        <i class="mdi mdi-file-document"></i>Form Electrical</a>
                                </li>
                            @endcan
                            @can('permission', 'mtc_form_refrigerasi')
                                <li class="nav-item">
                                    <a href="{{ route('mtc.refrigerasi.index') }}"
                                        class="nav-link {{ request()->routeIs('mtc.refrigerasi.index') ? 'active' : '' }}">
                                        <i class="mdi mdi-file-document"></i>Form Refrigerasi</a>
                                </li>
                            @endcan
                            @can('permission', 'mtc_form_electric_engine')
                                <li class="nav-item">
                                    <a href="{{ route('mtc.electric-engine.index') }}"
                                        class="nav-link {{ request()->routeIs('mtc.electric-engine.index') ? 'active' : '' }}">
                                        <i class="mdi mdi-file-document"></i>Form Electric Engine</a>
                                </li>
                            @endcan
                            @can('permission', 'mtc_form_diesel_engine')
                                <li class="nav-item">
                                    <a href="{{ route('mtc.diesel-engine.index') }}"
                                        class="nav-link {{ request()->routeIs('mtc.diesel-engine.index') ? 'active' : '' }}">
                                        <i class="mdi mdi-file-document"></i>Form Diesel Engine</a>
                                </li>
                            @endcan
                            @can('permission', 'mtc_form_sipil')
                                <li class="nav-item">
                                    <a href="{{ route('mtc.sipil.index') }}"
                                        class="nav-link {{ request()->routeIs('mtc.sipil.index') ? 'active' : '' }}">
                                        <i class="mdi mdi-file-document"></i>Form Sipil</a>
                                </li>
                            @endcan
                            @can('permission', 'mtc_form_sipil_user')
                                <li class="nav-item">
                                    <a href="{{ route('mtc.sipil-user.index') }}"
                                        class="nav-link {{ request()->routeIs('mtc.sipil-user.index') ? 'active' : '' }}">
                                        <i class="mdi mdi-clipboard-check-outline"></i>Form Sipil (User)</a>
                                </li>
                            @endcan
                            @can('permission', 'mtc_form_battery')
                                <li class="nav-item">
                                    <a href="{{ route('mtc.battery.index') }}"
                                        class="nav-link {{ request()->routeIs('mtc.battery.index') ? 'active' : '' }}">
                                        <i class="mdi mdi-file-document"></i>Form Battery</a>
                                </li>
                            @endcan
                        </ul>
                    </div>

                    <a href="#" data-bs-target="#sidebarDataMtc" data-bs-toggle="collapse" role="button"
                        aria-expanded="{{ request()->is('mtc/data/*') ? 'true' : 'false' }}" aria-controls="sidebarDataMtc"
                        class="nav-link" data-key="t-m-mtc">
                        <i class="mdi mdi-view-grid"></i>Data Mtc
                    </a>
                    <div class="collapse menu-dropdown {{ request()->is('mtc/data/*') ? 'show' : '' }}"
                        id="sidebarDataMtc">
                        <ul class="nav nav-sm flex-column">
                            @can('permission', 'mtc_data_motor_pompa')
                                <li class="nav-item">
                                    <a href="{{ route('mtc.motor-pump.data.index') }}"
                                        class="nav-link {{ request()->routeIs('mtc.motor-pump.data.index') ? 'active' : '' }}">
                                        <i class="mdi mdi-file-document"></i>Data Motor Pump</a>
                                </li>
                            @endcan
                            @can('permission', 'mtc_data_utility')
                                <li class="nav-item">
                                    <a href="{{ route('mtc.utility.data.index') }}"
                                        class="nav-link {{ request()->routeIs('mtc.utility.data.index') ? 'active' : '' }}">
                                        <i class="mdi mdi-file-document"></i>Data Utility</a>
                                </li>
                            @endcan
                            @can('permission', 'mtc_data_electrical')
                                <li class="nav-item">
                                    <a href="{{ route('mtc.electrical.data.index') }}"
                                        class="nav-link {{ request()->routeIs('mtc.electrical.data.index') ? 'active' : '' }}">
                                        <i class="mdi mdi-file-document"></i>Data Electrical</a>
                                </li>
                            @endcan
                            @can('permission', 'mtc_data_refrigerasi')
                                <li class="nav-item">
                                    <a href="{{ route('mtc.refrigerasi.data.index') }}"
                                        class="nav-link {{ request()->routeIs('mtc.refrigerasi.data.index') ? 'active' : '' }}">
                                        <i class="mdi mdi-file-document"></i>Data Refrigerasi</a>
                                </li>
                            @endcan
                            @can('permission', 'mtc_data_electric_engine')
                                <li class="nav-item">
                                    <a href="{{ route('mtc.electric-engine.data.index') }}"
                                        class="nav-link {{ request()->routeIs('mtc.electric-engine.data.index') ? 'active' : '' }}">
                                        <i class="mdi mdi-file-document"></i>Data Electric Engine</a>
                                </li>
                            @endcan
                            @can('permission', 'mtc_data_diesel_engine')
                                <li class="nav-item">
                                    <a href="{{ route('mtc.diesel-engine.data.index') }}"
                                        class="nav-link {{ request()->routeIs('mtc.diesel-engine.data.index') ? 'active' : '' }}">
                                        <i class="mdi mdi-file-document"></i>Data Diesel Engine</a>
                                </li>
                            @endcan
                            @can('permission', 'mtc_data_sipil')
                                <li class="nav-item">
                                    <a href="{{ route('mtc.sipil.data.index') }}"
                                        class="nav-link {{ request()->routeIs('mtc.sipil.data.index') ? 'active' : '' }}">
                                        <i class="mdi mdi-file-document"></i>Data Sipil</a>
                                </li>
                            @endcan
                            @can('permission', 'mtc_data_battery')
                                <li class="nav-item">
                                    <a href="{{ route('mtc.battery.data.index') }}"
                                        class="nav-link {{ request()->routeIs('mtc.battery.data.index') ? 'active' : '' }}">
                                        <i class="mdi mdi-file-document"></i>Data Battery</a>
                                </li>
                            @endcan
                        </ul>
                    </div>

                    @can('permission', 'mtc_p2h_menu')
                        <a href="#" data-bs-target="#sidebarP2hMtc" data-bs-toggle="collapse" role="button"
                            aria-expanded="{{ request()->is('mtc/p2h/*') ? 'true' : 'false' }}" aria-controls="sidebarP2hMtc"
                            class="nav-link" data-key="t-p2h-mtc">
                            <i class="mdi mdi-car-cog"></i>P2H
                        </a>
                        <div class="collapse menu-dropdown {{ request()->is('mtc/p2h/*') ? 'show' : '' }}"
                            id="sidebarP2hMtc">
                            <ul class="nav nav-sm flex-column">
                                <li class="nav-item">
                                    <a href="{{ route('p2h.form.index') }}"
                                        class="nav-link {{ request()->routeIs('p2h.form.index') ? 'active' : '' }}">
                                        <i class="mdi mdi-file-document"></i>Form P2H</a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('p2h.data.index') }}"
                                        class="nav-link {{ request()->routeIs('p2h.data.index') ? 'active' : '' }}">
                                        <i class="mdi mdi-file-document"></i>Data P2H</a>
                                </li>
                            </ul>
                        </div>
                    @endcan
                    @can('permission', 'mtc_approval')
                        <a href="{{ route('mtc.approval.index') }}"
                            class="nav-link {{ request()->routeIs('mtc.approval.index') ? 'active' : '' }}">
                            <i class="mdi mdi-view-grid"></i>Approval Mtc</a>
                    @endcan
                </li>
            </ul>
        </div>
    </li>
@endcan
