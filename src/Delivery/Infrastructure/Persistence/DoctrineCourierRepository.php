<?php

namespace App\Delivery\Infrastructure\Persistence;

use App\Delivery\Domain\Courier;
use App\Delivery\Domain\CourierRepository;
use App\Delivery\Domain\CourierStatus;
use App\Identity\Domain\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Adaptateur Doctrine du port CourierRepository.
 *
 * @extends ServiceEntityRepository<Courier>
 */
final class DoctrineCourierRepository extends ServiceEntityRepository implements CourierRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Courier::class);
    }

    public function save(Courier $courier): void
    {
        $this->getEntityManager()->persist($courier);
        $this->getEntityManager()->flush();
    }

    public function lock(int $courierId): Courier
    {
        return $this->find($courierId, LockMode::PESSIMISTIC_WRITE) ?? throw new \DomainException("Ce livreur n'existe pas.");
    }

    public function ofAccount(User $account): ?Courier
    {
        return $this->findOneBy(['account' => $account]);
    }

    public function available(): array
    {
        return array_map(intval(...), $this->createQueryBuilder('c')
            ->select('c.id')
            ->where('c.status = :available')
            ->setParameter('available', CourierStatus::Available)
            ->orderBy('c.availableSince')
            ->addOrderBy('c.id')
            ->getQuery()
            ->getSingleColumnResult());
    }

    public function all(): array
    {
        return $this->createQueryBuilder('c')
            ->addSelect('a')
            ->join('c.account', 'a')
            ->orderBy('a.lastName')
            ->addOrderBy('a.firstName')
            ->getQuery()
            ->getResult();
    }
}
