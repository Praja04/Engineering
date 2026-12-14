<?php

namespace App\Http\Controllers\Maintenance;

use App\Http\Controllers\Controller;
use App\Models\Maintenance\MtcAgendaModel;
use App\Models\Maintenance\MtcMainModel;
use App\Models\Maintenance\MtcMasterMaterialModel;
use App\Models\Maintenance\MtcMasterMesinModel;
use App\Models\Maintenance\MtcPenggantianMaterialModel;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MtcDashboardController extends Controller
{
    /**
     * Map jenis_mtc to inspection table and foreign key
     */
    private array $inspectionTables = [
        'Refrigerasi'     => ['table' => 'mtc_refrigerasi_inspections', 'foreign_key' => 'mesin_id'],
        'Motor Pompa'     => ['table' => 'mtc_motor_pump_inspections', 'foreign_key' => 'mesin_id'],
        'Utility'         => ['table' => 'mtc_utility_inspections', 'foreign_key' => 'mesin_id'],
        'Electrical'      => ['table' => 'mtc_electrical_inspections', 'foreign_key' => 'mesin_id'],
        'Electric Engine' => ['table' => 'mtc_electric_engine_inspections', 'foreign_key' => 'mesin_id'],
        'Diesel Engine'   => ['table' => 'mtc_diesel_engine_inspections', 'foreign_key' => 'mesin_id'],
        'Electric P2H'    => ['table' => 'mtc_electric_p2h_inspections', 'foreign_key' => 'no_unit'],
        'Diesel P2H'      => ['table' => 'mtc_diesel_p2h_inspections', 'foreign_key' => 'mesin_id'],
    ];

    /**
     * Render the Maintenance Dashboard view
     */
    public function index(Request $request)
    {
        $currentYear = Carbon::today()->year;
        $currentMonth = Carbon::today()->month;
        $currentWeek = Carbon::today()->weekOfYear;

        $weeksOptions = [];
        for ($w = 1; $w <= 52; $w++) {
            $wCarbon = Carbon::now()->setISODate($currentYear, $w);
            $wStart = (clone $wCarbon)->startOfWeek(Carbon::MONDAY);
            $wEnd = (clone $wCarbon)->endOfWeek(Carbon::SUNDAY);
            $weeksOptions[$w] = "W{$w} (" . $wStart->format('d M') . " - " . $wEnd->format('d M Y') . ")";
        }

        return view('dashboard.maintenance.dashboard_maintenance', compact(
            'currentYear',
            'currentMonth',
            'currentWeek',
            'weeksOptions'
        ));
    }

    /**
     * API: Get aggregated dashboard data based on filters
     * Supports modular async loading via ?section=schedule|reliability|cost|top_machines|unit_off|all
     * Filter types: 'weekly', 'monthly', 'custom'
     */
    public function getData(Request $request)
    {
        $filterType = $request->get('filter_type', 'weekly'); // weekly | monthly | custom
        $year = (int) $request->get('year', Carbon::today()->year);
        $month = (int) $request->get('month', Carbon::today()->month);
        $week = (int) $request->get('week', Carbon::today()->weekOfYear);
        $startDateStr = $request->get('start_date');
        $endDateStr = $request->get('end_date');
        $section = $request->get('section', 'all');

        // Resolve Date Range based on Filter
        $dateRange = $this->resolveDateRange($filterType, $year, $month, $week, $startDateStr, $endDateStr);
        $startDate = $dateRange['start'];
        $endDate = $dateRange['end'];
        $weeksList = $dateRange['weeks']; // Array of week objects with label, start, end

        $filterMeta = [
            'type' => $filterType,
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
            'label' => $dateRange['label'],
            'operating_hours' => $dateRange['operating_hours'],
        ];

        // 1. Asynchronous Section: Schedule Maintenance
        if ($section === 'schedule') {
            $scheduleData = $this->getScheduleMaintenanceData($startDate, $endDate, $weeksList, $year, $month, $filterType);
            return response()->json([
                'status' => true,
                'section' => 'schedule',
                'filter_meta' => $filterMeta,
                'kpi' => [
                    'schedule_completion' => [
                        'value' => $scheduleData['kpi_completion_rate'],
                        'target' => 95.0,
                        'status' => $scheduleData['kpi_completion_rate'] >= 95.0 ? 'optimal' : 'danger',
                        'planned_count' => $scheduleData['kpi_total_planned'],
                        'completed_count' => $scheduleData['kpi_total_completed'],
                    ],
                ],
                'charts' => [
                    'schedule_maintenance' => $scheduleData['chart'],
                ],
            ]);
        }

        // 2. Asynchronous Section: Reliability, Breakdown, Downtime, MTTR, MTBF & Correlation
        if ($section === 'reliability' || $section === 'breakdown') {
            $breakdownData = $this->getBreakdownData($startDate, $endDate, $weeksList, $filterType);
            $downtimeData = $this->getDowntimeData($breakdownData, $weeksList, $dateRange['operating_hours'], $filterType);
            $mttrData = $this->getMttrData($breakdownData, $downtimeData['kpi_downtime_hours']);

            $chartStart = count($weeksList) > 0 ? $weeksList[0]['start']->format('Y-m-d') : $startDate->format('Y-m-d');
            $chartEnd = count($weeksList) > 0 ? end($weeksList)['end']->format('Y-m-d') : $endDate->format('Y-m-d');
            $allNonOffRecords = MtcMainModel::with([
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
            ])
                ->whereBetween('tanggal', [$chartStart, $chartEnd])
                ->where(function ($q) {
                    $q->whereNull('paket')->orWhereRaw("LOWER(TRIM(paket)) != 'off'");
                })
                ->get();

            $kpiNonOffRecords = $allNonOffRecords->filter(function ($item) use ($startDate, $endDate) {
                $t = is_string($item->tanggal) ? substr($item->tanggal, 0, 10) : ($item->tanggal ? Carbon::parse($item->tanggal)->format('Y-m-d') : null);
                return $t >= $startDate->format('Y-m-d') && $t <= $endDate->format('Y-m-d');
            });

            $mtbfData = $this->getMtbfData($kpiNonOffRecords, $dateRange['operating_hours']);
            $correlationData = $this->getMttrMtbfCorrelation($weeksList, $breakdownData, $downtimeData);

            $targetBreakdown = ($filterType === 'yearly') ? 60 : 5;
            $targetDowntimeHours = ($filterType === 'yearly') ? 150.0 : 12.5;
            $breakdownSubtext = ($filterType === 'yearly') ? 'Paket Korektif (Target <60x)' : 'Paket Korektif (Target <5x)';
            $downtimeSubtext = ($filterType === 'yearly') ? 'Target <2% dari 7.488 Jam (Max 150 Jam)' : 'Target <2% dari 624 Jam (Max 12.5 Jam)';

            return response()->json([
                'status' => true,
                'section' => 'reliability',
                'filter_meta' => $filterMeta,
                'kpi' => [
                    'total_breakdown' => [
                        'value' => $breakdownData['kpi_breakdowns'],
                        'target' => $targetBreakdown,
                        'status' => $breakdownData['kpi_breakdowns'] <= $targetBreakdown ? 'optimal' : 'danger',
                        'subtext' => $breakdownSubtext,
                    ],
                    'downtime' => [
                        'percentage' => $downtimeData['kpi_downtime_percentage'],
                        'hours' => $downtimeData['kpi_downtime_hours'],
                        'backup_hours' => $downtimeData['total_backup_hours'] ?? 0.0,
                        'target_percentage' => 2.0,
                        'target_hours' => $targetDowntimeHours,
                        'status' => $downtimeData['kpi_downtime_percentage'] <= 2.0 ? 'optimal' : 'danger',
                        'subtext' => $downtimeSubtext,
                    ],
                    'mttr' => [
                        'value' => $mttrData['value'],
                        'unit' => 'Jam',
                        'target' => 3.0,
                        'status' => $mttrData['value'] <= 3.0 ? 'optimal' : 'danger',
                        'subtext' => 'Mean Time To Repair',
                    ],
                    'mtbf' => [
                        'value' => $mtbfData['value'],
                        'unit' => 'Jam',
                        'target' => 612,
                        'status' => $mtbfData['value'] >= 612 ? 'optimal' : 'danger',
                        'subtext' => 'Avg ((624 - MTTR) / Korektif)',
                    ],
                ],
                'charts' => [
                    'total_breakdown' => $breakdownData['chart'],
                    'total_downtime' => $downtimeData['chart'],
                    'mttr_mtbf_correlation' => $correlationData,
                ],
            ]);
        }

        // 3. Asynchronous Section: Maintenance Cost
        if ($section === 'cost') {
            $costData = $this->getCostMaintenanceData($startDate, $endDate, $weeksList, $filterType);
            return response()->json([
                'status' => true,
                'section' => 'cost',
                'filter_meta' => $filterMeta,
                'kpi' => [
                    'cost' => [
                        'value' => $costData['total_cost_formatted'],
                        'raw_value' => $costData['total_cost'],
                        'budget' => $costData['budget_formatted'],
                        'budget_utilization' => $costData['budget_utilization'],
                        'status' => $costData['budget_utilization'] <= 100 ? 'optimal' : 'danger',
                        'subtext' => 'Total Maintenance Cost (Dept. ENG)',
                    ],
                ],
                'charts' => [
                    'cost_maintenance' => $costData['chart'],
                ],
            ]);
        }

        // 4. Asynchronous Section: Top Machines (MTBF, MTTR, Cost)
        if ($section === 'top_machines') {
            $topMachinesData = $this->getTopMachinesAnalytics($startDate, $endDate, $dateRange['operating_hours']);
            return response()->json([
                'status' => true,
                'section' => 'top_machines',
                'filter_meta' => $filterMeta,
                'tables' => [
                    'top_mtbf' => $topMachinesData['top_mtbf'],
                    'top_mttr' => $topMachinesData['top_mttr'],
                    'top_cost' => $topMachinesData['top_cost'],
                ],
            ]);
        }

        // 5. Asynchronous Section: Unit Off (Donut & Live Offline Units)
        if ($section === 'unit_off') {
            $unitOffData = $this->getUnitOffData($startDate, $endDate);
            return response()->json([
                'status' => true,
                'section' => 'unit_off',
                'filter_meta' => $filterMeta,
                'charts' => [
                    'unit_off' => $unitOffData['chart'],
                ],
                'tables' => [
                    'unit_off_list' => $unitOffData['offline_units'],
                ],
            ]);
        }

        // Fallback: Compute all if section is 'all' or not specified
        $chartStart = count($weeksList) > 0 ? $weeksList[0]['start']->format('Y-m-d') : $startDate->format('Y-m-d');
        $chartEnd = count($weeksList) > 0 ? end($weeksList)['end']->format('Y-m-d') : $endDate->format('Y-m-d');
        $allNonOffRecords = MtcMainModel::with([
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
        ])
            ->whereBetween('tanggal', [$chartStart, $chartEnd])
            ->where(function ($q) {
                $q->whereNull('paket')->orWhereRaw("LOWER(TRIM(paket)) != 'off'");
            })
            ->get();

        $kpiNonOffRecords = $allNonOffRecords->filter(function ($item) use ($startDate, $endDate) {
            $t = is_string($item->tanggal) ? substr($item->tanggal, 0, 10) : ($item->tanggal ? Carbon::parse($item->tanggal)->format('Y-m-d') : null);
            return $t >= $startDate->format('Y-m-d') && $t <= $endDate->format('Y-m-d');
        });

        $scheduleData = $this->getScheduleMaintenanceData($startDate, $endDate, $weeksList, $year, $month, $filterType);
        $breakdownData = $this->getBreakdownData($startDate, $endDate, $weeksList, $filterType);
        $downtimeData = $this->getDowntimeData($breakdownData, $weeksList, $dateRange['operating_hours'], $filterType);
        $mttrData = $this->getMttrData($breakdownData, $downtimeData['kpi_downtime_hours']);
        $mtbfData = $this->getMtbfData($kpiNonOffRecords, $dateRange['operating_hours']);
        $costData = $this->getCostMaintenanceData($startDate, $endDate, $weeksList, $filterType);
        $topMachinesData = $this->getTopMachinesAnalytics($startDate, $endDate, $dateRange['operating_hours']);
        $unitOffData = $this->getUnitOffData($startDate, $endDate);
        $correlationData = $this->getMttrMtbfCorrelation($weeksList, $breakdownData, $downtimeData);

        $targetBreakdown = ($filterType === 'yearly') ? 60 : 5;
        $targetDowntimeHours = ($filterType === 'yearly') ? 150.0 : 12.5;
        $breakdownSubtext = ($filterType === 'yearly') ? 'Paket Korektif (Target <60x)' : 'Paket Korektif (Target <5x)';
        $downtimeSubtext = ($filterType === 'yearly') ? 'Target <2% dari 7.488 Jam (Max 150 Jam)' : 'Target <2% dari 624 Jam (Max 12.5 Jam)';

        return response()->json([
            'status' => true,
            'filter_meta' => $filterMeta,
            'kpi' => [
                'schedule_completion' => [
                    'value' => $scheduleData['kpi_completion_rate'],
                    'target' => 95.0,
                    'status' => $scheduleData['kpi_completion_rate'] >= 95.0 ? 'optimal' : 'danger',
                    'planned_count' => $scheduleData['kpi_total_planned'],
                    'completed_count' => $scheduleData['kpi_total_completed'],
                ],
                'total_breakdown' => [
                    'value' => $breakdownData['kpi_breakdowns'],
                    'target' => $targetBreakdown,
                    'status' => $breakdownData['kpi_breakdowns'] <= $targetBreakdown ? 'optimal' : 'danger',
                    'subtext' => $breakdownSubtext,
                ],
                'downtime' => [
                    'percentage' => $downtimeData['kpi_downtime_percentage'],
                    'hours' => $downtimeData['kpi_downtime_hours'],
                    'backup_hours' => $downtimeData['total_backup_hours'] ?? 0.0,
                    'target_percentage' => 2.0,
                    'target_hours' => $targetDowntimeHours,
                    'status' => $downtimeData['kpi_downtime_percentage'] <= 2.0 ? 'optimal' : 'danger',
                    'subtext' => $downtimeSubtext,
                ],
                'mttr' => [
                    'value' => $mttrData['value'],
                    'unit' => 'Jam',
                    'target' => 3.0,
                    'status' => $mttrData['value'] <= 3.0 ? 'optimal' : 'danger',
                    'subtext' => 'Mean Time To Repair',
                ],
                'mtbf' => [
                    'value' => $mtbfData['value'],
                    'unit' => 'Jam',
                    'target' => 612,
                    'status' => $mtbfData['value'] >= 612 ? 'optimal' : 'danger',
                    'subtext' => 'Avg ((624 - MTTR) / Korektif)',
                ],
                'cost' => [
                    'value' => $costData['total_cost_formatted'],
                    'raw_value' => $costData['total_cost'],
                    'budget' => $costData['budget_formatted'],
                    'budget_utilization' => $costData['budget_utilization'],
                    'status' => $costData['budget_utilization'] <= 100 ? 'optimal' : 'danger',
                    'subtext' => 'Total Maintenance Cost (Dept. ENG)',
                ],
            ],
            'charts' => [
                'schedule_maintenance' => $scheduleData['chart'],
                'total_breakdown' => $breakdownData['chart'],
                'total_downtime' => $downtimeData['chart'],
                'unit_off' => $unitOffData['chart'],
                'mttr_mtbf_correlation' => $correlationData,
                'cost_maintenance' => $costData['chart'],
            ],
            'tables' => [
                'top_mtbf' => $topMachinesData['top_mtbf'],
                'top_mttr' => $topMachinesData['top_mttr'],
                'top_cost' => $topMachinesData['top_cost'],
                'unit_off_list' => $unitOffData['offline_units'],
            ],
        ]);
    }

    /**
     * Resolve date range and list of weeks based on filter selection
     */
    private function resolveDateRange($filterType, $year, $month, $week, $startDateStr, $endDateStr): array
    {
        $now = Carbon::today();

        if ($filterType === 'weekly') {
            // Selected week: Senin to Minggu
            $carbon = Carbon::now()->setISODate($year, $week);
            $start = (clone $carbon)->startOfWeek(Carbon::MONDAY);
            $end = (clone $carbon)->endOfWeek(Carbon::SUNDAY);

            // Display a surrounding 5-week context (4 preceding weeks + selected week) labeled consistently as W1 - W5
            $weeks = [];
            for ($i = 4; $i >= 0; $i--) {
                $wStart = (clone $start)->subWeeks($i);
                $wEnd = (clone $wStart)->endOfWeek(Carbon::SUNDAY);
                $stepIdx = 5 - $i; // Always 1, 2, 3, 4, 5
                $wNum = (int) $wStart->format('W');
                $dateLabel = $wStart->format('d M') . " - " . $wEnd->format('d M Y');
                $weeks[] = [
                    'key' => "W{$stepIdx}",
                    'label' => $dateLabel,
                    'short_label' => "W{$stepIdx}",
                    'start' => $wStart->copy(),
                    'end' => $wEnd->copy(),
                    'display' => "W{$stepIdx} ({$dateLabel})",
                    'week_iso' => "W{$wNum}",
                    'is_selected' => ($i === 0),
                ];
            }

            return [
                'start' => $start,
                'end' => $end,
                'weeks' => $weeks,
                'operating_hours' => 624, // 624 hours company standard reference
                'label' => "Minggu ke-{$week} ({$start->format('d M Y')} - {$end->format('d M Y')})",
            ];
        }

        if ($filterType === 'monthly') {
            $start = Carbon::createFromDate($year, $month, 1)->startOfDay();
            $end = (clone $start)->endOfMonth()->endOfDay();
            $daysInMonth = $start->daysInMonth;

            // Divide month into standard operational weeks with date range labels
            $w1Start = Carbon::createFromDate($year, $month, 1)->startOfDay();
            $w1End = Carbon::createFromDate($year, $month, 7)->endOfDay();
            $w2Start = Carbon::createFromDate($year, $month, 8)->startOfDay();
            $w2End = Carbon::createFromDate($year, $month, 14)->endOfDay();
            $w3Start = Carbon::createFromDate($year, $month, 15)->startOfDay();
            $w3End = Carbon::createFromDate($year, $month, 21)->endOfDay();
            $w4Start = Carbon::createFromDate($year, $month, 22)->startOfDay();
            $w4End = Carbon::createFromDate($year, $month, 28)->endOfDay();

            $weeks = [
                [
                    'key' => 'W1',
                    'label' => $w1Start->format('d M') . ' - ' . $w1End->format('d M Y'),
                    'short_label' => 'W1',
                    'start' => $w1Start,
                    'end' => $w1End,
                    'display' => "W1 (" . $w1Start->format('d M') . " - " . $w1End->format('d M Y') . ")",
                ],
                [
                    'key' => 'W2',
                    'label' => $w2Start->format('d M') . ' - ' . $w2End->format('d M Y'),
                    'short_label' => 'W2',
                    'start' => $w2Start,
                    'end' => $w2End,
                    'display' => "W2 (" . $w2Start->format('d M') . " - " . $w2End->format('d M Y') . ")",
                ],
                [
                    'key' => 'W3',
                    'label' => $w3Start->format('d M') . ' - ' . $w3End->format('d M Y'),
                    'short_label' => 'W3',
                    'start' => $w3Start,
                    'end' => $w3End,
                    'display' => "W3 (" . $w3Start->format('d M') . " - " . $w3End->format('d M Y') . ")",
                ],
                [
                    'key' => 'W4',
                    'label' => $w4Start->format('d M') . ' - ' . $w4End->format('d M Y'),
                    'short_label' => 'W4',
                    'start' => $w4Start,
                    'end' => $w4End,
                    'display' => "W4 (" . $w4Start->format('d M') . " - " . $w4End->format('d M Y') . ")",
                ],
            ];

            if ($daysInMonth > 28) {
                $w5Start = Carbon::createFromDate($year, $month, 29)->startOfDay();
                $w5End = Carbon::createFromDate($year, $month, $daysInMonth)->endOfDay();
                $weeks[] = [
                    'key' => 'W5',
                    'label' => $w5Start->format('d M') . ' - ' . $w5End->format('d M Y'),
                    'short_label' => 'W5',
                    'start' => $w5Start,
                    'end' => $w5End,
                    'display' => "W5 (" . $w5Start->format('d M') . " - " . $w5End->format('d M Y') . ")",
                ];
            }

            return [
                'start' => $start,
                'end' => $end,
                'weeks' => $weeks,
                'operating_hours' => 624, // Standard 26 days * 24h = 624 hours as specified
                'label' => $start->translatedFormat('F Y'),
            ];
        }

        if ($filterType === 'yearly') {
            $start = Carbon::createFromDate($year, 1, 1)->startOfDay();
            $end = Carbon::createFromDate($year, 12, 31)->endOfDay();

            $monthNames = [
                1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
                7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
            ];

            $weeks = [];
            foreach ($monthNames as $mNum => $mLabel) {
                $mStart = Carbon::createFromDate($year, $mNum, 1)->startOfDay();
                $mEnd = (clone $mStart)->endOfMonth()->endOfDay();
                $weeks[] = [
                    'key' => $mLabel,
                    'label' => $mLabel . ' ' . $year,
                    'short_label' => $mLabel,
                    'start' => $mStart,
                    'end' => $mEnd,
                    'display' => $mLabel . ' ' . $year,
                    'month_num' => $mNum,
                ];
            }

            return [
                'start' => $start,
                'end' => $end,
                'weeks' => $weeks,
                'operating_hours' => 624 * 12, // 7.488 Jam (12 bulan * 624 jam perusahaan)
                'label' => "Tahun {$year}",
            ];
        }

        // Custom Date Range
        $start = !empty($startDateStr) ? Carbon::parse($startDateStr)->startOfDay() : Carbon::today()->subDays(30)->startOfDay();
        $end = !empty($endDateStr) ? Carbon::parse($endDateStr)->endOfDay() : Carbon::today()->endOfDay();

        // Slice custom date range into weekly chunks (up to 12 weeks)
        $weeks = [];
        $tempStart = $start->copy();
        $idx = 1;
        while ($tempStart->lte($end)) {
            $tempEnd = (clone $tempStart)->addDays(6)->endOfDay();
            if ($tempEnd->gt($end)) {
                $tempEnd = $end->copy();
            }
            $dateLabel = $tempStart->format('d M') . " - " . $tempEnd->format('d M Y');
            $weeks[] = [
                'key' => "W{$idx}",
                'label' => $dateLabel,
                'short_label' => "W{$idx}",
                'start' => $tempStart->copy(),
                'end' => $tempEnd->copy(),
                'display' => "W{$idx} ({$dateLabel})",
            ];
            $tempStart = (clone $tempEnd)->addSecond()->startOfDay();
            $idx++;
            if ($idx > 12) break; // cap at 12 slices
        }

        return [
            'start' => $start,
            'end' => $end,
            'weeks' => $weeks,
            'operating_hours' => 624,
            'label' => "{$start->format('d M Y')} - {$end->format('d M Y')}",
        ];
    }

    /**
     * Compute Schedule Maintenance Completion data
     * Xaxis: per Unit (MHE, Motor Pompa, Utility, Sipil)
     * Series: per Week (W1, W2, W3... sesuai filter)
     */
    private function getScheduleMaintenanceData($startDate, $endDate, array $weeksList, int $year, int $month, string $filterType = 'weekly'): array
    {
        // Spanning seluruh weeksList agar filter weekly menampilkan data minggu-minggu sebelumnya
        $queryStart = count($weeksList) > 0 ? $weeksList[0]['start']->copy()->startOfDay() : $startDate->copy()->startOfDay();
        $queryEnd = count($weeksList) > 0 ? end($weeksList)['end']->copy()->endOfDay() : $endDate->copy()->endOfDay();

        $startYear = (int) $queryStart->year;
        $startMonth = (int) $queryStart->month;
        $endYear = (int) $queryEnd->year;
        $endMonth = (int) $queryEnd->month;

        // 1. Query agenda records from mtc_agenda
        $agendaRecords = DB::table('mtc_agenda')
            ->join('mtc_master_mesin', 'mtc_master_mesin.id', '=', 'mtc_agenda.mesin_id')
            ->where('mtc_master_mesin.aktif', true)
            ->where(function ($q) use ($queryStart, $queryEnd, $startYear, $startMonth, $endYear, $endMonth) {
                $q->whereBetween('mtc_agenda.tanggal', [$queryStart->format('Y-m-d'), $queryEnd->format('Y-m-d')])
                    ->orWhere(function ($sub) use ($startYear, $startMonth, $endYear, $endMonth) {
                        $sub->whereNull('mtc_agenda.tanggal')
                            ->whereRaw('(mtc_agenda.tahun * 100 + mtc_agenda.bulan) BETWEEN ? AND ?', [
                                $startYear * 100 + $startMonth,
                                $endYear * 100 + $endMonth
                            ]);
                    });
            })
            ->select('mtc_agenda.*', 'mtc_master_mesin.jenis_mtc', 'mtc_master_mesin.nama_mesin', 'mtc_master_mesin.kode_mesin', 'mtc_master_mesin.lokasi as mesin_lokasi')
            ->get();

        // 2. Query completed maintenance form records in date range (exclude Korektif)
        $mtcStart = $queryStart->copy()->startOfMonth()->format('Y-m-d');
        $mtcEnd = $queryEnd->copy()->endOfMonth()->format('Y-m-d');

        $mainRecords = MtcMainModel::with([
            'motorPump.mesin',
            'utility.mesin',
            'electrical.mesin',
            'refrigerasi.mesin',
            'electricEngine.mesin',
            'dieselEngine.mesin',
            'electricP2h.mesin',
            'dieselP2h.mesin',
            'gensetP2h.mesin',
            'battery'
        ])
            ->whereBetween('tanggal', [$mtcStart, $mtcEnd])
            ->where(function ($q) {
                $q->whereNull('paket')->orWhereRaw("LOWER(TRIM(paket)) NOT LIKE '%korektif%'");
            })
            ->get();

        // Master mesin map untuk fallback matching by name/code
        $allMesin = DB::table('mtc_master_mesin')->where('aktif', true)->get();
        $mesinByName = [];
        $mesinByCode = [];
        foreach ($allMesin as $m) {
            if ($m->nama_mesin) $mesinByName[trim(strtolower($m->nama_mesin))] = $m;
            if ($m->kode_mesin) $mesinByCode[trim(strtolower($m->kode_mesin))] = $m;
        }

        // Pre-parse mtc_main records
        $parsedMains = [];
        foreach ($mainRecords as $main) {
            $mObj = null;
            foreach (['motorPump', 'utility', 'electrical', 'refrigerasi', 'electricEngine', 'dieselEngine', 'electricP2h', 'dieselP2h', 'gensetP2h'] as $rel) {
                if ($main->$rel && $main->$rel->mesin) {
                    $mObj = $main->$rel->mesin;
                    break;
                }
            }
            if (!$mObj && !empty($main->area)) {
                $k = trim(strtolower($main->area));
                $mObj = $mesinByName[$k] ?? ($mesinByCode[$k] ?? null);
            }

            $tglObj = $main->tanggal ? Carbon::parse($main->tanggal) : null;

            $parsedMains[] = [
                'id' => $main->id,
                'mesin_id' => $mObj ? $mObj->id : null,
                'nama_mesin' => $mObj ? $mObj->nama_mesin : '',
                'kode_mesin' => $mObj ? $mObj->kode_mesin : '',
                'area' => trim($main->area ?? ''),
                'jenis_mtc' => $main->jenis_mtc,
                'paket' => trim($main->paket ?? ''),
                'tanggal' => $tglObj ? $tglObj->format('Y-m-d') : null,
                'year' => $tglObj ? (int)$tglObj->year : null,
                'month' => $tglObj ? (int)$tglObj->month : null,
            ];
        }

        $units = ['MHE', 'Motor Pompa', 'Utility', 'AC', 'Sipil'];
        $series = [];
        $weekColors = ['#38bdf8', '#10b981', '#f59e0b', '#a855f7', '#06b6d4', '#ec4899', '#6366f1', '#eab308', '#14b8a6', '#f97316', '#8b5cf6', '#0ea5e9'];

        // Cek apakah mode monthly filter (W1: 1-7, W2: 8-14, dst)
        $isMonthlyFilter = count($weeksList) === 5 && $weeksList[0]['start']->day === 1 && $weeksList[0]['end']->day === 7;

        $weekPlannedData = [];
        $weekCompletedData = [];
        $totalPlannedPerUnit = array_fill_keys($units, 0);
        $totalCompletedPerUnit = array_fill_keys($units, 0);
        $totalPlannedOverall = 0;
        $totalCompletedOverall = 0;
        $usedMainIds = [];

        foreach ($weeksList as $idx => $wk) {
            $wStart = $wk['start']->format('Y-m-d');
            $wEnd = $wk['end']->format('Y-m-d');
            $wMingguKe = $idx + 1;

            // Filter agenda untuk interval/minggu/bulan ini
            $wAgendas = $agendaRecords->filter(function ($item) use ($wStart, $wEnd, $wMingguKe, $isMonthlyFilter, $wk, $filterType, $idx) {
                if ($filterType === 'yearly') {
                    $mNum = $wk['month_num'] ?? ($idx + 1);
                    if ($item->tanggal !== null) {
                        $tglObj = Carbon::parse($item->tanggal);
                        return (int)$tglObj->year === (int)$wk['start']->year && (int)$tglObj->month === $mNum;
                    } else {
                        return (int)$item->tahun === (int)$wk['start']->year && (int)$item->bulan === $mNum;
                    }
                }

                if ($item->tanggal !== null) {
                    $tglObj = Carbon::parse($item->tanggal);
                    if ($isMonthlyFilter) {
                        $day = $tglObj->day;
                        $computedWk = ($day <= 7) ? 1 : (($day <= 14) ? 2 : (($day <= 21) ? 3 : (($day <= 28) ? 4 : 5)));
                        return $computedWk === $wMingguKe
                            && (int)$tglObj->month === (int)$wk['start']->month
                            && (int)$tglObj->year === (int)$wk['start']->year;
                    } else {
                        $tgl = $tglObj->format('Y-m-d');
                        return $tgl >= $wStart && $tgl <= $wEnd;
                    }
                } else {
                    if ($isMonthlyFilter) {
                        return (int)$item->minggu_ke === $wMingguKe
                            && (int)$item->bulan === (int)$wk['start']->month
                            && (int)$item->tahun === (int)$wk['start']->year;
                    } else {
                        // Date range of (tahun, bulan, minggu_ke) as standard 7-day buckets
                        $daysInMonth = Carbon::createFromDate($item->tahun, $item->bulan, 1)->daysInMonth;
                        $dStart = ($item->minggu_ke - 1) * 7 + 1;
                        $dEnd = $item->minggu_ke == 5 ? $daysInMonth : min($daysInMonth, $item->minggu_ke * 7);
                        $midDay = (int) floor(($dStart + $dEnd) / 2);
                        $midDate = Carbon::createFromDate($item->tahun, $item->bulan, min($daysInMonth, $midDay))->startOfDay();
                        return $midDate->betweenIncluded($wk['start'], $wk['end']);
                    }
                }
            });

            // Group planned machines strictly per unique machine to avoid duplicate count on multi-package
            $plannedMachines = [
                'MHE'         => [],
                'Motor Pompa' => [],
                'Utility'     => [],
                'AC'          => [],
                'Sipil'       => [],
            ];

            foreach ($wAgendas as $ag) {
                $cat = $this->normalizeJenisCategory($ag->jenis_mtc);
                if (!isset($plannedMachines[$cat])) {
                    continue; // Pure hanya ambil kategori yang sesuai (MHE, Motor Pompa, Utility, AC, Sipil)
                }

                $agYear = !empty($ag->tahun) ? (int)$ag->tahun : ($ag->tanggal ? (int)Carbon::parse($ag->tanggal)->year : (int)$wk['start']->year);
                $agMonth = !empty($ag->bulan) ? (int)$ag->bulan : ($ag->tanggal ? (int)Carbon::parse($ag->tanggal)->month : (int)$wk['start']->month);

                // Use mesin_id as primary key to group plans per machine
                if (!isset($plannedMachines[$cat][$ag->mesin_id])) {
                    $plannedMachines[$cat][$ag->mesin_id] = [
                        'mesin_id'   => $ag->mesin_id,
                        'nama_mesin' => trim(strtolower($ag->nama_mesin ?? '')),
                        'kode_mesin' => trim(strtolower($ag->kode_mesin ?? '')),
                        'paket'      => trim(strtolower($ag->paket ?? '')),
                        'tahun'      => $agYear,
                        'bulan'      => $agMonth,
                    ];
                }
            }

            $agendaCounts = array_fill_keys($units, 0);
            $completedCounts = array_fill_keys($units, 0);

            foreach ($units as $u) {
                $agendaCounts[$u] = count($plannedMachines[$u]);

                foreach ($plannedMachines[$u] as $agMesinId => $agInfo) {
                    $agYear  = $agInfo['tahun'];
                    $agMonth = $agInfo['bulan'];
                    $agNama  = $agInfo['nama_mesin'];
                    $agKode  = $agInfo['kode_mesin'];
                    $agPaket = $agInfo['paket'];

                    // Pass 1: Strict Machine Match + Paket Match
                    $isDone = false;
                    foreach ($parsedMains as $pm) {
                        if (in_array($pm['id'], $usedMainIds)) continue;

                        // Harus di bulan & tahun yang sama dengan jadwal agenda
                        if ($pm['year'] !== $agYear || $pm['month'] !== $agMonth) continue;

                        // Strict Machine Match:
                        $machineMatches = false;
                        if ($pm['mesin_id'] !== null && $pm['mesin_id'] === $agMesinId) {
                            $machineMatches = true;
                        } elseif ($agKode !== '' && strcasecmp($agKode, $pm['kode_mesin']) === 0) {
                            $machineMatches = true;
                        } elseif ($agNama !== '' && strcasecmp($agNama, $pm['nama_mesin']) === 0) {
                            $machineMatches = true;
                        } elseif ($agNama !== '' && $pm['area'] !== '' && strcasecmp($agNama, $pm['area']) === 0) {
                            $machineMatches = true;
                        }

                        if (!$machineMatches) continue;

                        // Match paket:
                        $pmPaket = trim(strtolower($pm['paket']));
                        $paketMatches = false;
                        if ($agPaket === '' || $pmPaket === '') {
                            $paketMatches = true;
                        } elseif ($agPaket === $pmPaket) {
                            $paketMatches = true;
                        } elseif ($pmPaket === 'maintenance' || $agPaket === 'maintenance') {
                            $paketMatches = true;
                        }

                        if ($paketMatches) {
                            $usedMainIds[] = $pm['id'];
                            $isDone = true;
                            break;
                        }
                    }

                    // Pass 2: Fallback ke realisasi mesin yang sama di bulan & tahun tersebut (sesuai Dashboard Agenda)
                    if (!$isDone) {
                        foreach ($parsedMains as $pm) {
                            if (in_array($pm['id'], $usedMainIds)) continue;
                            if ($pm['year'] !== $agYear || $pm['month'] !== $agMonth) continue;

                            $machineMatches = false;
                            if ($pm['mesin_id'] !== null && $pm['mesin_id'] === $agMesinId) {
                                $machineMatches = true;
                            } elseif ($agKode !== '' && strcasecmp($agKode, $pm['kode_mesin']) === 0) {
                                $machineMatches = true;
                            } elseif ($agNama !== '' && strcasecmp($agNama, $pm['nama_mesin']) === 0) {
                                $machineMatches = true;
                            } elseif ($agNama !== '' && $pm['area'] !== '' && strcasecmp($agNama, $pm['area']) === 0) {
                                $machineMatches = true;
                            }

                            if ($machineMatches) {
                                $usedMainIds[] = $pm['id'];
                                $isDone = true;
                                break;
                            }
                        }
                    }

                    if ($isDone) {
                        $completedCounts[$u]++;
                    }
                }
            }

            $weekPlannedData[$idx] = [];
            $weekCompletedData[$idx] = [];

            foreach ($units as $u) {
                $pVal = $agendaCounts[$u];
                $cVal = $completedCounts[$u];

                $weekPlannedData[$idx][$u] = $pVal;
                $weekCompletedData[$idx][$u] = $cVal;
                $totalPlannedPerUnit[$u] += $pVal;
                $totalCompletedPerUnit[$u] += $cVal;
                $totalPlannedOverall += $pVal;
                $totalCompletedOverall += $cVal;
            }
        }

        // Pass 2: Distribute percentage using Largest Remainder Method per Unit
        // This guarantees that the sum of stacked weeks matches targetTotalPct exactly and NEVER exceeds 100%
        $weeklyPercentages = []; // [$idx][$u] => float

        foreach ($units as $u) {
            $unitTotalPlanned = $totalPlannedPerUnit[$u];
            $unitTotalCompleted = $totalCompletedPerUnit[$u];

            if ($unitTotalPlanned <= 0) {
                foreach ($weeksList as $idx => $wk) {
                    $weeklyPercentages[$idx][$u] = 0.0;
                }
                continue;
            }

            $targetTotalPct = min(100.0, round(($unitTotalCompleted / $unitTotalPlanned) * 100, 1));

            $floors = [];
            $remainders = [];
            $sumFloors = 0.0;

            foreach ($weeksList as $idx => $wk) {
                $cVal = $weekCompletedData[$idx][$u];
                $exactPct = ($cVal / $unitTotalPlanned) * 100;
                $floorVal = floor($exactPct * 10) / 10;
                $floors[$idx] = $floorVal;
                $remainders[$idx] = $exactPct - $floorVal;
                $sumFloors += $floorVal;
            }

            $diffTenths = (int) round(($targetTotalPct - $sumFloors) * 10);
            if ($diffTenths > 0) {
                arsort($remainders);
                foreach (array_keys($remainders) as $idx) {
                    if ($diffTenths <= 0) break;
                    $floors[$idx] = round($floors[$idx] + 0.1, 1);
                    $diffTenths--;
                }
            } elseif ($diffTenths < 0) {
                asort($remainders);
                foreach (array_keys($remainders) as $idx) {
                    if ($diffTenths >= 0) break;
                    $floors[$idx] = max(0.0, round($floors[$idx] - 0.1, 1));
                    $diffTenths++;
                }
            }

            foreach ($weeksList as $idx => $wk) {
                $weeklyPercentages[$idx][$u] = $floors[$idx];
            }
        }

        // Pass 3: Assemble series for ApexCharts
        foreach ($weeksList as $idx => $wk) {
            $wShort = !empty($wk['short_label']) ? $wk['short_label'] : "W" . ($idx + 1);
            $wFull = (!empty($wk['short_label']) ? $wk['short_label'] . ' (' . $wk['label'] . ')' : $wk['label']);

            $pctData = [];
            $completedUnits = [];
            $plannedUnits = [];

            foreach ($units as $u) {
                $pctData[] = $weeklyPercentages[$idx][$u];
                $completedUnits[] = $weekCompletedData[$idx][$u];
                $plannedUnits[] = $weekPlannedData[$idx][$u];
            }

            $series[] = [
                'name'          => $wShort,
                'short_name'    => $wShort,
                'date_range'    => $wk['label'],
                'full_name'     => $wFull,
                'data'          => $pctData,
                'real_units'    => $completedUnits,
                'planned_units' => $plannedUnits,
                'color'         => $weekColors[$idx % count($weekColors)],
            ];
        }

        $overallRate = $totalPlannedOverall > 0
            ? min(100.0, round(($totalCompletedOverall / $totalPlannedOverall) * 100, 1))
            : 0.0;

        return [
            'kpi_completion_rate'   => $overallRate,
            'kpi_total_planned'     => $totalPlannedOverall,
            'kpi_total_completed'   => $totalCompletedOverall,
            'total_planned_by_unit' => $totalPlannedPerUnit,
            'total_completed_by_unit' => $totalCompletedPerUnit,
            'chart' => [
                'categories' => $units, // ['MHE', 'Motor Pompa', 'Utility', 'AC', 'Sipil']
                'series'     => $series,
            ],
        ];
    }

    /**
     * Normalize category to MHE, Motor Pompa, Utility, AC
     */
    private function normalizeJenisCategory($jenis): string
    {
        $jenis = trim($jenis ?? '');
        if (
            in_array($jenis, ['Diesel Engine', 'Electric Engine'])
        ) {
            return 'MHE';
        }
        if (stripos($jenis, 'Pompa') !== false || stripos($jenis, 'Pump') !== false) {
            return 'Motor Pompa';
        }
        if (stripos($jenis, 'Refrigerasi') !== false || strcasecmp($jenis, 'AC') === 0) {
            return 'AC';
        }
        if (strcasecmp($jenis, 'Utility') === 0 || stripos($jenis, 'Utility') !== false) {
            return 'Utility';
        }
        if (stripos($jenis, 'Sipil') !== false) {
            return 'Sipil';
        }
        return $jenis;
    }

    /**
     * Compute Breakdown data (Total maintenance with paket = 'Korektif')
     */
    private function getBreakdownData($startDate, $endDate, array $weeksList, string $filterType): array
    {
        $chartStart = count($weeksList) > 0 ? $weeksList[0]['start']->format('Y-m-d') : $startDate->format('Y-m-d');
        $chartEnd = count($weeksList) > 0 ? end($weeksList)['end']->format('Y-m-d') : $endDate->format('Y-m-d');

        // Query strictly records where paket is 'Korektif' with machine relationships
        $korektifRecords = MtcMainModel::with([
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
        ])
            ->whereRaw("LOWER(TRIM(COALESCE(paket, ''))) LIKE '%korektif%'")
            ->whereBetween('tanggal', [$chartStart, $chartEnd])
            ->get();

        $chartCategories = [];
        $dateRanges = [];
        $categoryDetails = [];
        $seriesBreakdown = [];
        $totalPeriodBreakdowns = 0;
        $selectedWeekBreakdowns = 0;
        $selectedWeekRecords = collect([]);

        foreach ($weeksList as $idx => $wk) {
            $wStart = $wk['start']->format('Y-m-d');
            $wEnd = $wk['end']->format('Y-m-d');
            $wShort = !empty($wk['short_label']) ? $wk['short_label'] : $wk['key'];
            $chartCategories[] = $wShort;
            $dateRanges[] = $wk['label'];
            $categoryDetails[] = !empty($wk['display']) ? $wk['display'] : "{$wShort} ({$wk['label']})";

            $wRecords = $korektifRecords->filter(function ($item) use ($wStart, $wEnd) {
                $t = is_string($item->tanggal) ? substr($item->tanggal, 0, 10) : ($item->tanggal ? Carbon::parse($item->tanggal)->format('Y-m-d') : null);
                return $t >= $wStart && $t <= $wEnd;
            });

            $realCount = $wRecords->count();
            $seriesBreakdown[] = $realCount;
            $totalPeriodBreakdowns += $realCount;

            if (!empty($wk['is_selected'])) {
                $selectedWeekBreakdowns = $realCount;
                $selectedWeekRecords = $wRecords;
            }
        }

        // For weekly filter, KPI displays the breakdown of the selected week; for monthly/custom, total of period
        $kpiBreakdowns = ($filterType === 'weekly') ? $selectedWeekBreakdowns : $totalPeriodBreakdowns;
        $kpiRecords = ($filterType === 'weekly') ? $selectedWeekRecords : $korektifRecords->filter(function ($item) use ($startDate, $endDate) {
            $tStart = $startDate->format('Y-m-d');
            $tEnd = $endDate->format('Y-m-d');
            $t = is_string($item->tanggal) ? substr($item->tanggal, 0, 10) : ($item->tanggal ? Carbon::parse($item->tanggal)->format('Y-m-d') : null);
            return $t >= $tStart && $t <= $tEnd;
        });

        // Summary Breakdown per Jenis MTC (Total seluruh chart)
        $breakdownByJenis = [
            'mhe'     => 0,
            'pompa'   => 0,
            'utility' => 0,
            'ac'      => 0,
            'sipil'   => 0,
        ];
        foreach ($korektifRecords as $rec) {
            $cat = $this->normalizeJenisCategory($rec->jenis_mtc ?? '');
            if ($cat === 'MHE') $breakdownByJenis['mhe']++;
            elseif ($cat === 'Motor Pompa') $breakdownByJenis['pompa']++;
            elseif ($cat === 'Utility') $breakdownByJenis['utility']++;
            elseif ($cat === 'AC') $breakdownByJenis['ac']++;
            elseif ($cat === 'Sipil') $breakdownByJenis['sipil']++;
        }

        return [
            'kpi_breakdowns' => $kpiBreakdowns,
            'kpi_records' => $kpiRecords,
            'total_breakdowns' => $totalPeriodBreakdowns,
            'records' => $korektifRecords,
            'chart' => [
                'categories' => $chartCategories,
                'date_ranges' => $dateRanges,
                'category_details' => $categoryDetails,
                'series' => [
                    [
                        'name' => 'Breakdown Frequency',
                        'data' => $seriesBreakdown,
                        'color' => '#f43f5e', // Crimson Rose
                    ],
                ],
                'by_jenis' => $breakdownByJenis,
                'target' => 5,
            ],
        ];
    }

    /**
     * Compute Downtime data: jam mulai sampai jam selesai dari paket korektif
     * Rumus Downtime persentase: Total jam korektif / 624 * 100
     * Target < 2% dari 624 jam
     * Catatan: Mesin yang memiliki backup unit (has_backup = true) TIDAK dihitung sebagai Downtime Lost
     */
    private function getDowntimeData(array $breakdownData, array $weeksList, float $operatingHours, string $filterType): array
    {
        $chartCategories = [];
        $dateRanges = [];
        $categoryDetails = [];
        $seriesDowntimePct = [];
        $seriesDowntimeHours = [];
        $seriesBackupHours = [];
        $totalDowntimeHours = 0;
        $totalBackupHours = 0;
        $selectedWeekHours = 0;
        $selectedWeekPct = 0;

        $targetPct = 2.0;
        $baseHours = 624.0; // Rumus resmi perusahaan: Total jam korektif / 624 * 100

        foreach ($weeksList as $idx => $wk) {
            $wShort = !empty($wk['short_label']) ? $wk['short_label'] : $wk['key'];
            $chartCategories[] = $wShort;
            $dateRanges[] = $wk['label'];
            $categoryDetails[] = !empty($wk['display']) ? $wk['display'] : "{$wShort} ({$wk['label']})";

            $wRecords = $breakdownData['records']->filter(function ($item) use ($wk) {
                $wStart = $wk['start']->format('Y-m-d');
                $wEnd = $wk['end']->format('Y-m-d');
                $t = is_string($item->tanggal) ? substr($item->tanggal, 0, 10) : ($item->tanggal ? Carbon::parse($item->tanggal)->format('Y-m-d') : null);
                return $t >= $wStart && $t <= $wEnd;
            });

            $weekHours = 0;
            $weekBackupHours = 0;
            $nonBackupCount = 0;

            foreach ($wRecords as $rec) {
                $mInfo = $this->resolveMachineInfo($rec);
                $isBackup = !empty($mInfo['has_backup']);

                $durHours = 0;
                if (!empty($rec->waktu_mulai) && !empty($rec->waktu_selesai)) {
                    $startT = Carbon::parse($rec->waktu_mulai);
                    $endT = Carbon::parse($rec->waktu_selesai);
                    $durHours = max(0.1, $startT->diffInMinutes($endT) / 60);
                } else {
                    $durHours = 1.5; // fallback estimasi jika waktu tidak diisi
                }

                if ($isBackup) {
                    // Mesin memiliki backup di area: perbaikan tidak mematikan lini / bukan downtime lost
                    $weekBackupHours += $durHours;
                } else {
                    $nonBackupCount++;
                    $weekHours += $durHours;
                }
            }

            // If there were non-backup breakdown records but waktu_mulai/waktu_selesai was not filled, estimate 1.5h per event
            if ($nonBackupCount > 0 && $weekHours === 0) {
                $weekHours = $this->roundDown($nonBackupCount * 1.5, 1);
            }

            // Rumus Downtime persentase: Total jam korektif / 624 * 100
            $pct = round(($weekHours / $baseHours) * 100, 2);

            $seriesDowntimeHours[] = $this->roundDown($weekHours, 1);
            $seriesBackupHours[] = $this->roundDown($weekBackupHours, 1);
            $seriesDowntimePct[] = $pct;
            $totalDowntimeHours += $weekHours;
            $totalBackupHours += $weekBackupHours;

            if (!empty($wk['is_selected'])) {
                $selectedWeekHours = $this->roundDown($weekHours, 1);
                $selectedWeekPct = $pct;
            }
        }

        // Overall Downtime persentase: Total jam korektif / baseHours * 100
        $kpiBaseHours = ($filterType === 'yearly') ? (624.0 * 12) : $baseHours;
        $kpiHours = ($filterType === 'weekly') ? $selectedWeekHours : $this->roundDown($totalDowntimeHours, 1);
        $kpiPct   = round(($kpiHours / $kpiBaseHours) * 100, 2);
        $overallPct = round(($totalDowntimeHours / $kpiBaseHours) * 100, 2);

        // Summary Downtime Lost per Jenis MTC (Total seluruh chart -> Persentase & Jam)
        $downtimeByJenisHours = [
            'mhe'     => 0.0,
            'pompa'   => 0.0,
            'utility' => 0.0,
            'ac'      => 0.0,
            'sipil'   => 0.0,
        ];
        $targetDtRecords = $breakdownData['records'];

        foreach ($targetDtRecords as $rec) {
            $mInfo = $this->resolveMachineInfo($rec);
            if (!empty($mInfo['has_backup'])) {
                continue; // Mesin memiliki backup di area: bukan downtime lost
            }
            $durHours = 0;
            if (!empty($rec->waktu_mulai) && !empty($rec->waktu_selesai)) {
                $startT = Carbon::parse($rec->waktu_mulai);
                $endT = Carbon::parse($rec->waktu_selesai);
                $durHours = max(0.1, $startT->diffInMinutes($endT) / 60);
            } else {
                $durHours = 1.5;
            }
            $cat = $this->normalizeJenisCategory($rec->jenis_mtc ?? '');
            if ($cat === 'MHE') $downtimeByJenisHours['mhe'] += $durHours;
            elseif ($cat === 'Motor Pompa') $downtimeByJenisHours['pompa'] += $durHours;
            elseif ($cat === 'Utility') $downtimeByJenisHours['utility'] += $durHours;
            elseif ($cat === 'AC') $downtimeByJenisHours['ac'] += $durHours;
            elseif ($cat === 'Sipil') $downtimeByJenisHours['sipil'] += $durHours;
        }
        $downtimeByJenisPct = [];
        foreach ($downtimeByJenisHours as $k => $v) {
            $downtimeByJenisHours[$k] = $this->roundDown($v, 1);
            $downtimeByJenisPct[$k]   = round(($v / $kpiBaseHours) * 100, 2);
        }

        return [
            'kpi_downtime_hours' => $kpiHours,
            'kpi_downtime_percentage' => $kpiPct,
            'total_downtime_hours' => $this->roundDown($totalDowntimeHours, 1),
            'total_downtime_percentage' => $overallPct,
            'total_backup_hours' => $this->roundDown($totalBackupHours, 1),
            'avg_percentage' => $overallPct,
            'chart' => [
                'categories' => $chartCategories,
                'date_ranges' => $dateRanges,
                'category_details' => $categoryDetails,
                'series' => [
                    [
                        'name' => 'Downtime (%)',
                        'data' => $seriesDowntimePct,
                        'color' => '#10b981', // Mint Emerald
                    ],
                ],
                'hours_series' => $seriesDowntimeHours,
                'backup_hours_series' => $seriesBackupHours,
                'by_jenis' => $downtimeByJenisPct,
                'by_jenis_hours' => $downtimeByJenisHours,
                'target' => $targetPct,
                'average' => $overallPct,
            ],
        ];
    }

    /**
     * Helper pembulatan ke bawah (round down) untuk seluruh perhitungan jam (MTBF, MTTR, Downtime Jam).
     */
    private function roundDown(float $value, int $precision = 0): float
    {
        $factor = pow(10, $precision);
        return floor($value * $factor + 1e-9) / $factor;
    }

    /**
     * Helper hitung durasi perbaikan aktual satu record korektif (dalam jam)
     * Tidak mengecualikan mesin ber-backup (digunakan untuk MTTR & MTBF).
     */
    private function computeRecordRepairHours($rec): float
    {
        if (!empty($rec->waktu_mulai) && !empty($rec->waktu_selesai)) {
            $tDate = $rec->tanggal ? Carbon::parse($rec->tanggal)->format('Y-m-d') : date('Y-m-d');
            $tDateEnd = !empty($rec->tanggal_selesai) ? Carbon::parse($rec->tanggal_selesai)->format('Y-m-d') : $tDate;
            $startT = Carbon::parse($tDate . ' ' . $rec->waktu_mulai);
            $endT = Carbon::parse($tDateEnd . ' ' . $rec->waktu_selesai);
            if ($endT->lessThan($startT)) {
                $endT->addDay();
            }
            return max(0.1, $startT->diffInMinutes($endT) / 60);
        }

        return 1.5; // fallback estimasi jika waktu tidak diisi
    }

    /**
     * Compute MTTR: rata-rata durasi perbaikan (waktu mulai s/d waktu selesai)
     * Catatan: Semua korektif tetap dihitung termasuk mesin yang memiliki backup unit
     * (pengecualian backup hanya berlaku untuk Downtime Lost).
     */
    private function getMttrData(array $breakdownData, float $downtimeHours = 0.0): array
    {
        $kpiRecords = $breakdownData['kpi_records'] ?? collect([]);
        $breakdowns = $kpiRecords->count();
        if ($breakdowns <= 0) {
            return [
                'value' => 0.0,
            ];
        }

        $totalRepairHours = 0.0;
        foreach ($kpiRecords as $rec) {
            $totalRepairHours += $this->computeRecordRepairHours($rec);
        }

        $mttr = $this->roundDown($totalRepairHours / $breakdowns, 1);
        return [
            'value' => (float) max(0.1, $mttr),
        ];
    }

    /**
     * Compute MTBF for KPI Card:
     * Average of unit MTBFs across all machines involved in the period (excluding Off).
     * If machine has no Korektif in the period -> MTBF = 624 full.
     * If machine has Korektif -> (624 - total MTTR/downtime unit) / berapa kali korektif unit itu.
     */
    private function getMtbfData($records = null, float $baseHours = 624.0): array
    {
        $avgMtbf = $this->computeAverageMtbf($records, $baseHours);

        return [
            'value' => (int) $this->roundDown($avgMtbf, 0),
        ];
    }

    /**
     * Helper to compute average MTBF across all machines (excluding Off and Sipil):
     * Unit MTBF:
     * - If machine has no Korektif -> 624 full
     * - If machine has Korektif -> max(0, 624 - total downtime) / freq
     * Overall = Average of unit MTBFs
     */
    private function computeAverageMtbf($records, float $baseHours = 624.0): float
    {
        if (!$records || $records->count() === 0) {
            return $baseHours;
        }

        $machinesGrouped = [];

        foreach ($records as $rec) {
            $mInfo = $this->resolveMachineInfo($rec);
            $mKey = $mInfo['key'];

            if (!isset($machinesGrouped[$mKey])) {
                $machinesGrouped[$mKey] = [
                    'freq' => 0,
                    'downtime' => 0.0,
                ];
            }

            $isKorektif = !empty($rec->paket) && stripos(trim($rec->paket), 'korektif') !== false;
            if ($isKorektif) {
                $durationHours = 0;
                if (!empty($rec->waktu_mulai) && !empty($rec->waktu_selesai)) {
                    $tDate = $rec->tanggal ? Carbon::parse($rec->tanggal)->format('Y-m-d') : date('Y-m-d');
                    $tDateEnd = !empty($rec->tanggal_selesai) ? Carbon::parse($rec->tanggal_selesai)->format('Y-m-d') : $tDate;
                    $startT = Carbon::parse($tDate . ' ' . $rec->waktu_mulai);
                    $endT = Carbon::parse($tDateEnd . ' ' . $rec->waktu_selesai);
                    if ($endT->lessThan($startT)) {
                        $endT->addDay();
                    }
                    $durationHours = max(0.1, $startT->diffInMinutes($endT) / 60);
                } else {
                    $durationHours = 1.5;
                }

                $machinesGrouped[$mKey]['freq'] += 1;
                $machinesGrouped[$mKey]['downtime'] += $durationHours;
            }
        }

        if (empty($machinesGrouped)) {
            return $baseHours;
        }

        $unitMtbfs = [];
        foreach ($machinesGrouped as $m) {
            if ($m['freq'] > 0) {
                $unitMtbfs[] = max(0, $baseHours - $m['downtime']) / $m['freq'];
            } else {
                $unitMtbfs[] = $baseHours; // Jika mesin ini ga pernah ada korektif maka jadikan 624 full
            }
        }

        return count($unitMtbfs) > 0 ? (array_sum($unitMtbfs) / count($unitMtbfs)) : $baseHours;
    }

    /**
     * Maintenance Cost Data - Real calculation based on mtc_penggantian_material
     * and pricing from mtc_master_material
     */
    private function getCostMaintenanceData($startDate, $endDate, array $weeksList, string $filterType): array
    {
        $chartStart = count($weeksList) > 0 ? $weeksList[0]['start']->format('Y-m-d') : $startDate->format('Y-m-d');
        $chartEnd = count($weeksList) > 0 ? end($weeksList)['end']->format('Y-m-d') : $endDate->format('Y-m-d');

        // Fetch replacement materials in chart range joined with main and master material
        $replacementItems = MtcPenggantianMaterialModel::with([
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
            'masterMaterial'
        ])
            ->whereHas('main', function ($q) use ($chartStart, $chartEnd) {
                $q->whereBetween('tanggal', [$chartStart, $chartEnd]);
            })
            ->where('qty', '>', 0)
            ->get();

        $units = ['MHE', 'Motor Pompa', 'Utility', 'AC', 'Sipil'];
        $weekColors = ['#38bdf8', '#10b981', '#f59e0b', '#a855f7', '#06b6d4', '#ec4899', '#6366f1', '#eab308', '#14b8a6', '#f97316', '#8b5cf6', '#0ea5e9'];
        $series = [];

        $chartCategories = [];
        $dateRanges = [];
        $categoryDetails = [];

        $totalSpareparts = 0;
        $selectedWeekTotal = 0;

        foreach ($weeksList as $idx => $wk) {
            $wShort = !empty($wk['short_label']) ? $wk['short_label'] : "W" . ($idx + 1);
            $wFull = (!empty($wk['short_label']) ? $wk['short_label'] . ' (' . $wk['label'] . ')' : $wk['label']);
            $wStart = $wk['start']->format('Y-m-d');
            $wEnd = $wk['end']->format('Y-m-d');

            $chartCategories[] = $wShort;
            $dateRanges[] = $wk['label'];
            $categoryDetails[] = !empty($wk['display']) ? $wk['display'] : "{$wShort} ({$wk['label']})";

            $wItems = $replacementItems->filter(function ($item) use ($wStart, $wEnd) {
                if (!$item->main || empty($item->main->tanggal)) return false;
                $t = is_string($item->main->tanggal) ? substr($item->main->tanggal, 0, 10) : Carbon::parse($item->main->tanggal)->format('Y-m-d');
                return $t >= $wStart && $t <= $wEnd;
            });

            $weekCostPerCat = array_fill_keys($units, 0.0);
            $weekTotal = 0.0;

            foreach ($wItems as $item) {
                if (!$item->main) continue;

                $mInfo = $this->resolveMachineInfo($item->main);

                // Filter hanya mesin dari departemen ENG / Engineering
                $deptToCheck = $mInfo['dept'] ?? ($item->main->departemen ?? null);
                if (!$this->isEngineeringDept($deptToCheck)) {
                    continue;
                }

                $cost = floatval($item->total_harga);
                if ($cost <= 0) {
                    $unitPrice = floatval($item->harga_satuan);
                    if ($unitPrice <= 0 && $item->masterMaterial) {
                        $unitPrice = floatval($item->masterMaterial->harga);
                    }
                    $cost = floatval($item->qty) * $unitPrice;
                }

                $cat = $this->normalizeJenisCategory($item->main->jenis_mtc ?? '');
                if (isset($weekCostPerCat[$cat])) {
                    $weekCostPerCat[$cat] += $cost;
                }
                $weekTotal += $cost;
            }

            $unitCostMillions = [];
            foreach ($units as $u) {
                $unitCostMillions[] = round($weekCostPerCat[$u] / 1000000, 2);
            }

            $series[] = [
                'name'       => $wShort,
                'short_name' => $wShort,
                'date_range' => $wk['label'],
                'full_name'  => $wFull,
                'data'       => $unitCostMillions,
                'color'      => $weekColors[$idx % count($weekColors)],
            ];

            $totalSpareparts += $weekTotal;

            if (!empty($wk['is_selected'])) {
                $selectedWeekTotal = $weekTotal;
            }
        }

        $totalPeriodCost = $totalSpareparts;
        // In weekly filter, KPI displays selected week cost; in monthly/custom, total of period
        $kpiCost = ($filterType === 'weekly' && $selectedWeekTotal > 0) ? $selectedWeekTotal : $totalPeriodCost;

        $monthlyBudget = 95000000.0; // 95 Juta IDR budget limit
        if ($filterType === 'yearly') {
            $budgetLimit = $monthlyBudget * 12; // 1,140,000,000 IDR (1.14 Miliar)
            $budgetFormatted = '1.140 Jt';
        } elseif ($filterType === 'weekly') {
            $budgetLimit = $monthlyBudget / 4;
            $budgetFormatted = '23.8 Jt (W)';
        } else {
            $budgetLimit = $monthlyBudget;
            $budgetFormatted = '95.0 Jt';
        }
        $budgetUtil = $budgetLimit > 0 ? round(($kpiCost / $budgetLimit) * 100, 1) : 0;

        $kpiCostM = round($kpiCost / 1000000, 2);
        $totalCostFormatted = ($kpiCostM >= 1.0)
            ? 'IDR ' . number_format($kpiCostM, 1, ',', '.') . ' Jt'
            : ($kpiCost > 0 ? 'IDR ' . number_format($kpiCostM, 2, ',', '.') . ' Jt' : 'IDR 0,0 Jt');

        return [
            'total_cost' => $kpiCost,
            'total_cost_formatted' => $totalCostFormatted,
            'budget_formatted' => $budgetFormatted,
            'budget_utilization' => $budgetUtil,
            'chart' => [
                'categories' => $units, // ['MHE', 'Motor Pompa', 'Utility', 'AC', 'Sipil']
                'date_ranges' => $dateRanges,
                'category_details' => $categoryDetails,
                'series' => $series,
            ],
        ];
    }

    /**
     * Helper to resolve machine info from a MtcMainModel instance
     */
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
            default                        => null
        };

        $machineKey  = 'unknown';
        $machineName = '-';
        $machineCode = '-';
        $location    = $main->lokasi ?? $main->area ?? '-';
        $hasBackup   = false;
        $backupNotes = null;
        $dept        = null;

        if ($rel && $main->$rel && $main->$rel->mesin) {
            $mObj        = $main->$rel->mesin;
            $machineKey  = "mesin_{$mObj->id}";
            $machineName = $mObj->nama_mesin;
            $machineCode = $mObj->kode_mesin ?? '-';
            $location    = $mObj->lokasi ?? $mObj->dept ?? $location;
            $hasBackup   = (bool) ($mObj->has_backup ?? false);
            $backupNotes = $mObj->backup_notes ?? null;
            $dept        = $mObj->dept ?? null;
        } elseif (in_array($main->jenis_mtc, ['Electric Engine', 'Diesel Engine'])) {
            $machineKey  = "main_" . $main->id;
            $machineName = $main->area ? "Unit: {$main->area}" : ($main->jenis_mtc . ' #' . $main->id);
            $machineCode = '-';
        } elseif ($main->jenis_mtc === 'Battery' && $main->battery) {
            $machineKey  = "battery_" . ($main->battery->id ?? $main->id);
            $machineName = 'Unit: ' . ($main->battery->no_unit ?? '-') . ' (Seri: ' . ($main->battery->no_seri ?? '-') . ')';
            $machineCode = 'BATTERY';
        } elseif (stripos((string) ($main->jenis_mtc ?? ''), 'Sipil') !== false) {
            $areaVal     = $main->area ?? 'Umum';
            $machineKey  = "sipil_" . strtolower(trim($areaVal));
            $machineName = 'Sipil: ' . $areaVal;
            $machineCode = 'SIPIL';
        } else {
            $machineKey  = "main_" . $main->id;
            $machineName = $main->area ? "Area: {$main->area}" : ($main->jenis_mtc ? $main->jenis_mtc . ' #' . $main->id : 'Mesin #' . $main->id);
            $machineCode = '-';
        }

        // Fallback matching by name or code if dept or hasBackup is not yet resolved
        static $masterMesinMap = null;
        if ($masterMesinMap === null) {
            $masterMesinMap = [];
            $allM = DB::table('mtc_master_mesin')->select('id', 'nama_mesin', 'kode_mesin', 'has_backup', 'backup_notes', 'dept')->get();
            foreach ($allM as $mm) {
                $itemData = [
                    'id'         => $mm->id,
                    'has_backup' => (bool)$mm->has_backup,
                    'notes'      => $mm->backup_notes,
                    'dept'       => $mm->dept,
                ];
                if ($mm->nama_mesin) $masterMesinMap[trim(strtolower($mm->nama_mesin))] = $itemData;
                if ($mm->kode_mesin) $masterMesinMap[trim(strtolower($mm->kode_mesin))] = $itemData;
            }
        }

        if (!empty($main->area)) {
            $target = trim(strtolower($main->area));
            if (isset($masterMesinMap[$target])) {
                if (!$hasBackup) {
                    $hasBackup   = $masterMesinMap[$target]['has_backup'];
                    $backupNotes = $masterMesinMap[$target]['notes'];
                }
                if (empty($dept)) {
                    $dept = $masterMesinMap[$target]['dept'];
                }
            }
        }

        if (empty($dept) && !empty($main->departemen)) {
            $dept = $main->departemen;
        }

        return [
            'key'          => $machineKey,
            'nama_mesin'   => $machineName,
            'kode_mesin'   => $machineCode,
            'area'         => $location ?: '-',
            'has_backup'   => $hasBackup,
            'backup_notes' => $backupNotes,
            'dept'         => $dept,
        ];
    }

    /**
     * Cek apakah departemen mesin adalah ENG / Engineering
     */
    private function isEngineeringDept(?string $dept): bool
    {
        if (empty($dept)) {
            return false;
        }
        $d = strtoupper(trim($dept));
        return in_array($d, ['ENG', 'ENGINEERING']);
    }

    /**
     * Top Machines Analytics: Top Mesin MTBF, Top MTTR Terlama, Top Cost Tertinggi
     * Real calculation based on all machines in mtc_main (excluding Off)
     */
    private function getTopMachinesAnalytics($startDate, $endDate, float $operatingHours = 624): array
    {
        // 1. Ambil semua data selain Off dalam rentang waktu filter
        $activeRecords = MtcMainModel::with([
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
        ])
            ->whereBetween('tanggal', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
            ->where(function ($q) {
                $q->whereNull('paket')->orWhereRaw("LOWER(TRIM(paket)) != 'off'");
            })
            ->get();

        $machinesGrouped = [];

        foreach ($activeRecords as $rec) {
            $mInfo = $this->resolveMachineInfo($rec);
            $mKey = $mInfo['key'];

            if (!isset($machinesGrouped[$mKey])) {
                $cat = $this->normalizeJenisCategory($rec->jenis_mtc);
                $machinesGrouped[$mKey] = [
                    'nama_mesin'     => $mInfo['nama_mesin'],
                    'kode_mesin'     => $mInfo['kode_mesin'],
                    'area'           => $cat,
                    'has_backup'     => !empty($mInfo['has_backup']),
                    'backup_notes'   => $mInfo['backup_notes'] ?? null,
                    'breakdown_freq' => 0,
                    'total_downtime' => 0.0,
                    'keterangan'     => [],
                ];
            }

            $isKorektif = !empty($rec->paket) && stripos(trim($rec->paket), 'korektif') !== false;
            if ($isKorektif) {
                // Hitung durasi perbaikan dari waktu_mulai s.d. waktu_selesai
                $durationHours = 0;
                if (!empty($rec->waktu_mulai) && !empty($rec->waktu_selesai)) {
                    $tDate = $rec->tanggal ? Carbon::parse($rec->tanggal)->format('Y-m-d') : date('Y-m-d');
                    $tDateEnd = !empty($rec->tanggal_selesai) ? Carbon::parse($rec->tanggal_selesai)->format('Y-m-d') : $tDate;
                    $startT = Carbon::parse($tDate . ' ' . $rec->waktu_mulai);
                    $endT = Carbon::parse($tDateEnd . ' ' . $rec->waktu_selesai);
                    if ($endT->lessThan($startT)) {
                        $endT->addDay();
                    }
                    $durationHours = max(0.1, $startT->diffInMinutes($endT) / 60);
                } else {
                    $durationHours = 1.5; // fallback estimasi jika waktu tidak diisi
                }

                $kendala = trim($rec->keterangan ?: ($rec->korektif ?: ''));

                $machinesGrouped[$mKey]['breakdown_freq'] += 1;
                $machinesGrouped[$mKey]['total_downtime'] += $durationHours;
                if ($kendala && !in_array($kendala, $machinesGrouped[$mKey]['keterangan'])) {
                    $machinesGrouped[$mKey]['keterangan'][] = $kendala;
                }
            }
        }

        // Kalkulasi MTBF & MTTR per mesin
        $evaluatedMachines = [];
        $baseHours = max(1, $operatingHours);

        foreach ($machinesGrouped as $key => $m) {
            $freq = $m['breakdown_freq'];
            $downtime = $m['total_downtime'];

            if ($freq > 0) {
                $mttr = $this->roundDown($downtime / $freq, 1);
                // Rumus MTBF unit: (624 - total MTTR / total downtime unit) / berapa kali korektif dari unit itu (round down)
                $mtbf = (int) $this->roundDown(max(0, $baseHours - $downtime) / $freq, 0);
                $ket = !empty($m['keterangan']) ? implode(', ', $m['keterangan']) : 'Perbaikan Kerusakan Korektif';
            } else {
                $mttr = 0.0;
                $mtbf = (int) $baseHours; // Jika mesin ini ga pernah ada Korektif maka jadikan 624 full
                $ket = 'Beroperasi Normal (Tanpa Korektif)';
            }

            $evaluatedMachines[] = [
                'nama_mesin'     => $m['nama_mesin'],
                'kode_mesin'     => $m['kode_mesin'],
                'area'           => $m['area'],
                'breakdown_freq' => $freq,
                'total_downtime' => $this->roundDown($downtime, 1),
                'nilai_mtbf'     => (int) $mtbf,
                'rata_mttr'      => (float) $mttr,
                'keterangan'     => $ket,
            ];
        }

        // 1. Top Mesin MTBF (Urut dari nilai terendah dulu / paling kritis)
        $sortedByMtbf = collect($evaluatedMachines)
            ->sortBy([
                ['nilai_mtbf', 'asc'],
                ['breakdown_freq', 'desc'],
            ])
            ->values();

        $topMtbf = [];
        foreach ($sortedByMtbf as $idx => $item) {
            $mtbfVal = $item['nilai_mtbf'];
            $status = $mtbfVal < 612 ? 'Critical' : 'Optimal';
            $statusColor = $mtbfVal < 612 ? 'danger' : 'success';

            $topMtbf[] = [
                'rank'           => $idx + 1,
                'nama_mesin'     => $item['nama_mesin'],
                'kode_mesin'     => $item['kode_mesin'],
                'area'           => $item['area'],
                'nilai_mtbf'     => $mtbfVal,
                'breakdown_freq' => $item['breakdown_freq'],
                'status'         => $status,
                'status_color'   => $statusColor,
            ];
        }

        // 2. Top MTTR Terlama (Urut dari nilai terbesar, hanya mesin yang pernah korektif / rusak)
        $sortedByMttr = collect($evaluatedMachines)
            ->filter(fn($x) => $x['breakdown_freq'] > 0)
            ->sortByDesc('rata_mttr')
            ->values();

        $topMttr = [];
        foreach ($sortedByMttr as $idx => $item) {
            $mttrVal = $item['rata_mttr'];
            $status = $mttrVal > 5.0 ? 'Critical' : ($mttrVal > 3.0 ? 'Warning' : 'Optimal');
            $statusColor = $mttrVal > 5.0 ? 'danger' : ($mttrVal > 3.0 ? 'warning' : 'success');

            $topMttr[] = [
                'rank'         => $idx + 1,
                'nama_mesin'   => $item['nama_mesin'],
                'kode_mesin'   => $item['kode_mesin'],
                'area'         => $item['area'],
                'rata_mttr'    => $mttrVal,
                'keterangan'   => $item['keterangan'],
                'status'       => $status,
                'status_color' => $statusColor,
            ];
        }

        // 3. Top Cost Tertinggi (Budget Impact - Real calculation from mtc_penggantian_material)
        $costRecords = MtcPenggantianMaterialModel::with([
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
            ->whereHas('main', function ($q) use ($startDate, $endDate) {
                $q->whereBetween('tanggal', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);
            })
            ->where('qty', '>', 0)
            ->get();

        $masterMids = $costRecords->pluck('mid')->filter()->unique();
        $masterMaterials = MtcMasterMaterialModel::whereIn('mid', $masterMids)->get()->keyBy('mid');

        $machineCosts = [];
        $grandTotalCost = 0;

        foreach ($costRecords as $rec) {
            if (!$rec->main) continue;
            $mInfo = $this->resolveMachineInfo($rec->main);

            // Filter hanya mesin dari departemen ENG / Engineering
            $deptToCheck = $mInfo['dept'] ?? ($rec->main->departemen ?? null);
            if (!$this->isEngineeringDept($deptToCheck)) {
                continue;
            }

            $mKey = $mInfo['key'];

            $cost = floatval($rec->total_harga);
            if ($cost <= 0) {
                $unitPrice = floatval($rec->harga_satuan);
                if ($unitPrice <= 0 && !empty($rec->mid) && isset($masterMaterials[$rec->mid])) {
                    $unitPrice = floatval($masterMaterials[$rec->mid]->harga);
                }
                $cost = floatval($rec->qty) * $unitPrice;
            }

            if (!isset($machineCosts[$mKey])) {
                $machineCosts[$mKey] = [
                    'nama_mesin' => $mInfo['nama_mesin'],
                    'kode_mesin' => $mInfo['kode_mesin'],
                    'area'       => $mInfo['area'],
                    'total_cost' => 0.0,
                    'spareparts' => [],
                ];
            }

            $machineCosts[$mKey]['total_cost'] += $cost;
            $grandTotalCost += $cost;
            if (!empty($rec->deskripsi) && !in_array($rec->deskripsi, $machineCosts[$mKey]['spareparts'])) {
                $machineCosts[$mKey]['spareparts'][] = $rec->deskripsi;
            }
        }

        $sortedByCost = collect($machineCosts)->sortByDesc('total_cost')->values()->take(5);

        $topCost = [];
        foreach ($sortedByCost as $idx => $item) {
            $mCost = $item['total_cost'];
            $pct = $grandTotalCost > 0 ? round(($mCost / $grandTotalCost) * 100, 1) : 0;
            $fmtCost = $mCost >= 1000000
                ? 'IDR ' . number_format($mCost / 1000000, 1, ',', '.') . ' Jt'
                : 'IDR ' . number_format($mCost / 1000000, 2, ',', '.') . ' Jt';

            $topCost[] = [
                'rank'                 => $idx + 1,
                'nama_mesin'           => $item['nama_mesin'],
                'kode_mesin'           => $item['kode_mesin'],
                'area'                 => $item['area'],
                'total_cost'           => $mCost,
                'total_cost_formatted' => $fmtCost,
                'persentase'           => $pct,
                'sparepart'            => !empty($item['spareparts']) ? implode(', ', array_slice($item['spareparts'], 0, 2)) : '-',
            ];
        }

        // All active machines representation for correlation
        $allActiveMachines = [
            ['name' => 'Conveyor Line 3', 'area' => 'MHE', 'mtbf' => 45, 'mttr' => 4.2],
            ['name' => 'Pompa Utama Air Bersih', 'area' => 'Motor Pompa', 'mtbf' => 72, 'mttr' => 3.1],
            ['name' => 'Chiller Unit 02', 'area' => 'Utility', 'mtbf' => 95, 'mttr' => 4.5],
            ['name' => 'Robot Welding R-4', 'area' => 'MHE', 'mtbf' => 140, 'mttr' => 8.5],
            ['name' => 'Compressor Utama 01', 'area' => 'Utility', 'mtbf' => 180, 'mttr' => 6.2],
            ['name' => 'AHU Produksi B', 'area' => 'Utility', 'mtbf' => 210, 'mttr' => 5.0],
            ['name' => 'Forklift Electric 04', 'area' => 'MHE', 'mtbf' => 260, 'mttr' => 2.3],
            ['name' => 'Motor Pompa Booster 01', 'area' => 'Motor Pompa', 'mtbf' => 310, 'mttr' => 1.8],
            ['name' => 'Genset Caterpillar 500kVA', 'area' => 'Utility', 'mtbf' => 380, 'mttr' => 3.5],
            ['name' => 'Compressor GA37', 'area' => 'Utility', 'mtbf' => 420, 'mttr' => 2.1],
            ['name' => 'AC Split Office Lt 2', 'area' => 'AC', 'mtbf' => 480, 'mttr' => 1.5],
            ['name' => 'Hydraulic Press 1000T', 'area' => 'MHE', 'mtbf' => 520, 'mttr' => 3.8],
            ['name' => 'Cooling Tower Unit 03', 'area' => 'Utility', 'mtbf' => 560, 'mttr' => 1.9],
            ['name' => 'Motor Pompa Transfer 02', 'area' => 'Motor Pompa', 'mtbf' => 610, 'mttr' => 1.4],
            ['name' => 'Linde Reach Truck RT-02', 'area' => 'MHE', 'mtbf' => 650, 'mttr' => 2.0],
            ['name' => 'AC Central Produksi', 'area' => 'AC', 'mtbf' => 700, 'mttr' => 1.2],
        ];

        return [
            'top_mtbf' => $topMtbf,
            'top_mttr' => $topMttr,
            'top_cost' => $topCost,
            'all_active_machines' => $allActiveMachines,
        ];
    }

    /**
     * Unit Off (Area Breakdown & Live Offline Units)
     * Real-time / Live offline units: Mengambil seluruh unit yang paketnya 'Off'
     * dan belum berubah menjadi paket lain di record mtc_main yang lebih baru.
     */
    private function getUnitOffData($startDate = null, $endDate = null): array
    {
        // Query all records where paket = 'Off' ordered by latest date and id
        $offRecords = MtcMainModel::with([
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
        ])
            ->whereRaw("LOWER(TRIM(COALESCE(paket, ''))) = 'off'")
            ->orderByDesc('tanggal')
            ->orderByDesc('waktu_mulai')
            ->orderByDesc('id')
            ->get();

        $areaCounts = [
            'MHE (Diesel & Electric)' => 0,
            'Motor Pompa'             => 0,
            'Utility Plant'           => 0,
            'AC'                      => 0,
            'Sipil'                   => 0,
        ];

        $palette = [
            'MHE (Diesel & Electric)' => '#38bdf8',
            'Motor Pompa'             => '#10b981',
            'Utility Plant'           => '#f59e0b',
            'AC'                      => '#a855f7',
            'Sipil'                   => '#fb7185',
        ];

        $offlineUnits = [];
        $processedMachineKeys = [];
        $mesinIdRels = ['motorPump', 'utility', 'electrical', 'refrigerasi', 'electricEngine', 'dieselEngine', 'dieselP2h', 'gensetP2h'];

        foreach ($offRecords as $rec) {
            $mInfo = $this->resolveMachineInfo($rec);
            $mKey = $mInfo['key'];

            // Hindari duplikasi jika satu mesin tercatat beberapa kali paket Off di masa lampau
            if (isset($processedMachineKeys[$mKey])) {
                continue;
            }
            $processedMachineKeys[$mKey] = true;

            // Cari ID master mesin jika ada
            $mesinId = null;
            foreach ($mesinIdRels as $rel) {
                if ($rec->$rel && $rec->$rel->mesin) {
                    $mesinId = $rec->$rel->mesin->id;
                    break;
                }
            }

            $tglStr = $rec->tanggal ? Carbon::parse($rec->tanggal)->format('Y-m-d') : '2000-01-01';

            // Cek apakah ada record mtc_main yang lebih baru untuk mesin ini
            $laterQuery = MtcMainModel::where('id', '!=', $rec->id)
                ->where(function ($q) use ($tglStr, $rec) {
                    $q->whereDate('tanggal', '>', $tglStr)
                        ->orWhere(function ($sub) use ($tglStr, $rec) {
                            $sub->whereDate('tanggal', '=', $tglStr)
                                ->where('id', '>', $rec->id);
                        });
                });

            if ($mesinId) {
                $laterQuery->where(function ($q) use ($mesinId, $mesinIdRels, $mInfo) {
                    $first = true;
                    foreach ($mesinIdRels as $rel) {
                        if ($first) {
                            $q->whereHas($rel, function ($sub) use ($mesinId) {
                                $sub->where('mesin_id', $mesinId);
                            });
                            $first = false;
                        } else {
                            $q->orWhereHas($rel, function ($sub) use ($mesinId) {
                                $sub->where('mesin_id', $mesinId);
                            });
                        }
                    }
                    if (!empty($mInfo['kode_mesin']) && $mInfo['kode_mesin'] !== '-') {
                        $q->orWhere('area', $mInfo['kode_mesin']);
                    }
                    if (!empty($mInfo['nama_mesin']) && $mInfo['nama_mesin'] !== '-') {
                        $q->orWhere('area', $mInfo['nama_mesin']);
                    }
                });
            } elseif (!empty($rec->area)) {
                $laterQuery->where('area', $rec->area);
            } else {
                $laterQuery->whereRaw('1 = 0');
            }

            $latestAfter = $laterQuery->orderByDesc('tanggal')->orderByDesc('id')->first();

            // Jika ada record sesudahnya dan paketnya bukan 'off', mesin ini sudah aktif / bukan lagi off
            if ($latestAfter && strtolower(trim($latestAfter->paket ?? '')) !== 'off') {
                continue;
            }

            $cat = $this->normalizeJenisCategory($rec->jenis_mtc);
            $areaLabel = match ($cat) {
                'MHE'         => 'MHE (Diesel & Electric)',
                'Motor Pompa' => 'Motor Pompa',
                'AC'          => 'AC',
                'Sipil'       => 'Sipil',
                default       => 'Utility Plant',
            };

            $areaCounts[$areaLabel]++;

            $catBadge = match ($cat) {
                'MHE'         => 'primary',
                'Motor Pompa' => 'success',
                'Utility'     => 'purple',
                'AC'          => 'info',
                'Sipil'       => 'danger',
                default       => 'secondary',
            };

            // Calculate duration or time
            $downtimeStr = '-';
            if (!empty($rec->waktu_mulai) && !empty($rec->waktu_selesai)) {
                $tDate = $rec->tanggal ? Carbon::parse($rec->tanggal)->format('Y-m-d') : date('Y-m-d');
                $tDateEnd = !empty($rec->tanggal_selesai) ? Carbon::parse($rec->tanggal_selesai)->format('Y-m-d') : $tDate;
                $startT = Carbon::parse($tDate . ' ' . $rec->waktu_mulai);
                $endT = Carbon::parse($tDateEnd . ' ' . $rec->waktu_selesai);
                if ($endT->lessThan($startT)) {
                    $endT->addDay();
                }
                $diffMin = $startT->diffInMinutes($endT);
                $hours = floor($diffMin / 60);
                $mins = $diffMin % 60;
                $downtimeStr = "{$hours} Jam {$mins} Menit";
            } elseif (!empty($rec->waktu_mulai)) {
                $downtimeStr = Carbon::parse($rec->waktu_mulai)->format('H:i') . ' WIB';
            }

            $offSince = $rec->tanggal ? Carbon::parse($rec->tanggal)->format('d M Y') : '-';
            if (!empty($rec->waktu_mulai)) {
                $offSince .= ' ' . Carbon::parse($rec->waktu_mulai)->format('H:i');
            }

            $offlineUnits[] = [
                'unit_id'        => ($mInfo['kode_mesin'] && $mInfo['kode_mesin'] !== '-') ? $mInfo['kode_mesin'] : 'MTC-' . $rec->id,
                'name'           => $mInfo['nama_mesin'],
                'category'       => $cat,
                'area_label'     => $areaLabel,
                'category_badge' => $catBadge,
                'lokasi'         => $mInfo['area'],
                'off_since'      => $offSince,
                'downtime_str'   => $downtimeStr,
                'cause'          => $rec->keterangan ?: ($rec->korektif ?: 'Paket Off'),
                'status'         => $rec->status ? ucfirst($rec->status) : 'Off',
                'status_badge'   => 'danger',
            ];
        }

        $totalOff = count($offlineUnits);

        $chartData = [
            'labels' => array_keys($areaCounts),
            'series' => array_values($areaCounts),
            'colors' => array_values($palette),
            'total'  => $totalOff,
        ];

        return [
            'chart'         => $chartData,
            'offline_units' => $offlineUnits,
        ];
    }

    /**
     * MTBF vs MTTR Correlation Line Chart (Trend per week)
     * Comparing: MTBF (Jam) and MTTR (Jam) based on Korektif packages
     */
    private function getMttrMtbfCorrelation(array $weeksList, array $breakdownData, array $downtimeData): array
    {
        $categories = [];
        $dateRanges = [];
        $categoryDetails = [];
        $seriesMtbf = [];
        $seriesMttr = [];

        $baseHours = 624.0; // Rumus standar: 624 jam perusahaan

        foreach ($weeksList as $idx => $wk) {
            $wShort = !empty($wk['short_label']) ? $wk['short_label'] : $wk['key'];
            $categories[] = $wShort;
            $dateRanges[] = $wk['label'];
            $categoryDetails[] = !empty($wk['display']) ? $wk['display'] : "{$wShort} ({$wk['label']})";

            $wStart = $wk['start']->format('Y-m-d');
            $wEnd = $wk['end']->format('Y-m-d');

            $wRecords = $breakdownData['records']->filter(function ($item) use ($wStart, $wEnd) {
                $t = is_string($item->tanggal) ? substr($item->tanggal, 0, 10) : ($item->tanggal ? Carbon::parse($item->tanggal)->format('Y-m-d') : null);
                return $t >= $wStart && $t <= $wEnd;
            });

            $breakdownCount = $wRecords->count();

            if ($breakdownCount > 0) {
                // MTTR menghitung durasi perbaikan aktual seluruh unit korektif (tidak mengecualikan unit backup)
                $repairHours = 0.0;
                foreach ($wRecords as $rec) {
                    $repairHours += $this->computeRecordRepairHours($rec);
                }
                $weekMttr = $this->roundDown($repairHours / $breakdownCount, 1);
                $weekMtbf = (int) $this->roundDown($this->computeAverageMtbf($wRecords, $baseHours), 0);
            } else {
                $weekMttr = 0.0;
                $weekMtbf = (int) $baseHours;
            }

            $seriesMtbf[] = (int) $weekMtbf;
            $seriesMttr[] = (float) $weekMttr;
        }

        // Summary MTTR & MTBF per Jenis MTC
        $corrByJenis = [
            'mhe'     => ['mttr' => 0.0, 'mtbf' => (int) $baseHours, 'freq' => 0],
            'pompa'   => ['mttr' => 0.0, 'mtbf' => (int) $baseHours, 'freq' => 0],
            'utility' => ['mttr' => 0.0, 'mtbf' => (int) $baseHours, 'freq' => 0],
            'ac'      => ['mttr' => 0.0, 'mtbf' => (int) $baseHours, 'freq' => 0],
            'sipil'   => ['mttr' => 0.0, 'mtbf' => (int) $baseHours, 'freq' => 0],
        ];

        $targetCorrRecords = $breakdownData['records'] ?? collect([]);

        $corrCats = [
            'mhe'     => 'MHE',
            'pompa'   => 'Motor Pompa',
            'utility' => 'Utility',
            'ac'      => 'AC',
            'sipil'   => 'Sipil',
        ];

        foreach ($corrCats as $key => $catName) {
            $cRecords = $targetCorrRecords->filter(function ($item) use ($catName) {
                return $this->normalizeJenisCategory($item->jenis_mtc ?? '') === $catName;
            });
            $cFreq = $cRecords->count();
            if ($cFreq > 0) {
                $cRepairHours = 0.0;
                foreach ($cRecords as $rec) {
                    $cRepairHours += $this->computeRecordRepairHours($rec);
                }
                $cMttr = $this->roundDown($cRepairHours / $cFreq, 1);
                $cMtbf = (int) $this->roundDown($this->computeAverageMtbf($cRecords, $baseHours), 0);
                $corrByJenis[$key] = [
                    'mttr' => $cMttr,
                    'mtbf' => (int) $cMtbf,
                    'freq' => $cFreq,
                ];
            }
        }

        return [
            'categories' => $categories,
            'date_ranges' => $dateRanges,
            'category_details' => $categoryDetails,
            'series' => [
                [
                    'name' => 'MTBF (Jam)',
                    'data' => $seriesMtbf,
                ],
                [
                    'name' => 'MTTR (Jam)',
                    'data' => $seriesMttr,
                ],
            ],
            'by_jenis' => $corrByJenis,
            'benchmark' => [
                'target_mttr' => 3.0,
                'target_mtbf' => 612,
            ],
        ];
    }
}
