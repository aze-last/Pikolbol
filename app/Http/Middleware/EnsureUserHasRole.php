<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! $request->user()) {
            return redirect()->guest(route('login'));
        }

        if (! $request->user()->is_active) {
            abort(403);
        }

        $userRole = $request->user()->role?->value;

        if (empty($roles) || ! in_array($userRole, $roles, true)) {
            abort(403);
        }

        return $next($request);
    }
}
