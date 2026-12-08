<?php

namespace App\Services;

use App\Models\College;
use App\Models\Sequence;
use Illuminate\Support\Facades\DB;

/**
 * Generates gap-safe, unique running numbers (application, admission, receipt, invoice...)
 * using a row lock so two users can never receive the same number.
 */
class SequenceService
{
    public function next(?int $collegeId, string $key, string $period = ''): int
    {
        return DB::transaction(function () use ($collegeId, $key, $period) {
            $row = Sequence::where('college_id', $collegeId)->where('key', $key)->where('period', $period)->lockForUpdate()->first();
            if (! $row) {
                try {
                    $row = Sequence::create(['college_id' => $collegeId, 'key' => $key, 'period' => $period, 'last_number' => 0]);
                } catch (\Illuminate\Database\QueryException) {
                    $row = Sequence::where('college_id', $collegeId)->where('key', $key)->where('period', $period)->lockForUpdate()->firstOrFail();
                }
                $row = Sequence::whereKey($row->id)->lockForUpdate()->first();
            }
            $row->increment('last_number');

            return (int) $row->last_number;
        });
    }

    /**
     * Build a formatted number, e.g. format('RCPT/{CODE}/{YEAR}/{SEQ:6}').
     */
    public function generate(int $collegeId, string $key, string $format, ?string $period = null): string
    {
        $period ??= date('Y');
        $n = $this->next($collegeId, $key, $period);
        $code = College::withoutGlobalScopes()->whereKey($collegeId)->value('code') ?? 'CS';

        return preg_replace_callback('/\{(CODE|YEAR|YY|PERIOD|SEQ(?::(\d+))?)\}/', function ($m) use ($code, $period, $n) {
            return match (true) {
                $m[1] === 'CODE' => $code,
                $m[1] === 'YEAR' => date('Y'),
                $m[1] === 'YY' => date('y'),
                $m[1] === 'PERIOD' => $period,
                default => str_pad((string) $n, (int) ($m[2] ?? 4), '0', STR_PAD_LEFT),
            };
        }, $format);
    }
}
