@extends('layouts.app')

@section('title', 'Form Inspeksi Sipil (User Area)')

@section('styles')
    <style>
        .su-card {
            border-radius: 12px;
        }

        .su-item-card {
            border: 1px solid rgba(148, 163, 184, 0.28);
            border-radius: 10px;
            padding: 14px 16px;
            transition: border-color 0.2s ease, background-color 0.2s ease, box-shadow 0.2s ease;
        }

        .su-item-card.is-ok {
            border-color: rgba(16, 185, 129, 0.55);
            background-color: rgba(16, 185, 129, 0.04);
        }

        .su-item-card.is-ng {
            border-color: rgba(220, 53, 69, 0.65);
            background-color: rgba(220, 53, 69, 0.05);
        }

        .su-item-card.is-invalid-card {
            border-color: #dc3545 !important;
            box-shadow: 0 0 0 0.15rem rgba(220, 53, 69, 0.2);
        }

        .su-group-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 14px;
            border-radius: 8px;
            background: rgba(37, 99, 235, 0.06);
            border-left: 4px solid #2563eb;
            margin-top: 22px;
            margin-bottom: 14px;
        }

        .su-group-title {
            font-weight: 700;
            font-size: 0.95rem;
            color: #1e40af;
            margin: 0;
        }

        [data-bs-theme="dark"] .su-group-title {
            color: #93c5fd;
        }

        .su-standar {
            font-size: 0.81rem;
            color: #64748b;
            line-height: 1.4;
        }

        .su-ket-wrap {
            display: none;
            margin-top: 10px;
        }

        .su-item-card.is-ok .su-ket-wrap,
        .su-item-card.is-ng .su-ket-wrap {
            display: block;
        }

        .select2-container--default .select2-selection--single {
            min-height: 38px;
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 36px;
        }

        @media (max-width: 576px) {
            .su-toggle-group .btn {
                padding: 0.55rem 0.5rem;
                font-size: 0.95rem;
            }
        }
    </style>
@endsection

@section('content')
    <div class="page-content">
        <div class="container-fluid pb-5">

            {{-- PAGE HEADER --}}
            <div class="d-flex align-items-start justify-content-between flex-wrap gap-3 mb-4">
                <div>
                    <span
                        class="badge rounded-pill bg-info-subtle text-info border border-info-subtle px-3 py-1 fw-bold text-uppercase"
                        style="font-size: 11px; letter-spacing: 0.06em;">
                        Inspeksi Sipil User &bull; FRM/EUT/01/009/019-01
                    </span>
                    <h3 class="fw-bold fs-3 mb-1 mt-2" style="letter-spacing: -0.4px;">
                        Form Inspeksi Sipil (User Area)
                    </h3>
                    <p class="text-muted small mb-0">
                        Pengecekan kondisi bangunan, elektrikal ruangan, plumbing, &amp; aksesoris area kerja oleh user
                        departemen. Data terkumpul terpusat di Engineering.
                    </p>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="badge bg-light text-dark border px-3 py-2 fw-semibold" id="progressBadge">
                        <i class="mdi mdi-checkbox-marked-circle-outline text-primary me-1"></i>
                        <span id="checkedCount">0</span> / <span id="totalCount">0</span> Item Diperiksa
                    </span>
                </div>
            </div>

            <div class="card border-0 shadow-sm su-card">
                <div class="card-body p-4">
                    <form id="formSipilUser" novalidate>

                        {{-- META INFORMATION --}}
                        <div class="row g-3 mb-2">
                            <div class="col-lg-2 col-md-4 col-sm-6">
                                <label class="form-label fw-semibold">Tanggal <span class="text-danger">*</span></label>
                                <input type="date" id="suTanggal" name="tanggal" class="form-control"
                                    value="{{ now()->toDateString() }}" required>
                            </div>
                            <div class="col-lg-2 col-md-4 col-sm-6">
                                <label class="form-label fw-semibold">Waktu Mulai <span class="text-danger">*</span></label>
                                <input type="text" id="suWaktuMulai" name="waktu_mulai" class="form-control"
                                    placeholder="HH:mm" value="{{ now()->format('H:i') }}" required>
                            </div>
                            <div class="col-lg-2 col-md-4 col-sm-6">
                                <label class="form-label fw-semibold">Waktu Selesai</label>
                                <input type="text" id="suWaktuSelesai" name="waktu_selesai" class="form-control"
                                    placeholder="HH:mm">
                            </div>
                            <div class="col-lg-2 col-md-4 col-sm-6">
                                <label class="form-label fw-semibold">Area / Gedung <span
                                        class="text-danger">*</span></label>
                                <select id="suArea" name="area" class="form-select" required>
                                    <option value="">Memuat area...</option>
                                </select>
                            </div>
                            <div class="col-lg-2 col-md-4 col-sm-6">
                                <label class="form-label fw-semibold">Lokasi</label>
                                <input type="text" id="suLokasi" name="lokasi" class="form-control bg-light"
                                    placeholder="Otomatis dari area" readonly>
                            </div>
                            <div class="col-lg-2 col-md-4 col-sm-6">
                                <label class="form-label fw-semibold">Departemen <span class="text-danger">*</span></label>
                                <input type="text" id="suDepartemen" name="departemen" class="form-control bg-light"
                                    placeholder="Departemen" required readonly>
                            </div>
                        </div>

                        <hr class="my-4">

                        {{-- CHECKLIST CONTAINER (Loaded via API) --}}
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                            <div>
                                <h5 class="fw-bold mb-0">Daftar Pemeriksaan Kondisi Sipil</h5>
                                <small class="text-muted">Pilih <strong>Ya</strong> jika kondisi sesuai standar, atau
                                    <strong>Tidak</strong> (wajib isi keterangan) jika ditemukan ketidaksesuaian.</small>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-success fw-semibold" id="btnCheckAllOk">
                                <i class="mdi mdi-check-all me-1"></i> Tandai Semua "Ya"
                            </button>
                        </div>

                        <div id="checklistContainer">
                            <div class="text-center py-5 text-muted">
                                <div class="spinner-border text-primary mb-2" role="status"></div>
                                <div>Memuat daftar pemeriksaan dari server Engineering...</div>
                            </div>
                        </div>

                        {{-- CATATAN --}}
                        <div class="mt-4">
                            <label class="form-label fw-bold">Catatan Tambahan</label>
                            <textarea id="suCatatan" name="catatan" class="form-control" rows="3"
                                placeholder="Tuliskan catatan tambahan atau temuan umum di area (opsional)..."></textarea>
                        </div>

                        {{-- SUBMIT --}}
                        <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                            <button type="button" class="btn btn-light border px-4" id="btnResetForm">
                                <i class="mdi mdi-restore me-1"></i> Reset
                            </button>
                            <button type="submit" class="btn btn-primary px-4 fw-semibold" id="btnSubmitForm">
                                <i class="mdi mdi-send-check-outline me-1"></i> Kirim Laporan Inspeksi
                            </button>
                        </div>

                    </form>
                </div>
            </div>

        </div>
    </div>

    {{-- MODAL PILIH APPROVER (Staff & Supervisor) --}}
    <div class="modal fade" id="modalApprover" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-bottom">
                    <div>
                        <h5 class="modal-title fw-bold mb-0">Konfirmasi Approver Laporan</h5>
                        <small class="text-muted">Pilih Staff &amp; Supervisor dari departemen area terkait</small>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Diperiksa Oleh (Staff Departemen)</label>
                        <select class="form-select" id="suStaffDropdown">
                            <option value="">Pilih Staff Departemen...</option>
                        </select>
                        <div class="form-text">User departemen terkait yang memiliki permission approver staff.</div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold">Diketahui Oleh (Supervisor Departemen)</label>
                        <select class="form-select" id="suSupervisorDropdown">
                            <option value="">Pilih Supervisor Departemen...</option>
                        </select>
                        <div class="form-text">User departemen terkait yang memiliki permission approver supervisor.</div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary fw-semibold px-4" id="btnConfirmSubmit">
                        <span class="spinner-border spinner-border-sm me-1 d-none" id="submitSpinner"></span>
                        Kirim Sekarang
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        /**
         * =========================================================================
         * KONFIGURASI PORTABEL (Siap dimigrasikan ke repo departemen lain)
         * Saat memindahkan view ini ke repo Produksi / Warehouse / QC / HRGA / EXP:
         *  1. Ubah `apiBase` ke URL API server Engineering (misal: "https://eng.example.com/api/mtc/sipil-user")
         *  2. Ubah `sourceApp` sesuai nama aplikasi/departemen pengirim
         *  3. Isi `defaultDept` jika ingin memfilter area otomatis per departemen
         *  4. Isi `apiKey` jika server Engineering mengaktifkan MTC_EXTERNAL_API_KEY
         * =========================================================================
         */
        const SIPIL_USER_CONFIG = {
            apiBase: "{{ url('/api/mtc/sipil-user') }}",
            sourceApp: "engineering",
            defaultDept: @json(auth()->user()->departemen ?? ''),
            apiKey: "",
            currentUserId: @json(auth()->id()),
            currentUserName: @json(auth()->user()->username ?? ''),
        };

        $(document).ready(function() {
            let checklistGroups = [];
            let areaMap = {};
            let approversCache = {
                staff: [],
                supervisor: []
            };
            let pendingPayload = null;

            const timePickerStart = flatpickr('#suWaktuMulai', {
                enableTime: true,
                noCalendar: true,
                dateFormat: 'H:i',
                time_24hr: true,
                defaultDate: $('#suWaktuMulai').val() || '08:00',
            });

            const timePickerEnd = flatpickr('#suWaktuSelesai', {
                enableTime: true,
                noCalendar: true,
                dateFormat: 'H:i',
                time_24hr: true,
            });

            function buildHeaders() {
                const headers = {
                    'Accept': 'application/json'
                };
                if (SIPIL_USER_CONFIG.apiKey) {
                    headers['X-API-KEY'] = SIPIL_USER_CONFIG.apiKey;
                }
                const csrf = $('meta[name="csrf-token"]').attr('content');
                if (csrf) {
                    headers['X-CSRF-TOKEN'] = csrf;
                }
                return headers;
            }

            function loadConfig() {
                const params = {};
                if (SIPIL_USER_CONFIG.defaultDept) {
                    params.dept = SIPIL_USER_CONFIG.defaultDept;
                }

                $.ajax({
                    url: `${SIPIL_USER_CONFIG.apiBase}/config`,
                    type: 'GET',
                    data: params,
                    headers: buildHeaders(),
                    success: function(res) {
                        if (!res || !res.status || !res.data) {
                            $('#checklistContainer').html(
                                '<div class="alert alert-danger">Gagal memuat konfigurasi form.</div>'
                            );
                            return;
                        }

                        const data = res.data;
                        populateAreas(data.areas || []);
                        checklistGroups = data.checklist_groups || [];
                        approversCache = data.approvers || {
                            staff: [],
                            supervisor: []
                        };
                        renderChecklists(checklistGroups);
                        populateApprovers(approversCache);
                    },
                    error: function(xhr) {
                        const msg = xhr.responseJSON?.message ||
                            'Tidak dapat terhubung ke server API Engineering.';
                        $('#checklistContainer').html(`<div class="alert alert-danger">${msg}</div>`);
                    }
                });
            }

            function populateAreas(areas) {
                areaMap = {};
                const $area = $('#suArea');
                $area.empty().append('<option value="">-- Pilih Area / Gedung --</option>');

                if (!areas.length) {
                    const deptInfo = SIPIL_USER_CONFIG.defaultDept ? ` (${SIPIL_USER_CONFIG.defaultDept})` : '';
                    $area.append(
                        `<option value="" disabled>Tidak ada area Sipil untuk departemen Anda${escapeHtml(deptInfo)}</option>`
                    );
                } else {
                    areas.forEach(a => {
                        areaMap[a.nama_mesin] = a;
                        $area.append(
                            `<option value="${escapeHtml(a.nama_mesin)}">${escapeHtml(a.nama_mesin)} (${escapeHtml(a.dept || '-')})</option>`
                        );
                    });
                }

                if ($.fn.select2) {
                    $area.select2({
                        placeholder: '-- Pilih Area / Gedung --',
                        allowClear: true,
                        width: '100%'
                    });
                }
            }

            function normalizeClientDept(dept) {
                const raw = (dept || '').trim().toLowerCase();
                if (!raw) return '';
                if (['eng', 'engineering', 'eut', 'epr'].includes(raw)) return 'ENG';
                if (['prd', 'produksi', 'production', 'prod'].includes(raw)) return 'PRD';
                if (['wrh', 'warehouse', 'gudang', 'wh'].includes(raw)) return 'WRH';
                if (['qc', 'quality control', 'quality_control', 'qa'].includes(raw)) return 'QC';
                if (['hrga', 'hr', 'ga', 'hrd', 'human resource', 'human resources'].includes(raw)) return 'HRGA';
                if (['exp', 'expedisi', 'ekspedisi'].includes(raw)) return 'EXP';
                if (raw === 'it') return 'IT';
                return raw.toUpperCase();
            }

            function populateApprovers(approvers, deptFilter) {
                const targetCode = normalizeClientDept(deptFilter);

                const filterByDept = (list) => {
                    if (!targetCode) return list || [];
                    return (list || []).filter(u => {
                        const uCode = u.dept_code || normalizeClientDept(u.departemen);
                        return uCode === targetCode;
                    });
                };

                const staffList = filterByDept(approvers.staff);
                const $staff = $('#suStaffDropdown');
                $staff.empty().append('<option value="">Pilih Staff Departemen</option>');
                if (!staffList.length) {
                    $staff.append(
                        `<option value="" disabled>Tidak ada Staff ber-permission di dept ${escapeHtml(deptFilter || targetCode)}</option>`
                    );
                } else {
                    staffList.forEach(u => {
                        const deptLabel = u.departemen ? ` (${u.departemen})` : '';
                        $staff.append(
                            `<option value="${u.id}">${escapeHtml(u.username)}${escapeHtml(deptLabel)}</option>`
                        );
                    });
                }

                const spvList = filterByDept(approvers.supervisor);
                const $spv = $('#suSupervisorDropdown');
                $spv.empty().append('<option value="">Pilih Supervisor Departemen</option>');
                if (!spvList.length) {
                    $spv.append(
                        `<option value="" disabled>Tidak ada Supervisor ber-permission di dept ${escapeHtml(deptFilter || targetCode)}</option>`
                    );
                } else {
                    spvList.forEach(u => {
                        const deptLabel = u.departemen ? ` (${u.departemen})` : '';
                        $spv.append(
                            `<option value="${u.id}">${escapeHtml(u.username)}${escapeHtml(deptLabel)}</option>`
                        );
                    });
                }
            }

            function renderChecklists(groups) {
                if (!groups.length) {
                    $('#checklistContainer').html(
                        '<div class="alert alert-warning">Master checklist Sipil User belum tersedia.</div>');
                    return;
                }

                let totalItems = 0;
                let html = '';

                groups.forEach((group, gIdx) => {
                    const items = group.active_checklists || group.activeChecklists || [];
                    totalItems += items.length;

                    html += `
                        <div class="su-group-header">
                            <h6 class="su-group-title">${gIdx + 1}. ${escapeHtml(group.nama_group)}</h6>
                            <span class="badge bg-primary-subtle text-primary fw-semibold">${items.length} Item</span>
                        </div>
                        <div class="row g-3">
                    `;

                    items.forEach(chk => {
                        const fieldKey = chk.field_key || `chk_${chk.id}`;
                        html += `
                            <div class="col-md-6 col-12">
                                <div class="su-item-card h-100" data-checklist-id="${chk.id}" data-field-key="${escapeHtml(fieldKey)}" data-label="${escapeHtml(chk.label)}">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                        <span class="fw-bold">${escapeHtml(chk.label)}</span>
                                        <span class="badge bg-secondary-subtle text-secondary su-status-pill" style="font-size: 10.5px;">Belum diisi</span>
                                    </div>
                                    <div class="su-standar mb-3">${escapeHtml(chk.standar || '-')}</div>

                                    <div class="btn-group btn-group-sm w-100 su-toggle-group" role="group">
                                        <input type="radio" class="btn-check su-status-radio" name="chk_${chk.id}" id="chk_${chk.id}_ok" value="ok">
                                        <label class="btn btn-outline-success fw-semibold" for="chk_${chk.id}_ok">
                                            <i class="mdi mdi-check-circle-outline me-1"></i> Ya (Sesuai)
                                        </label>

                                        <input type="radio" class="btn-check su-status-radio" name="chk_${chk.id}" id="chk_${chk.id}_ng" value="ng">
                                        <label class="btn btn-outline-danger fw-semibold" for="chk_${chk.id}_ng">
                                            <i class="mdi mdi-close-circle-outline me-1"></i> Tidak (Temuan)
                                        </label>
                                    </div>

                                    <div class="su-ket-wrap">
                                        <input type="text" class="form-control form-control-sm su-ket-input"
                                            placeholder="Keterangan (opsional)">
                                    </div>
                                </div>
                            </div>
                        `;
                    });

                    html += '</div>';
                });

                $('#checklistContainer').html(html);
                $('#totalCount').text(totalItems);
                updateProgressCount();
            }

            function updateProgressCount() {
                const checked = $('.su-item-card').filter(function() {
                    return $(this).find('.su-status-radio:checked').length > 0;
                }).length;
                $('#checkedCount').text(checked);
            }

            function escapeHtml(str) {
                if (str === null || str === undefined) return '';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            // Area change auto-fill Lokasi & Departemen
            $('#suArea').on('change', function() {
                const areaName = $(this).val();
                const info = areaMap[areaName];
                if (info) {
                    $('#suLokasi').val(info.lokasi || '');
                    $('#suDepartemen').val(info.dept || '');
                }
            });

            // Click again to uncheck radio
            $(document).on('click', '.su-status-radio', function() {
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

            // Status radio change
            $(document).on('change', '.su-status-radio', function() {
                const $card = $(this).closest('.su-item-card');
                const $checked = $card.find('.su-status-radio:checked');
                const $ket = $card.find('.su-ket-input');
                const $pill = $card.find('.su-status-pill');

                $card.removeClass('is-ok is-ng is-invalid-card');
                $ket.removeClass('is-invalid');

                if ($checked.length === 0) {
                    $ket.val('').prop('required', false).attr('placeholder', 'Keterangan (opsional)');
                    $pill.attr('class', 'badge bg-secondary-subtle text-secondary su-status-pill').text('Belum diisi');
                } else if ($checked.val() === 'ok') {
                    $card.addClass('is-ok');
                    $ket.prop('required', false).attr('placeholder', 'Keterangan kondisi (opsional)');
                    $pill.attr('class', 'badge bg-success-subtle text-success su-status-pill').text('Ya');
                } else {
                    $card.addClass('is-ng');
                    $ket.prop('required', true).attr('placeholder',
                        'Wajib isi keterangan temuan / kerusakan...');
                    $pill.attr('class', 'badge bg-danger-subtle text-danger su-status-pill').text('Tidak');
                }

                updateProgressCount();
            });

            // Quick mark all OK
            $('#btnCheckAllOk').on('click', function() {
                $('.su-item-card').each(function() {
                    const $ok = $(this).find('.su-status-radio[value="ok"]');
                    $(this).find('.su-status-radio').data('waschecked', false);
                    $ok.data('waschecked', true);
                    if (!$ok.prop('checked')) {
                        $ok.prop('checked', true).trigger('change');
                    }
                });
            });

            // Reset form
            $('#btnResetForm').on('click', function() {
                $('#formSipilUser')[0].reset();
                $('#suArea').val('').trigger('change');
                $('.su-item-card').removeClass('is-ok is-ng is-invalid-card');
                $('.su-status-radio').prop('checked', false).data('waschecked', false);
                $('.su-ket-input').val('').removeClass('is-invalid').prop('required', false);
                $('.su-status-pill').attr('class',
                    'badge bg-secondary-subtle text-secondary su-status-pill').text('Belum diisi');
                updateProgressCount();
            });

            // Form Submit -> Validate -> Show Approver Modal
            $('#formSipilUser').on('submit', function(e) {
                e.preventDefault();

                const tanggal = $('#suTanggal').val();
                const waktuMulai = $('#suWaktuMulai').val();
                const waktuSelesai = $('#suWaktuSelesai').val();
                const area = $('#suArea').val();
                const lokasi = $('#suLokasi').val();
                const departemen = $('#suDepartemen').val();
                const catatan = $('#suCatatan').val();

                if (!tanggal || !waktuMulai || !area || !departemen) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Data Header Belum Lengkap',
                        text: 'Harap lengkapi Tanggal, Waktu Mulai, Area/Gedung, dan Departemen.'
                    });
                    return;
                }

                const checklistPayload = [];
                let missingNgKet = [];

                $('.su-item-card').each(function() {
                    const $card = $(this);
                    $card.removeClass('is-invalid-card');
                    const $checked = $card.find('.su-status-radio:checked');
                    if ($checked.length === 0) return;

                    const status = $checked.val();
                    const ket = ($card.find('.su-ket-input').val() || '').trim();

                    if (status === 'ng' && ket === '') {
                        $card.addClass('is-invalid-card');
                        $card.find('.su-ket-input').addClass('is-invalid');
                        missingNgKet.push($card.data('label'));
                    }

                    checklistPayload.push({
                        checklist_id: $card.data('checklist-id'),
                        field_key: $card.data('field-key'),
                        status: status,
                        keterangan: ket || null,
                    });
                });

                if (checklistPayload.length === 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Checklist Kosong',
                        text: 'Minimal periksa 1 item checklist sebelum mengirim laporan.'
                    });
                    return;
                }

                if (missingNgKet.length > 0) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Keterangan Temuan Wajib Diisi',
                        html: `Item berikut berstatus <strong>Tidak</strong> tetapi belum memiliki keterangan:<br><small class="text-danger">${escapeHtml(missingNgKet.join(', '))}</small>`
                    });
                    return;
                }

                pendingPayload = {
                    tanggal: tanggal,
                    waktu_mulai: waktuMulai,
                    waktu_selesai: waktuSelesai || null,
                    area: area,
                    lokasi: lokasi || null,
                    departemen: departemen,
                    catatan: catatan || null,
                    checklists: checklistPayload,
                    source_app: SIPIL_USER_CONFIG.sourceApp,
                    created_by: SIPIL_USER_CONFIG.currentUserId || null,
                    submitted_by_name: SIPIL_USER_CONFIG.currentUserName || null,
                };

                populateApprovers(approversCache, departemen || SIPIL_USER_CONFIG.defaultDept);
                $('#modalApprover').modal('show');
            });

            // Confirm submit from Modal Approver
            $('#btnConfirmSubmit').on('click', function() {
                if (!pendingPayload) return;

                const staffId = $('#suStaffDropdown').val();
                const supervisorId = $('#suSupervisorDropdown').val();

                if (!staffId || !supervisorId) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Pilih Approver',
                        text: 'Harap pilih Staff Departemen dan Supervisor Departemen terlebih dahulu.'
                    });
                    return;
                }

                pendingPayload.staff_id = staffId;
                pendingPayload.supervisor_id = supervisorId;

                const $btn = $('#btnConfirmSubmit');
                $btn.prop('disabled', true);
                $('#submitSpinner').removeClass('d-none');

                $.ajax({
                    url: `${SIPIL_USER_CONFIG.apiBase}/store`,
                    type: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify(pendingPayload),
                    headers: buildHeaders(),
                    success: function(res) {
                        $('#modalApprover').modal('hide');
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil Terkirim!',
                            text: res.message ||
                                'Data inspeksi sipil user berhasil disimpan.',
                            timer: 1800,
                            showConfirmButton: false
                        }).then(() => {
                            $('#btnResetForm').trigger('click');
                            $('#suStaffDropdown').val('');
                            $('#suSupervisorDropdown').val('');
                            pendingPayload = null;
                        });
                    },
                    error: function(xhr) {
                        const msg = xhr.responseJSON?.message ||
                            'Gagal mengirim laporan ke server Engineering.';
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal Menyimpan',
                            text: msg
                        });
                    },
                    complete: function() {
                        $btn.prop('disabled', false);
                        $('#submitSpinner').addClass('d-none');
                    }
                });
            });

            loadConfig();
        });
    </script>
@endsection
