<?php

namespace App\Http\Middleware;

use App\Support\Site;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Answers "not found" for the pages of a part that is switched off in .env. */
class FeatureOn
{
    public function handle(Request $request, Closure $next, string $feature): Response
    {
        abort_unless(Site::has($feature), 404);

        return $next($request);
    }
}
