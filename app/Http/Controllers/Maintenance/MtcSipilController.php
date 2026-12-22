<?php

namespace App\Http\Controllers\Maintenance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Maintenance\MtcKebutuhanMaterialRequest;
use App\Http\Requests\Maintenance\MtcMainRequest;
use App\Http\Requests\Maintenance\MtcSipilRequest;
use App\Models\Maintenance\MtcMasterMaterialModel;
use App\Models\Maintenance\MtcApprovalModel;
use App\Models\Maintenance\MtcKebutuhanMaterialModel;
use App\Models\Maintenance\MtcPenggantianMaterialModel;
use App\Http\Requests\Maintenance\MtcPenggantianMaterialRequest;
use App\Models\Maintenance\MtcMainModel;
use App\Models\Maintenance\MtcMasterMesinModel;
use App\Models\Maintenance\MtcSipilInspectionModel;
use App\Models\NotificationsModel;
use App\Models\Maintenance\MtcMasterChecklistGroup;
use App\Models\Maintenance\MtcMasterChecklist;
use App\Models\Maintenance\MtcChecklistResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MtcSipilController extends Controller
{
    public function index()
    {
        $area = MtcMasterMesinModel::where('jenis_mtc', 'Sipil')
            ->orderBy('id')->get();

        $checklistGroups = MtcMasterChecklistGroup::where('jenis_mtc', 'Sipil')
            ->where('is_active', true)
            ->with(['activeChecklists' => function ($q) {
                $q->orderBy('urutan');
            }])
            ->orderBy('urutan')
            ->get();

        return view('maintenance.form.sipil', compact('area', 'checklistGroups'));
    }

    public function viewData()
    {
        return view('maintenance.data.sipil_data');
    }

    public function store(
        MtcMainRequest $mainRequest,
        MtcSipilRequest $detailRequest,
        MtcKebutuhanMaterialRequest $materials,
        MtcPenggantianMaterialRequest $replacements
    ) {
        DB::transaction(function () use ($mainRequest, $detailRequest, $materials, $replacements) {

            $userId = Auth::id();

            // Simpan Main
            $main = MtcMainModel::create([
                ...$mainRequest->validated(),
                'jenis_mtc' => 'Sipil',
                'status' => 'pending',
                'created_by' => $userId,
            ]);

            MtcSipilInspectionModel::create([
                ...$detailRequest->validated(),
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

            foreach ($materials->materials ?? [] as $item) {
                $uom = $item['uom'] ?? null;
                if (!$uom && !empty($item['mid'])) {
                    $uom = MtcMasterMaterialModel::where('mid', $item['mid'])->value('uom');
                }
                MtcKebutuhanMaterialModel::create([
                    'mtc_main_id' => $main->id,
                    'mid' => $item['mid'] ?? null,
                    'deskripsi' => $item['desc'] ?? ($item['deskripsi'] ?? null),
                    'qty' => $item['qty'] ?? 0,
                    'uom' => $uom,
                    'created_by' => $userId,
                ]);
            }

            foreach ($replacements->replacements ?? [] as $item) {
                $uom = $item['uom'] ?? null;
                if (!$uom && !empty($item['mid'])) {
                    $uom = MtcMasterMaterialModel::where('mid', $item['mid'])->value('uom');
                }
                MtcPenggantianMaterialModel::create([
                    'mtc_main_id' => $main->id,
                    'mid' => $item['mid'] ?? null,
                    'deskripsi' => $item['desc'] ?? ($item['deskripsi'] ?? null),
                    'qty' => $item['qty'] ?? 0,
                    'uom' => $uom,
                    'created_by' => $userId,
                ]);
            }

            $ttdPaths = [
                'teknisi' => 'mtc/ttd/ttd_teknisi.jpeg',  // TTD operator/teknisi
                'staff' => 'mtc/ttd/ttd_staff.jpeg',     // TTD supervisor
                'user' => 'mtc/ttd/ttd_user.jpeg',      // TTD user MT/MTC
            ];

            $approvalFlows = [
                [
                    'level' => 1,
                    'role' => 'teknisi',
                    'approver_id' => $userId,
                    'auto' => true,
                ],
                [
                    'level' => 2,
                    'role' => 'staff',
                    'approver_id' => $mainRequest->staff_id,
                    'auto' => false,
                ],
            ];

            if (!empty($mainRequest->staff_2_id)) {
                $approvalFlows[] = [
                    'level' => 2,
                    'role' => 'staff',
                    'approver_id' => $mainRequest->staff_2_id,
                    'auto' => false,
                ];
            }

            $extSource = $mainRequest->input('external_user_source_app');
            $extUserId = $mainRequest->input('external_user_id');
            $extUserName = $mainRequest->input('external_user_name');
            $isExternalUser = !empty($extSource) && !empty($extUserId);

            $approvalFlows[] = [
                'level' => 3,
                'role' => 'user',
                'source_app' => $isExternalUser ? $extSource : null,
                'approver_id' => $isExternalUser ? null : $mainRequest->user_id,
                'external_approver_id' => $isExternalUser ? (int) $extUserId : null,
                'external_approver_name' => $isExternalUser ? ($extUserName ?: 'User ' . strtoupper($extSource)) : null,
                'auto' => false,
            ];

            $pendingLevels = array_column(
                array_filter($approvalFlows, fn($f) => empty($f['auto'])),
                'level'
            );
            $firstPendingLevel = !empty($pendingLevels) ? min($pendingLevels) : null;
            $notifiedUserIds = [];

            foreach ($approvalFlows as $flow) {

                $isAutoApproved = $flow['auto'];
                $ttdPath = $isAutoApproved ? ($ttdPaths[$flow['role']] ?? null) : null;

                MtcApprovalModel::create([
                    'mtc_main_id' => $main->id,
                    'level' => $flow['level'],
                    'role' => $flow['role'],
                    'source_app' => $flow['source_app'] ?? null,
                    'approver_id' => $flow['approver_id'],
                    'external_approver_id' => $flow['external_approver_id'] ?? null,
                    'external_approver_name' => $flow['external_approver_name'] ?? null,
                    'status' => $isAutoApproved ? 'approved' : 'pending',
                    'ttd' => $isAutoApproved ? $ttdPath : null,
                    'action_at' => $isAutoApproved ? now() : null,
                    'action_by' => $isAutoApproved ? $userId : null,
                ]);

                if (
                    !$isAutoApproved
                    && $firstPendingLevel !== null
                    && $flow['level'] === $firstPendingLevel
                    && !empty($flow['approver_id'])
                    && !in_array($flow['approver_id'], $notifiedUserIds, true)
                ) {
                    NotificationsModel::create([
                        'user_id' => $flow['approver_id'],
                        'notifiable_type' => MtcMainModel::class,
                        'notifiable_id' => $main->id,
                        'title' => 'Approval Maintenance',
                        'message' => 'Maintenance Sipil tanggal ' . date('d F Y', strtotime($main->tanggal)) . ' menunggu persetujuan Anda',
                        'url' => route('mtc.approval.index'),
                        'is_read' => false,
                    ]);

                    $notifiedUserIds[] = $flow['approver_id'];
                }
            }
        });

        return response()->json([
            'status' => true,
            'message' => 'Data inspeksi sipil berhasil disimpan',
        ], 201);
    }

    public function getData(Request $request)
    {
        $query = MtcMainModel::query()
            ->with([
                'createdBy:id,username',
                'Sipil',
                'kebutuhanMaterial',
                'penggantianMaterial',
                'checklistResults.checklist.group',
            ]);

        if ($request->filled('jenis_mtc') && in_array($request->jenis_mtc, ['Sipil', 'Sipil User'], true)) {
            $query->where('jenis_mtc', $request->jenis_mtc);
        } else {
            $query->whereIn('jenis_mtc', ['Sipil', 'Sipil User']);
        }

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

        // 🔍 filter area
        if ($request->filled('area')) {
            $query->where('area', 'like', '%' . $request->area . '%');
        }

        // 🔍 filter departemen
        if ($request->filled('departemen')) {
            $query->where('departemen', 'like', '%' . $request->departemen . '%');
        }

        // 🔥 total setelah filter
        $total = $query->count();

        // 🔥 ambil data sesuai pagination DataTables
        $data = $query
            ->orderBy('tanggal', 'desc')
            ->skip($request->start)
            ->take($request->length)
            ->get();

        return response()->json([
            'draw' => intval($request->draw),
            'recordsTotal' => $total,
            'recordsFiltered' => $total,
            'data' => $data,
        ]);
    }

    public function update(
        MtcMainRequest $mainRequest,
        MtcSipilRequest $detailRequest,
        MtcKebutuhanMaterialRequest $materials,
        MtcPenggantianMaterialRequest $replacements,
        $id
    ) {
        DB::transaction(function () use ($mainRequest, $detailRequest, $materials, $replacements, $id) {

            $userId = Auth::id();

            $main = MtcMainModel::findOrFail($id);
            $inspection = MtcSipilInspectionModel::where('mtc_main_id', $main->id)->firstOrFail();

            $main->update([
                ...$mainRequest->validated(),
                'updated_by' => $userId,
            ]);

            $inspection->update([
                ...$detailRequest->validated(),
            ]);

            $existingIds = $main->kebutuhanMaterial()->pluck('id')->toArray();
            $incomingIds = [];

            foreach ($materials['materials'] ?? [] as $item) {
                $uom = $item['uom'] ?? null;
                if (!$uom && !empty($item['mid'])) {
                    $uom = MtcMasterMaterialModel::where('mid', $item['mid'])->value('uom');
                }

                if (! empty($item['id'])) {

                    $incomingIds[] = $item['id'];

                    MtcKebutuhanMaterialModel::where('id', $item['id'])
                        ->update([
                            'mid' => $item['mid'] ?? null,
                            'deskripsi' => $item['deskripsi'] ?? ($item['desc'] ?? null),
                            'qty' => $item['qty'] ?? 0,
                            'uom' => $uom,
                            'updated_by' => $userId,
                        ]);
                } else {

                    $new = MtcKebutuhanMaterialModel::create([
                        'mtc_main_id' => $main->id,
                        'mid' => $item['mid'] ?? null,
                        'deskripsi' => $item['deskripsi'] ?? ($item['desc'] ?? null),
                        'qty' => $item['qty'] ?? 0,
                        'uom' => $uom,
                        'created_by' => $userId,
                    ]);

                    $incomingIds[] = $new->id;
                }
            }

            // DELETE material yg dihapus
            $toDelete = array_diff($existingIds, $incomingIds);
            if ($toDelete) {
                MtcKebutuhanMaterialModel::whereIn('id', $toDelete)->delete();
            }

            $existingReplIds = $main->penggantianMaterial()->pluck('id')->toArray();
            $incomingReplIds = [];

            foreach ($replacements['replacements'] ?? [] as $item) {
                $uom = $item['uom'] ?? null;
                if (!$uom && !empty($item['mid'])) {
                    $uom = MtcMasterMaterialModel::where('mid', $item['mid'])->value('uom');
                }

                if (! empty($item['id'])) {

                    $incomingReplIds[] = $item['id'];

                    MtcPenggantianMaterialModel::where('id', $item['id'])
                        ->update([
                            'mid' => $item['mid'] ?? null,
                            'deskripsi' => $item['deskripsi'] ?? ($item['desc'] ?? null),
                            'qty' => $item['qty'] ?? 0,
                            'uom' => $uom,
                            'updated_by' => $userId,
                        ]);
                } else {

                    $new = MtcPenggantianMaterialModel::create([
                        'mtc_main_id' => $main->id,
                        'mid' => $item['mid'] ?? null,
                        'deskripsi' => $item['deskripsi'] ?? ($item['desc'] ?? null),
                        'qty' => $item['qty'] ?? 0,
                        'uom' => $uom,
                        'created_by' => $userId,
                    ]);

                    $incomingReplIds[] = $new->id;
                }
            }

            $toDeleteRepl = array_diff($existingReplIds, $incomingReplIds);
            if ($toDeleteRepl) {
                MtcPenggantianMaterialModel::whereIn('id', $toDeleteRepl)->delete();
            }
        });

        return response()->json([
            'status' => true,
            'message' => 'Data inspeksi sipil berhasil diupdate',
        ]);
    }
}
