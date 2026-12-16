<?php

namespace App\Catalog\Domain;

/**
 * Les quatre rubriques de la carte (annexe B : « Rien d'autre »).
 */
enum MenuSection: string
{
    case Starter = 'entree';
    case Main = 'plat';
    case Dessert = 'dessert';
    case Drink = 'boisson';

    public function label(): string
    {
        return match ($this) {
            self::Starter => 'Entrées',
            self::Main => 'Plats',
            self::Dessert => 'Desserts',
            self::Drink => 'Boissons',
        };
    }
}
