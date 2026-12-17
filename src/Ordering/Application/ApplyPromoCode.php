<?php

namespace App\Ordering\Application;

use App\Identity\Domain\User;
use App\Ordering\Domain\CartRepository;
use App\Promotion\Domain\PromoCode;
use App\Promotion\Domain\PromoCodeRefused;
use App\Promotion\Domain\PromoCodeUseRepository;
use App\Promotion\Domain\PromotionRepository;

/** Cas d'usage « Appliquer un code promo » : un nouveau code remplace l'ancien, jamais deux à la fois (R14d). */
final class ApplyPromoCode
{
    public function __construct(
        private readonly CartRepository $carts,
        private readonly PromotionRepository $promotions,
        private readonly PromoCodeUseRepository $uses,
    ) {
    }

    /**
     * @param ?User $customer null tant que le visiteur n'est pas connecté : on revérifie au moment de commander
     *
     * @throws PromoCodeRefused|\DomainException
     */
    public function __invoke(string $typedCode, ?User $customer): PromoCode
    {
        $code = PromoCode::fromString($typedCode);
        if (null === $this->promotions->ofCode($code)) {
            throw PromoCodeRefused::unknown((string) $code);
        }
        if (null !== $customer?->getId() && $this->uses->hasUsed($customer->getId(), $code)) {
            throw PromoCodeRefused::alreadyUsed($code);
        }

        $cart = $this->carts->get();
        $cart->applyPromoCode($code);
        $this->carts->save($cart);

        return $code;
    }
}
