<?php

namespace App\Ordering\Infrastructure\Persistence;

use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;
use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderRepository;
use App\Ordering\Domain\OrderStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\DBAL\Types\Types;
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

    public function ofId(int $orderId): ?Order
    {
        return $this->find($orderId);
    }

    public function lock(int $orderId): Order
    {
        return $this->find($orderId, LockMode::PESSIMISTIC_WRITE) ?? throw new \DomainException("Cette commande n'existe pas.");
    }

    public function unansweredSince(\DateTimeImmutable $limit): array
    {
        return array_map(intval(...), $this->createQueryBuilder('o')
            ->select('o.id')
            ->where('o.status = :placed')
            ->andWhere('o.placedAt <= :limit')
            ->setParameter('placed', OrderStatus::Placed)
            ->setParameter('limit', $limit, Types::DATETIME_IMMUTABLE)
            ->orderBy('o.placedAt')
            ->getQuery()
            ->getSingleColumnResult());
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
