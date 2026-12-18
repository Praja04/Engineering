@extends('layouts.app')

@section('title', 'Manage User')

@section('styles')
    <style>
        .mu-kpi-card {
            border: 1px solid var(--vz-border-color, #e9ebec);
            border-radius: 12px;
            transition: transform 0.18s ease, box-shadow 0.18s ease;
        }

        .mu-kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.06);
        }

        .mu-avatar-circle {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            object-fit: cover;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 14px;
            letter-spacing: 0.03em;
            flex-shrink: 0;
            border: 2px solid var(--vz-card-bg-custom, #fff);
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.1);
        }

        .mu-avatar-lg {
            width: 64px;
            height: 64px;
            font-size: 20px;
        }

        .mu-avatar-preview {
            width: 84px;
            height: 84px;
            border-radius: 50%;
            object-fit: cover;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 26px;
            border: 3px solid var(--vz-primary-bg-subtle, #e0e7ff);
            background: var(--vz-light, #f3f6f9);
            color: var(--vz-primary, #405189);
            overflow: hidden;
        }

        .mu-avatar-clickable {
            cursor: pointer;
            transition: transform 0.16s ease, box-shadow 0.16s ease;
        }

        .mu-avatar-clickable:hover {
            transform: scale(1.06);
            box-shadow: 0 4px 12px rgba(64, 81, 137, 0.25);
        }

        .mu-user-card {
            border: 1px solid var(--vz-border-color, #e9ebec);
            border-radius: 14px;
            overflow: hidden;
            transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .mu-user-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
            border-color: rgba(64, 81, 137, 0.25);
        }

        .mu-card-accent {
            height: 5px;
            width: 100%;
        }

        .mu-meta-row {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12.5px;
            color: var(--vz-secondary-color, #6c757d);
            padding: 3px 0;
        }

        .mu-meta-row i {
            font-size: 14px;
            opacity: 0.8;
            flex-shrink: 0;
        }

        .mu-meta-row span {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .mu-table th {
            font-size: 11.5px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            font-weight: 600;
            color: var(--vz-secondary-color, #6c757d);
            white-space: nowrap;
        }

        .mu-table td {
            vertical-align: middle;
        }

        .mu-section-label {
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--vz-secondary-color, #6c757d);
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .mu-section-label::after {
            content: "";
            flex: 1;
            height: 1px;
            background: var(--vz-border-color, #e9ebec);
        }

        .mu-view-btn.active {
            background-color: var(--vz-primary, #405189) !important;
            color: #fff !important;
            border-color: var(--vz-primary, #405189) !important;
        }

        .mu-empty-state {
            padding: 48px 16px;
            text-align: center;
        }
    </style>
@endsection

@section('content')
    @php
        $jabatanOptions = [
            'admin' => 'Administrator',
            'dept_head' => 'Head of Departemen',
            'supervisor' => 'Supervisor',
            'foreman' => 'Foreman',
            'staff' => 'Staff',
            'operator' => 'Operator',
        ];

        $departemenOptions = [
            'engineering' => 'Engineering',
            'quality control' => 'Quality Control',
            'produksi' => 'Produksi',
            'warehouse' => 'Warehouse',
            'hrga' => 'HRGA',
            'expedisi' => 'Expedisi',
            'it' => 'IT',
        ];

        $bagianOptions = [
            'Engineering' => 'Engineering',
            'Engineering Kalibrasi' => 'Engineering Kalibrasi',
            'Engineering Maintenance & Improvement' => 'Engineering Maintenance & Improvement',
            'Engineering Produksi' => 'Engineering Produksi',
            'Engineering Produksi (EPR)' => 'Engineering Produksi (EPR)',
            'Engineering WWTP' => 'Engineering WWTP',
            'Engineering Workshop & Project' => 'Engineering Workshop & Project',
            'dokumen_control' => 'Dokumen Control',
            'quality control' => 'Quality Control',
            'produksi' => 'Produksi',
            'warehouse' => 'Warehouse',
            'hrga' => 'HRGA',
            'expedisi' => 'Expedisi',
            'IT' => 'IT',
            'Perakitan' => 'Perakitan',
            'Pengemasan' => 'Pengemasan',
            'Sortir' => 'Sortir',
        ];
    @endphp

    <div class="page-content">
        <div class="container-fluid">
            {{-- Page Header --}}
            <div class="row">
                <div class="col-12">
                    <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                        <div>
                            <h4 class="mb-0 fw-bold">Manage Users</h4>
                            <p class="text-muted mb-0 fs-13">Kelola akun pengguna, identitas lengkap, departemen, dan jabatan
                                struktural</p>
                        </div>
                        <div class="page-title-right d-flex align-items-center gap-2 mt-2 mt-sm-0">
                            <ol class="breadcrumb m-0 d-none d-md-flex me-2">
                                <li class="breadcrumb-item"><a href="javascript:void(0);">Data Master</a></li>
                                <li class="breadcrumb-item active">Manage User</li>
                            </ol>
                            <button type="button" class="btn btn-primary" id="btnOpenAddModal" data-bs-toggle="modal"
                                data-bs-target="#addmemberModal">
                                <i class="ri-user-add-line align-bottom me-1"></i> Tambah User
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- KPI Summary Strip --}}
            <div class="row g-3 mb-3">
                <div class="col-xl-3 col-sm-6">
                    <div class="card mu-kpi-card mb-0">
                        <div class="card-body py-3">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <p class="text-muted text-uppercase fw-semibold fs-11 mb-1">Total Pengguna</p>
                                    <h4 class="mb-0 fw-bold" id="kpiTotalUsers">0</h4>
                                </div>
                                <div class="avatar-sm flex-shrink-0">
                                    <span class="avatar-title bg-primary-subtle rounded-3 fs-20">
                                        <i class="ri-team-line"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6">
                    <div class="card mu-kpi-card mb-0">
                        <div class="card-body py-3">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <p class="text-muted text-uppercase fw-semibold fs-11 mb-1">Dept. Engineering</p>
                                    <h4 class="mb-0 fw-bold" id="kpiEngUsers">0</h4>
                                </div>
                                <div class="avatar-sm flex-shrink-0">
                                    <span class="avatar-title bg-info-subtle text-info rounded-3 fs-20">
                                        <i class="ri-tools-line"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6">
                    <div class="card mu-kpi-card mb-0">
                        <div class="card-body py-3">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <p class="text-muted text-uppercase fw-semibold fs-11 mb-1">Supervisor &amp; Dept Head
                                    </p>
                                    <h4 class="mb-0 fw-bold" id="kpiLeaderUsers">0</h4>
                                </div>
                                <div class="avatar-sm flex-shrink-0">
                                    <span class="avatar-title bg-warning-subtle text-warning rounded-3 fs-20">
                                        <i class="ri-shield-star-line"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6">
                    <div class="card mu-kpi-card mb-0">
                        <div class="card-body py-3">
                            <div class="d-flex align-items-center justify-content-between">
                                <div>
                                    <p class="text-muted text-uppercase fw-semibold fs-11 mb-1">Departemen Terdaftar</p>
                                    <h4 class="mb-0 fw-bold" id="kpiTotalDepts">0</h4>
                                </div>
                                <div class="avatar-sm flex-shrink-0">
                                    <span class="avatar-title bg-success-subtle text-success rounded-3 fs-20">
                                        <i class="ri-building-2-line"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Filter & View Switcher Toolbar --}}
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body py-3">
                    <div class="row g-2 align-items-center">
                        <div class="col-lg-3 col-md-6">
                            <div class="search-box">
                                <input type="text" class="form-control" id="searchMemberList"
                                    placeholder="Cari nama lengkap, username, NIK, email, bagian..." />
                                <i class="ri-search-line search-icon"></i>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-3 col-sm-6">
                            <select class="form-select" id="filterDepartemen">
                                <option value="">Semua Departemen</option>
                            </select>
                        </div>
                        <div class="col-lg-2 col-md-3 col-sm-6">
                            <select class="form-select" id="filterJabatan">
                                <option value="">Semua Jabatan</option>
                                @foreach ($jabatanOptions as $val => $label)
                                    <option value="{{ $val }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-4 col-md-12">
                            <div class="d-flex align-items-center justify-content-lg-end justify-content-between gap-2">
                                <span class="badge bg-light text-body border px-2 py-2 fs-12 fw-medium" id="userCountBadge">
                                    0 user
                                </span>
                                <div class="btn-group" role="group" aria-label="View Mode">
                                    <button type="button" id="list-view-button"
                                        class="btn btn-outline-secondary btn-sm mu-view-btn active" title="Tampilan Tabel">
                                        <i class="ri-table-line fs-15"></i>
                                    </button>
                                    <button type="button" id="grid-view-button"
                                        class="btn btn-outline-secondary btn-sm mu-view-btn" title="Tampilan Kartu">
                                        <i class="ri-grid-fill fs-15"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Table View Container (Default) --}}
            <div class="card border-0 shadow-sm" id="tableViewContainer">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 mu-table">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3" style="width: 48px;">#</th>
                                    <th>Pengguna</th>
                                    <th>NIK</th>
                                    <th>Email</th>
                                    <th>Jabatan</th>
                                    <th>Departemen &amp; Bagian</th>
                                    <th class="text-end pe-3" style="width: 120px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="userTableBody">
                                <tr>
                                    <td colspan="7" class="text-center py-5 text-muted">
                                        <div class="spinner-border spinner-border-sm text-primary me-2" role="status">
                                        </div>
                                        Memuat data pengguna...
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-transparent border-top py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2 d-none"
                    id="tablePaginationFooter">
                    <div class="d-flex align-items-center gap-2">
                        <label for="tablePerPage" class="text-muted fs-12 mb-0">Baris:</label>
                        <select id="tablePerPage" class="form-select form-select-sm" style="width: auto;">
                            <option value="10" selected>10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="0">Semua</option>
                        </select>
                        <span class="text-muted fs-12" id="tablePaginationInfo">Menampilkan 0 data</span>
                    </div>
                    <nav aria-label="User table pagination">
                        <ul class="pagination pagination-sm mb-0" id="tablePaginationNav"></ul>
                    </nav>
                </div>
            </div>

            {{-- Grid View Container --}}
            <div class="d-none mb-4" id="gridViewContainer">
                <div class="row g-3" id="team-member-list"></div>
            </div>

            {{-- ==================== MODAL TAMBAH USER ==================== --}}
            <div class="modal fade" id="addmemberModal" tabindex="-1" aria-labelledby="addMemberLabel"
                aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content border-0 shadow-lg">
                        <div class="modal-header border-bottom py-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar-xs">
                                    <span class="avatar-title bg-primary-subtle text-primary rounded-circle fs-16">
                                        <i class="ri-user-add-line"></i>
                                    </span>
                                </span>
                                <div>
                                    <h5 class="modal-title fw-bold mb-0" id="addMemberLabel">Tambah Pengguna Baru</h5>
                                    <small class="text-muted">Lengkapi informasi akun dan posisi organisasi
                                        pengguna</small>
                                </div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"
                                aria-label="Close"></button>
                        </div>
                        <form id="memberlist-form" class="needs-validation" enctype="multipart/form-data" novalidate>
                            <div class="modal-body p-4">
                                {{-- Foto Profil --}}
                                <div class="d-flex align-items-center gap-3 p-3 rounded-3 bg-light-subtle border mb-4">
                                    <div class="mu-avatar-preview flex-shrink-0" id="addAvatarPreviewBox">
                                        <i class="ri-user-line text-muted"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <label for="member-image-input" class="form-label fw-semibold mb-1">Foto Profil
                                            <span class="text-muted fw-normal">(Opsional)</span></label>
                                        <input class="form-control form-control-sm" id="member-image-input"
                                            type="file" name="image"
                                            accept="image/png, image/jpeg, image/jpg, image/webp" />
                                        <small class="text-muted">Format JPG, PNG, atau WEBP maksimal 2MB. Jika kosong,
                                            avatar inisial otomatis digunakan.</small>
                                    </div>
                                </div>

                                <div class="mu-section-label"><i class="ri-id-card-line"></i> Identitas Akun</div>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-6">
                                        <label for="addFullname" class="form-label fw-medium">Nama Lengkap</label>
                                        <input type="text" class="form-control" id="addFullname" name="fullname"
                                            placeholder="Contoh: Budi Santoso" />
                                    </div>
                                    <div class="col-md-6">
                                        <label for="teammembersName" class="form-label fw-medium">Username <span
                                                class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="teammembersName" name="username"
                                            placeholder="Contoh: budi_eng" required />
                                        <div class="invalid-feedback">Username wajib diisi.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="email" class="form-label fw-medium">Email <span
                                                class="text-danger">*</span></label>
                                        <input type="email" class="form-control" id="email" name="email"
                                            placeholder="nama@pt-bas-id.com" required />
                                        <div class="invalid-feedback">Masukkan alamat email yang valid.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="nik" class="form-label fw-medium">NIK <span
                                                class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="nik" name="nik"
                                            placeholder="Nomor Induk Karyawan" required />
                                        <div class="invalid-feedback">NIK wajib diisi.</div>
                                    </div>
                                </div>

                                <div class="mu-section-label"><i class="ri-building-line"></i> Organisasi &amp; Jabatan
                                </div>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-4">
                                        <label for="designation" class="form-label fw-medium">Jabatan <span
                                                class="text-danger">*</span></label>
                                        <select class="form-select" id="designation" name="jabatan" required>
                                            <option value="" disabled selected>Pilih Jabatan</option>
                                            @foreach ($jabatanOptions as $val => $label)
                                                <option value="{{ $val }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <div class="invalid-feedback">Pilih jabatan pengguna.</div>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="departemen" class="form-label fw-medium">Departemen <span
                                                class="text-danger">*</span></label>
                                        <select class="form-select" id="departemen" name="departemen" required>
                                            <option value="" disabled selected>Pilih Departemen</option>
                                            @foreach ($departemenOptions as $val => $label)
                                                <option value="{{ $val }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <div class="invalid-feedback">Pilih departemen pengguna.</div>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="bagian" class="form-label fw-medium">Bagian / Section <span
                                                class="text-danger">*</span></label>
                                        <select class="form-select" id="bagian" name="bagian" required>
                                            <option value="" disabled selected>Pilih Bagian</option>
                                            @foreach ($bagianOptions as $val => $label)
                                                <option value="{{ $val }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                        <div class="invalid-feedback">Pilih bagian pengguna.</div>
                                    </div>
                                </div>

                                <div class="mu-section-label"><i class="ri-lock-password-line"></i> Keamanan</div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="password" class="form-label fw-medium">Password <span
                                                class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="password" name="password"
                                                placeholder="Minimal 6 karakter" minlength="6" required />
                                            <button class="btn btn-outline-secondary toggle-pwd-btn" type="button"
                                                data-target="#password">
                                                <i class="ri-eye-line"></i>
                                            </button>
                                            <div class="invalid-feedback">Password minimal 6 karakter.</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer border-top py-3">
                                <button type="button" class="btn btn-light border"
                                    data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary px-4" id="btnAddSubmit">
                                    <i class="ri-save-line me-1"></i> Simpan User
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- ==================== MODAL EDIT USER ==================== --}}
            <div class="modal fade" id="editMemberModal" tabindex="-1" aria-labelledby="editMemberLabel"
                aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content border-0 shadow-lg">
                        <div class="modal-header border-bottom py-3">
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar-xs">
                                    <span class="avatar-title bg-info-subtle text-info rounded-circle fs-16">
                                        <i class="ri-user-settings-line"></i>
                                    </span>
                                </span>
                                <div>
                                    <h5 class="modal-title fw-bold mb-0" id="editMemberLabel">Edit Data Pengguna</h5>
                                    <small class="text-muted">Perbarui profil, departemen, jabatan, atau reset
                                        password</small>
                                </div>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"
                                aria-label="Close"></button>
                        </div>
                        <form id="editMemberForm" class="needs-validation" enctype="multipart/form-data" novalidate>
                            <input type="hidden" id="editUserId" name="user_id">
                            <div class="modal-body p-4">
                                {{-- Foto Profil --}}
                                <div class="d-flex align-items-center gap-3 p-3 rounded-3 bg-light-subtle border mb-4">
                                    <div class="mu-avatar-preview flex-shrink-0" id="editAvatarPreviewBox">
                                        <i class="ri-user-line text-muted"></i>
                                    </div>
                                    <div class="flex-grow-1">
                                        <label for="editImage" class="form-label fw-semibold mb-1">Ganti Foto Profil <span
                                                class="text-muted fw-normal">(Opsional)</span></label>
                                        <input type="file" class="form-control form-control-sm" id="editImage"
                                            name="image" accept="image/png, image/jpeg, image/jpg, image/webp">
                                        <small class="text-muted">Biarkan kosong jika tetap menggunakan foto saat
                                            ini.</small>
                                    </div>
                                </div>

                                <div class="mu-section-label"><i class="ri-id-card-line"></i> Identitas Akun</div>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-6">
                                        <label for="editFullname" class="form-label fw-medium">Nama Lengkap</label>
                                        <input type="text" class="form-control" id="editFullname" name="fullname"
                                            placeholder="Masukkan nama lengkap">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="editUsername" class="form-label fw-medium">Username <span
                                                class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="editUsername" name="username"
                                            required>
                                        <div class="invalid-feedback">Username wajib diisi.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="editEmail" class="form-label fw-medium">Email <span
                                                class="text-danger">*</span></label>
                                        <input type="email" class="form-control" id="editEmail" name="email"
                                            required>
                                        <div class="invalid-feedback">Email wajib diisi dengan format yang benar.</div>
                                    </div>
                                    <div class="col-md-6">
                                        <label for="editNik" class="form-label fw-medium">NIK <span
                                                class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="editNik" name="nik"
                                            required>
                                        <div class="invalid-feedback">NIK wajib diisi.</div>
                                    </div>
                                </div>

                                <div class="mu-section-label"><i class="ri-building-line"></i> Organisasi &amp; Jabatan
                                </div>
                                <div class="row g-3 mb-4">
                                    <div class="col-md-4">
                                        <label for="editJabatan" class="form-label fw-medium">Jabatan <span
                                                class="text-danger">*</span></label>
                                        <select class="form-select" id="editJabatan" name="jabatan" required>
                                            <option value="" disabled>Pilih Jabatan</option>
                                            @foreach ($jabatanOptions as $val => $label)
                                                <option value="{{ $val }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="editDepartemen" class="form-label fw-medium">Departemen <span
                                                class="text-danger">*</span></label>
                                        <select class="form-select" id="editDepartemen" name="departemen" required>
                                            <option value="" disabled>Pilih Departemen</option>
                                            @foreach ($departemenOptions as $val => $label)
                                                <option value="{{ $val }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <label for="editBagian" class="form-label fw-medium">Bagian / Section <span
                                                class="text-danger">*</span></label>
                                        <select class="form-select" id="editBagian" name="bagian" required>
                                            <option value="" disabled>Pilih Bagian</option>
                                            @foreach ($bagianOptions as $val => $label)
                                                <option value="{{ $val }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>

                                <div class="mu-section-label"><i class="ri-lock-password-line"></i> Keamanan</div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label for="editPassword" class="form-label fw-medium">Password Baru <span
                                                class="text-muted fw-normal">(Opsional)</span></label>
                                        <div class="input-group">
                                            <input type="password" class="form-control" id="editPassword"
                                                name="password" placeholder="Kosongkan jika tidak diganti"
                                                minlength="6">
                                            <button class="btn btn-outline-secondary toggle-pwd-btn" type="button"
                                                data-target="#editPassword">
                                                <i class="ri-eye-line"></i>
                                            </button>
                                        </div>
                                        <small class="text-muted">Minimal 6 karakter jika ingin mengubah password.</small>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer border-top py-3">
                                <button type="button" class="btn btn-light border"
                                    data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary px-4" id="btnEditSubmit">
                                    <i class="ri-check-double-line me-1"></i> Simpan Perubahan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- ==================== MODAL PREVIEW FOTO ==================== --}}
            <div class="modal fade" id="photoPreviewModal" tabindex="-1" aria-labelledby="photoPreviewLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-md">
                    <div class="modal-content border-0 shadow-lg overflow-hidden">
                        <div class="modal-header border-bottom py-3">
                            <div>
                                <h5 class="modal-title fw-bold mb-0" id="photoPreviewName">Preview Foto</h5>
                                <small class="text-muted" id="photoPreviewUsername"></small>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body bg-dark bg-opacity-10 p-3 text-center">
                            <img id="photoPreviewImg" src="" alt="Preview Foto"
                                class="img-fluid rounded-3 shadow-sm"
                                style="max-height: 70vh; object-fit: contain;">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            let allUsers = [];
            let currentView = 'table'; // 'table' | 'grid'
            let currentPage = 1;
            let perPage = 10;

            const AVATAR_PALETTE = [{
                    bg: '#e0e7ff',
                    text: '#3730a3'
                },
                {
                    bg: '#dcfce7',
                    text: '#166534'
                },
                {
                    bg: '#fef3c7',
                    text: '#92400e'
                },
                {
                    bg: '#fce7f3',
                    text: '#9d174d'
                },
                {
                    bg: '#e0f2fe',
                    text: '#075985'
                },
                {
                    bg: '#ede9fe',
                    text: '#5b21b6'
                },
                {
                    bg: '#ffedd5',
                    text: '#9a3412'
                },
                {
                    bg: '#ccfbf1',
                    text: '#115e59'
                },
            ];

            const JABATAN_META = {
                admin: {
                    label: 'Administrator',
                    badge: 'bg-danger-subtle text-danger',
                    accent: '#f06548'
                },
                dept_head: {
                    label: 'Head of Departemen',
                    badge: 'bg-primary-subtle text-primary',
                    accent: '#405189'
                },
                supervisor: {
                    label: 'Supervisor',
                    badge: 'bg-info-subtle text-info',
                    accent: '#299cdb'
                },
                foreman: {
                    label: 'Foreman',
                    badge: 'bg-warning-subtle text-warning',
                    accent: '#f7b84b'
                },
                staff: {
                    label: 'Staff',
                    badge: 'bg-secondary-subtle text-secondary',
                    accent: '#3577f1'
                },
                operator: {
                    label: 'Operator',
                    badge: 'bg-success-subtle text-success',
                    accent: '#0ab39c'
                },
            };

            function escapeHtml(str) {
                if (str === null || str === undefined) return '';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            }

            function getInitials(fullname, username) {
                const src = (fullname || username || 'U').trim();
                const parts = src.split(/[\s._-]+/).filter(Boolean);
                if (parts.length >= 2) {
                    return (parts[0][0] + parts[1][0]).toUpperCase();
                }
                return src.substring(0, 2).toUpperCase();
            }

            function getPaletteForUser(user) {
                const seed = (user.id || 0) + (user.username || '').length;
                return AVATAR_PALETTE[seed % AVATAR_PALETTE.length];
            }

            function renderAvatarHtml(user, extraClass = '') {
                const initials = escapeHtml(getInitials(user.fullname, user.username));
                const pal = getPaletteForUser(user);
                if (user.resolved_image_url) {
                    const previewName = escapeHtml(user.fullname || user.username);
                    const previewUsername = escapeHtml(user.username || '');
                    return `
                        <img src="${escapeHtml(user.resolved_image_url)}"
                             alt="${escapeHtml(user.username)}"
                             class="mu-avatar-circle mu-avatar-clickable ${extraClass}"
                             title="Klik untuk preview foto"
                             data-preview-src="${escapeHtml(user.resolved_image_url)}"
                             data-preview-name="${previewName}"
                             data-preview-username="${previewUsername}"
                             onerror="this.outerHTML='<span class=\\'mu-avatar-circle ${extraClass}\\' style=\\'background:${pal.bg};color:${pal.text};\\'>${initials}</span>'">
                    `;
                }
                return `<span class="mu-avatar-circle ${extraClass}" style="background:${pal.bg};color:${pal.text};">${initials}</span>`;
            }

            function formatDeptLabel(dept) {
                if (!dept) return '-';
                const low = dept.trim().toLowerCase();
                if (low === 'hrga') return 'HRGA';
                if (low === 'it') return 'IT';
                if (low === 'qc') return 'QC';
                return dept.replace(/\b\w/g, c => c.toUpperCase());
            }

            function getJabatanMeta(jabatan) {
                const key = (jabatan || '').trim().toLowerCase();
                return JABATAN_META[key] || {
                    label: jabatan ? jabatan.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase()) : '-',
                    badge: 'bg-light text-body border',
                    accent: '#878a99'
                };
            }

            function setSelectValueCaseInsensitive($select, value) {
                $select.find('option[data-dynamic="1"]').remove();
                const target = (value || '').trim();
                if (!target) {
                    $select.val('');
                    return;
                }
                let matchedVal = null;
                $select.find('option').each(function() {
                    const optVal = $(this).val();
                    const optText = $(this).text().trim();
                    if (optVal && (optVal.toLowerCase() === target.toLowerCase() || optText
                            .toLowerCase() === target.toLowerCase())) {
                        matchedVal = optVal;
                        return false;
                    }
                });
                if (matchedVal !== null) {
                    $select.val(matchedVal);
                } else {
                    $select.append(
                        `<option value="${escapeHtml(target)}" data-dynamic="1" selected>${escapeHtml(target)}</option>`
                    );
                    $select.val(target);
                }
            }

            function updateKpiAndDeptFilter(users) {
                const total = users.length;
                const engCount = users.filter(u => (u.departemen || '').toLowerCase().includes('eng')).length;
                const leaderCount = users.filter(u => ['dept_head', 'supervisor'].includes((u.jabatan || '')
                    .toLowerCase())).length;

                const deptMap = {};
                users.forEach(u => {
                    const d = (u.departemen || '').trim().toLowerCase();
                    if (d) deptMap[d] = formatDeptLabel(d);
                });

                $('#kpiTotalUsers').text(total);
                $('#kpiEngUsers').text(engCount);
                $('#kpiLeaderUsers').text(leaderCount);
                $('#kpiTotalDepts').text(Object.keys(deptMap).length);

                const prevDept = $('#filterDepartemen').val();
                const $deptSelect = $('#filterDepartemen');
                $deptSelect.empty().append('<option value="">Semua Departemen</option>');
                Object.keys(deptMap).sort().forEach(k => {
                    $deptSelect.append(
                        `<option value="${escapeHtml(k)}">${escapeHtml(deptMap[k])}</option>`);
                });
                if (prevDept && deptMap[prevDept]) {
                    $deptSelect.val(prevDept);
                }
            }

            function getFilteredUsers() {
                const search = ($('#searchMemberList').val() || '').trim().toLowerCase();
                const deptFilter = ($('#filterDepartemen').val() || '').trim().toLowerCase();
                const jabFilter = ($('#filterJabatan').val() || '').trim().toLowerCase();

                return allUsers.filter(u => {
                    if (deptFilter && (u.departemen || '').trim().toLowerCase() !== deptFilter) {
                        return false;
                    }
                    if (jabFilter && (u.jabatan || '').trim().toLowerCase() !== jabFilter) {
                        return false;
                    }
                    if (search) {
                        const haystack = [
                            u.fullname,
                            u.username,
                            u.email,
                            u.nik,
                            u.jabatan,
                            u.departemen,
                            u.bagian
                        ].join(' ').toLowerCase();
                        return haystack.includes(search);
                    }
                    return true;
                });
            }

            function renderUsers() {
                const filtered = getFilteredUsers();
                $('#userCountBadge').text(`Menampilkan ${filtered.length} dari ${allUsers.length} user`);

                if (currentView === 'table') {
                    $('#tableViewContainer').removeClass('d-none');
                    $('#gridViewContainer').addClass('d-none');
                    renderTableView(filtered);
                } else {
                    $('#tableViewContainer').addClass('d-none');
                    $('#gridViewContainer').removeClass('d-none');
                    renderGridView(filtered);
                }
            }

            function renderTableView(users) {
                const $tbody = $('#userTableBody');
                const $footer = $('#tablePaginationFooter');
                if (!users.length) {
                    $footer.addClass('d-none');
                    $tbody.html(`
                        <tr>
                            <td colspan="7">
                                <div class="mu-empty-state">
                                    <i class="ri-user-search-line fs-36 text-muted d-block mb-2"></i>
                                    <h6 class="fw-semibold mb-1">Tidak ada pengguna ditemukan</h6>
                                    <p class="text-muted fs-13 mb-0">Coba ubah kata kunci pencarian atau filter departemen/jabatan.</p>
                                </div>
                            </td>
                        </tr>
                    `);
                    return;
                }

                $footer.removeClass('d-none');
                const total = users.length;
                const effectivePerPage = perPage > 0 ? perPage : total;
                const totalPages = Math.max(1, Math.ceil(total / effectivePerPage));
                currentPage = Math.min(Math.max(1, currentPage), totalPages);

                const startIdx = (currentPage - 1) * effectivePerPage;
                const endIdx = Math.min(startIdx + effectivePerPage, total);
                const pageUsers = users.slice(startIdx, endIdx);

                let rows = '';
                pageUsers.forEach((user, idx) => {
                    const jMeta = getJabatanMeta(user.jabatan);
                    const displayName = user.fullname ? escapeHtml(user.fullname) : escapeHtml(user
                        .username);
                    const subUser = `<span class="text-muted fs-12">@${escapeHtml(user.username)}</span>`;

                    rows += `
                        <tr>
                            <td class="ps-3 text-muted fw-medium">${startIdx + idx + 1}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    ${renderAvatarHtml(user)}
                                    <div class="min-w-0">
                                        <div class="fw-semibold text-body text-truncate" style="max-width: 220px;">${displayName}</div>
                                        ${subUser}
                                    </div>
                                </div>
                            </td>
                            <td><span class="font-monospace fs-13">${escapeHtml(user.nik || '-')}</span></td>
                            <td><span class="text-muted fs-13">${escapeHtml(user.email || '-')}</span></td>
                            <td><span class="badge ${jMeta.badge} px-2 py-1">${escapeHtml(jMeta.label)}</span></td>
                            <td>
                                <div class="fw-medium fs-13">${escapeHtml(formatDeptLabel(user.departemen))}</div>
                                <div class="text-muted fs-12 text-truncate" style="max-width: 240px;" title="${escapeHtml(user.bagian || '')}">
                                    ${escapeHtml(user.bagian || '-')}
                                </div>
                            </td>
                            <td class="text-end pe-3">
                                <div class="d-inline-flex gap-1">
                                    <button type="button" class="btn btn-soft-primary btn-sm edit-list"
                                        data-bs-toggle="modal" data-bs-target="#editMemberModal"
                                        data-edit-id="${user.id}" title="Edit User">
                                        <i class="ri-pencil-line"></i>
                                    </button>
                                    <button type="button" class="btn btn-soft-danger btn-sm remove-list"
                                        data-remove-id="${user.id}" data-remove-name="${escapeHtml(user.fullname || user.username)}"
                                        title="Hapus User">
                                        <i class="ri-delete-bin-line"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    `;
                });

                $tbody.html(rows);
                $('#tablePaginationInfo').text(`Menampilkan ${startIdx + 1}–${endIdx} dari ${total} user`);
                renderTablePagination(totalPages);
            }

            function renderTablePagination(totalPages) {
                const $nav = $('#tablePaginationNav');
                if (totalPages <= 1) {
                    $nav.empty();
                    return;
                }

                const pages = [];
                for (let p = 1; p <= totalPages; p++) {
                    if (p === 1 || p === totalPages || (p >= currentPage - 1 && p <= currentPage + 1)) {
                        pages.push(p);
                    } else if (pages[pages.length - 1] !== '...') {
                        pages.push('...');
                    }
                }

                let html = `
                    <li class="page-item ${currentPage <= 1 ? 'disabled' : ''}">
                        <a class="page-link" href="javascript:void(0);" data-page="${currentPage - 1}" aria-label="Previous">&laquo;</a>
                    </li>
                `;

                pages.forEach(p => {
                    if (p === '...') {
                        html += `<li class="page-item disabled"><span class="page-link">...</span></li>`;
                    } else {
                        html += `
                            <li class="page-item ${p === currentPage ? 'active' : ''}">
                                <a class="page-link" href="javascript:void(0);" data-page="${p}">${p}</a>
                            </li>
                        `;
                    }
                });

                html += `
                    <li class="page-item ${currentPage >= totalPages ? 'disabled' : ''}">
                        <a class="page-link" href="javascript:void(0);" data-page="${currentPage + 1}" aria-label="Next">&raquo;</a>
                    </li>
                `;

                $nav.html(html);
            }

            function renderGridView(users) {
                const $grid = $('#team-member-list');
                if (!users.length) {
                    $grid.html(`
                        <div class="col-12">
                            <div class="card border-0 shadow-sm">
                                <div class="mu-empty-state">
                                    <i class="ri-user-search-line fs-36 text-muted d-block mb-2"></i>
                                    <h6 class="fw-semibold mb-1">Tidak ada pengguna ditemukan</h6>
                                    <p class="text-muted fs-13 mb-0">Coba ubah kata kunci pencarian atau filter departemen/jabatan.</p>
                                </div>
                            </div>
                        </div>
                    `);
                    return;
                }

                let cards = '';
                users.forEach(user => {
                    const jMeta = getJabatanMeta(user.jabatan);
                    const displayName = user.fullname ? escapeHtml(user.fullname) : escapeHtml(user
                        .username);

                    cards += `
                        <div class="col-xxl-3 col-lg-4 col-md-6">
                            <div class="card mu-user-card mb-0">
                                <div class="mu-card-accent" style="background:${jMeta.accent};"></div>
                                <div class="card-body p-3 d-flex flex-column">
                                    <div class="d-flex align-items-start gap-3 mb-3">
                                        ${renderAvatarHtml(user, 'mu-avatar-lg')}
                                        <div class="flex-grow-1 min-w-0">
                                            <h6 class="fw-bold mb-0 text-truncate" title="${displayName}">${displayName}</h6>
                                            <div class="text-muted fs-12 mb-2 text-truncate">@${escapeHtml(user.username)}</div>
                                            <span class="badge ${jMeta.badge}">${escapeHtml(jMeta.label)}</span>
                                        </div>
                                    </div>

                                    <div class="border-top pt-2 mb-3 flex-grow-1">
                                        <div class="mu-meta-row" title="${escapeHtml(user.email || '-')}">
                                            <i class="ri-mail-line text-primary"></i>
                                            <span>${escapeHtml(user.email || '-')}</span>
                                        </div>
                                        <div class="mu-meta-row">
                                            <i class="ri-id-card-line text-info"></i>
                                            <span class="font-monospace">${escapeHtml(user.nik || '-')}</span>
                                        </div>
                                        <div class="mu-meta-row" title="${escapeHtml(formatDeptLabel(user.departemen))} — ${escapeHtml(user.bagian || '-')}">
                                            <i class="ri-building-line text-warning"></i>
                                            <span>${escapeHtml(formatDeptLabel(user.departemen))}${user.bagian ? ' &bull; ' + escapeHtml(user.bagian) : ''}</span>
                                        </div>
                                    </div>

                                    <div class="d-flex gap-2 pt-2 border-top">
                                        <button type="button" class="btn btn-soft-primary btn-sm flex-grow-1 edit-list"
                                            data-bs-toggle="modal" data-bs-target="#editMemberModal" data-edit-id="${user.id}">
                                            <i class="ri-pencil-line me-1"></i> Edit
                                        </button>
                                        <button type="button" class="btn btn-soft-danger btn-sm remove-list"
                                            data-remove-id="${user.id}" data-remove-name="${escapeHtml(user.fullname || user.username)}"
                                            title="Hapus User">
                                            <i class="ri-delete-bin-line"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    `;
                });

                $grid.html(cards);
            }

            function loadUsers() {
                $.ajax({
                    url: "{{ route('users.get') }}",
                    type: "GET",
                    success: function(users) {
                        allUsers = Array.isArray(users) ? users : [];
                        updateKpiAndDeptFilter(allUsers);
                        renderUsers();
                    },
                    error: function(xhr) {
                        console.error("Error fetching users:", xhr.responseText);
                        $('#userTableBody').html(`
                            <tr>
                                <td colspan="7" class="text-center py-4 text-danger">
                                    Gagal memuat data pengguna. Silakan muat ulang halaman.
                                </td>
                            </tr>
                        `);
                    }
                });
            }

            // Live search & filters
            $('#searchMemberList').on('input', function() {
                currentPage = 1;
                renderUsers();
            });
            $('#filterDepartemen, #filterJabatan').on('change', function() {
                currentPage = 1;
                renderUsers();
            });

            // Table pagination controls
            $('#tablePerPage').on('change', function() {
                perPage = parseInt($(this).val(), 10) || 0;
                currentPage = 1;
                renderUsers();
            });

            $(document).on('click', '#tablePaginationNav .page-link[data-page]', function(e) {
                e.preventDefault();
                const $li = $(this).closest('.page-item');
                if ($li.hasClass('disabled') || $li.hasClass('active')) return;
                const targetPage = parseInt($(this).data('page'), 10);
                if (!isNaN(targetPage) && targetPage >= 1) {
                    currentPage = targetPage;
                    renderUsers();
                }
            });

            // View mode switchers
            $('#list-view-button').on('click', function() {
                currentView = 'table';
                $(this).addClass('active');
                $('#grid-view-button').removeClass('active');
                renderUsers();
            });

            $('#grid-view-button').on('click', function() {
                currentView = 'grid';
                $(this).addClass('active');
                $('#list-view-button').removeClass('active');
                renderUsers();
            });

            // Password visibility toggle
            $(document).on('click', '.toggle-pwd-btn', function() {
                const $input = $($(this).data('target'));
                const $icon = $(this).find('i');
                if ($input.attr('type') === 'password') {
                    $input.attr('type', 'text');
                    $icon.removeClass('ri-eye-line').addClass('ri-eye-off-line');
                } else {
                    $input.attr('type', 'password');
                    $icon.removeClass('ri-eye-off-line').addClass('ri-eye-line');
                }
            });

            // Live photo preview helper
            function bindImagePreview(inputSelector, previewBoxSelector) {
                $(inputSelector).on('change', function(e) {
                    const file = e.target.files[0];
                    if (!file) return;
                    if (file.size > 2 * 1024 * 1024) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Ukuran File Terlalu Besar',
                            text: 'Maksimal ukuran foto adalah 2MB.'
                        });
                        $(this).val('');
                        return;
                    }
                    const reader = new FileReader();
                    reader.onload = function(evt) {
                        $(previewBoxSelector).html(
                            `<img src="${evt.target.result}" class="mu-avatar-clickable" title="Klik untuk preview foto" data-preview-src="${evt.target.result}" style="width:100%;height:100%;object-fit:cover;">`
                        );
                    };
                    reader.readAsDataURL(file);
                });
            }
            bindImagePreview('#member-image-input', '#addAvatarPreviewBox');
            bindImagePreview('#editImage', '#editAvatarPreviewBox');

            // Click avatar to open photo preview lightbox
            $(document).on('click', '.mu-avatar-clickable', function(e) {
                e.stopPropagation();
                const src = $(this).data('preview-src') || $(this).attr('src');
                if (!src) return;
                const name = $(this).data('preview-name') || 'Preview Foto';
                const username = $(this).data('preview-username') || '';

                $('#photoPreviewImg').attr('src', src);
                $('#photoPreviewName').text(name);
                if (username) {
                    $('#photoPreviewUsername').text('@' + username).show();
                } else {
                    $('#photoPreviewUsername').text('').hide();
                }
                bootstrap.Modal.getOrCreateInstance(document.getElementById('photoPreviewModal')).show();
            });

            // Reset Add Modal when opened
            $('#addmemberModal').on('show.bs.modal', function() {
                const form = $('#memberlist-form')[0];
                form.reset();
                form.classList.remove('was-validated');
                $('#addAvatarPreviewBox').html('<i class="ri-user-line text-muted"></i>');
            });

            // Submit Add User
            $('#memberlist-form').on('submit', function(e) {
                e.preventDefault();
                const form = this;
                if (!form.checkValidity()) {
                    form.classList.add('was-validated');
                    return;
                }

                const formData = new FormData(form);
                formData.append('_token', $('meta[name="csrf-token"]').attr('content'));

                const $btn = $('#btnAddSubmit');
                const origHtml = $btn.html();
                $btn.prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

                $.ajax({
                    url: "{{ url('/users') }}",
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        $btn.prop('disabled', false).html(origHtml);
                        $('#addmemberModal').modal('hide');
                        Swal.fire({
                            title: 'Berhasil!',
                            text: response.success || 'User berhasil ditambahkan.',
                            icon: 'success',
                            timer: 1800,
                            showConfirmButton: false
                        });
                        loadUsers();
                    },
                    error: function(xhr) {
                        $btn.prop('disabled', false).html(origHtml);
                        let errorMsg = 'Gagal menambahkan user.';
                        if (xhr.responseJSON) {
                            if (xhr.responseJSON.errors) {
                                errorMsg = Object.values(xhr.responseJSON.errors).flat().join(
                                    '\n');
                            } else if (xhr.responseJSON.message) {
                                errorMsg = xhr.responseJSON.message;
                            }
                        }
                        Swal.fire({
                            title: 'Gagal!',
                            text: errorMsg,
                            icon: 'error'
                        });
                    }
                });
            });

            // Open Edit Modal & Populate
            $(document).on('click', '.edit-list', function() {
                const id = $(this).data('edit-id');
                const form = $('#editMemberForm')[0];
                form.reset();
                form.classList.remove('was-validated');
                $('#editUserId').val('');
                $('#editAvatarPreviewBox').html(
                    '<span class="spinner-border spinner-border-sm text-primary"></span>');

                $.ajax({
                    url: "{{ route('users.edit', '') }}/" + id,
                    type: 'GET',
                    success: function(res) {
                        $('#editUserId').val(res.id);
                        $('#editFullname').val(res.fullname || '');
                        $('#editUsername').val(res.username || '');
                        $('#editEmail').val(res.email || '');
                        $('#editNik').val(res.nik || '');
                        setSelectValueCaseInsensitive($('#editJabatan'), res.jabatan);
                        setSelectValueCaseInsensitive($('#editDepartemen'), res.departemen);
                        setSelectValueCaseInsensitive($('#editBagian'), res.bagian);
                        $('#editPassword').val('');

                        if (res.resolved_image_url) {
                            $('#editAvatarPreviewBox').html(
                                `<img src="${escapeHtml(res.resolved_image_url)}" class="mu-avatar-clickable" title="Klik untuk preview foto" data-preview-src="${escapeHtml(res.resolved_image_url)}" data-preview-name="${escapeHtml(res.fullname || res.username || 'Preview Foto')}" data-preview-username="${escapeHtml(res.username || '')}" style="width:100%;height:100%;object-fit:cover;">`
                            );
                        } else {
                            const initials = escapeHtml(getInitials(res.fullname, res
                                .username));
                            $('#editAvatarPreviewBox').html(`<span>${initials}</span>`);
                        }
                    },
                    error: function() {
                        Swal.fire({
                            title: 'Error!',
                            text: 'Gagal mengambil data user.',
                            icon: 'error'
                        });
                    }
                });
            });

            // Submit Edit User
            $('#editMemberForm').on('submit', function(e) {
                e.preventDefault();
                const form = this;
                if (!form.checkValidity()) {
                    form.classList.add('was-validated');
                    return;
                }

                const userId = $('#editUserId').val();
                const formData = new FormData(form);
                formData.append('_token', $('meta[name="csrf-token"]').attr('content'));

                const $btn = $('#btnEditSubmit');
                const origHtml = $btn.html();
                $btn.prop('disabled', true).html(
                    '<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

                $.ajax({
                    url: "{{ url('/users') }}/" + userId,
                    type: 'POST',
                    data: formData,
                    processData: false,
                    contentType: false,
                    success: function(response) {
                        $btn.prop('disabled', false).html(origHtml);
                        $('#editMemberModal').modal('hide');
                        Swal.fire({
                            title: 'Berhasil!',
                            text: response.success || 'Data user berhasil diperbarui.',
                            icon: 'success',
                            timer: 1800,
                            showConfirmButton: false
                        });
                        loadUsers();
                    },
                    error: function(xhr) {
                        $btn.prop('disabled', false).html(origHtml);
                        let errorMsg = 'Gagal memperbarui data user.';
                        if (xhr.responseJSON) {
                            if (xhr.responseJSON.errors) {
                                errorMsg = Object.values(xhr.responseJSON.errors).flat().join(
                                    '\n');
                            } else if (xhr.responseJSON.message) {
                                errorMsg = xhr.responseJSON.message;
                            }
                        }
                        Swal.fire({
                            title: 'Gagal!',
                            text: errorMsg,
                            icon: 'error'
                        });
                    }
                });
            });

            // Delete User
            $(document).on('click', '.remove-list', function() {
                const userId = $(this).data('remove-id');
                const userName = $(this).data('remove-name') || 'user ini';

                Swal.fire({
                    title: 'Hapus Pengguna?',
                    text: `Akun "${userName}" akan dihapus permanen dan tidak dapat dikembalikan.`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#f06548',
                    cancelButtonColor: '#878a99',
                    confirmButtonText: 'Ya, Hapus',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: "{{ url('/users') }}/" + userId,
                            type: 'DELETE',
                            data: {
                                _token: $('meta[name="csrf-token"]').attr('content')
                            },
                            success: function(response) {
                                Swal.fire({
                                    title: 'Terhapus!',
                                    text: response.success ||
                                        'User berhasil dihapus.',
                                    icon: 'success',
                                    timer: 1800,
                                    showConfirmButton: false
                                });
                                loadUsers();
                            },
                            error: function() {
                                Swal.fire({
                                    title: 'Error!',
                                    text: 'Gagal menghapus user.',
                                    icon: 'error'
                                });
                            }
                        });
                    }
                });
            });

            // Initial load
            loadUsers();
        });
    </script>
@endsection
