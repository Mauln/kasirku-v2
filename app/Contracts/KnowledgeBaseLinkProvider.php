<?php

declare(strict_types=1);

namespace App\Contracts;

interface KnowledgeBaseLinkProvider
{
    public function url(string $slug = ''): string;
}
