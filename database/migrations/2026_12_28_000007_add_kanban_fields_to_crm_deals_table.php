<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('crm_deals', function (Blueprint $table) {
            if (! Schema::hasColumn('crm_deals', 'currency')) {
                $table->enum('currency', ['USD', 'COP'])->default('USD')->after('amount');
            }
            if (! Schema::hasColumn('crm_deals', 'lost_reason')) {
                $table->string('lost_reason')->nullable()->after('probability');
            }
            if (! Schema::hasColumn('crm_deals', 'sort_order')) {
                $table->integer('sort_order')->default(0)->after('lost_reason');
            }
        });

        Schema::table('crm_companies', function (Blueprint $table) {
            if (! Schema::hasColumn('crm_companies', 'is_customer')) {
                $table->boolean('is_customer')->default(false)->after('name');
            }
        });

        Schema::table('crm_contacts', function (Blueprint $table) {
            if (! Schema::hasColumn('crm_contacts', 'score_updated_at')) {
                $table->timestamp('score_updated_at')->nullable()->after('lead_score');
            }
        });
    }

    public function down(): void
    {
        Schema::table('crm_deals', function (Blueprint $table) {
            $table->dropColumn(['currency', 'lost_reason', 'sort_order']);
        });
        Schema::table('crm_companies', function (Blueprint $table) {
            $table->dropColumn('is_customer');
        });
        Schema::table('crm_contacts', function (Blueprint $table) {
            $table->dropColumn('score_updated_at');
        });
    }
};
