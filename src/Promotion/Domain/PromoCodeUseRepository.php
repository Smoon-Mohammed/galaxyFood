<?php

namespace App\Promotion\Domain;

/** Port : qui a déjà utilisé quel code. */
interface PromoCodeUseRepository
{
    /** @throws PromoCodeRefused si ce client a déjà utilisé ce code */
    public function save(PromoCodeUse $use): void;

    /** Le code utilisé pour cette commande, s'il y en a un, redevient utilisable. */
    public function forgetOrder(int $orderId): void;

    public function hasUsed(int $customerId, PromoCode $code): bool;
}
