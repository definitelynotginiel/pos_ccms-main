<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            abort(403, 'Unauthorized');
        }

        // Admin override: may full access kahit saan
        if (strtolower($user->role->name) === 'admin') {
            return $next($request);
        }

        // Normal role checking, case-insensitive
        $roleName = strtolower($user->role->name);
        if (!in_array($roleName, array_map('strtolower', $roles))) {
            abort(403, 'Unauthorized');
        }
        return $next($request);
    }
}
