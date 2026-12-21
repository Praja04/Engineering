@extends('layouts.app')

@section('title', 'Roadmap Timeline | Project Engineering')

@section('styles')
    @include('dashboard.utility.project._neu_styles')
    <style>
        .neu-gantt tbody tr.project-row:hover td {
            background-color: var(--neu-table-hover);
        }
        .neu-gantt tbody tr.sub-task-row td {
            background-color: var(--neu-table-sub);
            font-size: 12px;
            padding-top: 7px;
            padding-bottom: 7px;
        }
        .btn-expand-sub {
            width: 26px;
            height: 26px;
            min-height: 26px;
            padding: 0;
            border-radius: 7px;
            font-size: 13px;
            line-height: 1;
        }
        .neu-month-nav {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }
        .neu-month-nav .neu-input,
        .neu-month-nav .neu-select {
            width: 152px;
            padding: 6px 10px;
            font-size: 12.5px;
            font-weight: 600;
        }
        .neu-month-nav .neu-year-select {
            width: 96px;
            text-align: center;
        }
        .neu-legend-swatch {
            width: 10px;
            height: 10px;
            border-radius: 3px;
            display: inline-block;
            box-shadow: 1px 1px 2px var(--neu-dark);
        }
        .neu-gantt thead th.month-col {
            min-width: 54px;
            text-align: center;
            padding: 8px 4px;
        }
        .neu-gantt thead th.quarter-col {
            text-align: center;
            font-size: 11px;
            letter-spacing: 0.04em;
            padding: 7px 6px;
            color: #FFFFFF;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
        }
        .neu-q1 { background-color: #1E3A5F !important; }
        .neu-q2 { background-color: #284B8C !important; }
        .neu-q3 { background-color: #0E7452 !important; }
        .neu-q4 { background-color: #5B21B6 !important; }
    </style>
@endsection

@section('content')
    @php
        $defaultYear = (int) substr($bulan, 0, 4);
        $yearOptions = range(min(2025, $defaultYear - 1), max(2028, $defaultYear + 2));
    @endphp
    <div class="page-content neu-canvas">
        <div class="container-fluid py-2">

            {{-- Header --}}
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 pb-3 mb-4 neu-divider-b">
                <div>
                    <div class="fs-12 neu-muted mb-1">
                        Project Engineering / Roadmap Timeline
                        @if (empty($canViewAllBagian) && !empty($userBagian))
                            &middot; <strong class="neu-accent-text">Bagian {{ $userBagian }}</strong>
                        @elseif (!empty($canViewAllBagian))
                            &middot; <strong class="neu-accent-text">Semua Bagian</strong>
                        @endif
                    </div>
                    <h4 class="fw-bold mb-0 neu-ink">
                        Roadmap Timeline: <span id="roadmapPeriodLabel" class="neu-accent-text">{{ $bulan }}</span>
                    </h4>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <div class="d-flex flex-wrap align-items-center gap-3 fs-12 me-2 neu-ink" id="roadmapLegendItems"></div>
                    <a href="{{ route('utility.project.dashboard') }}" class="neu-btn neu-btn-sm">Dashboard</a>
                    @can('permission', 'project_utility_menu')
                        <a href="{{ route('utility.project.data') }}" class="neu-btn neu-btn-sm">Daftar Project</a>
                        <a href="{{ route('utility.project.form') }}" class="neu-btn neu-btn-sm neu-btn-primary">+ Project Baru</a>
                    @endcan
                </div>
            </div>

            {{-- Unified Filter + Tactile Gantt Matrix Panel --}}
            <div class="neu-panel overflow-hidden">
                <div class="p-3 neu-divider-b d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        {{-- Mode Switcher: Bulanan vs Tahunan --}}
                        <div class="neu-trough" role="tablist" aria-label="Mode tampilan roadmap">
                            <button type="button" class="neu-trough-btn active" data-mode="month" role="tab" aria-selected="true">
                                Bulanan (W1-W5)
                            </button>
                            <button type="button" class="neu-trough-btn" data-mode="year" role="tab" aria-selected="false">
                                Tahunan (Q1-Q4)
                            </button>
                        </div>

                        {{-- Month Navigator --}}
                        <div class="neu-month-nav" id="monthNavWrap">
                            <button class="neu-btn neu-btn-sm" type="button" id="btnPrevMonth" title="Bulan Sebelumnya" aria-label="Bulan sebelumnya">&lsaquo;</button>
                            <input type="month" id="roadmapMonth" class="neu-input" value="{{ $bulan }}" aria-label="Pilih bulan roadmap">
                            <button class="neu-btn neu-btn-sm" type="button" id="btnNextMonth" title="Bulan Berikutnya" aria-label="Bulan berikutnya">&rsaquo;</button>
                        </div>

                        {{-- Year Navigator (shown in Tahunan mode) --}}
                        <div class="neu-month-nav d-none" id="yearNavWrap">
                            <button class="neu-btn neu-btn-sm" type="button" id="btnPrevYear" title="Tahun Sebelumnya" aria-label="Tahun sebelumnya">&lsaquo;</button>
                            <select id="roadmapYear" class="neu-select neu-year-select" aria-label="Pilih tahun roadmap">
                                @foreach ($yearOptions as $yr)
                                    <option value="{{ $yr }}" {{ $yr === $defaultYear ? 'selected' : '' }}>{{ $yr }}</option>
                                @endforeach
                            </select>
                            <button class="neu-btn neu-btn-sm" type="button" id="btnNextYear" title="Tahun Berikutnya" aria-label="Tahun berikutnya">&rsaquo;</button>
                        </div>

                        <input type="text" id="filterSearch" class="neu-input neu-input-sm" style="width: 185px;"
                            placeholder="Cari nama atau kode..." aria-label="Cari project">
                        @if (!empty($canViewAllBagian))
                            <select id="filterBagian" class="neu-select neu-select-sm" style="width: auto;" aria-label="Filter bagian">
                                <option value="all">Bagian: Semua</option>
                                @foreach ($bagianOptions ?? \App\Models\Utility\EngUtilityProject::BAGIAN_OPTIONS as $bKey => $bLabel)
                                    <option value="{{ $bKey }}">{{ $bLabel }}</option>
                                @endforeach
                            </select>
                        @endif
                        <select id="filterArea" class="neu-select neu-select-sm" style="width: auto;" aria-label="Filter area">
                            <option value="all">Area: Semua</option>
                            @foreach ($areasList as $ar)
                                <option value="{{ $ar }}">{{ $ar }}</option>
                            @endforeach
                        </select>
                        <select id="filterFase" class="neu-select neu-select-sm" style="width: auto;" aria-label="Filter fase">
                            <option value="all">Fase: Semua</option>
                            @foreach ($faseOptions as $fKey => $fLabel)
                                <option value="{{ $fKey }}">{{ $fKey }}</option>
                            @endforeach
                        </select>
                        <select id="filterStatus" class="neu-select neu-select-sm" style="width: auto;" aria-label="Filter status">
                            <option value="all">Status: Semua</option>
                            <option value="On Progress">On Progress</option>
                            <option value="Terlambat">Terlambat</option>
                            <option value="Selesai">Selesai</option>
                        </select>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" id="chkOnlyScheduled">
                            <label class="form-check-label fs-12 neu-muted" for="chkOnlyScheduled" id="lblOnlyScheduled">Aktif di bulan ini</label>
                        </div>
                        <button type="button" id="btnResetRoadmap" class="neu-btn neu-btn-sm" title="Reset Filter">Reset</button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="neu-gantt" id="roadmapTable">
                        <thead id="roadmapHead"></thead>
                        <tbody id="roadmapBody">
                            <tr>
                                <td colspan="18" class="text-center py-5 neu-muted">
                                    <div class="spinner-border spinner-border-sm neu-accent-text me-2" role="status"></div>
                                    Memuat Roadmap Timeline...
                                </td>
                            </tr>
                        </tbody>
                        <tfoot id="roadmapFoot"></tfoot>
                    </table>
                </div>
            </div>

        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            let currentMode = 'month';

            function esc(str) {
                if (str === null || str === undefined) return '';
                return $('<div>').text(String(str)).html();
            }

            function renderMergedSlotCells(slots, startSlot, endSlot, color, labelText, isFallback) {
                if (!startSlot || !endSlot) {
                    return slots.map(() => '<td class="week-cell"></td>').join('');
                }
                let html = '';
                const span = (endSlot - startSlot) + 1;
                for (let s = 1; s <= slots.length; s++) {
                    if (s < startSlot || s > endSlot) {
                        html += '<td class="week-cell"></td>';
                    } else if (s === startSlot) {
                        html += `
                            <td colspan="${span}" class="week-cell">
                                <div class="neu-gantt-bar ${isFallback ? 'is-fallback' : ''}" style="background-color:${esc(color)};" title="${esc(labelText)}">
                                    ${esc(labelText)}
                                </div>
                            </td>
                        `;
                        s = endSlot;
                    }
                }
                return html;
            }

            function renderRoadmap(res) {
                const mode = res.mode || currentMode;
                const slots = res.slots || res.weeks || [];
                const rows = res.rows || [];
                const footer = res.footer || {};
                const tahun = res.tahun || $('#roadmapYear').val();

                $('#roadmapPeriodLabel').text(res.period_label || res.bulan_label || res.bulan);

                if (res.legend && res.legend.length > 0) {
                    $('#roadmapLegendItems').html(res.legend.map(l =>
                        `<span class="d-inline-flex align-items-center gap-1 fw-semibold">
                            <span class="neu-legend-swatch" style="background:${esc(l.color)};"></span>
                            ${esc(l.area)}
                        </span>`
                    ).join(''));
                } else {
                    $('#roadmapLegendItems').empty();
                }

                if (mode === 'year') {
                    const thMonths = slots.map(m =>
                        `<th class="month-col">${esc(m.label)}</th>`
                    ).join('');

                    $('#roadmapHead').html(`
                        <tr>
                            <th rowspan="2" style="width:40px;" class="text-center">#</th>
                            <th rowspan="2" style="min-width:230px;">Project</th>
                            <th rowspan="2" style="width:96px;">Area</th>
                            <th rowspan="2" class="text-center" style="width:60px;">Fase</th>
                            <th rowspan="2" class="text-center" style="width:62px;">Prog.</th>
                            <th colspan="3" class="quarter-col neu-q1">Q1 ${esc(tahun)}</th>
                            <th colspan="3" class="quarter-col neu-q2">Q2 ${esc(tahun)}</th>
                            <th colspan="3" class="quarter-col neu-q3">Q3 ${esc(tahun)}</th>
                            <th colspan="3" class="quarter-col neu-q4">Q4 ${esc(tahun)}</th>
                            <th rowspan="2" style="min-width:175px;">Target Output</th>
                        </tr>
                        <tr>
                            ${thMonths}
                        </tr>
                    `);
                } else {
                    const thWeeks = slots.map(w =>
                        `<th class="week-col"><div>${esc(w.label)}</div><div class="fw-normal neu-muted" style="font-size:10px;">${esc(w.sub || w.date_range || '')}</div></th>`
                    ).join('');

                    $('#roadmapHead').html(`
                        <tr>
                            <th style="width:40px;" class="text-center">#</th>
                            <th style="min-width:230px;">Project</th>
                            <th style="width:96px;">Area</th>
                            <th class="text-center" style="width:60px;">Fase</th>
                            <th class="text-center" style="width:62px;">Prog.</th>
                            ${thWeeks}
                            <th style="min-width:185px;">Target Output</th>
                        </tr>
                    `);
                }

                const $tbody = $('#roadmapBody').empty();
                const totalCols = 6 + slots.length;

                if (rows.length === 0) {
                    $tbody.html(`
                        <tr>
                            <td colspan="${totalCols}" class="text-center py-5 neu-muted">
                                <div class="fw-semibold neu-ink mb-1">Tidak ada data project untuk ${esc(res.period_label || res.bulan)}</div>
                                <div class="fs-12">Ubah periode atau reset filter untuk melihat jadwal project lain.</div>
                            </td>
                        </tr>
                    `);
                } else {
                    rows.forEach(prj => {
                        const hasSub = prj.sub_schedules && prj.sub_schedules.length > 0;
                        const expandBtn = hasSub
                            ? `<button type="button" class="neu-btn btn-expand-sub" data-project-id="${prj.id}" title="Lihat ${prj.sub_schedules.length} task Fase 3" aria-label="Tampilkan detail task Fase 3 untuk ${esc(prj.nama_project)}" aria-expanded="false">+</button>`
                            : '<span class="neu-muted">&middot;</span>';

                        const isFallback = prj.schedule_source === 'project_timeline';
                        const barText = hasSub ? `${prj.progress}% (${prj.sub_schedules.length} task F3)` : `${prj.progress}%`;
                        const startS = prj.start_slot || prj.start_week_num;
                        const endS = prj.end_slot || prj.end_week_num;
                        const slotCells = renderMergedSlotCells(slots, startS, endS, prj.color, barText, isFallback);

                        $tbody.append(`
                            <tr class="project-row" data-project-id="${prj.id}">
                                <td class="text-center">${expandBtn}</td>
                                <td>
                                    <div class="d-flex align-items-center gap-2 fs-11 neu-muted">
                                        <span class="fw-bold neu-accent-text">${esc(prj.bagian || 'EUT')}</span>
                                        <span>&middot;</span>
                                        <span class="neu-code">${esc(prj.nomor_project)}</span>
                                        <span>&middot;</span>
                                        <span class="neu-tabular">${prj.flow_done}/${prj.flow_applicable} flow</span>
                                    </div>
                                    <a href="${prj.tracking_url}" class="fw-semibold neu-ink text-decoration-none d-block">${esc(prj.nama_project)}</a>
                                </td>
                                <td class="fw-semibold neu-ink">${esc(prj.area)}</td>
                                <td class="text-center neu-muted neu-tabular">${esc(prj.fase.replace('Fase ', 'F'))}</td>
                                <td class="text-center fw-bold neu-tabular neu-ink">${prj.progress}%</td>
                                ${slotCells}
                                <td class="fs-12 neu-muted">
                                    <div class="d-flex justify-content-between align-items-center gap-2">
                                        <span class="text-truncate" style="max-width:145px;" title="${esc(prj.target_result)}">${esc(prj.target_result || '-')}</span>
                                        <a href="${prj.tracking_url}#schedule" class="neu-btn neu-btn-sm text-nowrap" title="Atur Schedule Fase 3">Atur</a>
                                    </div>
                                </td>
                            </tr>
                        `);

                        if (hasSub) {
                            prj.sub_schedules.forEach((sc, idx) => {
                                const subStart = sc.start_slot || sc.start_week;
                                const subEnd = sc.end_slot || sc.end_week;
                                const subCells = renderMergedSlotCells(slots, subStart, subEnd, sc.warna, `${sc.progress}%`, false);
                                $tbody.append(`
                                    <tr class="sub-task-row d-none" data-parent-id="${prj.id}">
                                        <td class="text-center neu-muted">&#8627;</td>
                                        <td>
                                            <span class="fw-semibold neu-ink">${idx + 1}. ${esc(sc.nama_pekerjaan)}</span>
                                            ${sc.pic ? `<span class="neu-muted fs-11 ms-1">(${esc(sc.pic)})</span>` : ''}
                                        </td>
                                        <td class="neu-muted fs-11">Task F3</td>
                                        <td class="text-center neu-muted fs-11 neu-tabular">${esc(sc.range_label || ('W' + sc.start_week + '-W' + sc.end_week))}</td>
                                        <td class="text-center neu-tabular neu-ink">${sc.progress}%</td>
                                        ${subCells}
                                        <td class="fs-11 neu-muted">${esc(sc.target_output || '-')}</td>
                                    </tr>
                                `);
                            });
                        }
                    });
                }

                const activeMap = footer.active_per_slot || footer.active_per_week || {};
                const footSlots = slots.map(sl => {
                    const cnt = activeMap[sl.key] || 0;
                    return `<td class="text-center neu-tabular ${cnt === 0 ? 'neu-muted fw-normal' : 'neu-ink'}">${cnt}</td>`;
                }).join('');

                const footTitle = mode === 'year'
                    ? 'Project Aktif Berjalan / Bulan'
                    : 'Project Aktif Berjalan / Minggu';

                $('#roadmapFoot').html(`
                    <tr>
                        <td colspan="4" class="text-end neu-muted fs-11 text-uppercase">${footTitle}</td>
                        <td class="text-center neu-tabular neu-ink">${footer.avg_progress || 0}%</td>
                        ${footSlots}
                        <td class="fs-11 fw-normal neu-muted">Total ${footer.total_projects || 0} project (${footer.scheduled_projects || 0} aktif)</td>
                    </tr>
                `);
            }

            let searchTimer = null;
            function loadRoadmap() {
                $('#roadmapBody').html(`
                    <tr>
                        <td colspan="18" class="text-center py-5 neu-muted">
                            <div class="spinner-border spinner-border-sm neu-accent-text me-2" role="status"></div>
                            Memuat Roadmap Timeline...
                        </td>
                    </tr>
                `);

                $.ajax({
                    url: '{{ route('utility.project.roadmap.data') }}',
                    type: 'GET',
                    dataType: 'json',
                    data: {
                        mode: currentMode,
                        bulan: $('#roadmapMonth').val(),
                        tahun: $('#roadmapYear').val(),
                        bagian: $('#filterBagian').length ? $('#filterBagian').val() : 'all',
                        area: $('#filterArea').val(),
                        fase: $('#filterFase').val(),
                        status: $('#filterStatus').val(),
                        search: $('#filterSearch').val(),
                        only_scheduled: $('#chkOnlyScheduled').is(':checked') ? 1 : 0
                    },
                    success: function(res) {
                        if (res.success) {
                            renderRoadmap(res);
                        } else {
                            $('#roadmapBody').html(`
                                <tr>
                                    <td colspan="18" class="text-center py-5 neu-danger-text">
                                        <div class="fw-semibold mb-2">Gagal memproses data roadmap.</div>
                                        <button type="button" class="neu-btn neu-btn-sm btn-retry-roadmap">Coba Lagi</button>
                                    </td>
                                </tr>
                            `);
                        }
                    },
                    error: function() {
                        $('#roadmapBody').html(`
                            <tr>
                                <td colspan="18" class="text-center py-5 neu-danger-text">
                                    <div class="fw-semibold mb-1">Koneksi ke server terputus saat memuat roadmap.</div>
                                    <div class="fs-12 neu-muted mb-2">Periksa koneksi jaringan lalu muat ulang data.</div>
                                    <button type="button" class="neu-btn neu-btn-sm btn-retry-roadmap">Coba Lagi</button>
                                </td>
                            </tr>
                        `);
                    }
                });
            }

            function shiftMonth(ym, delta) {
                const p = (ym || '').split('-');
                const d = new Date(parseInt(p[0]) || new Date().getFullYear(), (parseInt(p[1]) || 1) - 1 + delta, 1);
                return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');
            }

            // Switch Mode: Bulanan vs Tahunan
            $('.neu-trough-btn[data-mode]').on('click', function() {
                const newMode = $(this).data('mode');
                if (newMode === currentMode) return;
                currentMode = newMode;

                $('.neu-trough-btn[data-mode]').removeClass('active').attr('aria-selected', 'false');
                $(this).addClass('active').attr('aria-selected', 'true');

                if (currentMode === 'year') {
                    $('#monthNavWrap').addClass('d-none');
                    $('#yearNavWrap').removeClass('d-none');
                    $('#lblOnlyScheduled').text('Aktif di tahun ini');
                } else {
                    $('#yearNavWrap').addClass('d-none');
                    $('#monthNavWrap').removeClass('d-none');
                    $('#lblOnlyScheduled').text('Aktif di bulan ini');
                }
                loadRoadmap();
            });

            $('#roadmapMonth, #roadmapYear, #filterBagian, #filterArea, #filterFase, #filterStatus, #chkOnlyScheduled').on('change', loadRoadmap);
            $('#filterSearch').on('input', function() { clearTimeout(searchTimer); searchTimer = setTimeout(loadRoadmap, 300); });
            $('#btnPrevMonth').on('click', () => $('#roadmapMonth').val(shiftMonth($('#roadmapMonth').val(), -1)).trigger('change'));
            $('#btnNextMonth').on('click', () => $('#roadmapMonth').val(shiftMonth($('#roadmapMonth').val(), 1)).trigger('change'));
            $('#btnPrevYear').on('click', () => {
                const yr = (parseInt($('#roadmapYear').val()) || new Date().getFullYear()) - 1;
                if ($('#roadmapYear option[value="' + yr + '"]').length === 0) {
                    $('#roadmapYear').prepend(`<option value="${yr}">${yr}</option>`);
                }
                $('#roadmapYear').val(String(yr)).trigger('change');
            });
            $('#btnNextYear').on('click', () => {
                const yr = (parseInt($('#roadmapYear').val()) || new Date().getFullYear()) + 1;
                if ($('#roadmapYear option[value="' + yr + '"]').length === 0) {
                    $('#roadmapYear').append(`<option value="${yr}">${yr}</option>`);
                }
                $('#roadmapYear').val(String(yr)).trigger('change');
            });
            $('#btnResetRoadmap').on('click', () => {
                $('#filterSearch').val('');
                $('#filterBagian, #filterArea, #filterFase, #filterStatus').val('all');
                $('#chkOnlyScheduled').prop('checked', false);
                loadRoadmap();
            });
            $(document).on('click', '.btn-retry-roadmap', loadRoadmap);
            $(document).on('click', '.btn-expand-sub', function() {
                const pid = $(this).data('project-id');
                const $subs = $(`tr.sub-task-row[data-parent-id="${pid}"]`);
                const hidden = $subs.first().hasClass('d-none');
                $subs.toggleClass('d-none', !hidden);
                $(this).text(hidden ? '-' : '+').attr('aria-expanded', hidden ? 'true' : 'false');
            });

            loadRoadmap();
        });
    </script>
@endsection
