<?php

declare(strict_types=1);

namespace App\Contracts;

interface StatusPageLinkProvider
{
    public function url(): string;
}
