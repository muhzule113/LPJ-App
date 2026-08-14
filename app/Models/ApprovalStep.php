<?php

namespace App\Models;

use App\Enums\ApprovalStepStatus;
use App\Enums\ApprovalStepType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ApprovalStep extends Model
{
    protected $guarded = [];

    protected $casts = ['step_type' => ApprovalStepType::class, 'status' => ApprovalStepStatus::class, 'started_at' => 'datetime', 'acted_at' => 'datetime'];

    public function cycle(): BelongsTo
    {
        return $this->belongsTo(ApprovalCycle::class, 'approval_cycle_id');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function actedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acted_by');
    }

    public function findings(): HasMany
    {
        return $this->hasMany(ReviewFinding::class, 'approval_step_id');
    }
}
