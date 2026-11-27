<?php

namespace App\Models\Concerns;

use App\Models\Scopes\SchoolScope;
use App\Models\School;
use App\Support\Tenant;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Single query-scope layer for multi-tenancy. Every tenant table uses this trait. */
trait BelongsToSchool
{
    public static function bootBelongsToSchool(): void
    {
        static::addGlobalScope(new SchoolScope);
        static::creating(function ($model) {
            $tenant = Tenant::id();
            if ($model->school_id === null) {
                if ($tenant === null) {
                    throw new \LogicException('No tenant context; refusing to create '.class_basename($model));
                }
                $model->school_id = $tenant;
            } elseif ($tenant !== null && (int) $model->school_id !== $tenant) {
                throw new \LogicException('Cross-tenant write refused for '.class_basename($model));
            }
        });
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
