<?php

declare(strict_types=1);

namespace App\Services\Adapters\Storage;

use App\Contracts\StorageDriver;

class FakeStorageDriver implements StorageDriver
{
    /**
     * @var array<string, string>
     */
    private array $files = [];

    public function put(string $path, string $content): bool
    {
        $this->files[ltrim($path, '/')] = $content;

        return true;
    }

    public function get(string $path): ?string
    {
        return $this->files[ltrim($path, '/')] ?? null;
    }

    public function delete(string $path): bool
    {
        $normalized = ltrim($path, '/');
        if (! array_key_exists($normalized, $this->files)) {
            return false;
        }

        unset($this->files[$normalized]);

        return true;
    }

    public function url(string $path): string
    {
        return 'fake://storage/'.ltrim($path, '/');
    }

    /**
     * @return array<string, string>
     */
    public function all(): array
    {
        return $this->files;
    }

    public function reset(): void
    {
        $this->files = [];
    }
}
