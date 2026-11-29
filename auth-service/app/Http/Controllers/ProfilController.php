<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ProfilController extends Controller
{
    public function updateProfil(Request $request): JsonResponse
    {
        $donnees = $request->validate([
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'email' => 'required|email|max:255',
        ]);

        $emailExistant = DB::table('utilisateurs')
            ->where('email', $donnees['email'])
            ->where('id', '!=', $request->user()->id)
            ->exists();

        if ($emailExistant) {
            return response()->json([
                'message' => 'Cet email est déjà utilisé par un autre compte.',
            ], 422);
        }

        DB::table('utilisateurs')
            ->where('id', $request->user()->id)
            ->update([
                'nom' => $donnees['nom'],
                'prenom' => $donnees['prenom'],
                'email' => $donnees['email'],
                'updated_at' => now(),
            ]);

        $utilisateur = DB::table('utilisateurs')
            ->where('id', $request->user()->id)
            ->first();

        return response()->json([
            'message' => 'Profil mis à jour avec succès.',
            'utilisateur' => $utilisateur,
        ]);
    }

    public function changerMotDePasse(Request $request): JsonResponse
    {
        $donnees = $request->validate([
            'mot_de_passe_actuel' => 'required|string',
            'mot_de_passe' => 'required|string|min:8|confirmed',
        ]);

        $utilisateur = DB::table('utilisateurs')
            ->where('id', $request->user()->id)
            ->first();

        if (! $utilisateur || ! Hash::check($donnees['mot_de_passe_actuel'], $utilisateur->mot_de_passe)) {
            return response()->json([
                'message' => 'Le mot de passe actuel est incorrect.',
            ], 422);
        }

        DB::table('utilisateurs')
            ->where('id', $utilisateur->id)
            ->update([
                'mot_de_passe' => Hash::make($donnees['mot_de_passe']),
                'updated_at' => now(),
            ]);

        return response()->json([
            'message' => 'Mot de passe modifié avec succès.',
        ]);
    }
}
