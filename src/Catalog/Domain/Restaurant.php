<?php

namespace App\Catalog\Domain;

use App\Identity\Domain\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * Restaurant partenaire et sa carte. Les règles qui le concernent sont ici, et nulle part ailleurs.
 * Mapping Doctrine : Catalog/Infrastructure/Persistence/Mapping/Restaurant.orm.xml.
 */
class Restaurant
{
    private ?int $id = null;
    private string $name;
    private string $address;
    private string $cuisineType;
    /** Minimum de commande en centimes, calculé sur le seul prix des produits (C 4.3). */
    private int $minimumOrderAmount;
    /** Un restaurant est créé fermé : c'est le restaurateur qui l'ouvre (annexe B). */
    private bool $open = false;
    private ?User $owner = null;
    /** @var Collection<int, Product> */
    private Collection $products;
    private \DateTimeImmutable $createdAt;

    public function __construct(string $name, string $address = '', string $cuisineType = '', int $minimumOrderAmount = 0)
    {
        if ('' === trim($name)) {
            throw new \DomainException('Le nom du restaurant est obligatoire.');
        }
        if ($minimumOrderAmount < 0) {
            throw new \DomainException('Le minimum de commande ne peut pas être négatif.');
        }

        $this->name = trim($name);
        $this->address = trim($address);
        $this->cuisineType = trim($cuisineType);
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

    public function getAddress(): string
    {
        return $this->address;
    }

    public function getCuisineType(): string
    {
        return $this->cuisineType;
    }

    public function getMinimumOrderAmount(): int
    {
        return $this->minimumOrderAmount;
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

    /** Un restaurateur gère un seul restaurant, et un restaurant n'a qu'un restaurateur (annexe B). */
    public function assignOwner(User $restaurateur): void
    {
        if (!$restaurateur->isRestaurateur()) {
            throw new \DomainException('Seul un compte restaurateur peut gérer un restaurant.');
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
        return $this->bySection(array_filter($this->products->toArray(), fn (Product $p) => $p->isAvailable()));
    }

    /**
     * Toute la carte, produits masqués compris : pour le restaurateur et les opérations.
     *
     * @return array<string, array{section: MenuSection, products: list<Product>}>
     */
    public function getFullMenu(): array
    {
        return $this->bySection($this->products->toArray());
    }

    /**
     * @param array<Product> $products
     *
     * @return array<string, array{section: MenuSection, products: list<Product>}>
     */
    private function bySection(array $products): array
    {
        $menu = [];
        foreach (MenuSection::cases() as $section) {
            $inSection = array_values(array_filter($products, fn (Product $p) => $p->getSection() === $section));
            if ($inSection) {
                $menu[$section->value] = ['section' => $section, 'products' => $inSection];
            }
        }

        return $menu;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
