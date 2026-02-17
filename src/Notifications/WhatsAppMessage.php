<?php

namespace IzzuddinMohsin\LaravelWhatsApp\Notifications;

class WhatsAppMessage {
    public string $type = 'text';
    public string $content = '';
    public ?string $to = null;
    public ?string $mediaUrl = null;
    public ?string $filename = null;
    public ?float $latitude = null;
    public ?float $longitude = null;
    public ?string $locationName = null;
    public ?string $locationAddress = null;
    public ?string $contactName = null;
    public ?string $contactPhone = null;
    public ?string $contactOrganization = null;

    public static function create(string $content = ''): self {
        $message = new self();
        $message->content = $content;

        return $message;
    }

    public function to(string $number): self {
        $this->to = $number;

        return $this;
    }

    public function text(string $content): self {
        $this->type = 'text';
        $this->content = $content;

        return $this;
    }

    public function image(string $url, ?string $caption = null): self {
        $this->type = 'image';
        $this->mediaUrl = $url;
        $this->content = $caption ?? '';

        return $this;
    }

    public function video(string $url, ?string $caption = null): self {
        $this->type = 'video';
        $this->mediaUrl = $url;
        $this->content = $caption ?? '';

        return $this;
    }

    public function audio(string $url): self {
        $this->type = 'audio';
        $this->mediaUrl = $url;

        return $this;
    }

    public function document(string $url, string $filename, ?string $caption = null): self {
        $this->type = 'document';
        $this->mediaUrl = $url;
        $this->filename = $filename;
        $this->content = $caption ?? '';

        return $this;
    }

    public function location(float $latitude, float $longitude, ?string $name = null, ?string $address = null): self {
        $this->type = 'location';
        $this->latitude = $latitude;
        $this->longitude = $longitude;
        $this->locationName = $name;
        $this->locationAddress = $address;

        return $this;
    }

    public function contact(string $fullName, string $phoneNumber, ?string $organization = null): self {
        $this->type = 'contact';
        $this->contactName = $fullName;
        $this->contactPhone = $phoneNumber;
        $this->contactOrganization = $organization;

        return $this;
    }
}
