<?php

namespace App\Ordering\Domain;

use App\Catalog\Domain\Product;
use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;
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

    /** Montant des produits, figé au moment de la commande. */
    private Money $total;

    private function __construct(User $customer, Restaurant $restaurant, \DateTimeImmutable $placedAt)
    {
        $this->customer = $customer;
        $this->restaurant = $restaurant;
        $this->placedAt = $placedAt;
        $this->lines = new ArrayCollection();
        $this->total = Money::zero();
    }

    /**
     * Passer commande. Toutes les règles du mois 1 sont vérifiées ici.
     * Le paiement est considéré comme fait (annexe A : « faites comme si c'était payé »).
     *
     * @param list<array{0: Product, 1: int}> $items produit et quantité
     *
     * @throws OrderRefused
     */
    public static function place(User $customer, Restaurant $restaurant, array $items, ?\DateTimeImmutable $placedAt = null): self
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

        $order = new self($customer, $restaurant, $placedAt ?? new \DateTimeImmutable());
        foreach ($items as [$product, $quantity]) {
            if ($product->getRestaurant() !== $restaurant) {
                throw OrderRefused::productFromAnotherRestaurant($product->getName());
            }
            if (!$product->isAvailable()) {
                throw OrderRefused::productUnavailable($product->getName());
            }
            if ($quantity < 1) {
                throw OrderRefused::invalidQuantity($product->getName());
            }
            // Le prix unitaire est celui du jour de la commande (C 3.2, annexe D).
            $line = new OrderLine($order, $product, $quantity, $product->getPrice());
            $order->lines->add($line);
            $order->total = $order->total->add($line->getLineTotal());
        }

        if ($order->total->isLessThan($restaurant->getMinimumOrderAmount())) {
            throw OrderRefused::belowMinimum($restaurant->getMinimumOrderAmount(), $order->total);
        }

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

    /** Somme des lignes, quantité × prix unitaire, rien de plus pour l'instant (annexe D). */
    public function getTotal(): Money
    {
        return $this->total;
    }

    public function belongsTo(?User $customer): bool
    {
        return null !== $customer && $this->customer === $customer;
    }
}
