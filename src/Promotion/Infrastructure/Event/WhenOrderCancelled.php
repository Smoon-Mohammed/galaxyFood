<?php

namespace App\Promotion\Infrastructure\Event;

use App\Ordering\Domain\OrderCancelled;
use App\Promotion\Application\GivePromoCodeBack;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/** Réaction du contexte Promotion : quand une commande est annulée, le code promo est rendu au client. */
#[AsEventListener]
final class WhenOrderCancelled
{
    public function __construct(private readonly GivePromoCodeBack $givePromoCodeBack)
    {
    }

    public function __invoke(OrderCancelled $event): void
    {
        ($this->givePromoCodeBack)($event->orderId);
    }
}
