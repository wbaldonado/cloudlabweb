<?php

namespace App\Http\Controllers\Admin\CRM;

use App\Http\Controllers\Controller;
use App\Models\CRM\CampaignSequence;
use App\Models\CRM\Contact;
use App\Models\CRM\EmailTemplate;
use App\Models\CRM\SequenceEnrollment;
use App\Models\CRM\SequenceStep;
use App\Support\CrmAccess;
use App\Support\EmailDeliverability;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class SequenceController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'exit_on_reply' => 'nullable|boolean',
            'exit_on_click' => 'nullable|boolean',
            'steps' => 'required|array|min:1',
            'steps.*.template_id' => 'nullable|exists:crm_email_templates,id',
            'steps.*.delay_hours' => 'nullable|integer|min:0|max:8760',
            'steps.*.condition' => 'nullable|in:always,if_not_opened,if_opened_no_click',
        ]);

        $steps = array_values(array_filter($validated['steps'], fn ($step) => ! empty($step['template_id'])));
        if ($steps === []) {
            return response()->json(['success' => false, 'message' => 'Agrega al menos un paso con plantilla.'], 422);
        }

        $sequence = CampaignSequence::query()->create([
            'name' => $validated['name'],
            'is_active' => true,
            'exit_on_reply' => $request->boolean('exit_on_reply', true),
            'exit_on_click' => $request->boolean('exit_on_click'),
        ]);

        foreach ($steps as $index => $step) {
            SequenceStep::query()->create([
                'sequence_id' => $sequence->id,
                'step_order' => $index + 1,
                'delay_hours' => (int) ($step['delay_hours'] ?? 0),
                'template_id' => (int) $step['template_id'],
                'condition' => $step['condition'] ?? 'always',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Secuencia creada.',
            'sequence' => ['id' => $sequence->id, 'name' => $sequence->name],
        ]);
    }

    public function enroll(Request $request)
    {
        $validated = $request->validate([
            'sequence_id' => 'required|exists:campaign_sequences,id',
            'ids' => 'nullable|array',
            'ids.*' => 'integer',
            'all' => 'nullable|boolean',
            'q' => 'nullable|string',
            'stage' => 'nullable|string',
        ]);

        $sequence = CampaignSequence::query()->with('steps')->findOrFail($validated['sequence_id']);
        $first = $sequence->steps->first();
        if (! $first) {
            return response()->json(['success' => false, 'message' => 'La secuencia no tiene pasos.'], 422);
        }

        $contacts = $this->selectedContacts($request);
        $enrolled = 0;
        foreach ($contacts as $contact) {
            if (! EmailDeliverability::canSend($contact->email, $contact)) {
                continue;
            }
            SequenceEnrollment::query()->updateOrCreate(
                ['sequence_id' => $sequence->id, 'contact_id' => $contact->id],
                [
                    'current_step_order' => $first->step_order,
                    'next_run_at' => now()->addHours((int) $first->delay_hours),
                    'status' => 'active',
                    'last_email_message_id' => null,
                ]
            );
            $enrolled++;
        }

        return response()->json([
            'success' => true,
            'enrolled' => $enrolled,
            'message' => $enrolled === 1 ? '1 contacto inscrito.' : "{$enrolled} contactos inscritos.",
        ]);
    }

    /**
     * @return \Illuminate\Support\Collection<int, Contact>
     */
    protected function selectedContacts(Request $request)
    {
        $query = Contact::query();
        CrmAccess::scopeOwned($query);
        if ($request->boolean('all')) {
            $query->filtered($request->input('q'), $request->input('stage'));
        } else {
            $ids = array_values(array_unique(array_map('intval', (array) $request->input('ids', []))));
            $query->whereIn('id', $ids ?: [0]);
        }

        return $query->get();
    }
}
