<?php

namespace App\Catalog\Domain;

/** Port : retrouver et enregistrer des restaurants. Implémenté avec Doctrine dans l'infrastructure. */
interface RestaurantRepository
{
    public function save(Restaurant $restaurant): void;

    public function ofId(int $id): ?Restaurant;

    /** Seuls les restaurants ouverts sont montrés aux clients (annexe A, retour P3). @return list<Restaurant> */
    public function open(): array;

    /** @return list<Restaurant> */
    public function all(): array;
}
