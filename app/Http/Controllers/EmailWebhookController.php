<?php

namespace App\Http\Controllers;

use App\Models\CRM\EmailSuppression;
use App\Support\EmailDeliverability;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EmailWebhookController extends Controller
{
    public function handle(Request $request, string $provider)
    {
        $provider = strtolower($provider);
        if (! in_array($provider, ['resend', 'mailgun', 'ses', 'postmark', 'generic'], true)) {
            return response()->json(['ok' => false, 'message' => 'Proveedor no soportado.'], 404);
        }

        if (! $this->signatureValid($request, $provider)) {
            return response()->json(['ok' => false, 'message' => 'Firma inválida.'], 401);
        }

        $events = $this->extractEvents($request, $provider);
        $processed = 0;

        foreach ($events as $event) {
            $eventId = $event['id'] ?? null;
            if ($eventId && (
                \App\Models\CRM\WebhookEvent::alreadyProcessed($provider, $eventId)
                || EmailSuppression::query()->where('provider_event_id', $eventId)->exists()
            )) {
                continue;
            }

            $email = EmailDeliverability::normalize($event['email'] ?? null);
            $reason = $event['reason'] ?? null;
            if (! $email || ! in_array($reason, ['hard_bounce', 'spam_complaint'], true)) {
                continue;
            }

            EmailDeliverability::suppress($email, $reason, $eventId, $provider.'_'.$reason);
            \App\Models\CRM\WebhookEvent::remember($provider, $eventId, $reason);
            $processed++;
        }

        Log::info('Email webhook processed', [
            'provider' => $provider,
            'processed' => $processed,
        ]);

        return response()->json(['ok' => true, 'processed' => $processed]);
    }

    protected function signatureValid(Request $request, string $provider): bool
    {
        $secret = (string) config('crm.mail_webhook_secret');
        if ($secret === '') {
            return false;
        }

        if ($provider === 'mailgun') {
            $timestamp = (string) $request->input('signature.timestamp', $request->input('timestamp', ''));
            $token = (string) $request->input('signature.token', $request->input('token', ''));
            $signature = (string) $request->input('signature.signature', $request->input('signature', ''));
            if ($timestamp === '' || $token === '' || $signature === '') {
                return false;
            }
            $expected = hash_hmac('sha256', $timestamp.$token, $secret);

            return hash_equals($expected, $signature);
        }

        $header = (string) ($request->header('X-Webhook-Signature')
            ?: $request->header('X-Mailgun-Signature')
            ?: $request->header('X-Postmark-Signature')
            ?: '');
        if ($header === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $request->getContent(), $secret);

        return hash_equals($expected, $header) || hash_equals($expected, str_replace('sha256=', '', $header));
    }

    /**
     * @return list<array{id:?string,email:?string,reason:?string}>
     */
    protected function extractEvents(Request $request, string $provider): array
    {
        $payload = $request->all();

        return match ($provider) {
            'mailgun' => $this->mailgunEvents($payload),
            'postmark' => $this->postmarkEvents($payload),
            'resend' => $this->resendEvents($payload),
            'ses' => $this->sesEvents($payload),
            default => $this->genericEvents($payload),
        };
    }

    protected function mailgunEvents(array $payload): array
    {
        $data = $payload['event-data'] ?? $payload;
        $event = strtolower((string) ($data['event'] ?? ''));
        $severity = strtolower((string) ($data['severity'] ?? ''));
        $reason = null;
        if ($event === 'complained' || $event === 'spam') {
            $reason = 'spam_complaint';
        } elseif ($event === 'failed' && ($severity === 'permanent' || $severity === '')) {
            $reason = 'hard_bounce';
        } elseif (in_array($event, ['bounced', 'permanent_fail'], true)) {
            $reason = 'hard_bounce';
        }

        return [[
            'id' => $data['id'] ?? ($payload['signature']['token'] ?? null),
            'email' => $data['recipient'] ?? ($data['email'] ?? null),
            'reason' => $reason,
        ]];
    }

    protected function postmarkEvents(array $payload): array
    {
        $type = strtolower((string) ($payload['RecordType'] ?? $payload['Type'] ?? ''));
        $reason = match ($type) {
            'spamcomplaint', 'spam_complaint' => 'spam_complaint',
            'bounce' => (($payload['Type'] ?? '') === 'HardBounce' || ($payload['TypeCode'] ?? null) == 1) ? 'hard_bounce' : null,
            default => null,
        };

        return [[
            'id' => isset($payload['ID']) ? (string) $payload['ID'] : ($payload['MessageID'] ?? null),
            'email' => $payload['Email'] ?? ($payload['Recipient'] ?? null),
            'reason' => $reason,
        ]];
    }

    protected function resendEvents(array $payload): array
    {
        $type = strtolower((string) ($payload['type'] ?? ''));
        $reason = match ($type) {
            'email.bounced', 'email.bounce' => 'hard_bounce',
            'email.complained', 'email.complaint' => 'spam_complaint',
            default => null,
        };
        $data = $payload['data'] ?? [];

        return [[
            'id' => $payload['id'] ?? ($data['email_id'] ?? null),
            'email' => $data['to'][0] ?? ($data['email'] ?? ($payload['email'] ?? null)),
            'reason' => $reason,
        ]];
    }

    protected function sesEvents(array $payload): array
    {
        $message = $payload;
        if (isset($payload['Message']) && is_string($payload['Message'])) {
            $decoded = json_decode($payload['Message'], true);
            if (is_array($decoded)) {
                $message = $decoded;
            }
        }

        $type = strtolower((string) ($message['notificationType'] ?? $message['eventType'] ?? ''));
        $reason = match ($type) {
            'bounce' => strtolower((string) ($message['bounce']['bounceType'] ?? '')) === 'permanent' ? 'hard_bounce' : null,
            'complaint' => 'spam_complaint',
            default => null,
        };
        $email = $message['bounce']['bouncedRecipients'][0]['emailAddress']
            ?? $message['complaint']['complainedRecipients'][0]['emailAddress']
            ?? null;

        return [[
            'id' => $message['mail']['messageId'] ?? ($payload['MessageId'] ?? null),
            'email' => $email,
            'reason' => $reason,
        ]];
    }

    protected function genericEvents(array $payload): array
    {
        $event = strtolower((string) ($payload['event'] ?? $payload['type'] ?? ''));
        $reason = match (true) {
            str_contains($event, 'complaint') || str_contains($event, 'spam') => 'spam_complaint',
            str_contains($event, 'bounce') => 'hard_bounce',
            default => $payload['reason'] ?? null,
        };

        return [[
            'id' => $payload['id'] ?? ($payload['event_id'] ?? null),
            'email' => $payload['email'] ?? ($payload['recipient'] ?? null),
            'reason' => $reason,
        ]];
    }
}
