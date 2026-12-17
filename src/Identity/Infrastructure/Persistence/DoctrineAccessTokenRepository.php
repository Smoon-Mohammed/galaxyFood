<?php

namespace App\Identity\Infrastructure\Persistence;

use App\Identity\Domain\AccessToken;
use App\Identity\Domain\AccessTokenRepository;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Adaptateur Doctrine du port AccessTokenRepository.
 *
 * @extends ServiceEntityRepository<AccessToken>
 */
final class DoctrineAccessTokenRepository extends ServiceEntityRepository implements AccessTokenRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AccessToken::class);
    }

    public function save(AccessToken $token): void
    {
        $this->getEntityManager()->persist($token);
        $this->getEntityManager()->flush();
    }

    public function ofSecret(string $secret): ?AccessToken
    {
        return $this->findOneBy(['hash' => AccessToken::hash($secret)]);
    }

    public function remove(AccessToken $token): void
    {
        $this->getEntityManager()->remove($token);
        $this->getEntityManager()->flush();
    }

    public function removeExpired(\DateTimeImmutable $now): void
    {
        $this->createQueryBuilder('t')
            ->delete()
            ->where('t.expiresAt <= :now')
            ->setParameter('now', $now, Types::DATETIME_IMMUTABLE)
            ->getQuery()
            ->execute();
    }
}
