<?php

namespace App\Services;

use App\Models\AccountTransaction;
use Illuminate\Database\Eloquent\Model;

/** Posts entries to the cash / bank book. */
class LedgerService
{
    public function post(int $collegeId, $date, string $direction, string $mode, float $amount, string $head, ?string $description = null, ?Model $source = null, ?int $bankAccountId = null): AccountTransaction
    {
        return AccountTransaction::withoutGlobalScopes()->create([
            'college_id' => $collegeId,
            'txn_date' => $date,
            'direction' => $direction,
            'book' => $mode === 'cash' ? 'cash' : 'bank',
            'bank_account_id' => $mode === 'cash' ? null : $bankAccountId,
            'amount' => round($amount, 2),
            'head' => $head,
            'description' => $description ? mb_substr($description, 0, 500) : null,
            'source_type' => $source ? $source::class : null,
            'source_id' => $source?->getKey(),
            'created_by' => auth()->id(),
        ]);
    }

    /** Remove ledger rows of a deleted income / expense. */
    public function removeFor(Model $source): void
    {
        AccountTransaction::withoutGlobalScopes()->where('source_type', $source::class)->where('source_id', $source->getKey())->delete();
    }
}
