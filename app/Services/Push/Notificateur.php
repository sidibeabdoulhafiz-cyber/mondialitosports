<?php

namespace App\Services\Push;

use App\Contracts\EnvoiPush;
use App\Jobs\EnvoyerNotificationPush;
use App\Models\AbonnementPush;
use App\Models\NotificationPush;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Crée les notifications (historique) et les envoie aux abonnés visés.
 * Les abonnements expirés (navigateur désinstallé, autorisation retirée) sont supprimés ;
 * après 5 échecs de suite, un abonnement est aussi retiré.
 */
class Notificateur
{
    public const ECHECS_MAX = 5;

    public function __construct(private EnvoiPush $transport) {}

    public function estPret(): bool
    {
        return $this->transport->estConfigure();
    }

    /** Enregistre une notification et l'envoie après la réponse au navigateur (aucune attente pour l'admin). */
    public function programmer(array $donnees): NotificationPush
    {
        $n = NotificationPush::create([
            'titre' => Str::limit(trim($donnees['titre']), 117),
            'corps' => Str::limit(trim($donnees['corps']), 297),
        ] + $donnees);
        EnvoyerNotificationPush::dispatchAfterResponse($n->id);

        return $n;
    }

    /** Notification automatique liée à un article, un match ou un tournoi : une seule fois par événement. */
    public function automatique(string $declencheur, Model $source, ?string $theme, string $titre, string $corps, ?string $url, ?string $image = null, ?int $tournoiId = null): ?NotificationPush
    {
        $deja = NotificationPush::where('declencheur', $declencheur)
            ->where('source_type', $source->getMorphClass())->where('source_id', $source->getKey())->exists();
        if ($deja) {
            return null;
        }

        return $this->programmer([
            'titre' => $titre, 'corps' => $corps, 'url' => $url, 'image' => $image,
            'cible' => $tournoiId ? 'tournoi' : 'theme', 'theme' => $theme, 'cible_tournoi_id' => $tournoiId, 'declencheur' => $declencheur,
            'source_type' => $source->getMorphClass(), 'source_id' => $source->getKey(),
        ]);
    }

    public function envoyer(NotificationPush $n): NotificationPush
    {
        $charge = $n->chargeUtile() + ['_options' => $n->optionsEnvoi()];
        $succes = $echecs = $expires = $total = 0;

        $n->destinataires()->chunkById(200, function ($lot) use ($charge, &$succes, &$echecs, &$expires, &$total) {
            $total += $lot->count();
            $resultats = $this->transport->envoyer($lot, $charge);
            foreach ($lot as $a) {
                switch ($resultats[$a->id] ?? 'echec') {
                    case 'ok':
                        $succes++;
                        $a->forceFill(['echecs' => 0, 'dernier_envoi_at' => now()])->save();
                        break;
                    case 'expire':
                        $expires++;
                        $a->delete();
                        break;
                    default:
                        $echecs++;
                        $a->echecs + 1 >= self::ECHECS_MAX ? $a->delete() : $a->increment('echecs');
                }
            }
        });

        $n->forceFill([
            'nb_cibles' => $total, 'nb_succes' => $succes, 'nb_echecs' => $echecs, 'nb_expires' => $expires,
            'statut' => match (true) {
                $total === 0 => 'sans_destinataire',
                $succes === 0 => 'echec',
                $succes < $total => 'partielle',
                default => 'envoyee',
            },
            'envoyee_at' => now(),
        ])->save();

        return $n;
    }

    /** Nombre d'abonnés visés, pour l'aperçu avant envoi. */
    public function compter(array $donnees): int
    {
        return (new NotificationPush($donnees))->destinataires()->count();
    }

    public static function abonnes(?string $theme = null): int
    {
        return $theme ? AbonnementPush::surTheme($theme)->count() : AbonnementPush::count();
    }
}
