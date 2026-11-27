<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property Carbon $computed_at
 * @property Carbon|null $dismissed_at
 * @property array<string, int> $rule_params
 * @property list<string> $data_points
 */
class Flag extends Model
{
    use BelongsToSchool, HasPublicId;

    protected $table = 'flags';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['rule_params' => 'array', 'data_points' => 'array', 'computed_at' => 'datetime', 'dismissed_at' => 'datetime'];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
