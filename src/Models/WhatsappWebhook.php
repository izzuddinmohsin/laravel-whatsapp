<?php

namespace IzzuddinMohsin\LaravelWhatsApp\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappWebhook extends Model {
    protected $table = 'whatsapp_webhooks';

    protected $fillable = [
        'instance_id',
        'event',
        'payload',
        'processed',
        'error',
        'processing_time_ms',
    ];

    protected function casts(): array {
        return [
            'payload' => 'array',
            'processed' => 'boolean',
        ];
    }

    public function instance(): BelongsTo {
        return $this->belongsTo(WhatsappInstance::class, 'instance_id');
    }

    public function scopePending(Builder $query): Builder {
        return $query->where('processed', false);
    }

    public function scopeProcessed(Builder $query): Builder {
        return $query->where('processed', true);
    }

    public function scopeFailed(Builder $query): Builder {
        return $query->where('processed', true)->whereNotNull('error');
    }

    public function scopeByEvent(Builder $query, string $event): Builder {
        return $query->where('event', $event);
    }

    public function markAsProcessed(int $processingTimeMs = null): void {
        $this->update([
            'processed' => true,
            'processing_time_ms' => $processingTimeMs,
        ]);
    }

    public function markAsFailed(string $error, int $processingTimeMs = null): void {
        $this->update([
            'processed' => true,
            'error' => $error,
            'processing_time_ms' => $processingTimeMs,
        ]);
    }
}
