<?php

namespace App\Catalog\Application;

use Symfony\Component\Validator\Constraints as Assert;

/** Données saisies par le responsable des opérations pour créer un restaurant (annexe E). */
final class RestaurantData
{
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    #[Assert\Length(max: 120)]
    public ?string $name = null;

    #[Assert\NotBlank(message: "L'adresse est obligatoire.")]
    #[Assert\Length(max: 255)]
    public ?string $address = null;

    #[Assert\NotBlank(message: 'Le type de cuisine est obligatoire.')]
    #[Assert\Length(max: 80)]
    public ?string $cuisineType = null;

    /** En centimes. */
    #[Assert\NotNull(message: 'Le minimum de commande est obligatoire.')]
    #[Assert\PositiveOrZero(message: 'Le minimum de commande ne peut pas être négatif.')]
    #[Assert\LessThanOrEqual(100_000, message: 'Le minimum de commande ne peut pas dépasser 1 000 €.')]
    public ?int $minimumOrderAmount = null;
}
