<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()) {
            // Reload on every request so disabled accounts and revoked permissions take effect immediately.
            $user = $request->user()->fresh(['role.permissions']);
            $inactive = ! $user || $user->status !== 'active';
            $sessionVersion = $request->session()->get('auth.version');
            if ($inactive || ($sessionVersion !== null && $sessionVersion !== $user->auth_version)) {
                Auth::logoutCurrentDevice();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
                if ($inactive) {
                    abort(403, 'This account is unavailable.');
                }
                if ($request->expectsJson()) {
                    abort(401, 'Unauthenticated.');
                }

                return redirect()->route($request->is('admin', 'admin/*', 'account/*') ? 'admin.login' : 'login');
            }
            $request->session()->put('auth.version', $user->auth_version);
            Auth::setUser($user);
        }

        return $next($request);
    }
}
