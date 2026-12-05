<?php

namespace App\Services\References;

use App\Models\Scopes\CompanyContext;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Sequential, gapless, per-company document references: PRJ-0012,
 * FR-2026-0418, PAY-2026-1187.
 *
 * Each sequence is one counter row in `reference_sequences`, locked for the
 * rest of the caller's transaction. A concurrent caller waits on the lock
 * instead of reading the same number, and if the caller's transaction rolls
 * back the increment rolls back with it, so no number is skipped.
 */
class ReferenceGenerator
{
    /**
     * The next reference in a sequence, e.g. next('FR-2026') => 'FR-2026-0418',
     * or next('PRJ-0012-S', 2, separator: '') => 'PRJ-0012-S02'.
     *
     * Must run inside the transaction that saves the record carrying it.
     */
    public function next(string $key, int $padTo = 4, ?int $companyId = null, string $separator = '-'): string
    {
        $companyId ??= CompanyContext::id();

        if ($companyId === null) {
            throw new LogicException('A reference can only be allocated with a company in scope.');
        }

        if (DB::transactionLevel() === 0) {
            throw new LogicException(
                'References must be allocated inside the transaction that saves the record, '
                .'or the sequence lock is released before the record exists.'
            );
        }

        DB::table('reference_sequences')->insertOrIgnore([
            'company_id' => $companyId,
            'key' => $key,
            'last_number' => 0,
        ]);

        $sequence = DB::table('reference_sequences')
            ->where('company_id', $companyId)
            ->where('key', $key)
            ->lockForUpdate()
            ->first();

        $number = (int) $sequence->last_number + 1;

        DB::table('reference_sequences')
            ->where('company_id', $companyId)
            ->where('key', $key)
            ->update(['last_number' => $number]);

        return $key.$separator.str_pad((string) $number, $padTo, '0', STR_PAD_LEFT);
    }
}
