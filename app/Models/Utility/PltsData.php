<?php

namespace App\Models\Utility;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PltsData extends Model
{
    use HasFactory;

    protected $table = 'plts_data';

    protected $fillable = [
        'tanggal',
        'pv_kwh',
        'energy_purchase_kwh',
        'feed_in_kwh',
        'load_kwh',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'tanggal'             => 'date:Y-m-d',
        'pv_kwh'              => 'float',
        'energy_purchase_kwh' => 'float',
        'feed_in_kwh'         => 'float',
        'load_kwh'            => 'float',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
