<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoleRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::where('guard_name', 'web')
            ->withCount(['users', 'permissions'])
            ->orderBy('name')
            ->get();

        return view('admin.roles.index', [
            'roles' => $roles,
            'protectedRoles' => config('permissions.protected_roles'),
        ]);
    }

    public function create(): View
    {
        return view('admin.roles.create', [
            'permissionGroups' => $this->permissionGroups(),
        ]);
    }

    public function store(RoleRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data): void {
            $role = Role::create([
                'name' => $data['name'],
                'guard_name' => 'web',
            ]);

            $permissions = Permission::whereIn('name', $data['permissions'] ?? [])
                ->where('guard_name', 'web')
                ->get();

            $role->syncPermissions($permissions);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('admin.roles.index')
            ->with('success', __('Role created successfully.'));
    }

    public function edit(Role $role): View
    {
        abort_if($role->name === 'super-admin', 403);

        return view('admin.roles.edit', [
            'role' => $role->load('permissions'),
            'isProtected' => in_array($role->name, config('permissions.protected_roles'), true),
            'permissionGroups' => $this->permissionGroups(),
        ]);
    }

    public function update(RoleRequest $request, Role $role): RedirectResponse
    {
        abort_if($role->name === 'super-admin', 403);

        $data = $request->validated();
        $isProtected = in_array($role->name, config('permissions.protected_roles'), true);

        DB::transaction(function () use ($role, $data, $isProtected): void {
            if (! $isProtected && isset($data['name'])) {
                $role->update(['name' => $data['name']]);
            }

            $permissions = Permission::whereIn('name', $data['permissions'] ?? [])
                ->where('guard_name', 'web')
                ->get();

            $role->syncPermissions($permissions);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('admin.roles.index')
            ->with('success', __('Role updated successfully.'));
    }

    public function destroy(Role $role): RedirectResponse
    {
        abort_if(in_array($role->name, config('permissions.protected_roles'), true), 403);

        if ($role->users()->exists()) {
            return back()->with('error', __('Cannot delete a role that is still assigned to users.'));
        }

        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()->route('admin.roles.index')
            ->with('success', __('Role deleted successfully.'));
    }

    /**
     * Group configured permissions by prefix for the Blade form.
     *
     * @return Collection<string, array{label: string, items: array<string, string>}>
     */
    private function permissionGroups(): Collection
    {
        $groupLabels = config('permissions.groups', []);
        $grouped = [];

        foreach (config('permissions.permissions', []) as $key => $label) {
            $prefix = Str::before($key, '.');
            $grouped[$prefix]['label'] ??= $groupLabels[$prefix] ?? ucfirst($prefix);
            $grouped[$prefix]['items'][$key] = $label;
        }

        return collect($grouped);
    }
}
