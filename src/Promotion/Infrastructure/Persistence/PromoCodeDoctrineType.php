<?php

namespace App\Promotion\Infrastructure\Persistence;

use App\Promotion\Domain\PromoCode;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/** Type Doctrine « promo_code » : le domaine manipule un PromoCode, la base garde une colonne VARCHAR. */
final class PromoCodeDoctrineType extends Type
{
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getStringTypeDeclarationSQL($column);
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?PromoCode
    {
        return null === $value ? null : PromoCode::fromString((string) $value);
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        return null === $value ? null : (string) $value;
    }

    public function getName(): string
    {
        return 'promo_code';
    }
}
