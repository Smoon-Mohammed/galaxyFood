<?php

namespace App\Identity\Domain;

/**
 * Jeton de connexion de l'application mobile : il remplace la session du site.
 * Seule son empreinte est gardée : la base ne permet pas de retrouver les jetons.
 */
class AccessToken
{
    /** Durée de vie : 30 jours (à confirmer avec le produit). */
    private const LIFETIME = 'P30D';

    private ?int $id = null;

    private string $hash;

    private User $account;

    private \DateTimeImmutable $expiresAt;

    public function __construct(User $account, string $secret, \DateTimeImmutable $now)
    {
        if (!$account->isCustomer()) {
            throw new \DomainException("L'application mobile est réservée aux clients.");
        }
        $this->account = $account;
        $this->hash = self::hash($secret);
        $this->expiresAt = $now->add(new \DateInterval(self::LIFETIME));
    }

    public static function hash(string $secret): string
    {
        return hash('sha256', $secret);
    }

    public function isExpired(\DateTimeImmutable $now): bool
    {
        return $now >= $this->expiresAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getHash(): string
    {
        return $this->hash;
    }

    public function getAccount(): User
    {
        return $this->account;
    }

    public function getExpiresAt(): \DateTimeImmutable
    {
        return $this->expiresAt;
    }
}
