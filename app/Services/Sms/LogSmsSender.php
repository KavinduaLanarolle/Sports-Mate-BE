<?php

namespace App\Services\Sms;

use Illuminate\Support\Facades\Log;

/** Writes SMS to the log. Swap for a real provider (e.g. Notify.lk, Dialog) in production. */
class LogSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        Log::info("SMS to {$phone}: {$message}");
    }
}
