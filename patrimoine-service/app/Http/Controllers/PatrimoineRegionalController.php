<?php

namespace App\Http\Controllers;

use App\Models\Bien;
use App\Models\Categorie;
use App\Models\Localisation;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;

class PatrimoineRegionalController extends Controller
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
            403,
            'Gestion du patrimoine non autorisée.'
        );

        $ressource = $request->route('ressource');

        $modele = match ($ressource) {
            'categories' => Categorie::class,
            'localisations' => Localisation::class,
            'biens' => Bien::class,
            default => abort(404),
        };

        return [$acteur, $national, $ressource, $modele];
    }

    private function requete(Request $request)
    {
        [$acteur, $national, , $modele] = $this->contexte($request);

        $requete = $modele::query()->whereNull('archived_at');

        if (! $national) {
            $requete->where('region_id', $acteur['region_id']);
        }

        return $requete;
    }

    private function region(Request $request, $element = null): int
    {
        [$acteur, $national] = $this->contexte($request);

        if (! $national) {
            $request->validate(['region_id' => ['prohibited']]);
            return (int) $acteur['region_id'];
        }

        // Une région déjà affectée ne peut pas être déplacée via cette API.
        if ($element && $element->region_id !== null) {
            $request->validate([
                'region_id' => [
                    'sometimes', 'integer',
                    Rule::in([(int) $element->region_id]),
                ],
            ]);

            return (int) $element->region_id;
        }

        $donnees = $request->validate([
            'region_id' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $reponse = Http::acceptJson()
                ->withToken($request->bearerToken())
                ->connectTimeout(3)
                ->timeout(8)
                ->get('http://auth:8000/api/regions');
        } catch (ConnectionException $exception) {
            abort(503, 'Vérification de la région indisponible.');
        }

        abort_unless($reponse->successful(), 503, 'Régions indisponibles.');

        $regions = $reponse->json('data');
        abort_unless(is_array($regions), 503, 'Réponse des régions incorrecte.');

        abort_unless(
            collect($regions)->contains(
                fn ($region) => (int) $region['id'] === (int) $donnees['region_id']
            ),
            422,
            'Région inconnue ou non autorisée.'
        );

        return (int) $donnees['region_id'];
    }

    private function donnees(Request $request, int $regionId, $element = null): array
    {
        [, , $ressource] = $this->contexte($request);

        $regles = [
            'nom' => ['required', 'string', 'max:255'],
        ];

        if ($ressource === 'categories') {
            $unique = Rule::unique('categories', 'nom')
                ->where(fn ($query) => $query->where('region_id', $regionId));

            if ($element) {
                $unique->ignore($element->id);
            }

            $regles['nom'][] = $unique;
            $regles['description'] = ['nullable', 'string', 'max:10000'];
        }

        if ($ressource === 'localisations') {
            $regles['adresse'] = ['nullable', 'string', 'max:255'];
            $regles['ville'] = ['nullable', 'string', 'max:255'];
        }

        if ($ressource === 'biens') {
            $regles += [
                'description' => ['nullable', 'string', 'max:10000'],
                'valeur' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
                'date_acquisition' => ['nullable', 'date'],
                'etat' => ['required', Rule::in(['neuf', 'bon', 'usage', 'mauvais'])],
                'categorie_id' => [
                    'required', 'integer',
                    Rule::exists('categories', 'id')->where(
                        fn ($query) => $query->where('region_id', $regionId)
                            ->whereNull('archived_at')
                    ),
                ],
                'localisation_id' => [
                    'required', 'integer',
                    Rule::exists('localisations', 'id')->where(
                        fn ($query) => $query->where('region_id', $regionId)
                            ->whereNull('archived_at')
                    ),
                ],
                'utilisateur_id' => ['prohibited'],
            ];
        }

        return $request->validate($regles);
    }

    public function index(Request $request)
    {
        [, $national, $ressource] = $this->contexte($request);

        $filtres = $request->validate([
            'region_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $requete = $this->requete($request);

        if (isset($filtres['region_id'])) {
            if (! $national) {
                $acteur = $request->attributes->get('acteur_verifie');

                abort_unless(
                    (int) $filtres['region_id'] === (int) $acteur['region_id'],
                    403
                );
            }

            $requete->where('region_id', $filtres['region_id']);
        }

        if ($ressource === 'biens') {
            $requete->with(['categorie', 'localisation']);
        }

        return response()->json($requete->orderBy('nom')->get());
    }

    public function show(Request $request)
    {
        $element = $this->requete($request)
            ->findOrFail($request->route('id'));

        return response()->json($element);
    }

    public function store(Request $request)
    {
        [$acteur, , $ressource, $modele] = $this->contexte($request);

        $regionId = $this->region($request);
        $donnees = $this->donnees($request, $regionId);

        $element = DB::transaction(function () use (
            $donnees, $regionId, $acteur, $ressource, $modele
        ) {
            if ($ressource === 'biens') {
                $this->verifierReferences($donnees, $regionId);
            }

            $element = new $modele();
            $element->forceFill($donnees);
            $element->region_id = $regionId;

            if ($ressource === 'biens') {
                // Auteur de création, pas attribution du bien à une personne.
                $element->utilisateur_id = $acteur['utilisateur_id'];
            }

            $element->save();

            return $element;
        });

        return response()->json($element, 201);
    }

    public function update(Request $request)
    {
        [, , $ressource] = $this->contexte($request);

        $element = DB::transaction(function () use ($request, $ressource) {
            $element = $this->requete($request)
                ->lockForUpdate()
                ->findOrFail($request->route('id'));

            $regionId = $this->region($request, $element);
            $donnees = $this->donnees($request, $regionId, $element);

            if ($ressource === 'biens') {
                $this->verifierReferences($donnees, $regionId);
            }

            $element->forceFill($donnees);
            $element->region_id = $regionId;
            $element->save();

            return $element;
        });

        return response()->json($element);
    }

    private function verifierReferences(array $donnees, int $regionId): void
    {
        foreach ([
            [Categorie::class, 'categorie_id'],
            [Localisation::class, 'localisation_id'],
        ] as [$modele, $cle]) {
            $reference = $modele::query()
                ->where('region_id', $regionId)
                ->whereNull('archived_at')
                ->lockForUpdate()
                ->find($donnees[$cle]);

            abort_unless(
                $reference,
                422,
                'La catégorie et la localisation doivent être actives et appartenir à la même région.'
            );
        }
    }

    public function destroy(Request $request)
    {
        [, , $ressource] = $this->contexte($request);

        DB::transaction(function () use ($request, $ressource) {
            $element = $this->requete($request)
                ->lockForUpdate()
                ->findOrFail($request->route('id'));

            if ($ressource !== 'biens') {
                $cle = $ressource === 'categories'
                    ? 'categorie_id'
                    : 'localisation_id';

                abort_if(
                    Bien::where($cle, $element->id)
                        ->whereNull('archived_at')
                        ->exists(),
                    409,
                    'Archivage impossible : des biens actifs utilisent cet élément.'
                );
            }

            $element->archived_at = now();
            $element->save();
        });

        return response()->json(['message' => 'Élément archivé.']);
    }
}
