<?php

namespace App\Ordering\Domain;

/** La commande refuse un changement que son statut ne permet pas. Le message est montré à la personne. */
final class OrderActionRefused extends \DomainException
{
    public static function tooLateToAccept(): self
    {
        return new self('Trop tard : le délai de 3 minutes est dépassé, la commande est annulée et le client remboursé. Ne la préparez pas.');
    }

    public static function alreadyAccepted(): self
    {
        return new self('Cette commande est déjà acceptée.');
    }

    public static function notExpiredYet(): self
    {
        return new self('Le restaurant a encore le temps de répondre.');
    }
}
