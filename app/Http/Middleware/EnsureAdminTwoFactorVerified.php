<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureAdminTwoFactorVerified
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::check()) {
            return redirect()->route('admin.login');
        }

        $user = $request->user();
        if (! $user || ! \App\Support\CrmAccess::canAccess($user)) {
            Auth::logout();

            return redirect()->route('admin.login');
        }

        if ($user->two_factor_sms_enabled && ! $request->session()->get('admin_2fa_verified')) {
            Auth::logout();
            $request->session()->forget(['admin_2fa_user_id', 'admin_2fa_pending_at', 'admin_2fa_verified']);

            return redirect()
                ->route('admin.login')
                ->with('error', 'Debes verificar el código enviado al correo para entrar al panel.');
        }

        return $next($request);
    }
};
