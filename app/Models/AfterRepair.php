<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AfterRepair extends Model
{
    public function dppsAdditional(): HasOne
    {
        return $this->hasOne(DppsAdditional::class);
    }
    
    protected $fillable = [
        'master_part_id',
        'nama_operator',
        'qty_diproses',
        'qty_after_repair',
        'qty_gagal',
        'keterangan',
        'tanggal_kerja',
        'shift_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_kerja' => 'date',
            'qty_diproses' => 'integer',
            'qty_after_repair' => 'integer',
            'qty_gagal' => 'integer',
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
}
