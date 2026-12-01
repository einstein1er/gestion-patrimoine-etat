<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class VerifierTokenAuth
{
    public function handle(Request $request, Closure $next)
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json(['message' => 'Token manquant.'], 401);
        }

        $cle = 'verification-token-'.hash('sha256', $token);
        $verifie = Cache::get($cle);

        if (
            is_array($verifie)
            && isset($verifie['acteur'], $verifie['verifie_a'])
            && (time() - (int) $verifie['verifie_a']) <= 60
        ) {
            $request->attributes->set('acteur_verifie', $verifie['acteur']);

            return $next($request);
        }

        try {
            $reponse = Http::acceptJson()
                ->withToken($token)
                ->connectTimeout(2)
                ->timeout(8)
                ->get('http://auth:8000/api/verifier-token');
        } catch (ConnectionException $exception) {
            return $this->degradeOuBloque($verifie, $request, $next);
        }

        if (in_array($reponse->status(), [401, 403], true)) {
            Cache::forget($cle);

            return response()->json(['message' => 'Session non autorisée.'], 401);
        }

        if (! $reponse->successful()) {
            return $this->degradeOuBloque($verifie, $request, $next);
        }

        $acteur = $reponse->json();

        if (
            ! is_array($acteur)
            || ! isset($acteur['utilisateur_id'], $acteur['role'])
            || empty($acteur['actif'])
        ) {
            return response()->json(['message' => 'Compte non autorisé.'], 403);
        }

        Cache::put($cle, [
            'acteur' => $acteur,
            'verifie_a' => time(),
        ], now()->addSeconds(60));

        $request->attributes->set('acteur_verifie', $acteur);

        return $next($request);
    }

    private function degradeOuBloque(
        $verifie,
        Request $request,
        Closure $next
    ) {
        $recent = is_array($verifie)
            && isset($verifie['acteur'], $verifie['verifie_a'])
            && (time() - (int) $verifie['verifie_a']) <= 300;

        if ($recent) {
            $request->attributes->set(
                'acteur_verifie',
                $verifie['acteur']
            );

            return $next($request);
        }

        return response()->json([
            'message' => 'Service d’authentification indisponible.',
        ], 503);
    }
}
