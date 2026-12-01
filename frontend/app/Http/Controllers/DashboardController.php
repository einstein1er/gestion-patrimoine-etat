<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $utilisateur = $request->session()->get('utilisateur', []);
        $role = $utilisateur['role'] ?? 'utilisateur';

        $national = (int) ($utilisateur['id'] ?? 0) === 3
            && $role === 'admin'
            && ($utilisateur['region_id'] ?? null) === null;

        $responsable = $role === 'responsable_regional'
            && ! empty($utilisateur['region_id']);

        $peutGererEquipes = $national || $responsable;

        $regions = [];
        $nombreComptes = null;
        $donneesEquipesDisponibles = false;

        if ($peutGererEquipes) {
            try {
                $reponses = Http::pool(
                    fn (Pool $pool) => [
                        $pool->as('regions')
                            ->acceptJson()
                            ->withToken($request->session()->get('token'))
                            ->connectTimeout(3)
                            ->timeout(8)
                            ->get(rtrim(config('services.auth.url'), '/').'/regions'),

                        $pool->as('comptes')
                            ->acceptJson()
                            ->withToken($request->session()->get('token'))
                            ->connectTimeout(3)
                            ->timeout(8)
                            ->get(rtrim(config('services.auth.url'), '/').'/utilisateurs', [
                                'page' => 1,
                            ]),
                    ]
                );

                $regionsOk = $reponses['regions'] instanceof \Illuminate\Http\Client\Response
                    && $reponses['regions']->successful()
                    && is_array($reponses['regions']->json('data'));

                $comptesOk = $reponses['comptes'] instanceof \Illuminate\Http\Client\Response
                    && $reponses['comptes']->successful()
                    && is_numeric($reponses['comptes']->json('total'));

                if ($regionsOk && $comptesOk) {
                    $regions = $reponses['regions']->json('data');
                    $nombreComptes = (int) $reponses['comptes']->json('total');
                    $donneesEquipesDisponibles = true;
                }
            } catch (ConnectionException $exception) {
                // Le tableau de bord reste accessible sans inventer de chiffres.
            }
        }

        $nomRegion = null;

        foreach ($regions as $region) {
            if (
                (int) $region['id']
                === (int) ($utilisateur['region_id'] ?? 0)
            ) {
                $nomRegion = $region['nom'];
                break;
            }
        }

        return view('tableau-de-bord', compact(
            'utilisateur',
            'role',
            'national',
            'responsable',
            'peutGererEquipes',
            'regions',
            'nombreComptes',
            'donneesEquipesDisponibles',
            'nomRegion'
        ));
    }
}
