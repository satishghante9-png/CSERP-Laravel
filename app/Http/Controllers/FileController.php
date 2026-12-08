<?php

namespace App\Http\Controllers;

use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\Employee;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Storage;

/**
 * Serves confidential files from private storage only after permission and
 * college checks (route-model binding already applies the college scope).
 */
class FileController extends Controller
{
    protected function serve(?string $path, string $name, bool $inline = true)
    {
        abort_unless($path && Storage::disk('local')->exists($path), 404, 'File not found.');
        $mime = Storage::disk('local')->mimeType($path) ?: 'application/octet-stream';
        $headers = ['Content-Type' => $mime, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'];
        $disposition = $inline && (str_starts_with($mime, 'image/') || $mime === 'application/pdf') ? 'inline' : 'attachment';

        return response()->file(Storage::disk('local')->path($path), $headers + ['Content-Disposition' => $disposition.'; filename="'.addslashes($name).'"']);
    }

    protected function canSeeAdmission(): bool
    {
        return auth()->user()->hasAnyPermission(['admissions.view', 'admissions.manage', 'documents.verify', 'eligibility.verify', 'admissions.approve']);
    }

    protected function canSeeStudent(Student $student): bool
    {
        $u = auth()->user();

        return $u->hasAnyPermission(['students.documents', 'students.manage', 'students.view']) || (int) $u->student_id === (int) $student->id;
    }

    public function admissionDocument(AdmissionDocument $document)
    {
        abort_unless($this->canSeeAdmission(), 403);
        ActivityLogger::log('documents', 'view', "Viewed admission document #{$document->id} ({$document->document_type})", $document);

        return $this->serve($document->file_path, $document->original_name, ! request()->boolean('download'));
    }

    public function studentDocument(StudentDocument $document)
    {
        $student = Student::findOrFail($document->student_id);
        abort_unless(auth()->user()->hasAnyPermission(['students.documents', 'students.manage']) || (int) auth()->user()->student_id === (int) $student->id, 403);
        ActivityLogger::log('documents', 'view', "Viewed student document #{$document->id} of {$student->admission_no}", $document);

        return $this->serve($document->file_path, $document->original_name, ! request()->boolean('download'));
    }

    public function applicationPhoto(AdmissionApplication $admission)
    {
        abort_unless($this->canSeeAdmission(), 403);

        return $this->serve($admission->photo, 'photo.jpg');
    }

    public function studentPhoto(Student $student)
    {
        abort_unless($this->canSeeStudent($student), 403);

        return $this->serve($student->photo, 'photo.jpg');
    }

    public function employeePhoto(Employee $employee)
    {
        abort_unless(auth()->user()->hasAnyPermission(['hr.view', 'hr.manage']) || (int) auth()->user()->employee_id === (int) $employee->id, 403);

        return $this->serve($employee->photo, 'photo.jpg');
    }
}
