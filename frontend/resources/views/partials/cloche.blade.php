<style>
    .notification-zone { position:relative; }
    .notification-bell {
        display:flex;align-items:center;gap:8px;padding:9px 12px;
        border:1px solid #dce5de;border-radius:8px;background:white;cursor:pointer;
    }
    .notification-count {
        background:#a83932;color:white;border-radius:12px;
        padding:3px 7px;font-size:12px;
    }
    .notification-panel {
        position:fixed;right:20px;top:85px;width:min(430px,calc(100vw - 40px));
        max-height:75vh;overflow-y:auto;background:white;border:1px solid #dce5de;
        border-radius:12px;box-shadow:0 10px 35px #0002;padding:18px;z-index:100;
    }
    .notification-row { border-bottom:1px solid #e3eae5;padding:13px 0; }
    .notification-row p { margin:5px 0;line-height:1.5; }
    .notification-row small { color:#687c70; }
</style>

<div class="notification-zone">
    <button id="notification-bell" class="notification-bell" type="button"
            aria-label="Ouvrir les notifications"
            aria-expanded="false" aria-controls="notification-panel">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none"
             stroke="currentColor" stroke-width="1.8" aria-hidden="true">
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
            <path d="M10 21h4"/>
        </svg>
        <span id="notification-count" class="notification-count" hidden>0</span>
    </button>

    <section id="notification-panel" class="notification-panel" hidden>
        <h2 style="font-size:18px;margin-top:0">Notifications</h2>
        <p id="notification-state" role="status">Chargement…</p>
        <div id="notification-list"></div>
        @if($nationalNavigation || $responsableNavigation)
            <p><a href="{{ route('journal.index') }}">Consulter le journal des actions</a></p>
        @endif
    </section>
</div>
