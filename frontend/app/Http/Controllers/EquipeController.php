<?php

namespace App\Http\Controllers;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rule;

class EquipeController extends Controller
{
    private function national(array $utilisateur): bool
    {
        return (int) ($utilisateur['id'] ?? 0) === 3
            && ($utilisateur['role'] ?? '') === 'admin'
            && ($utilisateur['region_id'] ?? null) === null;
    }

    private function autoriser(Request $request): array
    {
        $utilisateur = $request->session()->get('utilisateur', []);

        abort_unless(
            $this->national($utilisateur)
            || (
                ($utilisateur['role'] ?? '') === 'responsable_regional'
                && ! empty($utilisateur['region_id'])
            ),
            403,
            'Cet espace est réservé à l’administration des équipes.'
        );

        return $utilisateur;
    }

    private function api(Request $request): PendingRequest
    {
        return Http::baseUrl(rtrim(config('services.auth.url'), '/').'/')
            ->acceptJson()
            ->withToken($request->session()->get('token'))
            ->connectTimeout(3)
            ->timeout(10);
    }

    private function verifierReponse(Response $reponse): void
    {
        abort_if(
            in_array($reponse->status(), [401, 403, 404], true),
            $reponse->status(),
            'Cette opération est indisponible ou non autorisée.'
        );

        abort_unless(
            $reponse->successful(),
            503,
            'Le service des équipes est temporairement indisponible.'
        );
    }

    public function index(Request $request)
    {
        $utilisateur = $this->autoriser($request);
        $national = $this->national($utilisateur);

        $filtres = $request->validate([
            'page' => ['nullable', 'integer', 'min:1'],
            'region_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $parametres = array_filter(
            $filtres,
            fn ($valeur) => $valeur !== null && $valeur !== ''
        );

        try {
            $regionsReponse = $this->api($request)->get('regions');
            $this->verifierReponse($regionsReponse);

            $equipesReponse = $this->api($request)
                ->get('utilisateurs', $parametres);
            $this->verifierReponse($equipesReponse);
        } catch (ConnectionException $exception) {
            abort(503, 'Le service des équipes est temporairement indisponible.');
        }

        $regions = $regionsReponse->json('data') ?? [];
        $pagination = $equipesReponse->json();

        abort_unless(
            is_array($regions)
            && is_array($pagination)
            && isset($pagination['data']),
            503,
            'Réponse du service des équipes incorrecte.'
        );

        return view('equipes.index', [
            'utilisateur' => $utilisateur,
            'national' => $national,
            'regions' => $regions,
            'membres' => $pagination['data'],
            'page' => (int) ($pagination['current_page'] ?? 1),
            'dernierePage' => (int) ($pagination['last_page'] ?? 1),
            'total' => (int) ($pagination['total'] ?? 0),
        ]);
    }

    public function store(Request $request)
    {
        $utilisateur = $this->autoriser($request);
        $national = $this->national($utilisateur);

        $roles = ['gestionnaire', 'technicien', 'utilisateur'];

        if ($national) {
            $roles[] = 'responsable_regional';
        }

        $donnees = $request->validate([
            'nom' => ['required', 'string', 'max:255'],
            'prenom' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', Rule::in($roles)],
            'region_id' => $national
                ? ['required', 'integer', 'min:1']
                : ['prohibited'],
            'mot_de_passe' => [
                'required', 'string', 'min:12', 'max:128', 'confirmed',
            ],
            'mot_de_passe_confirmation' => ['required', 'string'],
        ]);

        try {
            $reponse = $this->api($request)
                ->post('utilisateurs', $donnees);
        } catch (ConnectionException $exception) {
            return back()->withErrors([
                'service' => 'Service indisponible. Vérifiez la liste avant de réessayer.',
            ]);
        }

        if ($reponse->status() === 422) {
            return back()
                ->withErrors($reponse->json('errors') ?: [
                    'creation' => 'Vérifiez les informations du compte.',
                ])
                ->withInput($request->only([
                    'nom', 'prenom', 'email', 'role', 'region_id',
                ]));
        }

        $this->verifierReponse($reponse);

        return redirect()->route('equipes.index')->with(
            'succes',
            'Le compte a été créé. La personne peut se connecter avec ses identifiants.'
        );
    }

    public function statut(Request $request, int $id)
    {
        $this->autoriser($request);

        $donnees = $request->validate([
            'actif' => ['required', 'boolean'],
        ]);

        try {
            $reponse = $this->api($request)
                ->patch("utilisateurs/{$id}/statut", [
                    'actif' => (bool) $donnees['actif'],
                ]);
        } catch (ConnectionException $exception) {
            return back()->withErrors([
                'service' => 'Service indisponible. Actualisez pour vérifier le statut.',
            ]);
        }

        $this->verifierReponse($reponse);

        return redirect()->route('equipes.index')->with(
            'succes',
            $donnees['actif'] ? 'Compte activé.' : 'Compte désactivé.'
        );
    }
}
