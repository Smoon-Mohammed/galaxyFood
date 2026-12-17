<?php

namespace App\Ordering\Domain;

/** Événement : le restaurant a accepté la commande. C'est lui, et lui seul, qui déclenche la recherche d'un livreur. */
final class OrderAccepted
{
    public function __construct(public readonly int $orderId)
    {
    }
}
