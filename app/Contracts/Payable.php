<?php

namespace App\Contracts;

use App\Models\Paiement;

/** Ce qui peut être payé (inscription d'équipe, commande de billets, vote payant…). */
interface Payable
{
    /** Libellé lisible : « Inscription de FC Yopougon au Mondialito Toumodi 2026 ». */
    public function libellePaiement(): string;

    /** Appelé une seule fois, quand un administrateur valide le paiement. */
    public function apresPaiementValide(Paiement $paiement): void;

    /** Raison pour laquelle cet achat ne peut plus être annulé par le client (null = annulable). */
    public function motifNonAnnulable(): ?string;

    /** Appelé quand le client annule un achat qu'il n'a pas payé : libère les places, retire l'inscription… */
    public function apresAnnulation(Paiement $paiement): void;
}
