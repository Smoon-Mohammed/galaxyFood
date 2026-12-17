<?php

namespace App\Delivery\Application;

use App\Delivery\Domain\Courier;
use App\Delivery\Domain\CourierRepository;
use App\Delivery\Domain\DeliveryRefused;
use App\Shared\Application\Transaction;
use Psr\Clock\ClockInterface;

/** Cas d'usage « Prendre ou quitter le service ». */
final class ToggleDuty
{
    public function __construct(
        private readonly CourierRepository $couriers,
        private readonly Transaction $transaction,
        private readonly ClockInterface $clock,
    ) {
    }

    /** @throws DeliveryRefused */
    public function __invoke(Courier $courier): void
    {
        $this->transaction->run(function () use ($courier): void {
            // Une course a pu lui être attribuée pendant qu'il cliquait : on relit avant de décider.
            $courier = $this->couriers->lock((int) $courier->getId());
            $courier->isOnDuty() ? $courier->goOffDuty() : $courier->goOnDuty($this->clock->now());
            $this->couriers->save($courier);
        });
    }
}
