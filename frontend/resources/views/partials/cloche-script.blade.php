<script>
(() => {
    const bell = document.getElementById('notification-bell');
    const panel = document.getElementById('notification-panel');
    const counter = document.getElementById('notification-count');
    const state = document.getElementById('notification-state');
    const list = document.getElementById('notification-list');

    if (!bell || !panel) return;

    let busy = false;
    let timer;
    let controller;
    let failures = 0;

    const oldFooter = panel.querySelector('a');
    if (oldFooter) oldFooter.closest('p')?.remove();

    const footer = document.createElement('p');
    const more = document.createElement('a');
    more.href = @json(route('notifications.index'));
    more.textContent = 'Voir toutes les notifications →';
    footer.append(more);
    panel.append(footer);

    function schedule() {
        clearTimeout(timer);
        const normal = panel.hidden ? 30000 : 15000;
        const delay = failures ? Math.min(60000, normal * 2 ** failures) : normal;
        timer = setTimeout(refresh, delay);
    }

    async function markRead(id, button) {
        button.disabled = true;

        try {
            const response = await fetch(
                @json(url('/notifications')) + '/' + id + '/lire',
                {
                    method: 'PATCH',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': @json(csrf_token())
                    }
                }
            );

            if (response.status === 401) {
                window.location.assign(@json(route('connexion')));
                return;
            }

            if (!response.ok) throw new Error();
            await refresh();
        } catch {
            state.textContent = 'Lecture non enregistrée. Réessayez dans un instant.';
        } finally {
            button.disabled = false;
        }
    }

    async function refresh() {
        clearTimeout(timer);

        if (busy || document.hidden || window.appNavigating) {
            schedule();
            return;
        }

        busy = true;
        controller = new AbortController();

        try {
            const response = await fetch(@json(route('notifications.flux')), {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' },
                signal: controller.signal
            });

            if (response.status === 401) {
                window.location.assign(@json(route('connexion')));
                return;
            }

            if (!response.ok) throw new Error();

            const data = await response.json();
            const events = data.pagination?.data;
            const count = Number(data.non_lues);

            if (!Array.isArray(events) || !Number.isFinite(count)) throw new Error();

            failures = 0;
            counter.hidden = count === 0;
            counter.textContent = count > 99 ? '99+' : String(count);
            bell.setAttribute('aria-label', count + ' notification(s) non lue(s)');

            state.textContent = events.length
                ? 'Vos dernières notifications.'
                : 'Aucune notification.';

            list.replaceChildren();

            for (const event of events.slice(0, 10)) {
                const row = document.createElement('div');
                row.className = 'notification-row';

                const title = document.createElement('p');
                title.textContent = event.action + ' — ' + event.ressource
                    + (event.objet_id ? ' #' + event.objet_id : '');

                const author = document.createElement('p');
                author.textContent = event.acteur_nom || 'Compte #' + event.acteur_id;

                const date = document.createElement('small');
                const parsed = new Date(event.survenu_at.replace(' ', 'T') + 'Z');
                date.textContent = Number.isNaN(parsed.getTime())
                    ? event.survenu_at
                    : parsed.toLocaleString('fr-FR', { timeZone: 'Africa/Lome' });

                row.append(title, author, date);

                if (!event.lue) {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.textContent = 'Marquer comme lue';
                    button.style.marginTop = '10px';
                    button.addEventListener('click', () => markRead(event.id, button));
                    row.append(document.createElement('br'), button);
                }

                list.append(row);
            }
        } catch (error) {
            if (error.name !== 'AbortError') {
                failures++;
                state.textContent = 'Notifications temporairement indisponibles. Nouvelle tentative automatique.';
            }
        } finally {
            busy = false;
            schedule();
        }
    }

    bell.addEventListener('click', () => {
        panel.hidden = !panel.hidden;
        bell.setAttribute('aria-expanded', String(!panel.hidden));
        if (!panel.hidden) refresh();
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            panel.hidden = true;
            bell.setAttribute('aria-expanded', 'false');
        }
    });

    document.addEventListener('app:navigation-start', () => controller?.abort());

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) controller?.abort();
        else refresh();
    });

    timer = setTimeout(refresh, 1500);
})();
</script>
