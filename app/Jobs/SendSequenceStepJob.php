<?php

namespace App\Jobs;

use App\Mail\CrmOutboundEmail;
use App\Models\CRM\EmailMessage;
use App\Models\CRM\SequenceEnrollment;
use App\Models\CRM\SequenceStep;
use App\Services\SequenceProcessor;
use App\Services\TimelineLogger;
use App\Support\CrmEmail;
use App\Support\CrmEmailTracker;
use App\Support\CrmHtml;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class SendSequenceStepJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $enrollmentId,
        public int $stepId,
    ) {}

    public function handle(SequenceProcessor $processor): void
    {
        $enrollment = SequenceEnrollment::query()->with(['sequence.steps', 'contact.company'])->find($this->enrollmentId);
        $step = SequenceStep::query()->with('template')->find($this->stepId);
        if (! $enrollment || ! $step || ! $enrollment->contact || ! $step->template) {
            return;
        }

        $contact = $enrollment->contact;
        $smtpHost = (string) config('mail.mailers.smtp.host');
        $smtpPass = (string) config('mail.mailers.smtp.password');
        if ($smtpHost === '' || $smtpHost === 'mailpit' || $smtpPass === '' || $smtpPass === 'null') {
            $enrollment->update(['next_run_at' => now()->addMinutes(15)]);

            return;
        }

        $subject = CrmHtml::fillContact((string) ($step->template->subject ?: $step->template->name), $contact, false);
        $body = CrmHtml::ensureContactDetails(
            CrmHtml::fillContact(CrmHtml::sanitizeEmail((string) $step->template->html_body), $contact, true),
            $contact
        );

        $messageId = CrmEmail::messageId();
        $payload = [
            'contact_id' => $contact->id,
            'user_id' => $contact->owner_id,
            'direction' => 'outbound',
            'subject' => $subject,
            'body' => $body,
            'from_email' => config('mail.from.address'),
            'to_email' => $contact->email,
            'message_id' => CrmEmail::formatMessageId($messageId),
        ];
        if (Schema::hasColumn('crm_email_messages', 'token')) {
            $payload['token'] = CrmEmailTracker::newToken();
        }
        $record = EmailMessage::create($payload);
        $outbound = $record->token ? CrmEmailTracker::wrap($body, $record) : $body;

        try {
            Mail::mailer('smtp')->to($contact->email)->send(new CrmOutboundEmail(
                $contact,
                $subject,
                $outbound,
                $messageId,
            ));
        } catch (\Throwable $e) {
            report($e);
            $record->delete();
            $enrollment->update(['next_run_at' => now()->addMinutes(15)]);

            return;
        }

        $record->sent_at = now();
        $record->save();

        app(TimelineLogger::class)->forContact(
            $contact,
            'email_sent',
            'Secuencia: '.$enrollment->sequence->name.' · paso '.$step->step_order,
            ['sequence_id' => $enrollment->sequence_id, 'step_id' => $step->id]
        );

        $enrollment->last_email_message_id = $record->id;
        $enrollment->save();
        $processor->advance($enrollment->fresh(), $enrollment->sequence->steps);
    }
}
