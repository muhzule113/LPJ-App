<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LpjTemplateSection extends Model
{
    protected $guarded = [];

    protected $casts = ['options_json' => 'array', 'validation_json' => 'array', 'is_required' => 'boolean'];

    public function template(): BelongsTo
    {
        return $this->belongsTo(LpjTemplate::class, 'lpj_template_id');
    }
}
