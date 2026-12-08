<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCollege;
use Illuminate\Database\Eloquent\Model;

class AccountHead extends Model
{
    use BelongsToCollege;

    protected $guarded = ['id'];
}
