<?php

namespace App\Models;

use App\Domain\Finance\FinancialCalculator;
use App\Enums\LpjStatus;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lpj extends Model
{
    use HasPublicId, SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'status' => LpjStatus::class,
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'participant_count' => 'integer',
        'revision_number' => 'integer',
        'lock_version' => 'integer',
        'submitted_at' => 'datetime',
        'verified_at' => 'datetime',
        'approved_at' => 'datetime',
        'archived_at' => 'datetime',
    ];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function fiscalYear(): BelongsTo
    {
        return $this->belongsTo(FiscalYear::class);
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(LpjTemplate::class, 'lpj_template_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function responsibleUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(LpjSection::class)->orderBy('sort_order');
    }

    public function budgetItems(): HasMany
    {
        return $this->hasMany(LpjBudgetItem::class)->orderBy('sort_order');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(LpjTransaction::class)->latest('transaction_date');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(LpjAttachment::class)->orderBy('sort_order');
    }

    public function documentations(): HasMany
    {
        return $this->hasMany(LpjDocumentation::class)->orderBy('sort_order');
    }

    public function approvalCycles(): HasMany
    {
        return $this->hasMany(ApprovalCycle::class)->orderByDesc('cycle_number');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(LpjStatusHistory::class)->latest('occurred_at');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(LpjVersion::class)->orderByDesc('version_number');
    }

    public function approvedVersion(): BelongsTo
    {
        return $this->belongsTo(LpjVersion::class, 'approved_version_id');
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function totalBudget(): string
    {
        return app(FinancialCalculator::class)->totalBudget($this);
    }

    public function totalRealization(): string
    {
        return app(FinancialCalculator::class)->totalRealization($this);
    }

    public function balance(): string
    {
        return app(FinancialCalculator::class)->subtract($this->totalBudget(), $this->totalRealization());
    }

    public function isOverBudget(): bool
    {
        return app(FinancialCalculator::class)->greaterThan($this->totalRealization(), $this->totalBudget());
    }
}
