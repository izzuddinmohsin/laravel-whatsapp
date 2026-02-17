<?php

namespace IzzuddinMohsin\LaravelWhatsApp\DTOs;

class InstanceInfo {
    public function __construct(
        public readonly string $instanceName,
        public readonly string $status,
        public readonly ?string $phoneNumber = null,
        public readonly ?string $profileName = null,
        public readonly ?string $profilePicUrl = null,
        public readonly array $raw = [],
    ) {
    }

    public static function fromEvolutionApi(array $data): self {
        $instance = $data['instance'] ?? $data;

        return new self(
            instanceName: $instance['instanceName'] ?? $instance['name'] ?? '',
            status: $instance['status'] ?? $instance['state'] ?? 'unknown',
            phoneNumber: $instance['owner'] ?? $instance['phone'] ?? null,
            profileName: $instance['profileName'] ?? null,
            profilePicUrl: $instance['profilePictureUrl'] ?? null,
            raw: $data,
        );
    }

    public function isConnected(): bool {
        return in_array($this->status, ['open', 'connected']);
    }

    public function toArray(): array {
        return [
            'instance_name' => $this->instanceName,
            'status' => $this->status,
            'phone_number' => $this->phoneNumber,
            'profile_name' => $this->profileName,
            'profile_pic_url' => $this->profilePicUrl,
            'is_connected' => $this->isConnected(),
        ];
    }
}
