<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class StaffOnlyArea
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->role === 'staff'
            && ! $request->routeIs('staff.*', 'logout', 'account.challenge*')) {
            return redirect()->route('staff.dashboard');
        }
        return $next($request);
    }
}
