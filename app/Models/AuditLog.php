<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class AuditLog extends Model
{
    public const CREATED_AT = null;

    public const UPDATED_AT = null;

    protected $guarded = [];

    protected $casts = ['before_json' => 'array', 'after_json' => 'array', 'occurred_at' => 'datetime'];

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    protected static function booted(): void
    {
        static::updating(fn (): never => throw new LogicException('Audit log bersifat append-only.'));
        static::deleting(fn (): never => throw new LogicException('Audit log tidak dapat dihapus.'));
    }
}
