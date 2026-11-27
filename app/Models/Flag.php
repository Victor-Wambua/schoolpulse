<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo,HasMany};

class Flag extends Model
{
    use BelongsToSchool, HasPublicId;
    protected $table = 'flags';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['rule_params'=>'array','data_points'=>'array','computed_at'=>'datetime','dismissed_at'=>'datetime'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
