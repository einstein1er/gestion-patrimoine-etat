<?php

namespace App\Http\Controllers;

use App\Models\Intervention;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;

class InterventionRegionaleController extends Controller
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
                    'responsable_regional', 'gestionnaire', 'technicien',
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

        $requete = Intervention::query();

        if (! $national) {
            $requete->where('region_id', $acteur['region_id']);

            if ($acteur['role'] === 'technicien') {
                $requete->where('technicien_id', $acteur['utilisateur_id']);
            }
        }

        return $requete;
    }

    private function service(Request $request, string $url, array $parametres = []): array
    {
        try {
            $reponse = Http::acceptJson()
                ->withToken($request->bearerToken())
                ->connectTimeout(3)
                ->timeout(12)
                ->get($url, $parametres);
        } catch (ConnectionException $exception) {
            abort(503, 'Vérification du patrimoine indisponible.');
        }

        abort_if(
            in_array($reponse->status(), [403, 404], true),
            422,
            'Bien ou personnel inaccessible.'
        );

        abort_unless($reponse->successful(), 503, 'Service métier indisponible.');

        $json = $reponse->json();
        abort_unless(is_array($json), 503, 'Réponse métier incorrecte.');

        return $json;
    }

    private function donnees(Request $request, bool $reprise): array
    {
        $regles = [
            'bien_id' => ['required', 'integer', 'min:1'],
            'technicien_id' => ['required', 'integer', 'min:1'],
            'type' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'date_intervention' => ['required', 'date_format:Y-m-d\TH:i'],
            'cout' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'region_id' => ['prohibited'],
        ];

        if ($reprise) {
            $regles += [
                'statut' => [
                    'required',
                    Rule::in(['planifiee', 'en_cours', 'terminee']),
                ],
                'cout_final' => [
                    'required_if:statut,terminee',
                    'nullable', 'numeric', 'min:0', 'max:9999999999.99',
                ],
                'compte_rendu' => [
                    'required_if:statut,terminee',
                    'nullable', 'string', 'max:20000',
                ],
            ];
        } else {
            $regles['statut'] = ['prohibited'];
        }

        $donnees = $request->validate($regles);

        if ($reprise && ($donnees['statut'] ?? '') === 'terminee') {
            abort_unless(
                trim($donnees['compte_rendu'] ?? '') !== '',
                422,
                'Le compte rendu ne peut pas être vide.'
            );
        }

        return $donnees;
    }

    private function references(Request $request, array $donnees): array
    {
        [$acteur, $national] = $this->contexte($request);

        $bien = $this->service(
            $request,
            'http://patrimoine-service:8000/api/biens/'.$donnees['bien_id']
        );

        $regionId = $bien['region_id'] ?? null;

        abort_unless(
            $regionId && empty($bien['archived_at']),
            422,
            'Le bien doit être actif et rattaché à une région.'
        );

        abort_unless(
            $national || (int) $regionId === (int) $acteur['region_id'],
            403
        );

        $personnel = $this->service(
            $request,
            'http://auth:8000/api/personnel-patrimoine',
            ['region_id' => $regionId]
        );

        $technicien = collect($personnel['data'] ?? [])->first(
            fn ($personne) =>
                (int) $personne['id'] === (int) $donnees['technicien_id']
                && $personne['role'] === 'technicien'
        );

        abort_unless(
            $technicien,
            422,
            'Le technicien doit être actif et appartenir à la région du bien.'
        );

        $regions = $this->service(
            $request,
            'http://auth:8000/api/regions-patrimoine'
        );

        $region = collect($regions['data'] ?? [])->first(
            fn ($element) => (int) $element['id'] === (int) $regionId
        );

        abort_unless($region, 422, 'Région inaccessible.');

        return [
            'region_id' => $regionId,
            'region_nom' => $region['nom'],
            'bien_nom' => $bien['nom'],
            'technicien_nom' => trim(
                $technicien['prenom'].' '.$technicien['nom']
            ),
        ];
    }

    private function appliquer(
        Intervention $intervention,
        array $donnees,
        array $references
    ): void {
        $date = CarbonImmutable::createFromFormat(
            '!Y-m-d\TH:i',
            $donnees['date_intervention'],
            config('maintenance-metier.timezone')
        );

        $intervention->forceFill([
            'bien_id' => $donnees['bien_id'],
            'technicien_id' => $donnees['technicien_id'],
            'type' => $donnees['type'],
            'description' => $donnees['description'] ?? null,
            'date_intervention' => $date->utc()->format('Y-m-d H:i:s'),
            'cout' => $donnees['cout'],
            ...$references,
        ]);
    }

    private function presenter(Intervention $intervention): array
    {
        $donnees = $intervention->toArray();

        // Lire la valeur SQL explicitement comme UTC, puis afficher Lomé.
        $brut = $intervention->getRawOriginal('date_intervention');

        $donnees['date_locale'] = $brut
            ? CarbonImmutable::parse($brut, 'UTC')
                ->setTimezone(config('maintenance-metier.timezone'))
                ->format('d/m/Y H:i')
            : null;

        foreach (['commencee_at', 'terminee_at'] as $champ) {
            $brut = $intervention->getRawOriginal($champ);

            $donnees[$champ.'_local'] = $brut
                ? CarbonImmutable::parse($brut, 'UTC')
                    ->setTimezone(config('maintenance-metier.timezone'))
                    ->format('d/m/Y H:i')
                : null;
        }

        return $donnees;
    }

    public function index(Request $request)
    {
        [$acteur, $national] = $this->contexte($request);

        $donnees = $request->validate([
            'region_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $requete = $this->requete($request);

        if (! empty($donnees['region_id'])) {
            abort_unless(
                $national
                || (int) $donnees['region_id'] === (int) $acteur['region_id'],
                403
            );

            $requete->where('region_id', $donnees['region_id']);
        }

        return response()->json(
            $requete->orderByDesc('id')->get()
                ->map(fn ($element) => $this->presenter($element))
        );
    }

    public function store(Request $request)
    {
        [$acteur] = $this->contexte($request);
        abort_if($acteur['role'] === 'technicien', 403);

        $donnees = $this->donnees($request, false);
        $references = $this->references($request, $donnees);

        $intervention = DB::transaction(function () use ($donnees, $references) {
            $intervention = new Intervention();
            $this->appliquer($intervention, $donnees, $references);
            $intervention->statut = 'planifiee';
            $intervention->save();

            return $intervention;
        });

        return response()->json($this->presenter($intervention), 201);
    }

    public function reprendre(Request $request)
    {
        [$acteur, $national] = $this->contexte($request);
        abort_unless($national, 403);

        $donnees = $this->donnees($request, true);
        $references = $this->references($request, $donnees);

        $intervention = DB::transaction(function () use (
            $request, $acteur, $donnees, $references
        ) {
            $intervention = Intervention::query()
                ->lockForUpdate()
                ->findOrFail($request->route('id'));

            abort_unless(
                $intervention->region_id === null,
                409,
                'Cette intervention possède déjà une région.'
            );

            $this->appliquer($intervention, $donnees, $references);

            $intervention->statut = $donnees['statut'];
            $intervention->cout_final = $donnees['statut'] === 'terminee'
                ? $donnees['cout_final'] : null;
            $intervention->compte_rendu = $donnees['compte_rendu'] ?? null;
            $intervention->reprise_at = gmdate('Y-m-d H:i:s');
            $intervention->reprise_par = $acteur['utilisateur_id'];

            // Ne pas inventer les dates réelles d'une opération historique.
            $intervention->save();

            return $intervention;
        });

        return response()->json($this->presenter($intervention));
    }

    public function statut(Request $request)
    {
        $this->contexte($request);

        $donnees = $request->validate([
            'statut' => ['required', Rule::in(['en_cours', 'terminee'])],
            'cout_final' => [
                'required_if:statut,terminee',
                'nullable', 'numeric', 'min:0', 'max:9999999999.99',
            ],
            'compte_rendu' => [
                'required_if:statut,terminee',
                'nullable', 'string', 'max:20000',
            ],
            'technicien_id' => ['prohibited'],
            'region_id' => ['prohibited'],
            'bien_id' => ['prohibited'],
            'cout' => ['prohibited'],
        ]);

        if ($donnees['statut'] === 'terminee') {
            abort_unless(
                trim($donnees['compte_rendu'] ?? '') !== '',
                422,
                'Le compte rendu ne peut pas être vide.'
            );
        }

        $intervention = DB::transaction(function () use ($request, $donnees) {
            $intervention = $this->requete($request)
                ->lockForUpdate()
                ->findOrFail($request->route('id'));

            abort_if(
                $intervention->region_id === null,
                409,
                'Reprenez d’abord cette ancienne intervention.'
            );

            $suivant = match ($intervention->statut) {
                'planifiee' => 'en_cours',
                'en_cours' => 'terminee',
                default => null,
            };

            abort_unless(
                $suivant === $donnees['statut'],
                409,
                'Transition refusée : Planifiée → En cours → Terminée.'
            );

            $intervention->statut = $donnees['statut'];

            if ($donnees['statut'] === 'en_cours') {
                $intervention->commencee_at = gmdate('Y-m-d H:i:s');
            } else {
                $intervention->cout_final = $donnees['cout_final'];
                $intervention->compte_rendu = $donnees['compte_rendu'];
                $intervention->terminee_at = gmdate('Y-m-d H:i:s');
            }

            $intervention->save();

            return $intervention;
        });

        return response()->json($this->presenter($intervention));
    }
}
