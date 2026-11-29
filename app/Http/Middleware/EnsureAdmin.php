<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Every admin page goes through this: must be logged in AND have the admin role. */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('admin.login');
        }
        if ($user->role !== 'admin' || $user->status !== 'active') {
            abort(403, 'This area is for administrators only.');
        }

        return $next($request);
    }
}
