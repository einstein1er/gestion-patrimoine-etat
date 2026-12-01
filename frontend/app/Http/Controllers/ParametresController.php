<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;

class ParametresController extends Controller
{
    public function index()
    {
        if (! Session::has('utilisateur')) {
            return redirect()->route('connexion');
        }

        $utilisateur = Session::get('utilisateur');

        return view('parametres', compact('utilisateur'));
    }

    public function mettreAJourProfil(Request $request)
    {
        if (! Session::has('token')) {
            return redirect()->route('connexion');
        }

        $donnees = $request->validate([
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'email' => 'required|email|max:255',
        ]);

        $reponse = Http::timeout(15)
            ->withToken(Session::get('token'))
            ->put(config('services.auth.url').'/profil', $donnees);

        if (! $reponse->successful()) {
            return back()->withErrors([
                'profil' => $reponse->json('message') ?? 'Impossible de mettre à jour le profil.',
            ])->withInput();
        }

        $utilisateur = $reponse->json('utilisateur');

        if (is_array($utilisateur)) {
            Session::put('utilisateur', $utilisateur);
        }

        return back()->with('succes_profil', 'Profil mis à jour avec succès.');
    }

    public function changerMotDePasse(Request $request)
    {
        if (! Session::has('token')) {
            return redirect()->route('connexion');
        }

        $donnees = $request->validate([
            'mot_de_passe_actuel' => 'required|string',
            'mot_de_passe' => 'required|string|min:8|confirmed',
        ]);

        $reponse = Http::timeout(15)
            ->withToken(Session::get('token'))
            ->post(config('services.auth.url').'/mot-de-passe', $donnees);

        if (! $reponse->successful()) {
            return back()->withErrors([
                'mot_de_passe' => $reponse->json('message') ?? 'Impossible de modifier le mot de passe.',
            ]);
        }

        return back()->with('succes_mot_de_passe', 'Mot de passe modifié avec succès.');
    }
}
