<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    protected $table = 'shifts';

    protected $fillable = [
        'nama_shift',
        'jam_mulai',
        'jam_selesai',
    ];

    public function qcRecords(): HasMany
    {
        return $this->hasMany(QcRecord::class);
    }

    public function afterRepairs(): HasMany
    {
    return $this->hasMany(AfterRepair::class);
    }
}