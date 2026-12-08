<?php

/*
|--------------------------------------------------------------------------
| CampusSetuERP roles and permissions
|--------------------------------------------------------------------------
| Seeded by database/seeders/RolePermissionSeeder.php. Role permissions can
| later be changed from Users > Roles & Permissions.
*/

return [
    'modules' => [
        'Dashboard' => ['dashboard.view' => 'View dashboard'],
        'Institution' => ['institution.manage' => 'Manage trusts, colleges and campuses'],
        'Academics' => [
            'academic.view' => 'View academic setup and timetables',
            'academic.manage' => 'Manage departments, courses, classes, subjects, calendar, timetable, faculty allocation',
        ],
        'Admissions' => [
            'admissions.view' => 'View applications and admission reports',
            'admissions.manage' => 'Create / edit applications, upload documents, confirm admission, merit lists',
            'admissions.approve' => 'Principal final approval',
            'admissions.cancel' => 'Cancel admissions',
        ],
        'Verification' => [
            'documents.verify' => 'Verify (approve / reject) admission documents',
            'eligibility.verify' => 'Verify admission eligibility',
        ],
        'Students' => [
            'students.view' => 'View student profiles',
            'students.manage' => 'Create / edit students, change status, enrollments',
            'students.documents' => 'Upload / download student documents',
        ],
        'Attendance' => [
            'attendance.view' => 'View student attendance reports',
            'attendance.manage' => 'Mark student attendance',
            'staff_attendance.manage' => 'Mark staff attendance',
        ],
        'Examinations' => [
            'exams.view' => 'View examinations and results',
            'exams.manage' => 'Create exams, exam timetable, compute results',
            'marks.enter' => 'Enter marks',
            'results.publish' => 'Publish results',
        ],
        'Fees' => [
            'fees.view' => 'View fee structures, invoices and payments',
            'fees.manage' => 'Manage fee structures, invoices and scholarships',
            'fees.collect' => 'Collect fees and print receipts',
            'fees.cancel' => 'Cancel payments / receipts',
            'concessions.manage' => 'Grant fee concessions',
        ],
        'Accounts' => [
            'accounts.view' => 'View cashbook, bankbook and financial reports',
            'accounts.manage' => 'Record incomes and expenses',
        ],
        'HR & Payroll' => [
            'hr.view' => 'View staff',
            'hr.manage' => 'Manage staff, designations, salary structures',
            'payroll.manage' => 'Generate and pay payroll',
            'leaves.apply' => 'Apply for leave',
            'leaves.approve' => 'Approve / reject leave',
        ],
        'Library' => [
            'library.view' => 'View library',
            'library.manage' => 'Manage books and categories',
            'library.issue' => 'Issue / return books, collect fines',
        ],
        'Certificates' => [
            'certificates.view' => 'View certificate register',
            'certificates.issue' => 'Issue certificates',
        ],
        'Reports' => [
            'reports.view' => 'View academic / student reports',
            'reports.financial' => 'View financial reports',
        ],
        'Notifications' => [
            'notifications.view' => 'View notifications',
            'notifications.manage' => 'Send notifications (system / email / SMS)',
        ],
        'Administration' => [
            'settings.manage' => 'System settings',
            'users.manage' => 'Manage users and reset passwords',
            'roles.manage' => 'Manage role permissions',
            'audit.view' => 'View audit / activity logs',
            'backup.manage' => 'Database backup and restore',
        ],
        'Student Portal' => ['portal.student' => 'Student self-service portal'],
    ],

    'roles' => [
        'super-admin' => ['Super Admin', 1, 'Full access to every trust, college and module', '*'],
        'trust-admin' => ['Trust Admin', 2, 'All colleges of the trust', [
            'dashboard.view', 'institution.manage', 'academic.view', 'academic.manage', 'admissions.view', 'admissions.manage', 'admissions.cancel',
            'students.view', 'students.manage', 'students.documents', 'attendance.view', 'exams.view', 'fees.view', 'fees.manage',
            'accounts.view', 'hr.view', 'hr.manage', 'library.view', 'certificates.view', 'reports.view', 'reports.financial',
            'notifications.view', 'notifications.manage', 'settings.manage', 'users.manage', 'audit.view',
        ]],
        'college-admin' => ['College Admin', 3, 'Administration of one college', [
            'dashboard.view', 'academic.view', 'academic.manage', 'admissions.view', 'admissions.manage', 'admissions.cancel',
            'students.view', 'students.manage', 'students.documents', 'attendance.view', 'attendance.manage', 'staff_attendance.manage',
            'exams.view', 'exams.manage', 'marks.enter', 'fees.view', 'fees.manage', 'fees.collect', 'concessions.manage', 'accounts.view',
            'hr.view', 'hr.manage', 'leaves.approve', 'library.view', 'library.manage', 'library.issue', 'certificates.view', 'certificates.issue',
            'reports.view', 'reports.financial', 'notifications.view', 'notifications.manage', 'settings.manage', 'users.manage', 'audit.view',
        ]],
        'principal' => ['Principal', 4, 'Final admission approval, academic and financial oversight', [
            'dashboard.view', 'academic.view', 'academic.manage', 'admissions.view', 'admissions.approve', 'admissions.cancel', 'students.view',
            'students.documents', 'attendance.view', 'exams.view', 'results.publish', 'fees.view', 'concessions.manage', 'accounts.view',
            'hr.view', 'leaves.approve', 'library.view', 'certificates.view', 'certificates.issue', 'reports.view', 'reports.financial',
            'notifications.view', 'notifications.manage', 'audit.view',
        ]],
        'admission-officer' => ['Admission Officer', 5, 'Applications, merit lists and admission confirmation', [
            'dashboard.view', 'academic.view', 'admissions.view', 'admissions.manage', 'students.view', 'students.manage', 'students.documents',
            'reports.view', 'notifications.view', 'certificates.view',
        ]],
        'document-officer' => ['Document Verification Officer', 6, 'Verifies admission documents', [
            'dashboard.view', 'admissions.view', 'documents.verify', 'students.view', 'students.documents', 'notifications.view',
        ]],
        'eligibility-officer' => ['Eligibility Officer', 6, 'Verifies admission eligibility', [
            'dashboard.view', 'admissions.view', 'eligibility.verify', 'students.view', 'notifications.view',
        ]],
        'accountant' => ['Accountant', 5, 'Fees, receipts and accounts', [
            'dashboard.view', 'students.view', 'fees.view', 'fees.manage', 'fees.collect', 'fees.cancel', 'concessions.manage',
            'accounts.view', 'accounts.manage', 'payroll.manage', 'hr.view', 'reports.financial', 'notifications.view', 'leaves.apply',
        ]],
        'hod' => ['HOD', 5, 'Head of Department', [
            'dashboard.view', 'academic.view', 'academic.manage', 'students.view', 'attendance.view', 'attendance.manage', 'exams.view',
            'marks.enter', 'hr.view', 'leaves.apply', 'leaves.approve', 'reports.view', 'notifications.view', 'notifications.manage', 'library.view',
        ]],
        'faculty' => ['Faculty', 7, 'Teaching staff', [
            'dashboard.view', 'academic.view', 'students.view', 'attendance.view', 'attendance.manage', 'exams.view', 'marks.enter',
            'leaves.apply', 'notifications.view', 'library.view',
        ]],
        'exam-officer' => ['Examination Officer', 5, 'Examinations, marks and results', [
            'dashboard.view', 'academic.view', 'students.view', 'exams.view', 'exams.manage', 'marks.enter', 'results.publish',
            'reports.view', 'notifications.view', 'leaves.apply',
        ]],
        'librarian' => ['Librarian', 6, 'Library management', [
            'dashboard.view', 'students.view', 'library.view', 'library.manage', 'library.issue', 'notifications.view', 'leaves.apply', 'reports.view',
        ]],
        'hr-manager' => ['HR Manager', 5, 'Staff, attendance, leave and payroll', [
            'dashboard.view', 'hr.view', 'hr.manage', 'payroll.manage', 'staff_attendance.manage', 'leaves.apply', 'leaves.approve',
            'reports.view', 'notifications.view', 'notifications.manage',
        ]],
        'student' => ['Student', 9, 'Student self-service portal', ['portal.student', 'notifications.view']],
    ],
];
