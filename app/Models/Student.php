<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCollege;
use App\Models\Concerns\HasFullName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use BelongsToCollege, HasFullName, SoftDeletes;

    public const STATUSES = ['active' => 'success', 'passed_out' => 'info', 'left' => 'secondary', 'cancelled' => 'dark', 'suspended' => 'danger'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['dob' => 'date', 'admission_date' => 'date'];
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(AdmissionApplication::class, 'application_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function division(): BelongsTo
    {
        return $this->belongsTo(Division::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(StudentAddress::class);
    }

    public function permanentAddress(): HasOne
    {
        return $this->hasOne(StudentAddress::class)->where('type', 'permanent');
    }

    public function parents(): HasMany
    {
        return $this->hasMany(StudentParent::class);
    }

    public function father(): HasOne
    {
        return $this->hasOne(StudentParent::class)->where('relation', 'father');
    }

    public function mother(): HasOne
    {
        return $this->hasOne(StudentParent::class)->where('relation', 'mother');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(StudentEnrollment::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(StudentHistory::class)->latest();
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(StudentInvoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(Result::class);
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function statusColor(): string
    {
        return self::STATUSES[$this->status] ?? 'secondary';
    }

    public function attendancePercent(): ?float
    {
        $total = $this->attendanceRecords()->count();
        if (! $total) {
            return null;
        }
        $present = $this->attendanceRecords()->whereIn('status', ['present', 'late'])->count();

        return round($present * 100 / $total, 1);
    }
}
