<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class SubjectAssignment extends Model
{
    use BelongsToSchool;

    protected $table = 'subject_assignments';

    protected $guarded = ['id'];

    public $timestamps = false;
}
