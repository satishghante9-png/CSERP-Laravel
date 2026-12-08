<?php

namespace App\Models\Concerns;

use App\Models\College;
use App\Support\Tenancy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Restricts every query on the model to the colleges the logged-in user may access
 * and stamps new records with the active college.
 */
trait BelongsToCollege
{
    public static function bootBelongsToCollege(): void
    {
        static::addGlobalScope('college', function (Builder $builder) {
            $ids = Tenancy::scopeIds();
            if ($ids !== null) {
                $builder->whereIn($builder->getModel()->getTable().'.college_id', $ids);
            }
        });

        static::creating(function ($model) {
            if (empty($model->college_id) && ($id = Tenancy::activeCollegeId())) {
                $model->college_id = $id;
            }
        });
    }

    public function college(): BelongsTo
    {
        return $this->belongsTo(College::class);
    }
}
