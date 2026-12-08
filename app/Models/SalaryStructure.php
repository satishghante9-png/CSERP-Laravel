<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCollege;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalaryStructure extends Model
{
    use BelongsToCollege;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'effective_from' => 'date',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function grossMonthly(): float
    {
        return (float) $this->basic + $this->hra + $this->da + $this->ta + $this->other_allowances;
    }

    public function totalDeductions(): float
    {
        return (float) $this->pf + $this->professional_tax + $this->tds + $this->other_deductions;
    }
}
