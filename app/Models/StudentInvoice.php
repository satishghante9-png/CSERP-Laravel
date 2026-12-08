<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCollege;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class StudentInvoice extends Model
{
    use BelongsToCollege, SoftDeletes;

    public const STATUS_COLORS = ['unpaid' => 'danger', 'partial' => 'warning', 'paid' => 'success', 'cancelled' => 'dark'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['invoice_date' => 'date', 'due_date' => 'date'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function feeStructure(): BelongsTo
    {
        return $this->belongsTo(FeeStructure::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(StudentInvoiceItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function concessions(): HasMany
    {
        return $this->hasMany(Concession::class);
    }

    public function scholarships(): HasMany
    {
        return $this->hasMany(Scholarship::class);
    }

    public function statusColor(): string
    {
        return self::STATUS_COLORS[$this->status] ?? 'secondary';
    }

    /** Recalculate net, paid, balance and status from source records. */
    public function recalculate(): void
    {
        $this->concession_amount = (float) $this->concessions()->sum('amount');
        $this->scholarship_amount = (float) $this->scholarships()->where('applied_to_invoice', true)->sum('amount');
        $this->net_amount = max(0, round($this->gross_amount - $this->concession_amount - $this->scholarship_amount, 2));
        $this->paid_amount = (float) $this->payments()->where('status', 'success')->sum('amount');
        $this->balance_amount = round(max(0, $this->net_amount - $this->paid_amount), 2);
        if ($this->status !== 'cancelled') {
            $this->status = $this->balance_amount <= 0 ? 'paid' : ($this->paid_amount > 0 ? 'partial' : 'unpaid');
        }
        $this->save();
    }
}
