<?php

namespace App\Models;

use App\Enums\FileScanStatus;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class File extends Model
{
    use HasPublicId, SoftDeletes;

    protected $guarded = [];

    protected $casts = ['scan_status' => FileScanStatus::class, 'size_bytes' => 'integer', 'scanned_at' => 'datetime'];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function absolutePath(): string
    {
        return storage_path('app/private/'.$this->path);
    }

    public function isScanClean(): bool
    {
        return $this->scan_status === FileScanStatus::Clean;
    }
}
