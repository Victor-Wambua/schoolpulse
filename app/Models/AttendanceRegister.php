<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo,HasMany};

class AttendanceRegister extends Model
{
    use BelongsToSchool;
    protected $table = 'attendance_registers';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['date'=>'date:Y-m-d','submitted_at'=>'datetime'];
    }

    public function records(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class, 'attendance_register_id');
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'school_class_id');
    }
}
