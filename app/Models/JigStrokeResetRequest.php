<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JigStrokeResetRequest extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $table = 'jig_stroke_reset_requests';

    protected $fillable = [
        'master_jig_id',
        'requested_by',
        'reviewed_by',
        'status',
        'usage_at_request',
        'note',
        'admin_note',
        'reviewed_at',
    ];

    protected $casts = [
        'usage_at_request' => 'integer',
        'reviewed_at' => 'datetime',
    ];

    public function masterJig(): BelongsTo
    {
        return $this->belongsTo(MasterJig::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }
}
