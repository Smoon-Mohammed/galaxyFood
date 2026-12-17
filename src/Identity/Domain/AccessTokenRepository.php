<?php

namespace App\Identity\Domain;

/** Port : les connexions ouvertes depuis l'application mobile. */
interface AccessTokenRepository
{
    public function save(AccessToken $token): void;

    public function ofSecret(string $secret): ?AccessToken;

    public function remove(AccessToken $token): void;

    public function removeExpired(\DateTimeImmutable $now): void;
}
