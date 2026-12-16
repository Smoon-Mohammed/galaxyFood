<?php

namespace App\Ordering\Infrastructure\Persistence;

use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;
use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Adaptateur Doctrine du port OrderRepository.
 *
 * @extends ServiceEntityRepository<Order>
 */
final class DoctrineOrderRepository extends ServiceEntityRepository implements OrderRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Order::class);
    }

    public function save(Order $order): void
    {
        $this->getEntityManager()->persist($order);
        $this->getEntityManager()->flush();
    }

    public function forCustomer(User $customer): array
    {
        return $this->findBy(['customer' => $customer], ['placedAt' => 'DESC']);
    }

    public function forRestaurant(Restaurant $restaurant): array
    {
        return $this->findBy(['restaurant' => $restaurant], ['placedAt' => 'DESC']);
    }

    public function all(): array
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
