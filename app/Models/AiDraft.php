<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo,HasMany};

class AiDraft extends Model
{
    use BelongsToSchool, HasPublicId;
    protected $table = 'ai_drafts';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['sources'=>'array','accepted_at'=>'datetime'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
