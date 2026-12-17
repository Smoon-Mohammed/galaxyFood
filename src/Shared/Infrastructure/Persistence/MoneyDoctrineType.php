<?php

namespace App\Shared\Infrastructure\Persistence;

use App\Shared\Domain\Money;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/** Type Doctrine « money » : le domaine manipule un Money, la base garde une colonne INT en centimes. */
final class MoneyDoctrineType extends Type
{
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getIntegerTypeDeclarationSQL($column);
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?Money
    {
        return null === $value ? null : Money::fromCents((int) $value);
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?int
    {
        return $value instanceof Money ? $value->cents() : $value;
    }

    public function getName(): string
    {
        return 'money';
    }
}
