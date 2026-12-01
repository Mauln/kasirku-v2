<?php

declare(strict_types=1);

namespace App\Contracts;

interface OtpSender
{
    public function send(string $target, string $code, string $channel = 'whatsapp'): bool;
}
