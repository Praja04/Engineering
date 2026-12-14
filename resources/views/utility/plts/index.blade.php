@extends('layouts.app')

@section('title', 'Operasional PLTS')

@section('styles')
    <style>
        .plts-stat-card {
            border-radius: 12px;
            border-left: 3px solid transparent !important;
            transition: transform 0.16s ease, box-shadow 0.16s ease;
        }
        .plts-stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08) !important;
        }
        .plts-stat-pv       { border-left-color: #10b981 !important; }
        .plts-stat-purchase { border-left-color: #2563eb !important; }
        .plts-stat-feedin   { border-left-color: #f59e0b !important; }
        .plts-stat-load     { border-left-color: #7c3aed !important; }

        .plts-kpi-num {
            font-size: 1.45rem;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            line-height: 1.2;
        }

        .plts-dropzone {
            border: 2px dashed rgba(37, 99, 235, 0.35);
            border-radius: 12px;
            padding: 28px 20px;
            text-align: center;
            background: rgba(37, 99, 235, 0.03);
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .plts-dropzone:hover,
        .plts-dropzone.dragover {
            border-color: #2563eb;
            background: rgba(37, 99, 235, 0.08);
        }
        .plts-num {
            font-variant-numeric: tabular-nums;
        }
    </style>
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid pb-5">

            {{-- HEADER --}}
            <div class="d-flex align-items-start justify-content-between flex-wrap gap-3 mb-4">
                <div>
                    <span class="badge rounded-pill bg-success-subtle text-success border border-success-subtle px-3 py-1 fw-bold text-uppercase"
                        style="font-size: 11px; letter-spacing: 0.06em;">
                        Operasional Utility &bull; Power House
                    </span>
                    <h3 class="fw-bold fs-3 mb-1 mt-2" style="letter-spacing: -0.4px;">
                        Operasional PLTS (Solar PV)
                    </h3>
                    <p class="text-muted small mb-0">
                        Input manual atau upload Excel data harian <strong>PV</strong>, <strong>Energy Purchase</strong>, <strong>Feed-in</strong>, dan <strong>Load</strong> (terintegrasi ke KPI PLTS Dashboard Machine Utility).
                    </p>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <a href="{{ route('plts.download-template') }}" class="btn btn-outline-success btn-sm px-3 py-2 fw-semibold">
                        <i class="mdi mdi-file-excel-outline me-1"></i> Download Template Excel
                    </a>
                </div>
            </div>

            {{-- SUMMARY KPI CARDS --}}
            <div class="row g-3 mb-4">
                <div class="col-xl-3 col-md-6">
                    <div class="card border-0 shadow-sm h-100 plts-stat-card plts-stat-pv">
                        <div class="card-body p-3 px-4">
                            <div class="d-flex align-items-start justify-content-between">
                                <div>
                                    <span class="text-muted text-uppercase fw-semibold" style="font-size: 11px;">Total PV (kWh)</span>
                                    <div class="plts-kpi-num text-success mt-2" id="sumPv">0</div>
                                    <div class="text-muted mt-1" style="font-size: 11px;"><span id="sumDays">0</span> hari data pada periode</div>
                                </div>
                                <div class="avatar-sm rounded-3 bg-success-subtle text-success d-flex align-items-center justify-content-center" style="width:42px;height:42px;">
                                    <i class="mdi mdi-solar-power-variant fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="card border-0 shadow-sm h-100 plts-stat-card plts-stat-purchase">
                        <div class="card-body p-3 px-4">
                            <div class="d-flex align-items-start justify-content-between">
                                <div>
                                    <span class="text-muted text-uppercase fw-semibold" style="font-size: 11px;">Total Energy Purchase (kWh)</span>
                                    <div class="plts-kpi-num text-primary mt-2" id="sumPurchase">0</div>
                                    <div class="text-muted mt-1" style="font-size: 11px;">Energi masuk dari grid</div>
                                </div>
                                <div class="avatar-sm rounded-3 bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style="width:42px;height:42px;">
                                    <i class="mdi mdi-transmission-tower fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="card border-0 shadow-sm h-100 plts-stat-card plts-stat-feedin">
                        <div class="card-body p-3 px-4">
                            <div class="d-flex align-items-start justify-content-between">
                                <div>
                                    <span class="text-muted text-uppercase fw-semibold" style="font-size: 11px;">Total Feed-in (kWh)</span>
                                    <div class="plts-kpi-num text-warning mt-2" id="sumFeedIn">0</div>
                                    <div class="text-muted mt-1" style="font-size: 11px;">Energi ekspor / feed-in</div>
                                </div>
                                <div class="avatar-sm rounded-3 bg-warning-subtle text-warning d-flex align-items-center justify-content-center" style="width:42px;height:42px;">
                                    <i class="mdi mdi-export fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6">
                    <div class="card border-0 shadow-sm h-100 plts-stat-card plts-stat-load">
                        <div class="card-body p-3 px-4">
                            <div class="d-flex align-items-start justify-content-between">
                                <div>
                                    <span class="text-muted text-uppercase fw-semibold" style="font-size: 11px;">Total Load (kWh)</span>
                                    <div class="plts-kpi-num mt-2" style="color: #7c3aed;" id="sumLoad">0</div>
                                    <div class="text-muted mt-1" style="font-size: 11px;">Total konsumsi beban</div>
                                </div>
                                <div class="avatar-sm rounded-3 d-flex align-items-center justify-content-center" style="width:42px;height:42px;background:rgba(124,58,237,0.12);color:#7c3aed;">
                                    <i class="mdi mdi-flash-outline fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- INPUT CARD (MODE MANUAL & UPLOAD EXCEL) --}}
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
                <div class="card-header bg-transparent border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2 py-3">
                    <h5 class="fw-bold mb-0" style="font-size: 0.95rem;">
                        <i class="mdi mdi-database-plus-outline text-primary me-1"></i> Input Data PLTS
                    </h5>
                    <ul class="nav nav-pills nav-pills-sm" id="pltsModeTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active fw-semibold py-1 px-3" id="tab-manual-btn" data-bs-toggle="pill"
                                data-bs-target="#tab-manual" type="button" role="tab">
                                <i class="mdi mdi-pencil-box-outline me-1"></i> Input Manual
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-semibold py-1 px-3" id="tab-upload-btn" data-bs-toggle="pill"
                                data-bs-target="#tab-upload" type="button" role="tab">
                                <i class="mdi mdi-file-upload-outline me-1"></i> Upload Excel
                            </button>
                        </li>
                    </ul>
                </div>

                <div class="card-body p-4">
                    <div class="tab-content">
                        {{-- TAB 1: INPUT MANUAL --}}
                        <div class="tab-pane fade show active" id="tab-manual" role="tabpanel">
                            <form id="formPltsManual">
                                @csrf
                                <div class="row g-3 align-items-end">
                                    <div class="col-xl-2 col-md-4 col-sm-6">
                                        <label class="form-label fw-semibold small">Tanggal <span class="text-danger">*</span></label>
                                        <input type="date" name="tanggal" id="inTanggal" class="form-control"
                                            value="{{ now()->toDateString() }}" required>
                                    </div>
                                    <div class="col-xl-2 col-md-4 col-sm-6">
                                        <label class="form-label fw-semibold small">PV (kWh) <span class="text-danger">*</span></label>
                                        <input type="number" step="0.01" min="0" name="pv_kwh" id="inPv" class="form-control"
                                            placeholder="0.00" required>
                                    </div>
                                    <div class="col-xl-2 col-md-4 col-sm-6">
                                        <label class="form-label fw-semibold small">Energy Purchase (kWh)</label>
                                        <input type="number" step="0.01" min="0" name="energy_purchase_kwh" id="inPurchase" class="form-control"
                                            placeholder="Opsional">
                                    </div>
                                    <div class="col-xl-2 col-md-4 col-sm-6">
                                        <label class="form-label fw-semibold small">Feed-in (kWh)</label>
                                        <input type="number" step="0.01" min="0" name="feed_in_kwh" id="inFeedIn" class="form-control"
                                            placeholder="Opsional">
                                    </div>
                                    <div class="col-xl-2 col-md-4 col-sm-6">
                                        <label class="form-label fw-semibold small">Load (kWh)</label>
                                        <input type="number" step="0.01" min="0" name="load_kwh" id="inLoad" class="form-control"
                                            placeholder="Opsional">
                                    </div>
                                    <div class="col-xl-2 col-md-4 col-sm-6">
                                        <button type="submit" class="btn btn-primary w-100 fw-semibold" id="btnSaveManual">
                                            <i class="mdi mdi-content-save-outline me-1"></i> Simpan
                                        </button>
                                    </div>
                                </div>
                                <div class="form-text mt-2">
                                    <i class="mdi mdi-information-outline text-info"></i> Jika tanggal yang diinput sudah ada, data pada tanggal tersebut akan otomatis diperbarui.
                                </div>
                            </form>
                        </div>

                        {{-- TAB 2: UPLOAD EXCEL --}}
                        <div class="tab-pane fade" id="tab-upload" role="tabpanel">
                            <form id="formPltsUpload" enctype="multipart/form-data">
                                @csrf
                                <div class="row g-3 align-items-center">
                                    <div class="col-lg-7">
                                        <div class="plts-dropzone" id="pltsDropzone">
                                            <i class="mdi mdi-file-excel text-success" style="font-size: 38px;"></i>
                                            <div class="fw-bold mt-2" id="uploadFileName">Klik atau tarik file Excel (.xlsx, .xls, .csv) ke sini</div>
                                            <div class="text-muted small mt-1">Maksimal 10 MB &bull; Data dengan tanggal sama akan otomatis diperbarui</div>
                                            <input type="file" name="file" id="inExcelFile" class="d-none" accept=".xlsx,.xls,.csv">
                                        </div>
                                    </div>
                                    <div class="col-lg-5">
                                        <div class="p-3 rounded-3 border bg-light-subtle">
                                            <div class="fw-bold small mb-2">Format Kolom Excel:</div>
                                            <div class="table-responsive">
                                                <table class="table table-sm table-bordered mb-2" style="font-size: 11px;">
                                                    <thead class="table-primary text-center">
                                                        <tr>
                                                            <th>Time</th>
                                                            <th>PV(kWh)</th>
                                                            <th>Energy purchase(kWh)</th>
                                                            <th>Feed-in(kWh)</th>
                                                            <th>Load(kWh)</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="text-center">
                                                        <tr>
                                                            <td>2026-12-06</td>
                                                            <td>1598.6</td>
                                                            <td>3648.1</td>
                                                            <td>8.6</td>
                                                            <td>5238.2</td>
                                                        </tr>
                                                    </tbody>
                                                </table>
                                            </div>
                                            <div class="d-flex gap-2 mt-2">
                                                <button type="submit" class="btn btn-success btn-sm fw-semibold flex-grow-1" id="btnUploadExcel">
                                                    <i class="mdi mdi-cloud-upload-outline me-1"></i> Upload &amp; Import
                                                </button>
                                                <a href="{{ route('plts.download-template') }}" class="btn btn-outline-secondary btn-sm">
                                                    <i class="mdi mdi-download"></i> Template
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            {{-- DATA TABLE --}}
            <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                <div class="card-header bg-transparent border-bottom py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h5 class="fw-bold mb-0" style="font-size: 0.95rem;">
                        <i class="mdi mdi-table-large text-primary me-1"></i> Rekap Data Harian PLTS
                    </h5>
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <input type="date" id="filterStartDate" class="form-control form-control-sm" style="width: 145px;" value="{{ $defaultStart }}">
                        <span class="text-muted fw-bold">&ndash;</span>
                        <input type="date" id="filterEndDate" class="form-control form-control-sm" style="width: 145px;" value="{{ $defaultEnd }}">
                        <button type="button" id="btnResetFilter" class="btn btn-light border btn-sm">
                            <i class="mdi mdi-restore"></i> Reset
                        </button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="text-center" style="width: 50px;">No</th>
                                    <th>Tanggal</th>
                                    <th class="text-end">PV (kWh)</th>
                                    <th class="text-end">Energy Purchase (kWh)</th>
                                    <th class="text-end">Feed-in (kWh)</th>
                                    <th class="text-end">Load (kWh)</th>
                                    <th>Diinput Oleh</th>
                                    <th class="text-center" style="width: 110px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tbodyPlts">
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">Memuat data...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>

    {{-- MODAL EDIT --}}
    <div class="modal fade" id="modalEditPlts" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <form id="formPltsEdit">
                    @csrf
                    <input type="hidden" id="editId">
                    <div class="modal-header border-bottom">
                        <h5 class="modal-title fw-bold">Edit Data PLTS</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">Tanggal</label>
                            <input type="date" id="editTanggal" name="tanggal" class="form-control" required>
                        </div>
                        <div class="row g-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold">PV (kWh)</label>
                                <input type="number" step="0.01" min="0" id="editPv" name="pv_kwh" class="form-control" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold">Energy Purchase (kWh)</label>
                                <input type="number" step="0.01" min="0" id="editPurchase" name="energy_purchase_kwh" class="form-control" placeholder="Opsional">
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold">Feed-in (kWh)</label>
                                <input type="number" step="0.01" min="0" id="editFeedIn" name="feed_in_kwh" class="form-control" placeholder="Opsional">
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold">Load (kWh)</label>
                                <input type="number" step="0.01" min="0" id="editLoad" name="load_kwh" class="form-control" placeholder="Opsional">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary fw-semibold" id="btnSaveEdit">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            const URL_JSON   = "{{ route('plts.json') }}";
            const URL_STORE  = "{{ route('plts.store') }}";
            const URL_UPLOAD = "{{ route('plts.upload-excel') }}";
            const CSRF_TOKEN = $('meta[name="csrf-token"]').attr('content');
            const DEFAULT_START = "{{ $defaultStart }}";
            const DEFAULT_END   = "{{ $defaultEnd }}";

            let currentRows = [];

            function fmtNum(val) {
                return Number(val || 0).toLocaleString('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 2 });
            }

            function fmtDate(iso) {
                if (!iso) return '-';
                const d = new Date(iso);
                return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
            }

            function loadData() {
                $('#tbodyPlts').html('<tr><td colspan="8" class="text-center text-muted py-4">Memuat data...</td></tr>');
                $.get(URL_JSON, {
                    start_date: $('#filterStartDate').val(),
                    end_date: $('#filterEndDate').val(),
                }).done(function(res) {
                    currentRows = res.data || [];
                    const s = res.summary || {};

                    $('#sumDays').text(s.total_days || 0);
                    $('#sumPv').text(fmtNum(s.total_pv));
                    $('#sumPurchase').text(fmtNum(s.total_purchase));
                    $('#sumFeedIn').text(fmtNum(s.total_feed_in));
                    $('#sumLoad').text(fmtNum(s.total_load));

                    if (!currentRows.length) {
                        $('#tbodyPlts').html('<tr><td colspan="8" class="text-center text-muted py-4">Belum ada data PLTS pada periode ini.</td></tr>');
                        return;
                    }

                    const html = currentRows.map((r, idx) => `
                        <tr>
                            <td class="text-center text-muted fw-semibold">${idx + 1}</td>
                            <td class="fw-semibold text-nowrap">${fmtDate(r.tanggal)}</td>
                            <td class="text-end fw-bold text-success plts-num">${fmtNum(r.pv_kwh)}</td>
                            <td class="text-end fw-semibold text-primary plts-num">${fmtNum(r.energy_purchase_kwh)}</td>
                            <td class="text-end fw-semibold text-warning plts-num">${fmtNum(r.feed_in_kwh)}</td>
                            <td class="text-end fw-semibold plts-num">${fmtNum(r.load_kwh)}</td>
                            <td>${r.updater?.username || r.creator?.username || '-'}</td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-soft-info btn-edit me-1" data-id="${r.id}" title="Edit">
                                    <i class="mdi mdi-pencil"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-soft-danger btn-delete" data-id="${r.id}" title="Hapus">
                                    <i class="mdi mdi-delete"></i>
                                </button>
                            </td>
                        </tr>
                    `).join('');
                    $('#tbodyPlts').html(html);
                }).fail(function() {
                    $('#tbodyPlts').html('<tr><td colspan="8" class="text-center text-danger py-4">Gagal memuat data PLTS.</td></tr>');
                });
            }

            // Filter on change
            $('#filterStartDate, #filterEndDate').on('change', loadData);
            $('#btnResetFilter').on('click', function() {
                $('#filterStartDate').val(DEFAULT_START);
                $('#filterEndDate').val(DEFAULT_END);
                loadData();
            });

            // Input Manual Submit
            $('#formPltsManual').on('submit', function(e) {
                e.preventDefault();
                const $btn = $('#btnSaveManual');
                $btn.prop('disabled', true);

                $.ajax({
                    url: URL_STORE,
                    type: 'POST',
                    data: $(this).serialize(),
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                    success: function(res) {
                        Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1600, showConfirmButton: false });
                        $('#inPv, #inPurchase, #inFeedIn, #inLoad').val('');
                        loadData();
                    },
                    error: function(xhr) {
                        Swal.fire({ icon: 'error', title: 'Gagal', text: xhr.responseJSON?.message || 'Gagal menyimpan data PLTS.' });
                    },
                    complete: function() {
                        $btn.prop('disabled', false);
                    }
                });
            });

            // Dropzone interaksi
            const $dropzone = $('#pltsDropzone');
            const $fileInput = $('#inExcelFile');

            $dropzone.on('click', function(e) {
                if (e.target !== $fileInput[0]) $fileInput.trigger('click');
            });
            $fileInput.on('change', function() {
                const file = this.files[0];
                $('#uploadFileName').text(file ? `File terpilih: ${file.name}` : 'Klik atau tarik file Excel (.xlsx, .xls, .csv) ke sini');
            });
            $dropzone.on('dragover', function(e) {
                e.preventDefault();
                $(this).addClass('dragover');
            }).on('dragleave drop', function(e) {
                e.preventDefault();
                $(this).removeClass('dragover');
            }).on('drop', function(e) {
                const files = e.originalEvent.dataTransfer.files;
                if (files.length) {
                    $fileInput[0].files = files;
                    $fileInput.trigger('change');
                }
            });

            // Upload Excel Submit
            $('#formPltsUpload').on('submit', function(e) {
                e.preventDefault();
                if (!$fileInput[0].files.length) {
                    Swal.fire({ icon: 'warning', title: 'Pilih File', text: 'Silakan pilih file Excel terlebih dahulu.' });
                    return;
                }

                const formData = new FormData(this);
                const $btn = $('#btnUploadExcel');
                $btn.prop('disabled', true).html('<i class="mdi mdi-loading mdi-spin me-1"></i> Mengimpor...');

                $.ajax({
                    url: URL_UPLOAD,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                    success: function(res) {
                        Swal.fire({ icon: 'success', title: 'Import Berhasil', text: res.message });
                        $fileInput.val('');
                        $('#uploadFileName').text('Klik atau tarik file Excel (.xlsx, .xls, .csv) ke sini');
                        loadData();
                    },
                    error: function(xhr) {
                        Swal.fire({ icon: 'error', title: 'Import Gagal', text: xhr.responseJSON?.message || 'Gagal mengimpor file Excel.' });
                    },
                    complete: function() {
                        $btn.prop('disabled', false).html('<i class="mdi mdi-cloud-upload-outline me-1"></i> Upload &amp; Import');
                    }
                });
            });

            // Edit modal
            $(document).on('click', '.btn-edit', function() {
                const id = $(this).data('id');
                const row = currentRows.find(r => r.id == id);
                if (!row) return;

                $('#editId').val(row.id);
                $('#editTanggal').val(String(row.tanggal).slice(0, 10));
                $('#editPv').val(row.pv_kwh);
                $('#editPurchase').val(row.energy_purchase_kwh);
                $('#editFeedIn').val(row.feed_in_kwh);
                $('#editLoad').val(row.load_kwh);

                new bootstrap.Modal(document.getElementById('modalEditPlts')).show();
            });

            $('#formPltsEdit').on('submit', function(e) {
                e.preventDefault();
                const id = $('#editId').val();
                const $btn = $('#btnSaveEdit');
                $btn.prop('disabled', true);

                $.ajax({
                    url: `{{ url('utility/plts/update') }}/${id}`,
                    type: 'PUT',
                    data: $(this).serialize(),
                    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                    success: function(res) {
                        bootstrap.Modal.getInstance(document.getElementById('modalEditPlts')).hide();
                        Swal.fire({ icon: 'success', title: 'Berhasil', text: res.message, timer: 1400, showConfirmButton: false });
                        loadData();
                    },
                    error: function(xhr) {
                        Swal.fire({ icon: 'error', title: 'Gagal', text: xhr.responseJSON?.message || 'Gagal memperbarui data.' });
                    },
                    complete: function() {
                        $btn.prop('disabled', false);
                    }
                });
            });

            // Delete
            $(document).on('click', '.btn-delete', function() {
                const id = $(this).data('id');
                Swal.fire({
                    title: 'Hapus data PLTS ini?',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    confirmButtonText: 'Ya, Hapus',
                    cancelButtonText: 'Batal',
                }).then(result => {
                    if (!result.isConfirmed) return;
                    $.ajax({
                        url: `{{ url('utility/plts/delete') }}/${id}`,
                        type: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                        success: function(res) {
                            Swal.fire({ icon: 'success', title: 'Terhapus', text: res.message, timer: 1200, showConfirmButton: false });
                            loadData();
                        },
                        error: function(xhr) {
                            Swal.fire({ icon: 'error', title: 'Gagal', text: xhr.responseJSON?.message || 'Gagal menghapus data.' });
                        }
                    });
                });
            });

            loadData();
        });
    </script>
@endsection
