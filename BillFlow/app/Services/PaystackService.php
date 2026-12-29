<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class PaystackService
{
    public function initializeSubscription(string $email, int $amount, string $planCode, array $metadata = []): array
    {
        $response = Http::withToken($this->secretKey())
            ->acceptJson()
            ->post($this->baseUrl().'/transaction/initialize', [
                'email' => $email,
                'amount' => $amount,
                'plan' => $planCode,
                'callback_url' => route('billing.callback'),
                'metadata' => $metadata,
            ]);

        $response->throw()->json();

        return $response->json('data', []);
    }

    public function verifySignature(string $payload, string $signature): bool
    {
        return hash_equals(
            hash_hmac('sha512', $payload, $this->secretKey()),
            $signature,
        );
    }

    protected function secretKey(): string
    {
        return (string) config('services.paystack.secret');
    }

    protected function baseUrl(): string
    {
        return rtrim((string) config('services.paystack.base_url'), '/');
    }
}
