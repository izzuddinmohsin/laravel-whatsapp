<?php

namespace IzzuddinMohsin\LaravelWhatsApp\Enums;

enum ConnectionStatusEnum: string {
    case OPEN = 'open';
    case CLOSE = 'close';
    case CONNECTING = 'connecting';
    case REFUSED = 'refused';
    case QRCODE = 'qrcode';

    public function label(): string {
        return match ($this) {
            self::OPEN => 'Connected',
            self::CLOSE => 'Disconnected',
            self::CONNECTING => 'Connecting',
            self::REFUSED => 'Refused',
            self::QRCODE => 'Waiting QR Code',
        };
    }

    public function isConnected(): bool {
        return $this === self::OPEN;
    }

    public function isDisconnected(): bool {
        return $this === self::CLOSE;
    }
}
