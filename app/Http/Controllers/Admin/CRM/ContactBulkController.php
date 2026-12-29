<?php

namespace App\Http\Controllers\Admin\CRM;

use App\Http\Controllers\Controller;
use App\Models\CRM\Contact;
use App\Support\CrmAccess;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContactBulkController extends Controller
{
    public function stage(Request $request)
    {
        $validated = $request->validate([
            'lifecycle_stage' => 'required|in:lead,mql,sql,customer',
            'ids' => 'nullable|array',
            'ids.*' => 'integer',
            'all' => 'nullable|boolean',
            'q' => 'nullable|string',
            'stage' => 'nullable|string',
        ]);

        $updated = $this->selected($request)->each(function (Contact $contact) use ($validated) {
            $contact->lifecycle_stage = $validated['lifecycle_stage'];
            $contact->save();
        })->count();

        return response()->json([
            'success' => true,
            'updated' => $updated,
            'message' => $updated === 1 ? '1 contacto actualizado.' : "{$updated} contactos actualizados.",
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $this->authorize('export', Contact::class);
        $contacts = $this->selected($request)->load('company');
        if (\Illuminate\Support\Facades\Schema::hasTable('crm_export_logs')) {
            \App\Models\CRM\ExportLog::query()->create([
                'user_id' => auth()->id(),
                'resource' => 'contacts',
                'filters' => [
                    'all' => $request->boolean('all'),
                    'ids' => $request->input('ids', []),
                    'q' => $request->input('q'),
                    'stage' => $request->input('stage'),
                ],
                'row_count' => $contacts->count(),
                'ip' => $request->ip(),
            ]);
        }
        $filename = 'contactos-crm-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($contacts) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['id', 'nombre', 'apellido', 'email', 'telefono', 'empresa', 'estado', 'score']);
            foreach ($contacts as $contact) {
                fputcsv($out, [
                    $contact->id,
                    $contact->first_name,
                    $contact->last_name,
                    $contact->email,
                    $contact->phone,
                    $contact->company?->name,
                    $contact->lifecycle_stage,
                    $contact->lead_score,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    protected function selected(Request $request)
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
