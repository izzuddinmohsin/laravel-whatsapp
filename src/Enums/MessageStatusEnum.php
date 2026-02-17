<?php

namespace IzzuddinMohsin\LaravelWhatsApp\Enums;

enum MessageStatusEnum: string {
    case PENDING = 'pending';
    case SENT = 'sent';
    case DELIVERED = 'delivered';
    case READ = 'read';
    case PLAYED = 'played';
    case FAILED = 'failed';
    case ERROR = 'error';

    public function label(): string {
        return match ($this) {
            self::PENDING => 'Pending',
            self::SENT => 'Sent',
            self::DELIVERED => 'Delivered',
            self::READ => 'Read',
            self::PLAYED => 'Played',
            self::FAILED => 'Failed',
            self::ERROR => 'Error',
        };
    }

    public static function fromEvolutionCode(int $code): self {
        return match ($code) {
            0 => self::ERROR,
            1 => self::PENDING,
            2 => self::SENT,
            3 => self::DELIVERED,
            4 => self::READ,
            5 => self::PLAYED,
            default => self::PENDING,
        };
    }
}
