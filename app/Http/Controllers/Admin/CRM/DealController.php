<?php

namespace App\Http\Controllers\Admin\CRM;

use App\Http\Controllers\Controller;
use App\Models\CRM\Deal;
use App\Services\DealStageService;
use App\Support\CrmPresenter;
use Illuminate\Http\Request;

class DealController extends Controller
{
    public function index()
    {
        return redirect()->route('admin.crm.dashboard');
    }

    public function create()
    {
        return redirect()->route('admin.crm.dashboard');
    }

    public function store(Request $request, DealStageService $stages)
    {
        $this->authorize('create', Deal::class);
        $validated = $this->validatedDeal($request);
        $validated['probability'] = $validated['probability'] ?: $stages->defaultProbability($validated['stage']);
        $deal = Deal::create($validated);

        if ($validated['stage'] === 'won' || $validated['stage'] === 'lost') {
            $deal = $stages->move($deal, $validated['stage'], $validated['lost_reason'] ?? null, $validated['sort_order'] ?? 0, (int) $deal->probability);
        }

        return $this->jsonOrRedirect($request, 'Oportunidad creada correctamente.', $deal);
    }

    public function show(Deal $deal)
    {
        return redirect()->route('admin.crm.dashboard');
    }

    public function edit(Deal $deal)
    {
        return redirect()->route('admin.crm.dashboard');
    }

    public function update(Request $request, Deal $deal, DealStageService $stages)
    {
        $this->authorize('update', $deal);
        $validated = $this->validatedDeal($request);
        $stage = $validated['stage'];
        unset($validated['stage']);
        $deal->update($validated);
        $deal = $stages->move(
            $deal,
            $stage,
            $validated['lost_reason'] ?? $request->input('lost_reason'),
            $validated['sort_order'] ?? $deal->sort_order,
            isset($validated['probability']) ? (int) $validated['probability'] : null
        );

        return $this->jsonOrRedirect($request, 'Oportunidad actualizada correctamente.', $deal);
    }

    public function updateStage(Request $request, Deal $deal, DealStageService $stages)
    {
        $this->authorize('update', $deal);
        $validated = $request->validate([
            'stage' => 'required|in:prospecting,qualified,proposal,negotiation,won,lost',
            'lost_reason' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
            'probability' => 'nullable|integer|min:0|max:100',
        ]);

        $deal = $stages->move(
            $deal,
            $validated['stage'],
            $validated['lost_reason'] ?? null,
            isset($validated['sort_order']) ? (int) $validated['sort_order'] : null,
            isset($validated['probability']) ? (int) $validated['probability'] : null
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Etapa actualizada.',
                'deal' => CrmPresenter::deal($deal),
            ]);
        }

        return redirect()->route('admin.crm.dashboard')->with('success', 'Etapa actualizada.');
    }

    public function destroy(Request $request, Deal $deal)
    {
        $deal->delete();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'message' => 'Oportunidad eliminada.']);
        }

        return redirect()->route('admin.crm.dashboard')->with('success', 'Deal deleted.');
    }

    protected function validatedDeal(Request $request): array
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'amount' => 'nullable|numeric|min:0',
            'currency' => 'nullable|in:USD,COP',
            'stage' => 'required|in:prospecting,qualified,proposal,negotiation,won,lost',
            'contact_id' => 'nullable|exists:crm_contacts,id',
            'company_id' => 'nullable|exists:crm_companies,id',
            'owner_id' => 'nullable|exists:users,id',
            'expected_close_date' => 'nullable|date',
            'description' => 'nullable|string',
            'probability' => 'nullable|integer|min:0|max:100',
            'lost_reason' => 'nullable|string|max:255|required_if:stage,lost',
            'sort_order' => 'nullable|integer|min:0',
            'exchange_rate_snapshot' => 'nullable|numeric|min:0',
            'external_invoice_ref' => 'nullable|string|max:255',
        ]);

        $validated['amount'] = $validated['amount'] ?? 0;
        $validated['currency'] = $validated['currency'] ?? 'USD';
        $validated['probability'] = $validated['probability'] ?? 0;
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        return $validated;
    }

    protected function jsonOrRedirect(Request $request, string $message, Deal $deal)
    {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'deal' => CrmPresenter::deal($deal->fresh(['company', 'contact', 'owner'])),
            ]);
        }

        return redirect()->route('admin.crm.dashboard')->with('success', $message);
    }
}
