<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('email_sequence_steps', function (Blueprint $table) {
            if (! Schema::hasColumn('email_sequence_steps', 'cta_label')) {
                $table->string('cta_label', 120)->nullable()->after('body_html');
            }
            if (! Schema::hasColumn('email_sequence_steps', 'cta_url')) {
                $table->string('cta_url', 500)->nullable()->after('cta_label');
            }
        });
    }

    public function down(): void
    {
        Schema::table('email_sequence_steps', function (Blueprint $table) {
            foreach (['cta_url', 'cta_label'] as $column) {
                if (Schema::hasColumn('email_sequence_steps', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
