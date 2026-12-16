<?php

namespace App\Identity\Domain;

/**
 * Port : ce dont le domaine a besoin pour retrouver et enregistrer des comptes.
 * L'implémentation (Doctrine) est dans Identity/Infrastructure/Persistence.
 */
interface UserRepository
{
    public function save(User $user): void;

    public function ofEmail(string $email): ?User;
}
