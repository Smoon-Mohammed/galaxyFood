<?php

namespace App\Ordering\Application;

use App\Ordering\Domain\CancellationReason;
use App\Ordering\Domain\OrderActionRefused;
use App\Ordering\Domain\OrderRepository;
use App\Shared\Application\EventPublisher;
use App\Shared\Application\Transaction;
use App\Shared\Domain\Money;
use Psr\Clock\ClockInterface;

/**
 * Cas d'usage « Annuler ma commande ». La commande décide, puis l'annonce :
 * Promotion rend le code si besoin, Livraison arrête la course et dédommage le livreur.
 */
final class CancelOrder
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly Transaction $transaction,
        private readonly EventPublisher $events,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * @param Money $announcedRefund le remboursement que le client a vu avant de confirmer
     *
     * @throws OrderActionRefused
     */
    public function __invoke(int $orderId, CancellationReason $reason, Money $announcedRefund): void
    {
        $this->transaction->run(function () use ($orderId, $reason, $announcedRefund): void {
            $order = $this->orders->lock($orderId);
            $order->cancelByCustomer($reason, $announcedRefund, $this->clock->now());
            $this->orders->save($order);
            $this->events->publish($order->releaseEvents());
        });
    }
}
