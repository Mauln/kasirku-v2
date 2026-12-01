<?php

declare(strict_types=1);

namespace App\Services\Adapters\Link;

use App\Contracts\KnowledgeBaseLinkProvider;

class StaticMarkdownLinkProvider implements KnowledgeBaseLinkProvider
{
    public function __construct(
        private readonly string $baseUrl = '/help',
    ) {}

    public function url(string $slug = ''): string
    {
        $base = rtrim($this->baseUrl, '/');
        $cleanSlug = ltrim($slug, '/');

        return $cleanSlug === '' ? $base : "{$base}/{$cleanSlug}";
    }
}
