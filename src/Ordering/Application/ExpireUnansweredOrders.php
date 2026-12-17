<?php

namespace App\Ordering\Application;

use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderRepository;
use App\Shared\Application\EventPublisher;
use App\Shared\Application\Transaction;
use Psr\Clock\ClockInterface;

/** Cas d'usage automatique : « quand 3 minutes passent sans acceptation », la commande est annulée (R16b). */
final class ExpireUnansweredOrders
{
    public function __construct(
        private readonly OrderRepository $orders,
        private readonly Transaction $transaction,
        private readonly EventPublisher $events,
        private readonly ClockInterface $clock,
    ) {
    }

    /** @return int nombre de commandes annulées */
    public function __invoke(): int
    {
        $now = $this->clock->now();
        $expired = 0;
        foreach ($this->orders->unansweredSince(Order::acceptanceLimit($now)) as $orderId) {
            $this->transaction->run(function () use ($orderId, $now, &$expired): void {
                $order = $this->orders->lock($orderId);
                // Le restaurant a pu accepter entre la recherche et le verrou : la commande décide.
                if (!$order->isExpired($now)) {
                    return;
                }
                $order->expire($now);
                $this->orders->save($order);
                $this->events->publish($order->releaseEvents());
                ++$expired;
            });
        }

        return $expired;
    }
}
