<?php

namespace App\Models\Concerns;

trait HasFullName
{
    public function getFullNameAttribute(): string
    {
        return trim(preg_replace('/\s+/', ' ', ($this->first_name ?? '').' '.($this->middle_name ?? '').' '.($this->last_name ?? '')));
    }
}
