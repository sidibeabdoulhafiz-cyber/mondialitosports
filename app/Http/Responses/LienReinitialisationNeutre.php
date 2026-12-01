<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;

/**
 * Mot de passe oublié pour une adresse inconnue (ou demande trop rapprochée) : même réponse que pour une adresse
 * connue, pour ne pas révéler qui a un compte sur le site (mission §12).
 */
class LienReinitialisationNeutre implements FailedPasswordResetLinkRequestResponse
{
    public function __construct(protected string $status) {}

    public function toResponse($request)
    {
        $message = trans('passwords.sent');

        return $request->wantsJson()
            ? new JsonResponse(['message' => $message], 200)
            : back()->with('status', $message);
    }
}
