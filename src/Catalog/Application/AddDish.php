<?php

namespace App\Catalog\Application;

use App\Catalog\Domain\MenuSection;
use App\Catalog\Domain\Dish;
use App\Catalog\Domain\DishRepository;
use App\Catalog\Domain\Restaurant;
use App\Shared\Domain\Money;

/** Cas d'usage « Ajouter un plat à ma carte ». */
final class AddDish
{
    public function __construct(private readonly DishRepository $dishes)
    {
    }

    public function __invoke(Restaurant $restaurant, DishData $data): Dish
    {
        $dish = new Dish($restaurant, (string) $data->name, Money::fromCents((int) $data->price), $data->section ?? MenuSection::Main, (string) $data->description);
        $this->dishes->save($dish);

        return $dish;
    }
}
