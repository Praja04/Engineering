<?php

namespace App\Http\Controllers\Maintenance;

use Illuminate\Http\Request;
use App\Models\NotificationsModel;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\Maintenance\MtcMasterMaterialModel;
use App\Models\Maintenance\MtcMainModel;
use App\Models\Maintenance\MtcApprovalModel;
use App\Models\Maintenance\MtcMasterMesinModel;
use App\Http\Requests\Maintenance\MtcMainRequest;
use App\Http\Requests\Maintenance\MtcElectricalRequest;
use App\Models\Maintenance\MtcElectricalModel;
use App\Http\Requests\Maintenance\MtcKebutuhanMaterialRequest;
use App\Models\Maintenance\MtcKebutuhanMaterialModel;
use App\Models\Maintenance\MtcPenggantianMaterialModel;
use App\Http\Requests\Maintenance\MtcPenggantianMaterialRequest;
use App\Models\Maintenance\MtcMasterChecklistGroup;
use App\Models\Maintenance\MtcMasterChecklist;
use App\Models\Maintenance\MtcChecklistResult;

class MtcElectricalController extends Controller
{
    public function index()
    {
        $mesin = MtcMasterMesinModel::where('jenis_mtc', 'Electrical')
            ->orderBy('id')->get();

        $offMachineMap = MtcMasterMesinModel::getCurrentlyOffMachineMap('Electrical');
        foreach ($mesin as $item) {
            $item->is_currently_off = isset($offMachineMap[$item->id]);
        }

        $checklistGroups = MtcMasterChecklistGroup::where('jenis_mtc', 'Electrical')
            ->where('is_active', true)
            ->with(['activeChecklists'])
            ->orderBy('urutan')
            ->get();

        return view('maintenance.form.electrical', compact('mesin', 'checklistGroups'));
    }

    public function viewData()
    {
        $mesin = MtcMasterMesinModel::where('jenis_mtc', 'Electrical')
            ->orderBy('id')->get();

        return view('maintenance.data.electrical_data', compact('mesin'));
    }

    public function store(
        MtcMainRequest $mainRequest,
        MtcElectricalRequest $detailRequest,
        MtcKebutuhanMaterialRequest $materials,
        MtcPenggantianMaterialRequest $replacements
    ) {
        DB::transaction(function () use ($mainRequest, $detailRequest, $materials, $replacements) {

            $data = $detailRequest->validated();

            $userId = Auth::id();

            // Simpan Main
            $main = MtcMainModel::create([
                ...$mainRequest->validated(),
                'jenis_mtc'  => 'Electrical',
                'status'     => 'pending',
                'created_by' => $userId,
            ]);

            MtcElectricalModel::create([
                ...$detailRequest->validated(),
                'mtc_main_id' => $main->id,
            ]);

            // Simpan dynamic checklist results (Zero Data Loss compatibility)
            $checklistMap = request()->input('checklist_map', []);
            if (!empty($checklistMap) && is_array($checklistMap)) {
                foreach ($checklistMap as $field => $checklistId) {
                    $statusVal = request()->input($field);
                    $keteranganVal = request()->input('keterangan_' . $field);

                    if ($statusVal !== null) {
                        MtcChecklistResult::create([
                            'mtc_main_id'  => $main->id,
                            'checklist_id' => $checklistId,
                            'status'       => $statusVal == 1 ? 'OK' : 'NG',
                            'keterangan'   => $keteranganVal,
                            'created_by'   => $userId,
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
                    'mid'        => $item['mid'] ?? null,
                    'deskripsi'  => $item['desc'] ?? ($item['deskripsi'] ?? null),
                    'qty'        => $item['qty'] ?? 0,
                    'uom'        => $uom,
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
                    'mid'        => $item['mid'] ?? null,
                    'deskripsi'  => $item['desc'] ?? ($item['deskripsi'] ?? null),
                    'qty'        => $item['qty'] ?? 0,
                    'uom'        => $uom,
                    'created_by' => $userId,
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
                        'message'         => 'Maintenance Electrical tanggal ' . date('d F Y', strtotime($main->tanggal)) . ' menunggu persetujuan Anda',
                        'url'             => route('mtc.approval.index'),
                        'is_read'         => false,
                    ]);
                    $notificationSent = true;
                }
            }
        });

        return response()->json([
            'status'  => true,
            'message' => 'Data Mtc Electrical berhasil disimpan',
        ], 201);
    }

    public function getData(Request $request)
    {
        $query = MtcMainModel::query()
            ->where('jenis_mtc', 'Electrical')
            ->with([
                'createdBy:id,username',
                'kebutuhanMaterial',
                'penggantianMaterial',
                'electrical.mesin:id,nama_mesin,lokasi,kode_mesin',
                'checklistResults.checklist.group'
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

        // 🔍 filter paket
        if ($request->filled('paket')) {
            $query->where('paket', $request->paket);
        }

        // 🔍 filter nama mesin
        if ($request->filled('nama_mesin')) {
            $query->whereHas('electrical.mesin', function ($q) use ($request) {
                $q->where('nama_mesin', 'like', '%' . $request->nama_mesin . '%');
            });
        }

        // 🔥 total setelah filter
        $total = $query->count();

        // 🔥 ambil data sesuai DataTables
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
        MtcElectricalRequest $detailRequest,
        MtcKebutuhanMaterialRequest $materials,
        MtcPenggantianMaterialRequest $replacements,
        $id
    ) {
        DB::transaction(function () use ($mainRequest, $detailRequest, $materials, $replacements, $id) {

            $userId = Auth::id();

            $main = MtcMainModel::findOrFail($id);
            $inspection = MtcElectricalModel::where('mtc_main_id', $main->id)->firstOrFail();

            $main->update([
                ...$mainRequest->validated(),
                'updated_by' => $userId,
            ]);

            $inspection->update([
                ...$detailRequest->validated()
            ]);

            $existingIds = $main->kebutuhanMaterial()->pluck('id')->toArray();
            $incomingIds = [];

            foreach ($materials['materials'] ?? [] as $item) {
                $uom = $item['uom'] ?? null;
                if (!$uom && !empty($item['mid'])) {
                    $uom = MtcMasterMaterialModel::where('mid', $item['mid'])->value('uom');
                }

                if (!empty($item['id'])) {

                    $incomingIds[] = $item['id'];

                    MtcKebutuhanMaterialModel::where('id', $item['id'])
                        ->update([
                            'mid'        => $item['mid'] ?? null,
                            'deskripsi'  => $item['deskripsi'] ?? ($item['desc'] ?? null),
                            'qty'        => $item['qty'] ?? 0,
                            'uom'        => $uom,
                            'updated_by' => $userId,
                        ]);
                } else {

                    $new = MtcKebutuhanMaterialModel::create([
                        'mtc_main_id'       => $main->id,
                        'mid'               => $item['mid'] ?? null,
                        'deskripsi'         => $item['deskripsi'] ?? ($item['desc'] ?? null),
                        'qty'               => $item['qty'] ?? 0,
                        'uom'               => $uom,
                        'created_by'        => $userId,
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

                if (!empty($item['id'])) {

                    $incomingReplIds[] = $item['id'];

                    MtcPenggantianMaterialModel::where('id', $item['id'])
                        ->update([
                            'mid'        => $item['mid'] ?? null,
                            'deskripsi'  => $item['deskripsi'] ?? ($item['desc'] ?? null),
                            'qty'        => $item['qty'] ?? 0,
                            'uom'        => $uom,
                            'updated_by' => $userId,
                        ]);
                } else {

                    $new = MtcPenggantianMaterialModel::create([
                        'mtc_main_id'       => $main->id,
                        'mid'               => $item['mid'] ?? null,
                        'deskripsi'         => $item['deskripsi'] ?? ($item['desc'] ?? null),
                        'qty'               => $item['qty'] ?? 0,
                        'uom'               => $uom,
                        'created_by'        => $userId,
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
            'message' => 'Data berhasil diupdate',
        ]);
    }
}
