<?php

namespace IzzuddinMohsin\LaravelWhatsApp\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use IzzuddinMohsin\LaravelWhatsApp\Models\WhatsappInstance;

class QrCodeUpdated {
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly WhatsappInstance $instance,
        public readonly array $qrCodeData = [],
    ) {
    }
}
