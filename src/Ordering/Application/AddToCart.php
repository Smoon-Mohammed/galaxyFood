<?php

namespace App\Ordering\Application;

use App\Catalog\Domain\Product;
use App\Ordering\Domain\CartBelongsToAnotherRestaurant;
use App\Ordering\Domain\CartRepository;
use App\Ordering\Domain\ProductCannotBeOrdered;

/** Cas d'usage « Ajouter au panier ». */
final class AddToCart
{
    public function __construct(private readonly CartRepository $carts)
    {
    }

    /** @throws ProductCannotBeOrdered|CartBelongsToAnotherRestaurant */
    public function __invoke(Product $product, int $quantity): void
    {
        $restaurant = $product->getRestaurant();
        if (!$restaurant->isOpen() || !$product->isAvailable()) {
            throw new ProductCannotBeOrdered($product->getName());
        }

        $cart = $this->carts->get();
        $cart->add((int) $restaurant->getId(), (int) $product->getId(), max(1, $quantity));
        $this->carts->save($cart);
    }
}
