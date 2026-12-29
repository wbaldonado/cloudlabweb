<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('crm_email_templates')) {
            return;
        }

        if (! Schema::hasColumn('crm_email_templates', 'subject')) {
            Schema::table('crm_email_templates', function (Blueprint $table) {
                $table->string('subject')->nullable()->after('name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('crm_email_templates') && Schema::hasColumn('crm_email_templates', 'subject')) {
            Schema::table('crm_email_templates', function (Blueprint $table) {
                $table->dropColumn('subject');
            });
        }
    }
};
