<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The public site is written in Hindi; the admin panel stays in the app locale. */
class UseHindi
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale('hi');

        return $next($request);
    }
}
