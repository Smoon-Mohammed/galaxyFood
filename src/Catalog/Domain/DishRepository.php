<?php

namespace App\Catalog\Domain;

/** Port : retrouver et enregistrer des plats de la carte. */
interface DishRepository
{
    public function save(Dish $dish): void;

    /**
     * @param list<int> $ids
     *
     * @return list<Dish>
     */
    public function ofIds(array $ids): array;
}
