<?php

namespace App\Models\WhatsApp;

use App\Models\CRM\Contact;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Message extends Model
{
    protected $table = 'whatsapp_messages';

    protected $fillable = [
        'contact_id',
        'phone',
        'phone_e164',
        'direction',
        'message_type',
        'body',
        'wa_message_id',
        'provider_message_id',
        'status',
        'received_at',
        'sent_at',
        'read_at',
    ];

    protected $casts = [
        'received_at' => 'datetime',
        'sent_at' => 'datetime',
        'read_at' => 'datetime',
    ];

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contact_id');
    }
}
