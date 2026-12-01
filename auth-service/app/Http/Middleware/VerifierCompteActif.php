<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifierCompteActif
{
    public function handle(Request $request, Closure $next): Response
    {
        $utilisateur = $request->user();

        if (! $utilisateur) {
            return response()->json([
                'message' => 'Authentification requise.',
            ], 401);
        }

        if (! $utilisateur->actif) {
            $utilisateur->tokens()->delete();

            return response()->json([
                'message' => 'Votre compte est désactivé.',
            ], 403);
        }

        return $next($request);
    }
}
