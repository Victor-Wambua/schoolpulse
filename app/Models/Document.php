<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use App\Models\Concerns\HasPublicId;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    use BelongsToSchool, HasPublicId;
    protected $table = 'documents';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['restricted'=>'boolean'];
    }
}
