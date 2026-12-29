<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaign_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->boolean('exit_on_reply')->default(true);
            $table->boolean('exit_on_click')->default(false);
            $table->timestamps();
        });

        Schema::create('sequence_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sequence_id')->constrained('campaign_sequences')->cascadeOnDelete();
            $table->unsignedInteger('step_order')->default(1);
            $table->unsignedInteger('delay_hours')->default(24);
            $table->foreignId('template_id')->nullable()->constrained('crm_email_templates')->nullOnDelete();
            $table->enum('condition', ['always', 'if_not_opened', 'if_opened_no_click'])->default('always');
            $table->timestamps();
            $table->unique(['sequence_id', 'step_order']);
        });

        Schema::create('sequence_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sequence_id')->constrained('campaign_sequences')->cascadeOnDelete();
            $table->foreignId('contact_id')->constrained('crm_contacts')->cascadeOnDelete();
            $table->unsignedInteger('current_step_order')->default(1);
            $table->timestamp('next_run_at')->nullable()->index();
            $table->enum('status', ['active', 'completed', 'paused', 'exited'])->default('active');
            $table->foreignId('last_email_message_id')->nullable()->constrained('crm_email_messages')->nullOnDelete();
            $table->timestamps();
            $table->unique(['sequence_id', 'contact_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sequence_enrollments');
        Schema::dropIfExists('sequence_steps');
        Schema::dropIfExists('campaign_sequences');
    }
};
