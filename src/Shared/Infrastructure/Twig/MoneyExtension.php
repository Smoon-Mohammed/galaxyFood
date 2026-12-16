<?php

namespace App\Shared\Infrastructure\Twig;

use App\Shared\Domain\Money;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

/** Filtre Twig « money » : 1050 → « 10,50 € ». */
final class MoneyExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [new TwigFilter('money', [Money::class, 'format'])];
    }
}
