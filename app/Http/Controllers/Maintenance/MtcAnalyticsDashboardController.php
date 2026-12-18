<?php

namespace App\Http\Controllers\Maintenance;

use App\Http\Controllers\Controller;
use App\Models\Maintenance\MtcMainModel;
use App\Models\Maintenance\MtcMasterMaterialModel;
use App\Models\Maintenance\MtcMasterMesinModel;
use App\Models\Maintenance\MtcPenggantianMaterialModel;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MtcAnalyticsDashboardController extends Controller
{
    private const STANDARD_AREAS = [
        'Motor Pompa',
        'MHE',
        'Utility',
        'AC',
        'Electrical',
        'Sipil',
        'Battery',
    ];

    /**
     * Render Dashboard 1: Breakdown Performance Dashboard
     */
    public function breakdownPerformanceIndex()
    {
        $areas = self::STANDARD_AREAS;
        $defaultStart = Carbon::today()->startOfMonth()->format('Y-m-d');
        $defaultEnd = Carbon::today()->format('Y-m-d');

        return view('dashboard.maintenance.breakdown_performance', compact('areas', 'defaultStart', 'defaultEnd'));
    }

    /**
     * Render Dashboard 2: Maintenance Result Dashboard
     */
    public function maintenanceResultIndex()
    {
        $areas = MtcMasterMesinModel::whereNotNull('dept')
            ->where('dept', '!=', '')
            ->distinct()
            ->orderBy('dept')
            ->pluck('dept')
            ->toArray();

        $jenisList = self::STANDARD_AREAS;
        $defaultStart = Carbon::today()->startOfMonth()->format('Y-m-d');
        $defaultEnd = Carbon::today()->format('Y-m-d');

        return view('dashboard.maintenance.maintenance_result', compact('areas', 'jenisList', 'defaultStart', 'defaultEnd'));
    }

    /**
     * API: Dashboard 1 — Breakdown Performance Dashboard Data
     */
    public function getBreakdownPerformanceData(Request $request)
    {
        $startDate = $request->filled('start_date')
            ? Carbon::parse($request->start_date)->startOfDay()
            : Carbon::today()->startOfMonth()->startOfDay();

        $endDate = $request->filled('end_date')
            ? Carbon::parse($request->end_date)->endOfDay()
            : Carbon::today()->endOfDay();

        if ($endDate->lt($startDate)) {
            [$startDate, $endDate] = [$endDate->copy()->startOfDay(), $startDate->copy()->endOfDay()];
        }

        $areaFilter = trim((string) $request->get('area', ''));
        $areaLabel = $areaFilter !== '' ? $areaFilter : 'Semua Area';

        // Previous period of identical length for delta % comparison
        $periodDays = max(1, (int) $startDate->diffInDays($endDate) + 1);
        $prevEnd = $startDate->copy()->subDay()->endOfDay();
        $prevStart = $prevEnd->copy()->subDays($periodDays - 1)->startOfDay();

        // Trend range: 7 months ending at endDate's month
        $trendEnd = $endDate->copy()->endOfMonth()->endOfDay();
        $trendStart = $endDate->copy()->startOfMonth()->subMonths(6)->startOfDay();

        // Determine widest fetch window to minimize queries
        $fetchStart = $prevStart->lt($trendStart) ? $prevStart : $trendStart;
        $fetchEnd = $endDate->gt($trendEnd) ? $endDate : $trendEnd;

        $allKorektif = $this->queryMainWithRelations($fetchStart, $fetchEnd, true);

        // Preload master material prices
        $masterPriceMap = MtcMasterMaterialModel::pluck('harga', 'mid')->toArray();

        // Filter helper by Area
        $filterByArea = function ($collection) use ($areaFilter) {
            if ($areaFilter === '') {
                return $collection;
            }
            return $collection->filter(function ($rec) use ($areaFilter) {
                return strcasecmp($this->normalizeArea($rec->jenis_mtc ?? ''), $areaFilter) === 0;
            });
        };

        $areaKorektif = $filterByArea($allKorektif);

        // Partition into current period & previous period
        $currStartStr = $startDate->format('Y-m-d');
        $currEndStr = $endDate->format('Y-m-d');
        $prevStartStr = $prevStart->format('Y-m-d');
        $prevEndStr = $prevEnd->format('Y-m-d');

        $currentRecords = $areaKorektif->filter(function ($rec) use ($currStartStr, $currEndStr) {
            $t = $this->formatDateYmd($rec->tanggal);
            return $t >= $currStartStr && $t <= $currEndStr;
        });

        $prevRecords = $areaKorektif->filter(function ($rec) use ($prevStartStr, $prevEndStr) {
            $t = $this->formatDateYmd($rec->tanggal);
            return $t >= $prevStartStr && $t <= $prevEndStr;
        });

        // ─── 1. KPI AGGREGATIONS ─────────────────────────────────────────
        $currStats = $this->aggregateBreakdownStats($currentRecords, $masterPriceMap, $periodDays);
        $prevStats = $this->aggregateBreakdownStats($prevRecords, $masterPriceMap, $periodDays);

        $calcDelta = function (float $curr, float $prev): ?float {
            if ($prev <= 0) {
                return $curr > 0 ? 100.0 : 0.0;
            }
            return round((($curr - $prev) / $prev) * 100, 1);
        };

        // ─── 2. TREND 7 BULAN ────────────────────────────────────────────
        $trendCategories = [];
        $trendFreq = [];
        $trendDowntime = [];
        $trendCostJt = [];

        for ($i = 6; $i >= 0; $i--) {
            $mStart = $endDate->copy()->startOfMonth()->subMonths($i)->startOfDay();
            $mEnd = $mStart->copy()->endOfMonth()->endOfDay();
            $mStartStr = $mStart->format('Y-m-d');
            $mEndStr = $mEnd->format('Y-m-d');

            $mRecs = $areaKorektif->filter(function ($rec) use ($mStartStr, $mEndStr) {
                $t = $this->formatDateYmd($rec->tanggal);
                return $t >= $mStartStr && $t <= $mEndStr;
            });

            $mStats = $this->aggregateBreakdownStats($mRecs, $masterPriceMap, $mStart->daysInMonth);

            $trendCategories[] = $mStart->translatedFormat('M');
            $trendFreq[] = $mStats['count'];
            $trendDowntime[] = $mStats['downtime_lost'];
            $trendCostJt[] = round($mStats['total_cost'] / 1000000, 2);
        }

        // ─── 3. PARETO BY PART & TOP 5 PART FREQUENCY ────────────────────
        $partFreqMap = []; // key => ['mid' => ..., 'desc' => ..., 'count' => int]
        $unitStats = [];
        $detailRows = [];

        foreach ($currentRecords as $rec) {
            $mInfo = $this->resolveMachineInfo($rec);
            $unitName = $mInfo['nama_mesin'];
            $unitKey = $mInfo['key'];
            $repairHours = $this->computeRecordRepairHours($rec);
            $downtimeLost = !empty($mInfo['has_backup']) ? 0.0 : $repairHours;

            $recCost = 0.0;
            $midsUsed = [];
            $descsUsed = [];
            if ($rec->penggantianMaterial && $rec->penggantianMaterial->count() > 0) {
                foreach ($rec->penggantianMaterial as $mat) {
                    if (floatval($mat->qty) <= 0) continue;
                    $itemCost = $this->computeMaterialCost($mat, $masterPriceMap);
                    $recCost += $itemCost;
                    $pMid  = trim((string) ($mat->mid ?: '-'));
                    $pDesc = trim((string) ($mat->deskripsi ?: ($mat->mid ?: 'Sparepart')));
                    if ($pDesc !== '') {
                        if ($pMid !== '' && $pMid !== '-') {
                            $midsUsed[] = $pMid;
                        }
                        $descsUsed[] = $pDesc;
                        $pKey = strtolower($pMid . '|' . $pDesc);
                        if (!isset($partFreqMap[$pKey])) {
                            $partFreqMap[$pKey] = ['mid' => $pMid, 'desc' => $pDesc, 'count' => 0];
                        }
                        $partFreqMap[$pKey]['count']++;
                    }
                }
            }

            // Fallback part/issue name if no replacement material recorded
            if (empty($descsUsed)) {
                $issue = $this->extractPrimaryIssue($rec);
                if ($issue !== '') {
                    $descsUsed[] = $issue;
                    $pKey = strtolower('-|' . $issue);
                    if (!isset($partFreqMap[$pKey])) {
                        $partFreqMap[$pKey] = ['mid' => '-', 'desc' => $issue, 'count' => 0];
                    }
                    $partFreqMap[$pKey]['count']++;
                }
            }

            if (!isset($unitStats[$unitKey])) {
                $unitStats[$unitKey] = [
                    'unit'     => $unitName,
                    'code'     => $mInfo['kode_mesin'],
                    'count'    => 0,
                    'downtime' => 0.0,
                    'cost'     => 0.0,
                ];
            }
            $unitStats[$unitKey]['count']++;
            $unitStats[$unitKey]['downtime'] += $downtimeLost;
            $unitStats[$unitKey]['cost'] += $recCost;

            $detailRows[] = [
                'id'          => $rec->id,
                'tanggal'     => $rec->tanggal ? Carbon::parse($rec->tanggal)->format('d/m/Y') : '-',
                'tanggal_iso' => $rec->tanggal ? Carbon::parse($rec->tanggal)->format('Y-m-d') : '',
                'unit'        => $unitName,
                'kode_mesin'  => $mInfo['kode_mesin'],
                'mid'         => !empty($midsUsed) ? implode(', ', array_slice(array_unique($midsUsed), 0, 2)) : '-',
                'desc'        => !empty($descsUsed) ? implode(', ', array_slice(array_unique($descsUsed), 0, 2)) : '-',
                'part'        => !empty($descsUsed) ? implode(', ', array_slice(array_unique($descsUsed), 0, 2)) : '-',
                'kategori'    => $this->normalizeArea($rec->jenis_mtc ?? ''),
                'mttr'        => round($repairHours, 2),
                'downtime'    => round($downtimeLost, 1),
                'has_backup'  => !empty($mInfo['has_backup']),
                'cost'        => round($recCost, 0),
                'cost_fmt'    => $this->formatRupiah($recCost),
            ];
        }

        $partList = array_values($partFreqMap);
        usort($partList, fn($a, $b) => $b['count'] <=> $a['count']);
        $totalPartEvents = max(1, array_sum(array_column($partList, 'count')));

        // Top 5 table (with MID & Desc)
        $top5Parts = [];
        $rank = 1;
        foreach (array_slice($partList, 0, 5) as $pItem) {
            $top5Parts[] = [
                'no'        => $rank++,
                'mid'       => $pItem['mid'],
                'desc'      => $pItem['desc'],
                'part'      => $pItem['desc'],
                'frekuensi' => $pItem['count'],
                'pct'       => round(($pItem['count'] / $totalPartEvents) * 100, 1),
            ];
        }

        // Pareto chart: total n korektif / total all n korektif = %, lalu kumulatif naik seperti tangga
        $paretoCategories = [];
        $paretoFreq = [];
        $paretoPct = [];
        $paretoCumPct = [];
        $top4Parts = array_slice($partList, 0, 4);
        $othersCount = array_sum(array_column(array_slice($partList, 4), 'count'));
        $paretoItems = array_map(fn($x) => ['label' => $x['desc'], 'count' => $x['count']], $top4Parts);
        if ($othersCount > 0) {
            $paretoItems[] = ['label' => 'Others', 'count' => $othersCount];
        }
        $runningSum = 0;
        foreach ($paretoItems as $item) {
            $cnt = $item['count'];
            $runningSum += $cnt;
            $paretoCategories[] = mb_strimwidth($item['label'], 0, 20, '…');
            $paretoFreq[] = $cnt;
            $paretoPct[] = round(($cnt / $totalPartEvents) * 100, 1);
            $paretoCumPct[] = round(($runningSum / $totalPartEvents) * 100, 1);
        }

        // ─── 4. DONUTS BY UNIT (Top 3 + Others) ──────────────────────────
        $donutBreakdown = $this->buildTop3UnitDonut($unitStats, 'count', $currStats['count'], 'int');
        $donutDowntime = $this->buildTop3UnitDonut($unitStats, 'downtime', $currStats['downtime_lost'], 'hours');
        $donutCost = $this->buildTop3UnitDonut($unitStats, 'cost', $currStats['total_cost'], 'currency');

        // ─── 5. DETAIL BREAKDOWN TABLE (Sort by Cost desc, then Downtime) ─
        usort($detailRows, function ($a, $b) {
            if ($b['cost'] !== $a['cost']) {
                return $b['cost'] <=> $a['cost'];
            }
            return $b['downtime'] <=> $a['downtime'];
        });

        return response()->json([
            'status'      => true,
            'area_label'  => $areaLabel,
            'last_update' => Carbon::now()->translatedFormat('d M Y H:i'),
            'period'      => [
                'start' => $startDate->format('d/m/Y'),
                'end'   => $endDate->format('d/m/Y'),
            ],
            'kpi' => [
                'total_breakdown' => [
                    'value' => $currStats['count'],
                    'delta' => $calcDelta($currStats['count'], $prevStats['count']),
                ],
                'total_downtime' => [
                    'value'        => $currStats['downtime_lost'],
                    'backup_hours' => $currStats['backup_hours'],
                    'delta'        => $calcDelta($currStats['downtime_lost'], $prevStats['downtime_lost']),
                ],
                'total_cost' => [
                    'value'     => $currStats['total_cost'],
                    'formatted' => $this->formatRupiah($currStats['total_cost']),
                    'delta'     => $calcDelta($currStats['total_cost'], $prevStats['total_cost']),
                ],
                'mttr_mtbf' => [
                    'mttr' => $currStats['mttr'],
                    'mtbf' => $currStats['mtbf'],
                ],
            ],
            'trend' => [
                'labels'     => $trendCategories,
                'categories' => $trendCategories,
                'frequency'  => $trendFreq,
                'downtime'   => $trendDowntime,
                'cost_jt'    => $trendCostJt,
            ],
            'pareto' => [
                'labels'         => $paretoCategories,
                'categories'     => $paretoCategories,
                'frequencies'    => $paretoFreq,
                'frequency'      => $paretoFreq,
                'percentages'    => $paretoPct,
                'cumulative_pct' => $paretoCumPct,
                'cumulative'     => $paretoCumPct,
                'total_n'        => array_sum($paretoFreq),
            ],
            'donuts' => [
                'breakdown_by_unit' => $donutBreakdown,
                'downtime_by_unit'  => $donutDowntime,
                'cost_by_unit'      => $donutCost,
            ],
            'tables' => [
                'top_parts'        => $top5Parts,
                'detail_breakdown' => array_slice($detailRows, 0, 25),
            ],
        ]);
    }

    /**
     * API: Dashboard 2 — Maintenance Result Dashboard Data
     */
    public function getMaintenanceResultData(Request $request)
    {
        $startDate = $request->filled('start_date')
            ? Carbon::parse($request->start_date)->startOfDay()
            : Carbon::today()->startOfMonth()->startOfDay();

        $endDate = $request->filled('end_date')
            ? Carbon::parse($request->end_date)->endOfDay()
            : Carbon::today()->endOfDay();

        if ($endDate->lt($startDate)) {
            [$startDate, $endDate] = [$endDate->copy()->startOfDay(), $startDate->copy()->endOfDay()];
        }

        $areaDept = trim((string) $request->get('area', ''));   // dept filter (ENG, PRD, WRH, etc.)
        $jenisFilter = trim((string) $request->get('jenis', '')); // jenis_mtc filter
        $trendMode = strtolower((string) $request->get('trend_mode', 'monthly')); // monthly | quarterly | yearly

        $masterPriceMap = MtcMasterMaterialModel::pluck('harga', 'mid')->toArray();

        // ─── 1. TOTAL UNIT TERDAFTAR ─────────────────────────────────────
        $allMesinQuery = MtcMasterMesinModel::where('aktif', true);
        if ($areaDept !== '') {
            $allMesinQuery->whereRaw('UPPER(TRIM(dept)) = ?', [strtoupper($areaDept)]);
        }
        $allMesin = $allMesinQuery->get();
        if ($jenisFilter !== '') {
            $allMesin = $allMesin->filter(fn($m) => strcasecmp($this->normalizeArea($m->jenis_mtc ?? ''), $jenisFilter) === 0);
        }
        $totalUnits = $allMesin->count();
        $validMesinIds = $allMesin->pluck('id')->toArray();

        // ─── 2. MAINTENANCE RECORDS IN PERIOD ────────────────────────────
        $periodMains = $this->queryMainWithRelations($startDate, $endDate, false);
        $filteredMains = $this->filterMainsByDeptAndJenis($periodMains, $areaDept, $jenisFilter);

        // ─── 3. SCHEDULE MAINTENANCE & COMPLIANCE ────────────────────────
        $agendaQuery = DB::table('mtc_agenda')
            ->join('mtc_master_mesin', 'mtc_master_mesin.id', '=', 'mtc_agenda.mesin_id')
            ->where('mtc_master_mesin.aktif', true)
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('mtc_agenda.tanggal', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                    ->orWhere(function ($sub) use ($startDate, $endDate) {
                        $sub->whereNull('mtc_agenda.tanggal')
                            ->whereRaw('(mtc_agenda.tahun * 100 + mtc_agenda.bulan) BETWEEN ? AND ?', [
                                $startDate->year * 100 + $startDate->month,
                                $endDate->year * 100 + $endDate->month,
                            ]);
                    });
            });

        if ($areaDept !== '') {
            $agendaQuery->whereRaw('UPPER(TRIM(mtc_master_mesin.dept)) = ?', [strtoupper($areaDept)]);
        }
        $agendaRows = $agendaQuery->select('mtc_agenda.*', 'mtc_master_mesin.jenis_mtc')->get();
        if ($jenisFilter !== '') {
            $agendaRows = $agendaRows->filter(fn($a) => strcasecmp($this->normalizeArea($a->jenis_mtc ?? ''), $jenisFilter) === 0);
        }

        $plannedAgendas = $agendaRows->count();
        $completedAgendas = 0;
        $onTimeAgendas = 0;

        // Match planned agendas against completed non-korektif maintenance
        $pmMains = $filteredMains->filter(function ($m) {
            $p = strtolower(trim((string) ($m->paket ?? '')));
            return strpos($p, 'korektif') === false && $p !== 'off';
        });

        $pmByMesinId = [];
        foreach ($pmMains as $pm) {
            $mi = $this->resolveMachineInfo($pm);
            if (!empty($mi['mesin_id'])) {
                $pmByMesinId[$mi['mesin_id']][] = $this->formatDateYmd($pm->tanggal);
            }
        }

        foreach ($agendaRows as $ag) {
            if (!empty($pmByMesinId[$ag->mesin_id])) {
                $completedAgendas++;
                $onTime = false;
                foreach ($pmByMesinId[$ag->mesin_id] as $doneDate) {
                    if ($ag->tanggal) {
                        if ($doneDate <= $ag->tanggal) {
                            $onTime = true;
                            break;
                        }
                    } else {
                        $onTime = true;
                        break;
                    }
                }
                if ($onTime) {
                    $onTimeAgendas++;
                }
            }
        }

        $schedulePct = $plannedAgendas > 0 ? round(($completedAgendas / $plannedAgendas) * 100, 1) : ($pmMains->count() > 0 ? 100.0 : 0.0);
        $compliancePct = $plannedAgendas > 0 ? round(($onTimeAgendas / $plannedAgendas) * 100, 1) : $schedulePct;

        // ─── 4. FINDINGS, COST, AVAILABILITY, TOP UNITS, RECENT ACTIVITIES
        $totalFindings = 0;
        $findingStatus = ['closed' => 0, 'open' => 0];
        $findingFreqMap = [];
        $findingPartMap = []; // key => ['mid' => ..., 'desc' => ..., 'count' => int]
        $totalCost = 0.0;
        $costByDeptMap = [];
        $unitPartReplaceMap = [];
        $totalPartReplacements = 0;
        $downtimeLostHours = 0.0;
        $recentActivities = [];

        foreach ($filteredMains as $rec) {
            $mInfo = $this->resolveMachineInfo($rec);
            $deptName = strtoupper(trim((string) ($mInfo['dept'] ?: ($rec->departemen ?: 'LAINNYA'))));
            if ($deptName === 'ENGINEERING') $deptName = 'ENG';
            if ($deptName === 'PRODUKSI') $deptName = 'PRD';
            if ($deptName === 'WAREHOUSE') $deptName = 'WRH';

            $isKorektif = !empty($rec->paket) && stripos(trim($rec->paket), 'korektif') !== false;
            if ($isKorektif && empty($mInfo['has_backup'])) {
                $downtimeLostHours += $this->computeRecordRepairHours($rec);
            }

            // Extract findings from dynamic NG checklists or keterangan/korektif
            $recFindings = $this->extractAllFindings($rec);
            if (!empty($recFindings)) {
                $findingCnt = count($recFindings);
                $totalFindings += $findingCnt;

                $st = strtolower((string) ($rec->status ?? 'pending'));
                if ($st === 'approved') {
                    $findingStatus['closed'] += $findingCnt;
                } else {
                    $findingStatus['open'] += $findingCnt;
                }

                foreach ($recFindings as $fText) {
                    $findingFreqMap[$fText] = ($findingFreqMap[$fText] ?? 0) + 1;
                }
            }

            // Replacement material cost, frequency & per-unit detail
            $recCost = 0.0;
            $recPartCount = 0;
            $recPartsDetail = [];
            $recDateFmt = $rec->tanggal ? Carbon::parse($rec->tanggal)->format('d/m/Y') : '-';
            if ($rec->penggantianMaterial && $rec->penggantianMaterial->count() > 0) {
                foreach ($rec->penggantianMaterial as $mat) {
                    if (floatval($mat->qty) <= 0) continue;
                    $c = $this->computeMaterialCost($mat, $masterPriceMap);
                    $recCost += $c;
                    $recPartCount++;

                    $pMid  = trim((string) ($mat->mid ?: '-'));
                    $pDesc = trim((string) ($mat->deskripsi ?: ($mat->mid ?: 'Sparepart')));
                    $pKey  = strtolower($pMid . '|' . $pDesc);
                    if (!isset($findingPartMap[$pKey])) {
                        $findingPartMap[$pKey] = ['mid' => $pMid, 'desc' => $pDesc, 'count' => 0];
                    }
                    $findingPartMap[$pKey]['count']++;

                    $recPartsDetail[] = [
                        'tanggal'  => $recDateFmt,
                        'mid'      => $pMid,
                        'desc'     => $pDesc,
                        'qty'      => floatval($mat->qty),
                        'uom'      => $mat->uom ?: ($mat->masterMaterial?->uom ?: 'pcs'),
                        'cost'     => round($c, 0),
                        'cost_fmt' => $this->formatRupiah($c),
                    ];
                }
            }

            if ($recCost > 0) {
                $totalCost += $recCost;
                $costByDeptMap[$deptName] = ($costByDeptMap[$deptName] ?? 0.0) + $recCost;
            }

            if ($recPartCount > 0) {
                $totalPartReplacements += $recPartCount;
                $uKey = $mInfo['key'];
                if (!isset($unitPartReplaceMap[$uKey])) {
                    $unitPartReplaceMap[$uKey] = [
                        'unit'  => $mInfo['nama_mesin'],
                        'code'  => $mInfo['kode_mesin'],
                        'total' => 0,
                        'parts' => [],
                    ];
                }
                $unitPartReplaceMap[$uKey]['total'] += $recPartCount;
                foreach ($recPartsDetail as $pd) {
                    $unitPartReplaceMap[$uKey]['parts'][] = $pd;
                }
            }

            // Recent Activities row
            $recentActivities[] = [
                'id'           => $rec->id,
                'date'         => $recDateFmt,
                'sort_date'    => $this->formatDateYmd($rec->tanggal),
                'unit'         => $mInfo['nama_mesin'],
                'findings'     => !empty($recFindings) ? implode(', ', array_slice($recFindings, 0, 2)) : ($rec->paket ?: 'Inspeksi Rutin'),
                'action_taken' => trim((string) ($rec->korektif ?: ($rec->rekomendasi ?: 'Pengecekan & Pemeliharaan'))),
                'cost'         => round($recCost, 0),
                'cost_fmt'     => number_format($recCost, 0, ',', '.'),
            ];
        }

        // Availability %
        $periodDays = max(1, (int) $startDate->diffInDays($endDate) + 1);
        $operatingHours = max(24.0, ($periodDays / 30.0) * 624.0) * max(1, $totalUnits);
        $availabilityPct = round(max(0.0, min(100.0, (($operatingHours - $downtimeLostHours) / $operatingHours) * 100)), 1);

        // Top 5 Findings table (by Checklist)
        arsort($findingFreqMap);
        $topFindings = [];
        $rank = 1;
        $denomFindings = max(1, array_sum($findingFreqMap));
        foreach (array_slice($findingFreqMap, 0, 5, true) as $fLabel => $cnt) {
            $topFindings[] = [
                'no'        => $rank++,
                'temuan'    => mb_strimwidth($fLabel, 0, 40, '…'),
                'frekuensi' => $cnt,
                'pct'       => round(($cnt / $denomFindings) * 100, 1),
            ];
        }

        // Top 5 Findings table (by Part: MID, Desc, Freq, %)
        $findingPartsList = array_values($findingPartMap);
        usort($findingPartsList, fn($a, $b) => $b['count'] <=> $a['count']);
        $topFindingParts = [];
        $rank = 1;
        $denomFindingParts = max(1, array_sum(array_column($findingPartsList, 'count')));
        foreach (array_slice($findingPartsList, 0, 5) as $fp) {
            $topFindingParts[] = [
                'no'        => $rank++,
                'mid'       => $fp['mid'],
                'desc'      => $fp['desc'],
                'frekuensi' => $fp['count'],
                'pct'       => round(($fp['count'] / $denomFindingParts) * 100, 1),
            ];
        }

        // Cost by Dept chart
        arsort($costByDeptMap);
        $deptLabels = [];
        $deptCostsJt = [];
        foreach (array_slice($costByDeptMap, 0, 6, true) as $dName => $val) {
            $deptLabels[] = $dName;
            $deptCostsJt[] = round($val / 1000000, 2);
        }

        // Top 5 Units by Part Replacement Frequency (with replaced parts detail for modal)
        usort($unitPartReplaceMap, fn($a, $b) => $b['total'] <=> $a['total']);
        $topUnitsParts = [];
        $rank = 1;
        $denomParts = max(1, $totalPartReplacements);
        foreach (array_slice($unitPartReplaceMap, 0, 5) as $uRow) {
            $topUnitsParts[] = [
                'no'    => $rank++,
                'unit'  => $uRow['unit'],
                'code'  => $uRow['code'],
                'total' => $uRow['total'],
                'pct'   => round(($uRow['total'] / $denomParts) * 100, 1),
                'parts' => $uRow['parts'],
            ];
        }

        // Sort recent activities newest first
        usort($recentActivities, function ($a, $b) {
            if ($b['sort_date'] !== $a['sort_date']) {
                return strcmp($b['sort_date'], $a['sort_date']);
            }
            return $b['id'] <=> $a['id'];
        });

        // ─── 5. MAINTENANCE TREND (Monthly / Quarterly / Yearly) ─────────
        $trendData = $this->buildMaintenanceResultTrend($endDate, $trendMode, $areaDept, $jenisFilter, $masterPriceMap);

        // ─── 6. PART LIFETIME HISTORY (Per Unit + Part) ──────────────────
        $partLifetime = $this->buildPartLifetimeHistory($areaDept, $jenisFilter);

        return response()->json([
            'status'      => true,
            'last_update' => Carbon::now()->translatedFormat('d M Y H:i'),
            'kpi'         => [
                'total_unit'          => $totalUnits,
                'schedule_pct'        => $schedulePct,
                'planned_count'       => $plannedAgendas,
                'completed_count'     => $completedAgendas,
                'total_temuan'        => $totalFindings,
                'total_cost'          => $totalCost,
                'total_cost_short'    => $this->formatRupiahShort($totalCost),
                'availability_pct'    => $availabilityPct,
                'compliance_pct'      => $compliancePct,
            ],
            'trend' => $trendData,
            'finding_status' => [
                'total'  => $totalFindings,
                'closed' => $findingStatus['closed'],
                'open'   => $findingStatus['open'],
            ],
            'cost_by_dept' => [
                'labels'     => $deptLabels,
                'categories' => $deptLabels,
                'values_jt'  => $deptCostsJt,
            ],
            'tables' => [
                'top_findings'      => $topFindings,
                'top_finding_parts' => $topFindingParts,
                'top_unit_parts'    => $topUnitsParts,
                'recent_activities' => array_slice($recentActivities, 0, 20),
                'part_lifetime'     => $partLifetime,
            ],
        ]);
    }

    /**
     * Build Monthly (7 months) / Quarterly (4 quarters) / Yearly (3 years) trend for Maintenance Result Dashboard.
     */
    private function buildMaintenanceResultTrend(Carbon $endDate, string $mode, string $areaDept, string $jenisFilter, array $masterPriceMap): array
    {
        $buckets = [];
        if ($mode === 'yearly') {
            for ($i = 2; $i >= 0; $i--) {
                $y = $endDate->year - $i;
                $buckets[] = [
                    'label' => (string) $y,
                    'start' => Carbon::createFromDate($y, 1, 1)->startOfDay(),
                    'end'   => Carbon::createFromDate($y, 12, 31)->endOfDay(),
                ];
            }
        } elseif ($mode === 'quarterly') {
            $curQStart = $endDate->copy()->firstOfQuarter()->startOfDay();
            for ($i = 3; $i >= 0; $i--) {
                $qStart = $curQStart->copy()->subMonths($i * 3)->startOfDay();
                $qEnd = $qStart->copy()->addMonths(3)->subDay()->endOfDay();
                $qNum = (int) ceil($qStart->month / 3);
                $buckets[] = [
                    'label' => "Q{$qNum} " . $qStart->format('y'),
                    'start' => $qStart,
                    'end'   => $qEnd,
                ];
            }
        } else {
            for ($i = 6; $i >= 0; $i--) {
                $mStart = $endDate->copy()->startOfMonth()->subMonths($i)->startOfDay();
                $mEnd = $mStart->copy()->endOfMonth()->endOfDay();
                $buckets[] = [
                    'label' => $mStart->translatedFormat('M'),
                    'start' => $mStart,
                    'end'   => $mEnd,
                ];
            }
        }

        $rangeStart = $buckets[0]['start'];
        $rangeEnd = end($buckets)['end'];

        $allMains = $this->queryMainWithRelations($rangeStart, $rangeEnd, false);
        $filteredMains = $this->filterMainsByDeptAndJenis($allMains, $areaDept, $jenisFilter);

        $categories = [];
        $woSeries = [];
        $findingSeries = [];
        $costJtSeries = [];

        foreach ($buckets as $b) {
            $bStartStr = $b['start']->format('Y-m-d');
            $bEndStr = $b['end']->format('Y-m-d');

            $bMains = $filteredMains->filter(function ($rec) use ($bStartStr, $bEndStr) {
                $t = $this->formatDateYmd($rec->tanggal);
                return $t >= $bStartStr && $t <= $bEndStr;
            });

            $findingsCnt = 0;
            $costSum = 0.0;
            foreach ($bMains as $rec) {
                $findingsCnt += count($this->extractAllFindings($rec));
                if ($rec->penggantianMaterial) {
                    foreach ($rec->penggantianMaterial as $mat) {
                        if (floatval($mat->qty) <= 0) continue;
                        $costSum += $this->computeMaterialCost($mat, $masterPriceMap);
                    }
                }
            }

            $categories[] = $b['label'];
            $woSeries[] = $bMains->count();
            $findingSeries[] = $findingsCnt;
            $costJtSeries[] = round($costSum / 1000000, 2);
        }

        return [
            'mode'       => $mode,
            'labels'     => $categories,
            'categories' => $categories,
            'total_wo'   => $woSeries,
            'findings'   => $findingSeries,
            'cost_jt'    => $costJtSeries,
        ];
    }

    /**
     * Compute real Part Lifetime History grouped strictly per (Unit + Part)
     * from consecutive replacement dates of the same part on the same unit.
     */
    private function buildPartLifetimeHistory(string $areaDept, string $jenisFilter): array
    {
        $items = MtcPenggantianMaterialModel::with([
            'main.motorPump.mesin',
            'main.utility.mesin',
            'main.electrical.mesin',
            'main.refrigerasi.mesin',
            'main.electricEngine.mesin',
            'main.dieselEngine.mesin',
            'main.electricP2h.mesin',
            'main.dieselP2h.mesin',
            'main.gensetP2h.mesin',
            'main.battery',
        ])
            ->where('qty', '>', 0)
            ->whereHas('main', function ($q) {
                $q->whereNotNull('tanggal');
            })
            ->get();

        // Group replacement dates per (Unit + Part)
        $grouped = [];
        foreach ($items as $item) {
            if (!$item->main) continue;
            $mInfo = $this->resolveMachineInfo($item->main);

            if ($areaDept !== '') {
                $d = strtoupper(trim((string) ($mInfo['dept'] ?: ($item->main->departemen ?? ''))));
                if ($d !== strtoupper($areaDept)) continue;
            }
            if ($jenisFilter !== '' && strcasecmp($this->normalizeArea($item->main->jenis_mtc ?? ''), $jenisFilter) !== 0) {
                continue;
            }

            $partMid  = trim((string) ($item->mid ?: '-'));
            $partName = trim((string) ($item->deskripsi ?: ($item->mid ?: '')));
            if ($partName === '') continue;

            $tgl = $this->formatDateYmd($item->main->tanggal);
            if (!$tgl) continue;

            $groupKey = $mInfo['key'] . '|' . strtolower($partMid . '|' . $partName);
            if (!isset($grouped[$groupKey])) {
                $grouped[$groupKey] = [
                    'unit'       => $mInfo['nama_mesin'],
                    'kode_mesin' => $mInfo['kode_mesin'],
                    'mid'        => $partMid,
                    'part'       => $partName,
                    'dates'      => [],
                ];
            }
            $grouped[$groupKey]['dates'][] = $tgl;
        }

        $rows = [];
        foreach ($grouped as $entry) {
            $uniqueDates = array_values(array_unique($entry['dates']));
            sort($uniqueDates);
            $cnt = count($uniqueDates);

            if ($cnt >= 2) {
                $prevDate = Carbon::parse($uniqueDates[$cnt - 2]);
                $currDate = Carbon::parse($uniqueDates[$cnt - 1]);
                $diffDays = max(1, (int) $prevDate->diffInDays($currDate));
                $diffMonths = round($diffDays / 30.0, 1);

                $lifetimeStr = $diffDays >= 30 ? "{$diffMonths} bln" : "{$diffDays} hari";

                $rows[] = [
                    'unit'          => $entry['unit'],
                    'kode_mesin'    => $entry['kode_mesin'],
                    'mid'           => $entry['mid'],
                    'part'          => $entry['part'],
                    'last_date'     => $prevDate->format('d/m/Y'),
                    'last_date_iso' => $prevDate->format('Y-m-d'),
                    'curr_date'     => $currDate->format('d/m/Y'),
                    'curr_date_iso' => $currDate->format('Y-m-d'),
                    'lifetime'      => $lifetimeStr,
                    'lifetime_days' => $diffDays,
                    'sort_ts'       => $currDate->timestamp,
                ];
            } elseif ($cnt === 1) {
                $currDate = Carbon::parse($uniqueDates[0]);
                $ageDays = max(0, (int) $currDate->diffInDays(Carbon::today()));
                $ageMonths = round($ageDays / 30.0, 1);
                $lifetimeStr = $ageDays >= 30 ? "{$ageMonths} bln" : "{$ageDays} hari";

                $rows[] = [
                    'unit'          => $entry['unit'],
                    'kode_mesin'    => $entry['kode_mesin'],
                    'mid'           => $entry['mid'],
                    'part'          => $entry['part'],
                    'last_date'     => '-',
                    'last_date_iso' => '',
                    'curr_date'     => $currDate->format('d/m/Y'),
                    'curr_date_iso' => $currDate->format('Y-m-d'),
                    'lifetime'      => $lifetimeStr,
                    'lifetime_days' => $ageDays,
                    'sort_ts'       => $currDate->timestamp,
                ];
            }
        }

        usort($rows, fn($a, $b) => $b['sort_ts'] <=> $a['sort_ts']);

        return array_slice($rows, 0, 25);
    }

    // ─── SHARED HELPERS ──────────────────────────────────────────────────

    private function queryMainWithRelations(Carbon $start, Carbon $end, bool $korektifOnly)
    {
        $q = MtcMainModel::with([
            'motorPump.mesin',
            'utility.mesin',
            'electrical.mesin',
            'refrigerasi.mesin',
            'electricEngine.mesin',
            'dieselEngine.mesin',
            'electricP2h.mesin',
            'dieselP2h.mesin',
            'gensetP2h.mesin',
            'battery',
            'penggantianMaterial.masterMaterial',
            'checklistResults.checklist',
        ])->whereBetween('tanggal', [$start->format('Y-m-d'), $end->format('Y-m-d')]);

        if ($korektifOnly) {
            $q->whereRaw("LOWER(TRIM(COALESCE(paket, ''))) LIKE '%korektif%'");
        }

        return $q->get();
    }

    private function filterMainsByDeptAndJenis($collection, string $areaDept, string $jenisFilter)
    {
        return $collection->filter(function ($rec) use ($areaDept, $jenisFilter) {
            if ($jenisFilter !== '' && strcasecmp($this->normalizeArea($rec->jenis_mtc ?? ''), $jenisFilter) !== 0) {
                return false;
            }
            if ($areaDept !== '') {
                $mInfo = $this->resolveMachineInfo($rec);
                $d = strtoupper(trim((string) ($mInfo['dept'] ?: ($rec->departemen ?? ''))));
                if ($d !== strtoupper($areaDept)) {
                    return false;
                }
            }
            return true;
        });
    }

    private function aggregateBreakdownStats($records, array $masterPriceMap, int $periodDays): array
    {
        $count = $records->count();
        $totalRepairHours = 0.0;
        $downtimeLost = 0.0;
        $backupHours = 0.0;
        $totalCost = 0.0;

        foreach ($records as $rec) {
            $mInfo = $this->resolveMachineInfo($rec);
            $dur = $this->computeRecordRepairHours($rec);
            $totalRepairHours += $dur;

            if (!empty($mInfo['has_backup'])) {
                $backupHours += $dur;
            } else {
                $downtimeLost += $dur;
            }

            if ($rec->penggantianMaterial) {
                foreach ($rec->penggantianMaterial as $mat) {
                    if (floatval($mat->qty) <= 0) continue;
                    $totalCost += $this->computeMaterialCost($mat, $masterPriceMap);
                }
            }
        }

        $baseHours = max(24.0, round(($periodDays / 30.0) * 624.0, 1));
        $mttr = $count > 0 ? round($totalRepairHours / $count, 2) : 0.0;
        $mtbf = $count > 0 ? round(max(0.0, $baseHours - $totalRepairHours) / $count, 1) : round($baseHours, 1);

        return [
            'count'         => $count,
            'repair_hours'  => round($totalRepairHours, 1),
            'downtime_lost' => round($downtimeLost, 1),
            'backup_hours'  => round($backupHours, 1),
            'total_cost'    => round($totalCost, 0),
            'mttr'          => $mttr,
            'mtbf'          => $mtbf,
        ];
    }

    private function buildTop3UnitDonut(array $unitStats, string $field, float $grandTotal, string $mode): array
    {
        $sorted = array_values($unitStats);
        usort($sorted, fn($a, $b) => $b[$field] <=> $a[$field]);

        $sorted = array_values(array_filter($sorted, fn($x) => $x[$field] > 0));

        $labels = [];
        $series = [];
        $legend = [];

        $top3 = array_slice($sorted, 0, 3);
        $others = array_slice($sorted, 3);
        $othersVal = array_sum(array_column($others, $field));

        $items = $top3;
        if ($othersVal > 0) {
            $items[] = [
                'unit'  => 'Others',
                $field  => $othersVal,
            ];
        }

        $denom = $grandTotal > 0 ? $grandTotal : max(1, array_sum(array_column($items, $field)));
        $colors = ['#1d8cf8', '#f59e0b', '#22c55e', '#8b5cf6'];

        foreach ($items as $idx => $item) {
            $val = $item[$field];
            $pct = round(($val / $denom) * 100, 1);
            $valFmt = match ($mode) {
                'hours'    => round($val, 1) . ' h',
                'currency' => $this->formatRupiahShort($val),
                default    => (string) ((int) $val),
            };

            $labels[] = $item['unit'];
            $series[] = round((float) $val, 2);
            $legend[] = [
                'label' => mb_strimwidth($item['unit'], 0, 22, '…'),
                'value' => $valFmt,
                'pct'   => $pct,
                'color' => $colors[$idx % count($colors)],
            ];
        }

        $centerTotal = match ($mode) {
            'hours'    => round($grandTotal, 1) . ' h',
            'currency' => $this->formatRupiahShort($grandTotal),
            default    => (string) ((int) $grandTotal),
        };

        return [
            'labels'       => $labels,
            'series'       => $series,
            'legend'       => $legend,
            'center_val'   => $centerTotal,
            'center_total' => $centerTotal,
            'center_sub'   => 'Total',
        ];
    }

    private function computeRecordRepairHours($rec): float
    {
        if (!empty($rec->waktu_mulai) && !empty($rec->waktu_selesai)) {
            $tDate = $this->formatDateYmd($rec->tanggal) ?: date('Y-m-d');
            $tDateEnd = !empty($rec->tanggal_selesai) ? $this->formatDateYmd($rec->tanggal_selesai) : $tDate;
            $startT = Carbon::parse($tDate . ' ' . $rec->waktu_mulai);
            $endT = Carbon::parse($tDateEnd . ' ' . $rec->waktu_selesai);
            if ($endT->lessThan($startT)) {
                $endT->addDay();
            }
            return max(0.1, $startT->diffInMinutes($endT) / 60);
        }

        return 1.5;
    }

    private function computeMaterialCost($mat, array $masterPriceMap): float
    {
        $cost = floatval($mat->total_harga);
        if ($cost <= 0) {
            $unitPrice = floatval($mat->harga_satuan);
            if ($unitPrice <= 0 && $mat->masterMaterial) {
                $unitPrice = floatval($mat->masterMaterial->harga);
            }
            if ($unitPrice <= 0 && !empty($mat->mid) && isset($masterPriceMap[$mat->mid])) {
                $unitPrice = floatval($masterPriceMap[$mat->mid]);
            }
            $cost = floatval($mat->qty) * $unitPrice;
        }
        return max(0.0, $cost);
    }

    private function extractPrimaryIssue($rec): string
    {
        $findings = $this->extractAllFindings($rec);
        if (!empty($findings)) {
            return $findings[0];
        }
        if (!empty($rec->korektif)) {
            return mb_strimwidth(trim($rec->korektif), 0, 32, '…');
        }
        return 'Perbaikan Umum';
    }

    private function extractAllFindings($rec): array
    {
        $findings = [];

        if ($rec->checklistResults && $rec->checklistResults->count() > 0) {
            foreach ($rec->checklistResults as $cr) {
                $st = strtoupper(trim((string) ($cr->status ?? '')));
                if ($st === 'NG' || $st === '0') {
                    $lbl = $cr->checklist->label ?? ($cr->keterangan ?: 'Temuan NG');
                    $findings[] = trim($lbl);
                }
            }
        }

        if (empty($findings) && !empty($rec->keterangan)) {
            foreach (explode('|', $rec->keterangan) as $seg) {
                $seg = trim($seg);
                if ($seg === '') continue;
                $parts = explode(':', $seg, 2);
                $label = trim($parts[0]);
                if ($label !== '') {
                    $clean = ucwords(str_replace('_', ' ', $label));
                    $findings[] = $clean;
                }
            }
        }

        if (empty($findings) && !empty($rec->paket) && stripos($rec->paket, 'korektif') !== false) {
            $findings[] = !empty($rec->korektif)
                ? mb_strimwidth(trim($rec->korektif), 0, 36, '…')
                : 'Kerusakan Korektif';
        }

        return array_values(array_unique($findings));
    }

    private function normalizeArea(string $jenis): string
    {
        $j = strtolower(trim($jenis));
        if (in_array($j, ['electric engine', 'diesel engine', 'electric p2h', 'diesel p2h', 'mhe'])) {
            return 'MHE';
        }
        if (strpos($j, 'motor') !== false || strpos($j, 'pompa') !== false || strpos($j, 'pump') !== false) {
            return 'Motor Pompa';
        }
        if (strpos($j, 'refrigerasi') !== false || $j === 'ac') {
            return 'AC';
        }
        if (strpos($j, 'utility') !== false || strpos($j, 'genset') !== false) {
            return 'Utility';
        }
        if (strpos($j, 'electrical') !== false) {
            return 'Electrical';
        }
        if (strpos($j, 'sipil') !== false) {
            return 'Sipil';
        }
        if (strpos($j, 'battery') !== false) {
            return 'Battery';
        }
        return $jenis !== '' ? $jenis : 'Lainnya';
    }

    private function resolveMachineInfo($main): array
    {
        $rel = match ($main->jenis_mtc) {
            'Motor Pompa'                  => 'motorPump',
            'Utility'                      => 'utility',
            'Electrical'                   => 'electrical',
            'Refrigerasi'                  => 'refrigerasi',
            'Electric Engine'              => 'electricEngine',
            'Diesel Engine'                => 'dieselEngine',
            'Electric P2h', 'Electric P2H' => 'electricP2h',
            'Diesel P2h', 'Diesel P2H'     => 'dieselP2h',
            'Genset P2h', 'Genset P2H'     => 'gensetP2h',
            default                        => null,
        };

        $mesinId = null;
        $machineKey = 'main_' . $main->id;
        $machineName = $main->area ?: ($main->jenis_mtc ?: 'Unit #' . $main->id);
        $machineCode = '-';
        $dept = $main->departemen ?? null;
        $hasBackup = false;

        if ($rel && $main->$rel && $main->$rel->mesin) {
            $m = $main->$rel->mesin;
            $mesinId = $m->id;
            $machineKey = 'mesin_' . $m->id;
            $machineName = $m->nama_mesin;
            $machineCode = $m->kode_mesin ?? '-';
            $dept = $m->dept ?? $dept;
            $hasBackup = (bool) ($m->has_backup ?? false);
        } elseif ($main->jenis_mtc === 'Battery' && $main->battery) {
            $machineKey = 'battery_' . ($main->battery->no_unit ?: $main->id);
            $machineName = 'Battery ' . ($main->battery->no_unit ?? '-');
            $machineCode = $main->battery->no_seri ?? 'BATTERY';
        } elseif ($main->jenis_mtc === 'Sipil') {
            $areaVal = $main->area ?: 'Umum';
            $machineKey = 'sipil_' . strtolower(trim($areaVal));
            $machineName = 'Sipil: ' . $areaVal;
            $machineCode = 'SIPIL';
        }

        return [
            'mesin_id'   => $mesinId,
            'key'        => $machineKey,
            'nama_mesin' => $machineName,
            'kode_mesin' => $machineCode,
            'dept'       => $dept,
            'has_backup' => $hasBackup,
        ];
    }

    private function formatDateYmd($date): string
    {
        if (empty($date)) return '';
        if (is_string($date)) return substr($date, 0, 10);
        return Carbon::parse($date)->format('Y-m-d');
    }

    private function formatRupiah(float $val): string
    {
        return 'Rp ' . number_format(round($val), 0, ',', '.');
    }

    private function formatRupiahShort(float $val): string
    {
        if ($val >= 1000000000) {
            return 'Rp ' . number_format($val / 1000000000, 2, ',', '.') . ' M';
        }
        if ($val >= 1000000) {
            return 'Rp ' . number_format($val / 1000000, 1, ',', '.') . ' Jt';
        }
        if ($val >= 1000) {
            return 'Rp ' . number_format($val / 1000, 0, ',', '.') . ' Rb';
        }
        return 'Rp ' . number_format($val, 0, ',', '.');
    }

    private function mapStatusLabel(?string $status): string
    {
        return match (strtolower((string) $status)) {
            'approved' => 'Closed',
            'waiting'  => 'In Progress',
            'rejected' => 'Rejected',
            default    => 'Open',
        };
    }

    private function mapStatusBadge(?string $status): string
    {
        return match (strtolower((string) $status)) {
            'approved' => 'closed',
            'waiting'  => 'progress',
            'rejected' => 'rejected',
            default    => 'open',
        };
    }
}
