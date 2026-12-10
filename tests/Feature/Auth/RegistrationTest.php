<?php

use App\Models\Organization;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register and wait for member approval', function () {
    (new \Database\Seeders\RolesAndPermissionsSeeder())->run();
    Organization::create(['name' => 'NFUH DMV']);

    $response = $this->post('/register', [
        'first_name' => 'Test',
        'last_name' => 'User',
        'email' => 'test@example.com',
        'phone' => '2405550101',
        'state_code' => 'MD',
        'join_date' => now()->toDateString(),
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('member.pending', absolute: false));

    // Self-registration creates a pending member record with the plain member role,
    // which holds no officer permissions (self-service access is inborn).
    $user = \App\Models\User::where('email', 'test@example.com')->firstOrFail();
    expect($user->hasRole('member'))->toBeTrue()
        ->and($user->isOfficer())->toBeFalse()
        ->and($user->member)->not->toBeNull()
        ->and($user->member->status)->toEqual('pending');
});
