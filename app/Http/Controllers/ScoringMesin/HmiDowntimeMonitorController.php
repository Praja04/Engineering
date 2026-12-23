<?php

namespace App\Http\Controllers\ScoringMesin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class HmiDowntimeMonitorController extends Controller
{
    private const TOTAL_MACHINES = 20;

    /**
     * Render HMI Downtime Realtime Monitor (D1 - D20, v14 style).
     */
    public function index()
    {
        return view('dashboard.hmi_downtime_monitor');
    }

    /**
     * Realtime JSON status for all 20 machines (D1 - D20).
     */
    public function liveStatus()
    {
        $nowWib = Carbon::now('Asia/Jakarta');
        $todayStart = $nowWib->copy()->startOfDay()->format('Y-m-d H:i:s');
        $todayEnd = $nowWib->copy()->endOfDay()->format('Y-m-d H:i:s');

        $machines = [];
        for ($i = 1; $i <= self::TOTAL_MACHINES; $i++) {
            $code = 'D' . $i;
            $machines[$code] = [
                'machine_id' => $code,
                'is_connected' => false,
                'is_downtime' => false,
                'is_minor' => false,
                'active_event' => null,
                'last_event' => null,
                'today_count' => 0,
                'today_actual_seconds' => 0,
                'today_plc_minutes' => 0,
                'running_hours' => null,
                'oee' => [
                    'has_data' => false,
                    'oee_pct' => null,
                    'oee_minutes' => 0,
                    'ct_product' => 0,
                    'scope' => 'none',
                    'last_jam' => null,
                ],
            ];
        }

        $dbWarning = null;

        try {
            $conn = DB::connection('oee_retail');

            // 1. Active ONGOING downtime events (latest per machine)
            $ongoingRows = $conn->table('downtime_hmi')
                ->where('status', 'ONGOING')
                ->orderByDesc('start_time')
                ->orderByDesc('id')
                ->get();

            foreach ($ongoingRows as $row) {
                $code = strtoupper(trim($row->machine_id));
                if (!isset($machines[$code])) {
                    continue;
                }
                if ($machines[$code]['active_event'] === null) {
                    $startCarbon = Carbon::parse($row->start_time, 'Asia/Jakarta');
                    $elapsedSeconds = max(0, (int) $startCarbon->diffInSeconds($nowWib, false));
                    $rowCat = $row->category ?? null;
                    $liveCategory = ($elapsedSeconds >= 120 || $rowCat === 'DOWNTIME' || !empty($row->reason)) ? 'DOWNTIME' : 'MINOR';

                    $machines[$code]['is_downtime'] = ($liveCategory === 'DOWNTIME');
                    $machines[$code]['is_minor'] = ($liveCategory === 'MINOR');
                    $machines[$code]['active_event'] = [
                        'id' => (int) $row->id,
                        'category' => $liveCategory,
                        'reason' => $row->reason ?: ($liveCategory === 'MINOR' ? 'Minor Stop (< 2 menit)' : 'Menunggu Pilihan Operator'),
                        'off_engine' => (bool) $row->off_engine,
                        'start_time' => $row->start_time,
                        'plc_duration_minutes' => (int) $row->plc_duration_minutes,
                        'elapsed_seconds' => $elapsedSeconds,
                    ];
                }
            }

            // 2. Today's downtime aggregates per machine
            $todayStats = $conn->table('downtime_hmi')
                ->selectRaw('machine_id, COUNT(*) as total_count, COALESCE(SUM(actual_duration_seconds), 0) as total_actual_sec, COALESCE(SUM(plc_duration_minutes), 0) as total_plc_min')
                ->whereBetween('start_time', [$todayStart, $todayEnd])
                ->groupBy('machine_id')
                ->get();

            foreach ($todayStats as $stat) {
                $code = strtoupper(trim($stat->machine_id));
                if (!isset($machines[$code])) {
                    continue;
                }
                $machines[$code]['today_count'] = (int) $stat->total_count;
                $machines[$code]['today_actual_seconds'] = (int) $stat->total_actual_sec;
                $machines[$code]['today_plc_minutes'] = (int) $stat->total_plc_min;
            }

            // 3. Latest event per machine (for subtitle context when not currently in downtime)
            $latestEvents = $conn->table('downtime_hmi as dh')
                ->join(
                    DB::raw('(SELECT machine_id, MAX(id) as max_id FROM downtime_hmi GROUP BY machine_id) as latest'),
                    'dh.id',
                    '=',
                    'latest.max_id'
                )
                ->select('dh.id', 'dh.machine_id', 'dh.category', 'dh.reason', 'dh.off_engine', 'dh.start_time', 'dh.end_time', 'dh.plc_duration_minutes', 'dh.actual_duration_seconds', 'dh.status')
                ->get();

            foreach ($latestEvents as $ev) {
                $code = strtoupper(trim($ev->machine_id));
                if (!isset($machines[$code])) {
                    continue;
                }
                $evSec = (int) $ev->actual_duration_seconds;
                $evCat = $ev->category ?? ($evSec >= 120 ? 'DOWNTIME' : 'MINOR');
                $machines[$code]['last_event'] = [
                    'id' => (int) $ev->id,
                    'category' => $evCat,
                    'reason' => $ev->reason ?: ($evCat === 'MINOR' ? 'MINOR STOP' : 'Menunggu Operator'),
                    'off_engine' => (bool) $ev->off_engine,
                    'start_time' => $ev->start_time,
                    'end_time' => $ev->end_time,
                    'plc_duration_minutes' => (int) $ev->plc_duration_minutes,
                    'actual_duration_seconds' => $evSec,
                    'status' => $ev->status,
                ];
            }

            // 4. Latest Running Hours snapshot per machine
            try {
                $latestRh = $conn->table('running_hours as rh')
                    ->join(
                        DB::raw('(SELECT machine_id, MAX(log_date) as max_date FROM running_hours GROUP BY machine_id) as lr'),
                        function ($join) {
                            $join->on('rh.machine_id', '=', 'lr.machine_id')
                                ->on('rh.log_date', '=', 'lr.max_date');
                        }
                    )
                    ->select('rh.machine_id', 'rh.log_date', 'rh.h_rh', 'rh.m_rh', 'rh.total_hours', 'rh.status')
                    ->get();

                foreach ($latestRh as $rh) {
                    $code = strtoupper(trim($rh->machine_id));
                    if (!isset($machines[$code])) {
                        continue;
                    }
                    $machines[$code]['running_hours'] = [
                        'log_date' => $rh->log_date,
                        'h_rh' => (int) $rh->h_rh,
                        'm_rh' => (int) $rh->m_rh,
                        'total_hours' => (float) $rh->total_hours,
                        'status' => $rh->status,
                    ];
                }
            } catch (Throwable $rhErr) {
                // running_hours table optional if not yet created
            }

            // 5. OEE & CT Product per machine (query only existing oee_d<n> tables)
            try {
                $existingTablesRaw = $conn->select("SHOW TABLES LIKE 'oee_d%'");
                $existingTables = [];
                foreach ($existingTablesRaw as $tObj) {
                    $vals = array_values((array) $tObj);
                    if (!empty($vals[0])) {
                        $existingTables[strtolower($vals[0])] = true;
                    }
                }

                for ($i = 1; $i <= self::TOTAL_MACHINES; $i++) {
                    $tableName = 'oee_d' . $i;
                    if (!isset($existingTables[$tableName])) {
                        continue;
                    }

                    $code = 'D' . $i;
                    $oeeCol = 'oee_d' . $i;
                    $prodCol = 'ct_productd' . $i;

                    $todayAgg = $conn->table($tableName)
                        ->selectRaw("COUNT(*) as hours_cnt, COALESCE(SUM(`{$oeeCol}`), 0) as sum_oee, COALESCE(SUM(`{$prodCol}`), 0) as sum_prod")
                        ->whereBetween('machine_ts', [$todayStart, $todayEnd])
                        ->first();

                    if ($todayAgg && (int) $todayAgg->hours_cnt > 0) {
                        $hoursCnt = (int) $todayAgg->hours_cnt;
                        $sumOee = (int) $todayAgg->sum_oee;
                        $oeePct = round(min(100, ($sumOee / ($hoursCnt * 60)) * 100), 1);

                        $machines[$code]['oee'] = [
                            'has_data' => true,
                            'oee_pct' => $oeePct,
                            'oee_minutes' => $sumOee,
                            'ct_product' => (int) $todayAgg->sum_prod,
                            'scope' => 'today',
                            'last_jam' => null,
                        ];
                    } else {
                        $latestRow = $conn->table($tableName)
                            ->orderByDesc('machine_ts')
                            ->first([$oeeCol, $prodCol, 'jam']);

                        if ($latestRow) {
                            $lastOeeMin = (int) ($latestRow->{$oeeCol} ?? 0);
                            $machines[$code]['oee'] = [
                                'has_data' => true,
                                'oee_pct' => round(min(100, ($lastOeeMin / 60) * 100), 1),
                                'oee_minutes' => $lastOeeMin,
                                'ct_product' => (int) ($latestRow->{$prodCol} ?? 0),
                                'scope' => 'last',
                                'last_jam' => $latestRow->jam ?? null,
                            ];
                        }
                    }
                }
            } catch (Throwable $oeeErr) {
                // ignore if OEE tables cannot be inspected
            }
        } catch (Throwable $e) {
            $dbWarning = $e->getMessage();
        }

        // Compute global summary KPIs
        $activeDowntimeCount = 0;
        $activeMinorCount = 0;
        $connectedCount = 0;
        $totalEventsToday = 0;
        $totalSecondsToday = 0;

        foreach ($machines as $code => &$m) {
            $m['is_connected'] = (
                (!empty($m['oee']['has_data'])) ||
                $m['running_hours'] !== null ||
                $m['active_event'] !== null ||
                $m['last_event'] !== null
            );
            if ($m['is_connected']) {
                $connectedCount++;
            }

            if ($m['is_downtime']) {
                $activeDowntimeCount++;
                $totalSecondsToday += ($m['active_event']['elapsed_seconds'] ?? 0);
            } elseif ($m['is_minor']) {
                $activeMinorCount++;
                $totalSecondsToday += ($m['active_event']['elapsed_seconds'] ?? 0);
            }
            $totalEventsToday += $m['today_count'];
            $totalSecondsToday += $m['today_actual_seconds'];
        }
        unset($m);

        return response()->json([
            'server_time' => $nowWib->format('Y-m-d H:i:s'),
            'server_time_wib' => $nowWib->format('H:i:s') . ' WIB',
            'summary' => [
                'total_machines' => self::TOTAL_MACHINES,
                'connected_machines' => $connectedCount,
                'offline_now' => self::TOTAL_MACHINES - $connectedCount,
                'downtime_now' => $activeDowntimeCount,
                'minor_now' => $activeMinorCount,
                'normal_now' => max(0, $connectedCount - $activeDowntimeCount - $activeMinorCount),
                'events_today' => $totalEventsToday,
                'total_minutes_today' => round($totalSecondsToday / 60, 1),
            ],
            'machines' => array_values($machines),
            'db_warning' => $dbWarning,
        ]);
    }

    /**
     * Realtime JSON history for a specific machine (clicked from card).
     */
    public function machineHistory(Request $request, string $machine)
    {
        $code = strtoupper(trim($machine));
        if (!preg_match('/^D([1-9]|1[0-9]|20)$/', $code)) {
            return response()->json(['error' => 'Invalid machine code'], 422);
        }

        $range = $request->query('range', 'today');
        $nowWib = Carbon::now('Asia/Jakarta');

        try {
            $conn = DB::connection('oee_retail');

            $query = $conn->table('downtime_hmi')
                ->where('machine_id', $code)
                ->orderByDesc('start_time')
                ->orderByDesc('id');

            if ($range === 'today') {
                $query->where('start_time', '>=', $nowWib->copy()->startOfDay()->format('Y-m-d H:i:s'));
            } elseif ($range === '7d') {
                $query->where('start_time', '>=', $nowWib->copy()->subDays(7)->startOfDay()->format('Y-m-d H:i:s'));
            } elseif ($range === '30d') {
                $query->where('start_time', '>=', $nowWib->copy()->subDays(30)->startOfDay()->format('Y-m-d H:i:s'));
            }

            $rows = $query->limit(100)->get();

            $history = [];
            $ongoing = null;
            $totalActualSeconds = 0;
            $totalPlcMinutes = 0;

            foreach ($rows as $row) {
                $isOngoing = ($row->status === 'ONGOING');
                $actualSec = (int) $row->actual_duration_seconds;

                if ($isOngoing) {
                    $startCarbon = Carbon::parse($row->start_time, 'Asia/Jakarta');
                    $actualSec = max(0, (int) $startCarbon->diffInSeconds($nowWib, false));
                }

                $rowCat = $row->category ?? null;
                $category = ($actualSec >= 120 || $rowCat === 'DOWNTIME' || (!empty($row->reason) && $row->reason !== 'MINOR STOP'))
                    ? 'DOWNTIME'
                    : 'MINOR';

                $item = [
                    'id' => (int) $row->id,
                    'machine_id' => $code,
                    'category' => $category,
                    'reason' => $row->reason ?: ($category === 'MINOR' ? 'MINOR STOP' : 'Menunggu Pilihan Operator'),
                    'off_engine' => (bool) $row->off_engine,
                    'start_time' => $row->start_time,
                    'end_time' => $row->end_time,
                    'plc_duration_minutes' => (int) $row->plc_duration_minutes,
                    'actual_duration_seconds' => $actualSec,
                    'status' => $row->status,
                ];

                if ($isOngoing && $ongoing === null) {
                    $ongoing = $item;
                }

                $totalActualSeconds += $actualSec;
                $totalPlcMinutes += (int) $row->plc_duration_minutes;
                $history[] = $item;
            }

            // Recent Running Hours snapshots
            $runningHours = [];
            try {
                $runningHours = $conn->table('running_hours')
                    ->where('machine_id', $code)
                    ->orderByDesc('log_date')
                    ->limit(7)
                    ->get(['log_date', 'h_rh', 'm_rh', 'total_hours', 'status', 'machine_ts'])
                    ->toArray();
            } catch (Throwable $rhErr) {
                // ignore if table not yet created
            }

            // Latest OEE & CT Product summary for this machine
            $oeeSummary = ['has_data' => false, 'oee_pct' => null, 'oee_minutes' => 0, 'ct_product' => 0, 'scope' => 'none'];
            try {
                $lower = strtolower($code);
                $tableName = 'oee_' . $lower;
                $oeeCol = 'oee_' . $lower;
                $prodCol = 'ct_product' . $lower;

                $todayStart = $nowWib->copy()->startOfDay()->format('Y-m-d H:i:s');
                $todayEnd = $nowWib->copy()->endOfDay()->format('Y-m-d H:i:s');

                $todayAgg = $conn->table($tableName)
                    ->selectRaw("COUNT(*) as hours_cnt, COALESCE(SUM(`{$oeeCol}`), 0) as sum_oee, COALESCE(SUM(`{$prodCol}`), 0) as sum_prod")
                    ->whereBetween('machine_ts', [$todayStart, $todayEnd])
                    ->first();

                if ($todayAgg && (int) $todayAgg->hours_cnt > 0) {
                    $oeeSummary = [
                        'has_data' => true,
                        'oee_pct' => round(min(100, ((int) $todayAgg->sum_oee / ((int) $todayAgg->hours_cnt * 60)) * 100), 1),
                        'oee_minutes' => (int) $todayAgg->sum_oee,
                        'ct_product' => (int) $todayAgg->sum_prod,
                        'scope' => 'today',
                    ];
                } else {
                    $latestRow = $conn->table($tableName)->orderByDesc('machine_ts')->first([$oeeCol, $prodCol]);
                    if ($latestRow) {
                        $lastMin = (int) ($latestRow->{$oeeCol} ?? 0);
                        $oeeSummary = [
                            'has_data' => true,
                            'oee_pct' => round(min(100, ($lastMin / 60) * 100), 1),
                            'oee_minutes' => $lastMin,
                            'ct_product' => (int) ($latestRow->{$prodCol} ?? 0),
                            'scope' => 'last',
                        ];
                    }
                }
            } catch (Throwable $oeeErr) {
                // table may not exist for this machine yet
            }

            return response()->json([
                'machine_id' => $code,
                'range' => $range,
                'server_time' => $nowWib->format('Y-m-d H:i:s'),
                'ongoing' => $ongoing,
                'summary' => [
                    'count' => count($history),
                    'total_actual_seconds' => $totalActualSeconds,
                    'total_plc_minutes' => $totalPlcMinutes,
                ],
                'oee' => $oeeSummary,
                'history' => $history,
                'running_hours' => $runningHours,
            ]);
        } catch (Throwable $e) {
            return response()->json([
                'machine_id' => $code,
                'range' => $range,
                'server_time' => $nowWib->format('Y-m-d H:i:s'),
                'ongoing' => null,
                'summary' => ['count' => 0, 'total_actual_seconds' => 0, 'total_plc_minutes' => 0],
                'history' => [],
                'running_hours' => [],
                'error' => $e->getMessage(),
            ], 200);
        }
    }
}
