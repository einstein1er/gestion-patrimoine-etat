<?php

namespace App\Http\Controllers;

use App\Models\Region;
use App\Models\Utilisateur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EquipeController extends Controller
{
    private const ROLES_MEMBRES = [
        'gestionnaire',
        'technicien',
        'utilisateur',
    ];

    private function national(Utilisateur $acteur): bool
    {
        return (int) $acteur->id === 3
            && $acteur->role === 'admin'
            && $acteur->region_id === null;
    }

    private function acteur(Request $request): Utilisateur
    {
        $acteur = $request->user();

        abort_unless($acteur instanceof Utilisateur, 403);

        abort_unless(
            $this->national($acteur)
            || (
                $acteur->role === 'responsable_regional'
                && $acteur->region_id !== null
            ),
            403,
            'Administration des équipes non autorisée.'
        );

        return $acteur;
    }

    public function regions(Request $request): JsonResponse
    {
        $acteur = $this->acteur($request);

        $requete = Region::query()->select(['id', 'code', 'nom']);

        if (! $this->national($acteur)) {
            $requete->whereKey($acteur->region_id);
        }

        return response()->json([
            'data' => $requete->orderBy('nom')->get(),
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $acteur = $this->acteur($request);

        $filtres = $request->validate([
            'region_id' => ['sometimes', 'integer', 'exists:regions,id'],
        ]);

        $requete = Utilisateur::query()->select([
            'id', 'nom', 'prenom', 'email',
            'role', 'actif', 'region_id', 'created_at',
        ]);

        if ($this->national($acteur)) {
            if (isset($filtres['region_id'])) {
                $requete->where('region_id', $filtres['region_id']);
            }
        } else {
            if (isset($filtres['region_id'])) {
                abort_unless(
                    (int) $filtres['region_id'] === (int) $acteur->region_id,
                    403,
                    'Accès à une autre région interdit.'
                );
            }

            $requete->where('region_id', $acteur->region_id);
        }

        return response()->json(
            $requete->orderBy('nom')->orderBy('prenom')->paginate(20)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $acteur = $this->acteur($request);
        $national = $this->national($acteur);

        $roles = self::ROLES_MEMBRES;

        if ($national) {
            $roles[] = 'responsable_regional';
        }

        $donnees = $request->validate([
            'nom' => ['required', 'string', 'max:255'],
            'prenom' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'email', 'max:255',
                'unique:utilisateurs,email',
            ],
            'mot_de_passe' => [
                'required', 'string', 'min:12', 'max:128', 'confirmed',
            ],
            'role' => ['required', Rule::in($roles)],
            'region_id' => $national
                ? ['required', 'integer', 'exists:regions,id']
                : ['prohibited'],
            'actif' => ['prohibited'],
        ]);

        $regionId = $national
            ? (int) $donnees['region_id']
            : (int) $acteur->region_id;

        $utilisateur = DB::transaction(function () use ($donnees, $regionId) {
            $utilisateur = new Utilisateur();

            $utilisateur->forceFill([
                'nom' => $donnees['nom'],
                'prenom' => $donnees['prenom'],
                'email' => $donnees['email'],
                'mot_de_passe' => $donnees['mot_de_passe'],
                'role' => $donnees['role'],
                'region_id' => $regionId,
                'actif' => true,
            ]);

            $utilisateur->save();

            return $utilisateur;
        });

        return response()->json([
            'message' => 'Compte créé.',
            'utilisateur' => $utilisateur,
        ], 201);
    }

    public function statut(Request $request, int $id): JsonResponse
    {
        $acteur = $this->acteur($request);

        $donnees = $request->validate([
            'actif' => ['required', 'boolean'],
        ]);

        abort_if(
            (int) $acteur->id === $id,
            403,
            'Vous ne pouvez pas modifier votre propre statut.'
        );

        $cible = DB::transaction(function () use ($acteur, $id, $donnees) {
            $requete = Utilisateur::query();

            if (! $this->national($acteur)) {
                $requete
                    ->where('region_id', $acteur->region_id)
                    ->whereIn('role', self::ROLES_MEMBRES);
            }

            $cible = $requete->lockForUpdate()->findOrFail($id);

            abort_if(
                (int) $cible->id === 3
                || $cible->role === 'super_admin',
                403,
                'Ce compte national est protégé.'
            );

            $cible->actif = (bool) $donnees['actif'];
            $cible->save();

            if (! $cible->actif) {
                $cible->tokens()->delete();
            }

            return $cible;
        });

        return response()->json([
            'message' => $cible->actif
                ? 'Compte activé.'
                : 'Compte désactivé et tokens révoqués.',
            'utilisateur' => $cible,
        ]);
    }
}
