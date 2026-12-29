<?php

namespace App\Http\Controllers\Admin\CRM;

use App\Http\Controllers\Controller;
use App\Models\CRM\Contact;
use App\Models\CRM\EmailSequence;
use App\Models\CRM\EmailSequenceEnrollment;
use App\Models\CRM\EmailSequenceStep;
use App\Support\CampaignMailer;
use App\Support\CrmAccess;
use App\Support\CrmHtml;
use App\Support\EmailDeliverability;
use App\Support\EmailSequenceStats;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmailSequenceController extends Controller
{
    public function create()
    {
        abort_unless(CrmAccess::isAdmin(), 403);

        $contacts = Contact::query()->with('company')->orderBy('first_name');
        CrmAccess::scopeOwned($contacts);

        return view('admin.crm.campaigns.sequence-create', [
            'contactsList' => $contacts->get(),
            'stages' => [
                'lead' => 'Nuevos (lead)',
                'mql' => 'Contactados (mql)',
                'sql' => 'Calificados (sql)',
                'customer' => 'Clientes',
            ],
            'defaultCtaUrl' => CampaignMailer::defaultCtaUrl(),
            'defaultCtaLabel' => 'Consulta gratuita',
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(CrmAccess::isAdmin(), 403);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'timezone' => 'nullable|timezone',
            'activate' => 'nullable|boolean',
            'recipient_mode' => 'nullable|in:manual,stage,test',
            'contact_ids' => 'nullable|array',
            'contact_ids.*' => 'integer',
            'stage' => 'nullable|string|max:40',
            'steps' => 'required|array|size:3',
            'steps.*.subject' => 'required|string|max:255',
            'steps.*.body_html' => 'required|string',
            'steps.*.cta_label' => 'nullable|string|max:120',
            'steps.*.cta_url' => 'nullable|url|max:500',
            'steps.*.scheduled_at' => 'required|date',
            'steps.*.stop_if_replied' => 'nullable|boolean',
            'steps.*.stop_if_clicked' => 'nullable|boolean',
            'steps.*.reply_in_same_thread' => 'nullable|boolean',
        ]);

        $timezone = $validated['timezone'] ?? 'America/Bogota';
        $times = [];
        foreach ([1, 2, 3] as $number) {
            $times[$number] = Carbon::parse($validated['steps'][$number]['scheduled_at'], $timezone)->utc();
        }
        if (! $times[2]->gt($times[1]) || ! $times[3]->gt($times[2])) {
            throw ValidationException::withMessages([
                'steps' => 'La fase 2 debe ser posterior a la fase 1, y la fase 3 posterior a la fase 2.',
            ]);
        }

        $sequence = DB::transaction(function () use ($validated, $timezone, $times, $request) {
            $sequence = EmailSequence::query()->create([
                'name' => $validated['name'],
                'status' => $request->boolean('activate') ? 'active' : 'draft',
                'timezone' => $timezone,
                'created_by' => auth()->id(),
            ]);

            foreach ([1, 2, 3] as $number) {
                $step = $validated['steps'][$number];
                $body = CrmHtml::sanitizeEmail((string) $step['body_html']);
                if (CrmHtml::isEmpty($body)) {
                    throw ValidationException::withMessages([
                        "steps.$number.body_html" => 'El cuerpo de la fase '.$number.' necesita texto o una imagen.',
                    ]);
                }
                EmailSequenceStep::query()->create([
                    'sequence_id' => $sequence->id,
                    'step_number' => $number,
                    'subject' => $step['subject'],
                    'body_html' => $body,
                    'cta_label' => trim((string) ($step['cta_label'] ?? '')) ?: 'Consulta gratuita',
                    'cta_url' => trim((string) ($step['cta_url'] ?? '')) ?: CampaignMailer::defaultCtaUrl(),
                    'scheduled_at' => $times[$number],
                    'stop_if_replied' => $number === 1 ? true : $request->boolean("steps.$number.stop_if_replied", true),
                    'stop_if_clicked' => $number === 3 ? $request->boolean("steps.$number.stop_if_clicked") : $request->boolean("steps.$number.stop_if_clicked"),
                    'reply_in_same_thread' => $number > 1 && $request->boolean("steps.$number.reply_in_same_thread"),
                ]);
            }

            $this->enrollContacts($sequence, $request);

            return $sequence;
        });

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Secuencia de 3 fases creada.',
                'id' => $sequence->id,
                'url' => route('admin.crm.dashboard', ['tab' => 'secuencias']),
            ]);
        }

        return redirect()
            ->route('admin.crm.dashboard', ['tab' => 'secuencias'])
            ->with('success', 'Secuencia de 3 fases creada. El seguimiento está en el dashboard del CRM.');
    }

    public function show(EmailSequence $emailSequence)
    {
        $emailSequence->load(['steps', 'enrollments.contact.company']);

        $stats = EmailSequenceStats::forSequence($emailSequence);

        return view('admin.crm.email-sequence-show', [
            'sequence' => $emailSequence,
            'kpis' => $stats['steps'],
            'totals' => $stats['totals'],
            'crmCanWrite' => CrmAccess::canWrite(),
        ]);
    }

    public function pause(EmailSequence $emailSequence)
    {
        $emailSequence->update(['status' => 'paused']);
        $emailSequence->enrollments()->where('status', 'active')->update(['status' => 'paused']);

        return back()->with('success', 'Secuencia pausada.');
    }

    public function resume(EmailSequence $emailSequence)
    {
        $emailSequence->update(['status' => 'active']);
        $emailSequence->enrollments()->where('status', 'paused')->update(['status' => 'active']);

        return back()->with('success', 'Secuencia reanudada.');
    }

    public function activate(EmailSequence $emailSequence)
    {
        $emailSequence->update(['status' => 'active']);

        return back()->with('success', 'Secuencia activada.');
    }

    public function removeEnrollment(EmailSequence $emailSequence, EmailSequenceEnrollment $enrollment)
    {
        abort_unless($enrollment->sequence_id === $emailSequence->id, 404);
        $enrollment->update(['status' => 'paused']);

        return back()->with('success', 'Contacto retirado de la secuencia.');
    }

    protected function enrollContacts(EmailSequence $sequence, Request $request): void
    {
        $query = Contact::query();
        CrmAccess::scopeOwned($query);

        $mode = $request->input('recipient_mode', 'manual');
        if ($mode === 'stage') {
            $query->filtered(null, $request->input('stage'));
        } elseif ($mode === 'test') {
            $query->where('is_test', true);
        } else {
            $ids = array_values(array_unique(array_map('intval', (array) $request->input('contact_ids', []))));
            $query->whereIn('id', $ids ?: [0]);
        }

        foreach ($query->get() as $contact) {
            if (! EmailDeliverability::canSend($contact->email, $contact)) {
                continue;
            }

            EmailSequenceEnrollment::query()->firstOrCreate(
                [
                    'sequence_id' => $sequence->id,
                    'contact_id' => $contact->id,
                ],
                [
                    'current_step' => 1,
                    'status' => 'active',
                    'enrolled_at' => now(),
                ]
            );
        }
    }
}
