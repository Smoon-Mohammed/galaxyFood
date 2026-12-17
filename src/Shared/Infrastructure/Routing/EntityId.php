<?php

namespace App\Shared\Infrastructure\Routing;

/**
 * Forme d'un identifiant dans une adresse : un entier positif qui tient dans une colonne INT.
 * « 12abc » ou un nombre démesuré donnent une page 404, jamais un autre produit ni une erreur 500.
 */
final class EntityId
{
    public const PATTERN = '[1-9]\d{0,8}';
}
