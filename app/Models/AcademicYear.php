<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class AcademicYear extends Model
{
    use BelongsToSchool;

    protected $table = 'academic_years';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['current' => 'boolean'];
    }
}
