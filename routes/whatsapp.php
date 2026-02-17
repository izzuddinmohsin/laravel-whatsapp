<?php

use Illuminate\Support\Facades\Route;
use IzzuddinMohsin\LaravelWhatsApp\Http\Controllers\WebhookController;

$webhookPath = config('whatsapp.webhook.path', '/whatsapp/webhook');
$middleware = config('whatsapp.webhook.middleware', ['api']);

Route::middleware($middleware)
    ->post($webhookPath, [WebhookController::class, 'handle'])
    ->name('whatsapp.webhook');
