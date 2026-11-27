<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo,HasMany};

class InterventionAction extends Model
{
    use BelongsToSchool;
    protected $table = 'intervention_actions';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['body'=>'encrypted'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
