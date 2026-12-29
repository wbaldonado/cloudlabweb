<?php

namespace App\Models\CRM;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SequenceStep extends Model
{
    protected $table = 'sequence_steps';

    protected $fillable = ['sequence_id', 'step_order', 'delay_hours', 'template_id', 'condition'];

    public function sequence(): BelongsTo
    {
        return $this->belongsTo(CampaignSequence::class, 'sequence_id');
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(EmailTemplate::class, 'template_id');
    }
}
