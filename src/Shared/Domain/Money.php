<?php

namespace App\Shared\Domain;

/**
 * Value object : un montant en euros, stocké en centimes (entiers) : « juste au centime, ou faux » (annexe D).
 *
 * Deux montants égaux sont échangeables (atelier 3, exercice 1) : il n'a pas d'identité et ne change jamais,
 * chaque calcul renvoie un nouveau montant. Un montant négatif n'existe pas (exercice 2) : il est refusé ici,
 * une fois pour toutes, et non dans chaque formulaire.
 */
final class Money
{
    private function __construct(private readonly int $cents)
    {
        if ($cents < 0) {
            throw new \DomainException('Un montant ne peut pas être négatif.');
        }
    }

    public static function fromCents(int $cents): self
    {
        return new self($cents);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function cents(): int
    {
        return $this->cents;
    }

    public function add(self $other): self
    {
        return new self($this->cents + $other->cents);
    }

    /** Ce qui reste une fois l'autre montant retiré, au pire zéro. */
    public function minusDownToZero(self $other): self
    {
        return new self(max(0, $this->cents - $other->cents));
    }

    public function times(int $quantity): self
    {
        return new self($this->cents * $quantity);
    }

    public function isZero(): bool
    {
        return 0 === $this->cents;
    }

    public function isLessThan(self $other): bool
    {
        return $this->cents < $other->cents;
    }

    public function equals(self $other): bool
    {
        return $this->cents === $other->cents;
    }

    /** 1050 → « 10,50 € ». */
    public function format(): string
    {
        return number_format($this->cents / 100, 2, ',', ' ').' €';
    }
}
