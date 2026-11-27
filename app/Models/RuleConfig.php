<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

/**
 * @property array<string, int> $params
 */
class RuleConfig extends Model
{
    use BelongsToSchool;

    protected $table = 'rule_configs';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['params' => 'array', 'enabled' => 'boolean', 'current' => 'boolean', 'is_example' => 'boolean'];
    }
}
