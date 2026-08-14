<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

class LpjVersion extends Model
{
    use HasPublicId;

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['snapshot_json' => 'array', 'created_at' => 'datetime'];

    public function lpj(): BelongsTo
    {
        return $this->belongsTo(Lpj::class);
    }

    public function previousVersion(): BelongsTo
    {
        return $this->belongsTo(self::class, 'previous_version_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function exports(): HasMany
    {
        return $this->hasMany(DocumentExport::class);
    }

    public function verificationToken(): HasOne
    {
        return $this->hasOne(VerificationToken::class);
    }

    protected static function booted(): void
    {
        static::updating(fn (): never => throw new LogicException('Snapshot versi bersifat immutable.'));
        static::deleting(fn (): never => throw new LogicException('Snapshot versi tidak dapat dihapus.'));
    }
}
