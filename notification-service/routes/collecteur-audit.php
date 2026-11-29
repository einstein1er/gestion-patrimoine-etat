<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

Artisan::command('audit:collecter {--boucle}', function () {
    do {
        $echecs = 0;

        foreach (config('audit-transport.sources', []) as $source => $base) {
            try {
                $client = Http::acceptJson()
                    ->withHeaders(['X-Audit-Key' => config('audit-transport.cle')])
                    ->connectTimeout(3)
                    ->timeout(15);

                $reponse = $client->get(rtrim($base, '/').'/interne/audit/lots');

                if (! $reponse->successful()) {
                    $this->warn($source.' : HTTP '.$reponse->status());
                    $echecs++;
                    continue;
                }

                $evenements = $reponse->json('data');

                if (! is_array($evenements)) {
                    throw new RuntimeException('Format du lot incorrect.');
                }

                $ids = DB::transaction(function () use ($source, $evenements) {
                    $ids = [];

                    foreach ($evenements as $evenement) {
                        $payload = $evenement['payload'];

                        if (
                            ! Str::isUuid($evenement['id'] ?? '')
                            || ! is_array($payload)
                            || ! isset($payload['acteur_id'], $payload['action'])
                        ) {
                            throw new RuntimeException('Événement incorrect.');
                        }

                        DB::table('audit_evenements')->insertOrIgnore([
                            'id' => (string) Str::uuid(),
                            'source' => $source,
                            'source_id' => $evenement['id'],
                            'acteur_id' => $payload['acteur_id'],
                            'acteur_nom' => $payload['acteur_nom'] ?? '',
                            'region_id' => $payload['region_id'] ?? null,
                            'destinataire_id' => $payload['destinataire_id'] ?? null,
                            'ressource' => $payload['ressource'] ?? 'operation',
                            'objet_id' => $payload['objet_id'] ?? null,
                            'action' => $payload['action'],
                            'survenu_at' => $evenement['created_at'],
                            'created_at' => gmdate('Y-m-d H:i:s'),
                        ]);

                        $ids[] = $evenement['id'];
                    }

                    return $ids;
                });

                if ($ids) {
                    $acquittement = $client->post(
                        rtrim($base, '/').'/interne/audit/acquitter',
                        ['ids' => $ids]
                    );

                    if (! $acquittement->successful()) {
                        $this->warn($source.' : acquittement à réessayer.');
                        $echecs++;
                        continue;
                    }
                }

                if (! $this->option('boucle') || $ids) {
                    $this->info($source.' : '.count($ids).' événement(s) traité(s).');
                }
            } catch (\Throwable $exception) {
                $this->warn($source.' : '.get_class($exception));
                $echecs++;
            }
        }

        if (! $this->option('boucle')) {
            return $echecs ? 1 : 0;
        }

        sleep(2);
    } while (true);
})->purpose('Centraliser les événements métier sans supprimer les sources.');
