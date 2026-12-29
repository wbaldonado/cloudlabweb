<?php

namespace App\Console\Commands;

use App\Models\CRM\Campaign;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class CrmHealthCheck extends Command
{
    protected $signature = 'crm:health-check';

    protected $description = 'Alerta si hay jobs fallidos, rebotes altos o el scheduler se detuvo';

    public function handle(): int
    {
        $alerts = [];

        if (Schema::hasTable('failed_jobs')) {
            $failed = (int) DB::table('failed_jobs')->count();
            if ($failed > 0) {
                $alerts[] = "Hay {$failed} jobs fallidos en queue:failed.";
            }
        }

        if (Schema::hasTable('crm_campaigns') && Schema::hasTable('crm_campaign_recipients')) {
            $campaigns = Campaign::query()->where('sent_count', '>', 0)->latest('sent_at')->limit(20)->get();
            foreach ($campaigns as $campaign) {
                $sent = max(1, (int) $campaign->sent_count);
                $bounced = $campaign->recipients()->where('status', 'failed')->count();
                $rate = $bounced / $sent;
                if ($rate > 0.02) {
                    $alerts[] = 'La campaña '.$campaign->name.' supera 2% de fallos/rebotes ('.round($rate * 100, 1).'%).';
                }
            }
        }

        $heartbeat = (int) Cache::get('crm:schedule:heartbeat', 0);
        if ($heartbeat > 0 && (now()->timestamp - $heartbeat) > 900) {
            $alerts[] = 'El cron de schedule:run parece detenido.';
        }

        if ($alerts === []) {
            $this->info('CRM health check OK');

            return self::SUCCESS;
        }

        $body = implode("\n", $alerts);
        Log::warning('CRM health check alerts', ['alerts' => $alerts]);
        $to = (string) config('crm.notify_email');
        $mailer = (string) config('mail.default');
        $smtpHost = (string) config('mail.mailers.smtp.host');
        if ($to !== '' && $mailer !== 'array' && $smtpHost !== '' && $smtpHost !== 'mailpit') {
            try {
                Mail::raw($body, function ($message) use ($to) {
                    $message->to($to)->subject('[CRM] Alerta de operación');
                });
            } catch (\Throwable $e) {
                Log::error('CRM health check mail failed', ['error' => $e->getMessage()]);
            }
        }

        $this->warn($body);

        return self::SUCCESS;
    }
}
