<?php

namespace App\Delivery\Infrastructure\Persistence;

use App\Delivery\Domain\Courier;
use App\Delivery\Domain\Delivery;
use App\Delivery\Domain\DeliveryRepository;
use App\Delivery\Domain\DeliveryStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Adaptateur Doctrine du port DeliveryRepository.
 *
 * @extends ServiceEntityRepository<Delivery>
 */
final class DoctrineDeliveryRepository extends ServiceEntityRepository implements DeliveryRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Delivery::class);
    }

    public function save(Delivery $delivery): void
    {
        $this->getEntityManager()->persist($delivery);
        $this->getEntityManager()->flush();
    }

    public function lock(int $deliveryId): Delivery
    {
        return $this->find($deliveryId, LockMode::PESSIMISTIC_WRITE) ?? throw new \DomainException("Cette course n'existe pas.");
    }

    public function ofOrder(int $orderId): ?Delivery
    {
        return $this->findOneBy(['orderId' => $orderId]);
    }

    public function waitingForCourier(): array
    {
        return array_map(intval(...), $this->createQueryBuilder('d')
            ->select('d.id')
            ->where('d.status = :waiting')
            ->setParameter('waiting', DeliveryStatus::WaitingForCourier)
            ->orderBy('d.requestedAt')
            ->addOrderBy('d.id')
            ->getQuery()
            ->getSingleColumnResult());
    }

    public function ofCourier(Courier $courier): array
    {
        return $this->findBy(['courier' => $courier], ['assignedAt' => 'DESC', 'id' => 'DESC']);
    }
}
