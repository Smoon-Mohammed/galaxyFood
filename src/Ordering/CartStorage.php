<?php

namespace App\Ordering;

use App\Entity\Product;
use App\Entity\Restaurant;
use App\Repository\ProductRepository;
use App\Repository\RestaurantRepository;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Lit et écrit le panier dans la session, et le relie aux produits de la carte.
 */
final class CartStorage
{
    private const SESSION_KEY = 'foodgalaxy_cart';

    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly RestaurantRepository $restaurants,
        private readonly ProductRepository $products,
    ) {
    }

    public function get(): Cart
    {
        return Cart::fromArray($this->requestStack->getSession()->get(self::SESSION_KEY, []));
    }

    public function save(Cart $cart): void
    {
        $this->requestStack->getSession()->set(self::SESSION_KEY, $cart->toArray());
    }

    public function getRestaurant(Cart $cart): ?Restaurant
    {
        return null === $cart->getRestaurantId() ? null : $this->restaurants->find($cart->getRestaurantId());
    }

    /**
     * Les produits du panier avec leur quantité. Un produit supprimé de la base est ignoré.
     *
     * @return list<array{0: Product, 1: int}>
     */
    public function getItems(Cart $cart): array
    {
        $quantities = $cart->getQuantities();
        if ([] === $quantities) {
            return [];
        }

        $items = [];
        foreach ($this->products->findBy(['id' => array_keys($quantities)]) as $product) {
            $items[] = [$product, $quantities[$product->getId()]];
        }

        return $items;
    }
}
