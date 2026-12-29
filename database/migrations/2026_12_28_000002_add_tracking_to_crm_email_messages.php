<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('crm_email_messages')) {
            return;
        }

        Schema::table('crm_email_messages', function (Blueprint $table) {
            if (! Schema::hasColumn('crm_email_messages', 'token')) {
                $table->string('token', 64)->nullable()->unique()->after('message_id');
            }
            if (! Schema::hasColumn('crm_email_messages', 'opened_at')) {
                $table->timestamp('opened_at')->nullable()->after('sent_at');
            }
            if (! Schema::hasColumn('crm_email_messages', 'clicked_at')) {
                $table->timestamp('clicked_at')->nullable()->after('opened_at');
            }
            if (! Schema::hasColumn('crm_email_messages', 'open_count')) {
                $table->unsignedInteger('open_count')->default(0)->after('clicked_at');
            }
            if (! Schema::hasColumn('crm_email_messages', 'click_count')) {
                $table->unsignedInteger('click_count')->default(0)->after('open_count');
            }
            if (! Schema::hasColumn('crm_email_messages', 'last_clicked_url')) {
                $table->string('last_clicked_url', 2000)->nullable()->after('click_count');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('crm_email_messages')) {
            return;
        }

        Schema::table('crm_email_messages', function (Blueprint $table) {
            foreach (['token', 'opened_at', 'clicked_at', 'open_count', 'click_count', 'last_clicked_url'] as $column) {
                if (Schema::hasColumn('crm_email_messages', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
