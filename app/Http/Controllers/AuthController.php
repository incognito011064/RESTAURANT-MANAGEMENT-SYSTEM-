<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function login(LoginRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $credentials = $request->validated();

        $credentials = ['email' => $credentials['email'], 'password' => $credentials['password'], 'status' => 'active'];
        // The assigned database role determines access on both login endpoints.
        $credentials[] = fn ($query) => $query->whereHas('role', fn ($role) => $role
            ->where('slug', 'customer')
            ->orWhereHas('permissions', fn ($permission) => $permission->where('slug', 'dashboard.view')));

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return redirect()->route('login')->withInput($request->only('email', 'remember'))->withErrors(['email' => 'Those credentials do not match our records.']);
        }

        $request->session()->regenerate();
        $request->session()->forget('url.intended');
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        $request->session()->put('auth.version', $user->auth_version);
        $user->update(['last_login_at' => now()]);
        $logger->log('auth', 'login', $user->name.' signed in.');

        if ($user->must_change_password) {
            return redirect()->route('admin.account.password.edit');
        }

        if (! $user->hasPermission('dashboard.view')) {
            return redirect()->route('home');
        }

        return redirect()->route('admin.dashboard');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', 'min:12', 'max:128'],
        ]);
        $customerRole = Role::where('slug', 'customer')->firstOrFail();
        $user = User::create($data + ['role_id' => $customerRole->id, 'status' => 'active']);
        Auth::login($user);
        $request->session()->regenerate();

        $request->session()->put('auth.version', $user->auth_version);

        return redirect()->route('home')->with('success', 'Your Restfood account is ready.');
    }

    public function logout(Request $request, ActivityLogger $logger): RedirectResponse
    {
        if (Auth::check()) {
            $logger->log('auth', 'logout', Auth::user()->name.' signed out.');
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function editPassword(): View
    {
        return view('auth.password');
    }

    public function updatePassword(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'confirmed', 'min:12', 'max:128'],
        ]);
        $user = $request->user();
        $user->update(['password' => Hash::make($data['password']), 'must_change_password' => false]);
        $user->setRememberToken(\Illuminate\Support\Str::random(60));
        $user->save();
        $request->session()->regenerate();
        $request->session()->put('password_hash_web', $user->getAuthPassword());
        $request->session()->put('auth.version', $user->auth_version);
        $logger->log('users', 'password_updated', $user->name.' changed their password.');

        return redirect()->route($user->hasPermission('dashboard.view') ? 'admin.dashboard' : 'home')->with('success', 'Your password has been updated.');
    }
}
