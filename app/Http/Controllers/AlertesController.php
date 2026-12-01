<?php

namespace App\Http\Controllers;

use App\Models\NotificationPush;
use Illuminate\Http\Request;

/**
 * Centre d'alertes du site : à chaque ouverture du site, et dès que l'appareil retrouve Internet,
 * le navigateur demande les dernières alertes et affiche celles que le visiteur n'a pas encore vues.
 * (Les alertes hors du site, téléphone verrouillé ou navigateur fermé, passent par le Web Push.)
 */
class AlertesController extends Controller
{
    public function recentes(Request $r)
    {
        $u = $r->user();
        $alertes = NotificationPush::visiblesPour($u)->where('envoyee_at', '>=', now()->subDays(30))
            ->orderByDesc('envoyee_at')->orderByDesc('id')->limit(20)->get();

        return response()->json([
            'vues_at' => $u?->alertes_vues_at?->toIso8601String(),
            'alertes' => $alertes->map(fn (NotificationPush $n) => [
                'id' => $n->id, 'titre' => $n->titre, 'corps' => $n->corps, 'url' => $n->url ?: url('/'),
                'date' => $n->envoyee_at->toIso8601String(), 'perso' => $n->cible === 'utilisateur',
            ])->values(),
        ])->header('Cache-Control', 'no-store');
    }

    /** Compte connecté : « vu » est retenu pour tous ses appareils. */
    public function vues(Request $r)
    {
        $r->user()?->forceFill(['alertes_vues_at' => now()])->save();

        return response()->noContent();
    }
}
