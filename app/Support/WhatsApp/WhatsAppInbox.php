<?php

namespace App\Support\WhatsApp;

use App\Models\CRM\Contact;
use App\Models\WhatsApp\Message;
use App\Services\SequenceProcessor;
use App\Services\TimelineLogger;
use Illuminate\Support\Facades\Schema;

class WhatsAppInbox
{
    public static function recordInbound(string $phone, string $body, ?string $waMessageId = null, string $messageType = 'text'): ?Message
    {
        return self::record($phone, 'inbound', $body, $waMessageId, $messageType);
    }

    public static function recordOutbound(string $phone, string $body, ?string $waMessageId = null, string $messageType = 'text'): ?Message
    {
        return self::record($phone, 'outbound', $body, $waMessageId, $messageType);
    }

    public static function attachContact(Contact $contact): void
    {
        if (! self::ready() || ! $contact->phone) {
            return;
        }

        $tail = self::tail($contact->phone);
        if ($tail === '') {
            return;
        }

        Message::query()
            ->whereNull('contact_id')
            ->where('phone', 'like', '%'.$tail)
            ->update(['contact_id' => $contact->id]);
    }

    public static function findContact(?string $phone, ?string $email = null): ?Contact
    {
        if ($email) {
            $byEmail = Contact::query()->where('email', $email)->first();
            if ($byEmail) {
                return $byEmail;
            }
        }

        $tail = self::tail((string) $phone);
        if ($tail === '') {
            return null;
        }

        return Contact::query()
            ->whereNotNull('phone')
            ->where('phone', '!=', '')
            ->get(['id', 'phone', 'email', 'first_name', 'last_name', 'company_id', 'owner_id'])
            ->first(function (Contact $contact) use ($tail) {
                return str_ends_with(self::digits((string) $contact->phone), $tail)
                    || str_ends_with($tail, self::tail((string) $contact->phone));
            });
    }

    public static function updateStatus(?string $providerMessageId, string $status): void
    {
        if (! self::ready() || ! $providerMessageId) {
            return;
        }

        $status = in_array($status, ['queued', 'sent', 'delivered', 'read', 'failed'], true) ? $status : 'sent';
        $message = Message::query()
            ->where('provider_message_id', $providerMessageId)
            ->orWhere('wa_message_id', $providerMessageId)
            ->first();
        if (! $message) {
            return;
        }

        $payload = ['status' => $status];
        if ($status === 'read') {
            $payload['read_at'] = $message->read_at ?: now();
        }
        if (in_array($status, ['sent', 'delivered', 'read'], true) && Schema::hasColumn('whatsapp_messages', 'sent_at')) {
            $payload['sent_at'] = $message->sent_at ?: now();
        }
        $message->fill($payload)->save();
    }

    public static function digits(string $phone): string
    {
        return preg_replace('/\D+/', '', $phone) ?: '';
    }

    public static function tail(string $phone): string
    {
        $digits = self::digits($phone);

        return $digits === '' ? '' : substr($digits, -10);
    }

    protected static function record(string $phone, string $direction, string $body, ?string $waMessageId, string $messageType): ?Message
    {
        if (! self::ready()) {
            return null;
        }

        $phone = self::digits($phone) ?: $phone;
        $body = trim($body);
        if ($phone === '' || $body === '') {
            return null;
        }

        if ($waMessageId) {
            $existing = Message::query()
                ->where('wa_message_id', $waMessageId)
                ->orWhere('provider_message_id', $waMessageId)
                ->first();
            if ($existing) {
                return $existing;
            }
        }

        $contact = self::findContact($phone);
        $payload = [
            'contact_id' => $contact?->id,
            'phone' => $phone,
            'direction' => $direction,
            'body' => $body,
            'wa_message_id' => $waMessageId,
            'received_at' => now(),
        ];
        if (Schema::hasColumn('whatsapp_messages', 'phone_e164')) {
            $payload['phone_e164'] = $phone;
            $payload['message_type'] = in_array($messageType, ['text', 'template', 'media'], true) ? $messageType : 'text';
            $payload['provider_message_id'] = $waMessageId;
            $payload['status'] = $direction === 'inbound' ? 'delivered' : 'sent';
            $payload['sent_at'] = $direction === 'outbound' ? now() : null;
        }

        $message = Message::query()->create($payload);

        if ($contact) {
            app(TimelineLogger::class)->forContact(
                $contact,
                $direction === 'inbound' ? 'whatsapp_in' : 'whatsapp_out',
                $direction === 'inbound' ? 'WhatsApp recibido' : 'WhatsApp enviado',
                ['whatsapp_message_id' => $message->id, 'body' => $body]
            );
            if ($direction === 'inbound') {
                app(\App\Services\LeadScoringService::class)->apply($contact, 'reply', [
                    'channel' => 'whatsapp',
                ]);
                SequenceProcessor::exitForContact($contact->id, 'reply');
            }
        }

        return $message;
    }

    protected static function ready(): bool
    {
        try {
            return Schema::hasTable('whatsapp_messages');
        } catch (\Throwable) {
            return false;
        }
    }
}
