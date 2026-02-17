<?php

namespace IzzuddinMohsin\LaravelWhatsApp\DTOs;

class MessageResponse {
    public function __construct(
        public readonly bool $success,
        public readonly ?string $messageId = null,
        public readonly ?string $status = null,
        public readonly array $raw = [],
    ) {
    }

    public static function fromArray(array $data): self {
        return new self(
            success: !empty($data['key']['id'] ?? $data['messageId'] ?? null),
            messageId: $data['key']['id'] ?? $data['messageId'] ?? null,
            status: $data['status'] ?? 'sent',
            raw: $data,
        );
    }

    public function toArray(): array {
        return [
            'success' => $this->success,
            'message_id' => $this->messageId,
            'status' => $this->status,
        ];
    }
}
