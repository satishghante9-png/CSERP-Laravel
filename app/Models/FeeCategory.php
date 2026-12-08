<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCollege;
use Illuminate\Database\Eloquent\Model;

class FeeCategory extends Model
{
    use BelongsToCollege;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_refundable' => 'boolean',
        ];
    }
}
