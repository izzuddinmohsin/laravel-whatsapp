<?php

namespace IzzuddinMohsin\LaravelWhatsApp\Exceptions;

use Exception;

class WhatsAppException extends Exception {
    public static function connectionFailed(string $message = ''): self {
        return new self("WhatsApp connection failed: {$message}");
    }

    public static function sendFailed(string $to, string $message = ''): self {
        return new self("Failed to send WhatsApp message to {$to}: {$message}");
    }

    public static function invalidDriver(string $driver): self {
        return new self("Invalid WhatsApp driver: {$driver}. Supported: evolution");
    }
}
