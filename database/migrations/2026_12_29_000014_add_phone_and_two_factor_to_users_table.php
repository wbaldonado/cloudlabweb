<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'phone_e164')) {
                $table->string('phone_e164', 20)->nullable()->unique()->after('email');
            }
            if (! Schema::hasColumn('users', 'two_factor_sms_enabled')) {
                $table->boolean('two_factor_sms_enabled')->default(true)->after('is_admin');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (['two_factor_sms_enabled', 'phone_e164'] as $column) {
                if (Schema::hasColumn('users', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
