<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            if (! Schema::hasColumn('whatsapp_messages', 'phone_e164')) {
                $table->string('phone_e164', 32)->nullable()->after('phone')->index();
            }
            if (! Schema::hasColumn('whatsapp_messages', 'message_type')) {
                $table->string('message_type', 16)->default('text')->after('direction');
            }
            if (! Schema::hasColumn('whatsapp_messages', 'provider_message_id')) {
                $table->string('provider_message_id', 128)->nullable()->after('wa_message_id');
            }
            if (! Schema::hasColumn('whatsapp_messages', 'status')) {
                $table->string('status', 16)->default('sent')->after('provider_message_id');
            }
            if (! Schema::hasColumn('whatsapp_messages', 'sent_at')) {
                $table->timestamp('sent_at')->nullable()->after('received_at');
            }
            if (! Schema::hasColumn('whatsapp_messages', 'read_at')) {
                $table->timestamp('read_at')->nullable()->after('sent_at');
            }
        });

        DB::table('whatsapp_messages')->orderBy('id')->chunkById(200, function ($rows) {
            foreach ($rows as $row) {
                DB::table('whatsapp_messages')->where('id', $row->id)->update([
                    'phone_e164' => $row->phone,
                    'provider_message_id' => $row->wa_message_id,
                    'status' => $row->direction === 'inbound' ? 'delivered' : 'sent',
                    'sent_at' => $row->direction === 'outbound' ? $row->received_at : null,
                ]);
            }
        });

        try {
            Schema::table('whatsapp_messages', function (Blueprint $table) {
                $table->unique('provider_message_id', 'whatsapp_messages_provider_message_id_unique');
            });
        } catch (\Throwable) {
            // Existing duplicate provider ids should not block the rest of the schema.
        }

        Schema::create('content_clicks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contact_id')->nullable()->constrained('crm_contacts')->nullOnDelete();
            $table->foreignId('campaign_id')->nullable()->constrained('crm_campaigns')->nullOnDelete();
            $table->string('content_type', 32);
            $table->unsignedBigInteger('content_id');
            $table->timestamp('clicked_at')->index();
            $table->timestamps();
            $table->index(['content_type', 'content_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'crm_role')) {
                $table->string('crm_role', 16)->nullable()->after('is_admin');
            }
        });

        DB::table('users')->where('is_admin', 1)->update(['crm_role' => 'admin']);
    }

    public function down(): void
    {
        Schema::dropIfExists('content_clicks');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('crm_role');
        });
    }
};
