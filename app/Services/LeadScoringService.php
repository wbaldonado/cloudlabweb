<?php

namespace App\Services;

use App\Models\CRM\Activity;
use App\Models\CRM\Contact;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class LeadScoringService
{
    public function apply(Contact $contact, string $event, array $metadata = []): void
    {
        if (! Schema::hasColumn('crm_contacts', 'lead_score')) {
            return;
        }

        $points = match ($event) {
            'email_opened' => 5,
            'click_service' => 15,
            'click_intent' => 25,
            'reply' => 30,
            'disqualify' => -100,
            default => 0,
        };

        if ($points === 0) {
            return;
        }

        $contact->lead_score = (int) $contact->lead_score + $points;
        if (Schema::hasColumn('crm_contacts', 'score_updated_at')) {
            $contact->score_updated_at = now();
        }
        $contact->save();

        app(TimelineLogger::class)->forContact(
            $contact,
            'status_changed',
            'Puntaje actualizado a '.$contact->lead_score,
            ['event' => $event, 'points' => $points] + $metadata
        );

        if ($event === 'disqualify') {
            return;
        }

        if ((int) $contact->lead_score >= 40 && $contact->lifecycle_stage === 'lead') {
            $contact->lifecycle_stage = 'sql';
            $contact->save();
            app(TimelineLogger::class)->forContact(
                $contact,
                'status_changed',
                'Promovido a Calificado por puntaje',
                ['lead_score' => $contact->lead_score, 'reason' => $event]
            );
        }

        if ($event === 'click_intent') {
            $this->createFollowUp($contact, $metadata);
        }
    }

    public function classifyClick(?string $url): ?string
    {
        $url = strtolower((string) $url);
        if ($url === '') {
            return null;
        }

        $intent = ['contacto', 'contact', 'agenda', 'calendly', 'calendar', 'cotiz', 'quote', 'whatsapp'];
        foreach ($intent as $needle) {
            if (str_contains($url, $needle)) {
                return 'click_intent';
            }
        }

        $service = ['servicio', 'service', 'caso', 'case', 'proyecto', 'project', 'portfolio', 'insight'];
        foreach ($service as $needle) {
            if (str_contains($url, $needle)) {
                return 'click_service';
            }
        }

        return 'click_service';
    }

    protected function createFollowUp(Contact $contact, array $metadata): void
    {
        if (! Schema::hasTable('crm_activities')) {
            return;
        }

        $exists = Activity::query()
            ->where('contact_id', $contact->id)
            ->where('type', 'call')
            ->where('status', '!=', 'completed')
            ->where('title', 'like', 'Seguimiento por clic%')
            ->whereDate('created_at', now()->toDateString())
            ->exists();
        if ($exists) {
            return;
        }

        $ownerId = $contact->owner_id ?: User::query()->where('is_admin', 1)->value('id');

        Activity::create([
            'title' => 'Seguimiento por clic de interés',
            'type' => 'call',
            'status' => 'not_started',
            'due_date' => now()->addWeekday()->toDateString(),
            'contact_id' => $contact->id,
            'company_id' => $contact->company_id,
            'owner_id' => $ownerId,
            'notes' => 'Clic de alta intención: '.($metadata['url'] ?? 'enlace de contacto o agenda'),
        ]);
    }
}
