<?php

namespace App\Ordering\Domain;

/** Événement : une commande a été annulée. */
final class OrderCancelled
{
    public function __construct(
        public readonly int $orderId,
        public readonly CancellationCause $cause,
        /** Le restaurant avait-il déjà accepté ? Les conséquences ne sont pas les mêmes (mois 7). */
        public readonly bool $afterAcceptance,
    ) {
    }
}
