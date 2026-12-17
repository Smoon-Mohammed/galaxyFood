<?php

namespace App\Ordering\Domain;

/**
 * Port : où vit le panier. La session pour le site, la requête pour l'application mobile
 * (Ordering/Infrastructure/Session) : le domaine n'a pas à le savoir.
 */
interface CartRepository
{
    public function get(): Cart;

    public function save(Cart $cart): void;
}
