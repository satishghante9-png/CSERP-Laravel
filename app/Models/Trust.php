<?php

namespace App\Models;

use App\Support\Tenancy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Trust extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected static function booted(): void
    {
        static::addGlobalScope('access', function (Builder $b) {
            $user = Tenancy::user();
            if ($user && ! $user->isSuperAdmin()) {
                $b->where('trusts.id', $user->trust_id ?: ($user->college?->trust_id ?? 0));
            }
        });
    }

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function colleges(): HasMany
    {
        return $this->hasMany(College::class);
    }
}
