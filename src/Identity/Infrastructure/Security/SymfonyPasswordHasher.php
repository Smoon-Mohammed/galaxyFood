<?php

namespace App\Identity\Infrastructure\Security;

use App\Identity\Application\PasswordHasher;
use App\Identity\Domain\User;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Adaptateur : branche le port PasswordHasher sur le hacheur de Symfony (security.yaml). */
final class SymfonyPasswordHasher implements PasswordHasher
{
    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public function hash(User $user, string $plainPassword): string
    {
        return $this->hasher->hashPassword($user, $plainPassword);
    }
}
