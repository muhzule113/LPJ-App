<?php

namespace App\Domain\Documents;

use App\Enums\FileScanStatus;
use App\Models\DocumentExport;
use App\Models\File;
use App\Models\Lpj;
use App\Models\LpjAttachment;
use App\Models\LpjDocumentation;
use App\Models\LpjTransaction;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class FileStorageService
{
    private const ALLOWED_MIMES = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];

    private const ALLOWED_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp'];

    public function store(UploadedFile $upload, int $userId, string $directory = 'uploads'): File
    {
        if ($upload->getSize() > 10 * 1024 * 1024) {
            throw ValidationException::withMessages(['file' => 'Ukuran file maksimum 10 MB.']);
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($upload->getRealPath()) ?: $upload->getMimeType();
        $extension = strtolower($upload->getClientOriginalExtension());
        if (! in_array($mime, self::ALLOWED_MIMES, true) || ! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw ValidationException::withMessages(['file' => 'Jenis file tidak diizinkan. Gunakan PDF, JPG, PNG, atau WebP.']);
        }
        if ($mime === 'application/pdf' && ! str_starts_with((string) file_get_contents($upload->getRealPath()), '%PDF')) {
            throw ValidationException::withMessages(['file' => 'Signature file PDF tidak valid.']);
        }
        if (str_starts_with($mime, 'image/') && @getimagesize($upload->getRealPath()) === false) {
            throw ValidationException::withMessages(['file' => 'Signature gambar tidak valid.']);
        }

        $sha256 = hash_file('sha256', $upload->getRealPath());
        if (File::query()->where('sha256', $sha256)->where('scan_status', FileScanStatus::Clean)->exists()) {
            throw ValidationException::withMessages(['file' => 'File yang sama sudah pernah diunggah dan ditolak untuk mencegah bukti ganda.']);
        }
        $path = trim($directory, '/').'/'.(string) Str::ulid().'.'.$extension;
        Storage::disk('local')->putFileAs(dirname($path), $upload, basename($path));
        $file = File::create([
            'disk' => 'local',
            'path' => $path,
            'original_name' => Str::limit(basename($upload->getClientOriginalName()), 255, ''),
            'mime_type' => $mime,
            'extension' => $extension,
            'size_bytes' => $upload->getSize(),
            'sha256' => $sha256,
            'uploaded_by' => $userId,
            'scan_status' => FileScanStatus::Clean,
            'scanned_at' => now('UTC'),
        ]);

        return $file;
    }

    public function canAccess(User $user, File $file): bool
    {
        if ($user->hasAnyRole(['super_admin', 'admin_instansi'])) {
            return true;
        }
        if (Organization::query()->where(fn ($query) => $query->where('logo_file_id', $file->id)->orWhere('letterhead_file_id', $file->id))->exists()) {
            return true;
        }
        if (User::query()->whereKey($user->id)->where('avatar_file_id', $file->id)->exists()) {
            return true;
        }
        $lpj = $this->relatedLpj($file);

        return $lpj ? $user->canAccessUnit($lpj->unit) : false;
    }

    public function relatedLpj(File $file): ?Lpj
    {
        $export = DocumentExport::query()->where('file_id', $file->id)->with('version.lpj.unit')->first();
        if ($export?->version?->lpj) {
            return $export->version->lpj;
        }

        $transaction = LpjTransaction::query()->whereHas('files', fn ($query) => $query->whereKey($file->id))->with('lpj.unit')->first();
        if ($transaction) {
            return $transaction->lpj;
        }
        $attachment = LpjAttachment::query()->where('file_id', $file->id)->with('lpj.unit')->first();
        if ($attachment) {
            return $attachment->lpj;
        }
        $documentation = LpjDocumentation::query()->where('file_id', $file->id)->with('lpj.unit')->first();

        return $documentation?->lpj;
    }
}
