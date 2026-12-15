<?php

namespace App\Twig;

use App\Ordering\CartStorage;
use App\Ordering\Money;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class AppExtension extends AbstractExtension
{
    public function __construct(private readonly CartStorage $cartStorage)
    {
    }

    public function getFilters(): array
    {
        return [new TwigFilter('money', [Money::class, 'format'])];
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('cart_count', fn (): int => $this->cartStorage->get()->countItems())];
    }
}
