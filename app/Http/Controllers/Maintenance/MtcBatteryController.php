<?php

namespace App\Http\Controllers\Maintenance;

use Illuminate\Http\Request;
use App\Models\NotificationsModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\Maintenance\MtcMainModel;
use App\Models\Maintenance\MtcBatteryModel;
use App\Models\Maintenance\MtcApprovalModel;
use App\Models\Maintenance\MtcBatteryMainModel;
use App\Http\Requests\Maintenance\MtcMainRequest;
use App\Http\Requests\Maintenance\MtcBatteryRequest;
use App\Http\Requests\Maintenance\MtcBatteryMainRequest;
use App\Models\Maintenance\MtcMasterChecklistGroup;
use App\Models\Maintenance\MtcMasterChecklist;
use App\Models\Maintenance\MtcChecklistResult;

class MtcBatteryController extends Controller
{
    public function index()
    {
        $checklistGroups = MtcMasterChecklistGroup::where('jenis_mtc', 'Battery')
            ->where('is_active', true)
            ->with(['activeChecklists' => function ($q) {
                $q->orderBy('urutan');
            }])
            ->orderBy('urutan')
            ->get();

        return view('maintenance.form.battery', compact('checklistGroups'));
    }

    public function viewData()
    {
        return view('maintenance.data.battery_data');
    }

    public function store(
        MtcMainRequest $mainRequest,
        MtcBatteryRequest $detailRequest,
        MtcBatteryMainRequest $batteryRequest
    ) {
        DB::transaction(function () use ($mainRequest, $detailRequest, $batteryRequest) {

            // dd($detailRequest);

            $data = $detailRequest->validated();

            $userId = Auth::id();

            // Simpan Main
            $main = MtcMainModel::create([
                ...$mainRequest->validated(),
                'jenis_mtc'  => 'Battery',
                'status'     => 'pending',
                'created_by' => $userId,
            ]);

            $battery = MtcBatteryMainModel::create([
                ...$batteryRequest->validated(),
                'mtc_main_id' => $main->id,
            ]);

            // Simpan Checklist Dinamis
            $checklistMaps = request()->input('checklist_map', []);
            if (!empty($checklistMaps)) {
                foreach ($checklistMaps as $fieldName => $checklistId) {
                    $val = request()->input($fieldName);
                    $ket = request()->input('keterangan_' . $fieldName);

                    if ($val !== null && $val !== '') {
                        $chk = MtcMasterChecklist::find($checklistId);
                        $statusVal = null;
                        $nilaiVal = null;

                        if ($chk && $chk->tipe_input === 'boolean_ok_ng') {
                            $statusVal = ((string)$val === '1' || $val === 1 || $val === 'ok') ? 'ok' : 'ng';
                        } else {
                            $nilaiVal = (string)$val;
                        }

                        MtcChecklistResult::create([
                            'mtc_main_id'  => $main->id,
                            'checklist_id' => $checklistId,
                            'status'       => $statusVal,
                            'nilai'        => $nilaiVal,
                            'keterangan'   => $ket,
                        ]);
                    }
                }
            }

            // dd($detailRequest->validated()['details']);  // atau Log::info($detailRequest->all());

            $details = $detailRequest->validated()['details'] ?? [];

            // 4. Loop dan simpan setiap cell ke MtcBatteryModel
            foreach ($details as $detail) {
                MtcBatteryModel::create([
                    'mtc_battery_id'    => $battery->id,
                    'cell'              => $detail['cell'],
                    'voltase'           => $detail['voltase']         ?? null,
                    'level_air_aki'     => isset($detail['level_air_aki']) ? (bool) $detail['level_air_aki'] : false,
                ]);
            }

            $ttdPaths = [
                'teknisi' => 'mtc/ttd/ttd_teknisi.jpeg',  // TTD operator/teknisi
                'staff'   => 'mtc/ttd/ttd_staff.jpeg',     // TTD supervisor
                'user'    => 'mtc/ttd/ttd_user.jpeg',      // TTD user MT/MTC
            ];


            $approvalFlows = [
                [
                    'level' => 1,
                    'role'  => 'teknisi',
                    'approver_id' => $userId,
                    'auto'  => true,
                ],
                [
                    'level' => 2,
                    'role'  => 'staff',
                    'approver_id' => $mainRequest->staff_id,
                    'auto'  => false,
                ],
                [
                    'level' => 3,
                    'role'  => 'user',
                    'approver_id' => $mainRequest->user_id,
                    'auto'  => false,
                ],
            ];

            $notificationSent = false;
            foreach ($approvalFlows as $flow) {

                $isAutoApproved = $flow['auto'];
                $ttdPath = $isAutoApproved ? ($ttdPaths[$flow['role']] ?? null) : null;

                MtcApprovalModel::create([
                    'mtc_main_id' => $main->id,
                    'level'       => $flow['level'],
                    'role'        => $flow['role'],
                    'approver_id' => $flow['approver_id'],
                    'status'      => $isAutoApproved ? 'approved' : 'pending',
                    'ttd'         => $isAutoApproved ? $ttdPath : null,
                    'action_at'   => $isAutoApproved ? now() : null,
                    'action_by'   => $isAutoApproved ? $userId : null,
                ]);

                if (!$isAutoApproved && !$notificationSent) {
                    NotificationsModel::create([
                        'user_id'         => $flow['approver_id'],
                        'notifiable_type' => MtcMainModel::class,
                        'notifiable_id'   => $main->id,
                        'title'           => 'Approval Maintenance',
                        'message'         => 'Maintenance Battery tanggal '.date('d F Y', strtotime($main->tanggal)).' menunggu persetujuan Anda',
                        'url'             => route('mtc.approval.index'),
                        'is_read'         => false,
                    ]);
                    $notificationSent = true;
                }
            }
        });

        return response()->json([
            'status' => 'success',
            'message' => 'Data battery berhasil disimpan',
        ]);
    }

    public function getData(Request $request)
    {
        $query = MtcMainModel::query()
            ->where('jenis_mtc', 'Battery')
            ->with([
                'createdBy:id,username',
                'battery.details',
                'checklistResults.checklist.group',
            ]);

        // 🔍 filter tanggal (range / single date)
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereDate('tanggal', '>=', $request->start_date)
                ->whereDate('tanggal', '<=', $request->end_date);
        } elseif ($request->filled('start_date')) {
            $query->whereDate('tanggal', '>=', $request->start_date);
        } elseif ($request->filled('end_date')) {
            $query->whereDate('tanggal', '<=', $request->end_date);
        } elseif ($request->filled('date')) {
            $query->whereDate('tanggal', $request->date);
        }

        // 🔍 filter tipe baterai
        if ($request->filled('tipe_baterai')) {
            $query->whereHas('battery', function ($q) use ($request) {
                $q->where('battery_type', 'like', '%' . $request->tipe_baterai . '%');
            });
        }

        // 🔍 filter unit (no_unit atau no_seri)
        if ($request->filled('unit')) {
            $search = $request->unit;

            $query->whereHas('battery', function ($q) use ($search) {
                $q->where('no_unit', 'like', "%{$search}%")
                ->orWhere('no_seri', 'like', "%{$search}%");
            });
        }

        // 🔥 total setelah filter
        $total = $query->count();

        // 🔥 pagination DataTables
        $data = $query
            ->orderBy('tanggal', 'desc')
            ->skip($request->start)
            ->take($request->length)
            ->get();

        return response()->json([
            "draw" => intval($request->draw),
            "recordsTotal" => $total,
            "recordsFiltered" => $total,
            "data" => $data
        ]);
    }

    public function update(
        MtcMainRequest $mainRequest,
        MtcBatteryRequest $detailRequest,
        MtcBatteryMainRequest $batteryRequest,
        $id
    ) {
        DB::transaction(function () use ($mainRequest, $detailRequest, $batteryRequest, $id) {

            $userId = Auth::id();

            $main = MtcMainModel::findOrFail($id);

            $main->update([
                ...$mainRequest->validated(),
                'updated_by' => $userId,
            ]);

            $battery = MtcBatteryMainModel::where('mtc_main_id', $main->id)
                ->firstOrFail();

            $battery->update([
                ...$batteryRequest->validated()
            ]);

            $details = $detailRequest->validated()['details'] ?? [];

            $existingCells = MtcBatteryModel::where('mtc_battery_id', $battery->id)
                ->get()
                ->keyBy('cell');

            foreach ($details as $detail) {

                $cell = $detail['cell'];

                $payload = [
                    'voltase'       => $detail['voltase']   ?? null,
                    'level_air_aki' => isset($detail['level_air_aki']) ? (bool)$detail['level_air_aki'] : false,
                ];

                if ($existingCells->has($cell)) {
                    // UPDATE
                    $existingCells[$cell]->update($payload);
                } else {
                    MtcBatteryModel::create([
                        'mtc_battery_id' => $battery->id,
                        'cell'           => $cell,
                        ...$payload,
                    ]);
                }
            }

            $incomingCells = collect($details)->pluck('cell')->toArray();

            MtcBatteryModel::where('mtc_battery_id', $battery->id)
                ->whereNotIn('cell', $incomingCells)
                ->delete();
        });



        return response()->json([
            'status' => 'success',
            'message' => 'Data battery berhasil diperbarui',
        ]);
    }
}
