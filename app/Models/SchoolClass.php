<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo,HasMany};

class SchoolClass extends Model
{
    use BelongsToSchool;
    protected $table = 'school_classes';

    protected $guarded = ['id'];

    public function enrolments(): HasMany
    {
        return $this->hasMany(Enrolment::class);
    }

    public function classTeachers(): HasMany
    {
        return $this->hasMany(ClassTeacher::class);
    }
}
