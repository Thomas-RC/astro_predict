<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBirthDateNotSet
{
    /**
     * Handle an incoming request.
     *
     * Redirect users who already have birth_date set to the dashboard.
     * This middleware ensures onboarding is only accessible to users
     * who haven't completed the profile setup.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && $request->user()->birth_date !== null) {
            return redirect()->route('dashboard');
        }

        return $next($request);
    }
}
