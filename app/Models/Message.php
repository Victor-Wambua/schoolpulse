<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo,HasMany};

class Message extends Model
{
    use BelongsToSchool;
    protected $table = 'messages';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['sent_at'=>'datetime'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
