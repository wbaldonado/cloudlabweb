<?php

namespace App\Console\Commands;

use App\Services\SequenceProcessor;
use Illuminate\Console\Command;

class ProcessCrmSequences extends Command
{
    protected $signature = 'crm:process-sequences';

    protected $description = 'Procesa inscripciones activas de secuencias CRM';

    public function handle(SequenceProcessor $processor): int
    {
        $count = $processor->processDue();
        $this->info("Secuencias procesadas: {$count}");

        return self::SUCCESS;
    }
}
