<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Compte de la plateforme : client, restaurateur ou responsable des opérations.
 */
#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[UniqueEntity(fields: ['email'], message: 'Un compte existe déjà avec cet email.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    public const ROLE_CUSTOMER = 'ROLE_CUSTOMER';
    public const ROLE_RESTAURATEUR = 'ROLE_RESTAURATEUR';
    public const ROLE_OPERATIONS = 'ROLE_ADMIN';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    #[Assert\NotBlank(message: "L'email est obligatoire.")]
    #[Assert\Email(message: "Cet email n'est pas valide.")]
    private string $email = '';

    /** @var list<string> */
    #[ORM\Column]
    private array $roles = [];

    #[ORM\Column]
    private string $password = '';

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Le prénom est obligatoire.')]
    #[Assert\Length(max: 100)]
    private string $firstName = '';

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    #[Assert\Length(max: 100)]
    private string $lastName = '';

    #[ORM\OneToOne(mappedBy: 'owner')]
    private ?Restaurant $restaurant = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public static function customer(string $email, string $firstName, string $lastName): self
    {
        return self::withRole(self::ROLE_CUSTOMER, $email, $firstName, $lastName);
    }

    public static function restaurateur(string $email, string $firstName, string $lastName): self
    {
        return self::withRole(self::ROLE_RESTAURATEUR, $email, $firstName, $lastName);
    }

    public static function operations(string $email, string $firstName, string $lastName): self
    {
        return self::withRole(self::ROLE_OPERATIONS, $email, $firstName, $lastName);
    }

    private static function withRole(string $role, string $email, string $firstName, string $lastName): self
    {
        $user = new self();
        $user->roles = [$role];
        $user->email = mb_strtolower(trim($email));
        $user->firstName = trim($firstName);
        $user->lastName = trim($lastName);

        return $user;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = mb_strtolower(trim($email));

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    /** @return list<string> */
    public function getRoles(): array
    {
        return array_values(array_unique([...$this->roles, 'ROLE_USER']));
    }

    public function becomeCustomer(): static
    {
        $this->roles = [self::ROLE_CUSTOMER];

        return $this;
    }

    public function becomeRestaurateur(): static
    {
        $this->roles = [self::ROLE_RESTAURATEUR];

        return $this;
    }

    public function isCustomer(): bool
    {
        return \in_array(self::ROLE_CUSTOMER, $this->roles, true);
    }

    public function isRestaurateur(): bool
    {
        return \in_array(self::ROLE_RESTAURATEUR, $this->roles, true);
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $hashedPassword): static
    {
        $this->password = $hashedPassword;

        return $this;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = trim($firstName);

        return $this;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): static
    {
        $this->lastName = trim($lastName);

        return $this;
    }

    public function getFullName(): string
    {
        return trim($this->firstName.' '.$this->lastName);
    }

    public function getRestaurant(): ?Restaurant
    {
        return $this->restaurant;
    }

    /** @internal appelé par Restaurant::assignOwner() */
    public function attachRestaurant(Restaurant $restaurant): void
    {
        $this->restaurant = $restaurant;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function eraseCredentials(): void
    {
    }

    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0".self::class."\0password"] = hash('crc32c', $this->password);

        return $data;
    }
}
