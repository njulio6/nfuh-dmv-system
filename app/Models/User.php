<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    /**
     * The full officer module permission set. A user holding any of these
     * is treated as an officer (Roles & Permissions screen is the source of truth).
     */
    public const OFFICER_PERMISSIONS = [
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

    public function isOfficer(): bool
    {
        foreach (self::OFFICER_PERMISSIONS as $permission) {
            if ($this->can($permission)) {
                return true;
            }
        }

        return false;
    }

    public function member(): HasOne
    {
        return $this->hasOne(Member::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * Get the user's primary officer / executive role name for display.
     * Excludes the generic 'member' role so dual-role users show their true executive duty.
     */
    public function getOfficerRoleNameAttribute(): string
    {
        // 1. Check Spatie roles excluding generic 'member'
        $officerRole = $this->roles->first(fn($r) => strtolower($r->name) !== 'member');
        if ($officerRole) {
            return $officerRole->name === 'admin' ? 'Administrator' : $officerRole->name;
        }

        // 2. Check Member model roles
        $member = \App\Support\MemberResolver::fromUser($this);
        if ($member && $member->roles->isNotEmpty()) {
            return $member->roles->first()->name;
        }

        // 3. Fallbacks
        if ($this->hasRole('admin')) {
            return 'Administrator';
        }

        return 'Executive Officer';
    }
    /**
     * The attributes that are mass assignable.
     */
  protected $fillable = [
    'name',
    'email',
    'password',
    'organization_id',
];

    /**
     * The attributes that should be hidden for serialization.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}