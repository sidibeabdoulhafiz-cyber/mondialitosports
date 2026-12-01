<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Historique d'une demande de contact : création, notes internes, réponses envoyées, statut, assignation. */
class HistoriqueDemande extends Model
{
    protected $table = 'demandes_contact_historique';

    protected $fillable = ['demande_contact_id', 'user_id', 'type', 'contenu', 'piece_jointe', 'piece_jointe_nom'];

    public const LIBELLES = ['creation' => 'Demande reçue', 'note' => 'Note interne', 'reponse' => 'Réponse envoyée',
        'statut' => 'Statut', 'assignation' => 'Assignation', 'echec' => 'Envoi échoué'];

    public function auteur()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function demande()
    {
        return $this->belongsTo(DemandeContact::class, 'demande_contact_id');
    }
}
