<?php

namespace App\Jobs;

use App\Mail\CrmOutboundEmail;
use App\Models\CRM\EmailMessage;
use App\Models\CRM\EmailSequenceDispatch;
use App\Models\CRM\EmailSequenceStep;
use App\Services\EmailSequenceProcessor;
use App\Services\TimelineLogger;
use App\Support\CampaignMailer;
use App\Support\CrmEmail;
use App\Support\CrmEmailTracker;
use App\Support\CrmHtml;
use App\Support\EmailDeliverability;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

class SendSequenceEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(public int $dispatchId) {}

    public function handle(EmailSequenceProcessor $processor): void
    {
        $dispatch = EmailSequenceDispatch::query()
            ->with(['enrollment.contact.company', 'enrollment.sequence', 'step'])
            ->find($this->dispatchId);

        if (! $dispatch || $dispatch->status !== 'pending') {
            return;
        }

        $enrollment = $dispatch->enrollment;
        $step = $dispatch->step;
        $contact = $enrollment?->contact;

        if (! $enrollment || ! $step || ! $contact || $enrollment->status !== 'active') {
            $dispatch->update(['status' => 'skipped', 'skip_reason' => 'inactive']);

            return;
        }

        $skip = $processor->stopReason($enrollment, $step);
        if ($skip !== null) {
            $processor->skip($enrollment, $step, $skip['status'], $skip['reason']);

            return;
        }

        if (! EmailDeliverability::canSend($contact->email, $contact)) {
            $processor->skip($enrollment, $step, 'stopped_unsubscribed', 'suppressed');

            return;
        }

        $smtpHost = (string) config('mail.mailers.smtp.host');
        $smtpPass = (string) config('mail.mailers.smtp.password');
        $mailer = (string) config('mail.default');
        if ($mailer !== 'array' && ($smtpHost === '' || $smtpHost === 'mailpit' || $smtpPass === '' || $smtpPass === 'null')) {
            Log::warning('Email sequence send deferred because SMTP is not configured', [
                'dispatch_id' => $dispatch->id,
            ]);

            return;
        }

        $subject = CrmHtml::fillContact((string) $step->subject, $contact, false);
        $body = CrmHtml::ensureContactDetails(
            CrmHtml::fillContact(CrmHtml::sanitizeEmail((string) $step->body_html), $contact, true),
            $contact
        );
        $body = CampaignMailer::absolutizeMediaUrls($body);
        $body = $this->appendCtaButton($body, $step);

        $unsubscribeUrl = URL::signedRoute('campaigns.unsubscribe', ['contact' => $contact->id]);
        $body .= '<p style="font-size:12px;color:#64748b;margin-top:24px"><a href="'.e($unsubscribeUrl).'">Darse de baja</a></p>';

        $messageId = CrmEmail::messageId();
        $formattedId = CrmEmail::formatMessageId($messageId);
        $payload = [
            'contact_id' => $contact->id,
            'user_id' => $contact->owner_id,
            'direction' => 'outbound',
            'subject' => $subject,
            'body' => $body,
            'from_email' => config('mail.from.address'),
            'to_email' => $contact->email,
            'message_id' => $formattedId,
        ];
        if (Schema::hasColumn('crm_email_messages', 'token')) {
            $payload['token'] = CrmEmailTracker::newToken();
        }

        $inReplyTo = $this->threadParentId($enrollment->id, $step);
        if ($inReplyTo) {
            $payload['in_reply_to'] = $inReplyTo;
        }

        $record = EmailMessage::create($payload);
        $outbound = $record->token ? CrmEmailTracker::wrap($body, $record) : $body;

        $headers = [
            'List-Unsubscribe' => '<'.$unsubscribeUrl.'>',
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ];
        if ($inReplyTo) {
            $headers['In-Reply-To'] = $inReplyTo;
            $headers['References'] = $inReplyTo;
        }

        try {
            Mail::mailer($mailer === 'array' ? 'array' : 'smtp')->to($contact->email)->send(new CrmOutboundEmail(
                $contact,
                $subject,
                $outbound,
                $messageId,
                $headers,
            ));
        } catch (\Throwable $e) {
            report($e);
            $record->delete();
            throw $e;
        }

        $record->sent_at = now();
        $record->save();

        $dispatch->update([
            'status' => 'sent',
            'sent_at' => now(),
            'provider_message_id' => $formattedId,
            'email_message_id' => $record->id,
        ]);

        $enrollment->last_sent_at = now();
        $enrollment->current_step = $step->step_number;
        if ($step->step_number === 3) {
            $enrollment->status = 'completed';
        }
        $enrollment->save();

        app(TimelineLogger::class)->forContact(
            $contact,
            'email_sent',
            'Secuencia '.$enrollment->sequence->name.' · fase '.$step->step_number,
            [
                'email_sequence_id' => $enrollment->sequence_id,
                'step_id' => $step->id,
                'dispatch_id' => $dispatch->id,
            ]
        );
    }

    public function failed(\Throwable $e): void
    {
        EmailSequenceDispatch::query()
            ->where('id', $this->dispatchId)
            ->where('status', 'pending')
            ->update([
                'status' => 'failed',
                'skip_reason' => 'send_failed',
            ]);

        Log::error('Email sequence send failed', [
            'dispatch_id' => $this->dispatchId,
            'error' => $e->getMessage(),
        ]);
    }

    protected function appendCtaButton(string $body, EmailSequenceStep $step): string
    {
        $ctaUrl = trim((string) ($step->cta_url ?: CampaignMailer::defaultCtaUrl()));
        $ctaLabel = trim((string) ($step->cta_label ?: 'Consulta gratuita'));
        if ($ctaUrl === '') {
            return $body;
        }

        $body = str_replace(
            ['{{cta_url}}', '{{ cta_url }}', '{{cta_label}}', '{{ cta_label }}'],
            [e($ctaUrl), e($ctaUrl), e($ctaLabel), e($ctaLabel)],
            $body
        );

        if (str_contains($body, $ctaUrl)) {
            return $body;
        }

        return $body.'<p style="margin:24px 0;text-align:center">'
            .'<a href="'.e($ctaUrl).'" style="display:inline-block;background:#05070a;color:#fff;padding:12px 22px;border-radius:8px;text-decoration:none;font-weight:600">'
            .e($ctaLabel).'</a></p>';
    }

    protected function threadParentId(int $enrollmentId, EmailSequenceStep $step): ?string
    {
        if (! $step->reply_in_same_thread || $step->step_number < 2) {
            return null;
        }

        $firstStep = EmailSequenceStep::query()
            ->where('sequence_id', $step->sequence_id)
            ->where('step_number', 1)
            ->first();
        if (! $firstStep) {
            return null;
        }

        $parent = EmailSequenceDispatch::query()
            ->where('enrollment_id', $enrollmentId)
            ->where('step_id', $firstStep->id)
            ->where('status', 'sent')
            ->value('provider_message_id');

        return $parent ? (string) $parent : null;
    }
}
