<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class ClassTeacher extends Model
{
    use BelongsToSchool;

    protected $table = 'class_teachers';

    protected $guarded = ['id'];

    public $timestamps = false;
}
