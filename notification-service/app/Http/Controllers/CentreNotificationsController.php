<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CentreNotificationsController extends Controller
{
    private function contexte(Request $request): array
    {
        $acteur = $request->attributes->get('acteur_verifie', []);

        abort_unless(isset($acteur['utilisateur_id'], $acteur['role']), 403);

        $national = (int) $acteur['utilisateur_id'] === 3
            && $acteur['role'] === 'admin'
            && ($acteur['region_id'] ?? null) === null;

        return [$acteur, $national];
    }

    private function visibles(Request $request, bool $journal = false)
    {
        [$acteur, $national] = $this->contexte($request);
        $requete = DB::table('audit_evenements');

        if ($national) {
            return $requete;
        }

        $responsable = in_array($acteur['role'], [
            'responsable_regional', 'gestionnaire',
        ], true) && ! empty($acteur['region_id']);

        if ($journal) {
            abort_unless($responsable, 403);
        }

        if ($responsable) {
            return $requete->where('region_id', $acteur['region_id']);
        }

        // Les autres membres voient leurs propres événements et ceux
        // qui leur sont explicitement destinés, dans leur région.
        if (! empty($acteur['region_id'])) {
            $requete->where('region_id', $acteur['region_id']);
        } else {
            $requete->whereNull('region_id');
        }

        return $requete->where(function ($query) use ($acteur) {
            $query->where('destinataire_id', $acteur['utilisateur_id'])
                ->orWhere('acteur_id', $acteur['utilisateur_id']);
        });
    }

    private function nonLues($requete, int $utilisateurId)
    {
        return $requete->whereNotExists(function ($query) use ($utilisateurId) {
            $query->selectRaw('1')
                ->from('notification_lectures')
                ->whereColumn(
                    'notification_lectures.evenement_id',
                    'audit_evenements.id'
                )
                ->where('notification_lectures.utilisateur_id', $utilisateurId);
        });
    }

    public function notifications(Request $request)
    {
        [$acteur] = $this->contexte($request);
        $id = (int) $acteur['utilisateur_id'];

        $requete = $this->visibles($request);
        $nombre = $this->nonLues(clone $requete, $id)->count();

        $pagination = $requete
            ->orderByDesc('survenu_at')
            ->orderByDesc('id')
            ->paginate(20);

        $lus = DB::table('notification_lectures')
            ->where('utilisateur_id', $id)
            ->whereIn('evenement_id', $pagination->getCollection()->pluck('id'))
            ->pluck('evenement_id')
            ->all();

        $pagination->getCollection()->transform(function ($ligne) use ($lus) {
            $ligne->lue = in_array($ligne->id, $lus, true);
            return $ligne;
        });

        return response()->json([
            'non_lues' => $nombre,
            'pagination' => $pagination,
        ]);
    }

    public function lire(Request $request)
    {
        [$acteur] = $this->contexte($request);

        $evenement = $this->visibles($request)
            ->where('id', $request->route('id'))
            ->first();

        abort_unless($evenement, 404);

        DB::table('notification_lectures')->insertOrIgnore([
            'evenement_id' => $evenement->id,
            'utilisateur_id' => $acteur['utilisateur_id'],
            'lu_at' => gmdate('Y-m-d H:i:s'),
        ]);

        return response()->json(['message' => 'Notification lue.']);
    }

    public function journal(Request $request)
    {
        [$acteur, $national] = $this->contexte($request);

        $regles = [
            'q' => ['nullable', 'string', 'max:150'],
            'region_id' => ['nullable', 'integer', 'min:1'],
            'source' => [
                'nullable',
                \Illuminate\Validation\Rule::in(['auth', 'patrimoine', 'maintenance']),
            ],
            'du' => ['nullable', 'date_format:Y-m-d'],
            'au' => ['nullable', 'date_format:Y-m-d'],
            'periode' => [
                'nullable',
                \Illuminate\Validation\Rule::in(['24h', '7j', '30j']),
            ],
            'tri' => [
                'nullable',
                \Illuminate\Validation\Rule::in([
                    'recent', 'ancien', 'auteur_asc', 'auteur_desc',
                ]),
            ],
            'par_page' => [
                'nullable',
                \Illuminate\Validation\Rule::in([20, 50, 100]),
            ],
            'page' => ['nullable', 'integer', 'min:1'],
        ];

        if ($request->filled('du')) {
            $regles['au'][] = 'after_or_equal:du';
        }

        $filtres = $request->validate($regles);
        $requete = $this->visibles($request, true);

        if (! empty($filtres['region_id'])) {
            abort_unless(
                $national
                || (int) $filtres['region_id'] === (int) $acteur['region_id'],
                403
            );

            $requete->where('region_id', $filtres['region_id']);
        }

        if (! empty($filtres['source'])) {
            $requete->where('source', $filtres['source']);
        }

        if (! empty($filtres['q'])) {
            $texte = trim($filtres['q']);
            $motif = '%'.addcslashes($texte, '\\%_').'%';

            $requete->where(function ($query) use ($texte, $motif) {
                $query->where('acteur_nom', 'ilike', $motif)
                    ->orWhere('action', 'ilike', $motif)
                    ->orWhere('ressource', 'ilike', $motif);

                if (ctype_digit($texte) && strlen($texte) <= 18) {
                    $query->orWhere('objet_id', (int) $texte);
                }
            });
        }

        if (! empty($filtres['du'])) {
            $date = \Carbon\CarbonImmutable::createFromFormat(
                '!Y-m-d', $filtres['du'], 'Africa/Lome'
            )->utc();

            $requete->where('survenu_at', '>=', $date->format('Y-m-d H:i:s'));
        }

        if (! empty($filtres['au'])) {
            $date = \Carbon\CarbonImmutable::createFromFormat(
                '!Y-m-d', $filtres['au'], 'Africa/Lome'
            )->addDay()->utc();

            $requete->where('survenu_at', '<', $date->format('Y-m-d H:i:s'));
        }

        if (! empty($filtres['periode'])) {
            $depuis = match ($filtres['periode']) {
                '24h' => now('UTC')->subHours(24),
                '7j' => now('UTC')->subDays(7),
                '30j' => now('UTC')->subDays(30),
            };

            $requete->where('survenu_at', '>=', $depuis->format('Y-m-d H:i:s'));
        }

        switch ($filtres['tri'] ?? 'recent') {
            case 'ancien':
                $requete->orderBy('survenu_at')->orderBy('id');
                break;
            case 'auteur_asc':
                $requete->orderBy('acteur_nom')
                    ->orderByDesc('survenu_at')->orderByDesc('id');
                break;
            case 'auteur_desc':
                $requete->orderByDesc('acteur_nom')
                    ->orderByDesc('survenu_at')->orderByDesc('id');
                break;
            default:
                $requete->orderByDesc('survenu_at')->orderByDesc('id');
        }

        return response()->json(
            $requete->paginate((int) ($filtres['par_page'] ?? 20))
        );
    }
}
