<?php

namespace App\Delivery\Infrastructure\Twig;

use App\Delivery\Domain\Delivery;
use App\Delivery\Domain\DeliveryRepository;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** {{ delivery_of(order.id) }} : la course d'une commande, pour les pages de suivi. */
final class DeliveryExtension extends AbstractExtension
{
    public function __construct(private readonly DeliveryRepository $deliveries)
    {
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('delivery_of', fn (int $orderId): ?Delivery => $this->deliveries->ofOrder($orderId))];
    }
}
