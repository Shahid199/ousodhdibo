<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Models\UserSession;

class CheckSessionToken
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken(); // get token from header

        if (!$token || !UserSession::where('token', $token)->exists()) {
            return response()->json([
                'message' => 'Invalid or expired token'
            ], 401);
        }

        return $next($request);
    }
}
