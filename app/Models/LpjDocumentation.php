<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LpjDocumentation extends Model
{
    protected $guarded = [];

    protected $casts = ['taken_at' => 'datetime'];

    public function lpj(): BelongsTo
    {
        return $this->belongsTo(Lpj::class);
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class);
    }
}
