<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('webhook_events', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 32);
            $table->string('provider_event_id', 191);
            $table->string('event_type', 64)->nullable();
            $table->timestamp('processed_at')->nullable()->index();
            $table->timestamps();
            $table->unique(['provider', 'provider_event_id']);
        });

        Schema::create('crm_export_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('resource', 32);
            $table->json('filters')->nullable();
            $table->unsignedInteger('row_count')->default(0);
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::table('crm_quotes', function (Blueprint $table) {
            if (! Schema::hasColumn('crm_quotes', 'exchange_rate_snapshot')) {
                $table->decimal('exchange_rate_snapshot', 12, 4)->nullable()->after('currency');
            }
            if (! Schema::hasColumn('crm_quotes', 'external_invoice_ref')) {
                $table->string('external_invoice_ref')->nullable()->after('exchange_rate_snapshot');
            }
        });

        Schema::table('crm_deals', function (Blueprint $table) {
            if (! Schema::hasColumn('crm_deals', 'exchange_rate_snapshot')) {
                $table->decimal('exchange_rate_snapshot', 12, 4)->nullable()->after('currency');
            }
            if (! Schema::hasColumn('crm_deals', 'external_invoice_ref')) {
                $table->string('external_invoice_ref')->nullable()->after('exchange_rate_snapshot');
            }
        });

        Schema::table('crm_companies', function (Blueprint $table) {
            if (! Schema::hasColumn('crm_companies', 'domain_normalized')) {
                $table->string('domain_normalized')->nullable()->after('website')->index();
            }
        });

        Schema::table('crm_contacts', function (Blueprint $table) {
            if (! Schema::hasColumn('crm_contacts', 'source_detail')) {
                $table->string('source_detail')->nullable()->after('lead_source');
            }
        });

        try {
            Schema::table('email_suppressions', function (Blueprint $table) {
                $table->unique('provider_event_id', 'email_suppressions_provider_event_id_unique');
            });
        } catch (\Throwable) {
            // Duplicate historical event ids should not block the rest of the migration.
        }

        try {
            Schema::table('crm_campaign_recipients', function (Blueprint $table) {
                $table->unique(['campaign_id', 'contact_id'], 'crm_campaign_recipients_campaign_contact_unique');
            });
        } catch (\Throwable) {
            // Existing duplicate recipients are left in place if the unique index cannot be added.
        }

        if (Schema::hasColumn('crm_companies', 'domain_normalized')) {
            foreach (DB::table('crm_companies')->whereNotNull('website')->get(['id', 'website']) as $company) {
                $host = parse_url((string) $company->website, PHP_URL_HOST) ?: $company->website;
                $host = strtolower(preg_replace('/^www\./', '', (string) $host) ?: '');
                if ($host !== '') {
                    DB::table('crm_companies')->where('id', $company->id)->update(['domain_normalized' => $host]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_export_logs');
        Schema::dropIfExists('webhook_events');

        Schema::table('crm_quotes', function (Blueprint $table) {
            $table->dropColumn(['exchange_rate_snapshot', 'external_invoice_ref']);
        });
        Schema::table('crm_deals', function (Blueprint $table) {
            $table->dropColumn(['exchange_rate_snapshot', 'external_invoice_ref']);
        });
        Schema::table('crm_companies', function (Blueprint $table) {
            $table->dropColumn('domain_normalized');
        });
        Schema::table('crm_contacts', function (Blueprint $table) {
            $table->dropColumn('source_detail');
        });
    }
};
