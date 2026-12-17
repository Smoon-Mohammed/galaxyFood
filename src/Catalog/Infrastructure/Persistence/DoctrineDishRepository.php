<?php

namespace App\Catalog\Infrastructure\Persistence;

use App\Catalog\Domain\Dish;
use App\Catalog\Domain\DishRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Adaptateur Doctrine du port DishRepository.
 *
 * @extends ServiceEntityRepository<Dish>
 */
final class DoctrineDishRepository extends ServiceEntityRepository implements DishRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Dish::class);
    }

    public function save(Dish $dish): void
    {
        $this->getEntityManager()->persist($dish);
        $this->getEntityManager()->flush();
    }

    public function ofIds(array $ids): array
    {
        return [] === $ids ? [] : $this->findBy(['id' => $ids]);
    }
}
