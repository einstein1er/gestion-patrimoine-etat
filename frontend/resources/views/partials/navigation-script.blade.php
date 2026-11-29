<script>
(() => {
    const workspace = document.getElementById('app-workspace');
    const status = document.getElementById('app-status');
    let pending = null;
    let currentUrl = window.location.href;

    const allowed = new Set([
        @json(route('tableau-de-bord')),
        @json(route('equipes.index')),
        @json(route('affectations.index')),
        @json(route('maintenances.index')),
        @json(route('journal.index')),
        @json(route('notifications.index')),
        @json(route('patrimoine.index',['ressource'=>'biens'])),
        @json(route('patrimoine.index',['ressource'=>'categories'])),
        @json(route('patrimoine.index',['ressource'=>'localisations']))
    ].map(url => new URL(url).pathname));

    function updateNavigation() {
        document.querySelectorAll('[data-nav]').forEach(link => {
            const active = link.dataset.nav === workspace.dataset.section;
            link.classList.toggle('is-active', active);
            if (active) link.setAttribute('aria-current', 'page');
            else link.removeAttribute('aria-current');
        });
    }

    async function navigate(url, push = true) {
        pending?.abort();
        const controller = new AbortController();
        pending = controller;

        window.appNavigating = true;
        document.dispatchEvent(new Event('app:navigation-start'));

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
                throw new Error(
                    response.status === 403
                        ? 'Accès refusé à cette rubrique.'
                        : 'La page n’a pas pu être chargée (' + response.status + '). Réessayez dans un instant.'
                );
            }

            const html = await response.text();
            const page = new DOMParser().parseFromString(html, 'text/html');
            const next = page.getElementById('app-workspace');

            if (!next && response.redirected) {
                window.location.assign(response.url);
                return;
            }

            if (!next) throw new Error('Réponse de page inattendue.');
            if (controller.signal.aborted) return;

            document.querySelectorAll('style[data-workspace-style]')
                .forEach(style => style.remove());

            page.querySelectorAll('style[data-workspace-style]')
                .forEach(style => document.head.append(style.cloneNode(true)));

            workspace.innerHTML = next.innerHTML;
            workspace.dataset.section = next.dataset.section || '';
            document.title = page.title;

            currentUrl = response.url || url;
            if (push) history.pushState({}, '', currentUrl);

            updateNavigation();
            workspace.focus({ preventScroll: true });
            window.scrollTo({ top: 0, behavior: 'auto' });
            status.textContent = '';
        } catch (error) {
            if (error.name !== 'AbortError') {
                status.textContent = error.message || 'Chargement impossible.';
                if (!push) history.replaceState({}, '', currentUrl);
            }
        } finally {
            if (pending === controller) {
                pending = null;
                window.appNavigating = false;
                workspace.classList.remove('is-loading');
                workspace.removeAttribute('aria-busy');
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

        if (url.origin !== location.origin || url.hash || !allowed.has(url.pathname)) return;

        event.preventDefault();
        navigate(url.href);
    });

    document.addEventListener('submit', event => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement)
            || form.method.toLowerCase() !== 'get') return;

        const url = new URL(form.action, location.href);
        if (url.origin !== location.origin || !allowed.has(url.pathname)) return;

        event.preventDefault();
        url.search = new URLSearchParams(new FormData(form)).toString();
        navigate(url.href);
    });

    window.addEventListener('popstate', () => navigate(location.href, false));
    updateNavigation();
})();
</script>
