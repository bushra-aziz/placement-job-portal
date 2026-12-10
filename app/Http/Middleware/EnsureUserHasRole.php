<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route-level persona gate, e.g. ->middleware('role:employer').
 * Ownership checks stay in Policies; this only stops the wrong persona early.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_if($user === null, Response::HTTP_UNAUTHORIZED);
        abort_if($user->suspended_at !== null, Response::HTTP_FORBIDDEN, 'Your account is suspended.');
        abort_unless(
            $user->isAdmin() || in_array($user->role->value, $roles, true),
            Response::HTTP_FORBIDDEN
        );

        return $next($request);
    }
}
