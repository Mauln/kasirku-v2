<?php

declare(strict_types=1);

namespace App\Services\Adapters\Email;

use App\Contracts\EmailSender;
use Illuminate\Support\Facades\Log;

class LogEmailSender implements EmailSender
{
    public function send(string $to, string $subject, string $body): bool
    {
        $domain = str_contains($to, '@') ? substr($to, strpos($to, '@')) : '@unknown';

        Log::info('[EMAIL_LOG] Email dispatched', [
            'recipient_domain' => $domain,
            'subject' => $subject,
            'body_length' => strlen($body),
        ]);

        return true;
    }
}
