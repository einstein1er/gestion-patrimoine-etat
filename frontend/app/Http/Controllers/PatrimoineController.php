<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class PatrimoineController extends Controller
{
    private function contexte(Request $request, string $ressource): array
    {
        $titres = [
            'categories' => 'Catégories',
            'localisations' => 'Localisations',
            'biens' => 'Biens',
        ];

        abort_unless(isset($titres[$ressource]), 404);

        $utilisateur = $request->session()->get('utilisateur', []);

        $national = (int) ($utilisateur['id'] ?? 0) === 3
            && ($utilisateur['role'] ?? '') === 'admin'
            && ($utilisateur['region_id'] ?? null) === null;

        abort_unless(
            $national || (
                in_array($utilisateur['role'] ?? '', [
                    'responsable_regional', 'gestionnaire',
                ], true)
                && ! empty($utilisateur['region_id'])
            ),
            403,
            'Gestion du patrimoine non autorisée.'
        );

        return [$titres[$ressource], $national];
    }

    private function appel(Request $request, string $methode, string $chemin, array $donnees = [], bool $auth = false)
    {
        $base = $auth
            ? config('services.auth.url')
            : config('patrimoine-interface.url');

        try {
            return Http::acceptJson()
                ->withToken($request->session()->get('token'))
                ->connectTimeout(3)
                ->timeout(12)
                ->{$methode}(rtrim($base, '/').'/'.$chemin, $donnees);
        } catch (ConnectionException $exception) {
            abort(503, 'Service indisponible. Actualisez la liste avant de réessayer une écriture.');
        }
    }

    private function lire($reponse): array
    {
        abort_unless(
            $reponse->successful(),
            in_array($reponse->status(), [401, 403, 404], true)
                ? $reponse->status() : 503,
            'Impossible de charger les données demandées.'
        );

        $donnees = $reponse->json();
        abort_unless(is_array($donnees), 503, 'Réponse API incorrecte.');

        return $donnees;
    }

    public function index(Request $request, string $ressource)
    {
        [$titre, $national] = $this->contexte($request, $ressource);

        $filtres = $request->validate([
            'region_id' => ['nullable', 'integer', 'min:1'],
            'modifier' => ['nullable', 'integer', 'min:1'],
        ]);

        $regions = $this->lire(
            $this->appel($request, 'get', 'regions-patrimoine', [], true)
        )['data'] ?? [];

        $parametres = [];

        if (! empty($filtres['region_id'])) {
            $parametres['region_id'] = $filtres['region_id'];
        }

        $elements = $this->lire(
            $this->appel($request, 'get', $ressource, $parametres)
        );

        $edition = null;

        if (! empty($filtres['modifier'])) {
            $edition = $this->lire(
                $this->appel(
                    $request, 'get', $ressource.'/'.$filtres['modifier']
                )
            );
        }

        $regionFormulaire = $national
            ? ($edition['region_id'] ?? $request->query('region_id'))
            : $request->session()->get('utilisateur.region_id');

        $categories = [];
        $localisations = [];

        if ($ressource === 'biens' && $regionFormulaire) {
            $selection = ['region_id' => $regionFormulaire];

            $categories = $this->lire(
                $this->appel($request, 'get', 'categories', $selection)
            );

            $localisations = $this->lire(
                $this->appel($request, 'get', 'localisations', $selection)
            );
        }

        return view('patrimoine.index', compact(
            'titre', 'national', 'regions', 'elements', 'edition',
            'regionFormulaire', 'categories', 'localisations', 'ressource'
        ));
    }

    private function enregistrer(Request $request, string $ressource, ?int $id)
    {
        $this->contexte($request, $ressource);

        $champs = match ($ressource) {
            'categories' => ['nom', 'description', 'region_id'],
            'localisations' => ['nom', 'adresse', 'ville', 'region_id'],
            'biens' => [
                'nom', 'description', 'valeur', 'date_acquisition', 'etat',
                'categorie_id', 'localisation_id', 'region_id',
            ],
        };

        $reponse = $this->appel(
            $request,
            $id === null ? 'post' : 'patch',
            $ressource.($id === null ? '' : '/'.$id),
            $request->only($champs)
        );

        if (! $reponse->successful()) {
            if ($reponse->status() === 422) {
                return back()->withErrors(
                    $reponse->json('errors') ?: [
                        'operation' => $reponse->json('message') ?: 'Données invalides.',
                    ]
                )->withInput($request->only($champs));
            }

            $this->lire($reponse);
        }

        return redirect()->route('patrimoine.index', [
            'ressource' => $ressource,
        ])->with('succes', $id === null ? 'Élément créé.' : 'Élément modifié.');
    }

    public function store(Request $request, string $ressource)
    {
        return $this->enregistrer($request, $ressource, null);
    }

    public function update(Request $request, string $ressource, int $id)
    {
        return $this->enregistrer($request, $ressource, $id);
    }

    public function destroy(Request $request, string $ressource, int $id)
    {
        $this->contexte($request, $ressource);

        $reponse = $this->appel($request, 'delete', $ressource.'/'.$id);

        if ($reponse->status() === 409) {
            return back()->withErrors([
                'archivage' => $reponse->json('message'),
            ]);
        }

        $this->lire($reponse);

        return redirect()->route('patrimoine.index', [
            'ressource' => $ressource,
        ])->with('succes', 'Élément archivé. Son enregistrement est conservé.');
    }
}
