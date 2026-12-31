<?php

namespace App\Http\Middleware;

use App\Support\LegacySections;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Runs before sign-in checks, so a switched-off page is "not found" for everyone. */
class HideLegacySections
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(LegacySections::hides($request->getPathInfo()), 404);

        return $next($request);
    }
}
