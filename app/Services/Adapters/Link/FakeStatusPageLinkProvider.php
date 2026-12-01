<?php

declare(strict_types=1);

namespace App\Services\Adapters\Link;

use App\Contracts\StatusPageLinkProvider;

class FakeStatusPageLinkProvider implements StatusPageLinkProvider
{
    public function url(): string
    {
        return 'https://status.kasirku.test';
    }
}
