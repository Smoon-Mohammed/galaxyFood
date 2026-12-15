<?php

namespace App\Repository;

use App\Entity\Order;
use App\Entity\Restaurant;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Order> */
class OrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Order::class);
    }

    /** Le client ne voit que ses commandes (retour P9). @return list<Order> */
    public function findForCustomer(User $customer): array
    {
        return $this->findBy(['customer' => $customer], ['placedAt' => 'DESC']);
    }

    /** Le restaurateur ne voit que les commandes de son restaurant (C 5.2). @return list<Order> */
    public function findForRestaurant(Restaurant $restaurant): array
    {
        return $this->findBy(['restaurant' => $restaurant], ['placedAt' => 'DESC']);
    }

    /** Le responsable des opérations voit toutes les commandes (annexe E). @return list<Order> */
    public function findAllLatestFirst(): array
    {
        return $this->createQueryBuilder('o')
            ->addSelect('r', 'c')
            ->join('o.restaurant', 'r')
            ->join('o.customer', 'c')
            ->orderBy('o.placedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
