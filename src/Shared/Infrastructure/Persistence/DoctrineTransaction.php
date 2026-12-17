<?php

namespace App\Shared\Infrastructure\Persistence;

use App\Shared\Application\Transaction;
use Doctrine\ORM\EntityManagerInterface;

/** Adaptateur Doctrine du port Transaction. */
final class DoctrineTransaction implements Transaction
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function run(callable $operation): mixed
    {
        return $this->entityManager->wrapInTransaction($operation);
    }
}
