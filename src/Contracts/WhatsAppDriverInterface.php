<?php

namespace IzzuddinMohsin\LaravelWhatsApp\Contracts;

use IzzuddinMohsin\LaravelWhatsApp\DTOs\MessageResponse;
use IzzuddinMohsin\LaravelWhatsApp\DTOs\InstanceInfo;

interface WhatsAppDriverInterface {
    /**
     * Send a text message.
     */
    public function sendText(string $to, string $message): MessageResponse;

    /**
     * Send an image message.
     */
    public function sendImage(string $to, string $url, ?string $caption = null): MessageResponse;

    /**
     * Send a document/file.
     */
    public function sendDocument(string $to, string $url, string $filename, ?string $caption = null): MessageResponse;

    /**
     * Send an audio message.
     */
    public function sendAudio(string $to, string $url): MessageResponse;

    /**
     * Send a video message.
     */
    public function sendVideo(string $to, string $url, ?string $caption = null): MessageResponse;

    /**
     * Send a location.
     */
    public function sendLocation(string $to, float $latitude, float $longitude, ?string $name = null, ?string $address = null): MessageResponse;

    /**
     * Send a contact card.
     */
    public function sendContact(string $to, string $fullName, string $phoneNumber, ?string $organization = null): MessageResponse;

    /**
     * Send button message.
     */
    public function sendButtons(string $to, string $title, string $description, array $buttons): MessageResponse;

    /**
     * Send list message.
     */
    public function sendList(string $to, string $title, string $description, string $buttonText, array $sections): MessageResponse;

    /**
     * Check if number is registered on WhatsApp.
     */
    public function isOnWhatsApp(string $number): bool;

    /**
     * Get instance/connection info.
     */
    public function getInstanceInfo(): InstanceInfo;

    /**
     * Get QR code for authentication.
     */
    public function getQrCode(): string;

    /**
     * Logout/disconnect the instance.
     */
    public function logout(): bool;

    /**
     * Create a new WhatsApp instance on Evolution API.
     */
    public function createInstance(array $config): array;

    /**
     * Delete an instance from Evolution API.
     */
    public function deleteInstance(): bool;

    /**
     * Restart an instance.
     */
    public function restartInstance(): bool;

    /**
     * Fetch all instances from Evolution API.
     */
    public function fetchInstances(): array;

    /**
     * Set webhook configuration for an instance.
     */
    public function setWebhook(string $url, array $events = []): bool;

    /**
     * Get webhook configuration for an instance.
     */
    public function getWebhook(): array;

    /**
     * Get profile picture URL for a number.
     */
    public function getProfilePicture(string $number): ?string;

    /**
     * Fetch messages from a chat.
     */
    public function fetchMessages(string $remoteJid, int $limit = 20): array;

    /**
     * Update instance settings.
     */
    public function updateSettings(array $settings): bool;

    /**
     * Set instance name at runtime.
     */
    public function setInstance(string $instance): self;

    /**
     * Get current instance name.
     */
    public function getInstance(): string;
}
