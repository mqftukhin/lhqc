<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StockTransaction extends Model
{
    protected $fillable = [
        'master_part_id',
        'lot',
        'tanggal_transaksi',
        'tipe_transaksi',
        'qty_masuk',
        'qty_keluar',
        'qc_record_id',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_transaksi' => 'date',
            'qty_masuk' => 'integer',
            'qty_keluar' => 'integer',
        ];
    }

    // Relasi ke Master Part
    public function masterPart(): BelongsTo
    {
        return $this->belongsTo(MasterPart::class);
    }

    // Relasi ke QC Record
    public function qcRecord(): BelongsTo
    {
        return $this->belongsTo(QcRecord::class);
    }

    // Relasi ke data Part After Repair
    public function repairReturn(): HasOne
    {
        return $this->hasOne(RepairReturn::class);
    }
}
