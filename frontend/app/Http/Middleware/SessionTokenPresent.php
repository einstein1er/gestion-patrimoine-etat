<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SessionTokenPresent
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->session()->has('token')) {
            return response()->json([
                'message' => 'Connexion nécessaire.',
            ], 401);
        }

        // L'API distante vérifie réellement le token, le compte et le périmètre.
        return $next($request);
    }
}
