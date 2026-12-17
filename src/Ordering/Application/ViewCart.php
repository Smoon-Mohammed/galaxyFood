<?php

namespace App\Ordering\Application;

use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductRepository;
use App\Catalog\Domain\RestaurantRepository;
use App\Ordering\Domain\CartRepository;
use App\Shared\Domain\Money;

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
        $total = Money::zero();
        foreach ($this->products->ofIds(array_keys($quantities)) as $product) {
            $quantity = $quantities[$product->getId()];
            $items[] = [$product, $quantity];
            $total = $total->add($product->getPrice()->times($quantity));
        }

        $missing = $restaurant?->getMinimumOrderAmount()->minusDownToZero($total) ?? Money::zero();

        return new CartView($restaurant, $items, $total, $missing);
    }
}
