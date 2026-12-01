@extends('layouts.application')
@section('titre', 'Journal des actions — Patrimoine Togo')
@section('section-active', 'audit')

@section('styles')
<style data-workspace-style>
    .j-card { background:white;padding:22px;border:1px solid #dfe7e1;border-radius:12px;margin-bottom:20px; }
    .j-filters { display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px; }
    .j-filters label { display:block;margin-bottom:6px;font-size:14px; }
    .j-filters input,.j-filters select { width:100%;padding:10px;border:1px solid #bdcdc2;border-radius:6px;font:inherit; }
    .j-button { display:inline-block;padding:10px 15px;border:0;border-radius:6px;background:#216a49;color:white;text-decoration:none;cursor:pointer;font:inherit; }
    .j-table { overflow-x:auto; }
    .j-table table { width:100%;border-collapse:collapse;font-size:14px; }
    .j-table th,.j-table td { padding:12px 10px;text-align:left;border-bottom:1px solid #e3eae5;vertical-align:top; }
    .j-pages { display:flex;gap:18px;align-items:center;flex-wrap:wrap;margin-top:22px; }
    @media(max-width:850px) { .j-filters { grid-template-columns:1fr; } }
</style>
@endsection

@section('contenu')
@php
    $nomsRegions = collect($regions)->pluck('nom','id');
    $tris = [
        'recent'=>'Plus récents d’abord',
        'ancien'=>'Plus anciens d’abord',
        'auteur_asc'=>'Auteur : A à Z',
        'auteur_desc'=>'Auteur : Z à A',
    ];
@endphp

<h1>Journal des actions</h1>
<p>Rechercher les opérations réussies dans votre périmètre autorisé.</p>

@if($errors->any())
    <div class="j-card" role="alert">
        @foreach($errors->all() as $erreur)
            <p>{{ $erreur }}</p>
        @endforeach
    </div>
@endif

<form class="j-card" method="GET" action="{{ route('journal.index') }}">
    <div class="j-filters">
        <div>
            <label for="recherche">Recherche</label>
            <input id="recherche" name="q" maxlength="150"
                   value="{{ request('q') }}"
                   placeholder="Auteur, action, ressource ou numéro">
        </div>

        <div>
            <label for="region">Région</label>
            @if(count($regions))
                <select id="region" name="region_id">
                    <option value="">Toutes les régions autorisées</option>
                    @foreach($regions as $region)
                        <option value="{{ $region['id'] }}"
                            @selected((string)request('region_id') === (string)$region['id'])>
                            {{ $region['nom'] }}
                        </option>
                    @endforeach
                </select>
            @else
                <input id="region" name="region_id" type="number" min="1"
                       value="{{ request('region_id') }}" placeholder="ID facultatif">
            @endif
        </div>

        <div>
            <label for="source">Service</label>
            <select id="source" name="source">
                <option value="">Tous</option>
                @foreach(['auth'=>'Comptes','patrimoine'=>'Patrimoine','maintenance'=>'Maintenance'] as $cle=>$libelle)
                    <option value="{{ $cle }}" @selected(request('source') === $cle)>
                        {{ $libelle }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="du">Du — heure du Togo</label>
            <input id="du" name="du" type="date" value="{{ request('du') }}">
        </div>

        <div>
            <label for="au">Au — journée incluse</label>
            <input id="au" name="au" type="date" value="{{ request('au') }}">
        </div>

        <div>
            <label for="periode">Période rapide</label>
            <select id="periode" name="periode">
                <option value="">Sans restriction supplémentaire</option>
                @foreach(['24h'=>'Dernières 24 heures','7j'=>'7 derniers jours','30j'=>'30 derniers jours'] as $cle=>$libelle)
                    <option value="{{ $cle }}" @selected(request('periode') === $cle)>
                        {{ $libelle }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="tri">Trier</label>
            <select id="tri" name="tri">
                @foreach($tris as $cle=>$libelle)
                    <option value="{{ $cle }}" @selected(request('tri','recent') === $cle)>
                        {{ $libelle }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="par_page">Lignes par page</label>
            <select id="par_page" name="par_page">
                @foreach([20,50,100] as $nombre)
                    <option value="{{ $nombre }}"
                        @selected((int)request('par_page',20) === $nombre)>
                        {{ $nombre }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <p>
        <button class="j-button" type="submit">Rechercher</button>
        <a href="{{ route('journal.index') }}" style="margin-left:15px">Réinitialiser</a>
    </p>
</form>

<section class="j-card">
    <h2 style="font-size:19px">{{ $pagination['total'] }} résultat(s)</h2>

    <div class="j-table">
        <table>
            <thead>
                <tr>
                    <th>Date</th><th>Auteur</th><th>Région</th>
                    <th>Service</th><th>Action</th><th>Élément</th>
                </tr>
            </thead>
            <tbody>
            @forelse($pagination['data'] as $evenement)
                <tr>
                    <td>{{ \Carbon\CarbonImmutable::parse($evenement['survenu_at'],'UTC')
                        ->setTimezone('Africa/Lome')->format('d/m/Y H:i:s') }}</td>
                    <td>{{ $evenement['acteur_nom'] ?: 'Compte #'.$evenement['acteur_id'] }}</td>
                    <td>{{ $evenement['region_id']
                        ? $nomsRegions->get($evenement['region_id'],'Région #'.$evenement['region_id'])
                        : 'National / sans région' }}</td>
                    <td>{{ $evenement['source'] }}</td>
                    <td>{{ $evenement['action'] }}</td>
                    <td>{{ $evenement['ressource'] }} {{ $evenement['objet_id'] ? '#'.$evenement['objet_id'] : '' }}</td>
                </tr>
            @empty
                <tr><td colspan="6">Aucun résultat pour ces filtres.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <nav class="j-pages" aria-label="Pagination du journal">
        @if($pagination['current_page'] > 1)
            <a class="j-button" href="{{ route('journal.index', array_merge(
                request()->except('page'), ['page'=>$pagination['current_page']-1]
            )) }}">Précédent</a>
        @endif

        <span>Page {{ $pagination['current_page'] }} / {{ $pagination['last_page'] }}</span>

        @if($pagination['current_page'] < $pagination['last_page'])
            <a class="j-button" href="{{ route('journal.index', array_merge(
                request()->except('page'), ['page'=>$pagination['current_page']+1]
            )) }}">Suivant</a>
        @endif
    </nav>
</section>
@endsection
