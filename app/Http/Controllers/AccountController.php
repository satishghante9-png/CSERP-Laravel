<?php

namespace App\Http\Controllers;

use App\Models\AccountHead;
use App\Models\AccountTransaction;
use App\Models\BankAccount;
use App\Models\Expense;
use App\Models\Income;
use App\Models\Payment;
use App\Services\ActivityLogger;
use App\Services\ExportService;
use App\Services\LedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function __construct(protected LedgerService $ledger) {}

    /* ---------------- Income & expense ---------------- */

    public function incomes(Request $request)
    {
        [$from, $to] = $this->range($request);
        $query = Income::with(['head', 'bankAccount', 'creator'])->whereBetween('income_date', [$from, $to])
            ->when($request->filled('account_head_id'), fn ($q) => $q->where('account_head_id', $request->account_head_id));

        return view('accounts.entries', [
            'type' => 'income', 'entries' => (clone $query)->latest('income_date')->latest('id')->paginate($this->perPage())->withQueryString(),
            'total' => $query->sum('amount'), 'heads' => AccountHead::where('type', 'income')->orderBy('name')->pluck('name', 'id'),
            'banks' => BankAccount::pluck('name', 'id'), 'from' => $from, 'to' => $to,
        ]);
    }

    public function expenses(Request $request)
    {
        [$from, $to] = $this->range($request);
        $query = Expense::with(['head', 'bankAccount', 'creator'])->whereBetween('expense_date', [$from, $to])
            ->when($request->filled('account_head_id'), fn ($q) => $q->where('account_head_id', $request->account_head_id));

        return view('accounts.entries', [
            'type' => 'expense', 'entries' => (clone $query)->latest('expense_date')->latest('id')->paginate($this->perPage())->withQueryString(),
            'total' => $query->sum('amount'), 'heads' => AccountHead::where('type', 'expense')->orderBy('name')->pluck('name', 'id'),
            'banks' => BankAccount::pluck('name', 'id'), 'from' => $from, 'to' => $to,
        ]);
    }

    public function storeIncome(Request $request)
    {
        $cid = $this->collegeId();
        $data = $this->validateEntry($request, $cid, 'income');
        $income = DB::transaction(function () use ($cid, $data) {
            $i = Income::create(['college_id' => $cid, 'account_head_id' => $data['account_head_id'], 'income_date' => $data['date'], 'amount' => $data['amount'],
                'mode' => $data['mode'], 'bank_account_id' => $data['bank_account_id'] ?? null, 'reference_no' => $data['reference_no'] ?? null,
                'received_from' => $data['party'] ?? null, 'description' => $data['description'] ?? null, 'created_by' => auth()->id()]);
            $this->ledger->post($cid, $i->income_date, 'credit', $i->mode, (float) $i->amount, AccountHead::find($i->account_head_id)->name,
                trim(($i->received_from ? "From {$i->received_from}. " : '').($i->description ?? '')), $i, $i->bank_account_id);

            return $i;
        });
        ActivityLogger::log('accounts', 'income', 'Income of '.money($income->amount).' recorded', $income);

        return back()->with('success', 'Income recorded.');
    }

    public function storeExpense(Request $request)
    {
        $cid = $this->collegeId();
        $data = $this->validateEntry($request, $cid, 'expense');
        $expense = DB::transaction(function () use ($cid, $data) {
            $e = Expense::create(['college_id' => $cid, 'account_head_id' => $data['account_head_id'], 'expense_date' => $data['date'], 'amount' => $data['amount'],
                'mode' => $data['mode'], 'bank_account_id' => $data['bank_account_id'] ?? null, 'reference_no' => $data['reference_no'] ?? null,
                'paid_to' => $data['party'] ?? null, 'description' => $data['description'] ?? null, 'created_by' => auth()->id()]);
            $this->ledger->post($cid, $e->expense_date, 'debit', $e->mode, (float) $e->amount, AccountHead::find($e->account_head_id)->name,
                trim(($e->paid_to ? "To {$e->paid_to}. " : '').($e->description ?? '')), $e, $e->bank_account_id);

            return $e;
        });
        ActivityLogger::log('accounts', 'expense', 'Expense of '.money($expense->amount).' recorded', $expense);

        return back()->with('success', 'Expense recorded.');
    }

    public function destroyIncome(Income $income)
    {
        DB::transaction(function () use ($income) {
            $this->ledger->removeFor($income);
            $income->delete();
        });
        ActivityLogger::log('accounts', 'delete_income', 'Income of '.money($income->amount).' deleted', $income);

        return back()->with('success', 'Income entry deleted and removed from the books.');
    }

    public function destroyExpense(Expense $expense)
    {
        DB::transaction(function () use ($expense) {
            $this->ledger->removeFor($expense);
            $expense->delete();
        });
        ActivityLogger::log('accounts', 'delete_expense', 'Expense of '.money($expense->amount).' deleted', $expense);

        return back()->with('success', 'Expense entry deleted and removed from the books.');
    }

    /* ---------------- Books ---------------- */

    public function cashbook(Request $request, ExportService $export)
    {
        return $this->book($request, $export, 'cash');
    }

    public function bankbook(Request $request, ExportService $export)
    {
        return $this->book($request, $export, 'bank');
    }

    protected function book(Request $request, ExportService $export, string $book)
    {
        [$from, $to] = $this->range($request);
        $bankId = $book === 'bank' ? $request->integer('bank_account_id') ?: null : null;
        $base = AccountTransaction::where('book', $book)->when($bankId, fn ($q) => $q->where('bank_account_id', $bankId));
        $opening = (clone $base)->where('txn_date', '<', $from)->selectRaw("COALESCE(SUM(CASE WHEN direction='credit' THEN amount ELSE -amount END),0) bal")->value('bal');
        if ($book === 'bank') {
            $opening += (float) BankAccount::when($bankId, fn ($q) => $q->whereKey($bankId))->sum('opening_balance');
        }
        $rows = (clone $base)->with('bankAccount')->whereBetween('txn_date', [$from, $to])->orderBy('txn_date')->orderBy('id')->get();
        $running = (float) $opening;
        $rows->each(function ($t) use (&$running) {
            $running += $t->direction === 'credit' ? (float) $t->amount : -(float) $t->amount;
            $t->running = $running;
        });
        $title = ($book === 'cash' ? 'Cash Book' : 'Bank Book').' '.Carbon::parse($from)->format('d-m-Y').' to '.Carbon::parse($to)->format('d-m-Y');
        if (in_array($request->query('format'), ['pdf', 'xlsx'], true)) {
            $columns = ['Date', 'Head', 'Description', 'Receipt (Cr)', 'Payment (Dr)', 'Balance'];
            $data = collect([['', 'Opening balance', '', '', '', round($opening, 2)]])->concat($rows->map(fn ($t) => [$t->txn_date->format('d-m-Y'), $t->head, $t->description,
                $t->direction === 'credit' ? (float) $t->amount : '', $t->direction === 'debit' ? (float) $t->amount : '', round($t->running, 2)]));
            $totals = ['', 'TOTAL', '', $rows->where('direction', 'credit')->sum('amount'), $rows->where('direction', 'debit')->sum('amount'), round($running, 2)];
            if ($request->query('format') === 'pdf') {
                return $export->pdf('pdf.report', ['title' => $title, 'columns' => $columns, 'rows' => $data->map(fn ($r) => array_map(fn ($v) => is_float($v) ? money($v) : $v, $r)),
                    'totals' => array_map(fn ($v) => is_numeric($v) ? money($v) : $v, $totals)], $book.'book.pdf', 'landscape');
            }

            return $export->excel($title, $columns, $data, $book.'book.xlsx', $totals);
        }

        return view('accounts.book', ['book' => $book, 'rows' => $rows, 'opening' => $opening, 'closing' => $running, 'from' => $from, 'to' => $to,
            'banks' => BankAccount::pluck('name', 'id'), 'title' => $title]);
    }

    public function dailyCollection(Request $request, ExportService $export)
    {
        $date = $request->date('date')?->toDateString() ?? now()->toDateString();
        $payments = Payment::with(['student', 'receipt', 'receiver'])->whereDate('payment_date', $date)->where('status', 'success')->orderBy('id')->get();
        $byMode = $payments->groupBy('mode')->map->sum('amount');
        $byUser = $payments->groupBy(fn ($p) => $p->receiver?->name ?? '-')->map->sum('amount');
        if ($request->query('format') === 'pdf') {
            return $export->pdf('pdf.report', ['title' => 'Daily Fee Collection – '.Carbon::parse($date)->format('d-m-Y'), 'columns' => ['Receipt', 'Student', 'Adm No', 'Mode', 'Ref', 'Amount', 'Received by'],
                'rows' => $payments->map(fn ($p) => [$p->receipt?->receipt_no, $p->student?->full_name, $p->student?->admission_no, Payment::MODES[$p->mode] ?? $p->mode, $p->reference_no, money($p->amount), $p->receiver?->name]),
                'footer' => 'Total: '.money($payments->sum('amount')).' · '.$byMode->map(fn ($v, $k) => (Payment::MODES[$k] ?? $k).': '.money($v))->implode(' · ')], 'daily-collection.pdf');
        }

        return view('accounts.daily', compact('date', 'payments', 'byMode', 'byUser'));
    }

    public function summary(Request $request)
    {
        [$from, $to] = $this->range($request);
        $ledger = AccountTransaction::whereBetween('txn_date', [$from, $to]);
        $credits = (clone $ledger)->where('direction', 'credit')->selectRaw('head, SUM(amount) total')->groupBy('head')->orderByDesc('total')->pluck('total', 'head');
        $debits = (clone $ledger)->where('direction', 'debit')->selectRaw('head, SUM(amount) total')->groupBy('head')->orderByDesc('total')->pluck('total', 'head');
        $balances = AccountTransaction::selectRaw("book, COALESCE(SUM(CASE WHEN direction='credit' THEN amount ELSE -amount END),0) bal")->groupBy('book')->pluck('bal', 'book');
        $bankOpening = (float) BankAccount::sum('opening_balance');
        $monthly = AccountTransaction::where('txn_date', '>=', now()->subMonths(11)->startOfMonth())
            ->selectRaw("DATE_FORMAT(txn_date, '%Y-%m') ym, SUM(CASE WHEN direction='credit' THEN amount ELSE 0 END) cr, SUM(CASE WHEN direction='debit' THEN amount ELSE 0 END) dr")
            ->groupBy('ym')->orderBy('ym')->get();

        return view('accounts.summary', [
            'from' => $from, 'to' => $to, 'credits' => $credits, 'debits' => $debits,
            'cash' => (float) ($balances['cash'] ?? 0), 'bank' => (float) ($balances['bank'] ?? 0) + $bankOpening, 'monthly' => $monthly,
        ]);
    }

    /* ---------------- helpers ---------------- */

    protected function range(Request $request): array
    {
        $from = $request->date('from')?->toDateString() ?? now()->startOfMonth()->toDateString();
        $to = $request->date('to')?->toDateString() ?? now()->toDateString();

        return $from > $to ? [$to, $from] : [$from, $to];
    }

    protected function validateEntry(Request $request, int $cid, string $type): array
    {
        return $request->validate([
            'account_head_id' => ['required', Rule::in(AccountHead::where('college_id', $cid)->where('type', $type)->pluck('id')->all())],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:999999999'],
            'mode' => ['required', Rule::in(array_keys(Payment::MODES))],
            'bank_account_id' => ['nullable', Rule::requiredIf($request->mode !== 'cash'), Rule::in(BankAccount::where('college_id', $cid)->pluck('id')->all())],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'party' => ['nullable', 'string', 'max:191'],
            'description' => ['nullable', 'string', 'max:500'],
        ], ['bank_account_id.required' => 'Select the bank account for non-cash entries.', 'account_head_id.in' => 'Select a valid account head of the active college.']);
    }
}
