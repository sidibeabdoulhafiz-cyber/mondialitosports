<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Journal des e-mails envoyés par le site (mission §11) : à qui, quel sujet, quel modèle, envoyé ou échec (avec
 * le message d'erreur). Le contenu des e-mails n'est pas conservé.
 */
class EmailJournal extends Model
{
    protected $table = 'emails_journal';

    protected $fillable = ['destinataire', 'sujet', 'modele', 'statut', 'erreur', 'demande_contact_id'];

    /** Enregistre un échec d'envoi, sans jamais écrire de mot de passe ou de clé dans le journal. */
    public static function echec(string $destinataire, ?string $sujet, ?string $modele, \Throwable $e, ?int $demandeId = null): void
    {
        $message = preg_replace('/(api[-_ ]?key|password|secret|token)\S*\s*[:=]\s*\S+/i', '$1: ***', $e->getMessage());
        rescue(fn () => static::create(['destinataire' => mb_substr($destinataire, 0, 190), 'sujet' => $sujet ? mb_substr($sujet, 0, 255) : null,
            'modele' => $modele, 'statut' => 'echec', 'erreur' => mb_substr((string) $message, 0, 2000), 'demande_contact_id' => $demandeId]), report: false);
    }
}
