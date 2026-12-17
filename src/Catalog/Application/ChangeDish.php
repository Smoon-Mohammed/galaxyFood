<?php

namespace App\Catalog\Application;

use App\Catalog\Domain\MenuSection;
use App\Catalog\Domain\Dish;
use App\Catalog\Domain\DishRepository;
use App\Shared\Domain\Money;

/** Cas d'usage « Modifier un plat » : un nouveau prix ne touche pas les commandes passées (C 3.2). */
final class ChangeDish
{
    public function __construct(private readonly DishRepository $dishes)
    {
    }

    public function __invoke(Dish $dish, DishData $data): void
    {
        $dish->rename((string) $data->name);
        $dish->describe((string) $data->description);
        $dish->changePrice(Money::fromCents((int) $data->price));
        $dish->moveTo($data->section ?? MenuSection::Main);
        $this->dishes->save($dish);
    }
}
