<?php

declare(strict_types=1);

namespace App\Contracts;

interface EmailSender
{
    public function send(string $to, string $subject, string $body): bool;
}
