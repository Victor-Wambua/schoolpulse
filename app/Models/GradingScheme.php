<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/**
 * @property array<int, array{label: string, min: float|int, weight: float|int, description?: string}> $bands
 */
class GradingScheme extends Model
{
    use BelongsToSchool;

    protected $table = 'grading_schemes';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['bands' => 'array', 'is_example' => 'boolean', 'current' => 'boolean'];
    }
}
