@extends('layouts.app')

@section('title', 'Tracking 5 Fase: ' . $project->nama_project)

@section('styles')
    @include('dashboard.utility.project._neu_styles')
    <style>
        .neu-rail-btn {
            width: 100%;
            text-align: left;
            border: 1px solid transparent;
            background: transparent;
            border-radius: 12px;
            padding: 11px 13px;
            color: var(--neu-ink);
            transition: box-shadow 0.14s ease, color 0.14s ease;
        }
        .neu-rail-btn:hover {
            box-shadow: var(--neu-shadow-raised-sm);
        }
        .neu-rail-btn.active {
            box-shadow: var(--neu-shadow-inset-sm);
            border-color: rgba(40, 75, 140, 0.28);
        }
        .neu-flow-row {
            padding: 13px 18px;
            border-bottom: 1px solid var(--neu-divider);
        }
        .neu-flow-row:last-child { border-bottom: none; }
        .neu-flow-row.is-na { opacity: 0.65; }
        .neu-doc-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            font-size: 12px;
            border-radius: 8px;
            background: var(--neu-surface);
            box-shadow: var(--neu-shadow-raised-sm);
            color: var(--neu-ink);
        }
    </style>
@endsection

@section('content')
    <div class="page-content neu-canvas">
        <div class="container-fluid py-2">

            {{-- ── Header Project (Tactile Soft UI) ── --}}
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 pb-3 mb-4 neu-divider-b">
                <div>
                    <nav aria-label="Breadcrumb" class="d-flex flex-wrap align-items-center gap-2 fs-12 neu-muted mb-1">
                        <a href="{{ route('utility.project.data') }}" class="neu-muted text-decoration-none">Project Engineering</a>
                        <span aria-hidden="true">/</span>
                        <span class="fw-bold neu-accent-text">{{ $project->bagian ?: 'EUT' }}</span>
                        <span aria-hidden="true">&middot;</span>
                        <span class="neu-code fw-semibold neu-ink">{{ $project->nomor_project }}</span>
                        <span aria-hidden="true">&middot;</span>
                        <span>{{ $project->area }}</span>
                        <span aria-hidden="true">&middot;</span>
                        <span>{{ $project->kategori }}</span>
                        <span aria-hidden="true">&middot;</span>
                        <span id="hdrStatusWrap" class="d-inline-flex align-items-center gap-1 fw-semibold neu-ink">
                            <span class="neu-dot {{ $project->effective_status === 'Selesai' ? 'neu-dot-done' : ($project->effective_status === 'Terlambat' ? 'neu-dot-late' : 'neu-dot-active') }}"></span>
                            <span id="hdrStatusText">{{ $project->effective_status }}</span>
                        </span>
                    </nav>
                    <h1 class="h4 fw-bold mb-1 neu-ink">{{ $project->nama_project }}</h1>
                    @if ($project->target_result)
                        <p class="neu-muted fs-13 mb-0">{{ $project->target_result }}</p>
                    @endif
                </div>

                <div class="d-flex flex-wrap align-items-center gap-3">
                    {{-- Focal Point: Overall Progress Console Gauge --}}
                    <div class="neu-panel px-4 py-2 d-flex align-items-center gap-3">
                        <div>
                            <div class="fs-11 neu-muted fw-semibold">Progress Keseluruhan</div>
                            <div class="fs-12 neu-muted neu-tabular" id="overallRatioText">
                                {{ $flowPayload['overall']['done_count'] }} dari {{ $flowPayload['overall']['applicable_count'] }} item
                            </div>
                        </div>
                        <div class="fs-24 fw-bold neu-tabular neu-accent-text" id="overallPctText">
                            {{ $flowPayload['overall']['percentage'] }}%
                        </div>
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('utility.project.roadmap') }}" class="neu-btn neu-btn-sm">Roadmap</a>
                        <a href="{{ route('utility.project.dashboard') }}" class="neu-btn neu-btn-sm">Dashboard</a>
                        @if ($canEdit)
                            <a href="{{ route('utility.project.edit', $project->id) }}" class="neu-btn neu-btn-sm">Edit Info</a>
                        @endif
                    </div>
                </div>
            </div>

            {{-- ── Recessed Workspace Switcher ── --}}
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <div class="neu-trough" role="tablist" aria-label="Mode tampilan project">
                    <button type="button" role="tab" aria-selected="true" class="neu-trough-btn active" id="btnModeChecklist" data-mode="checklist">
                        Checklist 5 Fase
                    </button>
                    <button type="button" role="tab" aria-selected="false" class="neu-trough-btn" id="btnModeSchedule" data-mode="schedule">
                        Schedule Fase 3 (W1-W5)
                        <span class="ms-1 neu-tabular" id="tabScheduleCount">({{ $flowPayload['schedule_count'] ?? 0 }})</span>
                    </button>
                </div>

                <div class="fs-12 neu-muted">
                    Fase Aktif: <strong class="neu-ink" id="hdrActiveFase">{{ $flowPayload['active_fase'] }}</strong>
                    <span id="overallNaText" class="ms-2 {{ $flowPayload['overall']['na_count'] > 0 ? '' : 'd-none' }}">
                        &middot; {{ $flowPayload['overall']['na_count'] }} item N/A
                    </span>
                </div>
            </div>

            {{-- ================================================================= --}}
            {{-- VIEW 1: SPLIT-PANE CHECKLIST 5 FASE (SOFT UI)                     --}}
            {{-- ================================================================= --}}
            <div id="viewChecklist" class="row g-4 align-items-start">
                {{-- Left Rail: 5 Phases --}}
                <div class="col-lg-3 col-md-4">
                    <div class="neu-panel p-2 d-flex flex-column gap-1" id="phaseRailContainer" role="tablist" aria-label="Daftar 5 Fase">
                        {{-- Rendered by JS --}}
                    </div>
                </div>

                {{-- Right Panel: Active Phase Checklist --}}
                <div class="col-lg-9 col-md-8">
                    <div class="neu-panel overflow-hidden">
                        <div class="px-4 py-3 neu-divider-b d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <h2 class="h6 fw-bold mb-1 neu-ink" id="activePhaseTitle">Fase 1: Konsep &amp; Persetujuan</h2>
                                <div class="fs-12 neu-muted">
                                    Pilih item lalu klik <strong>Isi &amp; Submit</strong> untuk melengkapi detail, nomor dokumen, atau dokumen pendukung.
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <span class="neu-well px-3 py-1 fs-12 fw-bold neu-tabular neu-ink" id="activePhaseBadge">
                                    0% (0/6)
                                </span>
                                <button type="button" id="btnJumpSchedule" class="neu-btn neu-btn-sm neu-btn-primary d-none">
                                    Atur Timeline W1-W5
                                </button>
                            </div>
                        </div>

                        <div id="flowRowsContainer">
                            <div class="text-center py-4 neu-muted fs-13">Memuat daftar checklist 5 fase...</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ================================================================= --}}
            {{-- VIEW 2: SCHEDULE FASE 3 (WEEKLY GANTT 1 BULAN)                    --}}
            {{-- ================================================================= --}}
            <div id="viewSchedule" class="d-none">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
                    <div>
                        <h2 class="h5 fw-bold mb-0 neu-ink">Timeline Mingguan Fase 3</h2>
                        <div class="fs-12 neu-muted">Jadwal eksekusi pekerjaan per minggu (W1-W5) dalam satu bulan.</div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <div class="d-inline-flex align-items-center gap-1">
                            <button class="neu-btn neu-btn-sm" type="button" id="btnPrevMonth" aria-label="Bulan sebelumnya">&lsaquo;</button>
                            <input type="month" id="scheduleMonthPicker" class="neu-input neu-input-sm fw-semibold" style="width: 155px;" aria-label="Pilih bulan jadwal" value="{{ $defaultBulan }}">
                            <button class="neu-btn neu-btn-sm" type="button" id="btnNextMonth" aria-label="Bulan berikutnya">&rsaquo;</button>
                        </div>
                        <a href="{{ route('utility.project.roadmap') }}?bulan={{ $defaultBulan }}"
                            id="btnOpenGlobalRoadmap" class="neu-btn neu-btn-sm">
                            Roadmap Semua Project
                        </a>
                        @if ($canEdit)
                            <button type="button" class="neu-btn neu-btn-sm neu-btn-primary" id="btnAddSchedule">
                                + Tambah Jadwal
                            </button>
                        @endif
                    </div>
                </div>

                <div id="availableMonthsBar" class="d-flex flex-wrap align-items-center gap-2 mb-3 d-none">
                    <span class="fs-12 neu-muted">Bulan terjadwal:</span>
                    <div id="availableMonthsPills" class="d-flex flex-wrap gap-1"></div>
                </div>

                <div class="neu-panel overflow-hidden">
                    <div class="table-responsive">
                        <table class="neu-gantt" id="fase3GanttTable">
                            <thead id="fase3GanttHead"></thead>
                            <tbody id="fase3GanttBody">
                                <tr>
                                    <td colspan="11" class="text-center py-5 neu-muted">Memuat jadwal Fase 3...</td>
                                </tr>
                            </tbody>
                            <tfoot id="fase3GanttFoot"></tfoot>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>

    {{-- ── Modal Tambah / Edit Schedule Mingguan Fase 3 ── --}}
    <div class="modal fade" id="modalSchedule" tabindex="-1" aria-labelledby="modalScheduleTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow" style="border-radius: 16px;">
                <div class="modal-header border-bottom py-3">
                    <h5 class="modal-title fw-bold fs-15" id="modalScheduleTitle">Tambah Jadwal Pekerjaan Fase 3</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup dialog"></button>
                </div>
                <form id="formSchedule">
                    @csrf
                    <input type="hidden" id="sched_id">
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label for="sched_nama" class="form-label fs-12 fw-semibold">Nama Pekerjaan / Tahapan <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm" id="sched_nama" name="nama_pekerjaan"
                                    placeholder="Nama tahapan pekerjaan Fase 3" required>
                            </div>
                            <div class="col-md-4">
                                <label for="sched_pic" class="form-label fs-12 fw-semibold">PIC / Pelaksana</label>
                                <input type="text" class="form-control form-control-sm" id="sched_pic" name="pic" placeholder="Nama tim atau vendor">
                            </div>
                            <div class="col-md-12">
                                <label for="sched_deskripsi" class="form-label fs-12 fw-semibold">Deskripsi</label>
                                <textarea class="form-control form-control-sm" id="sched_deskripsi" name="deskripsi" rows="2"
                                    placeholder="Detail lingkup pekerjaan"></textarea>
                            </div>
                            <div class="col-md-4">
                                <label for="sched_bulan" class="form-label fs-12 fw-semibold">Bulan <span class="text-danger">*</span></label>
                                <input type="month" class="form-control form-control-sm" id="sched_bulan" name="bulan" value="{{ $defaultBulan }}" required>
                            </div>
                            <div class="col-md-4">
                                <label for="sched_start_week" class="form-label fs-12 fw-semibold">Minggu Mulai <span class="text-danger">*</span></label>
                                <select class="form-select form-select-sm" id="sched_start_week" name="start_week" required>
                                    <option value="1">W1 (Tgl 1-7)</option>
                                    <option value="2">W2 (Tgl 8-14)</option>
                                    <option value="3">W3 (Tgl 15-21)</option>
                                    <option value="4">W4 (Tgl 22-28)</option>
                                    <option value="5">W5 (Tgl 29-akhir)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="sched_end_week" class="form-label fs-12 fw-semibold">Minggu Selesai <span class="text-danger">*</span></label>
                                <select class="form-select form-select-sm" id="sched_end_week" name="end_week" required>
                                    <option value="1">W1 (Tgl 1-7)</option>
                                    <option value="2">W2 (Tgl 8-14)</option>
                                    <option value="3">W3 (Tgl 15-21)</option>
                                    <option value="4">W4 (Tgl 22-28)</option>
                                    <option value="5">W5 (Tgl 29-akhir)</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="sched_status" class="form-label fs-12 fw-semibold">Status</label>
                                <select class="form-select form-select-sm" id="sched_status" name="status">
                                    <option value="Not Started">Not Started</option>
                                    <option value="On Progress">On Progress</option>
                                    <option value="Done">Done</option>
                                    <option value="Delayed">Delayed</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="sched_progress" class="form-label fs-12 fw-semibold">Progress (%)</label>
                                <input type="number" class="form-control form-control-sm" id="sched_progress" name="progress" min="0" max="100" value="0">
                            </div>
                            <div class="col-md-4">
                                <label for="sched_warna" class="form-label fs-12 fw-semibold">Warna Bar</label>
                                <select class="form-select form-select-sm" id="sched_warna" name="warna">
                                    <option value="#284B8C">Royal Navy (Utama)</option>
                                    <option value="#047857">Emerald (Selesai)</option>
                                    <option value="#92400E">Amber (Rencana)</option>
                                    <option value="#0F766E">Teal (WWTP)</option>
                                    <option value="#6D28D9">Indigo (Trial)</option>
                                    <option value="#B91C1C">Crimson (Delayed)</option>
                                </select>
                            </div>
                            <div class="col-md-12">
                                <label for="sched_output" class="form-label fs-12 fw-semibold">Target Output</label>
                                <input type="text" class="form-control form-control-sm" id="sched_output" name="target_output"
                                    placeholder="Hasil terukur yang diharapkan">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top py-2">
                        <button type="button" class="btn btn-sm btn-light border" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary fw-semibold" id="btnSubmitSchedule">Simpan Jadwal</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            const projectId = {{ $project->id }};
            const canEdit = @json($canEdit);
            let flowPayload = @json($flowPayload);
            let activeFase = flowPayload.active_fase || 'Fase 1';
            let expandedFlowId = null;
            let scheduleData = null;

            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'),
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            function esc(str) {
                if (str === null || str === undefined) return '';
                return $('<div>').text(String(str)).html();
            }

            function switchWorkspace(mode) {
                $('.neu-trough-btn').removeClass('active').attr('aria-selected', 'false');
                $(`.neu-trough-btn[data-mode="${mode}"]`).addClass('active').attr('aria-selected', 'true');
                if (mode === 'schedule') {
                    $('#viewChecklist').addClass('d-none');
                    $('#viewSchedule').removeClass('d-none');
                    loadSchedules($('#scheduleMonthPicker').val());
                } else {
                    $('#viewSchedule').addClass('d-none');
                    $('#viewChecklist').removeClass('d-none');
                }
            }

            $('.neu-trough-btn').on('click', function() { switchWorkspace($(this).data('mode')); });
            $(document).on('click', '#btnJumpSchedule, .btn-jump-schedule', function(e) {
                e.stopPropagation();
                switchWorkspace('schedule');
            });

            function buildReqSummary(item) {
                const reqs = [];
                if (item.req_detail) reqs.push('Detail');
                if (item.req_doc_num) reqs.push(item.doc_num_label || 'No. Dokumen');
                if (item.req_file) reqs.push('Dokumen');
                if (item.is_schedule) reqs.push('Timeline W1-W5');
                return reqs.length > 0 ? `<span class="fs-11 neu-muted">Syarat: ${reqs.join(' · ')}</span>` : '';
            }

            function renderChecklist(payload, projectMeta) {
                flowPayload = payload;
                const ov = payload.overall;

                $('#overallPctText').text(ov.percentage + '%');
                $('#overallRatioText').text(`${ov.done_count} dari ${ov.applicable_count} item`);
                $('#hdrActiveFase').text(payload.active_fase);
                $('#tabScheduleCount').text(`(${payload.schedule_count ?? 0})`);

                if (ov.na_count > 0) {
                    $('#overallNaText').removeClass('d-none').html(`&middot; ${ov.na_count} item N/A`);
                } else {
                    $('#overallNaText').addClass('d-none');
                }

                if (projectMeta) {
                    $('#hdrStatusText').text(projectMeta.status);
                    const dotCls = projectMeta.status === 'Selesai' ? 'neu-dot-done' : (projectMeta.status === 'Terlambat' ? 'neu-dot-late' : 'neu-dot-active');
                    $('#hdrStatusWrap .neu-dot').attr('class', 'neu-dot ' + dotCls);
                }

                // 1. Left Phase Rail
                const $rail = $('#phaseRailContainer').empty();
                (payload.phases || []).forEach(function(phase) {
                    const isActive = phase.fase === activeFase;
                    const fillCls = phase.percentage >= 100 ? 'is-done' : '';
                    const subtitle = phase.label.replace(phase.fase + ': ', '');
                    $rail.append(`
                        <button type="button" role="tab" aria-selected="${isActive ? 'true' : 'false'}"
                            class="neu-rail-btn ${isActive ? 'active' : ''}" data-select-fase="${esc(phase.fase)}">
                            <div class="d-flex justify-content-between align-items-center fs-12">
                                <span class="fw-bold ${isActive ? 'neu-accent-text' : 'neu-ink'}">${esc(phase.fase)}</span>
                                <span class="fw-bold neu-tabular ${phase.percentage >= 100 ? 'neu-success-text' : 'neu-ink'}">${phase.percentage}%</span>
                            </div>
                            <div class="fs-11 neu-muted text-truncate mt-1">${esc(subtitle)}</div>
                            <div class="neu-track neu-track-sm mt-2">
                                <div class="neu-track-fill ${fillCls}" style="width:${phase.percentage}%;"></div>
                            </div>
                        </button>
                    `);
                });

                // 2. Right Panel
                const curPhase = (payload.phases || []).find(p => p.fase === activeFase) || (payload.phases || [])[0];
                if (!curPhase) return;

                $('#activePhaseTitle').text(curPhase.label);
                $('#activePhaseBadge').text(`${curPhase.percentage}% (${curPhase.done_count}/${curPhase.applicable_count})`);
                $('#btnJumpSchedule').toggleClass('d-none', curPhase.fase !== 'Fase 3');

                const $rows = $('#flowRowsContainer').empty();
                (curPhase.items || []).forEach(function(item) {
                    const isDone = item.status === 'done';
                    const isNa = item.status === 'na';
                    const isOpen = expandedFlowId === item.id;

                    const dotHtml = isDone
                        ? '<span class="neu-dot neu-dot-done" aria-hidden="true"></span>'
                        : (isNa ? '<span class="neu-dot neu-dot-muted" aria-hidden="true"></span>' : '<span class="neu-dot neu-dot-open" aria-hidden="true"></span>');

                    const summaryParts = [];
                    if (item.nilai_dokumen) summaryParts.push(`<span class="neu-code neu-ink fw-semibold">${esc(item.nilai_dokumen)}</span>`);
                    if (item.catatan) summaryParts.push(`<span class="text-truncate d-inline-block align-bottom" style="max-width:340px;">${esc(item.catatan)}</span>`);
                    if (item.documents && item.documents.length > 0) summaryParts.push(`<span class="neu-accent-text fw-semibold">${item.documents.length} dokumen</span>`);
                    if (isDone && item.completed_at) summaryParts.push(`<span>Selesai ${esc(item.completed_at)}${item.completed_by ? ' (' + esc(item.completed_by) + ')' : ''}</span>`);

                    const docsListHtml = (item.documents && item.documents.length > 0)
                        ? item.documents.map(doc => `
                            <span class="neu-doc-chip">
                                <a href="${doc.preview_url}" target="_blank" class="neu-ink text-decoration-none fw-semibold" title="Buka file (${esc(doc.ukuran_label)})">${esc(doc.nama_file)}</a>
                                <span class="neu-muted fs-11">(${esc(doc.ukuran_label)})</span>
                                <a href="${doc.download_url}" class="neu-accent-text text-decoration-none" aria-label="Download ${esc(doc.nama_file)}"><i class="ri-download-2-line" aria-hidden="true"></i></a>
                                ${canEdit ? `<button type="button" class="btn btn-link p-0 neu-danger-text text-decoration-none btn-delete-doc" data-doc-id="${doc.id}" data-doc-name="${esc(doc.nama_file)}" aria-label="Hapus ${esc(doc.nama_file)}">&times;</button>` : ''}
                            </span>
                        `).join('')
                        : '<span class="fs-12 neu-muted fst-italic">Belum ada dokumen terlampir.</span>';

                    let drawerHtml = '';
                    if (isOpen) {
                        if (canEdit) {
                            drawerHtml = `
                                <div class="neu-well mt-3 p-3" data-drawer-flow="${item.id}">
                                    <div role="alert" class="alert alert-danger py-2 px-3 fs-12 mb-3 d-none flow-err-box" id="err-box-${item.id}"></div>
                                    <form class="form-submit-flow" data-flow-id="${item.id}" enctype="multipart/form-data">
                                        <div class="row g-3">
                                            <div class="col-md-5">
                                                <label for="docnum-${item.id}" class="form-label fs-12 fw-semibold neu-ink mb-1">
                                                    ${esc(item.doc_num_label || 'Nomor Dokumen / Referensi')}
                                                    ${item.req_doc_num ? '<span class="neu-danger-text">*</span>' : '<span class="neu-muted fw-normal">(opsional)</span>'}
                                                </label>
                                                <input id="docnum-${item.id}" type="text" name="nilai_dokumen" class="neu-input neu-input-sm neu-code"
                                                    value="${esc(item.nilai_dokumen || '')}"
                                                    placeholder="${esc(item.doc_placeholder || 'Nomor dokumen')}">
                                            </div>
                                            <div class="col-md-7">
                                                <label for="files-${item.id}" class="form-label fs-12 fw-semibold neu-ink mb-1">
                                                    Dokumen Pendukung
                                                    ${item.req_file ? '<span class="neu-danger-text">* (min. 1 file)</span>' : '<span class="neu-muted fw-normal">(opsional)</span>'}
                                                </label>
                                                <input id="files-${item.id}" type="file" name="files[]" class="neu-input neu-input-sm" multiple
                                                    accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt">
                                                <div class="d-flex flex-wrap gap-2 mt-2">${docsListHtml}</div>
                                            </div>
                                            <div class="col-12">
                                                <label for="note-${item.id}" class="form-label fs-12 fw-semibold neu-ink mb-1">
                                                    Penjelasan Detail / Keterangan
                                                    ${item.req_detail ? '<span class="neu-danger-text">*</span>' : '<span class="neu-muted fw-normal">(opsional)</span>'}
                                                </label>
                                                <textarea id="note-${item.id}" name="catatan" rows="2" class="neu-textarea"
                                                    placeholder="Jelaskan detail ${esc(item.item_label)}, hasil verifikasi, atau catatan penting">${esc(item.catatan || '')}</textarea>
                                            </div>
                                        </div>

                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-3 neu-divider-t">
                                            <div class="d-flex flex-wrap gap-2">
                                                <button type="button" class="neu-btn neu-btn-sm btn-set-flow-status"
                                                    data-flow-id="${item.id}" data-status="${isNa ? 'pending' : 'na'}">
                                                    ${isNa ? 'Batalkan N/A' : 'Tandai N/A'}
                                                </button>
                                                ${isDone ? `
                                                    <button type="button" class="neu-btn neu-btn-sm neu-btn-danger btn-set-flow-status"
                                                        data-flow-id="${item.id}" data-status="pending">
                                                        Kembalikan ke Belum Selesai
                                                    </button>
                                                ` : ''}
                                            </div>
                                            <div class="d-flex gap-2">
                                                <button type="button" class="neu-btn neu-btn-sm btn-close-drawer">Tutup</button>
                                                <button type="submit" class="neu-btn neu-btn-sm neu-btn-primary btn-submit-flow-done">
                                                    ${isDone ? 'Simpan Perubahan' : 'Submit Selesai'}
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            `;
                        } else {
                            drawerHtml = `
                                <div class="neu-well mt-3 p-3 fs-12">
                                    <div class="row g-2">
                                        <div class="col-md-4"><span class="neu-muted d-block">No. Dokumen</span><strong class="neu-code neu-ink">${esc(item.nilai_dokumen || '-')}</strong></div>
                                        <div class="col-md-8"><span class="neu-muted d-block">Penjelasan Detail</span><span class="neu-ink">${esc(item.catatan || '-')}</span></div>
                                        <div class="col-12 mt-2"><span class="neu-muted d-block mb-1">Dokumen Pendukung</span><div class="d-flex flex-wrap gap-2">${docsListHtml}</div></div>
                                    </div>
                                </div>
                            `;
                        }
                    }

                    $rows.append(`
                        <div class="neu-flow-row ${isNa ? 'is-na' : ''}">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div class="d-flex align-items-center gap-3 flex-grow-1 min-w-0">
                                    ${dotHtml}
                                    <div class="min-w-0 flex-grow-1">
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            <span class="fw-bold fs-13 neu-ink">${esc(item.item_label)}</span>
                                            ${isDone ? '<span class="fs-11 fw-bold neu-success-text">Selesai</span>' : (isNa ? '<span class="fs-11 neu-muted">N/A</span>' : buildReqSummary(item))}
                                            ${item.is_schedule ? '<button type="button" class="btn btn-link btn-sm p-0 fs-12 fw-semibold neu-accent-text text-decoration-none btn-jump-schedule">Buka Gantt W1-W5</button>' : ''}
                                        </div>
                                        ${summaryParts.length > 0 ? `<div class="fs-12 neu-muted mt-1 d-flex flex-wrap gap-2 align-items-center">${summaryParts.join('<span aria-hidden="true">&middot;</span>')}</div>` : ''}
                                    </div>
                                </div>
                                <div>
                                    <button type="button" class="neu-btn neu-btn-sm ${isOpen ? 'is-pressed' : ''} btn-toggle-drawer"
                                        aria-expanded="${isOpen ? 'true' : 'false'}" data-flow-id="${item.id}">
                                        ${isOpen ? 'Tutup' : (isDone ? 'Lihat / Edit' : (canEdit ? 'Isi & Submit' : 'Lihat'))}
                                    </button>
                                </div>
                            </div>
                            ${drawerHtml}
                        </div>
                    `);
                });
            }

            renderChecklist(flowPayload, null);

            $(document).on('click', '[data-select-fase]', function() {
                activeFase = $(this).data('select-fase');
                expandedFlowId = null;
                renderChecklist(flowPayload, null);
            });
            $(document).on('click', '.btn-toggle-drawer', function() {
                const fid = parseInt($(this).data('flow-id'));
                expandedFlowId = (expandedFlowId === fid) ? null : fid;
                renderChecklist(flowPayload, null);
            });
            $(document).on('click', '.btn-close-drawer', function() {
                expandedFlowId = null;
                renderChecklist(flowPayload, null);
            });

            $(document).on('submit', '.form-submit-flow', function(e) {
                e.preventDefault();
                const $form = $(this);
                const flowId = $form.data('flow-id');
                const $btn = $form.find('.btn-submit-flow-done');
                const $err = $('#err-box-' + flowId);
                const origText = $btn.text();

                const formData = new FormData(this);
                formData.append('status', 'done');

                $err.addClass('d-none').text('');
                $btn.prop('disabled', true).text('Menyimpan...');

                $.ajax({
                    url: `{{ url('utility/project') }}/${projectId}/flows/${flowId}`,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    success: function(res) {
                        if (res.success && res.data) {
                            expandedFlowId = null;
                            renderChecklist(res.data, res.project);
                            if (typeof Swal !== 'undefined') {
                                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: res.message, showConfirmButton: false, timer: 1800 });
                            }
                        }
                    },
                    error: function(xhr) {
                        let msg = xhr.responseJSON?.message || 'Gagal menyimpan item flow. Silakan coba lagi.';
                        if (xhr.responseJSON?.errors) {
                            msg = Object.values(xhr.responseJSON.errors).flat().join(' ');
                        }
                        $err.removeClass('d-none').text(msg);
                    },
                    complete: function() {
                        $btn.prop('disabled', false).text(origText);
                    }
                });
            });

            $(document).on('click', '.btn-set-flow-status', function() {
                const flowId = $(this).data('flow-id');
                const nextStatus = $(this).data('status');
                const $btn = $(this).prop('disabled', true);
                $.ajax({
                    url: `{{ url('utility/project') }}/${projectId}/flows/${flowId}`,
                    type: 'POST',
                    data: { status: nextStatus },
                    dataType: 'json',
                    success: function(res) {
                        if (res.success && res.data) {
                            expandedFlowId = null;
                            renderChecklist(res.data, res.project);
                        }
                    },
                    error: function(xhr) {
                        alert(xhr.responseJSON?.message || 'Gagal mengubah status flow.');
                        $btn.prop('disabled', false);
                    }
                });
            });

            $(document).on('click', '.btn-delete-doc', function(e) {
                e.preventDefault();
                const docId = $(this).data('doc-id');
                const docName = $(this).data('doc-name');
                const runDelete = () => {
                    $.ajax({
                        url: `{{ url('utility/project/flow-documents') }}/${docId}`,
                        type: 'DELETE',
                        dataType: 'json',
                        success: res => { if (res.success && res.data) renderChecklist(res.data, null); }
                    });
                };
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ title: 'Hapus Dokumen?', text: `File "${docName}" akan dihapus permanen.`, icon: 'warning', showCancelButton: true, confirmButtonColor: '#B91C1C', confirmButtonText: 'Hapus', cancelButtonText: 'Batal' }).then(r => { if (r.isConfirmed) runDelete(); });
                } else if (confirm(`Hapus file "${docName}"?`)) {
                    runDelete();
                }
            });

            // ── Schedule Fase 3 Weekly Gantt ──
            function renderGantt(res) {
                scheduleData = res;
                const weeks = res.weeks || [];
                const schedules = res.schedules || [];
                const footer = res.footer || {};

                $('#btnOpenGlobalRoadmap').attr('href', `{{ route('utility.project.roadmap') }}?bulan=${encodeURIComponent(res.bulan)}`);

                const months = res.available_months || [];
                if (months.length > 0) {
                    $('#availableMonthsBar').removeClass('d-none');
                    const $pills = $('#availableMonthsPills').empty();
                    months.forEach(m => {
                        $pills.append(`<button type="button" class="neu-btn neu-btn-sm ${m === res.bulan ? 'is-pressed' : ''} btn-pick-month" data-bulan="${m}">${m}</button>`);
                    });
                } else {
                    $('#availableMonthsBar').addClass('d-none');
                }

                const thWeeks = weeks.map(w =>
                    `<th class="week-col"><div>${w.label}</div><div class="fw-normal neu-muted" style="font-size:10.5px;">${w.date_range}</div></th>`
                ).join('');

                $('#fase3GanttHead').html(`
                    <tr>
                        <th style="min-width:210px;">Tahapan Pekerjaan</th>
                        <th style="width:110px;">PIC</th>
                        <th class="text-center" style="width:68px;">Durasi</th>
                        <th class="text-center" style="width:68px;">Prog.</th>
                        ${thWeeks}
                        <th style="min-width:170px;">Target Output</th>
                        ${canEdit ? '<th class="text-center" style="width:92px;">Aksi</th>' : ''}
                    </tr>
                `);

                const $tbody = $('#fase3GanttBody').empty();
                const totalCols = 5 + weeks.length + (canEdit ? 1 : 0);

                if (schedules.length === 0) {
                    $tbody.html(`
                        <tr>
                            <td colspan="${totalCols}" class="text-center py-5 neu-muted">
                                Belum ada jadwal Fase 3 di bulan <strong>${esc(res.bulan_label || res.bulan)}</strong>.
                                ${canEdit ? '<div class="mt-3"><button type="button" class="neu-btn neu-btn-sm neu-btn-primary" id="btnAddScheduleEmpty">+ Tambah Jadwal Pertama</button></div>' : ''}
                            </td>
                        </tr>
                    `);
                } else {
                    schedules.forEach((item, idx) => {
                        let ganttCells = '';
                        const sw = item.start_week;
                        const ew = item.end_week;
                        const span = (ew - sw) + 1;

                        for (let w = 1; w <= weeks.length; w++) {
                            if (w < sw || w > ew) {
                                ganttCells += '<td class="week-cell"></td>';
                            } else if (w === sw) {
                                const labelBar = `W${sw}${ew > sw ? '-W' + ew : ''} · ${item.progress}%`;
                                ganttCells += `
                                    <td colspan="${span}" class="week-cell">
                                        <div class="neu-gantt-bar" style="background-color:${esc(item.warna)};" title="${esc(item.nama_pekerjaan)} (${item.status})">
                                            ${labelBar}
                                        </div>
                                    </td>
                                `;
                                w = ew;
                            }
                        }

                        const actionTd = canEdit ? `
                            <td class="text-center text-nowrap">
                                <button type="button" class="neu-btn neu-btn-sm btn-edit-schedule me-1" data-id="${item.id}" aria-label="Edit ${esc(item.nama_pekerjaan)}"><i class="ri-pencil-line" aria-hidden="true"></i></button>
                                <button type="button" class="neu-btn neu-btn-sm neu-btn-danger btn-delete-schedule" data-id="${item.id}" data-nama="${esc(item.nama_pekerjaan)}" aria-label="Hapus ${esc(item.nama_pekerjaan)}"><i class="ri-delete-bin-line" aria-hidden="true"></i></button>
                            </td>` : '';

                        $tbody.append(`
                            <tr>
                                <td>
                                    <div class="fw-bold neu-ink">${idx + 1}. ${esc(item.nama_pekerjaan)}</div>
                                    ${item.deskripsi ? `<div class="fs-11 neu-muted">${esc(item.deskripsi)}</div>` : ''}
                                </td>
                                <td class="neu-muted">${esc(item.pic || '-')}</td>
                                <td class="text-center neu-tabular">${item.duration_weeks} mg</td>
                                <td class="text-center fw-bold neu-tabular ${item.progress >= 100 ? 'neu-success-text' : ''}">${item.progress}%</td>
                                ${ganttCells}
                                <td class="fs-12 neu-muted">${esc(item.target_output || '-')}</td>
                                ${actionTd}
                            </tr>
                        `);
                    });
                }

                const footWeeks = weeks.map(w => {
                    const cnt = footer.active_per_week ? (footer.active_per_week[w.key] || 0) : 0;
                    return `<td class="text-center neu-tabular ${cnt === 0 ? 'neu-muted fw-normal' : 'neu-ink'}">${cnt}</td>`;
                }).join('');

                $('#fase3GanttFoot').html(`
                    <tr>
                        <td colspan="2" class="text-end neu-muted fs-11">BEBAN KERJA AKTIF / MINGGU</td>
                        <td class="text-center neu-tabular">${footer.avg_duration || 0} mg</td>
                        <td class="text-center neu-tabular">${footer.avg_progress || 0}%</td>
                        ${footWeeks}
                        <td colspan="${canEdit ? 2 : 1}" class="fs-11 fw-normal neu-muted">${footer.total_tasks || 0} tahapan terjadwal</td>
                    </tr>
                `);
            }

            function loadSchedules(bulan) {
                $('#fase3GanttBody').html('<tr><td colspan="11" class="text-center py-4 neu-muted">Memuat jadwal Fase 3...</td></tr>');
                $.ajax({
                    url: `{{ url('utility/project') }}/${projectId}/schedules`,
                    type: 'GET',
                    data: { bulan: bulan },
                    dataType: 'json',
                    success: res => {
                        if (res.success) {
                            $('#scheduleMonthPicker').val(res.bulan);
                            renderGantt(res);
                        }
                    },
                    error: () => {
                        $('#fase3GanttBody').html('<tr><td colspan="11" class="text-center py-4 neu-danger-text">Gagal memuat jadwal Fase 3. Silakan pilih ulang bulan atau refresh halaman.</td></tr>');
                    }
                });
            }

            function shiftMonth(ym, delta) {
                const p = (ym || '').split('-');
                const d = new Date(parseInt(p[0]) || new Date().getFullYear(), (parseInt(p[1]) || 1) - 1 + delta, 1);
                return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');
            }

            $('#scheduleMonthPicker').on('change', function() { loadSchedules($(this).val()); });
            $('#btnPrevMonth').on('click', () => { const m = shiftMonth($('#scheduleMonthPicker').val(), -1); $('#scheduleMonthPicker').val(m); loadSchedules(m); });
            $('#btnNextMonth').on('click', () => { const m = shiftMonth($('#scheduleMonthPicker').val(), 1); $('#scheduleMonthPicker').val(m); loadSchedules(m); });
            $(document).on('click', '.btn-pick-month', function() { const m = $(this).data('bulan'); $('#scheduleMonthPicker').val(m); loadSchedules(m); });

            function openAddSchedule() {
                $('#sched_id').val('');
                $('#modalScheduleTitle').text('Tambah Jadwal Pekerjaan Fase 3');
                $('#formSchedule')[0].reset();
                $('#sched_bulan').val($('#scheduleMonthPicker').val());
                $('#sched_start_week').val('1');
                $('#sched_end_week').val('2');
                $('#modalSchedule').modal('show');
            }
            $('#btnAddSchedule').on('click', openAddSchedule);
            $(document).on('click', '#btnAddScheduleEmpty', openAddSchedule);

            $('#sched_start_week').on('change', function() {
                const sw = parseInt($(this).val()) || 1;
                if ((parseInt($('#sched_end_week').val()) || 1) < sw) $('#sched_end_week').val(sw);
            });

            $(document).on('click', '.btn-edit-schedule', function() {
                const id = $(this).data('id');
                const item = (scheduleData?.schedules || []).find(s => s.id == id);
                if (!item) return;
                $('#sched_id').val(item.id);
                $('#modalScheduleTitle').text('Edit Jadwal Pekerjaan Fase 3');
                $('#sched_nama').val(item.nama_pekerjaan);
                $('#sched_pic').val(item.pic || '');
                $('#sched_deskripsi').val(item.deskripsi || '');
                $('#sched_bulan').val(item.bulan);
                $('#sched_start_week').val(item.start_week);
                $('#sched_end_week').val(item.end_week);
                $('#sched_status').val(item.status);
                $('#sched_progress').val(item.progress);
                $('#sched_warna').val(item.warna || '#284B8C');
                $('#sched_output').val(item.target_output || '');
                $('#modalSchedule').modal('show');
            });

            $('#formSchedule').on('submit', function(e) {
                e.preventDefault();
                const sid = $('#sched_id').val();
                const url = sid
                    ? `{{ url('utility/project') }}/${projectId}/schedules/${sid}`
                    : `{{ url('utility/project') }}/${projectId}/schedules`;
                const $btn = $('#btnSubmitSchedule').prop('disabled', true).text('Menyimpan...');

                $.ajax({
                    url: url,
                    type: sid ? 'PUT' : 'POST',
                    data: $(this).serialize(),
                    dataType: 'json',
                    success: function(res) {
                        if (res.success) {
                            $('#modalSchedule').modal('hide');
                            const b = $('#sched_bulan').val();
                            $('#scheduleMonthPicker').val(b);
                            loadSchedules(b);
                            $.getJSON(`{{ url('utility/project') }}/${projectId}/flows`, f => {
                                if (f.success && f.data) $('#tabScheduleCount').text(`(${f.data.schedule_count ?? 0})`);
                            });
                        }
                    },
                    error: xhr => alert(xhr.responseJSON?.message || 'Gagal menyimpan jadwal.'),
                    complete: () => $btn.prop('disabled', false).text('Simpan Jadwal')
                });
            });

            $(document).on('click', '.btn-delete-schedule', function() {
                const sid = $(this).data('id');
                const nama = $(this).data('nama');
                const runDel = () => {
                    $.ajax({
                        url: `{{ url('utility/project') }}/${projectId}/schedules/${sid}`,
                        type: 'DELETE',
                        dataType: 'json',
                        success: () => {
                            loadSchedules($('#scheduleMonthPicker').val());
                            $.getJSON(`{{ url('utility/project') }}/${projectId}/flows`, f => {
                                if (f.success && f.data) $('#tabScheduleCount').text(`(${f.data.schedule_count ?? 0})`);
                            });
                        }
                    });
                };
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ title: 'Hapus Jadwal?', text: nama, icon: 'warning', showCancelButton: true, confirmButtonColor: '#B91C1C', confirmButtonText: 'Hapus', cancelButtonText: 'Batal' }).then(r => { if (r.isConfirmed) runDel(); });
                } else if (confirm(`Hapus jadwal "${nama}"?`)) {
                    runDel();
                }
            });

            if (window.location.hash === '#schedule') {
                switchWorkspace('schedule');
            }
        });
    </script>
@endsection
