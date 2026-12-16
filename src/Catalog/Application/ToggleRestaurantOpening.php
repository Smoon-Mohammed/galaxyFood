<?php

namespace App\Catalog\Application;

use App\Catalog\Domain\Restaurant;
use App\Catalog\Domain\RestaurantRepository;

/** Cas d'usage « Ouvrir / fermer mon restaurant » : c'est le restaurateur qui décide (annexe B). */
final class ToggleRestaurantOpening
{
    public function __construct(private readonly RestaurantRepository $restaurants)
    {
    }

    public function __invoke(Restaurant $restaurant): void
    {
        $restaurant->isOpen() ? $restaurant->close() : $restaurant->open();
        $this->restaurants->save($restaurant);
    }
}
