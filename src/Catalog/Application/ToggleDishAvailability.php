<?php

namespace App\Catalog\Application;

use App\Catalog\Domain\Dish;
use App\Catalog\Domain\DishRepository;

/** Cas d'usage « Masquer / proposer un plat » (rupture, annexe B). */
final class ToggleDishAvailability
{
    public function __construct(private readonly DishRepository $dishes)
    {
    }

    public function __invoke(Dish $dish): void
    {
        $dish->isAvailable() ? $dish->hide() : $dish->show();
        $this->dishes->save($dish);
    }
}
