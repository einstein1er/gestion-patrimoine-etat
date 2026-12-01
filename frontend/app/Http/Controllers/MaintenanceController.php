<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class MaintenanceController extends Controller
{
    private function contexte(Request $request): array
    {
        $compte = $request->session()->get('utilisateur', []);

        $national = (int) ($compte['id'] ?? 0) === 3
            && ($compte['role'] ?? '') === 'admin'
            && ($compte['region_id'] ?? null) === null;

        abort_unless(
            $national || (
                in_array($compte['role'] ?? '', [
                    'responsable_regional', 'gestionnaire', 'technicien',
                ], true)
                && ! empty($compte['region_id'])
            ),
            403
        );

        return [$compte, $national, ($compte['role'] ?? '') !== 'technicien'];
    }

    private function appel(
        Request $request,
        string $service,
        string $methode,
        string $chemin,
        array $donnees = []
    ) {
        $base = match ($service) {
            'auth' => config('services.auth.url'),
            'patrimoine' => config('patrimoine-interface.url'),
            default => config('maintenance-interface.url'),
        };

        try {
            return Http::acceptJson()
                ->withToken($request->session()->get('token'))
                ->connectTimeout(3)
                ->timeout(15)
                ->{$methode}(rtrim($base, '/').'/'.$chemin, $donnees);
        } catch (ConnectionException $exception) {
            abort(503, 'Service indisponible. Vérifiez la liste avant de réessayer.');
        }
    }

    private function lire($reponse): array
    {
        abort_unless(
            $reponse->successful(),
            in_array($reponse->status(), [401, 403, 404], true)
                ? $reponse->status() : 503,
            'Chargement du module maintenance indisponible.'
        );

        $json = $reponse->json();
        abort_unless(is_array($json), 503, 'Réponse API incorrecte.');

        return $json;
    }

    public function index(Request $request)
    {
        [$compte, $national, $gestion] = $this->contexte($request);

        $donnees = $request->validate([
            'region_id' => ['nullable', 'integer', 'min:1'],
            'reprendre' => ['nullable', 'integer', 'min:1'],

        ]);

        $regionId = $national
            ? ($donnees['region_id'] ?? null)
            : $compte['region_id'];

        $filtres = $regionId ? ['region_id' => $regionId] : [];

        $interventions = $this->lire(
            $this->appel($request, 'maintenance', 'get', 'interventions', $filtres)
        );

        $regions = [];
        $biens = [];
        $techniciens = [];

        if ($gestion) {
            $regions = $this->lire(
                $this->appel($request, 'auth', 'get', 'regions-patrimoine')
            )['data'];

            if ($regionId) {
                $biens = $this->lire(
                    $this->appel($request, 'patrimoine', 'get', 'biens', $filtres)
                );

                $personnel = $this->lire(
                    $this->appel(
                        $request, 'auth', 'get', 'personnel-patrimoine', $filtres
                    )
                )['data'];

                $techniciens = array_values(array_filter(
                    $personnel,
                    fn ($personne) => $personne['role'] === 'technicien'
                ));
            }
        }

        $anciennes = [];
        $reprise = null;

        if ($national) {
            $toutes = $this->lire(
                $this->appel($request, 'maintenance', 'get', 'interventions')
            );

            $anciennes = array_values(array_filter(
                $toutes,
                fn ($element) => $element['region_id'] === null
            ));

            if (! empty($donnees['reprendre'])) {
                $reprise = collect($anciennes)->first(
                    fn ($element) =>
                        (int) $element['id'] === (int) $donnees['reprendre']
                );

                abort_unless($reprise, 404, 'Ancienne intervention introuvable.');
                abort_unless($regionId, 422, 'Sélectionnez une région de travail.');
            }
        }

        return view('maintenances.index', compact(
            'national', 'gestion', 'regionId',
            'regions', 'biens', 'techniciens', 'interventions',
            'anciennes', 'reprise'
        ));
    }

    private function resultat(Request $request, $reponse)
    {
        if (in_array($reponse->status(), [409, 422], true)) {
            return back()->withErrors(
                $reponse->json('errors') ?: [
                    'operation' => $reponse->json('message') ?: 'Opération refusée.',
                ]
            )->withInput($request->only([
                'bien_id', 'technicien_id', 'type', 'description',
                'date_intervention', 'cout',
            ]));
        }

        $this->lire($reponse);

        return back()->with('succes', 'Opération enregistrée.');
    }

    public function store(Request $request)
    {
        [, , $gestion] = $this->contexte($request);
        abort_unless($gestion, 403);

        return $this->resultat(
            $request,
            $this->appel(
                $request,
                'maintenance',
                'post',
                'interventions',
                $request->only([
                    'bien_id', 'technicien_id', 'type', 'description',
                    'date_intervention', 'cout',
                ])
            )
        );
    }

    public function statut(Request $request, int $id)
    {
        $this->contexte($request);

        return $this->resultat(
            $request,
            $this->appel(
                $request,
                'maintenance',
                'patch',
                "interventions/{$id}/statut",
                $request->only(['statut', 'cout_final', 'compte_rendu'])
            )
        );
    }

    public function reprendre(Request $request, int $id)
    {
        [, $national] = $this->contexte($request);
        abort_unless($national, 403);

        $reponse = $this->appel(
            $request,
            'maintenance',
            'patch',
            "interventions/{$id}/reprendre",
            $request->only([
                'bien_id', 'technicien_id', 'type', 'description',
                'date_intervention', 'cout', 'statut',
                'cout_final', 'compte_rendu',
            ])
        );

        if (in_array($reponse->status(), [409, 422], true)) {
            return back()->withErrors(
                $reponse->json('errors') ?: [
                    'reprise' => $reponse->json('message') ?: 'Reprise refusée.',
                ]
            )->withInput($request->only([
                'bien_id', 'technicien_id', 'type', 'description',
                'date_intervention', 'cout', 'statut',
                'cout_final', 'compte_rendu',
            ]));
        }

        $this->lire($reponse);

        return redirect()->route('maintenances.index', [
            'region_id' => $request->query('region_id'),
        ])->with('succes', 'Ancienne intervention reprise et rattachée à sa région.');
    }
}
