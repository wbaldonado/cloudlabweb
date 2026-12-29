<?php

namespace App\Services;

use App\Jobs\SendSequenceEmailJob;
use App\Models\CRM\EmailMessage;
use App\Models\CRM\EmailSequence;
use App\Models\CRM\EmailSequenceDispatch;
use App\Models\CRM\EmailSequenceEnrollment;
use App\Models\CRM\EmailSequenceStep;
use App\Support\EmailDeliverability;
use Illuminate\Support\Facades\Schema;

class EmailSequenceProcessor
{
    public function processDue(): int
    {
        if (! Schema::hasTable('email_sequence_steps')) {
            return 0;
        }

        $queued = 0;
        $steps = EmailSequenceStep::query()
            ->with('sequence')
            ->where('scheduled_at', '<=', now('UTC'))
            ->whereHas('sequence', fn ($query) => $query->where('status', 'active'))
            ->orderBy('scheduled_at')
            ->orderBy('step_number')
            ->get();

        foreach ($steps as $step) {
            $queued += $this->processStep($step);
        }

        $this->completeFinishedSequences();

        return $queued;
    }

    public function processStep(EmailSequenceStep $step): int
    {
        $queued = 0;
        $enrollments = EmailSequenceEnrollment::query()
            ->with('contact')
            ->where('sequence_id', $step->sequence_id)
            ->where('status', 'active')
            ->whereDoesntHave('dispatches', fn ($query) => $query->where('step_id', $step->id))
            ->get();

        foreach ($enrollments as $index => $enrollment) {
            if (! $this->previousStepsSettled($enrollment, $step)) {
                continue;
            }

            $skip = $this->stopReason($enrollment, $step);
            if ($skip !== null) {
                $this->skip($enrollment, $step, $skip['status'], $skip['reason']);
                continue;
            }

            $dispatch = EmailSequenceDispatch::query()->firstOrCreate(
                [
                    'enrollment_id' => $enrollment->id,
                    'step_id' => $step->id,
                ],
                ['status' => 'pending']
            );

            if ($dispatch->status !== 'pending') {
                continue;
            }

            SendSequenceEmailJob::dispatch($dispatch->id)
                ->delay(now()->addSeconds(min($index * 2, 120)));
            $queued++;
        }

        return $queued;
    }

    public function stopReason(EmailSequenceEnrollment $enrollment, EmailSequenceStep $step): ?array
    {
        $contact = $enrollment->contact;
        if (! $contact || ! EmailDeliverability::canSend($contact->email, $contact)) {
            return ['status' => 'stopped_unsubscribed', 'reason' => 'suppressed'];
        }

        if ($step->stop_if_replied && $this->contactReplied($enrollment)) {
            return ['status' => 'stopped_replied', 'reason' => 'replied'];
        }

        if ($step->stop_if_clicked && $this->contactClicked($enrollment)) {
            return ['status' => 'stopped_clicked', 'reason' => 'clicked'];
        }

        return null;
    }

    public function skip(
        EmailSequenceEnrollment $enrollment,
        EmailSequenceStep $step,
        string $enrollmentStatus,
        string $reason
    ): void {
        EmailSequenceDispatch::query()->updateOrCreate(
            [
                'enrollment_id' => $enrollment->id,
                'step_id' => $step->id,
            ],
            [
                'status' => 'skipped',
                'skip_reason' => $reason,
            ]
        );

        $enrollment->update(['status' => $enrollmentStatus]);
    }

    public static function stopForContact(int $contactId, string $reason): void
    {
        if (! Schema::hasTable('email_sequence_enrollments')) {
            return;
        }

        $status = match ($reason) {
            'reply' => 'stopped_replied',
            'click' => 'stopped_clicked',
            default => 'stopped_unsubscribed',
        };

        EmailSequenceEnrollment::query()
            ->where('contact_id', $contactId)
            ->where('status', 'active')
            ->whereHas('sequence.steps', function ($steps) use ($reason) {
                if ($reason === 'reply') {
                    $steps->where('stop_if_replied', true);
                } elseif ($reason === 'click') {
                    $steps->where('stop_if_clicked', true);
                }
            })
            ->update(['status' => $status]);
    }

    protected function previousStepsSettled(EmailSequenceEnrollment $enrollment, EmailSequenceStep $step): bool
    {
        if ($step->step_number <= 1) {
            return true;
        }

        $previousIds = EmailSequenceStep::query()
            ->where('sequence_id', $step->sequence_id)
            ->where('step_number', '<', $step->step_number)
            ->pluck('id');

        $settled = EmailSequenceDispatch::query()
            ->where('enrollment_id', $enrollment->id)
            ->whereIn('step_id', $previousIds)
            ->whereIn('status', ['sent', 'skipped', 'failed'])
            ->count();

        return $settled === $previousIds->count();
    }

    protected function contactReplied(EmailSequenceEnrollment $enrollment): bool
    {
        return EmailMessage::query()
            ->where('contact_id', $enrollment->contact_id)
            ->where('direction', 'inbound')
            ->where('created_at', '>=', $enrollment->enrolled_at)
            ->exists();
    }

    protected function contactClicked(EmailSequenceEnrollment $enrollment): bool
    {
        $messageIds = EmailSequenceDispatch::query()
            ->where('enrollment_id', $enrollment->id)
            ->whereNotNull('email_message_id')
            ->pluck('email_message_id');

        if ($messageIds->isEmpty()) {
            return false;
        }

        return EmailMessage::query()
            ->whereIn('id', $messageIds)
            ->whereNotNull('clicked_at')
            ->exists();
    }

    protected function completeFinishedSequences(): void
    {
        EmailSequence::query()
            ->where('status', 'active')
            ->whereDoesntHave('enrollments', fn ($query) => $query->where('status', 'active'))
            ->whereHas('steps', fn ($query) => $query->where('step_number', 3)->where('scheduled_at', '<=', now('UTC')))
            ->update(['status' => 'completed']);
    }
}
