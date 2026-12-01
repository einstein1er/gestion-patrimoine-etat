<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titre', 'Patrimoine ')</title>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: #f3f6f4;
            color: #20372c;
            font-family: Arial, sans-serif;
        }

        .app-shell { display: flex; min-height: 100vh; }

        .app-sidebar {
            width: 250px;
            flex-shrink: 0;
            background: #173d2f;
            color: white;
            padding: 28px 18px;
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }

        .app-brand {
            padding: 0 12px;
            font-size: 23px;
            font-weight: bold;
        }

        .app-brand-sub {
            color: #bed0c4;
            font-size: 12px;
            padding: 10px 12px 25px;
        }

        .app-nav-title {
            color: #b0c8b9;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin: 15px 12px;
        }

        .app-nav-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            padding: 13px 12px;
            margin: 5px 0;
            border-radius: 8px;
            font-size: 14px;
        }

        a.app-nav-item { color: white; text-decoration: none; }
        a.app-nav-item:hover { background: #295c44; }
        .app-nav-item.is-active { background: #216a49; }
        .app-nav-item.is-pending { color: #b5c6bc; }
        .app-nav-item small { font-size: 10px; }

        .app-sidebar-footer {
            margin-top: auto;
            padding: 25px 12px 0;
            color: #b0c8b9;
            font-size: 12px;
            line-height: 1.7;
        }

        .app-main { flex: 1; min-width: 0; }

        .app-topbar {
            background: white;
            border-bottom: 1px solid #e0e7e2;
            padding: 18px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 15px;
        }

        .app-account small {
            display: block;
            margin-top: 5px;
            color: #687c70;
        }

        .app-logout {
            padding: 10px 14px;
            background: white;
            color: #20372c;
            border: 1px solid #dce5de;
            border-radius: 7px;
            cursor: pointer;
            font: inherit;
        }

        #app-workspace {
            max-width: 1500px;
            margin: auto;
            padding: 28px;
        }

        #app-workspace.is-loading { opacity: .55; }

        .app-status {
            min-height: 22px;
            padding: 5px 28px 0;
            color: #687c70;
            font-size: 12px;
        }

        #app-workspace .content { padding: 0; max-width: none; }

        a:focus-visible, button:focus-visible {
            outline: 3px solid #d6a548;
            outline-offset: 3px;
        }

        @media (max-width: 760px) {
            .app-shell { flex-direction: column; }
            .app-sidebar {
                width: 100%;
                height: auto;
                position: static;
                padding: 18px;
            }
            .app-sidebar nav { display: flex; flex-wrap: wrap; gap: 5px; }
            .app-sidebar-footer, .app-nav-title { display: none; }
            .app-brand-sub { padding-bottom: 10px; }
            #app-workspace { padding: 20px 16px; }
            .app-topbar { padding: 16px; }
        }
    </style>

    @yield('styles')
</head>
<body>
@php
    $compteNavigation = session('utilisateur', []);
    $roleNavigation = $compteNavigation['role'] ?? 'utilisateur';

    $nationalNavigation = (int) ($compteNavigation['id'] ?? 0) === 3
        && $roleNavigation === 'admin'
        && ($compteNavigation['region_id'] ?? null) === null;

    $responsableNavigation = $roleNavigation === 'responsable_regional'
        && ! empty($compteNavigation['region_id']);

    $equipesNavigation = $nationalNavigation || $responsableNavigation;

    $rolesNavigation = [
        'admin' => 'Administrateur',
        'responsable_regional' => 'Responsable régional',
        'gestionnaire' => 'Gestionnaire',
        'technicien' => 'Technicien',
        'utilisateur' => 'Utilisateur',
    ];

    $libelleNavigation = $nationalNavigation
        ? 'Super administrateur'
        : ($rolesNavigation[$roleNavigation] ?? $roleNavigation);

    if ($nationalNavigation || $responsableNavigation) {
        $rubriquesNavigation = [
            'Biens', 'Catégories', 'Localisations',
            'Affectations', 'Maintenances', 'Notifications',
        ];

        if ($nationalNavigation) {
            $rubriquesNavigation[] = 'Journal des actions';
        }
    } elseif ($roleNavigation === 'gestionnaire') {
        $rubriquesNavigation = [
            'Biens', 'Catégories', 'Localisations',
            'Affectations', 'Maintenances',
        ];
    } elseif ($roleNavigation === 'technicien') {
        $rubriquesNavigation = ['Mes interventions', 'Notifications'];
    } else {
        $rubriquesNavigation = ['Mon profil', 'Notifications'];
    }
@endphp

<div class="app-shell">
    <aside class="app-sidebar">
        <div class="app-brand">PATRIMOINE</div>
        <div class="app-brand-sub"> · Gestion nationale et régionale</div>
        <div class="app-nav-title">{{ $libelleNavigation }}</div>

        <nav aria-label="Navigation principale">
            <a href="{{ route('tableau-de-bord') }}"
               data-app-link
               data-nav="dashboard"
               class="app-nav-item {{ request()->routeIs('tableau-de-bord') ? 'is-active' : '' }}"
               @if(request()->routeIs('tableau-de-bord')) aria-current="page" @endif>
                Tableau de bord
            </a>

            @if ($equipesNavigation)
                <a href="{{ route('equipes.index') }}"
                   data-app-link
                   data-nav="equipes"
                   class="app-nav-item {{ request()->routeIs('equipes.*') ? 'is-active' : '' }}"
                   @if(request()->routeIs('equipes.*')) aria-current="page" @endif>
                    Équipes régionales
                    <span aria-hidden="true">→</span>
                </a>
            @endif

            {{-- data-patrimoine-navigation --}}
            @foreach ($rubriquesNavigation as $rubrique)
                @php
                    $clePatrimoine = [
                        'Affectations' => 'affectations',
                    'Maintenances' => 'maintenances',
                    'Mes interventions' => 'maintenances',
                    'Biens' => 'biens',
                        'Catégories' => 'categories',
                        'Localisations' => 'localisations',
                    ][$rubrique] ?? null;
                @endphp

                @if ($clePatrimoine)
                    <a href="{{ $clePatrimoine === 'affectations'
    ? route('affectations.index')
    : ($clePatrimoine === 'maintenances'
        ? route('maintenances.index')
        : route('patrimoine.index', ['ressource'=>$clePatrimoine])) }}"
                       data-app-link
                       data-nav="{{ $clePatrimoine }}"
                       class="app-nav-item {{ request()->route('ressource') === $clePatrimoine ? 'is-active' : '' }}">
                        {{ $rubrique }}
                    </a>
                @elseif ($rubrique === 'Notifications')
                    <a href="{{ route('notifications.index') }}"
                       data-app-link
                       data-nav="notifications"
                       class="app-nav-item {{ request()->routeIs('notifications.index') ? 'is-active' : '' }}">
                        Notifications
                        <span aria-hidden="true">→</span>
                    </a>
                @elseif ($rubrique === 'Journal des actions')
                    <a href="{{ route('journal.index') }}"
                       data-app-link
                       data-nav="audit"
                       class="app-nav-item {{ request()->routeIs('journal.index') ? 'is-active' : '' }}">
                        Journal des actions
                    </a>
                @else
                    <span class="app-nav-item is-pending" aria-disabled="true">
                        {{ $rubrique }}
                        <small>À connecter</small>
                    </span>
                @endif
            @endforeach
        </nav>

        <div class="app-sidebar-footer">
            <a href="{{ route('parametres') }}" style="display:block;color:#fff;text-decoration:none;font-size:13px;font-weight:500;padding:8px 0;">Paramètres et administration</a>
        </div>
    </aside>

    <div class="app-main">
        <header class="app-topbar">
            <div class="app-account">
                {{ $compteNavigation['prenom'] ?? '' }}
                {{ $compteNavigation['nom'] ?? '' }}
                <small>{{ $libelleNavigation }}</small>
            </div>


            <div class="app-topbar-actions"
     style="display:flex;align-items:center;justify-content:flex-end;gap:12px">
                @include('partials.cloche')

                <form method="POST" action="{{ route('deconnexion') }}">
                    @csrf
                    <button class="app-logout" type="submit">Déconnexion</button>
                </form>
            </div>
        </header>

        <div id="app-status" class="app-status" role="status" aria-live="polite"></div>

        <main id="app-workspace"
              data-section="@yield('section-active')"
              tabindex="-1">
            @yield('contenu')
        </main>
    </div>
</div>

<script>
(() => {
    const workspace = document.getElementById('app-workspace');
    const status = document.getElementById('app-status');
    let pending = null;

    function updateNavigation() {
        document.querySelectorAll('[data-nav]').forEach(link => {
            const active = link.dataset.nav === workspace.dataset.section;
            link.classList.toggle('is-active', active);

            if (active) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    }

    async function navigate(url, pushHistory = true) {
        if (pending) pending.abort();
        const controller = new AbortController();
        pending = controller;

        workspace.classList.add('is-loading');
        workspace.setAttribute('aria-busy', 'true');
        status.textContent = 'Chargement…';

        try {
            const response = await fetch(url, {
                credentials: 'same-origin',
                headers: { 'Accept': 'text/html' },
                signal: controller.signal
            });

            if (!response.ok) {
                window.location.assign(response.url || url);
                return;
            }

            const html = await response.text();
            const page = new DOMParser().parseFromString(html, 'text/html');
            const nextWorkspace = page.getElementById('app-workspace');

            if (!nextWorkspace) {
                window.location.assign(response.url || url);
                return;
            }

            if (controller.signal.aborted) return;

            document.querySelectorAll('style[data-workspace-style]')
                .forEach(style => style.remove());

            page.querySelectorAll('style[data-workspace-style]').forEach(style => {
                document.head.appendChild(style.cloneNode(true));
            });

            workspace.innerHTML = nextWorkspace.innerHTML;
            workspace.dataset.section = nextWorkspace.dataset.section || '';
            document.title = page.title;

            if (pushHistory) {
                history.pushState({}, '', response.url || url);
            }

            updateNavigation();
            workspace.focus({ preventScroll: true });
            window.scrollTo({ top: 0, behavior: 'auto' });
            status.textContent = '';
        } catch (error) {
            if (error.name !== 'AbortError') {
                window.location.assign(url);
            }
        } finally {
            if (pending === controller) {
                workspace.classList.remove('is-loading');
                workspace.removeAttribute('aria-busy');
                pending = null;
            }
        }
    }

    document.addEventListener('click', event => {
        const link = event.target.closest('a');
        if (!link || event.defaultPrevented || event.button !== 0
            || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey
            || link.hasAttribute('download')
            || (link.target && link.target !== '_self')) return;

        const url = new URL(link.href, window.location.href);

        if (url.origin !== window.location.origin || url.hash) return;

        const allowedPaths = [
            new URL(@json(route('tableau-de-bord'))).pathname,
            new URL(@json(route('equipes.index'))).pathname,
            new URL(@json(route('journal.index'))).pathname,

            new URL(@json(route('maintenances.index'))).pathname,

            new URL(@json(route('affectations.index'))).pathname,

            new URL(@json(route('patrimoine.index', ['ressource'=>'biens']))).pathname,
            new URL(@json(route('patrimoine.index', ['ressource'=>'categories']))).pathname,
            new URL(@json(route('patrimoine.index', ['ressource'=>'localisations']))).pathname
        ];

        if (!allowedPaths.includes(url.pathname)) return;

        event.preventDefault();
        navigate(url.href);
    });

    window.addEventListener('popstate', () => {
        navigate(window.location.href, false);
    });

    updateNavigation();
})();
</script>
    @include('partials.cloche-script')
</body>
</html>
