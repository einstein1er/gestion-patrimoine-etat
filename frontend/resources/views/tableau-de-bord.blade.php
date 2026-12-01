@extends('layouts.application')

@section('titre', 'Tableau de bord — Patrimoine Togo')
@section('section-active', 'dashboard')

@section('styles')
<style data-workspace-style>

        * { box-sizing: border-box; }
        :root {
            --green: #216a49;
            --navy: #173d2f;
            --border: #e0e7e2;
            --muted: #687c70;
        }
        body {
            margin: 0; background: #f3f6f4; color: #20372c;
            font-family: Arial, sans-serif;
        }
        .layout { display: flex; min-height: 100vh; }
        .sidebar {
            width: 250px; flex-shrink: 0; background: var(--navy);
            color: white; padding: 30px 18px;
            display: flex; flex-direction: column;
        }
        .brand { font-size: 23px; font-weight: bold; padding: 0 12px; }
        .brand-sub { font-size: 12px; color: #bed0c4; padding: 10px 12px 28px; }
        .nav-title {
            font-size: 11px; text-transform: uppercase;
            letter-spacing: 1px; color: #b0c8b9; margin: 16px 12px;
        }
        .nav-item {
            display: flex; justify-content: space-between;
            align-items: center; gap: 10px;
            padding: 13px 12px; margin: 5px 0;
            border-radius: 8px; font-size: 14px;
        }
        a.nav-item { color: white; text-decoration: none; }
        a.nav-item:hover { background: #295c44; }
        .active { background: var(--green); }
        .pending { color: #b5c6bc; }
        .pending small { font-size: 10px; }
        .sidebar-note {
            margin-top: auto; padding: 28px 12px 0;
            font-size: 12px; color: #b0c8b9; line-height: 1.7;
        }
        .main { flex: 1; min-width: 0; }
        .topbar {
            background: white; border-bottom: 1px solid var(--border);
            padding: 20px 30px; display: flex;
            align-items: center; justify-content: space-between;
            flex-wrap: wrap; gap: 16px;
        }
        .account { display: flex; align-items: center; gap: 18px; flex-wrap: wrap; }
        .account small { display: block; color: var(--muted); margin-top: 5px; }
        .content { max-width: 1450px; margin: auto; padding: 30px; }
        h1 { font-size: 28px; margin: 0 0 10px; }
        h2 { font-size: 20px; margin: 0 0 12px; }
        .muted { color: var(--muted); line-height: 1.7; }
        .welcome {
            margin: 25px 0; padding: 28px; border-radius: 14px;
            background: linear-gradient(110deg, #174733, #287453);
            color: white;
        }
        .welcome p { line-height: 1.7; margin-bottom: 0; color: #e1eee5; }
        .stats, .modules {
            display: grid; grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px; margin: 22px 0;
        }
        .stat, .module, .panel {
            background: white; border: 1px solid var(--border);
            border-radius: 12px; padding: 23px;
        }
        .stat-value { display: block; font-size: 32px; margin: 15px 0 10px; }
        .stat small { color: var(--muted); line-height: 1.6; display: block; }
        .module {
            display: flex; flex-direction: column;
            color: inherit; text-decoration: none;
        }
        a.module:hover {
            border-color: var(--green);
            box-shadow: 0 5px 16px #173d2f12;
        }
        .module h3 { margin: 0 0 10px; font-size: 17px; }
        .module p { color: var(--muted); line-height: 1.7; margin: 0 0 20px; }
        .module-action { margin-top: auto; color: var(--green); font-size: 14px; }
        .pending-label { margin-top: auto; color: #896622; font-size: 12px; }
        .regions { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 20px; }
        .region {
            background: #e8f3eb; color: #216a49;
            padding: 10px 15px; border-radius: 7px; text-decoration: none;
        }
        .region:hover { background: #d6e9dc; }
        button {
            background: white; border: 1px solid var(--border);
            padding: 10px 14px; border-radius: 7px;
            cursor: pointer; color: #20372c; font: inherit;
        }
        a:focus-visible, button:focus-visible {
            outline: 3px solid #d6a548; outline-offset: 3px;
        }
        .notice {
            background: #fff5df; color: #765a22; padding: 16px 20px;
            border-radius: 9px; line-height: 1.7; margin-bottom: 22px;
        }
        .details { display: flex; gap: 35px; flex-wrap: wrap; }
        .details div { overflow-wrap: anywhere; }
        .details dt { color: var(--muted); font-size: 13px; margin-bottom: 7px; }
        .details dd { margin: 0; }
        @media (max-width: 1100px) {
            .stats, .modules { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 760px) {
            .layout { flex-direction: column; }
            .sidebar { width: 100%; padding: 18px; }
            .brand-sub { padding-bottom: 10px; }
            .sidebar-note, .nav-title { display: none; }
            nav { display: flex; gap: 6px; flex-wrap: wrap; }
            .topbar, .content { padding: 20px 16px; }
        }
        @media (max-width: 480px) {
            .stats, .modules { grid-template-columns: 1fr; }
        }
    
</style>
@endsection

@section('contenu')
@php
    $libellesRoles = [
        'admin' => 'Administrateur',
        'responsable_regional' => 'Responsable régional',
        'gestionnaire' => 'Gestionnaire',
        'technicien' => 'Technicien',
        'utilisateur' => 'Utilisateur',
    ];

    $libelleRole = $national
        ? 'Super administrateur'
        : ($libellesRoles[$role] ?? $role);

    $nomComplet = trim(
        ($utilisateur['prenom'] ?? '').' '.($utilisateur['nom'] ?? '')
    );

    $perimetre = $national
        ? 'National — Togo'
        : ($nomRegion ?? (
            ! empty($utilisateur['region_id'])
                ? 'Votre région'
                : 'Région non affectée'
        ));

    $catalogue = [
        'biens' => [
            'titre' => 'Biens',
            'description' => 'Inventaire et suivi du patrimoine.',
        ],
        'categories' => [
            'titre' => 'Catégories',
            'description' => 'Classification des biens du patrimoine.',
        ],
        'localisations' => [
            'titre' => 'Localisations',
            'description' => 'Implantations et emplacements des biens.',
        ],
        'affectations' => [
            'titre' => 'Affectations',
            'description' => 'Attribution et suivi des biens confiés au personnel.',
        ],
        'maintenances' => [
            'titre' => 'Maintenances',
            'description' => 'Planification et suivi des opérations de maintenance.',
        ],
        'interventions' => [
            'titre' => 'Mes interventions',
            'description' => 'Interventions et travaux qui vous sont attribués.',
        ],
        'notifications' => [
            'titre' => 'Notifications',
            'description' => 'Messages et alertes liés à votre activité.',
        ],
        'audit' => [
            'titre' => 'Journal des actions',
            'description' => 'Traçabilité des opérations réalisées dans les régions.',
        ],
        'profil' => [
            'titre' => 'Mon profil',
            'description' => 'Consultation de vos informations personnelles.',
        ],
    ];

    if ($national) {
        $modules = [
            'biens', 'categories', 'localisations', 'affectations',
            'maintenances', 'notifications', 'audit',
        ];
    } elseif ($responsable) {
        $modules = [
            'biens', 'categories', 'localisations',
            'affectations', 'maintenances', 'notifications',
        ];
    } elseif ($role === 'gestionnaire') {
        $modules = [
            'biens', 'categories', 'localisations',
            'affectations', 'maintenances',
        ];
    } elseif ($role === 'technicien') {
        $modules = ['interventions', 'notifications'];
    } else {
        $modules = ['profil', 'notifications'];
    }
@endphp
<div class="content">
            <h1>Tableau de bord</h1>
            <div class="muted">{{ $perimetre }}</div>

            <section class="welcome">
                <h2>Bienvenue, {{ $utilisateur['prenom'] ?? 'cher utilisateur' }}</h2>

                @if ($national)
                    <p>
                        Administrez les équipes des cinq régions depuis votre espace
                        national. La rubrique Équipes régionales est maintenant accessible
                        dans le menu et dans les raccourcis ci-dessous.
                    </p>
                @elseif ($responsable)
                    <p>
                        Gérez les comptes de votre région et consultez votre équipe.
                        Vos droits d’administration ne s’étendent pas aux autres régions.
                    </p>
                @else
                    <p>
                        Retrouvez les rubriques prévues pour votre rôle
                        et votre périmètre d’accès.
                    </p>
                @endif
            </section>

            @if ($peutGererEquipes)
                @if (! $donneesEquipesDisponibles)
                    <div class="notice" role="status">
                        Les indicateurs des équipes sont momentanément indisponibles.
                        Aucun chiffre estimé n’est affiché. Vous pouvez réessayer
                        en actualisant cette page.
                    </div>
                @endif

                <section class="stats" aria-label="Indicateurs des équipes">
                    <article class="stat">
                        <div>{{ $national ? 'Comptes nationaux et régionaux' : 'Comptes de votre région' }}</div>
                        <span class="stat-value">
                            {{ $nombreComptes === null ? '—' : $nombreComptes }}
                        </span>
                        <small>
                            Comptes actifs et désactivés compris.
                            {{ $national ? 'Inclut les anciens comptes sans région.' : '' }}
                        </small>
                    </article>

                    <article class="stat">
                        <div>Régions accessibles</div>
                        <span class="stat-value">
                            {{ $donneesEquipesDisponibles ? count($regions) : '—' }}
                        </span>
                        <small>Données chargées depuis le service d’authentification.</small>
                    </article>

                    <article class="stat">
                        <div>Votre rôle</div>
                        <span class="stat-value" style="font-size: 22px">
                            {{ $libelleRole }}
                        </span>
                        <small>{{ $perimetre }}</small>
                    </article>
                </section>
            @endif

            <h2>Accès aux modules</h2>

            <section class="modules" aria-label="Modules">
                @if ($peutGererEquipes)
                    <a class="module" href="{{ route('equipes.index') }}">
                        <h3>Équipes régionales</h3>
                        <p>
                            @if ($national)
                                Créer les responsables et les membres, filtrer les comptes
                                par région, activer ou désactiver les accès.
                            @else
                                Créer les membres de votre région et gérer
                                leur activation ou leur désactivation.
                            @endif
                        </p>
                        <span class="module-action">Ouvrir la gestion des équipes →</span>
                    </a>
                @endif

                @foreach ($modules as $cle)
                    @if(in_array($cle, ['biens','categories','localisations','affectations','maintenances','interventions'], true))
                        <a class="module"
                           href="{{ $cle === 'affectations'
                               ? route('affectations.index')
                               : (in_array($cle, ['maintenances','interventions'], true)
                                   ? route('maintenances.index')
                                   : route('patrimoine.index', ['ressource'=>$cle])) }}">
                            <h3>{{ $catalogue[$cle]['titre'] }}</h3>
                            <p>{{ $catalogue[$cle]['description'] }}</p>
                            <span class="module-action">Ouvrir le module →</span>
                        </a>
                    @else
                        <article class="module">
                            <h3>{{ $catalogue[$cle]['titre'] }}</h3>
                            <p>{{ $catalogue[$cle]['description'] }}</p>
                            <span class="pending-label">Connexion du module en cours de réalisation</span>
                        </article>
                    @endif
                @endforeach
            </section>

            @if ($peutGererEquipes && count($regions))
                <section class="panel" style="margin-bottom: 22px">
                    <h2>{{ $national ? 'Accès direct aux équipes par région' : 'Votre équipe régionale' }}</h2>

                    <div class="regions">
                        @foreach ($regions as $region)
                            <a class="region"
                               href="{{ route('equipes.index', ['region_id' => $region['id']]) }}">
                                {{ $region['nom'] }} →
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="panel">
                <h2>Mon compte</h2>

                <dl class="details">
                    <div>
                        <dt>Nom</dt>
                        <dd>{{ $nomComplet }}</dd>
                    </div>
                    <div>
                        <dt>E-mail</dt>
                        <dd>{{ $utilisateur['email'] ?? '' }}</dd>
                    </div>
                    <div>
                        <dt>Rôle</dt>
                        <dd>{{ $libelleRole }}</dd>
                    </div>
                    <div>
                        <dt>Périmètre</dt>
                        <dd>{{ $perimetre }}</dd>
                    </div>
                </dl>
            </section>
        </div>
    
@endsection
