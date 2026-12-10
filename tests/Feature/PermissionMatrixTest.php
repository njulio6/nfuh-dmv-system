<?php

use App\Models\Member;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    (new RolesAndPermissionsSeeder())->run();
});

/**
 * Officer screens grouped by the single module permission that guards them.
 */
function matrixScreens(): array
{
    return [
        'members.manage' => ['members.index', 'titles.index'],
        'njangi.manage' => ['njangi-cycles.index', 'njangi-submissions.index', 'njangi-contributions.index'],
        'attendance.manage' => ['attendance.desk'],
        'savings.manage' => ['savings.index', 'savings.requests', 'savings.withdrawal-requests', 'savings.transactions'],
        'loans.manage' => ['loans.index', 'loans.sub-statuses', 'loans.repayment-requests'],
        'settings.manage' => ['settings.edit'],
        'roles.manage' => ['admin.roles.index'],
        'tools.manage' => ['admin.tools'],
    ];
}

/**
 * The nav URLs that must only appear for a role that holds the matching module permission.
 */
function matrixNavLinks(): array
{
    $links = [];
    foreach (matrixScreens() as $permission => $routes) {
        foreach ($routes as $route) {
            $links[$permission][] = route($route);
        }
    }

    return $links;
}

function matrixRole(string $roleName): User
{
    $user = User::factory()->create();
    $user->syncRoles([$roleName]);

    return $user;
}

test('the seeder grants each standard role exactly its agreed module permissions', function () {
    $agreed = [
        'admin' => ['members.manage', 'njangi.manage', 'attendance.manage', 'savings.manage', 'loans.manage', 'settings.manage', 'roles.manage', 'tools.manage', 'reports.view'],
        'General Secretary' => ['members.manage', 'attendance.manage', 'reports.view'],
        'Financial Secretary' => ['njangi.manage', 'attendance.manage', 'savings.manage', 'loans.manage', 'reports.view'],
        'Treasurer' => ['njangi.manage', 'savings.manage', 'loans.manage', 'reports.view'],
        'Loan Committee' => ['loans.manage', 'reports.view'],
        'member' => [],
    ];

    foreach ($agreed as $role => $permissions) {
        $granted = Role::findByName($role)->permissions()->pluck('name')->all();
        expect(collect($granted)->sort()->values()->all())
            ->toBe(collect($permissions)->sort()->values()->all(), "grants for {$role}");
    }
});

test('every standard role reaches exactly its permitted module screens and is blocked from the rest', function () {
    $grants = [
        'admin' => ['members.manage', 'njangi.manage', 'attendance.manage', 'savings.manage', 'loans.manage', 'settings.manage', 'roles.manage', 'tools.manage'],
        'General Secretary' => ['members.manage', 'attendance.manage'],
        'Financial Secretary' => ['njangi.manage', 'attendance.manage', 'savings.manage', 'loans.manage'],
        'Treasurer' => ['njangi.manage', 'savings.manage', 'loans.manage'],
        'Loan Committee' => ['loans.manage'],
    ];

    foreach ($grants as $role => $permissions) {
        $user = matrixRole($role);

        foreach (matrixScreens() as $permission => $routes) {
            foreach ($routes as $route) {
                $response = $this->actingAs($user)->get(route($route));
                $allowed = in_array($permission, $permissions, true);

                if ($allowed) {
                    $response->assertStatus(200);
                } else {
                    $response->assertStatus(403);
                }
            }
        }
    }
});

test('a plain member is blocked from every officer screen and sees no officer navigation', function () {
    $org = Organization::firstOrCreate(['name' => 'NFUH DMV'], ['code' => 'NFUH-DMV', 'status' => 'active']);
    $user = matrixRole('member');
    Member::create([
        'organization_id' => $org->id,
        'user_id' => $user->id,
        'member_code' => 'MEM90001',
        'first_name' => 'Plain',
        'last_name' => 'Member',
        'email' => $user->email,
        'phone' => '2405550001',
        'status' => 'active',
        'participates_in_savings' => true,
        'participates_in_njangi' => true,
    ]);

    foreach (matrixScreens() as $routes) {
        foreach ($routes as $route) {
            $this->actingAs($user)->get(route($route))->assertStatus(403);
        }
    }

    $dashboard = $this->actingAs($user)->get(route('dashboard'));
    $dashboard->assertStatus(200);
    foreach (matrixNavLinks() as $urls) {
        foreach ($urls as $url) {
            $dashboard->assertDontSee($url, false);
        }
    }
});

test('navigation exposes exactly the permitted modules for every standard role', function () {
    $grants = [
        'admin' => ['members.manage', 'njangi.manage', 'attendance.manage', 'savings.manage', 'loans.manage', 'settings.manage', 'roles.manage', 'tools.manage'],
        'General Secretary' => ['members.manage', 'attendance.manage'],
        'Financial Secretary' => ['njangi.manage', 'attendance.manage', 'savings.manage', 'loans.manage'],
        'Treasurer' => ['njangi.manage', 'savings.manage', 'loans.manage'],
        'Loan Committee' => ['loans.manage'],
    ];

    foreach ($grants as $role => $permissions) {
        $user = matrixRole($role);
        $dashboard = $this->actingAs($user)->get(route('dashboard'));
        $dashboard->assertStatus(200);

        foreach (matrixNavLinks() as $permission => $urls) {
            foreach ($urls as $url) {
                if (in_array($permission, $permissions, true)) {
                    $dashboard->assertSee($url, false);
                } else {
                    $dashboard->assertDontSee($url, false);
                }
            }
        }
    }
});

test('the withdrawal approval queue link is permission driven in the mobile menu', function () {
    $withdrawals = route('savings.withdrawal-requests');

    // Holds loans.manage but not savings.manage: no withdrawals entry anywhere.
    $loanCommittee = matrixRole('Loan Committee');
    $this->actingAs($loanCommittee)->get(route('dashboard'))
        ->assertStatus(200)
        ->assertDontSee($withdrawals, false);

    // Treasurer holds savings.manage, so the entry appears with the rest of the Savings group.
    $treasurer = matrixRole('Treasurer');
    $this->actingAs($treasurer)->get(route('dashboard'))
        ->assertStatus(200)
        ->assertSee($withdrawals, false)
        ->assertSee(route('savings.transactions'), false);

    // Widening a role from the Roles screen changes the menu without a code change.
    $auditor = Role::create(['name' => 'Cash Officer', 'guard_name' => 'web']);
    $auditor->syncPermissions(['savings.manage']);
    $auditorUser = matrixRole('Cash Officer');
    $this->actingAs($auditorUser)->get(route('dashboard'))
        ->assertSee($withdrawals, false)
        ->assertSee(route('savings.index'), false)
        ->assertDontSee(route('loans.repayment-requests'), false)
        ->assertDontSee(route('members.index'), false);

    // Add a second module to the same custom role: the loans group appears, members stays away.
    $auditor->syncPermissions(['savings.manage', 'loans.manage']);
    app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

    $this->actingAs($auditorUser->fresh())->get(route('dashboard'))
        ->assertSee($withdrawals, false)
        ->assertSee(route('savings.transactions'), false)
        ->assertSee(route('loans.repayment-requests'), false)
        ->assertDontSee(route('members.index'), false);
});

test('reports.view is a read-across grant that unlocks exports but no admin screen', function () {
    $auditor = Role::create(['name' => 'Auditor', 'guard_name' => 'web']);
    $auditor->syncPermissions(['reports.view']);
    $user = matrixRole('Auditor');

    foreach (['reports.export.loans', 'reports.export.savings', 'reports.export.njangi', 'reports.export.attendance'] as $export) {
        $this->actingAs($user)->get(route($export))->assertSuccessful();
    }

    foreach (matrixScreens() as $routes) {
        foreach ($routes as $route) {
            $this->actingAs($user)->get(route($route))->assertStatus(403);
        }
    }

    $dashboard = $this->actingAs($user)->get(route('dashboard'));
    $dashboard->assertStatus(200)->assertSee(route('dashboard'), false);
    foreach (matrixNavLinks() as $urls) {
        foreach ($urls as $url) {
            $dashboard->assertDontSee($url, false);
        }
    }
});

test('the withdrawal queue link and badge render in both the desktop sidebar and the mobile drawer', function () {
    $org = Organization::firstOrCreate(['name' => 'NFUH DMV'], ['code' => 'NFUH-DMV', 'status' => 'active']);
    $treasurer = matrixRole('Treasurer');
    $member = Member::create([
        'organization_id' => $org->id,
        'user_id' => $treasurer->id,
        'member_code' => 'MEM90002',
        'first_name' => 'Agnes',
        'last_name' => 'Ndzi',
        'email' => $treasurer->email,
        'phone' => '2405550002',
        'status' => 'active',
        'participates_in_savings' => true,
        'participates_in_njangi' => false,
    ]);

    foreach (['pending', 'approved'] as $status) {
        \App\Models\SavingsWithdrawalRequest::create([
            'member_id' => $member->id,
            'organization_id' => $org->id,
            'gross_amount' => 200.00,
            'fee_rate' => 2.00,
            'fee_amount' => 4.00,
            'net_amount' => 196.00,
            'payout_method' => 'zelle',
            'payout_details' => 'zelle@member.com',
            'status' => $status,
        ]);
    }

    $html = $this->actingAs($treasurer)->get(route('dashboard'))->getContent();

    // Plain nav href only: the dashboard queue cards link with a ?status= query.
    $needle = 'href="' . route('savings.withdrawal-requests') . '"';
    $positions = [];
    for ($i = strpos($html, $needle); $i !== false; $i = strpos($html, $needle, $i + 1)) {
        $positions[] = $i;
    }

    expect($positions)->toHaveCount(2, 'withdrawals nav link should appear once per menu');
    expect(substr_count($html, 'Switch Portal View'))->toBe(1);

    foreach ($positions as $index => $position) {
        // The desktop badge prints the count on its own line, the mobile one inline.
        preg_match('/>\s*(\d+)\s*</', substr($html, $position, 3000), $badge);
        expect($badge[1] ?? 'none')->toBe('2', "badge count missing in menu #{$index}");
    }

    $loanCommittee = matrixRole('Loan Committee');
    $otherHtml = $this->actingAs($loanCommittee)->get(route('dashboard'))->getContent();
    expect(substr_count($otherHtml, $needle))->toBe(0);
});

test('matrix screen explains in plain language what each permission grants', function () {
    $admin = matrixRole('admin');
    $html = $this->actingAs($admin)
        ->get(route('admin.roles.index', ['tab' => 'matrix']))
        ->assertOk()
        ->getContent();

    $definitions = \App\Services\RoleComplianceService::getPermissionDefinitions();
    expect(array_keys($definitions))->toHaveCount(9);

    foreach ($definitions as $name => $meta) {
        expect($html)->toContain(e($meta['label']));
        expect($html)->toContain(e($meta['description']));
        expect($meta['unlocks'])->not->toBeEmpty();
        foreach ($meta['unlocks'] as $unlocked) {
            expect($html)->toContain(e($unlocked));
        }
    }

    // The view renders one matrix block per role, hidden with x-show, so every
    // role contributes a full copy of the nine explanations.
    $blocks = \Spatie\Permission\Models\Role::count();
    expect(substr_count($html, 'Unlocks:'))->toBe(9 * $blocks);
    expect(substr_count($html, 'High privilege'))->toBe(3 * $blocks);
    expect($html)->toContain('Rules that apply whatever you tick');

    // Role switcher stays folded: two pills plus the active one, the rest in a dropdown.
    expect(substr_count($html, "x-show=\"primaryRoleNames.includes("))->toBe($blocks);
    expect(substr_count($html, 'x-show="overflowRoles.length > 0"'))->toBe(1);
    expect(substr_count($html, 'x-for="r in overflowRoles"'))->toBe(1);
    expect($html)->toContain('rolePillLimit: 2');
});
