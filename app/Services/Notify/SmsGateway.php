<?php

namespace App\Services\Notify;

/** Adapter interface only. No SMS provider is integrated, contracted or priced. */
interface SmsGateway
{
    public function send(string $to, string $text): void;
}
