<?php

namespace App\Identity\Application;

use App\Identity\Domain\Email;
use App\Identity\Domain\EmailAlreadyUsed;
use App\Identity\Domain\User;
use App\Identity\Domain\UserRepository;

/**
 * Cas d'usage « S'inscrire comme client ».
 */
final class RegisterCustomer
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly PasswordHasher $hasher,
    ) {
    }

    /** @throws EmailAlreadyUsed|\DomainException */
    public function __invoke(AccountData $data): User
    {
        $email = Email::fromString((string) $data->email);
        if (null !== $this->users->ofEmail($email)) {
            throw new EmailAlreadyUsed();
        }

        $customer = User::customer($email, (string) $data->firstName, (string) $data->lastName);
        $customer->changePassword($this->hasher->hash($customer, (string) $data->plainPassword));
        $this->users->save($customer);

        return $customer;
    }
}
