<?php

namespace IzzuddinMohsin\LaravelWhatsApp\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WhatsAppMessageStatusUpdated {
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly string $messageId,
        public readonly string $status, // 'sent', 'delivered', 'read', 'failed'
        public readonly string $from,
        public readonly ?string $instanceName = null,
        public readonly array $rawPayload = [],
    ) {
    }
}
