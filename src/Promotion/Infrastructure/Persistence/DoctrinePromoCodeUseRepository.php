<?php

namespace App\Promotion\Infrastructure\Persistence;

use App\Promotion\Domain\PromoCode;
use App\Promotion\Domain\PromoCodeRefused;
use App\Promotion\Domain\PromoCodeUse;
use App\Promotion\Domain\PromoCodeUseRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Adaptateur Doctrine du port PromoCodeUseRepository.
 *
 * @extends ServiceEntityRepository<PromoCodeUse>
 */
final class DoctrinePromoCodeUseRepository extends ServiceEntityRepository implements PromoCodeUseRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PromoCodeUse::class);
    }

    /** La base tranche si le même client passe deux commandes au même instant avec le même code. */
    public function save(PromoCodeUse $use): void
    {
        try {
            $this->getEntityManager()->persist($use);
            $this->getEntityManager()->flush();
        } catch (UniqueConstraintViolationException) {
            throw PromoCodeRefused::alreadyUsed($use->getCode());
        }
    }

    public function forgetOrder(int $orderId): void
    {
        $use = $this->findOneBy(['orderId' => $orderId]);
        if (null !== $use) {
            $this->getEntityManager()->remove($use);
            $this->getEntityManager()->flush();
        }
    }

    public function hasUsed(int $customerId, PromoCode $code): bool
    {
        return $this->count(['customerId' => $customerId, 'code' => $code]) > 0;
    }
}
