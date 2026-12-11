<?php

namespace App\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Shared access to the filesystem disk selected by config/filesystems.php. */
class RessourceStorage
{
    public function disk(): Filesystem
    {
        return Storage::disk();
    }

    public function store(UploadedFile $file, string $directory): string|false
    {
        return $file->store($directory);
    }

    public function delete(?string $path): bool
    {
        if ($path === null || $path === '') {
            return true;
        }

        return $this->disk()->delete($path);
    }
}
