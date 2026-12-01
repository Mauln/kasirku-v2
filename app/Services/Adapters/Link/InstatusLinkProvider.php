<?php

declare(strict_types=1);

namespace App\Services\Adapters\Link;

use App\Contracts\StatusPageLinkProvider;

class InstatusLinkProvider implements StatusPageLinkProvider
{
    public function __construct(
        private readonly string $statusUrl = 'https://kasirku.instatus.com',
    ) {}

    public function url(): string
    {
        return $this->statusUrl;
    }
}
