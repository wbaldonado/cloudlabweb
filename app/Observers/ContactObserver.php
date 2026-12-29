<?php

namespace App\Observers;

use App\Models\CRM\Contact;
use App\Services\TimelineLogger;
use App\Support\EmailDeliverability;

class ContactObserver
{
    public function saving(Contact $contact): void
    {
        $contact->email_normalized = EmailDeliverability::normalize($contact->email);
        if (! $contact->email_status) {
            $contact->email_status = 'valid';
        }

        if ($contact->company_id && $contact->email) {
            $company = \App\Models\CRM\Company::query()->find($contact->company_id);
            if ($company && ! $company->domain_normalized) {
                $company->domain_normalized = \App\Support\CompanyDomain::normalize($contact->email);
                $company->save();
            }
        }
    }

    public function created(Contact $contact): void
    {
        if ($contact->notes) {
            app(TimelineLogger::class)->forContact(
                $contact,
                'note_added',
                'Nota agregada',
                ['notes' => $contact->notes],
                $contact->owner_id
            );
        }
    }

    public function updated(Contact $contact): void
    {
        if ($contact->wasChanged('lifecycle_stage')) {
            app(TimelineLogger::class)->forContact(
                $contact,
                'status_changed',
                'Estado actualizado a '.$contact->stageLabel(),
                [
                    'from' => $contact->getOriginal('lifecycle_stage'),
                    'to' => $contact->lifecycle_stage,
                ],
                auth()->id()
            );
        }

        if ($contact->wasChanged('notes') && $contact->notes) {
            app(TimelineLogger::class)->forContact(
                $contact,
                'note_added',
                'Nota actualizada',
                ['notes' => $contact->notes],
                auth()->id()
            );
        }
    }
}
