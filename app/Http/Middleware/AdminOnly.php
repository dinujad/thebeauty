<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminOnly
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->user()?->is_admin) {
            return $request->user() ? abort(403) : redirect()->guest(route('admin.login'));
        }

        return $next($request);
    }
}
