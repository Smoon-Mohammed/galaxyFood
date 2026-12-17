<?php

namespace App\Promotion\Infrastructure\Event;

use App\Ordering\Domain\OrderCancelled;
use App\Promotion\Application\GivePromoCodeBack;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/** Réaction du contexte Promotion : le code est rendu si le restaurant n'avait pas encore accepté (E7, mois 7). */
#[AsEventListener]
final class WhenOrderCancelled
{
    public function __construct(private readonly GivePromoCodeBack $givePromoCodeBack)
    {
    }

    public function __invoke(OrderCancelled $event): void
    {
        if (!$event->afterAcceptance) {
            ($this->givePromoCodeBack)($event->orderId);
        }
    }
}
