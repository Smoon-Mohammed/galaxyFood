<?php

namespace App\Identity\Infrastructure\Persistence;

use App\Identity\Domain\Email;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/** Type Doctrine « email » : le domaine manipule un Email, la base garde une colonne VARCHAR. */
final class EmailDoctrineType extends Type
{
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getStringTypeDeclarationSQL($column);
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?Email
    {
        return null === $value ? null : Email::fromString((string) $value);
    }

    /** La connexion (Symfony) cherche avec le texte saisi, qui peut être mal formé : il ne trouvera rien. */
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        return null === $value ? null : mb_strtolower(trim((string) $value));
    }

    public function getName(): string
    {
        return 'email';
    }
}
