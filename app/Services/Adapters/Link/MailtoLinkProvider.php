<?php

declare(strict_types=1);

namespace App\Services\Adapters\Link;

use App\Contracts\SupportLinkProvider;

class MailtoLinkProvider implements SupportLinkProvider
{
    public function __construct(
        private readonly string $supportUrl = 'mailto:support@kasirku.id',
    ) {}

    public function url(): string
    {
        return $this->supportUrl;
    }
}
