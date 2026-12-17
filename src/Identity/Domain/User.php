<?php

namespace App\Identity\Domain;

use App\Catalog\Domain\Restaurant;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Compte de la plateforme : client, restaurateur, livreur ou responsable des opérations.
 *
 * Classe du domaine : aucune annotation Doctrine ici, le mapping est dans
 * Identity/Infrastructure/Persistence/Mapping/User.orm.xml.
 * Seul compromis assumé : elle implémente les interfaces de Symfony Security,
 * pour que la connexion fonctionne sans classe d'adaptation supplémentaire.
 */
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    public const ROLE_CUSTOMER = 'ROLE_CUSTOMER';
    public const ROLE_RESTAURATEUR = 'ROLE_RESTAURATEUR';
    public const ROLE_COURIER = 'ROLE_COURIER';
    public const ROLE_OPERATIONS = 'ROLE_ADMIN';

    private ?int $id = null;
    private Email $email;
    /** @var list<string> */
    private array $roles;
    private string $password = '';
    private string $firstName;
    private string $lastName;
    private ?Restaurant $restaurant = null;
    private \DateTimeImmutable $createdAt;

    private function __construct(string $role, Email $email, string $firstName, string $lastName)
    {
        if ('' === trim($firstName) || '' === trim($lastName)) {
            throw new \DomainException('Le nom et le prénom sont obligatoires.');
        }

        $this->roles = [$role];
        $this->email = $email;
        $this->firstName = trim($firstName);
        $this->lastName = trim($lastName);
        $this->createdAt = new \DateTimeImmutable();
    }

    public static function customer(Email $email, string $firstName, string $lastName): self
    {
        return new self(self::ROLE_CUSTOMER, $email, $firstName, $lastName);
    }

    public static function restaurateur(Email $email, string $firstName, string $lastName): self
    {
        return new self(self::ROLE_RESTAURATEUR, $email, $firstName, $lastName);
    }

    public static function courier(Email $email, string $firstName, string $lastName): self
    {
        return new self(self::ROLE_COURIER, $email, $firstName, $lastName);
    }

    public static function operations(Email $email, string $firstName, string $lastName): self
    {
        return new self(self::ROLE_OPERATIONS, $email, $firstName, $lastName);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): Email
    {
        return $this->email;
    }

    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /** @return list<string> */
    public function getRoles(): array
    {
        return array_values(array_unique([...$this->roles, 'ROLE_USER']));
    }

    public function isCustomer(): bool
    {
        return \in_array(self::ROLE_CUSTOMER, $this->roles, true);
    }

    public function isRestaurateur(): bool
    {
        return \in_array(self::ROLE_RESTAURATEUR, $this->roles, true);
    }

    public function isCourier(): bool
    {
        return \in_array(self::ROLE_COURIER, $this->roles, true);
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    /** Reçoit un mot de passe déjà haché : le domaine ne connaît jamais le mot de passe en clair. */
    public function changePassword(string $hashedPassword): void
    {
        $this->password = $hashedPassword;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function getLastName(): string
    {
        return $this->lastName;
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

    /** La session ne garde que de quoi reconnaître le compte : il est relu en base à chaque page. */
    public function __serialize(): array
    {
        return [
            'id' => $this->id,
            'email' => (string) $this->email,
            'roles' => $this->roles,
            'password' => hash('crc32c', $this->password),
        ];
    }

    public function __unserialize(array $data): void
    {
        $this->id = $data['id'];
        $this->email = Email::fromString($data['email']);
        $this->roles = $data['roles'];
        $this->password = $data['password'];
    }
}
