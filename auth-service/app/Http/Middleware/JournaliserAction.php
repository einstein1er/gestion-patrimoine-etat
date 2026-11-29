<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\JsonResponse;

class JournaliserAction
{
    public function handle(Request $request, Closure $next)
    {
        if (
            ! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            || $request->is('api/interne/audit/*')
        ) {
            return $next($request);
        }

        $niveau = DB::transactionLevel();
        DB::beginTransaction();

        try {
            $reponse = $next($request);

            if ($reponse->getStatusCode() >= 400) {
                DB::rollBack();
                return $reponse;
            }

            $json = $reponse instanceof JsonResponse
                ? $reponse->getData(true)
                : [];

            $json = is_array($json) ? $json : [];
            $objet = $json['utilisateur'] ?? $json;
            $objet = is_array($objet) ? $objet : [];

            $acteur = $request->attributes->get('acteur_verifie');

            if (! is_array($acteur)) {
                $utilisateur = $request->user();

                if ($utilisateur) {
                    $acteur = [
                        'utilisateur_id' => $utilisateur->id,
                        'nom' => $utilisateur->nom,
                        'prenom' => $utilisateur->prenom,
                        'region_id' => $utilisateur->region_id,
                    ];
                } elseif ($request->is('api/connexion') && isset($objet['id'])) {
                    $acteur = [
                        'utilisateur_id' => $objet['id'],
                        'nom' => $objet['nom'] ?? '',
                        'prenom' => $objet['prenom'] ?? '',
                        'region_id' => $objet['region_id'] ?? null,
                    ];
                }
            }

            if (is_array($acteur) && isset($acteur['utilisateur_id'])) {
                $segments = $request->segments();
                $ressource = $segments[1] ?? 'operation';

                $action = match (true) {
                    $request->is('api/connexion') => 'Connexion',
                    $request->is('api/deconnexion') => 'Déconnexion',
                    str_ends_with($request->path(), '/reprendre') => 'Reprise historique',
                    str_ends_with($request->path(), '/terminer') => 'Fin d’affectation',
                    isset($objet['statut']) => 'Intervention : '.$objet['statut'],
                    isset($objet['actif']) && $request->method() === 'PATCH'
                        => $objet['actif'] ? 'Compte activé' : 'Compte désactivé',
                    $request->method() === 'POST' => 'Création',
                    $request->method() === 'DELETE' => 'Archivage',
                    default => 'Modification',
                };

                $regionId = $objet['region_id']
                    ?? ($objet['bien']['region_id'] ?? null)
                    ?? ($acteur['region_id'] ?? null);

                $destinataireId = $objet['technicien_id']
                    ?? $objet['utilisateur_id']
                    ?? ($ressource === 'utilisateurs' ? ($objet['id'] ?? null) : null);

                $payload = [
                    'acteur_id' => (int) $acteur['utilisateur_id'],
                    'acteur_nom' => trim(
                        ($acteur['prenom'] ?? '').' '.($acteur['nom'] ?? '')
                    ),
                    'region_id' => $regionId ? (int) $regionId : null,
                    'destinataire_id' => $destinataireId ? (int) $destinataireId : null,
                    'ressource' => $ressource,
                    'objet_id' => isset($objet['id']) ? (int) $objet['id'] : null,
                    'action' => $action,
                ];

                DB::table('audit_outbox')->insert([
                    'id' => (string) Str::uuid(),
                    'payload' => json_encode(
                        $payload,
                        JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE
                    ),
                    'created_at' => gmdate('Y-m-d H:i:s'),
                    'exported_at' => null,
                ]);
            }

            DB::commit();

            return $reponse;
        } catch (\Throwable $exception) {
            while (DB::transactionLevel() > $niveau) {
                DB::rollBack();
            }

            throw $exception;
        }
    }
}
