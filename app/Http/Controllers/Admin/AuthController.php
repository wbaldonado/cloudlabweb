<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminOtpCode;
use App\Models\User;
use App\Services\AdminOtpMailer;
use App\Support\CrmAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLoginForm()
    {
        return view('admin.auth.login');
    }

    public function login(Request $request, AdminOtpMailer $mailer)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (! Auth::validate($credentials)) {
            return back()->withErrors([
                'email' => 'The provided credentials do not match our records.',
            ]);
        }

        $user = User::query()->where('email', $credentials['email'])->first();
        if (! $user || ! CrmAccess::canAccess($user)) {
            return back()->withErrors([
                'email' => 'You do not have admin access.',
            ]);
        }

        if ($user->two_factor_sms_enabled) {
            if (! $mailer->hasValidDestination()) {
                return back()->withErrors([
                    'email' => 'No hay un correo configurado para enviar el código de verificación.',
                ]);
            }

            try {
                $this->issueOtp($request, $user, $mailer);
            } catch (\Throwable $e) {
                report($e);

                return back()->withErrors([
                    'email' => 'No se pudo enviar el código al correo. Intenta de nuevo.',
                ]);
            }

            $request->session()->put([
                'admin_2fa_user_id' => $user->id,
                'admin_2fa_pending_at' => now()->timestamp,
            ]);

            return redirect()->route('admin.otp');
        }

        return $this->completeLogin($request, $user);
    }

    public function showOtpForm(Request $request, AdminOtpMailer $mailer)
    {
        $user = $this->pendingUser($request, $mailer);
        if (! $user) {
            return redirect()->route('admin.login')->with('error', 'Inicia sesión para recibir el código por correo.');
        }

        return view('admin.auth.verify-otp', [
            'maskedEmail' => $mailer->mask(),
            'resendWait' => $this->resendWait($request),
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|digits:4',
        ]);

        $user = $this->pendingUser($request, app(AdminOtpMailer::class));
        if (! $user) {
            return redirect()->route('admin.login')->with('error', 'La verificación expiró. Inicia sesión de nuevo.');
        }

        $otp = AdminOtpCode::query()
            ->where('user_id', $user->id)
            ->whereNull('used_at')
            ->latest('id')
            ->first();

        if (! $otp || ! $otp->isActive()) {
            $this->clearPending($request);

            return redirect()->route('admin.login')->with('error', 'El código expiró. Inicia sesión de nuevo.');
        }

        if ($otp->attempts >= 5) {
            $otp->update(['used_at' => now()]);
            $this->clearPending($request);

            return redirect()->route('admin.login')->with('error', 'Demasiados intentos. Inicia sesión de nuevo.');
        }

        if (! Hash::check($validated['code'], $otp->code_hash)) {
            $otp->increment('attempts');
            if ($otp->fresh()->attempts >= 5) {
                $otp->update(['used_at' => now()]);
                $this->clearPending($request);

                return redirect()->route('admin.login')->with('error', 'Demasiados intentos. Inicia sesión de nuevo.');
            }

            return back()->withErrors([
                'code' => 'El código no es válido.',
            ]);
        }

        $otp->update(['used_at' => now()]);
        $this->clearPending($request);

        return $this->completeLogin($request, $user);
    }

    public function resendOtp(Request $request, AdminOtpMailer $mailer)
    {
        $user = $this->pendingUser($request, $mailer);
        if (! $user) {
            return redirect()->route('admin.login')->with('error', 'Inicia sesión para recibir el código por correo.');
        }

        if ($this->resendWait($request) > 0) {
            return back()->withErrors([
                'code' => 'Espera '.$this->resendWait($request).' segundos para reenviar el código.',
            ]);
        }

        try {
            $this->issueOtp($request, $user, $mailer);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors([
                'code' => 'No se pudo reenviar el código al correo.',
            ]);
        }

        return back()->with('success', 'Enviamos un nuevo código al correo.');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->forget([
            'admin_last_activity',
            'admin_2fa_user_id',
            'admin_2fa_pending_at',
            'admin_2fa_verified',
            'admin_2fa_last_sent_at',
        ]);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    protected function issueOtp(Request $request, User $user, AdminOtpMailer $mailer): void
    {
        AdminOtpCode::query()
            ->where('user_id', $user->id)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        $code = (string) random_int(1000, 9999);

        AdminOtpCode::query()->create([
            'user_id' => $user->id,
            'code_hash' => Hash::make($code),
            'expires_at' => now()->addMinutes(5),
            'attempts' => 0,
            'ip_address' => $request->ip(),
        ]);

        $mailer->send($code);

        $request->session()->put('admin_2fa_last_sent_at', now()->timestamp);
    }

    protected function completeLogin(Request $request, User $user)
    {
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('admin_2fa_verified', true);
        $request->session()->put('admin_last_activity', now()->timestamp);

        return redirect()->intended(route('admin.crm.dashboard'));
    }

    protected function pendingUser(Request $request, AdminOtpMailer $mailer): ?User
    {
        $userId = (int) $request->session()->get('admin_2fa_user_id');
        $pendingAt = (int) $request->session()->get('admin_2fa_pending_at');
        if ($userId < 1 || $pendingAt < 1 || (now()->timestamp - $pendingAt) > 300) {
            $this->clearPending($request);

            return null;
        }

        $user = User::query()->find($userId);
        if (! $user || ! CrmAccess::canAccess($user) || ! $mailer->hasValidDestination()) {
            $this->clearPending($request);

            return null;
        }

        return $user;
    }

    protected function resendWait(Request $request): int
    {
        $sentAt = (int) $request->session()->get('admin_2fa_last_sent_at');
        if ($sentAt < 1) {
            return 0;
        }

        return max(0, 60 - (now()->timestamp - $sentAt));
    }

    protected function clearPending(Request $request): void
    {
        $request->session()->forget([
            'admin_2fa_user_id',
            'admin_2fa_pending_at',
            'admin_2fa_last_sent_at',
        ]);
    }
}
