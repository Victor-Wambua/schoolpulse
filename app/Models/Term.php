<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo,HasMany};

class Term extends Model
{
    use BelongsToSchool;
    protected $table = 'terms';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['starts_on'=>'date:Y-m-d','ends_on'=>'date:Y-m-d'];
    }

    public function year(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'academic_year_id');
    }
}
