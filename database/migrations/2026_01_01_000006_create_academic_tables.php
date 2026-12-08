<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Academics: calendar, timetables, faculty allocation, attendance and examinations.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_calendar_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->string('title');
            $table->string('type', 20)->default('event'); // holiday, exam, event, meeting
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->index(['college_id', 'start_date']);
        });

        Schema::create('faculty_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('division_id')->nullable()->constrained('divisions')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['academic_year_id', 'subject_id', 'class_id', 'division_id'], 'faculty_alloc_unique');
        });

        Schema::create('timetables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('division_id')->nullable()->constrained('divisions')->cascadeOnDelete();
            $table->string('name');
            $table->date('effective_from')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('timetable_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('timetable_id')->constrained('timetables')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 1=Mon ... 7=Sun
            $table->unsignedTinyInteger('period_no');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->string('room', 30)->nullable();
            $table->timestamps();
            $table->unique(['timetable_id', 'day_of_week', 'period_no']);
        });

        Schema::create('attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->nullable()->constrained('academic_years')->nullOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('division_id')->nullable()->constrained('divisions')->cascadeOnDelete();
            $table->foreignId('subject_id')->nullable()->constrained('subjects')->nullOnDelete();
            $table->date('attendance_date');
            $table->unsignedTinyInteger('period_no')->default(0); // 0 = whole day
            $table->foreignId('taken_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['college_id', 'attendance_date']);
            $table->index(['class_id', 'division_id', 'attendance_date']);
        });

        Schema::create('attendance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attendance_id')->constrained('attendance')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('status', 10); // present, absent, late, leave
            $table->string('remarks')->nullable();
            $table->timestamps();
            $table->unique(['attendance_id', 'student_id']);
            $table->index(['student_id', 'status']);
        });

        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->string('name', 5);
            $table->decimal('min_percent', 5, 2);
            $table->decimal('max_percent', 5, 2);
            $table->decimal('grade_point', 4, 2)->default(0);
            $table->string('remark', 50)->nullable();
            $table->timestamps();
            $table->unique(['college_id', 'name']);
        });

        Schema::create('examinations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('course_id')->constrained('courses')->restrictOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete();
            $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->string('name');
            $table->string('exam_type', 20)->default('semester'); // internal, semester, practical, final
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('status', 20)->default('scheduled'); // scheduled, ongoing, completed, published
            $table->timestamp('result_published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['college_id', 'status']);
        });

        Schema::create('exam_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examination_id')->constrained('examinations')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->restrictOnDelete();
            $table->date('exam_date')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->decimal('max_theory', 6, 2)->default(60);
            $table->decimal('max_internal', 6, 2)->default(20);
            $table->decimal('max_practical', 6, 2)->default(20);
            $table->decimal('passing_percent', 5, 2)->default(40);
            $table->timestamps();
            $table->unique(['examination_id', 'subject_id']);
        });

        Schema::create('marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exam_subject_id')->constrained('exam_subjects')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->decimal('theory_marks', 6, 2)->default(0);
            $table->decimal('internal_marks', 6, 2)->default(0);
            $table->decimal('practical_marks', 6, 2)->default(0);
            $table->decimal('total_marks', 6, 2)->default(0);
            $table->string('grade', 5)->nullable();
            $table->boolean('is_absent')->default(false);
            $table->boolean('is_pass')->default(false);
            $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['exam_subject_id', 'student_id']);
        });

        Schema::create('results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('examination_id')->constrained('examinations')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->decimal('total_marks', 8, 2);
            $table->decimal('max_marks', 8, 2);
            $table->decimal('percentage', 5, 2);
            $table->string('grade', 5)->nullable();
            $table->decimal('sgpa', 4, 2)->nullable();
            $table->string('result_status', 10); // pass, fail, atkt
            $table->unsignedInteger('rank')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();
            $table->unique(['examination_id', 'student_id']);
        });
    }

    public function down(): void
    {
        foreach (['results', 'marks', 'exam_subjects', 'examinations', 'grades', 'attendance_records', 'attendance', 'timetable_entries', 'timetables', 'faculty_allocations', 'academic_calendar_events'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
