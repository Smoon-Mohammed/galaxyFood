<?php

namespace App\Catalog\Infrastructure\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * Fonction Twig « cuisine_look » : un pictogramme et une teinte par type de cuisine.
 * Le type de cuisine est un texte libre : on cherche un mot connu, sinon visuel neutre.
 */
final class CuisineExtension extends AbstractExtension
{
    private const LOOKS = [
        'pizz' => ['🍕', 'red'],
        'japon' => ['🍣', 'pink'],
        'bouchon' => ['🍷', 'red'],
        'végé' => ['🥗', 'green'],
        'burger' => ['🍔', 'amber'],
        'liban' => ['🧆', 'green'],
        'indien' => ['🍛', 'amber'],
        'mexic' => ['🌮', 'amber'],
        'thaï' => ['🍜', 'pink'],
        'vietnam' => ['🍲', 'green'],
        'chinois' => ['🥟', 'red'],
        'crêp' => ['🥞', 'amber'],
        'maroc' => ['🫖', 'blue'],
        'ital' => ['🍝', 'red'],
        'poke' => ['🥑', 'blue'],
        'pâtiss' => ['🥐', 'pink'],
    ];

    public function getFunctions(): array
    {
        return [new TwigFunction('cuisine_look', $this->look(...))];
    }

    /** @return array{emoji: string, tone: string} */
    public function look(string $cuisineType): array
    {
        $type = mb_strtolower($cuisineType);
        foreach (self::LOOKS as $word => [$emoji, $tone]) {
            if (str_contains($type, $word)) {
                return ['emoji' => $emoji, 'tone' => $tone];
            }
        }

        return ['emoji' => '🍽️', 'tone' => 'blue'];
    }
}
