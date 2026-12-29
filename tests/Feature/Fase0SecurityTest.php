<?php

namespace Tests\Feature;

use App\Models\CRM\EmailMessage;
use App\Models\CRM\WebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Fase0SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_webhook_rejects_invalid_signature(): void
    {
        config(['crm.mail_webhook_secret' => 'fase0-secret']);

        $response = $this->postJson('/webhooks/email/generic', [
            'id' => 'evt-1',
            'event' => 'bounce',
            'email' => 'lead@example.test',
        ], [
            'X-Webhook-Signature' => 'sha256=invalid',
        ]);

        $response->assertStatus(401);
    }

    public function test_duplicate_email_webhook_does_not_create_another_event(): void
    {
        config(['crm.mail_webhook_secret' => 'fase0-secret']);
        $payload = json_encode([
            'id' => 'evt-dup',
            'event' => 'bounce',
            'email' => 'lead@example.test',
        ]);
        $signature = hash_hmac('sha256', $payload, 'fase0-secret');

        $this->call('POST', '/webhooks/email/generic', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => $signature,
        ], $payload)->assertOk();

        $this->call('POST', '/webhooks/email/generic', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_WEBHOOK_SIGNATURE' => $signature,
        ], $payload)->assertOk();

        $this->assertSame(1, WebhookEvent::query()->where('provider_event_id', 'evt-dup')->count());
    }

    public function test_whatsapp_webhook_rejects_invalid_signature(): void
    {
        config(['whatsapp.app_secret' => 'wa-secret']);

        $this->postJson('/webhooks/whatsapp', ['entry' => []], [
            'X-Hub-Signature-256' => 'sha256=invalid',
        ])->assertStatus(403);
    }

    public function test_tracking_click_blocks_external_host(): void
    {
        $message = EmailMessage::query()->create([
            'direction' => 'outbound',
            'subject' => 'Prueba',
            'body' => '<a href="https://cloudlablatam.tech/es">sitio</a>',
            'token' => 'fase0token',
            'to_email' => 'lead@example.test',
            'from_email' => 'info@cloudlablatam.com',
            'sent_at' => now(),
        ]);

        $evil = rtrim(strtr(base64_encode('https://evil.example'), '+/', '-_'), '=');

        $this->get('/t/c/'.$message->token.'?u='.$evil)->assertStatus(403);
    }
}
