<?php

declare(strict_types=1);

namespace App\Services\Adapters\Link;

use App\Contracts\KnowledgeBaseLinkProvider;

class FakeKnowledgeBaseLinkProvider implements KnowledgeBaseLinkProvider
{
    public function url(string $slug = ''): string
    {
        $cleanSlug = ltrim($slug, '/');

        return $cleanSlug === '' ? '/help' : "/help/{$cleanSlug}";
    }
}
