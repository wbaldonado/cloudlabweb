<?php

namespace App\Http\Controllers\Admin\CRM;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\CRM\Activity;
use App\Models\CRM\CampaignRecipient;
use App\Models\CRM\CampaignSequence;
use App\Models\CRM\Company;
use App\Models\CRM\Contact;
use App\Models\CRM\ContentClick;
use App\Models\CRM\Deal;
use App\Models\CRM\EmailMessage;
use App\Models\CRM\EmailSequence;
use App\Models\CRM\EmailTemplate;
use App\Models\KnowledgeBase;
use App\Models\Project;
use App\Models\WhatsApp\Message as WhatsAppMessage;
use App\Models\User;
use App\Support\CrmAccess;
use App\Support\EmailSequenceStats;
use App\Support\WhatsApp\WhatsAppInbox;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        if (! $this->crmTablesReady()) {
            return view('admin.crm.setup', [
                'missingTables' => $this->missingCrmTables(),
            ]);
        }

        $search = $request->string('q')->trim();
        $stageFilter = $request->string('stage')->trim();
        $mailFilter = $request->string('mail')->trim()->toString();

        $contactsQuery = Contact::with(['company', 'owner'])
            ->filtered($search, $stageFilter)
            ->latest();
        CrmAccess::scopeOwned($contactsQuery);

        $realContactIds = Contact::query()->real()->pluck('id');
        if (CrmAccess::role() === 'sales') {
            $realContactIds = Contact::query()->real()->where('owner_id', auth()->id())->pluck('id');
        }
        $stats = [
            'contacts' => CrmAccess::role() === 'sales'
                ? Contact::query()->real()->where('owner_id', auth()->id())->count()
                : Contact::query()->real()->count(),
            'companies' => Company::count(),
            'pending_activities' => $this->pendingActivitiesCount(),
            'total_payments' => (float) Deal::where('stage', 'won')
                ->where(function ($query) use ($realContactIds) {
                    $query->whereNull('contact_id')->orWhereIn('contact_id', $realContactIds);
                })
                ->sum('amount'),
            'pipeline_total' => (float) Deal::whereNotIn('stage', ['won', 'lost'])
                ->where(function ($query) use ($realContactIds) {
                    $query->whereNull('contact_id')->orWhereIn('contact_id', $realContactIds);
                })
                ->sum('amount'),
            'pipeline_weighted' => (float) Deal::whereNotIn('stage', ['won', 'lost'])
                ->where(function ($query) use ($realContactIds) {
                    $query->whereNull('contact_id')->orWhereIn('contact_id', $realContactIds);
                })
                ->selectRaw('COALESCE(SUM(amount * probability / 100), 0) as weighted')
                ->value('weighted'),
            'email_replies' => $this->hasTable('crm_email_messages')
                ? EmailMessage::where('direction', 'inbound')->whereNull('read_at')->count()
                : 0,
            'emails_sent' => $this->outboundEmailCount(),
            'emails_opened' => $this->outboundEmailCount('opened'),
            'emails_clicked' => $this->outboundEmailCount('clicked'),
            'whatsapp_inbound' => $this->whatsappInboundCount(),
            'whatsapp_contacts' => $this->whatsappContactCount(),
        ];

        $recentReplies = $this->hasTable('crm_email_messages')
            ? EmailMessage::with('contact')->where('direction', 'inbound')->latest()->take(5)->get()
            : collect();

        $contacts = $contactsQuery->paginate(10)->withQueryString();
        $campaignStats = $this->campaignStatsFor($contacts->pluck('id')->all());
        $emailStats = $this->emailStatsFor($contacts->pluck('id')->all());
        $whatsappStats = $this->whatsappStatsFor($contacts);
        $whatsappThreads = $this->whatsappThreads();
        $outboundEmails = $this->outboundEmails($mailFilter);
        $emailSequences = $this->hasTable('email_sequences')
            ? EmailSequence::query()->with(['steps', 'enrollments'])->withCount('enrollments')->latest()->get()
            : collect();
        $emailSequenceStats = [];
        foreach ($emailSequences as $emailSequence) {
            $emailSequenceStats[$emailSequence->id] = EmailSequenceStats::forSequence($emailSequence);
        }

        return view('admin.crm.dashboard', [
            'stats' => $stats,
            'recentReplies' => $recentReplies,
            'contacts' => $contacts,
            'campaignStats' => $campaignStats,
            'emailStats' => $emailStats,
            'whatsappStats' => $whatsappStats,
            'whatsappThreads' => $whatsappThreads,
            'outboundEmails' => $outboundEmails,
            'mailFilter' => $mailFilter,
            'companies' => Company::orderBy('name')->paginate(15, ['*'], 'companies_page')->withQueryString(),
            'deals' => tap(Deal::with(['company', 'contact', 'owner'])->orderBy('sort_order')->orderByDesc('updated_at'), function ($query) {
                CrmAccess::scopeOwned($query);
            })->get(),
            'activities' => $this->activitiesTableExists()
                ? Activity::with(['company', 'contact'])->orderBy('due_date')->get()
                : collect(),
            'companiesList' => Company::orderBy('name')->get(),
            'contactsList' => tap(Contact::orderBy('first_name'), function ($query) {
                CrmAccess::scopeOwned($query);
            })->get(),
            'users' => User::orderBy('name')->get(),
            'search' => $search,
            'stageFilter' => $stageFilter,
            'sequences' => $this->hasTable('campaign_sequences')
                ? CampaignSequence::query()->with('steps.template')->withCount('enrollments')->latest()->get()
                : collect(),
            'emailSequences' => $emailSequences,
            'emailSequenceStats' => $emailSequenceStats,
            'emailSequenceTotals' => EmailSequenceStats::totalsFor($emailSequences),
            'emailTemplates' => $this->hasTable('crm_email_templates')
                ? EmailTemplate::query()->orderBy('name')->get(['id', 'name'])
                : collect(),
            'topContent' => $this->topContent(),
            'whatsappTemplates' => config('whatsapp.templates', []),
            'crmCanWrite' => CrmAccess::canWrite(),
            'crmRole' => CrmAccess::role(),
        ]);
    }

    protected function topContent()
    {
        if (! $this->hasTable('content_clicks')) {
            return collect();
        }

        try {
            $rows = ContentClick::query()
                ->whereHas('contact', function ($contact) {
                    $contact->whereIn('lifecycle_stage', ['sql', 'customer']);
                    if (CrmAccess::role() === 'sales') {
                        $contact->where('owner_id', auth()->id());
                    }
                })
                ->selectRaw('content_type, content_id, COUNT(*) as clicks')
                ->groupBy('content_type', 'content_id')
                ->orderByDesc('clicks')
                ->limit(5)
                ->get();

            return $rows->map(function ($row) {
                $title = match ($row->content_type) {
                    'Blog' => Blog::query()->find($row->content_id)?->title,
                    'Project' => Project::query()->find($row->content_id)?->title,
                    'KnowledgeBase' => KnowledgeBase::query()->find($row->content_id)?->question_es,
                    default => null,
                };

                return [
                    'type' => $row->content_type,
                    'title' => $title ?: ($row->content_type.' #'.$row->content_id),
                    'clicks' => (int) $row->clicks,
                ];
            });
        } catch (\Throwable) {
            return collect();
        }
    }

    /**
     * Campaign counters for the contacts shown on the current page, keyed by contact id.
     *
     * @param  array<int, int>  $contactIds
     */
    protected function campaignStatsFor(array $contactIds): array
    {
        if ($contactIds === [] || ! $this->hasTable('crm_campaign_recipients')) {
            return [];
        }

        try {
            return CampaignRecipient::query()
                ->whereIn('contact_id', $contactIds)
                ->selectRaw('contact_id')
                ->selectRaw('COUNT(*) as total')
                ->selectRaw("SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent")
                ->selectRaw('SUM(CASE WHEN opened_at IS NOT NULL THEN 1 ELSE 0 END) as opened')
                ->selectRaw('SUM(CASE WHEN clicked_at IS NOT NULL THEN 1 ELSE 0 END) as clicked')
                ->selectRaw("SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed")
                ->groupBy('contact_id')
                ->get()
                ->mapWithKeys(fn ($row) => [(int) $row->contact_id => [
                    'total' => (int) $row->total,
                    'sent' => (int) $row->sent,
                    'opened' => (int) $row->opened,
                    'clicked' => (int) $row->clicked,
                    'failed' => (int) $row->failed,
                ]])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    protected function outboundEmailCount(?string $kind = null): int
    {
        if (! $this->hasTable('crm_email_messages')) {
            return 0;
        }

        try {
            $query = EmailMessage::query()->where('direction', 'outbound')->whereNotNull('sent_at');
            if (Schema::hasColumn('crm_contacts', 'is_test')) {
                $query->whereHas('contact', fn ($contact) => $contact->where('is_test', false));
            }
            if ($kind === 'opened' && Schema::hasColumn('crm_email_messages', 'opened_at')) {
                $query->whereNotNull('opened_at');
            }
            if ($kind === 'clicked' && Schema::hasColumn('crm_email_messages', 'clicked_at')) {
                $query->whereNotNull('clicked_at');
            }

            return $query->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * @param  array<int, int>  $contactIds
     * @return array<int, array{sent:int,opened:int,clicked:int}>
     */
    protected function emailStatsFor(array $contactIds): array
    {
        if ($contactIds === [] || ! $this->hasTable('crm_email_messages') || ! Schema::hasColumn('crm_email_messages', 'opened_at')) {
            return [];
        }

        try {
            return EmailMessage::query()
                ->where('direction', 'outbound')
                ->whereIn('contact_id', $contactIds)
                ->whereNotNull('sent_at')
                ->selectRaw('contact_id')
                ->selectRaw('COUNT(*) as sent')
                ->selectRaw('SUM(CASE WHEN opened_at IS NOT NULL THEN 1 ELSE 0 END) as opened')
                ->selectRaw('SUM(CASE WHEN clicked_at IS NOT NULL THEN 1 ELSE 0 END) as clicked')
                ->groupBy('contact_id')
                ->get()
                ->mapWithKeys(fn ($row) => [(int) $row->contact_id => [
                    'sent' => (int) $row->sent,
                    'opened' => (int) $row->opened,
                    'clicked' => (int) $row->clicked,
                ]])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    protected function outboundEmails(string $mailFilter)
    {
        if (! $this->hasTable('crm_email_messages')) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20);
        }

        try {
            $query = EmailMessage::query()
                ->with(['contact.company'])
                ->where('direction', 'outbound')
                ->whereNotNull('sent_at')
                ->latest('sent_at');

            if ($mailFilter === 'opened' && Schema::hasColumn('crm_email_messages', 'opened_at')) {
                $query->whereNotNull('opened_at');
            } elseif ($mailFilter === 'clicked' && Schema::hasColumn('crm_email_messages', 'clicked_at')) {
                $query->whereNotNull('clicked_at');
            } elseif ($mailFilter === 'pending' && Schema::hasColumn('crm_email_messages', 'opened_at')) {
                $query->whereNull('opened_at');
            }

            return $query->paginate(20, ['*'], 'emails_page')->withQueryString();
        } catch (\Throwable) {
            return new \Illuminate\Pagination\LengthAwarePaginator([], 0, 20);
        }
    }

    protected function whatsappInboundCount(): int
    {
        if (! $this->hasTable('whatsapp_messages')) {
            return 0;
        }

        try {
            $query = WhatsAppMessage::query()->where('direction', 'inbound');
            if (Schema::hasColumn('crm_contacts', 'is_test')) {
                $query->where(function ($inner) {
                    $inner->whereNull('contact_id')
                        ->orWhereHas('contact', fn ($contact) => $contact->where('is_test', false));
                });
            }

            return $query->count();
        } catch (\Throwable) {
            return 0;
        }
    }

    protected function whatsappContactCount(): int
    {
        if (! $this->hasTable('whatsapp_messages')) {
            return 0;
        }

        try {
            return (int) WhatsAppMessage::query()
                ->where('direction', 'inbound')
                ->selectRaw('COUNT(DISTINCT phone) as total')
                ->value('total');
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Contact>  $contacts
     * @return array<int, array{inbound:int,last_at:?string,last_body:?string}>
     */
    protected function whatsappStatsFor($contacts): array
    {
        if ($contacts->isEmpty() || ! $this->hasTable('whatsapp_messages')) {
            return [];
        }

        $stats = [];
        foreach ($contacts as $contact) {
            WhatsAppInbox::attachContact($contact);
            $tail = WhatsAppInbox::tail((string) $contact->phone);
            $query = WhatsAppMessage::query()->where('direction', 'inbound')->where(function ($inner) use ($contact, $tail) {
                $inner->where('contact_id', $contact->id);
                if ($tail !== '') {
                    $inner->orWhere('phone', 'like', '%'.$tail);
                }
            });
            $inbound = (clone $query)->count();
            if ($inbound === 0) {
                continue;
            }
            $last = (clone $query)->orderByDesc('received_at')->orderByDesc('id')->first();
            $stats[$contact->id] = [
                'inbound' => $inbound,
                'last_at' => $last?->received_at?->format('d/m/Y H:i'),
                'last_body' => $last?->body,
            ];
        }

        return $stats;
    }

    protected function whatsappThreads()
    {
        if (! $this->hasTable('whatsapp_messages')) {
            return collect();
        }

        try {
            $phones = WhatsAppMessage::query()
                ->select('phone')
                ->selectRaw('MAX(received_at) as last_at')
                ->selectRaw("SUM(CASE WHEN direction = 'inbound' THEN 1 ELSE 0 END) as inbound")
                ->groupBy('phone')
                ->orderByDesc('last_at')
                ->limit(50)
                ->get();

            return $phones->map(function ($row) {
                $last = WhatsAppMessage::query()
                    ->with('contact.company')
                    ->where('phone', $row->phone)
                    ->orderByDesc('received_at')
                    ->orderByDesc('id')
                    ->first();
                $contact = $last?->contact ?: WhatsAppInbox::findContact($row->phone);

                return [
                    'phone' => $row->phone,
                    'inbound' => (int) $row->inbound,
                    'last_at' => $last?->received_at?->format('d/m/Y H:i'),
                    'last_body' => $last?->body,
                    'last_direction' => $last?->direction,
                    'contact_id' => $contact?->id,
                    'contact_name' => $contact?->full_name,
                    'company' => $contact?->company?->name,
                    'thread_url' => $contact ? route('admin.crm.contacts.whatsapp', $contact) : null,
                ];
            });
        } catch (\Throwable) {
            return collect();
        }
    }

    protected function crmTablesReady(): bool
    {
        return empty($this->missingCrmTables());
    }

    protected function missingCrmTables(): array
    {
        $required = ['crm_companies', 'crm_contacts', 'crm_deals'];

        return array_values(array_filter($required, fn ($table) => ! $this->hasTable($table)));
    }

    protected function pendingActivitiesCount(): int
    {
        if (! $this->activitiesTableExists()) {
            return 0;
        }

        return Activity::where('status', '!=', 'completed')->count();
    }

    protected function activitiesTableExists(): bool
    {
        return $this->hasTable('crm_activities');
    }

    protected function hasTable(string $table): bool
    {
        try {
            return Schema::hasTable($table);
        } catch (\Throwable) {
            return false;
        }
    }
}
