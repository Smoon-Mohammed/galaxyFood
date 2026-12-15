<?php

namespace App\Entity;

use App\Ordering\OrderRefused;
use App\Repository\OrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/**
 * Commande : une date et une liste de lignes (annexe D).
 * Elle ne se modifie plus une fois passée (annexe E).
 */
#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: 'customer_order')]
#[ORM\Index(name: 'idx_order_placed_at', columns: ['placed_at'])]
class Order
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private User $customer;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private Restaurant $restaurant;

    #[ORM\Column]
    private \DateTimeImmutable $placedAt;

    /** @var Collection<int, OrderLine> */
    #[ORM\OneToMany(targetEntity: OrderLine::class, mappedBy: 'order', cascade: ['persist'])]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $lines;

    /** Montant des produits en centimes, figé au moment de la commande. */
    #[ORM\Column]
    private int $total;

    private function __construct(User $customer, Restaurant $restaurant, \DateTimeImmutable $placedAt)
    {
        $this->customer = $customer;
        $this->restaurant = $restaurant;
        $this->placedAt = $placedAt;
        $this->lines = new ArrayCollection();
        $this->total = 0;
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
            $order->lines->add(new OrderLine($order, $product, $quantity, $product->getPrice()));
        }

        $order->total = array_sum(array_map(fn (OrderLine $l) => $l->getLineTotal(), $order->lines->toArray()));

        if ($order->total < $restaurant->getMinimumOrderAmount()) {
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
    public function getTotal(): int
    {
        return $this->total;
    }

    public function belongsTo(?User $customer): bool
    {
        return null !== $customer && $this->customer === $customer;
    }
}
