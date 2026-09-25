<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()->must_change_password) {
            if ($request->expectsJson()) {
                abort(403, 'A password change is required.');
            }

            return redirect()->route('admin.account.password.edit');
        }

        return $next($request);
    }
}
