<?php

namespace App\Services\Oidc;

final readonly class VerifiedLogin
{
    public function __construct(
        public string $subject,
        public string $sessionId,
        public string $idToken,
        public string $returnTo,
    ) {}
}
