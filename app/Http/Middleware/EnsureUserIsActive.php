<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out someone switched off mid-session, on their next click, and
 * notes when each active user was last seen (at most once a minute, written
 * straight to the table so it doesn't fill the audit trail).
 */
class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('status', 'Your access has been switched off. Ask your company\'s administrator if this is a mistake.');
        }

        if ($user !== null && ($user->last_active_at === null || $user->last_active_at->lt(now()->subMinute()))) {
            DB::table('users')->where('id', $user->id)->update(['last_active_at' => now()]);
        }

        return $next($request);
    }
}
