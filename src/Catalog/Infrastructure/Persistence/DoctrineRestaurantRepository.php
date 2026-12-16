<?php

namespace App\Catalog\Infrastructure\Persistence;

use App\Catalog\Domain\Restaurant;
use App\Catalog\Domain\RestaurantRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Adaptateur Doctrine du port RestaurantRepository.
 *
 * @extends ServiceEntityRepository<Restaurant>
 */
final class DoctrineRestaurantRepository extends ServiceEntityRepository implements RestaurantRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Restaurant::class);
    }

    public function save(Restaurant $restaurant): void
    {
        $this->getEntityManager()->persist($restaurant);
        $this->getEntityManager()->flush();
    }

    public function ofId(int $id): ?Restaurant
    {
        return $this->find($id);
    }

    public function open(): array
    {
        return $this->findBy(['open' => true], ['name' => 'ASC']);
    }

    public function all(): array
    {
        return $this->findBy([], ['name' => 'ASC']);
    }
}
