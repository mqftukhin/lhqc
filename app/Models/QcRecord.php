<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QcRecord extends Model
{
    protected $table = 'qc_records';

    protected $fillable = [
        'master_part_id',
        'master_op_id',
        'shift_id',
        'tanggal_qc',
        'time_awal',
        'time_akhir',
        'lot',
        'ok',
        'ngr',
        'master_reject_ngr_id',
        'ngt',
        'master_reject_id',
        'ket_ngr',
        'ket_ngt',
        'ket_losttime',
    ];

    protected $casts = [
        'tanggal_qc' => 'date',
        'time_awal' => 'datetime:H:i:s',
        'time_akhir' => 'datetime:H:i:s',
        'ok' => 'integer',
        'ngr' => 'integer',
        'ngt' => 'integer',
    ];

    public function masterPart(): BelongsTo
    {
        return $this->belongsTo(MasterPart::class);
    }

    public function masterOp(): BelongsTo
    {
        return $this->belongsTo(MasterOp::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function masterReject(): BelongsTo
    {
        return $this->belongsTo(MasterReject::class);
    }

    public function masterRejectNgr(): BelongsTo
    {
        return $this->belongsTo(MasterReject::class, 'master_reject_ngr_id');
    }

    // Semua transaksi stok yang berhubungan dengan QC ini
    public function stockTransactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class);
    }

    // Semua catatan part yang dikembalikan setelah repair
    public function repairReturns(): HasMany
    {
        return $this->hasMany(RepairReturn::class);
    }
}
