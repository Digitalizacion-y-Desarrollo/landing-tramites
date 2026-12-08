(() => {
    'use strict';

    if (!crypto.randomUUID) return;

    const endpoint = document.querySelector('meta[name="analytics-endpoint"]')?.content;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
    if (!endpoint || !csrf) return;

    const storageKey = 'connacionales.analytics.session';
    const now = Date.now();
    let state;
    try {
        state = JSON.parse(sessionStorage.getItem(storageKey) || 'null');
    } catch {
        state = null;
    }
    if (!state?.token || now - state.activity > 30 * 60 * 1000) {
        state = { token: crypto.randomUUID(), activity: now };
    }
    const save = () => {
        state.activity = Date.now();
        try {
            sessionStorage.setItem(storageKey, JSON.stringify(state));
        } catch {
            // Private browsing may disable session storage.
        }
    };
    save();

    let queue = Promise.resolve();
    const post = (eventType, tramiteId, seconds, beacon = false) => {
        if (Date.now() - state.activity > 30 * 60 * 1000) state.token = crypto.randomUUID();
        save();
        const payload = {
            _token: csrf,
            event_uuid: crypto.randomUUID(),
            session_token: state.token,
            event_type: eventType,
            ...(tramiteId ? { tramite_id: tramiteId } : {}),
            ...(seconds ? { seconds } : {}),
        };
        const body = JSON.stringify(payload);
        if (beacon && navigator.sendBeacon) {
            navigator.sendBeacon(endpoint, new Blob([body], { type: 'application/json' }));
            return;
        }
        queue = queue.then(() => fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            credentials: 'same-origin',
            keepalive: true,
            body,
        })).catch(() => {});
        return queue;
    };

    let catalogTracked = false;
    const trackCatalog = () => {
        if (catalogTracked) return;
        catalogTracked = true;
        post('catalog_view');
    };
    window.connacionalesAnalytics = { track: (type, id) => {
        if (type === 'tramite_view') trackCatalog();
        post(type, id);
    } };
    post('page_view');

    const catalog = document.querySelector('#tramites');
    if (catalog && 'IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            if (entries.some((entry) => entry.isIntersecting)) {
                trackCatalog();
                observer.disconnect();
            }
        }, { threshold: 0.25 });
        observer.observe(catalog);
    }

    let lastInteraction = Date.now();
    let lastTick = Date.now();
    let pendingSeconds = 0;
    ['pointerdown', 'keydown', 'scroll', 'touchstart'].forEach((type) => {
        window.addEventListener(type, () => { lastInteraction = Date.now(); }, { passive: true });
    });
    const flush = (beacon = false) => {
        if (!pendingSeconds) return;
        post('engagement_time', null, pendingSeconds, beacon);
        pendingSeconds = 0;
    };
    setInterval(() => {
        const current = Date.now();
        const elapsed = Math.min(15, Math.max(0, Math.round((current - lastTick) / 1000)));
        if (!document.hidden && current - lastInteraction <= 60_000) pendingSeconds += elapsed;
        lastTick = current;
        if (pendingSeconds >= 30) flush();
    }, 15_000);
    document.addEventListener('visibilitychange', () => {
        lastTick = Date.now();
        if (document.hidden) flush(true);
        else lastInteraction = Date.now();
    });
    window.addEventListener('pagehide', () => flush(true));
})();
