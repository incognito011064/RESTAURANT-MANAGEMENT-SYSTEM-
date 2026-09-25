<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\AccessGuard;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('admin.roles.index', ['roles' => Role::with('permissions')->withCount('users')->orderBy('name')->get(), 'permissions' => Permission::orderBy('module')->orderBy('name')->get()]);
    }

    public function store(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $request->merge(['slug' => $request->input('slug') ?: Str::slug((string) $request->input('name'))]);
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'slug' => ['required', 'alpha_dash', 'max:100', 'unique:roles,slug'], 'description' => ['nullable', 'string', 'max:300'], 'permissions' => ['array'], 'permissions.*' => ['exists:permissions,id']]);
        AccessGuard::permissions($data['permissions'] ?? []);
        $role = Role::create(['name' => $data['name'], 'slug' => ($data['slug'] ?? null) ?: Str::slug($data['name']), 'description' => $data['description'] ?? '', 'is_system' => false]);
        $role->permissions()->sync($data['permissions'] ?? []);
        $logger->log('roles', 'created', 'Admin created role '.$role->name.'.');

        return back()->with('success', 'Role created.');
    }

    public function update(Request $request, Role $role, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80'], 'description' => ['nullable', 'string', 'max:300'], 'permissions' => ['array'], 'permissions.*' => ['exists:permissions,id']]);
        AccessGuard::role($role);
        AccessGuard::permissions($data['permissions'] ?? []);
        abort_if($role->slug === 'customer' && ! empty($data['permissions']), 422, 'Public registration must remain unprivileged.');
        $role->update(['name' => $data['name'], 'description' => $data['description'] ?? '']);
        $role->permissions()->sync($data['permissions'] ?? []);
        $logger->log('roles', 'updated', 'Admin updated role '.$role->name.'.');

        return back()->with('success', 'Role permissions updated.');
    }

    public function destroy(Role $role, ActivityLogger $logger): RedirectResponse
    {
        AccessGuard::role($role);
        abort_if(in_array($role->slug, ['super-admin', 'admin', 'manager', 'hr-payroll', 'employee', 'customer'], true) || $role->is_system, 422, 'System roles cannot be deleted.');
        abort_if($role->users()->exists(), 422, 'Move users to another role before deleting this role.');
        $role->delete();
        $logger->log('roles', 'deleted', 'Admin deleted a custom role.');

        return back()->with('success', 'Role deleted.');
    }

    public function permissionStore(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'slug' => ['required', 'regex:/^[a-z0-9]+(?:[._-][a-z0-9]+)*$/', 'max:120', 'unique:permissions,slug'], 'module' => ['required', 'string', 'max:60']]);
        Permission::create($data);
        $logger->log('permissions', 'created', 'Admin created permission '.$data['slug'].'.');

        return back()->with('success', 'Permission created.');
    }
}
