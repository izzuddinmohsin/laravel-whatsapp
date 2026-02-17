<?php

namespace IzzuddinMohsin\LaravelWhatsApp\DTOs;

class IncomingMessage {
    public function __construct(
        public readonly string $from,
        public readonly string $messageId,
        public readonly string $type,
        public readonly ?string $text = null,
        public readonly ?string $mediaUrl = null,
        public readonly ?string $caption = null,
        public readonly ?string $pushName = null,
        public readonly ?string $instanceName = null,
        public readonly ?float $latitude = null,
        public readonly ?float $longitude = null,
        public readonly int $timestamp = 0,
        public readonly bool $isGroup = false,
        public readonly ?string $groupId = null,
        public readonly array $raw = [],
    ) {
    }

    public static function fromEvolutionWebhook(array $data): self {
        $key = $data['data']['key'] ?? $data['key'] ?? [];
        $message = $data['data']['message'] ?? $data['message'] ?? [];
        $messageType = $data['data']['messageType'] ?? $data['messageType'] ?? 'unknown';

        $from = $key['remoteJid'] ?? '';
        $isGroup = str_contains($from, '@g.us');

        return new self(
            from: self::cleanNumber($from),
            messageId: $key['id'] ?? '',
            type: $messageType,
            text: $message['conversation']
                ?? $message['extendedTextMessage']['text']
                ?? $message['imageMessage']['caption']
                ?? $message['videoMessage']['caption']
                ?? null,
            mediaUrl: $data['data']['mediaUrl'] ?? null,
            caption: $message['imageMessage']['caption']
                ?? $message['videoMessage']['caption']
                ?? $message['documentMessage']['caption']
                ?? null,
            pushName: $data['data']['pushName'] ?? $data['pushName'] ?? null,
            instanceName: $data['instance'] ?? $data['instanceName'] ?? null,
            latitude: $message['locationMessage']['degreesLatitude'] ?? null,
            longitude: $message['locationMessage']['degreesLongitude'] ?? null,
            timestamp: $data['data']['messageTimestamp'] ?? $data['messageTimestamp'] ?? 0,
            isGroup: $isGroup,
            groupId: $isGroup ? $from : null,
            raw: $data,
        );
    }

    public function isText(): bool {
        return in_array($this->type, ['conversation', 'extendedTextMessage']);
    }

    public function isMedia(): bool {
        return in_array($this->type, ['imageMessage', 'videoMessage', 'audioMessage', 'documentMessage', 'stickerMessage']);
    }

    public function isLocation(): bool {
        return $this->type === 'locationMessage';
    }

    private static function cleanNumber(string $jid): string {
        return str_replace(['@s.whatsapp.net', '@g.us'], '', $jid);
    }
}
