<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsappService
{
    public function send(?string $phone, string $message, array $context = []): bool
    {
        $targetPhone = $this->normalizePhone($phone);
        $token = config('services.fonnte.token');

        if (!$targetPhone) {
            Log::warning('WhatsApp notification skipped: target phone is empty', $context);
            return false;
        }

        if (!$token) {
            Log::warning('WhatsApp notification skipped: FONNTE_TOKEN is not configured', $context);
            return false;
        }

        try {
            $response = Http::timeout(20)
                ->withHeaders([
                    'Authorization' => $token,
                ])
                ->asForm()
                ->post('https://api.fonnte.com/send', [
                    'target' => $targetPhone,
                    'message' => $message,
                    'countryCode' => '62',
                ]);

            $body = $response->json();
            $acceptedByProvider = !is_array($body)
                || !array_key_exists('status', $body)
                || $body['status'] === true;

            if (!$response->successful() || !$acceptedByProvider) {
                Log::warning('WhatsApp notification failed', array_merge($context, [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]));

                return false;
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('WhatsApp notification error: ' . $e->getMessage(), $context);
            return false;
        }
    }

    public function normalizePhone(?string $phone): ?string
    {
        $phone = preg_replace('/[^0-9]/', '', (string) $phone);

        if ($phone === '') {
            return null;
        }

        if (str_starts_with($phone, '0')) {
            return '62' . substr($phone, 1);
        }

        return $phone;
    }
}
