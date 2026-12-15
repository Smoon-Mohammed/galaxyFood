<?php

namespace App\Entity;

use App\Repository\RestaurantRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: RestaurantRepository::class)]
class Restaurant
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    #[Assert\Length(max: 120)]
    private string $name = '';

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: "L'adresse est obligatoire.")]
    #[Assert\Length(max: 255)]
    private string $address = '';

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Le type de cuisine est obligatoire.')]
    #[Assert\Length(max: 80)]
    private string $cuisineType = '';

    /** Minimum de commande en centimes, calculé sur le seul prix des produits (C 4.3). */
    #[ORM\Column]
    #[Assert\PositiveOrZero(message: 'Le minimum de commande ne peut pas être négatif.')]
    private int $minimumOrderAmount = 0;

    /** Un restaurant est créé fermé : c'est le restaurateur qui l'ouvre. */
    #[ORM\Column(name: 'is_open')]
    private bool $open = false;

    #[ORM\OneToOne(inversedBy: 'restaurant')]
    #[ORM\JoinColumn(nullable: true, unique: true)]
    private ?User $owner = null;

    /** @var Collection<int, Product> */
    #[ORM\OneToMany(targetEntity: Product::class, mappedBy: 'restaurant')]
    #[ORM\OrderBy(['section' => 'ASC', 'name' => 'ASC'])]
    private Collection $products;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(string $name = '', string $address = '', string $cuisineType = '', int $minimumOrderAmount = 0)
    {
        $this->name = $name;
        $this->address = $address;
        $this->cuisineType = $cuisineType;
        $this->minimumOrderAmount = $minimumOrderAmount;
        $this->products = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getAddress(): string
    {
        return $this->address;
    }

    public function setAddress(string $address): static
    {
        $this->address = trim($address);

        return $this;
    }

    public function getCuisineType(): string
    {
        return $this->cuisineType;
    }

    public function setCuisineType(string $cuisineType): static
    {
        $this->cuisineType = trim($cuisineType);

        return $this;
    }

    public function getMinimumOrderAmount(): int
    {
        return $this->minimumOrderAmount;
    }

    public function setMinimumOrderAmount(int $amountInCents): static
    {
        $this->minimumOrderAmount = $amountInCents;

        return $this;
    }

    public function isOpen(): bool
    {
        return $this->open;
    }

    public function open(): void
    {
        $this->open = true;
    }

    public function close(): void
    {
        $this->open = false;
    }

    public function getOwner(): ?User
    {
        return $this->owner;
    }

    /** Un restaurateur gère un seul restaurant (annexe B). */
    public function assignOwner(User $restaurateur): void
    {
        if (!$restaurateur->isRestaurateur()) {
            throw new \DomainException("Seul un compte restaurateur peut gérer un restaurant.");
        }
        if (null !== $this->owner) {
            throw new \DomainException('Ce restaurant a déjà un restaurateur.');
        }
        if (null !== $restaurateur->getRestaurant()) {
            throw new \DomainException('Ce restaurateur gère déjà un restaurant.');
        }

        $this->owner = $restaurateur;
        $restaurateur->attachRestaurant($this);
    }

    public function isManagedBy(?User $user): bool
    {
        return null !== $user && null !== $this->owner && $this->owner === $user;
    }

    /** @return Collection<int, Product> */
    public function getProducts(): Collection
    {
        return $this->products;
    }

    /** @internal appelé par le constructeur de Product */
    public function addProduct(Product $product): void
    {
        if (!$this->products->contains($product)) {
            $this->products->add($product);
        }
    }

    /**
     * Produits commandables, regroupés par rubrique dans l'ordre de la carte.
     *
     * @return array<string, array{section: MenuSection, products: list<Product>}>
     */
    public function getAvailableMenu(): array
    {
        $menu = [];
        foreach (MenuSection::cases() as $section) {
            $products = array_values(array_filter(
                $this->products->toArray(),
                fn (Product $p) => $p->getSection() === $section && $p->isAvailable(),
            ));
            if ($products) {
                $menu[$section->value] = ['section' => $section, 'products' => $products];
            }
        }

        return $menu;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
