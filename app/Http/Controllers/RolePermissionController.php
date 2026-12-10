<?php

namespace App\Http\Controllers;

use App\Models\Member;
use App\Models\MemberRole;
use App\Models\Setting;
use App\Models\User;
use App\Services\RoleComplianceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionController extends Controller
{
    protected RoleComplianceService $complianceService;

    public function __construct(RoleComplianceService $complianceService)
    {
        $this->complianceService = $complianceService;
    }

    /**
     * Display Roles & Permissions Matrix and User Role Assignments.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->can('roles.manage')) {
            abort(403, 'Unauthorized action. Only administrators can manage roles and permissions.');
        }

        // Fetch all roles with their assigned permissions
        $roles = Role::with('permissions')->get();

        // Fetch all permissions grouped by domain module
        $allPermissions = Permission::orderBy('name')->get();
        $permissionsByModule = $allPermissions->groupBy(function ($perm) {
            $parts = explode('.', $perm->name);
            return ucfirst($parts[0] ?? 'General');
        });

        // Query users with their roles and linked member profiles
        $usersQuery = User::with(['roles', 'member.rank'])
            ->orderBy('name');

        if ($request->filled('search')) {
            $search = $request->search;
            $usersQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhereHas('member', function ($mq) use ($search) {
                      $mq->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('member_code', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->filled('role_filter')) {
            $roleFilter = $request->role_filter;
            $usersQuery->whereHas('roles', function ($q) use ($roleFilter) {
                $q->where('name', $roleFilter);
            });
        }

        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [5, 10, 20, 30, 50])) {
            $perPage = 10;
        }

        $users = $usersQuery->paginate($perPage)->withQueryString();
        $totalUsersCount = User::count();

        $conflictRules = RoleComplianceService::getConflictRules();
        $permissionMeta = RoleComplianceService::getPermissionDefinitions();
        $roleDefinitions = RoleComplianceService::getRoleDefinitions();
        $appSettings = Setting::first();

        return view('admin.roles.index', compact(
            'roles',
            'allPermissions',
            'permissionsByModule',
            'users',
            'conflictRules',
            'permissionMeta',
            'roleDefinitions',
            'totalUsersCount',
            'perPage',
            'appSettings'
        ));
    }

    /**
     * Update permissions assigned to a role.
     */
    public function updateRolePermissions(Request $request, Role $role)
    {
        $user = Auth::user();
        if (!$user || !$user->can('roles.manage')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,name',
        ]);

        $role->syncPermissions($request->permissions ?? []);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('admin.roles.index', ['tab' => 'matrix', 'role' => $role->name])->with('success', "Permissions for role '{$role->name}' updated successfully.");
    }

    /**
     * Create a custom role so new officer profiles can be built without touching code.
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->can('roles.manage')) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z][A-Za-z0-9 _-]*$/', 'unique:' . Role::class],
        ], [
            'name.regex' => 'A role name must start with a letter and may only contain letters, numbers, spaces, hyphens and underscores.',
        ]);

        $role = Role::create(['name' => $validated['name'], 'guard_name' => 'web']);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('admin.roles.index', ['tab' => 'matrix', 'role' => $role->name])
            ->with('success', "Role '{$role->name}' created. Tick the modules it should manage and save.");
    }

    /**
     * Delete a role. Protected system roles and roles still attached to a user are kept
     * so that nobody is silently stripped of access or locked out.
     */
    public function destroy(Role $role)
    {
        $user = Auth::user();
        if (!$user || !$user->can('roles.manage')) {
            abort(403, 'Unauthorized action.');
        }

        if (in_array($role->name, ['admin', 'member'], true)) {
            return redirect()->route('admin.roles.index', ['tab' => 'matrix'])
                ->with('error', "The '{$role->name}' role is required by the system and cannot be deleted.");
        }

        if ($role->users()->exists()) {
            return redirect()->route('admin.roles.index', ['tab' => 'matrix', 'role' => $role->name])
                ->with('error', "Role '{$role->name}' is still assigned to at least one user. Reassign those users first.");
        }

        $role->syncPermissions([]);
        $role->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        return redirect()->route('admin.roles.index', ['tab' => 'matrix'])
            ->with('success', "Role '{$role->name}' deleted. Use Sync Defaults to restore a standard role if needed.");
    }

    /**
     * Assign or update roles for a user with Segregation of Duties advisory validation.
     */
    public function assignUserRoles(Request $request, User $user)
    {
        $admin = Auth::user();
        if (!$admin || !$admin->can('roles.manage')) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'roles' => 'nullable|array',
            'roles.*' => 'exists:roles,name',
            'confirm_override' => 'nullable|boolean',
        ]);

        $proposedRoles = $request->roles ?? [];

        // Check for segregation of duties conflicts
        $compliance = $this->complianceService->checkRoleConflicts($user, $proposedRoles);

        if ($compliance['has_conflict'] && !$request->boolean('confirm_override')) {
            return redirect()->route('admin.roles.index', ['tab' => 'users'])->with([
                'compliance_warning' => true,
                'target_user_id' => $user->id,
                'target_user_name' => $user->name,
                'proposed_roles' => $proposedRoles,
                'conflicts' => $compliance['conflicts'],
                'warning_message' => $compliance['warning_message'],
            ]);
        }

        // Sync Spatie roles
        $user->syncRoles($proposedRoles);
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Also sync legacy MemberRole records for backwards-compatibility if linked
        $linkedMember = \App\Support\MemberResolver::fromUser($user);
        if ($linkedMember) {
            $legacyRoleIds = MemberRole::whereIn('name', $proposedRoles)->pluck('id');
            $linkedMember->roles()->sync($legacyRoleIds);
        }

        $msg = "Roles for user '{$user->name}' updated successfully.";
        if ($compliance['has_conflict']) {
            $msg .= " (Note: Segregation of Duties advisory warning acknowledged by Administrator).";
        }

        return redirect()->route('admin.roles.index', ['tab' => 'users'])->with('success', $msg);
    }

    /**
     * Reset the standard system roles to the default module permission matrix.
     * Creates the 9 module permissions, removes legacy ones and re-grants the
     * baseline roles. Custom roles and user-to-role assignments are preserved.
     */
    public function syncDefaultRolesAndPermissions(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->can('roles.manage')) {
            abort(403, 'Unauthorized action. Only administrators can synchronize roles and permissions.');
        }

        $seeder = new \Database\Seeders\RolesAndPermissionsSeeder();
        $seeder->run();

        return redirect()->route('admin.roles.index', ['tab' => 'matrix'])
            ->with('success', 'Roles and permissions synchronized to the standard module matrix. Legacy permissions removed, baseline role grants reset. Custom roles and user assignments were preserved.');
    }
}
