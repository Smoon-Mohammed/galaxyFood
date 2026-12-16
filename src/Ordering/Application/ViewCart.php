<?php

namespace App\Ordering\Application;

use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductRepository;
use App\Catalog\Domain\RestaurantRepository;
use App\Ordering\Domain\CartRepository;

/**
 * Cas d'usage « Voir mon panier » : relie les identifiants du panier aux produits de la carte.
 * Un produit supprimé de la base est ignoré.
 */
final class ViewCart
{
    public function __construct(
        private readonly CartRepository $carts,
        private readonly RestaurantRepository $restaurants,
        private readonly ProductRepository $products,
    ) {
    }

    public function __invoke(): CartView
    {
        $cart = $this->carts->get();
        $restaurant = null === $cart->getRestaurantId() ? null : $this->restaurants->ofId($cart->getRestaurantId());
        $quantities = $cart->getQuantities();

        $items = [];
        foreach ($this->products->ofIds(array_keys($quantities)) as $product) {
            $items[] = [$product, $quantities[$product->getId()]];
        }

        $total = array_sum(array_map(fn (array $i): int => $i[0]->getPrice() * $i[1], $items));
        $missing = null === $restaurant ? 0 : max(0, $restaurant->getMinimumOrderAmount() - $total);

        return new CartView($restaurant, $items, $total, $missing);
    }
}
