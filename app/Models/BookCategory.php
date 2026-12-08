<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCollege;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BookCategory extends Model
{
    use BelongsToCollege;

    protected $guarded = ['id'];

    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }
}
