<?php

namespace App\Ordering\Application;

use App\Ordering\Domain\CartRepository;

/** Cas d'usage « Changer une quantité » : 0 retire le produit (retour testeur P18). */
final class ChangeCartQuantity
{
    public function __construct(private readonly CartRepository $carts)
    {
    }

    public function __invoke(int $productId, int $quantity): void
    {
        $cart = $this->carts->get();
        $cart->changeQuantity($productId, $quantity);
        $this->carts->save($cart);
    }
}
