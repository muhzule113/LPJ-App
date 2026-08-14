<?php

namespace App\Policies;

use App\Domain\Documents\FileStorageService;
use App\Models\File;
use App\Models\User;

class FilePolicy
{
    public function view(User $user, File $file): bool
    {
        return $user->hasPermission('files.download_sensitive') && app(FileStorageService::class)->canAccess($user, $file);
    }
}
