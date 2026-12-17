<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterReject extends Model
{
    protected $table = 'master_rejects';

    protected $fillable = [
        'jenis_reject',
        'proses',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function qcRecords(): HasMany
    {
        return $this->hasMany(QcRecord::class);
    }

    public function dppsAdditionals(): HasMany
    {
        return $this->hasMany(DppsAdditional::class);
    }

    /**
     * Normalisasi nama jenis reject agar konsisten (UPPERCASE, spasi rapat).
     */
    public static function normalizeJenis(string $value): string
    {
        return strtoupper(trim(preg_replace('/\s+/', ' ', $value)));
    }

    /**
     * Scope: reject yang berlaku untuk proses part tertentu.
     */
    public function scopeForProses($query, string $proses)
    {
        $proses = strtoupper(trim($proses));

        return $query->where(function ($q) use ($proses) {
            $q->where('proses', $proses)->orWhere('proses', 'SEMUA');
        });
    }
}
