<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterJig extends Model
{
    protected $table = 'master_jigs';

    protected $fillable = [
        'kode_jig',
        'part_number',
        'part_name',
        'customer',
        'tool_inspect',
        'method_inspect',
        'strokes',
        'usage_offset',
        'reset_cycle',
        'last_reset_at',
    ];

    protected $casts = [
        'strokes' => 'integer',
        'usage_offset' => 'integer',
        'reset_cycle' => 'integer',
        'last_reset_at' => 'datetime',
    ];

    public function resetRequests(): HasMany
    {
        return $this->hasMany(JigStrokeResetRequest::class);
    }
}
