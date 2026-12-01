/*
 * Service worker de Mondialito Sports (application installable).
 *
 * Mise en cache PRUDENTE :
 *  - Jamais de page HTML en cache : scores, classements, billets, paiements et espace personnel sont toujours
 *    demandés au serveur. Sans réseau, une page « Pas de connexion » s'affiche à la place.
 *  - Jamais : administration, paiements, Livewire, notifications, contrôle des billets, fichiers envoyés, POST.
 *  - En cache : styles et scripts versionnés (/build/), images et polices du thème, page hors ligne.
 * Changer VERSION à chaque modification de ce fichier : les anciens caches sont effacés.
 *
 * Il affiche aussi les notifications Web Push et ouvre la bonne page au clic.
 */
const VERSION = 'ms-v2';
const STATIQUE = VERSION + '-statique';
const HORS_LIGNE = '/hors-ligne.html';
const PRECHARGE = [HORS_LIGNE, '/images/logo-blanc.png', '/favicon.svg?v=3', '/images/icone-app-192.png'];
const INTERDITS = ['/admin', '/livewire', '/paiement', '/webhooks', '/notifications', '/controle', '/mon-espace', '/gestion-matchs',
    '/justificatifs', '/admin-documents', '/storage', '/login', '/logout', '/register', '/confirmer-mon-adresse', '/mes-billets'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(STATIQUE).then((c) => c.addAll(PRECHARGE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        for (const nom of await caches.keys()) {
            if (!nom.startsWith(VERSION)) await caches.delete(nom);
        }
        await self.clients.claim();
    })());
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;
    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;
    if (INTERDITS.some((p) => url.pathname === p || url.pathname.startsWith(p + '/') || url.pathname.startsWith(p + '?'))) return;

    // Pages : toujours le réseau ; sans réseau, la page hors ligne (rien d'autre n'est servi depuis le cache)
    if (req.mode === 'navigate') {
        event.respondWith(fetch(req).catch(() => caches.match(HORS_LIGNE)));
        return;
    }

    // Styles et scripts versionnés : le nom change à chaque mise à jour, on peut les garder
    if (url.pathname.startsWith('/build/')) {
        event.respondWith(caches.match(req).then((r) => r || fetch(req).then((rep) => {
            if (rep.ok) { const copie = rep.clone(); caches.open(STATIQUE).then((c) => c.put(req, copie)); }
            return rep;
        })));
        return;
    }

    // Images et polices du thème : cache, puis mise à jour en arrière-plan
    if (url.pathname.startsWith('/images/') || url.pathname.startsWith('/fonts/') || /^\/favicon|^\/apple-touch-icon/.test(url.pathname)) {
        event.respondWith(caches.open(STATIQUE).then(async (c) => {
            const enCache = await c.match(req);
            const reseau = fetch(req).then((rep) => { if (rep.ok) c.put(req, rep.clone()); return rep; }).catch(() => enCache);
            return enCache || reseau;
        }));
    }
    // Tout le reste : comportement normal du navigateur (réseau)
});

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
