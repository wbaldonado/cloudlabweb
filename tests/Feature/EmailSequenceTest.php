<?php

namespace Tests\Feature;

use App\Mail\CrmOutboundEmail;
use App\Models\CRM\Contact;
use App\Models\CRM\EmailMessage;
use App\Models\CRM\EmailSequence;
use App\Models\CRM\EmailSequenceDispatch;
use App\Models\CRM\EmailSequenceEnrollment;
use App\Models\User;
use App\Services\EmailSequenceProcessor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class EmailSequenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_phase_one_sends_once_and_later_phases_honor_reply_and_completion(): void
    {
        Mail::fake();
        config(['mail.default' => 'array']);
        Carbon::setTestNow(Carbon::parse('2026-12-29 10:00:00', 'America/Bogota'));

        $user = User::factory()->create();
        $user->forceFill(['is_admin' => true])->save();

        $replied = Contact::query()->create([
            'first_name' => 'Ana',
            'last_name' => 'Prueba',
            'email' => 'ana.seq@example.test',
            'email_status' => 'valid',
            'is_test' => true,
            'lifecycle_stage' => 'lead',
        ]);
        $quiet = Contact::query()->create([
            'first_name' => 'Luis',
            'last_name' => 'Prueba',
            'email' => 'luis.seq@example.test',
            'email_status' => 'valid',
            'is_test' => true,
            'lifecycle_stage' => 'lead',
        ]);

        $this->actingAs($user)->withSession(['admin_2fa_verified' => true])->postJson(route('admin.crm.email-sequences.store'), [
            'name' => 'Prospección prueba',
            'timezone' => 'America/Bogota',
            'activate' => 1,
            'recipient_mode' => 'test',
            'steps' => [
                1 => [
                    'subject' => 'Hola {{nombre}}',
                    'body_html' => '<p>Fase 1 para {{empresa}}</p><p><img src="https://cloudlablatam.tech/images/logo.png" alt="CloudLab"></p>',
                    'scheduled_at' => '2026-12-29 09:50:00',
                    'cta_label' => 'Consulta gratuita',
                    'cta_url' => 'https://cloudlablatam.tech/es#contacto',
                ],
                2 => [
                    'subject' => 'Seguimiento {{nombre}}',
                    'body_html' => '<p>Fase 2</p>',
                    'scheduled_at' => '2026-12-29 10:10:00',
                    'stop_if_replied' => 1,
                ],
                3 => [
                    'subject' => 'Cierre {{nombre}}',
                    'body_html' => '<p>Fase 3</p>',
                    'scheduled_at' => '2026-12-29 10:20:00',
                    'stop_if_replied' => 1,
                    'stop_if_clicked' => 1,
                ],
            ],
        ])->assertOk();

        $sequence = EmailSequence::query()->first();
        $this->assertNotNull($sequence);
        $this->assertSame('active', $sequence->status);
        $this->assertSame(2, $sequence->enrollments()->count());
        $this->assertStringContainsString('logo.png', (string) $sequence->steps()->where('step_number', 1)->value('body_html'));
        $this->assertSame('https://cloudlablatam.tech/es#contacto', $sequence->steps()->where('step_number', 1)->value('cta_url'));

        app(EmailSequenceProcessor::class)->processDue();
        app(EmailSequenceProcessor::class)->processDue();

        Mail::assertSent(CrmOutboundEmail::class, 2);
        Mail::assertSent(CrmOutboundEmail::class, function (CrmOutboundEmail $mail) {
            return str_contains($mail->emailBody, '/t/o/')
                && str_contains($mail->emailBody, '/t/c/')
                && str_contains($mail->emailBody, 'Consulta gratuita');
        });
        $this->assertSame(2, EmailSequenceDispatch::query()->where('status', 'sent')->count());
        $this->assertSame(
            2,
            EmailSequenceDispatch::query()->where('status', 'sent')->whereNotNull('provider_message_id')->count()
        );

        $outbound = EmailMessage::query()->where('direction', 'outbound')->where('contact_id', $quiet->id)->first();
        $this->assertNotNull($outbound?->token);
        $this->get(route('crm.track.open', $outbound->token))->assertOk();
        $this->assertNotNull($outbound->fresh()->opened_at);

        EmailMessage::query()->create([
            'contact_id' => $replied->id,
            'direction' => 'inbound',
            'subject' => 'Re: Hola',
            'body' => 'Gracias',
            'from_email' => $replied->email,
            'to_email' => 'info@cloudlablatam.com',
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-29 10:10:00', 'America/Bogota'));
        app(EmailSequenceProcessor::class)->processDue();

        $repliedEnrollment = EmailSequenceEnrollment::query()->where('contact_id', $replied->id)->first();
        $quietEnrollment = EmailSequenceEnrollment::query()->where('contact_id', $quiet->id)->first();

        $this->assertSame('stopped_replied', $repliedEnrollment->status);
        $this->assertTrue(
            EmailSequenceDispatch::query()
                ->where('enrollment_id', $repliedEnrollment->id)
                ->where('status', 'skipped')
                ->where('skip_reason', 'replied')
                ->exists()
        );
        $this->assertSame('active', $quietEnrollment->status);
        $this->assertSame(2, (int) $quietEnrollment->fresh()->current_step);

        Carbon::setTestNow(Carbon::parse('2026-12-29 10:20:00', 'America/Bogota'));
        app(EmailSequenceProcessor::class)->processDue();

        $this->assertSame('completed', $quietEnrollment->fresh()->status);
        $this->assertSame('completed', $sequence->fresh()->status);

        $click = route('crm.track.click', [
            'token' => $outbound->token,
            'u' => \App\Support\CampaignMailer::encodeUrl('https://cloudlablatam.tech/es#contacto'),
        ]);
        $this->get($click)->assertRedirect('https://cloudlablatam.tech/es#contacto');
        $this->assertNotNull($outbound->fresh()->clicked_at);

        Carbon::setTestNow();
    }
}
