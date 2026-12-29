<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('email_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('status', ['draft', 'active', 'paused', 'completed'])->default('draft');
            $table->string('timezone')->default('America/Bogota');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('email_sequence_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sequence_id')->constrained('email_sequences')->cascadeOnDelete();
            $table->unsignedTinyInteger('step_number');
            $table->string('subject');
            $table->longText('body_html');
            $table->timestamp('scheduled_at');
            $table->boolean('stop_if_replied')->default(true);
            $table->boolean('stop_if_clicked')->default(false);
            $table->boolean('reply_in_same_thread')->default(false);
            $table->timestamps();
            $table->unique(['sequence_id', 'step_number']);
        });

        Schema::create('email_sequence_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sequence_id')->constrained('email_sequences')->cascadeOnDelete();
            $table->foreignId('contact_id')->constrained('crm_contacts')->cascadeOnDelete();
            $table->unsignedTinyInteger('current_step')->default(1);
            $table->enum('status', [
                'active',
                'stopped_replied',
                'stopped_clicked',
                'stopped_unsubscribed',
                'completed',
                'paused',
            ])->default('active');
            $table->timestamp('enrolled_at');
            $table->timestamp('last_sent_at')->nullable();
            $table->timestamps();
            $table->unique(['sequence_id', 'contact_id']);
        });

        Schema::create('email_sequence_dispatches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained('email_sequence_enrollments')->cascadeOnDelete();
            $table->foreignId('step_id')->constrained('email_sequence_steps')->cascadeOnDelete();
            $table->enum('status', ['pending', 'sent', 'skipped', 'failed'])->default('pending');
            $table->string('skip_reason')->nullable();
            $table->string('provider_message_id')->nullable();
            $table->foreignId('email_message_id')->nullable()->constrained('crm_email_messages')->nullOnDelete();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->unique(['enrollment_id', 'step_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('email_sequence_dispatches');
        Schema::dropIfExists('email_sequence_enrollments');
        Schema::dropIfExists('email_sequence_steps');
        Schema::dropIfExists('email_sequences');
    }
};
