<?php

namespace App\Http\Controllers\Maintenance;

use App\Http\Controllers\Controller;
use App\Models\Maintenance\MtcAgendaModel;
use App\Models\Maintenance\MtcApprovalModel;
use App\Models\Maintenance\MtcChecklistResult;
use App\Models\Maintenance\MtcMainModel;
use App\Models\Maintenance\MtcMasterChecklist;
use App\Models\Maintenance\MtcMasterChecklistGroup;
use App\Models\Maintenance\MtcMasterMesinModel;
use App\Models\Maintenance\MtcSipilInspectionModel;
use App\Models\NotificationsModel;
use App\Models\User;
use App\Services\Maintenance\MaintenancePdfService;
use App\Services\Maintenance\MtcApproverService;
use Carbon\Carbon;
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

    private function validateNgChecklistKeterangan(array $checklistsInput): ?string
    {
        foreach ($checklistsInput as $idx => $item) {
            $rawStatus = strtolower((string) ($item['status'] ?? ''));
            $isNg = in_array($rawStatus, ['ng', '0', 'false'], true);
            $ket = trim((string) ($item['keterangan'] ?? ''));
            if ($isNg && $ket === '') {
                $label = $item['field_key'] ?? ('item #' . ($idx + 1));
                return "Keterangan wajib diisi untuk item '{$label}' yang berstatus Tidak (NG).";
            }
        }

        return null;
    }

    private function buildKeteranganSummary(array $checklistsInput): ?string
    {
        $keteranganParts = [];
        foreach ($checklistsInput as $item) {
            $ket = trim((string) ($item['keterangan'] ?? ''));
            if ($ket !== '') {
                $key = trim((string) ($item['field_key'] ?? 'item'));
                $keteranganParts[] = "{$key}: {$ket}";
            }
        }

        return !empty($keteranganParts) ? implode(' | ', $keteranganParts) : null;
    }

    private function syncChecklistsAndLegacy(MtcMainModel $main, array $checklistsInput): void
    {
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

        MtcSipilInspectionModel::updateOrCreate(
            ['mtc_main_id' => $main->id],
            $legacyPayload
        );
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
            'tanggal'                            => ['required', 'date'],
            'waktu_mulai'                        => ['required', 'string', 'max:20'],
            'waktu_selesai'                      => ['nullable', 'string', 'max:20'],
            'area'                               => ['required', 'string', 'max:255'],
            'lokasi'                             => ['nullable', 'string', 'max:255'],
            'departemen'                         => ['required', 'string', 'max:100'],
            'catatan'                            => ['nullable', 'string'],
            'checklists'                         => ['required', 'array', 'min:1'],
            'checklists.*.checklist_id'          => ['nullable', 'integer'],
            'checklists.*.field_key'             => ['nullable', 'string', 'max:100'],
            'checklists.*.status'                => ['required', 'in:ok,ng,1,0,true,false,OK,NG'],
            'checklists.*.keterangan'            => ['nullable', 'string'],
            'staff_id'                           => ['nullable', 'exists:users,id'],
            'supervisor_id'                      => ['nullable', 'exists:users,id'],
            'source_app'                         => ['nullable', 'string', 'max:50'],
            'submitted_by_id'                    => ['nullable', 'integer'],
            'submitted_by_name'                  => ['nullable', 'string', 'max:100'],
            'created_by'                         => ['nullable', 'exists:users,id'],
            'external_approvers'                 => ['nullable', 'array'],
            'external_approvers.*.level'         => ['required_with:external_approvers', 'integer', 'min:1'],
            'external_approvers.*.role'          => ['required_with:external_approvers', 'in:user,staff,supervisor'],
            'external_approvers.*.approver_id'   => ['nullable', 'integer'],
            'external_approvers.*.approver_name' => ['nullable', 'string', 'max:120'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $checklistsInput = $request->input('checklists', []);

        if ($ngError = $this->validateNgChecklistKeterangan($checklistsInput)) {
            return response()->json([
                'status'  => false,
                'message' => $ngError,
            ], 422);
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

        $result = DB::transaction(function () use ($request, $checklistsInput, $createdById) {
            $staffId      = $request->input('staff_id');
            $supervisorId = $request->input('supervisor_id');
            $hasEngApproval = !empty($staffId) || !empty($supervisorId);

            $externalApprovers = collect($request->input('external_approvers', []))
                ->filter(fn($a) => !empty($a['approver_id']) || !empty($a['approver_name']))
                ->sortBy('level')
                ->values();

            $hasAnyApproval = $hasEngApproval || $externalApprovers->isNotEmpty();

            $keteranganSummary = $this->buildKeteranganSummary($checklistsInput);

            $submittedByName = trim((string) $request->input('submitted_by_name', ''));
            if ($submittedByName === '' && Auth::check()) {
                $submittedByName = Auth::user()->username;
            }

            $sourceApp = $request->input('source_app', 'engineering');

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
                'source_app'         => $sourceApp,
                'submitted_by_name'  => $submittedByName ?: null,
                'external_approvers' => $request->input('external_approvers'),
                'status'             => $hasAnyApproval ? 'pending' : 'approved',
                'created_by'         => $createdById,
            ]);

            $this->syncChecklistsAndLegacy($main, $checklistsInput);

            $nextApproval = null;

            // Internal Engineering Approval Flow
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
            } elseif ($externalApprovers->isNotEmpty()) {
                // External Portal Approval Flow (Level 1 User auto-approved -> Level 2..N external portal approvers)
                MtcApprovalModel::create([
                    'mtc_main_id'             => $main->id,
                    'level'                   => 1,
                    'role'                    => 'user',
                    'source_app'              => $sourceApp,
                    'approver_id'             => null,
                    'external_approver_id'    => $request->input('submitted_by_id'),
                    'external_approver_name'  => $submittedByName ?: 'User',
                    'status'                  => 'approved',
                    'ttd'                     => 'mtc/ttd/ttd_teknisi.jpeg',
                    'action_at'               => now(),
                    'action_by'               => null,
                    'external_action_by_id'   => $request->input('submitted_by_id'),
                    'external_action_by_name' => $submittedByName ?: 'User',
                ]);

                foreach ($externalApprovers as $ext) {
                    if (($ext['role'] ?? '') === 'user' && (int) ($ext['level'] ?? 0) === 1) {
                        continue;
                    }

                    $createdApproval = MtcApprovalModel::create([
                        'mtc_main_id'            => $main->id,
                        'level'                  => (int) $ext['level'],
                        'role'                   => $ext['role'],
                        'source_app'             => $sourceApp,
                        'approver_id'            => null,
                        'external_approver_id'   => $ext['approver_id'] ?? null,
                        'external_approver_name' => $ext['approver_name'] ?? null,
                        'status'                 => 'pending',
                    ]);

                    if (!$nextApproval) {
                        $nextApproval = [
                            'id'                     => $createdApproval->id,
                            'level'                  => $createdApproval->level,
                            'role'                   => $createdApproval->role,
                            'external_approver_id'   => $createdApproval->external_approver_id,
                            'external_approver_name' => $createdApproval->external_approver_name,
                        ];
                    }
                }
            }

            return [
                'main'          => $main,
                'next_approval' => $nextApproval,
            ];
        });

        return response()->json([
            'status'  => true,
            'message' => 'Data inspeksi sipil user berhasil disimpan',
            'data'    => [
                'id'            => $result['main']->id,
                'next_approval' => $result['next_approval'],
            ],
        ], 201);
    }

    public function getData(Request $request)
    {
        if ($unauth = $this->authorizeApiRequest($request)) {
            return $unauth;
        }

        $query = MtcMainModel::query()
            ->with([
                'createdBy:id,username',
                'sipil',
                'kebutuhanMaterial',
                'penggantianMaterial',
                'checklistResults.checklist.group',
                'approvals.approver:id,username',
            ]);

        if ($request->filled('jenis_mtc') && in_array($request->jenis_mtc, ['Sipil', 'Sipil User'], true)) {
            $query->where('jenis_mtc', $request->jenis_mtc);
        } else {
            $query->whereIn('jenis_mtc', ['Sipil', 'Sipil User']);
        }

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

        if ($request->filled('dept')) {
            $deptAliases = app(MtcApproverService::class)->resolveDeptAliases($request->query('dept'));
            $sourceApp = $request->query('source_app');

            $query->where(function ($q) use ($deptAliases, $sourceApp) {
                if (!empty($deptAliases)) {
                    $q->whereIn(DB::raw('LOWER(TRIM(COALESCE(departemen, "")))'), $deptAliases);
                }

                if (!empty($sourceApp)) {
                    $method = !empty($deptAliases) ? 'orWhere' : 'where';
                    $q->{$method}('source_app', $sourceApp)
                        ->orWhereHas('approvals', function ($a) use ($sourceApp) {
                            $a->where('source_app', $sourceApp);
                        });
                }
            });
        } elseif ($request->filled('source_app')) {
            $query->where('source_app', $request->source_app);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->where('area', 'like', '%' . $search . '%')
                    ->orWhere('lokasi', 'like', '%' . $search . '%')
                    ->orWhere('submitted_by_name', 'like', '%' . $search . '%')
                    ->orWhere('catatan', 'like', '%' . $search . '%');
            });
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

        $main = MtcMainModel::whereIn('jenis_mtc', ['Sipil', 'Sipil User'])
            ->where('id', $id)
            ->with([
                'createdBy:id,username',
                'sipil',
                'kebutuhanMaterial',
                'penggantianMaterial',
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

    public function update(Request $request, $id)
    {
        if ($unauth = $this->authorizeApiRequest($request)) {
            return $unauth;
        }

        $main = MtcMainModel::whereIn('jenis_mtc', ['Sipil', 'Sipil User'])
            ->where('id', $id)
            ->first();

        if (!$main) {
            return response()->json([
                'status'  => false,
                'message' => 'Data inspeksi sipil user tidak ditemukan.',
            ], 404);
        }

        if ($request->filled('source_app') && $main->source_app !== $request->input('source_app')) {
            return response()->json([
                'status'  => false,
                'message' => 'Akses ditolak: sumber aplikasi tidak sesuai.',
            ], 403);
        }

        if ($main->status === 'approved' && !$request->boolean('allow_edit_approved')) {
            return response()->json([
                'status'  => false,
                'message' => 'Data yang sudah disetujui final tidak dapat diubah.',
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'tanggal'                   => ['required', 'date'],
            'waktu_mulai'               => ['required', 'string', 'max:20'],
            'waktu_selesai'             => ['nullable', 'string', 'max:20'],
            'area'                      => ['required', 'string', 'max:255'],
            'lokasi'                    => ['nullable', 'string', 'max:255'],
            'departemen'                => ['required', 'string', 'max:100'],
            'catatan'                   => ['nullable', 'string'],
            'checklists'                => ['required', 'array', 'min:1'],
            'checklists.*.checklist_id' => ['nullable', 'integer'],
            'checklists.*.field_key'    => ['nullable', 'string', 'max:100'],
            'checklists.*.status'       => ['required', 'in:ok,ng,1,0,true,false,OK,NG'],
            'checklists.*.keterangan'   => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $checklistsInput = $request->input('checklists', []);

        if ($ngError = $this->validateNgChecklistKeterangan($checklistsInput)) {
            return response()->json([
                'status'  => false,
                'message' => $ngError,
            ], 422);
        }

        DB::transaction(function () use ($request, $main, $checklistsInput) {
            $wasRejected = $main->status === 'rejected';

            $main->update([
                'tanggal'       => $request->input('tanggal'),
                'waktu_mulai'   => $request->input('waktu_mulai'),
                'waktu_selesai' => $request->input('waktu_selesai'),
                'area'          => $request->input('area'),
                'lokasi'        => $request->input('lokasi'),
                'departemen'    => $request->input('departemen'),
                'catatan'       => $request->input('catatan'),
                'keterangan'    => $this->buildKeteranganSummary($checklistsInput),
                'status'        => $wasRejected ? 'pending' : $main->status,
            ]);

            MtcChecklistResult::where('mtc_main_id', $main->id)->delete();
            $this->syncChecklistsAndLegacy($main, $checklistsInput);

            if ($wasRejected) {
                MtcApprovalModel::where('mtc_main_id', $main->id)
                    ->where('level', '>', 1)
                    ->update([
                        'status'                  => 'pending',
                        'action_at'               => null,
                        'action_by'               => null,
                        'external_action_by_id'   => null,
                        'external_action_by_name' => null,
                        'catatan'                 => null,
                        'ttd'                     => null,
                    ]);
            }
        });

        return response()->json([
            'status'  => true,
            'message' => 'Data inspeksi sipil user berhasil diperbarui.',
            'data'    => ['id' => $main->id],
        ]);
    }

    public function destroy(Request $request, $id)
    {
        if ($unauth = $this->authorizeApiRequest($request)) {
            return $unauth;
        }

        $main = MtcMainModel::whereIn('jenis_mtc', ['Sipil', 'Sipil User'])
            ->where('id', $id)
            ->first();

        if (!$main) {
            return response()->json([
                'status'  => false,
                'message' => 'Data inspeksi sipil user tidak ditemukan.',
            ], 404);
        }

        $sourceApp = $request->query('source_app') ?: $request->input('source_app');
        if (!empty($sourceApp) && $main->source_app !== $sourceApp) {
            return response()->json([
                'status'  => false,
                'message' => 'Akses ditolak: sumber aplikasi tidak sesuai.',
            ], 403);
        }

        DB::transaction(function () use ($main) {
            NotificationsModel::where([
                'notifiable_type' => MtcMainModel::class,
                'notifiable_id'   => $main->id,
            ])->delete();

            $main->delete();
        });

        return response()->json([
            'status'  => true,
            'message' => 'Data inspeksi sipil user berhasil dihapus.',
        ]);
    }

    public function tracking(Request $request, $id)
    {
        if ($unauth = $this->authorizeApiRequest($request)) {
            return $unauth;
        }

        $main = MtcMainModel::whereIn('jenis_mtc', ['Sipil', 'Sipil User'])
            ->where('id', $id)
            ->first();

        if (!$main) {
            return response()->json([
                'status'  => false,
                'message' => 'Data inspeksi sipil user tidak ditemukan.',
            ], 404);
        }

        $approvals = MtcApprovalModel::where('mtc_main_id', $id)
            ->with(['approver:id,username', 'actionBy:id,username'])
            ->orderBy('level')
            ->get()
            ->map(function ($a) {
                return [
                    'id'                      => $a->id,
                    'level'                   => $a->level,
                    'role'                    => ucfirst((string) $a->role),
                    'status'                  => $a->status,
                    'approver'                => $a->approver->username ?? $a->external_approver_name ?? '-',
                    'external_approver_id'    => $a->external_approver_id,
                    'action_by'               => $a->actionBy->username ?? $a->external_action_by_name ?? null,
                    'external_action_by_id'   => $a->external_action_by_id,
                    'catatan'                 => $a->catatan,
                    'action_at'               => $a->action_at,
                ];
            });

        return response()->json([
            'status' => true,
            'data'   => $approvals,
        ]);
    }

    public function download(Request $request, $id)
    {
        if ($unauth = $this->authorizeApiRequest($request)) {
            return $unauth;
        }

        $main = MtcMainModel::whereIn('jenis_mtc', ['Sipil', 'Sipil User'])
            ->where('id', $id)
            ->first(['id', 'jenis_mtc']);

        if (!$main) {
            return response()->json([
                'status'  => false,
                'message' => 'Data inspeksi sipil tidak ditemukan.',
            ], 404);
        }

        return app(MaintenancePdfService::class)->download($main->jenis_mtc, $id);
    }

    public function getApprovals(Request $request)
    {
        if ($unauth = $this->authorizeApiRequest($request)) {
            return $unauth;
        }

        $validator = Validator::make($request->all(), [
            'source_app'  => ['required', 'string', 'max:50'],
            'approver_id' => ['nullable', 'integer'],
            'status'      => ['nullable', 'in:pending,approved,rejected,all'],
            'is_admin'    => ['nullable'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $sourceApp = $request->query('source_app');
        $status = $request->query('status', 'pending');
        $isAdmin = $request->boolean('is_admin');
        $approverId = $request->query('approver_id');

        $query = MtcApprovalModel::query()
            ->with([
                'main.createdBy:id,username',
                'main.sipil',
                'main.kebutuhanMaterial',
                'main.penggantianMaterial',
                'main.checklistResults.checklist.group',
                'main.approvals.approver:id,username',
            ])
            ->where('source_app', $sourceApp)
            ->where('level', '>', 1)
            ->whereHas('main', function ($q) {
                $q->whereIn('jenis_mtc', ['Sipil', 'Sipil User']);
            });

        if (!empty($approverId) && !($isAdmin && !$request->filled('approver_id'))) {
            $query->where('external_approver_id', (int) $approverId);
        } elseif (!$isAdmin) {
            return response()->json([
                'status'  => false,
                'message' => 'Parameter approver_id wajib diisi untuk non-admin.',
            ], 422);
        }

        if ($status === 'pending') {
            $query->where('status', 'pending')
                ->whereHas('main', function ($q) {
                    $q->whereIn('status', ['pending', 'waiting']);
                })
                ->whereNotExists(function ($sub) {
                    $sub->select(DB::raw(1))
                        ->from('mtc_approval as prev')
                        ->whereColumn('prev.mtc_main_id', 'mtc_approval.mtc_main_id')
                        ->whereColumn('prev.level', '<', 'mtc_approval.level')
                        ->where('prev.status', '!=', 'approved');
                });
        } elseif (in_array($status, ['approved', 'rejected'], true)) {
            $query->where('status', $status);
        }

        $approvals = $query->orderBy('level')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'status' => true,
            'data'   => $approvals,
        ]);
    }

    public function approveExternal(Request $request, $approvalId)
    {
        if ($unauth = $this->authorizeApiRequest($request)) {
            return $unauth;
        }

        $validator = Validator::make($request->all(), [
            'source_app'    => ['required', 'string', 'max:50'],
            'approver_id'   => ['required', 'integer'],
            'approver_name' => ['nullable', 'string', 'max:120'],
            'is_admin'      => ['nullable', 'boolean'],
            'ttd'           => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $sourceApp = $request->input('source_app');
        $approverId = (int) $request->input('approver_id');
        $isAdmin = $request->boolean('is_admin');

        $query = MtcApprovalModel::where('id', $approvalId)
            ->where('source_app', $sourceApp)
            ->where('status', 'pending');

        if (!$isAdmin) {
            $query->where('external_approver_id', $approverId);
        }

        $approval = $query->first();

        if (!$approval) {
            return response()->json([
                'status'  => false,
                'message' => 'Data approval tidak ditemukan atau sudah diproses.',
            ], 404);
        }

        $hasPreviousPending = MtcApprovalModel::where('mtc_main_id', $approval->mtc_main_id)
            ->where('level', '<', $approval->level)
            ->where('status', '!=', 'approved')
            ->exists();

        if ($hasPreviousPending) {
            return response()->json([
                'status'  => false,
                'message' => 'Persetujuan harus dilakukan berurutan sesuai level.',
            ], 400);
        }

        $outcome = DB::transaction(function () use ($approval, $request, $sourceApp, $approverId) {
            $ttdPath = $request->input('ttd') ?: ('mtc/ttd/ttd_user_' . $sourceApp . '.jpeg');
            $actorName = $request->input('approver_name') ?: null;

            $updateData = [
                'status'                  => 'approved',
                'action_at'               => now(),
                'ttd'                     => $ttdPath,
                'external_action_by_id'   => $approverId,
                'external_action_by_name' => $actorName,
            ];

            if ($actorName && empty($approval->external_approver_name)) {
                $updateData['external_approver_name'] = $actorName;
            }

            $approval->update($updateData);

            $nextApproval = MtcApprovalModel::where('mtc_main_id', $approval->mtc_main_id)
                ->where('level', '>', $approval->level)
                ->where('status', 'pending')
                ->orderBy('level', 'asc')
                ->first();

            if ($nextApproval) {
                $mainStatus = 'waiting';
                MtcMainModel::where('id', $approval->mtc_main_id)->update(['status' => $mainStatus]);
            } else {
                $mainStatus = 'approved';
                MtcMainModel::where('id', $approval->mtc_main_id)->update(['status' => $mainStatus]);
            }

            $mainRecord = MtcMainModel::find($approval->mtc_main_id);

            return [
                'main_status'  => $mainStatus,
                'next_approval' => $nextApproval ? [
                    'id'                     => $nextApproval->id,
                    'mtc_main_id'            => $nextApproval->mtc_main_id,
                    'level'                  => $nextApproval->level,
                    'role'                   => $nextApproval->role,
                    'external_approver_id'   => $nextApproval->external_approver_id,
                    'external_approver_name' => $nextApproval->external_approver_name,
                    'area'                   => $mainRecord?->area,
                    'tanggal'                => $mainRecord?->tanggal ? date('Y-m-d', strtotime($mainRecord->tanggal)) : null,
                ] : null,
            ];
        });

        return response()->json([
            'status'  => true,
            'message' => 'Data berhasil di-approve.',
            'data'    => $outcome,
        ]);
    }

    public function rejectExternal(Request $request, $approvalId)
    {
        if ($unauth = $this->authorizeApiRequest($request)) {
            return $unauth;
        }

        $validator = Validator::make($request->all(), [
            'source_app'    => ['required', 'string', 'max:50'],
            'approver_id'   => ['required', 'integer'],
            'approver_name' => ['nullable', 'string', 'max:120'],
            'catatan'       => ['required', 'string'],
            'is_admin'      => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $sourceApp = $request->input('source_app');
        $approverId = (int) $request->input('approver_id');
        $isAdmin = $request->boolean('is_admin');

        $query = MtcApprovalModel::where('id', $approvalId)
            ->where('source_app', $sourceApp)
            ->where('status', 'pending');

        if (!$isAdmin) {
            $query->where('external_approver_id', $approverId);
        }

        $approval = $query->first();

        if (!$approval) {
            return response()->json([
                'status'  => false,
                'message' => 'Data approval tidak ditemukan atau sudah diproses.',
            ], 404);
        }

        $hasPreviousPending = MtcApprovalModel::where('mtc_main_id', $approval->mtc_main_id)
            ->where('level', '<', $approval->level)
            ->where('status', '!=', 'approved')
            ->exists();

        if ($hasPreviousPending) {
            return response()->json([
                'status'  => false,
                'message' => 'Proses approval harus dilakukan berurutan sesuai level.',
            ], 400);
        }

        DB::transaction(function () use ($approval, $request, $approverId) {
            $approval->update([
                'status'                  => 'rejected',
                'action_at'               => now(),
                'catatan'                 => $request->input('catatan'),
                'external_action_by_id'   => $approverId,
                'external_action_by_name' => $request->input('approver_name') ?: null,
            ]);

            MtcMainModel::where('id', $approval->mtc_main_id)
                ->update(['status' => 'rejected']);
        });

        return response()->json([
            'status'  => true,
            'message' => 'Data inspeksi berhasil di-reject.',
        ]);
    }

    public function massApproveExternal(Request $request)
    {
        if ($unauth = $this->authorizeApiRequest($request)) {
            return $unauth;
        }

        $validator = Validator::make($request->all(), [
            'source_app'    => ['required', 'string', 'max:50'],
            'approver_id'   => ['required', 'integer'],
            'approver_name' => ['nullable', 'string', 'max:120'],
            'ids'           => ['required', 'array', 'min:1'],
            'ids.*'         => ['integer'],
            'is_admin'      => ['nullable', 'boolean'],
            'ttd'           => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $sourceApp = $request->input('source_app');
        $approverId = (int) $request->input('approver_id');
        $isAdmin = $request->boolean('is_admin');
        $ttdPath = $request->input('ttd') ?: ('mtc/ttd/ttd_user_' . $sourceApp . '.jpeg');

        DB::beginTransaction();
        try {
            $query = MtcApprovalModel::whereIn('id', $request->input('ids'))
                ->where('source_app', $sourceApp)
                ->where('status', 'pending');

            if (!$isAdmin) {
                $query->where('external_approver_id', $approverId);
            }

            $approvals = $query->get();
            $approvedCount = 0;
            $nextApprovals = [];

            foreach ($approvals as $approval) {
                $hasPreviousPending = MtcApprovalModel::where('mtc_main_id', $approval->mtc_main_id)
                    ->where('level', '<', $approval->level)
                    ->where('status', '!=', 'approved')
                    ->exists();

                if ($hasPreviousPending) {
                    continue;
                }

                $approval->update([
                    'status'                  => 'approved',
                    'action_at'               => now(),
                    'ttd'                     => $ttdPath,
                    'external_action_by_id'   => $approverId,
                    'external_action_by_name' => $request->input('approver_name') ?: null,
                ]);

                $nextApproval = MtcApprovalModel::where('mtc_main_id', $approval->mtc_main_id)
                    ->where('level', '>', $approval->level)
                    ->where('status', 'pending')
                    ->orderBy('level', 'asc')
                    ->first();

                if ($nextApproval) {
                    MtcMainModel::where('id', $approval->mtc_main_id)->update(['status' => 'waiting']);
                    $mainRecord = MtcMainModel::find($approval->mtc_main_id);
                    $nextApprovals[] = [
                        'id'                     => $nextApproval->id,
                        'mtc_main_id'            => $nextApproval->mtc_main_id,
                        'level'                  => $nextApproval->level,
                        'role'                   => $nextApproval->role,
                        'external_approver_id'   => $nextApproval->external_approver_id,
                        'external_approver_name' => $nextApproval->external_approver_name,
                        'area'                   => $mainRecord?->area,
                        'tanggal'                => $mainRecord?->tanggal ? date('Y-m-d', strtotime($mainRecord->tanggal)) : null,
                    ];
                } else {
                    MtcMainModel::where('id', $approval->mtc_main_id)->update(['status' => 'approved']);
                }

                $approvedCount++;
            }

            DB::commit();

            if ($approvedCount === 0) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Tidak ada laporan valid yang dapat di-approve sesuai urutan level.',
                ], 422);
            }

            return response()->json([
                'status'  => true,
                'message' => $approvedCount . ' data berhasil di-approve.',
                'data'    => [
                    'approved_count' => $approvedCount,
                    'next_approvals' => $nextApprovals,
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function massRejectExternal(Request $request)
    {
        if ($unauth = $this->authorizeApiRequest($request)) {
            return $unauth;
        }

        $validator = Validator::make($request->all(), [
            'source_app'    => ['required', 'string', 'max:50'],
            'approver_id'   => ['required', 'integer'],
            'approver_name' => ['nullable', 'string', 'max:120'],
            'ids'           => ['required', 'array', 'min:1'],
            'ids.*'         => ['integer'],
            'catatan'       => ['required', 'string'],
            'is_admin'      => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $sourceApp = $request->input('source_app');
        $approverId = (int) $request->input('approver_id');
        $isAdmin = $request->boolean('is_admin');
        $catatan = $request->input('catatan');

        DB::beginTransaction();
        try {
            $query = MtcApprovalModel::whereIn('id', $request->input('ids'))
                ->where('source_app', $sourceApp)
                ->where('status', 'pending');

            if (!$isAdmin) {
                $query->where('external_approver_id', $approverId);
            }

            $approvals = $query->get();
            $rejectedCount = 0;

            foreach ($approvals as $approval) {
                $hasPreviousPending = MtcApprovalModel::where('mtc_main_id', $approval->mtc_main_id)
                    ->where('level', '<', $approval->level)
                    ->where('status', '!=', 'approved')
                    ->exists();

                if ($hasPreviousPending) {
                    continue;
                }

                $approval->update([
                    'status'                  => 'rejected',
                    'action_at'               => now(),
                    'catatan'                 => $catatan,
                    'external_action_by_id'   => $approverId,
                    'external_action_by_name' => $request->input('approver_name') ?: null,
                ]);

                MtcMainModel::where('id', $approval->mtc_main_id)->update(['status' => 'rejected']);
                $rejectedCount++;
            }

            DB::commit();

            if ($rejectedCount === 0) {
                return response()->json([
                    'status'  => false,
                    'message' => 'Tidak ada laporan valid yang dapat di-reject sesuai urutan level.',
                ], 422);
            }

            return response()->json([
                'status'  => true,
                'message' => $rejectedCount . ' data berhasil di-reject.',
                'data'    => [
                    'rejected_count' => $rejectedCount,
                ],
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status'  => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function getAgenda(Request $request)
    {
        if ($unauth = $this->authorizeApiRequest($request)) {
            return $unauth;
        }

        $tahun = (int) $request->query('tahun', Carbon::today()->year);
        $bulanParam = $request->query('bulan', 'all');
        $deptFilter = $request->query('dept') ?: $request->query('departemen');
        $search = trim((string) $request->query('search', ''));

        $approverService = app(MtcApproverService::class);
        $deptAliases = $approverService->resolveDeptAliases($deptFilter);

        $areaQuery = MtcMasterMesinModel::where('jenis_mtc', 'Sipil')
            ->where('aktif', true)
            ->orderBy('nama_mesin');

        if (!empty($deptAliases)) {
            $areaQuery->whereIn(DB::raw('LOWER(TRIM(COALESCE(dept, "")))'), $deptAliases);
        }

        if ($search !== '') {
            $areaQuery->where(function ($q) use ($search) {
                $q->where('nama_mesin', 'like', '%' . $search . '%')
                    ->orWhere('lokasi', 'like', '%' . $search . '%');
            });
        }

        $areas = $areaQuery->get(['id', 'nama_mesin', 'kode_mesin', 'lokasi', 'dept']);
        $areaIds = $areas->pluck('id')->all();

        $bulanList = ($bulanParam !== 'all' && is_numeric($bulanParam) && (int) $bulanParam >= 1 && (int) $bulanParam <= 12)
            ? [(int) $bulanParam]
            : range(1, 12);

        $plansQuery = MtcAgendaModel::whereIn('mesin_id', !empty($areaIds) ? $areaIds : [0])
            ->where('tahun', $tahun);

        if (count($bulanList) === 1) {
            $plansQuery->where('bulan', $bulanList[0]);
        }

        $plans = $plansQuery->orderBy('bulan')
            ->orderBy('minggu_ke')
            ->orderBy('tanggal')
            ->get();

        $plansByAreaMonth = [];
        foreach ($plans as $plan) {
            $wk = (int) ($plan->minggu_ke ?: 1);
            $plansByAreaMonth[$plan->mesin_id][$plan->bulan][$wk][] = [
                'id'        => $plan->id,
                'paket'     => $plan->paket,
                'minggu_ke' => $wk,
                'tanggal'   => $plan->tanggal ? $plan->tanggal->format('Y-m-d') : null,
            ];
        }

        $areaNames = $areas->pluck('nama_mesin')->filter()->values()->all();
        $areaCodes = $areas->pluck('kode_mesin')->filter()->values()->all();
        $matchNames = array_values(array_unique(array_merge($areaNames, $areaCodes)));

        $actualRows = !empty($matchNames)
            ? MtcMainModel::whereIn('jenis_mtc', ['Sipil', 'Sipil User'])
                ->whereYear('tanggal', $tahun)
                ->whereIn('area', $matchNames)
                ->orderBy('tanggal')
                ->get(['id', 'jenis_mtc', 'area', 'tanggal', 'paket', 'status'])
            : collect();

        $actualsByKey = [];
        foreach ($actualRows as $row) {
            $k = strtolower(trim((string) $row->area));
            $actualsByKey[$k][] = [
                'id'        => $row->id,
                'jenis_mtc' => $row->jenis_mtc,
                'tanggal'   => Carbon::parse($row->tanggal),
                'paket'     => $row->paket,
                'status'    => $row->status,
            ];
        }

        $weekRanges = [];
        foreach (range(1, 12) as $m) {
            $daysInMonth = Carbon::createFromDate($tahun, $m, 1)->daysInMonth;
            $weekRanges[$m] = [
                1 => ['start' => 1, 'end' => min(7, $daysInMonth)],
                2 => ['start' => 8, 'end' => min(14, $daysInMonth)],
                3 => ['start' => 15, 'end' => min(21, $daysInMonth)],
                4 => ['start' => 22, 'end' => min(28, $daysInMonth)],
                5 => ['start' => 29, 'end' => $daysInMonth],
            ];
        }

        $today = Carbon::today();
        $summaryTotal = 0;
        $summaryDone = 0;
        $summaryToday = 0;
        $summaryOverdue = 0;
        $summaryPending = 0;

        $areaMatrix = [];
        $flatItems = [];

        foreach ($areas as $area) {
            $nameKey = strtolower(trim((string) $area->nama_mesin));
            $codeKey = strtolower(trim((string) $area->kode_mesin));

            $areaActuals = $actualsByKey[$nameKey] ?? [];
            if ($codeKey !== '' && $codeKey !== $nameKey && !empty($actualsByKey[$codeKey])) {
                $areaActuals = array_merge($areaActuals, $actualsByKey[$codeKey]);
            }

            $monthsOutput = [];
            $areaPlanned = 0;
            $areaDone = 0;

            foreach ($bulanList as $bln) {
                $monthPlans = $plansByAreaMonth[$area->id][$bln] ?? [];
                $monthActuals = array_filter($areaActuals, fn($act) => $act['tanggal']->month === $bln);

                $usedActualKeys = [];
                $planPairing = [];

                // Pass 1: exact paket match
                for ($wk = 1; $wk <= 5; $wk++) {
                    foreach (($monthPlans[$wk] ?? []) as $pIdx => $planData) {
                        $paket = trim((string) ($planData['paket'] ?? ''));
                        if ($paket === '') continue;

                        foreach ($monthActuals as $key => $act) {
                            if (in_array($key, $usedActualKeys, true)) continue;
                            if (stripos(trim((string) ($act['paket'] ?? '')), 'korektif') !== false) continue;

                            if (strcasecmp(trim((string) ($act['paket'] ?? '')), $paket) === 0) {
                                $planPairing["{$wk}_{$pIdx}"] = $act;
                                $usedActualKeys[] = $key;
                                break;
                            }
                        }
                    }
                }

                // Pass 2: fallback to any unused non-korektif actual in the same month
                for ($wk = 1; $wk <= 5; $wk++) {
                    foreach (($monthPlans[$wk] ?? []) as $pIdx => $planData) {
                        if (isset($planPairing["{$wk}_{$pIdx}"])) continue;

                        foreach ($monthActuals as $key => $act) {
                            if (in_array($key, $usedActualKeys, true)) continue;
                            if (stripos(trim((string) ($act['paket'] ?? '')), 'korektif') !== false) continue;

                            $planPairing["{$wk}_{$pIdx}"] = $act;
                            $usedActualKeys[] = $key;
                            break;
                        }
                    }
                }

                $monthItems = [];
                for ($wk = 1; $wk <= 5; $wk++) {
                    $wRange = $weekRanges[$bln][$wk];
                    $wkStart = Carbon::createFromDate($tahun, $bln, min($wRange['start'], Carbon::createFromDate($tahun, $bln, 1)->daysInMonth))->startOfDay();
                    $wkEnd = Carbon::createFromDate($tahun, $bln, min($wRange['end'], Carbon::createFromDate($tahun, $bln, 1)->daysInMonth))->endOfDay();

                    foreach (($monthPlans[$wk] ?? []) as $pIdx => $planData) {
                        $summaryTotal++;
                        $areaPlanned++;

                        $pairedActual = $planPairing["{$wk}_{$pIdx}"] ?? null;
                        $planTanggal = $planData['tanggal'];

                        if ($pairedActual) {
                            $status = 'done';
                            $summaryDone++;
                            $areaDone++;
                            $doneDate = $pairedActual['tanggal']->format('Y-m-d');
                            $doneJenis = $pairedActual['jenis_mtc'];
                        } else {
                            $doneDate = null;
                            $doneJenis = null;
                            if ($planTanggal) {
                                $planDateObj = Carbon::parse($planTanggal);
                                if ($today->format('Y-m-d') === $planDateObj->format('Y-m-d')) {
                                    $status = 'today';
                                    $summaryToday++;
                                } elseif ($today->gt($planDateObj)) {
                                    $status = 'overdue';
                                    $summaryOverdue++;
                                } else {
                                    $status = 'pending';
                                    $summaryPending++;
                                }
                            } else {
                                if ($today->between($wkStart, $wkEnd)) {
                                    $status = 'today';
                                    $summaryToday++;
                                } elseif ($today->gt($wkEnd)) {
                                    $status = 'overdue';
                                    $summaryOverdue++;
                                } else {
                                    $status = 'pending';
                                    $summaryPending++;
                                }
                            }
                        }

                        $itemEntry = [
                            'area_id'         => $area->id,
                            'nama_area'       => $area->nama_mesin,
                            'lokasi'          => $area->lokasi,
                            'dept'            => $area->dept,
                            'bulan'           => $bln,
                            'minggu_ke'       => $wk,
                            'plan_tanggal'    => $planTanggal,
                            'paket'           => $planData['paket'],
                            'status'          => $status,
                            'done_date'       => $doneDate,
                            'done_jenis_mtc'  => $doneJenis,
                        ];

                        $monthItems[] = $itemEntry;
                        $flatItems[] = $itemEntry;
                    }
                }

                $monthsOutput[$bln] = $monthItems;
            }

            $areaMatrix[] = [
                'id'            => $area->id,
                'nama_mesin'    => $area->nama_mesin,
                'kode_mesin'    => $area->kode_mesin,
                'lokasi'        => $area->lokasi,
                'dept'          => $area->dept,
                'total_planned' => $areaPlanned,
                'total_done'    => $areaDone,
                'months'        => $monthsOutput,
            ];
        }

        $compliancePct = $summaryTotal > 0 ? round(($summaryDone / $summaryTotal) * 100, 1) : 0.0;

        return response()->json([
            'status' => true,
            'data'   => [
                'tahun'   => $tahun,
                'bulan'   => $bulanParam,
                'summary' => [
                    'total_planned'  => $summaryTotal,
                    'total_done'     => $summaryDone,
                    'total_today'    => $summaryToday,
                    'total_overdue'  => $summaryOverdue,
                    'total_pending'  => $summaryPending,
                    'compliance_pct' => $compliancePct,
                ],
                'areas' => $areaMatrix,
                'items' => $flatItems,
            ],
        ]);
    }
}
