<?php

declare(strict_types=1);

namespace App\Contracts;

interface SupportLinkProvider
{
    public function url(): string;
}
