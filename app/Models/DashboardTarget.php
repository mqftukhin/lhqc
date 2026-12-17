<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DashboardTarget extends Model
{
    protected $table = 'dashboard_targets';

    protected $fillable = [
        'proses',
        'target_percent',
    ];

    protected $casts = [
        'target_percent' => 'float',
    ];
}
