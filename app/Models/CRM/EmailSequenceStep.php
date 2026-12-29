<?php

namespace App\Models\CRM;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmailSequenceStep extends Model
{
    protected $table = 'email_sequence_steps';

    protected $fillable = [
        'sequence_id',
        'step_number',
        'subject',
        'body_html',
        'cta_label',
        'cta_url',
        'scheduled_at',
        'stop_if_replied',
        'stop_if_clicked',
        'reply_in_same_thread',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'stop_if_replied' => 'boolean',
        'stop_if_clicked' => 'boolean',
        'reply_in_same_thread' => 'boolean',
        'step_number' => 'integer',
    ];

    public function sequence(): BelongsTo
    {
        return $this->belongsTo(EmailSequence::class, 'sequence_id');
    }

    public function dispatches(): HasMany
    {
        return $this->hasMany(EmailSequenceDispatch::class, 'step_id');
    }
}
