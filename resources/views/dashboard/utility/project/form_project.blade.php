@extends('layouts.app')

@php
    $isEdit = isset($project);
    $pageTitle = $isEdit ? 'Edit Project Engineering' : 'Buat Project Baru';
    $selectedBagian = old('bagian', $isEdit ? ($project->bagian ?: 'EUT') : ($userBagian ?? 'EUT'));
@endphp

@section('title', $pageTitle)

@section('styles')
    @include('dashboard.utility.project._neu_styles')
    <style>
        .neu-form-section {
            padding: 22px 26px;
            border-bottom: 1px solid var(--neu-divider);
        }
        .neu-form-section:last-of-type { border-bottom: none; }
    </style>
@endsection

@section('content')
    <div class="page-content neu-canvas">
        <div class="container-fluid py-2">
            <div class="row justify-content-center">
                <div class="col-xl-10 col-12">

                    {{-- ── Header ── --}}
                    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 pb-3 mb-4 neu-divider-b">
                        <div>
                            <nav aria-label="Breadcrumb" class="fs-12 neu-muted mb-1">
                                <a href="{{ route('utility.project.data') }}" class="neu-muted text-decoration-none">Project Engineering</a>
                                <span class="mx-1" aria-hidden="true">/</span>
                                <span>{{ $isEdit ? $project->nomor_project : 'Tambah Baru' }}</span>
                            </nav>
                            <h1 class="h4 fw-bold mb-0 neu-ink">{{ $pageTitle }}</h1>
                        </div>
                        <div class="d-flex gap-2">
                            @if ($isEdit)
                                <a href="{{ route('utility.project.tracking', $project->id) }}" class="neu-btn neu-btn-sm">
                                    Tracking 5 Fase
                                </a>
                            @endif
                            <a href="{{ route('utility.project.data') }}" class="neu-btn neu-btn-sm">
                                Kembali ke Daftar
                            </a>
                        </div>
                    </div>

                    @if ($errors->any())
                        <div role="alert" class="alert alert-danger border-0 fs-13 mb-3">
                            <strong>Periksa kembali input berikut:</strong>
                            <ul class="mb-0 mt-1 ps-3">
                                @foreach ($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- ── Tactile Neomorphic Form Panel ── --}}
                    <form method="POST"
                        action="{{ $isEdit ? route('utility.project.update', $project->id) : route('utility.project.store') }}">
                        @csrf
                        @if ($isEdit)
                            @method('PUT')
                        @endif

                        <div class="neu-panel overflow-hidden">
                            {{-- Section 1: Identitas Project --}}
                            <div class="neu-form-section">
                                <div class="row g-4">
                                    <div class="col-md-4">
                                        <h2 class="h6 fw-bold mb-1 neu-ink">Identitas Project</h2>
                                        <p class="fs-12 neu-muted mb-0">
                                            Kode project dibuat otomatis berdasarkan area. Setelah disimpan, 21 item checklist 5 fase langsung tersedia di halaman Tracking.
                                        </p>
                                    </div>
                                    <div class="col-md-8">
                                        <div class="row g-3 mb-3">
                                            <div class="col-sm-4">
                                                <label for="select_bagian" class="form-label fs-12 fw-semibold neu-ink">Bagian <span class="neu-danger-text">*</span></label>
                                                @if (!empty($canViewAllBagian))
                                                    <select name="bagian" id="select_bagian" class="neu-select" required>
                                                        @foreach ($bagianOptions ?? \App\Models\Utility\EngUtilityProject::BAGIAN_OPTIONS as $bKey => $bLabel)
                                                            <option value="{{ $bKey }}" {{ $selectedBagian === $bKey ? 'selected' : '' }}>
                                                                {{ $bLabel }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                @else
                                                    <input type="hidden" name="bagian" value="{{ $selectedBagian }}">
                                                    <input id="select_bagian" type="text" class="neu-input fw-semibold neu-accent-text" value="{{ $selectedBagian }}" readonly>
                                                @endif
                                            </div>
                                            <div class="col-sm-8">
                                                <label for="nama_project" class="form-label fs-12 fw-semibold neu-ink">Nama Project <span class="neu-danger-text">*</span></label>
                                                <input id="nama_project" type="text" class="neu-input" name="nama_project"
                                                    placeholder="Tuliskan nama pekerjaan project"
                                                    value="{{ old('nama_project', $isEdit ? $project->nama_project : '') }}" required>
                                            </div>
                                        </div>

                                        <div class="row g-3 mb-3">
                                            <div class="col-sm-4">
                                                <label for="select_area" class="form-label fs-12 fw-semibold neu-ink">Area <span class="neu-danger-text">*</span></label>
                                                <select name="area" id="select_area" class="neu-select" required>
                                                    <option value="">Pilih Area</option>
                                                    @foreach ($areas as $area)
                                                        <option value="{{ $area }}"
                                                            {{ old('area', $isEdit ? $project->area : '') === $area ? 'selected' : '' }}>
                                                            {{ $area }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-sm-5">
                                                <label for="select_kategori" class="form-label fs-12 fw-semibold neu-ink">Kategori <span class="neu-danger-text">*</span></label>
                                                <select name="kategori" id="select_kategori" class="neu-select" required>
                                                    <option value="">Pilih Kategori</option>
                                                    @foreach ($categories as $cat)
                                                        <option value="{{ $cat }}"
                                                            {{ old('kategori', $isEdit ? $project->kategori : '') === $cat ? 'selected' : '' }}>
                                                            {{ $cat }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-sm-3">
                                                <label for="nomor_project" class="form-label fs-12 fw-semibold neu-muted">Kode Project</label>
                                                <input id="nomor_project" type="text" class="neu-input neu-code neu-muted" name="nomor_project"
                                                    placeholder="Otomatis"
                                                    value="{{ old('nomor_project', $isEdit ? $project->nomor_project : '') }}" readonly>
                                            </div>
                                        </div>

                                        <div>
                                            <label for="target_result" class="form-label fs-12 fw-semibold neu-ink">Target Output / Result</label>
                                            <textarea id="target_result" class="neu-textarea" name="target_result" rows="2"
                                                placeholder="Hasil terukur yang ingin dicapai">{{ old('target_result', $isEdit ? $project->target_result : '') }}</textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Section 2: Prioritas & Fase --}}
                            <div class="neu-form-section">
                                <div class="row g-4">
                                    <div class="col-md-4">
                                        <h2 class="h6 fw-bold mb-1 neu-ink">Prioritas &amp; Fase</h2>
                                        <p class="fs-12 neu-muted mb-0">
                                            Prioritas menentukan urutan pada daftar perhatian utama di dashboard. Fase dapat diperbarui otomatis lewat checklist 5 fase.
                                        </p>
                                    </div>
                                    <div class="col-md-8">
                                        @php
                                            $currPriority = old('priority', $isEdit ? ($project->priority ?? 'Medium') : 'Medium');
                                            $currFase = old('fase', $isEdit ? ($project->fase ?? 'Fase 1') : 'Fase 1');
                                            $faseShort = [
                                                'Fase 1' => 'Fase 1: Konsep & MOC',
                                                'Fase 2' => 'Fase 2: RAB, IO & PO',
                                                'Fase 3' => 'Fase 3: Eksekusi & Trial',
                                                'Fase 4' => 'Fase 4: Sosialisasi & SOP',
                                                'Fase 5' => 'Fase 5: Serah Terima',
                                            ];
                                        @endphp

                                        <fieldset class="mb-3 border-0 p-0">
                                            <legend class="form-label fs-12 fw-semibold neu-ink mb-2">Prioritas <span class="neu-danger-text">*</span></legend>
                                            <div class="neu-seg-group">
                                                @foreach (['Critical', 'High', 'Medium', 'Low'] as $prio)
                                                    <input type="radio" class="btn-check" name="priority"
                                                        id="priority_{{ strtolower($prio) }}" value="{{ $prio }}"
                                                        {{ $currPriority === $prio ? 'checked' : '' }} required>
                                                    <label for="priority_{{ strtolower($prio) }}">{{ $prio }}</label>
                                                @endforeach
                                            </div>
                                        </fieldset>

                                        <fieldset class="border-0 p-0">
                                            <legend class="form-label fs-12 fw-semibold neu-ink mb-2">Fase Project <span class="neu-danger-text">*</span></legend>
                                            <div class="neu-seg-group">
                                                @foreach ($faseShort as $fVal => $fText)
                                                    @php $fId = 'fase_' . strtolower(str_replace(' ', '_', $fVal)); @endphp
                                                    <input type="radio" class="btn-check" name="fase" id="{{ $fId }}"
                                                        value="{{ $fVal }}" {{ $currFase === $fVal ? 'checked' : '' }} required>
                                                    <label for="{{ $fId }}">{{ $fText }}</label>
                                                @endforeach
                                            </div>
                                        </fieldset>
                                    </div>
                                </div>
                            </div>

                            {{-- Section 3: Timeline Target --}}
                            <div class="neu-form-section">
                                <div class="row g-4">
                                    <div class="col-md-4">
                                        <h2 class="h6 fw-bold mb-1 neu-ink">Timeline Target</h2>
                                        <p class="fs-12 neu-muted mb-0">
                                            Label minggu (W1-W5) otomatis dihitung dari tanggal mulai dan target selesai.
                                        </p>
                                    </div>
                                    <div class="col-md-8">
                                        <div class="row g-3">
                                            <div class="col-sm-6">
                                                <label for="startDateInput" class="form-label fs-12 fw-semibold neu-ink">Tanggal Mulai</label>
                                                <input type="date" class="neu-input" id="startDateInput" name="start_date"
                                                    value="{{ old('start_date', $isEdit && $project->getRawOriginal('start_date') ? \Carbon\Carbon::parse($project->getRawOriginal('start_date'))->format('Y-m-d') : date('Y-m-d')) }}">
                                                <label for="startWeekInput" class="visually-hidden">Minggu Mulai</label>
                                                <input type="text" class="neu-input neu-input-sm mt-2 neu-code" id="startWeekInput" name="start_week"
                                                    placeholder="Otomatis dari tanggal"
                                                    value="{{ old('start_week', $isEdit ? $project->start_week : '') }}">
                                            </div>
                                            <div class="col-sm-6">
                                                <label for="finishDateInput" class="form-label fs-12 fw-semibold neu-ink">Target Selesai (Deadline)</label>
                                                <input type="date" class="neu-input" id="finishDateInput" name="finish_date"
                                                    value="{{ old('finish_date', $isEdit && $project->getRawOriginal('finish_date') ? \Carbon\Carbon::parse($project->getRawOriginal('finish_date'))->format('Y-m-d') : '') }}">
                                                <label for="finishWeekInput" class="visually-hidden">Minggu Selesai</label>
                                                <input type="text" class="neu-input neu-input-sm mt-2 neu-code" id="finishWeekInput" name="finish_week"
                                                    placeholder="Otomatis dari tanggal"
                                                    value="{{ old('finish_week', $isEdit ? $project->finish_week : '') }}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Section 4: Progress & Catatan --}}
                            @php
                                $minProg = $isEdit ? (int) $project->progress : 0;
                                $initialProg = max($minProg, (int) old('progress', $isEdit ? $project->progress : 0));
                                $currStatus = old('status', $isEdit ? $project->status : 'On Progress');
                            @endphp
                            <div class="neu-form-section">
                                <div class="row g-4">
                                    <div class="col-md-4">
                                        <h2 class="h6 fw-bold mb-1 neu-ink">Progress &amp; Catatan</h2>
                                        <p class="fs-12 neu-muted mb-0">
                                            Progress utama juga otomatis tersinkronisasi ketika Anda men-submit item di halaman Tracking 5 Fase.
                                        </p>
                                    </div>
                                    <div class="col-md-8">
                                        <div class="row g-3 mb-3 align-items-end">
                                            <div class="col-sm-7">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <label for="progressInput" class="form-label fs-12 fw-semibold neu-ink mb-0">Progress (%)</label>
                                                    <span id="sliderBadge" class="fs-13 fw-bold neu-code neu-accent-text">{{ $initialProg }}%</span>
                                                </div>
                                                <input type="range" class="form-range" id="progressRange" aria-label="Geser persentase progress"
                                                    min="{{ $minProg }}" max="100" step="1" value="{{ $initialProg }}">
                                                <div class="d-flex align-items-center gap-2 mt-1">
                                                    <input type="number" class="neu-input neu-input-sm neu-code" style="width: 92px;"
                                                        id="progressInput" name="progress" min="{{ $minProg }}" max="100" value="{{ $initialProg }}">
                                                    @if ($isEdit && $minProg > 0)
                                                        <span class="fs-11 neu-muted">Minimal {{ $minProg }}%</span>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="col-sm-5">
                                                <label for="statusSelect" class="form-label fs-12 fw-semibold neu-ink">Status</label>
                                                <select name="status" id="statusSelect" class="neu-select">
                                                    <option value="On Progress" {{ $currStatus === 'On Progress' ? 'selected' : '' }}>On Progress</option>
                                                    <option value="Selesai" {{ $currStatus === 'Selesai' ? 'selected' : '' }}>Selesai</option>
                                                    <option value="Terlambat" {{ $currStatus === 'Terlambat' ? 'selected' : '' }}>Terlambat</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div>
                                            <label for="catatanField" class="form-label fs-12 fw-semibold neu-ink">
                                                {{ $isEdit ? 'Catatan Pembaruan' : 'Catatan Awal' }}
                                            </label>
                                            @if ($isEdit && !empty($project->latest_note))
                                                <div class="neu-well p-2 px-3 mb-2 fs-12 neu-muted">
                                                    <strong class="neu-ink">Catatan sebelumnya:</strong> {{ $project->latest_note }}
                                                </div>
                                            @endif
                                            <textarea id="catatanField" class="neu-textarea" name="{{ $isEdit ? 'catatan_update' : 'latest_note' }}" rows="2"
                                                placeholder="Ringkasan kondisi awal atau pembaruan terakhir">{{ old($isEdit ? 'catatan_update' : 'latest_note', '') }}</textarea>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {{-- Footer Action Bar --}}
                            <div class="px-4 py-3 neu-divider-t d-flex justify-content-end gap-2">
                                <a href="{{ route('utility.project.data') }}" class="neu-btn">Batal</a>
                                <button type="submit" class="neu-btn neu-btn-primary px-4">
                                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Project Baru' }}
                                </button>
                            </div>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        const minAllowedProgress = {{ $isEdit ? (int) $project->progress : 0 }};
        const INDO_MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

        function calculateWeekString(dateVal) {
            if (!dateVal) return '';
            const parts = dateVal.split('-');
            if (parts.length !== 3) return '';
            const year = parseInt(parts[0], 10);
            const monthIdx = parseInt(parts[1], 10) - 1;
            const day = parseInt(parts[2], 10);
            if (isNaN(year) || isNaN(monthIdx) || isNaN(day) || monthIdx < 0 || monthIdx > 11) return '';
            const weekNum = Math.min(5, Math.ceil(day / 7));
            return `W${weekNum} ${INDO_MONTHS[monthIdx]} ${String(year).slice(-2)}`;
        }

        function adjustDynamicStatus() {
            const prog = parseInt($('#progressInput').val()) || 0;
            const finishDate = $('#finishDateInput').val();
            const $status = $('#statusSelect');

            if (prog >= 100) {
                $status.val('Selesai');
                $('#fase_fase_5').prop('checked', true);
            } else if (finishDate && new Date().toISOString().slice(0, 10) > finishDate) {
                $status.val('Terlambat');
            } else {
                $status.val('On Progress');
            }
        }

        function syncProgress(val) {
            val = parseInt(val) || 0;
            if (val < minAllowedProgress) val = minAllowedProgress;
            if (val > 100) val = 100;
            $('#progressRange').val(val);
            $('#progressInput').val(val);
            $('#sliderBadge').text(val + '%');
            adjustDynamicStatus();
        }

        $(document).ready(function() {
            $('#progressRange, #progressInput').on('input change', function() { syncProgress($(this).val()); });
            $('#startDateInput').on('change input', function() {
                const w = calculateWeekString($(this).val());
                if (w) $('#startWeekInput').val(w);
            });
            $('#finishDateInput').on('change input', function() {
                const w = calculateWeekString($(this).val());
                if (w) $('#finishWeekInput').val(w);
                adjustDynamicStatus();
            });
            if (!$('#startWeekInput').val() && $('#startDateInput').val()) {
                $('#startWeekInput').val(calculateWeekString($('#startDateInput').val()));
            }
            if (!$('#finishWeekInput').val() && $('#finishDateInput').val()) {
                $('#finishWeekInput').val(calculateWeekString($('#finishDateInput').val()));
            }
            @if (!$isEdit)
                adjustDynamicStatus();
            @endif
        });
    </script>
@endsection
