<?php

namespace App\Services;

use App\Jobs\SendSequenceStepJob;
use App\Models\CRM\SequenceEnrollment;
use App\Support\EmailDeliverability;
use Illuminate\Support\Facades\Schema;

class SequenceProcessor
{
    public function processDue(): int
    {
        if (! Schema::hasTable('sequence_enrollments')) {
            return 0;
        }

        $processed = 0;
        $enrollments = SequenceEnrollment::query()
            ->with(['sequence.steps.template', 'contact', 'lastEmail'])
            ->where('status', 'active')
            ->whereNotNull('next_run_at')
            ->where('next_run_at', '<=', now())
            ->limit(50)
            ->get();

        foreach ($enrollments as $enrollment) {
            $this->processOne($enrollment);
            $processed++;
        }

        return $processed;
    }

    public function processOne(SequenceEnrollment $enrollment): void
    {
        $sequence = $enrollment->sequence;
        $contact = $enrollment->contact;
        if (! $sequence || ! $sequence->is_active || ! $contact) {
            $enrollment->update(['status' => 'paused']);

            return;
        }

        if (! EmailDeliverability::canSend($contact->email, $contact)) {
            $enrollment->update(['status' => 'exited']);

            return;
        }

        $step = $sequence->steps->firstWhere('step_order', $enrollment->current_step_order);
        if (! $step) {
            $enrollment->update(['status' => 'completed', 'next_run_at' => null]);

            return;
        }

        if (! $this->conditionMet($enrollment, $step->condition)) {
            $this->advance($enrollment, $sequence->steps);

            return;
        }

        SendSequenceStepJob::dispatchSync($enrollment->id, $step->id);
    }

    public function conditionMet(SequenceEnrollment $enrollment, string $condition): bool
    {
        if ($condition === 'always' || ! $enrollment->lastEmail) {
            return true;
        }

        $email = $enrollment->lastEmail;
        if ($condition === 'if_not_opened') {
            return $email->opened_at === null;
        }
        if ($condition === 'if_opened_no_click') {
            return $email->opened_at !== null && $email->clicked_at === null;
        }

        return true;
    }

    public function advance(SequenceEnrollment $enrollment, $steps): void
    {
        $next = $steps->firstWhere('step_order', $enrollment->current_step_order + 1);
        if (! $next) {
            $enrollment->update(['status' => 'completed', 'next_run_at' => null]);

            return;
        }

        $enrollment->update([
            'current_step_order' => $next->step_order,
            'next_run_at' => now()->addHours((int) $next->delay_hours),
        ]);
    }

    public static function exitForContact(int $contactId, string $reason): void
    {
        if (! Schema::hasTable('sequence_enrollments')) {
            return;
        }

        $query = SequenceEnrollment::query()
            ->where('contact_id', $contactId)
            ->where('status', 'active')
            ->whereHas('sequence', function ($sequence) use ($reason) {
                if ($reason === 'reply') {
                    $sequence->where('exit_on_reply', true);
                }
                if ($reason === 'click') {
                    $sequence->where('exit_on_click', true);
                }
            });

        $query->update(['status' => 'exited', 'next_run_at' => null]);
    }
}
