<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $date
 */
class AttendanceRecord extends Model
{
    use BelongsToSchool;

    protected $table = 'attendance_records';

    protected $guarded = ['id'];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['date' => 'date:Y-m-d'];
    }
}
