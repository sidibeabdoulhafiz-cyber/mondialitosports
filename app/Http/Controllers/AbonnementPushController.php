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

        return response()->json(['abonne' => (bool) $a, 'themes' => $a?->themes ?? []]);
    }

    public function supprimer(Request $request): JsonResponse
    {
        $request->validate(['endpoint' => ['required', 'string', 'max:2000']]);
        AbonnementPush::parEndpoint($request->string('endpoint'))?->delete();

        return response()->json(['ok' => true]);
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
