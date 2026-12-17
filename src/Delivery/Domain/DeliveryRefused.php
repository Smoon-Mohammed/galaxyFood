<?php

namespace App\Delivery\Domain;

/** Le livreur demande quelque chose que sa course ne permet pas. Le message lui est montré. */
final class DeliveryRefused extends \DomainException
{
    public static function courierNotAvailable(): self
    {
        return new self("Ce livreur n'est pas disponible.");
    }

    public static function courierStillOnDelivery(): self
    {
        return new self('Terminez votre course avant de quitter le service.');
    }

    public static function alreadyAssigned(): self
    {
        return new self('Cette course a déjà un livreur.');
    }

    public static function notYourDelivery(): self
    {
        return new self("Cette course n'est pas la vôtre.");
    }

    public static function notToPickUp(): self
    {
        return new self("Il n'y a pas de repas à récupérer pour cette course.");
    }

    public static function mealNotPickedUp(): self
    {
        return new self("Vous devez d'abord récupérer le repas au restaurant.");
    }
}
