<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $left_on
 */
class Student extends Model
{
    use BelongsToSchool, HasPublicId;

    protected $guarded = ['id'];

    public function getNameAttribute(): string
    {
        return $this->first_name.' '.$this->last_name;
    }

    /** @return HasMany<Enrolment, $this> */
    public function enrolments(): HasMany
    {
        return $this->hasMany(Enrolment::class);
    }

    /** @return HasOne<Enrolment, $this> */
    public function currentEnrolment(): HasOne
    {
        return $this->hasOne(Enrolment::class)->latestOfMany('academic_year_id');
    }

    /** @return HasMany<GuardianLink, $this> */
    public function guardianLinks(): HasMany
    {
        return $this->hasMany(GuardianLink::class);
    }

    /** @return HasMany<Flag, $this> */
    public function flags(): HasMany
    {
        return $this->hasMany(Flag::class);
    }

    /** @return HasMany<Intervention, $this> */
    public function interventions(): HasMany
    {
        return $this->hasMany(Intervention::class);
    }

    /** @return HasMany<StudentNote, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(StudentNote::class);
    }

    /** @return HasMany<AttendanceRecord, $this> */
    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    /** @return HasMany<Mark, $this> */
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
