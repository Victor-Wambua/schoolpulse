<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class ImportRun extends Model
{
    use BelongsToSchool;
    protected $table = 'import_runs';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['report'=>'encrypted:array','applied'=>'boolean'];
    }
}
