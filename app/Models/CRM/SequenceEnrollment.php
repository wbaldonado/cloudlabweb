<?php

namespace App\Models\CRM;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SequenceEnrollment extends Model
{
    protected $table = 'sequence_enrollments';

    protected $fillable = [
        'sequence_id',
        'contact_id',
        'current_step_order',
        'next_run_at',
        'status',
        'last_email_message_id',
    ];

    protected $casts = [
        'next_run_at' => 'datetime',
    ];

    public function sequence(): BelongsTo
    {
        return $this->belongsTo(CampaignSequence::class, 'sequence_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contact_id');
    }

    public function lastEmail(): BelongsTo
    {
        return $this->belongsTo(EmailMessage::class, 'last_email_message_id');
    }
}
