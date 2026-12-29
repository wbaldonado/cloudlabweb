<?php

namespace App\Models\CRM;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Quote extends Model
{
    protected $table = 'crm_quotes';

    protected $fillable = [
        'opportunity_id',
        'quote_number',
        'currency',
        'exchange_rate_snapshot',
        'external_invoice_ref',
        'subtotal',
        'discount_total',
        'tax_total',
        'grand_total',
        'valid_until',
        'status',
    ];

    protected $casts = [
        'exchange_rate_snapshot' => 'decimal:4',
        'subtotal' => 'decimal:2',
        'discount_total' => 'decimal:2',
        'tax_total' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'valid_until' => 'date',
    ];

    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(Deal::class, 'opportunity_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuoteItem::class, 'quote_id');
    }

    public static function nextNumber(): string
    {
        $year = now()->year;
        $prefix = 'CL-'.$year.'-';
        $last = static::query()
            ->where('quote_number', 'like', $prefix.'%')
            ->orderByDesc('quote_number')
            ->value('quote_number');
        $seq = 1;
        if (is_string($last) && preg_match('/(\d+)$/', $last, $match)) {
            $seq = ((int) $match[1]) + 1;
        }

        return $prefix.str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
    }
}
