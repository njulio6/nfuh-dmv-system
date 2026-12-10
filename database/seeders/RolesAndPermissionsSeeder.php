<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Module permission registry. One permission per module; the Roles &
     * Permissions screen is the single source of truth for grants.
     */
    public static array $permissions = [
        'members.manage',
        'njangi.manage',
        'savings.manage',
        'loans.manage',
        'attendance.manage',
        'reports.view',
        'settings.manage',
        'roles.manage',
        'tools.manage',
    ];

    /**
     * Legacy permission names removed by the rework (self-service is inborn,
     * module actions collapsed into one manage permission per module).
     */
    public static array $legacyPermissions = [
        'attendance.rsvp',
        'attendance.view_own',
        'attendance.view_all',
        'attendance.mark',
        'attendance.clear_records',
        'loans.apply',
        'loans.view_own',
        'loans.view_all',
        'loans.committee_review',
        'loans.approve',
        'loans.reject',
        'loans.disburse',
        'loans.manage_sub_statuses',
        'savings.deposit_request',
        'savings.withdraw_request',
        'savings.view_own',
        'savings.view_all',
        'savings.record_deposit',
        'savings.approve_withdrawal',
        'savings.disburse_withdrawal',
        'njangi.submit_payment',
        'njangi.view_own',
        'njangi.view_cycles',
        'njangi.audit_submissions',
        'njangi.manage_cycles',
        'njangi.disburse',
        'members.view',
        'governance.view_roles',
    ];

    /**
     * Default role to permission grants. The 'member' role intentionally has
     * no permissions: member portal self-service is inborn for approved users.
     */
    public static array $roleDefaults = [
        'member' => [],
        'General Secretary' => [
            'members.manage',
            'attendance.manage',
            'reports.view',
        ],
        'Loan Committee' => [
            'loans.manage',
            'reports.view',
        ],
        'Financial Secretary' => [
            'njangi.manage',
            'savings.manage',
            'loans.manage',
            'attendance.manage',
            'reports.view',
        ],
        'Treasurer' => [
            'njangi.manage',
            'savings.manage',
            'loans.manage',
            'reports.view',
        ],
        'admin' => self::ALL,
    ];

    public const ALL = 'ALL';

    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (self::$permissions as $permName) {
            Permission::firstOrCreate(['name' => $permName, 'guard_name' => 'web']);
        }

        // Drop legacy permissions (detach from every role first)
        foreach (self::$legacyPermissions as $permName) {
            $perm = Permission::where('name', $permName)->first();
            if ($perm) {
                Role::whereHas('permissions', fn ($q) => $q->where('permissions.id', $perm->id))
                    ->get()
                    ->each(fn (Role $role) => $role->revokePermissionTo($perm));
                $perm->delete();
            }
        }

        foreach (self::$roleDefaults as $roleName => $perms) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($perms === self::ALL ? Permission::all() : $perms);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
}
