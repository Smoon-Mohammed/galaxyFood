<?php

namespace App\Delivery\Application;

use App\Delivery\Domain\Courier;
use App\Delivery\Domain\Delivery;
use App\Delivery\Domain\DeliveryRefused;
use App\Delivery\Domain\DeliveryRepository;
use App\Ordering\Application\RecordMealPickedUp;
use App\Ordering\Domain\OrderActionRefused;
use App\Shared\Application\Transaction;

/** Cas d'usage « Récupérer le repas ». La commande décide d'abord : annulée, elle refuse et rien ne change. */
final class PickUpMeal
{
    public function __construct(
        private readonly DeliveryRepository $deliveries,
        private readonly RecordMealPickedUp $recordMealPickedUp,
        private readonly Transaction $transaction,
    ) {
    }

    /** @throws DeliveryRefused|OrderActionRefused */
    public function __invoke(Delivery $delivery, Courier $courier): void
    {
        $this->transaction->run(function () use ($delivery, $courier): void {
            ($this->recordMealPickedUp)($delivery->getOrderId());
            $delivery = $this->deliveries->lock((int) $delivery->getId());
            $delivery->pickUpMeal($courier);
            $this->deliveries->save($delivery);
        });
    }
}
