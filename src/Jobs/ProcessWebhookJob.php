<?php

namespace IzzuddinMohsin\LaravelWhatsApp\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use IzzuddinMohsin\LaravelWhatsApp\DTOs\IncomingMessage;
use IzzuddinMohsin\LaravelWhatsApp\Enums\ConnectionStatusEnum;
use IzzuddinMohsin\LaravelWhatsApp\Enums\MessageDirectionEnum;
use IzzuddinMohsin\LaravelWhatsApp\Enums\MessageStatusEnum;
use IzzuddinMohsin\LaravelWhatsApp\Enums\MessageTypeEnum;
use IzzuddinMohsin\LaravelWhatsApp\Enums\WebhookEventEnum;
use IzzuddinMohsin\LaravelWhatsApp\Events\InstanceConnected;
use IzzuddinMohsin\LaravelWhatsApp\Events\InstanceDisconnected;
use IzzuddinMohsin\LaravelWhatsApp\Events\QrCodeUpdated;
use IzzuddinMohsin\LaravelWhatsApp\Events\WhatsAppConnectionStatusChanged;
use IzzuddinMohsin\LaravelWhatsApp\Events\WhatsAppMessageReceived;
use IzzuddinMohsin\LaravelWhatsApp\Events\WhatsAppMessageStatusUpdated;
use IzzuddinMohsin\LaravelWhatsApp\Models\WhatsappInstance;
use IzzuddinMohsin\LaravelWhatsApp\Models\WhatsappMessage;
use IzzuddinMohsin\LaravelWhatsApp\Models\WhatsappWebhook;

class ProcessWebhookJob implements ShouldQueue {
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 30;

    public function __construct(
        protected WhatsappWebhook $webhook,
    ) {
        $this->onQueue(config('whatsapp.queue.queue', 'whatsapp'));

        if ($connection = config('whatsapp.queue.connection')) {
            $this->onConnection($connection);
        }
    }

    public function handle(): void {
        $startTime = microtime(true);

        try {
            $payload = $this->webhook->payload;
            $event = WebhookEventEnum::normalize($payload['event'] ?? 'unknown');

            match ($event) {
                'messages.upsert' => $this->handleMessageUpsert($payload),
                'messages.update' => $this->handleMessageUpdate($payload),
                'connection.update' => $this->handleConnectionUpdate($payload),
                'qrcode.updated' => $this->handleQrCodeUpdate($payload),
                default => Log::debug("WhatsApp: unhandled webhook event [{$event}]"),
            };

            $processingTime = (int) ((microtime(true) - $startTime) * 1000);
            $this->webhook->markAsProcessed($processingTime);
        } catch (\Throwable $e) {
            $processingTime = (int) ((microtime(true) - $startTime) * 1000);
            $this->webhook->markAsFailed($e->getMessage(), $processingTime);

            throw $e;
        }
    }

    protected function handleMessageUpsert(array $payload): void {
        $instanceName = $payload['instance'] ?? $payload['instanceName'] ?? null;
        $instance = $instanceName ? WhatsappInstance::where('name', $instanceName)->first() : null;

        $incomingMessage = IncomingMessage::fromEvolutionWebhook($payload);

        // Store message if storage enabled
        if (config('whatsapp.storage.messages', true) && $instance) {
            $data = $payload['data'] ?? $payload;
            $key = $data['key'] ?? [];
            $fromMe = $key['fromMe'] ?? false;

            WhatsappMessage::create([
                'instance_id' => $instance->id,
                'message_id' => $incomingMessage->messageId,
                'remote_jid' => $key['remoteJid'] ?? null,
                'phone' => $incomingMessage->from,
                'direction' => $fromMe ? MessageDirectionEnum::OUTGOING : MessageDirectionEnum::INCOMING,
                'type' => $this->detectMessageType($incomingMessage->type),
                'content' => $incomingMessage->text ?? $incomingMessage->caption,
                'media' => $incomingMessage->mediaUrl ? ['url' => $incomingMessage->mediaUrl] : null,
                'status' => MessageStatusEnum::DELIVERED,
                'raw_payload' => $payload,
                'sent_at' => now(),
            ]);
        }

        event(new WhatsAppMessageReceived(
            message: $incomingMessage,
            rawPayload: $payload,
        ));
    }

    protected function handleMessageUpdate(array $payload): void {
        $data = $payload['data'] ?? $payload;
        $key = $data['key'] ?? [];
        $statusCode = $data['update']['status'] ?? $data['status'] ?? 0;
        $status = MessageStatusEnum::fromEvolutionCode((int) $statusCode);

        // Update stored message status
        if (config('whatsapp.storage.messages', true)) {
            $messageId = $key['id'] ?? '';
            $storedMessage = WhatsappMessage::where('message_id', $messageId)->first();

            if ($storedMessage) {
                $updates = ['status' => $status];

                if ($status === MessageStatusEnum::DELIVERED) {
                    $updates['delivered_at'] = now();
                } elseif ($status === MessageStatusEnum::READ) {
                    $updates['read_at'] = now();
                }

                $storedMessage->update($updates);
            }
        }

        event(new WhatsAppMessageStatusUpdated(
            messageId: $key['id'] ?? '',
            status: $status->value,
            from: str_replace(['@s.whatsapp.net', '@g.us'], '', $key['remoteJid'] ?? ''),
            instanceName: $payload['instance'] ?? null,
            rawPayload: $payload,
        ));
    }

    protected function handleConnectionUpdate(array $payload): void {
        $instanceName = $payload['instance'] ?? $payload['instanceName'] ?? null;
        $data = $payload['data'] ?? $payload;
        $state = $data['state'] ?? $data['status'] ?? 'unknown';

        $instance = $instanceName ? WhatsappInstance::where('name', $instanceName)->first() : null;

        if ($instance) {
            $connectionStatus = ConnectionStatusEnum::tryFrom($state);
            $instance->update(['status' => $connectionStatus ?? $state]);

            if ($connectionStatus === ConnectionStatusEnum::OPEN) {
                $instance->clearQrCode();
                event(new InstanceConnected($instance));
            } elseif ($connectionStatus === ConnectionStatusEnum::CLOSE) {
                event(new InstanceDisconnected($instance, $data['reason'] ?? ''));
            }
        }

        event(new WhatsAppConnectionStatusChanged(
            status: $state,
            instanceName: $instanceName,
            rawPayload: $payload,
        ));
    }

    protected function handleQrCodeUpdate(array $payload): void {
        $instanceName = $payload['instance'] ?? $payload['instanceName'] ?? null;
        $data = $payload['data'] ?? $payload;

        $instance = $instanceName ? WhatsappInstance::where('name', $instanceName)->first() : null;

        if ($instance) {
            $instance->update([
                'qr_code' => $data['qrcode']['base64'] ?? $data['qrcode'] ?? null,
                'pairing_code' => $data['pairingCode'] ?? null,
                'status' => ConnectionStatusEnum::QRCODE,
            ]);

            event(new QrCodeUpdated($instance, $data));
        }

        event(new WhatsAppConnectionStatusChanged(
            status: 'qrcode',
            instanceName: $instanceName,
            rawPayload: $payload,
        ));
    }

    protected function detectMessageType(string $type): MessageTypeEnum {
        return match ($type) {
            'conversation', 'extendedTextMessage' => MessageTypeEnum::TEXT,
            'imageMessage' => MessageTypeEnum::IMAGE,
            'videoMessage' => MessageTypeEnum::VIDEO,
            'audioMessage' => MessageTypeEnum::AUDIO,
            'documentMessage' => MessageTypeEnum::DOCUMENT,
            'locationMessage' => MessageTypeEnum::LOCATION,
            'contactMessage', 'contactsArrayMessage' => MessageTypeEnum::CONTACT,
            'stickerMessage' => MessageTypeEnum::STICKER,
            default => MessageTypeEnum::TEXT,
        };
    }

    public function failed(\Throwable $exception): void {
        $this->webhook->markAsFailed($exception->getMessage());
    }
}
