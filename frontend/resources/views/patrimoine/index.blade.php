@extends('layouts.application')

@section('titre', $titre.' — Patrimoine Togo')
@section('section-active', $ressource)

@section('styles')
<style data-workspace-style>
    .pat-grid { display:grid; grid-template-columns:340px minmax(0,1fr); gap:22px; align-items:start; }
    .pat-card { background:white; padding:22px; border:1px solid #e0e7e2; border-radius:12px; }
    .pat-card h2 { margin-top:0; font-size:20px; }
    .pat-card label { display:block; margin:14px 0 6px; font-size:14px; }
    .pat-card input,.pat-card select,.pat-card textarea {
        width:100%; padding:10px; border:1px solid #bdcdc2; border-radius:6px; font:inherit;
    }
    .pat-card textarea { min-height:90px; }
    .pat-button {
        display:inline-block; border:0; padding:10px 13px; background:#216a49;
        color:white; border-radius:6px; text-decoration:none; cursor:pointer; font:inherit;
    }
    .pat-danger { background:#963d36; }
    .pat-muted { color:#687c70; line-height:1.7; }
    .pat-message { padding:15px; border-radius:8px; background:#e0efe4; margin:18px 0; }
    .pat-error { background:#fbe6e3; color:#802b25; }
    .pat-table { overflow-x:auto; }
    .pat-table table { width:100%; border-collapse:collapse; font-size:14px; }
    .pat-table th,.pat-table td { text-align:left; padding:12px 9px; border-bottom:1px solid #e3eae5; vertical-align:top; }
    .pat-table th { background:#f3f7f4; }
    .pat-actions { display:flex; gap:8px; flex-wrap:wrap; }
    .pat-filter { display:flex; align-items:end; flex-wrap:wrap; gap:12px; margin-bottom:22px; }
    .pat-filter label { margin-top:0; }
    @media(max-width:1050px) { .pat-grid { grid-template-columns:1fr; } }
</style>
@endsection

@section('contenu')
@php
    $nomsRegions = collect($regions)->pluck('nom', 'id');
    $selectionRegion = old('region_id', $regionFormulaire);
    $formulaireBienPret = $ressource !== 'biens'
        || ($regionFormulaire && count($categories) && count($localisations));
@endphp

<h1>{{ $titre }}</h1>
<p class="pat-muted">
    {{ $national ? 'Gestion nationale avec rattachement régional.' : 'Gestion du patrimoine de votre région.' }}
</p>

@if(session('succes'))
    <div class="pat-message" role="status">{{ session('succes') }}</div>
@endif

@if($errors->any())
    <div class="pat-message pat-error" role="alert">
        <ul>
            @foreach($errors->all() as $erreur)
                <li>{{ $erreur }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if($national)
    <form method="GET" class="pat-card pat-filter"
          action="{{ route('patrimoine.index', ['ressource'=>$ressource]) }}">
        <div>
            <label for="filtre-region">Région de travail</label>
            <select name="region_id" id="filtre-region">
                <option value="">Toutes / anciennes données sans région</option>
                @foreach($regions as $region)
                    <option value="{{ $region['id'] }}"
                        @selected((string) request('region_id') === (string) $region['id'])>
                        {{ $region['nom'] }}
                    </option>
                @endforeach
            </select>
        </div>
        <button class="pat-button" type="submit">Afficher cette sélection</button>
    </form>
@endif

<div class="pat-grid">
    <section class="pat-card">
        <h2>{{ $edition ? 'Modifier' : 'Créer' }} : {{ $titre }}</h2>

        @if($ressource === 'biens' && ! $formulaireBienPret)
            <p class="pat-muted">
                Sélectionnez une région de travail, puis créez au moins une catégorie
                et une localisation dans cette région.
                Pour un ancien bien sans région, choisissez d’abord sa région
                dans le filtre, puis cliquez sur Modifier.
            </p>
        @else
            <form method="POST"
                  action="{{ $edition
                    ? route('patrimoine.update', ['ressource'=>$ressource,'id'=>$edition['id']])
                    : route('patrimoine.store', ['ressource'=>$ressource]) }}">
                @csrf
                @if($edition)
                    @method('PATCH')
                @endif

                @if($national)
                    @if($edition && $edition['region_id'] !== null)
                        <input type="hidden" name="region_id" value="{{ $edition['region_id'] }}">
                        <p class="pat-muted">
                            Région : {{ $nomsRegions->get($edition['region_id']) }}.
                            Le transfert régional n’est pas proposé ici.
                        </p>
                    @elseif($ressource === 'biens')
                        <input type="hidden" name="region_id" value="{{ $regionFormulaire }}">
                        <p class="pat-muted">
                            Région : {{ $nomsRegions->get($regionFormulaire) }}
                        </p>
                    @else
                        <label for="region_id">Région</label>
                        <select id="region_id" name="region_id" required>
                            <option value="">Choisir</option>
                            @foreach($regions as $region)
                                <option value="{{ $region['id'] }}"
                                    @selected((string)$selectionRegion === (string)$region['id'])>
                                    {{ $region['nom'] }}
                                </option>
                            @endforeach
                        </select>
                    @endif
                @endif

                <label for="nom">Nom</label>
                <input id="nom" name="nom" required maxlength="255"
                       value="{{ old('nom', $edition['nom'] ?? '') }}">

                @if($ressource !== 'localisations')
                    <label for="description">Description</label>
                    <textarea id="description" name="description" maxlength="10000">{{ old('description', $edition['description'] ?? '') }}</textarea>
                @else
                    <label for="adresse">Adresse</label>
                    <input id="adresse" name="adresse" maxlength="255"
                           value="{{ old('adresse', $edition['adresse'] ?? '') }}">
                    <label for="ville">Ville</label>
                    <input id="ville" name="ville" maxlength="255"
                           value="{{ old('ville', $edition['ville'] ?? '') }}">
                @endif

                @if($ressource === 'biens')
                    <label for="valeur">Valeur — FCFA</label>
                    <input id="valeur" name="valeur" type="number" min="0" step="0.01"
                           required value="{{ old('valeur', $edition['valeur'] ?? '0') }}">

                    <label for="date_acquisition">Date d’acquisition</label>
                    <input id="date_acquisition" name="date_acquisition" type="date"
                           value="{{ old('date_acquisition', substr($edition['date_acquisition'] ?? '',0,10)) }}">

                    <label for="etat">État</label>
                    <select id="etat" name="etat" required>
                        @foreach(['neuf'=>'Neuf','bon'=>'Bon','usage'=>'Usagé','mauvais'=>'Mauvais'] as $cle=>$libelle)
                            <option value="{{ $cle }}"
                                @selected(old('etat', $edition['etat'] ?? 'bon') === $cle)>
                                {{ $libelle }}
                            </option>
                        @endforeach
                    </select>

                    <label for="categorie_id">Catégorie de la région</label>
                    <select id="categorie_id" name="categorie_id" required>
                        <option value="">Choisir</option>
                        @foreach($categories as $categorie)
                            <option value="{{ $categorie['id'] }}"
                                @selected((string)old('categorie_id',$edition['categorie_id'] ?? '') === (string)$categorie['id'])>
                                {{ $categorie['nom'] }}
                            </option>
                        @endforeach
                    </select>

                    <label for="localisation_id">Localisation de la région</label>
                    <select id="localisation_id" name="localisation_id" required>
                        <option value="">Choisir</option>
                        @foreach($localisations as $localisation)
                            <option value="{{ $localisation['id'] }}"
                                @selected((string)old('localisation_id',$edition['localisation_id'] ?? '') === (string)$localisation['id'])>
                                {{ $localisation['nom'] }}
                            </option>
                        @endforeach
                    </select>
                @endif

                <p style="margin-top:20px">
                    <button class="pat-button" type="submit">
                        {{ $edition ? 'Enregistrer' : 'Créer' }}
                    </button>
                    @if($edition)
                        <a href="{{ route('patrimoine.index', [
                            'ressource'=>$ressource,
                            'region_id'=>request('region_id'),
                        ]) }}">Annuler</a>
                    @endif
                </p>
            </form>
        @endif
    </section>

    <section class="pat-card">
        <h2>Liste — {{ count($elements) }}</h2>
        <p class="pat-muted">Les éléments archivés ne figurent pas dans cette liste.</p>

        <div class="pat-table">
            <table>
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Région</th>
                        <th>Détails</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($elements as $element)
                    <tr>
                        <td>{{ $element['nom'] }}</td>
                        <td>{{ $nomsRegions->get($element['region_id'], 'À affecter') }}</td>
                        <td>
                            @if($ressource === 'biens')
                                {{ number_format((float)$element['valeur'], 0, ',', ' ') }} FCFA
                                <br>{{ $element['categorie']['nom'] ?? '—' }}
                                <br>{{ $element['localisation']['nom'] ?? '—' }}
                                <br>État : {{ $element['etat'] }}
                            @elseif($ressource === 'localisations')
                                {{ $element['ville'] ?? '' }}
                                <br>{{ $element['adresse'] ?? '' }}
                            @else
                                {{ $element['description'] ?? '' }}
                            @endif
                        </td>
                        <td>
                            <div class="pat-actions">
                                <a class="pat-button"
                                   href="{{ route('patrimoine.index', [
                                       'ressource'=>$ressource,
                                       'modifier'=>$element['id'],
                                       'region_id'=>request('region_id'),
                                   ]) }}">Modifier</a>

                                <form method="POST"
                                      onsubmit="return confirm('Archiver cet élément ? Son enregistrement sera conservé.');"
                                      action="{{ route('patrimoine.destroy', [
                                          'ressource'=>$ressource,
                                          'id'=>$element['id'],
                                      ]) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="pat-button pat-danger" type="submit">Archiver</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">Aucun élément dans cette sélection.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
