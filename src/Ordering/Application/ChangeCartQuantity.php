<?php

namespace App\Ordering\Application;

use App\Ordering\Domain\CartRepository;

/** Cas d'usage « Changer une quantité » : 0 retire le plat (retour testeur P18). */
final class ChangeCartQuantity
{
    public function __construct(private readonly CartRepository $carts)
    {
    }

    public function __invoke(int $dishId, int $quantity): void
    {
        $cart = $this->carts->get();
        $cart->changeQuantity($dishId, $quantity);
        $this->carts->save($cart);
    }
}
