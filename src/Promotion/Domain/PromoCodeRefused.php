<?php

namespace App\Promotion\Domain;

/** Le code ne donne droit à rien. Le message est montré au client. */
final class PromoCodeRefused extends \DomainException
{
    public static function unknown(string $code): self
    {
        return new self(sprintf("Le code « %s » n'existe pas.", $code));
    }

    public static function alreadyUsed(PromoCode $code): self
    {
        return new self(sprintf('Vous avez déjà utilisé le code « %s » : un code ne sert qu\'une fois par client.', $code));
    }
}
