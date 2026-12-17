<?php

namespace App\Promotion\Application;

use App\Promotion\Domain\PromoCodeUseRepository;

/** Cas d'usage « Rendre le code promo » : le client peut le réutiliser (samedi soir, message M1). */
final class GivePromoCodeBack
{
    public function __construct(private readonly PromoCodeUseRepository $uses)
    {
    }

    public function __invoke(int $orderId): void
    {
        $this->uses->forgetOrder($orderId);
    }
}
