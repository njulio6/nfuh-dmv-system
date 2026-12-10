<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\Organization;
use App\Models\User;
use App\Services\Member\MemberCodeGenerator;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request, MemberCodeGenerator $generator): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'phone' => ['required', 'string', 'max:50'],
            'state_code' => ['required', Rule::in(['MD', 'VA', 'DC'])],
            'join_date' => ['required', 'date'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $organization = Organization::first();
        if (!$organization) {
            throw ValidationException::withMessages([
                'email' => 'The system is not set up yet. Please contact the administrator.',
            ]);
        }

        $user = DB::transaction(function () use ($validated, $organization, $generator) {
            $user = User::create([
                'name' => $validated['first_name'] . ' ' . $validated['last_name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'organization_id' => $organization->id,
            ]);

            $user->assignRole('member');

            Member::create([
                'user_id' => $user->id,
                'organization_id' => $organization->id,
                'member_code' => $generator->generate($validated['state_code'], $validated['join_date']),
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'phone' => $validated['phone'],
                'status' => 'pending',
                'state_code' => $validated['state_code'],
                'join_date' => $validated['join_date'],
                'participates_in_njangi' => true,
                'participates_in_savings' => true,
            ]);

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);

        return redirect()->route('member.pending');
    }
}
