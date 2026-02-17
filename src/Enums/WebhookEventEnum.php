<?php

namespace IzzuddinMohsin\LaravelWhatsApp\Enums;

enum WebhookEventEnum: string {
    case APPLICATION_STARTUP = 'APPLICATION_STARTUP';
    case QRCODE_UPDATED = 'QRCODE_UPDATED';
    case CONNECTION_UPDATE = 'CONNECTION_UPDATE';
    case MESSAGES_SET = 'MESSAGES_SET';
    case MESSAGES_UPSERT = 'MESSAGES_UPSERT';
    case MESSAGES_UPDATE = 'MESSAGES_UPDATE';
    case MESSAGES_DELETE = 'MESSAGES_DELETE';
    case SEND_MESSAGE = 'SEND_MESSAGE';
    case PRESENCE_UPDATE = 'PRESENCE_UPDATE';
    case NEW_TOKEN = 'NEW_TOKEN';
    case LOGOUT_INSTANCE = 'LOGOUT_INSTANCE';
    case REMOVE_INSTANCE = 'REMOVE_INSTANCE';

    // Evolution API v2 snake_case webhook event names
    case MESSAGES_UPSERT_SNAKE = 'messages.upsert';
    case MESSAGES_UPDATE_SNAKE = 'messages.update';
    case CONNECTION_UPDATE_SNAKE = 'connection.update';
    case QRCODE_UPDATED_SNAKE = 'qrcode.updated';

    public function label(): string {
        return str_replace(['_', '.'], ' ', ucfirst(strtolower($this->value)));
    }

    public static function normalize(string $event): string {
        return match ($event) {
            'messages.upsert', 'MESSAGES_UPSERT' => 'messages.upsert',
            'messages.update', 'MESSAGES_UPDATE' => 'messages.update',
            'connection.update', 'CONNECTION_UPDATE' => 'connection.update',
            'qrcode.updated', 'QRCODE_UPDATED' => 'qrcode.updated',
            default => $event,
        };
    }
}
