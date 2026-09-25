<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::with('role')->when($request->filled('search'), fn ($query) => $query->where('name', 'like', '%'.$request->string('search').'%')->orWhere('email', 'like', '%'.$request->string('search').'%'))->latest()->paginate(15)->withQueryString();
        return view('admin.users.index', ['users' => $users, 'roles' => Role::orderBy('name')->get()]);
    }

    public function store(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:150', 'unique:users,email'], 'password' => ['required', 'min:12'], 'role_id' => ['required', 'exists:roles,id']]);
        \App\Services\AccessGuard::role(Role::findOrFail($data['role_id']));
        $user = User::create($data + ['password' => Hash::make($data['password']), 'status' => 'active', 'must_change_password' => true]);
        $logger->log('users', 'created', 'Admin created user '.$user->email.'.');
        return back()->with('success', 'User created. They must change the temporary password on first login.');
    }

    public function update(Request $request, User $user, ActivityLogger $logger): RedirectResponse
    {
        abort_if($user->is(auth()->user()) && $request->input('status') === 'inactive', 422, 'You cannot deactivate your own account.');
        $data = $request->validate(['role_id' => ['required', 'exists:roles,id'], 'status' => ['required', 'in:active,inactive']]);
        \App\Services\AccessGuard::role($user->role);
        \App\Services\AccessGuard::role(Role::findOrFail($data['role_id']));
        $user->update($data);
        $logger->log('users', 'updated', 'Admin updated access for '.$user->email.'.');
        return back()->with('success', 'User access updated.');
    }

    public function resetPassword(Request $request, User $user, ActivityLogger $logger): RedirectResponse
    {
        \App\Services\AccessGuard::role($user->role);
        $data = $request->validate(['password' => ['required', 'min:12', 'confirmed']]);
        $user->update(['password' => Hash::make($data['password']), 'must_change_password' => true]);
        $user->setRememberToken(\Illuminate\Support\Str::random(60));
        $user->save();
        $logger->log('users', 'password_reset', 'Admin reset the password for '.$user->email.'.');
        return back()->with('success', 'Temporary password set.');
    }

    public function destroy(User $user, ActivityLogger $logger): RedirectResponse
    {
        abort_if($user->is(auth()->user()), 422, 'You cannot delete your own account.');
        \App\Services\AccessGuard::role($user->role);
        $email = $user->email;
        $user->delete();
        $logger->log('users', 'deleted', 'Admin deleted user '.$email.'.');
        return back()->with('success', 'User deleted.');
    }
}
