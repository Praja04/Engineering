@extends('layouts.app')

@section('title', 'Form Utility')


@section('content')

    <div class="page-content">
        <div class="container-fluid">

            <!-- Header -->
            <div class="row">
                <div class="col-xxl-12">
                    <div class="card">
                        <div class="card-body p-0">
                            <div class="row align-items-end">
                                <div class="col-sm-10">
                                    <div class="p-3">
                                        <h1>Utility Form</h1>
                                        <p class="fs-16 lh-base mb-2">Periksa Utility Untuk Diri Kita Sendiri!</p>
                                        @if ((Auth::user()->jabatan ?? '') !== 'operator')
                                            <a href="{{ url('utility/master') }}" class="btn btn-soft-primary btn-sm">
                                                <i class="mdi mdi-database-cog-outline me-1"></i> Kelola Master Data Utility
                                            </a>
                                        @endif
                                    </div>
                                </div>
                                <div class="col-sm-2 text-end">
                                    <img src="{{ asset('assets/images/gudang.png') }}" class="img-fluid" alt=""
                                        style="max-height: 100px;">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card Unit -->
            <div class="row">
                <div class="col-md-4">
                    <div class="card clickable card-unit listrik-card" data-unit="Listrik">
                        <div class="card-body text-center">
                            <h4 class="card-title">Pemakaian Listik</h4>
                            <img src="{{ asset('assets/images/listrik.png') }}" alt="gambar" class="img-fluid"
                                style="border-radius: 20px; max-height: 150px; object-fit: contain;">
                            <p class="text-muted">Klik untuk pemeriksaan</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card clickable card-unit air-card" data-unit="Air">
                        <div class="card-body text-center">
                            <h4 class="card-title">Pemakaian Air</h4>
                            <img src="{{ asset('assets/images/air.png') }}" alt="gambar" class="img-fluid"
                                style="border-radius: 20px; max-height: 150px; object-fit: contain;">
                            <p class="text-muted">Klik untuk pemeriksaan</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card clickable card-unit chemical-card" data-unit="Chemical">
                        <div class="card-body text-center">
                            <h4 class="card-title">Pemakaian Chemical</h4>
                            <img src="{{ asset('assets/images/chemical.png') }}" alt="gambar" class="img-fluid"
                                style="border-radius: 20px; max-height: 150px; object-fit: contain;">
                            <p class="text-muted">Klik untuk pemeriksaan</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Form -->
            <div class="row mt-4" id="form-container" style="display: none;">
                <div class="col-md-10 offset-md-1">
                    <div class="card">
                        <div class="card-header">
                            <h5 id="form-title">Form Pemeriksaan</h5>
                        </div>
                        <div class="card-body">
                            <div id="form-listrik" style="display: none;">
                                <form id="form-pemakaian-listrik">
                                    @csrf
                                    <div class="mb-3">
                                        <label for="waktu" class="form-label">Waktu</label>
                                        <input type="date" name="waktu" class="form-control" id="waktu_listrik"
                                            @if (Auth::user()->jabatan === 'operator') readonly @endif>
                                    </div>
                                    <div class="mb-3">
                                        <label for="panel_type" class="form-label">Panel Type</label>
                                        <select id="panel_type" name="panel_type" class="form-select" required>
                                            <option value="">Pilih Panel</option>
                                            @if(isset($panelListrik) && $panelListrik->isNotEmpty())
                                                @foreach ($panelListrik as $panel)
                                                    <option value="{{ $panel->nama_panel }}">{{ $panel->nama_panel }}</option>
                                                @endforeach
                                            @else
                                                @foreach (['MDP', 'SDP1', 'SDP2', 'SDP3', 'SDP4', 'SDP5', 'SDP6', 'SDP7', 'SDP8', 'SDP9', 'SDP10', 'SDP11', 'SDP12', 'SDP13', 'SDP14'] as $panel)
                                                    <option value="{{ $panel }}">{{ $panel }}</option>
                                                @endforeach
                                            @endif
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="volt" class="form-label">Volt</label>
                                        <input type="number" name="volt" class="form-control" step="0.01">
                                    </div>
                                    <div class="mb-3">
                                        <label for="a" class="form-label">Ampere</label>
                                        <input type="number" name="a" class="form-control" step="0.01">
                                    </div>
                                    <div class="mb-3">
                                        <label for="kw" class="form-label">KW</label>
                                        <input type="number" name="kw" class="form-control" step="0.01">
                                    </div>
                                    <div class="mb-3">
                                        <label for="mwh" class="form-label">MWh</label>
                                        <input type="number" name="mwh" class="form-control" step="0.01">
                                    </div>
                                    <div class="mb-3">
                                        <label for="cos" class="form-label">Cos</label>
                                        <input type="number" name="cos" class="form-control" step="0.01">
                                    </div>
                                    <div class="approver-selectors mb-3" style="display: none;">
                                        <div class="row">
                                            <div class="col-md-12 mb-2">
                                                <label class="form-label fw-semibold">Pilih Foreman untuk Approval
                                                    Bulanan</label>
                                                <select name="foreman_id" class="form-select select-foreman">
                                                    <option value="">-- Pilih Foreman --</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-success">Simpan Listrik</button>
                                    <button type="button" id="clearDraftListrik" class="btn btn-danger">
                                        Hapus Draft
                                    </button>


                                </form>
                            </div>


                            <div id="form-air" style="display: none;">
                                <form id="form-pemakaian-air">
                                    @csrf
                                    <div class="mb-3">
                                        <label for="tanggal" class="form-label">Tanggal (Pemakaian Tanggal
                                            Sebelumnya)</label>
                                        <input type="date" name="tanggal" class="form-control" id="tanggal_air"
                                            @if (Auth::user()->jabatan === 'operator') readonly @endif>
                                    </div>

                                    <div id="area-input-container"></div> <!-- Tempat input dinamis -->

                                    <div class="mb-3">
                                        <label for="notes" class="form-label">Catatan</label>
                                        <textarea name="notes" class="form-control"></textarea>
                                    </div>
                                    <div class="approver-selectors mb-3" style="display: none;">
                                        <div class="row">
                                            <div class="col-md-12 mb-2">
                                                <label class="form-label fw-semibold">Pilih Foreman untuk Approval
                                                    Bulanan</label>
                                                <select name="foreman_id" class="form-select select-foreman">
                                                    <option value="">-- Pilih Foreman --</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-primary">Simpan Air</button>
                                </form>
                            </div>

                            <div id="form-chemical" style="display: none;">
                                <form id="chemical-form">
                                    @csrf
                                    <div class="mb-3">
                                        <label for="tanggal" class="form-label">Tanggal</label>
                                        <input type="date" name="tanggal" class="form-control" id="tanggal_chemical"
                                            @if (Auth::user()->jabatan === 'operator') readonly @endif>
                                    </div>
                                    <div class="mb-3">
                                        <label for="area" class="form-label">Pilih Shift</label>
                                        <select id="shift" name="shift" class="form-select" required>
                                            <option value="">Pilih Shift</option>
                                            <option value="shift 1">Shift 1</option>
                                            <option value="shift 2">Shift 2</option>
                                            <option value="shift 3">Shift 3</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="area" class="form-label">Pilih Area</label>
                                        <select id="chemical-area" name="chemical_area" class="form-select" required>


                                        </select>
                                    </div>
                                    <div id="chemical-input-container">
                                        {{-- Akan diisi dinamis berdasarkan API --}}
                                    </div>

                                    <div class="mb-3">
                                        <label for="keterangan" class="form-label">Keterangan</label>
                                        <textarea name="keterangan" class="form-control"></textarea>
                                    </div>
                                    <div class="approver-selectors mb-3" style="display: none;">
                                        <div class="row">
                                            <div class="col-md-12 mb-2">
                                                <label class="form-label fw-semibold">Pilih Foreman untuk Approval
                                                    Bulanan</label>
                                                <select name="foreman_id" class="form-select select-foreman">
                                                    <option value="">-- Pilih Foreman --</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="submit" class="btn btn-secondary">Simpan Chemical</button>
                                </form>
                            </div>

                        </div>

                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Script -->
    <script>
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        let approversLoaded = false;

        function loadApproversOptions(callback) {
            if (approversLoaded) {
                if (callback) callback();
                return;
            }
            $.get('/api/utility/users/approvers', function(data) {
                const foremanList = data.staff ?? [];
                let foremanOpts = '<option value="">-- Pilih Foreman --</option>';
                foremanList.forEach(function(u) {
                    foremanOpts += `<option value="${u.id}">${u.username}</option>`;
                });
                $('.select-foreman').html(foremanOpts);
                approversLoaded = true;
                if (callback) callback();
            }).fail(function() {
                $('.select-foreman').html('<option value="">Gagal memuat data</option>');
            });
        }

        function checkUtilityLock(dateValue, formId, submitBtnSelector, tipe) {
            if (!dateValue || !tipe) return;
            const bulan = dateValue.substring(0, 7); // YYYY-MM
            $.get("{{ url('utility/approval/check') }}", {
                bulan: bulan,
                tipe: tipe
            }, function(res) {
                const form = $(formId);
                form.find('.approval-lock-warning').remove();
                // if (res.locked) {
                //     form.find(submitBtnSelector).prop('disabled', true);
                //     const warningHtml = `<div class="alert alert-danger approval-lock-warning mt-3">
            //         <i class="ri-error-warning-line me-1"></i>
            //         Laporan untuk bulan ini (${bulan}) sedang dalam proses approval atau sudah disetujui. Pengisian dikunci.
            //     </div>`;
                //     form.find(submitBtnSelector).before(warningHtml);
                //     form.find('.approver-selectors').hide().find('select').prop('required', false);
                // } else {
                form.find(submitBtnSelector).prop('disabled', false);
                if (res.status === 'none') {
                    loadApproversOptions(function() {
                        form.find('.approver-selectors').show().find('select').prop('required', true);
                    });
                } else {
                    form.find('.approver-selectors').hide().find('select').prop('required', false);
                }
                // }
            });
        }

        function setTanggalChemical() {
            const now = new Date();
            let tanggal = new Date(now); // default: hari ini

            const jam = now.getHours();
            const menit = now.getMinutes();
            const detik = now.getSeconds();
            const totalDetik = jam * 3600 + menit * 60 + detik;

            const selectedShift = $('#shift').val();
            const batasAwalShift3 = 8 * 3600;

            const inputTanggal = document.getElementById('tanggal_chemical');

            const isOperator = inputTanggal.hasAttribute('readonly');

            if (selectedShift === 'shift 3') {
                // sebelum jam 08:00 → tanggal mundur
                if (totalDetik < batasAwalShift3) {
                    tanggal.setDate(tanggal.getDate() - 1);
                }
                // shift 3 → semua boleh edit
                inputTanggal.removeAttribute('readonly');
            } else {
                // selain shift 3 → hanya operator yang readonly
                if (isOperator) {
                    inputTanggal.setAttribute('readonly', true);
                }
            }

            const tanggalFormatted = tanggal.toISOString().split('T')[0];
            $('#tanggal_chemical').val(tanggalFormatted);
            checkUtilityLock(tanggalFormatted, '#chemical-form', 'button[type="submit"]', 'chemical');
        }

        // Trigger saat shift dipilih
        $('#shift').on('change', function() {
            const selected = $(this).val();
            if (selected) {
                setTanggalChemical();
            } else {
                $('#tanggal_chemical').val('');
                document.getElementById('tanggal_chemical').setAttribute('readonly', true);
            }
        });

        $('#tanggal_chemical').on('change', function() {
            checkUtilityLock($(this).val(), '#chemical-form', 'button[type="submit"]', 'chemical');
        });

        $(document).ready(function() {

            function toggleCosInput() {
                if ($('#panel_type').val() === 'MDP') {
                    $('label[for="cos"]').parent().show();
                    $('input[name="cos"]').val('').prop('readonly', false);
                } else {
                    $('label[for="cos"]').parent().hide();
                    let cos_value = null;
                    $('input[name="cos"]').val(cos_value).prop('readonly', true);
                }
            }

            // Inisialisasi saat halaman dimuat
            toggleCosInput();

            // Jalankan saat pilihan berubah
            $('#panel_type').on('change', toggleCosInput);

            $.get("{{ url('utility/chemical-area') }}", function(data) {
                const $select = $('#chemical-area');
                $select.empty(); // Kosongkan option terlebih dahulu

                // Tambahkan option default
                $select.append($('<option>', {
                    value: '',
                    text: 'Pilih Area',
                    disabled: true,
                    selected: true
                }));

                // Tambahkan option untuk setiap area
                data.forEach(function(area) {
                    const $option = $('<option>', {
                        value: area.nama_area,
                        text: area.nama_area,
                        'data-id': area.id,
                        'data-nama': area.nama_area
                    });
                    $select.append($option);
                });
            });

            const wajibFotoAreas = ['Sumur 1', 'Sumur 2', 'Sumur 4', 'Sumur 5', 'PDAM'];
            const MAX_FOTO_BYTES = 1024 * 1024; // 1 MB
            let airPhotos = {}; // { namaArea: File }

            // Kompres gambar via canvas: maks sisi 1280px, kualitas diturunkan sampai <= ~400KB
            function compressImage(file) {
                return new Promise(function(resolve, reject) {
                    const url = URL.createObjectURL(file);
                    const img = new Image();
                    img.onload = function() {
                        URL.revokeObjectURL(url);
                        const maxDim = 1280;
                        let w = img.width, h = img.height;
                        const scale = Math.min(1, maxDim / Math.max(w, h));
                        w = Math.round(w * scale);
                        h = Math.round(h * scale);
                        const canvas = document.createElement('canvas');
                        canvas.width = w;
                        canvas.height = h;
                        const ctx = canvas.getContext('2d');
                        ctx.fillStyle = '#fff';
                        ctx.fillRect(0, 0, w, h);
                        ctx.drawImage(img, 0, 0, w, h);
                        let q = 0.8;
                        const attempt = function() {
                            canvas.toBlob(function(blob) {
                                if (!blob) return reject(new Error('Gagal kompres'));
                                if (blob.size > 400 * 1024 && q > 0.35) {
                                    q -= 0.1;
                                    return attempt();
                                }
                                resolve(blob);
                            }, 'image/jpeg', q);
                        };
                        attempt();
                    };
                    img.onerror = function() {
                        URL.revokeObjectURL(url);
                        reject(new Error('File bukan gambar valid'));
                    };
                    img.src = url;
                });
            }

            function handleFotoFile($input) {
                const file = $input[0].files[0];
                $input.val('');
                if (!file) return;
                const $wrap = $input.closest('.foto-area-wrap');
                const area = $input.closest('.card-body').find('input[name="areas[]"]').val();
                if (!file.type.startsWith('image/')) {
                    Swal.fire({ icon: 'error', title: 'File tidak valid', text: 'Hanya file gambar yang diperbolehkan.' });
                    return;
                }
                $wrap.find('.foto-info').text('Mengompres foto...');
                compressImage(file).then(function(blob) {
                    if (blob.size > MAX_FOTO_BYTES) {
                        $wrap.find('.foto-info').text('');
                        Swal.fire({ icon: 'error', title: 'Foto terlalu besar', text: 'Ukuran foto maksimal 1 MB.' });
                        return;
                    }
                    const safe = area.replace(/[^a-z0-9]+/gi, '_').toLowerCase();
                    airPhotos[area] = new File([blob], safe + '.jpg', { type: 'image/jpeg' });
                    const $prev = $wrap.find('.foto-preview');
                    if ($prev.data('url')) URL.revokeObjectURL($prev.data('url'));
                    const objUrl = URL.createObjectURL(blob);
                    $prev.data('url', objUrl).attr('src', objUrl).removeClass('d-none');
                    $wrap.find('.btn-foto-hapus').removeClass('d-none');
                    $wrap.find('.foto-info').text('Ukuran: ' + (blob.size / 1024).toFixed(0) + ' KB (asli ' + (file.size / 1024).toFixed(0) + ' KB)');
                }).catch(function(err) {
                    $wrap.find('.foto-info').text('');
                    Swal.fire({ icon: 'error', title: 'Gagal', text: err.message });
                });
            }

            $(document).on('click', '.btn-foto-upload', function() {
                $(this).closest('.foto-area-wrap').find('.input-foto-upload').trigger('click');
            });
            $(document).on('click', '.btn-foto-kamera', function() {
                $(this).closest('.foto-area-wrap').find('.input-foto-kamera').trigger('click');
            });
            $(document).on('change', '.input-foto-upload, .input-foto-kamera', function() {
                handleFotoFile($(this));
            });
            $(document).on('click', '.btn-foto-hapus', function() {
                const $wrap = $(this).closest('.foto-area-wrap');
                const area = $(this).closest('.card-body').find('input[name="areas[]"]').val();
                delete airPhotos[area];
                $wrap.find('.foto-preview').addClass('d-none').removeAttr('src');
                $wrap.find('.foto-info').text('');
                $(this).addClass('d-none');
            });

            function loadAirAreas() {
                airPhotos = {};
                const $container = $('#area-input-container');
                $container.html(
                    '<div class="text-center p-3"><div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div></div>'
                );

                $.get("/utility/air-area", function(data) {
                    $container.empty();

                    // console.log(data);

                    data.forEach(function(area) {
                        let pemakaianAwal = '';
                        if (area.pemakaian_awal !== null && area.pemakaian_awal !== undefined) {
                            const parsedVal = parseFloat(area.pemakaian_awal);
                            pemakaianAwal = parsedVal === 0 ? '' : parsedVal;
                        }
                        const html = `
                            <div class="card mb-3 shadow-sm" style="background-color:#f4f6f9; border-left: 5px solid #007bff;">
                                <div class="card-header fw-bold text-white" style="background-color:#007bff;">
                                    ${area.nama_area}
                                </div>
                                <div class="card-body">
                                    <input type="hidden" name="areas[]" value="${area.nama_area}">
                                    <div class="mb-2">
                                        <label class="form-label">Awal (m³)</label>
                                        <input type="number" name="awal[${area.nama_area}]" value="${pemakaianAwal}" class="form-control" step="any" required style="background-color:#ffffff;">
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label">Akhir (m³)</label>
                                        <input type="number" name="akhir[${area.nama_area}]" class="form-control" step="any" required style="background-color:#ffffff;">
                                    </div>
                                    <div class="mb-2 foto-area-wrap">
                                        <label class="form-label">Foto ${wajibFotoAreas.includes(area.nama_area) ? '<span class="text-danger">* wajib</span>' : '<small class="text-muted">(opsional)</small>'} <small class="text-muted">- maks 1 MB (otomatis dikompres)</small></label>
                                        <div class="d-flex gap-2 flex-wrap">
                                            <button type="button" class="btn btn-outline-primary btn-sm btn-foto-upload">Upload</button>
                                            <button type="button" class="btn btn-outline-success btn-sm btn-foto-kamera">Buka Kamera</button>
                                            <button type="button" class="btn btn-outline-danger btn-sm btn-foto-hapus d-none">Hapus</button>
                                        </div>
                                        <input type="file" accept="image/*" class="d-none input-foto-upload">
                                        <input type="file" accept="image/*" capture="environment" class="d-none input-foto-kamera">
                                        <div class="foto-info small text-muted mt-1"></div>
                                        <img class="foto-preview img-thumbnail mt-1 d-none" style="max-height:140px;" alt="preview">
                                    </div>
                                </div>
                            </div>
                        `;
                        $container.append(html);
                    });
                }).fail(function() {
                    $container.html(
                        '<div class="text-danger p-3">Gagal memuat data area pemakaian air. Silakan klik ulang tab Pemakaian Air.</div>'
                    );
                });
            }

            const today = new Date().toISOString().split('T')[0];
            $('#waktu_listrik').val(today);
            checkUtilityLock(today, '#form-pemakaian-listrik', 'button[type="submit"]', 'listrik');

            $('#waktu_listrik').on('change', function() {
                checkUtilityLock($(this).val(), '#form-pemakaian-listrik', 'button[type="submit"]',
                    'listrik');
            });

            //buat tanggal air dikurang 1 hari
            const yesterday = new Date();
            yesterday.setDate(yesterday.getDate() - 1);
            const yesterdayStr = yesterday.toISOString().split('T')[0];
            $('#tanggal_air').val(yesterdayStr);
            checkUtilityLock(yesterdayStr, '#form-pemakaian-air', 'button[type="submit"]', 'air');

            $('#tanggal_air').on('change', function() {
                checkUtilityLock($(this).val(), '#form-pemakaian-air', 'button[type="submit"]', 'air');
            });

            setTanggalChemical();

            $('.card-unit').click(function() {
                const unit = $(this).data('unit');

                // Slide up dulu
                $('#form-container').slideUp(300, function() {
                    // Setelah selesai slide up, sembunyikan semua form
                    $('#form-listrik, #form-air, #form-chemical').hide();

                    // Atur judul form
                    $('#form-title').text('Form Pemeriksaan ' + unit);

                    // Tampilkan form sesuai unit yang diklik
                    if (unit === 'Listrik') {
                        $('#form-listrik').show();
                    } else if (unit === 'Air') {
                        $('#form-air').show();
                        loadAirAreas();
                    } else if (unit === 'Chemical') {
                        $('#form-chemical').show();
                    }

                    // Setelah atur semua, slide down container
                    $('#form-container').slideDown(400);
                });
            });


            // Event perubahan dropdown area chemical
            $('#chemical-area').change(function() {
                const selectedOption = $(this).find('option:selected');
                const areaId = selectedOption.data('id');
                const areaName = selectedOption.data('nama')?.toLowerCase();

                if (areaId) {
                    $.ajax({
                        url: "{{ url('utility/chemical-types') }}/" + areaId,
                        type: 'GET',
                        success: function(data) {
                            console.log(areaName);
                            $('#chemical-input-container').empty();

                            if (data.length === 0) {
                                $('#chemical-input-container').html(
                                    '<p class="text-danger">Tidak ada chemical untuk area ini.</p>'
                                );
                                return;
                            }

                            data.forEach((chemical) => {
                                const satuan = chemical.satuan || 'Kg';
                                const isDefoamer = chemical.nama_chemical.toLowerCase()
                                    .includes('defoamer');
                                const requiredAttr = isDefoamer ? '' : 'required';

                                let runningHourInput = '';

                                // ⏱️ Tambahkan input Running Hour jika area WWTP
                                if (areaName == 'wwtp') {
                                    runningHourInput = `
                            <div class="mb-1">
                                <label class="form-label">Running Hour (jam)</label>
                                <input type="number" name="running_hour[]" class="form-control" step="0.1" required>
                            </div>
                        `;
                                } else {
                                    runningHourInput =
                                        `<input type="hidden" name="running_hour[]" value="">`;
                                }

                                const inputGroup = `
                        <div class="mb-3 border rounded p-3">
                            <input type="hidden" name="chemical_ids[]" value="${chemical.id}">
                            <div class="mb-1">
                                <label class="form-label">${chemical.nama_chemical}</label>
                                <input type="hidden" name="jenis_pemakaian[]" class="form-control" value="${chemical.nama_chemical}" readonly>
                            </div>
                            <div class="mb-1">
                                <label class="form-label">Jumlah Pemakaian (${satuan})</label>
                                <input type="number" name="jumlah_pemakaian[]" class="form-control" step="0.01" ${requiredAttr}>
                            </div>
                            ${runningHourInput}
                        </div>
                    `;

                                $('#chemical-input-container').append(inputGroup);
                            });
                        },
                        error: function() {
                            alert('Gagal mengambil data chemical');
                        }
                    });
                } else {
                    $('#chemical-input-container').empty();
                }
            });


            $('#chemical-form').submit(function(e) {
                e.preventDefault(); // Stop form default submit

                let form = $(this);
                let formData = form.serialize(); // Ambil semua input

                $.ajax({
                    url: "{{ url('utility/store/chemical') }}", // Ganti dengan route POST kamu
                    method: "POST",
                    data: formData,
                    headers: {
                        'X-CSRF-TOKEN': $('input[name="_token"]').val()
                    },
                    beforeSend: function() {
                        // Bisa tampilkan loading spinner di tombol
                        $('button[type="submit"]').prop('disabled', true).text('Menyimpan...');
                    },
                    success: function(response) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil',
                            text: response.message || 'Data chemical berhasil disimpan.'
                        });
                        form.trigger("reset");
                        $('#chemical-input-container').empty();
                        setInterval(() => {
                            location.reload(); // Reload halaman untuk update data
                        }, 3000);

                    },
                    error: function(xhr) {
                        let err = xhr.responseJSON?.message ||
                            'Terjadi kesalahan saat menyimpan data.';
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal',
                            text: err
                        });
                    },
                    complete: function() {
                        $('button[type="submit"]').prop('disabled', false).text(
                            'Simpan Chemical');
                    }
                });
            });

            $('#form-pemakaian-air').on('submit', function(e) {
                e.preventDefault();

                const tanggal = $('#tanggal_air').val();
                const notes = $('textarea[name="notes"]').val();
                const payload = [];
                let localValidationFailed = false;

                $('input[name="areas[]"]').each(function() {
                    const area = $(this).val();
                    const $cardBody = $(this).closest('.card-body');
                    const awal = $cardBody.find('input[name^="awal["]').val();
                    const akhir = $cardBody.find('input[name^="akhir["]').val();

                    // Pastikan nilai tidak kosong
                    if (awal !== '' && akhir !== '') {
                        const valAwal = parseFloat(awal);
                        const valAkhir = parseFloat(akhir);

                        if (valAkhir < valAwal) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Validasi Gagal',
                                text: `Pemakaian akhir harus lebih besar atau sama dengan awal untuk area ${area}.`
                            });
                            localValidationFailed = true;
                            return false; // break each
                        }

                        if (wajibFotoAreas.includes(area) && !airPhotos[area]) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Foto wajib diisi',
                                text: `Foto untuk area ${area} wajib diupload / diambil lewat kamera.`
                            });
                            localValidationFailed = true;
                            return false;
                        }

                        if ((valAkhir - valAwal) > 999) {
                            Swal.fire({
                                icon: 'error',
                                title: 'Validasi Gagal',
                                text: `Total pemakaian untuk area ${area} tidak masuk akal (lebih dari 3 digit / > 999). Silakan cek kembali input pemakaian awal dan akhir.`
                            });
                            localValidationFailed = true;
                            return false; // break each
                        }

                        payload.push({
                            area: area,
                            pemakaian_liter_awal: valAwal,
                            pemakaian_liter_akhir: valAkhir
                        });
                    }
                });

                if (localValidationFailed) {
                    return;
                }

                const finalData = {
                    tanggal: tanggal,
                    notes: notes,
                    data: payload,
                    foreman_id: $('#form-pemakaian-air .select-foreman').val() || null
                };

                const fd = new FormData();
                fd.append('tanggal', finalData.tanggal);
                fd.append('notes', finalData.notes || '');
                if (finalData.foreman_id) fd.append('foreman_id', finalData.foreman_id);
                fd.append('data', JSON.stringify(finalData.data));
                finalData.data.forEach(function(d) {
                    if (airPhotos[d.area]) fd.append('photos[' + d.area + ']', airPhotos[d.area]);
                });

                $.ajax({
                    url: "/utility/data/air/store",
                    method: 'POST',
                    processData: false,
                    contentType: false,
                    data: fd,
                    success: function(response) {
                        let message = response.message;

                        if (response.conflict && response.conflict.length > 0) {
                            message +=
                                `\nArea berikut sudah tercatat dan dilewati: ${response.conflict.join(', ')}`;
                        }

                        Swal.fire({
                            icon: 'success',
                            title: 'Berhasil!',
                            text: message,
                        });

                        setTimeout(() => {
                            location.reload();
                        }, 3000);
                    },
                    error: function(xhr) {
                        if (xhr.status === 422) {
                            let errors = xhr.responseJSON.errors;
                            let errorList = '';

                            $.each(errors, function(key, value) {
                                errorList += `<li>${value[0]}</li>`;
                            });

                            Swal.fire({
                                icon: 'error',
                                title: 'Validasi Gagal',
                                html: `<ul style="text-align:left">${errorList}</ul>`,
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: xhr.responseJSON.message ||
                                    'Terjadi kesalahan saat menyimpan data.',
                            });
                        }
                    }
                });
            });



            $('#cancelForm').on('click', function() {

                $('#form-container').slideUp();
            });



            $('input[type=radio]').on('change', function() {
                const name = $(this).attr('name');
                const isOk = $(this).val() === '1';

                const group = $(`input[name="${name}"]`);

                group.each(function() {
                    $(this).closest('.radio-label').removeClass('ok-selected nok-selected');
                });

                if (isOk) {
                    $(this).closest('.radio-label').addClass('ok-selected');
                } else {
                    $(this).closest('.radio-label').addClass('nok-selected');
                }
            });
        });
    </script>
    <script>
        $(document).ready(function() {
            const STORAGE_KEY = "draft_listrik";

            // Simpan draft untuk panel tertentu
            function saveDraft(panel) {
                if (!panel) return;
                let draft = JSON.parse(localStorage.getItem(STORAGE_KEY)) || {};

                // Ambil semua data form KECUALI panel_type
                draft[panel] = $("#form-pemakaian-listrik").serializeArray().reduce((obj, item) => {
                    if (item.name !== "panel_type") {
                        obj[item.name] = item.value;
                    }
                    return obj;
                }, {});

                localStorage.setItem(STORAGE_KEY, JSON.stringify(draft));
                console.log("💾 Save draft:", panel, draft[panel]);
            }

            // Load draft saat buka panel tertentu
            function loadDraft(panel) {
                let draft = JSON.parse(localStorage.getItem(STORAGE_KEY)) || {};
                console.log("🔄 Load draft:", draft);

                // Reset semua input (kecuali panel_type)
                $("#form-pemakaian-listrik input[type=number]").val("");
                $("#form-pemakaian-listrik input[name=cos]").val("");
                $("#form-pemakaian-listrik input[name=mwh]").val("");

                if (panel && draft[panel]) {
                    console.log("📥 Prefill panel:", panel, draft[panel]);
                    Object.entries(draft[panel]).forEach(([key, val]) => {
                        $(`[name="${key}"]`).val(val);
                    });
                }
            }
            // Tombol Hapus Draft
            $("#clearDraftListrik").on("click", function() {
                const panel = $("#panel_type").val();
                if (!panel) {
                    Swal.fire("Info", "Silakan pilih panel dulu untuk menghapus draft.", "info");
                    return;
                }

                Swal.fire({
                    title: "Yakin hapus draft?",
                    text: "Data sementara untuk panel " + panel + " akan dihapus.",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonText: "Ya, hapus",
                    cancelButtonText: "Batal"
                }).then((result) => {
                    if (result.isConfirmed) {
                        let draft = JSON.parse(localStorage.getItem(STORAGE_KEY)) || {};
                        delete draft[panel]; // hapus hanya panel aktif
                        localStorage.setItem(STORAGE_KEY, JSON.stringify(draft));

                        // reset form listrik
                        $("#form-pemakaian-listrik")[0].reset();

                        Swal.fire("Berhasil", "Draft untuk panel " + panel + " dihapus.",
                            "success");
                    }
                });
            });


            // Saat ganti panel
            $("#panel_type").on("change", function() {
                const newPanel = $(this).val();
                console.log("🔀 Ganti ke panel:", newPanel);
                loadDraft(newPanel);
            });

            // Simpan realtime saat user isi (hanya data panel aktif)
            $("#form-pemakaian-listrik input, #form-pemakaian-listrik select").on("change keyup", function() {
                const panel = $("#panel_type").val();
                if (panel) {
                    saveDraft(panel);
                }
            });

            $("#form-pemakaian-listrik").on("submit", function(e) {
                e.preventDefault();
                let formData = $(this).serialize();
                const panel = $("#panel_type").val();

                console.log("📤 Submit data:", panel, formData);

                $.ajax({
                    url: "{{ url('utility/data/listrik/store') }}",
                    method: "POST",
                    data: formData,
                    success: function(res) {
                        Swal.fire("Berhasil", res.message, "success");

                        // Hapus hanya panel yg berhasil submit
                        let draft = JSON.parse(localStorage.getItem(STORAGE_KEY)) || {};
                        delete draft[panel];
                        localStorage.setItem(STORAGE_KEY, JSON.stringify(draft));
                        console.log("🗑️ Draft setelah submit:", draft);

                        setTimeout(() => location.reload(), 2000);
                    },
                    error: function(xhr) {
                        let msg = "Gagal menyimpan data listrik.";
                        if (xhr.responseJSON && xhr.responseJSON.message) {
                            msg = xhr.responseJSON.message;
                        }
                        Swal.fire("Error", msg, "error");
                    }
                });
            });

            // Prefill saat pertama kali load
            const firstPanel = $("#panel_type").val();
            if (firstPanel) {
                loadDraft(firstPanel);
            }
        });
    </script>
    <style>
        .clickable {
            cursor: pointer;
            transition: transform 0.2s ease;
        }

        .clickable:hover {
            transform: scale(1.03);
            box-shadow: 0 0 8px rgba(0, 0, 0, 0.15);
        }

        .listrik-card:hover {
            background-color: #ffe5e5;
            border: 1px solid #dc3545;
        }

        .air-card:hover {
            background-color: #e0f0ff;
            border: 1px solid #0d6efd;
        }

        .chemical-card:hover {
            background-color: rgb(137, 137, 137);
            border: 1px solid #000;
        }

        .radio-label {
            padding: 5px 10px;
            border-radius: 6px;
            border: 1px solid transparent;
            display: inline-block;
        }

        .radio-label.ok-selected {
            background-color: #d1f7d6;
            color: #0f5132;
            border-color: #198754;
        }

        .radio-label.nok-selected {
            background-color: #f8d7da;
            color: #842029;
            border-color: #dc3545;
        }
    </style>

@endsection
