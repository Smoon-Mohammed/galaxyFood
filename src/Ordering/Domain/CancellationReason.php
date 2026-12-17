<?php

namespace App\Ordering\Domain;

/** Pourquoi le client annule. Il doit choisir un de ces trois motifs (mois 7). */
enum CancellationReason: string
{
    case WaitTooLong = 'attente_trop_longue';
    case MistakeInOrder = 'erreur_commande';
    case Other = 'autre_raison';

    public function label(): string
    {
        return match ($this) {
            self::WaitTooLong => 'Attente trop longue',
            self::MistakeInOrder => 'Erreur dans ma commande',
            self::Other => 'Autre raison',
        };
    }
}
