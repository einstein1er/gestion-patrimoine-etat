@extends('layouts.application')

@section('titre', 'Maintenances — Patrimoine Togo')
@section('section-active', 'maintenances')

@section('styles')
<style data-workspace-style>
    .m-grid { display:grid; grid-template-columns:350px minmax(0,1fr); gap:22px; align-items:start; }
    .m-card { background:white; border:1px solid #dfe7e1; border-radius:12px; padding:22px; margin-bottom:20px; }
    .m-card h2 { margin-top:0; font-size:20px; }
    .m-card label { display:block; margin:13px 0 6px; }
    .m-card input,.m-card select,.m-card textarea {
        width:100%; padding:10px; border:1px solid #bdcdc2; border-radius:6px; font:inherit;
    }
    .m-card textarea { min-height:80px; }
    .m-button { display:inline-block; background:#216a49; color:white; border:0; padding:10px 13px; border-radius:6px; cursor:pointer; font:inherit; text-decoration:none; }
    .m-muted { color:#687c70; line-height:1.7; }
    .m-message { background:#e0efe4; padding:15px; border-radius:8px; margin:18px 0; }
    .m-error { background:#fbe6e3; color:#802b25; }
    .m-table { overflow-x:auto; }
    .m-table table { width:100%; border-collapse:collapse; font-size:14px; }
    .m-table th,.m-table td { padding:12px 9px; border-bottom:1px solid #e3eae5; text-align:left; vertical-align:top; }
    .m-report { white-space:pre-wrap; line-height:1.6; }
    @media(max-width:1100px) { .m-grid { grid-template-columns:1fr; } }
</style>
@endsection

@section('contenu')
@php
    $nomsRegions = collect($regions)->pluck('nom','id');
    $nomsBiens = collect($biens)->pluck('nom','id');
    $nomsTechniciens = collect($techniciens)->keyBy('id');
    $statuts = [
        'planifiee'=>'Planifiée',
        'en_cours'=>'En cours',
        'terminee'=>'Terminée',
    ];

    $dateReprise = !empty($reprise['date_intervention'])
        ? substr(str_replace(' ', 'T', $reprise['date_intervention']),0,16)
        : '';
@endphp

<h1>{{ $gestion ? 'Maintenances et interventions' : 'Mes interventions' }}</h1>
<p class="m-muted">Dates des nouvelles opérations : heure du Togo — Africa/Lome.</p>

@if(session('succes'))
    <div class="m-message" role="status">{{ session('succes') }}</div>
@endif

@if($errors->any())
    <div class="m-message m-error" role="alert">
        <ul>
            @foreach($errors->all() as $erreur)
                <li>{{ $erreur }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if($national)
    <form class="m-card" method="GET" action="{{ route('maintenances.index') }}">
        <label for="region">Région de travail</label>
        <select id="region" name="region_id">
            <option value="">Toutes les régions</option>
            @foreach($regions as $region)
                <option value="{{ $region['id'] }}"
                    @selected((string)$regionId === (string)$region['id'])>
                    {{ $region['nom'] }}
                </option>
            @endforeach
        </select>
        <p><button class="m-button" type="submit">Afficher</button></p>
    </form>

    @if(count($anciennes))
        <section class="m-card">
            <h2>Anciennes interventions à reprendre — {{ count($anciennes) }}</h2>
            <p class="m-muted">
                Choisissez d’abord la région réelle dans le filtre.
                Vérifiez ensuite le bien, le technicien et la date historique.
                Aucune région n’est affectée automatiquement.
            </p>

            @foreach($anciennes as $ancienne)
                <p>
                    #{{ $ancienne['id'] }} — {{ $ancienne['type'] }}
                    @if($regionId)
                        <a class="m-button"
                           href="{{ route('maintenances.index', [
                               'region_id'=>$regionId,
                               'reprendre'=>$ancienne['id'],
                           ]) }}">Reprendre</a>
                    @else
                        <span class="m-muted">Sélectionnez une région.</span>
                    @endif
                </p>
            @endforeach
        </section>
    @endif
@endif

<div class="{{ $gestion ? 'm-grid' : '' }}">
    @if($gestion)
        <section class="m-card">
            <h2>{{ $reprise ? 'Reprendre l’intervention #'.$reprise['id'] : 'Planifier une intervention' }}</h2>

            @if(!$regionId || !count($biens) || !count($techniciens))
                <p class="m-muted">
                    Sélectionnez une région qui possède un bien actif
                    et au moins un technicien actif.
                </p>
            @else
                <p class="m-muted">Région : {{ $nomsRegions->get($regionId) }}</p>

                <form method="POST"
                      action="{{ $reprise
                        ? route('maintenances.reprendre', [
                            'id'=>$reprise['id'], 'region_id'=>$regionId,
                        ])
                        : route('maintenances.store') }}">
                    @csrf
                    @if($reprise)
                        @method('PATCH')
                    @endif

                    <label for="bien">Bien</label>
                    <select id="bien" name="bien_id" required>
                        <option value="">Choisir</option>
                        @foreach($biens as $bien)
                            <option value="{{ $bien['id'] }}"
                                @selected((string)old('bien_id',$reprise['bien_id'] ?? '') === (string)$bien['id'])>
                                {{ $bien['nom'] }}
                            </option>
                        @endforeach
                    </select>

                    <label for="technicien">Technicien</label>
                    <select id="technicien" name="technicien_id" required>
                        <option value="">Choisir</option>
                        @foreach($techniciens as $technicien)
                            <option value="{{ $technicien['id'] }}"
                                @selected((string)old('technicien_id',$reprise['technicien_id'] ?? '') === (string)$technicien['id'])>
                                {{ $technicien['prenom'] }} {{ $technicien['nom'] }}
                            </option>
                        @endforeach
                    </select>

                    <label for="type">Type d’intervention</label>
                    <input id="type" name="type" required maxlength="255"
                           value="{{ old('type',$reprise['type'] ?? '') }}">

                    <label for="description">Description</label>
                    <textarea id="description" name="description" maxlength="10000">{{ old('description',$reprise['description'] ?? '') }}</textarea>

                    <label for="date">Date prévue — heure du Togo</label>
                    <input id="date" name="date_intervention" type="datetime-local"
                           required value="{{ old('date_intervention',$dateReprise) }}">

                    <label for="cout">Coût prévisionnel — FCFA</label>
                    <input id="cout" name="cout" type="number" min="0" step="0.01"
                           required value="{{ old('cout',$reprise['cout'] ?? '0') }}">

                    @if($reprise)
                        <label for="statut-reprise">Statut historique vérifié</label>
                        <select id="statut-reprise" name="statut" required>
                            @foreach($statuts as $cle=>$libelle)
                                <option value="{{ $cle }}"
                                    @selected(old('statut',$reprise['statut']) === $cle)>
                                    {{ $libelle }}
                                </option>
                            @endforeach
                        </select>

                        <label for="cout-final-reprise">Coût final si terminée — FCFA</label>
                        <input id="cout-final-reprise" name="cout_final"
                               type="number" min="0" step="0.01"
                               value="{{ old('cout_final') }}">

                        <label for="rapport-reprise">Compte rendu si terminée</label>
                        <textarea id="rapport-reprise" name="compte_rendu"
                                  maxlength="20000">{{ old('compte_rendu') }}</textarea>

                        <p class="m-muted">
                            Vérifiez la date historique : son fuseau d’origine
                            ne peut pas être déduit automatiquement.
                        </p>
                    @endif

                    <p>
                        <button class="m-button" type="submit">
                            {{ $reprise ? 'Valider la reprise' : 'Planifier' }}
                        </button>
                    </p>
                </form>
            @endif
        </section>
    @endif

    <section class="m-card">
        <h2>Interventions — {{ count($interventions) }}</h2>

        <div class="m-table">
            <table>
                <thead>
                    <tr>
                        <th>Patrimoine</th>
                        <th>Intervention</th>
                        <th>Suivi financier</th>
                        <th>Statut et compte rendu</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($interventions as $intervention)
                    @php
                        $technicienReference = $nomsTechniciens->get($intervention['technicien_id']);
                        $technicienAffiche = $intervention['technicien_nom']
                            ?? ($technicienReference
                                ? $technicienReference['prenom'].' '.$technicienReference['nom']
                                : null);

                        $suivant = match($intervention['statut']) {
                            'planifiee'=>'en_cours',
                            'en_cours'=>'terminee',
                            default=>null,
                        };
                    @endphp
                    <tr>
                        <td>
                            {{ $intervention['bien_nom']
                                ?? $nomsBiens->get($intervention['bien_id'], 'Ancienne référence à compléter') }}
                            <br>
                            {{ $intervention['region_nom']
                                ?? $nomsRegions->get($intervention['region_id'], 'Région à reprendre') }}
                            <br>
                            Technicien :
                            {{ $technicienAffiche ?? 'Ancienne référence à compléter' }}
                        </td>
                        <td>
                            {{ $intervention['type'] }}
                            <br>Prévue : {{ $intervention['date_locale'] ?? 'Non renseignée' }}
                            <br>Commencée : {{ $intervention['commencee_at_local'] ?? 'Non renseignée' }}
                            <br>Terminée : {{ $intervention['terminee_at_local'] ?? 'Non renseignée' }}

                            @if($intervention['reprise_at'])
                                <p class="m-muted">
                                    Donnée historique reprise.
                                    Les dates réelles manquantes ne sont pas inventées.
                                </p>
                            @endif
                        </td>
                        <td>
                            Prévisionnel :
                            {{ number_format((float)$intervention['cout'],0,',',' ') }} FCFA
                            <br>
                            Final :
                            {{ $intervention['cout_final'] !== null
                                ? number_format((float)$intervention['cout_final'],0,',',' ').' FCFA'
                                : 'Non renseigné' }}
                        </td>
                        <td>
                            {{ $statuts[$intervention['statut']] ?? $intervention['statut'] }}

                            @if($intervention['compte_rendu'])
                                <p class="m-report">{{ $intervention['compte_rendu'] }}</p>
                            @endif

                            @if($suivant && $intervention['region_id'])
                                <form method="POST"
                                      action="{{ route('maintenances.statut',$intervention['id']) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="statut" value="{{ $suivant }}">

                                    @if($suivant === 'terminee')
                                        <label for="final-{{ $intervention['id'] }}">Coût final — FCFA</label>
                                        <input id="final-{{ $intervention['id'] }}"
                                               name="cout_final" type="number"
                                               min="0" step="0.01" required>

                                        <label for="rapport-{{ $intervention['id'] }}">Compte rendu obligatoire</label>
                                        <textarea id="rapport-{{ $intervention['id'] }}"
                                                  name="compte_rendu" required
                                                  maxlength="20000"></textarea>
                                    @endif

                                    <p>
                                        <button class="m-button" type="submit">
                                            {{ $suivant === 'en_cours' ? 'Commencer' : 'Terminer avec compte rendu' }}
                                        </button>
                                    </p>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">Aucune intervention dans cette sélection.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
