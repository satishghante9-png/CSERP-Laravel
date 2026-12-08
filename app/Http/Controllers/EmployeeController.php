<?php

namespace App\Http\Controllers;

use App\Models\Campus;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\LeaveType;
use App\Models\Role;
use App\Models\SalaryStructure;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\FileUploadService;
use App\Services\SequenceService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $employees = Employee::with(['department', 'designation', 'user'])
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('employee_code', 'like', "%{$request->q}%")->orWhere('phone', 'like', "%{$request->q}%")
                ->orWhereRaw("CONCAT_WS(' ', first_name, last_name) LIKE ?", ["%{$request->q}%"])))
            ->when($request->filled('department_id'), fn ($q) => $q->where('department_id', $request->department_id))
            ->when($request->filled('staff_type'), fn ($q) => $q->where('staff_type', $request->staff_type))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status), fn ($q) => $q->where('status', 'active'))
            ->orderBy('first_name')->paginate($this->perPage())->withQueryString();

        return view('employees.index', ['employees' => $employees, 'departments' => Department::orderBy('name')->pluck('name', 'id')]);
    }

    public function show(Employee $employee)
    {
        $employee->load(['department', 'designation', 'salaryStructure', 'user.roles', 'campus']);
        $year = now()->year;

        return view('employees.show', [
            'e' => $employee,
            'payrolls' => $employee->payrolls()->orderByDesc('year')->orderByDesc('month')->limit(12)->get(),
            'leaves' => $employee->leaves()->with('leaveType')->latest()->limit(15)->get(),
            'attendance' => $employee->attendance()->whereYear('attendance_date', $year)->selectRaw('status, COUNT(*) n')->groupBy('status')->pluck('n', 'status'),
            'roles' => $this->assignableRoles(),
        ]);
    }

    public function create()
    {
        return view('employees.form', $this->formData(new Employee(['status' => 'active', 'staff_type' => 'teaching', 'employment_type' => 'permanent', 'joining_date' => now()])));
    }

    public function store(Request $request, SequenceService $seq, FileUploadService $files)
    {
        $cid = $this->collegeId();
        $data = $this->validated($request, $cid);
        $employee = DB::transaction(function () use ($request, $data, $cid, $seq, $files) {
            if (empty($data['employee_code'])) {
                $data['employee_code'] = $seq->generate($cid, 'employee', 'EMP/{CODE}/{SEQ:4}');
            }
            $e = new Employee($data + ['college_id' => $cid]);
            if ($request->hasFile('photo')) {
                $e->photo = $files->storePrivate($request->file('photo'), "employees/{$cid}/photos")['path'];
            }
            $e->save();

            return $e;
        });
        ActivityLogger::log('hr', 'create', "Employee {$employee->employee_code} {$employee->full_name} added", $employee);

        return redirect()->route('employees.show', $employee)->with('success', 'Employee added. Set the salary structure and create a login if needed.');
    }

    public function edit(Employee $employee)
    {
        return view('employees.form', $this->formData($employee));
    }

    public function update(Request $request, Employee $employee, FileUploadService $files)
    {
        $data = $this->validated($request, $employee->college_id, $employee);
        if (empty($data['employee_code'])) {
            unset($data['employee_code']);
        }
        $employee->fill($data);
        if ($request->hasFile('photo')) {
            $old = $employee->photo;
            $employee->photo = $files->storePrivate($request->file('photo'), "employees/{$employee->college_id}/photos")['path'];
            $files->delete($old);
        }
        $employee->save();
        if ($employee->status !== 'active' && $employee->user) {
            $employee->user->update(['is_active' => false]);
        }
        ActivityLogger::log('hr', 'update', "Employee {$employee->employee_code} updated", $employee);

        return redirect()->route('employees.show', $employee)->with('success', 'Employee updated.');
    }

    public function destroy(Employee $employee)
    {
        if ($employee->payrolls()->exists()) {
            return back()->with('error', 'Payroll records exist for this employee. Mark the employee as resigned / retired instead of deleting.');
        }
        DB::transaction(function () use ($employee) {
            $employee->user?->update(['is_active' => false, 'employee_id' => null]);
            $employee->delete();
        });
        ActivityLogger::log('hr', 'delete', "Employee {$employee->employee_code} deleted", $employee);

        return redirect()->route('employees.index')->with('success', 'Employee deleted.');
    }

    public function salary(Request $request, Employee $employee)
    {
        $money = ['nullable', 'numeric', 'min:0', 'max:9999999'];
        $data = $request->validate([
            'basic' => ['required', 'numeric', 'min:0', 'max:9999999'], 'hra' => $money, 'da' => $money, 'ta' => $money, 'other_allowances' => $money,
            'pf' => $money, 'professional_tax' => $money, 'tds' => $money, 'other_deductions' => $money, 'effective_from' => ['nullable', 'date'],
        ]);
        $data = array_map(fn ($v) => $v ?? 0, $data);
        $data['effective_from'] = $request->input('effective_from') ?: now()->toDateString();
        SalaryStructure::updateOrCreate(['employee_id' => $employee->id], $data + ['college_id' => $employee->college_id]);
        ActivityLogger::log('hr', 'salary', "Salary structure updated for {$employee->employee_code}", $employee);

        return back()->with('success', 'Salary structure saved.');
    }

    public function createLogin(Request $request, Employee $employee)
    {
        abort_unless(auth()->user()->hasPermission('users.manage') || auth()->user()->hasPermission('hr.manage'), 403);
        if ($employee->user) {
            return back()->with('error', 'This employee already has a login.');
        }
        $roleIds = $this->assignableRoles()->where('slug', '!=', 'student')->pluck('id')->all();
        $data = $request->validate([
            'email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')],
            'username' => ['nullable', 'alpha_dash', 'max:50', Rule::unique('users', 'username')],
            'role_id' => ['required', Rule::in($roleIds)],
        ]);
        $temp = 'Cs@'.Str::upper(Str::random(3)).random_int(1000, 9999);
        $user = User::create([
            'name' => $employee->full_name, 'email' => $data['email'], 'username' => ($data['username'] ?? null) ?: null, 'phone' => $employee->phone,
            'password' => $temp, 'college_id' => $employee->college_id, 'trust_id' => $employee->college?->trust_id, 'employee_id' => $employee->id,
            'is_active' => true, 'must_change_password' => true,
        ]);
        $user->roles()->sync([$data['role_id']]);
        if (! $employee->email) {
            $employee->update(['email' => $data['email']]);
        }
        ActivityLogger::log('users', 'create', "Login created for employee {$employee->employee_code} ({$user->email})", $user, [], $employee->college_id);

        return back()->with('success', "Login created for {$user->email}. Temporary password: {$temp} (must be changed at first login).");
    }

    /* ---------------- Leaves ---------------- */

    public function leaves(Request $request)
    {
        $me = auth()->user();
        $canApprove = $me->hasAnyPermission(['leaves.approve', 'hr.manage']);
        $leaves = Leave::with(['employee.department', 'leaveType', 'approver'])
            ->when(! $canApprove, fn ($q) => $q->where('employee_id', $me->employee_id ?? 0))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->latest()->paginate($this->perPage())->withQueryString();
        $balance = collect();
        if ($me->employee_id) {
            $used = Leave::where('employee_id', $me->employee_id)->where('status', 'approved')->whereYear('from_date', now()->year)
                ->selectRaw('leave_type_id, SUM(days) d')->groupBy('leave_type_id')->pluck('d', 'leave_type_id');
            $balance = LeaveType::orderBy('name')->get()->map(fn ($t) => ['name' => $t->name, 'allowed' => $t->days_per_year, 'used' => (float) ($used[$t->id] ?? 0)]);
        }

        return view('employees.leaves', [
            'leaves' => $leaves, 'canApprove' => $canApprove, 'balance' => $balance,
            'types' => LeaveType::orderBy('name')->pluck('name', 'id'),
            'employees' => $me->hasPermission('hr.manage') ? Employee::where('status', 'active')->orderBy('first_name')->get()->mapWithKeys(fn ($e) => [$e->id => "{$e->full_name} ({$e->employee_code})"]) : collect(),
        ]);
    }

    public function applyLeave(Request $request)
    {
        $me = auth()->user();
        $employeeId = $me->hasPermission('hr.manage') && $request->filled('employee_id') ? (int) $request->employee_id : $me->employee_id;
        $employee = $employeeId ? Employee::find($employeeId) : null;
        if (! $employee) {
            throw ValidationException::withMessages(['employee_id' => 'Your login is not linked to an employee record. Contact the HR manager.']);
        }
        $data = $request->validate([
            'leave_type_id' => ['required', Rule::in(LeaveType::where('college_id', $employee->college_id)->pluck('id')->all())],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'half_day' => ['nullable', 'boolean'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        $days = Carbon::parse($data['from_date'])->diffInDays(Carbon::parse($data['to_date'])) + 1;
        if ($request->boolean('half_day')) {
            if ($days > 1) {
                throw ValidationException::withMessages(['half_day' => 'Half day leave must be for a single date.']);
            }
            $days = 0.5;
        }
        $overlap = Leave::where('employee_id', $employee->id)->whereIn('status', ['pending', 'approved'])
            ->where('from_date', '<=', $data['to_date'])->where('to_date', '>=', $data['from_date'])->exists();
        if ($overlap) {
            throw ValidationException::withMessages(['from_date' => 'A leave application already exists for these dates.']);
        }
        $leave = Leave::create(['college_id' => $employee->college_id, 'employee_id' => $employee->id, 'leave_type_id' => $data['leave_type_id'],
            'from_date' => $data['from_date'], 'to_date' => $data['to_date'], 'days' => $days, 'reason' => $data['reason'], 'status' => 'pending']);
        ActivityLogger::log('hr', 'leave_apply', "Leave of {$days} day(s) applied for {$employee->full_name}", $leave);

        return back()->with('success', 'Leave application submitted.');
    }

    public function decideLeave(Request $request, Leave $leave)
    {
        $data = $request->validate(['decision' => ['required', Rule::in(['approved', 'rejected'])], 'remarks' => ['nullable', 'string', 'max:255']]);
        if ($leave->status !== 'pending') {
            return back()->with('error', 'This leave is already '.$leave->status.'.');
        }
        if ((int) $leave->employee_id === (int) auth()->user()->employee_id) {
            return back()->with('error', 'You cannot approve your own leave.');
        }
        $leave->update(['status' => $data['decision'], 'approved_by' => auth()->id(), 'approved_at' => now(), 'approver_remarks' => $data['remarks'] ?? null]);
        ActivityLogger::log('hr', 'leave_'.$data['decision'], "Leave #{$leave->id} {$data['decision']}", $leave);

        return back()->with('success', 'Leave '.$data['decision'].'.');
    }

    /* ---------------- helpers ---------------- */

    protected function assignableRoles()
    {
        $me = auth()->user();
        $minLevel = $me->isSuperAdmin() ? 0 : ($me->roles->min('level') ?? 99);

        return Role::where('level', $me->isSuperAdmin() ? '>=' : '>', $minLevel)->orderBy('level')->get();
    }

    protected function formData(Employee $e): array
    {
        return [
            'e' => $e,
            'departments' => Department::orderBy('name')->pluck('name', 'id'),
            'designations' => Designation::orderBy('name')->pluck('name', 'id'),
            'campuses' => Campus::orderBy('name')->pluck('name', 'id'),
        ];
    }

    protected function validated(Request $request, int $cid, ?Employee $e = null): array
    {
        $data = $request->validate([
            'employee_code' => ['nullable', 'string', 'max:30', Rule::unique('employees', 'employee_code')->ignore($e?->id)],
            'first_name' => ['required', 'string', 'max:100'], 'last_name' => ['nullable', 'string', 'max:100'],
            'gender' => ['nullable', Rule::in(['male', 'female', 'other'])], 'dob' => ['nullable', 'date', 'before:today'],
            'email' => ['nullable', 'email', 'max:191'], 'phone' => ['nullable', 'regex:/^[0-9+\- ]{7,20}$/'],
            'address' => ['nullable', 'string', 'max:1000'], 'qualification' => ['nullable', 'string', 'max:191'],
            'experience_years' => ['nullable', 'numeric', 'min:0', 'max:60'], 'joining_date' => ['nullable', 'date'],
            'department_id' => ['nullable', Rule::in(Department::where('college_id', $cid)->pluck('id')->all())],
            'designation_id' => ['nullable', Rule::in(Designation::where('college_id', $cid)->pluck('id')->all())],
            'campus_id' => ['nullable', Rule::in(Campus::where('college_id', $cid)->pluck('id')->all())],
            'employment_type' => ['required', Rule::in(['permanent', 'contract', 'visiting'])],
            'staff_type' => ['required', Rule::in(['teaching', 'non-teaching'])],
            'pan_no' => ['nullable', 'regex:/^[A-Za-z]{5}[0-9]{4}[A-Za-z]$/'], 'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_no' => ['nullable', 'regex:/^[0-9]{6,20}$/'], 'ifsc_code' => ['nullable', 'regex:/^[A-Za-z]{4}0[A-Za-z0-9]{6}$/'],
            'status' => ['required', Rule::in(['active', 'resigned', 'retired', 'terminated'])],
            'photo' => FileUploadService::imageRule(),
        ], ['pan_no.regex' => 'PAN must look like ABCDE1234F.', 'ifsc_code.regex' => 'IFSC must look like SBIN0001234.', 'bank_account_no.regex' => 'Bank account number must be 6–20 digits.']);
        unset($data['photo']);
        $data['experience_years'] = $data['experience_years'] ?? 0;
        foreach (['pan_no', 'ifsc_code'] as $k) {
            if (! empty($data[$k])) {
                $data[$k] = strtoupper($data[$k]);
            }
        }

        return $data;
    }
}
