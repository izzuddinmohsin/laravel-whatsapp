<?php

namespace IzzuddinMohsin\LaravelWhatsApp\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use IzzuddinMohsin\LaravelWhatsApp\Contracts\WhatsAppDriverInterface;
use IzzuddinMohsin\LaravelWhatsApp\Enums\MessageStatusEnum;
use IzzuddinMohsin\LaravelWhatsApp\Enums\MessageTypeEnum;
use IzzuddinMohsin\LaravelWhatsApp\Models\WhatsappMessage;

class SendMessageJob implements ShouldQueue {
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $backoff = 10;

    public function __construct(
        protected WhatsappMessage $message,
        protected string $instanceName,
        protected array $payload = [],
    ) {
        $this->onQueue(config('whatsapp.queue.queue', 'whatsapp'));

        if ($connection = config('whatsapp.queue.connection')) {
            $this->onConnection($connection);
        }
    }

    public function handle(WhatsAppDriverInterface $driver): void {
        if (method_exists($driver, 'setInstance')) {
            $driver->setInstance($this->instanceName);
        }

        $to = $this->message->phone;
        $type = $this->message->type;
        $payload = $this->payload;

        try {
            $response = match ($type) {
                MessageTypeEnum::TEXT => $driver->sendText($to, $payload['text'] ?? ''),
                MessageTypeEnum::IMAGE => $driver->sendImage($to, $payload['media'] ?? '', $payload['caption'] ?? null),
                MessageTypeEnum::VIDEO => $driver->sendVideo($to, $payload['media'] ?? '', $payload['caption'] ?? null),
                MessageTypeEnum::AUDIO => $driver->sendAudio($to, $payload['media'] ?? ''),
                MessageTypeEnum::DOCUMENT => $driver->sendDocument($to, $payload['media'] ?? '', $payload['filename'] ?? 'file', $payload['caption'] ?? null),
                MessageTypeEnum::LOCATION => $driver->sendLocation($to, $payload['latitude'] ?? 0, $payload['longitude'] ?? 0, $payload['name'] ?? null, $payload['address'] ?? null),
                MessageTypeEnum::CONTACT => $driver->sendContact($to, $payload['fullName'] ?? '', $payload['phoneNumber'] ?? '', $payload['organization'] ?? null),
                MessageTypeEnum::BUTTONS => $driver->sendButtons($to, $payload['title'] ?? '', $payload['description'] ?? '', $payload['buttons'] ?? []),
                MessageTypeEnum::LIST => $driver->sendList($to, $payload['title'] ?? '', $payload['description'] ?? '', $payload['buttonText'] ?? '', $payload['sections'] ?? []),
                default => $driver->sendText($to, $payload['text'] ?? ''),
            };

            $this->message->update([
                'status' => MessageStatusEnum::SENT,
                'message_id' => $response->messageId,
                'sent_at' => now(),
                'raw_payload' => $response->raw,
            ]);
        } catch (\Throwable $e) {
            Log::error('WhatsApp SendMessageJob failed', [
                'message_id' => $this->message->id,
                'error' => $e->getMessage(),
            ]);

            $this->message->markAsFailed($e->getMessage());

            throw $e;
        }
    }

    public function failed(\Throwable $exception): void {
        $this->message->markAsFailed($exception->getMessage());
    }
}
