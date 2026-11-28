<?php

namespace App\Concerns;


trait changerStatut
{
    public function changerStatut(string $statut): void
    {
        $this->validerStatut($statut);
        $this->statut = $statut;
        $this->save();
    }
}
