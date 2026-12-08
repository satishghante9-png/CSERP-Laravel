<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\College;
use App\Models\Course;
use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Full admission workflow through the web screens, each step by its own role. */
class AdmissionWorkflowTest extends TestCase
{
    protected function formData(array $overrides = []): array
    {
        $college = College::withoutGlobalScopes()->where('code', 'SCACS')->first();
        $course = Course::withoutGlobalScopes()->where('college_id', $college->id)->where('is_active', true)->first();
        $year = AcademicYear::withoutGlobalScopes()->where('college_id', $college->id)->where('is_current', true)->first();

        return array_merge([
            'course_id' => $course->id, 'academic_year_id' => $year->id,
            'first_name' => 'Ananya', 'last_name' => 'Kulkarni', 'gender' => 'female', 'dob' => '2007-05-14',
            'phone' => '9876501234', 'email' => 'ananya@example.com', 'category' => 'OBC', 'nationality' => 'Indian',
            'father_name' => 'Ramesh Kulkarni', 'address' => '12 MG Road', 'city' => 'Pune', 'state' => 'Maharashtra', 'pincode' => '411001',
            'previous_qualification' => 'HSC', 'percentage' => '78.5',
            'documents' => [
                'marksheet' => UploadedFile::fake()->create('marksheet.pdf', 120, 'application/pdf'),
                'aadhaar' => UploadedFile::fake()->create('aadhaar.pdf', 80, 'application/pdf'),
            ],
        ], $overrides);
    }

    public function test_application_to_admission_full_workflow(): void
    {
        Storage::fake('local');

        // 1. Admission officer registers the application with documents
        $this->loginAs('admission');
        $this->post(route('admissions.store'), $this->formData())->assertRedirect()->assertSessionHasNoErrors();
        $app = AdmissionApplication::where('phone', '9876501234')->latest('id')->firstOrFail();
        $this->assertSame('submitted', $app->status);
        $this->assertCount(2, $app->documents);
        foreach ($app->documents as $d) {
            Storage::disk('local')->assertExists($d->file_path);
        }

        // 2. Document officer rejects one document, then (after re-upload) approves all
        $this->loginAs('documents');
        $first = $app->documents()->first();
        $this->post(route('verification.documents.verify', $first), ['decision' => 'reject'])->assertSessionHasErrors('remarks');
        $this->post(route('verification.documents.verify', $first), ['decision' => 'reject', 'remarks' => 'Blurred scan'])->assertRedirect();
        $this->assertSame('documents_rejected', $app->fresh()->status);

        $this->loginAs('admission');
        $this->post(route('admissions.documents.upload', $app), ['document_type' => $first->document_type, 'file' => UploadedFile::fake()->create('clear.pdf', 100, 'application/pdf')])
            ->assertSessionHasNoErrors();

        $this->loginAs('documents');
        foreach ($app->fresh()->documents()->where('status', 'pending')->get() as $doc) {
            $this->post(route('verification.documents.verify', $doc), ['decision' => 'approve'])->assertRedirect();
        }
        $this->assertSame('documents_verified', $app->fresh()->status);

        // 3. Eligibility officer
        $this->loginAs('eligibility');
        $this->post(route('verification.eligibility.verify', $app), ['decision' => 'eligible', 'remarks' => 'Meets 45% criterion'])->assertRedirect();
        $this->assertSame('eligible', $app->fresh()->status);

        // 4. Principal approves
        $this->loginAs('principal');
        $this->post(route('verification.principal.decide', $app), ['decision' => 'approve'])->assertRedirect();
        $this->assertSame('approved', $app->fresh()->status);

        // 5. Admission officer confirms admission -> student created with unique numbers
        $this->loginAs('admission');
        $class = SchoolClass::where('course_id', $app->course_id)->first();
        $this->post(route('admissions.admit', $app), ['class_id' => $class?->id, 'admission_date' => now()->toDateString()])->assertRedirect();
        $app->refresh();
        $this->assertSame('admitted', $app->status);
        $student = Student::where('application_id', $app->id)->firstOrFail();
        $this->assertNotEmpty($student->admission_no);
        $this->assertNotEmpty($student->student_uid);
        $this->assertSame('Ananya', $student->first_name);
        $this->assertSame(1, Student::withoutGlobalScopes()->where('admission_no', $student->admission_no)->count());
        $this->assertTrue($student->documents()->count() >= 2, 'Verified documents copied to the student record');

        // The workflow history is recorded
        $this->assertGreaterThanOrEqual(4, \App\Models\DocumentVerification::where('application_id', $app->id)->count());
        $this->assertTrue(\App\Models\ActivityLog::where('module', 'admissions')->exists());
    }

    public function test_steps_cannot_be_skipped(): void
    {
        Storage::fake('local');
        $this->loginAs('admission');
        $this->post(route('admissions.store'), $this->formData(['phone' => '9876509999']))->assertSessionHasNoErrors();
        $app = AdmissionApplication::where('phone', '9876509999')->firstOrFail();

        // Principal cannot approve before documents and eligibility are verified
        $this->loginAs('principal');
        $this->post(route('verification.principal.decide', $app), ['decision' => 'approve']);
        $this->assertSame('submitted', $app->fresh()->status);

        // Cannot admit before approval
        $this->loginAs('admission');
        $this->post(route('admissions.admit', $app), ['admission_date' => now()->toDateString()]);
        $this->assertFalse(Student::where('application_id', $app->id)->exists());
    }

    public function test_invalid_application_is_rejected_with_messages(): void
    {
        $this->loginAs('admission');
        $this->post(route('admissions.store'), $this->formData(['phone' => '12345', 'pincode' => 'abc', 'percentage' => '150', 'documents' => []]))
            ->assertSessionHasErrors(['phone', 'pincode', 'percentage', 'documents.marksheet']);
    }

    public function test_dangerous_and_oversized_uploads_are_rejected(): void
    {
        Storage::fake('local');
        $this->loginAs('admission');
        $bad = $this->formData(['phone' => '9876508888']);
        $bad['documents']['marksheet'] = UploadedFile::fake()->create('shell.php', 10, 'text/x-php');
        $this->post(route('admissions.store'), $bad)->assertSessionHasErrors('documents.marksheet');

        $bad['documents']['marksheet'] = UploadedFile::fake()->create('renamed.pdf', 10, 'application/x-msdownload');
        $this->post(route('admissions.store'), $bad)->assertSessionHasErrors('documents.marksheet');

        $bad['documents']['marksheet'] = UploadedFile::fake()->create('huge.pdf', 6000, 'application/pdf');
        $this->post(route('admissions.store'), $bad)->assertSessionHasErrors('documents.marksheet');

        $this->assertFalse(AdmissionApplication::where('phone', '9876508888')->exists());
    }

    public function test_public_online_application_can_be_submitted(): void
    {
        Storage::fake('local');
        $college = College::withoutGlobalScopes()->where('code', 'SCACS')->first();
        $this->get(route('apply.form'))->assertOk();
        // a photo is mandatory for online applications
        $this->post(route('apply.submit'), $this->formData(['phone' => '9876507777', 'college_id' => $college->id, 'declaration' => '1']))->assertSessionHasErrors('photo');
        $resp = $this->post(route('apply.submit'), $this->formData(['phone' => '9876507777', 'college_id' => $college->id, 'declaration' => '1', 'photo' => UploadedFile::fake()->image('me.jpg', 300, 400)]));
        $resp->assertSessionHasNoErrors()->assertRedirect();
        $app = AdmissionApplication::withoutGlobalScopes()->where('phone', '9876507777')->firstOrFail();
        $this->assertSame('online', $app->mode);
    }
}
