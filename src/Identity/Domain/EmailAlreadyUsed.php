<?php

namespace App\Identity\Domain;

/** Règle : un email ne sert qu'à un seul compte. */
final class EmailAlreadyUsed extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Un compte existe déjà avec cet email.');
    }
}
