<?php

namespace App\Models\Scopes;

use App\Support\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

final class SchoolScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $id = Tenant::id();
        if ($id === null) {
            $builder->whereRaw('1 = 0');

            return;
        }
        $builder->where($model->getTable().'.school_id', $id);
    }
}
