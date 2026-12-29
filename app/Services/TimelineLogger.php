<?php

namespace App\Services;

use App\Models\CRM\Company;
use App\Models\CRM\Contact;
use App\Models\CRM\CrmTimelineEvent;
use App\Models\CRM\Deal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class TimelineLogger
{
    public function log(Model $subject, string $type, string $title, array $metadata = [], ?int $actorId = null): ?CrmTimelineEvent
    {
        if (! $this->ready()) {
            return null;
        }

        $event = CrmTimelineEvent::query()->create([
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'event_type' => $type,
            'title' => $title,
            'metadata' => $metadata === [] ? null : $metadata,
            'actor_id' => $actorId,
            'occurred_at' => now(),
        ]);

        $this->mirrorRelated($subject, $type, $title, $metadata, $actorId);

        return $event;
    }

    public function forContact(?Contact $contact, string $type, string $title, array $metadata = [], ?int $actorId = null): ?CrmTimelineEvent
    {
        if (! $contact) {
            return null;
        }

        return $this->log($contact, $type, $title, $metadata, $actorId);
    }

    protected function mirrorRelated(Model $subject, string $type, string $title, array $metadata, ?int $actorId): void
    {
        if ($subject instanceof Contact && $subject->company_id) {
            $company = $subject->company ?: Company::query()->find($subject->company_id);
            if ($company) {
                $this->write($company, $type, $title, $metadata + ['contact_id' => $subject->id], $actorId);
            }
        }

        if ($subject instanceof Deal) {
            if ($subject->contact_id) {
                $contact = $subject->contact ?: Contact::query()->find($subject->contact_id);
                if ($contact) {
                    $this->write($contact, $type, $title, $metadata + ['deal_id' => $subject->id], $actorId);
                }
            }
            if ($subject->company_id) {
                $company = $subject->company ?: Company::query()->find($subject->company_id);
                if ($company) {
                    $this->write($company, $type, $title, $metadata + ['deal_id' => $subject->id], $actorId);
                }
            }
        }
    }

    protected function write(Model $subject, string $type, string $title, array $metadata, ?int $actorId): void
    {
        CrmTimelineEvent::query()->create([
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'event_type' => $type,
            'title' => $title,
            'metadata' => $metadata === [] ? null : $metadata,
            'actor_id' => $actorId,
            'occurred_at' => now(),
        ]);
    }

    protected function ready(): bool
    {
        try {
            return Schema::hasTable('crm_timeline_events');
        } catch (\Throwable) {
            return false;
        }
    }
}
