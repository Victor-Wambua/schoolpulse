<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo,HasMany};

class Intervention extends Model
{
    use BelongsToSchool, HasPublicId;
    protected $table = 'interventions';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['review_on'=>'date:Y-m-d','closed_at'=>'datetime','share_with_guardian'=>'boolean','last_reminded_at'=>'datetime'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function actions(): HasMany
    {
        return $this->hasMany(InterventionAction::class);
    }

    public function isOverdue(): bool
    {
        return $this->status === 'open' && $this->review_on->lt(today());
    }
}
