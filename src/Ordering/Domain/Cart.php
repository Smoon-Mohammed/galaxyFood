<?php

namespace App\Ordering\Domain;

/**
 * Panier du client : sélection de produits d'un seul restaurant qui n'est pas encore une commande.
 * Il vit dans la session : rien n'est écrit en base avant « Passer commande ».
 */
final class Cart
{
    private ?int $restaurantId = null;

    /** @var array<int, int> identifiant produit => quantité */
    private array $quantities = [];

    /** @param array{restaurantId?: ?int, quantities?: array<int, int>} $data */
    public static function fromArray(array $data): self
    {
        $cart = new self();
        $cart->restaurantId = $data['restaurantId'] ?? null;
        foreach ($data['quantities'] ?? [] as $productId => $quantity) {
            if ((int) $quantity > 0) {
                $cart->quantities[(int) $productId] = (int) $quantity;
            }
        }
        if ([] === $cart->quantities) {
            $cart->restaurantId = null;
        }

        return $cart;
    }

    /** @return array{restaurantId: ?int, quantities: array<int, int>} */
    public function toArray(): array
    {
        return ['restaurantId' => $this->restaurantId, 'quantities' => $this->quantities];
    }

    /**
     * Un panier, c'est un seul restaurant (annexe A).
     *
     * @throws CartBelongsToAnotherRestaurant
     */
    public function add(int $restaurantId, int $productId, int $quantity = 1): void
    {
        if ($quantity < 1) {
            return;
        }
        if (null !== $this->restaurantId && $this->restaurantId !== $restaurantId) {
            throw new CartBelongsToAnotherRestaurant();
        }
        $this->restaurantId = $restaurantId;
        $this->quantities[$productId] = ($this->quantities[$productId] ?? 0) + $quantity;
    }

    /** Mettre 0 retire le produit du panier (retour testeur P18). */
    public function changeQuantity(int $productId, int $quantity): void
    {
        if (!isset($this->quantities[$productId])) {
            return;
        }
        if ($quantity <= 0) {
            $this->remove($productId);

            return;
        }
        $this->quantities[$productId] = $quantity;
    }

    public function remove(int $productId): void
    {
        unset($this->quantities[$productId]);
        if ([] === $this->quantities) {
            $this->restaurantId = null;
        }
    }

    public function clear(): void
    {
        $this->quantities = [];
        $this->restaurantId = null;
    }

    public function isEmpty(): bool
    {
        return [] === $this->quantities;
    }

    public function getRestaurantId(): ?int
    {
        return $this->restaurantId;
    }

    /** @return array<int, int> */
    public function getQuantities(): array
    {
        return $this->quantities;
    }

    public function countItems(): int
    {
        return array_sum($this->quantities);
    }
}
