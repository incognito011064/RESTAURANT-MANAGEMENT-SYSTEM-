<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app()->environment('production') && ! $request->isSecure()) {
            // Reject credentials sent over HTTP; redirect only safe navigation requests.
            abort_unless($request->isMethodSafe(), 400, 'HTTPS is required.');

            return redirect()->secure($request->getRequestUri(), 308);
        }

        return $next($request);
    }
}
