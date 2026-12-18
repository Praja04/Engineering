@extends('layouts.app')

@section('title', ' Form Check Mtc Sipil')

@section('styles')
    <style>
        .item-card.not-ok {
            background-color: rgba(220, 53, 69, 0.05);
            border-color: #dc3545;
        }

        .kondisi-btn {
            cursor: pointer;
            font-weight: 600;
            transition: all 0.2s;
        }

        .kondisi-btn.active {
            color: #fff !important;
        }

        .kondisi-btn.active.btn-outline-success {
            background: #198754;
            border-color: #198754;
        }

        .kondisi-btn.active.btn-outline-danger {
            background: #dc3545;
            border-color: #dc3545;
        }

        /* Mobile friendly */
        @media (max-width: 576px) {
            .kondisi-btn {
                padding: 0.75rem 0;
                font-size: 1.1rem;
            }

            .card-header small {
                font-size: 0.85rem;
            }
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

        .keterangan-wrapper {
            height: 0;
            overflow: hidden;
            transition: height 0.3s ease;
            margin: 0 !important;
            padding: 0 !important;
        }

        .item-card.not-ok .keterangan-wrapper,
        .item-card.is-ok .keterangan-wrapper {
            height: auto;
            margin: 0.5rem 0 !important;
            padding: 0 !important;
        }

        .kondisi-radio:checked+.kondisi-btn {
            color: #fff;
        }

        .kondisi-radio[value="1"]:checked+.kondisi-btn {
            background-color: #198754;
            border-color: #198754;
        }

        .kondisi-radio[value="0"]:checked+.kondisi-btn {
            background-color: #dc3545;
            border-color: #dc3545;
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
                    Form Check Maintenance Sipil
                </div>

                <div class="card-body">

                    <form id="form-mtc-sipil" method="POST">
                        @csrf

                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Tanggal
                                    <span class="text-danger">*</span></label>
                                <input type="date" name="tanggal" class="form-control"
                                    value="{{ old('tanggal', now()->toDateString()) }}">
                                @error('tanggal')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Waktu Mulai
                                    <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="waktu_mulai" id="waktu_mulai"
                                    placeholder="Pilih waktu" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Waktu Selesai</label>
                                <input type="text" class="form-control" name="waktu_selesai" id="waktu_selesai"
                                    placeholder="Pilih waktu">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Departemen
                                    <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="departemen" class="form-control bg-light"
                                    value="{{ old('departemen') }}" placeholder="Produksi" readonly>
                                @error('departemen')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Lokasi </label>
                                <input type="text" class="form-control bg-light" name="lokasi"
                                    value="{{ old('lokasi') }}" readonly>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Area
                                    <span class="text-danger">*</span>
                                </label>

                                <select name="area" id="area" class="form-control">
                                    <option value="" disabled selected>-- Pilih Area --</option>
                                    @foreach ($area as $item)
                                        <option value="{{ $item->nama_mesin }}" data-lokasi="{{ $item->lokasi }}"
                                            data-departemen="{{ $item->dept }}" data-kode-mesin="{{ $item->kode_mesin }}">
                                            {{ $item->nama_mesin }} {{ $item->kode_mesin ? "({$item->kode_mesin})" : '' }}
                                            - {{ $item->lokasi }}
                                        </option>
                                    @endforeach
                                </select>

                                @error('area')
                                    <div class=" text-danger small">{{ $message }}
                                    </div>
                                @enderror
                            </div>
                        </div>

                        {{-- error global dari withValidator (checklist) --}}
                        @error('checklist')
                            <div class="alert alert-danger py-2">{{ $message }}</div>
                        @enderror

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
                                                                name="{{ $field }}" placeholder="Nilai pengukuran">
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
                                $sipil = [
                                    'plumbing' => [
                                        'label' => 'Plumbing',
                                        'standar' => 'Tidak ada kebocoran dan mampet saluran air pada pipa',
                                    ],
                                    'plafon' => [
                                        'label' => 'Plafon',
                                        'standar' => 'Tidak berlubang, berjamur dan retakan pada plafon',
                                    ],
                                    'lantai' => [
                                        'label' => 'Lantai',
                                        'standar' => 'Tidak berlubang, retak, gompal dan jamur pada lantai',
                                    ],
                                    'dinding' => [
                                        'label' => 'Dinding',
                                        'standar' =>
                                            'Tidak ada dinding retak, gompal dan cat atau wallpaper (mengelupas, berjamur, kusam)',
                                    ],
                                    'jendela' => [
                                        'label' => 'Jendela',
                                        'standar' =>
                                            'Engsel berfungsi dengan baik, tidak ada retakan kaca atau cover, cat tidak kusam dan tulangan tidak cacat',
                                    ],
                                    'pintu' => [
                                        'label' => 'Pintu',
                                        'standar' =>
                                            'Engsel berfungsi dengan baik, tidak ada retakan kaca atau cover, cat tidak kusam dan tulangan tidak cacat',
                                    ],
                                    'rooling_fast_door' => [
                                        'label' => 'Rooling / Fast Door',
                                        'standar' => 'Suara halus, rel terlubrikasi, naik dan turun normal',
                                    ],
                                ];
                            @endphp

                            <h6 class="fw-bold text-primary mb-3 mt-4">Checklist Mtc Sipil</h6>

                            @foreach (array_chunk($sipil, 2, true) as $row)
                                <div class="row g-3 mb-3">
                                    @foreach ($row as $field => $item)
                                        <div class="col-md-6 col-12">
                                            <div class="card shadow-sm item-card p-3 item-row"
                                                data-field="{{ $field }}">

                                                {{-- Judul --}}
                                                <label class="form-label fw-semibold mb-1"
                                                    data-label="{{ $field }}">
                                                    {{ $item['label'] }}
                                                </label>

                                                {{-- Standar pemeliharaan --}}
                                                <div class="text-muted small mb-2">
                                                    {{ $item['standar'] }}
                                                </div>

                                                {{-- Radio --}}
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

                                                {{-- Keterangan --}}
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

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Rekomendasi</label>
                                <textarea class="form-control" name="rekomendasi" rows="3" value="{{ old('rekomendasi') }}"></textarea>
                                @error('rekomendasi')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Korektif</label>
                                <textarea class="form-control" name="korektif" rows="3" value="{{ old('korektif') }}"></textarea>
                                @error('korektif')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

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

                        <div id="clientError" class="alert alert-danger d-none py-2"></div>

                        <div class="d-flex gap-2 justify-content-end">
                            <button type="button" id="btnResetKondisi" class="btn btn-outline-danger">Reset</button>
                            <button type="submit" id="btn-submit" class="btn btn-primary">Simpan</button>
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
                        <label class="form-label">Staff Engineering 1</label>
                        <select class="form-select" id="staffDropdown">
                            <option value="">Pilih staff 1</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Staff Engineering 2</label>
                        <select class="form-select" id="staff2Dropdown">
                            <option value="">Pilih staff 2</option>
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
            let index = 0;
            let replacementIndex = 0;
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
            $('#area').on('change', function() {
                const selected = $(this).find(':selected');

                const lokasi = selected.data('lokasi') || '';
                const departemen = selected.data('departemen') || '';

                $('input[name="lokasi"]').val(lokasi);
                $('input[name="departemen"]').val(departemen);

            });
            $('#area').select2({
                placeholder: '-- Pilih Area / Gedung --',
                allowClear: true,
                width: '100%',
                templateResult: function(data) {
                    if (!data.id) return data.text;
                    return $('<span><b>' + data.text.split(' - ')[0] + '</b><br><small>' + data.text
                        .split(' - ')[1] + '</small></span>');
                }
            });



            $('input.status-radio:checked').each(function() {
                $(this).data('waschecked', true);
            });

            $('.status-radio').on('click', function() {
                var $this = $(this);
                if ($this.data('waschecked') === true) {
                    this.checked = false;
                    $this.data('waschecked', false);
                    $this.trigger('change');
                } else {
                    $('input[name="' + this.name + '"].status-radio').data('waschecked', false);
                    $this.data('waschecked', true);
                }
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
                                        uom: item.uom,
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
                    $(this).closest('tr').find('input[name*="[qty]"]').val('').prop('required', false);
                    $(this).closest('tr').find('input[name*="[uom]"]').val('');
                });
            }

            // Initialize existing rows
            initMidSelect2('.mid-select2');

            $('#addRow').on('click', function() {
                let row = `
                    <tr>
                        <td>
                            <select name="materials[${index}][mid]" class="form-control form-control-sm mid-select2"></select>
                        </td>
                        <td>
                            <input type="text" name="materials[${index}][desc]" class="form-control form-control-sm">
                        </td>
                        <td>
                            <input type="number" step="any" min="0" name="materials[${index}][qty]" class="form-control form-control-sm">
                            <input type="hidden" name="materials[${index}][uom]" value="">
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
                        </td>
                        <td>
                            <input type="text" name="replacements[${replacementIndex}][desc]" class="form-control form-control-sm">
                        </td>
                        <td>
                            <input type="number" step="any" min="0" name="replacements[${replacementIndex}][qty]" class="form-control form-control-sm">
                            <input type="hidden" name="replacements[${replacementIndex}][uom]" value="">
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

            $('#btnResetKondisi').on('click', function() {
                Swal.fire({
                    title: 'Reset Form?',
                    text: 'Semua isian akan dikosongkan',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, reset',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        resetFormSipil();
                    }
                });
            });

            function resetFormSipil() {
                const $form = $('#form-mtc-sipil');

                $form[0].reset();

                $form.find('select').each(function() {
                    if ($(this).hasClass('select2-hidden-accessible')) {
                        $(this).val(null).trigger('change');
                    }
                });

                $form.find('.status-radio').prop('checked', false).data('waschecked', false);
                $('.kondisi-btn').removeClass('active');
                $('.keterangan-wrapper').addClass('d-none').find('input').val('').removeAttr('required');
                $('.item-card').removeClass('not-ok is-ok');
                $('.is-invalid').removeClass('is-invalid');
                $('#materialTable tbody').empty();
                index = 0;
                $('#replacementTable tbody').empty();
                replacementIndex = 0;
                // updateRowState();
            }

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

            let pendingFormData = null;
            let selectedStaff = null;
            let selectedStaff2 = null;
            let selectedUser = null;

            $('#form-mtc-sipil').on('submit', function(e) {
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

                const selectedDept = ($('input[name="departemen"]').val() || $('#area').find(':selected')
                    .data('departemen') || '').trim();
                if (!selectedDept) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Area / Departemen Belum Dipilih',
                        text: 'Harap pilih Area terlebih dahulu agar daftar User approver sesuai departemen.'
                    });
                    return false;
                }

                pendingFormData = new FormData(this);

                $('#modalApprover').modal('show');

                $.get('/api/mtc/users/approvers', {
                    departemen: selectedDept,
                    eng_staff: 1,
                    external_user: 1
                }, function(res) {
                    const $staffDropdown = $('#staffDropdown');
                    const $staff2Dropdown = $('#staff2Dropdown');
                    const staff1List = res.staff_eng1 || res.staff || [];
                    const staff2List = res.staff_eng2 || res.staff || [];

                    $staffDropdown.empty().append('<option value="">Pilih staff 1</option>');
                    staff1List.forEach(u => {
                        $staffDropdown.append(
                            `<option value="${u.id}">${u.username}</option>`);
                    });

                    $staff2Dropdown.empty().append('<option value="">Pilih staff 2</option>');
                    staff2List.forEach(u => {
                        $staff2Dropdown.append(
                            `<option value="${u.id}">${u.username}</option>`);
                    });

                    selectedStaff = null;
                    selectedStaff2 = null;

                    if (staff1List.length > 0) {
                        selectedStaff = String(staff1List[0].id);
                        $staffDropdown.val(selectedStaff);
                    }

                    if (staff2List.length > 0) {
                        const pick2 = staff2List.find(u => String(u.id) !== selectedStaff) || staff2List[0];
                        selectedStaff2 = String(pick2.id);
                        $staff2Dropdown.val(selectedStaff2);
                    }

                    const $userDropdown = $('#userDropdown');
                    $userDropdown.empty().append('<option value="">Pilih user</option>');
                    const deptUsers = res.user || [];
                    if (deptUsers.length === 0) {
                        $userDropdown.append(
                            `<option value="" disabled>Tidak ada user ber-permission di dept ${selectedDept}</option>`
                            );
                    } else {
                        deptUsers.forEach(u => {
                            const deptTxt = u.is_external ?
                                ` (Portal ${u.departemen || 'Eksternal'})` :
                                (u.departemen ? ` (${u.departemen})` : '');
                            $userDropdown.append(
                                `<option value="${u.id}" data-source-app="${u.source_app || ''}" data-name="${u.username || ''}">${u.username}${deptTxt}</option>`
                            );
                        });
                    }
                    selectedUser = null;
                });
            });

            $(document).on('change', '#staffDropdown', function() {
                selectedStaff = $(this).val() || null;
            });

            $(document).on('change', '#staff2Dropdown', function() {
                selectedStaff2 = $(this).val() || null;
            });

            $(document).on('change', '#userDropdown', function() {
                selectedUser = $(this).val() || null;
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


            // Klik tombol pilih
            $('#btnSelectApprover').on('click', function() {
                if (!selectedStaff || !selectedStaff2 || !selectedUser) {
                    Swal.fire('Pilih Staff 1, Staff 2, dan User maintenance terlebih dahulu');
                    return;
                }

                if (selectedStaff === selectedStaff2) {
                    Swal.fire('Staff Engineering 1 dan Staff Engineering 2 tidak boleh user yang sama');
                    return;
                }

                pendingFormData.append('staff_id', selectedStaff);
                pendingFormData.append('staff_2_id', selectedStaff2);

                const $selectedUserOpt = $('#userDropdown').find(':selected');
                const extSourceApp = ($selectedUserOpt.data('source-app') || '').toString().trim();
                const extUserName = ($selectedUserOpt.data('name') || '').toString().trim();

                if (extSourceApp) {
                    pendingFormData.append('external_user_source_app', extSourceApp);
                    pendingFormData.append('external_user_id', selectedUser);
                    pendingFormData.append('external_user_name', extUserName);
                } else {
                    pendingFormData.append('user_id', selectedUser);
                }

                $('#modalApprover').modal('hide');
                $('#modalTtd').modal('show'); // lanjut modal TTD
            });




            function submitFinalForm(formData) {

                const $btn = $('#btn-submit');
                $btn.prop('disabled', true);
                $.ajax({
                    url: "{{ route('mtc.sipil.store') }}",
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
                            resetFormSipil();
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
