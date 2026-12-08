<?php

namespace App\Services;

use App\Models\AdmissionApplication;
use App\Models\AdmissionApproval;
use App\Models\AdmissionDocument;
use App\Models\DocumentVerification;
use App\Models\EligibilityRecord;
use App\Models\MeritList;
use App\Models\Student;
use App\Models\StudentAddress;
use App\Models\StudentDocument;
use App\Models\StudentEnrollment;
use App\Models\StudentHistory;
use App\Models\StudentParent;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Admission workflow:
 * submitted -> (document officer) documents_verified | documents_rejected (re-upload)
 * -> (eligibility officer) eligible | not_eligible -> (principal) approved | rejected
 * -> (admission officer) admitted [student + admission number created]; cancellation at any stage.
 */
class AdmissionService
{
    public function __construct(protected SequenceService $seq, protected FileUploadService $files) {}

    public function createApplication(array $data, string $mode, ?UploadedFile $photo = null, array $documents = []): AdmissionApplication
    {
        return DB::transaction(function () use ($data, $mode, $photo, $documents) {
            $collegeId = (int) $data['college_id'];
            $data['application_no'] = $this->seq->generate($collegeId, 'application', setting('application_no_format', 'APP/{CODE}/{YEAR}/{SEQ:5}', $collegeId));
            $data['mode'] = $mode;
            $data['status'] = 'submitted';
            $data['submitted_at'] = now();
            $data['merit_score'] = $data['merit_score'] ?? ($data['percentage'] ?? null);
            $data['created_by'] = auth()->id();
            if ($photo) {
                $data['photo'] = $this->files->storePrivate($photo, "admissions/{$collegeId}/photos")['path'];
            }
            $app = AdmissionApplication::withoutGlobalScopes()->create($data);
            foreach ($documents as $type => $file) {
                if ($file instanceof UploadedFile) {
                    $this->uploadDocument($app, $type, $file, false);
                }
            }
            ActivityLogger::log('admissions', 'create', "Application {$app->application_no} created ({$mode})", $app);

            return $app;
        });
    }

    public function uploadDocument(AdmissionApplication $app, string $type, UploadedFile $file, bool $log = true): AdmissionDocument
    {
        if (in_array($app->status, ['admitted', 'cancelled', 'rejected', 'not_eligible', 'eligible', 'approved'], true)) {
            throw ValidationException::withMessages(['document' => 'Documents cannot be changed for an application in status: '.$app->statusLabel()]);
        }
        $stored = $this->files->storePrivate($file, "admissions/{$app->college_id}/{$app->id}");
        $version = (int) AdmissionDocument::withoutGlobalScopes()->where('application_id', $app->id)->where('document_type', $type)->max('version') + 1;
        $doc = AdmissionDocument::withoutGlobalScopes()->create([
            'college_id' => $app->college_id,
            'application_id' => $app->id,
            'document_type' => $type,
            'original_name' => $stored['original_name'],
            'file_path' => $stored['path'],
            'mime_type' => $stored['mime_type'],
            'file_size' => $stored['file_size'],
            'version' => $version,
            'status' => 'pending',
            'uploaded_by' => auth()->id(),
        ]);
        if ($version > 1) {
            $this->history($app, 'document', 'reuploaded', "Re-uploaded {$type} (version {$version})", $doc);
        }
        // A re-upload (or an extra document) sends the application back to the verification queue
        if (in_array($app->status, ['documents_rejected', 'documents_verified'], true)) {
            $app->refresh()->load('documents');
            if ($app->currentDocuments()->where('status', 'rejected')->isEmpty()) {
                $app->update(['status' => 'submitted']);
            }
        }
        if ($log) {
            ActivityLogger::log('admissions', 'upload', "Document {$type} uploaded for {$app->application_no}", $app);
        }

        return $doc;
    }

    public function verifyDocument(AdmissionDocument $doc, bool $approve, ?string $remarks = null): AdmissionApplication
    {
        return DB::transaction(function () use ($doc, $approve, $remarks) {
            $app = AdmissionApplication::withoutGlobalScopes()->whereKey($doc->application_id)->lockForUpdate()->firstOrFail();
            if (! in_array($app->status, ['submitted', 'documents_rejected', 'documents_verified'], true)) {
                throw ValidationException::withMessages(['status' => 'Documents can only be verified before eligibility verification.']);
            }
            if (! $approve && ! $remarks) {
                throw ValidationException::withMessages(['remarks' => 'Rejection remarks are required.']);
            }
            $doc->update(['status' => $approve ? 'approved' : 'rejected', 'remarks' => $remarks, 'verified_by' => auth()->id(), 'verified_at' => now()]);
            $this->history($app, 'document', $approve ? 'approved' : 'rejected', $remarks ?? ucfirst(str_replace('_', ' ', $doc->document_type)).' approved', $doc);

            $current = $app->load('documents')->currentDocuments();
            if ($current->contains('status', 'rejected')) {
                $app->status = 'documents_rejected';
            } elseif ($current->isNotEmpty() && $current->every(fn ($d) => $d->status === 'approved')) {
                $app->status = 'documents_verified';
            } else {
                $app->status = 'submitted';
            }
            $app->save();
            ActivityLogger::log('documents', $approve ? 'approve' : 'reject', "Document {$doc->document_type} of {$app->application_no} ".($approve ? 'approved' : 'rejected'), $app);

            return $app;
        });
    }

    public function verifyEligibility(AdmissionApplication $app, bool $eligible, ?string $remarks = null): AdmissionApplication
    {
        if ($app->status !== 'documents_verified') {
            throw ValidationException::withMessages(['status' => 'Eligibility can be verified only after all documents are verified.']);
        }

        return DB::transaction(function () use ($app, $eligible, $remarks) {
            $course = $app->course()->withoutGlobalScopes()->first();
            EligibilityRecord::withoutGlobalScopes()->updateOrCreate(['application_id' => $app->id], [
                'college_id' => $app->college_id,
                'required_percentage' => $course?->min_eligibility_percent,
                'obtained_percentage' => $app->percentage,
                'is_eligible' => $eligible,
                'criteria' => 'Minimum '.($course?->min_eligibility_percent ?? 0).'% in '.($app->previous_qualification ?: 'qualifying examination'),
                'remarks' => $remarks,
                'verified_by' => auth()->id(),
                'verified_at' => now(),
            ]);
            $app->update(['status' => $eligible ? 'eligible' : 'not_eligible']);
            $this->history($app, 'eligibility', $eligible ? 'eligible' : 'not_eligible', $remarks ?? ($eligible ? 'Eligible' : 'Not eligible'));
            ActivityLogger::log('admissions', 'eligibility', "Eligibility for {$app->application_no}: ".($eligible ? 'eligible' : 'not eligible'), $app);

            return $app;
        });
    }

    public function principalDecision(AdmissionApplication $app, bool $approve, ?string $remarks = null): AdmissionApplication
    {
        if ($app->status !== 'eligible') {
            throw ValidationException::withMessages(['status' => 'Principal approval is possible only for eligible applications.']);
        }

        return DB::transaction(function () use ($app, $approve, $remarks) {
            AdmissionApproval::withoutGlobalScopes()->create([
                'college_id' => $app->college_id, 'application_id' => $app->id, 'stage' => 'principal',
                'decision' => $approve ? 'approved' : 'rejected', 'remarks' => $remarks, 'decided_by' => auth()->id(), 'decided_at' => now(),
            ]);
            $app->update(['status' => $approve ? 'approved' : 'rejected', 'remarks' => $remarks]);
            $this->history($app, 'principal', $approve ? 'approved' : 'rejected', $remarks ?? 'Principal decision');
            ActivityLogger::log('admissions', $approve ? 'approve' : 'reject', 'Principal '.($approve ? 'approved' : 'rejected')." {$app->application_no}", $app);

            return $app;
        });
    }

    /** Confirm admission: creates the student with a unique admission number and Student ID. */
    public function admit(AdmissionApplication $app, array $data = []): Student
    {
        return DB::transaction(function () use ($app, $data) {
            $app = AdmissionApplication::withoutGlobalScopes()->lockForUpdate()->findOrFail($app->id);
            if ($app->status !== 'approved') {
                throw ValidationException::withMessages(['status' => 'Only principal-approved applications can be admitted.']);
            }
            $cid = $app->college_id;
            $admissionNo = $this->seq->generate($cid, 'admission', setting('admission_no_format', '{CODE}/{YEAR}/{SEQ:4}', $cid));
            $uid = $this->seq->generate($cid, 'student_uid', setting('student_id_format', 'STU{CODE}{YY}{SEQ:5}', $cid));

            $student = Student::withoutGlobalScopes()->create([
                'college_id' => $cid,
                'campus_id' => $app->campus_id,
                'application_id' => $app->id,
                'admission_no' => $admissionNo,
                'student_uid' => $uid,
                'roll_no' => $data['roll_no'] ?? null,
                'first_name' => $app->first_name, 'middle_name' => $app->middle_name, 'last_name' => $app->last_name,
                'gender' => $app->gender, 'dob' => $app->dob, 'email' => $app->email, 'phone' => $app->phone,
                'aadhaar_no' => $app->aadhaar_no, 'category' => $app->category, 'religion' => $app->religion,
                'nationality' => $app->nationality, 'blood_group' => $app->blood_group, 'photo' => $app->photo,
                'course_id' => $app->course_id, 'academic_year_id' => $app->academic_year_id,
                'class_id' => $data['class_id'] ?? null, 'division_id' => $data['division_id'] ?? null,
                'admission_date' => $data['admission_date'] ?? now()->toDateString(), 'status' => 'active',
            ]);

            if ($app->address) {
                StudentAddress::create(['student_id' => $student->id, 'type' => 'permanent', 'address_line' => $app->address,
                    'city' => $app->city, 'state' => $app->state, 'pincode' => $app->pincode]);
            }
            if ($app->father_name) {
                StudentParent::create(['student_id' => $student->id, 'relation' => 'father', 'name' => $app->father_name,
                    'phone' => $app->guardian_phone, 'occupation' => $app->parent_occupation, 'annual_income' => $app->annual_income]);
            }
            if ($app->mother_name) {
                StudentParent::create(['student_id' => $student->id, 'relation' => 'mother', 'name' => $app->mother_name]);
            }
            foreach ($app->load('documents')->currentDocuments() as $doc) {
                StudentDocument::withoutGlobalScopes()->create([
                    'college_id' => $cid, 'student_id' => $student->id, 'document_type' => $doc->document_type,
                    'title' => AdmissionApplication::DOCUMENT_TYPES[$doc->document_type] ?? $doc->document_type,
                    'original_name' => $doc->original_name, 'file_path' => $doc->file_path, 'mime_type' => $doc->mime_type,
                    'file_size' => $doc->file_size, 'source' => 'admission', 'is_verified' => $doc->status === 'approved',
                    'uploaded_by' => $doc->uploaded_by,
                ]);
            }
            StudentEnrollment::withoutGlobalScopes()->create([
                'college_id' => $cid, 'student_id' => $student->id, 'academic_year_id' => $app->academic_year_id,
                'course_id' => $app->course_id, 'class_id' => $student->class_id, 'division_id' => $student->division_id,
                'roll_no' => $student->roll_no, 'status' => 'enrolled', 'enrolled_on' => $student->admission_date,
            ]);
            StudentHistory::create(['student_id' => $student->id, 'event' => 'admitted', 'description' => "Admitted with admission no {$admissionNo} from application {$app->application_no}", 'created_by' => auth()->id()]);
            AdmissionApproval::withoutGlobalScopes()->create(['college_id' => $cid, 'application_id' => $app->id, 'stage' => 'admission', 'decision' => 'admitted',
                'remarks' => "Admission No {$admissionNo}", 'decided_by' => auth()->id(), 'decided_at' => now()]);
            $app->update(['status' => 'admitted', 'student_id' => $student->id]);
            ActivityLogger::log('admissions', 'admit', "Application {$app->application_no} admitted as {$admissionNo}", $student);

            return $student;
        });
    }

    public function cancel(AdmissionApplication $app, string $reason): AdmissionApplication
    {
        if ($app->status === 'cancelled') {
            throw ValidationException::withMessages(['status' => 'Application is already cancelled.']);
        }

        return DB::transaction(function () use ($app, $reason) {
            AdmissionApproval::withoutGlobalScopes()->create(['college_id' => $app->college_id, 'application_id' => $app->id, 'stage' => 'cancellation',
                'decision' => 'cancelled', 'remarks' => $reason, 'decided_by' => auth()->id(), 'decided_at' => now()]);
            if ($app->student_id && ($student = Student::withoutGlobalScopes()->find($app->student_id))) {
                $student->update(['status' => 'cancelled']);
                StudentHistory::create(['student_id' => $student->id, 'event' => 'cancelled', 'description' => 'Admission cancelled: '.$reason, 'created_by' => auth()->id()]);
            }
            $app->update(['status' => 'cancelled', 'remarks' => $reason]);
            ActivityLogger::log('admissions', 'cancel', "Admission {$app->application_no} cancelled: {$reason}", $app);

            return $app;
        });
    }

    public function generateMeritList(int $collegeId, int $yearId, int $courseId, string $name): MeritList
    {
        return DB::transaction(function () use ($collegeId, $yearId, $courseId, $name) {
            $list = MeritList::withoutGlobalScopes()->create(['college_id' => $collegeId, 'academic_year_id' => $yearId, 'course_id' => $courseId,
                'name' => $name, 'criteria' => 'merit_score', 'generated_by' => auth()->id()]);
            $apps = AdmissionApplication::withoutGlobalScopes()->where('college_id', $collegeId)->where('academic_year_id', $yearId)
                ->where('course_id', $courseId)->whereIn('status', ['documents_verified', 'eligible', 'approved', 'admitted'])
                ->orderByDesc('merit_score')->orderByDesc('percentage')->orderBy('dob')->get();
            foreach ($apps as $i => $a) {
                $list->entries()->create(['application_id' => $a->id, 'rank' => $i + 1, 'score' => $a->merit_score ?? $a->percentage]);
            }
            ActivityLogger::log('admissions', 'merit_list', "Merit list '{$name}' generated with {$apps->count()} applicants", $list, [], $collegeId);

            return $list;
        });
    }

    protected function history(AdmissionApplication $app, string $stage, string $status, ?string $remarks, ?AdmissionDocument $doc = null): void
    {
        DocumentVerification::withoutGlobalScopes()->create([
            'college_id' => $app->college_id, 'application_id' => $app->id, 'admission_document_id' => $doc?->id,
            'stage' => $stage, 'status' => $status, 'remarks' => $remarks ? mb_substr($remarks, 0, 500) : null, 'verified_by' => auth()->id(),
        ]);
    }
}
