<?php

namespace App\Livewire\Public;

use App\Models\NotificationPush;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

/** Toutes les alertes envoyées (buts, coups d'envoi, scores, actualités, annonces), et les alertes personnelles du compte. */
#[Layout('layouts.public')]
#[Title('Alertes | Mondialito Sports')]
class Alertes extends Component
{
    use WithPagination;

    public function render()
    {
        Seo::page('Les dernières alertes de Mondialito Sports : coups d’envoi, buts, scores et annonces.', indexable: false);
        auth()->user()?->forceFill(['alertes_vues_at' => now()])->save();

        return view('livewire.public.alertes', [
            'alertes' => NotificationPush::visiblesPour(auth()->user())->orderByDesc('envoyee_at')->orderByDesc('id')->paginate(30),
        ]);
    }
}
