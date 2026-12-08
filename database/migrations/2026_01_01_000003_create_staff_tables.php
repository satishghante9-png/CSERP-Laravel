<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Staff and HR: designations, employees, staff attendance, leaves, salary and payroll.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('designations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('staff_type', 20)->default('teaching'); // teaching, non-teaching
            $table->timestamps();
            $table->unique(['college_id', 'name']);
        });

        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->restrictOnDelete();
            $table->foreignId('campus_id')->nullable()->constrained('campuses')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('designation_id')->nullable()->constrained('designations')->nullOnDelete();
            $table->string('employee_code', 30)->unique();
            $table->string('first_name', 100);
            $table->string('last_name', 100)->nullable();
            $table->string('gender', 10)->nullable();
            $table->date('dob')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 20)->nullable();
            $table->text('address')->nullable();
            $table->string('qualification')->nullable();
            $table->decimal('experience_years', 4, 1)->default(0);
            $table->date('joining_date')->nullable();
            $table->string('employment_type', 20)->default('permanent'); // permanent, contract, visiting
            $table->string('staff_type', 20)->default('teaching');
            $table->string('pan_no', 20)->nullable();
            $table->string('bank_name', 100)->nullable();
            $table->string('bank_account_no', 40)->nullable();
            $table->string('ifsc_code', 20)->nullable();
            $table->string('photo')->nullable();
            $table->string('status', 20)->default('active'); // active, resigned, retired, terminated
            $table->timestamps();
            $table->softDeletes();
            $table->index(['college_id', 'status']);
        });

        Schema::table('departments', function (Blueprint $table) {
            $table->foreign('hod_employee_id')->references('id')->on('employees')->nullOnDelete();
        });
        Schema::table('divisions', function (Blueprint $table) {
            $table->foreign('class_teacher_id')->references('id')->on('employees')->nullOnDelete();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->foreign('employee_id')->references('id')->on('employees')->nullOnDelete();
        });

        Schema::create('staff_attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->date('attendance_date');
            $table->string('status', 20); // present, absent, half_day, leave, late
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->string('remarks')->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['employee_id', 'attendance_date']);
            $table->index(['college_id', 'attendance_date']);
        });

        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->string('name', 100);
            $table->unsignedSmallInteger('days_per_year')->default(12);
            $table->boolean('is_paid')->default(true);
            $table->timestamps();
            $table->unique(['college_id', 'name']);
        });

        Schema::create('leaves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types')->restrictOnDelete();
            $table->date('from_date');
            $table->date('to_date');
            $table->decimal('days', 5, 1);
            $table->text('reason');
            $table->string('status', 20)->default('pending'); // pending, approved, rejected, cancelled
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('approver_remarks')->nullable();
            $table->timestamps();
            $table->index(['college_id', 'status']);
        });

        Schema::create('salary_structures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('employee_id')->unique()->constrained('employees')->cascadeOnDelete();
            $table->decimal('basic', 12, 2)->default(0);
            $table->decimal('hra', 12, 2)->default(0);
            $table->decimal('da', 12, 2)->default(0);
            $table->decimal('ta', 12, 2)->default(0);
            $table->decimal('other_allowances', 12, 2)->default(0);
            $table->decimal('pf', 12, 2)->default(0);
            $table->decimal('professional_tax', 12, 2)->default(0);
            $table->decimal('tds', 12, 2)->default(0);
            $table->decimal('other_deductions', 12, 2)->default(0);
            $table->date('effective_from')->nullable();
            $table->timestamps();
        });

        Schema::create('payroll_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->decimal('working_days', 5, 1);
            $table->decimal('paid_days', 5, 1);
            $table->decimal('basic', 12, 2);
            $table->decimal('hra', 12, 2)->default(0);
            $table->decimal('da', 12, 2)->default(0);
            $table->decimal('ta', 12, 2)->default(0);
            $table->decimal('other_allowances', 12, 2)->default(0);
            $table->decimal('gross_salary', 12, 2);
            $table->decimal('pf', 12, 2)->default(0);
            $table->decimal('professional_tax', 12, 2)->default(0);
            $table->decimal('tds', 12, 2)->default(0);
            $table->decimal('other_deductions', 12, 2)->default(0);
            $table->decimal('total_deductions', 12, 2);
            $table->decimal('net_salary', 12, 2);
            $table->string('status', 20)->default('generated'); // generated, paid
            $table->date('paid_on')->nullable();
            $table->string('payment_mode', 20)->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['employee_id', 'year', 'month']);
            $table->index(['college_id', 'year', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_records');
        Schema::dropIfExists('salary_structures');
        Schema::dropIfExists('leaves');
        Schema::dropIfExists('leave_types');
        Schema::dropIfExists('staff_attendance');
        Schema::table('users', fn (Blueprint $t) => $t->dropForeign(['employee_id']));
        Schema::table('divisions', fn (Blueprint $t) => $t->dropForeign(['class_teacher_id']));
        Schema::table('departments', fn (Blueprint $t) => $t->dropForeign(['hod_employee_id']));
        Schema::dropIfExists('employees');
        Schema::dropIfExists('designations');
    }
};
