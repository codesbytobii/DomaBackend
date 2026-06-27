<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * ForceJsonResponse — guarantees the API always answers in JSON (even for
 * framework errors like 404/419/500), so the Next.js client never receives an
 * HTML error page it can't parse.
 */
class ForceJsonResponse
{
    public function handle(Request $request, Closure $next)
    {
        $request->headers->set('Accept', 'application/json');

        return $next($request);
    }
}
