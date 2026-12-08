<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCollege;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Department extends Model
{
    use BelongsToCollege, SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function hod(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'hod_employee_id');
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
