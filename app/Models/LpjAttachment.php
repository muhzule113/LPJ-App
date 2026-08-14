<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LpjAttachment extends Model
{
    protected $guarded = [];

    protected $casts = ['is_required' => 'boolean'];

    public function lpj(): BelongsTo
    {
        return $this->belongsTo(Lpj::class);
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class);
    }
}
