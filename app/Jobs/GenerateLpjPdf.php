<?php

namespace App\Jobs;

use App\Domain\Audit\AuditLogger;
use App\Enums\ExportStatus;
use App\Models\DocumentExport;
use App\Models\File;
use App\Notifications\LpjStatusNotification;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class GenerateLpjPdf implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    public function __construct(public int $exportId) {}

    public function handle(AuditLogger $audit): void
    {
        $export = DocumentExport::with('version.lpj')->findOrFail($this->exportId);
        if ($export->status === ExportStatus::Completed) {
            return;
        }
        $export->update(['status' => 'processing', 'started_at' => now('UTC')]);
        try {
            $snapshot = $export->version->snapshot_json;
            $logoDataUri = null;
            if ($snapshot['organization']['logo_file_id'] ?? null) {
                $logo = File::query()->find($snapshot['organization']['logo_file_id']);
                if ($logo && Storage::disk($logo->disk)->exists($logo->path)) {
                    $logoDataUri = 'data:'.$logo->mime_type.';base64,'.base64_encode(Storage::disk($logo->disk)->get($logo->path));
                }
            }
            $pdf = Pdf::loadView('exports.lpj-pdf', ['snapshot' => $snapshot, 'checksum' => $export->version->checksum_sha256, 'logoDataUri' => $logoDataUri])->setPaper('a4');
            $contents = $pdf->output();
            $path = 'exports/'.$export->version->public_id.'/lpj-'.$export->version->version_number.'.pdf';
            Storage::disk('local')->put($path, $contents);
            $file = File::create(['disk' => 'local', 'path' => $path, 'original_name' => 'LPJ-'.$export->version->version_number.'.pdf', 'mime_type' => 'application/pdf', 'extension' => 'pdf', 'size_bytes' => strlen($contents), 'sha256' => hash('sha256', $contents), 'uploaded_by' => $export->requested_by, 'scan_status' => 'clean', 'scanned_at' => now('UTC')]);
            $export->update(['status' => 'completed', 'file_id' => $file->id, 'completed_at' => now('UTC'), 'expires_at' => now('UTC')->addDays(7)]);
            $audit->record('export.completed', $export, ['status' => 'processing'], ['status' => 'completed', 'format' => 'pdf'], $export->requested_by);
            $export->requester?->notify(new LpjStatusNotification('Ekspor PDF selesai', 'Ekspor PDF untuk LPJ '.$export->version->lpj->title.' telah selesai dan dapat diunduh.', $export->version->lpj->public_id));
        } catch (Throwable $exception) {
            $export->update(['status' => 'failed', 'error_code' => 'PDF_GENERATION_FAILED', 'error_message' => Str::limit($exception->getMessage(), 500)]);
            $audit->record('export.failed', $export, ['status' => 'processing'], ['status' => 'failed', 'error_code' => 'PDF_GENERATION_FAILED'], $export->requested_by);
            if (! $this->job || $this->attempts() >= $this->tries) {
                $export->requester?->notify(new LpjStatusNotification('Ekspor PDF gagal', 'Ekspor PDF untuk LPJ '.$export->version->lpj->title.' gagal dibuat. Periksa antrean atau coba lagi.', $export->version->lpj->public_id));
            }
            throw $exception;
        }
    }
}
