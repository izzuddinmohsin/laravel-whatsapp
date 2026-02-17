<?php

namespace IzzuddinMohsin\LaravelWhatsApp\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use IzzuddinMohsin\LaravelWhatsApp\DTOs\IncomingMessage;
use IzzuddinMohsin\LaravelWhatsApp\Enums\WebhookEventEnum;
use IzzuddinMohsin\LaravelWhatsApp\Events\WhatsAppConnectionStatusChanged;
use IzzuddinMohsin\LaravelWhatsApp\Events\WhatsAppMessageReceived;
use IzzuddinMohsin\LaravelWhatsApp\Events\WhatsAppMessageStatusUpdated;
use IzzuddinMohsin\LaravelWhatsApp\Jobs\ProcessWebhookJob;
use IzzuddinMohsin\LaravelWhatsApp\Models\WhatsappInstance;
use IzzuddinMohsin\LaravelWhatsApp\Models\WhatsappWebhook;

class WebhookController extends Controller {
    public function handle(Request $request): JsonResponse {
        if (!$this->verifySecret($request)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $payload = $request->all();
        $event = $payload['event'] ?? $request->header('x-evolution-event', 'unknown');
        $event = WebhookEventEnum::normalize($event);

        // Store webhook if storage enabled
        $webhook = null;
        if (config('whatsapp.storage.webhooks', true)) {
            $instanceName = $payload['instance'] ?? $payload['instanceName'] ?? null;
            $instance = $instanceName ? WhatsappInstance::where('name', $instanceName)->first() : null;

            $webhook = WhatsappWebhook::create([
                'instance_id' => $instance?->id,
                'event' => $event,
                'payload' => $payload,
            ]);
        }

        // Queue or sync processing
        if ($webhook && config('whatsapp.queue.enabled', false)) {
            ProcessWebhookJob::dispatch($webhook);
        } elseif ($webhook) {
            ProcessWebhookJob::dispatchSync($webhook);
        } else {
            // No storage, process inline (legacy behavior)
            $this->processInline($event, $payload);
        }

        return response()->json(['status' => 'ok']);
    }

    protected function processInline(string $event, array $payload): void {
        match ($event) {
            'messages.upsert' => $this->handleMessageReceived($payload),
            'messages.update' => $this->handleMessageStatusUpdate($payload),
            'connection.update' => $this->handleConnectionUpdate($payload),
            'qrcode.updated' => $this->handleQrCodeUpdate($payload),
            default => null,
        };
    }

    protected function handleMessageReceived(array $payload): void {
        $message = IncomingMessage::fromEvolutionWebhook($payload);

        event(new WhatsAppMessageReceived(
            message: $message,
            rawPayload: $payload,
        ));
    }

    protected function handleMessageStatusUpdate(array $payload): void {
        $data = $payload['data'] ?? $payload;
        $key = $data['key'] ?? [];

        $statusMap = [
            0 => 'error',
            1 => 'pending',
            2 => 'sent',
            3 => 'delivered',
            4 => 'read',
            5 => 'played',
        ];

        $statusCode = $data['update']['status'] ?? $data['status'] ?? 0;

        event(new WhatsAppMessageStatusUpdated(
            messageId: $key['id'] ?? '',
            status: $statusMap[$statusCode] ?? 'unknown',
            from: str_replace(['@s.whatsapp.net', '@g.us'], '', $key['remoteJid'] ?? ''),
            instanceName: $payload['instance'] ?? null,
            rawPayload: $payload,
        ));
    }

    protected function handleConnectionUpdate(array $payload): void {
        $data = $payload['data'] ?? $payload;

        event(new WhatsAppConnectionStatusChanged(
            status: $data['state'] ?? $data['status'] ?? 'unknown',
            instanceName: $payload['instance'] ?? null,
            rawPayload: $payload,
        ));
    }

    protected function handleQrCodeUpdate(array $payload): void {
        event(new WhatsAppConnectionStatusChanged(
            status: 'qrcode',
            instanceName: $payload['instance'] ?? null,
            rawPayload: $payload,
        ));
    }

    protected function verifySecret(Request $request): bool {
        $secret = config('whatsapp.webhook.secret');

        if (empty($secret)) {
            return true;
        }

        $headerSecret = $request->header('x-webhook-secret', '');
        $bearerToken = str_replace('Bearer ', '', $request->header('Authorization', ''));

        return hash_equals($secret, $headerSecret)
            || hash_equals($secret, $bearerToken);
    }
}
