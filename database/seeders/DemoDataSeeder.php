<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\AccountHead;
use App\Models\AdmissionApplication;
use App\Models\AdmissionDocument;
use App\Models\Attendance;
use App\Models\AttendanceRecord;
use App\Models\BankAccount;
use App\Models\Book;
use App\Models\BookCategory;
use App\Models\Campus;
use App\Models\CertificateType;
use App\Models\College;
use App\Models\Course;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Examination;
use App\Models\Expense;
use App\Models\FeeCategory;
use App\Models\FeeStructure;
use App\Models\Grade;
use App\Models\Income;
use App\Models\Leave;
use App\Models\LeaveType;
use App\Models\Role;
use App\Models\SalaryStructure;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\StaffAttendance;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SystemNotification;
use App\Models\Trust;
use App\Models\User;
use App\Services\AdmissionService;
use App\Services\ExamService;
use App\Services\FeeService;
use App\Services\LedgerService;
use App\Services\LibraryService;
use App\Services\PayrollService;
use App\Support\CertificateTemplates;
use App\Support\Tenancy;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Demo data for testing and training: one trust with two colleges, courses, staff,
 * users for every role, applications in every workflow stage, admitted students,
 * fees and receipts, attendance, an examination with results, library and payroll.
 *
 * Demo users get the password from DEMO_PASSWORD (.env / phpunit.xml) or, if not set,
 * a random password that is printed once when the demo data is created.
 */
class DemoDataSeeder extends Seeder
{
    protected ?string $password = null;

    protected function demoPassword(): string
    {
        return $this->password ??= (env('DEMO_PASSWORD') ?: \Illuminate\Support\Str::password(12, symbols: false));
    }

    protected array $first = ['Aarav', 'Vihaan', 'Aditya', 'Sai', 'Arjun', 'Reyansh', 'Krishna', 'Ishaan', 'Rohan', 'Kabir', 'Ananya', 'Diya', 'Saanvi', 'Aadhya',
        'Pari', 'Myra', 'Sneha', 'Pooja', 'Kavya', 'Riya', 'Omkar', 'Pranav', 'Siddhi', 'Tanvi', 'Yash', 'Neha', 'Harsh', 'Shruti', 'Varun', 'Gauri', 'Atharva', 'Mrunal'];

    protected array $last = ['Patil', 'Deshmukh', 'Kulkarni', 'Joshi', 'Shinde', 'Pawar', 'Jadhav', 'Sharma', 'Verma', 'Gupta', 'Iyer', 'Nair', 'Reddy', 'More', 'Gaikwad', 'Chavan'];

    protected array $fathers = ['Suresh', 'Ramesh', 'Mahesh', 'Vijay', 'Anil', 'Sunil', 'Prakash', 'Sanjay', 'Rajesh', 'Dilip', 'Ashok', 'Nitin'];

    public function run(): void
    {
        mt_srand(2026);
        $this->call([RolePermissionSeeder::class, SettingsSeeder::class, AdminUserSeeder::class]);

        if (Trust::withoutGlobalScopes()->where('code', 'SSPM')->exists()) {
            $this->command?->warn('Demo data already present – skipped.');

            return;
        }

        $trust = Trust::create(['name' => 'Saraswati Shikshan Prasarak Mandal', 'code' => 'SSPM', 'registration_no' => 'MH/1234/1998',
            'chairman_name' => 'Shri. Madhukar Deshpande', 'address' => 'Shivaji Nagar, Pune, Maharashtra 411005', 'phone' => '020-25500000',
            'email' => 'info@sspm.edu.in', 'website' => 'www.sspm.edu.in']);

        $c1 = $this->college($trust, 'Saraswati College of Arts, Commerce & Science', 'SCACS', 'Saraswati ACS College', 'Savitribai Phule Pune University', 'Dr. Meera Kulkarni', [
            ['Commerce', 'COM', [['Bachelor of Commerce', 'BCOM', 'UG', 3, 6, 120, 35]]],
            ['Science', 'SCI', [['B.Sc. Computer Science', 'BSCCS', 'UG', 3, 6, 60, 45]]],
            ['Arts', 'ARTS', [['Bachelor of Arts', 'BA', 'UG', 3, 6, 120, 35]]],
        ]);
        $c2 = $this->college($trust, 'Saraswati Institute of Technology', 'SIT', 'Saraswati IT', 'Dr. Babasaheb Ambedkar Technological University', 'Dr. Rajiv Menon', [
            ['Computer Engineering', 'CE', [['B.Tech. Computer Engineering', 'BTCE', 'UG', 4, 8, 60, 45]]],
            ['Mechanical Engineering', 'ME', [['Diploma in Mechanical Engineering', 'DME', 'Diploma', 3, 6, 60, 35]]],
        ]);

        $users = $this->users($trust, $c1, $c2);
        $this->operations($c1, $users);
        $this->operations($c2, $users, light: true);
        Auth::logout();
        Tenancy::flush();
        $this->command?->info('Demo data created. All demo users use the password: '.$this->demoPassword().'  (write it down - it is not stored anywhere)');
    }

    protected function college(Trust $trust, string $name, string $code, string $short, string $univ, string $principal, array $depts): College
    {
        $c = College::create(['trust_id' => $trust->id, 'name' => $name, 'code' => $code, 'short_name' => $short, 'university' => $univ,
            'affiliation' => 'NAAC A Grade', 'principal_name' => $principal, 'established_year' => 1998, 'phone' => '020-2550'.mt_rand(1000, 9999),
            'email' => strtolower($code).'@sspm.edu.in', 'website' => 'www.sspm.edu.in', 'address' => 'Karve Road, Pune', 'city' => 'Pune',
            'state' => 'Maharashtra', 'pincode' => '411004']);
        $cid = $c->id;
        Campus::create(['college_id' => $cid, 'name' => 'Main Campus', 'code' => 'MAIN', 'address' => $c->address]);
        $prev = AcademicYear::create(['college_id' => $cid, 'name' => '2025-26', 'start_date' => '2025-06-15', 'end_date' => '2026-04-30', 'is_current' => false]);
        $ay = AcademicYear::create(['college_id' => $cid, 'name' => '2026-27', 'start_date' => '2026-06-15', 'end_date' => '2027-04-30', 'is_current' => true]);

        foreach ($depts as [$dname, $dcode, $courses]) {
            $d = Department::create(['college_id' => $cid, 'name' => $dname, 'code' => $dcode]);
            foreach ($courses as [$cname, $ccode, $level, $years, $sems, $intake, $min]) {
                $course = Course::create(['college_id' => $cid, 'department_id' => $d->id, 'name' => $cname, 'code' => $ccode, 'level' => $level,
                    'duration_years' => $years, 'total_semesters' => $sems, 'intake_capacity' => $intake, 'min_eligibility_percent' => $min]);
                $roman = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII'];
                $semIds = [];
                for ($s = 1; $s <= $sems; $s++) {
                    $semIds[$s] = Semester::create(['college_id' => $cid, 'course_id' => $course->id, 'number' => $s, 'name' => 'Semester '.$roman[$s - 1]])->id;
                }
                $prefixes = ['FY', 'SY', 'TY', 'Final Year'];
                for ($y = 1; $y <= min($years, 3); $y++) {
                    $cls = SchoolClass::create(['college_id' => $cid, 'course_id' => $course->id, 'academic_year_id' => $ay->id, 'semester_id' => $semIds[$y * 2 - 1],
                        'name' => $prefixes[$y - 1].' '.$ccode, 'year_no' => $y]);
                    Division::create(['college_id' => $cid, 'class_id' => $cls->id, 'name' => 'A', 'capacity' => 60]);
                    if ($y === 1 && $intake > 60) {
                        Division::create(['college_id' => $cid, 'class_id' => $cls->id, 'name' => 'B', 'capacity' => 60]);
                    }
                }
                $subjects = match ($ccode) {
                    'BCOM' => ['Financial Accounting', 'Business Economics', 'Business Communication', 'Banking & Finance', 'Computer Concepts'],
                    'BSCCS' => ['Problem Solving using C', 'Database Management', 'Discrete Mathematics', 'Electronics I', 'Statistics I'],
                    'BA' => ['English Literature', 'History of India', 'Political Science', 'Marathi', 'Economics I'],
                    'BTCE' => ['Engineering Mathematics I', 'Engineering Physics', 'Basic Electrical Engg', 'Programming in Python', 'Engineering Graphics'],
                    default => ['Applied Mathematics', 'Workshop Practice', 'Engineering Drawing', 'Applied Mechanics', 'Communication Skills'],
                };
                foreach ($subjects as $i => $sname) {
                    Subject::create(['college_id' => $cid, 'course_id' => $course->id, 'semester_id' => $semIds[1], 'name' => $sname,
                        'code' => $ccode.'1'.str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT), 'type' => $i === 4 ? 'both' : 'theory', 'credits' => 4]);
                }
            }
        }

        foreach ([['Principal', 'teaching'], ['Professor', 'teaching'], ['Associate Professor', 'teaching'], ['Assistant Professor', 'teaching'],
            ['Lab Assistant', 'non-teaching'], ['Office Clerk', 'non-teaching'], ['Accountant', 'non-teaching'], ['Librarian', 'non-teaching']] as [$n, $t]) {
            Designation::create(['college_id' => $cid, 'name' => $n, 'staff_type' => $t]);
        }
        foreach ([['Casual Leave', 12, true], ['Sick Leave', 10, true], ['Earned Leave', 15, true], ['Leave Without Pay', 0, false]] as [$n, $d, $p]) {
            LeaveType::create(['college_id' => $cid, 'name' => $n, 'days_per_year' => $d, 'is_paid' => $p]);
        }
        $cats = [];
        foreach ([['Tuition Fee', 'TUI'], ['Library Fee', 'LIB'], ['Laboratory Fee', 'LAB'], ['Examination Fee', 'EXAM'], ['Development Fee', 'DEV'], ['Gymkhana Fee', 'GYM']] as [$n, $cd]) {
            $cats[$cd] = FeeCategory::create(['college_id' => $cid, 'name' => $n, 'code' => $cd]);
        }
        foreach (Course::withoutGlobalScopes()->where('college_id', $cid)->get() as $course) {
            $tuition = $course->level === 'Diploma' ? 18000 : ($course->code === 'BTCE' ? 65000 : ($course->code === 'BSCCS' ? 28000 : 12000));
            $fs = FeeStructure::create(['college_id' => $cid, 'academic_year_id' => $ay->id, 'course_id' => $course->id, 'year_no' => 1,
                'name' => "{$course->code} First Year Fees {$ay->name}", 'is_active' => true]);
            $items = ['TUI' => $tuition, 'LIB' => 1000, 'EXAM' => 1500, 'DEV' => 2000, 'GYM' => 500];
            if ($course->code !== 'BCOM' && $course->code !== 'BA') {
                $items['LAB'] = 3000;
            }
            foreach ($items as $cd => $amt) {
                $fs->items()->create(['fee_category_id' => $cats[$cd]->id, 'amount' => $amt]);
            }
            $total = array_sum($items);
            $fs->update(['total_amount' => $total]);
            $fs->installments()->create(['name' => 'First Installment', 'sequence' => 1, 'due_date' => '2026-07-31', 'amount' => round($total * 0.6)]);
            $fs->installments()->create(['name' => 'Second Installment', 'sequence' => 2, 'due_date' => '2026-12-31', 'amount' => $total - round($total * 0.6)]);
        }
        foreach (['Donation', 'Hall Rent', 'Miscellaneous Income', 'Scholarship Received'] as $h) {
            AccountHead::create(['college_id' => $cid, 'name' => $h, 'type' => 'income']);
        }
        foreach (['Electricity', 'Stationery', 'Maintenance', 'Salary', 'Events & Functions', 'Internet & Telephone'] as $h) {
            AccountHead::create(['college_id' => $cid, 'name' => $h, 'type' => 'expense']);
        }
        BankAccount::create(['college_id' => $cid, 'name' => 'Fees Collection A/c', 'bank_name' => 'State Bank of India', 'account_no' => '3'.mt_rand(1000000000, 9999999999),
            'ifsc_code' => 'SBIN0001234', 'branch' => 'Karve Road', 'opening_balance' => 250000, 'is_default' => true]);
        foreach ([['O', 90, 100, 10, 'Outstanding'], ['A+', 80, 89.99, 9, 'Excellent'], ['A', 70, 79.99, 8, 'Very Good'], ['B+', 60, 69.99, 7, 'Good'],
            ['B', 55, 59.99, 6, 'Above Average'], ['C', 50, 54.99, 5, 'Average'], ['P', 40, 49.99, 4, 'Pass'], ['F', 0, 39.99, 0, 'Fail']] as [$g, $mn, $mx, $gp, $rm]) {
            Grade::create(['college_id' => $cid, 'name' => $g, 'min_percent' => $mn, 'max_percent' => $mx, 'grade_point' => $gp, 'remark' => $rm]);
        }
        foreach (CertificateTemplates::defaults() as $tplCode => [$n, $tpl]) {
            CertificateType::create(['college_id' => $cid, 'name' => $n, 'code' => $tplCode, 'template' => $tpl]);
        }
        $bookCats = [];
        foreach (['Commerce', 'Computer Science', 'Literature', 'Engineering', 'General Knowledge'] as $bc) {
            $bookCats[] = BookCategory::create(['college_id' => $cid, 'name' => $bc])->id;
        }
        $books = [['Financial Accounting', 'S.N. Maheshwari', 'Vikas'], ['Business Economics', 'H.L. Ahuja', 'S. Chand'], ['Let Us C', 'Yashavant Kanetkar', 'BPB'],
            ['Database System Concepts', 'Silberschatz', 'McGraw Hill'], ['Wings of Fire', 'A.P.J. Abdul Kalam', 'Universities Press'], ['Godaan', 'Premchand', 'Rajkamal'],
            ['Engineering Mathematics', 'B.S. Grewal', 'Khanna'], ['Theory of Machines', 'R.S. Khurmi', 'S. Chand'], ['Python Crash Course', 'Eric Matthes', 'No Starch'],
            ['India Year Book 2026', 'Publications Division', 'GoI'], ['Discovery of India', 'Jawaharlal Nehru', 'Penguin'], ['Cost Accounting', 'Jain & Narang', 'Kalyani']];
        foreach ($books as $i => [$t, $a, $p]) {
            $qty = mt_rand(2, 6);
            Book::create(['college_id' => $cid, 'book_category_id' => $bookCats[$i % count($bookCats)], 'accession_no' => 'ACC'.str_pad((string) ($i + 1), 5, '0', STR_PAD_LEFT),
                'title' => $t, 'author' => $a, 'publisher' => $p, 'isbn' => '978'.mt_rand(1000000000, 9999999999), 'edition' => (string) mt_rand(1, 12),
                'rack_no' => 'R-'.mt_rand(1, 20), 'quantity' => $qty, 'available_quantity' => $qty, 'price' => mt_rand(150, 950)]);
        }

        // Staff
        $designations = Designation::withoutGlobalScopes()->where('college_id', $cid)->pluck('id', 'name');
        $deptIds = Department::withoutGlobalScopes()->where('college_id', $cid)->pluck('id')->all();
        $staff = [['Meera', 'Kulkarni', 'Principal', 'female', 95000], ['Rajesh', 'Shinde', 'Professor', 'male', 85000], ['Sunita', 'Joshi', 'Associate Professor', 'female', 72000],
            ['Amit', 'Patil', 'Assistant Professor', 'male', 55000], ['Priya', 'Nair', 'Assistant Professor', 'female', 55000], ['Vikas', 'Pawar', 'Assistant Professor', 'male', 52000],
            ['Nilesh', 'More', 'Accountant', 'male', 32000], ['Swati', 'Gaikwad', 'Librarian', 'female', 30000], ['Ganesh', 'Jadhav', 'Office Clerk', 'male', 22000],
            ['Kiran', 'Chavan', 'Lab Assistant', 'male', 20000]];
        if ($code === 'SIT') {
            $staff[0] = ['Rajiv', 'Menon', 'Principal', 'male', 110000];
        }
        foreach ($staff as $i => [$fn, $ln, $des, $g, $basic]) {
            $teaching = in_array($des, ['Principal', 'Professor', 'Associate Professor', 'Assistant Professor'], true);
            $e = Employee::create(['college_id' => $cid, 'department_id' => $teaching ? $deptIds[$i % count($deptIds)] : null, 'designation_id' => $designations[$des],
                'employee_code' => 'EMP'.$code.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT), 'first_name' => $fn, 'last_name' => $ln, 'gender' => $g,
                'dob' => Carbon::create(1970 + $i * 2, ($i % 12) + 1, 10)->toDateString(), 'email' => strtolower($fn.'.'.$ln).'@'.strtolower($code).'.edu.in',
                'phone' => '98'.mt_rand(10000000, 99999999), 'qualification' => $teaching ? 'M.Com, Ph.D.' : 'B.Com', 'experience_years' => 3 + $i,
                'joining_date' => Carbon::create(2010 + ($i % 10), 6, 15)->toDateString(), 'employment_type' => 'permanent',
                'staff_type' => $teaching ? 'teaching' : 'non-teaching', 'bank_name' => 'State Bank of India', 'bank_account_no' => '2'.mt_rand(100000000, 999999999),
                'ifsc_code' => 'SBIN0001234', 'pan_no' => 'ABCDE'.mt_rand(1000, 9999).'F', 'status' => 'active']);
            SalaryStructure::create(['college_id' => $cid, 'employee_id' => $e->id, 'basic' => $basic, 'hra' => round($basic * 0.2), 'da' => round($basic * 0.1),
                'ta' => 1600, 'other_allowances' => 0, 'pf' => min(1800, round($basic * 0.12)), 'professional_tax' => 200, 'tds' => $basic > 60000 ? round($basic * 0.05) : 0,
                'effective_from' => '2026-04-01']);
            if ($des === 'Professor' && $i === 1) {
                Department::withoutGlobalScopes()->whereKey($e->department_id)->update(['hod_employee_id' => $e->id]);
            }
        }

        return $c;
    }

    protected function users(Trust $trust, College $c1, College $c2): array
    {
        $roles = Role::pluck('id', 'slug');
        $mk = function (string $name, string $email, string $username, string $role, ?College $college = null, ?int $trustId = null, ?int $employeeId = null) use ($roles) {
            $u = User::create(['name' => $name, 'email' => $email, 'username' => $username, 'password' => $this->demoPassword(), 'college_id' => $college?->id,
                'trust_id' => $trustId ?? $college?->trust_id, 'employee_id' => $employeeId, 'is_active' => true, 'phone' => '98'.mt_rand(10000000, 99999999)]);
            $u->roles()->sync([$roles[$role]]);

            return $u;
        };
        $emp = fn (College $c, string $code) => Employee::withoutGlobalScopes()->where('college_id', $c->id)->where('employee_code', $code)->value('id');

        return [
            'trust' => $mk('Trust Administrator', 'trust@campussetu.local', 'trustadmin', 'trust-admin', null, $trust->id),
            'collegeadmin' => $mk('College Administrator', 'collegeadmin@campussetu.local', 'collegeadmin', 'college-admin', $c1),
            'principal' => $mk('Dr. Meera Kulkarni', 'principal@campussetu.local', 'principal', 'principal', $c1, null, $emp($c1, 'EMPSCACS001')),
            'admission' => $mk('Admission Officer', 'admission@campussetu.local', 'admission', 'admission-officer', $c1),
            'docofficer' => $mk('Document Verification Officer', 'documents@campussetu.local', 'documents', 'document-officer', $c1),
            'eligibility' => $mk('Eligibility Officer', 'eligibility@campussetu.local', 'eligibility', 'eligibility-officer', $c1),
            'accountant' => $mk('Nilesh More', 'accountant@campussetu.local', 'accountant', 'accountant', $c1, null, $emp($c1, 'EMPSCACS007')),
            'hod' => $mk('Prof. Rajesh Shinde', 'hod@campussetu.local', 'hod', 'hod', $c1, null, $emp($c1, 'EMPSCACS002')),
            'faculty' => $mk('Prof. Amit Patil', 'faculty@campussetu.local', 'faculty', 'faculty', $c1, null, $emp($c1, 'EMPSCACS004')),
            'exam' => $mk('Examination Officer', 'exam@campussetu.local', 'exam', 'exam-officer', $c1),
            'librarian' => $mk('Swati Gaikwad', 'librarian@campussetu.local', 'librarian', 'librarian', $c1, null, $emp($c1, 'EMPSCACS008')),
            'hr' => $mk('HR Manager', 'hr@campussetu.local', 'hr', 'hr-manager', $c1),
            'sitadmin' => $mk('SIT College Administrator', 'sitadmin@campussetu.local', 'sitadmin', 'college-admin', $c2),
            'sitaccountant' => $mk('SIT Accountant', 'sitaccountant@campussetu.local', 'sitaccountant', 'accountant', $c2),
        ];
    }

    /** Admissions, students, fees, attendance, exams, HR, library for one college. */
    protected function operations(College $c, array $users, bool $light = false): void
    {
        $cid = $c->id;
        $actAs = function (string $key) use ($users, $c) {
            $u = $c->code === 'SIT' && in_array($key, ['collegeadmin', 'admission', 'docofficer', 'eligibility', 'principal', 'exam', 'hr', 'librarian', 'faculty'], true)
                ? $users['sitadmin'] : ($c->code === 'SIT' && $key === 'accountant' ? $users['sitaccountant'] : $users[$key]);
            Auth::setUser($u->fresh());
            Tenancy::flush();
        };
        $adm = app(AdmissionService::class);
        $fees = app(FeeService::class);
        $ay = AcademicYear::withoutGlobalScopes()->where('college_id', $cid)->where('is_current', true)->first();
        $courses = Course::withoutGlobalScopes()->where('college_id', $cid)->get();
        $campusId = Campus::withoutGlobalScopes()->where('college_id', $cid)->value('id');
        $total = $light ? 12 : 36;

        $actAs('admission');
        $apps = [];
        for ($i = 0; $i < $total; $i++) {
            $course = $courses[$i % $courses->count()];
            $female = $i % 2 === 1;
            $first = $this->first[($i * 7 + ($female ? 10 : 0)) % count($this->first)];
            $last = $this->last[($i * 3) % count($this->last)];
            $pct = mt_rand(4200, 9600) / 100;
            $app = $adm->createApplication([
                'college_id' => $cid, 'campus_id' => $campusId, 'academic_year_id' => $ay->id, 'course_id' => $course->id,
                'first_name' => $first, 'last_name' => $last, 'gender' => $female ? 'female' : 'male',
                'dob' => Carbon::create(2007 + ($i % 2), ($i % 12) + 1, ($i % 27) + 1)->toDateString(),
                'email' => strtolower($first.'.'.$last.$i).'@example.com', 'phone' => '9'.mt_rand(100000000, 999999999),
                'aadhaar_no' => (string) mt_rand(100000000000, 999999999999), 'category' => AdmissionApplication::CATEGORIES[$i % 6],
                'religion' => 'Hindu', 'nationality' => 'Indian', 'blood_group' => ['A+', 'B+', 'O+', 'AB+'][$i % 4],
                'father_name' => $this->fathers[$i % count($this->fathers)].' '.$last, 'mother_name' => ['Sunita', 'Asha', 'Lata', 'Meena'][$i % 4].' '.$last,
                'guardian_phone' => '9'.mt_rand(100000000, 999999999), 'parent_occupation' => ['Farmer', 'Service', 'Business', 'Teacher'][$i % 4],
                'annual_income' => mt_rand(1, 12) * 50000, 'address' => mt_rand(1, 200).', '.['Shivaji Nagar', 'Kothrud', 'Hadapsar', 'Baner'][$i % 4],
                'city' => 'Pune', 'state' => 'Maharashtra', 'pincode' => '4110'.str_pad((string) mt_rand(1, 60), 2, '0', STR_PAD_LEFT),
                'previous_qualification' => $course->level === 'Diploma' ? 'SSC' : 'HSC', 'previous_institution' => 'Modern Junior College',
                'board_university' => 'Maharashtra State Board', 'passing_year' => 2026, 'percentage' => $pct,
            ], $i % 3 === 0 ? 'online' : 'offline');
            $app->forceFill(['created_at' => now()->subDays(mt_rand(5, 160))])->save();
            foreach (['photo', 'marksheet', 'aadhaar', 'leaving_certificate'] as $type) {
                $this->demoDocument($app, $type);
            }
            $apps[] = $app;
        }

        // Move applications through the workflow
        $admittedStudents = [];
        foreach ($apps as $i => $app) {
            $stage = $i % 9; // 0-5 admitted, 6 = awaiting principal, 7 = docs rejected, 8 = pending verification
            if ($stage === 8) {
                continue;
            }
            $actAs('docofficer');
            foreach ($app->fresh()->documents as $j => $doc) {
                $reject = $stage === 7 && $j === 1;
                $adm->verifyDocument($doc, ! $reject, $reject ? 'Marksheet scan is not readable. Please upload a clear copy.' : null);
            }
            if ($stage === 7) {
                continue;
            }
            $actAs('eligibility');
            $adm->verifyEligibility($app->fresh(), true, 'Meets minimum percentage criteria');
            if ($stage === 6) {
                continue;
            }
            $actAs('principal');
            $adm->principalDecision($app->fresh(), true, 'Approved');
            $actAs('admission');
            $class = SchoolClass::withoutGlobalScopes()->where('course_id', $app->course_id)->where('year_no', 1)->first();
            $div = $class ? Division::withoutGlobalScopes()->where('class_id', $class->id)->orderBy('name')->first() : null;
            $student = $adm->admit($app->fresh(), ['class_id' => $class?->id, 'division_id' => $div?->id,
                'admission_date' => $app->created_at->copy()->addDays(5)->min(now())->toDateString()]);
            $admittedStudents[] = $student;
        }
        // Roll numbers
        foreach (collect($admittedStudents)->groupBy('division_id') as $group) {
            foreach ($group->sortBy('first_name')->values() as $k => $s) {
                $s->update(['roll_no' => (string) ($k + 1)]);
                $s->enrollments()->update(['roll_no' => (string) ($k + 1)]);
            }
        }
        $actAs('admission');
        foreach ($courses as $course) {
            $adm->generateMeritList($cid, $ay->id, $course->id, "{$course->code} Merit List – Round 1");
        }

        // Fees: invoices + payments
        $actAs('accountant');
        $bankId = BankAccount::withoutGlobalScopes()->where('college_id', $cid)->value('id');
        foreach ($admittedStudents as $k => $s) {
            $fs = FeeStructure::withoutGlobalScopes()->where('college_id', $cid)->where('course_id', $s->course_id)->first();
            $inv = $fees->generateInvoice($s, $fs);
            if ($k % 7 === 3) {
                $fees->applyConcession($inv, 'percentage', 10, 'Merit concession (top scorer)');
            }
            $plan = $k % 4; // 0 full, 1 partial, 2 two installments, 3 unpaid
            $dates = [now()->subMonths(4)->toDateString(), now()->subMonths(2)->toDateString(), now()->subDays(mt_rand(0, 6))->toDateString()];
            if ($plan === 0) {
                $fees->collectPayment($inv->fresh(), ['amount' => $inv->fresh()->balance_amount, 'mode' => 'upi', 'reference_no' => 'UPI'.mt_rand(100000, 999999), 'payment_date' => $dates[$k % 3], 'bank_account_id' => $bankId]);
            } elseif ($plan === 1) {
                $fees->collectPayment($inv->fresh(), ['amount' => round($inv->fresh()->balance_amount * 0.5), 'mode' => 'cash', 'payment_date' => $dates[($k + 1) % 3]]);
            } elseif ($plan === 2) {
                $fees->collectPayment($inv->fresh(), ['amount' => round($inv->fresh()->balance_amount * 0.6), 'mode' => 'cash', 'payment_date' => $dates[0]]);
                $fees->collectPayment($inv->fresh(), ['amount' => $inv->fresh()->balance_amount, 'mode' => 'bank_transfer', 'reference_no' => 'NEFT'.mt_rand(10000, 99999), 'payment_date' => $dates[2], 'bank_account_id' => $bankId]);
            }
        }
        if (! empty($admittedStudents)) {
            $sch = \App\Models\Scholarship::create(['college_id' => $cid, 'student_id' => $admittedStudents[3]->id ?? $admittedStudents[0]->id,
                'student_invoice_id' => \App\Models\StudentInvoice::withoutGlobalScopes()->where('student_id', $admittedStudents[3]->id ?? $admittedStudents[0]->id)->value('id'),
                'scheme_name' => 'Post Matric Scholarship (Govt. of Maharashtra)', 'provider' => 'Government', 'reference_no' => 'MAHADBT/'.mt_rand(10000, 99999),
                'amount' => 3000, 'sanctioned_date' => now()->subMonth()->toDateString(), 'status' => 'sanctioned']);
            $fees->receiveScholarship($sch, 'bank_transfer', $bankId);
        }
        $ledger = app(LedgerService::class);
        $heads = AccountHead::withoutGlobalScopes()->where('college_id', $cid)->pluck('id', 'name');
        foreach ([['Electricity', 18500, 'bank_transfer', 'MSEDCL'], ['Stationery', 4200, 'cash', 'Shree Stationers'], ['Maintenance', 9800, 'cash', 'Om Services'],
            ['Internet & Telephone', 3500, 'bank_transfer', 'BSNL']] as $n => [$h, $amt, $mode, $to]) {
            $e = Expense::create(['college_id' => $cid, 'account_head_id' => $heads[$h], 'expense_date' => now()->subDays($n * 9 + 1)->toDateString(), 'amount' => $amt,
                'mode' => $mode, 'bank_account_id' => $mode === 'cash' ? null : $bankId, 'paid_to' => $to, 'description' => "{$h} bill", 'created_by' => Auth::id()]);
            $ledger->post($cid, $e->expense_date, 'debit', $mode, $amt, $h, $e->description, $e, $e->bank_account_id);
        }
        $inc = Income::create(['college_id' => $cid, 'account_head_id' => $heads['Hall Rent'], 'income_date' => now()->subDays(12)->toDateString(), 'amount' => 15000,
            'mode' => 'cash', 'received_from' => 'Rotary Club', 'description' => 'Auditorium rent', 'created_by' => Auth::id()]);
        $ledger->post($cid, $inc->income_date, 'credit', 'cash', 15000, 'Hall Rent', 'Auditorium rent', $inc);

        // Attendance (last 10 working days) for every division with students
        $actAs('faculty');
        $divisions = Division::withoutGlobalScopes()->where('college_id', $cid)->get();
        foreach ($divisions as $div) {
            $students = Student::withoutGlobalScopes()->where('division_id', $div->id)->get();
            if ($students->isEmpty()) {
                continue;
            }
            for ($d = 14; $d >= 0; $d--) {
                $date = now()->subDays($d);
                if ($date->isSunday()) {
                    continue;
                }
                $att = Attendance::create(['college_id' => $cid, 'academic_year_id' => $ay->id, 'class_id' => $div->class_id, 'division_id' => $div->id,
                    'attendance_date' => $date->toDateString(), 'period_no' => 0, 'taken_by' => Auth::id()]);
                foreach ($students as $s) {
                    $r = mt_rand(1, 100);
                    AttendanceRecord::create(['attendance_id' => $att->id, 'student_id' => $s->id, 'status' => $r <= 82 ? 'present' : ($r <= 88 ? 'late' : ($r <= 95 ? 'absent' : 'leave'))]);
                }
            }
        }
        $actAs('hr');
        foreach (Employee::withoutGlobalScopes()->where('college_id', $cid)->get() as $e) {
            for ($d = 30; $d >= 0; $d--) {
                $date = now()->subDays($d);
                if ($date->isSunday()) {
                    continue;
                }
                $r = mt_rand(1, 100);
                StaffAttendance::create(['college_id' => $cid, 'employee_id' => $e->id, 'attendance_date' => $date->toDateString(),
                    'status' => $r <= 88 ? 'present' : ($r <= 93 ? 'late' : ($r <= 97 ? 'half_day' : 'absent')), 'check_in' => '09:5'.mt_rand(0, 9), 'check_out' => '17:30', 'marked_by' => Auth::id()]);
            }
        }
        $lt = LeaveType::withoutGlobalScopes()->where('college_id', $cid)->where('name', 'Casual Leave')->value('id');
        $emps = Employee::withoutGlobalScopes()->where('college_id', $cid)->limit(3)->get();
        Leave::create(['college_id' => $cid, 'employee_id' => $emps[1]->id, 'leave_type_id' => $lt, 'from_date' => now()->addDays(3)->toDateString(),
            'to_date' => now()->addDays(4)->toDateString(), 'days' => 2, 'reason' => 'Family function', 'status' => 'pending']);
        Leave::create(['college_id' => $cid, 'employee_id' => $emps[2]->id, 'leave_type_id' => $lt, 'from_date' => now()->subDays(20)->toDateString(),
            'to_date' => now()->subDays(20)->toDateString(), 'days' => 1, 'reason' => 'Medical appointment', 'status' => 'approved', 'approved_by' => Auth::id(), 'approved_at' => now()->subDays(22)]);
        $payroll = app(PayrollService::class);
        $prev = now()->subMonth();
        $payroll->generate($cid, $prev->year, $prev->month);
        foreach (\App\Models\PayrollRecord::withoutGlobalScopes()->where('college_id', $cid)->get() as $pr) {
            $payroll->markPaid($pr, 'bank_transfer', $prev->copy()->endOfMonth()->toDateString(), $bankId);
        }

        // Examination with marks and published results
        if (! $light) {
            $actAs('exam');
            $exams = app(ExamService::class);
            foreach ($courses->take(2) as $course) {
                $class = SchoolClass::withoutGlobalScopes()->where('course_id', $course->id)->where('year_no', 1)->first();
                $exam = Examination::create(['college_id' => $cid, 'academic_year_id' => $ay->id, 'course_id' => $course->id, 'semester_id' => $class->semester_id,
                    'class_id' => $class->id, 'name' => "Semester I Examination – {$course->code}", 'exam_type' => 'semester',
                    'start_date' => now()->subDays(40)->toDateString(), 'end_date' => now()->subDays(30)->toDateString(), 'status' => 'scheduled']);
                foreach (Subject::withoutGlobalScopes()->where('course_id', $course->id)->get() as $n => $sub) {
                    $es = $exam->examSubjects()->create(['subject_id' => $sub->id, 'exam_date' => now()->subDays(40 - $n * 2)->toDateString(), 'start_time' => '10:00', 'end_time' => '13:00',
                        'max_theory' => 60, 'max_internal' => 20, 'max_practical' => $sub->type === 'both' ? 20 : 0, 'passing_percent' => 40]);
                    $rows = [];
                    foreach ($exam->studentsQuery()->withoutGlobalScope('college')->get() as $s) {
                        $rows[$s->id] = ['theory' => mt_rand(18, 58), 'internal' => mt_rand(8, 20), 'practical' => $sub->type === 'both' ? mt_rand(8, 20) : 0];
                    }
                    $exams->saveMarks($es, $rows);
                }
                $exams->computeResults($exam->fresh());
                $exams->publish($exam->fresh());
            }
            Examination::create(['college_id' => $cid, 'academic_year_id' => $ay->id, 'course_id' => $courses[0]->id, 'name' => 'Internal Assessment II – '.$courses[0]->code,
                'exam_type' => 'internal', 'start_date' => now()->addDays(10)->toDateString(), 'end_date' => now()->addDays(14)->toDateString(), 'status' => 'scheduled']);
        }

        // Library
        $actAs('librarian');
        $lib = app(LibraryService::class);
        foreach (array_slice($admittedStudents, 0, $light ? 2 : 6) as $n => $s) {
            $book = Book::withoutGlobalScopes()->where('college_id', $cid)->skip($n)->first();
            $issue = $lib->issue($book, 'student', $s->id, now()->subDays(25 - $n)->toDateString());
            if ($n % 2 === 0) {
                $lib->return($issue, now()->subDays(3)->toDateString());
            }
        }

        // Certificates & notifications
        $actAs('principal');
        $bon = CertificateType::withoutGlobalScopes()->where('college_id', $cid)->where('code', 'bonafide')->first();
        foreach (array_slice($admittedStudents, 0, 2) as $s) {
            $content = CertificateTemplates::render($bon->template, $s, ['purpose' => 'bank account opening']);
            \App\Models\Certificate::create(['college_id' => $cid, 'certificate_type_id' => $bon->id, 'student_id' => $s->id,
                'certificate_no' => app(\App\Services\SequenceService::class)->generate($cid, 'certificate', 'CERT/{CODE}/{YEAR}/{SEQ:4}'),
                'issue_date' => now()->toDateString(), 'purpose' => 'bank account opening', 'content' => $content, 'issued_by' => Auth::id()]);
        }
        SystemNotification::create(['college_id' => $cid, 'title' => 'Semester I results declared', 'message' => 'Semester I results are now available in the student portal.', 'type' => 'success', 'audience' => 'all', 'created_by' => Auth::id()]);
        SystemNotification::create(['college_id' => $cid, 'title' => 'Second fee installment due', 'message' => 'The second fee installment is due on 31 December 2026. Please pay at the accounts office or by UPI.', 'type' => 'warning', 'audience' => 'students', 'created_by' => Auth::id()]);
        SystemNotification::create(['college_id' => $cid, 'title' => 'Staff meeting', 'message' => 'All teaching staff meeting on Monday at 3:00 PM in the conference hall.', 'type' => 'info', 'audience' => 'staff', 'created_by' => Auth::id()]);

        // Student login for the first admitted student
        if (! $light && ! empty($admittedStudents)) {
            $s = $admittedStudents[0];
            $u = User::create(['name' => $s->full_name, 'email' => 'student@campussetu.local', 'username' => 'student', 'password' => $this->demoPassword(),
                'college_id' => $cid, 'trust_id' => $c->trust_id, 'student_id' => $s->id, 'is_active' => true]);
            $u->roles()->sync([Role::where('slug', 'student')->value('id')]);
        }
    }

    /** Writes a small but valid demo file into private storage and attaches it to the application. */
    protected function demoDocument(AdmissionApplication $app, string $type): void
    {
        $isPhoto = $type === 'photo';
        $dir = "admissions/{$app->college_id}/{$app->id}";
        $name = $type.'-'.bin2hex(random_bytes(6)).($isPhoto ? '.png' : '.pdf');
        $content = $isPhoto ? $this->demoPng($app->first_name[0].($app->last_name[0] ?? '')) : $this->demoPdf(AdmissionApplication::DOCUMENT_TYPES[$type].' - '.$app->full_name);
        Storage::disk('local')->put("{$dir}/{$name}", $content);
        if ($isPhoto) {
            $app->update(['photo' => "{$dir}/{$name}"]);
        }
        AdmissionDocument::withoutGlobalScopes()->create(['college_id' => $app->college_id, 'application_id' => $app->id, 'document_type' => $type,
            'original_name' => $type.($isPhoto ? '.png' : '.pdf'), 'file_path' => "{$dir}/{$name}", 'mime_type' => $isPhoto ? 'image/png' : 'application/pdf',
            'file_size' => strlen($content), 'version' => 1, 'status' => 'pending', 'uploaded_by' => Auth::id()]);
    }

    protected function demoPdf(string $text): string
    {
        $text = preg_replace('/[^A-Za-z0-9 .\-]/', '', $text);
        $stream = "BT /F1 18 Tf 60 760 Td (CampusSetuERP demo document) Tj 0 -30 Td /F1 14 Tf ({$text}) Tj ET";
        $objs = ['<< /Type /Catalog /Pages 2 0 R >>', '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream", '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>'];
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objs as $i => $o) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$o}\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objs) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $off) {
            $pdf .= str_pad((string) $off, 10, '0', STR_PAD_LEFT)." 00000 n \n";
        }

        return $pdf."trailer\n<< /Size ".(count($objs) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }

    protected function demoPng(string $initials): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        }
        $im = imagecreatetruecolor(160, 200);
        imagefill($im, 0, 0, imagecolorallocate($im, 22, 78, 99));
        $white = imagecolorallocate($im, 255, 255, 255);
        imagefilledellipse($im, 80, 75, 70, 70, imagecolorallocate($im, 13, 148, 136));
        imagestring($im, 5, 70, 68, strtoupper($initials), $white);
        imagefilledrectangle($im, 30, 120, 130, 200, imagecolorallocate($im, 13, 148, 136));
        ob_start();
        imagepng($im);

        return (string) ob_get_clean();
    }
}
