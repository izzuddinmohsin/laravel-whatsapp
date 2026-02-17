<?php

namespace IzzuddinMohsin\LaravelWhatsApp;

use IzzuddinMohsin\LaravelWhatsApp\Contracts\WhatsAppDriverInterface;
use IzzuddinMohsin\LaravelWhatsApp\Drivers\EvolutionApiDriver;
use IzzuddinMohsin\LaravelWhatsApp\DTOs\InstanceInfo;
use IzzuddinMohsin\LaravelWhatsApp\DTOs\MessageResponse;
use IzzuddinMohsin\LaravelWhatsApp\Enums\MessageTypeEnum;
use IzzuddinMohsin\LaravelWhatsApp\Jobs\SendMessageJob;
use IzzuddinMohsin\LaravelWhatsApp\Models\WhatsappInstance;
use IzzuddinMohsin\LaravelWhatsApp\Models\WhatsappMessage;
use IzzuddinMohsin\LaravelWhatsApp\Enums\MessageDirectionEnum;
use IzzuddinMohsin\LaravelWhatsApp\Enums\MessageStatusEnum;

class WhatsAppManager {
    protected WhatsAppDriverInterface $driver;
    protected ?string $recipient = null;

    public function __construct(WhatsAppDriverInterface $driver) {
        $this->driver = $driver;
    }

    /**
     * Set the recipient number.
     */
    public function to(string $number): self {
        $clone = clone $this;
        $clone->recipient = $number;

        return $clone;
    }

    /**
     * Send a text message.
     */
    public function text(string $message): MessageResponse {
        $this->ensureRecipient();

        return $this->sendOrQueue(MessageTypeEnum::TEXT, ['text' => $message], function () use ($message) {
            return $this->driver->sendText($this->recipient, $message);
        });
    }

    /**
     * Send an image.
     */
    public function image(string $url, ?string $caption = null): MessageResponse {
        $this->ensureRecipient();

        return $this->sendOrQueue(MessageTypeEnum::IMAGE, ['media' => $url, 'caption' => $caption], function () use ($url, $caption) {
            return $this->driver->sendImage($this->recipient, $url, $caption);
        });
    }

    /**
     * Send a document/file.
     */
    public function document(string $url, string $filename, ?string $caption = null): MessageResponse {
        $this->ensureRecipient();

        return $this->sendOrQueue(MessageTypeEnum::DOCUMENT, ['media' => $url, 'filename' => $filename, 'caption' => $caption], function () use ($url, $filename, $caption) {
            return $this->driver->sendDocument($this->recipient, $url, $filename, $caption);
        });
    }

    /**
     * Send an audio message.
     */
    public function audio(string $url): MessageResponse {
        $this->ensureRecipient();

        return $this->sendOrQueue(MessageTypeEnum::AUDIO, ['media' => $url], function () use ($url) {
            return $this->driver->sendAudio($this->recipient, $url);
        });
    }

    /**
     * Send a video.
     */
    public function video(string $url, ?string $caption = null): MessageResponse {
        $this->ensureRecipient();

        return $this->sendOrQueue(MessageTypeEnum::VIDEO, ['media' => $url, 'caption' => $caption], function () use ($url, $caption) {
            return $this->driver->sendVideo($this->recipient, $url, $caption);
        });
    }

    /**
     * Send a location.
     */
    public function location(float $latitude, float $longitude, ?string $name = null, ?string $address = null): MessageResponse {
        $this->ensureRecipient();

        return $this->sendOrQueue(MessageTypeEnum::LOCATION, ['latitude' => $latitude, 'longitude' => $longitude, 'name' => $name, 'address' => $address], function () use ($latitude, $longitude, $name, $address) {
            return $this->driver->sendLocation($this->recipient, $latitude, $longitude, $name, $address);
        });
    }

    /**
     * Send a contact card.
     */
    public function contact(string $fullName, string $phoneNumber, ?string $organization = null): MessageResponse {
        $this->ensureRecipient();

        return $this->sendOrQueue(MessageTypeEnum::CONTACT, ['fullName' => $fullName, 'phoneNumber' => $phoneNumber, 'organization' => $organization], function () use ($fullName, $phoneNumber, $organization) {
            return $this->driver->sendContact($this->recipient, $fullName, $phoneNumber, $organization);
        });
    }

    /**
     * Send button message.
     */
    public function buttons(string $title, string $description, array $buttons): MessageResponse {
        $this->ensureRecipient();

        return $this->sendOrQueue(MessageTypeEnum::BUTTONS, ['title' => $title, 'description' => $description, 'buttons' => $buttons], function () use ($title, $description, $buttons) {
            return $this->driver->sendButtons($this->recipient, $title, $description, $buttons);
        });
    }

    /**
     * Send list message.
     */
    public function list(string $title, string $description, string $buttonText, array $sections): MessageResponse {
        $this->ensureRecipient();

        return $this->sendOrQueue(MessageTypeEnum::LIST, ['title' => $title, 'description' => $description, 'buttonText' => $buttonText, 'sections' => $sections], function () use ($title, $description, $buttonText, $sections) {
            return $this->driver->sendList($this->recipient, $title, $description, $buttonText, $sections);
        });
    }

    /**
     * Check if a number is on WhatsApp.
     */
    public function isOnWhatsApp(?string $number = null): bool {
        $target = $number ?? $this->recipient;

        if (empty($target)) {
            throw new \InvalidArgumentException('No number provided. Use WhatsApp::to("number")->isOnWhatsApp() or WhatsApp::isOnWhatsApp("number")');
        }

        return $this->driver->isOnWhatsApp($target);
    }

    /**
     * Get instance info.
     */
    public function instanceInfo(): InstanceInfo {
        return $this->driver->getInstanceInfo();
    }

    /**
     * Get QR code for pairing.
     */
    public function qrCode(): string {
        return $this->driver->getQrCode();
    }

    /**
     * Logout instance.
     */
    public function logout(): bool {
        return $this->driver->logout();
    }

    /**
     * Create a new WhatsApp instance.
     */
    public function createInstance(array $config = []): array {
        $defaults = config('whatsapp.instance', []);
        $config = array_merge($defaults, $config);

        $result = $this->driver->createInstance($config);

        // Store instance in database if storage enabled
        if (config('whatsapp.storage.messages', true)) {
            WhatsappInstance::create([
                'name' => $config['name'] ?? $this->driver->getInstance(),
                'instance_id' => $result['instance']['instanceId'] ?? null,
                'status' => 'close',
                'reject_call' => $config['reject_call'] ?? false,
                'msg_call' => $config['msg_call'] ?? '',
                'groups_ignore' => $config['groups_ignore'] ?? false,
                'always_online' => $config['always_online'] ?? false,
                'read_messages' => $config['read_messages'] ?? false,
                'read_status' => $config['read_status'] ?? false,
                'sync_full_history' => $config['sync_full_history'] ?? false,
            ]);
        }

        return $result;
    }

    /**
     * Delete an instance.
     */
    public function deleteInstance(): bool {
        $result = $this->driver->deleteInstance();

        if ($result) {
            WhatsappInstance::where('name', $this->driver->getInstance())->forceDelete();
        }

        return $result;
    }

    /**
     * Restart an instance.
     */
    public function restartInstance(): bool {
        return $this->driver->restartInstance();
    }

    /**
     * Fetch all instances from Evolution API.
     */
    public function fetchInstances(): array {
        return $this->driver->fetchInstances();
    }

    /**
     * Set webhook for the current instance.
     */
    public function setWebhook(string $url, array $events = []): bool {
        return $this->driver->setWebhook($url, $events);
    }

    /**
     * Get webhook config for the current instance.
     */
    public function getWebhook(): array {
        return $this->driver->getWebhook();
    }

    /**
     * Get profile picture for a number.
     */
    public function getProfilePicture(string $number): ?string {
        return $this->driver->getProfilePicture($number);
    }

    /**
     * Fetch messages from a chat.
     */
    public function fetchMessages(string $remoteJid, int $limit = 20): array {
        return $this->driver->fetchMessages($remoteJid, $limit);
    }

    /**
     * Update instance settings.
     */
    public function updateSettings(array $settings): bool {
        return $this->driver->updateSettings($settings);
    }

    /**
     * Switch instance at runtime.
     */
    public function instance(string $name): self {
        $clone = clone $this;

        if ($clone->driver instanceof EvolutionApiDriver) {
            $clone->driver = clone $clone->driver;
            $clone->driver->setInstance($name);
        }

        return $clone;
    }

    /**
     * Get the underlying driver.
     */
    public function driver(): WhatsAppDriverInterface {
        return $this->driver;
    }

    /**
     * Get connected instances from database.
     */
    public function getConnectedInstances() {
        return WhatsappInstance::where('status', 'open')->get();
    }

    /**
     * Send immediately or queue based on config.
     */
    protected function sendOrQueue(MessageTypeEnum $type, array $payload, callable $sendNow): MessageResponse {
        $instanceName = $this->driver->getInstance();

        // Store outgoing message if storage enabled
        $storedMessage = null;
        if (config('whatsapp.storage.messages', true)) {
            $instance = WhatsappInstance::where('name', $instanceName)->first();

            if ($instance) {
                $storedMessage = WhatsappMessage::create([
                    'instance_id' => $instance->id,
                    'phone' => $this->recipient,
                    'direction' => MessageDirectionEnum::OUTGOING,
                    'type' => $type,
                    'content' => $payload['text'] ?? $payload['caption'] ?? $payload['title'] ?? null,
                    'media' => isset($payload['media']) ? ['url' => $payload['media']] : null,
                    'status' => MessageStatusEnum::PENDING,
                ]);
            }
        }

        // Queue if enabled
        if (config('whatsapp.queue.enabled', false) && $storedMessage) {
            SendMessageJob::dispatch($storedMessage, $instanceName, $payload);

            return new MessageResponse(
                success: true,
                messageId: null,
                status: 'queued',
                raw: ['queued' => true, 'stored_message_id' => $storedMessage->id],
            );
        }

        // Send immediately
        $response = $sendNow();

        // Update stored message with response
        if ($storedMessage && $response->success) {
            $storedMessage->update([
                'message_id' => $response->messageId,
                'status' => MessageStatusEnum::SENT,
                'sent_at' => now(),
                'raw_payload' => $response->raw,
            ]);
        } elseif ($storedMessage) {
            $storedMessage->markAsFailed();
        }

        return $response;
    }

    /**
     * Ensure a recipient has been set.
     */
    protected function ensureRecipient(): void {
        if (empty($this->recipient)) {
            throw new \InvalidArgumentException(
                'No recipient set. Use WhatsApp::to("number")->text("message")'
            );
        }
    }
}
