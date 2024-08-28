<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class DynamicPermissionMiddleware
{
    public function handle($request, Closure $next)
    {
        $action = $request->route()->getName();
        $permission = 'access ' . $action;

        $firstSegment = $request->route('first');

        $pattern = $firstSegment;
        if (!$firstSegment) {
            $pattern = $action;
        }

        if (Auth::check() && Auth::user()->can("access {$pattern}")) {
            return $next($request);
        }

        abort(403, 'User does not have the right permissions.');
    }
}
