<?php

namespace App\Identity\Application;

use App\Identity\Domain\AccessToken;
use App\Identity\Domain\AccessTokenRepository;
use App\Identity\Domain\User;
use Psr\Clock\ClockInterface;

/** Cas d'usage « Se connecter depuis l'application mobile ». */
final class OpenMobileSession
{
    public function __construct(
        private readonly AccessTokenRepository $tokens,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * @return string le jeton à renvoyer à l'application : il n'est lisible que maintenant
     *
     * @throws \DomainException si le compte n'est pas un compte client
     */
    public function __invoke(User $customer): string
    {
        $secret = bin2hex(random_bytes(32));
        $this->tokens->save(new AccessToken($customer, $secret, $this->clock->now()));
        $this->tokens->removeExpired($this->clock->now());

        return $secret;
    }
}
