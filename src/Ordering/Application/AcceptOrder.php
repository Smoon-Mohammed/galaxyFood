<?php

namespace App\Ordering\Application;

use App\Ordering\Domain\OrderActionRefused;
use App\Ordering\Domain\OrderRepository;
use App\Shared\Application\EventPublisher;
use App\Shared\Application\Transaction;
use Psr\Clock\ClockInterface;

/** Cas d'usage « Accepter la commande » : le restaurant s'engage à la préparer (R16a). */
final class AcceptOrder
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly Transaction $transaction,
        private readonly EventPublisher $events,
        private readonly ClockInterface $clock,
    ) {
    }

    /** @throws OrderActionRefused */
    public function __invoke(int $orderId): void
    {
        $this->transaction->run(function () use ($orderId): void {
            $order = $this->orders->lock($orderId);
            $order->accept($this->clock->now());
            $this->orders->save($order);
            $this->events->publish($order->releaseEvents());
        });
    }
}
