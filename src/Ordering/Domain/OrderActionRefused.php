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

    public static function cancelled(): self
    {
        return new self('Cette commande est annulée : elle ne peut plus être livrée.');
    }

    public static function notAcceptedYet(): self
    {
        return new self("Le restaurant n'a pas encore accepté cette commande.");
    }

    public static function alreadyPickedUp(): self
    {
        return new self('Le repas de cette commande a déjà été récupéré.');
    }

    public static function notPickedUpYet(): self
    {
        return new self("Le repas de cette commande n'a pas encore été récupéré.");
    }

    public static function alreadyDelivered(): self
    {
        return new self('Cette commande est déjà livrée.');
    }

    public static function cancelledByCustomer(): self
    {
        return new self('Le client a annulé cette commande. Ne la préparez pas.');
    }

    public static function alreadyCancelled(): self
    {
        return new self('Cette commande est déjà annulée.');
    }

    public static function tooLateToCancel(): self
    {
        return new self('Trop tard : le livreur a déjà récupéré votre repas, la commande ne peut plus être annulée.');
    }

    public static function refundHasChanged(): self
    {
        return new self("Votre commande n'a pas été annulée : entre-temps, le remboursement prévu a changé. Vérifiez le nouveau montant avant de confirmer.");
    }

    public static function notExpiredYet(): self
    {
        return new self('Le restaurant a encore le temps de répondre.');
    }
}
