<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $report['title'] }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 9mm 10mm 13mm 10mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 8pt;
            color: #1e293b;
            line-height: 1.3;
            margin: 0;
            padding: 0;
        }

        /* Header Kop Surat */
        .kop-table {
            width: 100%;
            border-collapse: collapse;
            border: 1.5px solid #0f172a;
            margin-bottom: 7px;
        }

        .kop-table td {
            border: 1px solid #0f172a;
            vertical-align: middle;
            padding: 5px 7px;
        }

        .kop-logo-cell {
            width: 16%;
            text-align: center;
            background: #ffffff;
        }

        .kop-logo-cell img {
            max-width: 74px;
            max-height: 40px;
        }

        .kop-title-cell {
            width: 55%;
            text-align: center;
        }

        .kop-company {
            font-size: 8.5pt;
            font-weight: 700;
            letter-spacing: 0.6px;
            color: #475569;
            margin-bottom: 2px;
        }

        .kop-doc-title {
            font-size: 10.5pt;
            font-weight: 700;
            color: #0f172a;
            letter-spacing: 0.2px;
        }

        .kop-meta-cell {
            width: 29%;
            font-size: 7.2pt;
            padding: 0 !important;
        }

        .kop-meta-inner {
            width: 100%;
            border-collapse: collapse;
        }

        .kop-meta-inner td {
            border: none;
            border-bottom: 1px solid #cbd5e1;
            padding: 2.5px 5px;
        }

        .kop-meta-inner tr:last-child td {
            border-bottom: none;
        }

        .kop-meta-label {
            color: #64748b;
            width: 32%;
            white-space: nowrap;
        }

        .kop-meta-val {
            font-weight: 700;
            color: #0f172a;
            white-space: nowrap;
        }

        /* Status Badge */
        .badge {
            display: inline-block;
            padding: 2px 7px;
            border-radius: 3px;
            font-size: 7pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .badge-ok {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
        }

        .badge-ng {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }

        .badge-neutral {
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
        }

        .badge-warning {
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fcd34d;
        }

        /* Info Grid */
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 7px;
            border: 1px solid #cbd5e1;
        }

        .info-table td {
            padding: 3px 6px;
            border: 1px solid #e2e8f0;
            font-size: 7.8pt;
            vertical-align: top;
        }

        .info-label {
            width: 16%;
            background: #f8fafc;
            color: #475569;
            font-weight: 700;
        }

        .info-val {
            width: 34%;
            color: #0f172a;
            font-weight: 500;
        }

        /* Section Title */
        .section-bar {
            background: #0f172a;
            color: #ffffff;
            font-size: 8.5pt;
            font-weight: 700;
            padding: 4px 8px;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            margin-top: 8px;
            margin-bottom: 0;
        }

        /* Checklist Table */
        .chk-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .chk-table th {
            background: #f1f5f9;
            color: #0f172a;
            font-weight: 700;
            font-size: 8pt;
            border: 1px solid #94a3b8;
            padding: 5px 6px;
            text-align: left;
        }

        .chk-table td {
            border: 1px solid #cbd5e1;
            padding: 3.5px 6px;
            font-size: 8pt;
            vertical-align: middle;
        }

        .chk-table tr.group-row td {
            background: #e2e8f0;
            color: #0f172a;
            font-weight: 700;
            font-size: 8pt;
            padding: 4px 6px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .chk-table tr.ng-row td {
            background: #fff5f5;
        }

        .text-center {
            text-align: center !important;
        }

        .text-right {
            text-align: right !important;
        }

        .standar-text {
            display: block;
            font-size: 7pt;
            color: #64748b;
            margin-top: 1px;
        }

        /* Summary Strip */
        .summary-strip {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .summary-strip td {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 4px 8px;
            text-align: center;
            font-size: 8pt;
        }

        .summary-num {
            font-weight: 700;
            font-size: 9.5pt;
        }

        /* Materials 2-Column Layout */
        .mat-wrap-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            page-break-inside: avoid;
        }

        .mat-wrap-table > tbody > tr > td {
            width: 50%;
            vertical-align: top;
            padding: 0;
        }

        .mat-wrap-table > tbody > tr > td:first-child {
            padding-right: 4px;
        }

        .mat-wrap-table > tbody > tr > td:last-child {
            padding-left: 4px;
        }

        .sub-table {
            width: 100%;
            border-collapse: collapse;
        }

        .sub-table th {
            background: #f1f5f9;
            color: #0f172a;
            font-size: 7.5pt;
            font-weight: 700;
            border: 1px solid #94a3b8;
            padding: 4px 5px;
            text-align: left;
        }

        .sub-table td {
            border: 1px solid #cbd5e1;
            font-size: 7.5pt;
            padding: 3.5px 5px;
            vertical-align: top;
        }

        .sub-header {
            background: #334155;
            color: #ffffff;
            font-size: 7.8pt;
            font-weight: 700;
            padding: 4px 6px;
            text-transform: uppercase;
        }

        /* Notes Box */
        .notes-box {
            border: 1px solid #94a3b8;
            margin-bottom: 10px;
            page-break-inside: avoid;
        }

        .notes-header {
            background: #f1f5f9;
            border-bottom: 1px solid #cbd5e1;
            padding: 4px 8px;
            font-weight: 700;
            font-size: 8pt;
            color: #0f172a;
        }

        .notes-body {
            padding: 6px 8px;
            font-size: 8pt;
            min-height: 24px;
            color: #1e293b;
        }

        /* Approval Table */
        .approval-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            page-break-inside: avoid;
        }

        .approval-table th {
            background: #f1f5f9;
            color: #0f172a;
            font-size: 8pt;
            font-weight: 700;
            border: 1px solid #94a3b8;
            padding: 5px;
            text-align: center;
            width: 33.33%;
        }

        .approval-table td {
            border: 1px solid #94a3b8;
            padding: 6px;
            text-align: center;
            vertical-align: middle;
        }

        .ttd-area {
            height: 40px;
            vertical-align: middle;
        }

        .ttd-sticker {
            max-height: 36px;
            max-width: 100px;
        }

        .ttd-name {
            font-weight: 700;
            font-size: 7.8pt;
            color: #0f172a;
        }

        .ttd-role {
            font-size: 6.8pt;
            color: #64748b;
        }

        .ttd-date {
            font-size: 6.6pt;
            color: #64748b;
            margin-top: 1px;
        }

        /* Fixed Footer */
        .page-footer {
            position: fixed;
            bottom: -9mm;
            left: 0;
            right: 0;
            height: 9mm;
            border-top: 1px solid #cbd5e1;
            padding-top: 3px;
            font-size: 7pt;
            color: #64748b;
        }

        .page-footer table {
            width: 100%;
            border-collapse: collapse;
        }
    </style>
</head>
<body>

    {{-- FIXED FOOTER --}}
    <div class="page-footer">
        <table>
            <tr>
                <td style="text-align: left;">
                    <strong>{{ $report['form_code'] }}</strong> &bull; PT Bumi Alam Segar (Engineering MTC)
                </td>
                <td style="text-align: right;">
                    Dicetak: {{ $report['printed_at'] }} &bull; Dokumen Read-Only
                </td>
            </tr>
        </table>
    </div>

    {{-- KOP SURAT RESMI --}}
    <table class="kop-table">
        <tr>
            <td class="kop-logo-cell">
                @if (!empty($report['logo_base64']))
                    <img src="{{ $report['logo_base64'] }}" alt="BAS Logo">
                @else
                    <strong style="font-size: 13pt; color: #b91c1c;">BAS</strong>
                @endif
            </td>
            <td class="kop-title-cell">
                <div class="kop-company">PT BUMI ALAM SEGAR</div>
                <div class="kop-doc-title">{{ $report['title'] }}</div>
            </td>
            <td class="kop-meta-cell">
                <table class="kop-meta-inner">
                    <tr>
                        <td class="kop-meta-label">No. Form</td>
                        <td class="kop-meta-val">{{ $report['form_code'] }}</td>
                    </tr>
                    <tr>
                        <td class="kop-meta-label">ID Doc</td>
                        <td class="kop-meta-val">#MTC-{{ str_pad((string) $report['id'], 5, '0', STR_PAD_LEFT) }}</td>
                    </tr>
                    <tr>
                        <td class="kop-meta-label">Status</td>
                        <td>
                            @php
                                $st = strtolower($report['status'] ?? 'pending');
                                $stClass = $st === 'approved' ? 'badge-ok' : ($st === 'rejected' ? 'badge-ng' : 'badge-warning');
                            @endphp
                            <span class="badge {{ $stClass }}">{{ strtoupper($report['status'] ?? 'PENDING') }}</span>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- INFORMASI UMUM --}}
    <table class="info-table">
        @foreach (array_chunk($report['meta_fields'], 2) as $pair)
            <tr>
                <td class="info-label">{{ $pair[0]['label'] }}</td>
                <td class="info-val">{{ $pair[0]['value'] }}</td>
                @if (isset($pair[1]))
                    <td class="info-label">{{ $pair[1]['label'] }}</td>
                    <td class="info-val">{{ $pair[1]['value'] }}</td>
                @else
                    <td class="info-label"></td>
                    <td class="info-val"></td>
                @endif
            </tr>
        @endforeach
    </table>

    {{-- RINGKASAN CHECKLIST --}}
    @if (!empty($report['summary']))
        <table class="summary-strip">
            <tr>
                <td>
                    Total Item Dicek: <span class="summary-num">{{ $report['summary']['checked'] }}</span> / {{ $report['summary']['total'] }}
                </td>
                <td>
                    Kondisi OK: <span class="summary-num" style="color: #15803d;">{{ $report['summary']['ok'] }}</span>
                </td>
                <td>
                    Kondisi Tidak OK (NG): <span class="summary-num" style="color: #b91c1c;">{{ $report['summary']['ng'] }}</span>
                </td>
                <td>
                    Tidak Dicek: <span class="summary-num" style="color: #64748b;">{{ $report['summary']['unchecked'] }}</span>
                </td>
            </tr>
        </table>
    @endif

    {{-- TABEL CHECKLIST PEMELIHARAAN --}}
    <div class="section-bar">Hasil Pengecekan &amp; Pemeliharaan</div>
    <table class="chk-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">No</th>
                <th style="width: 47%;">Item Pemeliharaan / Pemeriksaan</th>
                <th style="width: 14%;" class="text-center">Kondisi / Nilai</th>
                <th style="width: 34%;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @php $rowNo = 1; @endphp
            @forelse ($report['checklist_groups'] as $group)
                @if (!empty($group['name']))
                    <tr class="group-row">
                        <td colspan="4">{{ $group['name'] }}</td>
                    </tr>
                @endif
                @foreach ($group['items'] as $item)
                    <tr class="{{ $item['status_type'] === 'ng' ? 'ng-row' : '' }}">
                        <td class="text-center">{{ $rowNo++ }}</td>
                        <td>
                            <strong>{{ $item['label'] }}</strong>
                            @if (!empty($item['standar']))
                                <span class="standar-text">Standar: {{ $item['standar'] }}</span>
                            @endif
                        </td>
                        <td class="text-center">
                            @if ($item['status_type'] === 'ok')
                                <span class="badge badge-ok">&#10003; OK</span>
                            @elseif ($item['status_type'] === 'ng')
                                <span class="badge badge-ng">&#10007; NG</span>
                            @elseif ($item['status_type'] === 'value')
                                <strong>{{ $item['display_value'] }}</strong>
                            @else
                                <span style="color: #94a3b8;">-</span>
                            @endif
                        </td>
                        <td>{{ $item['keterangan'] ?: '-' }}</td>
                    </tr>
                @endforeach
            @empty
                <tr>
                    <td colspan="4" class="text-center" style="color: #64748b; padding: 10px;">
                        Tidak ada item checklist tercatat.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- MATERIAL PENGGANTIAN & KEBUTUHAN --}}
    @if (!empty($report['show_materials']))
        <table class="mat-wrap-table">
            <tbody>
                <tr>
                    <td>
                        <div class="sub-header">List Penggantian Material</div>
                        <table class="sub-table">
                            <thead>
                                <tr>
                                    <th style="width: 24%;">MID</th>
                                    <th style="width: 58%;">Deskripsi</th>
                                    <th style="width: 18%;" class="text-center">Qty</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($report['penggantian_material'] as $mat)
                                    <tr>
                                        <td>{{ $mat['mid'] ?: '-' }}</td>
                                        <td>{{ $mat['deskripsi'] ?: '-' }}</td>
                                        <td class="text-center">{{ $mat['qty'] }} {{ $mat['uom'] }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center" style="color: #94a3b8;">Tidak ada penggantian material</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </td>
                    <td>
                        <div class="sub-header">Kebutuhan Material Next Agenda</div>
                        <table class="sub-table">
                            <thead>
                                <tr>
                                    <th style="width: 24%;">MID</th>
                                    <th style="width: 58%;">Deskripsi</th>
                                    <th style="width: 18%;" class="text-center">Qty</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($report['kebutuhan_material'] as $mat)
                                    <tr>
                                        <td>{{ $mat['mid'] ?: '-' }}</td>
                                        <td>{{ $mat['deskripsi'] ?: '-' }}</td>
                                        <td class="text-center">{{ $mat['qty'] }} {{ $mat['uom'] }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center" style="color: #94a3b8;">Tidak ada kebutuhan material</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </td>
                </tr>
            </tbody>
        </table>
    @endif

    {{-- TINDAKAN KOREKTIF, REKOMENDASI & CATATAN --}}
    @if (!empty($report['korektif']) || !empty($report['rekomendasi']) || !empty($report['catatan']))
        <div class="notes-box">
            @if (!empty($report['korektif']))
                <div class="notes-header">Tindakan Korektif</div>
                <div class="notes-body">{{ $report['korektif'] }}</div>
            @endif
            @if (!empty($report['rekomendasi']))
                <div class="notes-header" style="{{ !empty($report['korektif']) ? 'border-top: 1px solid #cbd5e1;' : '' }}">Rekomendasi</div>
                <div class="notes-body">{{ $report['rekomendasi'] }}</div>
            @endif
            @if (!empty($report['catatan']))
                <div class="notes-header" style="{{ (!empty($report['korektif']) || !empty($report['rekomendasi'])) ? 'border-top: 1px solid #cbd5e1;' : '' }}">Catatan</div>
                <div class="notes-body">{{ $report['catatan'] }}</div>
            @endif
        </div>
    @else
        <div class="notes-box">
            <div class="notes-header">Tindakan Korektif / Catatan</div>
            <div class="notes-body" style="color: #64748b;">-</div>
        </div>
    @endif

    {{-- APPROVAL & TANDA TANGAN --}}
    <table class="approval-table">
        <thead>
            <tr>
                @foreach ($report['approvals'] as $ap)
                    <th>{{ $ap['header'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            <tr>
                @foreach ($report['approvals'] as $ap)
                    <td class="ttd-area">
                        @if ($ap['status'] === 'approved' && !empty($report['approved_sticker_base64']))
                            <img src="{{ $report['approved_sticker_base64'] }}" class="ttd-sticker" alt="Approved">
                        @elseif ($ap['status'] === 'rejected' && !empty($report['rejected_sticker_base64']))
                            <img src="{{ $report['rejected_sticker_base64'] }}" class="ttd-sticker" alt="Rejected">
                        @elseif ($ap['status'] === 'approved')
                            <span class="badge badge-ok">APPROVED</span>
                        @elseif ($ap['status'] === 'rejected')
                            <span class="badge badge-ng">REJECTED</span>
                        @else
                            <span class="badge badge-neutral">PENDING</span>
                        @endif
                    </td>
                @endforeach
            </tr>
            <tr>
                @foreach ($report['approvals'] as $ap)
                    <td>
                        <div class="ttd-name">{{ $ap['name'] ?: '-' }}</div>
                        <div class="ttd-role">{{ $ap['role_label'] }}</div>
                        @if (!empty($ap['action_at']))
                            <div class="ttd-date">{{ $ap['action_at'] }}</div>
                        @endif
                    </td>
                @endforeach
            </tr>
        </tbody>
    </table>

</body>
</html>
