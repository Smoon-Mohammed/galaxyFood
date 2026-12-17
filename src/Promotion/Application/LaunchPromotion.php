<?php

namespace App\Promotion\Application;

use App\Promotion\Domain\PromoCode;
use App\Promotion\Domain\Promotion;
use App\Promotion\Domain\PromotionRepository;
use App\Shared\Domain\Money;

/** Cas d'usage « Lancer une promotion » (marketing). */
final class LaunchPromotion
{
    public function __construct(private readonly PromotionRepository $promotions)
    {
    }

    /** @throws \DomainException */
    public function __invoke(string $code, Money $amount): Promotion
    {
        $promotion = new Promotion(PromoCode::fromString($code), $amount);
        if (null !== $this->promotions->ofCode($promotion->getCode())) {
            throw new \DomainException(sprintf('Le code « %s » existe déjà.', $promotion->getCode()));
        }
        $this->promotions->save($promotion);

        return $promotion;
    }
}
