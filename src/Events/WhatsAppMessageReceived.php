<?php

namespace IzzuddinMohsin\LaravelWhatsApp\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use IzzuddinMohsin\LaravelWhatsApp\DTOs\IncomingMessage;

class WhatsAppMessageReceived {
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly IncomingMessage $message,
        public readonly array $rawPayload,
    ) {
    }
}
