@extends('layouts.application')

@section('titre', 'Affectations — Patrimoine Togo')
@section('section-active', 'affectations')

@section('styles')
<style data-workspace-style>
    .aff-grid { display:grid; grid-template-columns:340px minmax(0,1fr); gap:22px; align-items:start; }
    .aff-card { background:white; border:1px solid #dfe7e1; border-radius:12px; padding:22px; }
    .aff-card h2 { margin-top:0; font-size:20px; }
    .aff-card label { display:block; margin:14px 0 6px; }
    .aff-card input,.aff-card select,.aff-card textarea {
        width:100%; padding:10px; border:1px solid #bdcdc2; border-radius:6px; font:inherit;
    }
    .aff-button {
        background:#216a49; color:white; border:0; padding:10px 13px;
        border-radius:6px; cursor:pointer; font:inherit;
    }
    .aff-muted { color:#687c70; line-height:1.7; }
    .aff-message { background:#e0efe4; padding:15px; border-radius:8px; margin:18px 0; }
    .aff-error { background:#fbe6e3; color:#802b25; }
    .aff-table { overflow-x:auto; }
    .aff-table table { width:100%; border-collapse:collapse; font-size:14px; }
    .aff-table th,.aff-table td {
        padding:12px 9px; border-bottom:1px solid #e3eae5; text-align:left; vertical-align:top;
    }
    @media(max-width:1050px) { .aff-grid { grid-template-columns:1fr; } }
</style>
@endsection

@section('contenu')
@php
    $nomsRegions = collect($regions)->pluck('nom','id');
    $nomsPersonnel = collect($personnel)->keyBy('id');
@endphp

<h1>Affectations</h1>
<p class="aff-muted">Attribuer les biens et conserver l’historique de leur utilisation.</p>

@if(session('succes'))
    <div class="aff-message" role="status">{{ session('succes') }}</div>
@endif

@if($errors->any())
    <div class="aff-message aff-error" role="alert">
        <ul>
            @foreach($errors->all() as $erreur)
                <li>{{ $erreur }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if($national)
    <form class="aff-card" method="GET"
          action="{{ route('affectations.index') }}" style="margin-bottom:22px">
        <label for="region">Région de travail</label>
        <select id="region" name="region_id">
            <option value="">Historique de toutes les régions</option>
            @foreach($regions as $region)
                <option value="{{ $region['id'] }}"
                    @selected((string)$regionId === (string)$region['id'])>
                    {{ $region['nom'] }}
                </option>
            @endforeach
        </select>
        <p><button class="aff-button" type="submit">Afficher</button></p>
    </form>
@endif

<div class="aff-grid">
    <section class="aff-card">
        <h2>Nouvelle affectation</h2>

        @if(!$regionId)
            <p class="aff-muted">Sélectionnez une région pour choisir ses biens et son personnel.</p>
        @elseif(!count($biens) || !count($personnel))
            <p class="aff-muted">
                Cette région doit posséder au moins un bien non archivé
                et un membre actif.
            </p>
        @else
            <p class="aff-muted">Région : {{ $nomsRegions->get($regionId) }}</p>

            <form method="POST" action="{{ route('affectations.store') }}">
                @csrf

                <label for="bien">Bien</label>
                <select id="bien" name="bien_id" required>
                    <option value="">Choisir un bien</option>
                    @foreach($biens as $bien)
                        <option value="{{ $bien['id'] }}"
                            @selected((string)old('bien_id') === (string)$bien['id'])>
                            #{{ $bien['id'] }} — {{ $bien['nom'] }}
                        </option>
                    @endforeach
                </select>

                <label for="beneficiaire">Bénéficiaire</label>
                <select id="beneficiaire" name="utilisateur_id" required>
                    <option value="">Choisir une personne</option>
                    @foreach($personnel as $personne)
                        <option value="{{ $personne['id'] }}"
                            @selected((string)old('utilisateur_id') === (string)$personne['id'])>
                            {{ $personne['prenom'] }} {{ $personne['nom'] }}
                            — {{ $personne['role'] }}
                        </option>
                    @endforeach
                </select>

                <label for="debut">Date de début</label>
                <input id="debut" name="date_affectation" type="date"
                       required max="{{ now()->toDateString() }}"
                       value="{{ old('date_affectation', now()->toDateString()) }}">

                <label for="observations">Observations</label>
                <textarea id="observations" name="observations"
                          maxlength="10000">{{ old('observations') }}</textarea>

                <p><button class="aff-button" type="submit">Affecter le bien</button></p>
            </form>
        @endif
    </section>

    <section class="aff-card">
        <h2>Historique — {{ count($affectations) }}</h2>
        <p class="aff-muted">
            Les dates de fin sont inclusives. Une affectation terminée aujourd’hui
            permet une nouvelle attribution à partir de demain.
        </p>

        <div class="aff-table">
            <table>
                <thead>
                    <tr>
                        <th>Bien / Région</th>
                        <th>Bénéficiaire</th>
                        <th>Période</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($affectations as $affectation)
                    @php
                        $personne = $nomsPersonnel->get($affectation['utilisateur_id']);
                        $debut = substr($affectation['date_affectation'],0,10);
                        $fin = $affectation['date_fin']
                            ? substr($affectation['date_fin'],0,10)
                            : null;
                    @endphp
                    <tr>
                        <td>
                            {{ $affectation['bien']['nom'] ?? 'Bien non disponible' }}
                            <br>
                            {{ $nomsRegions->get(
                                $affectation['bien']['region_id'] ?? null,
                                'À affecter'
                            ) }}
                        </td>
                        <td>
                            @if($personne)
                                {{ $personne['prenom'] }} {{ $personne['nom'] }}
                            @else
                                Compte #{{ $affectation['utilisateur_id'] }}
                            @endif
                        </td>
                        <td>
                            Du {{ $debut }}
                            <br>{{ $fin ? 'Au '.$fin : 'Sans date de fin' }}
                        </td>
                        <td>
                            @if(!$fin)
                                <form method="POST"
                                      action="{{ route('affectations.terminer', $affectation['id']) }}">
                                    @csrf
                                    @method('PATCH')
                                    <label for="fin-{{ $affectation['id'] }}">Date de fin</label>
                                    <input id="fin-{{ $affectation['id'] }}"
                                           name="date_fin" type="date" required
                                           min="{{ $debut }}"
                                           max="{{ now()->toDateString() }}"
                                           value="{{ now()->toDateString() }}">
                                    <p>
                                        <button class="aff-button" type="submit">Terminer</button>
                                    </p>
                                </form>
                            @else
                                Date de fin enregistrée
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">Aucune affectation dans cette sélection.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
