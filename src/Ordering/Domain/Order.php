<?php

namespace App\Ordering\Domain;

use App\Catalog\Domain\Dish;
use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;
use App\Promotion\Domain\PromoCode;
use App\Promotion\Domain\Promotion;
use App\Shared\Domain\Money;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * Commande : une date et une liste de lignes (annexe D).
 * Elle ne se modifie plus une fois passée (annexe E).
 * C'est la racine de l'agrégat : on ne crée une ligne qu'à travers Order::place().
 * Mapping Doctrine : Ordering/Infrastructure/Persistence/Mapping/Order.orm.xml.
 */
class Order
{
    private ?int $id = null;

    private User $customer;

    private Restaurant $restaurant;

    private \DateTimeImmutable $placedAt;

    /** @var Collection<int, OrderLine> */
    private Collection $lines;

    /** Montant des plats, figé au moment de la commande. */
    private Money $dishesAmount;

    /** Réduction du code promo, figée elle aussi. Payée par FoodGalaxy, pas par le restaurant. */
    private Money $discount;

    private Money $deliveryFee;

    private ?PromoCode $promoCode;

    private function __construct(User $customer, Restaurant $restaurant, ?PromoCode $promoCode, \DateTimeImmutable $placedAt)
    {
        $this->customer = $customer;
        $this->restaurant = $restaurant;
        $this->promoCode = $promoCode;
        $this->placedAt = $placedAt;
        $this->lines = new ArrayCollection();
        $this->freeze(OrderAmounts::calculate(Money::zero(), null));
    }

    private function freeze(OrderAmounts $amounts): void
    {
        $this->dishesAmount = $amounts->dishesAmount;
        $this->discount = $amounts->discount;
        $this->deliveryFee = $amounts->deliveryFee;
    }

    /**
     * Passer commande. Toutes les règles des mois 1 et 2 sont vérifiées ici.
     * Le paiement est considéré comme fait (annexe A : « faites comme si c'était payé »).
     *
     * @param list<array{0: Dish, 1: int}> $items plat et quantité
     *
     * @throws OrderRefused
     */
    public static function place(User $customer, Restaurant $restaurant, array $items, ?Promotion $promotion = null, ?\DateTimeImmutable $placedAt = null): self
    {
        if (!$customer->isCustomer()) {
            throw OrderRefused::notACustomer();
        }
        if (!$restaurant->isOpen()) {
            throw OrderRefused::restaurantClosed($restaurant->getName());
        }
        if ([] === $items) {
            throw OrderRefused::emptyCart();
        }

        $order = new self($customer, $restaurant, $promotion?->getCode(), $placedAt ?? new \DateTimeImmutable());
        $dishesAmount = Money::zero();
        foreach ($items as [$dish, $quantity]) {
            if ($dish->getRestaurant() !== $restaurant) {
                throw OrderRefused::dishFromAnotherRestaurant($dish->getName());
            }
            if (!$dish->isAvailable()) {
                throw OrderRefused::dishUnavailable($dish->getName());
            }
            if ($quantity < 1) {
                throw OrderRefused::invalidQuantity($dish->getName());
            }
            // Le prix unitaire est celui du jour de la commande (C 3.2, annexe D).
            $line = new OrderLine($order, $dish, $quantity, $dish->getPrice());
            $order->lines->add($line);
            $dishesAmount = $dishesAmount->add($line->getAmount());
        }

        // Le minimum porte sur les plats, avant la réduction et sans la livraison (R8).
        if ($dishesAmount->isLessThan($restaurant->getMinimumOrderAmount())) {
            throw OrderRefused::belowMinimum($restaurant->getMinimumOrderAmount(), $dishesAmount);
        }
        $order->freeze(OrderAmounts::calculate($dishesAmount, $promotion));

        return $order;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCustomer(): User
    {
        return $this->customer;
    }

    public function getRestaurant(): Restaurant
    {
        return $this->restaurant;
    }

    public function getPlacedAt(): \DateTimeImmutable
    {
        return $this->placedAt;
    }

    /** @return Collection<int, OrderLine> */
    public function getLines(): Collection
    {
        return $this->lines;
    }

    /** Ce que vaut la commande pour le restaurant : somme des lignes, quantité × prix unitaire (annexe D). */
    public function getDishesAmount(): Money
    {
        return $this->dishesAmount;
    }

    /** Les montants figés le jour de la commande, dont ce que le client a payé. */
    public function getAmounts(): OrderAmounts
    {
        return OrderAmounts::frozen($this->dishesAmount, $this->discount, $this->deliveryFee);
    }

    public function getPromoCode(): ?PromoCode
    {
        return $this->promoCode;
    }

    public function belongsTo(?User $customer): bool
    {
        return null !== $customer && $this->customer === $customer;
    }
}
