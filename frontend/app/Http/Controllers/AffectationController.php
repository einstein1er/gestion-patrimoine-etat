<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AffectationController extends Controller
{
    private function autoriser(Request $request): bool
    {
        $compte = $request->session()->get('utilisateur', []);

        $national = (int) ($compte['id'] ?? 0) === 3
            && ($compte['role'] ?? '') === 'admin'
            && ($compte['region_id'] ?? null) === null;

        abort_unless(
            $national || (
                in_array($compte['role'] ?? '', [
                    'responsable_regional', 'gestionnaire',
                ], true)
                && ! empty($compte['region_id'])
            ),
            403
        );

        return $national;
    }

    private function appel(
        Request $request,
        string $methode,
        string $chemin,
        array $donnees = [],
        bool $auth = false
    ) {
        $base = $auth
            ? config('services.auth.url')
            : config('patrimoine-interface.url');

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
            'Chargement des affectations indisponible.'
        );

        $json = $reponse->json();
        abort_unless(is_array($json), 503, 'Réponse API incorrecte.');

        return $json;
    }

    public function index(Request $request)
    {
        $national = $this->autoriser($request);

        $donnees = $request->validate([
            'region_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $regions = $this->lire(
            $this->appel($request, 'get', 'regions-patrimoine', [], true)
        )['data'];

        $regionId = $national
            ? ($donnees['region_id'] ?? null)
            : $request->session()->get('utilisateur.region_id');

        $filtres = $regionId ? ['region_id' => $regionId] : [];

        $affectations = $this->lire(
            $this->appel($request, 'get', 'affectations', $filtres)
        );

        $biens = [];
        $personnel = [];

        if ($regionId) {
            $biens = $this->lire(
                $this->appel($request, 'get', 'biens', $filtres)
            );

            $personnel = $this->lire(
                $this->appel(
                    $request, 'get', 'personnel-patrimoine', $filtres, true
                )
            )['data'];
        }

        return view('affectations.index', compact(
            'national', 'regions', 'regionId',
            'affectations', 'biens', 'personnel'
        ));
    }

    private function resultat(Request $request, $reponse)
    {
        if (in_array($reponse->status(), [409, 422], true)) {
            return back()->withErrors(
                $reponse->json('errors') ?: [
                    'operation' => $reponse->json('message')
                        ?: 'Opération impossible.',
                ]
            )->withInput($request->only([
                'bien_id', 'utilisateur_id',
                'date_affectation', 'observations',
            ]));
        }

        $this->lire($reponse);

        return back()->with('succes', 'Opération enregistrée.');
    }

    public function store(Request $request)
    {
        $this->autoriser($request);

        return $this->resultat(
            $request,
            $this->appel($request, 'post', 'affectations', $request->only([
                'bien_id', 'utilisateur_id', 'date_affectation', 'observations',
            ]))
        );
    }

    public function terminer(Request $request, int $id)
    {
        $this->autoriser($request);

        return $this->resultat(
            $request,
            $this->appel(
                $request,
                'patch',
                "affectations/{$id}/terminer",
                $request->only('date_fin')
            )
        );
    }
}
