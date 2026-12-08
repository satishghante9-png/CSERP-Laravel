<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\Campus;
use App\Models\Course;
use App\Models\Division;
use App\Models\Role;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentDocument;
use App\Models\StudentEnrollment;
use App\Models\StudentHistory;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\ExportService;
use App\Services\FileUploadService;
use App\Services\SequenceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $students = $this->filtered($request)->with(['course', 'schoolClass', 'division'])
            ->orderBy('first_name')->paginate($this->perPage())->withQueryString();

        return view('students.index', [
            'students' => $students,
            'courses' => Course::orderBy('name')->get(),
            'classes' => SchoolClass::with('academicYear')->orderBy('name')->get(),
        ]);
    }

    protected function filtered(Request $request)
    {
        return Student::query()
            ->when($request->filled('q'), fn ($x) => $x->where(fn ($w) => $w->where('first_name', 'like', "%{$request->q}%")->orWhere('last_name', 'like', "%{$request->q}%")
                ->orWhere('admission_no', 'like', "%{$request->q}%")->orWhere('student_uid', 'like', "%{$request->q}%")->orWhere('phone', 'like', "%{$request->q}%")))
            ->when($request->filled('course_id'), fn ($x) => $x->where('course_id', $request->course_id))
            ->when($request->filled('class_id'), fn ($x) => $x->where('class_id', $request->class_id))
            ->when($request->filled('category'), fn ($x) => $x->where('category', $request->category))
            ->when($request->filled('gender'), fn ($x) => $x->where('gender', $request->gender))
            ->where('status', $request->input('status', 'active'));
    }

    /** JSON search used by fee collection, library and certificates. */
    public function search(Request $request)
    {
        $q = trim((string) $request->query('q'));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        return response()->json(Student::with('course:id,code')->where(fn ($w) => $w->where('first_name', 'like', "%{$q}%")->orWhere('last_name', 'like', "%{$q}%")
            ->orWhere('admission_no', 'like', "%{$q}%")->orWhere('student_uid', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%"))
            ->limit(15)->get()->map(fn ($s) => ['id' => $s->id, 'label' => "{$s->full_name} – {$s->admission_no} ({$s->course?->code})"]));
    }

    public function create()
    {
        return view('students.form', $this->formData(new Student(['nationality' => 'Indian', 'category' => 'GENERAL', 'admission_date' => now()])));
    }

    public function store(Request $request, SequenceService $seq, FileUploadService $files)
    {
        $cid = $this->collegeId();
        $data = $this->validated($request, $cid);
        $student = DB::transaction(function () use ($data, $cid, $seq, $request, $files) {
            $s = new Student($this->studentFields($data));
            $s->college_id = $cid;
            $s->admission_no = $seq->generate($cid, 'admission', setting('admission_no_format', '{CODE}/{YEAR}/{SEQ:4}', $cid));
            $s->student_uid = $seq->generate($cid, 'student_uid', setting('student_id_format', 'STU{CODE}{YY}{SEQ:5}', $cid));
            $s->status = 'active';
            if ($request->hasFile('photo')) {
                $s->photo = $files->storePrivate($request->file('photo'), "students/{$cid}/photos")['path'];
            }
            $s->save();
            $this->saveRelations($s, $data);
            StudentEnrollment::create(['college_id' => $cid, 'student_id' => $s->id, 'academic_year_id' => $s->academic_year_id, 'course_id' => $s->course_id,
                'class_id' => $s->class_id, 'division_id' => $s->division_id, 'roll_no' => $s->roll_no, 'status' => 'enrolled', 'enrolled_on' => $s->admission_date]);
            StudentHistory::create(['student_id' => $s->id, 'event' => 'registered', 'description' => "Student registered directly with admission no {$s->admission_no}", 'created_by' => auth()->id()]);

            return $s;
        });
        ActivityLogger::log('students', 'create', "Student {$student->admission_no} registered", $student);

        return redirect()->route('students.show', $student)->with('success', "Student registered. Admission No: {$student->admission_no}");
    }

    public function show(Student $student)
    {
        $student->load(['course', 'schoolClass', 'division', 'academicYear', 'campus', 'addresses', 'parents', 'documents.uploader', 'enrollments.academicYear',
            'enrollments.schoolClass', 'enrollments.division', 'histories.creator', 'invoices' => fn ($q) => $q->latest(), 'payments.receipt', 'results.examination',
            'certificates.type', 'user', 'application']);
        $attendance = $student->attendanceRecords()->selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status');

        return view('students.show', [
            's' => $student, 'attendance' => $attendance,
            'years' => AcademicYear::orderByDesc('start_date')->get(), 'classes' => SchoolClass::where('course_id', $student->course_id)->orderBy('year_no')->get(),
            'semesters' => Semester::where('course_id', $student->course_id)->orderBy('number')->get(),
        ]);
    }

    public function edit(Student $student)
    {
        return view('students.form', $this->formData($student->load(['addresses', 'parents'])));
    }

    public function update(Request $request, Student $student, FileUploadService $files)
    {
        $data = $this->validated($request, $student->college_id);
        DB::transaction(function () use ($student, $data, $request, $files) {
            $student->fill($this->studentFields($data));
            if ($request->hasFile('photo')) {
                $student->photo = $files->storePrivate($request->file('photo'), "students/{$student->college_id}/photos")['path'];
            }
            $changes = $student->getDirty();
            $student->save();
            $this->saveRelations($student, $data);
            if (array_intersect(array_keys($changes), ['course_id', 'class_id', 'division_id', 'roll_no'])) {
                StudentHistory::create(['student_id' => $student->id, 'event' => 'updated', 'description' => 'Academic details changed: '.implode(', ', array_keys($changes)), 'created_by' => auth()->id()]);
            }
        });
        ActivityLogger::log('students', 'update', "Student {$student->admission_no} updated", $student);

        return redirect()->route('students.show', $student)->with('success', 'Student updated.');
    }

    public function destroy(Student $student)
    {
        abort_if($student->payments()->where('status', 'success')->exists(), 422, 'Students with fee payments cannot be deleted. Change the status to Left / Cancelled instead.');
        $student->delete();
        ActivityLogger::log('students', 'delete', "Student {$student->admission_no} deleted", $student);

        return redirect()->route('students.index')->with('success', 'Student deleted.');
    }

    public function changeStatus(Request $request, Student $student)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Student::STATUSES))], 'remarks' => ['required', 'string', 'max:500']]);
        $old = $student->status;
        $student->update(['status' => $data['status']]);
        StudentHistory::create(['student_id' => $student->id, 'event' => 'status', 'description' => "Status changed from {$old} to {$data['status']}: {$data['remarks']}", 'created_by' => auth()->id()]);
        ActivityLogger::log('students', 'status', "Student {$student->admission_no} status {$old} → {$data['status']}", $student);

        return back()->with('success', 'Status updated.');
    }

    /** Promote / re-enroll a student into a new academic year / class. */
    public function enroll(Request $request, Student $student)
    {
        $data = $request->validate([
            'academic_year_id' => ['required', Rule::in(AcademicYear::where('college_id', $student->college_id)->pluck('id')->all())],
            'class_id' => ['required', Rule::in(SchoolClass::where('course_id', $student->course_id)->pluck('id')->all())],
            'division_id' => ['nullable', Rule::in(Division::where('college_id', $student->college_id)->pluck('id')->all())],
            'semester_id' => ['nullable', Rule::in(Semester::where('course_id', $student->course_id)->pluck('id')->all())],
            'roll_no' => ['nullable', 'string', 'max:20'],
        ]);
        DB::transaction(function () use ($student, $data) {
            StudentEnrollment::where('student_id', $student->id)->where('status', 'enrolled')->update(['status' => 'promoted']);
            StudentEnrollment::updateOrCreate(['student_id' => $student->id, 'academic_year_id' => $data['academic_year_id'], 'course_id' => $student->course_id],
                ['college_id' => $student->college_id, 'class_id' => $data['class_id'], 'division_id' => $data['division_id'] ?? null, 'semester_id' => $data['semester_id'] ?? null,
                    'roll_no' => $data['roll_no'] ?? null, 'status' => 'enrolled', 'enrolled_on' => now()->toDateString()]);
            $student->update(['academic_year_id' => $data['academic_year_id'], 'class_id' => $data['class_id'], 'division_id' => $data['division_id'] ?? null, 'roll_no' => $data['roll_no'] ?? $student->roll_no]);
            StudentHistory::create(['student_id' => $student->id, 'event' => 'promoted', 'description' => 'Enrolled in '.SchoolClass::find($data['class_id'])?->name, 'created_by' => auth()->id()]);
        });
        ActivityLogger::log('students', 'enroll', "Student {$student->admission_no} enrolled / promoted", $student);

        return back()->with('success', 'Enrollment updated.');
    }

    public function createLogin(Student $student)
    {
        abort_if(User::where('student_id', $student->id)->exists(), 422, 'This student already has a login.');
        $email = $student->email ?: Str::lower(Str::slug($student->student_uid)).'@student.local';
        abort_if(User::where('email', $email)->exists(), 422, "The email {$email} is already used by another user.");
        $password = 'St@'.random_int(100000, 999999);
        $user = User::create(['name' => $student->full_name, 'email' => $email, 'username' => Str::lower($student->student_uid), 'phone' => $student->phone,
            'password' => $password, 'college_id' => $student->college_id, 'trust_id' => $student->college?->trust_id, 'student_id' => $student->id,
            'is_active' => true, 'must_change_password' => true]);
        $user->roles()->sync([Role::where('slug', 'student')->value('id')]);
        ActivityLogger::log('students', 'login', "Portal login created for {$student->admission_no}", $student);

        return back()->with('success', "Student portal login created. Username: {$user->username}  Temporary password: {$password}");
    }

    public function uploadDocument(Request $request, Student $student, FileUploadService $files)
    {
        $data = $request->validate([
            'document_type' => ['required', Rule::in(array_keys(AdmissionApplication::DOCUMENT_TYPES))],
            'title' => ['nullable', 'string', 'max:191'],
            'file' => FileUploadService::docRule(),
        ]);
        $stored = $files->storePrivate($request->file('file'), "students/{$student->college_id}/{$student->id}");
        $doc = StudentDocument::create(['college_id' => $student->college_id, 'student_id' => $student->id, 'document_type' => $data['document_type'],
            'title' => ($data['title'] ?? null) ?: AdmissionApplication::DOCUMENT_TYPES[$data['document_type']], 'original_name' => $stored['original_name'],
            'file_path' => $stored['path'], 'mime_type' => $stored['mime_type'], 'file_size' => $stored['file_size'], 'source' => 'upload', 'uploaded_by' => auth()->id()]);
        ActivityLogger::log('students', 'document', "Document {$doc->title} uploaded for {$student->admission_no}", $student);

        return back()->with('success', 'Document uploaded.');
    }

    public function deleteDocument(StudentDocument $document, FileUploadService $files)
    {
        abort_if($document->source === 'admission', 422, 'Admission documents are part of the admission record and cannot be deleted.');
        $files->delete($document->file_path);
        $document->delete();
        ActivityLogger::log('students', 'document_delete', "Student document #{$document->id} deleted", $document);

        return back()->with('success', 'Document deleted.');
    }

    public function idCard(Student $student, ExportService $export)
    {
        $student->load(['course', 'schoolClass', 'division', 'academicYear', 'college', 'permanentAddress', 'father']);

        return $export->pdf('pdf.id-card', ['s' => $student, 'college' => $student->college], "id-card-{$student->student_uid}.pdf");
    }

    protected function formData(Student $student): array
    {
        return [
            'student' => $student,
            'courses' => Course::orderBy('name')->get()->mapWithKeys(fn ($c) => [$c->id => "{$c->code} – {$c->name}"]),
            'years' => AcademicYear::orderByDesc('start_date')->get()->mapWithKeys(fn ($y) => [$y->id => $y->name]),
            'campuses' => Campus::pluck('name', 'id'),
            'currentYear' => AcademicYear::where('is_current', true)->value('id'),
        ];
    }

    protected function validated(Request $request, int $cid): array
    {
        $courses = Course::where('college_id', $cid)->pluck('id')->all();

        return $request->validate([
            'first_name' => ['required', 'string', 'max:100'], 'middle_name' => ['nullable', 'string', 'max:100'], 'last_name' => ['nullable', 'string', 'max:100'],
            'gender' => ['required', Rule::in(['male', 'female', 'other'])], 'dob' => ['required', 'date', 'before:today'],
            'email' => ['nullable', 'email', 'max:191'], 'phone' => ['nullable', 'regex:/^[6-9][0-9]{9}$/'], 'aadhaar_no' => ['nullable', 'digits:12'],
            'category' => ['required', Rule::in(AdmissionApplication::CATEGORIES)], 'religion' => ['nullable', 'string', 'max:50'],
            'nationality' => ['required', 'string', 'max:50'], 'blood_group' => ['nullable', 'string', 'max:5'],
            'course_id' => ['required', Rule::in($courses)],
            'academic_year_id' => ['required', Rule::in(AcademicYear::where('college_id', $cid)->pluck('id')->all())],
            'class_id' => ['nullable', Rule::in(SchoolClass::whereIn('course_id', $courses ?: [0])->pluck('id')->all())],
            'division_id' => ['nullable', Rule::in(Division::where('college_id', $cid)->pluck('id')->all())],
            'campus_id' => ['nullable', Rule::in(Campus::where('college_id', $cid)->pluck('id')->all())],
            'roll_no' => ['nullable', 'string', 'max:20'], 'admission_date' => ['required', 'date'],
            'photo' => FileUploadService::imageRule(),
            'address' => ['nullable', 'string', 'max:1000'], 'city' => ['nullable', 'string', 'max:100'], 'district' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'], 'pincode' => ['nullable', 'digits:6'],
            'father_name' => ['nullable', 'string', 'max:191'], 'father_phone' => ['nullable', 'string', 'max:20'], 'father_occupation' => ['nullable', 'string', 'max:191'],
            'mother_name' => ['nullable', 'string', 'max:191'], 'mother_phone' => ['nullable', 'string', 'max:20'],
            'guardian_name' => ['nullable', 'string', 'max:191'], 'guardian_phone' => ['nullable', 'string', 'max:20'],
            'annual_income' => ['nullable', 'numeric', 'min:0'],
        ], ['phone.regex' => 'Enter a valid 10-digit mobile number.']);
    }

    protected function studentFields(array $d): array
    {
        return array_intersect_key($d, array_flip(['first_name', 'middle_name', 'last_name', 'gender', 'dob', 'email', 'phone', 'aadhaar_no', 'category', 'religion',
            'nationality', 'blood_group', 'course_id', 'academic_year_id', 'class_id', 'division_id', 'campus_id', 'roll_no', 'admission_date']));
    }

    protected function saveRelations(Student $s, array $d): void
    {
        if (! empty($d['address'])) {
            $s->addresses()->updateOrCreate(['type' => 'permanent'], ['address_line' => $d['address'], 'city' => $d['city'] ?? null, 'district' => $d['district'] ?? null,
                'state' => $d['state'] ?? null, 'pincode' => $d['pincode'] ?? null]);
        }
        foreach (['father' => ['father_name', 'father_phone', 'father_occupation'], 'mother' => ['mother_name', 'mother_phone', null], 'guardian' => ['guardian_name', 'guardian_phone', null]] as $rel => [$n, $p, $o]) {
            if (! empty($d[$n])) {
                $s->parents()->updateOrCreate(['relation' => $rel], ['name' => $d[$n], 'phone' => $d[$p] ?? null, 'occupation' => $o ? ($d[$o] ?? null) : null,
                    'annual_income' => $rel === 'father' ? ($d['annual_income'] ?? null) : null]);
            }
        }
    }
}
