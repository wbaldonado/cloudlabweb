<?php

namespace Tests\Feature;

use App\Mail\AdminOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdminTwoFactorTest extends TestCase
{
    use RefreshDatabase;

    public function test_wrong_password_does_not_send_email(): void
    {
        Mail::fake();
        $user = $this->adminUser();

        $this->from(route('admin.login'))
            ->post(route('admin.login.submit'), [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])
            ->assertRedirect(route('admin.login'));

        Mail::assertNothingSent();
        $this->assertGuest();
    }

    public function test_valid_password_requires_otp_before_crm_access(): void
    {
        Mail::fake();
        $user = $this->adminUser();

        $this->post(route('admin.login.submit'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.otp'));

        $this->assertGuest();
        Mail::assertSent(AdminOtpMail::class, function (AdminOtpMail $mail) {
            return $mail->hasTo('wbaldonado@cloudlablatam.tech');
        });
        $this->get(route('admin.crm.dashboard'))->assertRedirect(route('admin.login'));

        $code = $this->codeFromMail();
        $this->post(route('admin.otp.verify'), ['code' => $code])
            ->assertRedirect(route('admin.crm.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_five_wrong_codes_invalidate_otp_and_force_login(): void
    {
        Mail::fake();
        $user = $this->adminUser();

        $this->post(route('admin.login.submit'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.otp'));

        for ($i = 0; $i < 4; $i++) {
            $this->from(route('admin.otp'))
                ->post(route('admin.otp.verify'), ['code' => '0000'])
                ->assertRedirect(route('admin.otp'));
        }

        $this->post(route('admin.otp.verify'), ['code' => '0000'])
            ->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_used_or_expired_code_is_rejected(): void
    {
        Mail::fake();
        Carbon::setTestNow(Carbon::parse('2026-12-29 12:00:00'));
        $user = $this->adminUser();

        $this->post(route('admin.login.submit'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.otp'));
        $code = $this->codeFromMail();

        $this->post(route('admin.otp.verify'), ['code' => $code])
            ->assertRedirect(route('admin.crm.dashboard'));
        $this->post(route('admin.logout'));

        $this->withSession([
            'admin_2fa_user_id' => $user->id,
            'admin_2fa_pending_at' => now()->timestamp,
        ])->post(route('admin.otp.verify'), ['code' => $code])
            ->assertRedirect(route('admin.login'));
        $this->assertGuest();

        $this->post(route('admin.login.submit'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.otp'));
        $expired = $this->codeFromMail();

        Carbon::setTestNow(Carbon::parse('2026-12-29 12:06:00'));
        $this->post(route('admin.otp.verify'), ['code' => $expired])
            ->assertRedirect(route('admin.login'));
        $this->assertGuest();

        Carbon::setTestNow();
    }

    protected function adminUser(): User
    {
        config(['admin.two_factor_email' => 'wbaldonado@cloudlablatam.tech']);

        $user = User::factory()->create([
            'email' => 'admin-2fa@example.test',
        ]);
        $user->forceFill([
            'is_admin' => true,
            'two_factor_sms_enabled' => true,
        ])->save();

        return $user;
    }

    protected function codeFromMail(): string
    {
        Mail::assertSent(AdminOtpMail::class);
        $mail = Mail::sent(AdminOtpMail::class)->last();
        $this->assertNotEmpty($mail?->code);

        return (string) $mail->code;
    }
}
