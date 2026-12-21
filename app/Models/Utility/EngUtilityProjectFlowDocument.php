<?php

namespace App\Models\Utility;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EngUtilityProjectFlowDocument extends Model
{
    use HasFactory;

    protected $table = 'eng_project_flow_documents';

    protected $fillable = [
        'flow_id',
        'project_id',
        'nama_file',
        'path_file',
        'mime_type',
        'ukuran_file',
        'uploaded_by',
    ];

    protected $casts = [
        'ukuran_file' => 'integer',
    ];

    public function flow()
    {
        return $this->belongsTo(EngUtilityProjectFlow::class, 'flow_id');
    }

    public function project()
    {
        return $this->belongsTo(EngUtilityProject::class, 'project_id');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
