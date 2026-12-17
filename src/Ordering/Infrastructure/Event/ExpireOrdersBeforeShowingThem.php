<?php

namespace App\Ordering\Infrastructure\Event;

use App\Ordering\Application\ExpireUnansweredOrders;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ControllerEvent;

/**
 * Le serveur pédagogique n'a pas de tâche planifiée : avant d'afficher des commandes, on annule celles
 * dont le délai est dépassé. Personne ne voit donc jamais une commande en attente depuis plus de 3 minutes.
 */
#[AsEventListener]
final class ExpireOrdersBeforeShowingThem
{
    private const ROUTES = '/^(customer_order|restaurateur_(dashboard|order)|admin_order|app_cart|api_(order|cart))/';

    public function __construct(private readonly ExpireUnansweredOrders $expireOrders)
    {
    }

    public function __invoke(ControllerEvent $event): void
    {
        if ($event->isMainRequest() && preg_match(self::ROUTES, $event->getRequest()->attributes->getString('_route'))) {
            ($this->expireOrders)();
        }
    }
}
