<?php

namespace App\Ordering\Application;

use App\Ordering\Domain\CartRepository;

/** Cas d'usage « Retirer le code promo » du panier. */
final class RemovePromoCode
{
    public function __construct(private readonly CartRepository $carts)
    {
    }

    public function __invoke(): void
    {
        $cart = $this->carts->get();
        $cart->removePromoCode();
        $this->carts->save($cart);
    }
}
