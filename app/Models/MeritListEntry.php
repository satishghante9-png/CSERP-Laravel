<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MeritListEntry extends Model
{
    protected $guarded = ['id'];

    public function meritList(): BelongsTo
    {
        return $this->belongsTo(MeritList::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(AdmissionApplication::class, 'application_id');
    }
}
