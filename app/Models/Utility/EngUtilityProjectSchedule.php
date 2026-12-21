<?php

namespace App\Models\Utility;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EngUtilityProjectSchedule extends Model
{
    use HasFactory;

    protected $table = 'eng_project_schedules';

    protected $fillable = [
        'project_id',
        'nama_pekerjaan',
        'deskripsi',
        'pic',
        'bulan',
        'start_week',
        'end_week',
        'status',
        'progress',
        'target_output',
        'warna',
        'urutan',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'start_week' => 'integer',
        'end_week' => 'integer',
        'progress' => 'integer',
        'urutan' => 'integer',
    ];

    public function project()
    {
        return $this->belongsTo(EngUtilityProject::class, 'project_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
