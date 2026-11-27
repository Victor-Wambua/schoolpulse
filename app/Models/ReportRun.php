<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class ReportRun extends Model
{
    use BelongsToSchool;

    protected $table = 'report_runs';

    protected $guarded = ['id'];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['params' => 'array', 'created_at' => 'datetime'];
    }
}
