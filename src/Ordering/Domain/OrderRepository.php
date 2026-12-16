<?php

namespace App\Ordering\Domain;

use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;

/** Port : retrouver et enregistrer des commandes. */
interface OrderRepository
{
    public function save(Order $order): void;

    /** Le client ne voit que ses commandes (retour P9). @return list<Order> */
    public function forCustomer(User $customer): array;

    /** Le restaurateur ne voit que les commandes de son restaurant (C 5.2). @return list<Order> */
    public function forRestaurant(Restaurant $restaurant): array;

    /** Le responsable des opérations voit toutes les commandes (annexe E). @return list<Order> */
    public function all(): array;
}
