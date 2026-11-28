/*
 * Service worker de Mondialito Sports : affiche les notifications Web Push
 * et ouvre la bonne page quand on clique dessus. Aucune mise en cache des pages.
 */
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

self.addEventListener('push', (event) => {
    let d = {};
    try {
        d = event.data ? event.data.json() : {};
    } catch (e) {
        d = { corps: event.data ? event.data.text() : '' };
    }
    const titre = d.titre || 'Mondialito Sports';
    const options = {
        body: d.corps || '',
        icon: d.icone || '/images/icone-notification.png',
        badge: d.badge || '/images/badge-notification.png',
        image: d.image || undefined,
        tag: d.tag || undefined,
        lang: 'fr',
        data: { url: d.url || '/' },
    };
    event.waitUntil(self.registration.showNotification(titre, options));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const cible = new URL(event.notification.data?.url || '/', self.location.origin).href;
    event.waitUntil((async () => {
        const fenetres = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        for (const f of fenetres) {
            if (f.url === cible && 'focus' in f) return f.focus();
        }
        return self.clients.openWindow(cible);
    })());
});

// Le navigateur a renouvelé l'abonnement : on prévient le site pour garder les mêmes sujets.
self.addEventListener('pushsubscriptionchange', (event) => {
    event.waitUntil((async () => {
        const ancien = event.oldSubscription;
        const nouveau = event.newSubscription || (ancien ? await self.registration.pushManager.subscribe(ancien.options) : null);
        if (!nouveau) return;
        await fetch('/notifications/renouveler', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ancien: ancien ? ancien.endpoint : null, nouveau: nouveau.toJSON() }),
        });
    })());
});
