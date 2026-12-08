<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Institution structure: trusts -> colleges -> campuses, departments, courses,
 * academic years, semesters, classes, divisions and subjects.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trusts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 30)->unique();
            $table->string('registration_no', 100)->nullable();
            $table->string('chairman_name')->nullable();
            $table->text('address')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('logo')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('colleges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trust_id')->constrained('trusts')->restrictOnDelete();
            $table->string('name');
            $table->string('code', 20)->unique();
            $table->string('short_name', 60)->nullable();
            $table->string('affiliation')->nullable();
            $table->string('university')->nullable();
            $table->string('aishe_code', 30)->nullable();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('pincode', 10)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->string('logo')->nullable();
            $table->string('principal_name')->nullable();
            $table->year('established_year')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('campuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 20);
            $table->text('address')->nullable();
            $table->string('phone', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['college_id', 'code']);
        });

        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->string('name', 20);
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_current')->default(false);
            $table->timestamps();
            $table->unique(['college_id', 'name']);
            $table->index(['college_id', 'is_current']);
        });

        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 20);
            $table->unsignedBigInteger('hod_employee_id')->nullable()->index();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['college_id', 'code']);
        });

        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            $table->string('name');
            $table->string('code', 20);
            $table->string('level', 30)->default('UG'); // UG, PG, Diploma, Certificate, PhD
            $table->unsignedTinyInteger('duration_years')->default(3);
            $table->unsignedTinyInteger('total_semesters')->default(6);
            $table->unsignedInteger('intake_capacity')->default(60);
            $table->decimal('min_eligibility_percent', 5, 2)->default(35);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['college_id', 'code']);
        });

        Schema::create('semesters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('name', 50);
            $table->unsignedTinyInteger('number');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->timestamps();
            $table->unique(['course_id', 'number']);
        });

        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete();
            $table->string('name', 100);
            $table->unsignedTinyInteger('year_no')->default(1);
            $table->timestamps();
            $table->unique(['course_id', 'academic_year_id', 'name']);
        });

        Schema::create('divisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->string('name', 20);
            $table->unsignedInteger('capacity')->default(60);
            $table->unsignedBigInteger('class_teacher_id')->nullable()->index();
            $table->timestamps();
            $table->unique(['class_id', 'name']);
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('semester_id')->nullable()->constrained('semesters')->nullOnDelete();
            $table->string('name');
            $table->string('code', 30);
            $table->string('type', 20)->default('theory'); // theory, practical, both
            $table->decimal('credits', 4, 1)->default(4);
            $table->boolean('is_elective')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['college_id', 'code']);
        });
    }

    public function down(): void
    {
        foreach (['subjects', 'divisions', 'classes', 'semesters', 'courses', 'departments', 'academic_years', 'campuses', 'colleges', 'trusts'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
