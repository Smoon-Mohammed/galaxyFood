<?php

namespace App\Ordering\Application;

use App\Catalog\Domain\Dish;
use App\Catalog\Domain\Restaurant;
use App\Shared\Domain\Money;

/** Ce que le client voit de son panier : le restaurant, les plats, le montant des plats et ce qu'il manque. */
final class CartView
{
    /** @param list<array{0: Dish, 1: int}> $items plat et quantité */
    public function __construct(
        public readonly ?Restaurant $restaurant,
        public readonly array $items,
        public readonly Money $dishesAmount,
        public readonly Money $missing,
    ) {
    }

    public function isEmpty(): bool
    {
        return null === $this->restaurant || [] === $this->items;
    }
}
