<?php

declare(strict_types=1);

namespace App\Services\Adapters\Email;

use App\Contracts\EmailSender;

class FakeEmailSender implements EmailSender
{
    /**
     * @var array<int, array{to: string, subject: string, body: string}>
     */
    private array $sent = [];

    private bool $shouldFail = false;

    public function send(string $to, string $subject, string $body): bool
    {
        if ($this->shouldFail) {
            return false;
        }

        $this->sent[] = [
            'to' => $to,
            'subject' => $subject,
            'body' => $body,
        ];

        return true;
    }

    public function failNext(bool $fail = true): void
    {
        $this->shouldFail = $fail;
    }

    /**
     * @return array<int, array{to: string, subject: string, body: string}>
     */
    public function sent(): array
    {
        return $this->sent;
    }

    public function reset(): void
    {
        $this->sent = [];
        $this->shouldFail = false;
    }
}
