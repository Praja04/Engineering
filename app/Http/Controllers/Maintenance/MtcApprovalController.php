<?php

namespace App\Http\Controllers\Maintenance;

use App\Http\Controllers\Controller;
use App\Models\Maintenance\MtcApprovalModel;
use App\Models\Maintenance\MtcBatteryMainModel;
use App\Models\Maintenance\MtcDieselEngineModel;
use App\Models\Maintenance\MtcDieselP2hInspectionModel;
use App\Models\Maintenance\MtcElectricalModel;
use App\Models\Maintenance\MtcElectricEngineModel;
use App\Models\Maintenance\MtcElectricP2hInspectionModel;
use App\Models\Maintenance\MtcGensetP2hInspectionModel;
use App\Models\Maintenance\MtcMainModel;
use App\Models\Maintenance\MtcMotorPumpModel;
use App\Models\Maintenance\MtcRefrigerasiModel;
use App\Models\Maintenance\MtcSipilInspectionModel;
use App\Models\Maintenance\MtcUtilityModel;
use App\Models\NotificationsModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class MtcApprovalController extends Controller
{
    private function resolveTtdPath($user): ?string
    {
        $jabatan = $user->jabatan;
        $departemen = strtolower($user->departemen ?? '');

        // Teknisi / Foreman Engineering → ttd_staff
        if (in_array($jabatan, ['operator', 'foreman']) && $departemen === 'engineering') {
            return 'mtc/ttd/ttd_staff.jpeg';
        }

        // Supervisor & Dept Head Engineering → ttd_user_eng
        if (in_array($jabatan, ['supervisor', 'dept_head']) && $departemen === 'engineering') {
            return 'mtc/ttd/ttd_user_eng.jpeg';
        }
        if ($jabatan === 'supervisor' && $departemen === 'qc') {
            return 'mtc/ttd/ttd_user_qc.jpeg';
        } elseif ($jabatan === 'supervisor' && $departemen === 'produksi') {
            return 'mtc/ttd/ttd_user_prd.jpeg';
        } elseif ($jabatan === 'supervisor' && $departemen === 'warehouse') {
            return 'mtc/ttd/ttd_user_warehouse.jpeg';
        } elseif ($jabatan === 'supervisor' && $departemen === 'hrga') {
            return 'mtc/ttd/ttd_user_hrga.jpeg';
        } elseif ($jabatan === 'supervisor' && $departemen === 'expedisi') {
            return 'mtc/ttd/ttd_user_expedisi.jpeg';
        }

        return null;
    }

    public function index()
    {
        $user = Auth::user();

        $approvals = MtcApprovalModel::with([
            'main',
            'main.createdBy',
        ])
            ->whereNull('source_app')
            ->where('status', 'pending')
            ->where(function ($q) use ($user) {
                $q->where('approver_id', $user->id)
                    ->orWhere('role', $user->role);
            })
            ->whereHas('main', function ($q) {
                $q->whereIn('status', ['pending', 'waiting']);
            })
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('mtc_approval as sub')
                    ->whereColumn('sub.mtc_main_id', 'mtc_approval.mtc_main_id')
                    ->whereColumn('sub.level', '<', 'mtc_approval.level')
                    ->where('sub.status', '!=', 'approved');
            })
            ->orderBy('level')
            ->orderBy('created_at')
            ->get();

        $ttdPath = $this->resolveTtdPath($user);

        return view('maintenance.approval.approval_mtc', compact('approvals', 'ttdPath'));
    }

    public function detail(MtcMainModel $main)
    {
        $main->load([
            'kebutuhanMaterial',
            'penggantianMaterial',
            'checklistResults.checklist.group'
        ]);

        switch ($main->jenis_mtc) {

            case 'Motor Pompa':
                $data = MtcMotorPumpModel::with('mesin')
                    ->where('mtc_main_id', $main->id)
                    ->firstOrFail();

                return view('maintenance.approval.partials.motor_pump_partials', compact('data', 'main'));

            case 'Utility':
                $data = MtcUtilityModel::with(['mesin'])
                    ->where('mtc_main_id', $main->id)
                    ->firstOrFail();

                // dd($main);
                return view('maintenance.approval.partials.utility_partials', compact('data', 'main'));

            case 'Electrical':
                $data = MtcElectricalModel::with(['mesin'])
                    ->where('mtc_main_id', $main->id)
                    ->firstOrFail();

                return view('maintenance.approval.partials.electrical_partials', compact('data', 'main'));

            case 'Refrigerasi':
                $data = MtcRefrigerasiModel::with(['mesin'])
                    ->where('mtc_main_id', $main->id)
                    ->firstOrFail();

                return view('maintenance.approval.partials.refrigerasi_partials', compact('data', 'main'));

            case 'Electric Engine':
                $data = MtcElectricEngineModel::with(['mesin'])
                    ->where('mtc_main_id', $main->id)
                    ->firstOrFail();

                return view('maintenance.approval.partials.electric_engine_partials', compact('data', 'main'));

            case 'Diesel Engine':
                $data = MtcDieselEngineModel::with(['mesin'])
                    ->where('mtc_main_id', $main->id)
                    ->firstOrFail();

                return view('maintenance.approval.partials.diesel_engine_partials', compact('data', 'main'));

            case 'Sipil':
            case 'Sipil User':
                $data = MtcSipilInspectionModel::where('mtc_main_id', $main->id)
                    ->first();

                return view('maintenance.approval.partials.sipil_partials', compact('data', 'main'));

            case 'Battery':
                $data = MtcBatteryMainModel::with(['details'])
                    ->where('mtc_main_id', $main->id)
                    ->firstOrFail();

                return view('maintenance.approval.partials.battery_partials', compact('data', 'main'));

            case 'Diesel P2H':
                $data = MtcDieselP2hInspectionModel::with(['mesin'])
                    ->where('mtc_main_id', $main->id)
                    ->firstOrFail();

                return view('maintenance.approval.partials.diesel_p2h_partials', compact('data', 'main'));

            case 'Electric P2H':
                $data = MtcElectricP2hInspectionModel::with(['mesin'])
                    ->where('mtc_main_id', $main->id)
                    ->firstOrFail();

                return view('maintenance.approval.partials.electric_p2h_partials', compact('data', 'main'));

            case 'Genset P2H':
                $data = MtcGensetP2hInspectionModel::with(['mesin'])
                    ->where('mtc_main_id', $main->id)
                    ->firstOrFail();

                return view('maintenance.approval.partials.genset_p2h_partials', compact('data', 'main'));

            default:
                abort(404);
        }
    }

    public function approve($id)
    {
        $approval = MtcApprovalModel::where('id', $id)
            ->whereNull('source_app')
            ->where('status', 'pending')
            ->where(function ($q) {
                $user = Auth::user();
                $q->where('approver_id', $user->id)
                    ->orWhere('role', $user->role);
            })
            ->first();

        if (! $approval) {
            return response()->json([
                'status' => false,
                'message' => 'Data approval tidak ditemukan atau sudah diproses.',
            ], 404);
        }

        // Validasi: harus approve sesuai urutan level
        $hasPreviousPending = MtcApprovalModel::where('mtc_main_id', $approval->mtc_main_id)
            ->where('level', '<', $approval->level)
            ->where('status', '!=', 'approved')
            ->exists();

        if ($hasPreviousPending) {
            return response()->json([
                'status' => false,
                'message' => 'Persetujuan harus dilakukan berurutan sesuai level.',
            ], 400);
        }

        DB::transaction(function () use ($approval) {
            // approve current level
            $approval->update([
                'status' => 'approved',
                'action_at' => now(),
                'action_by' => Auth::id(),
                'ttd' => $this->resolveTtdPath(Auth::user()),
            ]);

            NotificationsModel::where('user_id', Auth::id())
                ->where('notifiable_type', MtcMainModel::class)
                ->where('notifiable_id', $approval->mtc_main_id)
                ->delete();

            // 🔍 cek apakah masih ada approval pending di level yang sama (misal dual staff level 2)
            $hasSameLevelPending = MtcApprovalModel::where('mtc_main_id', $approval->mtc_main_id)
                ->where('level', $approval->level)
                ->where('status', 'pending')
                ->exists();

            if ($hasSameLevelPending) {
                MtcMainModel::where('id', $approval->mtc_main_id)
                    ->update(['status' => 'waiting']);
            } else {
                $nextLevel = MtcApprovalModel::where('mtc_main_id', $approval->mtc_main_id)
                    ->where('level', '>', $approval->level)
                    ->where('status', 'pending')
                    ->min('level');

                if ($nextLevel !== null) {
                    // status masih waiting
                    MtcMainModel::where('id', $approval->mtc_main_id)
                        ->update(['status' => 'waiting']);

                    $nextApprovals = MtcApprovalModel::where('mtc_main_id', $approval->mtc_main_id)
                        ->where('level', $nextLevel)
                        ->where('status', 'pending')
                        ->get();

                    $mainRecord = MtcMainModel::find($approval->mtc_main_id);
                    $jenisMtc = $mainRecord ? $mainRecord->jenis_mtc : 'Maintenance';
                    $notifiedUserIds = [];

                    // Kirim notifikasi ke semua approver internal pada level selanjutnya
                    foreach ($nextApprovals as $nextApproval) {
                        if (!empty($nextApproval->approver_id) && !in_array($nextApproval->approver_id, $notifiedUserIds, true)) {
                            NotificationsModel::create([
                                'user_id' => $nextApproval->approver_id,
                                'notifiable_type' => MtcMainModel::class,
                                'notifiable_id' => $approval->mtc_main_id,
                                'title' => 'Approval Maintenance',
                                'message' => 'Maintenance ' . $jenisMtc . ' tanggal ' . date('d F Y', strtotime($mainRecord->tanggal)) . ' menunggu persetujuan Anda',
                                'url' => route('mtc.approval.index'),
                                'is_read' => false,
                            ]);
                            $notifiedUserIds[] = $nextApproval->approver_id;
                        }
                    }
                } else {
                    // semua approval sudah selesai
                    MtcMainModel::where('id', $approval->mtc_main_id)
                        ->update(['status' => 'approved']);
                }
            }
        });

        return response()->json([
            'status' => true,
            'message' => 'Data berhasil di-approve',
        ]);
    }

    public function reject(Request $request, $id)
    {
        $approval = MtcApprovalModel::where('id', $id)
            ->whereNull('source_app')
            ->where('status', 'pending')
            ->where(function ($q) {
                $user = Auth::user();
                $q->where('approver_id', $user->id)
                    ->orWhere('role', $user->role);
            })
            ->first();

        if (! $approval) {
            return response()->json([
                'status' => false,
                'message' => 'Data approval tidak ditemukan atau sudah diproses.',
            ], 404);
        }

        // Validasi: harus reject sesuai urutan level
        $hasPreviousPending = MtcApprovalModel::where('mtc_main_id', $approval->mtc_main_id)
            ->where('level', '<', $approval->level)
            ->where('status', '!=', 'approved')
            ->exists();

        if ($hasPreviousPending) {
            return response()->json([
                'status' => false,
                'message' => 'Proses approval harus dilakukan berurutan sesuai level.',
            ], 400);
        }

        DB::transaction(function () use ($approval, $request) {
            $approval->update([
                'status' => 'rejected',
                'action_at' => now(),
                'action_by' => Auth::id(),
                'catatan' => $request->catatan ?? null,
            ]);

            MtcMainModel::where('id', $approval->mtc_main_id)
                ->update(['status' => 'rejected']);

            NotificationsModel::where('notifiable_type', MtcMainModel::class)
                ->where('notifiable_id', $approval->mtc_main_id)
                ->delete();
        });

        return response()->json([
            'status' => true,
            'message' => 'Data Mtc berhasil direject',
        ]);
    }

    public function massApprove(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:mtc_approval,id'
        ]);

        $ids = $request->ids;
        $user = Auth::user();
        $ttdPath = $this->resolveTtdPath($user);

        DB::beginTransaction();
        try {
            $approvals = MtcApprovalModel::whereIn('id', $ids)
                ->whereNull('source_app')
                ->where('status', 'pending')
                ->where(function ($q) use ($user) {
                    $q->where('approver_id', $user->id)
                        ->orWhere('role', $user->role);
                })
                ->get();

            $approvedCount = 0;

            foreach ($approvals as $approval) {
                // Validasi: harus approve sesuai urutan level
                $hasPreviousPending = MtcApprovalModel::where('mtc_main_id', $approval->mtc_main_id)
                    ->where('level', '<', $approval->level)
                    ->where('status', '!=', 'approved')
                    ->exists();

                if ($hasPreviousPending) {
                    continue; // Skip jika tidak berurutan
                }

                // approve current level
                $approval->update([
                    'status' => 'approved',
                    'action_at' => now(),
                    'action_by' => $user->id,
                    'ttd' => $ttdPath,
                ]);

                NotificationsModel::where('user_id', $user->id)
                    ->where('notifiable_type', MtcMainModel::class)
                    ->where('notifiable_id', $approval->mtc_main_id)
                    ->delete();

                // cek apakah masih ada approval pending di level yang sama (misal dual staff level 2)
                $hasSameLevelPending = MtcApprovalModel::where('mtc_main_id', $approval->mtc_main_id)
                    ->where('level', $approval->level)
                    ->where('status', 'pending')
                    ->exists();

                if ($hasSameLevelPending) {
                    MtcMainModel::where('id', $approval->mtc_main_id)->update(['status' => 'waiting']);
                } else {
                    $nextLevel = MtcApprovalModel::where('mtc_main_id', $approval->mtc_main_id)
                        ->where('level', '>', $approval->level)
                        ->where('status', 'pending')
                        ->min('level');

                    if ($nextLevel !== null) {
                        MtcMainModel::where('id', $approval->mtc_main_id)->update(['status' => 'waiting']);

                        $nextApprovals = MtcApprovalModel::where('mtc_main_id', $approval->mtc_main_id)
                            ->where('level', $nextLevel)
                            ->where('status', 'pending')
                            ->get();

                        $mainRecord = MtcMainModel::find($approval->mtc_main_id);
                        $jenisMtc = $mainRecord ? $mainRecord->jenis_mtc : 'Maintenance';
                        $notifiedUserIds = [];

                        foreach ($nextApprovals as $nextApproval) {
                            if (!empty($nextApproval->approver_id) && !in_array($nextApproval->approver_id, $notifiedUserIds, true)) {
                                NotificationsModel::create([
                                    'user_id' => $nextApproval->approver_id,
                                    'notifiable_type' => MtcMainModel::class,
                                    'notifiable_id' => $approval->mtc_main_id,
                                    'title' => 'Approval Maintenance',
                                    'message' => 'Maintenance ' . $jenisMtc . ' tanggal ' . date('d F Y', strtotime($mainRecord->tanggal)) . ' menunggu persetujuan Anda',
                                    'url' => route('mtc.approval.index'),
                                    'is_read' => false,
                                ]);
                                $notifiedUserIds[] = $nextApproval->approver_id;
                            }
                        }
                    } else {
                        MtcMainModel::where('id', $approval->mtc_main_id)->update(['status' => 'approved']);
                    }
                }

                $approvedCount++;
            }

            DB::commit();

            if ($approvedCount === 0) {
                return response()->json([
                    'status' => false,
                    'message' => 'Tidak ada laporan valid yang dapat di-approve sesuai urutan level.'
                ], 422);
            }

            return response()->json([
                'status' => true,
                'message' => $approvedCount . ' data berhasil di-approve.'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    public function massReject(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:mtc_approval,id',
            'catatan' => 'required|string'
        ]);

        $ids = $request->ids;
        $catatan = $request->catatan;
        $user = Auth::user();

        DB::beginTransaction();
        try {
            $approvals = MtcApprovalModel::whereIn('id', $ids)
                ->whereNull('source_app')
                ->where('status', 'pending')
                ->where(function ($q) use ($user) {
                    $q->where('approver_id', $user->id)
                        ->orWhere('role', $user->role);
                })
                ->get();

            $rejectedCount = 0;

            foreach ($approvals as $approval) {
                // Validasi: harus reject sesuai urutan level
                $hasPreviousPending = MtcApprovalModel::where('mtc_main_id', $approval->mtc_main_id)
                    ->where('level', '<', $approval->level)
                    ->where('status', '!=', 'approved')
                    ->exists();

                if ($hasPreviousPending) {
                    continue; // Skip jika tidak berurutan
                }

                $approval->update([
                    'status' => 'rejected',
                    'action_at' => now(),
                    'action_by' => $user->id,
                    'catatan' => $catatan,
                ]);

                MtcMainModel::where('id', $approval->mtc_main_id)->update(['status' => 'rejected']);

                NotificationsModel::where('notifiable_type', MtcMainModel::class)
                    ->where('notifiable_id', $approval->mtc_main_id)
                    ->delete();

                $rejectedCount++;
            }

            DB::commit();

            if ($rejectedCount === 0) {
                return response()->json([
                    'status' => false,
                    'message' => 'Tidak ada laporan valid yang dapat di-reject sesuai urutan level.'
                ], 422);
            }

            return response()->json([
                'status' => true,
                'message' => $rejectedCount . ' data berhasil direject.'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }
}
