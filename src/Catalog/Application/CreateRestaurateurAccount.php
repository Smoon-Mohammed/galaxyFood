<?php

namespace App\Catalog\Application;

use App\Catalog\Domain\Restaurant;
use App\Catalog\Domain\RestaurantRepository;
use App\Identity\Application\AccountData;
use App\Identity\Application\PasswordHasher;
use App\Identity\Domain\Email;
use App\Identity\Domain\EmailAlreadyUsed;
use App\Identity\Domain\User;
use App\Identity\Domain\UserRepository;

/**
 * Cas d'usage « Créer le compte du restaurateur » (annexe E) : les opérations créent
 * le compte et le rattachent au restaurant. Le catalogue s'appuie ici sur le contexte Identity.
 */
final class CreateRestaurateurAccount
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly RestaurantRepository $restaurants,
        private readonly PasswordHasher $hasher,
    ) {
    }

    /** @throws EmailAlreadyUsed|\DomainException */
    public function __invoke(Restaurant $restaurant, AccountData $data): User
    {
        $email = Email::fromString((string) $data->email);
        if (null !== $this->users->ofEmail($email)) {
            throw new EmailAlreadyUsed();
        }

        $restaurateur = User::restaurateur($email, (string) $data->firstName, (string) $data->lastName);
        $restaurateur->changePassword($this->hasher->hash($restaurateur, (string) $data->plainPassword));
        $restaurant->assignOwner($restaurateur);

        $this->users->save($restaurateur);
        $this->restaurants->save($restaurant);

        return $restaurateur;
    }
}
