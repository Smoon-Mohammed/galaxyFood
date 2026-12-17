<?php

namespace App\Identity\Infrastructure\Security;

use App\Identity\Domain\AccessTokenRepository;
use Psr\Clock\ClockInterface;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

/** Retrouve le client à partir du jeton envoyé par l'application : « Authorization: Bearer … ». */
final class MobileTokenHandler implements AccessTokenHandlerInterface
{
    public function __construct(
        private readonly AccessTokenRepository $tokens,
        private readonly ClockInterface $clock,
    ) {
    }

    public function getUserBadgeFrom(#[\SensitiveParameter] string $accessToken): UserBadge
    {
        $token = $this->tokens->ofSecret($accessToken);
        if (null === $token || $token->isExpired($this->clock->now())) {
            throw new BadCredentialsException();
        }

        return new UserBadge($token->getAccount()->getUserIdentifier(), $token->getAccount(...));
    }
}
