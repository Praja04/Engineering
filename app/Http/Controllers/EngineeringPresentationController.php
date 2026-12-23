<?php

namespace App\Http\Controllers;

use App\Models\WeeklyPresentation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class EngineeringPresentationController extends Controller
{
    public function index(Request $request)
    {
        $today = Carbon::today();
        $startOfWeek = $today->copy()->startOfWeek(Carbon::MONDAY);
        $endOfWeek = $startOfWeek->copy()->addDays(4); // Senin - Jumat

        $defaultStartDate = $request->query('start_date', $startOfWeek->toDateString());
        $defaultEndDate = $request->query('end_date', $endOfWeek->toDateString());
        $currentYear = $today->year;
        $currentMonth = $today->month;
        $currentWeek = $today->weekOfYear;

        return view('dashboard.presentation.weekly_engineering', compact(
            'defaultStartDate',
            'defaultEndDate',
            'currentYear',
            'currentMonth',
            'currentWeek'
        ));
    }

    public function list(Request $request)
    {
        $items = WeeklyPresentation::select([
                'id',
                'title',
                'period_start',
                'period_end',
                'week_label',
                'created_by_name',
                'updated_at',
            ])
            ->orderByDesc('period_start')
            ->orderByDesc('updated_at')
            ->limit(100)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'title' => $item->title,
                    'period_start' => $item->period_start ? $item->period_start->format('Y-m-d') : null,
                    'period_end' => $item->period_end ? $item->period_end->format('Y-m-d') : null,
                    'week_label' => $item->week_label,
                    'created_by_name' => $item->created_by_name ?: 'Engineering',
                    'updated_at_formatted' => $item->updated_at ? $item->updated_at->format('d M Y H:i') : '-',
                ];
            });

        return response()->json([
            'status' => 'success',
            'data' => $items,
        ]);
    }

    public function show($id)
    {
        $item = WeeklyPresentation::findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $item->id,
                'title' => $item->title,
                'period_start' => $item->period_start ? $item->period_start->format('Y-m-d') : null,
                'period_end' => $item->period_end ? $item->period_end->format('Y-m-d') : null,
                'week_label' => $item->week_label,
                'deck_json' => $item->deck_json,
                'created_by_name' => $item->created_by_name,
                'updated_at_formatted' => $item->updated_at ? $item->updated_at->format('d M Y H:i') : '-',
            ],
        ]);
    }

    public function findByPeriod(Request $request)
    {
        $start = $request->query('start_date');
        $end = $request->query('end_date');

        if (!$start || !$end) {
            return response()->json(['status' => 'success', 'data' => null]);
        }

        $item = WeeklyPresentation::whereDate('period_start', $start)
            ->whereDate('period_end', $end)
            ->orderByDesc('updated_at')
            ->first();

        if (!$item) {
            return response()->json(['status' => 'success', 'data' => null]);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $item->id,
                'title' => $item->title,
                'period_start' => $item->period_start ? $item->period_start->format('Y-m-d') : null,
                'period_end' => $item->period_end ? $item->period_end->format('Y-m-d') : null,
                'week_label' => $item->week_label,
                'deck_json' => $item->deck_json,
                'created_by_name' => $item->created_by_name,
                'updated_at_formatted' => $item->updated_at ? $item->updated_at->format('d M Y H:i') : '-',
            ],
        ]);
    }

    public function save(Request $request)
    {
        $validated = $request->validate([
            'id' => 'nullable|integer|exists:weekly_presentations,id',
            'title' => 'required|string|max:200',
            'period_start' => 'nullable|date',
            'period_end' => 'nullable|date',
            'deck_json' => 'required|array',
        ]);

        $user = Auth::user();
        $weekLabel = null;
        if (!empty($validated['period_start'])) {
            $c = Carbon::parse($validated['period_start']);
            $weekLabel = 'W' . $c->weekOfYear . ' ' . $c->year;
        }

        $payload = [
            'title' => trim($validated['title']),
            'period_start' => $validated['period_start'] ?? null,
            'period_end' => $validated['period_end'] ?? null,
            'week_label' => $weekLabel,
            'deck_json' => $validated['deck_json'],
            'created_by' => $user ? $user->id : null,
            'created_by_name' => $user ? ($user->nama ?? $user->name ?? 'Engineering') : 'Engineering',
        ];

        if (!empty($validated['id'])) {
            $presentation = WeeklyPresentation::findOrFail($validated['id']);
            $presentation->update($payload);
        } else {
            $presentation = WeeklyPresentation::create($payload);
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Presentasi berhasil disimpan ke arsip.',
            'data' => [
                'id' => $presentation->id,
                'title' => $presentation->title,
                'period_start' => $presentation->period_start ? $presentation->period_start->format('Y-m-d') : null,
                'period_end' => $presentation->period_end ? $presentation->period_end->format('Y-m-d') : null,
                'week_label' => $presentation->week_label,
                'updated_at_formatted' => $presentation->updated_at ? $presentation->updated_at->format('d M Y H:i') : '-',
            ],
        ]);
    }

    public function destroy($id)
    {
        $item = WeeklyPresentation::findOrFail($id);
        $item->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Presentasi dihapus dari arsip.',
        ]);
    }

    public function uploadImage(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,jpg,png,webp|max:10240',
        ]);

        $file = $request->file('image');
        $destDir = public_path('uploads/weekly-presentations');
        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }

        $tmpPath = $file->getRealPath();
        $baseName = 'wp_' . date('Ymd_His') . '_' . Str::random(8);

        // Auto-resize (max 1600x1200) & compress to JPEG quality 80 via GD when available
        if (function_exists('imagecreatetruecolor') && $tmpPath) {
            $imgInfo = @getimagesize($tmpPath);
            $mime = $imgInfo['mime'] ?? $file->getMimeType();
            $src = null;

            if ($mime === 'image/jpeg' && function_exists('imagecreatefromjpeg')) {
                $src = @imagecreatefromjpeg($tmpPath);
                if ($src && function_exists('exif_read_data')) {
                    $exif = @exif_read_data($tmpPath);
                    $orientation = $exif['Orientation'] ?? 1;
                    if ($orientation === 3) {
                        $src = imagerotate($src, 180, 0);
                    } elseif ($orientation === 6) {
                        $src = imagerotate($src, -90, 0);
                    } elseif ($orientation === 8) {
                        $src = imagerotate($src, 90, 0);
                    }
                }
            } elseif ($mime === 'image/png' && function_exists('imagecreatefrompng')) {
                $src = @imagecreatefrompng($tmpPath);
            } elseif ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) {
                $src = @imagecreatefromwebp($tmpPath);
            }

            if ($src) {
                $origW = imagesx($src);
                $origH = imagesy($src);
                $maxW = 1600;
                $maxH = 1200;

                $scale = min($maxW / max(1, $origW), $maxH / max(1, $origH), 1.0);
                $newW = (int) round($origW * $scale);
                $newH = (int) round($origH * $scale);

                $dst = imagecreatetruecolor($newW, $newH);
                $white = imagecolorallocate($dst, 255, 255, 255);
                imagefill($dst, 0, 0, $white);
                imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $origW, $origH);

                $filename = $baseName . '.jpg';
                $destPath = $destDir . DIRECTORY_SEPARATOR . $filename;
                imagejpeg($dst, $destPath, 80);

                imagedestroy($src);
                imagedestroy($dst);

                return response()->json([
                    'status' => 'success',
                    'url' => asset('uploads/weekly-presentations/' . $filename),
                    'path' => '/uploads/weekly-presentations/' . $filename,
                    'size_kb' => round(filesize($destPath) / 1024, 1),
                    'dimensions' => "{$newW}x{$newH}",
                    'compressed' => true,
                ]);
            }
        }

        // Fallback if GD cannot decode
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = $baseName . '.' . $ext;
        $file->move($destDir, $filename);
        $destPath = $destDir . DIRECTORY_SEPARATOR . $filename;

        return response()->json([
            'status' => 'success',
            'url' => asset('uploads/weekly-presentations/' . $filename),
            'path' => '/uploads/weekly-presentations/' . $filename,
            'size_kb' => round(filesize($destPath) / 1024, 1),
            'compressed' => false,
        ]);
    }
}
