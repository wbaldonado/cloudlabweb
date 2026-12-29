<?php

namespace App\Services;

use App\Models\CRM\Company;
use App\Models\CRM\Contact;
use App\Models\CRM\Deal;
use Illuminate\Validation\ValidationException;

class DealStageService
{
    public const STAGES = ['prospecting', 'qualified', 'proposal', 'negotiation', 'won', 'lost'];

    public function defaultProbability(string $stage): int
    {
        return match ($stage) {
            'qualified' => 30,
            'proposal' => 50,
            'negotiation' => 70,
            'won' => 100,
            'lost' => 0,
            default => 10,
        };
    }

    public function move(Deal $deal, string $stage, ?string $lostReason = null, ?int $sortOrder = null, ?int $probability = null): Deal
    {
        if (! in_array($stage, self::STAGES, true)) {
            throw ValidationException::withMessages(['stage' => 'Etapa no válida.']);
        }

        if ($stage === 'lost' && trim((string) $lostReason) === '') {
            throw ValidationException::withMessages(['lost_reason' => 'Indica el motivo de pérdida.']);
        }

        $from = $deal->stage;
        $deal->stage = $stage;
        $deal->probability = $probability ?? $this->defaultProbability($stage);
        if ($sortOrder !== null) {
            $deal->sort_order = $sortOrder;
        }
        $deal->lost_reason = $stage === 'lost' ? $lostReason : null;
        if ($stage === 'won' && ! $deal->exchange_rate_snapshot) {
            $deal->exchange_rate_snapshot = \App\Support\ExchangeRate::snapshot($deal->currency);
        }
        $deal->save();

        if ($stage === 'won') {
            $this->markWon($deal);
        }

        return $deal->fresh(['company', 'contact', 'owner']);
    }

    protected function markWon(Deal $deal): void
    {
        if ($deal->company_id) {
            Company::query()->where('id', $deal->company_id)->update(['is_customer' => true]);
        }

        if ($deal->contact_id) {
            $contact = Contact::query()->find($deal->contact_id);
            $contact?->convertToCustomer();
        }
    }
}
