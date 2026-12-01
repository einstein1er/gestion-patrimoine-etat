<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    private function appel(Request $request, string $methode, string $chemin, array $donnees = [])
    {
        try {
            return Http::acceptJson()
                ->withToken($request->session()->get('token'))
                ->connectTimeout(2)
                ->timeout(8)
                ->{$methode}(
                    'http://notification-service:8000/api/'.$chemin,
                    $donnees
                );
        } catch (ConnectionException $exception) {
            return null;
        }
    }

    private function lireReponse($reponse): array
    {
        abort_unless($reponse, 503, 'Service temporairement indisponible.');

        abort_unless(
            $reponse->successful(),
            in_array($reponse->status(), [401, 403, 404, 422], true)
                ? $reponse->status() : 503,
            'Chargement des événements indisponible.'
        );

        $json = $reponse->json();
        abort_unless(is_array($json), 503, 'Réponse du service incorrecte.');

        return $json;
    }

    private function regions(Request $request): array
    {
        $compte = $request->session()->get('utilisateur', []);

        if (! in_array($compte['role'] ?? '', [
            'admin', 'responsable_regional', 'gestionnaire',
        ], true)) {
            return [];
        }

        $cle = hash('sha256', json_encode([
            $compte['id'] ?? null,
            $compte['role'] ?? null,
            $compte['region_id'] ?? null,
        ]));

        $cache = $request->session()->get('regions_journal');

        if (
            is_array($cache)
            && ($cache['cle'] ?? '') === $cle
            && ($cache['expire'] ?? 0) > time()
        ) {
            return $cache['data'];
        }

        try {
            $reponse = Http::acceptJson()
                ->withToken($request->session()->get('token'))
                ->connectTimeout(2)
                ->timeout(4)
                ->get(rtrim(config('services.auth.url'), '/').'/regions-patrimoine');

            if ($reponse->successful() && is_array($reponse->json('data'))) {
                $regions = $reponse->json('data');

                // Cache de libellés uniquement, jamais des autorisations.
                $request->session()->put('regions_journal', [
                    'cle' => $cle,
                    'expire' => time() + 300,
                    'data' => $regions,
                ]);

                return $regions;
            }
        } catch (ConnectionException $exception) {
        }

        return [];
    }

    public function flux(Request $request)
    {
        $token = $request->session()->get('token');

        if (! $token) {
            return response()->json([
                'message' => 'Connexion nécessaire.',
            ], 401);
        }

        $cle = 'cloche-notifications-'.hash('sha256', $token);

        $donnees = \Illuminate\Support\Facades\Cache::remember(
            $cle,
            now()->addSeconds(10),
            function () use ($request) {
                $reponse = $this->appel($request, 'get', 'notifications');

                if (! $reponse || ! $reponse->successful()) {
                    return null;
                }

                return $reponse->json();
            }
        );

        if (! is_array($donnees)) {
            return response()->json([
                'message' => 'Notifications indisponibles.',
            ], 503);
        }

        return response()->json($donnees);
    }

    public function index(Request $request)
    {
        $donnees = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $json = $this->lireReponse(
            $this->appel($request, 'get', 'notifications', array_filter($donnees))
        );

        return view('notifications.index', [
            'pagination' => $json['pagination'],
            'nonLues' => $json['non_lues'],
            'regions' => $this->regions($request),
        ]);
    }

    public function lire(Request $request, string $id)
    {
        $reponse = $this->appel($request, 'patch', 'notifications/'.$id.'/lire');

        if (! $reponse || ! $reponse->successful()) {
            $statut = $reponse && in_array($reponse->status(), [401, 403, 404], true)
                ? $reponse->status() : 503;

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Lecture non enregistrée.'], $statut);
            }

            abort($statut, 'Lecture non enregistrée.');
        }

        return $request->expectsJson()
            ? response()->json(['message' => 'Notification lue.'])
            : back()->with('succes', 'Notification marquée comme lue.');
    }

    public function journal(Request $request)
    {
        $regles = [
            'q' => ['nullable', 'string', 'max:150'],
            'region_id' => ['nullable', 'integer', 'min:1'],
            'source' => ['nullable', Rule::in(['auth', 'patrimoine', 'maintenance'])],
            'du' => ['nullable', 'date_format:Y-m-d'],
            'au' => ['nullable', 'date_format:Y-m-d'],
            'periode' => ['nullable', Rule::in(['24h', '7j', '30j'])],
            'tri' => ['nullable', Rule::in([
                'recent', 'ancien', 'auteur_asc', 'auteur_desc',
            ])],
            'par_page' => ['nullable', Rule::in([20, 50, 100])],
            'page' => ['nullable', 'integer', 'min:1'],
        ];

        if ($request->filled('du')) {
            $regles['au'][] = 'after_or_equal:du';
        }

        $filtres = array_filter(
            $request->validate($regles),
            fn ($valeur) => $valeur !== null && $valeur !== ''
        );

        $pagination = $this->lireReponse(
            $this->appel($request, 'get', 'journal', $filtres)
        );

        return view('journal.index', [
            'pagination' => $pagination,
            'regions' => $this->regions($request),
        ]);
    }
}
