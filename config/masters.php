<?php

/*
|--------------------------------------------------------------------------
| Master data screens (handled by App\Http\Controllers\MasterController)
|--------------------------------------------------------------------------
| fields.type: text, number, date, time, email, url, select, textarea, checkbox, image
| select fields use 'source' (see MasterController::sources) or 'options' (static).
| Rule placeholders: {id} = record id, {college} = active college id.
*/

use App\Models;

$bool = ['label' => 'Active', 'type' => 'checkbox', 'default' => true];

return [
    'trusts' => [
        'title' => 'Trusts', 'model' => Models\Trust::class, 'icon' => 'bank2', 'view' => 'institution.manage', 'manage' => 'institution.manage',
        'scoped' => false, 'search' => ['name', 'code', 'registration_no'], 'order' => ['name', 'asc'],
        'columns' => ['logo' => ['Logo', 'image'], 'code' => 'Code', 'name' => 'Trust Name', 'registration_no' => 'Reg. No', 'chairman_name' => 'Chairman', 'phone' => 'Phone', 'is_active' => ['Active', 'bool']],
        'fields' => [
            'name' => ['label' => 'Trust Name', 'rules' => 'required|string|max:191'],
            'code' => ['label' => 'Code', 'rules' => 'required|alpha_dash|max:30|unique:trusts,code,{id}'],
            'registration_no' => ['label' => 'Registration No', 'rules' => 'nullable|string|max:100'],
            'chairman_name' => ['label' => 'Chairman / President', 'rules' => 'nullable|string|max:191'],
            'phone' => ['label' => 'Phone', 'rules' => 'nullable|string|max:20'],
            'email' => ['label' => 'Email', 'type' => 'email', 'rules' => 'nullable|email|max:191'],
            'website' => ['label' => 'Website', 'rules' => 'nullable|string|max:191'],
            'address' => ['label' => 'Address', 'type' => 'textarea', 'rules' => 'nullable|string|max:1000'],
            'logo' => ['label' => 'Trust Logo', 'type' => 'image', 'folder' => 'logos'],
            'is_active' => $bool,
        ],
    ],
    'colleges' => [
        'title' => 'Colleges', 'model' => Models\College::class, 'icon' => 'buildings', 'view' => 'institution.manage', 'manage' => 'institution.manage',
        'scoped' => false, 'with' => ['trust'], 'search' => ['name', 'code', 'city'], 'order' => ['name', 'asc'],
        'columns' => ['logo' => ['Logo', 'image'], 'code' => 'Code', 'name' => 'College Name', 'trust.name' => 'Trust', 'university' => 'University', 'city' => 'City', 'is_active' => ['Active', 'bool']],
        'fields' => [
            'trust_id' => ['label' => 'Trust', 'type' => 'select', 'source' => 'trusts', 'rules' => 'required'],
            'name' => ['label' => 'College Name', 'rules' => 'required|string|max:191'],
            'code' => ['label' => 'College Code', 'rules' => 'required|alpha_dash|max:20|unique:colleges,code,{id}', 'help' => 'Used in admission, receipt and certificate numbers.'],
            'short_name' => ['label' => 'Short Name', 'rules' => 'nullable|string|max:60'],
            'university' => ['label' => 'Affiliated University', 'rules' => 'nullable|string|max:191'],
            'affiliation' => ['label' => 'Affiliation / Accreditation', 'rules' => 'nullable|string|max:191'],
            'aishe_code' => ['label' => 'AISHE Code', 'rules' => 'nullable|string|max:30'],
            'principal_name' => ['label' => 'Principal Name', 'rules' => 'nullable|string|max:191'],
            'established_year' => ['label' => 'Established Year', 'type' => 'number', 'rules' => 'nullable|integer|min:1800|max:2100'],
            'phone' => ['label' => 'Phone', 'rules' => 'nullable|string|max:20'],
            'email' => ['label' => 'Email', 'type' => 'email', 'rules' => 'nullable|email|max:191'],
            'website' => ['label' => 'Website', 'rules' => 'nullable|string|max:191'],
            'address' => ['label' => 'Address', 'type' => 'textarea', 'rules' => 'nullable|string|max:1000'],
            'city' => ['label' => 'City', 'rules' => 'nullable|string|max:100'],
            'state' => ['label' => 'State', 'rules' => 'nullable|string|max:100'],
            'pincode' => ['label' => 'PIN Code', 'rules' => 'nullable|string|max:10'],
            'logo' => ['label' => 'College Logo', 'type' => 'image', 'folder' => 'logos'],
            'is_active' => $bool,
        ],
    ],
    'campuses' => [
        'title' => 'Campuses', 'model' => Models\Campus::class, 'icon' => 'geo-alt', 'view' => 'institution.manage', 'manage' => 'institution.manage',
        'scoped' => true, 'search' => ['name', 'code'], 'order' => ['name', 'asc'],
        'columns' => ['code' => 'Code', 'name' => 'Campus', 'college.code' => 'College', 'phone' => 'Phone', 'is_active' => ['Active', 'bool']],
        'fields' => [
            'name' => ['label' => 'Campus Name', 'rules' => 'required|string|max:191'],
            'code' => ['label' => 'Code', 'rules' => 'required|alpha_dash|max:20|unique:campuses,code,{id},id,college_id,{college}'],
            'phone' => ['label' => 'Phone', 'rules' => 'nullable|string|max:20'],
            'address' => ['label' => 'Address', 'type' => 'textarea', 'rules' => 'nullable|string|max:1000'],
            'is_active' => $bool,
        ],
    ],
    'academic-years' => [
        'title' => 'Academic Years', 'model' => Models\AcademicYear::class, 'icon' => 'calendar3', 'view' => 'academic.view|academic.manage', 'manage' => 'academic.manage',
        'scoped' => true, 'search' => ['name'], 'order' => ['start_date', 'desc'],
        'columns' => ['name' => 'Academic Year', 'college.code' => 'College', 'start_date' => ['Start', 'date'], 'end_date' => ['End', 'date'], 'is_current' => ['Current', 'bool']],
        'fields' => [
            'name' => ['label' => 'Name (e.g. 2026-27)', 'rules' => 'required|string|max:20|unique:academic_years,name,{id},id,college_id,{college}'],
            'start_date' => ['label' => 'Start Date', 'type' => 'date', 'rules' => 'required|date'],
            'end_date' => ['label' => 'End Date', 'type' => 'date', 'rules' => 'required|date|after:start_date'],
            'is_current' => ['label' => 'Current academic year', 'type' => 'checkbox'],
        ],
    ],
    'departments' => [
        'title' => 'Departments', 'model' => Models\Department::class, 'icon' => 'diagram-3', 'view' => 'academic.view|academic.manage', 'manage' => 'academic.manage',
        'scoped' => true, 'with' => ['hod'], 'search' => ['name', 'code'], 'order' => ['name', 'asc'],
        'columns' => ['code' => 'Code', 'name' => 'Department', 'hod.full_name' => 'HOD', 'college.code' => 'College', 'is_active' => ['Active', 'bool']],
        'fields' => [
            'name' => ['label' => 'Department Name', 'rules' => 'required|string|max:191'],
            'code' => ['label' => 'Code', 'rules' => 'required|alpha_dash|max:20|unique:departments,code,{id},id,college_id,{college}'],
            'hod_employee_id' => ['label' => 'Head of Department', 'type' => 'select', 'source' => 'employees', 'rules' => 'nullable'],
            'description' => ['label' => 'Description', 'type' => 'textarea', 'rules' => 'nullable|string|max:1000'],
            'is_active' => $bool,
        ],
    ],
    'courses' => [
        'title' => 'Courses / Programmes', 'model' => Models\Course::class, 'icon' => 'mortarboard', 'view' => 'academic.view|academic.manage', 'manage' => 'academic.manage',
        'scoped' => true, 'with' => ['department'], 'search' => ['name', 'code'], 'order' => ['name', 'asc'],
        'filters' => ['department_id' => ['Department', 'departments']],
        'columns' => ['code' => 'Code', 'name' => 'Course', 'level' => 'Level', 'department.name' => 'Department', 'duration_years' => 'Years', 'intake_capacity' => 'Intake', 'min_eligibility_percent' => 'Min %', 'is_active' => ['Active', 'bool']],
        'fields' => [
            'department_id' => ['label' => 'Department', 'type' => 'select', 'source' => 'departments', 'rules' => 'required'],
            'name' => ['label' => 'Course Name', 'rules' => 'required|string|max:191'],
            'code' => ['label' => 'Code', 'rules' => 'required|alpha_dash|max:20|unique:courses,code,{id},id,college_id,{college}'],
            'level' => ['label' => 'Level', 'type' => 'select', 'options' => ['UG' => 'Under Graduate', 'PG' => 'Post Graduate', 'Diploma' => 'Diploma', 'Certificate' => 'Certificate', 'PhD' => 'PhD', 'Junior' => 'Junior College (XI-XII)'], 'rules' => 'required'],
            'duration_years' => ['label' => 'Duration (years)', 'type' => 'number', 'rules' => 'required|integer|min:1|max:7', 'default' => 3],
            'total_semesters' => ['label' => 'Total Semesters', 'type' => 'number', 'rules' => 'required|integer|min:1|max:14', 'default' => 6],
            'intake_capacity' => ['label' => 'Intake Capacity', 'type' => 'number', 'rules' => 'required|integer|min:1|max:10000', 'default' => 60],
            'min_eligibility_percent' => ['label' => 'Minimum Eligibility %', 'type' => 'number', 'rules' => 'required|numeric|min:0|max:100', 'default' => 35, 'step' => '0.01'],
            'is_active' => $bool,
        ],
    ],
    'semesters' => [
        'title' => 'Semesters', 'model' => Models\Semester::class, 'icon' => 'layers', 'view' => 'academic.view|academic.manage', 'manage' => 'academic.manage',
        'scoped' => true, 'with' => ['course'], 'search' => ['name'], 'order' => ['course_id', 'asc', 'number'],
        'filters' => ['course_id' => ['Course', 'courses']],
        'columns' => ['course.code' => 'Course', 'number' => 'No', 'name' => 'Semester', 'start_date' => ['Start', 'date'], 'end_date' => ['End', 'date']],
        'fields' => [
            'course_id' => ['label' => 'Course', 'type' => 'select', 'source' => 'courses', 'rules' => 'required'],
            'number' => ['label' => 'Semester Number', 'type' => 'number', 'rules' => 'required|integer|min:1|max:14'],
            'name' => ['label' => 'Name (e.g. Semester I)', 'rules' => 'required|string|max:50'],
            'start_date' => ['label' => 'Start Date', 'type' => 'date', 'rules' => 'nullable|date'],
            'end_date' => ['label' => 'End Date', 'type' => 'date', 'rules' => 'nullable|date|after_or_equal:start_date'],
        ],
        'unique_together' => ['course_id', 'number'],
    ],
    'classes' => [
        'title' => 'Classes', 'model' => Models\SchoolClass::class, 'icon' => 'easel', 'view' => 'academic.view|academic.manage', 'manage' => 'academic.manage',
        'scoped' => true, 'with' => ['course', 'academicYear', 'semester'], 'search' => ['name'], 'order' => ['name', 'asc'],
        'filters' => ['course_id' => ['Course', 'courses'], 'academic_year_id' => ['Academic Year', 'academic_years']],
        'columns' => ['name' => 'Class', 'course.code' => 'Course', 'year_no' => 'Year', 'academicYear.name' => 'Academic Year', 'semester.name' => 'Current Semester'],
        'fields' => [
            'course_id' => ['label' => 'Course', 'type' => 'select', 'source' => 'courses', 'rules' => 'required'],
            'academic_year_id' => ['label' => 'Academic Year', 'type' => 'select', 'source' => 'academic_years', 'rules' => 'required'],
            'name' => ['label' => 'Class Name (e.g. FY B.Com)', 'rules' => 'required|string|max:100'],
            'year_no' => ['label' => 'Year of Course', 'type' => 'number', 'rules' => 'required|integer|min:1|max:7', 'default' => 1],
            'semester_id' => ['label' => 'Current Semester', 'type' => 'select', 'source' => 'semesters', 'depends' => 'course_id', 'rules' => 'nullable'],
        ],
        'unique_together' => ['course_id', 'academic_year_id', 'name'],
    ],
    'divisions' => [
        'title' => 'Divisions / Sections', 'model' => Models\Division::class, 'icon' => 'grid-3x3-gap', 'view' => 'academic.view|academic.manage', 'manage' => 'academic.manage',
        'scoped' => true, 'with' => ['schoolClass', 'classTeacher'], 'search' => ['name'], 'order' => ['class_id', 'asc', 'name'],
        'filters' => ['class_id' => ['Class', 'classes']],
        'columns' => ['schoolClass.name' => 'Class', 'name' => 'Division', 'capacity' => 'Capacity', 'classTeacher.full_name' => 'Class Teacher'],
        'fields' => [
            'class_id' => ['label' => 'Class', 'type' => 'select', 'source' => 'classes', 'rules' => 'required'],
            'name' => ['label' => 'Division (e.g. A)', 'rules' => 'required|string|max:20'],
            'capacity' => ['label' => 'Capacity', 'type' => 'number', 'rules' => 'required|integer|min:1|max:1000', 'default' => 60],
            'class_teacher_id' => ['label' => 'Class Teacher', 'type' => 'select', 'source' => 'teaching_employees', 'rules' => 'nullable'],
        ],
        'unique_together' => ['class_id', 'name'],
    ],
    'subjects' => [
        'title' => 'Subjects', 'model' => Models\Subject::class, 'icon' => 'book-half', 'view' => 'academic.view|academic.manage', 'manage' => 'academic.manage',
        'scoped' => true, 'with' => ['course', 'semester'], 'search' => ['name', 'code'], 'order' => ['name', 'asc'],
        'filters' => ['course_id' => ['Course', 'courses']],
        'columns' => ['code' => 'Code', 'name' => 'Subject', 'course.code' => 'Course', 'semester.name' => 'Semester', 'type' => 'Type', 'credits' => 'Credits'],
        'fields' => [
            'course_id' => ['label' => 'Course', 'type' => 'select', 'source' => 'courses', 'rules' => 'required'],
            'semester_id' => ['label' => 'Semester', 'type' => 'select', 'source' => 'semesters', 'depends' => 'course_id', 'rules' => 'nullable'],
            'name' => ['label' => 'Subject Name', 'rules' => 'required|string|max:191'],
            'code' => ['label' => 'Subject Code', 'rules' => 'required|string|max:30|unique:subjects,code,{id},id,college_id,{college}'],
            'type' => ['label' => 'Type', 'type' => 'select', 'options' => ['theory' => 'Theory', 'practical' => 'Practical', 'both' => 'Theory + Practical'], 'rules' => 'required'],
            'credits' => ['label' => 'Credits', 'type' => 'number', 'rules' => 'required|numeric|min:0|max:40', 'default' => 4, 'step' => '0.5'],
            'is_elective' => ['label' => 'Elective subject', 'type' => 'checkbox'],
        ],
    ],
    'faculty-allocations' => [
        'title' => 'Faculty Allocation', 'model' => Models\FacultyAllocation::class, 'icon' => 'person-video3', 'view' => 'academic.view|academic.manage', 'manage' => 'academic.manage',
        'scoped' => true, 'with' => ['employee', 'subject', 'schoolClass', 'division', 'academicYear'], 'search' => [], 'order' => ['id', 'desc'],
        'filters' => ['employee_id' => ['Faculty', 'teaching_employees'], 'class_id' => ['Class', 'classes']],
        'columns' => ['academicYear.name' => 'Year', 'employee.full_name' => 'Faculty', 'subject.name' => 'Subject', 'schoolClass.name' => 'Class', 'division.name' => 'Division'],
        'fields' => [
            'academic_year_id' => ['label' => 'Academic Year', 'type' => 'select', 'source' => 'academic_years', 'rules' => 'required'],
            'employee_id' => ['label' => 'Faculty', 'type' => 'select', 'source' => 'teaching_employees', 'rules' => 'required'],
            'class_id' => ['label' => 'Class', 'type' => 'select', 'source' => 'classes', 'rules' => 'required'],
            'division_id' => ['label' => 'Division', 'type' => 'select', 'source' => 'divisions', 'depends' => 'class_id', 'rules' => 'nullable'],
            'subject_id' => ['label' => 'Subject', 'type' => 'select', 'source' => 'subjects', 'rules' => 'required'],
        ],
        'unique_together' => ['academic_year_id', 'subject_id', 'class_id', 'division_id'],
    ],
    'calendar' => [
        'title' => 'Academic Calendar', 'model' => Models\AcademicCalendarEvent::class, 'icon' => 'calendar-event', 'view' => 'academic.view|academic.manage', 'manage' => 'academic.manage',
        'scoped' => true, 'with' => ['academicYear'], 'search' => ['title'], 'order' => ['start_date', 'desc'],
        'columns' => ['start_date' => ['From', 'date'], 'end_date' => ['To', 'date'], 'title' => 'Event', 'type' => ['Type', 'badge'], 'academicYear.name' => 'Year'],
        'fields' => [
            'academic_year_id' => ['label' => 'Academic Year', 'type' => 'select', 'source' => 'academic_years', 'rules' => 'nullable'],
            'title' => ['label' => 'Title', 'rules' => 'required|string|max:191'],
            'type' => ['label' => 'Type', 'type' => 'select', 'options' => ['event' => 'Event', 'holiday' => 'Holiday', 'exam' => 'Examination', 'meeting' => 'Meeting'], 'rules' => 'required'],
            'start_date' => ['label' => 'Start Date', 'type' => 'date', 'rules' => 'required|date'],
            'end_date' => ['label' => 'End Date', 'type' => 'date', 'rules' => 'nullable|date|after_or_equal:start_date'],
            'description' => ['label' => 'Description', 'type' => 'textarea', 'rules' => 'nullable|string|max:2000'],
        ],
    ],
    'grades' => [
        'title' => 'Grade Scale', 'model' => Models\Grade::class, 'icon' => 'award', 'view' => 'exams.view|exams.manage', 'manage' => 'exams.manage',
        'scoped' => true, 'search' => ['name'], 'order' => ['min_percent', 'desc'],
        'columns' => ['name' => 'Grade', 'min_percent' => 'From %', 'max_percent' => 'To %', 'grade_point' => 'Grade Point', 'remark' => 'Remark'],
        'fields' => [
            'name' => ['label' => 'Grade', 'rules' => 'required|string|max:5|unique:grades,name,{id},id,college_id,{college}'],
            'min_percent' => ['label' => 'Minimum %', 'type' => 'number', 'step' => '0.01', 'rules' => 'required|numeric|min:0|max:100'],
            'max_percent' => ['label' => 'Maximum %', 'type' => 'number', 'step' => '0.01', 'rules' => 'required|numeric|min:0|max:100|gte:min_percent'],
            'grade_point' => ['label' => 'Grade Point', 'type' => 'number', 'step' => '0.01', 'rules' => 'required|numeric|min:0|max:10'],
            'remark' => ['label' => 'Remark', 'rules' => 'nullable|string|max:50'],
        ],
    ],
    'designations' => [
        'title' => 'Designations', 'model' => Models\Designation::class, 'icon' => 'person-badge', 'view' => 'hr.view|hr.manage', 'manage' => 'hr.manage',
        'scoped' => true, 'search' => ['name'], 'order' => ['name', 'asc'],
        'columns' => ['name' => 'Designation', 'staff_type' => ['Staff Type', 'badge']],
        'fields' => [
            'name' => ['label' => 'Designation', 'rules' => 'required|string|max:100|unique:designations,name,{id},id,college_id,{college}'],
            'staff_type' => ['label' => 'Staff Type', 'type' => 'select', 'options' => ['teaching' => 'Teaching', 'non-teaching' => 'Non-Teaching'], 'rules' => 'required'],
        ],
    ],
    'leave-types' => [
        'title' => 'Leave Types', 'model' => Models\LeaveType::class, 'icon' => 'calendar2-x', 'view' => 'hr.view|hr.manage', 'manage' => 'hr.manage',
        'scoped' => true, 'search' => ['name'], 'order' => ['name', 'asc'],
        'columns' => ['name' => 'Leave Type', 'days_per_year' => 'Days / Year', 'is_paid' => ['Paid', 'bool']],
        'fields' => [
            'name' => ['label' => 'Leave Type', 'rules' => 'required|string|max:100|unique:leave_types,name,{id},id,college_id,{college}'],
            'days_per_year' => ['label' => 'Days per Year', 'type' => 'number', 'rules' => 'required|integer|min:0|max:365', 'default' => 12],
            'is_paid' => ['label' => 'Paid leave', 'type' => 'checkbox', 'default' => true],
        ],
    ],
    'fee-categories' => [
        'title' => 'Fee Categories (Fee Heads)', 'model' => Models\FeeCategory::class, 'icon' => 'tags', 'view' => 'fees.view|fees.manage', 'manage' => 'fees.manage',
        'scoped' => true, 'search' => ['name', 'code'], 'order' => ['name', 'asc'],
        'columns' => ['code' => 'Code', 'name' => 'Fee Head', 'description' => 'Description', 'is_refundable' => ['Refundable', 'bool']],
        'fields' => [
            'name' => ['label' => 'Fee Head Name', 'rules' => 'required|string|max:100'],
            'code' => ['label' => 'Code', 'rules' => 'required|alpha_dash|max:20|unique:fee_categories,code,{id},id,college_id,{college}'],
            'description' => ['label' => 'Description', 'rules' => 'nullable|string|max:191'],
            'is_refundable' => ['label' => 'Refundable (e.g. caution deposit)', 'type' => 'checkbox'],
        ],
    ],
    'account-heads' => [
        'title' => 'Account Heads', 'model' => Models\AccountHead::class, 'icon' => 'journal-bookmark', 'view' => 'accounts.view|accounts.manage', 'manage' => 'accounts.manage',
        'scoped' => true, 'search' => ['name'], 'order' => ['type', 'asc', 'name'],
        'columns' => ['name' => 'Account Head', 'type' => ['Type', 'badge']],
        'fields' => [
            'name' => ['label' => 'Name', 'rules' => 'required|string|max:100'],
            'type' => ['label' => 'Type', 'type' => 'select', 'options' => ['income' => 'Income', 'expense' => 'Expense'], 'rules' => 'required'],
        ],
        'unique_together' => ['name', 'type'],
    ],
    'bank-accounts' => [
        'title' => 'Bank Accounts', 'model' => Models\BankAccount::class, 'icon' => 'credit-card-2-front', 'view' => 'accounts.view|accounts.manage', 'manage' => 'accounts.manage',
        'scoped' => true, 'search' => ['name', 'bank_name', 'account_no'], 'order' => ['name', 'asc'],
        'columns' => ['name' => 'Account Name', 'bank_name' => 'Bank', 'account_no' => 'Account No', 'ifsc_code' => 'IFSC', 'opening_balance' => ['Opening Balance', 'money'], 'is_default' => ['Default', 'bool']],
        'fields' => [
            'name' => ['label' => 'Account Name', 'rules' => 'required|string|max:100'],
            'bank_name' => ['label' => 'Bank Name', 'rules' => 'required|string|max:100'],
            'account_no' => ['label' => 'Account Number', 'rules' => 'required|string|max:40|unique:bank_accounts,account_no,{id},id,college_id,{college}'],
            'ifsc_code' => ['label' => 'IFSC Code', 'rules' => 'nullable|string|max:20'],
            'branch' => ['label' => 'Branch', 'rules' => 'nullable|string|max:100'],
            'opening_balance' => ['label' => 'Opening Balance', 'type' => 'number', 'step' => '0.01', 'rules' => 'required|numeric|min:-999999999|max:999999999', 'default' => 0],
            'is_default' => ['label' => 'Default account for receipts', 'type' => 'checkbox'],
        ],
    ],
    'book-categories' => [
        'title' => 'Book Categories', 'model' => Models\BookCategory::class, 'icon' => 'bookmarks', 'view' => 'library.view|library.manage', 'manage' => 'library.manage',
        'scoped' => true, 'search' => ['name'], 'order' => ['name', 'asc'],
        'columns' => ['name' => 'Category', 'description' => 'Description'],
        'fields' => [
            'name' => ['label' => 'Category', 'rules' => 'required|string|max:100|unique:book_categories,name,{id},id,college_id,{college}'],
            'description' => ['label' => 'Description', 'rules' => 'nullable|string|max:191'],
        ],
    ],
    'certificate-types' => [
        'title' => 'Certificate Templates', 'model' => Models\CertificateType::class, 'icon' => 'file-earmark-richtext', 'view' => 'certificates.issue', 'manage' => 'certificates.issue',
        'scoped' => true, 'search' => ['name', 'code'], 'order' => ['name', 'asc'],
        'columns' => ['code' => 'Code', 'name' => 'Certificate', 'is_active' => ['Active', 'bool']],
        'fields' => [
            'name' => ['label' => 'Certificate Name', 'rules' => 'required|string|max:100'],
            'code' => ['label' => 'Code', 'rules' => 'required|alpha_dash|max:30|unique:certificate_types,code,{id},id,college_id,{college}'],
            'template' => ['label' => 'Template text', 'type' => 'textarea', 'rows' => 10, 'rules' => 'required|string|max:20000',
                'help' => 'Placeholders: {student_name} {father_name} {admission_no} {student_id} {roll_no} {course} {class} {division} {academic_year} {dob} {dob_words} {gender} {he_she} {his_her} {category} {admission_date} {college_name} {date} {purpose} {conduct} {reason} {leaving_date} {remarks}'],
            'is_active' => $bool,
        ],
    ],
];
