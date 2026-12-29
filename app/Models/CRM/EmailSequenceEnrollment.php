<?php

namespace App\Models\CRM;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmailSequenceEnrollment extends Model
{
    protected $table = 'email_sequence_enrollments';

    protected $fillable = [
        'sequence_id',
        'contact_id',
        'current_step',
        'status',
        'enrolled_at',
        'last_sent_at',
    ];

    protected $casts = [
        'enrolled_at' => 'datetime',
        'last_sent_at' => 'datetime',
        'current_step' => 'integer',
    ];

    public function sequence(): BelongsTo
    {
        return $this->belongsTo(EmailSequence::class, 'sequence_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contact_id');
    }

    public function dispatches(): HasMany
    {
        return $this->hasMany(EmailSequenceDispatch::class, 'enrollment_id');
    }
}
