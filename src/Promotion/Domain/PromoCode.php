<?php

namespace App\Promotion\Domain;

/**
 * Value object : le code saisi par le client, par exemple « PIZZA5 » (atelier 3, exercice 2).
 * Refusé : vide, trop court, trop long, ou avec autre chose que des lettres et des chiffres.
 * Remis en forme sans rien demander : espaces et minuscules (« pizza 5 » devient « PIZZA5 »).
 */
final class PromoCode implements \Stringable
{
    private readonly string $value;

    private function __construct(string $value)
    {
        $value = mb_strtoupper((string) preg_replace('/\s+/u', '', $value));
        if (1 !== preg_match('/^[A-Z0-9]{3,20}$/D', $value)) {
            throw new \DomainException('Un code promo contient de 3 à 20 lettres ou chiffres.');
        }
        $this->value = $value;
    }

    public static function fromString(string $value): self
    {
        return new self($value);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
