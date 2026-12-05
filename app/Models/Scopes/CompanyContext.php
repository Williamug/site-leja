<?php

namespace App\Models\Scopes;

use Illuminate\Support\Facades\Auth;

/**
 * Resolves the company whose records the current execution may see.
 *
 * Normally the authenticated user's company. Console commands, queued jobs and
 * scheduled tasks have no user, so they state the company with runFor() before
 * touching tenant data.
 */
class CompanyContext
{
    protected static ?int $companyId = null;

    /**
     * The company in scope, or null when there is none.
     */
    public static function id(): ?int
    {
        if (static::$companyId !== null) {
            return static::$companyId;
        }

        return Auth::user()?->company_id;
    }

    /**
     * Whether an authenticated user without a company (a platform administrator)
     * is acting. Tenant queries return nothing for them rather than everything.
     */
    public static function isCompanylessUser(): bool
    {
        return static::$companyId === null && Auth::check() && Auth::user()->company_id === null;
    }

    /**
     * Run a callback with an explicit company in scope, restoring the previous
     * context afterwards even if the callback throws.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     */
    public static function runFor(int $companyId, callable $callback): mixed
    {
        $previous = static::$companyId;
        static::$companyId = $companyId;

        try {
            return $callback();
        } finally {
            static::$companyId = $previous;
        }
    }
}
