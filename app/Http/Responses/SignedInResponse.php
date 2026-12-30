<?php

namespace App\Http\Responses;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\LoginResponse;
use Laravel\Fortify\Contracts\RegisterResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Continues with a full page load, because the next stop may be an OIDC
 * redirect to a Brand domain, which an Inertia request cannot follow.
 */
class SignedInResponse implements LoginResponse, RegisterResponse
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        return Inertia::location(redirect()->intended(route('portal.home'))->getTargetUrl());
    }
}
