<?php

namespace App\Console\Commands;

use App\Services\EmailSequenceProcessor;
use Illuminate\Console\Command;

class ProcessEmailSequences extends Command
{
    protected $signature = 'crm:process-email-sequences';

    protected $description = 'Procesa las fases programadas de las secuencias de correo';

    public function handle(EmailSequenceProcessor $processor): int
    {
        $count = $processor->processDue();
        $this->info("Envíos de secuencia encolados: {$count}");

        return self::SUCCESS;
    }
}
