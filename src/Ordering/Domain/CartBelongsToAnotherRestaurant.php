<?php

namespace App\Ordering\Domain;

final class CartBelongsToAnotherRestaurant extends \DomainException
{
    public function __construct()
    {
        parent::__construct("Votre panier contient déjà les produits d'un autre restaurant. Un panier ne contient qu'un seul restaurant : videz-le ou terminez d'abord cette commande.");
    }
}
