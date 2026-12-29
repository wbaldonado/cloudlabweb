<?php

namespace App\Models\CRM;

use Illuminate\Database\Eloquent\Model;

class WebhookEvent extends Model
{
    protected $table = 'webhook_events';

    protected $fillable = [
        'provider',
        'provider_event_id',
        'event_type',
        'processed_at',
    ];

    protected $casts = [
        'processed_at' => 'datetime',
    ];

    public static function alreadyProcessed(string $provider, ?string $eventId): bool
    {
        if (! $eventId) {
            return false;
        }

        return static::query()
            ->where('provider', $provider)
            ->where('provider_event_id', $eventId)
            ->exists();
    }

    public static function remember(string $provider, ?string $eventId, ?string $eventType = null): void
    {
        if (! $eventId) {
            return;
        }

        static::query()->firstOrCreate(
            [
                'provider' => $provider,
                'provider_event_id' => $eventId,
            ],
            [
                'event_type' => $eventType,
                'processed_at' => now(),
            ]
        );
    }
}
