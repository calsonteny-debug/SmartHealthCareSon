<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Authorization berbasis peran: ->middleware('role:admin,administrasi')
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        if (! $user) {
            return $request->expectsJson() ? response()->json(['message' => 'Unauthenticated.'], 401) : redirect()->route('login');
        }
        abort_unless($user->hasRole(...$roles), 403, 'Anda tidak memiliki hak akses.');
        return $next($request);
    }
}
