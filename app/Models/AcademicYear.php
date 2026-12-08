<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCollege;
use Illuminate\Database\Eloquent\Model;

class AcademicYear extends Model
{
    use BelongsToCollege;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_current' => 'boolean',
        ];
    }

    public static function currentFor(?int $collegeId): ?self
    {
        return static::withoutGlobalScopes()->where('college_id', $collegeId)->orderByDesc('is_current')->orderByDesc('start_date')->first();
    }
}
