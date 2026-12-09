<?php

namespace App\Models\Maintenance;

use App\Models\Maintenance\MtcElectricalModel;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use App\Models\Maintenance\MtcUtilityModel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Maintenance\MtcMotorPumpModel;
use App\Models\Maintenance\MtcRefrigerasiModel;
use App\Models\Maintenance\MtcElectricEngineModel;
use App\Models\Maintenance\MtcDieselEngineModel;
use App\Models\Maintenance\MtcSipilInspectionModel;
use App\Models\Maintenance\MtcBatteryMainModel;
use App\Models\Maintenance\MtcElectricP2hInspectionModel;
use App\Models\Maintenance\MtcDieselP2hInspectionModel;
use App\Models\Maintenance\MtcGensetP2hInspectionModel;
use App\Models\Maintenance\MtcKebutuhanMaterialModel;
use App\Models\Maintenance\MtcPenggantianMaterialModel;
use App\Models\Maintenance\MtcApprovalModel;

class MtcMainModel extends Model
{
    protected $table = 'mtc_main';

    protected $fillable = [
        'jenis_mtc',
        'tanggal',
        'tanggal_selesai',
        'waktu_mulai',
        'waktu_selesai',
        'paket',
        'status',
        'keterangan',
        'korektif',
        'departemen',
        'area',
        'rekomendasi',
        'catatan',
        'source_app',
        'submitted_by_name',
        'external_approvers',
        'lokasi',
        'running_hour',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'tanggal'            => 'date',
        'external_approvers' => 'array',
    ];

    // ================= RELATIONS =================

    // Motor Pump
    public function motorPump()
    {
        return $this->hasOne(
            MtcMotorPumpModel::class,
            'mtc_main_id'
        );
    }

    public function utility()
    {
        return $this->hasOne(
            MtcUtilityModel::class,
            'mtc_main_id'
        );
    }

    public function electrical()
    {
        return $this->hasOne(
            MtcElectricalModel::class,
            'mtc_main_id'
        );
    }

    public function refrigerasi()
    {
        return $this->hasOne(
            MtcRefrigerasiModel::class,
            'mtc_main_id'
        );
    }

    public function electricEngine()
    {
        return $this->hasOne(
            MtcElectricEngineModel::class,
            'mtc_main_id'
        );
    }

    public function dieselEngine()
    {
        return $this->hasOne(
            MtcDieselEngineModel::class,
            'mtc_main_id'
        );
    }

    public function sipil()
    {
        return $this->hasOne(
            MtcSipilInspectionModel::class,
            'mtc_main_id'
        );
    }

    public function battery()
    {
        return $this->hasOne(
            MtcBatteryMainModel::class,
            'mtc_main_id'
        );
    }

    public function electricP2h()
    {
        return $this->hasOne(
            MtcElectricP2hInspectionModel::class,
            'mtc_main_id'
        );
    }

    public function dieselP2h()
    {
        return $this->hasOne(
            MtcDieselP2hInspectionModel::class,
            'mtc_main_id'
        );
    }

    public function gensetP2h()
    {
        return $this->hasOne(
            MtcGensetP2hInspectionModel::class,
            'mtc_main_id'
        );
    }

    public function kebutuhanMaterial()
    {
        return $this->hasMany(
            MtcKebutuhanMaterialModel::class,
            'mtc_main_id'
        );
    }

    public function penggantianMaterial()
    {
        return $this->hasMany(
            MtcPenggantianMaterialModel::class,
            'mtc_main_id'
        );
    }

    // approval generic
    public function approvals()
    {
        return $this->hasMany(MtcApprovalModel::class, 'mtc_main_id')
            ->orderBy('level');
    }

    // helper
    public function isApproved()
    {
        return $this->status === 'approved';
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function checklistResults()
    {
        return $this->hasMany(MtcChecklistResult::class, 'mtc_main_id');
    }
}
