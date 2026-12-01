<?php

namespace App\Services;

use App\Mail\AccuseReceptionContact;
use App\Mail\MessageContact;
use App\Mail\ReponseDemande;
use App\Models\DemandeContact;
use App\Models\EmailJournal;
use App\Models\HistoriqueDemande;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Demandes de contact (mission §10) : enregistrement avec référence, accusé de réception au demandeur, alerte à
 * l'équipe, puis suivi dans l'administration (statut, assignation, notes internes, réponses avec pièce jointe).
 *
 * Les réponses partent du site (Brevo) avec « Répondre à » = l'adresse de contact Mondialito : la suite de la
 * conversation arrive dans cette boîte e-mail. Brevo n'est pas une boîte de réception.
 */
class ContactService
{
    public function creer(array $donnees): DemandeContact
    {
        $d = DB::transaction(function () use ($donnees) {
            $d = DemandeContact::create($donnees);
            HistoriqueDemande::create(['demande_contact_id' => $d->id, 'type' => 'creation', 'contenu' => $d->libelleType()]);

            return $d;
        });

        // L'équipe est prévenue ; le demandeur reçoit sa référence. Un échec d'envoi n'empêche pas l'enregistrement.
        $this->envoyer(config('mondialito.email'), new MessageContact($d), $d);
        $this->envoyer($d->email, new AccuseReceptionContact($d), $d);

        return $d;
    }

    /** Réponse au demandeur depuis l'administration, avec une pièce jointe facultative. */
    public function repondre(DemandeContact $d, User $par, string $texte, ?UploadedFile $piece = null): bool
    {
        abort_unless($par->estAdmin(), 403);
        $texte = trim($texte);
        if ($texte === '') {
            throw ValidationException::withMessages(['texte' => 'Écrivez la réponse.']);
        }
        $chemin = $nom = null;
        if ($piece) {
            $nom = mb_substr(preg_replace('/[^\pL\pN._ -]/u', '_', $piece->getClientOriginalName()) ?: 'piece-jointe', 0, 120);
            $chemin = $piece->store('contact/'.$d->id, 'local');   // hors du dossier public
        }
        $ok = $this->envoyer($d->email, new ReponseDemande($d, $texte, $chemin, $nom), $d);
        HistoriqueDemande::create(['demande_contact_id' => $d->id, 'user_id' => $par->id, 'type' => $ok ? 'reponse' : 'echec',
            'contenu' => $texte, 'piece_jointe' => $chemin, 'piece_jointe_nom' => $nom]);
        if ($ok && in_array($d->statut, ['nouvelle', 'en_cours'], true)) {
            $this->changerStatut($d, $par, 'en_attente');
        }

        return $ok;
    }

    public function noter(DemandeContact $d, User $par, string $note): void
    {
        abort_unless($par->estAdmin(), 403);
        HistoriqueDemande::create(['demande_contact_id' => $d->id, 'user_id' => $par->id, 'type' => 'note', 'contenu' => mb_substr(trim($note), 0, 5000)]);
    }

    public function changerStatut(DemandeContact $d, User $par, string $statut): void
    {
        abort_unless($par->estAdmin(), 403);
        abort_unless(array_key_exists($statut, DemandeContact::STATUTS), 422);
        if ($d->statut === $statut) {
            return;
        }
        $avant = $d->libelleStatut();
        $d->forceFill(['statut' => $statut, 'traitee_at' => $statut === 'traitee' ? now() : $d->traitee_at])->save();
        HistoriqueDemande::create(['demande_contact_id' => $d->id, 'user_id' => $par->id, 'type' => 'statut', 'contenu' => $avant.' → '.$d->libelleStatut()]);
    }

    public function assigner(DemandeContact $d, User $par, ?int $userId): void
    {
        abort_unless($par->estAdmin(), 403);
        $cible = $userId ? User::where('role', 'admin')->find($userId) : null;
        if ($userId && ! $cible) {
            throw ValidationException::withMessages(['assigne_a' => 'Seul un administrateur peut suivre une demande.']);
        }
        $d->forceFill(['assigne_a' => $cible?->id])->save();
        HistoriqueDemande::create(['demande_contact_id' => $d->id, 'user_id' => $par->id, 'type' => 'assignation', 'contenu' => $cible ? 'Suivie par '.$cible->name : 'Plus personne n’est assigné']);
        if ($d->statut === 'nouvelle' && $cible) {
            $this->changerStatut($d, $par, 'en_cours');
        }
    }

    /** Envoie et journalise l'échec éventuel (le succès est journalisé par JournaliserEmail). */
    private function envoyer(string $a, \Illuminate\Mail\Mailable $mail, DemandeContact $d): bool
    {
        try {
            Mail::to($a)->send($mail->with('demandeId', $d->id));

            return true;
        } catch (\Throwable $e) {
            report($e);
            EmailJournal::echec($a, rescue(fn () => $mail->envelope()->subject, null, false), class_basename($mail), $e, $d->id);

            return false;
        }
    }

    public function telechargerPiece(HistoriqueDemande $h)
    {
        abort_unless($h->piece_jointe && Storage::disk('local')->exists($h->piece_jointe), 404);

        return Storage::disk('local')->download($h->piece_jointe, $h->piece_jointe_nom ?: basename($h->piece_jointe));
    }
}
