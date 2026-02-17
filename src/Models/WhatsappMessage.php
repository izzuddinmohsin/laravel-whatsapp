<?php

namespace IzzuddinMohsin\LaravelWhatsApp\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use IzzuddinMohsin\LaravelWhatsApp\Enums\MessageDirectionEnum;
use IzzuddinMohsin\LaravelWhatsApp\Enums\MessageStatusEnum;
use IzzuddinMohsin\LaravelWhatsApp\Enums\MessageTypeEnum;

class WhatsappMessage extends Model {
    use HasUuids;

    protected $table = 'whatsapp_messages';

    protected $fillable = [
        'instance_id',
        'message_id',
        'remote_jid',
        'phone',
        'direction',
        'type',
        'content',
        'media',
        'status',
        'raw_payload',
        'sent_at',
        'delivered_at',
        'read_at',
    ];

    protected function casts(): array {
        return [
            'direction' => MessageDirectionEnum::class,
            'type' => MessageTypeEnum::class,
            'status' => MessageStatusEnum::class,
            'media' => 'array',
            'raw_payload' => 'array',
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'read_at' => 'datetime',
        ];
    }

    public function instance(): BelongsTo {
        return $this->belongsTo(WhatsappInstance::class, 'instance_id');
    }

    public function markAsSent(): void {
        $this->update([
            'status' => MessageStatusEnum::SENT,
            'sent_at' => now(),
        ]);
    }

    public function markAsDelivered(): void {
        $this->update([
            'status' => MessageStatusEnum::DELIVERED,
            'delivered_at' => now(),
        ]);
    }

    public function markAsRead(): void {
        $this->update([
            'status' => MessageStatusEnum::READ,
            'read_at' => now(),
        ]);
    }

    public function markAsFailed(string $reason = ''): void {
        $this->update([
            'status' => MessageStatusEnum::FAILED,
        ]);
    }
}
