<?php

namespace App\Http\Controllers\Admin\CRM;

use App\Http\Controllers\Controller;
use App\Jobs\ImportContactsJob;
use App\Support\CrmCsvImporter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportController extends Controller
{
    public function template(string $type): StreamedResponse
    {
        $type = strtolower($type);

        if ($type === 'companies') {
            $filename = 'crm-empresas-plantilla.csv';
            $headers = ['name', 'industry', 'website', 'phone', 'address', 'city', 'state', 'country', 'zip_code', 'description'];
            $sample = ['Acme Corp', 'Technology', 'https://acme.com', '+57 300 000 0000', 'Calle 100 #10-20', 'Bogota', 'Cundinamarca', 'Colombia', '110111', 'Cliente potencial'];
        } elseif ($type === 'contacts') {
            $filename = 'crm-contactos-plantilla.csv';
            $headers = ['first_name', 'last_name', 'email', 'phone', 'job_title', 'lifecycle_stage', 'lead_source', 'company_name', 'notes'];
            $sample = ['Juan', 'Perez', 'juan.perez@acme.com', '+57 300 111 2233', 'CEO', 'lead', 'referral', 'Acme Corp', 'Importado desde CSV'];
        } else {
            abort(404);
        }

        return response()->streamDownload(function () use ($headers, $sample) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($out, $headers);
            fputcsv($out, $sample);
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function store(Request $request, CrmCsvImporter $importer)
    {
        @set_time_limit(300);

        $request->validate([
            'type' => 'required|in:companies,contacts',
            'with_contacts' => 'nullable|boolean',
            'csv_file' => [
                'required',
                'file',
                'max:15360',
                function (string $attribute, $value, $fail) {
                    $ext = strtolower((string) $value->getClientOriginalExtension());
                    if (! in_array($ext, ['csv', 'txt'], true)) {
                        $fail('El archivo debe ser .csv o .txt');
                    }
                },
            ],
        ]);

        $type = $request->input('type');
        $withContacts = $request->boolean('with_contacts');
        $path = $request->file('csv_file')->getRealPath();
        $rows = $importer->parse($path);

        if ($rows === null) {
            return $this->fail($request, 'No se pudo leer el archivo CSV. Use UTF-8 y separador coma o punto y coma.');
        }

        if (count($rows) === 0) {
            return $this->fail($request, 'El archivo no tiene filas de datos.');
        }

        if (count($rows) > CrmCsvImporter::MAX_ROWS) {
            return $this->fail($request, 'El archivo supera el máximo de ' . CrmCsvImporter::MAX_ROWS . ' filas.');
        }

        if ($type === 'contacts') {
            return $this->preview($request, $importer);
        }

        $result = $importer->importCompanies($rows, $withContacts, (int) auth()->id());

        $message = sprintf(
            'Importación completada: %d creados, %d actualizados, %d omitidos.',
            $result['created'],
            $result['updated'],
            $result['skipped']
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'created' => $result['created'],
                'updated' => $result['updated'],
                'skipped' => $result['skipped'],
                'errors' => $result['errors'],
            ]);
        }

        return redirect()
            ->route('admin.crm.dashboard')
            ->with('success', $message)
            ->with('import_errors', $result['errors']);
    }

    public function preview(Request $request, CrmCsvImporter $importer)
    {
        @set_time_limit(300);

        $request->validate([
            'csv_file' => [
                'required',
                'file',
                'max:15360',
                function (string $attribute, $value, $fail) {
                    $ext = strtolower((string) $value->getClientOriginalExtension());
                    if (! in_array($ext, ['csv', 'txt'], true)) {
                        $fail('El archivo debe ser .csv o .txt');
                    }
                },
            ],
        ]);

        $rows = $importer->parse($request->file('csv_file')->getRealPath());
        if ($rows === null) {
            return $this->fail($request, 'No se pudo leer el archivo CSV. Use UTF-8 y separador coma o punto y coma.');
        }
        if (count($rows) === 0) {
            return $this->fail($request, 'El archivo no tiene filas de datos.');
        }
        if (count($rows) > CrmCsvImporter::MAX_ROWS) {
            return $this->fail($request, 'El archivo supera el máximo de '.CrmCsvImporter::MAX_ROWS.' filas.');
        }

        $preview = $importer->previewContacts($rows);
        $token = Str::lower(Str::random(40));
        Storage::disk('local')->put('crm-imports/'.$token.'.json', json_encode([
            'user_id' => auth()->id(),
            'rows' => $preview['rows'],
        ]));

        $payload = [
            'success' => true,
            'preview' => true,
            'import_token' => $token,
            'summary' => $preview['summary'],
            'sample' => array_slice($preview['rows'], 0, 12),
            'message' => sprintf(
                'Vista previa: %d nuevos, %d duplicados en CRM, %d duplicados en archivo, %d inválidos.',
                $preview['summary']['new'],
                $preview['summary']['duplicate_db'],
                $preview['summary']['duplicate_file'],
                $preview['summary']['invalid']
            ),
        ];

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json($payload);
        }

        return redirect()->route('admin.crm.dashboard')->with('success', $payload['message']);
    }

    public function commit(Request $request)
    {
        $validated = $request->validate([
            'import_token' => 'required|string|size:40',
            'duplicate_action' => 'required|in:skip,update_empty',
        ]);

        $path = 'crm-imports/'.$validated['import_token'].'.json';
        if (! Storage::disk('local')->exists($path)) {
            return $this->fail($request, 'La vista previa expiró. Vuelve a subir el CSV.');
        }

        $stored = json_decode((string) Storage::disk('local')->get($path), true) ?: [];
        if ((int) ($stored['user_id'] ?? 0) !== (int) auth()->id()) {
            return $this->fail($request, 'Esta vista previa no pertenece a tu sesión.');
        }

        if (config('queue.default') !== 'sync') {
            ImportContactsJob::dispatch(
                $validated['import_token'],
                $validated['duplicate_action'],
                (int) auth()->id()
            );

            $queued = 'La importación quedó en cola. Ejecuta php artisan queue:work para procesarla.';
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => true, 'queued' => true, 'message' => $queued]);
            }

            return redirect()->route('admin.crm.dashboard')->with('success', $queued);
        }

        $result = ImportContactsJob::dispatchSync(
            $validated['import_token'],
            $validated['duplicate_action'],
            (int) auth()->id()
        );

        if (! is_array($result)) {
            $result = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'errors' => []];
        }

        $message = sprintf(
            'Importación completada: %d creados, %d actualizados, %d omitidos.',
            $result['created'] ?? 0,
            $result['updated'] ?? 0,
            $result['skipped'] ?? 0
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'created' => $result['created'] ?? 0,
                'updated' => $result['updated'] ?? 0,
                'skipped' => $result['skipped'] ?? 0,
                'errors' => $result['errors'] ?? [],
            ]);
        }

        return redirect()
            ->route('admin.crm.dashboard')
            ->with('success', $message)
            ->with('import_errors', $result['errors'] ?? []);
    }

    private function fail(Request $request, string $message)
    {
        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'message' => $message], 422);
        }

        return redirect()->route('admin.crm.dashboard')->with('error', $message);
    }
}
