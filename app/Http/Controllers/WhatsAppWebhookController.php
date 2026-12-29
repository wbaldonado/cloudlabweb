<?php

namespace App\Http\Controllers;

use App\Support\WhatsApp\LeadConversation;
use App\Support\WhatsApp\WhatsAppInbox;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class WhatsAppWebhookController extends Controller
{
    public function verify(Request $request): Response
    {
        $mode = $request->query('hub_mode');
        $token = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        if ($mode === 'subscribe' && hash_equals((string) config('whatsapp.verify_token'), (string) $token)) {
            return response((string) $challenge, 200)->header('Content-Type', 'text/plain');
        }

        Log::warning('WhatsApp webhook verification failed', [
            'mode' => $mode,
            'token_match' => $token === config('whatsapp.verify_token'),
        ]);

        return response('Forbidden', 403);
    }

    public function handle(Request $request, LeadConversation $conversation): Response
    {
        if (! $this->signatureIsValid($request)) {
            return response('Forbidden', 403);
        }

        $payload = $request->all();

        try {
            $entries = $payload['entry'] ?? [];
            foreach ($entries as $entry) {
                $changes = $entry['changes'] ?? [];
                foreach ($changes as $change) {
                    if (($change['field'] ?? '') !== 'messages') {
                        continue;
                    }

                    $value = $change['value'] ?? [];
                    foreach ($value['statuses'] ?? [] as $status) {
                        WhatsAppInbox::updateStatus(
                            isset($status['id']) ? (string) $status['id'] : null,
                            (string) ($status['status'] ?? 'sent')
                        );
                    }

                    $messages = $value['messages'] ?? [];

                    foreach ($messages as $message) {
                        $from = (string) ($message['from'] ?? '');
                        $waMessageId = isset($message['id']) ? (string) $message['id'] : null;
                        if ($waMessageId && \App\Models\CRM\WebhookEvent::alreadyProcessed('whatsapp', $waMessageId)) {
                            continue;
                        }
                        $type = (string) ($message['type'] ?? 'text');

                        if ($type !== 'text') {
                            if ($from !== '') {
                                WhatsAppInbox::recordInbound(
                                    $from,
                                    'Mensaje de WhatsApp ('.$type.')',
                                    $waMessageId,
                                    $type === 'template' ? 'template' : 'media'
                                );
                                \App\Models\CRM\WebhookEvent::remember('whatsapp', $waMessageId, $type);
                                app(\App\Support\WhatsApp\WhatsAppClient::class)->sendText(
                                    $from,
                                    'Por ahora solo puedo leer mensajes de texto. Por favor escribe tu respuesta.'
                                );
                            }

                            continue;
                        }

                        $text = (string) ($message['text']['body'] ?? '');

                        if ($from === '' || $text === '') {
                            continue;
                        }

                        WhatsAppInbox::recordInbound($from, $text, $waMessageId);
                        $conversation->handleIncoming($from, $text);
                        \App\Models\CRM\WebhookEvent::remember('whatsapp', $waMessageId, 'message');
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::error('WhatsApp webhook handling failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }

        return response('EVENT_RECEIVED', 200);
    }

    protected function signatureIsValid(Request $request): bool
    {
        $secret = (string) config('whatsapp.app_secret');
        if ($secret === '') {
            Log::warning('WhatsApp webhook rejected because WHATSAPP_APP_SECRET is empty');

            return false;
        }

        $header = (string) $request->header('X-Hub-Signature-256', '');
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $secret);

        return $header !== '' && hash_equals($expected, $header);
    }
}
