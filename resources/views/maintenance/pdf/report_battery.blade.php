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

        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 7pt;
            font-weight: 700;
            text-transform: uppercase;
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

        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            border: 1px solid #cbd5e1;
        }

        .info-table td {
            padding: 4px 7px;
            border: 1px solid #e2e8f0;
            font-size: 8pt;
        }

        .info-label {
            width: 17%;
            background: #f8fafc;
            color: #475569;
            font-weight: 700;
        }

        .info-val {
            width: 33%;
            color: #0f172a;
            font-weight: 500;
        }

        .section-bar {
            background: #0f172a;
            color: #ffffff;
            font-size: 8.5pt;
            font-weight: 700;
            padding: 4px 8px;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            margin-top: 8px;
        }

        /* Battery Cell Matrix */
        .cell-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 7px;
        }

        .cell-table th,
        .cell-table td {
            border: 1px solid #94a3b8;
            padding: 2.8px 4px;
            text-align: center;
            font-size: 7.4pt;
        }

        .cell-header-row th {
            background: #1d4ed8;
            color: #ffffff;
            font-weight: 700;
        }

        .cell-row-label {
            background: #f1f5f9;
            color: #0f172a;
            font-weight: 700;
            text-align: left !important;
            width: 22%;
        }

        .two-col-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            page-break-inside: avoid;
        }

        .two-col-table > tbody > tr > td {
            width: 50%;
            vertical-align: top;
            padding: 0;
        }

        .two-col-table > tbody > tr > td:first-child {
            padding-right: 5px;
        }

        .two-col-table > tbody > tr > td:last-child {
            padding-left: 5px;
        }

        .sub-header {
            background: #334155;
            color: #ffffff;
            font-size: 7.8pt;
            font-weight: 700;
            padding: 4px 7px;
            text-transform: uppercase;
        }

        .sub-table {
            width: 100%;
            border-collapse: collapse;
        }

        .sub-table td,
        .sub-table th {
            border: 1px solid #cbd5e1;
            padding: 3px 5px;
            font-size: 7.5pt;
        }

        .sub-table th {
            background: #f1f5f9;
            text-align: left;
        }

        .notes-box {
            border: 1px solid #94a3b8;
            margin-bottom: 7px;
            page-break-inside: avoid;
        }

        .notes-header {
            background: #f1f5f9;
            border-bottom: 1px solid #cbd5e1;
            padding: 3px 7px;
            font-weight: 700;
            font-size: 7.8pt;
        }

        .notes-body {
            padding: 4px 7px;
            font-size: 7.8pt;
            min-height: 20px;
        }

        .approval-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            page-break-inside: avoid;
        }

        .approval-table th {
            background: #f1f5f9;
            color: #0f172a;
            font-size: 7.8pt;
            font-weight: 700;
            border: 1px solid #94a3b8;
            padding: 4px;
            text-align: center;
            width: 33.33%;
        }

        .approval-table td {
            border: 1px solid #94a3b8;
            padding: 4px;
            text-align: center;
            vertical-align: middle;
        }

        .ttd-area {
            height: 40px;
        }

        .ttd-sticker {
            max-height: 36px;
            max-width: 100px;
        }

        .ttd-name {
            font-weight: 700;
            font-size: 7.8pt;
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

    {{-- KOP SURAT --}}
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

    {{-- INFORMASI BATTERY --}}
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

    {{-- MATRIX CELL BATTERY (24 CELL / 4 GRUP x 6 CELL) --}}
    <div class="section-bar">Hasil Pemeriksaan Per Cell (Voltase &amp; Level Air Aki)</div>
    <table class="cell-table">
        @for ($group = 0; $group < 4; $group++)
            @php $startCell = ($group * 6) + 1; @endphp
            <tr class="cell-header-row">
                <th style="text-align: left;">CELL NO</th>
                @for ($c = $startCell; $c < $startCell + 6; $c++)
                    <th style="width: 13%;">Cell {{ $c }}</th>
                @endfor
            </tr>
            <tr>
                <td class="cell-row-label">Voltase (V)</td>
                @for ($c = $startCell; $c < $startCell + 6; $c++)
                    @php $cellData = $report['battery_cells'][$c] ?? null; @endphp
                    <td>{{ $cellData && $cellData['voltase'] !== null && $cellData['voltase'] !== '' ? $cellData['voltase'] . ' V' : '-' }}</td>
                @endfor
            </tr>
            <tr>
                <td class="cell-row-label">Level Air Aki</td>
                @for ($c = $startCell; $c < $startCell + 6; $c++)
                    @php $cellData = $report['battery_cells'][$c] ?? null; @endphp
                    <td>
                        @if ($cellData && $cellData['level_air_aki'] === true)
                            <span class="badge badge-ok">&#10003; OK</span>
                        @elseif ($cellData && $cellData['level_air_aki'] === false)
                            <span class="badge badge-ng">&#10007; NG</span>
                        @else
                            <span style="color: #94a3b8;">-</span>
                        @endif
                    </td>
                @endfor
            </tr>
        @endfor
    </table>

    {{-- STANDAR VOLTASE & HASIL CEK KESELURUHAN --}}
    <table class="two-col-table">
        <tbody>
            <tr>
                <td>
                    <div class="sub-header">Standar Pengukuran</div>
                    <table class="sub-table">
                        <tr>
                            <td style="width: 48%; font-weight: 700; background: #f8fafc;">Forklift (24 Cell)</td>
                            <td>48 V</td>
                        </tr>
                        <tr>
                            <td style="font-weight: 700; background: #f8fafc;">Pallet Mover (12 Cell)</td>
                            <td>24 V</td>
                        </tr>
                        <tr>
                            <td style="font-weight: 700; background: #f8fafc;">Grounding Battery</td>
                            <td>Max 10 Volt</td>
                        </tr>
                    </table>
                </td>
                <td>
                    <div class="sub-header">Hasil Cek Keseluruhan</div>
                    <table class="sub-table">
                        @foreach ($report['battery_overall'] as $ov)
                            <tr>
                                <td style="width: 55%; font-weight: 700; background: #f8fafc;">{{ $ov['label'] }}</td>
                                <td style="text-align: center;">
                                    @if ($ov['type'] === 'ok')
                                        <span class="badge badge-ok">&#10003; OK</span>
                                    @elseif ($ov['type'] === 'ng')
                                        <span class="badge badge-ng">&#10007; NG</span>
                                    @else
                                        <strong>{{ $ov['value'] }}</strong>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </table>
                </td>
            </tr>
        </tbody>
    </table>

    {{-- DYNAMIC CHECKLIST JIKA ADA --}}
    @if (!empty($report['checklist_groups']))
        <div class="section-bar">Checklist Tambahan</div>
        <table class="sub-table" style="margin-bottom: 10px;">
            <thead>
                <tr>
                    <th style="width: 6%; text-align: center;">No</th>
                    <th style="width: 48%;">Item Pemeriksaan</th>
                    <th style="width: 16%; text-align: center;">Kondisi</th>
                    <th style="width: 30%;">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @php $idx = 1; @endphp
                @foreach ($report['checklist_groups'] as $grp)
                    @foreach ($grp['items'] as $it)
                        <tr>
                            <td style="text-align: center;">{{ $idx++ }}</td>
                            <td>{{ $it['label'] }}</td>
                            <td style="text-align: center;">
                                @if ($it['status_type'] === 'ok')
                                    <span class="badge badge-ok">&#10003; OK</span>
                                @elseif ($it['status_type'] === 'ng')
                                    <span class="badge badge-ng">&#10007; NG</span>
                                @elseif ($it['status_type'] === 'value')
                                    <strong>{{ $it['display_value'] }}</strong>
                                @else
                                    -
                                @endif
                            </td>
                            <td>{{ $it['keterangan'] ?: '-' }}</td>
                        </tr>
                    @endforeach
                @endforeach
            </tbody>
        </table>
    @endif

    {{-- CATATAN --}}
    <div class="notes-box">
        <div class="notes-header">Catatan / Keterangan</div>
        <div class="notes-body">{{ $report['catatan'] ?: '-' }}</div>
    </div>

    {{-- APPROVAL --}}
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
