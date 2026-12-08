<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookIssue;
use App\Models\BookReturn;
use App\Models\LibraryFine;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LibraryService
{
    public function __construct(protected LedgerService $ledger) {}

    public function issue(Book $book, string $borrowerType, int $borrowerId, ?string $issueDate = null, ?string $dueDate = null): BookIssue
    {
        return DB::transaction(function () use ($book, $borrowerType, $borrowerId, $issueDate, $dueDate) {
            $b = Book::withoutGlobalScopes()->whereKey($book->id)->lockForUpdate()->firstOrFail();
            if ($b->available_quantity < 1) {
                throw ValidationException::withMessages(['book_id' => "No copies of '{$b->title}' are available."]);
            }
            $limit = (int) setting('library_max_books', 3, $b->college_id);
            $col = $borrowerType === 'student' ? 'student_id' : 'employee_id';
            $open = BookIssue::withoutGlobalScopes()->where($col, $borrowerId)->where('status', 'issued')->count();
            if ($open >= $limit) {
                throw ValidationException::withMessages(['borrower_id' => "Borrower already has {$open} book(s) issued (limit {$limit})."]);
            }
            $issueDate ??= now()->toDateString();
            $issue = BookIssue::withoutGlobalScopes()->create([
                'college_id' => $b->college_id, 'book_id' => $b->id, 'borrower_type' => $borrowerType,
                $col => $borrowerId, 'issue_date' => $issueDate,
                'due_date' => $dueDate ?? Carbon::parse($issueDate)->addDays((int) setting('library_loan_days', 14, $b->college_id))->toDateString(),
                'status' => 'issued', 'issued_by' => auth()->id(),
            ]);
            $b->decrement('available_quantity');
            ActivityLogger::log('library', 'issue', "Book '{$b->title}' ({$b->accession_no}) issued", $issue);

            return $issue;
        });
    }

    public function return(BookIssue $issue, ?string $returnDate = null, string $condition = 'good'): BookReturn
    {
        return DB::transaction(function () use ($issue, $returnDate, $condition) {
            $i = BookIssue::withoutGlobalScopes()->whereKey($issue->id)->lockForUpdate()->firstOrFail();
            if ($i->status !== 'issued') {
                throw ValidationException::withMessages(['issue' => 'This book is not currently issued.']);
            }
            $returnDate ??= now()->toDateString();
            $late = max(0, (int) Carbon::parse($i->due_date)->diffInDays(Carbon::parse($returnDate), false));
            $fine = round($late * (float) setting('library_fine_per_day', 2, $i->college_id), 2);
            $ret = BookReturn::create(['book_issue_id' => $i->id, 'return_date' => $returnDate, 'late_days' => $late,
                'fine_amount' => $fine, 'book_condition' => $condition, 'received_by' => auth()->id()]);
            if ($fine > 0) {
                LibraryFine::withoutGlobalScopes()->create(['college_id' => $i->college_id, 'book_issue_id' => $i->id, 'student_id' => $i->student_id,
                    'employee_id' => $i->employee_id, 'amount' => $fine, 'reason' => "Late return ({$late} days)", 'status' => 'unpaid']);
            }
            $i->update(['status' => 'returned']);
            Book::withoutGlobalScopes()->whereKey($i->book_id)->increment('available_quantity');
            ActivityLogger::log('library', 'return', "Book issue #{$i->id} returned, late {$late} day(s), fine ".money($fine), $i);

            return $ret;
        });
    }

    public function payFine(LibraryFine $fine, string $mode = 'cash'): LibraryFine
    {
        return DB::transaction(function () use ($fine, $mode) {
            $f = LibraryFine::withoutGlobalScopes()->whereKey($fine->id)->lockForUpdate()->firstOrFail();
            if ($f->status !== 'unpaid') {
                throw ValidationException::withMessages(['fine' => 'Fine is already settled.']);
            }
            $f->update(['status' => 'paid', 'paid_on' => now()->toDateString(), 'received_by' => auth()->id()]);
            $this->ledger->post($f->college_id, now()->toDateString(), 'credit', $mode, (float) $f->amount, 'Library Fine', "Library fine #{$f->id}", $f);
            ActivityLogger::log('library', 'fine_paid', 'Library fine '.money($f->amount).' collected', $f);

            return $f;
        });
    }
}
