<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Activity extends Model
{
    use HasPublicId, SoftDeletes;

    protected $guarded = [];

    protected $casts = ['planned_start_date' => 'date', 'planned_end_date' => 'date', 'budget_ceiling' => 'decimal:2', 'is_active' => 'boolean'];

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function lpjs(): HasMany
    {
        return $this->hasMany(Lpj::class);
    }
}
