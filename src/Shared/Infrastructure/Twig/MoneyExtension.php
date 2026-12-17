<?php

namespace App\Shared\Infrastructure\Twig;

use App\Shared\Domain\Money;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/** Filtre Twig « money » : un Money de 1050 centimes → « 10,50 € ». */
final class MoneyExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [new TwigFilter('money', fn (Money $amount): string => $amount->format())];
    }
}
