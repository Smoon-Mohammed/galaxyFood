<?php

namespace App\Ordering\Application;

use App\Catalog\Domain\Dish;
use App\Catalog\Domain\DishRepository;
use App\Catalog\Domain\RestaurantRepository;
use App\Ordering\Domain\CartRepository;
use App\Ordering\Domain\OrderAmounts;
use App\Promotion\Domain\PromotionRepository;
use App\Shared\Domain\Money;

/**
 * Cas d'usage « Voir mon panier » : relie les identifiants du panier aux plats de la carte.
 * Un plat supprimé de la base est ignoré.
 */
final class ViewCart
{
    public function __construct(
        private readonly CartRepository $carts,
        private readonly RestaurantRepository $restaurants,
        private readonly DishRepository $dishes,
        private readonly PromotionRepository $promotions,
    ) {
    }

    public function __invoke(): CartView
    {
        $cart = $this->carts->get();
        $restaurant = null === $cart->getRestaurantId() ? null : $this->restaurants->ofId($cart->getRestaurantId());
        $quantities = $cart->getQuantities();

        $items = [];
        $dishesAmount = Money::zero();
        foreach ($this->dishes->ofIds(array_keys($quantities)) as $dish) {
            $quantity = $quantities[$dish->getId()];
            $items[] = [$dish, $quantity];
            $dishesAmount = $dishesAmount->add($dish->getPrice()->times($quantity));
        }

        $missing = $restaurant?->getMinimumOrderAmount()->minusDownToZero($dishesAmount) ?? Money::zero();

        $promotion = null === $cart->getPromoCode() ? null : $this->promotions->ofCode($cart->getPromoCode());

        return new CartView($restaurant, $items, OrderAmounts::calculate($dishesAmount, $promotion), $missing, $promotion);
    }
}
