<?php

namespace App\Http\Middleware;

use App\Support\CrmAccess;
use Closure;
use Illuminate\Http\Request;

class CrmWriteMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (! CrmAccess::canWrite()) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Tu rol solo permite lectura.'], 403);
            }

            return redirect()->route('admin.crm.dashboard')->with('error', 'Tu rol solo permite lectura.');
        }

        return $next($request);
    }
}
