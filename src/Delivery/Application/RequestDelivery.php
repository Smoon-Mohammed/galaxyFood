<?php

namespace App\Delivery\Application;

use App\Delivery\Domain\Delivery;
use App\Delivery\Domain\DeliveryRepository;
use Psr\Clock\ClockInterface;

/** Cas d'usage automatique : quand une commande est acceptée, une course est créée et un livreur cherché. */
final class RequestDelivery
{
    public function __construct(
        private readonly DeliveryRepository $deliveries,
        private readonly AssignCourier $assignCourier,
        private readonly ClockInterface $clock,
    ) {
    }

    public function __invoke(int $orderId): void
    {
        $delivery = Delivery::request($orderId, $this->clock->now());
        $this->deliveries->save($delivery);
        ($this->assignCourier)((int) $delivery->getId());
    }
}
