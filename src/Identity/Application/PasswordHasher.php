<?php

namespace App\Identity\Application;

use App\Identity\Domain\User;

/**
 * Port : hacher un mot de passe. Le cas d'usage ne sait pas comment (bcrypt, argon…) :
 * c'est l'infrastructure qui branche le hacheur de Symfony (Identity/Infrastructure/Security).
 */
interface PasswordHasher
{
    public function hash(User $user, string $plainPassword): string;
}
