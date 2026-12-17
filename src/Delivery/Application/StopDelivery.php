<?php

namespace App\Delivery\Application;

use App\Delivery\Domain\DeliveryRepository;
use App\Shared\Application\Transaction;
use Psr\Clock\ClockInterface;

/** Cas d'usage automatique « Arrêter la course » : la commande est annulée, le livreur ne se déplace pas (E4). */
final class StopDelivery
{
    public function __construct(
        private readonly DeliveryRepository $deliveries,
        private readonly Transaction $transaction,
        private readonly ClockInterface $clock,
    ) {
    }

    public function __invoke(int $orderId): void
    {
        $this->transaction->run(function () use ($orderId): void {
            $delivery = $this->deliveries->ofOrder($orderId);
            // Une commande annulée avant d'être acceptée n'a pas de course.
            if (null === $delivery) {
                return;
            }
            $delivery = $this->deliveries->lock((int) $delivery->getId());
            $delivery->stop($this->clock->now());
            $this->deliveries->save($delivery);
        });
    }
}
