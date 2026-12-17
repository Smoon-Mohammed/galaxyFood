<?php

namespace App\Delivery\Application;

use App\Delivery\Domain\Courier;
use App\Delivery\Domain\Delivery;
use App\Delivery\Domain\DeliveryRefused;
use App\Delivery\Domain\DeliveryRepository;
use App\Ordering\Application\RecordDelivery;
use App\Ordering\Domain\OrderActionRefused;
use App\Shared\Application\Transaction;
use Psr\Clock\ClockInterface;

/** Cas d'usage « Déclarer la livraison » (R18). Le livreur propose, la commande décide (E10). */
final class CompleteDelivery
{
    public function __construct(
        private readonly DeliveryRepository $deliveries,
        private readonly RecordDelivery $recordDelivery,
        private readonly Transaction $transaction,
        private readonly ClockInterface $clock,
    ) {
    }

    /** @throws DeliveryRefused|OrderActionRefused */
    public function __invoke(Delivery $delivery, Courier $courier): void
    {
        $this->transaction->run(function () use ($delivery, $courier): void {
            ($this->recordDelivery)($delivery->getOrderId());
            $delivery = $this->deliveries->lock((int) $delivery->getId());
            $delivery->complete($courier, $this->clock->now());
            $this->deliveries->save($delivery);
        });
    }
}
