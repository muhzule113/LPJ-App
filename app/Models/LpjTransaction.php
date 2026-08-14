<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LpjTransaction extends Model
{
    use HasPublicId, SoftDeletes;

    protected $guarded = [];

    protected $casts = ['transaction_date' => 'date', 'gross_amount' => 'decimal:2', 'tax_amount' => 'decimal:2', 'other_deduction' => 'decimal:2', 'net_amount' => 'decimal:2'];

    public function lpj(): BelongsTo
    {
        return $this->belongsTo(Lpj::class);
    }

    public function budgetItem(): BelongsTo
    {
        return $this->belongsTo(LpjBudgetItem::class, 'lpj_budget_item_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function files(): BelongsToMany
    {
        return $this->belongsToMany(File::class, 'transaction_files')->withPivot(['file_role', 'sort_order'])->withTimestamps();
    }
}
