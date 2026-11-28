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
