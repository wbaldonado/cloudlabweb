<?php

namespace App\Http\Controllers\Admin\CRM;

use App\Http\Controllers\Controller;
use App\Mail\CrmOutboundEmail;
use App\Models\CRM\Activity;
use App\Models\CRM\Contact;
use App\Models\CRM\EmailMessage;
use App\Models\CRM\EmailTemplate;
use Illuminate\Support\Facades\Schema;
use App\Support\CrmEmail;
use App\Support\CrmEmailTracker;
use App\Support\CrmHtml;
use App\Support\EmailDeliverability;
use App\Services\TimelineLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ContactEmailController extends Controller
{
    public function context(Contact $contact)
    {
        $contact->loadMissing('company');

        return response()->json([
            'success' => true,
            'contact' => [
                'id' => $contact->id,
                'name' => $contact->full_name,
                'first_name' => $contact->first_name,
                'company' => $contact->company?->name,
                'email' => $contact->email,
            ],
        ]);
    }

    public function templates()
    {
        if (! Schema::hasTable('crm_email_templates')) {
            return response()->json(['success' => true, 'templates' => []]);
        }

        $columns = ['id', 'name'];
        $hasSubject = Schema::hasColumn('crm_email_templates', 'subject');
        if ($hasSubject) {
            $columns[] = 'subject';
        }

        $templates = EmailTemplate::query()
            ->orderBy('name')
            ->get($columns)
            ->map(fn (EmailTemplate $template) => [
                'id' => $template->id,
                'name' => $template->name,
                'subject' => $hasSubject ? $template->subject : null,
            ]);

        return response()->json(['success' => true, 'templates' => $templates]);
    }

    public function showTemplate(EmailTemplate $template)
    {
        return response()->json([
            'success' => true,
            'template' => [
                'id' => $template->id,
                'name' => $template->name,
                'subject' => $template->subject,
                'body' => CrmHtml::sanitizeEmail((string) $template->html_body),
            ],
        ]);
    }

    public function storeTemplate(Request $request)
    {
        if (! Schema::hasTable('crm_email_templates')) {
            return response()->json([
                'success' => false,
                'message' => 'La tabla de plantillas no existe todavía.',
            ], 422);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'subject' => 'nullable|string|max:255',
            'body' => 'required|string|max:500000',
        ]);

        $body = CrmHtml::sanitizeEmail($validated['body']);
        if (CrmHtml::isEmpty($body)) {
            return response()->json([
                'success' => false,
                'message' => 'La plantilla necesita un mensaje o una imagen.',
            ], 422);
        }

        $base = Str::slug($validated['name']) ?: ('plantilla-'.now()->format('Ymd-His'));
        $slug = $base;
        $i = 2;
        while (EmailTemplate::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        $payload = [
            'name' => trim($validated['name']),
            'slug' => $slug,
            'html_body' => $body,
            'created_by' => auth()->id(),
        ];
        if (Schema::hasColumn('crm_email_templates', 'subject')) {
            $payload['subject'] = $validated['subject'] ?? null;
        }

        $template = EmailTemplate::create($payload);

        return response()->json([
            'success' => true,
            'message' => 'Plantilla guardada.',
            'template' => [
                'id' => $template->id,
                'name' => $template->name,
                'subject' => $template->subject,
            ],
        ]);
    }

    public function previewTemplate(Request $request)
    {
        $validated = $request->validate([
            'body' => 'required|string|max:500000',
        ]);

        $body = CrmHtml::sanitizeEmail($validated['body']);
        if (CrmHtml::isEmpty($body)) {
            return response()->json([
                'success' => false,
                'message' => 'La plantilla HTML está vacía o no contiene contenido válido.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'body' => $body,
        ]);
    }

    public function destroyTemplate(EmailTemplate $template)
    {
        $template->delete();

        return response()->json([
            'success' => true,
            'message' => 'Plantilla eliminada.',
        ]);
    }

    public function store(Request $request, Contact $contact)
    {
        if (! $contact->email) {
            return response()->json([
                'success' => false,
                'message' => 'Este contacto no tiene email.',
            ], 422);
        }

        if (! EmailDeliverability::canSend($contact->email, $contact)) {
            return response()->json([
                'success' => false,
                'message' => 'Este correo está dado de baja, rebotó o está en la lista de supresión.',
            ], 422);
        }

        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'body' => 'required|string|max:500000',
        ]);

        $body = CrmHtml::sanitizeEmail($validated['body']);
        if (CrmHtml::isEmpty($body)) {
            return response()->json([
                'success' => false,
                'message' => 'Escribe el mensaje o inserta una imagen.',
                'errors' => ['body' => ['Escribe el mensaje o inserta una imagen.']],
            ], 422);
        }
        $contact->loadMissing('company');
        $validated['subject'] = CrmHtml::fillContact($validated['subject'], $contact, false);
        $validated['body'] = CrmHtml::ensureContactDetails(
            CrmHtml::fillContact($body, $contact, true),
            $contact
        );

        $smtpHost = (string) config('mail.mailers.smtp.host');
        $smtpUser = (string) config('mail.mailers.smtp.username');
        $smtpPass = (string) config('mail.mailers.smtp.password');
        $from = (string) config('mail.from.address');

        if ($smtpHost === '' || $smtpHost === 'mailpit' || $smtpUser === '' || $smtpPass === '' || $smtpPass === 'null') {
            return response()->json([
                'success' => false,
                'message' => 'SMTP no está configurado. En .env define MAIL_HOST=smtp.hostinger.com, MAIL_PORT=587, MAIL_ENCRYPTION=tls, MAIL_USERNAME, MAIL_PASSWORD (entre comillas) y MAIL_FROM_ADDRESS=info@cloudlablatam.com. Luego: php artisan config:clear',
            ], 422);
        }

        if (! filter_var($from, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                'success' => false,
                'message' => 'MAIL_FROM_ADDRESS no es válido en .env.',
            ], 422);
        }

        $messageId = CrmEmail::messageId();
        $record = null;
        $outboundBody = $validated['body'];

        try {
            $payload = [
                'contact_id' => $contact->id,
                'user_id' => auth()->id(),
                'direction' => 'outbound',
                'subject' => $validated['subject'],
                'body' => $validated['body'],
                'from_email' => config('mail.from.address'),
                'to_email' => $contact->email,
                'message_id' => CrmEmail::formatMessageId($messageId),
            ];
            if (Schema::hasColumn('crm_email_messages', 'token')) {
                $payload['token'] = CrmEmailTracker::newToken();
            }
            $record = EmailMessage::create($payload);
            if ($record->token) {
                $outboundBody = CrmEmailTracker::wrap($validated['body'], $record);
            }
        } catch (\Throwable $e) {
            report($e);
            $record = null;
        }

        try {
            Mail::mailer('smtp')->to($contact->email)->send(new CrmOutboundEmail(
                $contact,
                $validated['subject'],
                $outboundBody,
                $messageId,
            ));
        } catch (\Throwable $e) {
            report($e);
            $record?->delete();

            Log::error('CRM outbound email failed', [
                'contact_id' => $contact->id,
                'to' => $contact->email,
                'mailer' => config('mail.default'),
                'host' => config('mail.mailers.smtp.host'),
                'port' => config('mail.mailers.smtp.port'),
                'encryption' => config('mail.mailers.smtp.encryption'),
                'username' => config('mail.mailers.smtp.username'),
                'from' => config('mail.from.address'),
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $this->friendlySmtpError($e),
            ], 500);
        }

        if (! $record) {
            return response()->json([
                'success' => true,
                'message' => 'Correo enviado a ' . $contact->email . ' (no se pudo guardar el historial en CRM).',
                'email' => [
                    'id' => null,
                    'subject' => $validated['subject'],
                    'sent_at' => now()->format('Y-m-d H:i'),
                ],
            ]);
        }

        $record->sent_at = now();
        $record->save();

        app(TimelineLogger::class)->forContact(
            $contact,
            'email_sent',
            'Correo enviado: '.$validated['subject'],
            ['email_message_id' => $record->id, 'subject' => $validated['subject']],
            auth()->id()
        );

        try {
            Activity::create([
                'title' => 'Email enviado: ' . Str::limit($validated['subject'], 100, ''),
                'type' => 'email',
                'status' => 'completed',
                'contact_id' => $contact->id,
                'company_id' => $contact->company_id,
                'owner_id' => auth()->id(),
                'notes' => Str::limit(CrmHtml::plain($validated['body']), 1000, ''),
                'due_date' => now()->toDateString(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json([
            'success' => true,
            'message' => 'Correo enviado a ' . $contact->email,
            'email' => [
                'id' => $record->id,
                'subject' => $record->subject,
                'sent_at' => $record->sent_at?->format('Y-m-d H:i'),
            ],
        ]);
    }

    protected function friendlySmtpError(\Throwable $e): string
    {
        $raw = $e->getMessage();
        $lower = strtolower($raw);

        if (str_contains($lower, 'failed to authenticate')
            || str_contains($lower, 'authentication failed')
            || str_contains($lower, '535')
            || str_contains($lower, 'invalid login')) {
            return 'SMTP rechazó el login. En .env pon MAIL_PASSWORD entre comillas dobles (por el carácter [), guarda, y ejecuta php artisan config:clear.';
        }

        if (str_contains($lower, 'connection could not be established')
            || str_contains($lower, 'timed out')
            || str_contains($lower, 'connection refused')) {
            return 'No hay conexión SMTP. Prueba MAIL_PORT=587 y MAIL_ENCRYPTION=tls (o 465/ssl), luego php artisan config:clear.';
        }

        if (str_contains($lower, 'stream_socket') || str_contains($lower, 'ssl') || str_contains($lower, 'certificate')) {
            return 'Error SSL/TLS con el servidor de correo. Usa MAIL_PORT=587 y MAIL_ENCRYPTION=tls, luego php artisan config:clear.';
        }

        // Always return a short technical hint so production can be fixed without APP_DEBUG.
        $short = Str::limit(preg_replace('/\s+/', ' ', $raw) ?: 'error desconocido', 180, '…');

        return 'No se pudo enviar el correo: ' . $short;
    }
}
