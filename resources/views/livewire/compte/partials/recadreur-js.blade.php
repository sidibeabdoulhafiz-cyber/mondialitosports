{{-- Recadreur de photo (Alpine), servi avec la page : il marche même si le dossier web sert une ancienne version des scripts du site. --}}
/**
 * Recadrage de la photo d'un joueur, dans le navigateur, avant l'envoi : le président place le visage dans le cercle
 * (glisser, pincer ou molette pour zoomer). Seule une image carrée de 480 px en JPEG (≈ 30 à 60 Ko) est envoyée :
 * la base et le disque ne gardent jamais la photo d'origine.
 */
window.recadreurPhoto = () => ({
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
        if (this.src && this.src !== url && this.src.startsWith('blob:')) URL.revokeObjectURL(this.src);
        this.img = img; this.src = url; this.erreur = '';
        this.min = Math.max(this.cadre / img.naturalWidth, this.cadre / img.naturalHeight);
        this.zoom = this.min;
        this.x = (this.cadre - img.naturalWidth * this.zoom) / 2;
        this.y = (this.cadre - img.naturalHeight * this.zoom) * 0.3;
        this.borner();
    },
    /** Recadrer une photo déjà là (photo enregistrée ou nouvelle photo envoyée) : elle s'ouvre dans le cadre. */
    ouvrirDepuis(url) {
        if (!url) return;
        this.erreur = '';
        const img = new Image();
        img.onload = () => { this.charger(img, url); this.ouvert = true; };
        img.onerror = () => { this.erreur = 'Impossible d’ouvrir cette photo. Choisissez-la à nouveau.'; };
        img.src = url;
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
    /** Taille et position de l'image dans le cadre (objet : Alpine l'ajoute au style écrit dans la page). */
    style() {
        return this.img ? { width: `${this.img.naturalWidth * this.zoom}px`, height: `${this.img.naturalHeight * this.zoom}px`, transform: `translate(${this.x}px,${this.y}px)` } : {};
    },
    borner() {
        const w = this.img.naturalWidth * this.zoom, h = this.img.naturalHeight * this.zoom;
        this.x = Math.min(0, Math.max(this.cadre - w, this.x));
        this.y = Math.min(0, Math.max(this.cadre - h, this.y));
    },
    zoomer(z, cx = this.cadre / 2, cy = this.cadre / 2) {
        z = Math.max(this.min, Math.min(this.min * 8, z));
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
