<?php

namespace App\Ordering\Domain;

/**
 * Port : où vit le panier. Aujourd'hui la session (Ordering/Infrastructure/Session),
 * demain peut-être la base pour l'application mobile : le domaine n'aura pas à changer.
 */
interface CartRepository
{
    public function get(): Cart;

    public function save(Cart $cart): void;
}
