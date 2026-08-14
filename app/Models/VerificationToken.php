<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VerificationToken extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean', 'issued_at' => 'datetime', 'revoked_at' => 'datetime', 'last_accessed_at' => 'datetime', 'access_count' => 'integer'];

    public function version(): BelongsTo
    {
        return $this->belongsTo(LpjVersion::class, 'lpj_version_id');
    }

    public function revokedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by');
    }
}
