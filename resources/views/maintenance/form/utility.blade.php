@extends('layouts.app')

@section('title', ' Form Check Mtc Utility')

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

        /* Hilangkan background kotak besar */
        .flatpickr-time .numInputWrapper {
            background: transparent !important;
            border: none !important;
        }

        /* Hilangkan background saat aktif (yang biru itu) */
        .flatpickr-time .numInputWrapper input {
            background: transparent !important;
        }

        /* Override highlight biru */
        .flatpickr-time input.flatpickr-hour,
        .flatpickr-time input.flatpickr-minute {
            background: transparent !important;
            box-shadow: none !important;
        }

        /* Saat focus jangan jadi biru blok */
        .flatpickr-time input:focus {
            background: transparent !important;
            box-shadow: none !important;
        }
    </style>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">

@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            <div class="card shadow border-0">
                <div class="card-header bg-primary text-white fw-bold">
                    Form Check Maintenance Utility
                </div>

                <div class="card-body">

                    <form id="form-mtc-utility">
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
                                {{-- <input type="text" class="form-control" name="nama_mesin" required> --}}
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" id="label_tanggal">
                                    Tanggal <span class="text-danger">*</span>
                                </label>
                                <input type="date" class="form-control" name="tanggal" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label"> Waktu Mulai <span class="text-danger">*</span></label>
                                <input type="text" id="waktu_mulai" name="waktu_mulai" class="form-control" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" id="label_waktu_selesai"> Waktu Selesai <span
                                        class="text-danger">*</span></label>
                                <input type="text" id="waktu_selesai" name="waktu_selesai" class="form-control"
                                    placeholder="Pilih waktu" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Kode Mesin </label>
                                <input type="text" class="form-control bg-light" name="kode_mesin" readonly>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Lokasi </label>
                                <input type="text" class="form-control bg-light" name="lokasi" readonly>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Departemen </label>
                                <input type="text" class="form-control bg-light" name="departemen" readonly>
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
                                                        <div class="mt-2">
                                                            <input type="text" class="form-control form-control-sm"
                                                                name="keterangan_{{ $field }}"
                                                                placeholder="Catatan tambahan">
                                                        </div>
                                                    @else
                                                        <input type="text" class="form-control form-control-sm"
                                                            name="{{ $field }}"
                                                            placeholder="Catatan / keterangan">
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
                                $coolingTower = [
                                    'cleaning_saringan_cooling_tower' => 'Cleaning Saringan Bak Cooling Tower',
                                    'cleaning_unit_cooling_tower' => 'Cleaning Unit Cooling Tower',
                                    'cleaning_bak_cooling_tower' => 'Cleaning Bak Cooling Tower',
                                ];

                                $ro = [
                                    'check_sensor_tank_farm_ro_produk' => 'Check Sensor Tank Farm RO Produk',
                                    'cleaning_flow_rate_mmf_1' => 'Cleaning Flow Rate MMF #1',
                                    'cleaning_flow_rate_mmf_2' => 'Cleaning Flow Rate MMF #2',
                                    'cleaning_flow_rate_ro_produk' => 'Cleaning Flow Rate RO Produk',
                                    'cleaning_flow_rate_ro_reject' => 'Cleaning Flow Rate RO Reject',
                                    'penggantian_micron_filter_cip' => 'Penggantian Micron Filter CIP',
                                    'penggantian_micron_filter_makeup_water' =>
                                        'Penggantian Micron Filter Make Up Water',
                                    'cleaning_cip_tank' => 'Cleaning CIP Tank',
                                    'cip_membrane_reverse_osmosis' => 'CIP Membrane Reverse Osmosis',
                                    'check_fungsi_valve' => 'Check Fungsi Valve',
                                    'cleaning_unit_ro_mesin' => 'Cleaning Unit RO Mesin',
                                ];

                                $compressor = [
                                    'sirkulasi_phe_aq55vsd' => 'Sirkulasi PHE AQ55VSD',
                                    'penggantian_air_ro_aq55vsd' => 'Penggantian Air RO AQ55VSD',
                                    'cleaning_compressor_aq55vsd' => 'Cleaning Compressor AQ55VSD',
                                    'cleaning_jalur_cooling_aq55vsd' => 'Cleaning Jalur Cooling AQ55VSD',
                                    'cleaning_dryer_fd185' => 'Cleaning Dryer FD185',
                                    'cleaning_compressor_ga37' => 'Cleaning Compressor GA37',
                                    'cleaning_dryer_fd120' => 'Cleaning Dryer FD120',
                                    'lubrikasi_motor_compressor_aq55vsd' => 'Lubrikasi Motor Compressor AQ55VSD',
                                    'cleaning_compressor_sm55' => 'Cleaning Compressor SM55',
                                ];

                                $tankFarm = [
                                    'cleaning_sensor_level_tank_farm' => 'Cleaning Sensor Level Tank Farm',
                                    'cleaning_sensor_level_fresh_water_menara' =>
                                        'Cleaning Sensor Level Fresh Water Menara',
                                    'cleaning_sensor_level_ro_reject_menara' =>
                                        'Cleaning Sensor Level RO Reject Menara',
                                    'cleaning_sensor_level_intermediate' => 'Cleaning Sensor Level Intermediate',
                                ];

                                $boiler = [
                                    'check_safety_valve' => 'Check Safety Valve',
                                    'cleaning_level_gauge' => 'Cleaning Level Gauge',
                                    'cleaning_level_transmitter' => 'Cleaning Level Transmitter',
                                    'check_pressure_transmitter' => 'Check Pressure Transmitter',
                                    'check_temperature_transmitter' => 'Check Temperature Transmitter',
                                    'cleaning_sensor_o2_co2' => 'Cleaning Sensor O2 & CO2',
                                    'check_chaingrate' => 'Check Chaingrate',
                                    'check_ruang_bakar' => 'Check Ruang Bakar',
                                    'check_back_chamber' => 'Check Back Chamber',
                                    'check_guillotine' => 'Check Guillotine',
                                    'check_wet_ash_conveyor' => 'Check Wet Ash Conveyor',
                                    'check_bottom_ash_conveyor' => 'Check Bottom Ash Conveyor',
                                    'check_conveyor_batu_bara' => 'Check Conveyor Batu Bara',
                                    'check_feeder' => 'Check Feeder',
                                    'cleaning_bak_wet_ash_conveyor' => 'Cleaning Bak Wet Ash Conveyor',
                                    'check_feed_tank' => 'Check Feed Tank',
                                ];

                                $wwtp = [
                                    'check_line_limbah' => 'Check Line Limbah',
                                    'check_line_chemical' => 'Check Line Chemical',
                                    'check_tangki_kotak' => 'Check Tangki Kotak',
                                    'check_tangki_bulat' => 'Check Tangki Bulat',
                                ];
                            @endphp

                            <h6 class="fw-bold text-primary mb-3">Cooling Tower</h6>

                            @foreach (array_chunk($coolingTower, 2, true) as $row)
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

                            <h6 class="fw-bold text-primary mb-3">RO</h6>

                            @foreach (array_chunk($ro, 2, true) as $row)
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

                            <h6 class="fw-bold text-primary mb-3">Compressor</h6>

                            @foreach (array_chunk($compressor, 2, true) as $row)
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

                            <h6 class="fw-bold text-primary mb-3">Tank Farm</h6>

                            @foreach (array_chunk($tankFarm, 2, true) as $row)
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

                            <h6 class="fw-bold text-primary mb-3">Boiler</h6>

                            @foreach (array_chunk($boiler, 2, true) as $row)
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

                            <h6 class="fw-bold text-primary mb-3">WWTP</h6>

                            @foreach (array_chunk($wwtp, 2, true) as $row)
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
                        <div class="d-flex gap-2 justify-content-end mt-4">
                            <button type="button" id="btn-reset" class="btn btn-outline-danger">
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
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script>
        $(document).ready(function() {
            let index = 0;
            let replacementIndex = 0;
            flatpickr("#waktu_mulai", {
                enableTime: true,
                noCalendar: true,
                dateFormat: "H:i", // 24 jam
                time_24hr: true // ⬅️ ini yang bikin 00–23
            });

            flatpickr("#waktu_selesai", {
                enableTime: true,
                noCalendar: true,
                dateFormat: "H:i", // 24 jam
                time_24hr: true // ⬅️ ini yang bikin 00–23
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
                            $('input[name="kode_mesin"]').val('');
                            $('input[name="lokasi"]').val('');
                            $('input[name="departemen"]').val('');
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

            // Kebutuhan Material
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

            // Penggantian Material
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
                        resetFormUtility();
                    }
                });
            });

            function resetFormUtility() {
                const $form = $('#form-mtc-utility');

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

            let pendingFormData = null;
            let selectedStaff = null;
            let selectedUser = null;

            $('#form-mtc-utility').on('submit', function(e) {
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

                // Load staff & user maintenance dari API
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
                selectedStaff = $(this).val();
            });

            $(document).on('change', '#userDropdown', function() {
                selectedUser = $(this).val();
            });
            // Klik tombol pilih
            $('#btnSelectApprover').on('click', function() {
                if (!selectedStaff || !selectedUser) {
                    Swal.fire('Pilih staff dan user maintenance terlebih dahulu');
                    return;
                }

                pendingFormData.append('staff_id', selectedStaff);
                pendingFormData.append('user_id', selectedUser);

                $('#modalApprover').modal('hide');
                $('#modalTtd').modal('show'); // lanjut modal TTD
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
                    url: "{{ route('mtc.utility.store') }}",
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
                            resetFormUtility();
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
