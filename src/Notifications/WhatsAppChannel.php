<?php

namespace IzzuddinMohsin\LaravelWhatsApp\Notifications;

use Illuminate\Notifications\Notification;
use IzzuddinMohsin\LaravelWhatsApp\DTOs\MessageResponse;
use IzzuddinMohsin\LaravelWhatsApp\WhatsAppManager;

class WhatsAppChannel {
    public function __construct(
        protected WhatsAppManager $whatsapp,
    ) {
    }

    /**
     * Send the given notification.
     */
    public function send(object $notifiable, Notification $notification): ?MessageResponse {
        /** @var WhatsAppMessage $message */
        $message = $notification->toWhatsApp($notifiable);

        if (!$message instanceof WhatsAppMessage) {
            return null;
        }

        $to = $message->to ?? $notifiable->routeNotificationFor('whatsapp');

        if (empty($to)) {
            return null;
        }

        $wa = $this->whatsapp->to($to);

        return match ($message->type) {
            'text' => $wa->text($message->content),
            'image' => $wa->image($message->mediaUrl, $message->content),
            'video' => $wa->video($message->mediaUrl, $message->content),
            'audio' => $wa->audio($message->mediaUrl),
            'document' => $wa->document($message->mediaUrl, $message->filename ?? 'file', $message->content),
            'location' => $wa->location($message->latitude, $message->longitude, $message->locationName, $message->locationAddress),
            'contact' => $wa->contact($message->contactName ?? '', $message->contactPhone ?? '', $message->contactOrganization),
            default => $wa->text($message->content),
        };
    }
}
