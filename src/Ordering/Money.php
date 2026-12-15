<?php

namespace App\Ordering;

/**
 * Les montants sont stockés en centimes (entiers) : « juste au centime, ou faux » (annexe D).
 */
final class Money
{
    public static function format(int $cents): string
    {
        return number_format($cents / 100, 2, ',', ' ').' €';
    }
}
