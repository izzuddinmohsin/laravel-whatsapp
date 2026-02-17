<?php

namespace IzzuddinMohsin\LaravelWhatsApp;

use Illuminate\Support\ServiceProvider;
use IzzuddinMohsin\LaravelWhatsApp\Console\Commands\CleanupCommand;
use IzzuddinMohsin\LaravelWhatsApp\Contracts\WhatsAppDriverInterface;
use IzzuddinMohsin\LaravelWhatsApp\Drivers\EvolutionApiDriver;

class WhatsAppServiceProvider extends ServiceProvider {
    public function register(): void {
        $this->mergeConfigFrom(__DIR__ . '/../config/whatsapp.php', 'whatsapp');

        // Register the driver
        $this->app->singleton(WhatsAppDriverInterface::class, function ($app) {
            $driver = config('whatsapp.driver', 'evolution');
            $config = config("whatsapp.drivers.{$driver}", []);

            return match ($driver) {
                'evolution' => new EvolutionApiDriver($config),
                default => throw new \InvalidArgumentException("Unsupported WhatsApp driver: {$driver}"),
            };
        });

        // Register the manager
        $this->app->singleton(WhatsAppManager::class, function ($app) {
            return new WhatsAppManager(
                $app->make(WhatsAppDriverInterface::class)
            );
        });
    }

    public function boot(): void {
        // Publish config
        $this->publishes([
            __DIR__ . '/../config/whatsapp.php' => config_path('whatsapp.php'),
        ], 'whatsapp-config');

        // Publish migrations
        $this->publishes([
            __DIR__ . '/../database/migrations/create_whatsapp_instances_table.php.stub' => database_path('migrations/' . date('Y_m_d_His', time()) . '_create_whatsapp_instances_table.php'),
            __DIR__ . '/../database/migrations/create_whatsapp_messages_table.php.stub' => database_path('migrations/' . date('Y_m_d_His', time() + 1) . '_create_whatsapp_messages_table.php'),
            __DIR__ . '/../database/migrations/create_whatsapp_webhooks_table.php.stub' => database_path('migrations/' . date('Y_m_d_His', time() + 2) . '_create_whatsapp_webhooks_table.php'),
        ], 'whatsapp-migrations');

        // Register webhook routes
        $this->loadRoutesFrom(__DIR__ . '/../routes/whatsapp.php');

        // Register artisan commands
        if ($this->app->runningInConsole()) {
            $this->commands([
                CleanupCommand::class,
            ]);
        }
    }
}
