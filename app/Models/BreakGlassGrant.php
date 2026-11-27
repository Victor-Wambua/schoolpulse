<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;

class BreakGlassGrant extends Model
{
    use BelongsToSchool;

    protected $table = 'break_glass_grants';

    protected $guarded = ['id'];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['expires_at' => 'datetime'];
    }
}
