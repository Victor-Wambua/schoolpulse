<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Student extends Model
{
    use BelongsToSchool, HasPublicId;

    protected $guarded = ['id'];

    public function getNameAttribute(): string
    {
        return $this->first_name.' '.$this->last_name;
    }

    public function enrolments(): HasMany
    {
        return $this->hasMany(Enrolment::class);
    }

    public function currentEnrolment(): HasOne
    {
        return $this->hasOne(Enrolment::class)->latestOfMany('academic_year_id');
    }

    public function guardianLinks(): HasMany
    {
        return $this->hasMany(GuardianLink::class);
    }

    public function flags(): HasMany
    {
        return $this->hasMany(Flag::class);
    }

    public function interventions(): HasMany
    {
        return $this->hasMany(Intervention::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(StudentNote::class);
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function marks(): HasMany
    {
        return $this->hasMany(Mark::class);
    }

    /** Label safe for lists: admission number when the user chose to hide names. */
    public function label(?User $u = null): string
    {
        return ($u && $u->hide_names) ? $this->admission_no : $this->name;
    }

    protected function casts(): array
    {
        return ['left_on' => 'date:Y-m-d', 'legal_hold' => 'boolean'];
    }
}
