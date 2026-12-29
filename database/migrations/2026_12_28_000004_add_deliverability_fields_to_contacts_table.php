<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crm_contacts', function (Blueprint $table) {
            if (! Schema::hasColumn('crm_contacts', 'email_normalized')) {
                $table->string('email_normalized')->nullable()->after('email');
            }
            if (! Schema::hasColumn('crm_contacts', 'email_status')) {
                $table->enum('email_status', ['valid', 'bounced', 'unsubscribed', 'complained'])->default('valid')->after('email_normalized');
            }
            if (! Schema::hasColumn('crm_contacts', 'unsubscribed_at')) {
                $table->timestamp('unsubscribed_at')->nullable()->after('email_status');
            }
            if (! Schema::hasColumn('crm_contacts', 'unsubscribe_reason')) {
                $table->string('unsubscribe_reason')->nullable()->after('unsubscribed_at');
            }
            if (! Schema::hasColumn('crm_contacts', 'consent_at')) {
                $table->timestamp('consent_at')->nullable()->after('lead_source');
            }
            if (! Schema::hasColumn('crm_contacts', 'is_test')) {
                $table->boolean('is_test')->default(false)->after('consent_at');
            }
        });

        $rows = DB::table('crm_contacts')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->orderBy('id')
            ->get(['id', 'email']);

        $seen = [];
        foreach ($rows as $row) {
            $normalized = strtolower(trim((string) $row->email));
            if ($normalized === '') {
                continue;
            }
            if (isset($seen[$normalized])) {
                continue;
            }
            $seen[$normalized] = true;
            DB::table('crm_contacts')->where('id', $row->id)->update([
                'email_normalized' => $normalized,
                'email_status' => 'valid',
            ]);
        }

        $duplicates = DB::table('crm_contacts')
            ->select('email_normalized')
            ->whereNotNull('email_normalized')
            ->groupBy('email_normalized')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        Schema::table('crm_contacts', function (Blueprint $table) use ($duplicates) {
            if ($duplicates) {
                $table->index('email_normalized', 'crm_contacts_email_normalized_index');
            } else {
                $table->unique('email_normalized', 'crm_contacts_email_normalized_unique');
            }
            $table->index('email_status', 'crm_contacts_email_status_index');
            $table->index('is_test', 'crm_contacts_is_test_index');
        });
    }

    public function down(): void
    {
        Schema::table('crm_contacts', function (Blueprint $table) {
            try {
                $table->dropUnique('crm_contacts_email_normalized_unique');
            } catch (\Throwable) {
            }
            try {
                $table->dropIndex('crm_contacts_email_normalized_index');
            } catch (\Throwable) {
            }
            try {
                $table->dropIndex('crm_contacts_email_status_index');
            } catch (\Throwable) {
            }
            try {
                $table->dropIndex('crm_contacts_is_test_index');
            } catch (\Throwable) {
            }
            $table->dropColumn([
                'email_normalized',
                'email_status',
                'unsubscribed_at',
                'unsubscribe_reason',
                'consent_at',
                'is_test',
            ]);
        });
    }
};
