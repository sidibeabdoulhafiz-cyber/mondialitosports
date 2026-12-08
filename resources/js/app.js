/**
 * QR codes des billets et des licences.
 * Tout élément <div data-qr="texte"> reçoit son QR code (SVG), y compris après une navigation Livewire.
 * La bibliothèque n'est chargée que sur les pages qui en ont besoin.
 */
let qr = null;

async function dessinerQr() {
    const cibles = document.querySelectorAll('[data-qr]:not([data-qr-fait])');
    if (!cibles.length) return;
    qr ??= (await import('qrcode')).default;
    for (const el of cibles) {
        el.setAttribute('data-qr-fait', '');
        el.innerHTML = await qr.toString(el.dataset.qr, {
            type: 'svg',
            errorCorrectionLevel: 'M',
            margin: 1,
            color: { dark: '#000A67', light: '#FFFFFF' },
        });
        el.querySelector('svg')?.setAttribute('role', 'img');
        el.querySelector('svg')?.setAttribute('aria-label', el.dataset.qrLibelle || 'QR code');
    }
}

document.addEventListener('DOMContentLoaded', dessinerQr);
document.addEventListener('livewire:navigated', dessinerQr);
new MutationObserver(() => dessinerQr()).observe(document.documentElement, { childList: true, subtree: true });

/**
 * Alertes (notifications Web Push) : abonnement, choix des sujets, désabonnement.
 * Utilisé par le composant <x-ms.alertes> (pied de page, accueil).
 */
const urlEnOctets = (base64) => {
    const remplissage = '='.repeat((4 - (base64.length % 4)) % 4);
    const brut = atob((base64 + remplissage).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from([...brut].map((c) => c.charCodeAt(0)));
};

const appeler = (methode, url, corps) => fetch(url, {
    method: methode,
    headers: {
        'Content-Type': 'application/json',
        Accept: 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
    },
    body: JSON.stringify(corps),
});

function alertesPush(themesParDefaut = []) {
    return {
        etat: 'chargement', // indisponible | ios | bloque | inactif | actif
        panneau: false,
        themes: [...themesParDefaut],
        occupe: false,
        message: '',
        abonnement: null,

        // Plusieurs boutons sur la même page (accueil, pied de page) : ils restent d'accord entre eux.
        prevenir() {
            window.dispatchEvent(new CustomEvent('ms-alertes', { detail: { source: this, etat: this.etat, themes: [...this.themes], abonnement: this.abonnement } }));
        },

        async init() {
            window.addEventListener('ms-alertes', (e) => {
                if (e.detail.source === this) return;
                this.etat = e.detail.etat;
                this.themes = [...e.detail.themes];
                this.abonnement = e.detail.abonnement;
                this.panneau = false;
                this.message = '';
            });
            const cle = document.querySelector('meta[name="ms-push-cle"]')?.content;
            const pris = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
            const ios = /iPhone|iPad|iPod/.test(navigator.userAgent);
            const installe = window.matchMedia?.('(display-mode: standalone)').matches || navigator.standalone;
            if (!cle) { this.etat = 'indisponible'; return; }
            if (!pris) { this.etat = ios && !installe ? 'ios' : 'indisponible'; return; }
            if (Notification.permission === 'denied') { this.etat = 'bloque'; return; }
            try {
                const reg = await navigator.serviceWorker.register('/sw.js');
                this.abonnement = await reg.pushManager.getSubscription();
                if (this.abonnement) {
                    const r = await appeler('POST', '/notifications/abonnement/etat', { endpoint: this.abonnement.endpoint });
                    const d = await r.json();
                    if (d.abonne) { this.etat = 'actif'; this.themes = d.themes; return; }
                }
                this.etat = 'inactif';
            } catch (e) {
                this.etat = 'indisponible';
            }
        },

        async activer() {
            if (!this.themes.length) { this.message = 'Choisissez au moins un sujet.'; return; }
            this.occupe = true; this.message = '';
            try {
                const permission = await Notification.requestPermission();
                if (permission !== 'granted') {
                    this.etat = permission === 'denied' ? 'bloque' : 'inactif';
                    this.message = permission === 'denied' ? '' : 'Autorisation non accordée.';
                    return;
                }
                const reg = await navigator.serviceWorker.ready;
                this.abonnement ??= await reg.pushManager.getSubscription();
                this.abonnement ??= await reg.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlEnOctets(document.querySelector('meta[name="ms-push-cle"]').content),
                });
                await this.envoyerThemes();
            } catch (e) {
                this.message = 'L’activation n’a pas abouti. Réessayez dans un instant.';
            } finally {
                this.occupe = false;
            }
        },

        async envoyerThemes() {
            const j = this.abonnement.toJSON();
            const encodages = window.PushManager?.supportedContentEncodings ?? ['aesgcm'];
            const r = await appeler('POST', '/notifications/abonnement', {
                endpoint: j.endpoint,
                keys: j.keys,
                encodage: encodages.includes('aes128gcm') ? 'aes128gcm' : 'aesgcm',
                themes: this.themes,
            });
            if (!r.ok) {
                const d = await r.json().catch(() => ({}));
                this.message = Object.values(d.errors ?? {})[0]?.[0] ?? 'Enregistrement impossible.';
                return;
            }
            this.etat = 'actif';
            this.panneau = false;
            this.message = 'C’est noté : vous serez alerté.';
            this.prevenir();
        },

        async enregistrer() {
            if (!this.themes.length) { this.message = 'Choisissez au moins un sujet, ou désactivez les alertes.'; return; }
            this.occupe = true;
            try { await this.envoyerThemes(); } finally { this.occupe = false; }
        },

        async desactiver() {
            this.occupe = true; this.message = '';
            try {
                if (this.abonnement) {
                    const r = await appeler('DELETE', '/notifications/abonnement', { endpoint: this.abonnement.endpoint });
                    const d = await r.json().catch(() => ({}));
                    if (!d.garde) await this.abonnement.unsubscribe();   // gardé s'il suit encore un tournoi
                }
                this.abonnement = null;
                this.etat = 'inactif';
                this.panneau = false;
                this.message = 'Alertes désactivées.';
                this.prevenir();
            } finally {
                this.occupe = false;
            }
        },
    };
}

window.alertesPush = alertesPush;
const enregistrerAlpine = () => window.Alpine.data('alertesPush', alertesPush);
if (window.Alpine) enregistrerAlpine(); else document.addEventListener('alpine:init', enregistrerAlpine);

/**
 * Bouton « Retour » (<x-ms.retour>) : on garde l'adresse de la page précédente du site pendant la visite
 * (y compris avec la navigation Livewire, où document.referrer ne change pas).
 */
// Pages jamais proposées comme « précédente » : back-office, connexion, inscription, vérification.
const horsRetour = /^\/(admin|login|register|logout|forgot-password|reset-password|email|verify-email|two-factor|confirm-password|livewire)(\/|$)/;

const memoriserPage = () => {
    try {
        if (horsRetour.test(location.pathname)) return;
        const actuelle = location.href;
        const derniere = sessionStorage.getItem('ms-actuelle');
        if (derniere && derniere !== actuelle) sessionStorage.setItem('ms-precedente', derniere);
        sessionStorage.setItem('ms-actuelle', actuelle);
    } catch (e) { /* stockage indisponible : on utilisera la page de secours */ }
};
document.addEventListener('DOMContentLoaded', memoriserPage);
document.addEventListener('livewire:navigated', memoriserPage);

window.msRetour = (secours) => {
    let precedente = null;
    try { precedente = sessionStorage.getItem('ms-precedente'); } catch (e) { /* rien */ }
    const valide = precedente && precedente.startsWith(location.origin) && precedente !== location.href
        && !horsRetour.test(new URL(precedente).pathname);
    const cible = valide ? precedente : secours;
    if (window.Livewire?.navigate) window.Livewire.navigate(cible); else location.href = cible;
};

/**
 * « Retour » des pages de connexion et de sécurité (mot de passe oublié, confirmation…) : revient à la page d'où l'on
 * vient (espace président, administration, tournoi), jamais à une autre page de connexion ; sinon à la page de secours.
 */
const pageDeConnexion = /^\/(login|register|logout|forgot-password|reset-password|email|verify-email|two-factor|confirm-password|user\/confirm-password|livewire)(\/|$)/;
window.msRetourAuth = (secours) => {
    try {
        const r = document.referrer ? new URL(document.referrer) : null;
        if (r && r.origin === location.origin && r.href !== location.href && !pageDeConnexion.test(r.pathname) && history.length > 1) {
            history.back();
            return;
        }
    } catch (e) { /* adresse illisible : page de secours */ }
    window.msRetour(secours);
};

/**
 * Lecture de la capture du reçu Wave sur la page de paiement : dès que l'image est choisie, son texte est lu
 * dans le navigateur, puis le serveur remplit et grise les champs trouvés.
 */
const lectureRecu = (montantAttendu) => ({
    etat: 'vide',      // vide | lecture | lu | partiel | echec
    progres: 0,
    apercu: null,

    async choisir(evenement) {
        const fichier = evenement.target.files?.[0];
        if (!fichier) return;
        if (this.apercu) URL.revokeObjectURL(this.apercu);
        this.apercu = URL.createObjectURL(fichier);
        this.etat = 'lecture';
        this.progres = 0;
        await this.$wire.debutLecture();
        try {
            const { lireImage, analyserTexte } = await import('./recu-wave.js');
            const texte = await lireImage(fichier, (p) => { this.progres = p; });
            const r = analyserTexte(texte, montantAttendu);
            await this.$wire.appliquerLecture({ ...r, texte });
            const trouves = ['transaction_id', 'paye_at', 'telephone', 'montant'].filter((c) => r[c]).length;
            this.etat = trouves === 4 ? 'lu' : (trouves ? 'partiel' : 'echec');
        } catch (e) {
            this.etat = 'echec';
        }
    },
});
const enregistrerLecture = () => window.Alpine.data('lectureRecu', lectureRecu);
if (window.Alpine) enregistrerLecture(); else document.addEventListener('alpine:init', enregistrerLecture);

/**
 * Scanner de QR codes (page Contrôle) : caméra arrière, lecture par BarcodeDetector quand le navigateur l'a
 * (Chrome Android), sinon par jsQR (Safari iPhone, Firefox). Le texte lu est envoyé au composant Livewire.
 */
const scanneurQr = () => ({
    actif: false,
    erreur: '',
    flux: null,
    detecteur: null,
    lireJsQr: null,
    canvas: null,
    dernier: '',
    tempo: 0,

    async demarrer() {
        this.erreur = '';
        if (!navigator.mediaDevices?.getUserMedia) {
            this.erreur = window.isSecureContext
                ? 'Ce navigateur ne donne pas accès à la caméra. Essayez Safari (iPhone) ou Chrome (Android).'
                : 'La caméra ne fonctionne que sur une adresse sécurisée (https).';
            return;
        }
        try {
            this.flux = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' }, width: { ideal: 1280 }, height: { ideal: 1280 } }, audio: false });
        } catch (e) {
            this.erreur = e?.name === 'NotAllowedError'
                ? 'Accès à la caméra refusé. Autorisez la caméra pour ce site (réglages du navigateur), puis réessayez.'
                : 'Impossible d’ouvrir la caméra. Fermez les autres applications qui l’utilisent, puis réessayez.';
            return;
        }
        if ('BarcodeDetector' in window) {
            try {
                const formats = await window.BarcodeDetector.getSupportedFormats?.();
                if (!formats || formats.includes('qr_code')) this.detecteur = new window.BarcodeDetector({ formats: ['qr_code'] });
            } catch (e) { this.detecteur = null; }
        }
        if (!this.detecteur) this.lireJsQr ??= (await import('jsqr')).default;
        const video = this.$refs.video;
        video.setAttribute('playsinline', '');      // obligatoire sur iPhone, sinon la vidéo passe en plein écran
        video.srcObject = this.flux;
        this.actif = true;
        try { await video.play(); } catch (e) { /* lecture relancée par l'image suivante */ }
        this.boucle();
    },

    arreter() {
        this.actif = false;
        cancelAnimationFrame(this.tempo);
        this.flux?.getTracks().forEach((t) => t.stop());
        this.flux = null;
    },

    relancer() {
        this.dernier = '';
        if (!this.actif) this.demarrer();
    },

    async boucle() {
        if (!this.actif) return;
        const video = this.$refs.video;
        if (video.readyState >= 2 && video.videoWidth) {
            let texte = null;
            try {
                if (this.detecteur) {
                    const codes = await this.detecteur.detect(video);
                    texte = codes[0]?.rawValue ?? null;
                } else {
                    const echelle = Math.min(1, 720 / Math.max(video.videoWidth, video.videoHeight));
                    this.canvas ??= document.createElement('canvas');
                    this.canvas.width = Math.round(video.videoWidth * echelle);
                    this.canvas.height = Math.round(video.videoHeight * echelle);
                    const ctx = this.canvas.getContext('2d', { willReadFrequently: true });
                    ctx.drawImage(video, 0, 0, this.canvas.width, this.canvas.height);
                    const img = ctx.getImageData(0, 0, this.canvas.width, this.canvas.height);
                    texte = this.lireJsQr(img.data, img.width, img.height, { inversionAttempts: 'dontInvert' })?.data ?? null;
                }
            } catch (e) { /* image illisible : on passe à la suivante */ }
            if (texte && texte !== this.dernier) {
                this.dernier = texte;
                navigator.vibrate?.(120);
                this.arreter();
                await this.$wire.ouvrir(texte);
                return;
            }
        }
        this.tempo = requestAnimationFrame(() => this.boucle());
    },

    destroy() { this.arreter(); },
});
const enregistrerScanneur = () => window.Alpine.data('scanneurQr', scanneurQr);
if (window.Alpine) enregistrerScanneur(); else document.addEventListener('alpine:init', enregistrerScanneur);

/**
 * Bouton « Suivre ce tournoi » : alertes pour les buts, cartons, coups d'envoi et fins de match de ce tournoi.
 * Sur iPhone, les alertes ne fonctionnent qu'une fois le site ajouté à l'écran d'accueil (iOS 16.4 ou plus récent).
 */
const suiviTournoi = (tournoiId) => ({
    etat: 'chargement',   // indisponible | ios | bloque | non | oui
    occupe: false,
    message: '',
    aide: false,

    async init() {
        const cle = document.querySelector('meta[name="ms-push-cle"]')?.content;
        const pris = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
        const ios = /iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        const installe = window.matchMedia?.('(display-mode: standalone)').matches || navigator.standalone;
        if (!cle) { this.etat = 'indisponible'; return; }
        if (!pris) { this.etat = ios && !installe ? 'ios' : 'indisponible'; return; }
        if (Notification.permission === 'denied') { this.etat = 'bloque'; return; }
        try {
            const reg = await navigator.serviceWorker.register('/sw.js');
            const abonnement = await reg.pushManager.getSubscription();
            if (!abonnement) { this.etat = 'non'; return; }
            const r = await appeler('POST', '/notifications/suivi/etat', { endpoint: abonnement.endpoint, tournoi_id: tournoiId });
            this.etat = (await r.json()).suit ? 'oui' : 'non';
        } catch (e) {
            this.etat = 'indisponible';
        }
    },

    async basculer() {
        if (this.etat === 'ios' || this.etat === 'bloque' || this.etat === 'indisponible') { this.aide = !this.aide; return; }
        this.occupe = true; this.message = '';
        try {
            const suivre = this.etat !== 'oui';
            const reg = await navigator.serviceWorker.ready;
            let abonnement = await reg.pushManager.getSubscription();
            if (suivre && !abonnement) {
                const permission = await Notification.requestPermission();
                if (permission !== 'granted') {
                    this.etat = permission === 'denied' ? 'bloque' : 'non';
                    this.message = permission === 'denied' ? '' : 'Autorisation non accordée.';
                    return;
                }
                abonnement = await reg.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: urlEnOctets(document.querySelector('meta[name="ms-push-cle"]').content),
                });
            }
            if (!abonnement) { this.etat = 'non'; return; }
            const j = abonnement.toJSON();
            const encodages = window.PushManager?.supportedContentEncodings ?? ['aesgcm'];
            const r = await appeler('POST', '/notifications/suivi', {
                endpoint: j.endpoint, keys: j.keys, tournoi_id: tournoiId, suivre,
                encodage: encodages.includes('aes128gcm') ? 'aes128gcm' : 'aesgcm',
            });
            if (!r.ok) throw new Error('refus');
            this.etat = (await r.json()).suit ? 'oui' : 'non';
            this.message = this.etat === 'oui' ? 'Vous serez alerté à chaque but, carton et fin de match.' : 'Vous ne suivez plus ce tournoi.';
            setTimeout(() => { this.message = ''; }, 4000);
        } catch (e) {
            this.message = 'Action impossible pour le moment. Réessayez.';
        } finally {
            this.occupe = false;
        }
    },
});
const enregistrerSuivi = () => window.Alpine.data('suiviTournoi', suiviTournoi);
if (window.Alpine) enregistrerSuivi(); else document.addEventListener('alpine:init', enregistrerSuivi);

/*
 * Formulaires classiques (connexion, déconnexion, mot de passe…) : un second envoi pendant le premier est ignoré.
 * Les formulaires Livewire (wire:submit) sont déjà protégés par Livewire. Délai de sécurité : 10 s
 * (retour arrière du navigateur, téléchargement qui ne quitte pas la page).
 */
document.addEventListener('submit', (e) => {
    const f = e.target;
    if (e.defaultPrevented || !(f instanceof HTMLFormElement) || f.target === '_blank'
        || [...f.attributes].some((a) => a.name.startsWith('wire:submit'))) return;
    if (f.dataset.envoi) { e.preventDefault(); return; }
    f.dataset.envoi = '1';
    setTimeout(() => { delete f.dataset.envoi; }, 10000);
});
window.addEventListener('pageshow', () => document.querySelectorAll('form[data-envoi]').forEach((f) => { delete f.dataset.envoi; }));

/* Application installable : le service worker est enregistré pour tous (page hors ligne, cache prudent, notifications). */
if ('serviceWorker' in navigator && window.isSecureContext) {
    window.addEventListener('load', () => { navigator.serviceWorker.register('/sw.js').catch(() => {}); });
}

// Nouvelles alertes affichées sur le site : à l'ouverture, au changement de page et dès que l'appareil retrouve
// Internet. « Vu » : dernière date mémorisée sur cet appareil (et sur le compte quand on est connecté).
const nouvellesAlertes = (urlRecentes, urlVues) => ({
    liste: [],
    derniere: null,
    init() {
        this.verifier();
    },
    lireVu() { try { return localStorage.getItem('ms-alertes-vues'); } catch (e) { return null; } },
    async verifier() {
        if (location.pathname.startsWith('/alertes')) { this.liste = []; return this.memoriser(new Date().toISOString()); }
        try {
            const r = await fetch(urlRecentes, { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' });
            if (!r.ok) return;
            const d = await r.json();
            const dates = [this.lireVu(), d.vues_at].filter(Boolean).map((x) => new Date(x).getTime());
            // 1re visite sur cet appareil : seulement les alertes des 12 dernières heures
            const vu = dates.length ? Math.max(...dates) : Date.now() - 12 * 3600 * 1000;
            this.liste = d.alertes.filter((a) => new Date(a.date).getTime() > vu);
            this.derniere = d.alertes[0]?.date ?? null;
            document.querySelectorAll('[data-ms-alertes-badge]').forEach((b) => {
                b.textContent = this.liste.length > 9 ? '9+' : String(this.liste.length);
                b.hidden = this.liste.length === 0;
            });
        } catch (e) { /* hors connexion : on réessaiera au retour d'Internet */ }
    },
    memoriser(date) {
        try { localStorage.setItem('ms-alertes-vues', date); } catch (e) {}
        document.querySelectorAll('[data-ms-alertes-badge]').forEach((b) => { b.hidden = true; });
        if (urlVues) appeler('POST', urlVues, {}).catch(() => {});
    },
    fermer() {
        this.memoriser(this.derniere ?? new Date().toISOString());
        this.liste = [];
    },
});
window.nouvellesAlertes = nouvellesAlertes;
// Écouteurs posés une seule fois (la navigation Livewire recrée le composant à chaque page)
const signalerAlertes = () => window.dispatchEvent(new Event('ms-verifier-alertes'));
window.addEventListener('online', signalerAlertes);
document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') signalerAlertes(); });
const enregistrerNouvellesAlertes = () => window.Alpine.data('nouvellesAlertes', nouvellesAlertes);
window.Alpine ? enregistrerNouvellesAlertes() : document.addEventListener('alpine:init', enregistrerNouvellesAlertes);

// Installation de l'application (PWA) : le navigateur propose l'installation, on la garde pour le bouton.
let invitationInstallation = null;
window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    invitationInstallation = e;
    window.dispatchEvent(new Event('ms-installable'));
});
window.addEventListener('appinstalled', () => { invitationInstallation = null; window.dispatchEvent(new Event('ms-installable')); });
const installerApp = () => ({
    visible: false,
    aide: false,
    init() {
        this.calculer();
        window.addEventListener('ms-installable', () => this.calculer());
    },
    calculer() {
        const installe = window.matchMedia?.('(display-mode: standalone)').matches || navigator.standalone;
        const ios = /iPhone|iPad|iPod/.test(navigator.userAgent);
        this.visible = !installe && (invitationInstallation !== null || ios);
    },
    async installer() {
        if (invitationInstallation) {
            invitationInstallation.prompt();
            await invitationInstallation.userChoice.catch(() => null);
            invitationInstallation = null;
            this.calculer();
            return;
        }
        this.aide = !this.aide;
    },
});
window.installerApp = installerApp;
const enregistrerInstaller = () => window.Alpine.data('installerApp', installerApp);
window.Alpine ? enregistrerInstaller() : document.addEventListener('alpine:init', enregistrerInstaller);

// Onglets du tournoi (ordinateur) : tout s'affiche si la place le permet ; sinon les onglets les moins importants
// (data-rang le plus élevé) passent dans « Plus », un par un. Recalculé à chaque changement de largeur.
const ongletsAdaptatifs = () => ({
    caches: [],
    cacheActif: false,
    ouvert: false,
    pret: false,
    position: { haut: 0, gauche: 0 },
    init() {
        this.$nextTick(() => this.calculer());
        // Recalcul quand la barre change de largeur (fenêtre, bouton « Suivre » qui change de texte…)
        // et quand un onglet change de taille (polices chargées).
        this.observateur = new ResizeObserver(() => this.calculer());
        this.observateur.observe(this.$el);
        this.$el.querySelectorAll('[data-onglet]').forEach((o) => this.observateur.observe(o));
        document.fonts?.ready.then(() => this.calculer());
        window.addEventListener('load', () => this.calculer(), { once: true });
        setTimeout(() => this.calculer(), 600);
    },
    basculer() {
        const r = this.$refs.boutonPlus.getBoundingClientRect();
        this.position = { haut: r.bottom + 8, gauche: Math.max(8, Math.min(r.right - 256, window.innerWidth - 264)) };
        this.ouvert = !this.ouvert;
    },
    destroy() { this.observateur?.disconnect(); },
    calculer() {
        if (this.enCalcul) return;
        this.enCalcul = true;
        requestAnimationFrame(() => { this.enCalcul = false; });
        const nav = this.$el;
        const onglets = [...nav.querySelectorAll('[data-onglet]')];
        onglets.forEach((o) => { o.style.display = ''; });
        const plus = this.$refs.plus;
        const ecart = 4;
        const largeur = (o) => o.getBoundingClientRect().width + ecart;
        const tailles = new Map(onglets.map((o) => [o, largeur(o)]));
        const dispo = nav.clientWidth;
        let total = [...tailles.values()].reduce((a, b) => a + b, 0);
        const caches = [];
        if (total > dispo) {
            const largeurPlus = 90;
            const ordre = [...onglets].sort((a, b) => Number(b.dataset.rang) - Number(a.dataset.rang));
            for (const o of ordre) {
                if (total + largeurPlus <= dispo || Number(o.dataset.rang) === 0) break;
                total -= tailles.get(o);
                o.style.display = 'none';
                caches.push(o.dataset.onglet);
            }
        }
        this.caches = caches;
        this.cacheActif = onglets.some((o) => o.style.display === 'none' && o.getAttribute('aria-current') === 'page');
        this.pret = true;
        if (plus && !caches.length) this.ouvert = false;
    },
});
window.ongletsAdaptatifs = ongletsAdaptatifs;
const enregistrerOnglets = () => window.Alpine.data('ongletsAdaptatifs', ongletsAdaptatifs);
window.Alpine ? enregistrerOnglets() : document.addEventListener('alpine:init', enregistrerOnglets);


/**
 * Recadrage de la photo d'un joueur, dans le navigateur, avant l'envoi : le président place le visage dans le cercle
 * (glisser, pincer ou molette pour zoomer). Seule une image carrée de 480 px en JPEG (≈ 30 à 60 Ko) est envoyée :
 * la base et le disque ne gardent jamais la photo d'origine.
 */
const recadreurPhoto = () => ({
    ouvert: false, src: null, img: null, zoom: 1, min: 1, x: 0, y: 0, cadre: 288, pts: new Map(), envoi: false, erreur: '', rotation: false,
    choisir(e) {
        const f = e.target.files?.[0];
        e.target.value = '';
        if (!f) return;
        if (!/^image\/(jpeg|png|webp)$/.test(f.type)) { this.erreur = 'Formats acceptés : JPG, PNG ou WebP.'; return; }
        if (f.size > 15 * 1024 * 1024) { this.erreur = 'Photo trop lourde (15 Mo au plus).'; return; }
        const url = URL.createObjectURL(f);
        const img = new Image();
        img.onload = () => {
            if (img.naturalWidth < 200 || img.naturalHeight < 200) { this.erreur = 'Photo trop petite : 200 × 200 pixels au minimum.'; URL.revokeObjectURL(url); return; }
            this.charger(img, url);
            this.ouvert = true;
        };
        img.onerror = () => { this.erreur = 'Cette image est illisible. Essayez une autre photo.'; URL.revokeObjectURL(url); };
        img.src = url;
    },
    /** Nouvelle image dans le cadre : zoom minimal (le cercle est couvert), centrée un peu vers le haut (souvent le visage). */
    charger(img, url) {
        if (this.src && this.src !== url) URL.revokeObjectURL(this.src);
        this.img = img; this.src = url; this.erreur = '';
        this.min = Math.max(this.cadre / img.naturalWidth, this.cadre / img.naturalHeight);
        this.zoom = this.min;
        this.x = (this.cadre - img.naturalWidth * this.zoom) / 2;
        this.y = (this.cadre - img.naturalHeight * this.zoom) * 0.3;
        this.borner();
    },
    /** Quart de tour (sens = 1 : horaire, -1 : antihoraire) : l'image est redessinée tournée, puis recadrée. */
    tourner(sens) {
        if (!this.img || this.rotation) return;
        this.rotation = true;
        const w = this.img.naturalWidth, h = this.img.naturalHeight;
        const c = document.createElement('canvas');
        c.width = h; c.height = w;
        const ctx = c.getContext('2d');
        ctx.translate(h / 2, w / 2);
        ctx.rotate(sens * Math.PI / 2);
        ctx.drawImage(this.img, -w / 2, -h / 2);
        c.toBlob((blob) => {
            if (!blob) { this.rotation = false; this.erreur = 'Rotation impossible sur cet appareil.'; return; }
            const url = URL.createObjectURL(blob);
            const img = new Image();
            img.onload = () => { this.charger(img, url); this.rotation = false; };
            img.onerror = () => { this.rotation = false; URL.revokeObjectURL(url); };
            img.src = url;
        }, 'image/jpeg', 0.92);
    },
    style() {
        return this.img ? `width:${this.img.naturalWidth * this.zoom}px;height:${this.img.naturalHeight * this.zoom}px;transform:translate(${this.x}px,${this.y}px)` : '';
    },
    borner() {
        const w = this.img.naturalWidth * this.zoom, h = this.img.naturalHeight * this.zoom;
        this.x = Math.min(0, Math.max(this.cadre - w, this.x));
        this.y = Math.min(0, Math.max(this.cadre - h, this.y));
    },
    zoomer(z, cx = this.cadre / 2, cy = this.cadre / 2) {
        z = Math.max(this.min, Math.min(this.min * 4, z));
        const k = z / this.zoom;
        this.x = cx - (cx - this.x) * k;
        this.y = cy - (cy - this.y) * k;
        this.zoom = z;
        this.borner();
    },
    bas(e) { e.currentTarget.setPointerCapture?.(e.pointerId); this.pts.set(e.pointerId, { x: e.clientX, y: e.clientY }); },
    bouge(e) {
        if (!this.pts.has(e.pointerId)) return;
        if (this.pts.size === 2) {
            const [a, b] = [...this.pts.values()];
            const avant = Math.hypot(a.x - b.x, a.y - b.y);
            this.pts.set(e.pointerId, { x: e.clientX, y: e.clientY });
            const [c, d] = [...this.pts.values()];
            if (avant > 0) this.zoomer(this.zoom * Math.hypot(c.x - d.x, c.y - d.y) / avant);
            return;
        }
        const p = this.pts.get(e.pointerId);
        this.x += e.clientX - p.x;
        this.y += e.clientY - p.y;
        this.pts.set(e.pointerId, { x: e.clientX, y: e.clientY });
        this.borner();
    },
    haut(e) { this.pts.delete(e.pointerId); },
    molette(e) {
        const r = e.currentTarget.getBoundingClientRect();
        this.zoomer(this.zoom * (e.deltaY < 0 ? 1.08 : 0.93), e.clientX - r.left, e.clientY - r.top);
    },
    async valider() {
        const S = 480, k = S / this.cadre;
        const c = document.createElement('canvas');
        c.width = c.height = S;
        const ctx = c.getContext('2d');
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, S, S);
        ctx.imageSmoothingQuality = 'high';
        ctx.drawImage(this.img, this.x * k, this.y * k, this.img.naturalWidth * this.zoom * k, this.img.naturalHeight * this.zoom * k);
        const blob = await new Promise((ok) => c.toBlob(ok, 'image/jpeg', 0.85));
        if (!blob) { this.erreur = 'Recadrage impossible sur cet appareil.'; return; }
        this.envoi = true;
        this.$wire.upload('photo', new File([blob], 'photo.jpg', { type: 'image/jpeg' }),
            () => { this.envoi = false; this.ouvert = false; },
            () => { this.envoi = false; this.erreur = 'Envoi impossible : vérifiez la connexion et réessayez.'; });
    },
});
window.recadreurPhoto = recadreurPhoto;
const enregistrerRecadreur = () => window.Alpine.data('recadreurPhoto', recadreurPhoto);
if (window.Alpine) enregistrerRecadreur(); else document.addEventListener('alpine:init', enregistrerRecadreur);
