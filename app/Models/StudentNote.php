<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo,HasMany};

class StudentNote extends Model
{
    use BelongsToSchool, HasPublicId;
    protected $table = 'student_notes';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['body'=>'encrypted','restricted'=>'boolean'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
