<?php

namespace App\Ordering\Application;

use App\Ordering\Domain\OrderActionRefused;
use App\Ordering\Domain\OrderRepository;
use App\Shared\Application\Transaction;
use Psr\Clock\ClockInterface;

/** Le livreur dit avoir livré : la commande ne l'enregistre que si le repas a été récupéré (E10). */
final class RecordDelivery
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly Transaction $transaction,
        private readonly ClockInterface $clock,
    ) {
    }

    /** @throws OrderActionRefused */
    public function __invoke(int $orderId): void
    {
        $this->transaction->run(function () use ($orderId): void {
            $order = $this->orders->lock($orderId);
            $order->deliver($this->clock->now());
            $this->orders->save($order);
        });
    }
}
