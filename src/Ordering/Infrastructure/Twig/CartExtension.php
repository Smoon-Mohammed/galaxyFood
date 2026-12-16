<?php

namespace App\Ordering\Infrastructure\Twig;

use App\Ordering\Domain\CartRepository;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** Fonction Twig « cart_count » : le nombre d'articles affiché dans le menu. */
final class CartExtension extends AbstractExtension
{
    public function __construct(private readonly CartRepository $carts)
    {
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('cart_count', fn (): int => $this->carts->get()->countItems())];
    }
}
