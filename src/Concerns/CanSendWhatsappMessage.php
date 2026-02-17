<?php

namespace IzzuddinMohsin\LaravelWhatsApp\Concerns;

use IzzuddinMohsin\LaravelWhatsApp\DTOs\MessageResponse;
use IzzuddinMohsin\LaravelWhatsApp\Models\WhatsappInstance;
use IzzuddinMohsin\LaravelWhatsApp\WhatsAppManager;

trait CanSendWhatsappMessage {
    protected function whatsapp(): WhatsAppManager {
        return app(WhatsAppManager::class);
    }

    public function sendWhatsappText(string $to, string $message, ?string $instanceName = null): MessageResponse {
        $wa = $this->resolveInstance($instanceName);

        return $wa->to($to)->text($message);
    }

    public function sendWhatsappImage(string $to, string $url, ?string $caption = null, ?string $instanceName = null): MessageResponse {
        $wa = $this->resolveInstance($instanceName);

        return $wa->to($to)->image($url, $caption);
    }

    public function sendWhatsappVideo(string $to, string $url, ?string $caption = null, ?string $instanceName = null): MessageResponse {
        $wa = $this->resolveInstance($instanceName);

        return $wa->to($to)->video($url, $caption);
    }

    public function sendWhatsappAudio(string $to, string $url, ?string $instanceName = null): MessageResponse {
        $wa = $this->resolveInstance($instanceName);

        return $wa->to($to)->audio($url);
    }

    public function sendWhatsappDocument(string $to, string $url, string $filename, ?string $caption = null, ?string $instanceName = null): MessageResponse {
        $wa = $this->resolveInstance($instanceName);

        return $wa->to($to)->document($url, $filename, $caption);
    }

    public function sendWhatsappLocation(string $to, float $latitude, float $longitude, ?string $name = null, ?string $address = null, ?string $instanceName = null): MessageResponse {
        $wa = $this->resolveInstance($instanceName);

        return $wa->to($to)->location($latitude, $longitude, $name, $address);
    }

    public function sendWhatsappContact(string $to, string $fullName, string $phoneNumber, ?string $organization = null, ?string $instanceName = null): MessageResponse {
        $wa = $this->resolveInstance($instanceName);

        return $wa->to($to)->contact($fullName, $phoneNumber, $organization);
    }

    public function hasWhatsappInstance(): bool {
        return WhatsappInstance::where('status', 'open')->exists();
    }

    public function getConnectedWhatsappInstances() {
        return WhatsappInstance::where('status', 'open')->get();
    }

    protected function resolveInstance(?string $instanceName = null): WhatsAppManager {
        $wa = $this->whatsapp();

        if ($instanceName) {
            return $wa->instance($instanceName);
        }

        $defaultInstance = config('whatsapp.default_instance');
        if ($defaultInstance) {
            return $wa->instance($defaultInstance);
        }

        $connectedInstance = WhatsappInstance::where('status', 'open')->first();
        if ($connectedInstance) {
            return $wa->instance($connectedInstance->name);
        }

        return $wa;
    }
}
