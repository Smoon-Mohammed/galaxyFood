<?php

namespace App\Ordering\Domain;

/** Ce qui a provoqué l'annulation. Le restaurant ne peut pas refuser (R16c) : il n'y a pas de cause « refusée ». */
enum CancellationCause: string
{
    /** Commande expirée : pas de réponse du restaurant dans le délai d'acceptation (R16b). */
    case Expired = 'expiree';

    /** Le client a changé d'avis avant que le repas soit récupéré (mois 7). */
    case ByCustomer = 'client';

    public function label(): string
    {
        return match ($this) {
            self::Expired => "le restaurant n'a pas répondu dans les 3 minutes",
            self::ByCustomer => 'à la demande du client',
        };
    }
}
