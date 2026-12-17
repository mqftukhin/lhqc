<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MasterOp extends Model
{
    protected $table = 'master_ops';

    protected $fillable = [
        'id_op',
        'name_op',
    ];

    public function qcRecords(): HasMany
    {
        return $this->hasMany(QcRecord::class);
    }
}