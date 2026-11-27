<?php

namespace App\Services\Notify;

final class NullSmsGateway implements SmsGateway
{
    public function send(string $to, string $text): void
    {
        throw new \RuntimeException('No SMS provider configured (adapter interface only).');
    }
}
