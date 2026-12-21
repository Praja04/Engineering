<?php

namespace App\Models\Utility;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class EngUtilityProject extends Model
{
    use HasFactory;

    protected $table = 'eng_projects';

    protected $fillable = [
        'nomor_project',
        'bagian',
        'nama_project',
        'target_result',
        'area',
        'kategori',
        'priority',
        'fase',
        'start_date',
        'start_week',
        'finish_date',
        'finish_week',
        'progress',
        'status',
        'latest_note',
        'created_by',
        'updated_by',
    ];

    public const BAGIAN_OPTIONS = [
        'EUT'                 => 'EUT',
        'EPR'                 => 'EPR',
        'Project & Kalibrasi' => 'Project & Kalibrasi',
        'ITE'                 => 'ITE',
    ];

    public const BAGIAN_LABELS = [
        'EUT'                 => 'EUT (Utility & Maintenance)',
        'EPR'                 => 'EPR (Engineering Produksi)',
        'Project & Kalibrasi' => 'Project & Kalibrasi',
        'ITE'                 => 'ITE',
    ];

    public static function canViewAllBagian(?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        if (!$user) {
            return false;
        }

        $jabatan    = strtolower(trim((string) ($user->jabatan ?? '')));
        $departemen = strtolower(trim((string) ($user->departemen ?? '')));
        $bagian     = strtolower(trim((string) ($user->bagian ?? '')));
        $username   = strtolower(trim((string) ($user->username ?? '')));

        return in_array($jabatan, ['dept_head', 'admin', 'factory_manager'], true)
            || $departemen === 'fm'
            || $bagian === 'fm'
            || $username === 'admin';
    }

    public static function resolveUserBagian(?User $user = null): ?string
    {
        $user = $user ?? auth()->user();
        if (!$user || self::canViewAllBagian($user)) {
            return null;
        }

        $bagian   = strtolower(trim((string) ($user->bagian ?? '')));
        $username = strtolower(trim((string) ($user->username ?? '')));

        if (str_contains($bagian, 'ite') || $username === 'damang') {
            return 'ITE';
        }
        if (str_contains($bagian, 'produksi') || str_contains($bagian, 'epr')) {
            return 'EPR';
        }
        if (str_contains($bagian, 'kalibrasi') || str_contains($bagian, 'workshop') || str_contains($bagian, 'project')) {
            return 'Project & Kalibrasi';
        }
        if (str_contains($bagian, 'wwtp') || str_contains($bagian, 'utility') || str_contains($bagian, 'eut') || str_contains($bagian, 'maintenance')) {
            return 'EUT';
        }

        return 'EUT';
    }

    public function scopeVisibleTo($query, ?User $user = null)
    {
        $user = $user ?? auth()->user();
        if (self::canViewAllBagian($user)) {
            return $query;
        }
        $bagian = self::resolveUserBagian($user);
        return $query->where('bagian', $bagian);
    }

    public function canBeAccessedBy(?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        if (self::canViewAllBagian($user)) {
            return true;
        }
        return ($this->bagian ?: 'EUT') === self::resolveUserBagian($user);
    }

    public const FASE_OPTIONS = [
        'Fase 1' => 'Fase 1: Konsep & Persetujuan',
        'Fase 2' => 'Fase 2: RAB, IO & Procurement',
        'Fase 3' => 'Fase 3: Eksekusi & Trial',
        'Fase 4' => 'Fase 4: Sosialisasi & Dokumentasi',
        'Fase 5' => 'Fase 5: Serah Terima User',
    ];

    public const FASE_SHORT_LABELS = [
        'Fase 1' => 'Fase 1: Konsep & MOC',
        'Fase 2' => 'Fase 2: RAB, IO & PO/GR',
        'Fase 3' => 'Fase 3: Eksekusi & Trial',
        'Fase 4' => 'Fase 4: Sosialisasi & SOP',
        'Fase 5' => 'Fase 5: Serah Terima',
    ];

    /**
     * Master template 5 Fase (21 item checklist) beserta syarat submit per item
     */
    public const FLOW_TEMPLATE = [
        // Fase 1 (6 items)
        ['fase' => 'Fase 1', 'item_key' => 'konsep',             'item_label' => 'Konsep',                   'urutan' => 1,  'req_detail' => true,  'req_doc_num' => false, 'req_file' => true,  'doc_num_label' => 'No. Referensi Konsep', 'doc_placeholder' => 'No. referensi konsep (opsional)'],
        ['fase' => 'Fase 1', 'item_key' => 'flow',               'item_label' => 'Flow',                     'urutan' => 2,  'req_detail' => true,  'req_doc_num' => false, 'req_file' => true,  'doc_num_label' => 'No. Referensi Flow',   'doc_placeholder' => 'No. diagram / alur (opsional)'],
        ['fase' => 'Fase 1', 'item_key' => 'moc',                'item_label' => 'MOC',                      'urutan' => 3,  'req_detail' => true,  'req_doc_num' => false, 'req_file' => true,  'doc_num_label' => 'Referensi MOC',        'doc_placeholder' => 'Judul / ref MOC (opsional)'],
        ['fase' => 'Fase 1', 'item_key' => 'nomor_moc',          'item_label' => 'Nomor MOC',                'urutan' => 4,  'req_detail' => false, 'req_doc_num' => true,  'req_file' => false, 'doc_num_label' => 'Nomor MOC',            'doc_placeholder' => 'Masukkan Nomor MOC...'],
        ['fase' => 'Fase 1', 'item_key' => 'approval_dh',        'item_label' => 'Approval DH',              'urutan' => 5,  'req_detail' => false, 'req_doc_num' => false, 'req_file' => true,  'doc_num_label' => 'Ref. Approval DH',     'doc_placeholder' => 'Nama / tgl approval DH'],
        ['fase' => 'Fase 1', 'item_key' => 'approval_fm',        'item_label' => 'Approval FM',              'urutan' => 6,  'req_detail' => false, 'req_doc_num' => false, 'req_file' => true,  'doc_num_label' => 'Ref. Approval FM',     'doc_placeholder' => 'Nama / tgl approval FM'],

        // Fase 2 (7 items)
        ['fase' => 'Fase 2', 'item_key' => 'rab',                'item_label' => 'RAB',                      'urutan' => 7,  'req_detail' => false, 'req_doc_num' => false, 'req_file' => true,  'doc_num_label' => 'No. / Nilai RAB',      'doc_placeholder' => 'Estimasi nilai / no. RAB'],
        ['fase' => 'Fase 2', 'item_key' => 'boq',                'item_label' => 'BOQ',                      'urutan' => 8,  'req_detail' => false, 'req_doc_num' => false, 'req_file' => true,  'doc_num_label' => 'No. Dokumen BOQ',      'doc_placeholder' => 'Referensi dokumen BOQ'],
        ['fase' => 'Fase 2', 'item_key' => 'pengajuan_io',       'item_label' => 'Pengajuan IO',             'urutan' => 9,  'req_detail' => false, 'req_doc_num' => false, 'req_file' => true,  'doc_num_label' => 'Ref. Pengajuan IO',    'doc_placeholder' => 'Tgl / ref pengajuan IO'],
        ['fase' => 'Fase 2', 'item_key' => 'nomor_io',           'item_label' => 'Nomor IO',                 'urutan' => 10, 'req_detail' => false, 'req_doc_num' => true,  'req_file' => false, 'doc_num_label' => 'Nomor IO',             'doc_placeholder' => 'Masukkan Nomor IO...'],
        ['fase' => 'Fase 2', 'item_key' => 'pr',                 'item_label' => 'PR',                       'urutan' => 11, 'req_detail' => false, 'req_doc_num' => true,  'req_file' => false, 'doc_num_label' => 'Nomor PR',             'doc_placeholder' => 'Masukkan Nomor PR...'],
        ['fase' => 'Fase 2', 'item_key' => 'po',                 'item_label' => 'PO',                       'urutan' => 12, 'req_detail' => false, 'req_doc_num' => true,  'req_file' => false, 'doc_num_label' => 'Nomor PO',             'doc_placeholder' => 'Masukkan Nomor PO...'],
        ['fase' => 'Fase 2', 'item_key' => 'gr',                 'item_label' => 'GR',                       'urutan' => 13, 'req_detail' => false, 'req_doc_num' => true,  'req_file' => false, 'doc_num_label' => 'Nomor GR',             'doc_placeholder' => 'Masukkan Nomor GR...'],

        // Fase 3 (4 items)
        ['fase' => 'Fase 3', 'item_key' => 'schedule_project',   'item_label' => 'Schedule Project',         'urutan' => 14, 'req_detail' => false, 'req_doc_num' => false, 'req_file' => false, 'doc_num_label' => 'Ref. Schedule',        'doc_placeholder' => 'Ringkasan jadwal eksekusi', 'is_schedule' => true],
        ['fase' => 'Fase 3', 'item_key' => 'reservasi',          'item_label' => 'Reservasi',                'urutan' => 15, 'req_detail' => false, 'req_doc_num' => true,  'req_file' => false, 'doc_num_label' => 'Nomor Reservasi',      'doc_placeholder' => 'Masukkan Nomor Reservasi...'],
        ['fase' => 'Fase 3', 'item_key' => 'pekerjaan_eksekusi', 'item_label' => 'Pekerjaan/Eksekusi',       'urutan' => 16, 'req_detail' => true,  'req_doc_num' => false, 'req_file' => true,  'doc_num_label' => 'Ref. Pekerjaan',       'doc_placeholder' => 'Ref. laporan / WO (opsional)'],
        ['fase' => 'Fase 3', 'item_key' => 'trial',              'item_label' => 'Trial',                    'urutan' => 17, 'req_detail' => true,  'req_doc_num' => false, 'req_file' => true,  'doc_num_label' => 'Ref. Hasil Trial',     'doc_placeholder' => 'Ref. berita acara trial'],

        // Fase 4 (3 items)
        ['fase' => 'Fase 4', 'item_key' => 'sosialisasi',        'item_label' => 'Sosialisasi',              'urutan' => 18, 'req_detail' => true,  'req_doc_num' => false, 'req_file' => true,  'doc_num_label' => 'Ref. Sosialisasi',     'doc_placeholder' => 'Peserta / tgl sosialisasi'],
        ['fase' => 'Fase 4', 'item_key' => 'training_user',      'item_label' => 'Training User',            'urutan' => 19, 'req_detail' => true,  'req_doc_num' => false, 'req_file' => true,  'doc_num_label' => 'Ref. Training',        'doc_placeholder' => 'Daftar hadir / materi training'],
        ['fase' => 'Fase 4', 'item_key' => 'sop_wi',             'item_label' => 'SOP/WI',                   'urutan' => 20, 'req_detail' => false, 'req_doc_num' => true,  'req_file' => true,  'doc_num_label' => 'Nomor SOP/WI',         'doc_placeholder' => 'Masukkan Nomor SOP/WI...'],

        // Fase 5 (1 item)
        ['fase' => 'Fase 5', 'item_key' => 'serah_terima_user',  'item_label' => 'Serah terima dengan user', 'urutan' => 21, 'req_detail' => true,  'req_doc_num' => false, 'req_file' => true,  'doc_num_label' => 'Nomor BAST',           'doc_placeholder' => 'No. BAST / nama penerima'],
    ];

    protected $casts = [
        'start_date' => 'date:d-m-Y',
        'finish_date' => 'date:d-m-Y',
        'progress' => 'integer',
    ];

    /**
     * The "booted" method of the model.
     */
    protected static function booted()
    {
        static::saving(function ($project) {
            if ((int)$project->progress >= 100 || strtolower(trim((string)$project->status)) === 'selesai') {
                $project->fase = 'Fase 5';
                if ((int)$project->progress < 100 && strtolower(trim((string)$project->status)) === 'selesai') {
                    $project->progress = 100;
                }
                $project->status = 'Selesai';
            }
        });
    }

    /**
     * Accessor untuk memastikan jika progress >= 100 atau status Selesai, selalu mengembalikan Fase 5
     */
    public function getFaseAttribute($value)
    {
        if ((int)$this->progress >= 100 || strtolower(trim((string)$this->status)) === 'selesai') {
            return 'Fase 5';
        }
        return $value ?: 'Fase 1';
    }

    /**
     * Relationship to progress history logs
     */
    public function logs()
    {
        return $this->hasMany(EngUtilityProjectLog::class, 'project_id')->orderBy('created_at', 'desc');
    }

    /**
     * Relationship to the latest progress history log
     */
    public function latestLog()
    {
        return $this->hasOne(EngUtilityProjectLog::class, 'project_id')->latestOfMany();
    }

    /**
     * Relationship to 5-phase checklist flows
     */
    public function flows()
    {
        return $this->hasMany(EngUtilityProjectFlow::class, 'project_id')->orderBy('urutan', 'asc');
    }

    /**
     * Relationship to all attached flow documents
     */
    public function flowDocuments()
    {
        return $this->hasMany(EngUtilityProjectFlowDocument::class, 'project_id')->orderBy('created_at', 'desc');
    }

    /**
     * Relationship to Fase 3 weekly schedules
     */
    public function schedules()
    {
        return $this->hasMany(EngUtilityProjectSchedule::class, 'project_id')
            ->orderBy('bulan', 'asc')
            ->orderBy('start_week', 'asc')
            ->orderBy('urutan', 'asc')
            ->orderBy('id', 'asc');
    }

    /**
     * Relationship to user who created
     */
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Relationship to user who updated
     */
    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Ensure all 21 standard flow items exist for this project (idempotent)
     */
    public function initializeFlows(): void
    {
        $existingKeys = $this->flows()->pluck('item_key')->toArray();
        $now = now();
        $toInsert = [];

        foreach (self::FLOW_TEMPLATE as $tpl) {
            if (!in_array($tpl['item_key'], $existingKeys, true)) {
                $toInsert[] = [
                    'project_id' => $this->id,
                    'fase' => $tpl['fase'],
                    'item_key' => $tpl['item_key'],
                    'item_label' => $tpl['item_label'],
                    'urutan' => $tpl['urutan'],
                    'status' => ((int)$this->progress >= 100 || strtolower(trim((string)$this->status)) === 'selesai') ? 'done' : 'pending',
                    'completed_at' => ((int)$this->progress >= 100 || strtolower(trim((string)$this->status)) === 'selesai') ? $now : null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if (!empty($toInsert)) {
            EngUtilityProjectFlow::insert($toInsert);
        }
    }

    /**
     * Compute per-phase and overall progress from checklist flows (equal weight per applicable item)
     */
    public function computeFlowProgress(): array
    {
        $flows = $this->relationLoaded('flows')
            ? $this->flows
            : $this->flows()->with(['documents.uploader', 'completedBy'])->get();

        $totalAll = $flows->count();
        $naAll = $flows->where('status', 'na')->count();
        $doneAll = $flows->where('status', 'done')->count();
        $applicableAll = $totalAll - $naAll;

        $overallPct = $applicableAll > 0 ? round(($doneAll / $applicableAll) * 100, 1) : 0.0;
        $overallInt = (int) round($overallPct);
        if ($applicableAll > 0 && $doneAll === $applicableAll) {
            $overallPct = 100.0;
            $overallInt = 100;
        }

        $phases = [];
        $highestDoneFase = null;
        $firstIncompleteFase = null;

        foreach (array_keys(self::FASE_OPTIONS) as $faseKey) {
            $fItems = $flows->where('fase', $faseKey)->values();
            $fTotal = $fItems->count();
            $fNa = $fItems->where('status', 'na')->count();
            $fDone = $fItems->where('status', 'done')->count();
            $fApplicable = $fTotal - $fNa;
            $fPct = $fApplicable > 0 ? round(($fDone / $fApplicable) * 100, 1) : ($fTotal > 0 && $fNa === $fTotal ? 100.0 : 0.0);
            $fComplete = $fApplicable > 0 ? ($fDone === $fApplicable) : ($fTotal > 0 && $fNa === $fTotal);

            if ($fDone > 0) {
                $highestDoneFase = $faseKey;
            }
            if (!$fComplete && $firstIncompleteFase === null) {
                $firstIncompleteFase = $faseKey;
            }

            $phases[$faseKey] = [
                'fase' => $faseKey,
                'label' => self::FASE_OPTIONS[$faseKey] ?? $faseKey,
                'short_label' => self::FASE_SHORT_LABELS[$faseKey] ?? $faseKey,
                'total_count' => $fTotal,
                'applicable_count' => $fApplicable,
                'done_count' => $fDone,
                'na_count' => $fNa,
                'pending_count' => max(0, $fApplicable - $fDone),
                'percentage' => $fPct,
                'is_complete' => $fComplete,
            ];
        }

        if ($overallInt >= 100) {
            $activeFase = 'Fase 5';
        } elseif ($highestDoneFase !== null) {
            $activeFase = $highestDoneFase;
        } else {
            $activeFase = $firstIncompleteFase ?: 'Fase 1';
        }

        return [
            'overall' => [
                'total_count' => $totalAll,
                'applicable_count' => $applicableAll,
                'done_count' => $doneAll,
                'na_count' => $naAll,
                'pending_count' => max(0, $applicableAll - $doneAll),
                'percentage' => $overallPct,
                'percentage_int' => $overallInt,
            ],
            'phases' => $phases,
            'active_fase' => $activeFase,
        ];
    }

    /**
     * Recalculate project progress, active phase, and status from flows, and log changes
     */
    public function recalculateFromFlows(?int $userId = null, ?string $logNote = null): array
    {
        $this->load('flows');
        $summary = $this->computeFlowProgress();

        $oldProgress = (int) $this->progress;
        $newProgress = (int) $summary['overall']['percentage_int'];
        $activeFase = $summary['active_fase'];

        if ($newProgress >= 100) {
            $newStatus = 'Selesai';
            $activeFase = 'Fase 5';
        } elseif ($this->isPastDeadline()) {
            $newStatus = 'Terlambat';
        } else {
            $newStatus = 'On Progress';
        }

        $updatePayload = [
            'progress' => $newProgress,
            'fase' => $activeFase,
            'status' => $newStatus,
            'updated_by' => $userId ?: $this->updated_by,
        ];
        if (!empty($logNote)) {
            $updatePayload['latest_note'] = $logNote;
        }

        $this->update($updatePayload);

        if ($oldProgress !== $newProgress || !empty($logNote)) {
            EngUtilityProjectLog::create([
                'project_id' => $this->id,
                'progress_sebelumnya' => $oldProgress,
                'progress_baru' => $newProgress,
                'catatan' => $logNote ?: "Update checklist flow ({$summary['overall']['done_count']}/{$summary['overall']['applicable_count']} selesai)",
                'tanggal' => date('Y-m-d'),
                'created_by' => $userId,
            ]);
        }

        return $summary;
    }

    /**
     * Check if finish_date has passed today
     */
    public function isPastDeadline(): bool
    {
        $rawFinish = $this->getRawOriginal('finish_date');
        if (empty($rawFinish)) {
            return false;
        }
        return Carbon::parse($rawFinish)->endOfDay()->isPast();
    }

    /**
     * Effective real-time status (detects overdue projects automatically)
     */
    public function getEffectiveStatusAttribute(): string
    {
        if ((int) $this->progress >= 100 || strtolower(trim((string) $this->status)) === 'selesai') {
            return 'Selesai';
        }
        if ($this->isPastDeadline()) {
            return 'Terlambat';
        }
        return $this->status ?: 'On Progress';
    }

    /**
     * Auto determine or check status
     */
    public function calculateStatus(): string
    {
        if ($this->progress >= 100) {
            $this->fase = 'Fase 5';
            return 'Selesai';
        }

        if ($this->isPastDeadline() && $this->progress < 100) {
            return 'Terlambat';
        }

        return 'On Progress';
    }
}
