<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Usage on a route: ->middleware(EnsureRole::class . ':student')  or  ':student,tutor' */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Please log in first.'], 401);
        }
        if ($user->status !== 'active') {
            Auth::logout();
            return response()->json(['message' => 'This account has been suspended.'], 403);
        }
        if (! $user->isVerified()) {
            Auth::logout();
            return response()->json(['message' => 'Your account is awaiting document verification by an administrator.'], 403);
        }
        if ($roles && ! in_array($user->role, $roles, true)) {
            return response()->json(['message' => 'This action is not available for your account type.'], 403);
        }

        return $next($request);
    }
}
