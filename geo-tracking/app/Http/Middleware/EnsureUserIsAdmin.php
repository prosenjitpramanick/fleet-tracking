<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Authentication required.'], 401);
            }

            return redirect()->route('admin.login');
        }

        if (! $user->is_admin) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Forbidden: Admin access required.'], 403);
            }

            abort(403, 'Forbidden: Admin access required.');
        }

        return $next($request);
    }
}
