<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class GradingScheme extends Model
{
    use BelongsToSchool;
    protected $table = 'grading_schemes';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['bands'=>'array','is_example'=>'boolean','current'=>'boolean'];
    }
}
