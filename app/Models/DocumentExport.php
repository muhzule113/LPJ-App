<?php

namespace App\Models;

use App\Enums\ExportFormat;
use App\Enums\ExportStatus;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentExport extends Model
{
    use HasPublicId;

    protected $guarded = [];

    protected $casts = ['format' => ExportFormat::class, 'status' => ExportStatus::class, 'started_at' => 'datetime', 'completed_at' => 'datetime', 'expires_at' => 'datetime'];

    public function version(): BelongsTo
    {
        return $this->belongsTo(LpjVersion::class, 'lpj_version_id');
    }

    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class);
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
