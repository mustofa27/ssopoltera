<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Support\AuditLogger;
use App\Support\RolePermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $roles = Role::query()
            ->withCount('users')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($innerQuery) use ($search) {
                    $innerQuery
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->orderBy('is_system', 'desc')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('roles.index', compact('roles', 'search'));
    }

    public function create(): View
    {
        $permissions = RolePermissions::all();

        return view('roles.create', compact('permissions'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:roles,name'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', 'unique:roles,slug'],
            'description' => ['nullable', 'string'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(RolePermissions::all())],
        ]);

        $role = Role::create([
            'name' => $validated['name'],
            'slug' => $validated['slug'] ?? Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
            'permissions' => array_values(array_unique($validated['permissions'] ?? [])),
            'is_system' => false,
        ]);

        AuditLogger::log(
            event: 'role.management',
            action: 'created',
            request: $request,
            targetType: Role::class,
            targetId: $role->id,
            targetLabel: $role->slug,
            metadata: ['permissions' => $role->permissions]
        );

        return redirect()->route('roles.edit', $role)->with('success', 'Role created successfully.');
    }

    public function edit(Role $role): View
    {
        $permissions = RolePermissions::all();

        return view('roles.edit', compact('role', 'permissions'));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $slugRules = $role->is_system
            ? ['nullable', 'string', 'max:255']
            : ['required', 'string', 'max:255', 'alpha_dash', 'unique:roles,slug,'.$role->id];

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:roles,name,'.$role->id],
            'slug' => $slugRules,
            'description' => ['nullable', 'string'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(RolePermissions::all())],
        ]);

        $permissions = array_values(array_unique($validated['permissions'] ?? []));

        if ($role->is_system && $role->slug === 'super-admin') {
            $missingCore = array_diff(RolePermissions::superAdminRequired(), $permissions);

            if (! empty($missingCore)) {
                return back()
                    ->withInput()
                    ->withErrors(['permissions' => 'Super Admin must retain core administrative permissions ('.implode(', ', RolePermissions::superAdminRequired()).').']);
            }
        }

        $role->update([
            'name' => $validated['name'],
            'slug' => $role->is_system ? $role->slug : $validated['slug'],
            'description' => $validated['description'] ?? null,
            'permissions' => $permissions,
        ]);

        AuditLogger::log(
            event: 'role.management',
            action: 'updated',
            request: $request,
            targetType: Role::class,
            targetId: $role->id,
            targetLabel: $role->slug,
            metadata: ['permissions' => $role->permissions]
        );

        return redirect()->route('roles.index')->with('success', 'Role updated successfully.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->is_system) {
            AuditLogger::log(
                event: 'role.management',
                action: 'delete_blocked',
                request: request(),
                targetType: Role::class,
                targetId: $role->id,
                targetLabel: $role->slug,
                metadata: ['reason' => 'system_role']
            );

            return redirect()->route('roles.index')->with('error', 'System roles cannot be deleted.');
        }

        $roleLabel = $role->slug;
        $roleId = $role->id;

        $role->users()->detach();
        $role->applications()->detach();
        $role->delete();

        AuditLogger::log(
            event: 'role.management',
            action: 'deleted',
            request: request(),
            targetType: Role::class,
            targetId: $roleId,
            targetLabel: $roleLabel
        );

        return redirect()->route('roles.index')->with('success', 'Role deleted successfully.');
    }
}
