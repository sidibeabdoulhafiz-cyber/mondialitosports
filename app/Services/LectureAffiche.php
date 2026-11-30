<?php

namespace App\Services;

use App\Models\Ville;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Lecture d'une affiche de tournoi pour pré-remplir la création du tournoi.
 *
 * 1. Lecture intelligente de l'image (si une clé ANTHROPIC_API_KEY est configurée) : comprend la mise en page de l'affiche.
 * 2. Sinon, ou en cas d'échec : analyse du texte lu dans le navigateur (dates, ville, frais, nombre d'équipes, parrain…).
 *
 * Retourne seulement les champs trouvés, au format du formulaire (dates en Y-m-d, montants en entiers).
 */
class LectureAffiche
{
    private const MOIS = ['janvier' => 1, 'janv' => 1, 'fevrier' => 2, 'fevr' => 2, 'fev' => 2, 'mars' => 3, 'avril' => 4, 'avr' => 4, 'mai' => 5, 'juin' => 6,
        'juillet' => 7, 'juil' => 7, 'aout' => 8, 'septembre' => 9, 'sept' => 9, 'octobre' => 10, 'oct' => 10, 'novembre' => 11, 'nov' => 11, 'decembre' => 12, 'dec' => 12];

    private const MOTS_TITRE = ['tournoi', 'coupe', 'challenge', 'championnat', 'trophee', 'mondialito', 'maracana', 'ligue', 'cup', 'gala', 'tournament', 'novelas', 'vacances', 'festival', 'super'];

    public static function iaDisponible(): bool
    {
        return filled(config('services.anthropic.key'));
    }

    /** @return array{champs: array<string, mixed>, source: string} */
    public function lire(?string $texte, ?string $imageDataUrl): array
    {
        if ($imageDataUrl && self::iaDisponible() && ($champs = $this->parIa($imageDataUrl))) {
            return ['champs' => $this->nettoyer($champs), 'source' => 'ia'];
        }

        return ['champs' => $this->nettoyer($this->parTexte((string) $texte)), 'source' => 'texte'];
    }

    /** Analyse du texte de l'affiche (lu dans le navigateur). */
    public function parTexte(string $texte): array
    {
        $brut = trim(preg_replace('/[ \t]+/', ' ', $texte));
        if ($brut === '') {
            return [];
        }
        $plat = Str::lower(Str::ascii(preg_replace('/\s+/', ' ', $brut)));
        $champs = [];

        // Nom : la ligne la plus « titre » (mots du football de quartier), sinon la première ligne en capitales
        $lignes = array_values(array_filter(array_map('trim', preg_split('/\R/', $brut)), fn ($l) => mb_strlen($l) >= 4 && mb_strlen($l) <= 70));
        $annonce = fn ($l) => preg_match('/presente|organise|en partenariat|avec le soutien/', Str::lower(Str::ascii($l)));
        $titre = collect($lignes)->first(fn ($l) => ! $annonce($l) && Str::contains(Str::lower(Str::ascii($l)), self::MOTS_TITRE))
            ?? collect($lignes)->first(fn ($l) => ! $annonce($l) && preg_match('/^[\p{Lu}\s\d\'’\-]{6,}$/u', $l) && preg_match('/\p{L}{4,}/u', $l));
        if ($titre) {
            $titre = trim(preg_replace('/[^\p{L}\p{N}\s\'’\-]/u', '', $titre));
            // Année accolée au titre si elle est ailleurs sur l'affiche
            if (! preg_match('/20\d{2}/', $titre) && preg_match('/\b(20\d{2})\b/', $plat, $a)) {
                $titre .= ' '.$a[1];
            }
            $champs['nom'] = Str::of(mb_strtolower($titre))->title()
                ->replaceMatches('/(?<=\s)(De|Des|Du|La|Le|Les|Et|D’|D\')(?=\s|’|\')/u', fn ($m) => mb_strtolower($m[0]))
                ->replaceMatches('/\b(Fc|As|Us|Kog)\b/u', fn ($m) => mb_strtoupper($m[0]))->value();
        }

        // Dates : « du 14 au 21 décembre 2026 », « 14 décembre 2026 », « 14/12/2026 »
        $dates = [];
        $mois = implode('|', array_keys(self::MOIS));
        if (preg_match('/du\s+(\d{1,2})(?:er)?\s*(?:('.$mois.')\w*\.?\s*)?au\s+(\d{1,2})(?:er)?\s+('.$mois.')\w*\.?\s*(20\d{2})?/', $plat, $m)) {
            $an = (int) ($m[5] ?? 0) ?: $this->anneeProbable((int) self::MOIS[$m[4]]);
            $dates[] = $this->date($an, self::MOIS[$m[2] ?: $m[4]], (int) $m[1]);
            $dates[] = $this->date($an, self::MOIS[$m[4]], (int) $m[3]);
        }
        preg_match_all('/\b(\d{1,2})(?:er)?\s+('.$mois.')\w*\.?\s*(20\d{2})?/', $plat, $tout, PREG_SET_ORDER);
        foreach ($tout as $m) {
            $dates[] = $this->date((int) ($m[3] ?? 0) ?: $this->anneeProbable(self::MOIS[$m[2]]), self::MOIS[$m[2]], (int) $m[1]);
        }
        preg_match_all('/\b(\d{1,2})[\/.\-](\d{1,2})[\/.\-](20\d{2}|\d{2})\b/', $plat, $tout, PREG_SET_ORDER);
        foreach ($tout as $m) {
            $an = (int) $m[3];
            $dates[] = $this->date($an < 100 ? 2000 + $an : $an, (int) $m[2], (int) $m[1]);
        }
        $dates = collect($dates)->filter()->unique(fn ($d) => $d->toDateString())->sort()->values();

        // Tirage au sort : la date qui suit le mot « tirage »
        if (preg_match('/tirage[^.]{0,40}?(\d{1,2})(?:er)?\s+('.$mois.')\w*\.?\s*(20\d{2})?(?:[^0-9]{0,15}(\d{1,2})\s*h\s*(\d{2})?)?/', $plat, $m)) {
            $d = $this->date((int) ($m[3] ?? 0) ?: $this->anneeProbable(self::MOIS[$m[2]]), self::MOIS[$m[2]], (int) $m[1]);
            if ($d) {
                $champs['tirage_at'] = $d->setTime((int) ($m[4] ?? 0) ?: 16, (int) ($m[5] ?? 0))->format('Y-m-d H:i:s');
                $dates = $dates->reject(fn ($x) => $x->isSameDay($d))->values();
            }
        }
        if ($dates->isNotEmpty()) {
            $champs['date_debut'] = $dates->first()->toDateString();
            $champs['date_fin'] = $dates->last()->toDateString();
        }

        // Montants : inscription, licence
        $montant = '(\d{1,3}(?:[ .]\d{3})+|\d{3,7})\s*(?:f\s*cfa|fcfa|cfa|xof|f)\b';
        if (preg_match('/(?:inscription|engagement|droit d.?inscription|participation)[^0-9]{0,30}'.$montant.'/', $plat, $m)) {
            $champs['montant_inscription'] = (int) preg_replace('/\D/', '', $m[1]);
        }
        if (preg_match('/licence[^0-9]{0,30}'.$montant.'/', $plat, $m)) {
            $champs['prix_licence'] = (int) preg_replace('/\D/', '', $m[1]);
        }

        // Nombre d'équipes
        if (preg_match('/\b(\d{1,2})\s*(?:equipes|clubs|formations)\b/', $plat, $m) && (int) $m[1] >= 4) {
            $champs['max_equipe'] = (int) $m[1];
        }

        // Parrain, organisateur
        if (preg_match('/parrain(?:e|age)?\s*:?\s*([^\n]{3,60})/iu', $brut, $m)) {
            $champs['parrain'] = trim(preg_replace('/\s+/', ' ', $m[1]), " :.-");
        }
        if (preg_match('/(?:organis[ée]+ par|organisateur|une initiative de)\s*:?\s*([^\n]{2,60})/iu', $brut, $m)) {
            $champs['organisateur'] = trim($m[1], " :.-");
        }

        // Ville : une ville connue citée sur l'affiche
        $ville = Ville::query()->get(['id', 'nom'])->sortByDesc(fn ($v) => mb_strlen($v->nom))
            ->first(fn ($v) => mb_strlen($v->nom) >= 3 && preg_match('/\b'.preg_quote(Str::lower(Str::ascii($v->nom)), '/').'\b/', $plat));
        if ($ville) {
            $champs['ville_id'] = $ville->id;
        }

        return $champs;
    }

    /** Lecture intelligente de l'image (Claude) : renvoie les champs en JSON. */
    private function parIa(string $dataUrl): ?array
    {
        if (! preg_match('#^data:(image/(?:jpeg|png|webp|gif));base64,(.+)$#', $dataUrl, $m) || strlen($m[2]) > 7_000_000) {
            return null;
        }
        $consigne = 'Tu lis l’affiche d’un tournoi de football amateur en Côte d’Ivoire. Réponds uniquement par un objet JSON avec ces clés '
            .'(null si absent, ne devine pas) : nom (nom du tournoi, avec l’année si elle figure), description (2 phrases simples en français pour présenter le tournoi), '
            .'ville, date_debut (AAAA-MM-JJ), date_fin (AAAA-MM-JJ), montant_inscription (entier en F CFA), prix_licence (entier), max_equipe (entier), '
            .'parrain, organisateur, tirage_at (AAAA-MM-JJ HH:MM), tirage_lieu, contact (téléphone). Nous sommes le '.now()->translatedFormat('j F Y').'.';
        try {
            $r = Http::timeout(45)->withHeaders([
                'x-api-key' => config('services.anthropic.key'),
                'anthropic-version' => '2023-06-01',
            ])->post('https://api.anthropic.com/v1/messages', [
                'model' => config('services.anthropic.model'),
                'max_tokens' => 800,
                'messages' => [['role' => 'user', 'content' => [
                    ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => $m[1], 'data' => $m[2]]],
                    ['type' => 'text', 'text' => $consigne],
                ]]],
            ]);
            if (! $r->successful()) {
                Log::warning('Lecture d’affiche : réponse '.$r->status());

                return null;
            }
            $texte = collect($r->json('content'))->where('type', 'text')->pluck('text')->implode('');
            if (! preg_match('/\{.*\}/s', $texte, $j)) {
                return null;
            }
            $d = json_decode($j[0], true);
            if (! is_array($d)) {
                return null;
            }
            if (filled($d['ville'] ?? null)) {
                $d['ville_id'] = Ville::trouverOuCreer($d['ville'])->getKey();
            }
            unset($d['ville'], $d['contact']);

            return $d;
        } catch (\Throwable $e) {
            Log::warning('Lecture d’affiche impossible : '.$e->getMessage());

            return null;
        }
    }

    /** Garde les champs valides, au bon format. */
    private function nettoyer(array $c): array
    {
        $sortie = [];
        foreach (['nom' => 255, 'description' => 300, 'parrain' => 120, 'organisateur' => 120, 'tirage_lieu' => 150] as $cle => $max) {
            if (is_string($c[$cle] ?? null) && trim($c[$cle]) !== '') {
                $sortie[$cle] = Str::limit(trim($c[$cle]), $max, '');
            }
        }
        foreach (['date_debut', 'date_fin'] as $cle) {
            if (filled($c[$cle] ?? null) && ($d = rescue(fn () => Carbon::parse($c[$cle]), null, false))) {
                $sortie[$cle] = $d->toDateString();
            }
        }
        if (isset($sortie['date_debut'], $sortie['date_fin']) && $sortie['date_fin'] < $sortie['date_debut']) {
            unset($sortie['date_fin']);
        }
        if (filled($c['tirage_at'] ?? null) && ($d = rescue(fn () => Carbon::parse($c['tirage_at']), null, false))) {
            $sortie['tirage_at'] = $d->format('Y-m-d H:i:s');
        }
        foreach (['montant_inscription' => [0, 10_000_000], 'prix_licence' => [0, 1_000_000], 'max_equipe' => [2, 128]] as $cle => [$min, $max]) {
            if (isset($c[$cle]) && is_numeric($c[$cle]) && (int) $c[$cle] >= $min && (int) $c[$cle] <= $max) {
                $sortie[$cle] = (int) $c[$cle];
            }
        }
        if (! empty($c['ville_id']) && Ville::whereKey($c['ville_id'])->exists()) {
            $sortie['ville_id'] = (int) $c['ville_id'];
        }
        // Présentation proposée si l'affiche n'en donne pas : l'admin n'a plus qu'à l'ajuster
        if (! isset($sortie['description']) && isset($sortie['nom'])) {
            $ville = isset($sortie['ville_id']) ? Ville::find($sortie['ville_id'])?->nom : null;
            $quand = isset($sortie['date_debut']) ? ' du '.Carbon::parse($sortie['date_debut'])->translatedFormat('j F')
                .(isset($sortie['date_fin']) ? ' au '.Carbon::parse($sortie['date_fin'])->translatedFormat('j F Y') : '') : '';
            $sortie['description'] = Str::limit(trim($sortie['nom'].($ville ? ' à '.$ville : '').$quand.'.'
                .(isset($sortie['max_equipe']) ? ' '.$sortie['max_equipe'].' équipes se disputent le trophée.' : '')
                .' Suivez les matchs, les résultats et les classements en direct sur Mondialito Sports.'), 300, '');
        }
        if (isset($sortie['organisateur'])) {
            $sortie['est_mondialito'] = Str::contains(Str::lower($sortie['organisateur']), 'mondialito');
            if ($sortie['est_mondialito']) {
                unset($sortie['organisateur']);
            }
        }

        return $sortie;
    }

    private function date(int $an, int $mois, int $jour): ?Carbon
    {
        return checkdate($mois, $jour, $an) ? Carbon::create($an, $mois, $jour)->startOfDay() : null;
    }

    /** Sans année sur l'affiche : l'année où cette date est à venir. */
    private function anneeProbable(int $mois): int
    {
        return $mois < now()->month - 1 ? now()->year + 1 : now()->year;
    }
}
