<?php

namespace App\Support;

use App\Models\AcademicYear;
use App\Models\AdmissionApplication;
use App\Models\Campus;
use App\Models\Course;
use App\Services\FileUploadService;
use Illuminate\Validation\Rule;

/** Validation rules shared by offline (staff) and online (public) admission forms. */
class AdmissionRules
{
    public static function rules(int $collegeId, bool $withDocuments = false): array
    {
        $courses = Course::withoutGlobalScope('college')->where('college_id', $collegeId)->where('is_active', true)->pluck('id')->all();
        $years = AcademicYear::withoutGlobalScopes()->where('college_id', $collegeId)->pluck('id')->all();
        $campuses = Campus::withoutGlobalScope('college')->where('college_id', $collegeId)->pluck('id')->all();
        $rules = [
            'course_id' => ['required', Rule::in($courses)],
            'academic_year_id' => ['required', Rule::in($years)],
            'campus_id' => ['nullable', Rule::in($campuses)],
            'first_name' => ['required', 'string', 'max:100', "regex:/^[\pL\s.'-]+$/u"],
            'middle_name' => ['nullable', 'string', 'max:100', "regex:/^[\pL\s.'-]+$/u"],
            'last_name' => ['nullable', 'string', 'max:100', "regex:/^[\pL\s.'-]+$/u"],
            'gender' => ['required', Rule::in(['male', 'female', 'other'])],
            'dob' => ['required', 'date', 'before:-10 years', 'after:1950-01-01'],
            'email' => ['nullable', 'email', 'max:191'],
            'phone' => ['required', 'regex:/^[6-9][0-9]{9}$/'],
            'aadhaar_no' => ['nullable', 'digits:12'],
            'category' => ['required', Rule::in(AdmissionApplication::CATEGORIES)],
            'religion' => ['nullable', 'string', 'max:50'],
            'nationality' => ['required', 'string', 'max:50'],
            'blood_group' => ['nullable', Rule::in(['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-'])],
            'father_name' => ['required', 'string', 'max:191'],
            'mother_name' => ['nullable', 'string', 'max:191'],
            'guardian_phone' => ['nullable', 'regex:/^[6-9][0-9]{9}$/'],
            'parent_occupation' => ['nullable', 'string', 'max:191'],
            'annual_income' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'address' => ['required', 'string', 'max:1000'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'pincode' => ['required', 'digits:6'],
            'previous_qualification' => ['required', 'string', 'max:191'],
            'previous_institution' => ['nullable', 'string', 'max:191'],
            'board_university' => ['nullable', 'string', 'max:191'],
            'passing_year' => ['nullable', 'integer', 'min:1980', 'max:'.(date('Y') + 1)],
            'percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'photo' => FileUploadService::imageRule(),
        ];
        if ($withDocuments) {
            foreach (array_keys(AdmissionApplication::DOCUMENT_TYPES) as $type) {
                if ($type !== 'photo') {
                    $rules["documents.{$type}"] = FileUploadService::docRule(false);
                }
            }
            $rules['documents.marksheet'] = FileUploadService::docRule(true);
        }

        return $rules;
    }

    public static function messages(): array
    {
        return [
            'phone.regex' => 'Enter a valid 10-digit Indian mobile number.',
            'guardian_phone.regex' => 'Enter a valid 10-digit Indian mobile number.',
            'dob.before' => 'Applicant must be at least 10 years old.',
            'documents.marksheet.required' => 'The previous marksheet is required.',
            '*.regex' => 'The :attribute contains invalid characters.',
        ];
    }
}
