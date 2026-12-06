<?php

namespace App\Support;

/**
 * The choices offered on Company & financial set-up (design:
 * CompanySettings). One list each, read by the form and its validation.
 */
final class CompanyDisplayOptions
{
    /**
     * PHP date formats, keyed by format, shown as an example date.
     *
     * @var array<string, string>
     */
    public const DATE_FORMATS = [
        'd M Y' => '05 Dec 2026',
        'd/m/Y' => '05/12/2026',
        'Y-m-d' => '2026-12-05',
    ];

    /**
     * The month the fiscal year starts: January, or July as Uganda's
     * government year does.
     *
     * @var array<int, string>
     */
    public const FISCAL_YEAR_STARTS = [
        1 => '1 January',
        7 => '1 July',
    ];

    /**
     * SiteLedger works in Uganda shillings only (D18).
     */
    public const CURRENCY = 'UGX';
}
