<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Only let the request through when the logged in user has one of the given roles.
     *
     * Usage in routes: `->middleware('role:admin')` or `->middleware('role:admin,employee')`.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->hasRole(...$roles)) {
            abort(403, 'You do not have access to this page.');
        }

        return $next($request);
    }
}
