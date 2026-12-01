<?php

declare(strict_types=1);

namespace App\Services\Adapters\Storage;

use App\Contracts\StorageDriver;
use Illuminate\Support\Facades\Storage;

class LocalStorageDriver implements StorageDriver
{
    public function __construct(
        private readonly string $disk = 'local',
    ) {}

    public function put(string $path, string $content): bool
    {
        return Storage::disk($this->disk)->put(ltrim($path, '/'), $content);
    }

    public function get(string $path): ?string
    {
        $normalized = ltrim($path, '/');
        if (! Storage::disk($this->disk)->exists($normalized)) {
            return null;
        }

        return Storage::disk($this->disk)->get($normalized);
    }

    public function delete(string $path): bool
    {
        return Storage::disk($this->disk)->delete(ltrim($path, '/'));
    }

    public function url(string $path): string
    {
        return '/storage/'.ltrim($path, '/');
    }
}
