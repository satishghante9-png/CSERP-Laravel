<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCollege;
use App\Models\Concerns\HasFullName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class AdmissionApplication extends Model
{
    use BelongsToCollege, HasFullName, SoftDeletes;

    public const STATUSES = [
        'submitted' => ['Submitted - Documents Pending', 'secondary'],
        'documents_rejected' => ['Documents Rejected - Re-upload', 'danger'],
        'documents_verified' => ['Documents Verified', 'info'],
        'eligible' => ['Eligible - Awaiting Principal', 'primary'],
        'not_eligible' => ['Not Eligible', 'danger'],
        'approved' => ['Approved by Principal', 'success'],
        'rejected' => ['Rejected', 'danger'],
        'admitted' => ['Admitted', 'success'],
        'cancelled' => ['Cancelled', 'dark'],
    ];

    public const DOCUMENT_TYPES = [
        'photo' => 'Passport Photo',
        'marksheet' => 'Previous Marksheet',
        'leaving_certificate' => 'Leaving / Transfer Certificate',
        'aadhaar' => 'Aadhaar Card',
        'caste_certificate' => 'Caste Certificate',
        'income_certificate' => 'Income Certificate',
        'domicile' => 'Domicile Certificate',
        'migration' => 'Migration Certificate',
        'other' => 'Other Document',
    ];

    public const CATEGORIES = ['GENERAL', 'OBC', 'SC', 'ST', 'VJNT', 'SBC', 'EWS', 'OTHER'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['dob' => 'date', 'submitted_at' => 'datetime', 'percentage' => 'decimal:2', 'merit_score' => 'decimal:2'];
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status][0] ?? ucfirst($this->status);
    }

    public function statusColor(): string
    {
        return self::STATUSES[$this->status][1] ?? 'secondary';
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function campus(): BelongsTo
    {
        return $this->belongsTo(Campus::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(AdmissionDocument::class, 'application_id');
    }

    public function verifications(): HasMany
    {
        return $this->hasMany(DocumentVerification::class, 'application_id');
    }

    public function eligibility(): HasOne
    {
        return $this->hasOne(EligibilityRecord::class, 'application_id');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(AdmissionApproval::class, 'application_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** Latest (current) version of each uploaded document type. */
    public function currentDocuments()
    {
        return $this->documents->sortByDesc('version')->unique('document_type')->sortBy('document_type')->values();
    }
}
