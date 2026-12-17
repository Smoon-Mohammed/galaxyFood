<?php

namespace App\Identity\Domain;

/**
 * Value object : un email toujours valide et toujours écrit de la même façon (atelier 3, exercice 2).
 * Refusé : vide, mal formé, trop long. Remis en forme sans rien demander : espaces autour et majuscules.
 * Deux écritures du même email désignent donc le même compte.
 */
final class Email implements \Stringable
{
    private const MAX_LENGTH = 180;

    private readonly string $value;

    private function __construct(string $value)
    {
        $value = mb_strtolower(trim($value));
        if (mb_strlen($value) > self::MAX_LENGTH || !filter_var($value, \FILTER_VALIDATE_EMAIL)) {
            throw new \DomainException("Cet email n'est pas valide.");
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
