<?php

namespace App\Catalog\Application;

use App\Catalog\Domain\Restaurant;
use App\Catalog\Domain\RestaurantRepository;
use App\Shared\Domain\Money;

/** Cas d'usage « Créer un restaurant » : il naît fermé, sans restaurateur (annexes B et E). */
final class CreateRestaurant
{
    public function __construct(private readonly RestaurantRepository $restaurants)
    {
    }

    public function __invoke(RestaurantData $data): Restaurant
    {
        $restaurant = new Restaurant((string) $data->name, (string) $data->address, (string) $data->cuisineType, Money::fromCents((int) $data->minimumOrderAmount));
        $this->restaurants->save($restaurant);

        return $restaurant;
    }
}
