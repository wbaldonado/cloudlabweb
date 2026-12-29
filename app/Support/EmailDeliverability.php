<?php

namespace App\Support;

use App\Models\CRM\Contact;
use App\Models\CRM\EmailSuppression;
use App\Models\CRM\EmailUnsubscribe;
use App\Services\TimelineLogger;
use Illuminate\Support\Facades\Schema;

class EmailDeliverability
{
    public static function normalize(?string $email): ?string
    {
        $email = strtolower(trim((string) $email));

        return $email === '' ? null : $email;
    }

    public static function normalizePhone(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?: '';
        if ($digits === '') {
            return null;
        }
        if (strlen($digits) === 10) {
            $digits = '57'.$digits;
        }

        return $digits;
    }

    public static function isSuppressed(?string $email): bool
    {
        $normalized = self::normalize($email);
        if ($normalized === null) {
            return false;
        }

        try {
            if (Schema::hasTable('email_suppressions') && EmailSuppression::isSuppressed($normalized)) {
                return true;
            }
        } catch (\Throwable) {
            // Fall through to the legacy unsubscribe table.
        }

        return EmailUnsubscribe::isUnsubscribed($normalized);
    }

    public static function canSend(?string $email, ?Contact $contact = null): bool
    {
        $normalized = self::normalize($email);
        if ($normalized === null || ! filter_var($normalized, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        if (self::isSuppressed($normalized)) {
            return false;
        }

        if ($contact && Schema::hasColumn('crm_contacts', 'email_status')) {
            $status = (string) ($contact->email_status ?: 'valid');
            if ($status !== 'valid') {
                return false;
            }
        }

        return true;
    }

    public static function suppress(
        string $email,
        string $reason,
        ?string $providerEventId = null,
        ?string $unsubscribeReason = null
    ): void {
        $normalized = self::normalize($email);
        if ($normalized === null) {
            return;
        }

        $reason = in_array($reason, ['hard_bounce', 'unsubscribe', 'spam_complaint', 'manual'], true)
            ? $reason
            : 'manual';

        if (Schema::hasTable('email_suppressions')) {
            if ($providerEventId) {
                $existingEvent = EmailSuppression::query()->where('provider_event_id', $providerEventId)->first();
                if ($existingEvent) {
                    return;
                }
            }

            EmailSuppression::query()->updateOrCreate(
                ['email_normalized' => $normalized],
                [
                    'reason' => $reason,
                    'provider_event_id' => $providerEventId,
                ]
            );
        }

        EmailUnsubscribe::query()->firstOrCreate(
            ['email' => $normalized],
            ['reason' => $reason]
        );

        if (! Schema::hasColumn('crm_contacts', 'email_status')) {
            return;
        }

        $status = match ($reason) {
            'hard_bounce' => 'bounced',
            'spam_complaint' => 'complained',
            default => 'unsubscribed',
        };

        $contacts = Contact::query()
            ->where(function ($query) use ($normalized) {
                $query->where('email_normalized', $normalized)
                    ->orWhereRaw('LOWER(email) = ?', [$normalized]);
            })
            ->get();

        foreach ($contacts as $contact) {
            $contact->email_status = $status;
            $contact->unsubscribed_at = $contact->unsubscribed_at ?: now();
            $contact->unsubscribe_reason = $unsubscribeReason ?: $reason;
            $contact->save();

            $eventType = $reason === 'hard_bounce' ? 'email_bounced' : 'status_changed';
            app(TimelineLogger::class)->forContact(
                $contact,
                $eventType,
                $reason === 'hard_bounce' ? 'Rebote permanente del correo' : 'Baja o supresión de correo',
                ['email' => $normalized, 'reason' => $reason, 'provider_event_id' => $providerEventId]
            );
            app(\App\Services\LeadScoringService::class)->apply($contact->fresh(), 'disqualify', [
                'reason' => $reason,
            ]);
            \App\Services\EmailSequenceProcessor::stopForContact($contact->id, 'unsubscribe');
        }
    }
}
