<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Students: profile, addresses, parents, documents, enrollments and history.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->restrictOnDelete();
            $table->foreignId('campus_id')->nullable()->constrained('campuses')->nullOnDelete();
            $table->foreignId('application_id')->nullable()->unique()->constrained('admission_applications')->nullOnDelete();
            $table->string('admission_no', 40)->unique(); // never duplicated
            $table->string('student_uid', 40)->unique();  // Student ID
            $table->string('roll_no', 20)->nullable();
            $table->string('first_name', 100);
            $table->string('middle_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->string('gender', 10);
            $table->date('dob');
            $table->string('email')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('aadhaar_no', 20)->nullable();
            $table->string('category', 20)->default('GENERAL');
            $table->string('religion', 50)->nullable();
            $table->string('nationality', 50)->default('Indian');
            $table->string('blood_group', 5)->nullable();
            $table->string('photo')->nullable();
            $table->foreignId('course_id')->constrained('courses')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->foreignId('division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->date('admission_date');
            $table->string('status', 20)->default('active'); // active, passed_out, left, cancelled, suspended
            $table->timestamps();
            $table->softDeletes();
            $table->index(['college_id', 'status']);
            $table->index(['college_id', 'course_id', 'class_id', 'division_id']);
        });

        Schema::table('admission_applications', function (Blueprint $table) {
            $table->foreign('student_id')->references('id')->on('students')->nullOnDelete();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->foreign('student_id')->references('id')->on('students')->nullOnDelete();
        });

        Schema::create('student_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('type', 20)->default('permanent'); // permanent, correspondence
            $table->text('address_line');
            $table->string('city', 100)->nullable();
            $table->string('district', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('pincode', 10)->nullable();
            $table->string('country', 60)->default('India');
            $table->timestamps();
            $table->unique(['student_id', 'type']);
        });

        Schema::create('student_parents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('relation', 20); // father, mother, guardian
            $table->string('name');
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('occupation')->nullable();
            $table->decimal('annual_income', 12, 2)->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'relation']);
        });

        Schema::create('student_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('document_type', 50);
            $table->string('title')->nullable();
            $table->string('original_name');
            $table->string('file_path');
            $table->string('mime_type', 100);
            $table->unsignedInteger('file_size');
            $table->string('source', 20)->default('upload'); // admission, upload
            $table->boolean('is_verified')->default(false);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['student_id', 'document_type']);
        });

        Schema::create('student_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('course_id')->constrained('courses')->restrictOnDelete();
            $table->foreignId('class_id')->nullable()->constrained('classes')->nullOnDelete();
            $table->foreignId('division_id')->nullable()->constrained('divisions')->nullOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete();
            $table->string('roll_no', 20)->nullable();
            $table->string('status', 20)->default('enrolled'); // enrolled, promoted, detained, left, completed
            $table->date('enrolled_on');
            $table->timestamps();
            $table->unique(['student_id', 'academic_year_id', 'course_id'], 'stu_enroll_unique');
        });

        Schema::create('student_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('event', 60);
            $table->string('description', 500);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_histories');
        Schema::dropIfExists('student_enrollments');
        Schema::dropIfExists('student_documents');
        Schema::dropIfExists('student_parents');
        Schema::dropIfExists('student_addresses');
        Schema::table('users', fn (Blueprint $t) => $t->dropForeign(['student_id']));
        Schema::table('admission_applications', fn (Blueprint $t) => $t->dropForeign(['student_id']));
        Schema::dropIfExists('students');
    }
};
