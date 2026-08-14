<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LpjTemplate extends Model
{
    use HasPublicId;

    protected $guarded = [];

    protected $casts = ['is_default' => 'boolean', 'is_active' => 'boolean'];

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(LpjTemplateSection::class)->orderBy('sort_order');
    }

    public function lpjs(): HasMany
    {
        return $this->hasMany(Lpj::class);
    }
}
