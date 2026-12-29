<?php

namespace App\Http\Controllers\Admin\CRM;

use App\Http\Controllers\Controller;
use App\Models\CRM\Contact;
use App\Models\WhatsApp\Message as WhatsAppMessage;
use App\Support\CrmAccess;
use App\Support\WhatsApp\WhatsAppClient;
use App\Support\WhatsApp\WhatsAppInbox;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class WhatsAppChatController extends Controller
{
    public function thread(Request $request)
    {
        $phone = (string) $request->query('phone', '');
        $contactId = $request->integer('contact_id') ?: null;
        $contact = $contactId ? Contact::query()->find($contactId) : WhatsAppInbox::findContact($phone);
        if ($contact && CrmAccess::role() === 'sales' && (int) $contact->owner_id !== (int) auth()->id()) {
            return response()->json(['success' => false, 'message' => 'No puedes ver esta conversación.'], 403);
        }

        $tail = WhatsAppInbox::tail($phone ?: (string) $contact?->phone);
        $messages = WhatsAppMessage::query()
            ->where(function ($query) use ($contact, $phone, $tail) {
                if ($contact) {
                    $query->where('contact_id', $contact->id);
                }
                if ($phone !== '') {
                    $query->orWhere('phone', $phone);
                }
                if ($tail !== '') {
                    $query->orWhere('phone', 'like', '%'.$tail);
                }
            })
            ->orderBy('received_at')
            ->orderBy('id')
            ->get()
            ->map(fn (WhatsAppMessage $message) => [
                'id' => $message->id,
                'direction' => $message->direction,
                'body' => $message->body,
                'status' => $message->status ?? null,
                'received_at' => ($message->received_at ?: $message->sent_at)?->format('d/m/Y H:i'),
            ]);

        return response()->json([
            'success' => true,
            'contact' => $contact ? [
                'id' => $contact->id,
                'name' => $contact->full_name,
                'phone' => $contact->phone,
            ] : null,
            'phone' => $phone ?: $contact?->phone,
            'items' => $messages->values(),
        ]);
    }

    public function send(Request $request, WhatsAppClient $client)
    {
        $validated = $request->validate([
            'phone' => 'required|string|max:32',
            'body' => 'nullable|string|max:4000',
            'template' => 'nullable|string|max:128',
            'language' => 'nullable|string|max:16',
        ]);

        $body = trim((string) ($validated['body'] ?? ''));
        $template = trim((string) ($validated['template'] ?? ''));
        if ($body === '' && $template === '') {
            return response()->json(['success' => false, 'message' => 'Escribe un mensaje o elige una plantilla.'], 422);
        }

        $ok = $template !== ''
            ? $client->sendTemplate($validated['phone'], $template, $validated['language'] ?? 'es')
            : $client->sendText($validated['phone'], $body);

        if (! $ok) {
            return response()->json(['success' => false, 'message' => 'No se pudo enviar el WhatsApp. Revisa la configuración.'], 422);
        }

        return response()->json(['success' => true, 'message' => 'Mensaje enviado.']);
    }

    public function createLead(Request $request)
    {
        $validated = $request->validate([
            'phone' => 'required|string|max:32',
            'first_name' => 'nullable|string|max:255',
        ]);

        $existing = WhatsAppInbox::findContact($validated['phone']);
        if ($existing) {
            return response()->json(['success' => true, 'contact_id' => $existing->id, 'message' => 'El número ya está en el CRM.']);
        }

        $digits = WhatsAppInbox::digits($validated['phone']);
        $contact = Contact::query()->create([
            'first_name' => $validated['first_name'] ?: 'Lead',
            'last_name' => 'WhatsApp '.substr($digits, -4),
            'phone' => $digits,
            'lifecycle_stage' => 'lead',
            'lead_source' => 'whatsapp',
            'capture_method' => 'whatsapp',
            'lead_score' => 10,
            'owner_id' => auth()->id(),
            'captured_at' => now(),
            'consent_at' => now(),
        ]);
        WhatsAppInbox::attachContact($contact);

        return response()->json([
            'success' => true,
            'contact_id' => $contact->id,
            'message' => 'Lead creado desde WhatsApp.',
        ]);
    }
}
