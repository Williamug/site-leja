<?php

namespace App\Http\Middleware;

use App\Support\MoneyDisplay;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the signed-in user's company display settings (design:
 * CompanySettings) to this request: how Money formats amounts. Bound fresh on
 * every request, so a change shows on the next page.
 */
class ApplyCompanyPreferences
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        app()->instance(MoneyDisplay::class, MoneyDisplay::forCompany($request->user()?->company));

        return $next($request);
    }
}
