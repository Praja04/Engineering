@extends('layouts.app')

@section('styles')
    <style>
        .status-ok {
            color: #28a745;
            font-weight: bold;
        }

        .status-ng {
            color: #dc3545;
            font-weight: bold;
        }

        .no-data {
            text-align: center;
            padding: 2rem;
            color: #6c757d;
        }

        .table th,
        .table td {
            vertical-align: middle;
        }

        /* BORDER MERAH SAAT NG */
        .check-wrapper.ng-active {
            border-left: 4px solid #dc3545;
            padding-left: 8px;
            border-radius: 4px;
        }

        /* SELECT NG */
        .check-wrapper.ng-active select {
            border-color: #dc3545;
        }

        /* INPUT KETERANGAN NG */
        .check-wrapper.ng-active .keterangan-input {
            border-color: #dc3545;
            background-color: #fff5f5;
        }

        /* OPTIONAL: efek halus */
        .check-wrapper {
            transition: all 0.2s ease;
        }
    </style>
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            <div class="card card-soft shadow-sm">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <div>
                        <h4 class="fw-bold">Data Maintenance Battery</h4>
                        <div class="small-muted">List inspeksi + detail hasil pengecekan</div>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ url('/mtc/form/battery/index') }}" class="btn btn-primary">
                            + Input Baru
                        </a>
                    </div>
                </div>

                <div class="card-body">

                    {{-- FILTER --}}
                    <div class="row g-3 mb-4">
                        <div class="col-md-2">
                            <label class="form-label">Tanggal Mulai</label>
                            <input type="date" class="form-control" id="filterStartDate">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Tanggal Selesai</label>
                            <input type="date" class="form-control" id="filterEndDate">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Tipe baterai</label>
                            <input class="form-control" id="filterTipeBaterai">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Cari no unit atau no seri</label>
                            <input type="text" class="form-control" id="filterUnit">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label d-block">&nbsp;</label>
                            <button type="button" class="btn btn-outline-secondary w-100" id="btnReset">
                                <i class="mdi mdi-restart"></i> Reset
                            </button>
                        </div>
                    </div>

                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="batteryTable" class="table table-hover table-striped">
                                <thead class="table-light text-nowrap">
                                    <tr>
                                        <th>No</th>
                                        <th>Tanggal</th>
                                        <th>Waktu Mulai</th>
                                        <th>Waktu Selesai</th>
                                        <th>Battery Type</th>
                                        <th>No Unit</th>
                                        <th>No Seri</th>
                                        <th>Status</th>
                                        <th style="width: 140px;" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyBattery">
                                    <tr>
                                        <td colspan="9" class="text-center text-muted py-4">Memuat data...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
                            <div id="paginationInfo" class="small text-muted"></div>
                            <nav>
                                <ul class="pagination pagination-sm mb-0" id="paginationList">
                                </ul>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Detail Inspeksi -->
    <div class="modal fade" id="detailModal" tabindex="-1" aria-labelledby="detailModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="detailModalLabel">Detail Inspeksi Battery</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row mb-3">
                        <div class="col-md-3"><strong>Tanggal:</strong> <span id="modalTanggal"></span></div>
                        <div class="col-md-3"><strong>Waktu Mulai:</strong> <span id="modalWaktuMulai"></span></div>
                        <div class="col-md-3"><strong>Waktu Selesai:</strong> <span id="modalWaktuSelesai"></span></div>
                        <div class="col-md-3"><strong>Dibuat oleh:</strong> <span id="modalUser"></span></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-3"><strong>Battery Type:</strong> <span id="modalType"></span></div>
                        <div class="col-md-3"><strong>No Unit:</strong> <span id="modalUnit"></span></div>
                        <div class="col-md-3"><strong>No Seri:</strong> <span id="modalSeri"></span></div>
                        <div class="col-md-3"><strong>Total Voltase:</strong> <span id="modalTotalVoltase"></span></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-3"><strong>Grounding:</strong> <span id="modalGrounding"></span></div>
                        <div class="col-md-3"><strong>Intercell:</strong> <span id="modalIntercell"></span></div>
                        <div class="col-md-3"><strong>Kondisi Skun:</strong> <span id="modalKondisiSkun"></span></div>
                        <div class="col-md-3"><strong>Kondisi Unit:</strong> <span id="modalKondisiUnit"></span></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-3"><strong>Kondisi Plug Battery:</strong> <span
                                id="modalKondisiPlugBattery"></span></div>
                        <div class="col-md-9"><strong>Catatan:</strong> <span id="modalCatatan"></span></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-12"><strong>Keterangan NOK:</strong> <span id="modalKeterangan"></span></div>
                    </div>

                    <hr>
                    <h6>Hasil Inspeksi Cell</h6>
                    <table class="table detail-table">
                        <thead class="table-light text-nowrap">
                            <tr>
                                <th class="text-center">Cell</th>
                                <th>Voltase</th>
                                <th class="text-center">Level Air Aki</th>
                            </tr>
                        </thead>
                        <tbody id="modalDetailBody"></tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal untuk Edit -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <form id="editFormBattery">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editModalLabel">Edit Data Battery #<span id="editBatteryId"></span>
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @csrf
                        <input type="hidden" name="id" id="editId">
                        <input type="hidden" name="keterangan" id="editKeterangan">

                        <div class="row mb-3">
                            <div class="col-md-3">
                                <label>Tanggal</label>
                                <input type="date" name="tanggal" id="editTanggal" class="form-control" required>
                            </div>
                            <div class="col-md-3">
                                <label>Waktu Mulai (WIB)</label>
                                <input type="text" name="waktu_mulai" id="editWaktuMulai" class="form-control"
                                    placeholder="HH:mm (WIB)" autocomplete="off" required>
                            </div>
                            <div class="col-md-3">
                                <label>Waktu Selesai (WIB)</label>
                                <input type="text" name="waktu_selesai" id="editWaktuSelesai" class="form-control"
                                    placeholder="HH:mm (WIB)" autocomplete="off">
                            </div>
                            <div class="col-md-3">
                                <label>Battery Type</label>
                                <input type="text" name="battery_type" id="editBatteryType" class="form-control">
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-3">
                                <label>No Unit</label>
                                <input type="text" name="no_unit" id="editNoUnit" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label>No Seri</label>
                                <input type="text" name="no_seri" id="editNoSeri" class="form-control">
                            </div>
                            <div class="col-md-3">
                                <label>Total Voltase</label>
                                <input type="number" name="total_voltase" id="editTotalVoltase" class="form-control"
                                    step="0.01" min="0">
                            </div>
                            <div class="col-md-3">
                                <label>Grounding</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light fw-medium p-3 text-xs"
                                        style="font-size: 10px;"> - </span>
                                    <input type="number" id="editGroundingNeg" class="form-control px-1" step="0.01"
                                        min="0" placeholder="Neg V" style="font-size: 12px;">
                                    <span class="input-group-text bg-light fw-medium p-3 text-xs"
                                        style="font-size: 10px;"> + </span>
                                    <input type="number" id="editGroundingPos" class="form-control px-1" step="0.01"
                                        min="0" placeholder="Pos V" style="font-size: 12px;">
                                </div>
                                <input type="hidden" name="grounding" id="editGrounding">
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-3 check-wrapper">
                                <label>Intercell</label>
                                <select class="form-select status-select mb-1" name="intercell" id="editIntercell">
                                    <option value="1">OK</option>
                                    <option value="0">NG</option>
                                </select>
                                <input type="text" name="keterangan_intercell" id="editKeteranganIntercell"
                                    class="form-control form-control-sm keterangan-input d-none"
                                    placeholder="Keterangan (Wajib)">
                            </div>
                            <div class="col-md-3 check-wrapper">
                                <label>Kondisi Skun</label>
                                <select class="form-select status-select mb-1" name="kondisi_skun" id="editKondisiSkun">
                                    <option value="1">OK</option>
                                    <option value="0">NG</option>
                                </select>
                                <input type="text" name="keterangan_kondisi_skun" id="editKeteranganKondisiSkun"
                                    class="form-control form-control-sm keterangan-input d-none"
                                    placeholder="Keterangan (Wajib)">
                            </div>
                            <div class="col-md-3 check-wrapper">
                                <label>Kondisi Unit</label>
                                <select class="form-select status-select mb-1" name="kondisi_unit" id="editKondisiUnit">
                                    <option value="1">OK</option>
                                    <option value="0">NG</option>
                                </select>
                                <input type="text" name="keterangan_kondisi_unit" id="editKeteranganKondisiUnit"
                                    class="form-control form-control-sm keterangan-input d-none"
                                    placeholder="Keterangan (Wajib)">
                            </div>
                            <div class="col-md-3 check-wrapper">
                                <label>Kondisi Plug Battery</label>
                                <select class="form-select status-select mb-1" name="kondisi_plug_battery"
                                    id="editKondisiPlugBattery">
                                    <option value="1">OK</option>
                                    <option value="0">NG</option>
                                </select>
                                <input type="text" name="keterangan_kondisi_plug_battery"
                                    id="editKeteranganKondisiPlugBattery"
                                    class="form-control form-control-sm keterangan-input d-none"
                                    placeholder="Keterangan (Wajib)">
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-12">
                                <label>Catatan</label>
                                <textarea class="form-control" name="catatan" id="editCatatan" rows="3"></textarea>
                            </div>
                        </div>

                        <hr>
                        <h6>Detail Cell</h6>
                        <div id="editDetailsContainer" class="row g-3"></div>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddCell">
                            + Add Cell
                        </button>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary" id="btnSaveEdit">
                            <span class="spinner-border spinner-border-sm me-2 d-none" id="spinEdit"></span>
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Tracking --}}
    <div class="modal fade" id="modalTracking" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-md modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <div class="fw-bold" id="trackingTitle">Tracking Appoval</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="trackingBody">
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        $(document).ready(function() {
            const API_URL = "{{ url('api/mtc/battery/get-data') }}";
            const DELETE_URL = "{{ url('mtc/main/delete') }}";
            const UPDATE_URL = "{{ url('mtc/data/battery/update') }}";
            const CAN_EDIT_DELETE = @json(auth()->user()?->hasPermission('mtc_data_plus') ?? false);

            const fpEditWaktuMulai = typeof flatpickr !== 'undefined' ? flatpickr('#editWaktuMulai', {
                enableTime: true,
                noCalendar: true,
                dateFormat: 'H:i',
                time_24hr: true,
                allowInput: true,
            }) : null;
            const fpEditWaktuSelesai = typeof flatpickr !== 'undefined' ? flatpickr('#editWaktuSelesai', {
                enableTime: true,
                noCalendar: true,
                dateFormat: 'H:i',
                time_24hr: true,
                allowInput: true,
            }) : null;

            let currentPage = 1;
            const pageSize = 10;
            let totalRecords = 0;
            let currentRows = [];

            function loadTableData(page = 1) {
                currentPage = page;
                const start = (currentPage - 1) * pageSize;

                $('#tbodyBattery').html(`
                    <tr>
                        <td colspan="9" class="text-center py-4">
                            <div class="spinner-border spinner-border-sm text-primary" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                            <span class="ms-2 text-muted">Memuat data...</span>
                        </td>
                    </tr>
                `);

                const filters = {
                    start_date: $('#filterStartDate').val() || null,
                    end_date: $('#filterEndDate').val() || null,
                    tipe_baterai: $('#filterTipeBaterai').val() || null,
                    unit: $('#filterUnit').val() || null,
                    start: start,
                    length: pageSize
                };

                $.ajax({
                    url: API_URL,
                    type: 'GET',
                    data: filters,
                    dataType: 'json',
                    success: function(res) {
                        currentRows = res.data || [];
                        totalRecords = res.recordsFiltered || 0;

                        if (currentRows.length === 0) {
                            $('#tbodyBattery').html(`
                                <tr>
                                    <td colspan="9" class="text-center text-muted py-4">Tidak ada data ditemukan</td>
                                </tr>
                            `);
                            $('#paginationInfo').text('Menampilkan 0 sampai 0 dari 0 data');
                            $('#paginationList').empty();
                            return;
                        }

                        let html = '';
                        currentRows.forEach((row, index) => {
                            const rowNum = start + index + 1;
                            const battery = row.battery || {};

                            const showBtn =
                                `<button class="btn btn-sm btn-primary btnDetail me-1" data-id="${row.id}" title="Detail"><i class="mdi mdi-eye"></i></button>`;
                            const editDisabled = row.status === 'rejected';
                            const editBtn = CAN_EDIT_DELETE ?
                                `<button class="btn btn-sm btn-info btnEdit me-1" data-id="${row.id}" title="${editDisabled ? 'Silakan isi form kembali' : 'Edit'}" ${editDisabled ? 'disabled style="pointer-events: auto;"' : ''}><i class="mdi mdi-pencil"></i></button>` :
                                '';
                            const delBtn = CAN_EDIT_DELETE ?
                                `<button class="btn btn-sm btn-danger btnDelete me-1" data-id="${row.id}" title="Hapus"><i class="mdi mdi-delete"></i></button>` :
                                '';
                            const printBtn =
                                `<button class="btn btn-sm btn-warning btn-print" data-id="${row.id}" title="Download"><i class="mdi mdi-download"></i></button>`;

                            html += `
                                <tr>
                                    <td class="text-center">${rowNum}</td>
                                    <td>${fmtDate(row.tanggal)}</td>
                                    <td>${row.waktu_mulai ?? '-'}</td>
                                    <td>${row.waktu_selesai ?? '-'}</td>
                                    <td>${battery.battery_type ?? '-'}</td>
                                    <td>${battery.no_unit ?? '-'}</td>
                                    <td>${battery.no_seri ?? '-'}</td>
                                    <td>
                                        <span class="badge cursor-pointer badge-status" data-id="${row.id}">
                                            ${statusBadge(row.status)}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex justify-content-center">
                                            ${showBtn}
                                            ${editBtn}
                                            ${delBtn}
                                            ${printBtn}
                                        </div>
                                    </td>
                                </tr>
                            `;
                        });

                        $('#tbodyBattery').html(html);

                        // Render Pagination
                        const totalPages = Math.ceil(totalRecords / pageSize);
                        const endRow = Math.min(start + pageSize, totalRecords);
                        $('#paginationInfo').text(
                            `Menampilkan ${start + 1} sampai ${endRow} dari ${totalRecords} data`);

                        let pagHtml = '';
                        pagHtml += `
                            <li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
                                <a class="page-link" href="#" data-page="${currentPage - 1}">Sebelumnya</a>
                            </li>
                        `;

                        const pages = [];
                        if (totalPages <= 7) {
                            for (let i = 1; i <= totalPages; i++) pages.push(i);
                        } else {
                            pages.push(1);
                            let start = Math.max(2, currentPage - 2);
                            let end = Math.min(totalPages - 1, currentPage + 2);
                            if (currentPage <= 4) {
                                start = 2;
                                end = 5;
                            } else if (currentPage >= totalPages - 3) {
                                start = totalPages - 4;
                                end = totalPages - 1;
                            }
                            if (start > 2) pages.push('...');
                            for (let i = start; i <= end; i++) pages.push(i);
                            if (end < totalPages - 1) pages.push('...');
                            pages.push(totalPages);
                        }

                        pages.forEach(p => {
                            if (p === '...') {
                                pagHtml += `
                                    <li class="page-item disabled">
                                        <span class="page-link">...</span>
                                    </li>
                                `;
                            } else {
                                pagHtml += `
                                    <li class="page-item ${currentPage === p ? 'active' : ''}">
                                        <a class="page-link" href="#" data-page="${p}">${p}</a>
                                    </li>
                                `;
                            }
                        });

                        pagHtml += `
                            <li class="page-item ${currentPage === totalPages ? 'disabled' : ''}">
                                <a class="page-link" href="#" data-page="${currentPage + 1}">Berikutnya</a>
                            </li>
                        `;

                        $('#paginationList').html(pagHtml);
                    },
                    error: function() {
                        $('#tbodyBattery').html(`
                            <tr>
                                <td colspan="9" class="text-center text-danger py-4">Gagal memuat data</td>
                            </tr>
                        `);
                    }
                });
            }

            // Init load
            loadTableData(1);

            // Handle Pagination click
            $(document).on('click', '#paginationList .page-link', function(e) {
                e.preventDefault();
                const page = $(this).data('page');
                if (page && page !== currentPage) {
                    loadTableData(page);
                }
            });

            function statusBadge(val) {
                if (val === true || val === 1 || val === "1" || val === "OK")
                    return `<span class="badge bg-success">OK</span>`;
                if (val === false || val === 0 || val === "0" || val === "Tidak OK")
                    return `<span class="badge bg-danger">No OK</span>`;

                if (val === 'pending') {
                    return `<span class="badge bg-warning">${val}</span>`
                } else if (val === 'waiting') {
                    return `<span class="badge bg-info">${val}</span>`
                } else if (val === 'approved') {
                    return `<span class="badge bg-success">${val}</span>`
                } else if (val === 'rejected') {
                    return `<span class="badge bg-danger">${val}</span>`
                };

                return `<span class="badge bg-secondary">No Check</span>`;
            }

            function fmtDate(iso) {
                if (!iso) return '-';
                const d = new Date(iso);
                if (isNaN(d.getTime())) return iso;
                return d.toLocaleDateString('id-ID', {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric'
                });
            }

            function fmtDateTime(dateStr) {
                const d = new Date(dateStr);
                return d.toLocaleString('id-ID', {
                    dateStyle: 'medium',
                    timeStyle: 'short'
                });
            }

            function openTracking(id) {

                $('#trackingTitle').text('Tracking Approval');
                $('#trackingBody').html('<div class="text-center py-4">Memuat...</div>');
                $('#modalTracking').modal('show');

                $.get(`/mtc/main/tracking/${id}`)
                    .done(res => {

                        if (!res.status || !res.data.length) {
                            $('#trackingBody').html(
                                '<div class="text-muted text-center">Belum ada approval</div>');
                            return;
                        }

                        const statusMap = {
                            approved: 'success',
                            rejected: 'danger',
                            pending: 'secondary',
                            read: 'info'
                        };

                        let html = `<ul class="list-group list-group-flush">`;

                        res.data.forEach(item => {
                            html += `
                                <li class="list-group-item d-flex justify-content-between">
                                    <div>
                                        <div class="fw-bold">
                                            ${item.role}
                                        </div>
                                        <div class="text-muted small">
                                            Approver: ${item.approver}
                                        </div>
                                        ${item.catatan ? `<div class="fst-italic small mt-1">${item.catatan}</div>` : ''}
                                    </div>

                                    <div class="text-end">
                                        <span class="badge bg-${statusMap[item.status] || 'secondary'}">
                                            ${item.status.toUpperCase()}
                                        </span>
                                        <div class="small text-muted mt-1">
                                            ${item.action_at ? fmtDateTime(item.action_at) : '-'}
                                        </div>
                                    </div>
                                </li>
                            `;
                        });

                        html += `</ul>`;
                        $('#trackingBody').html(html);
                    })
                    .fail(() => {
                        $('#trackingBody').html('<div class="text-danger text-center">Terjadi kesalahan</div>');
                    });
            }

            $(document).on('click', '.badge-status', function() {
                const id = $(this).data('id');
                openTracking(id);
            });

            // Event tombol Detail
            $(document).on('click', '.btnDetail', function() {
                const id = $(this).data('id');
                const rowData = currentRows.find(r => r.id == id);

                // Data utama dari row (yang sudah di-flatten atau diambil dari API response)
                $('#modalBatteryId').text(rowData.id);
                $('#modalTanggal').text(fmtDate(rowData.tanggal));
                $('#modalWaktuMulai').text(rowData.waktu_mulai || '-');
                $('#modalWaktuSelesai').text(rowData.waktu_selesai || '-');


                // Ambil dari object battery
                const battery = rowData.battery || {};

                $('#modalType').text(battery.battery_type || '-');
                $('#modalUnit').text(battery.no_unit || '-');
                $('#modalSeri').text(battery.no_seri || '-');
                $('#modalTotalVoltase').text(battery.total_voltase || '-');

                // Keterangan ada di level utama (bukan di battery)
                $('#modalKeterangan').text(rowData.keterangan || '-');
                $('#modalCatatan').text(battery.catatan || '-');

                // Split grounding value (e.g. "1.5 / 2.3") into Neg and Pos with signs
                const groundingVal = battery.grounding || '';
                const parts = groundingVal.split('/');
                if (parts.length === 2) {
                    $('#modalGrounding').html(
                        `(-) ${parts[0].trim()} V &nbsp;/&nbsp; (+) ${parts[1].trim()} V`);
                } else {
                    $('#modalGrounding').text(groundingVal ? `(-) ${groundingVal} V` : '-');
                }

                $('#modalIntercell').html(statusBadge(battery.intercell));
                $('#modalKondisiSkun').html(statusBadge(battery.kondisi_skun));
                $('#modalKondisiUnit').html(statusBadge(battery.kondisi_unit));
                $('#modalKondisiPlugBattery').html(statusBadge(battery.kondisi_plug_battery));

                const chkResults = rowData.checklist_results || rowData.checklistResults || [];
                if (chkResults && chkResults.length > 0) {
                    chkResults.forEach(res => {
                        const key = res.checklist?.field_key;
                        const badge = (res.status || '').toLowerCase() === 'ok' ?
                            '<span class="badge bg-success">OK</span>' :
                            '<span class="badge bg-danger">Tidak OK</span>';
                        if (key === 'intercell') $('#modalIntercell').html(badge);
                        if (key === 'kondisi_skun') $('#modalKondisiSkun').html(badge);
                        if (key === 'kondisi_unit') $('#modalKondisiUnit').html(badge);
                        if (key === 'kondisi_plug_battery') $('#modalKondisiPlugBattery').html(
                            badge);
                    });
                }

                // User yang create
                $('#modalUser').text(rowData.created_by?.username || 'Unknown');

                // Bagian detail cells
                let detailHtml = '';

                if (battery.details && Array.isArray(battery.details) && battery.details.length > 0) {
                    // Sort berdasarkan nomor cell
                    const sortedDetails = [...battery.details].sort((a, b) => a.cell - b.cell);

                    sortedDetails.forEach((detail, index) => {
                        // Helper untuk menentukan status OK / Tidak OK + class
                        const getStatus = (val) => {
                            if (val === true || val === 1 || val === '1') {
                                return {
                                    text: 'OK',
                                    class: 'status-ok'
                                };
                            } else if (val === false || val === 0 || val === '0') {
                                return {
                                    text: 'Tidak OK',
                                    class: 'status-ng'
                                };
                            } else {
                                return {
                                    text: val || '-',
                                    class: ''
                                };
                            }
                        };

                        const voltaseStatus = getStatus(detail.voltase);
                        const airAkiStatus = getStatus(detail.level_air_aki);

                        detailHtml += `
                            <tr>
                                <td class="text-center">${detail.cell || '-'}</td>
                                <td class="${voltaseStatus.class}">${voltaseStatus.text}</td>
                                <td class="text-center ${airAkiStatus.class}">${airAkiStatus.text}</td>
                            </tr>
                        `;
                    });
                } else {
                    detailHtml =
                        '<tr><td colspan="3" class="text-center">Tidak ada data detail cell</td></tr>';
                }

                $('#modalDetailBody').html(detailHtml);

                $('#detailModal').modal('show');
            });

            // Event tombol Edit
            $(document).on('click', '.btnEdit', function() {
                const id = $(this).data('id');
                editBattery(id);
            });

            function parseKeteranganPairs(text) {
                const map = {};
                if (!text) return map;

                text.split('|').forEach(part => {
                    part = part.trim();
                    if (!part) return;

                    const idx = part.indexOf(':');
                    if (idx === -1) return;

                    const key = part.slice(0, idx).trim();
                    const value = part.slice(idx + 1).trim();

                    map[key] = value;
                });

                return map;
            }

            function buildKeteranganString(map) {
                return Object.entries(map)
                    .map(([k, v]) => `${k}: ${v}`)
                    .join(', ');
            }

            function editBattery(id) {
                const rowData = currentRows.find(r => r.id == id);
                if (!rowData) return;

                const battery = rowData.battery || {};

                // ===== FIELD UTAMA =====
                $('#editId').val(rowData.id);
                $('#editBatteryId').text(rowData.id);
                $('#editTanggal').val(rowData.tanggal ? rowData.tanggal.split('T')[0] : '');
                const wmVal = (rowData.waktu_mulai ?? '').toString().slice(0, 5);
                const wsVal = (rowData.waktu_selesai ?? '').toString().slice(0, 5);
                if (fpEditWaktuMulai) fpEditWaktuMulai.setDate(wmVal || null, false, 'H:i');
                else $('#editWaktuMulai').val(wmVal);
                if (fpEditWaktuSelesai) fpEditWaktuSelesai.setDate(wsVal || null, false, 'H:i');
                else $('#editWaktuSelesai').val(wsVal);

                $('#editBatteryType').val(battery.battery_type || '');
                $('#editNoUnit').val(battery.no_unit || '');
                $('#editNoSeri').val(battery.no_seri || '');
                $('#editCatatan').val(battery.catatan || '');
                $('#editGrounding').val(battery.grounding || '');
                $('#editTotalVoltase').val(battery.total_voltase || '');

                // Split grounding value (e.g. "1.5 / 2.3") into Neg and Pos
                const groundingVal = battery.grounding || '';
                const parts = groundingVal.split('/');
                if (parts.length === 2) {
                    $('#editGroundingNeg').val(parts[0].trim());
                    $('#editGroundingPos').val(parts[1].trim());
                } else {
                    $('#editGroundingNeg').val(groundingVal);
                    $('#editGroundingPos').val('');
                }

                const valToRadio = (v) => (v === true || v === 1 || v === '1') ? '1' : '0';
                $('#editIntercell').val(valToRadio(battery.intercell)).trigger('change');
                $('#editKondisiSkun').val(valToRadio(battery.kondisi_skun)).trigger('change');
                $('#editKondisiUnit').val(valToRadio(battery.kondisi_unit)).trigger('change');
                $('#editKondisiPlugBattery').val(valToRadio(battery.kondisi_plug_battery)).trigger('change');

                const keteranganMap = parseKeteranganPairs(rowData.keterangan || '');

                let detailHtml = '';

                if (Array.isArray(battery.details) && battery.details.length > 0) {
                    const sortedDetails = [...battery.details].sort((a, b) => a.cell - b.cell);

                    sortedDetails.forEach((detail, index) => {
                        const isOK = (v) => v === 1 || v === '1' || v === true;

                        detailHtml += `
                            <div class="col-md-6">
                                <div class="card shadow-sm mb-3" data-cell="${detail.cell}">
                                    <div class="card-header fw-bold">Cell ${detail.cell}</div>
                                    <div class="card-body">
                                        <div class="row g-2">
                                            <input type="hidden" name="details[${index}][id]" value="${detail.id || ''}">
                                            <input type="hidden" name="details[${index}][cell]" value="${detail.cell}">

                                            <div class="col-12">
                                                <label>Voltase</label>
                                                <input type="number" step="0.01" class="form-control"
                                                    name="details[${index}][voltase]" value="${detail.voltase ?? ''}">
                                            </div>

                                            ${buildCheckField(index, 'level_air_aki', 'Level Air Aki', detail.level_air_aki)}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        `;
                    });
                } else {
                    detailHtml = '<div class="col-12 text-center py-4">Tidak ada data detail cell</div>';
                }

                $('#editDetailsContainer').html(detailHtml);

                // ===== PREFILL KETERANGAN DARI BACKEND =====
                // Prefill overall checks
                if (keteranganMap['Intercell']) {
                    $('#editIntercell').val('0').trigger('change');
                    $('#editKeteranganIntercell').val(keteranganMap['Intercell']).removeClass('d-none');
                }
                if (keteranganMap['Kondisi Skun']) {
                    $('#editKondisiSkun').val('0').trigger('change');
                    $('#editKeteranganKondisiSkun').val(keteranganMap['Kondisi Skun']).removeClass('d-none');
                }
                if (keteranganMap['Kondisi Unit']) {
                    $('#editKondisiUnit').val('0').trigger('change');
                    $('#editKeteranganKondisiUnit').val(keteranganMap['Kondisi Unit']).removeClass('d-none');
                }
                if (keteranganMap['Kondisi Plug Battery']) {
                    $('#editKondisiPlugBattery').val('0').trigger('change');
                    $('#editKeteranganKondisiPlugBattery').val(keteranganMap['Kondisi Plug Battery']).removeClass(
                        'd-none');
                }

                // Prefill cell level checks
                Object.entries(keteranganMap).forEach(([key, value]) => {
                    const cell = key.match(/(\d+)$/)?.[1];
                    if (!cell) return;

                    const lowerKey = key.toLowerCase();

                    let field = '';
                    if (lowerKey.includes('level air')) field = 'level_air_aki';

                    if (!field) return;

                    const card = $(`.card[data-cell="${cell}"]`);
                    const input = card.find(`input[name*="[keterangan_${field}]"]`);

                    input.val(value).removeClass('d-none');
                    card.find(`select[name*="[${field}]"]`).val('0'); // paksa NG
                });

                // // ===== HANDLER OK / NG =====
                $('.form-select.status-select').off('change').on('change', function() {
                    const wrapper = $(this).closest('.check-wrapper');
                    const card = $(this).closest('.card');
                    const input = wrapper.find('.keterangan-input');

                    if ($(this).val() === '0' || $(this).val() === 'Tidak OK') { // NG
                        wrapper.addClass('ng-active');
                        card.addClass('cell-ng');
                        input.removeClass('d-none');
                    } else { // OK
                        wrapper.removeClass('ng-active');
                        input.addClass('d-none').val('');

                        // cek: masih ada NG lain di card?
                        if (card.find('.status-select').filter(function() {
                                return $(this).val() === '0' || $(this).val() === 'Tidak OK';
                            }).length === 0) {
                            card.removeClass('cell-ng');
                        }
                    }
                }).trigger('change');

                $('#editModal').modal('show');
            }

            function buildCheckField(index, field, label, value) {
                const isOK = value === 1 || value === '1' || value === true;

                return `
                    <div class="col-12 check-wrapper">
                        <label>${label}</label>
                        <select class="form-select status-select mb-1"
                            name="details[${index}][${field}]">
                            <option value="1" ${isOK ? 'selected' : ''}>OK</option>
                            <option value="0" ${!isOK ? 'selected' : ''}>NG</option>
                        </select>

                        <input type="text"
                            name="details[${index}][keterangan_${field}]"
                            class="form-control form-control-sm keterangan-input d-none"
                            placeholder="Keterangan (Wajib)">
                    </div>
                `;
            }

            $('#btnAddCell').off('click').on('click', function() {
                const newCell = getMaxCellNumber() + 1;
                const index = $('#editDetailsContainer .card').length;

                const html = `
                    <div class="col-md-6">
                        <div class="card shadow-sm mb-3 cell-new"
                            data-cell="${newCell}"
                            data-is-new="1">

                            <div class="card-header fw-bold d-flex justify-content-between align-items-center">
                                <div>
                                    Cell ${newCell}
                                    <span class="badge bg-info ms-2">NEW</span>
                                </div>

                                <button type="button"
                                    class="btn btn-sm btn-danger btnDeleteCell">
                                    ✕
                                </button>
                            </div>

                            <div class="card-body">
                                <div class="row g-2">
                                    <input type="hidden" name="details[${index}][cell]" value="${newCell}">
                                    <input type="hidden" name="details[${index}][is_new]" value="1">

                                    <div class="col-12">
                                        <label>Voltase</label>
                                        <input type="number" step="0.01" class="form-control"
                                            name="details[${index}][voltase]">
                                    </div>

                                    ${buildCheckField(index, 'level_air_aki', 'Level Air Aki')}
                                </div>
                            </div>
                        </div>
                    </div>
                `;

                $('#editDetailsContainer').append(html);

                const $newCard = $('#editDetailsContainer')
                    .find(`.card[data-cell="${newCell}"]`);

                $newCard.find('.status-select')
                    .val('1') // OK
                    .trigger('change');
            });

            $(document).on('click', '.btnDeleteCell', function() {
                const card = $(this).closest('.card');

                if (card.data('is-new') !== 1) {
                    Swal.fire('Tidak diizinkan', 'Cell bawaan tidak bisa dihapus', 'warning');
                    return;
                }

                card.closest('.col-md-6').remove();
            });

            function getMaxCellNumber() {
                let max = 0;
                $('.card[data-cell]').each(function() {
                    const cell = parseInt($(this).data('cell'));
                    if (cell > max) max = cell;
                });
                return max;
            }

            $(document).on('change', '.status-select', function() {

                const wrapper = $(this).closest('.check-wrapper');
                const card = $(this).closest('.card');
                const input = wrapper.find('.keterangan-input');

                if ($(this).val() === '0') { // NG
                    wrapper.addClass('ng-active');
                    card.addClass('cell-ng');
                    input.removeClass('d-none');

                } else { // OK
                    wrapper.removeClass('ng-active');
                    input.addClass('d-none').val('');

                    // cek masih ada NG lain
                    const stillNg = card.find('.status-select').filter(function() {
                        return $(this).val() === '0';
                    }).length > 0;

                    if (!stillNg) {
                        card.removeClass('cell-ng');
                    }
                }

            });

            // Trigger SETELAH plotting keterangan
            $('.form-select').trigger('change');

            let filterTimer = null;
            $('#filterStartDate').on('change', function() {
                const startVal = $(this).val();
                $('#filterEndDate').attr('min', startVal || null);
                loadTableData(1);
            });
            $('#filterEndDate').on('change', function() {
                const endVal = $(this).val();
                $('#filterStartDate').attr('max', endVal || null);
                loadTableData(1);
            });
            $('#filterTipeBaterai, #filterUnit').on('input', function() {
                clearTimeout(filterTimer);
                filterTimer = setTimeout(() => loadTableData(1), 350);
            }).on('change', function() {
                clearTimeout(filterTimer);
                loadTableData(1);
            });

            $('#btnReset').on('click', () => {
                clearTimeout(filterTimer);
                $('#filterStartDate').val('').removeAttr('max');
                $('#filterEndDate').val('').removeAttr('min');
                $('#filterUnit, #filterTipeBaterai').val('');
                loadTableData(1);
            });

            function collectNotOkDetailsEdit() {
                const list = [];

                $('#editDetailsContainer .card[data-cell]').each(function() {
                    const card = $(this);
                    const cell = card.data('cell');

                    card.find('.check-wrapper').each(function() {
                        const wrapper = $(this);
                        const select = wrapper.find('.status-select');

                        if (select.val() !== '0') return; // hanya NG

                        const label = wrapper.find('label').first().text().trim();
                        const noteInput = wrapper.find('.keterangan-input');
                        const note = noteInput.val()?.trim() || '(tidak ada keterangan)';

                        list.push(`${label} ${cell}: ${note}`);
                    });
                });

                // Overall NGs (Intercell, Kondisi Skun, Kondisi Unit, Kondisi Plug Battery)
                ['Intercell', 'Kondisi Skun', 'Kondisi Unit', 'Kondisi Plug Battery'].forEach(name => {
                    const selectId = '#edit' + name.replace(/\s+/g, '');
                    const inputId = '#editKeterangan' + name.replace(/\s+/g, '');
                    const val = $(selectId).val();

                    if (val === '0' || val === 'Tidak OK') {
                        const note = $(inputId).val()?.trim() || '(tidak ada keterangan)';
                        list.push(`${name}: ${note}`);
                    }
                });

                return list.join(' | ');
            }

            // Simpan edit (sama seperti sebelumnya)
            $('#editFormBattery').on('submit', function(e) {
                e.preventDefault();
                const id = $('#editId').val();

                // Join Negative V and Positive V grounding values before serialization
                const neg = $('#editGroundingNeg').val();
                const pos = $('#editGroundingPos').val();
                $('#editGrounding').val(neg || pos ? `${neg || '0'} / ${pos || '0'}` : '');

                // ambil keterangan hasil formatting
                const keteranganFormatted = collectNotOkDetailsEdit();
                $('#editKeterangan').val(keteranganFormatted);

                let waktuMulai = $('#editWaktuMulai').val();
                if (waktuMulai && waktuMulai.length === 8) {
                    $('#editWaktuMulai').val(waktuMulai.slice(0, 5));
                }

                let waktuSelesai = $('#editWaktuSelesai').val();
                if (waktuSelesai && waktuSelesai.length === 8) {
                    $('#editWaktuSelesai').val(waktuSelesai.slice(0, 5));
                }

                const formData = $('#editFormBattery').serialize();

                console.log(formData);

                $('#editLoading').show();
                $('#btnSaveEdit').prop('disabled', true);

                $.ajax({
                    url: `${UPDATE_URL}/${id}`,
                    method: 'POST',
                    data: formData,
                    success: function(res) {
                        if (res.status) {
                            Swal.fire('Berhasil', 'Data berhasil diperbarui', 'success');
                            $('#editModal').modal('hide');
                            loadTableData(currentPage);
                        } else {
                            Swal.fire('Gagal', res.message || 'Terjadi kesalahan', 'error');
                        }
                    },
                    error: function(xhr) {
                        Swal.fire(
                            'Error',
                            xhr.responseJSON?.message || 'Gagal menyimpan',
                            'error'
                        );
                    },
                    complete: function() {
                        $('#editLoading').hide();
                        $('#btnSaveEdit').prop('disabled', false);
                    }
                });
            });

            // Event tombol Delete
            $(document).on('click', '.btnDelete', function() {
                const id = $(this).data('id');

                Swal.fire({
                    title: 'Yakin hapus data ini?',
                    text: "Data yang dihapus tidak bisa dikembalikan!",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: 'Ya, hapus!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (!result.isConfirmed) return;

                    $.ajax({
                        url: `${DELETE_URL}/${id}`,
                        type: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                        },
                        success: function(res) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                text: res.message || 'Data derhasil dihapus',
                                timer: 1200,
                                showConfirmButton: false
                            });
                            loadTableData(currentPage);
                        },
                        error: function(xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: xhr.responseJSON?.message ||
                                    'Gagal hapus data'
                            });
                        }
                    });
                });
            });

            // Download handler for maintenance data (PDF / Excel)
            $(document).on('click', '.btn-print', function() {
                const id = $(this).data('id');
                const jenisMtc = 'Battery';

                Swal.fire({
                    title: 'Pilih Format Download',
                    text: 'Pilih PDF untuk dokumen read-only yang tidak dapat diubah.',
                    icon: 'question',
                    showDenyButton: true,
                    showCancelButton: true,
                    confirmButtonText: '<i class="mdi mdi-file-pdf-box me-1"></i> Download PDF',
                    denyButtonText: '<i class="mdi mdi-file-excel-box me-1"></i> Download Excel',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#dc3545',
                    denyButtonColor: '#198754',
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.open(
                            `/mtc/download-data/${encodeURIComponent(jenisMtc)}/${id}?format=pdf`,
                            '_blank');
                    } else if (result.isDenied) {
                        window.open(
                            `/mtc/download-data/${encodeURIComponent(jenisMtc)}/${id}?format=excel`,
                            '_blank');
                    }
                });
            });
        });
    </script>
@endsection
