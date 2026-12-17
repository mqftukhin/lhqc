<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DppsAdditional extends Model
{
    protected $fillable = [
        'master_part_id',
        'lot',
        'proses',
        'qty',
        'master_reject_id',
        'keterangan',
        'tanggal_kerja',
        'shift_id',
    ];

    protected function casts(): array
    {
        return [
            'qty' => 'integer',
            'tanggal_kerja' => 'date',
        ];
    }

    public function masterPart(): BelongsTo
    {
        return $this->belongsTo(MasterPart::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function masterReject(): BelongsTo
    {
        return $this->belongsTo(MasterReject::class);
    }
}
