<?php

namespace IzzuddinMohsin\LaravelWhatsApp\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use IzzuddinMohsin\LaravelWhatsApp\Enums\ConnectionStatusEnum;

class WhatsappInstance extends Model {
    use HasUuids, SoftDeletes;

    protected $table = 'whatsapp_instances';

    protected $fillable = [
        'name',
        'number',
        'instance_id',
        'profile_picture_url',
        'status',
        'reject_call',
        'msg_call',
        'groups_ignore',
        'always_online',
        'read_messages',
        'read_status',
        'sync_full_history',
        'pairing_code',
        'qr_code',
    ];

    protected function casts(): array {
        return [
            'status' => ConnectionStatusEnum::class,
            'reject_call' => 'boolean',
            'groups_ignore' => 'boolean',
            'always_online' => 'boolean',
            'read_messages' => 'boolean',
            'read_status' => 'boolean',
            'sync_full_history' => 'boolean',
        ];
    }

    public function messages(): HasMany {
        return $this->hasMany(WhatsappMessage::class, 'instance_id');
    }

    public function webhooks(): HasMany {
        return $this->hasMany(WhatsappWebhook::class, 'instance_id');
    }

    public function isConnected(): bool {
        return $this->status === ConnectionStatusEnum::OPEN;
    }

    public function isDisconnected(): bool {
        return $this->status === ConnectionStatusEnum::CLOSE;
    }

    public function isConnecting(): bool {
        return $this->status === ConnectionStatusEnum::CONNECTING;
    }

    public function hasQrCode(): bool {
        return !empty($this->qr_code);
    }

    public function hasPairingCode(): bool {
        return !empty($this->pairing_code);
    }

    public function clearQrCode(): void {
        $this->update(['qr_code' => null, 'pairing_code' => null]);
    }

    public function getFormattedNumber(): string {
        if (empty($this->number)) {
            return '';
        }

        return '+' . preg_replace('/\D/', '', $this->number);
    }
}
