<?php

namespace App\Repository;

use App\Entity\Restaurant;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Restaurant> */
class RestaurantRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Restaurant::class);
    }

    /** Seuls les restaurants ouverts sont montrés aux clients (annexe A, retour P3). @return list<Restaurant> */
    public function findOpen(): array
    {
        return $this->findBy(['open' => true], ['name' => 'ASC']);
    }
}
