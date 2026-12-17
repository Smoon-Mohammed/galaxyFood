<?php

namespace App\Promotion\Domain;

use App\Shared\Domain\Money;

/**
 * Racine d'agrégat : une opération du marketing, un code qui retire un montant fixe en euros (R14a).
 * Mapping Doctrine : Promotion/Infrastructure/Persistence/Mapping/Promotion.orm.xml.
 */
class Promotion
{
    private ?int $id = null;
    private PromoCode $code;
    private Money $amount;

    public function __construct(PromoCode $code, Money $amount)
    {
        if ($amount->isZero()) {
            throw new \DomainException('Une promotion doit retirer un montant supérieur à zéro.');
        }
        $this->code = $code;
        $this->amount = $amount;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): PromoCode
    {
        return $this->code;
    }

    public function getAmount(): Money
    {
        return $this->amount;
    }

    /**
     * La réduction se calcule sur les plats, jamais sur la livraison (R14b).
     * Au pire, les plats sont gratuits (R14c).
     */
    public function discountOn(Money $dishesAmount): Money
    {
        return $dishesAmount->isLessThan($this->amount) ? $dishesAmount : $this->amount;
    }
}
