<?php

namespace App\Observers;

use App\Models\CRM\Deal;
use App\Services\TimelineLogger;

class DealObserver
{
    public function updated(Deal $deal): void
    {
        if (! $deal->wasChanged('stage')) {
            return;
        }

        app(TimelineLogger::class)->log(
            $deal,
            'stage_changed',
            'Oportunidad actualizada a '.$deal->stageLabel(),
            [
                'from' => $deal->getOriginal('stage'),
                'to' => $deal->stage,
                'lost_reason' => $deal->lost_reason,
            ],
            auth()->id()
        );
    }
}
