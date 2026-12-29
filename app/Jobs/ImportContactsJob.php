<?php

namespace App\Jobs;

use App\Support\CrmCsvImporter;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class ImportContactsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 240;

    public function __construct(
        public string $token,
        public string $action,
        public int $ownerId,
    ) {}

    /**
     * @return array{created:int,updated:int,skipped:int,errors:list<string>}
     */
    public function handle(CrmCsvImporter $importer): array
    {
        $path = 'crm-imports/'.$this->token.'.json';
        if (! Storage::disk('local')->exists($path)) {
            return [
                'created' => 0,
                'updated' => 0,
                'skipped' => 0,
                'errors' => ['La vista previa expiró. Vuelve a subir el CSV.'],
            ];
        }

        $payload = json_decode((string) Storage::disk('local')->get($path), true) ?: [];
        $rows = $payload['rows'] ?? [];
        $result = $importer->commitContacts($rows, $this->ownerId, $this->action);
        Storage::disk('local')->delete($path);

        return $result;
    }
}
