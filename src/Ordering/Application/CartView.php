<?php

namespace App\Ordering\Application;

use App\Catalog\Domain\Product;
use App\Catalog\Domain\Restaurant;
use App\Shared\Domain\Money;

/** Ce que le client voit de son panier : le restaurant, les produits, le total et ce qu'il manque. */
final class CartView
{
    /** @param list<array{0: Product, 1: int}> $items produit et quantité */
    public function __construct(
        public readonly ?Restaurant $restaurant,
        public readonly array $items,
        public readonly Money $total,
        public readonly Money $missing,
    ) {
    }

    public function isEmpty(): bool
    {
        return null === $this->restaurant || [] === $this->items;
    }
}
