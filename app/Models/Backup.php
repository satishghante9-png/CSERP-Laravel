<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Backup extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'restored_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getHumanSizeAttribute(): string
    {
        $s = (float) $this->size; $u = ['B', 'KB', 'MB', 'GB']; $i = 0;
        while ($s >= 1024 && $i < 3) { $s /= 1024; $i++; }
        return round($s, 2).' '.$u[$i];
    }
}
