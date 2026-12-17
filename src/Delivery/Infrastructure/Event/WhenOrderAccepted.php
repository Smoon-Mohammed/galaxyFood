<?php

namespace App\Delivery\Infrastructure\Event;

use App\Delivery\Application\RequestDelivery;
use App\Ordering\Domain\OrderAccepted;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/** Le livreur est cherché après l'acceptation, jamais avant (E1) : c'est l'erreur du samedi soir. */
#[AsEventListener]
final class WhenOrderAccepted
{
    public function __construct(private readonly RequestDelivery $requestDelivery)
    {
    }

    public function __invoke(OrderAccepted $event): void
    {
        ($this->requestDelivery)($event->orderId);
    }
}
