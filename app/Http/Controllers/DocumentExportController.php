<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditLogger;
use App\Domain\Lpj\LpjSnapshotService;
use App\Enums\ExportStatus;
use App\Jobs\GenerateLpjExcel;
use App\Jobs\GenerateLpjPdf;
use App\Models\DocumentExport;
use App\Models\Lpj;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class DocumentExportController extends Controller
{
    public function store(Request $request, Lpj $lpj, LpjSnapshotService $snapshots, AuditLogger $audit): RedirectResponse
    {
        Gate::authorize('export', $lpj);
        $data = $request->validate(['format' => ['required', 'in:pdf,xlsx']]);
        $export = DB::transaction(function () use ($data, $lpj, $request, $snapshots): DocumentExport {
            $version = $lpj->status?->value === 'approved' || $lpj->status?->value === 'archived' ? $lpj->approvedVersion : null;
            $version ??= $snapshots->createVersion($lpj, 'submission', $request->user()->id);
            $key = hash('sha256', $version->public_id.'|'.$data['format'].'|'.$request->user()->id);

            return DocumentExport::query()->firstOrCreate(['idempotency_key' => $key], ['lpj_version_id' => $version->id, 'format' => $data['format'], 'status' => 'queued', 'requested_by' => $request->user()->id]);
        });
        if ($export->status !== ExportStatus::Completed) {
            DB::afterCommit(function () use ($data, $export): void {
                if ($data['format'] === 'pdf') {
                    GenerateLpjPdf::dispatch($export->id);
                } else {
                    GenerateLpjExcel::dispatch($export->id);
                }
            });
        }
        $audit->record('export.requested', $export, null, ['format' => $data['format'], 'status' => $export->status->value], $request->user()->id);

        return back()->with('success', 'Ekspor '.$data['format'].' dimasukkan ke antrean. Jalankan worker queue untuk memprosesnya.');
    }

    public function download(Request $request, DocumentExport $export, AuditLogger $audit)
    {
        $export->load('version.lpj.unit', 'file');
        Gate::authorize('view', $export->version->lpj);
        abort_unless($export->status === ExportStatus::Completed && $export->file, 409, 'Ekspor belum selesai diproses.');
        Gate::authorize('view', $export->file);
        $audit->record('export.downloaded', $export, null, ['format' => $export->format->value], $request->user()->id);

        return Storage::disk($export->file->disk)->download($export->file->path, $export->file->original_name, ['X-Content-Type-Options' => 'nosniff']);
    }
}
