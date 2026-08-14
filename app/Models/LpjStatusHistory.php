<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LpjStatusHistory extends Model
{
    protected $guarded = [];

    protected $casts = ['metadata_json' => 'array', 'occurred_at' => 'datetime'];

    public function lpj(): BelongsTo
    {
        return $this->belongsTo(Lpj::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function approvalCycle(): BelongsTo
    {
        return $this->belongsTo(ApprovalCycle::class);
    }
}
