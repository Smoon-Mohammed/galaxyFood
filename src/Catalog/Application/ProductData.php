<?php

namespace App\Catalog\Application;

use App\Catalog\Domain\MenuSection;
use App\Catalog\Domain\Product;
use Symfony\Component\Validator\Constraints as Assert;

/** Données saisies par le restaurateur pour un produit de sa carte (annexe B). */
final class ProductData
{
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    #[Assert\Length(max: 120, maxMessage: 'Le nom doit rester court ({{ limit }} caractères maximum).')]
    public ?string $name = null;

    #[Assert\Length(max: 255, maxMessage: 'La description doit rester courte ({{ limit }} caractères maximum).')]
    public ?string $description = null;

    /** En centimes. */
    #[Assert\NotNull(message: 'Le prix est obligatoire.')]
    #[Assert\Positive(message: 'Le prix doit être strictement supérieur à zéro.')]
    #[Assert\LessThanOrEqual(100_000, message: 'Le prix ne peut pas dépasser 1 000 €.')]
    public ?int $price = null;

    #[Assert\NotNull]
    public ?MenuSection $section = MenuSection::Main;

    /** Pour pré-remplir le formulaire de modification. */
    public static function fromProduct(Product $product): self
    {
        $data = new self();
        $data->name = $product->getName();
        $data->description = $product->getDescription();
        $data->price = $product->getPrice()->cents();
        $data->section = $product->getSection();

        return $data;
    }
}
