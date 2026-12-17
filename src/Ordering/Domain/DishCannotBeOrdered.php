<?php

namespace App\Ordering\Domain;

/** Règle : on n'ajoute au panier qu'un plat proposé par un restaurant ouvert. */
final class DishCannotBeOrdered extends \DomainException
{
    public function __construct(string $dish)
    {
        parent::__construct(sprintf('« %s » ne peut pas être commandé pour le moment.', $dish));
    }
}
