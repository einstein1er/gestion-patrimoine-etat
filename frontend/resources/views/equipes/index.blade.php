@extends('layouts.application')

@section('titre', 'Équipes régionales — Patrimoine ')
@section('section-active', 'equipes')

@section('styles')
<style data-workspace-style>

        * { box-sizing: border-box; }
        body {
            margin: 0; background: #f3f6f4; color: #20372c;
            font-family: Arial, sans-serif;
        }
        header {
            background: #173d2f; color: white;
            padding: 20px 5%; display: flex;
            align-items: center; justify-content: space-between;
            gap: 18px; flex-wrap: wrap;
        }
        header a { color: white; }
        main { max-width: 1400px; margin: auto; padding: 28px 20px; }
        h1 { margin-bottom: 8px; }
        h2 { margin-top: 0; font-size: 20px; }
        .muted { color: #66786d; line-height: 1.6; }
        .layout {
            display: grid; grid-template-columns: 340px minmax(0, 1fr);
            gap: 24px; align-items: start;
        }
        .card {
            background: white; border: 1px solid #dfe7e1;
            border-radius: 12px; padding: 22px;
        }
        label { display: block; margin: 15px 0 6px; font-size: 14px; }
        input, select {
            width: 100%; padding: 11px;
            border: 1px solid #becdc2; border-radius: 6px;
            font: inherit;
        }
        button, .button {
            display: inline-block; background: #216a49; color: white;
            padding: 10px 14px; border: 0; border-radius: 6px;
            cursor: pointer; text-decoration: none; font: inherit;
        }
        .create { width: 100%; margin-top: 20px; }
        .danger { background: #9b3737; }
        .notice { padding: 15px 20px; border-radius: 8px; margin: 18px 0; }
        .success { background: #deefe2; }
        .errors { background: #fbe7e5; color: #802b25; }
        .table-wrap { overflow-x: auto; }
        table { border-collapse: collapse; width: 100%; font-size: 14px; }
        th, td {
            text-align: left; vertical-align: top;
            padding: 13px 10px; border-bottom: 1px solid #e3eae5;
        }
        th { background: #f3f7f4; }
        td small { display: block; margin-top: 6px; color: #66786d; }
        .filter {
            display: flex; align-items: end; gap: 10px;
            flex-wrap: wrap; margin-bottom: 20px;
        }
        .filter label { margin-top: 0; }
        .pagination { display: flex; gap: 16px; align-items: center; margin-top: 20px; }
        a { color: #216a49; }
        @media (max-width: 950px) {
            .layout { grid-template-columns: 1fr; }
        }
    
</style>
@endsection

@section('contenu')
@php
    $nomsRegions = collect($regions)->pluck('nom', 'id');

    $nomsRoles = [
        'admin' => 'Administration nationale',
        'super_admin' => 'Super administrateur',
        'responsable_regional' => 'Responsable régional',
        'gestionnaire' => 'Gestionnaire',
        'technicien' => 'Technicien',
        'utilisateur' => 'Utilisateur',
    ];
@endphp

    <h1>Équipes régionales</h1>
    <p class="muted">
        {{ $utilisateur['prenom'] ?? '' }} {{ $utilisateur['nom'] ?? '' }}
        · {{ $national ? 'Administration nationale — cinq régions' : 'Administration de votre région' }}
    </p>

    @if (session('succes'))
        <div class="notice success" role="status">{{ session('succes') }}</div>
    @endif

    @if ($errors->any())
        <div class="notice errors" role="alert">
            <ul>
                @foreach ($errors->all() as $erreur)
                    <li>{{ $erreur }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="layout">
        <section class="card">
            <h2>Créer un compte</h2>

            <form method="POST" action="{{ route('equipes.store') }}">
                @csrf

                <label for="nom">Nom</label>
                <input id="nom" name="nom" value="{{ old('nom') }}"
                       required maxlength="255" autocomplete="family-name">

                <label for="prenom">Prénom</label>
                <input id="prenom" name="prenom" value="{{ old('prenom') }}"
                       required maxlength="255" autocomplete="given-name">

                <label for="email">Adresse e-mail</label>
                <input id="email" name="email" type="email"
                       value="{{ old('email') }}"
                       required maxlength="255" autocomplete="off">

                @if ($national)
                    <label for="region_id">Région</label>
                    <select id="region_id" name="region_id" required>
                        <option value="">Choisir une région</option>
                        @foreach ($regions as $region)
                            <option value="{{ $region['id'] }}"
                                @selected((string) old('region_id') === (string) $region['id'])>
                                {{ $region['nom'] }}
                            </option>
                        @endforeach
                    </select>
                @else
                    <p class="muted">
                        Région attribuée automatiquement :
                        {{ $nomsRegions->get($utilisateur['region_id'], 'Votre région') }}.
                    </p>
                @endif

                <label for="role">Rôle</label>
                <select id="role" name="role" required>
                    <option value="">Choisir un rôle</option>
                    @if ($national)
                        <option value="responsable_regional"
                            @selected(old('role') === 'responsable_regional')>
                            Responsable régional
                        </option>
                    @endif
                    @foreach (['gestionnaire', 'technicien', 'utilisateur'] as $role)
                        <option value="{{ $role }}" @selected(old('role') === $role)>
                            {{ $nomsRoles[$role] }}
                        </option>
                    @endforeach
                </select>

                <label for="mot_de_passe">Mot de passe — 12 caractères minimum</label>
                <input id="mot_de_passe" name="mot_de_passe"
                       type="password" minlength="12" maxlength="128"
                       autocomplete="new-password" required>

                <label for="confirmation">Confirmer le mot de passe</label>
                <input id="confirmation" name="mot_de_passe_confirmation"
                       type="password" minlength="12" maxlength="128"
                       autocomplete="new-password" required>

                <button class="create" type="submit">Créer le compte</button>
            </form>
        </section>

        <section class="card">
            <h2>Comptes — {{ $total }}</h2>

            @if ($national)
                <form class="filter" method="GET" action="{{ route('equipes.index') }}">
                    <div>
                        <label for="filtre_region">Filtrer par région</label>
                        <select id="filtre_region" name="region_id">
                            <option value="">Toutes les régions et comptes nationaux</option>
                            @foreach ($regions as $region)
                                <option value="{{ $region['id'] }}"
                                    @selected((string) request('region_id') === (string) $region['id'])>
                                    {{ $region['nom'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit">Filtrer</button>
                </form>
            @endif

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Personne</th>
                            <th>Rôle</th>
                            <th>Région</th>
                            <th>Statut</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    @forelse ($membres as $membre)
                        @php
                            $propreCompte = (int) $membre['id'] === (int) $utilisateur['id'];
                            $protege = (int) $membre['id'] === 3
                                || $membre['role'] === 'super_admin';

                            $peutModifier = ! $propreCompte && ! $protege && (
                                $national || (
                                    (int) ($membre['region_id'] ?? 0)
                                        === (int) ($utilisateur['region_id'] ?? 0)
                                    && in_array($membre['role'], [
                                        'gestionnaire', 'technicien', 'utilisateur',
                                    ], true)
                                )
                            );
                        @endphp
                        <tr>
                            <td>
                                {{ $membre['prenom'] }} {{ $membre['nom'] }}
                                <small>{{ $membre['email'] }}</small>
                            </td>
                            <td>{{ $nomsRoles[$membre['role']] ?? $membre['role'] }}</td>
                            <td>
                                @if ($membre['region_id'] === null)
                                    {{ (int) $membre['id'] === 3 ? 'National' : 'À affecter' }}
                                @else
                                    {{ $nomsRegions->get($membre['region_id'], 'Région inconnue') }}
                                @endif
                            </td>
                            <td>{{ $membre['actif'] ? 'Actif' : 'Désactivé' }}</td>
                            <td>
                                @if ($peutModifier)
                                    <form method="POST"
                                          action="{{ route('equipes.statut', $membre['id']) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="actif"
                                               value="{{ $membre['actif'] ? '0' : '1' }}">
                                        <button type="submit"
                                                class="{{ $membre['actif'] ? 'danger' : '' }}">
                                            {{ $membre['actif'] ? 'Désactiver' : 'Activer' }}
                                        </button>
                                    </form>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Aucun compte dans cette sélection.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            <nav class="pagination" aria-label="Pagination des comptes">
                @if ($page > 1)
                    <a href="{{ route('equipes.index', array_merge(
                        request()->only('region_id'), ['page' => $page - 1]
                    )) }}">Précédent</a>
                @endif

                <span>Page {{ $page }} / {{ $dernierePage }}</span>

                @if ($page < $dernierePage)
                    <a href="{{ route('equipes.index', array_merge(
                        request()->only('region_id'), ['page' => $page + 1]
                    )) }}">Suivant</a>
                @endif
            </nav>
        </section>
    </div>

@endsection
