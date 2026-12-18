<?php

namespace App\Http\Controllers\Utility;

use App\Http\Controllers\Controller;
use App\Models\Utility\PltsData;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PltsController extends Controller
{
    public function index()
    {
        $defaultStart = Carbon::today()->startOfMonth()->toDateString();
        $defaultEnd   = Carbon::today()->endOfMonth()->toDateString();

        return view('utility.plts.index', compact('defaultStart', 'defaultEnd'));
    }

    public function getData(Request $request)
    {
        $query = PltsData::with(['creator:id,username', 'updater:id,username']);

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('tanggal', [$request->start_date, $request->end_date]);
        } elseif ($request->filled('start_date')) {
            $query->whereDate('tanggal', '>=', $request->start_date);
        } elseif ($request->filled('end_date')) {
            $query->whereDate('tanggal', '<=', $request->end_date);
        }

        $rows = $query->orderBy('tanggal', 'desc')->get();

        $summary = [
            'total_days'     => $rows->count(),
            'total_pv'       => round((float) $rows->sum('pv_kwh'), 2),
            'total_purchase' => round((float) $rows->sum('energy_purchase_kwh'), 2),
            'total_feed_in'  => round((float) $rows->sum('feed_in_kwh'), 2),
            'total_load'     => round((float) $rows->sum('load_kwh'), 2),
        ];

        return response()->json([
            'status'  => true,
            'data'    => $rows,
            'summary' => $summary,
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tanggal'             => ['required', 'date'],
            'pv_kwh'              => ['required', 'numeric', 'min:0'],
            'energy_purchase_kwh' => ['nullable', 'numeric', 'min:0'],
            'feed_in_kwh'         => ['nullable', 'numeric', 'min:0'],
            'load_kwh'            => ['nullable', 'numeric', 'min:0'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $tanggal = Carbon::parse($request->tanggal)->toDateString();
        $userId = Auth::id();

        $payload = [
            'pv_kwh'              => round((float) $request->pv_kwh, 2),
            'energy_purchase_kwh' => $request->filled('energy_purchase_kwh') ? round((float) $request->energy_purchase_kwh, 2) : 0,
            'feed_in_kwh'         => $request->filled('feed_in_kwh') ? round((float) $request->feed_in_kwh, 2) : 0,
            'load_kwh'            => $request->filled('load_kwh') ? round((float) $request->load_kwh, 2) : 0,
            'updated_by'          => $userId,
        ];

        $existing = PltsData::whereDate('tanggal', $tanggal)->first();
        if ($existing) {
            $existing->update($payload);

            return response()->json([
                'status'  => true,
                'message' => "Data PLTS tanggal {$tanggal} berhasil diperbarui.",
                'data'    => $existing,
            ]);
        }

        $record = PltsData::create(array_merge($payload, [
            'tanggal'    => $tanggal,
            'created_by' => $userId,
        ]));

        return response()->json([
            'status'  => true,
            'message' => "Data PLTS tanggal {$tanggal} berhasil disimpan.",
            'data'    => $record,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $record = PltsData::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'tanggal'             => ['required', 'date', 'unique:plts_data,tanggal,' . $record->id],
            'pv_kwh'              => ['required', 'numeric', 'min:0'],
            'energy_purchase_kwh' => ['nullable', 'numeric', 'min:0'],
            'feed_in_kwh'         => ['nullable', 'numeric', 'min:0'],
            'load_kwh'            => ['nullable', 'numeric', 'min:0'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $record->update([
            'tanggal'             => Carbon::parse($request->tanggal)->toDateString(),
            'pv_kwh'              => round((float) $request->pv_kwh, 2),
            'energy_purchase_kwh' => $request->filled('energy_purchase_kwh') ? round((float) $request->energy_purchase_kwh, 2) : 0,
            'feed_in_kwh'         => $request->filled('feed_in_kwh') ? round((float) $request->feed_in_kwh, 2) : 0,
            'load_kwh'            => $request->filled('load_kwh') ? round((float) $request->load_kwh, 2) : 0,
            'updated_by'          => Auth::id(),
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Data PLTS berhasil diperbarui.',
            'data'    => $record,
        ]);
    }

    public function destroy($id)
    {
        $record = PltsData::findOrFail($id);
        $record->delete();

        return response()->json([
            'status'  => true,
            'message' => 'Data PLTS berhasil dihapus.',
        ]);
    }

    public function uploadExcel(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        try {
            $spreadsheet = IOFactory::load($request->file('file')->getRealPath());
            $sheet = $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, false, false);

            if (count($rows) < 2) {
                return response()->json([
                    'status'  => false,
                    'message' => 'File Excel kosong atau tidak memiliki baris data.',
                ], 422);
            }

            // Deteksi indeks kolom dari header baris pertama (fallback ke A..E sesuai format template)
            $headerRow = $rows[0];
            $colMap = [
                'time'     => 0,
                'pv'       => 1,
                'purchase' => 2,
                'feed_in'  => 3,
                'load'     => 4,
            ];

            foreach ($headerRow as $idx => $hVal) {
                $h = strtolower(trim((string) $hVal));
                if ($h === '') continue;
                if (str_contains($h, 'time') || str_contains($h, 'tanggal') || str_contains($h, 'date')) {
                    $colMap['time'] = $idx;
                } elseif (str_starts_with($h, 'pv')) {
                    $colMap['pv'] = $idx;
                } elseif (str_contains($h, 'purchase') || str_contains($h, 'beli')) {
                    $colMap['purchase'] = $idx;
                } elseif (str_contains($h, 'feed')) {
                    $colMap['feed_in'] = $idx;
                } elseif (str_contains($h, 'load') || str_contains($h, 'beban')) {
                    $colMap['load'] = $idx;
                }
            }

            $userId = Auth::id();
            $inserted = 0;
            $updated = 0;
            $skipped = 0;

            DB::transaction(function () use ($rows, $colMap, $userId, &$inserted, &$updated, &$skipped) {
                for ($i = 1; $i < count($rows); $i++) {
                    $r = $rows[$i];
                    $rawDate = $r[$colMap['time']] ?? null;

                    if ($rawDate === null || trim((string) $rawDate) === '') {
                        $skipped++;
                        continue;
                    }

                    $tanggal = $this->parseExcelDate($rawDate);
                    if (!$tanggal) {
                        $skipped++;
                        continue;
                    }

                    $pv       = $this->parseNumeric($r[$colMap['pv']] ?? 0);
                    $purchase = $this->parseNumeric($r[$colMap['purchase']] ?? 0);
                    $feedIn   = $this->parseNumeric($r[$colMap['feed_in']] ?? 0);
                    $load     = $this->parseNumeric($r[$colMap['load']] ?? 0);

                    $existing = PltsData::whereDate('tanggal', $tanggal)->first();
                    if ($existing) {
                        $existing->update([
                            'pv_kwh'              => $pv,
                            'energy_purchase_kwh' => $purchase,
                            'feed_in_kwh'         => $feedIn,
                            'load_kwh'            => $load,
                            'updated_by'          => $userId,
                        ]);
                        $updated++;
                    } else {
                        PltsData::create([
                            'tanggal'             => $tanggal,
                            'pv_kwh'              => $pv,
                            'energy_purchase_kwh' => $purchase,
                            'feed_in_kwh'         => $feedIn,
                            'load_kwh'            => $load,
                            'created_by'          => $userId,
                            'updated_by'          => $userId,
                        ]);
                        $inserted++;
                    }
                }
            });

            $total = $inserted + $updated;
            if ($total === 0) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Tidak ada baris valid yang dapat diimpor. Pastikan format kolom: Time, PV(kWh), Energy purchase(kWh), Feed-in(kWh), Load(kWh).',
                ], 422);
            }

            return response()->json([
                'status'   => true,
                'message'  => "Berhasil mengimpor {$total} data PLTS ({$inserted} baru, {$updated} diperbarui" . ($skipped > 0 ? ", {$skipped} dilewati" : '') . ').',
                'inserted' => $inserted,
                'updated'  => $updated,
                'skipped'  => $skipped,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'status'  => false,
                'message' => 'Gagal membaca file Excel: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function downloadTemplate()
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('PLTS');

        $headers = ['Time', 'PV(kWh)', 'Energy purchase(kWh)', 'Feed-in(kWh)', 'Load(kWh)'];
        foreach ($headers as $idx => $title) {
            $col = chr(65 + $idx);
            $sheet->setCellValue($col . '1', $title);
            $sheet->getColumnDimension($col)->setWidth(22);
        }

        $sheet->getStyle('A1:E1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => '0F172A']],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '93C5FD'],
            ],
        ]);

        // Contoh baris sesuai format gambar
        $sheet->fromArray([
            ['2026-12-06', 1598.6, 3648.1, 8.6, 5238.2],
            ['2026-12-07', 2796.2, 8896.9, 1.8, 11691.3],
        ], null, 'A2');

        $filename = 'template_plts.xlsx';
        $path = storage_path('app/public/exports/' . $filename);
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($path);

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }

    private function parseExcelDate($value): ?string
    {
        try {
            if (is_numeric($value)) {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $value))->toDateString();
            }

            $str = trim((string) $value);
            if ($str === '') return null;

            return Carbon::parse($str)->toDateString();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function parseNumeric($value): float
    {
        if ($value === null || $value === '') {
            return 0.0;
        }
        if (is_numeric($value)) {
            return round((float) $value, 2);
        }
        $clean = str_replace([' ', ','], ['', '.'], trim((string) $value));
        return is_numeric($clean) ? round((float) $clean, 2) : 0.0;
    }
}
