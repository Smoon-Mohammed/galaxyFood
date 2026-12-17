<?php

namespace App\Catalog\Domain;

use App\Shared\Domain\Money;

/**
 * Produit de la carte : un nom, une petite description, un prix et sa rubrique (annexe B).
 * Mapping Doctrine : Catalog/Infrastructure/Persistence/Mapping/Product.orm.xml.
 */
class Product
{
    private ?int $id = null;
    private Restaurant $restaurant;
    private string $name;
    private string $description;
    /** Prix TTC, strictement supérieur à zéro (C 3.1). */
    private Money $price;
    private MenuSection $section;
    /** Un produit masqué ne peut plus être commandé (annexe B, C 4.2). */
    private bool $available = true;

    public function __construct(Restaurant $restaurant, string $name, Money $price, MenuSection $section = MenuSection::Main, string $description = '')
    {
        $this->restaurant = $restaurant;
        $this->rename($name);
        $this->changePrice($price);
        $this->moveTo($section);
        $this->describe($description);
        $restaurant->addProduct($this);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getRestaurant(): Restaurant
    {
        return $this->restaurant;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function rename(string $name): void
    {
        if ('' === trim($name)) {
            throw new \DomainException('Le nom du produit est obligatoire.');
        }
        $this->name = trim($name);
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function describe(string $description): void
    {
        $this->description = trim($description);
    }

    public function getPrice(): Money
    {
        return $this->price;
    }

    /** Le changement ne touche que les commandes futures : les lignes gardent leur prix (C 3.2). */
    public function changePrice(Money $price): void
    {
        if ($price->isZero()) {
            throw new \DomainException('Le prix doit être strictement supérieur à zéro.');
        }
        $this->price = $price;
    }

    public function getSection(): MenuSection
    {
        return $this->section;
    }

    public function moveTo(MenuSection $section): void
    {
        $this->section = $section;
    }

    public function isAvailable(): bool
    {
        return $this->available;
    }

    public function hide(): void
    {
        $this->available = false;
    }

    public function show(): void
    {
        $this->available = true;
    }
}
