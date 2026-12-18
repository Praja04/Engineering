@extends('layouts.app')

@section('title', ' Form Check Mtc Diesel Engine')

@section('styles')
    <style>
        .item-card.not-ok {
            background-color: rgba(220, 53, 69, 0.05);
        }

        .status-label-default {
            font-size: 0.8rem;
            color: #6c757d;
            font-style: italic;
        }

        .is-invalid {
            border-color: #dc3545 !important;
            box-shadow: 0 0 0 0.15rem rgba(220, 53, 69, .25) !important;
        }

        .select2-container--default .select2-selection--single {
            min-height: 38px;
            border: 1px solid #ced4da;
            border-radius: .375rem;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }
    </style>
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            <div class="card shadow border-0">
                <div class="card-header bg-primary text-white fw-bold">
                    Form Check Maintenance Diesel Engine
                </div>

                <div class="card-body">

                    <form id="form-mtc-diesel-engine">
                        @csrf

                        {{-- INFORMASI UMUM --}}
                        <div class="row g-3 mb-4">
                            <div class="col-md-3">
                                <label class="form-label">Nama Mesin <span class="text-danger">*</span></label>
                                <select name="mesin_id" id="mesin_id" class="form-control" required>
                                    <option value="" disabled selected>
                                        Pilih mesin - lokasi
                                    </option>
                                    @foreach ($mesin as $item)
                                        <option value="{{ $item->id }}" data-lokasi="{{ $item->lokasi }}"
                                            data-departemen="{{ $item->dept }}" data-kode-mesin="{{ $item->kode_mesin }}"
                                            data-is-off="{{ !empty($item->is_currently_off) ? '1' : '0' }}">
                                            {{ $item->nama_mesin }} {{ $item->kode_mesin ? "({$item->kode_mesin})" : '' }} -
                                            {{ $item->lokasi }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" id="label_tanggal">
                                    Tanggal <span class="text-danger">*</span>
                                </label>
                                <input type="date" class="form-control" name="tanggal" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Waktu Mulai<span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="waktu_mulai" id="waktu_mulai"
                                    placeholder="Pilih waktu" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" id="label_waktu_selesai">Waktu Selesai <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="waktu_selesai" id="waktu_selesai"
                                    placeholder="Pilih waktu" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Lokasi </label>
                                <input type="text" class="form-control bg-light" name="lokasi" readonly>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Kode Mesin </label>
                                <input type="text" class="form-control bg-light" name="kode_mesin" readonly>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Departemen </label>
                                <input type="text" class="form-control bg-light" name="departemen" readonly>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Running Hour </label>
                                <input type="number" step="0.01" class="form-control" name="running_hour"
                                    value="{{ old('running_hour') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Paket</label>
                                <select class="form-select" name="paket">
                                    <option value="">-- Pilih --</option>
                                    <option>Z</option>
                                    <option>A</option>
                                    <option>B</option>
                                    <option>C</option>
                                    <option>D</option>
                                    <option>E</option>
                                    <option>Off</option>
                                    <option>Korektif</option>
                                    <option>Checkpoint</option>
                                </select>
                            </div>
                            <div class="col-md-3 d-none" id="tanggal_selesai_wrapper">
                                <label class="form-label">Tanggal Selesai</label>
                                <input type="date" class="form-control" name="tanggal_selesai">
                            </div>
                        </div>

                        @if (isset($checklistGroups) && $checklistGroups->isNotEmpty())
                            {{-- DYNAMIC MASTER CHECKLIST RENDERER --}}
                            @foreach ($checklistGroups as $group)
                                <h6 class="fw-bold text-primary mb-3 mt-4">{{ $group->nama_group }}</h6>
                                @foreach ($group->activeChecklists->chunk(2) as $row)
                                    <div class="row g-3 mb-3">
                                        @foreach ($row as $chk)
                                            @php
                                                $field = $chk->field_key ?: 'chk_' . $chk->id;
                                            @endphp
                                            <div class="col-md-6 col-12">
                                                <div class="card shadow-sm item-card p-3 item-row"
                                                    data-field="{{ $field }}">
                                                    <input type="hidden" name="checklist_map[{{ $field }}]"
                                                        value="{{ $chk->id }}">

                                                    <label class="form-label fw-semibold" data-label="{{ $field }}">
                                                        {{ $chk->label }}
                                                    </label>

                                                    @if ($chk->standar)
                                                        <div class="text-muted small mb-2">{{ $chk->standar }}</div>
                                                    @endif

                                                    @if ($chk->tipe_input === 'boolean_ok_ng')
                                                        <div class="btn-group btn-group-sm w-100">
                                                            <input type="radio" class="btn-check status-radio"
                                                                name="{{ $field }}" value="1"
                                                                id="{{ $field }}_ok">
                                                            <label class="btn btn-outline-success"
                                                                for="{{ $field }}_ok">OK</label>

                                                            <input type="radio" class="btn-check status-radio"
                                                                name="{{ $field }}" value="0"
                                                                id="{{ $field }}_ng">
                                                            <label class="btn btn-outline-danger"
                                                                for="{{ $field }}_ng">Tidak OK</label>
                                                        </div>

                                                        <div class="keterangan-wrapper d-none mt-2">
                                                            <input type="text" class="form-control form-control-sm"
                                                                name="keterangan_{{ $field }}"
                                                                placeholder="Wajib diisi jika Tidak OK"
                                                                data-required-when-not-ok>
                                                        </div>
                                                    @elseif($chk->tipe_input === 'number')
                                                        <div class="input-group input-group-sm">
                                                            <input type="number" step="any" class="form-control"
                                                                name="{{ $field }}"
                                                                placeholder="Nilai pengukuran">
                                                        </div>
                                                    @else
                                                        <input type="text" class="form-control form-control-sm"
                                                            name="{{ $field }}" placeholder="Keterangan / Nilai">
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @endforeach
                            @endforeach
                        @else
                            {{-- FALLBACK HARDCODED (Legacy) --}}
                            @php
                                $engine = [
                                    'check_kondisi_level_oli_mesin' => 'Check Kondisi & Level Oli Mesin',
                                    'check_kondisi_radiator_hose' => 'Check Kondisi Radiator & Hose',
                                    'check_kondisi_level_air_radiator' => 'Check Kondisi & Level Air Radiator',
                                    'check_water_pump' => 'Check Water Pump',
                                    'check_injection_pump_injector_piping' => 'Check Injection Pump, Injector, Piping',
                                    'check_turbocharger_manifold' => 'Check Turbocharger & Manifold',
                                    'check_fan_v_belt' => 'Check Fan & V-Belt',
                                    'check_automatic_tensioner_belt' => 'Check Automatic Tensioner Belt',
                                    'check_engine_mounting' => 'Check Engine Mounting',
                                    'check_air_filter_condition' => 'Check Air Filter Condition',
                                    'check_clearence_valve_drain_valve' => 'Check Clearence Valve (Drain Valve)',
                                    'check_engine_oil_filter' => 'Check Engine Oil Filter',
                                    'check_air_radiator' => 'Check Air Radiator',
                                    'check_minyak_kopling' => 'Check Minyak Kopling',
                                    'check_fuel_filter' => 'Check Fuel Filter',
                                ];

                                $electric = [
                                    'check_kondisi_aki_level_air_aki' => 'Check Kondisi Aki & Level Air Aki',
                                    'check_fungsi_starting_motor' => 'Check Fungsi Starting Motor',
                                    'check_fungsi_alternator' => 'Check Fungsi Alternator',
                                    'check_sensor_sensor_gauge' => 'Check Sensor-sensor & Gauge',
                                    'check_fuse_control_switch' => 'Check Fuse & Control Switch',
                                    'check_control_display' => 'Check Control Display',
                                    'check_indicator_wiring' => 'Check Indicator & Wiring',
                                ];

                                $transmisiBrakeDriveShaft = [
                                    'check_kondisi_level_oli_transmisi' => 'Check Kondisi & Level Oli Transmisi',
                                    'check_fungsi_transmisi' => 'Check Fungsi Transmisi',
                                    'check_filter_oli_transmisi' => 'Check Filter Oli Transmisi',
                                    'check_fungsi_rem' => 'Check Fungsi Rem',
                                    'check_oli_tidak_ada_yang_bocor' => 'Check Oli Tidak Ada yang Bocor',
                                    'check_kondisi_drive_shaft' => 'Check Kondisi Drive Shaft',
                                ];

                                $hydraulic = [
                                    'check_kondisi_level_hydraulic_oil' => 'Check Kondisi & Level Hydraulic Oil',
                                    'check_kondisi_hydraulic_oil_filter' => 'Check Kondisi Hydraulic Oil Filter',
                                    'check_fungsi_hydraulic_system' => 'Check Fungsi Hydraulic System',
                                    'check_fungsi_steering_system' => 'Check Fungsi Steering System',
                                    'check_kondisi_hydraulic_cylinder' => 'Check Kondisi Hydraulic Cylinder',
                                    'check_kondisi_steering_cylinder' => 'Check Kondisi Steering Cylinder',
                                    'check_kondisi_axle_oil' => 'Check Kondisi Axle Oil',
                                    'check_kondisi_baut_roda_hydraulic' => 'Check Kondisi Baut Roda',
                                    'check_kondisi_bucket_pin_bucket' => 'Check Kondisi Bucket, Pin Bucket',
                                    'check_kondisi_dump_pin_bushing' => 'Check Kondisi Dump, Pin & Bushing',
                                ];

                                $general = [
                                    'check_klakson' => 'Check Klakson',
                                    'check_buzzer_back' => 'Check Buzzer Back',
                                    'check_kondisi_basket_fresh_body' => 'Check Kondisi Basket Fresh & Body',
                                    'check_kaca_sepion' => 'Check Kaca Spion',
                                    'check_kondisi_roda_ban' => 'Check Kondisi Roda/Ban',
                                    'check_baut_roda_general' => 'Check Baut Roda',
                                    'check_lampu_depan_kanan' => 'Check Lampu Depan Kanan',
                                    'check_lampu_depan_kiri' => 'Check Lampu Depan Kiri',
                                    'check_baut_bearing_molen' => 'Check Baut Bearing Molen',
                                    'check_baut_hanger_as_roda' => 'Check Baut Hanger As Roda',
                                ];
                            @endphp

                            <h6 class="fw-bold text-primary mb-3">Engine</h6>

                            @foreach (array_chunk($engine, 2, true) as $row)
                                <div class="row g-3 mb-3">
                                    @foreach ($row as $field => $label)
                                        <div class="col-md-6 col-12">
                                            <div class="card shadow-sm item-card p-3 item-row"
                                                data-field="{{ $field }}">

                                                <label class="form-label fw-semibold" data-label="{{ $field }}">
                                                    {{ $label }}
                                                </label>

                                                <div class="btn-group btn-group-sm w-100">
                                                    <input type="radio" class="btn-check status-radio"
                                                        name="{{ $field }}" value="1"
                                                        id="{{ $field }}_ok">
                                                    <label class="btn btn-outline-success"
                                                        for="{{ $field }}_ok">OK</label>

                                                    <input type="radio" class="btn-check status-radio"
                                                        name="{{ $field }}" value="0"
                                                        id="{{ $field }}_ng">
                                                    <label class="btn btn-outline-danger"
                                                        for="{{ $field }}_ng">Tidak
                                                        OK</label>
                                                </div>

                                                <div class="keterangan-wrapper d-none mt-2">
                                                    <input type="text" class="form-control form-control-sm"
                                                        name="keterangan_{{ $field }}"
                                                        placeholder="Wajib diisi jika Tidak OK" data-required-when-not-ok>
                                                </div>

                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach

                            <h6 class="fw-bold text-primary mb-3">Electric</h6>

                            @foreach (array_chunk($electric, 2, true) as $row)
                                <div class="row g-3 mb-3">
                                    @foreach ($row as $field => $label)
                                        <div class="col-md-6 col-12">
                                            <div class="card shadow-sm item-card p-3 item-row"
                                                data-field="{{ $field }}">

                                                <label class="form-label fw-semibold" data-label="{{ $field }}">
                                                    {{ $label }}
                                                </label>

                                                <div class="btn-group btn-group-sm w-100">
                                                    <input type="radio" class="btn-check status-radio"
                                                        name="{{ $field }}" value="1"
                                                        id="{{ $field }}_ok">
                                                    <label class="btn btn-outline-success"
                                                        for="{{ $field }}_ok">OK</label>

                                                    <input type="radio" class="btn-check status-radio"
                                                        name="{{ $field }}" value="0"
                                                        id="{{ $field }}_ng">
                                                    <label class="btn btn-outline-danger"
                                                        for="{{ $field }}_ng">Tidak
                                                        OK</label>
                                                </div>

                                                <div class="keterangan-wrapper d-none mt-2">
                                                    <input type="text" class="form-control form-control-sm"
                                                        name="keterangan_{{ $field }}"
                                                        placeholder="Wajib diisi jika Tidak OK" data-required-when-not-ok>
                                                </div>

                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach

                            <h6 class="fw-bold text-primary mb-3">Transmisi Brake Drive shaft</h6>

                            @foreach (array_chunk($transmisiBrakeDriveShaft, 2, true) as $row)
                                <div class="row g-3 mb-3">
                                    @foreach ($row as $field => $label)
                                        <div class="col-md-6 col-12">
                                            <div class="card shadow-sm item-card p-3 item-row"
                                                data-field="{{ $field }}">

                                                <label class="form-label fw-semibold" data-label="{{ $field }}">
                                                    {{ $label }}
                                                </label>

                                                <div class="btn-group btn-group-sm w-100">
                                                    <input type="radio" class="btn-check status-radio"
                                                        name="{{ $field }}" value="1"
                                                        id="{{ $field }}_ok">
                                                    <label class="btn btn-outline-success"
                                                        for="{{ $field }}_ok">OK</label>

                                                    <input type="radio" class="btn-check status-radio"
                                                        name="{{ $field }}" value="0"
                                                        id="{{ $field }}_ng">
                                                    <label class="btn btn-outline-danger"
                                                        for="{{ $field }}_ng">Tidak
                                                        OK</label>
                                                </div>

                                                <div class="keterangan-wrapper d-none mt-2">
                                                    <input type="text" class="form-control form-control-sm"
                                                        name="keterangan_{{ $field }}"
                                                        placeholder="Wajib diisi jika Tidak OK" data-required-when-not-ok>
                                                </div>

                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach


                            <h6 class="fw-bold text-primary mb-3">Hydraulic</h6>

                            @foreach (array_chunk($hydraulic, 2, true) as $row)
                                <div class="row g-3 mb-3">
                                    @foreach ($row as $field => $label)
                                        <div class="col-md-6 col-12">
                                            <div class="card shadow-sm item-card p-3 item-row"
                                                data-field="{{ $field }}">

                                                <label class="form-label fw-semibold" data-label="{{ $field }}">
                                                    {{ $label }}
                                                </label>

                                                <div class="btn-group btn-group-sm w-100">
                                                    <input type="radio" class="btn-check status-radio"
                                                        name="{{ $field }}" value="1"
                                                        id="{{ $field }}_ok">
                                                    <label class="btn btn-outline-success"
                                                        for="{{ $field }}_ok">OK</label>

                                                    <input type="radio" class="btn-check status-radio"
                                                        name="{{ $field }}" value="0"
                                                        id="{{ $field }}_ng">
                                                    <label class="btn btn-outline-danger"
                                                        for="{{ $field }}_ng">Tidak
                                                        OK</label>
                                                </div>

                                                <div class="keterangan-wrapper d-none mt-2">
                                                    <input type="text" class="form-control form-control-sm"
                                                        name="keterangan_{{ $field }}"
                                                        placeholder="Wajib diisi jika Tidak OK" data-required-when-not-ok>
                                                </div>

                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach

                            <h6 class="fw-bold text-primary mb-3">General</h6>

                            @foreach (array_chunk($general, 2, true) as $row)
                                <div class="row g-3 mb-3">
                                    @foreach ($row as $field => $label)
                                        <div class="col-md-6 col-12">
                                            <div class="card shadow-sm item-card p-3 item-row"
                                                data-field="{{ $field }}">

                                                <label class="form-label fw-semibold" data-label="{{ $field }}">
                                                    {{ $label }}
                                                </label>

                                                <div class="btn-group btn-group-sm w-100">
                                                    <input type="radio" class="btn-check status-radio"
                                                        name="{{ $field }}" value="1"
                                                        id="{{ $field }}_ok">
                                                    <label class="btn btn-outline-success"
                                                        for="{{ $field }}_ok">OK</label>

                                                    <input type="radio" class="btn-check status-radio"
                                                        name="{{ $field }}" value="0"
                                                        id="{{ $field }}_ng">
                                                    <label class="btn btn-outline-danger"
                                                        for="{{ $field }}_ng">Tidak
                                                        OK</label>
                                                </div>

                                                <div class="keterangan-wrapper d-none mt-2">
                                                    <input type="text" class="form-control form-control-sm"
                                                        name="keterangan_{{ $field }}"
                                                        placeholder="Wajib diisi jika Tidak OK" data-required-when-not-ok>
                                                </div>

                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        @endif

                        {{-- Korektif --}}
                        <div class="row mt-4">
                            <div class="col-md-12">
                                <label class="form-label">Tindakan Korektif</label>
                                <textarea class="form-control" name="korektif" rows="3"></textarea>
                            </div>
                        </div>

                        {{-- Kebutuhan Material --}}
                        <div class="row mt-4">
                            <div class="col-md-12">
                                <label class="form-label">Kebutuhan Material</label>
                                <table class="table table-bordered" id="materialTable">
                                    <thead class="table-light text-no-wrap">
                                        <tr>
                                            <th style="width: 20%">MID</th>
                                            <th>Deskripsi</th>
                                            <th style="width: 15%">Jumlah</th>
                                            <th class="text-center" style="width: 10%">
                                                <button type="button" class="btn btn-sm btn-primary" id="addRow">
                                                    +
                                                </button>
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    </tbody>
                                </table>

                            </div>
                        </div>

                        {{-- Penggantian Material --}}
                        <div class="row mt-4">
                            <div class="col-md-12">
                                <label class="form-label">Penggantian Material</label>
                                <table class="table table-bordered" id="replacementTable">
                                    <thead class="table-light text-no-wrap">
                                        <tr>
                                            <th style="width: 20%">MID</th>
                                            <th>Deskripsi</th>
                                            <th style="width: 15%">Jumlah</th>
                                            <th class="text-center" style="width: 10%">
                                                <button type="button" class="btn btn-sm btn-primary"
                                                    id="addReplacementRow">
                                                    +
                                                </button>
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    </tbody>
                                </table>

                            </div>
                        </div>

                        {{-- BUTTON --}}
                        <div class="text-end mt-4">
                            <button type="button" id="btn-reset" class="btn btn-outline-danger me-2">
                                Reset
                            </button>
                            <button type="submit" id="btn-submit" class="btn btn-primary">
                                Simpan
                            </button>
                        </div>

                    </form>

                </div>
            </div>
        </div>
    </div>

    {{-- Modal TTD --}}
    <div class="modal fade" id="modalTtd" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Tanda Tangan Teknisi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center">
                    <img src="{{ asset('storage/mtc/ttd/ttd_teknisi.jpeg') }}"
                        style="max-width: 100%; border: 1px solid #ccc;">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-primary" id="btnSaveTtd">
                        Simpan & Kirim
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Pilih Approver --}}
    <div class="modal fade" id="modalApprover" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Pilih Approver</h5>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Staff Engineering</label>
                        <select class="form-select" id="staffDropdown">
                            <option value="">Pilih staff</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">User MT/MTC</label>
                        <select class="form-select" id="userDropdown">
                            <option value="">Pilih user</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" id="btnSelectApprover">Lanjut</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            flatpickr("#waktu_mulai", {
                enableTime: true,
                noCalendar: true,
                dateFormat: "H:i",
                time_24hr: true,
                minuteIncrement: 1,
            });

            flatpickr("#waktu_selesai", {
                enableTime: true,
                noCalendar: true,
                dateFormat: "H:i",
                time_24hr: true,
                minuteIncrement: 1,
            });
            let index = 0;
            let replacementIndex = 0;
            $('#mesin_id').on('change', function() {
                const selected = $(this).find(':selected');

                const lokasi = selected.data('lokasi') || '';
                const departemen = selected.data('departemen') || '';
                const kodeMesin = selected.data('kode-mesin') || '';
                const isOff = selected.data('is-off') == '1' || selected.data('is-off') === true;
                const namaMesin = selected.text().trim();

                $('input[name="kode_mesin"]').val(kodeMesin);
                $('input[name="lokasi"]').val(lokasi);
                $('input[name="departemen"]').val(departemen);

                if (isOff) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Perhatian: Mesin Masih OFF',
                        html: `Mesin <b>${namaMesin}</b> saat ini masih terjadi <b>OFF</b>.<br><br>Jika ingin melanjutkan pengisian form untuk mesin ini, paket maintenance akan otomatis diatur ke <b>Off</b>.`,
                        showCancelButton: true,
                        confirmButtonText: 'Lanjut Isi (Paket Off)',
                        cancelButtonText: 'Batal',
                        confirmButtonColor: '#ffc107',
                        cancelButtonColor: '#6c757d',
                        allowOutsideClick: false
                    }).then((result) => {
                        if (result.isConfirmed) {
                            $('select[name="paket"]').val('Off').trigger('change');
                        } else {
                            $('#mesin_id').val('').trigger('change.select2');
                            $('input[name="lokasi"]').val('');
                            $('input[name="departemen"]').val('');
                            $('input[name="kode_mesin"]').val('');
                        }
                    });
                }

            });
            $('#mesin_id').select2({
                placeholder: 'Cari nama mesin / lokasi...',
                allowClear: true,
                width: '100%',
                templateResult: function(data) {
                    if (!data.id) return data.text;
                    const isOff = $(data.element).data('is-off') == '1';
                    const offBadge = isOff ? ' <span class="badge bg-danger ms-1">OFF</span>' : '';
                    return $('<span><b>' + data.text.split(' - ')[0] + '</b>' + offBadge +
                        '<br><small>' + data.text
                        .split(' - ')[1] + '</small></span>');
                }
            });

            $('select[name="paket"]').on('change', function() {
                const val = $(this).val();

                if (val === 'Korektif') {
                    $('#tanggal_selesai_wrapper').removeClass('d-none');
                    $('input[name="tanggal_selesai"]').attr('required', true);

                    // 🔥 Ubah label
                    $('#label_tanggal').html('Tanggal Mulai <span class="text-danger">*</span>');

                } else {
                    $('#tanggal_selesai_wrapper').addClass('d-none');
                    $('input[name="tanggal_selesai"]')
                        .val('')
                        .removeAttr('required');

                    // 🔥 Balikin ke default
                    $('#label_tanggal').html('Tanggal <span class="text-danger">*</span>');
                }

                // Field Paket Off: Waktu Selesai tidak required
                if (val === 'Off') {
                    $('#waktu_selesai').removeAttr('required');
                    $('#label_waktu_selesai').html('Waktu Selesai');
                } else {
                    $('#waktu_selesai').attr('required', true);
                    $('#label_waktu_selesai').html('Waktu Selesai <span class="text-danger">*</span>');
                }

                // Cek jika mesin berstatus Off tetapi user mencoba mengubah ke paket lain
                const selectedMesin = $('#mesin_id').find(':selected');
                const isMesinOff = selectedMesin.data('is-off') == '1' || selectedMesin.data('is-off') ===
                    true;

                if (isMesinOff && val !== 'Off' && val !== '') {
                    Swal.fire({
                        icon: 'question',
                        title: 'Konfirmasi Perubahan Paket',
                        html: `Mesin ini saat ini masih berstatus <b>OFF</b>.<br>Mengubah paket ke <b>${val}</b> akan mengakhiri status OFF mesin ini. Apakah Anda yakin?`,
                        showCancelButton: true,
                        confirmButtonText: 'Ya, Lanjut Ubah',
                        cancelButtonText: 'Batal (Tetap Off)',
                        confirmButtonColor: '#3085d6',
                        cancelButtonColor: '#6c757d',
                        allowOutsideClick: false
                    }).then((res) => {
                        if (!res.isConfirmed) {
                            $('select[name="paket"]').val('Off').trigger('change');
                        }
                    });
                }
            });


            $(document).on('click', '.status-radio', function() {
                const $this = $(this);
                if ($this.data('waschecked') === true) {
                    this.checked = false;
                    $this.data('waschecked', false);
                    $this.trigger('change');
                } else {
                    $(`input[name="${this.name}"]`).data('waschecked', false);
                    $this.data('waschecked', true);
                }
            });

            $('.status-radio:checked').each(function() {
                $(this).data('waschecked', true);
            });

            $('.status-radio').on('change', function() {
                const $row = $(this).closest('.item-row');
                const isOk = $row.find('input[value="1"]').is(':checked');
                const isNg = $row.find('input[value="0"]').is(':checked');
                const $ket = $row.find('.keterangan-wrapper input');

                if (isNg) {
                    $row.addClass('not-ok').removeClass('is-ok');
                    $row.find('.keterangan-wrapper').removeClass('d-none');
                    $ket.attr('required', true).attr('placeholder', 'Wajib diisi jika Tidak OK');
                } else if (isOk) {
                    $row.removeClass('not-ok').addClass('is-ok');
                    $row.find('.keterangan-wrapper').removeClass('d-none');
                    $ket.removeClass('is-invalid').removeAttr('required').attr('placeholder',
                        'Keterangan tambahan (opsional)');
                } else {
                    $row.removeClass('not-ok is-ok');
                    $row.find('.keterangan-wrapper').addClass('d-none');
                    $ket.val('').removeClass('is-invalid').removeAttr('required');
                }


            });

            function collectNotOkDetails() {
                const details = [];

                $('.item-row').each(function() {
                    const $row = $(this);
                    const isOk = $row.find('input[value="1"]').is(':checked');
                    const isNg = $row.find('input[value="0"]').is(':checked');
                    if (!isOk && !isNg) return;

                    const label = $row.find('label.form-label').data('label');
                    const keterangan = ($row.find('input[name^="keterangan_"]').val() || '').trim();

                    if (keterangan) {
                        details.push(`${label}: ${keterangan}`);
                    }
                });

                if (details.length === 0) return '';

                return details.join(" | ");
            }

            function initMidSelect2(element) {
                $(element).select2({
                    theme: 'bootstrap-5',
                    placeholder: 'Cari MID / Nama Barang...',
                    allowClear: true,
                    width: '100%',
                    ajax: {
                        url: 'http://10.11.10.130:8087/api/wsp/barang',
                        dataType: 'json',
                        delay: 250,
                        data: function(params) {
                            return {
                                q: params.term
                            };
                        },
                        processResults: function(response) {
                            return {
                                results: response.data.map(function(item) {
                                    return {
                                        id: item.mid_barang,
                                        text: item.mid_barang + ' - ' + item.nama_barang,
                                        nama_barang: item.nama_barang,
                                        uom: item.uom || '',
                                        qty: item.latest_stock?.qty_soh ?? 0
                                    };
                                })
                            };
                        },
                        cache: true
                    },
                    templateResult: function(data) {
                        if (!data.id) return data.text;

                        return $(`
                            <div>
                                <div class="d-flex justify-content-between">
                                    <span class="fw-bold">${data.id}</span>
                                    <span class="badge bg-primary">${data.qty ?? 0}</span>
                                </div>
                                <div class="text-muted small">${data.nama_barang}</div>
                            </div>
                        `);
                    },
                    templateSelection: function(data) {
                        return data.id || data.text;
                    }
                }).on('select2:select', function(e) {
                    const data = e.params.data;
                    $(this).closest('tr').find('input[name*="[desc]"]').val(data.nama_barang);
                    $(this).closest('tr').find('input[name*="[uom]"]').val(data.uom || '');
                    $(this).closest('tr').find('input[name*="[qty]"]').prop('required', true);
                }).on('select2:clear select2:unselect', function(e) {
                    $(this).closest('tr').find('input[name*="[desc]"]').val('');
                    $(this).closest('tr').find('input[name*="[uom]"]').val('');
                    $(this).closest('tr').find('input[name*="[qty]"]').val('').prop('required', false);
                });
            }

            // Initialize existing rows
            initMidSelect2('.mid-select2');

            $('#addRow').on('click', function() {
                let row = `
                    <tr>
                        <td>
                            <select name="materials[${index}][mid]" class="form-control form-control-sm mid-select2"></select>
                            <input type="hidden" name="materials[${index}][uom]" class="material-uom">
                        </td>
                        <td>
                            <input type="text" name="materials[${index}][desc]" class="form-control form-control-sm">
                        </td>
                        <td>
                            <input type="number" step="any" min="0" name="materials[${index}][qty]" class="form-control form-control-sm">
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-danger removeRow">×</button>
                        </td>
                    </tr>
                `;

                const $row = $(row);
                $('#materialTable tbody').append($row);
                initMidSelect2($row.find('.mid-select2'));
                index++;
            });

            $('#addReplacementRow').on('click', function() {
                let row = `
                    <tr>
                        <td>
                            <select name="replacements[${replacementIndex}][mid]" class="form-control form-control-sm mid-select2"></select>
                            <input type="hidden" name="replacements[${replacementIndex}][uom]" class="replacement-uom">
                        </td>
                        <td>
                            <input type="text" name="replacements[${replacementIndex}][desc]" class="form-control form-control-sm">
                        </td>
                        <td>
                            <input type="number" step="any" min="0" name="replacements[${replacementIndex}][qty]" class="form-control form-control-sm">
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-danger removeRow">×</button>
                        </td>
                    </tr>
                `;

                const $row = $(row);
                $('#replacementTable tbody').append($row);
                initMidSelect2($row.find('.mid-select2'));
                replacementIndex++;
            });

            $(document).on('click', '.removeRow', function() {
                $(this).closest('tr').remove();
            });
            // End Kebutuhan & Penggantian Material

            $('#btn-reset').on('click', function() {
                Swal.fire({
                    title: 'Reset Form?',
                    text: 'Semua isian akan dikosongkan',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, reset',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        resetFormMotorPump();
                    }
                });
            });

            function resetFormMotorPump() {
                const $form = $('#form-mtc-diesel-engine');

                $form[0].reset();
                $('.status-radio').data('waschecked', false);

                $form.find('select').each(function() {
                    if ($(this).hasClass('select2-hidden-accessible')) {
                        $(this).val(null).trigger('change');
                    }
                });
                $('#tanggal_selesai_wrapper').addClass('d-none');
                $('input[name="tanggal_selesai"]').val('').removeAttr('required');
                // Reset UI checklist
                $('.keterangan-wrapper').addClass('d-none');
                $('.status-label-default').removeClass('d-none');
                $('.item-row').removeClass('not-ok is-ok');
                $('.is-invalid').removeClass('is-invalid');

                $('#materialTable tbody').empty();
                index = 0;
                $('#replacementTable tbody').empty();
                replacementIndex = 0;


            }

            // Tanda Tangan

            let pendingFormData = null;
            let selectedStaff = null;
            let selectedUser = null;

            $('#form-mtc-diesel-engine').on('submit', function(e) {
                e.preventDefault();

                // Validate material & replacements rows
                let isValid = true;
                $('#materialTable tbody tr, #replacementTable tbody tr').each(function() {
                    const midSelect = $(this).find('.mid-select2');
                    const qtyInput = $(this).find('input[name*="[qty]"]');

                    if (midSelect.length > 0) {
                        const midVal = midSelect.val();
                        const qtyVal = qtyInput.val();

                        if (!midVal || !qtyVal || qtyVal <= 0) {
                            isValid = false;
                            midSelect.next('.select2-container').find('.select2-selection')
                                .addClass('is-invalid');
                            qtyInput.addClass('is-invalid');
                        } else {
                            midSelect.next('.select2-container').find('.select2-selection')
                                .removeClass('is-invalid');
                            qtyInput.removeClass('is-invalid');
                        }
                    }
                });

                if (!isValid) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Validasi Gagal',
                        text: 'Harap isi semua item MID dan Qty pada material/penggantian yang telah Anda tambahkan.'
                    });
                    return false;
                }

                pendingFormData = new FormData(this);
                $('#modalApprover').modal('show');

                const selectedDept = ($('input[name="departemen"]').val() || $('#mesin_id').find(':selected').data('departemen') || '').trim();
                $.get('/api/mtc/users/approvers', { departemen: selectedDept, eng_staff: 1 }, function(res) {
                    const $staffDropdown = $('#staffDropdown');
                    $staffDropdown.empty().append('<option value="">Pilih staff</option>');
                    (res.staff_eng || res.staff || []).forEach(u => {
                        $staffDropdown.append(
                            `<option value="${u.id}">${u.username}</option>`);
                    });
                    selectedStaff = null;

                    const $userDropdown = $('#userDropdown');
                    $userDropdown.empty().append('<option value="">Pilih user</option>');
                    const deptUsers = res.user || [];
                    if (deptUsers.length === 0) {
                        $userDropdown.append(`<option value="" disabled>Tidak ada user ber-permission${selectedDept ? ' di dept ' + selectedDept : ''}</option>`);
                    } else {
                        deptUsers.forEach(u => {
                            const deptTxt = u.departemen ? ` (${u.departemen})` : '';
                            $userDropdown.append(
                                `<option value="${u.id}">${u.username}${deptTxt}</option>`
                            );
                        });
                    }
                    selectedUser = null;
                });
            });

            $(document).on('change', '#staffDropdown', function() {
                selectedStaff = $(this).val() || null;
            });

            $(document).on('change', '#userDropdown', function() {
                selectedUser = $(this).val() || null;
            });

            $('#btnSelectApprover').on('click', function() {
                if (!selectedStaff || !selectedUser) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Pilih approver',
                        text: 'Pilih staff dan user MT/MTC terlebih dahulu'
                    });
                    return;
                }
                pendingFormData.append('staff_id', selectedStaff);
                pendingFormData.append('user_id', selectedUser);
                $('#modalApprover').modal('hide');
                $('#modalTtd').modal('show');
            });

            $('#btnSaveTtd').on('click', function() {
                const keterangan = collectNotOkDetails();
                pendingFormData.append('ttd_path', 'mtc/ttd/ttd_teknisi.jpeg');
                if (keterangan) {
                    pendingFormData.append('keterangan', keterangan);
                }
                pendingFormData.delete('_token');
                pendingFormData.append('_token', $('meta[name="csrf-token"]').attr('content'));
                $('#modalTtd').modal('hide');
                submitFinalForm(pendingFormData);
            });

            function submitFinalForm(formData) {
                const $btn = $('#btn-submit');
                $btn.prop('disabled', true);

                $.ajax({
                    url: "{{ route('mtc.diesel-engine.store') }}",
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message,
                            timer: 2000,
                            showConfirmButton: false
                        }).then(() => {
                            resetFormMotorPump();
                        });
                    },
                    error: function(xhr) {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: xhr.responseJSON?.message || 'Terjadi kesalahan'
                        });
                    },
                    complete: function() {
                        $btn.prop('disabled', false);
                    }
                });
            }
        });
    </script>
@endsection
