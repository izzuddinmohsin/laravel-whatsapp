<?php

namespace IzzuddinMohsin\LaravelWhatsApp\Facades;

use Illuminate\Support\Facades\Facade;
use IzzuddinMohsin\LaravelWhatsApp\DTOs\InstanceInfo;
use IzzuddinMohsin\LaravelWhatsApp\DTOs\MessageResponse;
use IzzuddinMohsin\LaravelWhatsApp\WhatsAppManager;

/**
 * @method static WhatsAppManager to(string $number)
 * @method static MessageResponse text(string $message)
 * @method static MessageResponse image(string $url, ?string $caption = null)
 * @method static MessageResponse document(string $url, string $filename, ?string $caption = null)
 * @method static MessageResponse audio(string $url)
 * @method static MessageResponse video(string $url, ?string $caption = null)
 * @method static MessageResponse location(float $latitude, float $longitude, ?string $name = null, ?string $address = null)
 * @method static MessageResponse contact(string $fullName, string $phoneNumber, ?string $organization = null)
 * @method static MessageResponse buttons(string $title, string $description, array $buttons)
 * @method static MessageResponse list(string $title, string $description, string $buttonText, array $sections)
 * @method static bool isOnWhatsApp(?string $number = null)
 * @method static InstanceInfo instanceInfo()
 * @method static string qrCode()
 * @method static bool logout()
 * @method static WhatsAppManager instance(string $name)
 * @method static array createInstance(array $config = [])
 * @method static bool deleteInstance()
 * @method static bool restartInstance()
 * @method static array fetchInstances()
 * @method static bool setWebhook(string $url, array $events = [])
 * @method static array getWebhook()
 * @method static string|null getProfilePicture(string $number)
 * @method static array fetchMessages(string $remoteJid, int $limit = 20)
 * @method static bool updateSettings(array $settings)
 * @method static \Illuminate\Database\Eloquent\Collection getConnectedInstances()
 *
 * @see \IzzuddinMohsin\LaravelWhatsApp\WhatsAppManager
 */
class WhatsApp extends Facade {
    protected static function getFacadeAccessor(): string {
        return WhatsAppManager::class;
    }
}
