<?php

namespace App\Models\CRM;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CampaignSequence extends Model
{
    protected $table = 'campaign_sequences';

    protected $fillable = ['name', 'is_active', 'exit_on_reply', 'exit_on_click'];

    protected $casts = [
        'is_active' => 'boolean',
        'exit_on_reply' => 'boolean',
        'exit_on_click' => 'boolean',
    ];

    public function steps(): HasMany
    {
        return $this->hasMany(SequenceStep::class, 'sequence_id')->orderBy('step_order');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(SequenceEnrollment::class, 'sequence_id');
    }
}
