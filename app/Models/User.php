<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    public const ROLES = ['platform_admin', 'school_admin', 'head', 'deputy', 'teacher', 'case_manager', 'guardian', 'auditor'];

    protected $guarded = ['id', 'role', 'school_id', 'mfa_secret', 'mfa_confirmed_at', 'active'];

    protected $hidden = ['password', 'remember_token', 'mfa_secret'];

    protected $attributes = ['active' => true, 'locale' => 'en', 'must_change_password' => false, 'hide_names' => false];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'mfa_secret' => 'encrypted',
            'mfa_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
            'active' => 'boolean',
            'must_change_password' => 'boolean',
            'hide_names' => 'boolean',
        ];
    }

    /** @return BelongsTo<School, $this> */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function isRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isLeader(): bool
    {
        return $this->isRole('head', 'deputy');
    }

    public function needsMfa(): bool
    {
        return in_array($this->role, config('schoolpulse.mfa_roles'), true);
    }

    public function hasMfa(): bool
    {
        return $this->mfa_secret !== null && $this->mfa_confirmed_at !== null;
    }

    public function roleLabel(): string
    {
        return [
            'platform_admin' => 'Platform admin', 'school_admin' => 'School admin / DPO', 'head' => 'Head teacher',
            'deputy' => 'Deputy head', 'teacher' => 'Teacher', 'case_manager' => 'Counsellor / case manager',
            'guardian' => 'Guardian', 'auditor' => 'Auditor (read-only)',
        ][$this->role] ?? $this->role;
    }
}
