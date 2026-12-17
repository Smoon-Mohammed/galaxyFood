<?php

namespace App\Ordering\Application;

use App\Catalog\Domain\Dish;
use App\Catalog\Domain\Restaurant;
use App\Ordering\Domain\OrderAmounts;
use App\Promotion\Domain\Promotion;
use App\Shared\Domain\Money;

/** Ce que le client voit de son panier : le restaurant, les plats, les montants et ce qu'il manque. */
final class CartView
{
    /** @param list<array{0: Dish, 1: int}> $items plat et quantité */
    public function __construct(
        public readonly ?Restaurant $restaurant,
        public readonly array $items,
        public readonly OrderAmounts $amounts,
        public readonly Money $missing,
        public readonly ?Promotion $promotion = null,
    ) {
    }

    public function isEmpty(): bool
    {
        return null === $this->restaurant || [] === $this->items;
    }
}
