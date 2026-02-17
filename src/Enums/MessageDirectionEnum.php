<?php

namespace IzzuddinMohsin\LaravelWhatsApp\Enums;

enum MessageDirectionEnum: string {
    case INCOMING = 'incoming';
    case OUTGOING = 'outgoing';

    public function label(): string {
        return match ($this) {
            self::INCOMING => 'Incoming',
            self::OUTGOING => 'Outgoing',
        };
    }
}
