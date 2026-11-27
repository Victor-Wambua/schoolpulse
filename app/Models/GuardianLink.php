<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo,HasMany};

class GuardianLink extends Model
{
    use BelongsToSchool;
    protected $table = 'guardian_student';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['verified_at'=>'datetime','consent_notify'=>'boolean','consent_sms'=>'boolean','consent_results'=>'boolean','consent_plan'=>'boolean'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
