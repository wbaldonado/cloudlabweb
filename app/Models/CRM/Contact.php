<?php

namespace App\Models\CRM;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Contact extends Model
{
    use HasFactory;

    protected $table = 'crm_contacts';

    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'email_normalized',
        'email_status',
        'unsubscribed_at',
        'unsubscribe_reason',
        'phone',
        'job_title',
        'lifecycle_stage',
        'lead_source',
        'source_detail',
        'consent_at',
        'is_test',
        'lead_score',
        'score_updated_at',
        'capture_method',
        'owner_id',
        'assigned_to',
        'company_id',
        'notes',
        'captured_at',
        'converted_at',
    ];

    protected $casts = [
        'lifecycle_stage' => 'string',
        'lead_score' => 'integer',
        'is_test' => 'boolean',
        'captured_at' => 'datetime',
        'converted_at' => 'datetime',
        'unsubscribed_at' => 'datetime',
        'consent_at' => 'datetime',
        'score_updated_at' => 'datetime',
    ];

    public function scopeReal(Builder $query): Builder
    {
        if (\Illuminate\Support\Facades\Schema::hasColumn($this->getTable(), 'is_test')) {
            $query->where('is_test', false);
        }

        return $query;
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function company()
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function scopeFiltered(Builder $query, $search = null, $stage = null): Builder
    {
        $search = trim((string) $search);
        $stage = trim((string) $stage);

        if ($search !== '') {
            $term = '%'.$search.'%';
            $query->where(function ($q) use ($term) {
                $q->where('first_name', 'like', $term)
                    ->orWhere('last_name', 'like', $term)
                    ->orWhere('email', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('job_title', 'like', $term)
                    ->orWhereHas('company', fn ($c) => $c->where('name', 'like', $term));
            });
        }

        if ($stage !== '') {
            $query->where('lifecycle_stage', $stage);
        }

        return $query;
    }

    public function deals()
    {
        return $this->hasMany(Deal::class, 'contact_id');
    }

    public function activities()
    {
        return $this->hasMany(Activity::class, 'contact_id');
    }

    public function stageLabel(): string
    {
        return match ($this->lifecycle_stage) {
            'lead' => 'Nuevo',
            'mql' => 'Contactado',
            'sql' => 'Calificado',
            'customer' => 'Cliente',
            default => ucfirst($this->lifecycle_stage),
        };
    }

    public function stageBadgeClass(): string
    {
        return match ($this->lifecycle_stage) {
            'customer' => 'crm-badge--customer',
            'sql' => 'crm-badge--qualified',
            'mql' => 'crm-badge--contacted',
            default => 'crm-badge--new',
        };
    }

    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }

    public function isLead(): bool
    {
        return in_array($this->lifecycle_stage, ['lead', 'mql', 'sql']);
    }

    public function convertToCustomer(): void
    {
        if ($this->lifecycle_stage !== 'customer') {
            $this->lifecycle_stage = 'customer';
            $this->converted_at = now();
            $this->save();
        }
    }
}

