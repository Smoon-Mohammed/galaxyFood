<?php

namespace App\Ordering\Domain;

use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;

/** Port : retrouver et enregistrer des commandes. */
interface OrderRepository
{
    public function save(Order $order): void;

    public function ofId(int $orderId): ?Order;

    /**
     * Relit la commande et la réserve jusqu'à la fin de la transaction : si deux actions arrivent au même instant,
     * la seconde voit le résultat de la première et la commande peut la refuser.
     */
    public function lock(int $orderId): Order;

    /** Les commandes sans réponse passées à cet instant ou avant. @return list<int> leurs identifiants */
    public function unansweredSince(\DateTimeImmutable $limit): array;

    /** Le client ne voit que ses commandes (retour P9). @return list<Order> */
    public function forCustomer(User $customer): array;

    /** Le restaurateur ne voit que les commandes de son restaurant (C 5.2). @return list<Order> */
    public function forRestaurant(Restaurant $restaurant): array;

    /** Le responsable des opérations voit toutes les commandes (annexe E). @return list<Order> */
    public function all(): array;
}
