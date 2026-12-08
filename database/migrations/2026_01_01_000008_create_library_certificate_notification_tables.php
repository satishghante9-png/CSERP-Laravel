<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Library, certificates, notifications / messaging and backups.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---------------- Library ----------------
        Schema::create('book_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('description')->nullable();
            $table->timestamps();
            $table->unique(['college_id', 'name']);
        });

        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('book_category_id')->constrained('book_categories')->restrictOnDelete();
            $table->string('accession_no', 40);
            $table->string('title');
            $table->string('author')->nullable();
            $table->string('publisher')->nullable();
            $table->string('isbn', 20)->nullable();
            $table->string('edition', 30)->nullable();
            $table->string('rack_no', 20)->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('available_quantity')->default(1);
            $table->decimal('price', 10, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['college_id', 'accession_no']);
            $table->index(['college_id', 'title']);
        });

        Schema::create('book_issues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('book_id')->constrained('books')->restrictOnDelete();
            $table->string('borrower_type', 10); // student, employee
            $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->date('issue_date');
            $table->date('due_date');
            $table->string('status', 10)->default('issued'); // issued, returned, lost
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['college_id', 'status']);
        });

        Schema::create('book_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_issue_id')->unique()->constrained('book_issues')->cascadeOnDelete();
            $table->date('return_date');
            $table->unsignedInteger('late_days')->default(0);
            $table->decimal('fine_amount', 10, 2)->default(0);
            $table->string('book_condition', 20)->default('good');
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('library_fines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('book_issue_id')->constrained('book_issues')->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained('students')->nullOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            $table->decimal('amount', 10, 2);
            $table->string('reason', 100)->default('Late return');
            $table->string('status', 10)->default('unpaid'); // unpaid, paid, waived
            $table->date('paid_on')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['college_id', 'status']);
        });

        // ---------------- Certificates ----------------
        Schema::create('certificate_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('code', 30);
            $table->longText('template');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['college_id', 'code']);
        });

        Schema::create('certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->restrictOnDelete();
            $table->foreignId('certificate_type_id')->constrained('certificate_types')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->string('certificate_no', 50)->unique();
            $table->date('issue_date');
            $table->string('purpose')->nullable();
            $table->longText('content');
            $table->json('extra')->nullable();
            $table->string('status', 20)->default('issued'); // issued, cancelled
            $table->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['college_id', 'issue_date']);
        });

        // ---------------- Notifications & messaging ----------------
        Schema::create('system_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->nullable()->constrained('colleges')->cascadeOnDelete();
            $table->string('title');
            $table->text('message');
            $table->string('type', 20)->default('info'); // info, success, warning, danger
            $table->string('audience', 20)->default('all'); // all, students, staff, role, user
            $table->foreignId('role_id')->nullable()->constrained('roles')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->boolean('send_email')->default(false);
            $table->boolean('send_sms')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['college_id', 'audience']);
        });

        Schema::create('notification_reads', function (Blueprint $table) {
            $table->foreignId('system_notification_id')->constrained('system_notifications')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('read_at')->useCurrent();
            $table->primary(['system_notification_id', 'user_id']);
        });

        Schema::create('message_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->nullable()->constrained('colleges')->nullOnDelete();
            $table->foreignId('system_notification_id')->nullable()->constrained('system_notifications')->nullOnDelete();
            $table->string('channel', 10); // email, sms
            $table->string('recipient');
            $table->string('subject')->nullable();
            $table->text('body');
            $table->string('status', 20)->default('queued'); // queued, sent, failed
            $table->text('provider_response')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->index(['channel', 'status']);
        });

        // ---------------- Backups ----------------
        Schema::create('backups', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20); // database, documents
            $table->string('filename');
            $table->unsignedBigInteger('size')->default(0);
            $table->string('status', 20)->default('completed'); // completed, failed, restored
            $table->string('trigger', 20)->default('manual'); // manual, scheduled
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('restored_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['backups', 'message_logs', 'notification_reads', 'system_notifications', 'certificates', 'certificate_types', 'library_fines', 'book_returns', 'book_issues', 'books', 'book_categories'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
