<?php

namespace App\Ordering\Application;

use App\Ordering\Domain\CartRepository;

/** Cas d'usage « Vider le panier ». */
final class ClearCart
{
    public function __construct(private readonly CartRepository $carts)
    {
    }

    public function __invoke(): void
    {
        $cart = $this->carts->get();
        $cart->clear();
        $this->carts->save($cart);
    }
}
