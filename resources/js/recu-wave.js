/**
 * Lecture d'une capture de reçu Wave : le texte est lu dans le navigateur (Tesseract), puis on y cherche
 * le numéro de transaction, la date et l'heure, le numéro de téléphone et le montant.
 * Tout ce qui est trouvé est envoyé au serveur, qui remplit et verrouille les champs correspondants.
 */

const MOIS = {
    janv: 1, jan: 1, janvier: 1, january: 1,
    fevr: 2, fev: 2, fevrier: 2, feb: 2, february: 2,
    mars: 3, mar: 3, march: 3,
    avr: 4, avril: 4, apr: 4, april: 4,
    mai: 5, may: 5,
    juin: 6, jun: 6, june: 6,
    juil: 7, juillet: 7, jul: 7, july: 7,
    aout: 8, aug: 8, august: 8,
    sept: 9, sep: 9, septembre: 9, september: 9,
    oct: 10, octobre: 10, october: 10,
    nov: 11, novembre: 11, november: 11,
    dec: 12, decembre: 12, december: 12,
};

const sansAccents = (s) => s.normalize('NFD').replace(/[̀-ͯ]/g, '');
const deux = (n) => String(n).padStart(2, '0');

function dateIso(a, m, j, h = null, min = null) {
    a = Number(a); m = Number(m); j = Number(j);
    if (a < 100) a += 2000;
    if (!(a >= 2020 && a <= 2100 && m >= 1 && m <= 12 && j >= 1 && j <= 31)) return null;
    if (h === null || !(Number(h) <= 23 && Number(min) <= 59)) return null;   // il faut aussi l'heure
    return `${a}-${deux(m)}-${deux(j)}T${deux(h)}:${deux(min)}`;
}

function heure(h, min, ampm) {
    h = Number(h);
    if (ampm) {
        const pm = /p/i.test(ampm);
        if (h === 12) h = pm ? 12 : 0; else if (pm) h += 12;
    }
    return [h, Number(min)];
}

export function trouverTransaction(texte) {
    const t = texte.toUpperCase();
    // Format Wave : T_ suivi de lettres et chiffres (l'OCR lit parfois le « _ » comme un espace ou un tiret).
    let m = t.match(/\bT[_\s\-–]{1,2}([A-Z0-9]{8,24})\b/);
    if (m) return 'T_' + m[1];
    // Sinon : jeton qui suit « ID de transaction », « Transaction ID », « Référence »…
    m = sansAccents(t).match(/(?:ID\s*DE\s*TRANSACTION|TRANSACTION\s*ID|N[O°º]?\s*DE\s*TRANSACTION|REFERENCE|REF\.?)\s*[:#]?\s*\n?\s*([A-Z0-9][A-Z0-9_\-]{7,40})/);
    return m ? m[1].replace(/-/g, '_') : null;
}

export function trouverTelephone(texte) {
    const m = texte.replace(/[oO](?=\d)/g, '0').match(/(?:\+?\s?225[\s.\-]?)?\b(0[1579](?:[\s.\-]?\d{2}){4})\b/);
    return m ? m[1].replace(/\D/g, '') : null;
}

export function trouverMontants(texte) {
    const montants = [];
    const re = /(\d{1,3}(?:[.\s  ,]\d{3})+|\d{2,7})\s?(?:F\s?CFA|FCFA|CFA|XOF|F)\b/gi;
    for (const m of texte.matchAll(re)) {
        const n = Number(m[1].replace(/\D/g, ''));
        if (n > 0) montants.push(n);
    }
    return montants;
}

export function trouverDate(texte, maintenant = new Date()) {
    const t = sansAccents(texte).toLowerCase();
    const heureApres = (reste) => {
        const h = reste.match(/^\D{0,12}?(\d{1,2})\s?[:h]\s?(\d{2})\s?(am|pm)?/i);
        return h ? heure(h[1], h[2], h[3]) : [null, null];
    };

    // 29 nov. 2026 à 14:32 / 29 novembre 2026, 14h32
    let m = t.match(/\b(\d{1,2})\s+([a-z]{3,9})\.?\s+(\d{4})/);
    if (m && MOIS[m[2]] !== undefined) {
        const [h, min] = heureApres(t.slice(m.index + m[0].length));
        const d = dateIso(m[3], MOIS[m[2]], m[1], h, min);
        if (d) return d;
    }
    // Nov 29, 2026 at 2:32 PM
    m = t.match(/\b([a-z]{3,9})\.?\s+(\d{1,2}),?\s+(\d{4})/);
    if (m && MOIS[m[1]] !== undefined) {
        const [h, min] = heureApres(t.slice(m.index + m[0].length));
        const d = dateIso(m[3], MOIS[m[1]], m[2], h, min);
        if (d) return d;
    }
    // 29/11/2026 14:32
    m = t.match(/\b(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{2,4})/);
    if (m) {
        const [h, min] = heureApres(t.slice(m.index + m[0].length));
        const d = dateIso(m[3], m[2], m[1], h, min);
        if (d) return d;
    }
    // Aujourd'hui, 14:32 / Hier à 09:05
    m = t.match(/\b(aujourd.?hui|today|hier|yesterday)\b\D{0,6}(\d{1,2})\s?[:h]\s?(\d{2})\s?(am|pm)?/);
    if (m) {
        const jour = new Date(maintenant);
        if (/hier|yesterday/.test(m[1])) jour.setDate(jour.getDate() - 1);
        const [h, min] = heure(m[2], m[3], m[4]);
        return dateIso(jour.getFullYear(), jour.getMonth() + 1, jour.getDate(), h, min);
    }
    return null;
}

/** Extrait les informations utiles d'un texte de reçu. */
export function analyserTexte(texte, montantAttendu = null, maintenant = new Date()) {
    const montants = trouverMontants(texte);
    let montant = null;
    if (montantAttendu && montants.includes(Number(montantAttendu))) montant = Number(montantAttendu);
    else if (montants.length) montant = montants[0];

    return {
        transaction_id: trouverTransaction(texte),
        paye_at: trouverDate(texte, maintenant),
        telephone: trouverTelephone(texte),
        montant,
        wave: /wave/i.test(texte),
    };
}

/**
 * Prépare l'image : réduite à 1600 px de large au plus, et chaque pixel prend la plus faible de ses trois couleurs.
 * Le texte blanc sur le bandeau bleu de Wave devient ainsi lisible (sans cela, le montant n'est pas lu).
 */
async function preparer(fichier, mode = 'min') {
    const bitmap = await createImageBitmap(fichier);
    const echelle = Math.min(1, 1600 / bitmap.width);
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(bitmap.width * echelle);
    canvas.height = Math.round(bitmap.height * echelle);
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    ctx.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    bitmap.close?.();
    const img = ctx.getImageData(0, 0, canvas.width, canvas.height);
    const p = img.data;
    for (let i = 0; i < p.length; i += 4) {
        // « inv » (affiches) : texte clair ou jaune sur fond foncé → texte foncé sur fond clair
        const v = mode === 'inv'
            ? 255 - Math.round(0.299 * p[i] + 0.587 * p[i + 1] + 0.114 * p[i + 2])
            : Math.min(p[i], p[i + 1], p[i + 2]);
        p[i] = p[i + 1] = p[i + 2] = v;
    }
    ctx.putImageData(img, 0, 0);
    return canvas;
}

let lecteur = null;
let suivreProgression = () => {};

/** Lit le texte d'une image (fichier choisi par l'utilisateur). Le moteur est chargé à la première utilisation. */
export async function lireImage(fichier, progression = () => {}, modes = ['min']) {
    suivreProgression = progression;
    if (!lecteur) {
        const { createWorker } = await import('tesseract.js');
        // Tout est servi par le site lui-même (public/vendor/tesseract) : aucun service extérieur.
        const base = `${location.origin}/vendor/tesseract`;
        lecteur = await createWorker('fra', 1, {
            workerPath: `${base}/worker.min.js`,
            corePath: base,
            langPath: `${base}/lang`,
            cacheMethod: 'write',
            logger: (m) => m.status === 'recognizing text' && suivreProgression(Math.round(m.progress * 100)),
        });
    }
    // Plusieurs lectures (ex. affiche : normale puis inversée), textes mis bout à bout
    const textes = [];
    for (const [n, mode] of modes.entries()) {
        suivreProgression = (pc) => progression(Math.round((n * 100 + pc) / modes.length));
        let source = fichier;
        try { source = await preparer(fichier, mode); } catch (e) { /* format non décodable ici : image d'origine */ }
        const { data } = await lecteur.recognize(source);
        textes.push(data.text || '');
    }
    return textes.join('\n');
}

// ── Documents : images et PDF, lus dans le navigateur, sans aucun service d'IA ──────────

const estPdf = (f) => f && (f.type === 'application/pdf' || /\.pdf$/i.test(f.name || ''));

/** Texte d'une page PDF, ligne par ligne (les morceaux de même hauteur forment une ligne). */
async function textePage(page) {
    const { items } = await page.getTextContent();
    const lignes = [];
    for (const it of items) {
        if (!('str' in it)) continue;
        const y = Math.round(it.transform[5]);
        let l = lignes.find((x) => Math.abs(x.y - y) <= 3);
        if (!l) lignes.push(l = { y, morceaux: [] });
        l.morceaux.push({ x: it.transform[4], s: it.str });
    }
    return lignes.sort((a, b) => b.y - a.y)
        .map((l) => l.morceaux.sort((a, b) => a.x - b.x).map((m) => m.s).join(' ').replace(/\s+/g, ' ').trim())
        .filter(Boolean).join('\n');
}

/** Image d'une page PDF (pour un PDF scanné, sans texte), en PNG. */
async function imagePage(page) {
    const base = page.getViewport({ scale: 1 });
    const viewport = page.getViewport({ scale: Math.min(3, 1600 / base.width) });
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(viewport.width);
    canvas.height = Math.round(viewport.height);
    const ctx = canvas.getContext('2d');
    ctx.fillStyle = '#fff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    await page.render({ canvasContext: ctx, canvas, viewport }).promise;
    return new Promise((ok) => canvas.toBlob(ok, 'image/png'));
}

/**
 * Lit le texte d'un document choisi par l'utilisateur : image (OCR) ou PDF.
 * PDF : le texte est extrait directement ; si une page n'en contient pas (PDF scanné), elle est lue par OCR.
 * Tout se passe dans le navigateur : aucun fichier n'est envoyé à un service extérieur.
 */
export async function lireDocument(fichier, progression = () => {}, modes = ['min'], maxPages = 10) {
    if (!estPdf(fichier)) return lireImage(fichier, progression, modes);

    const pdfjs = await import('pdfjs-dist');
    const { default: worker } = await import('pdfjs-dist/build/pdf.worker.min.mjs?url');
    pdfjs.GlobalWorkerOptions.workerSrc = worker;
    const tache = pdfjs.getDocument({ data: await fichier.arrayBuffer(), isEvalSupported: false });
    const pdf = await tache.promise;
    const n = Math.min(pdf.numPages, maxPages);
    const textes = [];
    for (let i = 1; i <= n; i++) {
        const page = await pdf.getPage(i);
        let texte = await textePage(page);
        if (texte.replace(/\s/g, '').length < 20) {
            // Page scannée : on la lit comme une image
            const image = await imagePage(page);
            texte = await lireImage(image, (p) => progression(Math.round(((i - 1) * 100 + p) / n)), modes);
        }
        textes.push(texte);
        progression(Math.round((i * 100) / n));
    }
    try { await (tache.destroy?.() ?? pdf.destroy?.()); } catch (e) { /* libération facultative */ }
    return textes.join('\n');
}
