<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RepairReturn extends Model
{
    protected $fillable = [
        'qc_record_id',
        'master_part_id',
        'lot',
        'tanggal_repair',
        'qty_repair',
        'keterangan',
        'stock_transaction_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_repair' => 'date',
            'qty_repair' => 'integer',
        ];
    }

    // Relasi ke QC Record asal
    public function qcRecord(): BelongsTo
    {
        return $this->belongsTo(QcRecord::class);
    }

    // Relasi ke Master Part
    public function masterPart(): BelongsTo
    {
        return $this->belongsTo(MasterPart::class);
    }

    // Relasi ke transaksi stok masuk
    public function stockTransaction(): BelongsTo
    {
        return $this->belongsTo(StockTransaction::class);
    }
}
