<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookCategory;
use App\Models\BookIssue;
use App\Models\Employee;
use App\Models\LibraryFine;
use App\Models\Student;
use App\Services\ActivityLogger;
use App\Services\LibraryService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LibraryController extends Controller
{
    public function __construct(protected LibraryService $service) {}

    public function books(Request $request)
    {
        $books = Book::with('category')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', "%{$request->q}%")->orWhere('author', 'like', "%{$request->q}%")
                ->orWhere('accession_no', 'like', "%{$request->q}%")->orWhere('isbn', 'like', "%{$request->q}%")))
            ->when($request->filled('book_category_id'), fn ($q) => $q->where('book_category_id', $request->book_category_id))
            ->when($request->boolean('available'), fn ($q) => $q->where('available_quantity', '>', 0))
            ->orderBy('title')->paginate($this->perPage())->withQueryString();

        return view('library.books', [
            'books' => $books, 'categories' => BookCategory::orderBy('name')->pluck('name', 'id'),
            'stats' => ['titles' => Book::count(), 'copies' => (int) Book::sum('quantity'), 'issued' => BookIssue::where('status', 'issued')->count(),
                'overdue' => BookIssue::where('status', 'issued')->whereDate('due_date', '<', now())->count()],
        ]);
    }

    public function storeBook(Request $request)
    {
        $cid = $this->collegeId();
        $data = $this->validateBook($request, $cid);
        $book = Book::create($data + ['college_id' => $cid, 'available_quantity' => $data['quantity']]);
        ActivityLogger::log('library', 'book_create', "Book '{$book->title}' ({$book->accession_no}) added", $book);

        return back()->with('success', 'Book added to the catalogue.');
    }

    public function updateBook(Request $request, Book $book)
    {
        $data = $this->validateBook($request, $book->college_id, $book);
        $issued = $book->quantity - $book->available_quantity;
        if ($data['quantity'] < $issued) {
            throw ValidationException::withMessages(['quantity' => "{$issued} copies are currently issued; quantity cannot be less than that."]);
        }
        $data['available_quantity'] = $data['quantity'] - $issued;
        $book->update($data);
        ActivityLogger::log('library', 'book_update', "Book '{$book->title}' updated", $book);

        return back()->with('success', 'Book updated.');
    }

    public function destroyBook(Book $book)
    {
        if ($book->issues()->where('status', 'issued')->exists()) {
            return back()->with('error', 'Copies of this book are issued. Receive them back before deleting.');
        }
        $book->delete();
        ActivityLogger::log('library', 'book_delete', "Book '{$book->title}' deleted", $book);

        return back()->with('success', 'Book deleted.');
    }

    public function issues(Request $request)
    {
        $issues = BookIssue::with(['book', 'student', 'employee', 'bookReturn', 'fine'])
            ->when($request->input('status', 'issued') !== 'all', fn ($q) => $q->where('status', $request->input('status', 'issued')))
            ->when($request->boolean('overdue'), fn ($q) => $q->where('status', 'issued')->whereDate('due_date', '<', now()))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->whereHas('book', fn ($b) => $b->where('title', 'like', "%{$request->q}%")->orWhere('accession_no', 'like', "%{$request->q}%"))
                ->orWhereHas('student', fn ($s) => $s->where('admission_no', 'like', "%{$request->q}%")->orWhereRaw("CONCAT_WS(' ', first_name, last_name) LIKE ?", ["%{$request->q}%"]))
                ->orWhereHas('employee', fn ($s) => $s->where('employee_code', 'like', "%{$request->q}%")->orWhereRaw("CONCAT_WS(' ', first_name, last_name) LIKE ?", ["%{$request->q}%"]))))
            ->latest('issue_date')->latest('id')->paginate($this->perPage())->withQueryString();

        return view('library.issues', ['issues' => $issues, 'finePerDay' => setting('library_fine_per_day', 2)]);
    }

    public function issue(Request $request)
    {
        $data = $request->validate([
            'accession_no' => ['required', 'string', 'max:40'],
            'borrower_type' => ['required', Rule::in(['student', 'employee'])],
            'borrower_code' => ['required', 'string', 'max:40'],
            'issue_date' => ['nullable', 'date', 'before_or_equal:today'],
            'due_date' => ['nullable', 'date', 'after_or_equal:issue_date'],
        ]);
        $book = Book::where('accession_no', trim($data['accession_no']))->first();
        if (! $book) {
            throw ValidationException::withMessages(['accession_no' => 'No book with this accession number.']);
        }
        $code = trim($data['borrower_code']);
        $borrower = $data['borrower_type'] === 'student'
            ? Student::where('college_id', $book->college_id)->where('status', 'active')->where(fn ($q) => $q->where('admission_no', $code)->orWhere('student_uid', $code))->first()
            : Employee::where('college_id', $book->college_id)->where('status', 'active')->where('employee_code', $code)->first();
        if (! $borrower) {
            throw ValidationException::withMessages(['borrower_code' => 'No active '.$data['borrower_type'].' found with this number in the book\'s college.']);
        }
        if (LibraryFine::where($data['borrower_type'] === 'student' ? 'student_id' : 'employee_id', $borrower->id)->where('status', 'unpaid')->exists()) {
            throw ValidationException::withMessages(['borrower_code' => 'This borrower has unpaid library fines. Collect them before issuing.']);
        }
        $this->service->issue($book, $data['borrower_type'], $borrower->id, $data['issue_date'] ?? null, $data['due_date'] ?? null);

        return back()->with('success', "'{$book->title}' issued to {$borrower->full_name}.");
    }

    public function returnBook(Request $request, BookIssue $issue)
    {
        $data = $request->validate([
            'return_date' => ['nullable', 'date', 'before_or_equal:today'],
            'condition' => ['nullable', Rule::in(['good', 'damaged', 'lost'])],
        ]);
        $ret = $this->service->return($issue, $data['return_date'] ?? null, $data['condition'] ?? 'good');

        return back()->with('success', 'Book returned.'.($ret->fine_amount > 0 ? ' Late fine: '.money($ret->fine_amount).'.' : ''));
    }

    public function fines(Request $request)
    {
        $fines = LibraryFine::with(['issue.book', 'student', 'employee'])
            ->when($request->input('status', 'unpaid') !== 'all', fn ($q) => $q->where('status', $request->input('status', 'unpaid')))
            ->latest()->paginate($this->perPage())->withQueryString();

        return view('library.fines', ['fines' => $fines, 'unpaidTotal' => LibraryFine::where('status', 'unpaid')->sum('amount')]);
    }

    public function payFine(Request $request, LibraryFine $fine)
    {
        $this->service->payFine($fine, $request->input('mode') === 'upi' ? 'upi' : 'cash');

        return back()->with('success', 'Fine of '.money($fine->amount).' collected.');
    }

    public function waiveFine(Request $request, LibraryFine $fine)
    {
        abort_unless(auth()->user()->hasPermission('library.manage'), 403, 'Only the librarian (library manager) can waive fines.');
        if ($fine->status !== 'unpaid') {
            return back()->with('error', 'Fine already settled.');
        }
        $fine->update(['status' => 'waived', 'received_by' => auth()->id()]);
        ActivityLogger::log('library', 'fine_waived', 'Library fine '.money($fine->amount).' waived', $fine);

        return back()->with('success', 'Fine waived.');
    }

    protected function validateBook(Request $request, int $cid, ?Book $book = null): array
    {
        $data = $request->validate([
            'book_category_id' => ['required', Rule::in(BookCategory::where('college_id', $cid)->pluck('id')->all())],
            'accession_no' => ['required', 'string', 'max:40', Rule::unique('books')->where('college_id', $cid)->ignore($book?->id)],
            'title' => ['required', 'string', 'max:191'], 'author' => ['nullable', 'string', 'max:191'], 'publisher' => ['nullable', 'string', 'max:191'],
            'isbn' => ['nullable', 'string', 'max:20'], 'edition' => ['nullable', 'string', 'max:30'], 'rack_no' => ['nullable', 'string', 'max:20'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'], 'price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
        ]);
        $data['price'] = $data['price'] ?? 0;

        return $data;
    }
}
