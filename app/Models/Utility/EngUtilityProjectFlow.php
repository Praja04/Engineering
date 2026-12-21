<?php

namespace App\Models\Utility;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EngUtilityProjectFlow extends Model
{
    use HasFactory;

    protected $table = 'eng_project_flows';

    protected $fillable = [
        'project_id',
        'fase',
        'item_key',
        'item_label',
        'urutan',
        'status',
        'nilai_dokumen',
        'catatan',
        'completed_at',
        'completed_by',
    ];

    protected $casts = [
        'urutan' => 'integer',
        'completed_at' => 'datetime',
    ];

    public function project()
    {
        return $this->belongsTo(EngUtilityProject::class, 'project_id');
    }

    public function documents()
    {
        return $this->hasMany(EngUtilityProjectFlowDocument::class, 'flow_id')->orderBy('created_at', 'desc');
    }

    public function completedBy()
    {
        return $this->belongsTo(User::class, 'completed_by');
    }
}
