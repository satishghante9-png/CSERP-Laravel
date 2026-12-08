<?php

namespace App\Services\Messaging;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * SMS integration-ready gateway.
 *
 * SMS_DRIVER=log  -> messages are only written to the log (default, safe for testing)
 * SMS_DRIVER=http -> a generic HTTP GET/POST gateway (most Indian SMS providers):
 *                    SMS_API_URL, SMS_API_KEY, SMS_SENDER_ID in .env
 */
class SmsGateway
{
    /** @return array{0:bool,1:string} */
    public function send(string $to, string $message): array
    {
        $cfg = config('campussetu.sms');
        if (($cfg['driver'] ?? 'log') !== 'http' || empty($cfg['api_url'])) {
            Log::info("[SMS:log] to {$to}: {$message}");

            return [true, 'logged (SMS_DRIVER=log)'];
        }
        try {
            $res = Http::timeout(15)->asForm()->post($cfg['api_url'], [
                'apikey' => $cfg['api_key'],
                'sender' => $cfg['sender_id'],
                'numbers' => $to,
                'message' => $message,
            ]);

            return [$res->successful(), $res->body()];
        } catch (\Throwable $e) {
            return [false, $e->getMessage()];
        }
    }
}
