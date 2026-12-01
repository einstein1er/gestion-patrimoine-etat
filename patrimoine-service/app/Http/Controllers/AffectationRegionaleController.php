<?php

namespace App\Http\Controllers;

use App\Models\Affectation;
use App\Models\Bien;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class AffectationRegionaleController extends Controller
{
    private function contexte(Request $request): array
    {
        $acteur = $request->attributes->get('acteur_verifie', []);

        $national = (int) ($acteur['utilisateur_id'] ?? 0) === 3
            && ($acteur['role'] ?? '') === 'admin'
            && ($acteur['region_id'] ?? null) === null;

        abort_unless(
            $national || (
                in_array($acteur['role'] ?? '', [
                    'responsable_regional', 'gestionnaire',
                ], true)
                && ! empty($acteur['region_id'])
            ),
            403
        );

        return [$acteur, $national];
    }

    private function requete(Request $request)
    {
        [$acteur, $national] = $this->contexte($request);

        $requete = Affectation::query();

        if (! $national) {
            $requete->whereHas('bien', fn ($query) =>
                $query->where('region_id', $acteur['region_id'])
            );
        }

        return $requete;
    }

    public function index(Request $request)
    {
        [$acteur, $national] = $this->contexte($request);

        $filtres = $request->validate([
            'region_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $requete = $this->requete($request);

        if (! empty($filtres['region_id'])) {
            abort_unless(
                $national
                || (int) $filtres['region_id'] === (int) $acteur['region_id'],
                403
            );

            $requete->whereHas('bien', fn ($query) =>
                $query->where('region_id', $filtres['region_id'])
            );
        }

        return response()->json(
            $requete->with('bien')->orderByDesc('date_affectation')->get()
        );
    }

    public function store(Request $request)
    {
        [$acteur, $national] = $this->contexte($request);

        $donnees = $request->validate([
            'bien_id' => ['required', 'integer'],
            'utilisateur_id' => ['required', 'integer'],
            'date_affectation' => [
                'required', 'date_format:Y-m-d', 'before_or_equal:today',
            ],
            'observations' => ['nullable', 'string', 'max:10000'],
        ]);

        $bien = Bien::query()
            ->whereNull('archived_at')
            ->findOrFail($donnees['bien_id']);

        abort_if(
            $bien->region_id === null,
            422,
            'Affectez d’abord ce bien à une région.'
        );

        abort_unless(
            $national || (int) $bien->region_id === (int) $acteur['region_id'],
            403
        );

        try {
            $reponse = Http::acceptJson()
                ->withToken($request->bearerToken())
                ->connectTimeout(3)
                ->timeout(10)
                ->get('http://auth:8000/api/personnel-patrimoine', [
                    'region_id' => $bien->region_id,
                ]);
        } catch (ConnectionException $exception) {
            abort(503, 'Vérification du personnel indisponible.');
        }

        abort_unless(
            $reponse->successful() && is_array($reponse->json('data')),
            503,
            'Impossible de vérifier le personnel.'
        );

        abort_unless(
            collect($reponse->json('data'))->contains(
                fn ($personne) =>
                    (int) $personne['id'] === (int) $donnees['utilisateur_id']
            ),
            422,
            'Le bénéficiaire doit être actif et appartenir à la région du bien.'
        );

        $affectation = DB::transaction(function () use (
            $bien, $donnees, $acteur, $national
        ) {
            $verrou = Bien::query()
                ->whereNull('archived_at')
                ->lockForUpdate()
                ->findOrFail($bien->id);

            abort_unless(
                $verrou->region_id !== null
                && (int) $verrou->region_id === (int) $bien->region_id
                && (
                    $national
                    || (int) $verrou->region_id === (int) $acteur['region_id']
                ),
                409,
                'Le périmètre du bien a changé. Actualisez la page.'
            );

            // La nouvelle affectation n’a pas encore de date de fin.
            $chevauchement = Affectation::where('bien_id', $verrou->id)
                ->where(function ($query) use ($donnees) {
                    $query->whereNull('date_fin')
                        ->orWhereDate(
                            'date_fin', '>=', $donnees['date_affectation']
                        );
                })
                ->exists();

            abort_if(
                $chevauchement,
                409,
                'Ce bien possède une affectation qui chevauche cette période.'
            );

            return Affectation::create([
                'bien_id' => $verrou->id,
                'utilisateur_id' => $donnees['utilisateur_id'],
                'date_affectation' => $donnees['date_affectation'],
                'observations' => $donnees['observations'] ?? null,
                'date_fin' => null,
            ]);
        });

        return response()->json($affectation->load('bien'), 201);
    }

    public function terminer(Request $request)
    {
        $this->contexte($request);

        $affectation = DB::transaction(function () use ($request) {
            $affectation = $this->requete($request)
                ->lockForUpdate()
                ->findOrFail($request->route('id'));

            abort_if(
                $affectation->date_fin !== null,
                409,
                'Cette affectation possède déjà une date de fin.'
            );

            $donnees = $request->validate([
                'date_fin' => [
                    'required',
                    'date_format:Y-m-d',
                    'after_or_equal:'.$affectation->date_affectation->format('Y-m-d'),
                    'before_or_equal:today',
                ],
            ]);

            $affectation->date_fin = $donnees['date_fin'];
            $affectation->save();

            return $affectation;
        });

        return response()->json($affectation->load('bien'));
    }
}
