<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class VerifierTokenAuth
{
    public function handle(Request $request, Closure $next)
    {
        if (! $request->bearerToken()) {
            return response()->json(['message' => 'Token manquant.'], 401);
        }

        try {
            $reponse = Http::acceptJson()
                ->withToken($request->bearerToken())
                ->connectTimeout(3)
                ->timeout(10)
                ->get('http://auth:8000/api/verifier-token');
        } catch (ConnectionException $exception) {
            return response()->json([
                'message' => 'Service d’authentification indisponible.',
            ], 503);
        }

        if (in_array($reponse->status(), [401, 403], true)) {
            return response()->json(['message' => 'Session non autorisée.'], 401);
        }

        if (! $reponse->successful()) {
            return response()->json([
                'message' => 'Vérification du compte indisponible.',
            ], 503);
        }

        $acteur = $reponse->json();

        if (
            ! is_array($acteur)
            || ! isset($acteur['utilisateur_id'], $acteur['role'])
            || empty($acteur['actif'])
        ) {
            return response()->json(['message' => 'Compte non autorisé.'], 403);
        }

        $request->attributes->set('acteur_verifie', $acteur);

        return $next($request);
    }
}
