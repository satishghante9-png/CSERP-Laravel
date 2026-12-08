<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admission workflow: applications, uploaded documents, verification history,
 * eligibility records, approvals and merit lists.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admission_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->restrictOnDelete();
            $table->foreignId('campus_id')->nullable()->constrained('campuses')->nullOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('course_id')->constrained('courses')->restrictOnDelete();
            $table->string('application_no', 40)->unique();
            $table->string('mode', 10)->default('offline'); // online, offline
            $table->string('first_name', 100);
            $table->string('middle_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->string('gender', 10);
            $table->date('dob');
            $table->string('email')->nullable();
            $table->string('phone', 20);
            $table->string('aadhaar_no', 20)->nullable();
            $table->string('category', 20)->default('GENERAL');
            $table->string('religion', 50)->nullable();
            $table->string('nationality', 50)->default('Indian');
            $table->string('blood_group', 5)->nullable();
            $table->string('father_name')->nullable();
            $table->string('mother_name')->nullable();
            $table->string('guardian_phone', 20)->nullable();
            $table->string('parent_occupation')->nullable();
            $table->decimal('annual_income', 12, 2)->nullable();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('pincode', 10)->nullable();
            $table->string('previous_qualification')->nullable();
            $table->string('previous_institution')->nullable();
            $table->string('board_university')->nullable();
            $table->year('passing_year')->nullable();
            $table->decimal('percentage', 5, 2)->nullable();
            $table->decimal('merit_score', 6, 2)->nullable();
            $table->string('photo')->nullable();
            // submitted, documents_rejected, documents_verified, eligible, not_eligible, approved, rejected, admitted, cancelled
            $table->string('status', 30)->default('submitted');
            $table->string('remarks', 500)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedBigInteger('student_id')->nullable()->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['college_id', 'status']);
            $table->index(['college_id', 'academic_year_id', 'course_id'], 'adm_app_college_year_course_idx');
        });

        Schema::create('admission_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('application_id')->constrained('admission_applications')->cascadeOnDelete();
            $table->string('document_type', 50);
            $table->string('original_name');
            $table->string('file_path');
            $table->string('mime_type', 100);
            $table->unsignedInteger('file_size');
            $table->unsignedSmallInteger('version')->default(1);
            $table->string('status', 20)->default('pending'); // pending, approved, rejected
            $table->string('remarks', 500)->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['application_id', 'status']);
        });

        Schema::create('document_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('application_id')->constrained('admission_applications')->cascadeOnDelete();
            $table->foreignId('admission_document_id')->nullable()->constrained('admission_documents')->nullOnDelete();
            $table->string('stage', 20); // document, eligibility, principal, admission
            $table->string('status', 30); // approved, rejected, reuploaded, eligible, not_eligible
            $table->string('remarks', 500)->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['application_id', 'stage']);
        });

        Schema::create('eligibility_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('application_id')->unique()->constrained('admission_applications')->cascadeOnDelete();
            $table->decimal('required_percentage', 5, 2)->nullable();
            $table->decimal('obtained_percentage', 5, 2)->nullable();
            $table->boolean('is_eligible');
            $table->string('criteria', 500)->nullable();
            $table->string('remarks', 500)->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('admission_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('application_id')->constrained('admission_applications')->cascadeOnDelete();
            $table->string('stage', 20); // principal, admission, cancellation
            $table->string('decision', 20); // approved, rejected, admitted, cancelled
            $table->string('remarks', 500)->nullable();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('merit_lists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->string('name');
            $table->string('criteria')->default('percentage');
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('merit_list_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merit_list_id')->constrained('merit_lists')->cascadeOnDelete();
            $table->foreignId('application_id')->constrained('admission_applications')->cascadeOnDelete();
            $table->unsignedInteger('rank');
            $table->decimal('score', 6, 2)->nullable();
            $table->timestamps();
            $table->unique(['merit_list_id', 'application_id']);
        });
    }

    public function down(): void
    {
        foreach (['merit_list_entries', 'merit_lists', 'admission_approvals', 'eligibility_records', 'document_verifications', 'admission_documents', 'admission_applications'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
