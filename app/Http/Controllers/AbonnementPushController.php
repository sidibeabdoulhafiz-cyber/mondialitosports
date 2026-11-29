<?php

namespace App\Http\Controllers;

use App\Models\AbonnementPush;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Abonnement et désabonnement d'un navigateur aux notifications (appelé par le script du site). */
class AbonnementPushController extends Controller
{
    private function regles(): array
    {
        return [
            'endpoint' => ['required', 'string', 'max:2000', 'url:https'],
            'keys.p256dh' => ['required', 'string', 'max:255'],
            'keys.auth' => ['required', 'string', 'max:255'],
            'encodage' => ['nullable', Rule::in(['aes128gcm', 'aesgcm'])],
            'themes' => ['required', 'array', 'min:1'],
            'themes.*' => [Rule::in(array_keys(AbonnementPush::THEMES))],
        ];
    }

    public function enregistrer(Request $request): JsonResponse
    {
        $d = $request->validate($this->regles(), [
            'themes.required' => 'Choisissez au moins un sujet.',
            'themes.min' => 'Choisissez au moins un sujet.',
            'endpoint.url' => 'Adresse d’abonnement invalide.',
        ]);

        $abonnement = AbonnementPush::updateOrCreate(
            ['endpoint_hash' => AbonnementPush::hacher($d['endpoint'])],
            [
                'endpoint' => $d['endpoint'],
                'cle_p256dh' => $d['keys']['p256dh'],
                'cle_auth' => $d['keys']['auth'],
                'encodage' => $d['encodage'] ?? 'aes128gcm',
                'themes' => array_values(array_unique($d['themes'])),
                'navigateur' => AbonnementPush::decrireNavigateur($request->userAgent()),
                'user_id' => $request->user()?->id,
            ],
        );
        $abonnement->forceFill(['echecs' => 0])->save();

        return response()->json(['ok' => true, 'themes' => $abonnement->themes], $abonnement->wasRecentlyCreated ? 201 : 200);
    }

    /** État d'un abonnement (pour réafficher les sujets choisis). */
    public function etat(Request $request): JsonResponse
    {
        $request->validate(['endpoint' => ['required', 'string', 'max:2000']]);
        $a = AbonnementPush::parEndpoint($request->string('endpoint'));

        // Un navigateur qui ne fait que suivre des tournois n'est pas abonné aux sujets généraux.
        return response()->json(['abonne' => (bool) $a && ! empty($a->themes), 'themes' => $a?->themes ?? []]);
    }

    public function supprimer(Request $request): JsonResponse
    {
        $request->validate(['endpoint' => ['required', 'string', 'max:2000']]);
        $a = AbonnementPush::parEndpoint($request->string('endpoint'));
        // S'il suit encore des tournois, on garde l'abonnement pour ces alertes-là.
        if ($a && $a->tournoisSuivis()->exists()) {
            $a->forceFill(['themes' => []])->save();

            return response()->json(['ok' => true, 'garde' => true]);
        }
        $a?->delete();

        return response()->json(['ok' => true, 'garde' => false]);
    }

    /**
     * Suivre (ou ne plus suivre) un tournoi : buts, cartons, coup d'envoi et fin des matchs.
     * Si le navigateur n'était pas encore abonné, l'abonnement est créé sans sujet général.
     */
    public function suivre(Request $request): JsonResponse
    {
        $d = $request->validate([
            'endpoint' => ['required', 'string', 'max:2000', 'url:https'],
            'keys.p256dh' => ['required_if:suivre,true', 'nullable', 'string', 'max:255'],
            'keys.auth' => ['required_if:suivre,true', 'nullable', 'string', 'max:255'],
            'encodage' => ['nullable', Rule::in(['aes128gcm', 'aesgcm'])],
            'tournoi_id' => ['required', 'integer', 'exists:tournois,id'],
            'suivre' => ['required', 'boolean'],
        ]);
        $tournoi = \App\Models\Tournoi::findOrFail($d['tournoi_id']);
        abort_unless($tournoi->estPublic(), 404);

        $abonnement = AbonnementPush::parEndpoint($d['endpoint']);
        if (! $d['suivre']) {
            $abonnement?->tournoisSuivis()->detach($tournoi->id);

            return response()->json(['suit' => false]);
        }

        if (! $abonnement) {
            $abonnement = AbonnementPush::create([
                'endpoint' => $d['endpoint'],
                'endpoint_hash' => AbonnementPush::hacher($d['endpoint']),
                'cle_p256dh' => $d['keys']['p256dh'],
                'cle_auth' => $d['keys']['auth'],
                'encodage' => $d['encodage'] ?? 'aes128gcm',
                'themes' => [],
                'navigateur' => AbonnementPush::decrireNavigateur($request->userAgent()),
                'user_id' => $request->user()?->id,
            ]);
        }
        $abonnement->tournoisSuivis()->syncWithoutDetaching([$tournoi->id]);

        return response()->json(['suit' => true]);
    }

    public function etatSuivi(Request $request): JsonResponse
    {
        $d = $request->validate(['endpoint' => ['required', 'string', 'max:2000'], 'tournoi_id' => ['required', 'integer']]);
        $a = AbonnementPush::parEndpoint($d['endpoint']);

        return response()->json(['suit' => (bool) $a?->tournoisSuivis()->whereKey($d['tournoi_id'])->exists()]);
    }

    /** Le navigateur a changé l'adresse de l'abonnement : on reporte les sujets et le compte. */
    public function renouveler(Request $request): JsonResponse
    {
        $d = $request->validate([
            'ancien' => ['required', 'string', 'max:2000'],
            'nouveau.endpoint' => ['required', 'string', 'max:2000', 'url:https'],
            'nouveau.keys.p256dh' => ['required', 'string', 'max:255'],
            'nouveau.keys.auth' => ['required', 'string', 'max:255'],
        ]);
        $ancien = AbonnementPush::parEndpoint($d['ancien']);
        abort_unless($ancien, 404);
        AbonnementPush::where('endpoint_hash', AbonnementPush::hacher($d['nouveau']['endpoint']))->whereKeyNot($ancien->id)->delete();

        $ancien->forceFill([
            'endpoint' => $d['nouveau']['endpoint'],
            'endpoint_hash' => AbonnementPush::hacher($d['nouveau']['endpoint']),
            'cle_p256dh' => $d['nouveau']['keys']['p256dh'],
            'cle_auth' => $d['nouveau']['keys']['auth'],
            'echecs' => 0,
        ])->save();

        return response()->json(['ok' => true]);
    }
}
