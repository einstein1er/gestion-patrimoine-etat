<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;

class AuthController extends Controller
{
    public function formulaire()
    {
        return view('auth.connexion');
    }

    public function connexion(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'mot_de_passe' => 'required|string',
        ]);

        try {
            $reponse = Http::timeout(30)
                ->post(config('services.auth.url').'/connexion', [
                    'email' => $request->email,
                    'mot_de_passe' => $request->mot_de_passe,
                ]);
        } catch (\Throwable $e) {
            \Log::error("AUTH_CALL: ".config("services.auth.url")." - ".$e->getMessage());
            return back()->withErrors([
                'email' => 'Service d’authentification indisponible.',
            ]);
        }

        if (! $reponse->successful()) {
            return back()->withErrors([
                'email' => $reponse->json('message') ?? 'Identifiants invalides.',
            ]);
        }

        $donnees = $reponse->json();

        if (! isset($donnees['token']) || ! isset($donnees['utilisateur'])) {
            return back()->withErrors([
                'email' => 'Réponse invalide du service d’authentification.',
            ]);
        }

        Session::put('token', $donnees['token']);
        Session::put('utilisateur', $donnees['utilisateur']);

        return redirect()->route('tableau-de-bord');
    }
public function deconnexion()
    {
        Session::forget('token');
        Session::forget('utilisateur');

        return redirect()->route('connexion');
    }
}
