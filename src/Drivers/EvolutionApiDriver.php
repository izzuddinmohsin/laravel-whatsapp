<?php

namespace IzzuddinMohsin\LaravelWhatsApp\Drivers;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use IzzuddinMohsin\LaravelWhatsApp\Contracts\WhatsAppDriverInterface;
use IzzuddinMohsin\LaravelWhatsApp\DTOs\InstanceInfo;
use IzzuddinMohsin\LaravelWhatsApp\DTOs\MessageResponse;
use IzzuddinMohsin\LaravelWhatsApp\Exceptions\WhatsAppException;

class EvolutionApiDriver implements WhatsAppDriverInterface {
    protected string $baseUrl;
    protected string $apiKey;
    protected string $instance;
    protected int $timeout;
    protected int $retryTimes;
    protected int $retrySleep;

    public function __construct(array $config) {
        $this->baseUrl = rtrim($config['base_url'] ?? '', '/');
        $this->apiKey = $config['api_key'] ?? '';
        $this->instance = $config['instance'] ?? 'default';
        $this->timeout = $config['timeout'] ?? 30;
        $this->retryTimes = $config['retry_times'] ?? 3;
        $this->retrySleep = $config['retry_sleep'] ?? 100;
    }

    public function sendText(string $to, string $message): MessageResponse {
        $response = $this->request()->post(
            "/message/sendText/{$this->instance}",
            [
                'number' => $this->formatNumber($to),
                'text' => $message,
            ]
        );

        return $this->parseResponse($response);
    }

    public function sendImage(string $to, string $url, ?string $caption = null): MessageResponse {
        $response = $this->request()->post(
            "/message/sendMedia/{$this->instance}",
            [
                'number' => $this->formatNumber($to),
                'mediatype' => 'image',
                'media' => $url,
                'caption' => $caption ?? '',
            ]
        );

        return $this->parseResponse($response);
    }

    public function sendDocument(string $to, string $url, string $filename, ?string $caption = null): MessageResponse {
        $response = $this->request()->post(
            "/message/sendMedia/{$this->instance}",
            [
                'number' => $this->formatNumber($to),
                'mediatype' => 'document',
                'media' => $url,
                'fileName' => $filename,
                'caption' => $caption ?? '',
            ]
        );

        return $this->parseResponse($response);
    }

    public function sendAudio(string $to, string $url): MessageResponse {
        $response = $this->request()->post(
            "/message/sendWhatsAppAudio/{$this->instance}",
            [
                'number' => $this->formatNumber($to),
                'audio' => $url,
            ]
        );

        return $this->parseResponse($response);
    }

    public function sendVideo(string $to, string $url, ?string $caption = null): MessageResponse {
        $response = $this->request()->post(
            "/message/sendMedia/{$this->instance}",
            [
                'number' => $this->formatNumber($to),
                'mediatype' => 'video',
                'media' => $url,
                'caption' => $caption ?? '',
            ]
        );

        return $this->parseResponse($response);
    }

    public function sendLocation(string $to, float $latitude, float $longitude, ?string $name = null, ?string $address = null): MessageResponse {
        $response = $this->request()->post(
            "/message/sendLocation/{$this->instance}",
            [
                'number' => $this->formatNumber($to),
                'name' => $name ?? '',
                'address' => $address ?? '',
                'latitude' => $latitude,
                'longitude' => $longitude,
            ]
        );

        return $this->parseResponse($response);
    }

    public function sendContact(string $to, string $fullName, string $phoneNumber, ?string $organization = null): MessageResponse {
        $response = $this->request()->post(
            "/message/sendContact/{$this->instance}",
            [
                'number' => $this->formatNumber($to),
                'contact' => [
                    [
                        'fullName' => $fullName,
                        'wuid' => $this->formatNumber($phoneNumber),
                        'phoneNumber' => $phoneNumber,
                        'organization' => $organization ?? '',
                    ],
                ],
            ]
        );

        return $this->parseResponse($response);
    }

    public function sendButtons(string $to, string $title, string $description, array $buttons): MessageResponse {
        $formattedButtons = collect($buttons)->map(fn($btn, $i) => [
            'buttonId' => $btn['id'] ?? "btn_{$i}",
            'buttonText' => ['displayText' => $btn['text'] ?? $btn],
            'type' => 1,
        ])->values()->all();

        $response = $this->request()->post(
            "/message/sendButtons/{$this->instance}",
            [
                'number' => $this->formatNumber($to),
                'title' => $title,
                'description' => $description,
                'buttons' => $formattedButtons,
            ]
        );

        return $this->parseResponse($response);
    }

    public function sendList(string $to, string $title, string $description, string $buttonText, array $sections): MessageResponse {
        $response = $this->request()->post(
            "/message/sendList/{$this->instance}",
            [
                'number' => $this->formatNumber($to),
                'title' => $title,
                'description' => $description,
                'buttonText' => $buttonText,
                'sections' => $sections,
            ]
        );

        return $this->parseResponse($response);
    }

    public function isOnWhatsApp(string $number): bool {
        $response = $this->request()->post(
            "/chat/whatsappNumbers/{$this->instance}",
            [
                'numbers' => [$this->formatNumber($number)],
            ]
        );

        $data = $response->json();

        return !empty($data[0]['exists']);
    }

    public function getInstanceInfo(): InstanceInfo {
        $response = $this->request()->get(
            "/instance/connectionState/{$this->instance}"
        );

        return InstanceInfo::fromEvolutionApi($response->json());
    }

    public function getQrCode(): string {
        $response = $this->request()->get(
            "/instance/connect/{$this->instance}"
        );

        $data = $response->json();

        return $data['base64'] ?? $data['code'] ?? '';
    }

    public function logout(): bool {
        $response = $this->request()->delete(
            "/instance/logout/{$this->instance}"
        );

        return $response->successful();
    }

    public function createInstance(array $config): array {
        $webhookUrl = config('whatsapp.webhook.url')
            ?? rtrim(config('app.url', ''), '/') . config('whatsapp.webhook.path', '/whatsapp/webhook');

        $webhookEvents = config('whatsapp.webhook.events', [
            'QRCODE_UPDATED',
            'CONNECTION_UPDATE',
            'MESSAGES_UPSERT',
            'MESSAGES_UPDATE',
            'SEND_MESSAGE',
        ]);

        $payload = array_merge([
            'instanceName' => $config['name'] ?? $this->instance,
            'integration' => $config['integration'] ?? 'WHATSAPP-BAILEYS',
            'rejectCall' => $config['reject_call'] ?? false,
            'msgCall' => $config['msg_call'] ?? '',
            'groupsIgnore' => $config['groups_ignore'] ?? false,
            'alwaysOnline' => $config['always_online'] ?? false,
            'readMessages' => $config['read_messages'] ?? false,
            'readStatus' => $config['read_status'] ?? false,
            'syncFullHistory' => $config['sync_full_history'] ?? false,
            'webhook' => [
                'url' => $webhookUrl,
                'byEvents' => false,
                'base64' => config('whatsapp.webhook.base64', true),
                'events' => $webhookEvents,
            ],
        ], $config['extra'] ?? []);

        $response = $this->request()->post('/instance/create', $payload);

        return $response->json();
    }

    public function deleteInstance(): bool {
        $response = $this->request()->delete(
            "/instance/delete/{$this->instance}"
        );

        return $response->successful();
    }

    public function restartInstance(): bool {
        $response = $this->request()->put(
            "/instance/restart/{$this->instance}"
        );

        return $response->successful();
    }

    public function fetchInstances(): array {
        $response = $this->request()->get('/instance/fetchInstances');

        return $response->json() ?? [];
    }

    public function setWebhook(string $url, array $events = []): bool {
        if (empty($events)) {
            $events = config('whatsapp.webhook.events', [
                'QRCODE_UPDATED',
                'CONNECTION_UPDATE',
                'MESSAGES_UPSERT',
                'MESSAGES_UPDATE',
                'SEND_MESSAGE',
            ]);
        }

        $response = $this->request()->post(
            "/webhook/set/{$this->instance}",
            [
                'url' => $url,
                'webhook_by_events' => false,
                'webhook_base64' => config('whatsapp.webhook.base64', true),
                'events' => $events,
            ]
        );

        return $response->successful();
    }

    public function getWebhook(): array {
        $response = $this->request()->get(
            "/webhook/find/{$this->instance}"
        );

        return $response->json() ?? [];
    }

    public function getProfilePicture(string $number): ?string {
        try {
            $response = $this->request()->post(
                "/chat/fetchProfilePictureUrl/{$this->instance}",
                ['number' => $this->formatNumber($number)]
            );

            $data = $response->json();

            return $data['profilePictureUrl'] ?? $data['url'] ?? null;
        } catch (\Throwable $e) {
            Log::debug("WhatsApp: failed to fetch profile picture for {$number}", [
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function fetchMessages(string $remoteJid, int $limit = 20): array {
        $response = $this->request()->post(
            "/chat/findMessages/{$this->instance}",
            [
                'where' => ['key' => ['remoteJid' => $remoteJid]],
                'limit' => $limit,
            ]
        );

        return $response->json() ?? [];
    }

    public function updateSettings(array $settings): bool {
        $response = $this->request()->post(
            "/settings/set/{$this->instance}",
            $settings
        );

        return $response->successful();
    }

    public function setInstance(string $instance): self {
        $this->instance = $instance;

        return $this;
    }

    public function getInstance(): string {
        return $this->instance;
    }

    /**
     * Build HTTP request with auth headers and retry logic.
     */
    protected function request(): PendingRequest {
        return Http::baseUrl($this->baseUrl)
            ->withHeaders([
                'apikey' => $this->apiKey,
                'Content-Type' => 'application/json',
            ])
            ->timeout($this->timeout)
            ->retry($this->retryTimes, $this->retrySleep, throw: false)
            ->throw();
    }

    /**
     * Parse API response into MessageResponse DTO.
     */
    protected function parseResponse($response): MessageResponse {
        return MessageResponse::fromArray($response->json());
    }

    /**
     * Ensure number is in correct format.
     */
    protected function formatNumber(string $number): string {
        $number = preg_replace('/\D/', '', $number);
        $number = ltrim($number, '0');

        if (empty($number)) {
            throw new WhatsAppException('Invalid phone number: number cannot be empty after formatting.');
        }

        return $number;
    }
}
