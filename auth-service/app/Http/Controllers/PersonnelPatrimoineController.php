<?php

namespace App\Http\Controllers;

use App\Models\Region;
use App\Models\Utilisateur;
use Illuminate\Http\Request;

class PersonnelPatrimoineController extends Controller
{
    private function contexte(Request $request): array
    {
        $acteur = $request->user();

        abort_unless($acteur instanceof Utilisateur, 403);

        $national = (int) $acteur->id === 3
            && $acteur->role === 'admin'
            && $acteur->region_id === null;

        abort_unless(
            $national || (
                in_array($acteur->role, [
                    'responsable_regional', 'gestionnaire',
                ], true)
                && $acteur->region_id !== null
            ),
            403
        );

        return [$acteur, $national];
    }

    public function regions(Request $request)
    {
        [$acteur, $national] = $this->contexte($request);

        $requete = Region::query()->select(['id', 'code', 'nom']);

        if (! $national) {
            $requete->whereKey($acteur->region_id);
        }

        return response()->json([
            'data' => $requete->orderBy('nom')->get(),
        ]);
    }

    public function personnel(Request $request)
    {
        [$acteur, $national] = $this->contexte($request);

        $donnees = $request->validate([
            'region_id' => [
                $national ? 'required' : 'sometimes',
                'integer',
                'exists:regions,id',
            ],
        ]);

        if (! $national && isset($donnees['region_id'])) {
            abort_unless(
                (int) $donnees['region_id'] === (int) $acteur->region_id,
                403
            );
        }

        $regionId = $national
            ? $donnees['region_id']
            : $acteur->region_id;

        return response()->json([
            'data' => Utilisateur::query()
                ->where('region_id', $regionId)
                ->where('actif', true)
                ->whereIn('role', [
                    'responsable_regional',
                    'gestionnaire',
                    'technicien',
                    'utilisateur',
                ])
                ->orderBy('nom')
                ->orderBy('prenom')
                ->get(['id', 'nom', 'prenom', 'role', 'region_id']),
        ]);
    }
}
