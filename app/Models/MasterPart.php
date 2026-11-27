<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterPart extends Model
{
    protected $table = 'master_parts';

    protected $fillable = [
        'kode_part',
        'parent_kode',
        'part_number',
        'part_name',
        'project',
        'customer',
        'proses',
        'line',
    ];

    // Semua QC Record milik part ini
    public function qcRecords(): HasMany
    {
        return $this->hasMany(QcRecord::class);
    }

    // Semua data After Repair yang sudah ada
    public function afterRepairs(): HasMany
    {
        return $this->hasMany(AfterRepair::class);
    }

    // Semua transaksi stok milik part ini
    public function stockTransactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class);
    }

    // Semua pengembalian part hasil repair
    public function repairReturns(): HasMany
    {
        return $this->hasMany(RepairReturn::class);
    }
}
