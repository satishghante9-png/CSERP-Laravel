<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fees and accounts: fee setup, invoices, payments, receipts, concessions,
 * scholarships, incomes, expenses and the cash/bank ledger.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('code', 20);
            $table->string('description')->nullable();
            $table->boolean('is_refundable')->default(false);
            $table->timestamps();
            $table->unique(['college_id', 'code']);
        });

        Schema::create('fee_structures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('course_id')->constrained('courses')->restrictOnDelete();
            $table->unsignedTinyInteger('year_no')->default(1);
            $table->string('student_category', 20)->nullable(); // null = all categories
            $table->string('name');
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['college_id', 'academic_year_id', 'course_id'], 'fee_struct_college_year_course_idx');
        });

        Schema::create('fee_structure_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_structure_id')->constrained('fee_structures')->cascadeOnDelete();
            $table->foreignId('fee_category_id')->constrained('fee_categories')->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->timestamps();
            $table->unique(['fee_structure_id', 'fee_category_id']);
        });

        Schema::create('fee_installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_structure_id')->constrained('fee_structures')->cascadeOnDelete();
            $table->string('name', 100);
            $table->unsignedTinyInteger('sequence')->default(1);
            $table->date('due_date');
            $table->decimal('amount', 12, 2);
            $table->timestamps();
        });

        Schema::create('student_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('fee_structure_id')->nullable()->constrained('fee_structures')->nullOnDelete();
            $table->string('invoice_no', 40)->unique();
            $table->date('invoice_date');
            $table->date('due_date')->nullable();
            $table->decimal('gross_amount', 12, 2);
            $table->decimal('concession_amount', 12, 2)->default(0);
            $table->decimal('scholarship_amount', 12, 2)->default(0);
            $table->decimal('net_amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('balance_amount', 12, 2);
            $table->string('status', 20)->default('unpaid'); // unpaid, partial, paid, cancelled
            $table->string('remarks', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['college_id', 'status']);
            $table->index(['student_id', 'academic_year_id']);
        });

        Schema::create('student_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_invoice_id')->constrained('student_invoices')->cascadeOnDelete();
            $table->foreignId('fee_category_id')->nullable()->constrained('fee_categories')->nullOnDelete();
            $table->string('description');
            $table->decimal('amount', 12, 2);
            $table->timestamps();
        });

        Schema::create('bank_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('bank_name', 100);
            $table->string('account_no', 40);
            $table->string('ifsc_code', 20)->nullable();
            $table->string('branch', 100)->nullable();
            $table->decimal('opening_balance', 14, 2)->default(0);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->unique(['college_id', 'account_no']);
        });

        Schema::create('account_heads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('type', 10); // income, expense
            $table->timestamps();
            $table->unique(['college_id', 'name', 'type']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->restrictOnDelete();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('student_invoice_id')->constrained('student_invoices')->restrictOnDelete();
            $table->date('payment_date');
            $table->decimal('amount', 12, 2);
            $table->string('mode', 20); // cash, upi, card, cheque, dd, bank_transfer, online
            $table->foreignId('bank_account_id')->nullable()->constrained('bank_accounts')->nullOnDelete();
            $table->string('reference_no', 100)->nullable();
            $table->string('remarks', 500)->nullable();
            $table->string('status', 20)->default('success'); // success, cancelled
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason', 500)->nullable();
            $table->timestamps();
            $table->index(['college_id', 'payment_date']);
            $table->index(['college_id', 'status']);
        });

        Schema::create('payment_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->restrictOnDelete();
            $table->foreignId('payment_id')->unique()->constrained('payments')->restrictOnDelete();
            $table->string('receipt_no', 40)->unique();
            $table->date('receipt_date');
            $table->decimal('amount', 12, 2);
            $table->string('amount_in_words', 255);
            $table->string('status', 20)->default('valid'); // valid, cancelled
            $table->unsignedInteger('print_count')->default(0);
            $table->timestamps();
        });

        Schema::create('concessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('student_invoice_id')->constrained('student_invoices')->cascadeOnDelete();
            $table->string('type', 10); // percentage, fixed
            $table->decimal('value', 12, 2);
            $table->decimal('amount', 12, 2);
            $table->string('reason', 500);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('scholarships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('student_invoice_id')->nullable()->constrained('student_invoices')->nullOnDelete();
            $table->string('scheme_name');
            $table->string('provider', 30)->default('Government'); // Government, Private, Institute
            $table->string('reference_no', 100)->nullable();
            $table->decimal('amount', 12, 2);
            $table->date('sanctioned_date')->nullable();
            $table->string('status', 20)->default('applied'); // applied, sanctioned, received, rejected
            $table->boolean('applied_to_invoice')->default(false);
            $table->string('remarks', 500)->nullable();
            $table->timestamps();
            $table->index(['college_id', 'status']);
        });

        Schema::create('incomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->restrictOnDelete();
            $table->foreignId('account_head_id')->constrained('account_heads')->restrictOnDelete();
            $table->date('income_date');
            $table->decimal('amount', 12, 2);
            $table->string('mode', 20)->default('cash');
            $table->foreignId('bank_account_id')->nullable()->constrained('bank_accounts')->nullOnDelete();
            $table->string('reference_no', 100)->nullable();
            $table->string('received_from')->nullable();
            $table->string('description', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['college_id', 'income_date']);
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->restrictOnDelete();
            $table->foreignId('account_head_id')->constrained('account_heads')->restrictOnDelete();
            $table->date('expense_date');
            $table->decimal('amount', 12, 2);
            $table->string('mode', 20)->default('cash');
            $table->foreignId('bank_account_id')->nullable()->constrained('bank_accounts')->nullOnDelete();
            $table->string('reference_no', 100)->nullable();
            $table->string('paid_to')->nullable();
            $table->string('description', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['college_id', 'expense_date']);
        });

        // Unified cash / bank ledger (cashbook & bankbook are views on this table)
        Schema::create('account_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('college_id')->constrained('colleges')->restrictOnDelete();
            $table->date('txn_date');
            $table->string('direction', 6); // credit (money in), debit (money out)
            $table->string('book', 6); // cash, bank
            $table->foreignId('bank_account_id')->nullable()->constrained('bank_accounts')->nullOnDelete();
            $table->decimal('amount', 14, 2);
            $table->string('head', 100);
            $table->string('description', 500)->nullable();
            $table->string('source_type')->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['college_id', 'book', 'txn_date']);
            $table->index(['source_type', 'source_id']);
        });
    }

    public function down(): void
    {
        foreach (['account_transactions', 'expenses', 'incomes', 'scholarships', 'concessions', 'payment_receipts', 'payments', 'account_heads', 'bank_accounts', 'student_invoice_items', 'student_invoices', 'fee_installments', 'fee_structure_items', 'fee_structures', 'fee_categories'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
