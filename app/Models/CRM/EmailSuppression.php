<?php

namespace App\Models\CRM;

use Illuminate\Database\Eloquent\Model;

class EmailSuppression extends Model
{
    protected $table = 'email_suppressions';

    protected $fillable = [
        'email_normalized',
        'reason',
        'provider_event_id',
    ];

    public static function isSuppressed(?string $email): bool
    {
        $normalized = strtolower(trim((string) $email));
        if ($normalized === '') {
            return false;
        }

        return static::query()->where('email_normalized', $normalized)->exists();
    }
}
