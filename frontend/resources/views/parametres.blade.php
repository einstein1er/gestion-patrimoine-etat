@extends('layouts.application')

@section('titre', 'Paramètres et administration')
@section('section-active', 'parametres')

@section('contenu')
<style>
    .prm-page { padding: 24px 28px; display: flex; flex-direction: column; gap: 20px; }
    .prm-head h1 { margin: 0; font-size: 22px; font-weight: 700; color: #17382b; }
    .prm-head p { margin: 4px 0 0; font-size: 13px; color: #6b7280; }
    .prm-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 20px; align-items: start; }
    .prm-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; padding: 22px; }
    .prm-card h2 { margin: 0 0 16px; font-size: 16px; font-weight: 600; color: #17382b; }
    .prm-field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 14px; }
    .prm-field label { font-size: 12px; font-weight: 600; color: #374151; }
    .prm-field input { height: 38px; padding: 0 12px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; background: #fff; }
    .prm-field input:focus { outline: none; border-color: #1f5c43; box-shadow: 0 0 0 2px rgba(31,92,67,.15); }
    .prm-btn { height: 38px; padding: 0 18px; border: 0; border-radius: 6px; background: #1f5c43; color: #fff; font-size: 14px; font-weight: 600; cursor: pointer; }
    .prm-btn:hover { background: #17382b; }
    .prm-ok { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; padding: 10px 14px; border-radius: 6px; font-size: 13px; }
    .prm-err { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 10px 14px; border-radius: 6px; font-size: 13px; margin-bottom: 14px; }
    .prm-msg { color: #b91c1c; font-size: 12px; }
    .prm-info { font-size: 12px; color: #6b7280; margin-bottom: 14px; }
</style>

<div class="prm-page">
    <div class="prm-head">
        <h1>Paramètres et administration</h1>
        <p>Gérez votre profil et votre mot de passe de connexion.</p>
    </div>

    @if (session('succes_profil'))
        <div class="prm-ok">{{ session('succes_profil') }}</div>
    @endif
    @if (session('succes_mot_de_passe'))
        <div class="prm-ok">{{ session('succes_mot_de_passe') }}</div>
    @endif

    <div class="prm-grid">
        <div class="prm-card">
            <h2>Profil</h2>
            <div class="prm-info">Rôle : {{ $utilisateur['role'] ?? '-' }}</div>

            @if ($errors->has('profil'))
                <div class="prm-err">{{ $errors->first('profil') }}</div>
            @endif

            <form method="POST" action="{{ route('parametres.profil') }}">
                @csrf
                <div class="prm-field">
                    <label for="nom">Nom</label>
                    <input id="nom" type="text" name="nom" value="{{ old('nom', $utilisateur['nom'] ?? '') }}">
                    @error('nom') <span class="prm-msg">{{ $message }}</span> @enderror
                </div>
                <div class="prm-field">
                    <label for="prenom">Prénom</label>
                    <input id="prenom" type="text" name="prenom" value="{{ old('prenom', $utilisateur['prenom'] ?? '') }}">
                    @error('prenom') <span class="prm-msg">{{ $message }}</span> @enderror
                </div>
                <div class="prm-field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $utilisateur['email'] ?? '') }}">
                    @error('email') <span class="prm-msg">{{ $message }}</span> @enderror
                </div>
                <button type="submit" class="prm-btn">Enregistrer le profil</button>
            </form>
        </div>

        <div class="prm-card">
            <h2>Changer le mot de passe</h2>

            @if ($errors->has('mot_de_passe'))
                <div class="prm-err">{{ $errors->first('mot_de_passe') }}</div>
            @endif

            <form method="POST" action="{{ route('parametres.mot-de-passe') }}">
                @csrf
                <div class="prm-field">
                    <label for="mdp_actuel">Mot de passe actuel</label>
                    <input id="mdp_actuel" type="password" name="mot_de_passe_actuel" autocomplete="current-password">
                    @error('mot_de_passe_actuel') <span class="prm-msg">{{ $message }}</span> @enderror
                </div>
                <div class="prm-field">
                    <label for="mdp_nouveau">Nouveau mot de passe (8 caractères minimum)</label>
                    <input id="mdp_nouveau" type="password" name="mot_de_passe" autocomplete="new-password">
                </div>
                <div class="prm-field">
                    <label for="mdp_confirm">Confirmer le nouveau mot de passe</label>
                    <input id="mdp_confirm" type="password" name="mot_de_passe_confirmation" autocomplete="new-password">
                </div>
                <button type="submit" class="prm-btn">Modifier le mot de passe</button>
            </form>
        </div>
    </div>
</div>
@endsection
