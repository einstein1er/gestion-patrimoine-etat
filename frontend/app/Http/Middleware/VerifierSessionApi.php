<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

class VerifierSessionApi
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->session()->get('token');

        if (! $token) {
            return redirect()->route('connexion');
        }

        $utilisateur = $request->session()->get('utilisateur');
        $verifieA = $request->session()->get('utilisateur_verifie_a');

        $recent = is_numeric($verifieA)
            && (time() - (int) $verifieA) <= 60;

        if (is_array($utilisateur) && isset($utilisateur['id']) && $recent) {
            return $next($request);
        }

        try {
            $reponse = Http::acceptJson()
                ->withToken($token)
                ->connectTimeout(2)
                ->timeout(10)
                ->get(rtrim(config('services.auth.url'), '/').'/profil');
        } catch (ConnectionException $exception) {
            return $this->degradeOuBloque($request, $next);
        }

        if (in_array($reponse->status(), [401, 403], true)) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('connexion')->withErrors([
                'email' => 'Session expirée ou compte désactivé. Reconnectez-vous.',
            ]);
        }

        if (! $reponse->successful()) {
            return $this->degradeOuBloque($request, $next);
        }

        $utilisateur = $reponse->json('utilisateur');

        if (! is_array($utilisateur) || ! isset($utilisateur['id'])) {
            return $this->degradeOuBloque($request, $next);
        }

        $request->session()->put('utilisateur', $utilisateur);
        $request->session()->put('utilisateur_verifie_a', time());

        return $next($request);
    }

    private function degradeOuBloque(Request $request, Closure $next): Response
    {
        $utilisateur = $request->session()->get('utilisateur');
        $verifieA = $request->session()->get('utilisateur_verifie_a');

        $utilisable = is_array($utilisateur)
            && isset($utilisateur['id'])
            && is_numeric($verifieA)
            && (time() - (int) $verifieA) <= 300;

        if ($utilisable) {
            return $next($request);
        }

        abort(503, 'Le service de connexion est temporairement indisponible.');
    }
}
