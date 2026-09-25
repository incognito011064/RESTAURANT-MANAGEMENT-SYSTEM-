<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = Auth::user();

        if (! $user) {
            return redirect()->route('admin.login');
        }

        if ($user->status !== 'active' || $user->role?->slug === 'customer' || ! Gate::forUser($user)->allows('permission', $permission)) {
            abort(403, 'You do not have permission to access this area.');
        }

        return $next($request);
    }
}
