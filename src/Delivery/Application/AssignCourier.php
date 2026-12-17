<?php

namespace App\Delivery\Application;

use App\Delivery\Domain\CourierRepository;
use App\Delivery\Domain\DeliveryRepository;
use App\Shared\Application\Transaction;
use Psr\Clock\ClockInterface;

/** Cas d'usage automatique « Attribuer un livreur » : un livreur disponible prend la course (R17). */
final class AssignCourier
{
    public function __construct(
        private readonly DeliveryRepository $deliveries,
        private readonly CourierRepository $couriers,
        private readonly Transaction $transaction,
        private readonly ClockInterface $clock,
    ) {
    }

    /** @return bool faux si aucun livreur n'est disponible : la course attend */
    public function __invoke(int $deliveryId): bool
    {
        return $this->transaction->run(function () use ($deliveryId): bool {
            $delivery = $this->deliveries->lock($deliveryId);
            if (!$delivery->isWaitingForCourier()) {
                return true;
            }
            foreach ($this->couriers->available() as $courierId) {
                $courier = $this->couriers->lock($courierId);
                // Une autre course a pu le prendre entre la recherche et le verrou.
                if ($courier->isAvailable()) {
                    $delivery->assignTo($courier, $this->clock->now());
                    $this->deliveries->save($delivery);

                    return true;
                }
            }

            return false;
        });
    }
}
