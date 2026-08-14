<?php

namespace App\Http\Controllers;

use App\Domain\Audit\AuditLogger;
use App\Models\File;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class FileController extends Controller
{
    public function download(Request $request, File $file, AuditLogger $audit)
    {
        Gate::authorize('view', $file);
        abort_unless($file->isScanClean(), 409, 'File belum lolos pemeriksaan keamanan.');
        abort_unless(Storage::disk($file->disk)->exists($file->path), 404);
        $audit->record('file.downloaded', $file, null, ['sha256' => $file->sha256, 'mime_type' => $file->mime_type], $request->user()->id);

        return Storage::disk($file->disk)->download($file->path, $file->original_name, ['Content-Type' => $file->mime_type, 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'"]);
    }

    public function preview(Request $request, File $file, AuditLogger $audit)
    {
        Gate::authorize('view', $file);
        abort_unless($file->isScanClean(), 409, 'File belum lolos pemeriksaan keamanan.');
        abort_unless(in_array($file->mime_type, ['image/jpeg', 'image/png', 'image/webp'], true), 415, 'Preview hanya tersedia untuk gambar.');
        abort_unless(Storage::disk($file->disk)->exists($file->path), 404);
        $audit->record('file.previewed', $file, null, ['mime_type' => $file->mime_type], $request->user()->id);

        return Storage::disk($file->disk)->response($file->path, $file->original_name, ['Content-Type' => $file->mime_type, 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'"]);
    }
}
