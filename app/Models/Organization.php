<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Organization extends Model
{
    use HasPublicId;

    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public function settings(): HasOne
    {
        return $this->hasOne(OrganizationSetting::class);
    }

    public function logoFile(): BelongsTo
    {
        return $this->belongsTo(File::class, 'logo_file_id');
    }

    public function letterheadFile(): BelongsTo
    {
        return $this->belongsTo(File::class, 'letterhead_file_id');
    }

    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    public function fiscalYears(): HasMany
    {
        return $this->hasMany(FiscalYear::class);
    }

    public function templates(): HasMany
    {
        return $this->hasMany(LpjTemplate::class);
    }

    public static function active(): self
    {
        return static::query()->where('is_active', true)->with('settings')->firstOrFail();
    }
}
