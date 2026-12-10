<?php

use App\Models\Member;
use App\Models\NjangiCycle;
use App\Models\NjangiCycleMember;
use App\Models\NjangiSession;
use App\Models\NjangiSessionBeneficiary;
use App\Models\Organization;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Walkthrough item 9: the member group filter on the attendance desk.
 * Builds one cycle with two enrolled members plus one member outside the cycle,
 * and marks only the first enrolled member as this session's beneficiary.
 */
function createMemberFilterContext(): array
{
    (new RolesAndPermissionsSeeder())->run();

    $org = Organization::firstOrCreate(['name' => 'NFUH DMV Org']);

    $cycle = NjangiCycle::create([
        'organization_id' => $org->id,
        'name' => '2026 Yearly Cycle',
        'year' => 2026,
        'status' => 'active',
    ]);

    $session = NjangiSession::create([
        'organization_id' => $org->id,
        'njangi_cycle_id' => $cycle->id,
        'session_number' => 3,
        'session_date' => Carbon::now('America/New_York')->toDateString(),
        'title' => 'December Assembly',
        'status' => 'open',
        'check_in_opens_at' => '17:00:00',
        'check_in_closes_at' => '21:00:00',
        'check_in_timezone' => 'America/New_York',
    ]);

    $admin = User::factory()->create(['organization_id' => $org->id]);
    $admin->assignRole('admin');

    $makeMember = function (string $code, string $first) use ($org) {
        $user = User::factory()->create(['organization_id' => $org->id]);

        return Member::create([
            'organization_id' => $org->id,
            'user_id' => $user->id,
            'member_code' => $code,
            'first_name' => $first,
            'last_name' => 'Nfuh',
            'phone' => '240555' . substr($code, -3),
            'status' => 'active',
            'participates_in_njangi' => true,
        ]);
    };

    $enrolledBeneficiary = $makeMember('MEM-901', 'Beneficked');
    $enrolledPlain = $makeMember('MEM-902', 'Enrolledonly');
    $outsideCycle = $makeMember('MEM-903', 'Outsider');

    $cycleMemberA = NjangiCycleMember::create([
        'njangi_cycle_id' => $cycle->id,
        'member_id' => $enrolledBeneficiary->id,
        'benefit_order' => 1,
        'subscription_amount' => 5000,
        'is_active' => true,
        'status' => 'active',
    ]);

    NjangiCycleMember::create([
        'njangi_cycle_id' => $cycle->id,
        'member_id' => $enrolledPlain->id,
        'benefit_order' => 2,
        'subscription_amount' => 5000,
        'is_active' => true,
        'status' => 'active',
    ]);

    NjangiSessionBeneficiary::create([
        'organization_id' => $org->id,
        'njangi_session_id' => $session->id,
        'njangi_cycle_member_id' => $cycleMemberA->id,
        'beneficiary_slot' => 1,
        'benefit_order' => 1,
    ]);

    return [$org, $cycle, $session, $admin, $enrolledBeneficiary, $enrolledPlain, $outsideCycle];
}

test('the member group filter renders through the shared dropdown component', function () {
    [, , , $admin] = createMemberFilterContext();

    $html = $this->actingAs($admin)->get(route('attendance.desk'))->assertOk()->getContent();

    // A styled native select still opens the operating system option list, which is
    // why the desk uses the app x-dropdown primitive with a hidden form input.
    expect(substr_count($html, '<select'))->toBe(0);
    expect($html)->toContain('name="member_filter"');
    expect($html)->toContain('name="attendance_filter"');
    expect($html)->toContain('All Members');
    expect($html)->toContain('Cycle Members');
    expect($html)->toContain('Beneficiaries');
    // Both filter blocks are built from the shared x-dropdown primitive, whose trigger
    // label is resolved from the option list. The timezone picker uses different markup,
    // so exactly two occurrences means the two filters and nothing else.
    expect(substr_count($html, 'options.find(o => o.v === filter)'))->toBe(2);
    expect(substr_count($html, 'All Verification Status'))->toBeGreaterThan(0);
    expect(substr_count($html, '<option'))->toBe(0);
});

test('the cycle members option hides members outside the session cycle', function () {
    [, , , $admin, $enrolledBeneficiary, $enrolledPlain, $outsideCycle] = createMemberFilterContext();

    $response = $this->actingAs($admin)->get(route('attendance.desk', ['member_filter' => 'cycle']));

    $response->assertOk()
        ->assertSee($enrolledBeneficiary->first_name)
        ->assertSee($enrolledPlain->first_name)
        ->assertDontSee($outsideCycle->first_name);
});

test('the beneficiaries option keeps only the member benefiting from this session', function () {
    [, , , $admin, $enrolledBeneficiary, $enrolledPlain, $outsideCycle] = createMemberFilterContext();

    $response = $this->actingAs($admin)->get(route('attendance.desk', ['member_filter' => 'beneficiaries']));

    $response->assertOk()
        ->assertSee($enrolledBeneficiary->first_name)
        ->assertDontSee($enrolledPlain->first_name)
        ->assertDontSee($outsideCycle->first_name);
});

test('an unknown member filter value falls back to the full list', function () {
    [, , , $admin, $enrolledBeneficiary, $enrolledPlain, $outsideCycle] = createMemberFilterContext();

    $response = $this->actingAs($admin)->get(route('attendance.desk', ['member_filter' => 'garbage']));

    $response->assertOk()
        ->assertSee($enrolledBeneficiary->first_name)
        ->assertSee($enrolledPlain->first_name)
        ->assertSee($outsideCycle->first_name);
});
