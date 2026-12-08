<?php
namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;

// Autentikasi REST API via Bearer token (disimpan sebagai hash SHA-256).
class ApiToken
{
    public function handle(Request $request, Closure $next)
    {
        $plain = $request->bearerToken();
        $user = $plain ? User::with('role')->where('api_token', hash('sha256', $plain))->first() : null;
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }
        auth()->setUser($user);
        $request->setUserResolver(fn () => $user);
        return $next($request);
    }
}
