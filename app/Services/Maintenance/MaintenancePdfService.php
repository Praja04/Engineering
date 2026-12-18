<?php

namespace App\Services\Maintenance;

use App\Models\Maintenance\MtcMainModel;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class MaintenancePdfService
{
    private const DOC_META = [
        'Motor Pompa' => [
            'title' => 'LAPORAN MAINTENANCE MOTOR & POMPA UTILITY',
            'code'  => 'FRM/EUT/01/009/009-02',
            'slug'  => 'motor_pump',
            'rel'   => 'motorPump.mesin',
            'prop'  => 'motorPump',
        ],
        'Utility' => [
            'title' => 'LAPORAN MAINTENANCE UTILITY',
            'code'  => 'FRM/EUT/01/009/003-02',
            'slug'  => 'utility',
            'rel'   => 'utility.mesin',
            'prop'  => 'utility',
        ],
        'Electrical' => [
            'title' => 'LAPORAN MAINTENANCE ELECTRICAL',
            'code'  => 'FRM/EUT/01/009/007-02',
            'slug'  => 'electrical',
            'rel'   => 'electrical.mesin',
            'prop'  => 'electrical',
        ],
        'Refrigerasi' => [
            'title' => 'LAPORAN MAINTENANCE REFRIGERASI',
            'code'  => 'FRM/EUT/01/009/005-02',
            'slug'  => 'refrigerasi',
            'rel'   => 'refrigerasi.mesin',
            'prop'  => 'refrigerasi',
        ],
        'Electric Engine' => [
            'title' => 'LAPORAN MAINTENANCE ELECTRIC ENGINE',
            'code'  => 'FRM/EUT/01/009/011-02',
            'slug'  => 'electric_engine',
            'rel'   => 'electricEngine.mesin',
            'prop'  => 'electricEngine',
        ],
        'Diesel Engine' => [
            'title' => 'LAPORAN MAINTENANCE DIESEL ENGINE',
            'code'  => 'FRM/EUT/01/009/014-02',
            'slug'  => 'diesel_engine',
            'rel'   => 'dieselEngine.mesin',
            'prop'  => 'dieselEngine',
        ],
        'Sipil' => [
            'title' => 'LAPORAN MAINTENANCE SIPIL',
            'code'  => 'FRM/EUT/01/009/019-01',
            'slug'  => 'sipil',
            'rel'   => 'sipil',
            'prop'  => 'sipil',
        ],
        'Sipil User' => [
            'title' => 'LAPORAN MAINTENANCE SIPIL',
            'code'  => 'FRM/EUT/01/009/019-01',
            'slug'  => 'sipil_user',
            'rel'   => 'sipil',
            'prop'  => 'sipil',
        ],
        'Battery' => [
            'title' => 'LAPORAN MAINTENANCE BATTERY',
            'code'  => 'FRM/EUT/01/009/022-01',
            'slug'  => 'battery',
            'rel'   => 'battery.details',
            'prop'  => 'battery',
        ],
        'Electric P2h' => [
            'title' => 'LAPORAN P2H ELECTRIC ENGINE',
            'code'  => 'FRM/EUT/01/009/018-00',
            'slug'  => 'electric_p2h',
            'rel'   => 'electricP2h.mesin',
            'prop'  => 'electricP2h',
        ],
        'Electric P2H' => [
            'title' => 'LAPORAN P2H ELECTRIC ENGINE',
            'code'  => 'FRM/EUT/01/009/018-00',
            'slug'  => 'electric_p2h',
            'rel'   => 'electricP2h.mesin',
            'prop'  => 'electricP2h',
        ],
        'Diesel P2h' => [
            'title' => 'LAPORAN P2H DIESEL ENGINE',
            'code'  => 'FRM/EUT/01/009/021-00',
            'slug'  => 'diesel_p2h',
            'rel'   => 'dieselP2h.mesin',
            'prop'  => 'dieselP2h',
        ],
        'Diesel P2H' => [
            'title' => 'LAPORAN P2H DIESEL ENGINE',
            'code'  => 'FRM/EUT/01/009/021-00',
            'slug'  => 'diesel_p2h',
            'rel'   => 'dieselP2h.mesin',
            'prop'  => 'dieselP2h',
        ],
        'Genset P2h' => [
            'title' => 'LAPORAN P2H GENSET',
            'code'  => 'FRM/EUT/01/009/023-00',
            'slug'  => 'genset_p2h',
            'rel'   => 'gensetP2h.mesin',
            'prop'  => 'gensetP2h',
        ],
        'Genset P2H' => [
            'title' => 'LAPORAN P2H GENSET',
            'code'  => 'FRM/EUT/01/009/023-00',
            'slug'  => 'genset_p2h',
            'rel'   => 'gensetP2h.mesin',
            'prop'  => 'gensetP2h',
        ],
    ];

    /**
     * Generate & return protected read-only PDF download response for a maintenance record.
     */
    public function download(string $jenisMtc, $id)
    {
        $meta = self::DOC_META[$jenisMtc] ?? null;
        if (!$meta) {
            return response()->json(['message' => 'Jenis maintenance tidak valid'], 404);
        }

        $relations = [
            'createdBy:id,username',
            'kebutuhanMaterial',
            'penggantianMaterial',
            'approvals.approver:id,username',
            'checklistResults.checklist.group',
        ];
        if (!empty($meta['rel'])) {
            $relations[] = $meta['rel'];
        }

        $main = MtcMainModel::with($relations)->findOrFail($id);

        $report = $this->buildReportData($main, $jenisMtc, $meta);
        $viewName = ($jenisMtc === 'Battery')
            ? 'maintenance.pdf.report_battery'
            : 'maintenance.pdf.report_standard';

        $pdfBinary = $this->renderProtectedPdf($viewName, ['report' => $report]);
        $filename = $meta['slug'] . '_maintenance_' . date('YmdHis') . '.pdf';

        return response($pdfBinary, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Render Blade HTML view via DomPDF and apply CPDF read-only encryption (allow print, lock editing).
     */
    public function renderProtectedPdf(string $viewName, array $viewData): string
    {
        $pdf = Pdf::loadView($viewName, $viewData)
            ->setPaper('a4', 'portrait')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', false)
            ->setOption('defaultFont', 'DejaVu Sans');

        $dompdf = $pdf->getDomPDF();
        $dompdf->render();

        $canvas = $dompdf->getCanvas();
        if (method_exists($canvas, 'get_cpdf')) {
            $cpdf = $canvas->get_cpdf();
            if ($cpdf && method_exists($cpdf, 'setEncryption')) {
                $cpdf->setEncryption('', bin2hex(random_bytes(16)), ['print']);
            }
        }

        return $dompdf->output();
    }

    /**
     * Build normalized report array for the Blade PDF views.
     */
    public function buildReportData(MtcMainModel $main, string $jenisMtc, array $meta): array
    {
        $prop = $meta['prop'];
        $inspection = $main->{$prop};
        $mesin = ($inspection && isset($inspection->mesin)) ? $inspection->mesin : null;

        $tanggalFmt = $main->tanggal ? Carbon::parse($main->tanggal)->translatedFormat('d F Y') : '-';
        $waktuMulai = $main->waktu_mulai ? substr((string) $main->waktu_mulai, 0, 5) : '-';
        $waktuSelesai = $main->waktu_selesai ? substr((string) $main->waktu_selesai, 0, 5) : '-';

        $keteranganMap = $this->parseKeteranganMap($main->keterangan ?? '');

        // Build Meta Fields
        $metaFields = [];
        if ($jenisMtc === 'Battery') {
            $waktuRange = ($waktuMulai !== '-' && $waktuSelesai !== '-')
                ? "{$waktuMulai} - {$waktuSelesai}"
                : ($waktuMulai !== '-' ? $waktuMulai : $waktuSelesai);
            $metaFields = [
                ['label' => 'Tanggal',      'value' => $tanggalFmt],
                ['label' => 'No. Unit',     'value' => $inspection->no_unit ?? '-'],
                ['label' => 'Waktu',        'value' => $waktuRange],
                ['label' => 'Battery Type', 'value' => $inspection->battery_type ?? '-'],
                ['label' => 'Dibuat Oleh',  'value' => $main->createdBy->username ?? '-'],
                ['label' => 'No. Seri',     'value' => $inspection->no_seri ?? '-'],
            ];
        } elseif (in_array($jenisMtc, ['Sipil', 'Sipil User'], true)) {
            $metaFields = [
                ['label' => 'Tanggal',       'value' => $tanggalFmt],
                ['label' => 'Area',          'value' => $main->area ?? '-'],
                ['label' => 'Waktu Mulai',   'value' => $waktuMulai],
                ['label' => 'Lokasi',        'value' => $main->lokasi ?? '-'],
                ['label' => 'Waktu Selesai', 'value' => $waktuSelesai],
                ['label' => 'Departemen',    'value' => $main->departemen ?? '-'],
            ];
        } else {
            $metaFields = [
                ['label' => 'Tanggal',       'value' => $tanggalFmt],
                ['label' => 'Nama Mesin',    'value' => $mesin->nama_mesin ?? ($main->area ?? '-')],
                ['label' => 'Waktu Mulai',   'value' => $waktuMulai],
                ['label' => 'Kode Mesin',    'value' => $mesin->kode_mesin ?? '-'],
                ['label' => 'Waktu Selesai', 'value' => $waktuSelesai],
                ['label' => 'Lokasi',        'value' => $mesin->lokasi ?? ($main->lokasi ?? '-')],
                ['label' => 'Departemen',    'value' => $main->departemen ?? ($mesin->dept ?? '-')],
                ['label' => 'Paket',         'value' => $main->paket ?? '-'],
            ];
            if (!empty($main->tanggal_selesai)) {
                $metaFields[] = ['label' => 'Tanggal Selesai', 'value' => Carbon::parse($main->tanggal_selesai)->translatedFormat('d F Y')];
            }
            if ($main->running_hour !== null && $main->running_hour !== '') {
                $metaFields[] = ['label' => 'Running Hour', 'value' => $main->running_hour . ' Jam'];
            }
        }

        // Build Checklist Groups (Dynamic first, fallback to Legacy)
        $checklistGroups = $this->buildDynamicChecklistGroups($main);
        if (empty($checklistGroups) && $jenisMtc !== 'Battery') {
            $checklistGroups = $this->buildLegacyChecklistGroups($jenisMtc, $inspection, $mesin, $keteranganMap);
        }

        // Compute summary counters
        $summary = ['total' => 0, 'checked' => 0, 'ok' => 0, 'ng' => 0, 'unchecked' => 0];
        foreach ($checklistGroups as $grp) {
            foreach ($grp['items'] as $it) {
                $summary['total']++;
                if ($it['status_type'] === 'ok') {
                    $summary['ok']++;
                    $summary['checked']++;
                } elseif ($it['status_type'] === 'ng') {
                    $summary['ng']++;
                    $summary['checked']++;
                } elseif ($it['status_type'] === 'value') {
                    $summary['checked']++;
                } else {
                    $summary['unchecked']++;
                }
            }
        }

        // Battery specific data
        $batteryCells = [];
        $batteryOverall = [];
        $catatanBattery = null;
        if ($jenisMtc === 'Battery' && $inspection) {
            if ($inspection->details) {
                foreach ($inspection->details as $d) {
                    $cellNum = (int) $d->cell;
                    if ($cellNum >= 1 && $cellNum <= 24) {
                        $batteryCells[$cellNum] = [
                            'voltase'       => $d->voltase,
                            'level_air_aki' => $d->level_air_aki === null ? null : (bool) $d->level_air_aki,
                        ];
                    }
                }
            }

            $groundingVal = '-';
            if (!empty($inspection->grounding)) {
                $parts = explode('/', $inspection->grounding);
                $groundingVal = count($parts) === 2
                    ? '(-) ' . trim($parts[0]) . ' V / (+) ' . trim($parts[1]) . ' V'
                    : '(-) ' . trim($inspection->grounding) . ' V';
            }

            $batteryOverall = [
                ['label' => 'Total Voltase',       'type' => 'text', 'value' => $inspection->total_voltase ? $inspection->total_voltase . ' V' : '-'],
                ['label' => 'Kondisi Plug Battery', 'type' => $inspection->kondisi_plug_battery === null ? 'text' : ($inspection->kondisi_plug_battery ? 'ok' : 'ng'), 'value' => '-'],
                ['label' => 'Kondisi Skun',        'type' => $inspection->kondisi_skun === null ? 'text' : ($inspection->kondisi_skun ? 'ok' : 'ng'), 'value' => '-'],
                ['label' => 'Kondisi Intercell',   'type' => $inspection->intercell === null ? 'text' : ($inspection->intercell ? 'ok' : 'ng'), 'value' => '-'],
                ['label' => 'Kondisi Unit',        'type' => $inspection->kondisi_unit === null ? 'text' : ($inspection->kondisi_unit ? 'ok' : 'ng'), 'value' => '-'],
                ['label' => 'Grounding',           'type' => 'text', 'value' => $groundingVal],
            ];

            $catatanParts = array_filter([
                trim((string) ($inspection->catatan ?? '')),
                trim((string) ($main->keterangan ?? '')),
            ]);
            $catatanBattery = !empty($catatanParts) ? implode(' | ', $catatanParts) : '-';
        }

        // Materials
        $penggantian = [];
        if ($main->penggantianMaterial) {
            foreach ($main->penggantianMaterial as $item) {
                $penggantian[] = [
                    'mid'       => $item->mid ?? '',
                    'deskripsi' => $item->deskripsi ?? '',
                    'qty'       => $item->qty ?? '',
                    'uom'       => $item->uom ?? '',
                ];
            }
        }

        $kebutuhan = [];
        if ($main->kebutuhanMaterial) {
            foreach ($main->kebutuhanMaterial as $item) {
                $kebutuhan[] = [
                    'mid'       => $item->mid ?? '',
                    'deskripsi' => $item->deskripsi ?? '',
                    'qty'       => $item->qty ?? '',
                    'uom'       => $item->uom ?? '',
                ];
            }
        }

        // Approvals
        $approvals = $this->buildApprovals($main);

        return [
            'id'                      => $main->id,
            'title'                   => $meta['title'],
            'form_code'               => $meta['code'],
            'status'                  => $main->status ?? 'pending',
            'printed_at'              => Carbon::now()->translatedFormat('d M Y H:i') . ' WIB',
            'logo_base64'             => $this->imageToBase64(public_path('assets/images/logo/bas.png')),
            'approved_sticker_base64' => $this->imageToBase64(public_path('assets/images/ttd/utility_approved_sticker.png'))
                ?? $this->imageToBase64(public_path('storage/mtc/ttd/utility_approved_sticker.png')),
            'rejected_sticker_base64' => $this->imageToBase64(public_path('assets/images/ttd/rejected_sticker.png')),
            'meta_fields'             => $metaFields,
            'checklist_groups'        => $checklistGroups,
            'summary'                 => $summary['total'] > 0 ? $summary : null,
            'battery_cells'           => $batteryCells,
            'battery_overall'         => $batteryOverall,
            'catatan'                 => $jenisMtc === 'Sipil User' ? trim((string) ($main->catatan ?? '')) : $catatanBattery,
            'show_materials'          => !in_array($jenisMtc, ['Battery', 'Sipil User'], true),
            'penggantian_material'    => $penggantian,
            'kebutuhan_material'      => $kebutuhan,
            'korektif'                => trim((string) ($main->korektif ?? '')),
            'rekomendasi'             => trim((string) ($main->rekomendasi ?? '')),
            'approvals'               => $approvals,
        ];
    }

    private function buildDynamicChecklistGroups(MtcMainModel $main): array
    {
        if (!$main->checklistResults || $main->checklistResults->isEmpty()) {
            return [];
        }

        $grouped = [];
        foreach ($main->checklistResults as $res) {
            $chk = $res->checklist;
            if (!$chk) continue;

            $groupName = $chk->group->nama_group ?? 'Pemeriksaan';
            if (!isset($grouped[$groupName])) {
                $grouped[$groupName] = [
                    'name'  => $groupName,
                    'items' => [],
                ];
            }

            $statusType = 'none';
            $displayVal = '-';
            $rawStatus = $res->status;
            $rawVal = $res->nilai ?? null;

            if ($chk->tipe_input === 'boolean_ok_ng' || in_array(strtoupper((string) $rawStatus), ['OK', 'NG', '1', '0'])) {
                $stUpper = strtoupper((string) $rawStatus);
                if ($stUpper === 'OK' || $stUpper === '1') {
                    $statusType = 'ok';
                } elseif ($stUpper === 'NG' || $stUpper === '0') {
                    $statusType = 'ng';
                }
            } elseif ($rawVal !== null && $rawVal !== '') {
                $statusType = 'value';
                $displayVal = (string) $rawVal;
            } elseif ($rawStatus !== null && $rawStatus !== '') {
                $statusType = 'value';
                $displayVal = (string) $rawStatus;
            }

            $grouped[$groupName]['items'][] = [
                'label'         => $chk->label ?? ($chk->field_key ?? '-'),
                'standar'       => $chk->standar ?? null,
                'status_type'   => $statusType,
                'display_value' => $displayVal,
                'keterangan'    => trim((string) ($res->keterangan ?? '')),
            ];
        }

        return array_values($grouped);
    }

    private function buildLegacyChecklistGroups(string $jenisMtc, $inspection, $mesin, array $keteranganMap): array
    {
        if (!$inspection) {
            return [];
        }

        $defs = $this->getLegacyChecklistDefinitions($jenisMtc);
        if (empty($defs)) {
            return [];
        }

        $namaMesin = strtoupper($mesin->nama_mesin ?? '');
        $isAHU = str_contains($namaMesin, 'AHU');
        $isAC = str_contains($namaMesin, 'AC');

        $ahuOnly = ['check_fan_belt_blower', 'check_pelumasan_blower', 'check_suhu_supply', 'check_suhu_return', 'check_flow_supply', 'check_flow_return'];
        $acOnly = ['check_pergerakan_motor_swing', 'check_kontroler_indoor', 'check_motor_fan', 'pelumasan_motor_fan'];
        $numericFields = ['check_suhu_supply', 'check_suhu_return', 'check_flow_supply', 'check_flow_return'];

        $groups = [];
        foreach ($defs as $groupName => $fields) {
            $items = [];
            foreach ($fields as $fieldKey => $meta) {
                // Skip irrelevant Refrigerasi fields based on AHU vs AC
                if ($jenisMtc === 'Refrigerasi') {
                    if ($isAHU && !$isAC && in_array($fieldKey, $acOnly)) continue;
                    if ($isAC && !$isAHU && in_array($fieldKey, $ahuOnly)) continue;
                }

                $label = is_array($meta) ? ($meta['label'] ?? $fieldKey) : $meta;
                $standar = is_array($meta) ? ($meta['standar'] ?? null) : null;
                $val = $inspection->{$fieldKey} ?? null;

                $statusType = 'none';
                $displayVal = '-';

                if (in_array($fieldKey, $numericFields)) {
                    if ($val !== null && $val !== '') {
                        $statusType = 'value';
                        $displayVal = (string) $val;
                    }
                } elseif ($val === true || $val === 1 || $val === '1') {
                    $statusType = 'ok';
                } elseif ($val === false || $val === 0 || $val === '0') {
                    $statusType = 'ng';
                } elseif ($val !== null && $val !== '') {
                    $statusType = 'value';
                    $displayVal = (string) $val;
                }

                $items[] = [
                    'label'         => $label,
                    'standar'       => $standar,
                    'status_type'   => $statusType,
                    'display_value' => $displayVal,
                    'keterangan'    => $keteranganMap[$fieldKey] ?? ($keteranganMap[$label] ?? ''),
                ];
            }

            if (!empty($items)) {
                $groups[] = [
                    'name'  => $groupName,
                    'items' => $items,
                ];
            }
        }

        return $groups;
    }

    private function buildApprovals(MtcMainModel $main): array
    {
        if ($main->jenis_mtc === 'Sipil User') {
            $slots = [
                'user' => [
                    'header'     => 'Dibuat Oleh',
                    'role_label' => 'User',
                    'name'       => $main->submitted_by_name ?: ($main->createdBy->username ?? '-'),
                    'status'     => 'approved',
                    'action_at'  => null,
                ],
                'staff' => [
                    'header'     => 'Diperiksa Oleh',
                    'role_label' => 'Staff',
                    'name'       => '-',
                    'status'     => 'pending',
                    'action_at'  => null,
                ],
                'supervisor' => [
                    'header'     => 'Diketahui Oleh',
                    'role_label' => 'Supervisor',
                    'name'       => '-',
                    'status'     => 'pending',
                    'action_at'  => null,
                ],
            ];
        } else {
            $staffCount = $main->approvals
                ? $main->approvals->filter(fn($ap) => strtolower((string) $ap->role) === 'staff')->count()
                : 0;

            $slots = [
                'teknisi' => [
                    'header'     => 'Dibuat Oleh',
                    'role_label' => 'Teknisi Engineering',
                    'name'       => $main->createdBy->username ?? '-',
                    'status'     => 'pending',
                    'action_at'  => null,
                ],
            ];

            if ($main->jenis_mtc === 'Sipil' && $staffCount >= 2) {
                $slots['staff_1'] = [
                    'header'     => 'Diperiksa Oleh (1)',
                    'role_label' => 'Staff Engineering',
                    'name'       => '-',
                    'status'     => 'pending',
                    'action_at'  => null,
                ];
                $slots['staff_2'] = [
                    'header'     => 'Diperiksa Oleh (2)',
                    'role_label' => 'Staff Engineering',
                    'name'       => '-',
                    'status'     => 'pending',
                    'action_at'  => null,
                ];
            } else {
                $slots['staff'] = [
                    'header'     => 'Diperiksa Oleh',
                    'role_label' => 'Staff / Foreman Engineering',
                    'name'       => '-',
                    'status'     => 'pending',
                    'action_at'  => null,
                ];
            }

            $slots['user'] = [
                'header'     => 'Diketahui Oleh',
                'role_label' => 'Supervisor / User',
                'name'       => '-',
                'status'     => 'pending',
                'action_at'  => null,
            ];
        }

        if ($main->approvals && $main->approvals->count()) {
            $staffIndex = 1;
            foreach ($main->approvals as $ap) {
                $roleKey = strtolower((string) $ap->role);

                if ($roleKey === 'staff' && isset($slots['staff_1'], $slots['staff_2'])) {
                    $targetKey = 'staff_' . $staffIndex;
                    $staffIndex++;
                } else {
                    $targetKey = $roleKey;
                }

                if (!isset($slots[$targetKey])) continue;

                $statusLower = strtolower((string) ($ap->status ?? 'pending'));
                $slots[$targetKey]['status'] = $statusLower;
                $actorName = in_array($statusLower, ['approved', 'rejected'], true)
                    ? (($ap->actionBy && $ap->actionBy->username) ? $ap->actionBy->username : ($ap->external_action_by_name ?: null))
                    : null;
                $approverName = $actorName
                    ?: (($ap->approver && $ap->approver->username)
                        ? $ap->approver->username
                        : ($ap->external_approver_name ?: null));
                if ($approverName) {
                    $slots[$targetKey]['name'] = $approverName;
                }
                if (!empty($ap->action_at)) {
                    $slots[$targetKey]['action_at'] = Carbon::parse($ap->action_at)->translatedFormat('d M Y H:i');
                }
            }
        }

        return array_values($slots);
    }

    private function parseKeteranganMap(string $raw): array
    {
        $map = [];
        if (empty($raw)) return $map;

        foreach (explode('|', $raw) as $item) {
            $parts = explode(':', $item, 2);
            if (count($parts) === 2) {
                $map[trim($parts[0])] = trim($parts[1]);
            }
        }

        return $map;
    }

    private function imageToBase64(string $path): ?string
    {
        if (!file_exists($path)) {
            return null;
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'gif'         => 'image/gif',
            default       => 'image/png',
        };
        return 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($path));
    }

    private function getLegacyChecklistDefinitions(string $jenisMtc): array
    {
        return match ($jenisMtc) {
            'Motor Pompa' => [
                'Motor' => [
                    'electrical_motor'           => 'Kondisi Electrical',
                    'putaran_motor'              => 'Putaran Motor',
                    'fibrasi_suara_motor'        => 'Fibrasi dan Suara Motor',
                    'bearing_motor'              => 'Bearing Motor',
                    'pelumasan_motor'            => 'Pelumasan Motor',
                    'kebersihan_unit_body_motor' => 'Kebersihan Unit Body Motor',
                ],
                'Pompa' => [
                    'putaran_pompa'              => 'Putaran Pompa',
                    'shaft_karet_coupling_pompa' => 'Shaft & Karet Coupling',
                    'fan_belt_pompa'             => 'Fan Belt',
                    'pressure_pompa'             => 'Pressure Pompa',
                    'mechanical_seal_pompa'      => 'Mechanical Seal',
                    'gasket_pompa'               => 'Gasket Pompa',
                    'impeler'                    => 'Kondisi Impeller',
                    'kebersihan_unit_body_pompa' => 'Kebersihan Unit & Body Pompa',
                ],
                'Aksesoris' => [
                    'valve_aksesoris'                => 'Valve',
                    'cek_valve_aksesoris'            => 'Cek Valve',
                    'flow_meter_aksesoris'           => 'Flow Meter',
                    'strainer_aksesoris'             => 'Strainer / Saringan',
                    'alat_ukur_aksesoris'            => 'Alat Ukur',
                    'kelengkapan_baut_mur_aksesoris' => 'Kelengkapan Baut & Mur',
                ],
                'Gearbox' => [
                    'tambah_ganti_oli_gearbox' => 'Penambahan / Penggantian Oli Gearbox',
                    'unit_area_gearbox'        => 'Unit & Area Gearbox',
                    'oil_seal_gearbox'         => 'Oil Seal Gearbox',
                    'filter_udara_gearbox'     => 'Filter Udara Gearbox',
                    'bearing_gearbox'          => 'Bearing Gearbox',
                ],
            ],
            'Utility' => [
                'Cooling Tower' => [
                    'cleaning_saringan_cooling_tower' => 'Cleaning Saringan Bak Cooling Tower',
                    'cleaning_unit_cooling_tower'     => 'Cleaning Unit Cooling Tower',
                    'cleaning_bak_cooling_tower'      => 'Cleaning Bak Cooling Tower',
                ],
                'RO (Reverse Osmosis)' => [
                    'check_sensor_tank_farm_ro_produk'       => 'Check Sensor Tank Farm RO Produk',
                    'cleaning_flow_rate_mmf_1'               => 'Cleaning Flow Rate MMF #1',
                    'cleaning_flow_rate_mmf_2'               => 'Cleaning Flow Rate MMF #2',
                    'cleaning_flow_rate_ro_produk'           => 'Cleaning Flow Rate RO Produk',
                    'cleaning_flow_rate_ro_reject'           => 'Cleaning Flow Rate RO Reject',
                    'penggantian_micron_filter_cip'          => 'Penggantian Micron Filter CIP',
                    'penggantian_micron_filter_makeup_water' => 'Penggantian Micron Filter Make Up Water',
                    'cleaning_cip_tank'                      => 'Cleaning CIP Tank',
                    'cip_membrane_reverse_osmosis'           => 'CIP Membrane Reverse Osmosis',
                    'check_fungsi_valve'                     => 'Check Fungsi Valve',
                    'cleaning_unit_ro_mesin'                 => 'Cleaning Unit RO Mesin',
                ],
                'Compressor' => [
                    'sirkulasi_phe_aq55vsd'              => 'Sirkulasi PHE AQ55VSD',
                    'penggantian_air_ro_aq55vsd'         => 'Penggantian Air RO AQ55VSD',
                    'cleaning_compressor_aq55vsd'        => 'Cleaning Compressor AQ55VSD',
                    'cleaning_jalur_cooling_aq55vsd'     => 'Cleaning Jalur Cooling AQ55VSD',
                    'cleaning_dryer_fd185'               => 'Cleaning Dryer FD185',
                    'cleaning_compressor_ga37'           => 'Cleaning Compressor GA37',
                    'cleaning_dryer_fd120'               => 'Cleaning Dryer FD120',
                    'lubrikasi_motor_compressor_aq55vsd' => 'Lubrikasi Motor Compressor AQ55VSD',
                    'cleaning_compressor_sm55'           => 'Cleaning Compressor SM55',
                ],
                'Tank Farm' => [
                    'cleaning_sensor_level_tank_farm'         => 'Cleaning Sensor Level Tank Farm',
                    'cleaning_sensor_level_fresh_water_menara' => 'Cleaning Sensor Level Fresh Water Menara',
                    'cleaning_sensor_level_ro_reject_menara'  => 'Cleaning Sensor Level RO Reject Menara',
                    'cleaning_sensor_level_intermediate'      => 'Cleaning Sensor Level Intermediate',
                ],
                'Boiler' => [
                    'check_safety_valve'            => 'Check Safety Valve',
                    'cleaning_level_gauge'          => 'Cleaning Level Gauge',
                    'cleaning_level_transmitter'    => 'Cleaning Level Transmitter',
                    'check_pressure_transmitter'    => 'Check Pressure Transmitter',
                    'check_temperature_transmitter' => 'Check Temperature Transmitter',
                    'cleaning_sensor_o2_co2'        => 'Cleaning Sensor O2 & CO2',
                    'check_chaingrate'              => 'Check Chaingrate',
                    'check_ruang_bakar'             => 'Check Ruang Bakar',
                    'check_back_chamber'            => 'Check Back Chamber',
                    'check_guillotine'              => 'Check Guillotine',
                    'check_wet_ash_conveyor'        => 'Check Wet Ash Conveyor',
                    'check_bottom_ash_conveyor'     => 'Check Bottom Ash Conveyor',
                    'check_conveyor_batu_bara'      => 'Check Conveyor Batu Bara',
                    'check_feeder'                  => 'Check Feeder',
                    'cleaning_bak_wet_ash_conveyor' => 'Cleaning Bak Wet Ash Conveyor',
                    'check_feed_tank'               => 'Check Feed Tank',
                ],
                'WWTP' => [
                    'check_line_limbah'   => 'Check Line Limbah',
                    'check_line_chemical' => 'Check Line Chemical',
                    'check_tangki_kotak'  => 'Check Tangki Kotak',
                    'check_tangki_bulat'  => 'Check Tangki Bulat',
                ],
            ],
            'Electrical' => [
                'Panel' => [
                    'check_kunci'           => 'Check Kunci',
                    'check_koneksi_kabel'   => 'Check Koneksi Kabel',
                    'check_wiring_panel'    => 'Check Wiring Panel',
                    'check_lampu_indikator' => 'Check Lampu Indikator',
                    'check_name_plate'      => 'Check Name Plate',
                    'check_unit_electrical' => 'Check Unit Electrical',
                    'check_grounding'       => 'Check Grounding',
                    'check_kebersihan'      => 'Check Kebersihan',
                    'check_bus_bar'         => 'Check Bus Bar',
                    'check_nilai_grounding' => 'Check Nilai Grounding',
                ],
                'Penerangan' => [
                    'check_kondisi_lampu'       => 'Check Kondisi Lampu',
                    'check_cover_lampu'         => 'Check Cover Lampu',
                    'check_wiring_penerangan'   => 'Check Wiring Penerangan',
                    'check_saklar'              => 'Check Saklar',
                    'check_penyangga_penerangan' => 'Check Penyangga Penerangan',
                ],
                'Sistem Distribusi' => [
                    'check_stecker'                      => 'Check Stecker',
                    'check_stop_kontak'                  => 'Check Stop Kontak',
                    'check_terminal_listrik'             => 'Check Terminal Listrik',
                    'check_pengabelan_distribusi'        => 'Check Pengkabelan Distribusi',
                    'check_support_pelindung_distribusi' => 'Check Support & Pelindung Distribusi',
                ],
                'Capacitor Bank' => [
                    'check_kondisi_fisik_capacitor' => 'Check Kondisi Fisik Capacitor',
                    'check_nilai_farad'             => 'Check Nilai Farad',
                    'check_nilai_ampere'            => 'Check Nilai Ampere',
                    'check_kebersihan_capacitor'    => 'Check Kebersihan Capacitor',
                ],
                'Trafo' => [
                    'check_kebocoran_oli_sisi_bawah' => 'Check Kebocoran Oli Sisi Bawah',
                    'check_kebocoran_oli_sisi_atas'  => 'Check Kebocoran Oli Sisi Atas',
                    'check_level_oli'                => 'Check Level Oli',
                ],
            ],
            'Refrigerasi' => [
                'Unit Indoor' => [
                    'check_filter_udara'              => 'Check Filter Udara',
                    'check_cover_filter_udara'        => 'Check Cover Filter Udara',
                    'check_electrical_indoor'         => 'Check Electrical (Indoor)',
                    'check_suhu_evaporator'           => 'Check Suhu Evaporator',
                    'check_indikator_display'         => 'Check Indikator Display',
                    'check_motor_blower'              => 'Check Motor Blower',
                    'check_fan_belt_blower'           => 'Check Fan Belt Blower',
                    'check_pelumasan_blower'          => 'Check Pelumasan Blower',
                    'check_pergerakan_motor_swing'    => 'Check Pergerakan Motor Swing',
                    'check_kontroler_indoor'          => 'Check Kontroler Indoor',
                    'check_saluran_drain_kondensasi'  => 'Check Saluran Drain Kondensasi',
                    'sirkulasi_evaporator'            => 'Sirkulasi Evaporator',
                ],
                'Unit Outdoor' => [
                    'check_kondisi_kondensor'      => 'Check Kondisi Kondensor',
                    'check_electrical_outdoor'     => 'Check Electrical (Outdoor)',
                    'check_motor_fan'              => 'Check Motor Fan',
                    'check_tekanan_freon'          => 'Check Tekanan Freon',
                    'pelumasan_motor_fan'          => 'Pelumasan Motor Fan',
                    'kebersihan_unit_body_outdoor' => 'Kebersihan Unit & Body Outdoor',
                ],
                'Jalur Distribusi' => [
                    'check_jalur_freon'            => 'Check Jalur Freon',
                    'check_jalur_distribusi_udara' => 'Check Jalur Distribusi Udara',
                    'check_jalur_return_udara'     => 'Check Jalur Return Udara',
                    'check_suhu_supply'            => 'Check Suhu Supply',
                    'check_suhu_return'            => 'Check Suhu Return',
                    'check_flow_supply'            => 'Check Flow Supply',
                    'check_flow_return'            => 'Check Flow Return',
                ],
            ],
            'Electric Engine' => [
                'Forklift Electrical' => [
                    'check_buzzer_back'                  => 'Check Buzzer Back',
                    'check_klakson'                      => 'Check Klakson',
                    'check_pilot_lamp'                   => 'Check Pilot Lamp',
                    'check_lampu_sorot'                  => 'Check Lampu Sorot',
                    'check_lampu_kombinasi_kanan_belakang' => 'Check Lampu Kombinasi Kanan Belakang',
                    'check_lampu_kombinasi_kiri_belakang'  => 'Check Lampu Kombinasi Kiri Belakang',
                    'check_kaca_sepion'                  => 'Check Kaca Spion',
                ],
                'Battery Charger Electrical' => [
                    'check_battery'                  => 'Check Battery',
                    'check_skun_battery'             => 'Check Skun Battery',
                    'check_terminal_charger_battery' => 'Check Terminal Charger Battery',
                    'check_kunci_kontak'             => 'Check Kunci Kontak',
                    'check_main_contactor'           => 'Check Main Contactor',
                    'check_microswitch'              => 'Check Microswitch',
                    'check_eps_controller'           => 'Check EPS Controller',
                    'check_steering_motor'           => 'Check Steering Motor (Brush & Commutator)',
                    'check_fan'                      => 'Check Fan',
                    'check_fuse'                     => 'Check Fuse',
                    'check_display_control'          => 'Check Display Control',
                    'check_wiring_terminal'          => 'Check Wiring & Terminal',
                    'check_carbon_brush'             => 'Check Carbon Brush',
                ],
                'Drive, Steering, Hydraulic & Braking' => [
                    'check_steering_wheel'          => 'Check Steering Wheel',
                    'check_baut_roda'               => 'Check Baut Roda',
                    'check_drive_caster_load_wheel' => 'Check Drive, Caster & Load Wheel',
                    'check_lift_chain'              => 'Check Lift Chain',
                    'check_lift_bracket'            => 'Check Lift Bracket',
                    'check_hydraulic_hose'          => 'Check Hydraulic Hose',
                    'check_motor_hydraulic_pump'    => 'Check Motor Hydraulic Pump',
                    'check_fork'                    => 'Check Fork',
                    'check_lift_rollers'            => 'Check Lift Rollers',
                    'check_mast_rollers'            => 'Check Mast Rollers',
                    'check_lift_cylinders'          => 'Check Lift Cylinders',
                    'check_tilt_cylinders'          => 'Check Tilt Cylinders',
                    'check_control_valve'           => 'Check Control Valve',
                    'check_hydraulic_tank'          => 'Check Hydraulic Tank',
                    'check_overhead_guard'          => 'Check Overhead Guard (Pelindung Kemudi)',
                    'check_all_bolt_nut'            => 'Check All Bolt & Nut',
                    'check_power_steering'          => 'Check Power Steering',
                    'check_brake_cam_adjust_bolt'   => 'Check Brake Cam & Adjust Bolt',
                    'check_axle'                    => 'Check Axle',
                    'check_greasing_point'          => 'Check Greasing Point',
                    'check_air_spring'              => 'Check Air Spring',
                    'check_boot_steering'           => 'Check Boot Steering',
                    'check_wheel_chain'             => 'Check Wheel Chain',
                ],
                'Oil & Filter' => [
                    'ganti_gear_oil'      => 'Ganti Gear Oil',
                    'ganti_hydraulic_oil' => 'Ganti Hydraulic Oil',
                    'ganti_return_filter' => 'Ganti Return Filter',
                    'ganti_brake_oil'     => 'Ganti Brake Oil',
                ],
            ],
            'Diesel Engine' => [
                'Engine' => [
                    'check_kondisi_level_oli_mesin'         => 'Check Kondisi & Level Oli Mesin',
                    'check_kondisi_radiator_hose'           => 'Check Kondisi Radiator & Hose',
                    'check_kondisi_level_air_radiator'      => 'Check Kondisi & Level Air Radiator',
                    'check_water_pump'                      => 'Check Water Pump',
                    'check_injection_pump_injector_piping'  => 'Check Injection Pump, Injector, Piping',
                    'check_turbocharger_manifold'           => 'Check Turbocharger & Manifold',
                    'check_fan_v_belt'                      => 'Check Fan & V-Belt',
                    'check_automatic_tensioner_belt'        => 'Check Automatic Tensioner Belt',
                    'check_engine_mounting'                 => 'Check Engine Mounting',
                    'check_air_filter_condition'            => 'Check Air Filter Condition',
                    'check_clearence_valve_drain_valve'     => 'Check Clearance Valve (Drain Valve)',
                    'check_engine_oil_filter'               => 'Check Engine Oil Filter',
                    'check_air_radiator'                    => 'Check Air Radiator',
                    'check_minyak_kopling'                  => 'Check Minyak Kopling',
                    'check_fuel_filter'                     => 'Check Fuel Filter',
                ],
                'Electric' => [
                    'check_kondisi_aki_level_air_aki' => 'Check Kondisi Aki & Level Air Aki',
                    'check_fungsi_starting_motor'     => 'Check Fungsi Starting Motor',
                    'check_fungsi_alternator'         => 'Check Fungsi Alternator',
                    'check_sensor_sensor_gauge'       => 'Check Sensor-sensor & Gauge',
                    'check_fuse_control_switch'       => 'Check Fuse & Control Switch',
                    'check_control_display'           => 'Check Control Display',
                    'check_indicator_wiring'          => 'Check Indicator & Wiring',
                ],
                'Transmisi, Brake & Drive Shaft' => [
                    'check_kondisi_level_oli_transmisi' => 'Check Kondisi & Level Oli Transmisi',
                    'check_fungsi_transmisi'            => 'Check Fungsi Transmisi',
                    'check_filter_oli_transmisi'        => 'Check Filter Oli Transmisi',
                    'check_fungsi_rem'                  => 'Check Fungsi Rem',
                    'check_oli_tidak_ada_yang_bocor'    => 'Check Oli Tidak Ada yang Bocor',
                    'check_kondisi_drive_shaft'         => 'Check Kondisi Drive Shaft',
                ],
                'Hydraulic' => [
                    'check_kondisi_level_hydraulic_oil'        => 'Check Kondisi & Level Hydraulic Oil',
                    'check_kondisi_hydraulic_oil_filter'       => 'Check Kondisi Hydraulic Oil Filter',
                    'check_fungsi_hydraulic_system'            => 'Check Fungsi Hydraulic System',
                    'check_fungsi_steering_system'             => 'Check Fungsi Steering System',
                    'check_kondisi_hydraulic_cylinder'         => 'Check Kondisi Hydraulic Cylinder',
                    'check_kondisi_steering_cylinder'          => 'Check Kondisi Steering Cylinder',
                    'check_kondisi_axle_oil'                   => 'Check Kondisi Axle Oil',
                    'check_kondisi_baut_roda_hydraulic'        => 'Check Kondisi Baut Roda',
                    'check_kondisi_bucket_pin_bucket'          => 'Check Kondisi Bucket, Pin Bucket',
                    'check_kondisi_dump_pin_bushing'           => 'Check Kondisi Dump, Pin & Bushing',
                ],
                'General' => [
                    'check_klakson'                   => 'Check Klakson',
                    'check_buzzer_back'               => 'Check Buzzer Back',
                    'check_kondisi_basket_fresh_body' => 'Check Kondisi Basket Fresh & Body',
                    'check_kaca_sepion'               => 'Check Kaca Spion',
                    'check_kondisi_roda_ban'          => 'Check Kondisi Roda/Ban',
                    'check_baut_roda_general'         => 'Check Baut Roda',
                    'check_lampu_depan_kanan'         => 'Check Lampu Depan Kanan',
                    'check_lampu_depan_kiri'          => 'Check Lampu Depan Kiri',
                    'check_baut_bearing_molen'        => 'Check Baut Bearing Molen',
                    'check_baut_hanger_as_roda'       => 'Check Baut Hanger As Roda',
                ],
            ],
            'Sipil' => [
                'Building' => [
                    'plafon'  => ['label' => 'Plafon',  'standar' => 'Struktur dan finishing plafon kokoh, tidak retak, berlubang, melendut, atau mengalami kerusakan akibat kelembapan.'],
                    'lantai'  => ['label' => 'Lantai',  'standar' => 'Permukaan rata, kokoh, tidak retak, gompal, terkelupas, atau mengalami kerusakan material.'],
                    'dinding' => ['label' => 'Dinding', 'standar' => 'Struktur dinding utuh, tidak retak, gompal, lembap, serta finishing cat dalam kondisi baik.'],
                    'jendela' => ['label' => 'Jendela', 'standar' => 'Kaca dan kusen utuh, tidak mengalami deformasi, serta engsel dan sistem pengunci berfungsi normal.'],
                    'pintu'   => ['label' => 'Pintu',   'standar' => 'Kusen kokoh, tidak mengalami deformasi, serta engsel, handle, dan sistem pengunci berfungsi optimal.'],
                ],
                'Plumbing' => [
                    'plumbing' => ['label' => 'Plumbing', 'standar' => 'Sistem perpipaan bebas kebocoran, korosi, dan penyumbatan, dengan tekanan serta debit aliran sesuai kebutuhan operasional.'],
                ],
            ],
            'Sipil User' => [
                'Building' => [
                    'plafon'            => ['label' => 'Plafon',              'standar' => 'Tidak berlubang, berjamur dan retakan pada plafon'],
                    'lantai'            => ['label' => 'Lantai',              'standar' => 'Tidak berlubang, retakan, gompalan dan jamur pada lantai'],
                    'dinding'           => ['label' => 'Dinding',             'standar' => 'Tidak ada dinding retak, gompal dan cat (mengelupas, berjamur, kusam)'],
                    'jendela'           => ['label' => 'Jendela',             'standar' => 'Tidak ada retakan kaca dan tulangan tidak cacat'],
                    'pintu'             => ['label' => 'Pintu',               'standar' => 'Engsel dan handle berfungsi dengan baik, tidak ada retakan kaca, cat tidak kusam dan tulangan tidak cacat'],
                    'rooling_fast_door' => ['label' => 'Rooling / Fast Door', 'standar' => 'Suara halus, naik dan turun normal'],
                ],
                'Elektrikal' => [
                    'stop_kontak_saklar' => ['label' => 'Stop Kontak , Saklar', 'standar' => 'Utuh, tidak retak atau menghitam pada bagian lubang saklar'],
                    'lampu'              => ['label' => 'Lampu',                'standar' => 'Tidak mati, menyala normal, pencahayaan memadai'],
                ],
                'Plumbing' => [
                    'plumbing'              => ['label' => 'Plumbing',                    'standar' => 'Tidak ada kebocoran dan mampet saluran air pada pipa'],
                    'keran_shower_wastafel' => ['label' => 'Keran, shower, dan wastafel', 'standar' => 'Tidak bocor, aliran dan drainase lancar'],
                    'toilet_flush_valve'    => ['label' => 'Toilet dan flush valve',      'standar' => 'Berfungsi normal, tidak bocor atau tersumbat'],
                ],
                'Aksesoris' => [
                    'wall_fan_kipas_angin' => ['label' => 'Wall Fan, Kipas Angin', 'standar' => 'Berfungsi normal, tidak kotor'],
                    'furniture'            => ['label' => 'Furniture',             'standar' => 'Kondisi baik, tidak retak, pecah, patah, berkarat parah, atau mengelupas.'],
                ],
            ],
            default => [],
        };
    }
}
