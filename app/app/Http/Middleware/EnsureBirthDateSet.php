<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureBirthDateSet
{
    /**
     * Handle an incoming request.
     *
     * Redirects to onboarding if authenticated user hasn't set birth_date yet.
     * Required for ASTRO strategy (numerology calculations).
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && $request->user()->birth_date === null) {
            return redirect()->route('onboarding')
                ->with('info', 'Uzupełnij datę urodzenia, aby korzystać z pełnej funkcjonalności.');
        }

        return $next($request);
    }
}
