<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdmissionController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\CertificateController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ExaminationController;
use App\Http\Controllers\FeeController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\LibraryController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OnlineAdmissionController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\TimetableController;
use App\Http\Controllers\LicenceController;
use App\Http\Controllers\UpdateController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

// ---------------- Guest: authentication ----------------
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.attempt');
    Route::get('forgot-password', [PasswordController::class, 'requestForm'])->name('password.request');
    Route::post('forgot-password', [PasswordController::class, 'sendLink'])->middleware('throttle:5,1')->name('password.email');
    Route::get('reset-password/{token}', [PasswordController::class, 'resetForm'])->name('password.reset');
    Route::post('reset-password', [PasswordController::class, 'reset'])->middleware('throttle:5,1')->name('password.update');
});

// ---------------- Public online admission ----------------
Route::prefix('apply')->name('apply.')->middleware('throttle:30,1')->group(function () {
    Route::get('/', [OnlineAdmissionController::class, 'form'])->name('form');
    Route::post('/', [OnlineAdmissionController::class, 'submit'])->name('submit');
    Route::get('courses', [OnlineAdmissionController::class, 'courses'])->name('courses');
    Route::get('success/{applicationNo}', [OnlineAdmissionController::class, 'success'])->where('applicationNo', '.*')->name('success');
    Route::get('status', [OnlineAdmissionController::class, 'statusForm'])->name('status');
    Route::post('status', [OnlineAdmissionController::class, 'statusLookup'])->name('status.lookup');
    Route::post('status/upload', [OnlineAdmissionController::class, 'reupload'])->name('status.upload');
});

// ---------------- Authenticated ----------------
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('change-password', [PasswordController::class, 'changeForm'])->name('password.change');
    Route::post('change-password', [PasswordController::class, 'change'])->name('password.change.update');
    Route::post('switch-college', [DashboardController::class, 'switchCollege'])->name('college.switch');

    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Notifications (everyone)
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.readAll');
    Route::middleware('permission:notifications.manage')->group(function () {
        Route::get('notifications/manage', [NotificationController::class, 'manage'])->name('notifications.manage');
        Route::get('notifications/create', [NotificationController::class, 'create'])->name('notifications.create');
        Route::post('notifications', [NotificationController::class, 'store'])->name('notifications.store');
        Route::delete('notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');
        Route::get('message-logs', [NotificationController::class, 'messageLogs'])->name('notifications.messages');
    });

    // Generic master data (permissions are checked per master type inside the controller)
    Route::get('masters/{type}', [MasterController::class, 'index'])->name('masters.index');
    Route::get('masters/{type}/create', [MasterController::class, 'create'])->name('masters.create');
    Route::post('masters/{type}', [MasterController::class, 'store'])->name('masters.store');
    Route::get('masters/{type}/{id}/edit', [MasterController::class, 'edit'])->name('masters.edit');
    Route::put('masters/{type}/{id}', [MasterController::class, 'update'])->name('masters.update');
    Route::delete('masters/{type}/{id}', [MasterController::class, 'destroy'])->name('masters.destroy');
    Route::get('options/{source}', [MasterController::class, 'optionsJson'])->middleware('permission:dashboard.view')->name('masters.options');

    // Users, roles, security logs
    Route::middleware('permission:users.manage')->group(function () {
        Route::resource('users', UserController::class)->except('show');
        Route::post('users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.resetPassword');
        Route::post('users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');
        Route::get('login-history', [UserController::class, 'loginHistory'])->name('users.loginHistory');
    });
    Route::middleware('permission:roles.manage')->group(function () {
        Route::get('roles', [UserController::class, 'roles'])->name('roles.index');
        Route::get('roles/{role}/permissions', [UserController::class, 'editRole'])->name('roles.edit');
        Route::put('roles/{role}/permissions', [UserController::class, 'updateRole'])->name('roles.update');
    });
    Route::get('activity-logs', [UserController::class, 'activityLogs'])->middleware('permission:audit.view')->name('activity.index');

    // Admissions
    Route::prefix('admissions')->name('admissions.')->group(function () {
        Route::middleware('permission:admissions.view|admissions.manage|documents.verify|eligibility.verify|admissions.approve')->group(function () {
            Route::get('/', [AdmissionController::class, 'index'])->name('index');
            Route::get('merit-lists', [AdmissionController::class, 'meritLists'])->name('merit.index');
            Route::get('merit-lists/{meritList}', [AdmissionController::class, 'meritShow'])->name('merit.show');
            Route::get('{admission}', [AdmissionController::class, 'show'])->whereNumber('admission')->name('show');
            Route::get('{admission}/print', [AdmissionController::class, 'print'])->name('print');
        });
        Route::middleware('permission:admissions.manage')->group(function () {
            Route::get('create', [AdmissionController::class, 'create'])->name('create');
            Route::post('/', [AdmissionController::class, 'store'])->name('store');
            Route::get('{admission}/edit', [AdmissionController::class, 'edit'])->name('edit');
            Route::put('{admission}', [AdmissionController::class, 'update'])->name('update');
            Route::post('{admission}/documents', [AdmissionController::class, 'uploadDocument'])->name('documents.upload');
            Route::post('{admission}/admit', [AdmissionController::class, 'admit'])->name('admit');
            Route::post('merit-lists', [AdmissionController::class, 'meritGenerate'])->name('merit.generate');
        });
        Route::post('{admission}/cancel', [AdmissionController::class, 'cancel'])->middleware('permission:admissions.cancel')->name('cancel');
    });

    // Verification workflow
    Route::prefix('verification')->name('verification.')->group(function () {
        Route::get('documents', [VerificationController::class, 'documents'])->middleware('permission:documents.verify')->name('documents');
        Route::post('documents/{document}', [VerificationController::class, 'verifyDocument'])->middleware('permission:documents.verify')->name('documents.verify');
        Route::get('eligibility', [VerificationController::class, 'eligibility'])->middleware('permission:eligibility.verify')->name('eligibility');
        Route::post('eligibility/{admission}', [VerificationController::class, 'verifyEligibility'])->middleware('permission:eligibility.verify')->name('eligibility.verify');
        Route::get('principal', [VerificationController::class, 'principal'])->middleware('permission:admissions.approve')->name('principal');
        Route::post('principal/{admission}', [VerificationController::class, 'principalDecision'])->middleware('permission:admissions.approve')->name('principal.decide');
        Route::get('history', [VerificationController::class, 'history'])->middleware('permission:documents.verify|eligibility.verify|admissions.approve|admissions.view')->name('history');
    });

    // Secure file access
    Route::get('files/admission-document/{document}', [FileController::class, 'admissionDocument'])->name('files.admissionDocument');
    Route::get('files/student-document/{document}', [FileController::class, 'studentDocument'])->name('files.studentDocument');
    Route::get('files/application-photo/{admission}', [FileController::class, 'applicationPhoto'])->name('files.applicationPhoto');
    Route::get('files/student-photo/{student}', [FileController::class, 'studentPhoto'])->name('files.studentPhoto');
    Route::get('files/employee-photo/{employee}', [FileController::class, 'employeePhoto'])->name('files.employeePhoto');

    // Students
    Route::middleware('permission:students.view|students.manage')->group(function () {
        Route::get('students', [StudentController::class, 'index'])->name('students.index');
        Route::get('students/{student}', [StudentController::class, 'show'])->whereNumber('student')->name('students.show');
        Route::get('students/{student}/id-card', [StudentController::class, 'idCard'])->name('students.idCard');
        Route::get('student-search', [StudentController::class, 'search'])->name('students.search');
    });
    Route::middleware('permission:students.manage')->group(function () {
        Route::get('students/create', [StudentController::class, 'create'])->name('students.create');
        Route::post('students', [StudentController::class, 'store'])->name('students.store');
        Route::get('students/{student}/edit', [StudentController::class, 'edit'])->name('students.edit');
        Route::put('students/{student}', [StudentController::class, 'update'])->name('students.update');
        Route::delete('students/{student}', [StudentController::class, 'destroy'])->name('students.destroy');
        Route::post('students/{student}/status', [StudentController::class, 'changeStatus'])->name('students.status');
        Route::post('students/{student}/enroll', [StudentController::class, 'enroll'])->name('students.enroll');
        Route::post('students/{student}/create-login', [StudentController::class, 'createLogin'])->name('students.createLogin');
    });
    Route::post('students/{student}/documents', [StudentController::class, 'uploadDocument'])->middleware('permission:students.documents|students.manage')->name('students.documents.upload');
    Route::delete('student-documents/{document}', [StudentController::class, 'deleteDocument'])->middleware('permission:students.documents|students.manage')->name('students.documents.delete');

    // Academics
    Route::middleware('permission:academic.view|academic.manage')->group(function () {
        Route::get('timetables', [TimetableController::class, 'index'])->name('timetables.index');
        Route::get('timetables/{timetable}', [TimetableController::class, 'show'])->whereNumber('timetable')->name('timetables.show');
    });
    Route::middleware('permission:academic.manage')->group(function () {
        Route::get('timetables/create', [TimetableController::class, 'create'])->name('timetables.create');
        Route::post('timetables', [TimetableController::class, 'store'])->name('timetables.store');
        Route::put('timetables/{timetable}', [TimetableController::class, 'update'])->name('timetables.update');
        Route::delete('timetables/{timetable}', [TimetableController::class, 'destroy'])->name('timetables.destroy');
    });

    // Attendance
    Route::prefix('attendance')->name('attendance.')->group(function () {
        Route::get('students', [AttendanceController::class, 'studentForm'])->middleware('permission:attendance.manage')->name('students');
        Route::post('students', [AttendanceController::class, 'studentSave'])->middleware('permission:attendance.manage')->name('students.save');
        Route::get('students/report', [AttendanceController::class, 'studentReport'])->middleware('permission:attendance.view|attendance.manage')->name('students.report');
        Route::get('staff', [AttendanceController::class, 'staffForm'])->middleware('permission:staff_attendance.manage')->name('staff');
        Route::post('staff', [AttendanceController::class, 'staffSave'])->middleware('permission:staff_attendance.manage')->name('staff.save');
        Route::get('staff/report', [AttendanceController::class, 'staffReport'])->middleware('permission:staff_attendance.manage|hr.view')->name('staff.report');
    });

    // Examinations
    Route::prefix('exams')->name('exams.')->group(function () {
        Route::middleware('permission:exams.view|exams.manage|marks.enter')->group(function () {
            Route::get('/', [ExaminationController::class, 'index'])->name('index');
            Route::get('{exam}', [ExaminationController::class, 'show'])->whereNumber('exam')->name('show');
            Route::get('{exam}/results', [ExaminationController::class, 'results'])->name('results');
        });
        Route::middleware('permission:exams.manage')->group(function () {
            Route::get('create', [ExaminationController::class, 'create'])->name('create');
            Route::post('/', [ExaminationController::class, 'store'])->name('store');
            Route::get('{exam}/edit', [ExaminationController::class, 'edit'])->name('edit');
            Route::put('{exam}', [ExaminationController::class, 'update'])->name('update');
            Route::delete('{exam}', [ExaminationController::class, 'destroy'])->name('destroy');
            Route::post('{exam}/subjects', [ExaminationController::class, 'addSubject'])->name('subjects.store');
            Route::delete('exam-subjects/{examSubject}', [ExaminationController::class, 'removeSubject'])->name('subjects.destroy');
            Route::post('{exam}/compute', [ExaminationController::class, 'compute'])->name('compute');
        });
        Route::middleware('permission:marks.enter|exams.manage')->group(function () {
            Route::get('exam-subjects/{examSubject}/marks', [ExaminationController::class, 'marksForm'])->name('marks');
            Route::post('exam-subjects/{examSubject}/marks', [ExaminationController::class, 'marksSave'])->name('marks.save');
        });
        // students may open their own mark sheet; the controller checks permission / ownership
        Route::get('{exam}/marksheet/{student}', [ExaminationController::class, 'marksheet'])->name('marksheet');
        Route::post('{exam}/publish', [ExaminationController::class, 'publish'])->middleware('permission:results.publish')->name('publish');
    });

    // Fees
    Route::prefix('fees')->name('fees.')->group(function () {
        Route::middleware('permission:fees.view|fees.manage|fees.collect')->group(function () {
            Route::get('structures', [FeeController::class, 'structures'])->name('structures.index');
            Route::get('structures/{structure}', [FeeController::class, 'structureShow'])->whereNumber('structure')->name('structures.show');
            Route::get('invoices', [FeeController::class, 'invoices'])->name('invoices.index');
            Route::get('invoices/{invoice}', [FeeController::class, 'invoiceShow'])->whereNumber('invoice')->name('invoices.show');
            Route::get('payments', [FeeController::class, 'payments'])->name('payments.index');
            Route::get('receipts/{payment}', [FeeController::class, 'receipt'])->name('receipt');
            Route::get('outstanding', [FeeController::class, 'outstanding'])->name('outstanding');
            Route::get('scholarships', [FeeController::class, 'scholarships'])->name('scholarships.index');
            Route::get('concessions', [FeeController::class, 'concessions'])->name('concessions.index');
        });
        Route::middleware('permission:fees.manage')->group(function () {
            Route::get('structures/create', [FeeController::class, 'structureCreate'])->name('structures.create');
            Route::post('structures', [FeeController::class, 'structureStore'])->name('structures.store');
            Route::get('structures/{structure}/edit', [FeeController::class, 'structureEdit'])->name('structures.edit');
            Route::put('structures/{structure}', [FeeController::class, 'structureUpdate'])->name('structures.update');
            Route::delete('structures/{structure}', [FeeController::class, 'structureDestroy'])->name('structures.destroy');
            Route::post('structures/{structure}/generate', [FeeController::class, 'bulkInvoices'])->name('structures.generate');
            Route::post('invoices', [FeeController::class, 'invoiceStore'])->name('invoices.store');
            Route::post('invoices/{invoice}/cancel', [FeeController::class, 'invoiceCancel'])->name('invoices.cancel');
            Route::post('scholarships', [FeeController::class, 'scholarshipStore'])->name('scholarships.store');
            Route::post('scholarships/{scholarship}/status', [FeeController::class, 'scholarshipStatus'])->name('scholarships.status');
        });
        Route::post('invoices/{invoice}/concession', [FeeController::class, 'concessionStore'])->middleware('permission:concessions.manage')->name('concessions.store');
        Route::post('invoices/{invoice}/pay', [FeeController::class, 'collect'])->middleware('permission:fees.collect')->name('collect');
        Route::get('collect', [FeeController::class, 'collectSearch'])->middleware('permission:fees.collect')->name('collect.search');
        Route::post('payments/{payment}/cancel', [FeeController::class, 'cancelPayment'])->middleware('permission:fees.cancel')->name('payments.cancel');
    });

    // Accounts
    Route::prefix('accounts')->name('accounts.')->group(function () {
        Route::middleware('permission:accounts.view|accounts.manage')->group(function () {
            Route::get('incomes', [AccountController::class, 'incomes'])->name('incomes');
            Route::get('expenses', [AccountController::class, 'expenses'])->name('expenses');
            Route::get('cashbook', [AccountController::class, 'cashbook'])->name('cashbook');
            Route::get('bankbook', [AccountController::class, 'bankbook'])->name('bankbook');
            Route::get('daily-collection', [AccountController::class, 'dailyCollection'])->name('daily');
            Route::get('summary', [AccountController::class, 'summary'])->name('summary');
        });
        Route::middleware('permission:accounts.manage')->group(function () {
            Route::post('incomes', [AccountController::class, 'storeIncome'])->name('incomes.store');
            Route::delete('incomes/{income}', [AccountController::class, 'destroyIncome'])->name('incomes.destroy');
            Route::post('expenses', [AccountController::class, 'storeExpense'])->name('expenses.store');
            Route::delete('expenses/{expense}', [AccountController::class, 'destroyExpense'])->name('expenses.destroy');
        });
    });

    // HR & Payroll
    Route::middleware('permission:hr.view|hr.manage')->group(function () {
        Route::get('employees', [EmployeeController::class, 'index'])->name('employees.index');
        Route::get('employees/{employee}', [EmployeeController::class, 'show'])->whereNumber('employee')->name('employees.show');
    });
    Route::middleware('permission:hr.manage')->group(function () {
        Route::get('employees/create', [EmployeeController::class, 'create'])->name('employees.create');
        Route::post('employees', [EmployeeController::class, 'store'])->name('employees.store');
        Route::get('employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
        Route::put('employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
        Route::delete('employees/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');
        Route::put('employees/{employee}/salary', [EmployeeController::class, 'salary'])->name('employees.salary');
        Route::post('employees/{employee}/create-login', [EmployeeController::class, 'createLogin'])->name('employees.createLogin');
    });
    Route::prefix('payroll')->name('payroll.')->middleware('permission:payroll.manage')->group(function () {
        Route::get('/', [PayrollController::class, 'index'])->name('index');
        Route::post('generate', [PayrollController::class, 'generate'])->name('generate');
        Route::post('{payroll}/pay', [PayrollController::class, 'pay'])->name('pay');
    });
    Route::get('payroll/{payroll}/slip', [PayrollController::class, 'slip'])->name('payroll.slip');
    Route::prefix('leaves')->name('leaves.')->group(function () {
        Route::get('/', [EmployeeController::class, 'leaves'])->middleware('permission:leaves.apply|leaves.approve|hr.manage')->name('index');
        Route::post('/', [EmployeeController::class, 'applyLeave'])->middleware('permission:leaves.apply|hr.manage')->name('store');
        Route::post('{leave}/decide', [EmployeeController::class, 'decideLeave'])->middleware('permission:leaves.approve')->name('decide');
    });

    // Library
    Route::prefix('library')->name('library.')->group(function () {
        Route::middleware('permission:library.view|library.manage|library.issue')->group(function () {
            Route::get('books', [LibraryController::class, 'books'])->name('books');
            Route::get('issues', [LibraryController::class, 'issues'])->name('issues');
            Route::get('fines', [LibraryController::class, 'fines'])->name('fines');
        });
        Route::middleware('permission:library.manage')->group(function () {
            Route::post('books', [LibraryController::class, 'storeBook'])->name('books.store');
            Route::put('books/{book}', [LibraryController::class, 'updateBook'])->name('books.update');
            Route::delete('books/{book}', [LibraryController::class, 'destroyBook'])->name('books.destroy');
        });
        Route::middleware('permission:library.issue|library.manage')->group(function () {
            Route::post('issues', [LibraryController::class, 'issue'])->name('issue');
            Route::post('issues/{issue}/return', [LibraryController::class, 'returnBook'])->name('return');
            Route::post('fines/{fine}/pay', [LibraryController::class, 'payFine'])->name('fines.pay');
            Route::post('fines/{fine}/waive', [LibraryController::class, 'waiveFine'])->name('fines.waive');
        });
    });

    // Certificates
    Route::prefix('certificates')->name('certificates.')->group(function () {
        Route::get('/', [CertificateController::class, 'index'])->middleware('permission:certificates.view|certificates.issue')->name('index');
        Route::get('{certificate}/pdf', [CertificateController::class, 'pdf'])->middleware('permission:certificates.view|certificates.issue')->name('pdf');
        Route::middleware('permission:certificates.issue')->group(function () {
            Route::get('create', [CertificateController::class, 'create'])->name('create');
            Route::post('preview', [CertificateController::class, 'preview'])->name('preview');
            Route::post('/', [CertificateController::class, 'store'])->name('store');
            Route::post('{certificate}/cancel', [CertificateController::class, 'cancel'])->name('cancel');
        });
    });

    // Reports
    Route::get('reports', [ReportController::class, 'index'])->middleware('permission:reports.view|reports.financial')->name('reports.index');
    Route::get('reports/{key}', [ReportController::class, 'show'])->middleware('permission:reports.view|reports.financial')->name('reports.show');

    // Settings
    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
        Route::get('settings/bulk', [SettingController::class, 'bulkForm'])->name('settings.bulk');
        Route::post('settings/bulk/preview', [SettingController::class, 'bulkPreview'])->name('settings.bulk.preview');
        Route::post('settings/bulk/apply', [SettingController::class, 'bulkApply'])->name('settings.bulk.apply');
        Route::get('system-info', [SettingController::class, 'systemInfo'])->name('settings.system');
    });

    // Backups
    Route::prefix('backups')->name('backups.')->middleware('permission:backup.manage')->group(function () {
        Route::get('/', [BackupController::class, 'index'])->name('index');
        Route::post('database', [BackupController::class, 'database'])->name('database');
        Route::post('documents', [BackupController::class, 'documents'])->name('documents');
        Route::post('upload', [BackupController::class, 'upload'])->name('upload');
        Route::get('{backup}/download', [BackupController::class, 'download'])->name('download');
        Route::post('{backup}/restore', [BackupController::class, 'restore'])->name('restore');
        Route::delete('{backup}', [BackupController::class, 'destroy'])->name('destroy');
    });

    // Software updates (v1.0.2): upload + signature check + approval only; installing is done by the Windows update kit
    Route::prefix('updates')->name('updates.')->group(function () {
        Route::get('/', [UpdateController::class, 'index'])->name('index');
        Route::post('upload', [UpdateController::class, 'upload'])->middleware('throttle:10,1')->name('upload');
        Route::post('{id}/approve', [UpdateController::class, 'approve'])->middleware('throttle:10,1')->where('id', '[0-9A-Za-z]{26}')->name('approve');
        Route::post('{id}/withdraw', [UpdateController::class, 'withdraw'])->where('id', '[0-9A-Za-z]{26}')->name('withdraw');
    });

    // Licence (D5): enter, check and activate the SAISCOM licence key. Offline: nothing is sent to SAISCOM
    Route::prefix('licence')->name('licence.')->group(function () {
        Route::get('/', [LicenceController::class, 'index'])->name('index');
        Route::post('check', [LicenceController::class, 'check'])->middleware('throttle:20,1')->name('check');
        Route::post('activate', [LicenceController::class, 'activate'])->middleware('throttle:10,1')->name('activate');
        Route::post('cancel', [LicenceController::class, 'cancel'])->name('cancel');
    });

    // Student self-service portal
    Route::prefix('my')->name('portal.')->middleware('permission:portal.student')->group(function () {
        Route::get('profile', [PortalController::class, 'profile'])->name('profile');
        Route::get('fees', [PortalController::class, 'fees'])->name('fees');
        Route::get('attendance', [PortalController::class, 'attendance'])->name('attendance');
        Route::get('results', [PortalController::class, 'results'])->name('results');
        Route::get('timetable', [PortalController::class, 'timetable'])->name('timetable');
        Route::get('receipts/{payment}', [PortalController::class, 'receipt'])->name('receipt');
    });
});
