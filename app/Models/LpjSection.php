<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LpjSection extends Model
{
    protected $guarded = [];

    protected $casts = ['content_json' => 'array', 'template_snapshot_json' => 'array', 'is_required' => 'boolean'];

    public function lpj(): BelongsTo
    {
        return $this->belongsTo(Lpj::class);
    }

    public function templateSection(): BelongsTo
    {
        return $this->belongsTo(LpjTemplateSection::class);
    }

    public function value(): mixed
    {
        return $this->content_json['value'] ?? null;
    }
}
