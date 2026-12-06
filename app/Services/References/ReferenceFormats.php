<?php

namespace App\Services\References;

use Illuminate\Support\Facades\DB;

/**
 * The reference numbers the system issues, as the settings screen lists them
 * (design: CompanySettings): each record's format and the next number it
 * will get. Read-only on purpose: a number is never re-used or chosen by
 * hand, so an auditor can trust a gap-free sequence (DATABASE §8).
 */
class ReferenceFormats
{
    /**
     * Record, its sequence key (null when numbered per project), its format,
     * and the module whose records use it while that module isn't built.
     *
     * @var array<int, array{record: string, key: string|null, yearly: bool, format: string, module: string|null}>
     */
    private const FORMATS = [
        ['record' => 'Project', 'key' => 'PRJ', 'yearly' => false, 'format' => 'PRJ-####', 'module' => null],
        ['record' => 'Site', 'key' => null, 'yearly' => false, 'format' => '{project}-S##', 'module' => null],
        ['record' => 'Budget revision', 'key' => null, 'yearly' => false, 'format' => 'REV-{project}-##', 'module' => null],
        ['record' => 'Supplier', 'key' => 'SUP', 'yearly' => false, 'format' => 'SUP-####', 'module' => null],
        ['record' => 'Financial request', 'key' => 'FR', 'yearly' => true, 'format' => 'FR-YYYY-####', 'module' => 'Requests'],
        ['record' => 'Payment', 'key' => 'PAY', 'yearly' => true, 'format' => 'PAY-YYYY-####', 'module' => 'Payments'],
        ['record' => 'Advance', 'key' => 'ADV', 'yearly' => true, 'format' => 'ADV-YYYY-####', 'module' => 'Advances'],
        ['record' => 'Cash returned', 'key' => 'RCV', 'yearly' => true, 'format' => 'RCV-YYYY-####', 'module' => 'Advances'],
        ['record' => 'Expense', 'key' => 'EXP', 'yearly' => true, 'format' => 'EXP-YYYY-####', 'module' => 'Expense register'],
    ];

    /**
     * @return array<int, array{record: string, format: string, next: string, module: string|null}>
     */
    public function forCompany(int $companyId): array
    {
        $year = (string) now()->year;
        $last = DB::table('reference_sequences')->where('company_id', $companyId)->pluck('last_number', 'key');

        return array_map(function (array $format) use ($year, $last): array {
            if ($format['key'] === null) {
                $next = 'Numbered within each project';
            } else {
                $key = $format['yearly'] ? "{$format['key']}-{$year}" : $format['key'];
                $next = $key.'-'.str_pad((string) ((int) ($last[$key] ?? 0) + 1), 4, '0', STR_PAD_LEFT);
            }

            return [
                'record' => $format['record'],
                'format' => $format['format'],
                'next' => $next,
                'module' => $format['module'],
            ];
        }, self::FORMATS);
    }
}
