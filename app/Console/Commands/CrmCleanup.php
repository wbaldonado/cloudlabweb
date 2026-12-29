<?php

namespace App\Console\Commands;

use App\Models\CRM\WebhookEvent;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CrmCleanup extends Command
{
    protected $signature = 'crm:cleanup';

    protected $description = 'Purga webhooks antiguos, tokens temporales y jobs fallidos resueltos';

    public function handle(): int
    {
        $webhooks = 0;
        if (Schema::hasTable('webhook_events')) {
            $webhooks = WebhookEvent::query()
                ->where('processed_at', '<', now()->subDays(90))
                ->delete();
        }

        $failed = 0;
        if (Schema::hasTable('failed_jobs')) {
            $failed = DB::table('failed_jobs')
                ->where('failed_at', '<', now()->subDays(30))
                ->delete();
        }

        $tokens = 0;
        if (Schema::hasTable('crm_email_messages') && Schema::hasColumn('crm_email_messages', 'token')) {
            $tokens = DB::table('crm_email_messages')
                ->whereNotNull('token')
                ->where('created_at', '<', now()->subDays(180))
                ->whereNotNull('clicked_at')
                ->update(['token' => null]);
        }

        $this->info("Webhooks purgados: {$webhooks}. Jobs fallidos: {$failed}. Tokens: {$tokens}.");
        $this->comment('Los registros is_test se conservan marcados y fuera de KPIs.');

        return self::SUCCESS;
    }
}
