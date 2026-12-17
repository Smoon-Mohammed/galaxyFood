<?php

namespace App\Promotion\Domain;

/** Port : retrouver et enregistrer des promotions. */
interface PromotionRepository
{
    public function save(Promotion $promotion): void;

    public function ofCode(PromoCode $code): ?Promotion;
}
