<?php

namespace IzzuddinMohsin\LaravelWhatsApp\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WhatsAppConnectionStatusChanged {
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly string $status, // 'open', 'close', 'connecting'
        public readonly ?string $instanceName = null,
        public readonly array $rawPayload = [],
    ) {
    }

    public function isConnected(): bool {
        return $this->status === 'open';
    }

    public function isDisconnected(): bool {
        return $this->status === 'close';
    }
}
