<?php

namespace App\Identity\Application;

use App\Identity\Domain\AccessTokenRepository;

/** Cas d'usage « Se déconnecter de l'application mobile » : le jeton ne sert plus. */
final class CloseMobileSession
{
    public function __construct(private readonly AccessTokenRepository $tokens)
    {
    }

    public function __invoke(string $secret): void
    {
        $token = $this->tokens->ofSecret($secret);
        if (null !== $token) {
            $this->tokens->remove($token);
        }
    }
}
