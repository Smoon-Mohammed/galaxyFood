<?php

namespace App\Promotion\Infrastructure\Persistence;

use App\Promotion\Domain\PromoCode;
use App\Promotion\Domain\Promotion;
use App\Promotion\Domain\PromotionRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Adaptateur Doctrine du port PromotionRepository.
 *
 * @extends ServiceEntityRepository<Promotion>
 */
final class DoctrinePromotionRepository extends ServiceEntityRepository implements PromotionRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Promotion::class);
    }

    public function save(Promotion $promotion): void
    {
        $this->getEntityManager()->persist($promotion);
        $this->getEntityManager()->flush();
    }

    public function ofCode(PromoCode $code): ?Promotion
    {
        return $this->findOneBy(['code' => $code]);
    }
}
