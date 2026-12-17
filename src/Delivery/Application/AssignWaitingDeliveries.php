<?php

namespace App\Delivery\Application;

use App\Delivery\Domain\DeliveryRepository;

/** Les courses restées sans livreur sont attribuées dès qu'un livreur se libère, la plus ancienne d'abord. */
final class AssignWaitingDeliveries
{
    public function __construct(
        private readonly DeliveryRepository $deliveries,
        private readonly AssignCourier $assignCourier,
    ) {
    }

    public function __invoke(): void
    {
        foreach ($this->deliveries->waitingForCourier() as $deliveryId) {
            if (!($this->assignCourier)($deliveryId)) {
                return;
            }
        }
    }
}
