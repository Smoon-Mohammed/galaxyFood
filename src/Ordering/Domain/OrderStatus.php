<?php

namespace App\Ordering\Domain;

/** Où en est la commande. Seule la commande change son statut (atelier 2, 3.5). */
enum OrderStatus: string
{
    case Placed = 'passee';
    case Accepted = 'acceptee';
    case PickedUp = 'recuperee';
    case Delivered = 'livree';
    case Cancelled = 'annulee';

    public function label(): string
    {
        return match ($this) {
            self::Placed => 'en attente du restaurant',
            self::Accepted => 'acceptée',
            self::PickedUp => 'repas récupéré',
            self::Delivered => 'livrée',
            self::Cancelled => 'annulée',
        };
    }
}
