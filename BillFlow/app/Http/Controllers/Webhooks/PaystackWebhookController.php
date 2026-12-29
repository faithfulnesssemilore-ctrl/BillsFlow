<?php

namespace App\Http\Controllers\Webhooks;

use App\Jobs\ProcessGatewayWebhookJob;
use App\Models\WebhookLog;
use App\Services\PaystackService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class PaystackWebhookController
{
    public function __invoke(Request $request, PaystackService $paystack): Response
    {
        $payload = $request->getContent();
        $signature = (string) $request->header('x-paystack-signature', '');

        abort_unless($paystack->verifySignature($payload, $signature), 401);

        $event = (array) json_decode($payload, true, flags: JSON_THROW_ON_ERROR);
        $data = (array) ($event['data'] ?? []);
        $eventType = (string) ($event['event'] ?? '');
        $reference = (string) ($data['reference'] ?? $data['subscription_code'] ?? '');

        abort_if($eventType === '' || $reference === '', 400);

        $created = false;

        try {
            DB::transaction(function () use ($event, $eventType, $reference, &$created): void {
                $created = WebhookLog::query()->create([
                    'gateway' => 'paystack',
                    'event_type' => $eventType,
                    'reference' => $reference,
                    'payload' => $event,
                    'processed_at' => null,
                ]) !== null;
            });
        } catch (QueryException) {
            return response()->noContent();
        }

        if ($created) {
            ProcessGatewayWebhookJob::dispatch($event);
        }

        return response()->noContent();
    }
}
