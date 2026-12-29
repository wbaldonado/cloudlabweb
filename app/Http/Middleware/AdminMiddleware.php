<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        if (! auth()->check() || ! \App\Support\CrmAccess::canAccess()) {
            return redirect()->route('admin.login')->with('error', 'You do not have permission to access this area.');
        }

        if (! \App\Support\CrmAccess::isAdmin()) {
            $name = (string) $request->route()?->getName();
            $allowed = str_starts_with($name, 'admin.crm.')
                || in_array($name, ['admin.logout', 'admin.password.edit', 'admin.password.update'], true);
            if (! $allowed) {
                return redirect()->route('admin.crm.dashboard');
            }
        }

        return $next($request);
    }
}
