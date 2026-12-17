<?php

namespace App\Ordering\Application;

use App\Catalog\Domain\Dish;
use App\Ordering\Domain\CartBelongsToAnotherRestaurant;
use App\Ordering\Domain\CartRepository;
use App\Ordering\Domain\DishCannotBeOrdered;

/** Cas d'usage « Ajouter au panier ». */
final class AddToCart
{
    public function __construct(private readonly CartRepository $carts)
    {
    }

    /** @throws DishCannotBeOrdered|CartBelongsToAnotherRestaurant */
    public function __invoke(Dish $dish, int $quantity): void
    {
        $restaurant = $dish->getRestaurant();
        if (!$restaurant->isOpen() || !$dish->isAvailable()) {
            throw new DishCannotBeOrdered($dish->getName());
        }

        $cart = $this->carts->get();
        $cart->add((int) $restaurant->getId(), (int) $dish->getId(), max(1, $quantity));
        $this->carts->save($cart);
    }
}
