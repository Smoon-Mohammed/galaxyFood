<?php

namespace App\Ordering\Domain;

/** Règle : on n'ajoute au panier qu'un produit proposé par un restaurant ouvert. */
final class ProductCannotBeOrdered extends \DomainException
{
    public function __construct(string $product)
    {
        parent::__construct(sprintf('« %s » ne peut pas être commandé pour le moment.', $product));
    }
}
