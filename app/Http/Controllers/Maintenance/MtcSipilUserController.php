<?php

namespace App\Http\Controllers\Maintenance;

use App\Http\Controllers\Controller;
use App\Models\Maintenance\MtcApprovalModel;
use App\Models\Maintenance\MtcChecklistResult;
use App\Models\Maintenance\MtcMainModel;
use App\Models\Maintenance\MtcMasterChecklist;
use App\Models\Maintenance\MtcMasterChecklistGroup;
use App\Models\Maintenance\MtcMasterMesinModel;
use App\Models\Maintenance\MtcSipilInspectionModel;
use App\Models\NotificationsModel;
use App\Models\User;
use App\Services\Maintenance\MtcApproverService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class MtcSipilUserController extends Controller
{
    private const LEGACY_SIPIL_FIELDS = [
        'plumbing',
        'plafon',
        'lantai',
        'dinding',
        'jendela',
        'pintu',
        'rooling_fast_door',
    ];

    public function index()
    {
        return view('maintenance.form.sipil_user');
    }

    private function authorizeApiRequest(Request $request)
    {
        $apiKey = env('MTC_EXTERNAL_API_KEY');
        if (!empty($apiKey) && !Auth::check()) {
            $provided = (string) $request->header('X-API-KEY', '');
            if (!hash_equals((string) $apiKey, $provided)) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Unauthorized: API key tidak valid.',
                ], 401);
            }
        }

        return null;
    }

    public function getConfig(Request $request)
    {
        if ($unauth = $this->authorizeApiRequest($request)) {
            return $unauth;
        }

        $approverService = app(MtcApproverService::class);
        $deptFilter = $request->query('dept') ?: $request->query('departemen');
        if (empty($deptFilter) && !$request->boolean('all_dept') && Auth::check()) {
            $deptFilter = Auth::user()->departemen;
        }
        $deptAliases = $approverService->resolveDeptAliases($deptFilter);

        $areaQuery = MtcMasterMesinModel::where('jenis_mtc', 'Sipil')
            ->orderBy('nama_mesin');

        if (!empty($deptAliases)) {
            $areaQuery->whereIn(DB::raw('LOWER(TRIM(COALESCE(dept, "")))'), $deptAliases);
        }

        $areas = $areaQuery->get(['id', 'nama_mesin', 'lokasi', 'dept'])
            ->map(function ($area) use ($approverService) {
                $area->dept_code = $approverService->normalizeDeptCode($area->dept);
                return $area;
            });

        $departemens = MtcMasterMesinModel::where('jenis_mtc', 'Sipil')
            ->whereNotNull('dept')
            ->where('dept', '!=', '')
            ->distinct()
            ->orderBy('dept')
            ->pluck('dept')
            ->values();

        $checklistGroups = MtcMasterChecklistGroup::where('jenis_mtc', 'Sipil User')
            ->where('is_active', true)
            ->with(['activeChecklists' => function ($q) {
                $q->orderBy('urutan');
            }])
            ->orderBy('urutan')
            ->get();

        $approvers = [
            'staff'      => $approverService->getApproversByPermission('mtc_approval_staff', $deptFilter, ['id', 'username', 'departemen']),
            'supervisor' => $approverService->getApproversByPermission('mtc_approval_supervisor', $deptFilter, ['id', 'username', 'departemen']),
        ];

        return response()->json([
            'status' => true,
            'data'   => [
                'areas'            => $areas,
                'departemens'      => $departemens,
                'checklist_groups' => $checklistGroups,
                'approvers'        => $approvers,
            ],
        ]);
    }

    public function store(Request $request)
    {
        if ($unauth = $this->authorizeApiRequest($request)) {
            return $unauth;
        }

        $validator = Validator::make($request->all(), [
            'tanggal'                    => ['required', 'date'],
            'waktu_mulai'                => ['required', 'string', 'max:20'],
            'waktu_selesai'              => ['nullable', 'string', 'max:20'],
            'area'                       => ['required', 'string', 'max:255'],
            'lokasi'                     => ['nullable', 'string', 'max:255'],
            'departemen'                 => ['required', 'string', 'max:100'],
            'catatan'                    => ['nullable', 'string'],
            'checklists'                 => ['required', 'array', 'min:1'],
            'checklists.*.checklist_id'  => ['nullable', 'integer'],
            'checklists.*.field_key'     => ['nullable', 'string', 'max:100'],
            'checklists.*.status'        => ['required', 'in:ok,ng,1,0,true,false,OK,NG'],
            'checklists.*.keterangan'    => ['nullable', 'string'],
            'staff_id'                   => ['nullable', 'exists:users,id'],
            'supervisor_id'              => ['nullable', 'exists:users,id'],
            'source_app'                 => ['nullable', 'string', 'max:50'],
            'submitted_by_name'          => ['nullable', 'string', 'max:100'],
            'created_by'                 => ['nullable', 'exists:users,id'],
            'external_approvers'         => ['nullable', 'array'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $checklistsInput = $request->input('checklists', []);

        // Validasi: item yang statusnya NG/Tidak wajib punya keterangan
        foreach ($checklistsInput as $idx => $item) {
            $rawStatus = strtolower((string) ($item['status'] ?? ''));
            $isNg = in_array($rawStatus, ['ng', '0', 'false'], true);
            $ket = trim((string) ($item['keterangan'] ?? ''));
            if ($isNg && $ket === '') {
                $label = $item['field_key'] ?? ('item #' . ($idx + 1));
                return response()->json([
                    'status'  => false,
                    'message' => "Keterangan wajib diisi untuk item '{$label}' yang berstatus Tidak (NG).",
                ], 422);
            }
        }

        // Resolve created_by (FK NOT NULL ke users.id)
        $createdById = Auth::id();
        if (!$createdById && $request->filled('created_by')) {
            $createdById = (int) $request->input('created_by');
        }
        if (!$createdById && $request->filled('submitted_by_name')) {
            $createdById = User::where('username', trim((string) $request->input('submitted_by_name')))->value('id');
        }
        if (!$createdById) {
            $createdById = User::orderBy('id')->value('id');
        }

        if (!$createdById) {
            return response()->json([
                'status'  => false,
                'message' => 'User pelapor tidak ditemukan.',
            ], 422);
        }

        $main = DB::transaction(function () use ($request, $checklistsInput, $createdById) {
            $staffId      = $request->input('staff_id');
            $supervisorId = $request->input('supervisor_id');
            $hasEngApproval = !empty($staffId) || !empty($supervisorId);

            // Build summary keterangan
            $keteranganParts = [];
            foreach ($checklistsInput as $item) {
                $ket = trim((string) ($item['keterangan'] ?? ''));
                if ($ket !== '') {
                    $key = trim((string) ($item['field_key'] ?? 'item'));
                    $keteranganParts[] = "{$key}: {$ket}";
                }
            }
            $keteranganSummary = !empty($keteranganParts) ? implode(' | ', $keteranganParts) : null;

            $submittedByName = trim((string) $request->input('submitted_by_name', ''));
            if ($submittedByName === '' && Auth::check()) {
                $submittedByName = Auth::user()->username;
            }

            $main = MtcMainModel::create([
                'jenis_mtc'          => 'Sipil User',
                'tanggal'            => $request->input('tanggal'),
                'waktu_mulai'        => $request->input('waktu_mulai'),
                'waktu_selesai'      => $request->input('waktu_selesai'),
                'area'               => $request->input('area'),
                'lokasi'             => $request->input('lokasi'),
                'departemen'         => $request->input('departemen'),
                'catatan'            => $request->input('catatan'),
                'keterangan'         => $keteranganSummary,
                'source_app'         => $request->input('source_app', 'engineering'),
                'submitted_by_name'  => $submittedByName ?: null,
                'external_approvers' => $request->input('external_approvers'),
                'status'             => $hasEngApproval ? 'pending' : 'approved',
                'created_by'         => $createdById,
            ]);

            // Preload checklist lookup for 'Sipil User' by field_key
            $masterByKey = MtcMasterChecklist::where('jenis_mtc', 'Sipil User')
                ->get()
                ->keyBy('field_key');

            $legacyPayload = [
                'mtc_main_id' => $main->id,
            ];

            foreach ($checklistsInput as $item) {
                $rawStatus = strtolower((string) ($item['status'] ?? ''));
                $isOk = in_array($rawStatus, ['ok', '1', 'true'], true);
                $statusStr = $isOk ? 'ok' : 'ng';
                $ket = trim((string) ($item['keterangan'] ?? ''));
                $fieldKey = trim((string) ($item['field_key'] ?? ''));

                if ($fieldKey !== '' && in_array($fieldKey, self::LEGACY_SIPIL_FIELDS, true)) {
                    $legacyPayload[$fieldKey] = $isOk;
                }

                $checklistId = !empty($item['checklist_id']) ? (int) $item['checklist_id'] : null;
                if (!$checklistId && $fieldKey !== '' && isset($masterByKey[$fieldKey])) {
                    $checklistId = $masterByKey[$fieldKey]->id;
                }

                if ($checklistId) {
                    MtcChecklistResult::create([
                        'mtc_main_id'  => $main->id,
                        'checklist_id' => $checklistId,
                        'status'       => $statusStr,
                        'nilai'        => null,
                        'keterangan'   => $ket !== '' ? $ket : null,
                    ]);
                }
            }

            MtcSipilInspectionModel::create($legacyPayload);

            // Approval Flow (Level 1 User auto-approved -> Level 2 Staff -> Level 3 Supervisor)
            if ($hasEngApproval) {
                $flows = [
                    [
                        'level'       => 1,
                        'role'        => 'user',
                        'approver_id' => $createdById,
                        'auto'        => true,
                    ],
                ];

                if (!empty($staffId)) {
                    $flows[] = [
                        'level'       => 2,
                        'role'        => 'staff',
                        'approver_id' => $staffId,
                        'auto'        => false,
                    ];
                }

                if (!empty($supervisorId)) {
                    $flows[] = [
                        'level'       => !empty($staffId) ? 3 : 2,
                        'role'        => 'supervisor',
                        'approver_id' => $supervisorId,
                        'auto'        => false,
                    ];
                }

                $notificationSent = false;
                foreach ($flows as $flow) {
                    $isAuto = $flow['auto'];

                    MtcApprovalModel::create([
                        'mtc_main_id' => $main->id,
                        'level'       => $flow['level'],
                        'role'        => $flow['role'],
                        'approver_id' => $flow['approver_id'],
                        'status'      => $isAuto ? 'approved' : 'pending',
                        'ttd'         => $isAuto ? 'mtc/ttd/ttd_teknisi.jpeg' : null,
                        'action_at'   => $isAuto ? now() : null,
                        'action_by'   => $isAuto ? $createdById : null,
                    ]);

                    if (!$isAuto && !$notificationSent) {
                        NotificationsModel::create([
                            'user_id'         => $flow['approver_id'],
                            'notifiable_type' => MtcMainModel::class,
                            'notifiable_id'   => $main->id,
                            'title'           => 'Approval Inspeksi Sipil (User)',
                            'message'         => 'Inspeksi Sipil User area ' . $main->area . ' tanggal ' . date('d F Y', strtotime($main->tanggal)) . ' menunggu persetujuan Anda',
                            'url'             => route('mtc.approval.index'),
                            'is_read'         => false,
                        ]);
                        $notificationSent = true;
                    }
                }
            }

            return $main;
        });

        return response()->json([
            'status'  => true,
            'message' => 'Data inspeksi sipil user berhasil disimpan',
            'data'    => [
                'id' => $main->id,
            ],
        ], 201);
    }

    public function getData(Request $request)
    {
        if ($unauth = $this->authorizeApiRequest($request)) {
            return $unauth;
        }

        $query = MtcMainModel::query()
            ->where('jenis_mtc', 'Sipil User')
            ->with([
                'createdBy:id,username',
                'checklistResults.checklist.group',
                'approvals.approver:id,username',
            ]);

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereDate('tanggal', '>=', $request->start_date)
                ->whereDate('tanggal', '<=', $request->end_date);
        } elseif ($request->filled('start_date')) {
            $query->whereDate('tanggal', '>=', $request->start_date);
        } elseif ($request->filled('end_date')) {
            $query->whereDate('tanggal', '<=', $request->end_date);
        }

        if ($request->filled('area')) {
            $query->where('area', 'like', '%' . $request->area . '%');
        }

        if ($request->filled('departemen')) {
            $query->where('departemen', 'like', '%' . $request->departemen . '%');
        }

        if ($request->filled('source_app')) {
            $query->where('source_app', $request->source_app);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $total = $query->count();
        $start = max(0, (int) $request->input('start', 0));
        $length = max(1, min(100, (int) $request->input('length', 20)));

        $data = $query->orderBy('tanggal', 'desc')
            ->orderBy('id', 'desc')
            ->skip($start)
            ->take($length)
            ->get();

        return response()->json([
            'status'          => true,
            'recordsTotal'    => $total,
            'recordsFiltered' => $total,
            'data'            => $data,
        ]);
    }

    public function detail(Request $request, $id)
    {
        if ($unauth = $this->authorizeApiRequest($request)) {
            return $unauth;
        }

        $main = MtcMainModel::where('jenis_mtc', 'Sipil User')
            ->where('id', $id)
            ->with([
                'createdBy:id,username',
                'sipil',
                'checklistResults.checklist.group',
                'approvals.approver:id,username',
            ])
            ->first();

        if (!$main) {
            return response()->json([
                'status'  => false,
                'message' => 'Data inspeksi sipil user tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data'   => $main,
        ]);
    }
}
