<?php

namespace App\Ordering\Domain;

use App\Promotion\Domain\PromoCode;

/**
 * Panier du client : sélection de plats d'un seul restaurant qui n'est pas encore une commande.
 * Il vit dans la session : rien n'est écrit en base avant « Passer commande ».
 */
final class Cart
{
    /** Au-delà, c'est une faute de frappe : le panier plafonne la quantité d'un même plat. */
    public const MAX_QUANTITY = 50;

    private ?int $restaurantId = null;

    /** @var array<int, int> identifiant plat => quantité */
    private array $quantities = [];

    /** Un seul code par commande (R14d). */
    private ?PromoCode $promoCode = null;

    /** @param array{restaurantId?: ?int, quantities?: array<int, int>, promoCode?: ?string} $data */
    public static function fromArray(array $data): self
    {
        $cart = new self();
        $cart->restaurantId = $data['restaurantId'] ?? null;
        foreach ($data['quantities'] ?? [] as $dishId => $quantity) {
            if ((int) $quantity > 0) {
                $cart->quantities[(int) $dishId] = min(self::MAX_QUANTITY, (int) $quantity);
            }
        }
        if ([] === $cart->quantities) {
            $cart->clear();
        } elseif (isset($data['promoCode'])) {
            $cart->promoCode = PromoCode::fromString($data['promoCode']);
        }

        return $cart;
    }

    /** @return array{restaurantId: ?int, quantities: array<int, int>, promoCode: ?string} */
    public function toArray(): array
    {
        return ['restaurantId' => $this->restaurantId, 'quantities' => $this->quantities, 'promoCode' => $this->promoCode?->__toString()];
    }

    /**
     * Un panier, c'est un seul restaurant (annexe A).
     *
     * @throws CartBelongsToAnotherRestaurant
     */
    public function add(int $restaurantId, int $dishId, int $quantity = 1): void
    {
        if ($quantity < 1) {
            return;
        }
        if (null !== $this->restaurantId && $this->restaurantId !== $restaurantId) {
            throw new CartBelongsToAnotherRestaurant();
        }
        $this->restaurantId = $restaurantId;
        $this->quantities[$dishId] = min(self::MAX_QUANTITY, ($this->quantities[$dishId] ?? 0) + min(self::MAX_QUANTITY, $quantity));
    }

    /** Mettre 0 retire le plat du panier (retour testeur P18). */
    public function changeQuantity(int $dishId, int $quantity): void
    {
        if (!isset($this->quantities[$dishId])) {
            return;
        }
        if ($quantity <= 0) {
            $this->remove($dishId);

            return;
        }
        $this->quantities[$dishId] = min(self::MAX_QUANTITY, $quantity);
    }

    public function remove(int $dishId): void
    {
        unset($this->quantities[$dishId]);
        if ([] === $this->quantities) {
            $this->clear();
        }
    }

    public function clear(): void
    {
        $this->quantities = [];
        $this->restaurantId = null;
        $this->promoCode = null;
    }

    /** Un nouveau code remplace le précédent (R14d). */
    public function applyPromoCode(PromoCode $code): void
    {
        if ($this->isEmpty()) {
            throw new \DomainException('Ajoutez un plat avant de saisir un code promo.');
        }
        $this->promoCode = $code;
    }

    public function removePromoCode(): void
    {
        $this->promoCode = null;
    }

    public function getPromoCode(): ?PromoCode
    {
        return $this->promoCode;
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
