<?php

namespace App\Delivery\Domain;

/** Port : retrouver et enregistrer les courses. */
interface DeliveryRepository
{
    public function save(Delivery $delivery): void;

    /** Relit la course et la réserve jusqu'à la fin de la transaction. */
    public function lock(int $deliveryId): Delivery;

    public function ofOrder(int $orderId): ?Delivery;

    /** Les courses sans livreur, la plus ancienne en premier. @return list<int> identifiants */
    public function waitingForCourier(): array;

    /** Les courses du livreur, la plus récente en premier. @return list<Delivery> */
    public function ofCourier(Courier $courier): array;
}
