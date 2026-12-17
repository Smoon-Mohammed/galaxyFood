<?php

namespace App\Ordering\Domain;

use App\Promotion\Domain\Promotion;
use App\Shared\Domain\Money;

/**
 * Value object : les montants d'une commande. Le mot « total » est banni (atelier 2) : chaque montant a son nom.
 * Le panier et la commande passent tous les deux par ce calcul : le client paie exactement ce qu'il a vu.
 */
final class OrderAmounts
{
    /** Frais de livraison, en centimes (R13). */
    private const DELIVERY_FEE = 299;

    private function __construct(
        public readonly Money $dishesAmount,
        public readonly Money $discount,
        public readonly Money $deliveryFee,
    ) {
    }

    /** Un seul code par commande (R14d), qui ne touche jamais la livraison (R14b). */
    public static function calculate(Money $dishesAmount, ?Promotion $promotion): self
    {
        return new self(
            $dishesAmount,
            $promotion?->discountOn($dishesAmount) ?? Money::zero(),
            Money::fromCents(self::DELIVERY_FEE),
        );
    }

    /** Les montants figés d'une commande déjà passée. */
    public static function frozen(Money $dishesAmount, Money $discount, Money $deliveryFee): self
    {
        return new self($dishesAmount, $discount, $deliveryFee);
    }

    /** Ce que paie le client : montant des plats − réduction + frais de livraison. */
    public function amountPaid(): Money
    {
        return $this->dishesAmount->minusDownToZero($this->discount)->add($this->deliveryFee);
    }
}
