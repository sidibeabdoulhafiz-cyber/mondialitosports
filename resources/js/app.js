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
                    await appeler('DELETE', '/notifications/abonnement', { endpoint: this.abonnement.endpoint });
                    await this.abonnement.unsubscribe();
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
