<?php

declare(strict_types=1);

namespace App\Services\Adapters\Link;

use App\Contracts\SupportLinkProvider;

class FakeSupportLinkProvider implements SupportLinkProvider
{
    public function url(): string
    {
        return 'https://support.kasirku.test/chat';
    }
}
