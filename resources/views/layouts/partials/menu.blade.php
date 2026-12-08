@php
    $u = auth()->user();
    $m = fn ($t) => route('masters.index', $t);
    $menu = [
        ['section' => 'Main'],
        ['label' => 'Dashboard', 'icon' => 'speedometer2', 'url' => route('dashboard'), 'perm' => 'dashboard.view', 'active' => 'dashboard'],
        ['label' => 'My Profile', 'icon' => 'person-badge', 'url' => route('portal.profile'), 'perm' => 'portal.student', 'active' => 'my/profile'],
        ['label' => 'My Fees', 'icon' => 'wallet2', 'url' => route('portal.fees'), 'perm' => 'portal.student', 'active' => 'my/fees'],
        ['label' => 'My Attendance', 'icon' => 'calendar-check', 'url' => route('portal.attendance'), 'perm' => 'portal.student', 'active' => 'my/attendance'],
        ['label' => 'My Results', 'icon' => 'award', 'url' => route('portal.results'), 'perm' => 'portal.student', 'active' => 'my/results'],
        ['label' => 'My Timetable', 'icon' => 'table', 'url' => route('portal.timetable'), 'perm' => 'portal.student', 'active' => 'my/timetable'],

        ['section' => 'Institution & Academics', 'perm' => ['institution.manage', 'academic.view', 'academic.manage']],
        ['label' => 'Institution', 'icon' => 'building', 'perm' => 'institution.manage', 'children' => [
            ['Trusts', $m('trusts'), 'masters/trusts*'], ['Colleges', $m('colleges'), 'masters/colleges*'], ['Campuses', $m('campuses'), 'masters/campuses*'],
        ]],
        ['label' => 'Academics', 'icon' => 'mortarboard', 'perm' => ['academic.view', 'academic.manage'], 'children' => [
            ['Academic Years', $m('academic-years'), 'masters/academic-years*'], ['Departments', $m('departments'), 'masters/departments*'],
            ['Courses', $m('courses'), 'masters/courses*'], ['Semesters', $m('semesters'), 'masters/semesters*'],
            ['Classes', $m('classes'), 'masters/classes*'], ['Divisions', $m('divisions'), 'masters/divisions*'],
            ['Subjects', $m('subjects'), 'masters/subjects*'], ['Faculty Allocation', $m('faculty-allocations'), 'masters/faculty-allocations*'],
            ['Timetables', route('timetables.index'), 'timetables*'], ['Academic Calendar', $m('calendar'), 'masters/calendar*'],
        ]],

        ['section' => 'Admissions & Students', 'perm' => ['admissions.view', 'admissions.manage', 'documents.verify', 'eligibility.verify', 'admissions.approve', 'students.view']],
        ['label' => 'Admissions', 'icon' => 'person-plus', 'perm' => ['admissions.view', 'admissions.manage'], 'children' => [
            ['All Applications', route('admissions.index'), 'admissions'], ['New Application', route('admissions.create'), 'admissions/create', 'admissions.manage'],
            ['Merit Lists', route('admissions.merit.index'), 'admissions/merit-lists*'], ['Online Application Form', route('apply.form'), 'apply*'],
        ]],
        ['label' => 'Verification', 'icon' => 'patch-check', 'perm' => ['documents.verify', 'eligibility.verify', 'admissions.approve'], 'children' => [
            ['Document Verification', route('verification.documents'), 'verification/documents*', 'documents.verify'],
            ['Eligibility Verification', route('verification.eligibility'), 'verification/eligibility*', 'eligibility.verify'],
            ['Principal Approval', route('verification.principal'), 'verification/principal*', 'admissions.approve'],
            ['Verification History', route('verification.history'), 'verification/history*'],
        ]],
        ['label' => 'Students', 'icon' => 'people', 'perm' => ['students.view', 'students.manage'], 'children' => [
            ['All Students', route('students.index'), 'students'], ['Add Student', route('students.create'), 'students/create', 'students.manage'],
        ]],

        ['section' => 'Academic Operations', 'perm' => ['attendance.view', 'attendance.manage', 'staff_attendance.manage', 'exams.view', 'exams.manage', 'marks.enter']],
        ['label' => 'Attendance', 'icon' => 'calendar-check', 'perm' => ['attendance.view', 'attendance.manage', 'staff_attendance.manage'], 'children' => [
            ['Mark Student Attendance', route('attendance.students'), 'attendance/students', 'attendance.manage'],
            ['Student Attendance Report', route('attendance.students.report'), 'attendance/students/report', ['attendance.view', 'attendance.manage']],
            ['Mark Staff Attendance', route('attendance.staff'), 'attendance/staff', 'staff_attendance.manage'],
            ['Staff Attendance Report', route('attendance.staff.report'), 'attendance/staff/report', 'staff_attendance.manage'],
        ]],
        ['label' => 'Examinations', 'icon' => 'journal-text', 'perm' => ['exams.view', 'exams.manage', 'marks.enter'], 'children' => [
            ['Examinations', route('exams.index'), 'exams*'], ['Grade Scale', $m('grades'), 'masters/grades*', 'exams.manage'],
        ]],

        ['section' => 'Finance', 'perm' => ['fees.view', 'fees.collect', 'fees.manage', 'accounts.view']],
        ['label' => 'Fees', 'icon' => 'cash-coin', 'perm' => ['fees.view', 'fees.collect', 'fees.manage'], 'children' => [
            ['Collect Fee', route('fees.collect.search'), 'fees/collect', 'fees.collect'], ['Invoices', route('fees.invoices.index'), 'fees/invoices*'],
            ['Payments & Receipts', route('fees.payments.index'), 'fees/payments*'], ['Outstanding Fees', route('fees.outstanding'), 'fees/outstanding'],
            ['Fee Structures', route('fees.structures.index'), 'fees/structures*'], ['Fee Categories', $m('fee-categories'), 'masters/fee-categories*', 'fees.manage'],
            ['Concessions', route('fees.concessions.index'), 'fees/concessions'], ['Scholarships', route('fees.scholarships.index'), 'fees/scholarships'],
        ]],
        ['label' => 'Accounts', 'icon' => 'bank', 'perm' => ['accounts.view', 'accounts.manage'], 'children' => [
            ['Daily Collection', route('accounts.daily'), 'accounts/daily-collection'], ['Income', route('accounts.incomes'), 'accounts/incomes'],
            ['Expenses', route('accounts.expenses'), 'accounts/expenses'], ['Cashbook', route('accounts.cashbook'), 'accounts/cashbook'],
            ['Bankbook', route('accounts.bankbook'), 'accounts/bankbook'], ['Financial Summary', route('accounts.summary'), 'accounts/summary'],
            ['Account Heads', $m('account-heads'), 'masters/account-heads*', 'accounts.manage'], ['Bank Accounts', $m('bank-accounts'), 'masters/bank-accounts*', 'accounts.manage'],
        ]],

        ['section' => 'Staff & Services', 'perm' => ['hr.view', 'payroll.manage', 'leaves.apply', 'leaves.approve', 'library.view', 'certificates.view', 'certificates.issue']],
        ['label' => 'Staff & HR', 'icon' => 'person-workspace', 'perm' => ['hr.view', 'hr.manage', 'payroll.manage', 'leaves.apply', 'leaves.approve'], 'children' => [
            ['Employees', route('employees.index'), 'employees*', ['hr.view', 'hr.manage']], ['Designations', $m('designations'), 'masters/designations*', 'hr.manage'],
            ['Leave Types', $m('leave-types'), 'masters/leave-types*', 'hr.manage'], ['Leave Management', route('leaves.index'), 'leaves*'],
            ['Payroll', route('payroll.index'), 'payroll*', 'payroll.manage'],
        ]],
        ['label' => 'Library', 'icon' => 'book', 'perm' => ['library.view', 'library.manage', 'library.issue'], 'children' => [
            ['Books', route('library.books'), 'library/books'], ['Book Categories', $m('book-categories'), 'masters/book-categories*', 'library.manage'],
            ['Issue / Return', route('library.issues'), 'library/issues'], ['Library Fines', route('library.fines'), 'library/fines'],
        ]],
        ['label' => 'Certificates', 'icon' => 'file-earmark-text', 'perm' => ['certificates.view', 'certificates.issue'], 'children' => [
            ['Issue Certificate', route('certificates.create'), 'certificates/create', 'certificates.issue'], ['Certificate Register', route('certificates.index'), 'certificates'],
            ['Certificate Templates', $m('certificate-types'), 'masters/certificate-types*', 'certificates.issue'],
        ]],

        ['section' => 'Insights & Communication', 'perm' => ['reports.view', 'reports.financial', 'notifications.manage']],
        ['label' => 'Reports', 'icon' => 'bar-chart-line', 'url' => route('reports.index'), 'perm' => ['reports.view', 'reports.financial'], 'active' => 'reports*'],
        ['label' => 'Notifications', 'icon' => 'megaphone', 'perm' => 'notifications.manage', 'children' => [
            ['Send Notification', route('notifications.create'), 'notifications/create'], ['Sent Notifications', route('notifications.manage'), 'notifications/manage'],
            ['Email / SMS Log', route('notifications.messages'), 'message-logs'],
        ]],

        ['section' => 'Administration', 'perm' => ['users.manage', 'roles.manage', 'settings.manage', 'audit.view', 'backup.manage']],
        ['label' => 'Users & Security', 'icon' => 'shield-lock', 'perm' => ['users.manage', 'roles.manage', 'audit.view'], 'children' => [
            ['Users', route('users.index'), 'users*', 'users.manage'], ['Roles & Permissions', route('roles.index'), 'roles*', 'roles.manage'],
            ['Login History', route('users.loginHistory'), 'login-history', 'users.manage'], ['Audit Logs', route('activity.index'), 'activity-logs', 'audit.view'],
        ]],
        ['label' => 'System Settings', 'icon' => 'gear', 'url' => route('settings.edit'), 'perm' => 'settings.manage', 'active' => 'settings*'],
        ['label' => 'Backup & Restore', 'icon' => 'database-check', 'url' => route('backups.index'), 'perm' => 'backup.manage', 'active' => 'backups*'],
        ['label' => 'Software Updates', 'icon' => 'cloud-arrow-down', 'url' => route('updates.index'), 'perm' => null, 'active' => 'updates*',
            'show' => $u->isSuperAdmin() || $u->hasRole('trust-admin')],
        ['label' => 'Licence', 'icon' => 'key', 'url' => route('licence.index'), 'perm' => null, 'active' => 'licence*',
            'show' => $u->isSuperAdmin() || $u->hasRole('trust-admin')],
    ];
    $allowed = fn ($p) => $p === null || $u->hasAnyPermission((array) $p);
@endphp
<nav class="cs-menu">
    @foreach ($menu as $i => $item)
        @continue(! $allowed($item['perm'] ?? null))
        @continue(array_key_exists('show', $item) && ! $item['show'])
        @if (isset($item['section']))
            <div class="menu-section">{{ $item['section'] }}</div>
        @elseif (isset($item['children']))
            @php
                $children = array_filter($item['children'], fn ($c) => $allowed($c[3] ?? null));
                $open = collect($children)->contains(fn ($c) => request()->is($c[2]));
            @endphp
            @continue(empty($children))
            <button class="menu-link {{ $open ? 'active' : '' }}" type="button" data-bs-toggle="collapse" data-bs-target="#menu{{ $i }}" aria-expanded="{{ $open ? 'true' : 'false' }}">
                <i class="bi bi-{{ $item['icon'] }}"></i><span class="menu-text">{{ $item['label'] }}</span><i class="bi bi-chevron-right chev"></i>
            </button>
            <div class="collapse submenu {{ $open ? 'show' : '' }}" id="menu{{ $i }}">
                @foreach ($children as $c)
                    <a href="{{ $c[1] }}" class="{{ request()->is($c[2]) ? 'active' : '' }}">{{ $c[0] }}</a>
                @endforeach
            </div>
        @else
            <a href="{{ $item['url'] }}" class="menu-link {{ request()->is($item['active']) ? 'active' : '' }}" title="{{ $item['label'] }}">
                <i class="bi bi-{{ $item['icon'] }}"></i><span class="menu-text">{{ $item['label'] }}</span>
            </a>
        @endif
    @endforeach
</nav>
