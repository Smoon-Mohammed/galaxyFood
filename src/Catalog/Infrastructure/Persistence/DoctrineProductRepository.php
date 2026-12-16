<?php

namespace App\Catalog\Infrastructure\Persistence;

use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Adaptateur Doctrine du port ProductRepository.
 *
 * @extends ServiceEntityRepository<Product>
 */
final class DoctrineProductRepository extends ServiceEntityRepository implements ProductRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    public function save(Product $product): void
    {
        $this->getEntityManager()->persist($product);
        $this->getEntityManager()->flush();
    }

    public function ofIds(array $ids): array
    {
        return [] === $ids ? [] : $this->findBy(['id' => $ids]);
    }
}
