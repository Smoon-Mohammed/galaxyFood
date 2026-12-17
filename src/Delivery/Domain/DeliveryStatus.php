<?php

namespace App\Delivery\Domain;

/** Où en est la course. Ce n'est pas le statut de la commande : lui, seule la commande le change. */
enum DeliveryStatus: string
{
    case WaitingForCourier = 'en_attente';
    case Assigned = 'attribuee';
    case MealPickedUp = 'recuperee';
    case Completed = 'terminee';
    case Stopped = 'arretee';

    public function label(): string
    {
        return match ($this) {
            self::WaitingForCourier => "en attente d'un livreur",
            self::Assigned => 'à récupérer au restaurant',
            self::MealPickedUp => 'à livrer au client',
            self::Completed => 'terminée',
            self::Stopped => 'arrêtée : commande annulée',
        };
    }
}
