<?php

namespace App\Entity;

use App\Repository\ProductRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Produit de la carte : un nom, une petite description, un prix et sa rubrique (annexe B).
 */
#[ORM\Entity(repositoryClass: ProductRepository::class)]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'products')]
    #[ORM\JoinColumn(nullable: false)]
    private Restaurant $restaurant;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    #[Assert\Length(max: 120)]
    private string $name = '';

    #[ORM\Column(type: Types::STRING, length: 255)]
    #[Assert\Length(max: 255, maxMessage: 'La description doit rester courte ({{ limit }} caractères maximum).')]
    private string $description = '';

    /** Prix TTC en centimes, strictement supérieur à zéro (C 3.1). */
    #[ORM\Column]
    #[Assert\Positive(message: 'Le prix doit être strictement supérieur à zéro.')]
    private int $price = 0;

    #[ORM\Column(enumType: MenuSection::class)]
    private MenuSection $section = MenuSection::Main;

    /** Un produit masqué ne peut plus être commandé (annexe B, C 4.2). */
    #[ORM\Column]
    private bool $available = true;

    public function __construct(Restaurant $restaurant, string $name = '', int $price = 1, MenuSection $section = MenuSection::Main, string $description = '')
    {
        $this->restaurant = $restaurant;
        $this->name = $name;
        $this->section = $section;
        $this->description = $description;
        $this->changePrice($price);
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

    public function setName(string $name): static
    {
        $this->name = trim($name);

        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = trim((string) $description);

        return $this;
    }

    public function getPrice(): int
    {
        return $this->price;
    }

    /** Le changement ne touche que les commandes futures : les lignes gardent leur prix (C 3.2). */
    public function changePrice(int $priceInCents): void
    {
        if ($priceInCents <= 0) {
            throw new \DomainException('Le prix doit être strictement supérieur à zéro.');
        }
        $this->price = $priceInCents;
    }

    /** Utilisé par le formulaire : la validation se fait ensuite via Assert\Positive. */
    public function setPrice(?int $priceInCents): static
    {
        $this->price = (int) $priceInCents;

        return $this;
    }

    public function getSection(): MenuSection
    {
        return $this->section;
    }

    public function setSection(MenuSection $section): static
    {
        $this->section = $section;

        return $this;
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
