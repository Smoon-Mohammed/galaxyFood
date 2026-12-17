<?php

namespace App\Delivery\Infrastructure\Event;

use App\Delivery\Application\StopDelivery;
use App\Ordering\Domain\OrderCancelled;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/** Réaction du contexte Livraison : quand une commande est annulée, sa course s'arrête (E4). */
#[AsEventListener]
final class WhenOrderCancelled
{
    public function __construct(private readonly StopDelivery $stopDelivery)
    {
    }

    public function __invoke(OrderCancelled $event): void
    {
        ($this->stopDelivery)($event->orderId);
    }
}
