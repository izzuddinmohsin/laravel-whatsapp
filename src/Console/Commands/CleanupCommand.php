<?php

namespace IzzuddinMohsin\LaravelWhatsApp\Console\Commands;

use Illuminate\Console\Command;
use IzzuddinMohsin\LaravelWhatsApp\Models\WhatsappMessage;
use IzzuddinMohsin\LaravelWhatsApp\Models\WhatsappWebhook;

class CleanupCommand extends Command {
    protected $signature = 'whatsapp:cleanup
        {--webhooks-days= : Days to retain webhooks (default from config)}
        {--messages-days= : Days to retain messages (default from config)}
        {--dry-run : Show what would be deleted without deleting}';

    protected $description = 'Clean up old WhatsApp webhooks and messages';

    public function handle(): int {
        $webhookDays = $this->option('webhooks-days') ?? config('whatsapp.cleanup.webhooks_days', 30);
        $messageDays = $this->option('messages-days') ?? config('whatsapp.cleanup.messages_days', 90);
        $dryRun = $this->option('dry-run');

        if ($dryRun) {
            $this->info('DRY RUN - no records will be deleted.');
        }

        // Cleanup webhooks
        $webhookCount = WhatsappWebhook::where('created_at', '<', now()->subDays($webhookDays))->count();
        $this->info("Found {$webhookCount} webhooks older than {$webhookDays} days.");

        if (!$dryRun && $webhookCount > 0) {
            WhatsappWebhook::where('created_at', '<', now()->subDays($webhookDays))->delete();
            $this->info("Deleted {$webhookCount} webhooks.");
        }

        // Cleanup messages
        $messageCount = WhatsappMessage::where('created_at', '<', now()->subDays($messageDays))->count();
        $this->info("Found {$messageCount} messages older than {$messageDays} days.");

        if (!$dryRun && $messageCount > 0) {
            WhatsappMessage::where('created_at', '<', now()->subDays($messageDays))->delete();
            $this->info("Deleted {$messageCount} messages.");
        }

        $this->info('Cleanup complete.');

        return self::SUCCESS;
    }
}
