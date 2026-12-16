<?php

namespace App\Shared\Domain;

/**
 * Les montants sont stockés en centimes (entiers) : « juste au centime, ou faux » (annexe D).
 * Partagé par tous les contextes : le catalogue (prix de carte) comme la commande (montant des plats).
 */
final class Money
{
    public static function format(int $cents): string
    {
        return number_format($cents / 100, 2, ',', ' ').' €';
    }
}
